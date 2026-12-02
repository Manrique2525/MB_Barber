<?php

namespace Tests\Concerns;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use App\Support\TenantProvisioner;
use App\Support\TenantSession;
use Illuminate\Support\Str;

trait CreatesTenants
{
    protected function createTenant(string $name = 'Barbería de prueba', ?string $slug = null): Tenant
    {
        return app(TenantProvisioner::class)->provision(
            $name,
            $slug ?? Str::lower(Str::random(12)),
        );
    }

    /** @param array<string, mixed> $attributes */
    protected function createMember(Tenant $tenant, string $role = 'owner', array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $this->addMember($tenant, $user, $role);

        return $user;
    }

    protected function addMember(Tenant $tenant, User $user, string $role = 'owner'): TenantMembership
    {
        $roleModel = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', $role)
            ->firstOrFail();

        $context = app(TenantContext::class);
        $previousTenant = $context->tenant();
        $previousMembership = $context->membership();
        $previousUser = $context->user();
        $previousPermissions = $context->permissions();
        $context->clear();

        try {
            return TenantMembership::query()
                ->withoutGlobalScope('tenant')
                ->create([
                    'tenant_id' => $tenant->id,
                    'user_id' => $user->id,
                    'role_id' => $roleModel->id,
                    'is_active' => true,
                ]);
        } finally {
            if ($previousTenant !== null) {
                $context->clear();
                $context->setTenant($previousTenant);
                $context->setMembership($previousMembership);
                $context->setUser($previousUser);
                $context->setPermissions($previousPermissions);
            }
        }
    }

    protected function grantLoyaltyCardManageForTest(Tenant $tenant, string $roleSlug = 'owner'): void
    {
        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', $roleSlug)
            ->firstOrFail();
        $permission = Permission::query()
            ->withoutGlobalScope('tenant')
            ->where('slug', PermissionCatalog::LOYALTY_CARDS_MANAGE)
            ->firstOrFail();

        if (! $role->permissions()->where('permissions.id', $permission->id)->exists()) {
            $role->permissions()->attach($permission);
        }
    }

    protected function actingAsTenant(User $user, Tenant $tenant): static
    {
        $membership = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->actingAs($user);
        app(TenantSession::class)->bind($membership);

        return $this;
    }

    protected function tenantPath(Tenant $tenant, string $path = ''): string
    {
        return '/app/'.$tenant->slug.($path === '' ? '' : '/'.$path);
    }
}
