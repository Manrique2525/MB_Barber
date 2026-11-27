<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use App\Support\TenantProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_service_price_is_stored_in_minor_units(): void
    {
        [$tenant, $user] = $this->ownerContext();

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/services', [
            'name' => 'Corte clásico',
            'description' => 'Corte con acabado tradicional.',
            'duration_minutes' => 45,
            'price' => '350.50',
            'tax_included' => true,
            'is_active' => true,
        ])->assertRedirect('/app/'.$tenant->slug.'/services');

        $service = Service::query()->firstOrFail();

        $this->assertSame(35050, $service->price_minor);
        $this->assertTrue($service->tax_included);
    }

    public function test_index_renders_the_decimal_price_without_exposing_minor_units(): void
    {
        [$tenant, $user] = $this->ownerContext();

        Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Barba',
            'price_minor' => 12550,
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/services')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Services/Index')
                ->where('services.data.0.price', '125.50')
                ->where('services.data.0.price_display', 'MXN 125.50')
            );
    }

    public function test_service_validation_rejects_invalid_price_and_duration(): void
    {
        [$tenant, $user] = $this->ownerContext();

        $response = $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/services', [
            'name' => 'Inválido',
            'duration_minutes' => 2,
            'price' => '10.999',
        ]);

        $response->assertSessionHasErrors(['duration_minutes', 'price']);
    }

    public function test_service_name_is_unique_per_tenant_but_reusable_between_tenants(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');

        Service::factory()->create(['tenant_id' => $other->id, 'name' => 'Corte clásico']);

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/services', [
            'name' => 'Corte clásico',
            'duration_minutes' => 30,
            'price' => '250.00',
        ])->assertRedirect('/app/'.$tenant->slug.'/services');

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/services', [
            'name' => 'Corte clásico',
            'duration_minutes' => 30,
            'price' => '250.00',
        ])->assertSessionHasErrors('name');
    }

    public function test_cross_tenant_services_cannot_be_edited_or_deleted(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $foreign = Service::factory()->create(['tenant_id' => $other->id]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/services/'.$foreign->public_id.'/edit')
            ->assertNotFound();

        $this->actingAsTenant($user, $tenant)
            ->delete('/app/'.$tenant->slug.'/services/'.$foreign->public_id)
            ->assertNotFound();
    }

    public function test_staff_cannot_create_a_service(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');

        $this->actingAsTenant($staff, $tenant)->post('/app/acme/services', [
            'name' => 'No permitido',
            'duration_minutes' => 30,
            'price' => '100.00',
        ])->assertForbidden();
    }

    public function test_prices_use_the_currency_scale_of_each_tenant(): void
    {
        $cases = [
            ['JPY', 0, '1500', 1500, '1500'],
            ['KWD', 3, '12.345', 12345, '12.345'],
            ['CLF', 4, '12.3456', 123456, '12.3456'],
        ];

        foreach ($cases as [$currency, $scale, $price, $minor, $decimal]) {
            app(TenantContext::class)->clear();

            $tenant = app(TenantProvisioner::class)->provision(
                'Moneda '.$currency,
                'moneda-'.strtolower($currency),
                $currency,
            );
            $user = $this->createMember($tenant);
            $this->assertSame($scale, $tenant->currency_scale);

            $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/services', [
                'name' => 'Servicio '.$currency,
                'duration_minutes' => 30,
                'price' => $price,
            ])->assertRedirect('/app/'.$tenant->slug.'/services');

            $this->assertDatabaseHas('services', [
                'tenant_id' => $tenant->id,
                'name' => 'Servicio '.$currency,
                'price_minor' => $minor,
            ]);

            $this->actingAsTenant($user, $tenant)
                ->get('/app/'.$tenant->slug.'/services')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('services.data.0.price', $decimal)
                    ->where('services.data.0.price_display', $currency.' '.$decimal)
                );
        }
    }

    public function test_partial_update_preserves_boolean_flags_that_are_not_sent(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $service = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Servicio inactivo',
            'price_minor' => 10000,
            'tax_included' => false,
            'is_active' => false,
        ]);
        $service->refresh();

        $this->assertNotNull($service->public_id);

        $this->actingAsTenant($user, $tenant)->put(
            '/app/'.$tenant->slug.'/services/'.$service->public_id,
            [
                'name' => 'Servicio inactivo',
                'duration_minutes' => 45,
                'price' => '125.00',
            ],
        )->assertRedirect('/app/'.$tenant->slug.'/services');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'price_minor' => 12500,
            'tax_included' => false,
            'is_active' => false,
        ]);
    }

    public function test_index_filters_by_query_and_status_and_returns_real_summary(): void
    {
        [$tenant, $user] = $this->ownerContext();

        Service::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Corte clásico']);
        Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Barba premium',
            'is_active' => false,
        ]);
        Service::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Tinte']);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/services?q=Corte&status=active&per_page=10')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Services/Index')
                ->has('services.data', 1)
                ->where('services.data.0.name', 'Corte clásico')
                ->where('filters.q', 'Corte')
                ->where('filters.status', 'active')
                ->where('filters.per_page', 10)
                ->where('summary.total', 3)
                ->where('summary.active', 2)
                ->where('summary.inactive', 1)
            );
    }

    public function test_show_uses_public_id_and_does_not_expose_minor_units(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $service = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Corte clásico',
            'price_minor' => 12550,
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/services/'.$service->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Services/Show')
                ->where('service.public_id', $service->public_id)
                ->where('service.price', '125.50')
                ->where('service.price_display', 'MXN 125.50')
                ->whereNotNull('service.updated_at')
                ->missing('service.price_minor')
                ->missing('service.id')
                ->missing('service.tenant_id')
            );
    }

    public function test_owner_can_toggle_a_service_and_the_state_change_is_audited(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $service = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Servicio alternable',
            'is_active' => true,
        ]);

        $this->actingAsTenant($user, $tenant)
            ->patch(
                '/app/'.$tenant->slug.'/services/'.$service->public_id.'/toggle'
                    .'?q=Corte&status=active&per_page=10&page=2',
            )
            ->assertRedirect(
                '/app/'.$tenant->slug.'/services?q=Corte&status=active&per_page=10&page=2',
            )
            ->assertSessionHas('success', 'Servicio desactivado.');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'service.deactivated',
            'module' => 'services',
            'auditable_type' => Service::class,
            'auditable_id' => (string) $service->id,
            'result' => 'success',
        ]);

        $this->actingAsTenant($user, $tenant)
            ->patch('/app/'.$tenant->slug.'/services/'.$service->public_id.'/toggle')
            ->assertSessionHas('success', 'Servicio activado.');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'service.activated',
            'module' => 'services',
            'result' => 'success',
        ]);
    }

    public function test_cross_tenant_services_cannot_be_viewed_or_toggled(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $foreign = Service::factory()->create(['tenant_id' => $other->id]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/services/'.$foreign->public_id)
            ->assertNotFound();

        $this->actingAsTenant($user, $tenant)
            ->patch('/app/'.$tenant->slug.'/services/'.$foreign->public_id.'/toggle')
            ->assertNotFound();

        $this->assertDatabaseHas('services', [
            'id' => $foreign->id,
            'is_active' => true,
        ]);
    }

    public function test_staff_cannot_update_or_toggle_a_service(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');
        $service = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        $this->actingAsTenant($staff, $tenant)->put(
            '/app/acme/services/'.$service->public_id,
            [
                'name' => 'Cambio no permitido',
                'duration_minutes' => 30,
                'price' => '100.00',
            ],
        )->assertForbidden();

        $this->actingAsTenant($staff, $tenant)
            ->patch('/app/acme/services/'.$service->public_id.'/toggle')
            ->assertForbidden();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => $service->name,
            'is_active' => true,
        ]);
    }

    public function test_catalog_does_not_introduce_branch_assignment(): void
    {
        $this->assertFalse(Schema::hasColumn('services', 'branch_id'));
        $this->assertFalse(Schema::hasTable('branch_service'));
        $this->assertFalse(Schema::hasTable('branch_services'));
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $user = $this->createMember($tenant);

        return [$tenant, $user];
    }
}
