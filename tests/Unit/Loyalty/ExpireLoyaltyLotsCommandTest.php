<?php

namespace Tests\Unit\Loyalty;

use App\Console\Commands\ExpireLoyaltyLots;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Models\Tenant;
use App\Support\Loyalty\LoyaltyBalanceReconciliation;
use App\Support\Loyalty\LoyaltyLotExpiration;
use App\Support\Loyalty\LoyaltyLotExpiryProcessor;
use App\Support\Loyalty\LoyaltyRuleSnapshot;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\MockObject\MockObject;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;
use Throwable;

final class ExpireLoyaltyLotsCommandTest extends TestCase
{
    private const BUSINESS_DATE = '2027-02-01';

    private TenantContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = app(TenantContext::class);
        $this->context->clear();
    }

    protected function tearDown(): void
    {
        $this->context->clear();

        parent::tearDown();
    }

    public function test_rechaza_ejecucion_sin_identificador_publico_de_tenant(): void
    {
        [$tester] = $this->makeCommand();

        try {
            $tester->execute([], ['interactive' => false]);
            $this->fail('El comando debió rechazar la ausencia del tenant.');
        } catch (Throwable $exception) {
            $this->assertStringContainsString('tenant', strtolower($exception->getMessage()));
        }
    }

    public function test_rechaza_tenant_inexistente(): void
    {
        [$tester, $command] = $this->makeCommand();
        $exitCode = $tester->execute(['tenant' => 'tenant-publico'], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLots::FAILURE, $exitCode);
        $this->assertStringContainsString('Tenant no encontrado', $tester->getDisplay());
        $this->assertSame([], $command->capturedTenantIds);
    }

    public function test_rechaza_tenant_inactivo(): void
    {
        [$tester, $command] = $this->makeCommand();
        $command->tenant = $this->tenant(false);
        $exitCode = $tester->execute(['tenant' => 'tenant-publico'], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLots::FAILURE, $exitCode);
        $this->assertStringContainsString('no permite esta operación', $tester->getDisplay());
        $this->assertSame([], $command->capturedTenantIds);
    }

    public function test_no_procesa_otros_tenants(): void
    {
        [$tester, $command, $engine] = $this->makeCommand();
        $command->tenant = $this->tenant();
        $engine->expects($this->never())->method('expire');
        $engine->expects($this->never())->method('reconcile');

        $exitCode = $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
        ], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLots::SUCCESS, $exitCode);
        $this->assertSame([1], $command->capturedTenantIds);
    }

    public function test_ejecuta_vencimiento_correcto_y_registra_auditoria(): void
    {
        $account = $this->account();
        $lot = $this->lot($account);
        [$tester, $command, $engine] = $this->makeCommand();
        $command->tenant = $this->tenant();
        $command->lots = [$lot];
        $entry = new LoyaltyLedgerEntry(['public_id' => 'movimiento-publico']);
        $entry->id = 900;

        $engine->expects($this->once())
            ->method('expire')
            ->with($lot, self::BUSINESS_DATE)
            ->willReturn($entry);
        $engine->expects($this->once())
            ->method('reconcile')
            ->willReturn($this->reconciliation(true));

        $exitCode = $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
        ], ['interactive' => false]);

        $display = $tester->getDisplay();

        $this->assertSame(ExpireLoyaltyLots::SUCCESS, $exitCode);
        $this->assertStringContainsString('Revisados: 1', $display);
        $this->assertStringContainsString('Vencidos: 1', $display);
        $this->assertStringContainsString('Omitidos: 0', $display);
        $this->assertStringContainsString('Errores: 0', $display);
        $this->assertStringContainsString('Reconciliación: consistente', $display);
        $this->assertCount(1, $command->audits);
        $this->assertSame('loyalty_lots.expire', $command->audits[0]['action']);
        $this->assertSame('success', $command->audits[0]['result']);
    }

    public function test_repeticion_no_genera_segundo_vencimiento(): void
    {
        $account = $this->account();
        $lot = $this->lot($account);
        [$tester, $command, $engine] = $this->makeCommand();
        $command->tenant = $this->tenant();
        $command->lots = [$lot];
        $command->existingKeys = [LoyaltyLotExpiration::idempotencyKey($lot, self::BUSINESS_DATE)];
        $engine->expects($this->never())->method('expire');
        $engine->expects($this->never())->method('reconcile');

        $exitCode = $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
        ], ['interactive' => false]);

        $display = $tester->getDisplay();

        $this->assertSame(ExpireLoyaltyLots::SUCCESS, $exitCode);
        $this->assertStringContainsString('Vencidos: 0', $display);
        $this->assertStringContainsString('Omitidos: 1', $display);
    }

    public function test_dry_run_no_escribe_ni_genera_movimientos(): void
    {
        $account = $this->account();
        $lot = $this->lot($account);
        [$tester, $command, $engine] = $this->makeCommand();
        $command->tenant = $this->tenant();
        $command->lots = [$lot];
        $engine->expects($this->never())->method('expire');
        $engine->expects($this->never())->method('reconcile');

        $exitCode = $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
            '--dry-run' => true,
        ], ['interactive' => false]);

        $display = $tester->getDisplay();

        $this->assertSame(ExpireLoyaltyLots::SUCCESS, $exitCode);
        $this->assertStringContainsString('[simulación]', $display);
        $this->assertStringContainsString('Vencidos simulados: 1', $display);
        $this->assertSame([], $command->audits);
    }

    public function test_reporta_errores_tecnicos_y_termina_con_fallo(): void
    {
        $account = $this->account();
        $lot = $this->lot($account);
        [$tester, $command, $engine] = $this->makeCommand();
        $command->tenant = $this->tenant();
        $command->lots = [$lot];
        $engine->expects($this->once())
            ->method('expire')
            ->willThrowException(new RuntimeException('fallo controlado'));
        $engine->expects($this->never())->method('reconcile');

        $exitCode = $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
        ], ['interactive' => false]);

        $display = $tester->getDisplay();

        $this->assertSame(ExpireLoyaltyLots::FAILURE, $exitCode);
        $this->assertStringContainsString('Errores: 1', $display);
        $this->assertStringContainsString('RuntimeException', $display);
        $this->assertStringContainsString('fallo controlado', $display);
        $this->assertSame('partial_error', $command->audits[0]['result']);
    }

    public function test_falla_cuando_la_reconciliacion_no_es_consistente(): void
    {
        $account = $this->account();
        $lot = $this->lot($account);
        [$tester, $command, $engine] = $this->makeCommand();
        $command->tenant = $this->tenant();
        $command->lots = [$lot];
        $engine->expects($this->once())
            ->method('expire')
            ->willReturn(new LoyaltyLedgerEntry(['public_id' => 'movimiento-publico']));
        $engine->expects($this->once())
            ->method('reconcile')
            ->willReturn($this->reconciliation(false));

        $exitCode = $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
        ], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLots::FAILURE, $exitCode);
        $this->assertStringContainsString('Reconciliación: inconsistente', $tester->getDisplay());
    }

    public function test_no_expone_secretos_ni_identificadores_internos_en_la_salida(): void
    {
        $account = $this->account();
        $lot = $this->lot($account);
        [$tester, $command, $engine] = $this->makeCommand();
        $command->tenant = $this->tenant();
        $command->lots = [$lot];
        $engine->expects($this->once())
            ->method('expire')
            ->willThrowException(new RuntimeException('token=super-secreto correo=cliente@example.com abcdef1234567890abcdef1234567890abcdef12'));

        $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
        ], ['interactive' => false]);

        $display = $tester->getDisplay();

        $this->assertStringNotContainsString('super-secreto', $display);
        $this->assertStringNotContainsString('cliente@example.com', $display);
        $this->assertStringNotContainsString('lote-interno', $display);
        $this->assertStringContainsString('[hash]', $display);
        $this->assertStringContainsString('[correo]', $display);
    }

    public function test_codigos_de_salida_reflejan_resultado_operativo(): void
    {
        [$tester, $command] = $this->makeCommand();
        $command->tenant = $this->tenant();

        $success = $tester->execute([
            'tenant' => 'tenant-publico',
            '--date' => self::BUSINESS_DATE,
        ], ['interactive' => false]);

        [$failureTester, $failureCommand] = $this->makeCommand();
        $failureCommand->tenant = null;
        $failure = $failureTester->execute(['tenant' => 'tenant-publico'], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLots::SUCCESS, $success);
        $this->assertSame(ExpireLoyaltyLots::FAILURE, $failure);
    }

    /** @return array{CommandTester, TestableExpireLoyaltyLots, LoyaltyLotExpiryProcessor&MockObject} */
    private function makeCommand(): array
    {
        $engine = $this->createMock(LoyaltyLotExpiryProcessor::class);
        $command = new TestableExpireLoyaltyLots($engine, $this->context);
        $command->setLaravel($this->app);

        return [new CommandTester($command), $command, $engine];
    }

    private function tenant(bool $active = true): Tenant
    {
        $tenant = new Tenant;
        $tenant->id = 1;
        $tenant->public_id = 'tenant-publico';
        $tenant->is_active = $active;
        $tenant->timezone = 'America/Mexico_City';

        return $tenant;
    }

    private function account(): LoyaltyAccount
    {
        $account = new LoyaltyAccount;
        $account->id = 10;
        $account->public_id = 'cuenta-publica';
        $account->tenant_id = 1;

        return $account;
    }

    private function lot(LoyaltyAccount $account): LoyaltyPointLot
    {
        $snapshot = new LoyaltyRuleSnapshot(
            'v1',
            10,
            100,
            12,
            'America/Mexico_City',
            '2026-01-01',
            'floor',
            'MXN',
        );

        $lot = new LoyaltyPointLot;
        $lot->id = 100;
        $lot->public_id = 'lote-interno';
        $lot->tenant_id = 1;
        $lot->account_id = (int) $account->id;
        $lot->status = LoyaltyPointLot::STATUS_AVAILABLE;
        $lot->original_points = 200;
        $lot->remaining_points = 200;
        $lot->expires_at = CarbonImmutable::parse('2026-01-31 23:59:59', 'America/Mexico_City');
        $lot->metadata = ['rule_snapshot' => $snapshot->toArray()];
        $lot->setRelation('account', $account);

        return $lot;
    }

    private function reconciliation(bool $consistent): LoyaltyBalanceReconciliation
    {
        return new LoyaltyBalanceReconciliation(200, 200, 0, 200, 200, 0, $consistent);
    }
}

