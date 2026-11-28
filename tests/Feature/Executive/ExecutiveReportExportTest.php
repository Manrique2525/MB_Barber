<?php

namespace Tests\Feature\Executive;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;
use ZipArchive;

final class ExecutiveReportExportTest extends TestCase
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

    public function test_csv_de_citas_coincide_con_la_tabla_y_neutraliza_formulas(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $service = $this->executiveService($admin['tenant'], 'Corte');
        $customer = $this->executiveCustomer($admin['tenant'], 'Ana');

        $appointment = $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-11-15 10:00:00');
        $this->executiveAttachService($admin['tenant'], $appointment, $service, '=SUM(1+1)');

        $table = $this->executiveReportPage($admin['tenant'], $admin['admin'], [
            'report' => 'appointments',
        ]);
        $table->assertInertia(fn ($page) => $page
            ->where('table.pagination.total', 1)
            ->where('table.rows.0.2', $appointment->public_id));

        $response = $this->executiveExportPage($admin['tenant'], $admin['admin'], [
            'report' => 'appointments',
            'format' => 'csv',
        ]);

        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('detalle-citas-2026-11-01-2026-11-30.csv', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Fecha,Hora,Cita,Estado', $content);
        $this->assertStringContainsString((string) $appointment->public_id, $content);
        $this->assertStringContainsString("'=SUM(1+1)", $content);
        $this->assertStringNotContainsString('=SUM(1+1)', $content);
        $this->assertStringNotContainsString('"tenant_id"', $content);
    }

    public function test_xlsx_libro_completo_incluye_todas_las_hojas_y_celdas_seguras(): void
    {
        $admin = $this->executiveSetup();
        $branch = $this->executiveBranch($admin['tenant']);
        $barber = $this->executiveBarber($admin['tenant']);
        $service = $this->executiveService($admin['tenant'], 'Corte');
        $customer = $this->executiveCustomer($admin['tenant'], 'Ana');

        $appointment = $this->executiveAppointment($admin['tenant'], $branch, $barber, $customer, '2026-11-15 10:00:00');
        $this->executiveAttachService($admin['tenant'], $appointment, $service, '=SUM(1+1)');

        $response = $this->executiveExportPage($admin['tenant'], $admin['admin'], [
            'report' => 'all',
            'format' => 'xlsx',
        ]);

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = $response->getFile()->getPathname();
        $this->assertFileExists($path);
        $this->assertStringContainsString('libro-ejecutivo-2026-11-01-2026-11-30.xlsx', (string) $response->headers->get('Content-Disposition'));

        $zip = new ZipArchive;

        try {
            $this->assertTrue($zip->open($path) === true);

            $workbook = (string) $zip->getFromName('xl/workbook.xml');
            foreach (['Resumen', 'Evolucion', 'Servicios', 'Barberos', 'Sucursales', 'Clientes', 'Citas'] as $sheetName) {
                $this->assertStringContainsString('name="'.$sheetName.'"', $workbook);
            }

            $appointmentsSheet = (string) $zip->getFromName('xl/worksheets/sheet7.xml');
            $this->assertStringContainsString((string) $appointment->public_id, $appointmentsSheet);
            $this->assertStringContainsString("'=SUM(1+1)", $appointmentsSheet);
            $this->assertStringNotContainsString('<f', $appointmentsSheet);
        } finally {
            $zip->close();
            @unlink($path);
        }
    }

    public function test_reporte_completo_solo_se_exporta_en_excel_y_requiere_permisos(): void
    {
        $admin = $this->executiveSetup();
        $staff = $this->createMember($admin['tenant'], 'staff');

        $this->executiveExportPage($admin['tenant'], $admin['admin'], [
            'report' => 'all',
            'format' => 'csv',
        ])->assertSessionHasErrors('format');

        $this->executiveExportPage($admin['tenant'], $staff, [
            'report' => 'appointments',
            'format' => 'csv',
        ])->assertForbidden();
    }

    public function test_barbero_con_permisos_de_lectura_solo_ve_sus_propias_citas(): void
    {
        $admin = $this->executiveSetup();
        $this->grantExecutiveReadToRole($admin['tenant'], 'barber');

        $barberUser = $this->createMember($admin['tenant'], 'barber');
        $ownBarber = $this->executiveBarber($admin['tenant'], 'Propio');
        $ownBarber->forceFill(['user_id' => $barberUser->id])->save();
        $otherBarber = $this->executiveBarber($admin['tenant'], 'Ajeno');

        $branch = $this->executiveBranch($admin['tenant']);
        $customer = $this->executiveCustomer($admin['tenant'], 'Ana');

        $own = $this->executiveAppointment($admin['tenant'], $branch, $ownBarber, $customer, '2026-11-05 10:00:00');
        $this->executiveAppointment($admin['tenant'], $branch, $otherBarber, $customer, '2026-11-06 10:00:00');

        $this->executiveReportPage($admin['tenant'], $barberUser, [
            'report' => 'appointments',
        ])->assertInertia(fn ($page) => $page
            ->where('table.pagination.total', 1)
            ->where('table.rows.0.2', $own->public_id));
    }

    private function executiveReportPage(Tenant $tenant, User $user, array $overrides = []): TestResponse
    {
        return $this->actingAsTenant($user, $tenant)
            ->get($this->tenantPath($tenant, 'ejecutivo/reportes?'.$this->executiveQuery(array_merge([
                'report' => 'summary',
            ], $overrides))));
    }

    private function executiveExportPage(Tenant $tenant, User $user, array $overrides = []): TestResponse
    {
        return $this->actingAsTenant($user, $tenant)
            ->get($this->tenantPath($tenant, 'ejecutivo/reportes/export?'.$this->executiveQuery(array_merge([
                'format' => 'csv',
            ], $overrides))));
    }

    private function grantExecutiveReadToRole(Tenant $tenant, string $roleSlug): void
    {
        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', $roleSlug)
            ->firstOrFail();

        foreach (['audit.view', 'branches.view', 'barbers.view', 'services.view'] as $slug) {
            $permission = Permission::query()
                ->withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('slug', $slug)
                ->firstOrFail();

            if (! $role->permissions()->where('permissions.id', $permission->id)->exists()) {
                $role->permissions()->attach($permission);
            }
        }
    }
}
