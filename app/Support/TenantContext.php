<?php

namespace App\Support;

use App\Models\Barber;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    private ?Tenant $tenant = null;

    private ?TenantMembership $membership = null;

    private ?User $user = null;

    /** @var array<string, true> */
    private array $permissions = [];

    public function setTenant(Tenant $tenant): void
    {
        if ($this->tenant !== null && $this->tenant->id !== $tenant->id) {
            $this->membership = null;
            $this->permissions = [];
        }

        $this->tenant = $tenant;
    }

    public function setMembership(?TenantMembership $membership): void
    {
        $this->membership = $membership;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    public function setPermissions(iterable $permissions): void
    {
        $this->permissions = [];

        foreach ($permissions as $permission) {
            $slug = is_string($permission) ? $permission : $permission->slug;
            $this->permissions[$slug] = true;
        }
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function tenantId(): ?int
    {
        return $this->tenant?->id;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function membership(): ?TenantMembership
    {
        return $this->membership;
    }

    public function user(): ?User
    {
        return $this->user;
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return array_keys($this->permissions);
    }

    public function hasPermission(string $permission): bool
    {
        return isset($this->permissions[$permission]);
    }

    /** @param list<string> $permissions */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function isOwner(): bool
    {
        return $this->membership?->role?->slug === 'owner';
    }

    public function ownBarber(): ?Barber
    {
        if ($this->tenant === null || $this->user === null || ! Auth::check() || Auth::id() === null) {
            return null;
        }

        if ((int) Auth::id() !== (int) $this->user->id) {
            return null;
        }

        if (
            $this->membership === null
            || $this->membership->is_active !== true
            || (int) $this->membership->tenant_id !== (int) $this->tenant->id
            || (int) $this->membership->user_id !== (int) $this->user->id
        ) {
            return null;
        }

        return Barber::query()
            ->where('tenant_id', $this->tenant->id)
            ->where('user_id', $this->user->id)
            ->where('is_active', true)
            ->first();
    }

    public function mustLimitToOwnBarber(): bool
    {
        return $this->hasPermission('appointments.view_own')
            && ! $this->hasPermission('appointments.view')
            && ! $this->hasPermission('appointments.view_all_barbers');
    }

    public function clear(): void
    {
        $this->tenant = null;
        $this->membership = null;
        $this->user = null;
        $this->permissions = [];
    }
}
