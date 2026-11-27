<?php

namespace Tests\Unit\Loyalty;

use App\Console\Commands\ExpireLoyaltyLotsScheduled;
use App\Models\Tenant;
use App\Support\Loyalty\LoyaltyExpiryCommandInvoker;
use App\Support\Loyalty\LoyaltyExpiryTenantSource;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Log;
use Mockery;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

final class ExpireLoyaltyLotsScheduledCommandTest extends TestCase
{
    private TenantContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = app(TenantContext::class);
        $this->context->clear();
        config()->set('loyalty.expiry.scheduler.chunk_size', 25);
        config()->set('loyalty.expiry.scheduler.tenant_limit', 0);
        config()->set('loyalty.expiry.scheduler.log_channel', null);
        Log::spy();
    }

    protected function tearDown(): void
    {
        $this->context->clear();

        parent::tearDown();
    }

    public function test_procesa_cada_tenant_elegible_individualmente(): void
    {
        $source = new FakeExpiryTenantSource;
        $source->tenants = [$this->tenant('alpha', 1, true), $this->tenant('beta', 2, true)];
        $invoker = new FakeExpiryCommandInvoker($this->context);
        $tester = $this->makeCommand($source, $invoker);

        $exitCode = $tester->execute(['--date' => '2027-02-01'], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLotsScheduled::SUCCESS, $exitCode);
        $this->assertSame(25, $source->chunkSize);
        $this->assertSame(
            [['alpha', '2027-02-01', false], ['beta', '2027-02-01', false]],
            $invoker->calls,
        );
        $this->assertSame(['alpha', 'beta'], $invoker->contextTenants);
        $this->assertNull($this->context->tenant());
    }

    public function test_omite_tenants_no_elegibles(): void
    {
        $source = new FakeExpiryTenantSource;
        $source->tenants = [$this->tenant('alpha', 1, true), $this->tenant('beta', 2, false)];
        $invoker = new FakeExpiryCommandInvoker($this->context);
        $tester = $this->makeCommand($source, $invoker);

        $exitCode = $tester->execute([], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLotsScheduled::SUCCESS, $exitCode);
        $this->assertSame([['alpha', null, false]], $invoker->calls);
    }

    public function test_un_error_de_tenant_no_detiene_los_demas(): void
    {
        $source = new FakeExpiryTenantSource;
        $source->tenants = [$this->tenant('alpha', 1, true), $this->tenant('beta', 2, true)];
        $invoker = new FakeExpiryCommandInvoker($this->context);
        $invoker->throwOn = ['alpha'];
        $tester = $this->makeCommand($source, $invoker);

        $exitCode = $tester->execute([], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLotsScheduled::FAILURE, $exitCode);
        $this->assertSame(['alpha', 'beta'], array_column($invoker->calls, 0));
        $this->assertStringContainsString('fallo=alpha', $tester->getDisplay());

        Log::shouldHaveReceived('info')->once()->with(
            'loyalty_lots.scheduled_expiry',
            Mockery::on(fn (array $payload): bool => $payload['estado'] === 'incompleto'
                && $payload['tenants_fallidos'] === 1
                && $payload['fallos'][0]['tenant_public_id'] === 'alpha'),
        );
    }

    public function test_registra_resumen_global_y_resultados_individuales(): void
    {
        $source = new FakeExpiryTenantSource;
        $source->tenants = [$this->tenant('alpha', 1, true)];
        $invoker = new FakeExpiryCommandInvoker($this->context);
        $invoker->outcomes = [[
            'exit_code' => 0,
            'output' => 'Revisados: 4 | Vencidos: 2 | Omitidos: 1 | Errores: 0 | Resultado: correcto',
        ]];
        $tester = $this->makeCommand($source, $invoker);

        $exitCode = $tester->execute(['--run-id' => 'run-97', '--date' => '2027-02-01'], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLotsScheduled::SUCCESS, $exitCode);
        $this->assertStringContainsString('run_id=run-97', $tester->getDisplay());
        $this->assertStringContainsString('Resumen: completado', $tester->getDisplay());

        Log::shouldHaveReceived('info')->once()->with(
            'loyalty_lots.scheduled_expiry',
            Mockery::on(fn (array $payload): bool => $payload['run_id'] === 'run-97'
                && $payload['origen'] === 'scheduler'
                && $payload['estado'] === 'completado'
                && $payload['inicio'] !== ''
                && $payload['fin'] !== ''
                && $payload['duracion_ms'] >= 0
                && $payload['tenants_evaluados'] === 1
                && $payload['tenants_procesados'] === 1
                && $payload['lotes_vencidos'] === 2
                && $payload['lotes_omitidos'] === 1
                && $payload['resultados'][0]['tenant_public_id'] === 'alpha'),
        );
    }

    public function test_no_procesa_un_tenant_mas_de_una_vez_en_la_misma_ejecucion(): void
    {
        $source = new FakeExpiryTenantSource;
        $source->tenants = [
            $this->tenant('alpha', 1, true),
            $this->tenant('alpha', 2, true),
            $this->tenant('beta', 3, true),
        ];
        $invoker = new FakeExpiryCommandInvoker($this->context);
        $tester = $this->makeCommand($source, $invoker);

        $exitCode = $tester->execute([], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLotsScheduled::SUCCESS, $exitCode);
        $this->assertSame(['alpha', 'beta'], array_column($invoker->calls, 0));
    }

    public function test_ejecucion_repetida_reutiliza_la_misma_fecha_y_no_duplica_movimientos(): void
    {
        $source = new FakeExpiryTenantSource;
        $source->tenants = [$this->tenant('alpha', 1, true)];
        $invoker = new FakeExpiryCommandInvoker($this->context);
        $invoker->outcomes = [
            ['exit_code' => 0, 'output' => 'Vencidos: 1 | Omitidos: 0 | Errores: 0 | Resultado: correcto'],
            ['exit_code' => 0, 'output' => 'Vencidos: 0 | Omitidos: 1 | Errores: 0 | Resultado: correcto'],
        ];
        $tester = $this->makeCommand($source, $invoker);

        $first = $tester->execute(['--date' => '2027-02-01'], ['interactive' => false]);
        $second = $tester->execute(['--date' => '2027-02-01'], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLotsScheduled::SUCCESS, $first);
        $this->assertSame(ExpireLoyaltyLotsScheduled::SUCCESS, $second);
        $this->assertSame(['2027-02-01', '2027-02-01'], array_column($invoker->calls, 1));
        $this->assertSame(['alpha', 'alpha'], array_column($invoker->calls, 0));
        $this->assertSame([], $invoker->outcomes);

        Log::shouldHaveReceived('info')->twice()->with(
            'loyalty_lots.scheduled_expiry',
            Mockery::on(fn (array $payload): bool => $payload['fecha_comercial'] === '2027-02-01'),
        );
    }

    public function test_limpia_y_restaura_contexto_entre_ejecuciones(): void
    {
        $previous = $this->tenant('anterior', 99, true);
        $this->context->setTenant($previous);
        $source = new FakeExpiryTenantSource;
        $source->tenants = [$this->tenant('alpha', 1, true)];
        $invoker = new FakeExpiryCommandInvoker($this->context);
        $tester = $this->makeCommand($source, $invoker);

        $exitCode = $tester->execute([], ['interactive' => false]);

        $this->assertSame(ExpireLoyaltyLotsScheduled::SUCCESS, $exitCode);
        $this->assertSame(['alpha'], $invoker->contextTenants);
        $this->assertSame('anterior', $this->context->tenant()?->public_id);
    }

    private function makeCommand(FakeExpiryTenantSource $source, FakeExpiryCommandInvoker $invoker): CommandTester
    {
        $command = new ExpireLoyaltyLotsScheduled($source, $invoker, $this->context);
        $command->setLaravel($this->app);

        return new CommandTester($command);
    }

    private function tenant(string $publicId, int $id, bool $active): Tenant
    {
        $tenant = new Tenant;
        $tenant->id = $id;
        $tenant->public_id = $publicId;
        $tenant->is_active = $active;

        return $tenant;
    }
}

final class FakeExpiryTenantSource implements LoyaltyExpiryTenantSource
{
    public array $tenants = [];

    public int $chunkSize = 0;

    public function tenants(int $chunkSize): array
    {
        $this->chunkSize = $chunkSize;

        return $this->tenants;
    }
}

final class FakeExpiryCommandInvoker implements LoyaltyExpiryCommandInvoker
{
    public array $calls = [];

    public array $contextTenants = [];

    public array $outcomes = [];

    public array $throwOn = [];

    public function __construct(private readonly TenantContext $context) {}

    public function invoke(string $tenantPublicId, ?string $businessDate, bool $dryRun): array
    {
        $this->calls[] = [$tenantPublicId, $businessDate, $dryRun];
        $this->contextTenants[] = (string) $this->context->tenant()?->public_id;

        if (in_array($tenantPublicId, $this->throwOn, true)) {
            throw new RuntimeException('fallo='.$tenantPublicId);
        }

        if ($this->outcomes !== []) {
            return array_shift($this->outcomes);
        }

        return [
            'exit_code' => 0,
            'output' => 'Revisados: 0 | Vencidos: 0 | Omitidos: 0 | Errores: 0 | Resultado: correcto',
        ];
    }
}
