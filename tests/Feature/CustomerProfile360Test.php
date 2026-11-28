<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyProgram;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Loyalty\LoyaltyLedgerEngine;
use App\Support\Loyalty\LoyaltyCalculation;
use App\Support\Loyalty\LoyaltyOperation;
use App\Support\Loyalty\PointsCalculator;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class CustomerProfile360Test extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_integridad_referencial_respeta_identidad_fusionada_y_tenant(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Principal');
        $merged = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Fusionado',
            'merged_into_customer_id' => $customer->id,
        ]);
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);

        $this->appointment($tenant, $merged, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDays(4));

        $other = $this->createTenant('Otra barbería', 'otra-barberia-profile');
        $foreign = $this->customer($other, 'Ajeno');
        $this->appointment($other, $foreign, $this->branch($other), $this->barber($other), Appointment::STATUS_COMPLETED, now()->subDays(2));

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Customers/Profile')
                ->where('profile.customer.public_id', $customer->public_id)
                ->where('profile.customer.merged_profile_count', 1)
                ->where('profile.visits.completed', 1)
                ->where('profile.visits.total_appointments', 1));
    }

    public function test_unicidad_de_tarjeta_y_ausencia_de_tokens_en_el_payload(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Única');
        $context = $this->withLoyalty($tenant, $customer);
        $this->earn($context, 120);

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.customer.has_loyalty_card', true)
                ->where('profile.loyalty.available', true)
                ->where('profile.loyalty.status', 'ready')
                ->where('profile.loyalty.summary.available_points', 120)
                ->missing('profile.loyalty.token')
                ->missing('profile.loyalty.token_hash')
                ->missing('profile.customer.user_id'));
    }

    public function test_exactitud_de_fechas_en_zona_horaria_de_la_sucursal(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Fechas');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $last = now()->utc()->subDays(3)->setTime(18, 0);
        $next = now()->utc()->addDay()->setTime(17, 0);

        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, $last);
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_CONFIRMED, $next);

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.last_visit.date', $this->localDate($last))
                ->where('profile.visits.last_visit.time', $this->localTime($last))
                ->where('profile.visits.next_appointment.date', $this->localDate($next))
                ->where('profile.visits.next_appointment.time', $this->localTime($next))
                ->where('profile.visits.last_visit.timezone', 'America/Mexico_City'));
    }

    public function test_rangos_de_fechas_incluyen_pasado_y_futuro_sin_cruzar_tenant(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Rangos');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);

        foreach ([60, 30, 10] as $days) {
            $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDays($days));
        }

        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_CONFIRMED, now()->addDays(5));
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_PENDING, now()->addDays(40));

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.total_appointments', 5)
                ->where('profile.visits.completed', 3)
                ->where('profile.timeline.total', 5)
                ->where('profile.visits.frequency', 'Mensual')
                ->where('profile.visits.recency_days', 10));
    }

    public function test_exactitud_de_visitas_y_ausencia_de_ventas_reales(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Exacto');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);

        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDays(8));
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDays(2));
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_CANCELLED, now()->subDay());

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.completed', 2)
                ->where('profile.visits.cancelled', 1)
                ->where('profile.commercial.available', false)
                ->where('profile.commercial.metrics.completed_sales', null)
                ->where('profile.commercial.metrics.sales_total', null)
                ->where('profile.commercial.metrics.average_ticket', null)
                ->where('profile.commercial.metrics.last_purchases', []));
    }

    public function test_prevencion_de_doble_conteo_de_una_cita_con_varios_servicios(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Doble');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $service = $this->service($tenant, 'Corte');
        $other = $this->service($tenant, 'Afeitado');
        $appointment = $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDay());

        $this->line($tenant, $appointment, $service, 1);
        $this->line($tenant, $appointment, $other, 2);

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.completed', 1)
                ->where('profile.visits.total_appointments', 1)
                ->where('profile.services.total', 2)
                ->where('profile.timeline.total', 3)
                ->where('profile.timeline.data.0.type', 'servicio'));
    }

    public function test_citas_canceladas_y_no_show_no_generan_ventas_ni_reembolsos(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Estados');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);

        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDays(5));
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_CANCELLED, now()->subDays(4));
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_NO_SHOW, now()->subDays(3));

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.completed', 1)
                ->where('profile.visits.cancelled', 1)
                ->where('profile.visits.no_show', 1)
                ->where('profile.commercial.metrics.refunds', null)
                ->where('profile.commercial.metrics.discounts', null)
                ->where('profile.timeline.total', 3));
    }

    public function test_deduplicacion_de_eventos_relacionados(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Deduplicar');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $service = $this->service($tenant, 'Corte doble');
        $appointment = $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subHour());
        $this->line($tenant, $appointment, $service, 1);
        $this->line($tenant, $appointment, $service, 2);
        $context = $this->withLoyalty($tenant, $customer);
        $this->earn($context, 50);

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.timeline.total', 4)
                ->where('profile.timeline.data', fn ($events): bool => $events->pluck('key')->unique()->count() === $events->count()));
    }

    public function test_paginacion_independiente_de_historial_servicios_y_cronologia(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Paginación');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $service = $this->service($tenant, 'Corte paginado');

        for ($day = 1; $day <= 25; $day++) {
            $appointment = $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDays($day));
            $this->line($tenant, $appointment, $service, 1);
        }

        $this->open($user, $tenant, $customer, ['events_page' => 2, 'services_page' => 2])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.timeline.current_page', 2)
                ->where('profile.timeline.last_page', 5)
                ->has('profile.timeline.data', 10)
                ->where('profile.timeline.per_page', 10)
                ->where('profile.services.current_page', 2)
                ->where('profile.services.last_page', 3)
                ->has('profile.services.data', 10));
    }

    public function test_rendimiento_sin_n_plus_one_en_un_historial_moderado(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Rendimiento');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $service = $this->service($tenant, 'Corte consultas');

        for ($day = 1; $day <= 12; $day++) {
            $appointment = $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, now()->subDays($day));
            $this->line($tenant, $appointment, $service, 1);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->open($user, $tenant, $customer)->assertOk();

        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(40, $queries);
    }

    public function test_ausencia_de_datos_muestra_estados_vacios_y_no_inventa_informacion(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Vacío');

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.total_appointments', 0)
                ->where('profile.visits.last_visit', null)
                ->where('profile.visits.next_appointment', null)
                ->where('profile.visits.frequency', 'Datos insuficientes')
                ->where('profile.services.total', 0)
                ->where('profile.timeline.total', 0)
                ->where('profile.loyalty.status', 'no_card')
                ->where('profile.commercial.available', false));
    }

    public function test_consistencia_de_estados_y_preferencias_sin_ambiguedad(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Consistente');
        $branch = $this->branch($tenant, 'Sucursal Norte');
        $barber = $this->barber($tenant, 'Ana', 'López');
        $service = $this->service($tenant, 'Corte favorito');
        $done = now()->subDays(10);

        $appointment = $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_COMPLETED, $done);
        $this->line($tenant, $appointment, $service, 1);
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_CANCELLED, now()->subDay());
        $this->appointment($tenant, $customer, $branch, $barber, Appointment::STATUS_CONFIRMED, now()->addDays(2));

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.completed', 1)
                ->where('profile.visits.cancelled', 1)
                ->where('profile.visits.confirmed', 1)
                ->where('profile.visits.last_visit.date', $this->localDate($done))
                ->where('profile.visits.favorite_barber.name', 'Ana López')
                ->where('profile.visits.favorite_barber.ambiguous', false)
                ->where('profile.visits.most_visited_branch.name', 'Sucursal Norte')
                ->where('profile.visits.most_requested_services.0.name', 'Corte favorito'));
    }

    public function test_errores_de_validacion_de_parametros_y_sucursal_ajena(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Validación');
        $other = $this->createTenant('Otro tenant sucursal', 'otro-tenant-sucursal');
        $foreignBranch = $this->branch($other);
        $url = $this->tenantPath($tenant, 'customers/'.$customer->public_id);

        $this->actingAsTenant($user, $tenant)
            ->get($url.'?branch='.$foreignBranch->public_id)
            ->assertSessionHasErrors('branch');

        $this->actingAsTenant($user, $tenant)
            ->get($url.'?page=0')
            ->assertSessionHasErrors('page');

        $this->actingAsTenant($user, $tenant)
            ->get($url.'?events_page=101')
            ->assertSessionHasErrors('events_page');
    }

    public function test_acceso_no_autorizado_y_datos_de_lealtad_no_amplian_permisos(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Permisos');
        $context = $this->withLoyalty($tenant, $customer);
        $this->earn($context, 80);

        $barberRole = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'barber')
            ->firstOrFail();
        $viewPermission = Permission::query()
            ->withoutGlobalScope('tenant')
            ->where('slug', 'customers.view')
            ->firstOrFail();

        $this->assertNotNull($viewPermission);

        $barber = $this->createMember($tenant, 'barber');
        $this->open($barber, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.access.loyalty_visible', false)
                ->where('profile.loyalty.available', false)
                ->where('profile.loyalty.status', 'restricted')
                ->where('profile.loyalty.summary', null)
                ->where('profile.timeline.data', fn ($events): bool => $events->doesntContain(fn ($event): bool => $event['type'] === 'lealtad')));

        $barberRole->permissions()->detach($viewPermission->id);

        $this->open($barber, $tenant, $customer)->assertForbidden();
        $this->open($owner, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('profile.access.loyalty_visible', true));
    }

    public function test_filtro_por_sucursal_no_elimina_restricciones_de_tenant(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Sucursales');
        $north = $this->branch($tenant, 'Norte');
        $south = $this->branch($tenant, 'Sur');
        $barber = $this->barber($tenant);

        $this->appointment($tenant, $customer, $north, $barber, Appointment::STATUS_COMPLETED, now()->subDays(3));
        $this->appointment($tenant, $customer, $south, $barber, Appointment::STATUS_COMPLETED, now()->subDays(2));

        $this->open($user, $tenant, $customer, ['branch' => $north->public_id])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.access.branch_restrictions', 'none_configured')
                ->where('profile.filters.branch', $north->public_id)
                ->where('profile.visits.total_appointments', 1)
                ->where('profile.timeline.total', 1)
                ->where('profile.timeline.data.0.description', 'Cita registrada en Norte'));
    }

    public function test_integracion_frontend_backend_expone_componente_y_enlace(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Integración');

        $this->open($user, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Customers/Profile')
                ->has('profile.customer')
                ->has('profile.access')
                ->has('profile.visits')
                ->has('profile.services')
                ->has('profile.commercial')
                ->has('profile.loyalty')
                ->has('profile.timeline'));

        $this->actingAsTenant($user, $tenant)
            ->get($this->tenantPath($tenant, 'customers'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Customers/Index')
                ->where('customers.data.0.public_id', $customer->public_id));
    }

    public function test_registro_de_auditoria_no_expone_datos_sensibles(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Auditable', 'auditable@example.com');

        $this->open($user, $tenant, $customer)->assertOk();

        $log = AuditLog::query()
            ->where('tenant_id', $tenant->id)
            ->where('action', 'customer.profile.viewed')
            ->firstOrFail();

        $this->assertSame('customers', $log->module);
        $this->assertSame('success', $log->result);
        $this->assertSame((int) $customer->id, (int) $log->auditable_id);
        $this->assertSame($customer->public_id, $log->context['public_id']);
        $this->assertStringNotContainsString('auditable@example.com', json_encode($log->context));
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Barbería perfil', 'barberia-perfil-'.Str::lower(Str::random(6)));

        return [$tenant, $this->createMember($tenant)];
    }

    private function customer(Tenant $tenant, string $firstName, ?string $email = null): Customer
    {
        return Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $firstName,
            'last_name' => 'Cliente',
            'email' => $email,
            'email_normalized' => $email === null ? null : Str::lower($email),
        ]);
    }

    private function branch(Tenant $tenant, string $name = 'Sucursal Central'): Branch
    {
        return Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
        ]);
    }

    private function barber(Tenant $tenant, string $firstName = 'Luis', string $lastName = 'Gómez'): Barber
    {
        return Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ]);
    }

    private function service(Tenant $tenant, string $name): Service
    {
        return Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
        ]);
    }

    private function appointment(
        Tenant $tenant,
        Customer $customer,
        Branch $branch,
        Barber $barber,
        string $status,
        CarbonInterface $at,
    ): Appointment {
        $start = CarbonImmutable::instance($at)->utc();
        $end = $start->addMinutes(30);

        return Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'start_at_utc' => $start,
            'end_at_utc' => $end,
            'occupied_start_at_utc' => $start,
            'occupied_end_at_utc' => $end,
            'local_timezone' => 'America/Mexico_City',
            'currency_code' => 'MXN',
            'completed_at_utc' => $status === Appointment::STATUS_COMPLETED ? $start : null,
        ]);
    }

    private function line(Tenant $tenant, Appointment $appointment, Service $service, int $sortOrder): AppointmentService
    {
        return AppointmentService::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'service_id' => $service->id,
            'sort_order' => $sortOrder,
            'service_name_snapshot' => $service->name,
        ]);
    }

    /** @return array<string, mixed> */
    private function withLoyalty(Tenant $tenant, Customer $customer): array
    {
        app(TenantContext::class)->setTenant($tenant);

        $secret = 'mbc-'.Str::ulid();
        $card = LoyaltyCard::query()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'token_hash' => hash('sha256', $secret),
            'token_hint' => substr($secret, -4),
        ]);

        $program = LoyaltyProgram::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Programa perfil',
            'code' => 'perfil-'.Str::lower(Str::random(8)),
            'description' => null,
            'is_active' => true,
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

        return [
            'tenant' => $tenant,
            'customer' => $customer,
            'card' => $card,
            'program' => $program,
            'account' => $account,
        ];
    }

    /** @param array<string, mixed> $context */
    private function earn(array $context, int $points): LoyaltyLedgerEntry
    {
        $source = 'perfil-'.Str::ulid();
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
            1,
            'v1',
        );

        $engine = new LoyaltyLedgerEngine(new class implements PointsCalculator
        {
            public function calculate(LoyaltyOperation $operation, int $eligibleMinor): LoyaltyCalculation
            {
                return new LoyaltyCalculation(intdiv($eligibleMinor, 100), 1);
            }
        });

        return $engine->earn($context['account'], $operation);
    }

    private function open(User $user, Tenant $tenant, Customer $customer, array $query = []): TestResponse
    {
        $url = $this->tenantPath($tenant, 'customers/'.$customer->public_id);

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $this->actingAsTenant($user, $tenant)->get($url);
    }

    private function localDate(CarbonInterface $utc): string
    {
        return $utc->setTimezone('America/Mexico_City')->toDateString();
    }

    private function localTime(CarbonInterface $utc): string
    {
        return $utc->setTimezone('America/Mexico_City')->format('H:i');
    }
}
