<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class CustomerProfileOperationsTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_acciones_disponibles_segun_permisos_actuales(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Operativa');

        $actions = $this->actions($this->open($owner, $tenant, $customer));

        $this->assertSame([
            'edit_customer',
            'loyalty_card',
            'duplicates',
            'services_history',
            'loyalty_details',
            'barber',
            'branch',
            'appointments',
            'create_appointment',
            'sales',
        ], array_column($actions, 'key'));

        $this->assertTrue($this->action($actions, 'edit_customer')['enabled']);
        $this->assertTrue($this->action($actions, 'loyalty_card')['enabled']);
        $this->assertTrue($this->action($actions, 'services_history')['enabled']);
        $this->assertTrue($this->action($actions, 'loyalty_details')['enabled']);

        $barber = $this->createMember($tenant, 'barber');
        $barberActions = $this->actions($this->open($barber, $tenant, $customer));

        $this->assertFalse($this->action($barberActions, 'edit_customer')['enabled']);
        $this->assertSame('Se requiere el permiso customers.update.', $this->action($barberActions, 'edit_customer')['reason']);
        $this->assertFalse($this->action($barberActions, 'loyalty_details')['enabled']);
        $this->assertFalse($this->action($barberActions, 'barber')['enabled']);
        $this->assertFalse($this->action($barberActions, 'branch')['enabled']);
        $this->assertTrue($this->action($barberActions, 'loyalty_card')['enabled']);
    }

    public function test_acciones_de_cliente_apuntan_al_cliente_y_tenant_correctos(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Enlaces');

        $actions = $this->actions($this->open($owner, $tenant, $customer));

        foreach (['edit_customer', 'loyalty_card', 'duplicates'] as $key) {
            $href = $this->action($actions, $key)['href'];

            $this->assertIsString($href);
            $this->assertStringStartsWith('/app/'.$tenant->slug.'/customers/'.$customer->public_id, $href);
            $this->assertStringNotContainsString('/customers/'.$customer->id, $href);
        }

        foreach (['edit_customer', 'loyalty_card', 'duplicates'] as $key) {
            $this->get($this->action($actions, $key)['href'])->assertOk();
        }
    }

    public function test_acciones_de_relaciones_apuntan_a_entidades_reales_del_tenant(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Relaciones');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $service = $this->service($tenant, 'Corte');
        $appointment = $this->appointment(
            $tenant,
            $customer,
            $branch,
            $barber,
            Appointment::STATUS_COMPLETED,
            CarbonImmutable::parse('2026-11-20 12:00:00', 'UTC'),
        );
        $this->line($tenant, $appointment, $service, 1);

        $profile = $this->open($owner, $tenant, $customer)->inertiaProps('profile');
        $actions = $profile['operations']['actions'];

        $this->assertSame($barber->public_id, $profile['visits']['favorite_barber']['public_id']);
        $this->assertSame($branch->public_id, $profile['visits']['most_visited_branch']['public_id']);
        $this->assertStringEndsWith('/barbers/'.$barber->public_id, $this->action($actions, 'barber')['href']);
        $this->assertStringEndsWith('/branches/'.$branch->public_id.'/edit', $this->action($actions, 'branch')['href']);

        $this->get($this->action($actions, 'barber')['href'])->assertOk();
        $this->get($this->action($actions, 'branch')['href'])->assertOk();
    }

    public function test_aislamiento_entre_tenants(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        [$otherTenant] = $this->ownerContext();
        $foreignCustomer = $this->customer($otherTenant, 'Ajeno');

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'customers/'.$foreignCustomer->public_id))
            ->assertNotFound();

        $ownCustomer = $this->customer($tenant, 'Propio');
        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($otherTenant, 'customers/'.$ownCustomer->public_id))
            ->assertForbidden();
    }

    public function test_restricciones_por_sucursal_se_conservan_en_el_contexto(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Sucursal');
        $branch = $this->branch($tenant);

        $this->open($owner, $tenant, $customer, ['branch' => $branch->public_id])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.operations.branch_filter', $branch->public_id)
                ->where('profile.operations.data_scope', 'tenant')
                ->where('profile.filters.branch', $branch->public_id));
    }

    public function test_identificadores_manipulados_no_alteran_las_acciones(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        [$otherTenant] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Manipulados');
        $foreignBranch = $this->branch($otherTenant, 'Sucursal ajena');

        $response = $this->open($owner, $tenant, $customer, [
            'customer' => $customer->public_id.'-manipulado',
            'branch' => $foreignBranch->public_id,
        ]);

        $response->assertSessionHasErrors('branch');
        $this->assertSame($customer->public_id, $this->open($owner, $tenant, $customer)->inertiaProps('profile.operations.customer_public_id'));
    }

    public function test_cliente_inexistente_o_no_autorizado_devuelve_error(): void
    {
        [$tenant, $owner] = $this->ownerContext();

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'customers/no-existe'))
            ->assertNotFound();

        $customer = $this->customer($tenant, 'Sin permiso');
        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'owner')
            ->firstOrFail();
        $permission = Permission::query()
            ->withoutGlobalScope('tenant')
            ->where('slug', 'customers.view')
            ->firstOrFail();
        $role->permissions()->detach($permission->id);

        $this->open($owner, $tenant, $customer)->assertForbidden();
    }

    public function test_acciones_no_disponibles_cuando_el_modulo_no_las_soporta(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Pendientes');
        $actions = $this->actions($this->open($owner, $tenant, $customer));

        foreach (['appointments', 'create_appointment', 'sales'] as $key) {
            $action = $this->action($actions, $key);

            $this->assertSame('unavailable', $action['kind']);
            $this->assertFalse($action['enabled']);
            $this->assertNull($action['href']);
            $this->assertNull($action['method']);
            $this->assertIsString($action['reason']);
            $this->assertNotSame('', $action['reason']);
        }
    }

    public function test_ausencia_de_mutaciones_accidentales(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Sin mutaciones');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $this->appointment(
            $tenant,
            $customer,
            $branch,
            $barber,
            Appointment::STATUS_PENDING,
            CarbonImmutable::parse('2026-11-20 12:00:00', 'UTC'),
        );

        $appointmentsBefore = Appointment::query()->withoutGlobalScope('tenant')->count();
        $cardsBefore = LoyaltyCard::query()->withoutGlobalScope('tenant')->count();
        $logsBefore = AuditLog::query()->withoutGlobalScope('tenant')->count();

        $actions = $this->actions($this->open($owner, $tenant, $customer));

        foreach ($actions as $action) {
            $this->assertContains($action['method'], ['GET', null]);
        }

        $this->assertSame($appointmentsBefore, Appointment::query()->withoutGlobalScope('tenant')->count());
        $this->assertSame($cardsBefore, LoyaltyCard::query()->withoutGlobalScope('tenant')->count());
        $this->assertSame($logsBefore + 1, AuditLog::query()->withoutGlobalScope('tenant')->count());
    }

    public function test_regresion_del_perfil_360(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Regresion');

        $this->open($owner, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Customers/Profile')
                ->has('profile.customer')
                ->has('profile.access')
                ->has('profile.visits')
                ->has('profile.services')
                ->where('profile.commercial.available', false)
                ->where('profile.commercial.metrics.sales_total', null)
                ->where('profile.loyalty.available', true)
                ->has('profile.timeline')
                ->has('profile.operations.actions', 10));
    }

    public function test_regresion_de_citas_ventas_y_lealtad_en_flujos_afectados(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = $this->customer($tenant, 'Regresion operativa');
        $branch = $this->branch($tenant);
        $barber = $this->barber($tenant);
        $service = $this->service($tenant, 'Afeitado');
        $appointment = $this->appointment(
            $tenant,
            $customer,
            $branch,
            $barber,
            Appointment::STATUS_COMPLETED,
            CarbonImmutable::parse('2026-11-21 12:00:00', 'UTC'),
        );
        $this->line($tenant, $appointment, $service, 1);

        $entriesBefore = LoyaltyLedgerEntry::query()->withoutGlobalScope('tenant')->count();

        $this->open($owner, $tenant, $customer)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.visits.completed', 1)
                ->where('profile.services.total', 1)
                ->where('profile.commercial.available', false)
                ->where('profile.loyalty.available', true));

        $this->assertSame($entriesBefore, LoyaltyLedgerEntry::query()->withoutGlobalScope('tenant')->count());
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->fresh()->status);
    }

    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Barbería operativa', 'barberia-operativa-'.Str::lower(Str::random(6)));

        return [$tenant, $this->createMember($tenant)];
    }

    private function customer(Tenant $tenant, string $firstName): Customer
    {
        return Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => $firstName,
            'last_name' => 'Cliente',
        ]);
    }

    private function branch(Tenant $tenant, string $name = 'Sucursal Central'): Branch
    {
        return Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
        ]);
    }

    private function barber(Tenant $tenant): Barber
    {
        return Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Luis',
            'last_name' => 'Gómez',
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
        CarbonImmutable $at,
    ): Appointment {
        $start = $at->utc();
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

    private function open(User $user, Tenant $tenant, Customer $customer, array $query = []): TestResponse
    {
        $url = $this->tenantPath($tenant, 'customers/'.$customer->public_id);

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $this->actingAsTenant($user, $tenant)->get($url);
    }

    private function actions(TestResponse $response): array
    {
        return $response->inertiaProps('profile.operations.actions');
    }

    private function action(array $actions, string $key): array
    {
        foreach ($actions as $action) {
            if ($action['key'] === $key) {
                return $action;
            }
        }

        $this->fail('Acción no encontrada: '.$key);
    }
}
