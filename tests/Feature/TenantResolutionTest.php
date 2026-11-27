<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\TenantMembership;
use App\Support\TenantSession;
use App\Support\TenantSlugService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class TenantResolutionTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_a_tenant_area(): void
    {
        $tenant = $this->createTenant('Acme Barber', 'acme-barber');

        $this->get('/app/acme-barber')->assertRedirect('/login');
    }

    public function test_alias_redirects_to_the_canonical_path_with_query_string(): void
    {
        $tenant = $this->createTenant('Acme Barber', 'slug-inicial');
        $user = $this->createMember($tenant);

        $this->actingAsTenant($user, $tenant);

        app(TenantSlugService::class)->registerCurrent($tenant, 'slug-nuevo');

        $this->get('/app/slug-inicial/branches?estado=activo')
            ->assertRedirect('/app/slug-nuevo/branches?estado=activo');
    }

    public function test_user_cannot_access_a_tenant_where_they_are_not_a_member(): void
    {
        $first = $this->createTenant('Primer Tenant', 'primer-tenant');
        $second = $this->createTenant('Segundo Tenant', 'segundo-tenant');
        $user = $this->createMember($first);

        $this->actingAsTenant($user, $first);

        $this->get('/app/segundo-tenant')->assertForbidden();
    }

    public function test_member_of_two_tenants_cannot_switch_silently(): void
    {
        $first = $this->createTenant('Primer Tenant', 'primer-tenant');
        $second = $this->createTenant('Segundo Tenant', 'segundo-tenant');
        $user = $this->createMember($first);
        $this->addMember($second, $user);

        $this->actingAsTenant($user, $first);

        $this->get('/app/segundo-tenant')->assertForbidden();
    }

    public function test_unknown_tenant_returns_not_found(): void
    {
        $this->get('/app/no-existe')->assertNotFound();
    }

    public function test_tenant_scoped_queries_fail_closed_without_a_context(): void
    {
        $this->expectException(LogicException::class);

        Customer::query()->count();
    }

    public function test_staff_without_tenant_view_permission_cannot_open_the_dashboard(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');

        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'staff')
            ->firstOrFail();
        $permission = Permission::query()->where('slug', 'tenant.view')->firstOrFail();
        $role->permissions()->detach($permission->id);

        $this->actingAsTenant($staff, $tenant)->get($this->tenantPath($tenant))->assertForbidden();
    }

    public function test_a_stale_membership_id_in_session_is_rejected(): void
    {
        $first = $this->createTenant('Primer Tenant', 'primer-tenant');
        $second = $this->createTenant('Segundo Tenant', 'segundo-tenant');
        $user = $this->createMember($first);
        $this->addMember($second, $user);

        $firstMembership = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $first->id)
            ->where('user_id', $user->id)
            ->firstOrFail();
        $secondMembership = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $second->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->actingAs($user);
        app(TenantSession::class)->bind($firstMembership);
        session(['tenant_context.membership_id' => $secondMembership->id]);

        $this->get($this->tenantPath($first))->assertForbidden();
    }

    public function test_composite_foreign_keys_reject_cross_tenant_references(): void
    {
        $first = $this->createTenant('Primer Tenant', 'primer-tenant');
        $second = $this->createTenant('Segundo Tenant', 'segundo-tenant');
        $member = $this->createMember($second, 'staff');
        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $second->id)
            ->where('slug', 'staff')
            ->firstOrFail();

        try {
            DB::table('tenant_memberships')->insert([
                'tenant_id' => $first->id,
                'user_id' => $member->id,
                'role_id' => $role->id,
                'is_active' => true,
            ]);
            $this->fail('Se insertó una membresía con un rol de otro tenant.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        try {
            DB::table('customers')->insert([
                'public_id' => (string) Str::ulid(),
                'tenant_id' => $first->id,
                'user_id' => $member->id,
                'first_name' => 'Cruzado',
                'last_name' => 'Tenant',
            ]);
            $this->fail('Se insertó un cliente con un usuario de otro tenant.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_an_existing_record_cannot_be_moved_to_another_tenant(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $other = $this->createTenant('Otro', 'otro');
        $user = $this->createMember($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAsTenant($user, $tenant);
        $customer->tenant_id = $other->id;

        try {
            $customer->save();
            $this->fail('Se movió un cliente a otro tenant.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }
    }
}
