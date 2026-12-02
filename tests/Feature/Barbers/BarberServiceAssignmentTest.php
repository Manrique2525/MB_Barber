<?php

namespace Tests\Feature\Barbers;

use App\Models\Barber;
use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class BarberServiceAssignmentTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_owner_can_replace_the_services_assigned_to_a_barber(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);
        $first = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Corte clásico',
            'price_minor' => 35050,
        ]);
        $second = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Barba premium',
            'price_minor' => 12550,
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->assignmentPath($tenant, $barber))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Barbers/Services')
                ->where('barber.public_id', $barber->public_id)
                ->where('assigned_service_ids', [])
                ->has('services', 2)
                ->where('services.0.name', 'Barba premium')
                ->where('services.0.price_display', 'MXN 125.50')
                ->where('services.1.price_display', 'MXN 350.50')
            );

        $this->actingAsTenant($owner, $tenant)
            ->put($this->assignmentPath($tenant, $barber), [
                'services' => [$first->public_id],
            ])
            ->assertRedirect($this->tenantPath($tenant, 'barbers/'.$barber->public_id))
            ->assertSessionHas('success', 'Servicios asignados actualizados.');

        $this->assertDatabaseHas('barber_services', [
            'tenant_id' => $tenant->id,
            'barber_id' => $barber->id,
            'service_id' => $first->id,
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->put($this->assignmentPath($tenant, $barber), [
                'services' => [$second->public_id],
            ])
            ->assertRedirect($this->tenantPath($tenant, 'barbers/'.$barber->public_id));

        $this->assertDatabaseMissing('barber_services', [
            'tenant_id' => $tenant->id,
            'barber_id' => $barber->id,
            'service_id' => $first->id,
        ]);
        $this->assertDatabaseHas('barber_services', [
            'tenant_id' => $tenant->id,
            'barber_id' => $barber->id,
            'service_id' => $second->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'barber.services_updated',
            'module' => 'barbers',
            'result' => 'success',
        ]);
    }

    public function test_assigned_services_are_exposed_in_barber_and_service_details(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $barber = Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ana',
            'last_name' => 'López',
        ]);
        $service = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Corte clásico',
        ]);

        $barber->services()->attach($service->id, ['tenant_id' => $tenant->id]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'barbers/'.$barber->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Barbers/Show')
                ->where('services.0.public_id', $service->public_id)
                ->where('services.0.name', 'Corte clásico')
            );

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'services/'.$service->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Services/Show')
                ->where('can_view_barbers', true)
                ->where('barbers.0.full_name', 'Ana López')
                ->where('barbers.0.is_active', true)
            );
    }

    public function test_cross_tenant_services_cannot_be_assigned(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);
        $foreign = Service::factory()->create(['tenant_id' => $other->id]);

        $this->actingAsTenant($owner, $tenant)
            ->put($this->assignmentPath($tenant, $barber), [
                'services' => [$foreign->public_id],
            ])
            ->assertSessionHasErrors('services');

        $this->assertDatabaseCount('barber_services', 0);
    }

    public function test_staff_cannot_manage_service_assignment(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);
        $service = Service::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAsTenant($staff, $tenant)
            ->get($this->assignmentPath($tenant, $barber))
            ->assertForbidden();

        $this->actingAsTenant($staff, $tenant)
            ->put($this->assignmentPath($tenant, $barber), [
                'services' => [$service->public_id],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('barber_services', 0);
    }

    public function test_assignment_does_not_introduce_branch_scope_or_commissions(): void
    {
        $this->assertFalse(Schema::hasColumn('barber_services', 'branch_id'));
        $this->assertFalse(Schema::hasColumn('barber_services', 'commission_rate_minor'));
        $this->assertFalse(Schema::hasColumn('barber_services', 'commission_rate'));
        $this->assertFalse(Schema::hasTable('barber_service_commissions'));
        $this->assertFalse(Schema::hasTable('branch_barber_services'));
    }

    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant);

        return [$tenant, $owner];
    }

    private function assignmentPath(Tenant $tenant, Barber $barber): string
    {
        return $this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/services');
    }
}
