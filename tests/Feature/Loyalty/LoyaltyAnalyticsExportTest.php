<?php

namespace Tests\Feature\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Services\Loyalty\LoyaltyLedgerEngine;
use App\Support\Loyalty\LoyaltyCalculation;
use App\Support\Loyalty\LoyaltyOperation;
use App\Support\Loyalty\LoyaltyReversal;
use App\Support\Loyalty\PointsCalculator;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;
use ZipArchive;

final class LoyaltyAnalyticsExportTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->clear();
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();

        parent::tearDown();
    }

    public function test_exporta_csv_y_xlsx_con_los_totales_del_bloque_10_0(): void
    {
        $admin = $this->setupAdmin();
        $ana = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Ana', 'last_name' => 'Exportación'],
        ]);
        $this->earn($ana, 250);
        $this->refund($ana, 50);

        $lot = LoyaltyPointLot::query()
            ->where('account_id', $ana['account']->id)
            ->whereIn('status', [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED])
            ->firstOrFail();
        DB::table('loyalty_point_lots')
            ->where('id', $lot->id)
            ->update(['expires_at' => now()->addDays(10)->endOfDay()]);

        $bruno = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Bruno', 'last_name' => 'Exportación'],
        ]);
        $this->expire($bruno, 120);
        $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Clara', 'last_name' => 'Sin actividad'],
        ]);

        $kpis = $this->indexKpis($admin);
        $csv = $this->exportCsv($admin, 'summary');
        $rows = $this->csvRows($csv);

        $csv->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertSame(['Indicador', 'Valor', 'Detalle'], $rows[8] ?? null);
        $this->assertSame((string) $kpis['accounts'], $this->csvValue($rows, 'Cuentas de lealtad'));
        $this->assertSame((string) $kpis['available_points'], $this->csvValue($rows, 'Saldo disponible'));
        $this->assertSame((string) $kpis['earned_points'], $this->csvValue($rows, 'Puntos devengados'));
        $this->assertSame((string) $kpis['expired_points'], $this->csvValue($rows, 'Puntos vencidos'));
        $this->assertSame((string) $kpis['expiring_points'], $this->csvValue($rows, 'Puntos próximos a vencer'));
        $this->assertSame('No disponible', $this->csvValue($rows, 'Puntos pendientes'));

        $xlsx = $this->exportXlsx($admin, 'summary');
        $contents = $this->xlsxContents($xlsx);

        $xlsx->assertOk()->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );
        $this->assertStringContainsString('name="Resumen"', $contents['xl/workbook.xml']);
        $this->assertStringContainsString('Saldo disponible', $contents['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('<v>'.(int) $kpis['available_points'].'</v>', $contents['xl/worksheets/sheet1.xml']);
        $this->assertStringNotContainsString('<f', $contents['xl/worksheets/sheet1.xml']);
    }

    public function test_exporta_cada_reporte_y_un_libro_completo_valido(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Diana', 'last_name' => 'Reportes'],
        ]);
        $this->earn($client, 80);

        foreach (['summary', 'account_balances', 'movements', 'expirations', 'programs', 'series'] as $report) {
            $csv = $this->exportCsv($admin, $report);

            $csv->assertOk();
            $disposition = (string) $csv->headers->get('Content-Disposition');

            $this->assertStringContainsString('.csv', $disposition);
            $this->assertStringNotContainsString('..', $disposition);
            $this->assertStringStartsWith("\xEF\xBB\xBF", (string) $csv->streamedContent());
            $this->assertStringContainsString('Reporte', (string) $csv->streamedContent());

            $xlsx = $this->exportXlsx($admin, $report);
            $contents = $this->xlsxContents($xlsx);

            $xlsx->assertOk();
            $this->assertStringContainsString('<worksheet', $contents['xl/worksheets/sheet1.xml']);
        }

        $all = $this->exportXlsx($admin, 'all');
        $contents = $this->xlsxContents($all);

        foreach (['Resumen', 'Saldos por cliente', 'Movimientos', 'Vencimientos', 'Programas', 'Evolución'] as $sheet) {
            $this->assertStringContainsString('name="'.$sheet.'"', $contents['xl/workbook.xml']);
        }

        $this->assertArrayHasKey('xl/worksheets/sheet6.xml', $contents);
    }

    public function test_filtros_individuales_y_combinados_se_aplican_en_todas_las_exportaciones(): void
    {
        $admin = $this->setupAdmin();
        $alpha = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Activa', 'last_name' => 'Alpha'],
            'program_name' => 'Programa Alpha',
            'program_active' => true,
        ]);
        $beta = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Inactiva', 'last_name' => 'Beta'],
            'program_name' => 'Programa Beta',
        ]);

        $this->earn($alpha, 100);
        $this->earn($beta, 200);
        $beta['program']->forceFill(['is_active' => false])->save();
        $this->expire($alpha, 30);

        $active = (string) $this->csvContent($this->exportCsv($admin, 'account_balances', 'status=active'));
        $this->assertStringContainsString('Activa', $active);
        $this->assertStringNotContainsString('Inactiva', $active);

        $inactive = (string) $this->csvContent($this->exportCsv($admin, 'account_balances', 'status=inactive'));
        $this->assertStringContainsString('Inactiva', $inactive);
        $this->assertStringNotContainsString('Activa', $inactive);

        $program = (string) $alpha['program']->public_id;
        $combined = (string) $this->csvContent($this->exportCsv(
            $admin,
            'movements',
            'program='.$program.'&movement=earn&status=active',
        ));
        $this->assertStringContainsString('Activa', $combined);
        $this->assertStringNotContainsString('Inactiva', $combined);
        $this->assertStringNotContainsString('Vencimientos', $combined);

        $expirations = (string) $this->csvContent($this->exportCsv($admin, 'movements', 'movement=expire'));
        $this->assertStringContainsString('Vencimientos', $expirations);
        $this->assertStringNotContainsString('Acumulaciones', $expirations);
    }

    public function test_exportaciones_estan_aisladas_por_tenant_y_requieren_permisos(): void
    {
        $admin = $this->setupAdmin();
        $own = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Propia', 'last_name' => 'Exportación'],
        ]);
        $this->earn($own, 100);

        app(TenantContext::class)->clear();
        $otherTenant = $this->createTenant('Otra EXPORT', 'otra-'.Str::lower(Str::random(6)));
        app(TenantContext::class)->setTenant($admin['tenant']);

        $foreign = $this->setupClient($otherTenant, [
            'customer' => ['first_name' => 'Foránea', 'last_name' => 'Exportación'],
        ]);
        $this->earn($foreign, 999);

        $content = (string) $this->csvContent($this->exportCsv($admin, 'account_balances'));
        $this->assertStringContainsString('Propia', $content);
        $this->assertStringNotContainsString('Foránea', $content);
        $this->assertStringNotContainsString('999', $content);

        $staff = $this->createMember($admin['tenant'], 'staff');
        $this->actingAsTenant($staff, $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/analytics/export?report=summary&format=csv'))
            ->assertForbidden();
    }

    public function test_parametros_manipulados_y_path_traversal_son_rechazados(): void
    {
        $admin = $this->setupAdmin();

        $this->exportRaw($admin, 'report=..%2F..%2Fetc%2Fpasswd&format=csv', true)
            ->assertStatus(422)
            ->assertJsonValidationErrors('report');

        $this->exportRaw($admin, 'report=summary&format=php', true)
            ->assertStatus(422)
            ->assertJsonValidationErrors('format');

        $this->exportRaw($admin, 'report=all&format=csv', true)
            ->assertStatus(422)
            ->assertJsonValidationErrors('format');

        $response = $this->exportCsv($admin, 'summary');
        $disposition = (string) $response->headers->get('Content-Disposition');

        $this->assertStringNotContainsString('..', $disposition);
        $this->assertStringContainsString('mb-barber-lealtad-resumen-cuentas-', $disposition);
    }

    public function test_formulas_y_secretos_no_se_exponen_en_csv_ni_xlsx(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => '=SUM(1+1)', 'last_name' => 'Fórmula'],
            'secret' => 'SECRETO-EXPORT-01',
        ]);
        $this->earn($client, 90);

        $csv = $this->csvContent($this->exportCsv($admin, 'account_balances'));
        $this->assertStringContainsString("'=SUM(1+1)", $csv);
        $this->assertStringNotContainsString('SECRETO-EXPORT-01', $csv);

        $contents = $this->xlsxContents($this->exportXlsx($admin, 'account_balances'));
        $sheet = $contents['xl/worksheets/sheet1.xml'];

        $this->assertStringContainsString("'=SUM(1+1)", $sheet);
        $this->assertStringNotContainsString('<f', $sheet);
        $this->assertStringNotContainsString('<v>SECRETO-EXPORT-01</v>', implode('', $contents));
        $this->assertStringNotContainsString('token_hash', implode('', $contents));
        $this->assertStringNotContainsString('idempotency_key', implode('', $contents));
    }

    public function test_limite_maximo_de_registros_devuelve_un_mensaje_seguro(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant']);
        $this->earn($client, 5);

        $rows = [];

        for ($index = 1; $index <= 5001; $index++) {
            $rows[] = [
                'public_id' => (string) Str::ulid(),
                'tenant_id' => $admin['tenant']->id,
                'account_id' => $client['account']->id,
                'idempotency_key' => 'limite-'.$index,
                'delta_points' => 1,
                'delta_visits' => 0,
                'source_type' => 'sale',
                'source_id' => null,
                'reason' => 'Prueba de límite',
                'metadata' => json_encode(['movement_type' => 'sale.earn'], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ];

            if (count($rows) === 250) {
                DB::table('loyalty_ledger_entries')->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('loyalty_ledger_entries')->insert($rows);
        }

        $response = $this->exportCsv($admin, 'movements', '', true);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'La exportación supera el límite de 5.000 registros. Reduce el rango o aplica filtros.');
        $this->assertNull($response->headers->get('Content-Disposition'));
    }

    public function test_reportes_vacios_y_programas_desactivados(): void
    {
        $admin = $this->setupAdmin();

        $empty = $this->csvRows($this->exportCsv($admin, 'account_balances'));
        $headerIndex = $this->headerIndex($empty, 'Cliente');
        $this->assertNotNull($headerIndex);
        $this->assertCount($headerIndex + 1, $empty);

        $inactive = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Inactiva', 'last_name' => 'Programa'],
            'program_name' => 'Programa desactivado',
        ]);
        $this->earn($inactive, 40);
        $inactive['program']->forceFill(['is_active' => false])->save();

        $activeOnly = (string) $this->csvContent($this->exportCsv($admin, 'account_balances', 'status=active'));
        $this->assertStringNotContainsString('Inactiva', $activeOnly);

        $inactiveOnly = (string) $this->csvContent($this->exportCsv($admin, 'account_balances', 'status=inactive'));
        $this->assertStringContainsString('Inactiva', $inactiveOnly);
    }

    public function test_export_no_modifica_ledger_lotes_ni_cuentas(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant']);
        $this->earn($client, 70);

        $entries = fn (): array => LoyaltyLedgerEntry::query()
            ->where('account_id', $client['account']->id)
            ->orderBy('id')
            ->pluck('idempotency_key')
            ->all();
        $lots = fn (): int => LoyaltyPointLot::query()
            ->where('account_id', $client['account']->id)
            ->count();
        $accounts = fn (): int => LoyaltyAccount::query()
            ->where('tenant_id', $admin['tenant']->id)
            ->count();

        $entriesBefore = $entries();
        $lotsBefore = $lots();
        $accountsBefore = $accounts();

        $this->exportCsv($admin, 'summary')->assertOk();
        $this->exportXlsx($admin, 'movements')->assertOk();
        $this->exportXlsx($admin, 'all')->assertOk();

        $this->assertSame($entriesBefore, $entries());
        $this->assertSame($lotsBefore, $lots());
        $this->assertSame($accountsBefore, $accounts());
    }

    private function setupAdmin(): array
    {
        app(TenantContext::class)->clear();

        $tenant = $this->createTenant('Barbería exportadora', 'exporta-'.Str::lower(Str::random(6)));
        $admin = $this->createMember($tenant, 'owner');
        app(TenantContext::class)->setTenant($tenant);

        return ['tenant' => $tenant, 'admin' => $admin];
    }

    private function setupClient(Tenant $tenant, array $options = []): array
    {
        app(TenantContext::class)->setTenant($tenant);

        $customer = Customer::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'user_id' => null,
        ], (array) ($options['customer'] ?? [])));
        $secret = (string) ($options['secret'] ?? ('mbc-'.Str::ulid()));
        $card = LoyaltyCard::query()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'token_hash' => hash('sha256', $secret),
            'token_hint' => substr($secret, -4),
        ]);
        $program = LoyaltyProgram::query()->create([
            'tenant_id' => $tenant->id,
            'name' => (string) ($options['program_name'] ?? 'Programa de exportación'),
            'code' => 'pts-'.Str::lower(Str::random(8)),
            'description' => null,
            'is_active' => (bool) ($options['program_active'] ?? true),
            'points_expiry_months' => 12,
            'points_rule_version' => 'v1',
            'points_rate_num' => 10,
            'points_rate_den' => 100,
        ]);
        $account = LoyaltyAccount::query()->create([
            'tenant_id' => $tenant->id,
            'card_id' => $card->id,
            'program_id' => $program->id,
        ]);

        return [
            'tenant' => $tenant,
            'customer' => $customer,
            'secret' => $secret,
            'card' => $card,
            'program' => $program,
            'account' => $account,
        ];
    }

    private function earn(array $context, int $points): LoyaltyLedgerEntry
    {
        app(TenantContext::class)->setTenant($context['tenant']);

        $source = 'sale-'.Str::ulid();
        $operation = new LoyaltyOperation(
            (int) $context['tenant']->id,
            LoyaltyOperation::SOURCE_SALE,
            $source,
            'sale:'.$source.':earn',
            true,
            true,
            $points * 100,
            0,
            0,
            0,
            0,
            0,
            'MXN',
            now()->toDateString(),
            'UTC',
            10,
            100,
            12,
            'v1',
        );

        return $this->engine()->earn($context['account'], $operation);
    }

    private function refund(array $context, int $refundPoints): LoyaltyLedgerEntry
    {
        app(TenantContext::class)->setTenant($context['tenant']);

        $original = LoyaltyLedgerEntry::query()
            ->where('account_id', $context['account']->id)
            ->where('delta_points', '>', 0)
            ->orderByDesc('id')
            ->firstOrFail();

        $reversal = new LoyaltyReversal(
            (int) $context['tenant']->id,
            (string) $original->public_id,
            'reverse-'.Str::ulid(),
            LoyaltyOperation::SOURCE_REFUND,
            (string) $original->metadata['source_public_id'],
            $refundPoints * 100,
            now()->toDateString(),
            'UTC',
            false,
        );

        return $this->engine()->reverse($context['account'], $reversal);
    }

    private function expire(array $context, int $points): LoyaltyLedgerEntry
    {
        $earn = $this->earn($context, $points);
        $lot = LoyaltyPointLot::query()
            ->where('account_id', $context['account']->id)
            ->where('ledger_entry_id', $earn->id)
            ->firstOrFail();

        $expiration = $this->engine()->expire($lot, now()->addYear()->addDay()->toDateString());
        $this->assertNotNull($expiration);

        return $expiration;
    }

    private function engine(): LoyaltyLedgerEngine
    {
        return new LoyaltyLedgerEngine(new class implements PointsCalculator
        {
            public function calculate(LoyaltyOperation $operation, int $eligibleMinor): LoyaltyCalculation
            {
                return new LoyaltyCalculation(intdiv($eligibleMinor, 100), 1);
            }
        });
    }

    private function exportQuery(string $report, string $format, string $extra = ''): string
    {
        $query = 'date_from='.now()->subDays(2)->toDateString()
            .'&date_to='.now()->addDay()->toDateString()
            .'&report='.$report
            .'&format='.$format;

        return $extra === '' ? $query : $query.'&'.$extra;
    }

    private function exportCsv(array $admin, string $report = 'summary', string $extra = '', bool $json = false): TestResponse
    {
        return $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get(
                $this->tenantPath($admin['tenant'], 'loyalty/analytics/export?'.$this->exportQuery($report, 'csv', $extra)),
                $json ? ['Accept' => 'application/json'] : [],
            );
    }

    private function exportXlsx(array $admin, string $report = 'summary', string $extra = ''): TestResponse
    {
        return $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/analytics/export?'.$this->exportQuery($report, 'xlsx', $extra)));
    }

    private function exportRaw(array $admin, string $query, bool $json = false): TestResponse
    {
        return $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get(
                $this->tenantPath($admin['tenant'], 'loyalty/analytics/export?'.$query),
                $json ? ['Accept' => 'application/json'] : [],
            );
    }

    private function openIndex(array $admin): TestResponse
    {
        return $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/analytics?'.$this->exportQuery('summary', 'csv')));
    }

    private function indexKpis(array $admin): array
    {
        $page = $this->openIndex($admin)->viewData('page');

        return (array) $page['props']['kpis'];
    }

    private function csvContent(TestResponse $response): string
    {
        return (string) $response->streamedContent();
    }

    private function csvRows(TestResponse $response): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $this->csvContent($response)) ?? '';
        $handle = fopen('php://temp', 'w+');
        $rows = [];

        if ($handle === false) {
            return $rows;
        }

        fwrite($handle, $content);
        rewind($handle);

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function csvValue(array $rows, string $label): ?string
    {
        foreach ($rows as $row) {
            if (($row[0] ?? null) === $label) {
                return (string) ($row[1] ?? '');
            }
        }

        return null;
    }

    private function headerIndex(array $rows, string $label): ?int
    {
        foreach ($rows as $index => $row) {
            if (($row[0] ?? null) === $label) {
                return $index;
            }
        }

        return null;
    }

    private function xlsxContents(TestResponse $response): array
    {
        $file = $response->baseResponse->getFile();
        $path = $file->getPathname();
        $zip = new ZipArchive;
        $contents = [];

        $this->assertFileExists($path);
        $this->assertTrue($zip->open($path) === true);

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);

                if ($name !== false) {
                    $contents[$name] = (string) $zip->getFromIndex($index);
                }
            }
        } finally {
            $zip->close();
            @unlink($path);
        }

        return $contents;
    }
}
