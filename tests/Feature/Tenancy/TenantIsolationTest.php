<?php

namespace Tests\Feature\Tenancy;

use App\Models\Branch;
use App\Support\TenantSlugService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_member_cannot_read_or_mutate_branch_from_another_tenant_by_public_id(): void
    {
        $tenantA = $this->createTenant('Tenant A', 'tenant-a');
        $tenantB = $this->createTenant('Tenant B', 'tenant-b');
        $userA = $this->createMember($tenantA, 'owner');
        $userB = $this->createMember($tenantB, 'owner');

        $branchB = Branch::factory()->create(['tenant_id' => $tenantB->id, 'name' => 'Solo B']);

        $this->actingAsTenant($userA, $tenantA)
            ->get($this->tenantPath($tenantA, 'branches/'.$branchB->public_id.'/edit'))
            ->assertNotFound();

        $this->actingAsTenant($userA, $tenantA)
            ->put($this->tenantPath($tenantA, 'branches/'.$branchB->public_id), [
                'name' => 'Hackeado',
                'is_active' => true,
            ])->assertNotFound();

        $this->actingAsTenant($userA, $tenantA)
            ->delete($this->tenantPath($tenantA, 'branches/'.$branchB->public_id))
            ->assertNotFound();

        $this->assertDatabaseHas('branches', ['id' => $branchB->id, 'name' => 'Solo B']);
        $this->assertTrue($userB->exists());
    }

    public function test_session_tenant_mismatch_is_rejected_even_with_valid_membership_elsewhere(): void
    {
        $tenantA = $this->createTenant('Tenant A', 'tenant-a');
        $tenantB = $this->createTenant('Tenant B', 'tenant-b');
        $user = $this->createMember($tenantA, 'owner');
        $this->addMember($tenantB, $user, 'owner');

        $this->actingAsTenant($user, $tenantA);
        $this->get($this->tenantPath($tenantB))->assertForbidden();
        $this->get($this->tenantPath($tenantA))->assertOk();
    }

    public function test_user_without_membership_cannot_access_tenant_routes(): void
    {
        $tenantA = $this->createTenant('Tenant A', 'tenant-a');
        $tenantB = $this->createTenant('Tenant B', 'tenant-b');
        $userA = $this->createMember($tenantA, 'owner');

        $this->actingAsTenant($userA, $tenantA);
        $this->get($this->tenantPath($tenantB, 'customers'))->assertForbidden();
    }

    public function test_non_get_alias_redirect_is_not_followed_for_unsafe_methods(): void
    {
        $tenant = $this->createTenant('Acme', 'slug-inicial');
        $user = $this->createMember($tenant, 'owner');

        $this->actingAsTenant($user, $tenant);
        app(TenantSlugService::class)->registerCurrent($tenant, 'slug-nuevo');

        $this->post('/app/slug-inicial/branches', [
            'name' => 'Sucursal',
            'is_active' => true,
        ])->assertNotFound();
    }
}
