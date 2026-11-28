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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class LoyaltyAnalyticsReportTest extends TestCase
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

    public function test_owner_consulta_indicadores_reales_y_sin_puntos_pendientes(): void
    {
        $admin = $this->setupAdmin();
        $ana = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Ana', 'last_name' => 'Analítica'],
            'secret' => 'SECRETO-REPORTE-01',
        ]);
        $this->earn($ana, 250);
        $this->refund($ana, 50);

        $anaLot = LoyaltyPointLot::query()
            ->where('account_id', $ana['account']->id)
            ->whereIn('status', [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED])
            ->firstOrFail();
        DB::table('loyalty_point_lots')
            ->where('id', $anaLot->id)
            ->update(['expires_at' => now()->addDays(10)->endOfDay()]);

        $bruno = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Bruno', 'last_name' => 'Analítica'],
        ]);
        $this->expire($bruno, 120);
        $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Clara', 'last_name' => 'Sin movimientos'],
        ]);

        $response = $this->openIndex($admin);

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyAnalytics/Index')
                ->where('available', true)
                ->where('kpis.accounts', 3)
                ->where('kpis.accounts_with_activity', 2)
                ->where('kpis.accounts_without_activity', 1)
                ->where('kpis.available_points', 200)
                ->where('kpis.earned_points', 370)
                ->where('kpis.expired_points', 120)
                ->where('kpis.reverted_points', 50)
                ->where('kpis.expiring_points', 200)
                ->where('kpis.expiring_accounts', 1)
                ->where('kpis.pending_points', null)
                ->where('kpis.pending_points_status', 'not_available')
                ->where('series.granularity', 'day')
                ->where('movements.total', 4)
                ->has('movement_types', 6)
                ->has('programs', 3)
                ->where('options.per_page', [15, 25, 50]));

        $pageData = $response->viewData('page');
        $propsJson = (string) json_encode($pageData['props']);

        $this->assertStringNotContainsString('SECRETO-REPORTE-01', (string) $response->getContent());
        $this->assertStringNotContainsString(hash('sha256', 'SECRETO-REPORTE-01'), $propsJson);

        foreach ([
            'token_hash',
            'idempotency_key',
            'metadata',
            'customer_id',
            'card_id',
            'account_id',
            'program_id',
            'ledger_entry_id',
            'lots',
            'pendingPoints',
        ] as $key) {
            $this->assertStringNotContainsString('"'.$key.'"', $propsJson);
        }
    }

    public function test_usuario_sin_permisos_no_puede_consultar_el_reporte(): void
    {
        $admin = $this->setupAdmin();
        $staff = $this->createMember($admin['tenant'], 'staff');

        $this->actingAsTenant($staff, $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/analytics'))
            ->assertForbidden();
    }

    public function test_reporte_esta_aislado_por_tenant(): void
    {
        $admin = $this->setupAdmin();
        $own = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Propia', 'last_name' => 'Analítica'],
        ]);
        $this->earn($own, 100);

        app(TenantContext::class)->clear();
        $otherTenant = $this->createTenant('Otra Barbería', 'otra-'.Str::lower(Str::random(6)));
        app(TenantContext::class)->setTenant($admin['tenant']);

        $foreign = $this->setupClient($otherTenant, [
            'customer' => ['first_name' => 'Foránea', 'last_name' => 'Analítica'],
        ]);
        $this->earn($foreign, 999);

        $this->openIndex($admin)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.accounts', 1)
                ->where('kpis.available_points', 100)
                ->where('movements.total', 1));
    }

    public function test_filtros_y_paginacion_son_del_servidor_y_se_saneamiento(): void
    {
        $admin = $this->setupAdmin();

        foreach (range(1, 20) as $index) {
            $client = $this->setupClient($admin['tenant'], [
                'customer' => ['first_name' => 'Cliente'.Str::padLeft((string) $index, 2, '0')],
            ]);
            $this->earn($client, 10);
        }

        $this->openIndex($admin, 'per_page=15&page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.per_page', 15)
                ->where('movements.current_page', 2)
                ->where('movements.last_page', 2)
                ->where('movements.total', 20)
                ->has('movements.data', 5));

        $this->openIndex($admin, 'movement=expire')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.movement', 'expire')
                ->where('movements.total', 0)
                ->where('kpis.earned_points', 0));

        $this->openIndex($admin, 'movement=invalido&program=***&status=invalido&per_page=999')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.movement', 'all')
                ->where('filters.program', 'all')
                ->where('filters.status', 'all')
                ->where('filters.per_page', 15));

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/analytics?date_from=2025-01-01&date_to=2026-12-31'))
            ->assertSessionHasErrors('date_to');
    }

    public function test_consulta_no_modifica_ledger_ni_lotes(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant']);
        $this->earn($client, 70);

        $entries = fn () => LoyaltyLedgerEntry::query()
            ->where('account_id', $client['account']->id)
            ->orderBy('id')
            ->pluck('idempotency_key')
            ->all();
        $lots = fn () => LoyaltyPointLot::query()
            ->where('account_id', $client['account']->id)
            ->count();

        $entriesBefore = $entries();
        $lotsBefore = $lots();

        $this->openIndex($admin)->assertOk();
        $this->openIndex($admin, 'movement=earn')->assertOk();

        $this->assertSame($entriesBefore, $entries());
        $this->assertSame($lotsBefore, $lots());
    }

    private function setupAdmin(): array
    {
        app(TenantContext::class)->clear();

        $tenant = $this->createTenant('Barbería analítica', 'analitica-'.Str::lower(Str::random(6)));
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
            'name' => (string) ($options['program_name'] ?? 'Programa analítico'),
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

    private function openIndex(array $admin, string $query = ''): TestResponse
    {
        $base = 'date_from='.now()->subDays(2)->toDateString().'&date_to='.now()->addDay()->toDateString();
        $query = ltrim($query, '?');

        return $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/analytics?'.$base.($query !== '' ? '&'.$query : '')));
    }
}
