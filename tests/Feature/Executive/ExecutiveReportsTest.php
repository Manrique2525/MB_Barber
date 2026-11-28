<?php

namespace Tests\Feature\Executive;

use App\Models\Appointment;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class ExecutiveReportsTest extends TestCase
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

    public function test_owner_consulta_reportes_paginados_con_datos_reales_y_ids_publicos(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $service = $this->executiveService($admin['tenant'], 'Corte');
        $customer = $this->executiveCustomer($admin['tenant'], 'Ana');

        $appointment = $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-11-15 10:00:00');
        $this->executiveAttachService($admin['tenant'], $appointment, $service, 'Corte snapshot');

        $response = $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes?'.$this->executiveQuery([
                'report' => 'appointments',
                'per_page' => 15,
            ])));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Executive/Reports')
                ->where('available', true)
                ->where('report', 'appointments')
                ->where('table.pagination.total', 1)
                ->where('table.pagination.per_page', 15)
                ->where('table.headers', [
                    'Fecha', 'Hora', 'Cita', 'Estado', 'Sucursal', 'Barbero', 'Cliente', 'Servicios reservados',
                ])
                ->where('table.rows.0.0', '2026-11-15')
                ->where('table.rows.0.1', '10:00')
                ->where('table.rows.0.2', $appointment->public_id)
                ->where('table.rows.0.3', 'Completada')
                ->where('table.rows.0.7', 'Corte snapshot'));

        $propsJson = (string) json_encode($response->viewData('page')['props']);

        $this->assertStringNotContainsString('"id"', $propsJson);
        $this->assertStringNotContainsString('"tenant_id"', $propsJson);
        $this->assertStringNotContainsString('"customer_id"', $propsJson);
        $this->assertStringNotContainsString('"appointment_id"', $propsJson);
    }

    public function test_reporte_de_clientes_clasifica_nuevos_y_recurrentes_sin_fusionados(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);

        $old = $this->executiveCustomer($admin['tenant'], 'Antigua', '2026-09-01 10:00:00');
        $new = $this->executiveCustomer($admin['tenant'], 'Nueva', '2026-11-05 10:00:00');
        $merged = $this->executiveCustomer($admin['tenant'], 'Fusionada', '2026-11-06 10:00:00');
        $merged->forceFill(['merged_into_customer_id' => $old->id])->save();

        $this->executiveAppointment($admin['tenant'], $branch, $barber, $old, '2026-11-02 10:00:00');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $old, '2026-11-03 10:00:00');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $new, '2026-11-10 10:00:00');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $merged, '2026-11-11 10:00:00');

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes?'.$this->executiveQuery(['report' => 'customers'])))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('table.pagination.total', 2)
                ->where('table.pagination.current_page', 1)
                ->where('table.rows.0.0', 'Nueva Real')
                ->where('table.rows.0.3', 1)
                ->where('table.rows.0.4', 'Sí')
                ->where('table.rows.0.5', 'No')
                ->where('table.rows.1.0', 'Antigua Real')
                ->where('table.rows.1.3', 2)
                ->where('table.rows.1.4', 'No')
                ->where('table.rows.1.5', 'Sí'));
    }

    public function test_reporte_de_servicios_no_duplica_citas_por_multiples_lineas(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $customer = $this->executiveCustomer($admin['tenant'], 'Combo');
        $corte = $this->executiveService($admin['tenant'], 'Corte');
        $afeitado = $this->executiveService($admin['tenant'], 'Afeitado');

        $appointment = $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-11-10 10:00:00');
        $this->executiveAttachService($admin['tenant'], $appointment, $corte, 'Corte', 1);
        $this->executiveAttachService($admin['tenant'], $appointment, $afeitado, 'Afeitado', 2);

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes?'.$this->executiveQuery(['report' => 'services'])))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('table.pagination.total', 2)
                ->where('table.rows.0.2', 1)
                ->where('table.rows.0.3', 1)
                ->where('table.rows.1.2', 1)
                ->where('table.rows.1.3', 1));
    }

    public function test_reportes_estan_aislados_por_tenant_y_rechazan_filtros_ajenos(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $customer = $this->executiveCustomer($admin['tenant'], 'Propia');
        $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-11-05 10:00:00');

        app(TenantContext::class)->clear();
        $otherTenant = $this->createTenant('Otra sucursal', 'reportes-'.Str::lower(Str::random(6)));
        app(TenantContext::class)->setTenant($otherTenant);
        $foreignBranch = $this->executiveBranch($otherTenant, 'Ajena');
        $foreignBarber = $this->executiveBarber($otherTenant, 'Ajeno');
        $foreignCustomer = $this->executiveCustomer($otherTenant, 'Foránea');
        $this->executiveAppointment($otherTenant, $foreignBranch, $foreignBarber, $foreignCustomer, '2026-11-05 10:00:00');

        app(TenantContext::class)->setTenant($admin['tenant']);

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes?'.$this->executiveQuery(['report' => 'appointments'])))
            ->assertInertia(fn (Assert $page) => $page
                ->where('table.pagination.total', 1)
                ->where('table.rows.0.6', 'Propia Real'));

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes?'.$this->executiveQuery(['branch' => $foreignBranch->public_id])))
            ->assertSessionHasErrors('branch');
    }

    public function test_valida_rango_fechas_y_estado_sin_modificar_la_base(): void
    {
        $admin = $this->executiveSetup();

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes?'.$this->executiveQuery([
                'date_from' => '2026-11-30',
                'date_to' => '2026-11-01',
            ])))
            ->assertSessionHasErrors('date_to');

        $this->actingAsTenant($admin['admin'], $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes?'.$this->executiveQuery([
                'date_from' => '2025-10-01',
                'date_to' => '2026-11-01',
            ])))
            ->assertSessionHasErrors('date_to');

        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_staff_y_barber_no_pueden_consultar_reportes(): void
    {
        $admin = $this->executiveSetup();
        $staff = $this->createMember($admin['tenant'], 'staff');
        $barberUser = $this->createMember($admin['tenant'], 'barber');

        $this->actingAsTenant($staff, $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes'))
            ->assertForbidden();

        $this->actingAsTenant($barberUser, $admin['tenant'])
            ->get($this->tenantPath($admin['tenant'], 'ejecutivo/reportes'))
            ->assertForbidden();
    }
}
