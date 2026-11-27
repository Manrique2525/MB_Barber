<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class ServicePolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'services.view');
    }

    public function view(User $user, Service $service): bool
    {
        return $this->belongsToCurrentTenant($service) && $this->allows($user, 'services.view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'services.create');
    }

    public function update(User $user, Service $service): bool
    {
        return $this->belongsToCurrentTenant($service) && $this->allows($user, 'services.update');
    }

    public function delete(User $user, Service $service): bool
    {
        return $this->belongsToCurrentTenant($service) && $this->allows($user, 'services.delete');
    }
}
