<?php

namespace Tests\Feature\Dashboard;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class DashboardStateTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_dashboard_shows_empty_and_pending_states_without_fabricated_data(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Dashboard')
                ->has('cards')
                ->where('highlights.branches', 0)
                ->where('highlights.active_members', 1)
                ->where('recent_activity_status', 'empty')
                ->where('can_view_audit', true)
            );
    }

    public function test_dashboard_reflects_available_real_metrics(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');

        Customer::factory()->create(['tenant_id' => $tenant->id]);
        Service::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Corte']);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Dashboard')
                ->where('highlights.active_members', 1)
            );
    }

    public function test_dashboard_hides_audit_activity_for_users_without_audit_permission(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'action' => 'branch.created',
            'module' => 'branches',
            'result' => 'success',
            'created_at' => now(),
        ]);

        $this->actingAsTenant($staff, $tenant)
            ->get($this->tenantPath($tenant))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Dashboard')
                ->where('can_view_audit', false)
                ->has('recent_activity', 0)
                ->where('recent_activity_status', 'empty')
            );
    }
}
