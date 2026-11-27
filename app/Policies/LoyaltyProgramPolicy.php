<?php

namespace App\Policies;

use App\Models\LoyaltyProgram;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class LoyaltyProgramPolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'tenant.update');
    }

    public function view(User $user, LoyaltyProgram $program): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($program);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'tenant.update');
    }

    public function update(User $user, LoyaltyProgram $program): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($program);
    }

    public function toggle(User $user, LoyaltyProgram $program): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($program);
    }

    public function delete(User $user, LoyaltyProgram $program): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($program);
    }
}
