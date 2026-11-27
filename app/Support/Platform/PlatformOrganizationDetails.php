<?php

namespace App\Support\Platform;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantMembership;
use Illuminate\Support\Facades\DB;

final class PlatformOrganizationDetails
{
    public function __construct(private readonly PlatformContext $context) {}

    public function find(string $publicId): array
    {
        abort_unless($this->context->hasPermission(PlatformPermissionCatalog::ORGANIZATIONS_VIEW), 403);

        $publicId = trim($publicId);
        if ($publicId === '') {
            abort(404);
        }

        $tenant = Tenant::query()
            ->select([
                'tenants.id',
                'tenants.public_id',
                'tenants.name',
                'tenants.slug',
                'tenants.is_active',
                'tenants.created_at',
                'tenants.updated_at',
            ])
            ->where('tenants.public_id', $publicId)
            ->first();

        if ($tenant === null) {
            abort(404);
        }

        $owners = DB::table('tenant_memberships as membership')
            ->join('roles as role', 'role.id', '=', 'membership.role_id')
            ->join('users as user', 'user.id', '=', 'membership.user_id')
            ->where('membership.tenant_id', $tenant->id)
            ->where('membership.is_active', true)
            ->where('role.tenant_id', $tenant->id)
            ->where('role.slug', 'owner')
            ->orderBy('user.name')
            ->limit(2)
            ->get(['user.name', 'user.email'])
            ->map(fn (object $row): array => [
                'name' => (string) $row->name,
                'email' => (string) $row->email,
            ])
            ->values()
            ->all();

        $branches = Branch::query()
            ->withoutGlobalScope('tenant')
            ->select([
                'branches.public_id',
                'branches.name',
                'branches.is_active',
            ])
            ->where('branches.tenant_id', $tenant->id)
            ->orderBy('branches.name')
            ->get()
            ->map(fn (Branch $branch): array => [
                'public_id' => (string) $branch->public_id,
                'name' => (string) $branch->name,
                'is_active' => (bool) $branch->is_active,
            ])
            ->values()
            ->all();

        $membersCount = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_memberships.tenant_id', $tenant->id)
            ->where('tenant_memberships.is_active', true)
            ->count();

        return [
            'public_id' => (string) $tenant->public_id,
            'name' => (string) $tenant->name,
            'slug' => (string) $tenant->slug,
            'is_active' => (bool) $tenant->is_active,
            'created_at' => $tenant->created_at?->toIso8601String(),
            'updated_at' => $tenant->updated_at?->toIso8601String(),
            'owner' => self::ownerState($owners),
            'branches_count' => count($branches),
            'members_count' => $membersCount,
            'branches' => $branches,
        ];
    }

    public static function ownerState(array $owners): array
    {
        if (count($owners) === 1) {
            return [
                'available' => true,
                'name' => $owners[0]['name'] ?? null,
                'email' => $owners[0]['email'] ?? null,
                'reason' => null,
            ];
        }

        return [
            'available' => false,
            'name' => null,
            'email' => null,
            'reason' => $owners === []
                ? 'No hay un propietario activo con el rol existente.'
                : 'Hay más de un propietario activo; no se muestra una elección arbitraria.',
        ];
    }
}
