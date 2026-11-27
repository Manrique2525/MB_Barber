<?php

namespace App\Policies;

use App\Models\CommissionRule;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class CommissionRulePolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'tenant.update');
    }

    public function view(User $user, CommissionRule $rule): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($rule);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'tenant.update');
    }

    public function update(User $user, CommissionRule $rule): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($rule);
    }

    public function toggle(User $user, CommissionRule $rule): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($rule);
    }

    public function delete(User $user, CommissionRule $rule): bool
    {
        return $this->allows($user, 'tenant.update') && $this->belongsToCurrentTenant($rule);
    }
}
