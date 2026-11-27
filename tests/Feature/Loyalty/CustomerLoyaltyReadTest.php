<?php

namespace Tests\Feature\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Loyalty\LoyaltyLedgerEngine;
use App\Support\Loyalty\LoyaltyCalculation;
use App\Support\Loyalty\LoyaltyOperation;
use App\Support\Loyalty\LoyaltyRuleSnapshot;
use App\Support\Loyalty\PointsCalculator;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class CustomerLoyaltyReadTest extends TestCase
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

    public function test_cliente_autenticado_consulta_su_saldo(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 250);

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Shop')
                ->where('loyalty.status', 'ready')
                ->where('loyalty.program.name', 'Programa prueba')
                ->where('loyalty.program.active', true)
                ->where('loyalty.summary.available_points', 250));
    }

    public function test_cliente_consulta_su_historial(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 120);

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Shop')
                ->where('loyalty.history.total', 1)
                ->where('loyalty.history.data.0.type', 'Acumulación')
                ->where('loyalty.history.data.0.description', 'Puntos obtenidos por un servicio realizado.')
                ->where('loyalty.history.data.0.credited_points', 120)
                ->where('loyalty.history.data.0.debited_points', 0));
    }

    public function test_cliente_sin_tarjeta(): void
    {
        $context = $this->setupCustomer(['card' => false]);

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Shop')
                ->where('loyalty.status', 'no_card')
                ->where('loyalty.summary', null)
                ->where('loyalty.history.total', 0));
    }

    public function test_cliente_sin_cuenta(): void
    {
        $context = $this->setupCustomer(['account' => false]);

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Shop')
                ->where('loyalty.status', 'no_account')
                ->where('loyalty.summary', null));
    }

    public function test_cliente_sin_movimientos(): void
    {
        $context = $this->setupCustomer();

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Shop')
                ->where('loyalty.status', 'ready')
                ->where('loyalty.summary.available_points', 0)
                ->where('loyalty.history.total', 0)
                ->where('loyalty.history.data', []));
    }

    public function test_cliente_con_saldo_cero(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 80);
        $lot = LoyaltyPointLot::query()
            ->where('account_id', $context['account']->id)
            ->firstOrFail();

        $this->engine()->expire($lot, now()->addMonths(2)->toDateString());

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.summary.available_points', 0)
                ->where('loyalty.summary.historical_points', 80)
                ->where('loyalty.summary.expired_points', 80));
    }

    public function test_cliente_con_puntos_proximos_a_vencer(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 150, now()->toDateString());

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.summary.expiring_points', 150)
                ->where('loyalty.summary.nearest_expiration_date', fn (?string $date): bool => $date !== null));
    }

    public function test_cliente_no_puede_consultar_otro_customer_id(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 100);
        $foreign = $this->setupCustomer([], $context['tenant']);
        $this->earn($foreign, 999);

        $this->open($context, ['customer_id' => $foreign['customer']->id])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.summary.available_points', 100));
    }

    public function test_cliente_no_puede_consultar_otra_tarjeta(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 100);
        $foreign = $this->setupCustomer([], $context['tenant']);
        $this->earn($foreign, 999);

        $this->open($context, ['card_id' => $foreign['card']->id])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.summary.available_points', 100));
    }

    public function test_cliente_no_puede_consultar_otro_tenant(): void
    {
        $context = $this->setupCustomer();
        app(TenantContext::class)->clear();
        $other = $this->createTenant('Otra Barbería', 'otra-barberia-98');
        app(TenantContext::class)->setTenant($context['tenant']);

        $this->actingAs($context['user'], 'customer')
            ->get('/mi-cuenta/tiendas/'.$other->slug)
            ->assertNotFound();
    }

    public function test_manipulacion_de_url_y_parametros_no_cambia_la_propiedad(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 100);
        $foreign = $this->setupCustomer([], $context['tenant']);
        $this->earn($foreign, 999);

        $this->open($context, [
            'tenant_id' => $foreign['tenant']->id,
            'customer_public_id' => $foreign['customer']->public_id,
            'card_public_id' => $foreign['card']->public_id,
        ])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.summary.available_points', 100));
    }

    public function test_programa_desactivado_se_muestra_como_estado_de_consulta(): void
    {
        $context = $this->setupCustomer(['program_active' => false]);

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.status', 'program_inactive')
                ->where('loyalty.program.active', false)
                ->where('loyalty.summary.available_points', 0));
    }

    public function test_datos_incoherentes_se_muestran_como_no_disponibles(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 50);

        $snapshot = new LoyaltyRuleSnapshot(
            'v1',
            10,
            100,
            1,
            'UTC',
            now()->toDateString(),
            'floor',
            'MXN',
        );

        LoyaltyLedgerEntry::query()->create([
            'tenant_id' => $context['tenant']->id,
            'account_id' => $context['account']->id,
            'idempotency_key' => 'inconsistente-'.Str::ulid(),
            'delta_points' => 5,
            'delta_visits' => 0,
            'source_type' => 'adjustment',
            'reason' => 'Prueba de consistencia',
            'metadata' => [
                'idempotency_fingerprint' => 'fingerprint-'.Str::ulid(),
                'movement_type' => 'adjustment.credit',
                'rule_snapshot' => $snapshot->toArray(),
            ],
        ]);

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.status', 'unavailable')
                ->where('loyalty.summary', null));
    }

    public function test_historial_usa_paginacion_del_servidor(): void
    {
        $context = $this->setupCustomer();

        foreach (range(1, 12) as $index) {
            $this->earn($context, $index);
        }

        $this->open($context, ['page' => 2])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.history.current_page', 2)
                ->where('loyalty.history.per_page', 8)
                ->where('loyalty.history.total', 12)
                ->where('loyalty.history.last_page', 2)
                ->has('loyalty.history.data', 4));
    }

    public function test_una_consulta_no_modifica_el_ledger(): void
    {
        $context = $this->setupCustomer();
        $this->earn($context, 70);

        $entriesBefore = LoyaltyLedgerEntry::query()->where('account_id', $context['account']->id)->count();
        $lotsBefore = LoyaltyPointLot::query()->where('account_id', $context['account']->id)->count();
        $keysBefore = LoyaltyLedgerEntry::query()
            ->where('account_id', $context['account']->id)
            ->orderBy('id')
            ->pluck('idempotency_key')
            ->all();

        $this->open($context)->assertOk();

        $this->assertSame($entriesBefore, LoyaltyLedgerEntry::query()->where('account_id', $context['account']->id)->count());
        $this->assertSame($lotsBefore, LoyaltyPointLot::query()->where('account_id', $context['account']->id)->count());
        $this->assertSame($keysBefore, LoyaltyLedgerEntry::query()
            ->where('account_id', $context['account']->id)
            ->orderBy('id')
            ->pluck('idempotency_key')
            ->all());
    }

    public function test_no_expone_tokens_hashes_ni_identificadores_internos(): void
    {
        $secret = 'SUPERSECRETO-98';
        $context = $this->setupCustomer(['secret' => $secret]);
        $entry = $this->earn($context, 60);

        $response = $this->open($context)->assertOk();
        $content = $response->getContent();
        $pageData = $response->viewData('page');
        $loyaltyJson = (string) json_encode($pageData['props']['loyalty']);

        $this->assertStringNotContainsString($secret, $content);
        $this->assertStringNotContainsString(hash('sha256', $secret), $content);
        $this->assertStringNotContainsString((string) $context['card']->public_id, $content);
        $this->assertStringNotContainsString((string) $context['account']->public_id, $content);
        $this->assertStringNotContainsString((string) $entry->public_id, $content);

        foreach ([
            'account_id',
            'card_id',
            'customer_id',
            'idempotency_key',
            'metadata',
            'public_id',
            'source_id',
            'token_hash',
        ] as $key) {
            $this->assertStringNotContainsString('"'.$key.'"', $loyaltyJson);
        }
    }

    public function test_usuario_con_rol_staff_solo_ve_su_propio_perfil_de_cliente(): void
    {
        $context = $this->setupCustomer();
        $this->addMember($context['tenant'], $context['user'], 'owner');
        $this->earn($context, 110);

        $this->open($context)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('loyalty.summary.available_points', 110)
                ->where('profile.full_name', $context['customer']->full_name));
    }

    private function setupCustomer(array $options = [], ?Tenant $tenant = null): array
    {
        $tenant = $tenant ?? $this->createTenant('Barbería Cliente', 'barberia-cliente-'.Str::lower(Str::random(6)));
        $user = User::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        app(TenantContext::class)->setTenant($tenant);

        $secret = (string) ($options['secret'] ?? ('mbc-'.Str::ulid()));
        $card = null;
        $program = null;
        $account = null;

        if ($options['card'] ?? true) {
            $card = LoyaltyCard::query()->create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customer->id,
                'token_hash' => hash('sha256', $secret),
                'token_hint' => substr($secret, -4),
            ]);
        }

        if (($options['account'] ?? true) && $card !== null) {
            $program = LoyaltyProgram::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Programa prueba',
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
            'user' => $user,
            'customer' => $customer,
            'card' => $card,
            'program' => $program,
            'account' => $account,
        ];
    }

    private function earn(array $context, int $points, ?string $businessDate = null): LoyaltyLedgerEntry
    {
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

    private function open(array $context, array $query = []): TestResponse
    {
        $url = '/mi-cuenta/tiendas/'.$context['tenant']->slug;

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $this->actingAs($context['user'], 'customer')->get($url);
    }
}
