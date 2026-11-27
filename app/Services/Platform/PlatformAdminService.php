<?php

namespace App\Services\Platform;

use App\Models\PlatformAdmin;
use App\Models\User;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PlatformAdminService
{
    /**
     * @param  list<string>  $permissions
     */
    public function create(
        User $user,
        string $role,
        ?User $actor,
        string $approvalReference,
        array $permissions,
    ): PlatformAdmin {
        $this->assertRole($role);
        $normalizedPermissions = $this->normalizePermissions($permissions);

        return DB::transaction(function () use ($user, $role, $actor, $approvalReference, $normalizedPermissions): PlatformAdmin {
            if (PlatformAdmin::query()->where('user_id', $user->getAuthIdentifier())->exists()) {
                throw new RuntimeException('El usuario ya tiene un perfil de administrador de plataforma.');
            }

            $admin = PlatformAdmin::query()->create([
                'user_id' => $user->getAuthIdentifier(),
                'role' => $role,
                'status' => 'active',
                'granted_by_user_id' => $actor?->getAuthIdentifier(),
                'granted_at' => now(),
            ]);

            $admin->permissions()->sync($normalizedPermissions);

            PlatformAuditLogger::record(
                PlatformAuditLogger::ADMIN_CREATED,
                'platform.admins',
                'success',
                context: [
                    'approval_reference' => substr(trim($approvalReference), 0, 200),
                    'permissions' => $normalizedPermissions,
                ],
                after: [
                    'role' => $role,
                    'status' => 'active',
                    'permissions' => $normalizedPermissions,
                ],
                actorUserId: $actor?->getAuthIdentifier() === null ? null : (int) $actor->getAuthIdentifier(),
                actorRole: $actor?->platformAdmin?->role ?? 'system',
                entityType: 'platform_admin',
                entityId: (string) $admin->getKey(),
                required: true,
            );

            return $admin->load('permissions');
        });
    }

    public function setStatus(PlatformAdmin $admin, string $status, ?User $actor, string $reason): void
    {
        if (! in_array($status, ['active', 'suspended', 'revoked'], true)) {
            throw new RuntimeException('Estado de administrador de plataforma no válido.');
        }

        if ($admin->status === 'revoked' && $status !== 'revoked') {
            throw new RuntimeException('Un perfil revocado no puede reactivarse.');
        }

        DB::transaction(function () use ($admin, $status, $actor, $reason): void {
            $before = [
                'status' => $admin->status,
                'role' => $admin->role,
            ];

            $values = ['status' => $status];
            if ($status === 'revoked') {
                $values['revoked_by_user_id'] = $actor?->getAuthIdentifier();
                $values['revoked_at'] = now();
            }

            $admin->update($values);

            PlatformAuditLogger::record(
                PlatformAuditLogger::ADMIN_STATUS_CHANGED,
                'platform.admins',
                'success',
                context: ['reason' => substr(trim($reason), 0, 200)],
                before: $before,
                after: ['status' => $status],
                actorUserId: $actor?->getAuthIdentifier() === null ? null : (int) $actor->getAuthIdentifier(),
                actorRole: $actor?->platformAdmin?->role ?? 'system',
                entityType: 'platform_admin',
                entityId: (string) $admin->getKey(),
                required: true,
            );
        });
    }

    public function changeRole(PlatformAdmin $admin, string $role, ?User $actor, string $reason): void
    {
        $this->assertRole($role);

        DB::transaction(function () use ($admin, $role, $actor, $reason): void {
            $before = ['role' => $admin->role];
            $admin->update(['role' => $role]);

            PlatformAuditLogger::record(
                PlatformAuditLogger::ADMIN_ROLE_CHANGED,
                'platform.admins',
                'success',
                context: ['reason' => substr(trim($reason), 0, 200)],
                before: $before,
                after: ['role' => $role],
                actorUserId: $actor?->getAuthIdentifier() === null ? null : (int) $actor->getAuthIdentifier(),
                actorRole: $actor?->platformAdmin?->role ?? 'system',
                entityType: 'platform_admin',
                entityId: (string) $admin->getKey(),
                required: true,
            );
        });
    }

    /**
     * @param  list<string>  $permissions
     */
    public function syncPermissions(PlatformAdmin $admin, array $permissions, ?User $actor, string $reason): void
    {
        $normalizedPermissions = $this->normalizePermissions($permissions);

        DB::transaction(function () use ($admin, $normalizedPermissions, $actor, $reason): void {
            $before = ['permissions' => $admin->permissions->pluck('slug')->all()];
            $admin->permissions()->sync($normalizedPermissions);

            PlatformAuditLogger::record(
                PlatformAuditLogger::ADMIN_PERMISSIONS_CHANGED,
                'platform.admins',
                'success',
                context: ['reason' => substr(trim($reason), 0, 200)],
                before: $before,
                after: ['permissions' => $normalizedPermissions],
                actorUserId: $actor?->getAuthIdentifier() === null ? null : (int) $actor->getAuthIdentifier(),
                actorRole: $actor?->platformAdmin?->role ?? 'system',
                entityType: 'platform_admin',
                entityId: (string) $admin->getKey(),
                required: true,
            );
        });
    }

    private function assertRole(string $role): void
    {
        if ($role !== 'super_admin') {
            throw new RuntimeException('Rol de administrador de plataforma no válido.');
        }
    }

    /**
     * @param  list<string>  $permissions
     * @return list<string>
     */
    private function normalizePermissions(array $permissions): array
    {
        $normalized = [];

        foreach ($permissions as $permission) {
            if (! is_string($permission) || ! PlatformPermissionCatalog::isValid($permission)) {
                throw new RuntimeException('Permiso de plataforma no válido.');
            }

            if (! in_array($permission, $normalized, true)) {
                $normalized[] = $permission;
            }
        }

        sort($normalized);

        if ($normalized === []) {
            throw new RuntimeException('Debe indicar al menos un permiso de plataforma.');
        }

        return $normalized;
    }
}
