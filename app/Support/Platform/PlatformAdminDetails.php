<?php

namespace App\Support\Platform;

use App\Models\PlatformAdmin;
use Illuminate\Support\Facades\DB;

final class PlatformAdminDetails
{
    public function __construct(private readonly PlatformContext $context) {}

    public function find(string $reference): array
    {
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::ADMINS_VIEW), 403);

        $id = PlatformAdminDirectory::resolve(trim($reference));
        if ($id === null) {
            abort(404);
        }

        $admin = PlatformAdmin::query()
            ->join('users', 'users.id', '=', 'platform_admins.user_id')
            ->select([
                'users.name',
                'users.email',
                'platform_admins.role',
                'platform_admins.status',
                'platform_admins.created_at',
                'platform_admins.updated_at',
            ])
            ->where('platform_admins.id', $id)
            ->first();

        if ($admin === null) {
            abort(404);
        }

        $slugs = DB::table('platform_admin_permission as pivot')
            ->join('platform_permissions as permission', 'permission.slug', '=', 'pivot.permission')
            ->where('pivot.platform_admin_id', $id)
            ->orderBy('pivot.permission')
            ->pluck('permission.slug', 'permission.slug');

        $definitions = PlatformPermissionCatalog::definitions();
        $permissions = [];

        foreach (array_keys($slugs->all()) as $slug) {
            $definition = $definitions[$slug] ?? null;
            if ($definition === null) {
                continue;
            }

            $permissions[] = [
                'slug' => (string) $slug,
                'name' => $definition['name'],
                'description' => $definition['description'] ?? '',
            ];
        }

        $status = (string) $admin->status;

        return [
            'reference' => PlatformAdminDirectory::reference($id),
            'name' => (string) $admin->name,
            'email' => (string) $admin->email,
            'role' => (string) $admin->role,
            'status' => $status,
            'status_label' => PlatformAdminDirectory::STATUS_LABELS[$status] ?? 'Sin clasificar',
            'created_at' => $admin->created_at?->toIso8601String(),
            'updated_at' => $admin->updated_at?->toIso8601String(),
            'permissions' => $permissions,
        ];
    }
}
