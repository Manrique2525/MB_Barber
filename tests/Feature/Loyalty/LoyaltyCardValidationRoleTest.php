<?php

namespace Tests\Feature\Loyalty;

use App\Http\Middleware\ResolveTenant;
use App\Models\Customer;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Loyalty\LoyaltyCardService;
use App\Support\LoyaltyCardValidationLimiter;
use App\Support\LoyaltyCardValidationResult;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LoyaltyCardValidationRoleTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    public function test_owner_and_admin_roles_can_validate_with_real_assignments(): void
    {
        foreach (['owner', 'admin'] as $roleSlug) {
            [$tenant, $user, $membership] = $this->membershipForRole($roleSlug);
            $customer = $this->createCustomer($tenant);
            $token = $this->issueToken($tenant, $customer);

            $this->activateWithRole($tenant, $user, $membership);

            $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
                ->assertOk()
                ->assertExactJson(LoyaltyCardValidationResult::valid($customer->fresh()->full_name));
        }
    }

    public function test_other_tenant_owner_can_validate_only_own_tenant_token(): void
    {
        [$tenant, $user, $membership] = $this->membershipForRole('owner', 1);
        [$foreignTenant] = $this->membershipForRole('owner', 2);

        $customer = $this->createCustomer($tenant);
        $token = $this->issueToken($tenant, $customer);
        $foreignCustomer = $this->createCustomer($foreignTenant);
        $foreignToken = $this->issueToken($foreignTenant, $foreignCustomer);

        $this->activateWithRole($tenant, $user, $membership);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $foreignToken])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::invalid());

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::valid($customer->fresh()->full_name));
    }

    public function test_staff_role_with_customer_view_cannot_validate(): void
    {
        [$tenant, $user, $membership] = $this->membershipForRole('staff');
        $role = Role::query()->withoutGlobalScope('tenant')->findOrFail($membership->role_id);
        $permissions = $this->permissionsForRole($role);

        $this->assertContains('customers.view', $permissions);
        $this->assertNotContains(PermissionCatalog::LOYALTY_CARDS_VALIDATE, $permissions);

        $this->activateWithPermissions($tenant, $user, $membership, $permissions);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), [
            'token' => 'mbc_'.str_repeat('S', 48),
        ])->assertForbidden();
    }

    public function test_barber_role_cannot_validate(): void
    {
        [$tenant, $user] = $this->membershipForRole('owner', 1);
        $role = $this->roleBySlug('barber');
        $permissions = $this->permissionsForRole($role);

        $this->assertNotContains(PermissionCatalog::LOYALTY_CARDS_VALIDATE, $permissions);

        $membership = new TenantMembership([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->activateWithPermissions($tenant, $user, $membership, $permissions);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), [
            'token' => 'mbc_'.str_repeat('B', 48),
        ])->assertForbidden();
    }

    public function test_validation_permission_does_not_grant_issue_or_rotate(): void
    {
        [$tenant, $user, $membership] = $this->membershipForRole('owner');
        $customer = $this->createCustomer($tenant);

        $this->activateWithPermissions($tenant, $user, $membership, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $this->postJson($this->tenantPath($tenant, 'customers/'.$customer->getRouteKey().'/loyalty-card'), [])
            ->assertForbidden();

        $this->patchJson($this->tenantPath($tenant, 'customers/'.$customer->getRouteKey().'/loyalty-card/rotate'), [])
            ->assertForbidden();
    }

    public function test_platform_identity_without_tenant_membership_is_forbidden(): void
    {
        [$tenant, $user] = $this->membershipForRole('owner');

        $this->assertSame(0, DB::table('platform_permissions')
            ->whereIn('slug', [
                PermissionCatalog::LOYALTY_CARDS_VALIDATE,
                PermissionCatalog::LOYALTY_CARDS_MANAGE,
            ])
            ->count());

        $this->activateWithPermissions($tenant, $user, null, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), [
            'token' => 'mbc_'.str_repeat('P', 48),
        ])->assertForbidden();
    }

    public function test_unauthenticated_request_is_unauthorized(): void
    {
        [$tenant] = $this->membershipForRole('owner');

        app(TenantContext::class)->clear();
        $this->withoutMiddleware(ResolveTenant::class);
        $this->withoutMiddleware('csrf');
        $csrfToken = 'test-csrf-token';
        $this->withSession(['_token' => $csrfToken]);
        $this->withHeader('X-CSRF-TOKEN', $csrfToken);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), [
            'token' => 'mbc_'.str_repeat('G', 48),
        ])->assertUnauthorized();
    }

    private function membershipForRole(string $roleSlug, ?int $tenantId = null): array
    {
        $query = DB::table('tenant_memberships')
            ->join('roles', function ($join): void {
                $join->on('roles.id', '=', 'tenant_memberships.role_id')
                    ->on('roles.tenant_id', '=', 'tenant_memberships.tenant_id');
            })
            ->select([
                'tenant_memberships.id as membership_id',
                'tenant_memberships.tenant_id',
                'tenant_memberships.user_id',
            ])
            ->where('tenant_memberships.is_active', true)
            ->where('roles.slug', $roleSlug);

        if ($tenantId !== null) {
            $query->where('tenant_memberships.tenant_id', $tenantId);
        }

        $row = $query->orderBy('tenant_memberships.id')->first();

        if ($row === null) {
            $this->markTestSkipped("No hay membresía activa con rol {$roleSlug}");
        }

        return [
            Tenant::query()->findOrFail($row->tenant_id),
            User::query()->findOrFail($row->user_id),
            TenantMembership::query()->withoutGlobalScope('tenant')->findOrFail($row->membership_id),
        ];
    }

    private function roleBySlug(string $roleSlug): Role
    {
        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('slug', $roleSlug)
            ->orderBy('id')
            ->first();

        if ($role === null) {
            $this->markTestSkipped("No existe el rol {$roleSlug}");
        }

        return $role;
    }

    /** @return list<string> */
    private function permissionsForRole(Role $role): array
    {
        return $role->permissions()->pluck('permissions.slug')->all();
    }

    /** @param list<string> $permissions */
    private function activateWithRole(Tenant $tenant, User $user, TenantMembership $membership): void
    {
        $role = Role::query()->withoutGlobalScope('tenant')->findOrFail($membership->role_id);

        $this->activateWithPermissions($tenant, $user, $membership, $this->permissionsForRole($role));
    }

    /** @param list<string> $permissions */
    private function activateWithPermissions(
        Tenant $tenant,
        User $user,
        ?TenantMembership $membership,
        array $permissions,
    ): void {
        $this->actingAs($user);

        $context = app(TenantContext::class);
        $context->clear();
        $context->setTenant($tenant);
        $context->setUser($user);
        $context->setMembership($membership);
        $context->setPermissions($permissions);

        $this->withoutMiddleware(ResolveTenant::class);
        $this->withoutMiddleware('csrf');
        $csrfToken = 'test-csrf-token';
        $this->withSession(['_token' => $csrfToken]);
        $this->withHeader('X-CSRF-TOKEN', $csrfToken);

        $request = Request::create($this->tenantPath($tenant, 'loyalty-card/validate'), 'POST');
        $request->setUserResolver(fn () => $user);
        RateLimiter::clear(LoyaltyCardValidationLimiter::key($request));
    }

    private function createCustomer(Tenant $tenant): Customer
    {
        return $this->withinTenant(
            $tenant,
            fn () => Customer::factory()->create(['tenant_id' => $tenant->id]),
        );
    }

    private function issueToken(Tenant $tenant, Customer $customer): string
    {
        $token = $this->withinTenant(
            $tenant,
            fn () => app(LoyaltyCardService::class)->issue($customer)['token'],
        );

        $this->assertNotNull($token);

        return $token;
    }

    private function withinTenant(Tenant $tenant, callable $callback): mixed
    {
        $context = app(TenantContext::class);
        $previousTenant = $context->tenant();
        $previousUser = $context->user();
        $previousMembership = $context->membership();
        $previousPermissions = $context->permissions();

        $context->clear();
        $context->setTenant($tenant);

        try {
            return $callback();
        } finally {
            $context->clear();

            if ($previousTenant !== null) {
                $context->setTenant($previousTenant);
            }

            if ($previousUser !== null) {
                $context->setUser($previousUser);
            }

            $context->setMembership($previousMembership);
            $context->setPermissions($previousPermissions);
        }
    }
}
