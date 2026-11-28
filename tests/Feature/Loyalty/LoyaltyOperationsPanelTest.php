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
use App\Support\Loyalty\PointsCalculator;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class LoyaltyOperationsPanelTest extends TestCase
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

    public function test_usuario_autorizado_consulta_resumen_y_cuentas_reales(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Ana', 'last_name' => 'Loyalty'],
        ]);
        $this->earn($client, 250);

        $this->openIndex($admin)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyOperations/Index')
                ->where('available', true)
                ->where('summary.cards', 1)
                ->where('summary.accounts', 1)
                ->where('summary.available_points', 250)
                ->where('summary.expiring_points', 250)
                ->has('accounts.data', 1)
                ->where('accounts.data.0.customer_name', 'Ana Loyalty')
                ->where('accounts.data.0.status', 'active')
                ->where('accounts.data.0.summary.available_points', 250));
    }

    public function test_usuario_sin_permisos_no_puede_consultar_el_panel(): void
    {
        $admin = $this->setupAdmin();
        $staff = $this->createMember($admin['tenant'], 'staff');

        $this->actingAsTenant($staff, $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/operations'))
            ->assertForbidden();
    }

    public function test_panel_esta_aislado_por_tenant(): void
    {
        $admin = $this->setupAdmin();
        $own = $this->setupClient($admin['tenant']);
        $this->earn($own, 100);

        app(TenantContext::class)->clear();
        $otherTenant = $this->createTenant('Otra Barbería', 'otra-'.Str::lower(Str::random(6)));
        app(TenantContext::class)->setTenant($admin['tenant']);

        $foreign = $this->setupClient($otherTenant, [
            'customer' => ['first_name' => 'Foráneo', 'last_name' => 'Loyalty'],
        ]);
        $this->earn($foreign, 999);

        $this->openIndex($admin)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.cards', 1)
                ->where('summary.available_points', 100)
                ->has('accounts.data', 1)
                ->where('accounts.data.0.customer_name', $own['customer']->full_name));

        $this->openIndex($admin, '?q=Foráneo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.total', 0)
                ->where('summary.available_points', 100));

        $this->openAccount($admin, $foreign['account'])->assertNotFound();
    }

    public function test_la_busqueda_esta_limitada_a_los_clientes_del_tenant_actual(): void
    {
        $admin = $this->setupAdmin();
        $own = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Visible', 'last_name' => 'Uno'],
        ]);
        $this->earn($own, 100);

        $foreign = $this->setupClient($admin['tenant'], [
            'customer' => ['first_name' => 'Oculto', 'last_name' => 'Dos'],
        ]);
        $this->earn($foreign, 999);

        $this->openIndex($admin, '?q=Oculto')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.total', 1)
                ->where('accounts.data.0.customer_name', $foreign['customer']->full_name)
                ->where('summary.available_points', 1099));

        $this->openAccount($admin, $foreign['account'])->assertOk();
    }

    public function test_detalle_muestra_saldo_movimientos_y_lotes_del_ledger(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant']);
        $this->earn($client, 120);

        $this->openAccount($admin, $client['account'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyOperations/Show')
                ->where('account.status', 'active')
                ->where('account.program.name', 'Programa operativo')
                ->where('summary.available_points', 120)
                ->where('summary.expiring_points', 120)
                ->where('history.total', 1)
                ->where('history.data.0.type', 'Acumulación')
                ->where('history.data.0.credited_points', 120)
                ->where('lots.total', 1));
    }

    public function test_detalle_separa_lotes_proximos_a_vencer_y_vencidos(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant']);
        $this->earn($client, 150, now()->toDateString());
        $this->earn($client, 80, now()->toDateString());

        $lots = LoyaltyPointLot::query()
            ->where('account_id', $client['account']->id)
            ->orderBy('id')
            ->get();

        $this->engine()->expire($lots->first(), now()->addMonths(2)->toDateString());

        $this->openAccount($admin, $client['account'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.available_points', 80)
                ->where('summary.expired_points', 150)
                ->where('history.total', 3));

        $this->openAccount($admin, $client['account'], '?lot=expired')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lots.total', 1)
                ->where('lots.data.0.expiry_state', 'expired')
                ->where('lots.data.0.remaining_points', 0));
    }

    public function test_cuentas_sin_tarjeta_sin_cuenta_y_sin_movimientos_son_estados_reales(): void
    {
        $admin = $this->setupAdmin();

        $this->setupClient($admin['tenant'], ['card' => false]);
        $this->setupClient($admin['tenant'], ['account' => false]);
        $withoutMovements = $this->setupClient($admin['tenant']);

        $this->openIndex($admin)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.cards', 2)
                ->where('summary.accounts', 1)
                ->where('summary.cards_without_account', 1)
                ->where('summary.available_points', 0)
                ->has('accounts.data', 2));

        $this->openAccount($admin, $withoutMovements['account'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.available_points', 0)
                ->where('history.total', 0)
                ->where('lots.total', 0));
    }

    public function test_programa_desactivado_se_muestra_como_estado_de_consulta(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant'], ['program_active' => false]);

        $this->openIndex($admin, '?status=inactive')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.total', 1)
                ->where('accounts.data.0.status', 'inactive')
                ->where('accounts.data.0.program.active', false)
                ->where('accounts.data.0.summary.available_points', 0));

        $this->openAccount($admin, $client['account'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('account.status', 'inactive')
                ->where('account.program.active', false));
    }

    public function test_filtros_y_paginacion_son_del_servidor(): void
    {
        $admin = $this->setupAdmin();

        foreach (range(1, 20) as $index) {
            $this->setupClient($admin['tenant'], [
                'customer' => ['first_name' => 'Cliente'.Str::padLeft((string) $index, 2, '0')],
            ]);
        }

        $this->openIndex($admin, '?status=active&per_page=15&page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'active')
                ->where('filters.per_page', 15)
                ->where('accounts.current_page', 2)
                ->where('accounts.last_page', 2)
                ->where('accounts.total', 20)
                ->has('accounts.data', 5));

        $this->openIndex($admin, '?q=Cliente07')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.total', 1)
                ->where('accounts.data.0.customer_name', fn (string $name): bool => str_starts_with($name, 'Cliente07')));
    }

    public function test_una_consulta_no_modifica_ledger_ni_lotes(): void
    {
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant']);
        $this->earn($client, 70);

        $entryQuery = fn () => LoyaltyLedgerEntry::query()
            ->where('account_id', $client['account']->id);
        $lotQuery = fn () => LoyaltyPointLot::query()
            ->where('account_id', $client['account']->id);

        $entriesBefore = $entryQuery()->count();
        $lotsBefore = $lotQuery()->count();
        $keysBefore = $entryQuery()->orderBy('id')->pluck('idempotency_key')->all();

        $this->openIndex($admin)->assertOk();
        $this->openAccount($admin, $client['account'])->assertOk();

        $this->assertSame($entriesBefore, $entryQuery()->count());
        $this->assertSame($lotsBefore, $lotQuery()->count());
        $this->assertSame($keysBefore, $entryQuery()->orderBy('id')->pluck('idempotency_key')->all());
    }

    public function test_no_expone_tokens_hashes_ni_identificadores_internos(): void
    {
        $secret = 'SUPERSECRETO-OPERATIVO-99';
        $admin = $this->setupAdmin();
        $client = $this->setupClient($admin['tenant'], ['secret' => $secret]);
        $this->earn($client, 60);

        $response = $this->openAccount($admin, $client['account'])->assertOk();
        $content = (string) $response->getContent();
        $pageData = $response->viewData('page');
        $propsJson = (string) json_encode($pageData['props']);

        $this->assertStringNotContainsString($secret, $content);
        $this->assertStringNotContainsString(hash('sha256', $secret), $content);
        $this->assertStringNotContainsString((string) $client['card']->public_id, $content);

        foreach ([
            'token_hash',
            'customer_id',
            'card_id',
            'program_id',
            'account_id',
            'ledger_entry_id',
            'idempotency_key',
            'metadata',
            'merged_customer_ids',
            'pending_points',
        ] as $key) {
            $this->assertStringNotContainsString('"'.$key.'"', $propsJson);
        }
    }

    private function setupAdmin(): array
    {
        app(TenantContext::class)->clear();

        $tenant = $this->createTenant('Barbería operativa', 'operativa-'.Str::lower(Str::random(6)));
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
        $card = null;
        $program = null;
        $account = null;

        if (($options['card'] ?? true) === true) {
            $card = LoyaltyCard::query()->create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'token_hash' => hash('sha256', $secret),
                'token_hint' => substr($secret, -4),
            ]);
        }

        if (($options['account'] ?? true) === true && $card !== null) {
            $program = LoyaltyProgram::query()->create([
                'tenant_id' => $tenant->id,
                'name' => (string) ($options['program_name'] ?? 'Programa operativo'),
                'code' => 'pts-'.Str::lower(Str::random(8)),
                'description' => null,
                'is_active' => (bool) ($options['program_active'] ?? true),
                'points_expiry_months' => 1,
                'points_rule_version' => 'v1',
                'points_rate_num' => 10,
                'points_rate_den' => 100,
            ]);

            $account = LoyaltyAccount::query()->create([
                'tenant_id' => $tenant->id,
                'card_id' => $card->id,
                'program_id' => $program->id,
            ]);
        }

        return [
            'tenant' => $tenant,
            'customer' => $customer,
            'secret' => $secret,
            'card' => $card,
            'program' => $program,
            'account' => $account,
        ];
    }

    private function earn(array $context, int $points, ?string $businessDate = null): LoyaltyLedgerEntry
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
            $businessDate ?? now()->toDateString(),
            'UTC',
            10,
            100,
            1,
            'v1',
        );

        return $this->engine()->earn($context['account'], $operation);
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
        return $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/operations'.$query));
    }

    private function openAccount(array $admin, LoyaltyAccount $account, string $query = ''): TestResponse
    {
        return $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'loyalty/accounts/'.$account->public_id.$query));
    }
}
