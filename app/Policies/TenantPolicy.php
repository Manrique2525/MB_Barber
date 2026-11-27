<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;
use App\Support\TenantContext;

class TenantPolicy
{
    use ChecksTenantPermissions;

    public function view(User $user, Tenant $tenant): bool
    {
        return $this->isCurrentTenant($tenant) && $this->allows($user, 'tenant.view');
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $this->isCurrentTenant($tenant) && $this->allows($user, 'tenant.update');
    }

    private function isCurrentTenant(Tenant $tenant): bool
    {
        return app(TenantContext::class)->tenantId() === $tenant->id;
    }
}
