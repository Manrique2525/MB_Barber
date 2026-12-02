<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TenantProvisioner
{
    public function __construct(private readonly TenantSlugService $slugs) {}

    public function provision(
        string $name,
        string $slug,
        ?string $currencyCode = null,
        ?int $currencyScale = null,
    ): Tenant {
        $slug = $this->slugs->assertAvailable($slug);
        $currencyCode = strtoupper($currencyCode ?? (string) config('currency.default', 'MXN'));
        $currencyScale = $currencyScale ?? Currency::scale($currencyCode);

        if ($currencyScale === null) {
            throw new InvalidArgumentException('El código de moneda no es compatible con ISO 4217.');
        }

        Currency::assertValid($currencyCode, $currencyScale);

        $context = app(TenantContext::class);
        $previousTenant = $context->tenant();
        $previousMembership = $context->membership();
        $previousUser = $context->user();
        $previousPermissions = $context->permissions();

        if ($previousTenant !== null) {
            $context->clear();
        }

        try {
            return DB::transaction(function () use ($name, $slug, $currencyCode, $currencyScale): Tenant {
                $this->ensurePermissions();

                $tenant = Tenant::query()->create([
                    'name' => $name,
                    'slug' => $slug,
                    'currency_code' => $currencyCode,
                    'currency_scale' => $currencyScale,
                ]);

                $this->provisionRoles($tenant);
                $this->slugs->registerCurrent($tenant, $slug);

                return $tenant->refresh();
            });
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

    private function provisionRoles(Tenant $tenant): void
    {
        foreach ($this->roleDefinitions() as $slug => $permissionSlugs) {
            $role = Role::query()->withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                ['name' => $this->roleName($slug)],
            );

            $permissionIds = Permission::query()
                ->whereIn('slug', $permissionSlugs)
                ->pluck('id')
                ->all();

            $role->permissions()->sync($permissionIds);
        }
    }

    public function ensurePermissions(): void
    {
        foreach (PermissionCatalog::all() as $slug => $name) {
            Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );
        }
    }

    /**
     * Incorpora audit.view de forma idempotente a roles autorizados en tenants existentes.
     * No crea tenants ni modifica roles no autorizados.
     *
     * @return array{permission_created: bool, roles_updated: int}
     */
    public function syncAuditViewPermission(): array
    {
        $result = $this->syncPermissionsForAuthorizedRoles(['audit.view']);

        return [
            'permission_created' => $result['permissions_created'] > 0,
            'roles_updated' => $result['roles_updated'],
        ];
    }

    public function syncLoyaltyCardValidationPermission(): array
    {
        $result = $this->syncPermissionsForAuthorizedRoles([PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        return [
            'permission_created' => $result['permissions_created'] > 0,
            'roles_updated' => $result['roles_updated'],
        ];
    }

    /**
     * Sincroniza permisos de Agenda/Reservaciones y rol Barbero de forma idempotente.
     * No crea tenants, no modifica membresías ni otorga permisos fuera del catálogo.
     *
     * @return array{permissions_created:int, roles_created:int, roles_updated:int}
     */
    public function syncAgendaPermissions(): array
    {
        $this->ensurePermissions();

        $agendaPermissions = [
            'appointments.view',
            'appointments.view_own',
            'appointments.view_all_barbers',
            'appointments.create',
            'appointments.update',
            'appointments.cancel',
            'appointments.manage_status',
            'appointments.mark_no_show',
            'barber_schedules.view',
            'barber_schedules.manage',
            'barber_time_offs.view',
            'barber_time_offs.manage',
            'booking_settings.view',
            'booking_settings.manage',
        ];

        $rolesCreated = 0;
        $tenantIds = Tenant::query()->pluck('id');

        foreach ($tenantIds as $tenantId) {
            $role = Role::query()->withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenantId, 'slug' => 'barber'],
                ['name' => $this->roleName('barber')],
            );

            if ($role->wasRecentlyCreated) {
                $rolesCreated++;
            }
        }

        $sync = $this->syncPermissionsForAuthorizedRoles($agendaPermissions);

        return [
            'permissions_created' => $sync['permissions_created'],
            'roles_created' => $rolesCreated,
            'roles_updated' => $sync['roles_updated'],
        ];
    }

    /**
     * @param  list<string>  $permissionSlugs
     * @return array{permissions_created:int, roles_updated:int}
     */
    private function syncPermissionsForAuthorizedRoles(array $permissionSlugs): array
    {
        $this->ensurePermissions();

        $permissionsCreated = 0;
        $rolesUpdated = 0;
        $catalog = PermissionCatalog::all();

        foreach ($permissionSlugs as $permissionSlug) {
            $permission = Permission::query()->firstOrCreate(
                ['slug' => $permissionSlug],
                ['name' => $catalog[$permissionSlug] ?? $permissionSlug],
            );

            if ($permission->wasRecentlyCreated) {
                $permissionsCreated++;
            }

            foreach ($this->roleSlugsAuthorizedFor($permissionSlug) as $roleSlug) {
                $roles = Role::query()
                    ->withoutGlobalScope('tenant')
                    ->where('slug', $roleSlug)
                    ->get();

                foreach ($roles as $role) {
                    if ($role->permissions()->where('permissions.id', $permission->id)->exists()) {
                        continue;
                    }

                    $role->permissions()->attach($permission->id);
                    $rolesUpdated++;
                }
            }
        }

        return [
            'permissions_created' => $permissionsCreated,
            'roles_updated' => $rolesUpdated,
        ];
    }

    /** @return array<string, list<string>> */
    private function roleDefinitions(): array
    {
        return [
            'owner' => PermissionCatalog::owner(),
            'admin' => PermissionCatalog::admin(),
            'staff' => PermissionCatalog::staff(),
            'barber' => PermissionCatalog::barber(),
        ];
    }

    private function roleName(string $slug): string
    {
        return match ($slug) {
            'owner' => 'Owner',
            'admin' => 'Admin',
            'staff' => 'Staff',
            'barber' => 'Barbero',
            default => ucfirst($slug),
        };
    }

    /** @return list<string> */
    private function roleSlugsAuthorizedFor(string $permission): array
    {
        $authorized = [];

        foreach ($this->roleDefinitions() as $roleSlug => $permissions) {
            if (in_array($permission, $permissions, true)) {
                $authorized[] = $roleSlug;
            }
        }

        return $authorized;
    }

    public function createOwner(Tenant $tenant, User $user): TenantMembership
    {
        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'owner')
            ->firstOrFail();

        return TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->firstOrCreate(
                ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                ['role_id' => $role->id, 'is_active' => true],
            );
    }
}