final class TestableExpireLoyaltyLots extends ExpireLoyaltyLots
{
    public ?Tenant $tenant = null;

    /** @var array<int, LoyaltyPointLot> */
    public array $lots = [];

    /** @var list<string> */
    public array $existingKeys = [];

    /** @var list<int> */
    public array $capturedTenantIds = [];

    /** @var list<array<string, mixed>> */
    public array $audits = [];

    protected function resolveTenant(string $publicId): ?Tenant
    {
        return $this->tenant?->public_id === $publicId ? $this->tenant : null;
    }

    /** @return iterable<LoyaltyPointLot> */
    protected function candidateLots(Tenant $tenant, string $businessDate): iterable
    {
        $this->capturedTenantIds[] = (int) $tenant->id;

        return $this->lots;
    }

    protected function hasExistingExpiry(LoyaltyPointLot $lot, string $businessDate): bool
    {
        return in_array(LoyaltyLotExpiration::idempotencyKey($lot, $businessDate), $this->existingKeys, true);
    }

    protected function recordAudit(
        Tenant $tenant,
        string $businessDate,
        string $executedAt,
        int $reviewed,
        int $expired,
        int $skipped,
        int $errorCount,
        string $reconciliation,
        string $result,
    ): void {
        $this->audits[] = [
            'action' => 'loyalty_lots.expire',
            'result' => $errorCount === 0 ? 'success' : 'partial_error',
            'context' => [
                'tenant_public_id' => (string) $tenant->public_id,
                'fecha_comercial' => $businessDate,
                'ejecutado_en' => $executedAt,
                'revisados' => $reviewed,
                'vencidos' => $expired,
                'omitidos' => $skipped,
                'errores' => $errorCount,
                'reconciliacion' => $reconciliation,
                'resultado' => $result,
            ],
        ];
    }
}
