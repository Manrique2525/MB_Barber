<?php

namespace Tests\Feature\Executive;

use App\Models\Appointment;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class ExecutiveDashboardTest extends TestCase
{
    use CreatesExecutiveData, CreatesTenants, RefreshDatabase;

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

    public function test_owner_ve_indicadores_operativos_reales_y_no_ventas_simuladas(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $service = $this->executiveService($admin['tenant']);

        $ana = $this->executiveCustomer($admin['tenant'], 'Ana', '2026-10-01 10:00:00');
        $bruno = $this->executiveCustomer($admin['tenant'], 'Bruno', '2026-11-05 10:00:00');
        $clara = $this->executiveCustomer($admin['tenant'], 'Clara', '2026-11-10 10:00:00');

        $first = $this->executiveAppointment($admin['tenant'], $branch, $barber, $ana, '2026-11-02 10:00:00');
        $second = $this->executiveAppointment($admin['tenant'], $branch, $barber, $ana, '2026-11-12 10:00:00');
        $third = $this->executiveAppointment($admin['tenant'], $branch, $barber, $bruno, '2026-11-15 10:00:00');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $ana, '2026-11-18 10:00:00', Appointment::STATUS_CANCELLED);
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $bruno, '2026-11-20 10:00:00', Appointment::STATUS_NO_SHOW);

        $this->executiveAttachService($admin['tenant'], $first, $service, 'Corte histórico');
        $this->executiveAttachService($admin['tenant'], $second, $service, 'Corte histórico');
        $this->executiveAttachService($admin['tenant'], $third, $service, 'Corte histórico');

        $response = $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo?'.$this->executiveQuery()));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Executive/Dashboard')
                ->where('available', true)
                ->where('kpis.appointments', 5)
                ->where('kpis.completed', 3)
                ->where('kpis.cancelled', 1)
                ->where('kpis.no_shows', 1)
                ->where('kpis.services_reserved', 3)
                ->where('kpis.new_customers', 2)
                ->where('kpis.recurring_customers', 1)
                ->where('kpis.customers_with_completed', 2)
                ->where('period.timezone', 'Asia/Tokyo')
                ->has('series.points', 30)
                ->has('unavailable_metrics', 5)
                ->where('access.branch_restrictions', 'none_configured'));

        $propsJson = (string) json_encode($response->viewData('page')['props']);

        foreach (['tenant_id', 'customer_id', 'barber_id', 'branch_id', 'service_id'] as $key) {
            $this->assertStringNotContainsString('"'.$key.'"', $propsJson);
        }
        $this->assertStringNotContainsString('SECRETO', $propsJson);
        $this->assertNotNull($clara);
    }

    public function test_staff_y_barber_no_pueden_consultar_el_dashboard(): void
    {
        $admin = $this->executiveSetup();
        $staff = $this->createMember($admin['tenant'], 'staff');
        $barberUser = $this->createMember($admin['tenant'], 'barber');

        $this->actingAsTenant($staff, $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo'))
            ->assertForbidden();

        $this->actingAsTenant($barberUser, $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo'))
            ->assertForbidden();
    }

    public function test_dashboard_esta_aislado_por_tenant(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $customer = $this->executiveCustomer($admin['tenant'], 'Propia');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-11-05 10:00:00');

        app(TenantContext::class)->clear();
        $otherTenant = $this->createTenant('Otra operación', 'otra-'.Str::lower(Str::random(6)));
        app(TenantContext::class)->setTenant($otherTenant);
        $otherBranch = $this->executiveBranch($otherTenant, 'Sucursal Ajena');
        $otherBarber = $this->executiveBarber($otherTenant, 'Ajeno');
        $otherCustomer = $this->executiveCustomer($otherTenant, 'Foránea');
        $this->executiveAppointment($otherTenant, $otherBranch, $otherBarber, $otherCustomer, '2026-11-05 10:00:00');

        app(TenantContext::class)->setTenant($admin['tenant']);

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo?'.$this->executiveQuery()))
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.appointments', 1)
                ->where('kpis.new_customers', 0));
    }

    public function test_filtros_individuales_y_combinados_se_aplican_sin_doble_conteo(): void
    {
        $admin = $this->executiveSetup();
        $branchA = $this->executiveBranch($admin['tenant'], 'Sucursal A');
        $branchB = $this->executiveBranch($admin['tenant'], 'Sucursal B');
        $barberA = $this->executiveBarber($admin['tenant'], 'Ana');
        $barberB = $this->executiveBarber($admin['tenant'], 'Bruno');
        $serviceA = $this->executiveService($admin['tenant'], 'Corte');
        $serviceB = $this->executiveService($admin['tenant'], 'Afeitado');
        $customer = $this->executiveCustomer($admin['tenant'], 'Combinada');

        $target = $this->executiveAppointment($admin['tenant'], $branchA, $barberA, $customer, '2026-11-10 10:00:00');
        $this->executiveAttachService($admin['tenant'], $target, $serviceA, 'Corte', 1);
        $this->executiveAttachService($admin['tenant'], $target, $serviceB, 'Afeitado', 2);

        $other = $this->executiveAppointment($admin['tenant'], $branchB, $barberB, $customer, '2026-11-11 10:00:00');
        $this->executiveAttachService($admin['tenant'], $other, $serviceB, 'Afeitado');

        $url = $this->tenantPath($admin['tenant'], 'ejecutivo?'.$this->executiveQuery([
            'branch' => $branchA->public_id,
            'barber' => $barberA->public_id,
            'service' => $serviceA->public_id,
            'status' => Appointment::STATUS_COMPLETED,
        ]));

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($url)
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.appointments', 1)
                ->where('kpis.services_reserved', 2));

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo?'.$this->executiveQuery(['service' => $serviceB->public_id])))
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.appointments', 2)
                ->where('kpis.services_reserved', 3));
    }

    public function test_comparacion_y_limites_de_zona_horaria_son_correctos(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $customer = $this->executiveCustomer($admin['tenant'], 'Zona');

        $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-10-15 10:00:00');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-11-01 00:30:00');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-10-31 23:30:00');

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo?'.$this->executiveQuery()))
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.appointments', 1)
                ->where('comparison.0.current', 1)
                ->where('comparison.0.previous', 2)
                ->where('comparison.0.delta', -1)
                ->where('series.points.0.appointments', 1));
    }
}
