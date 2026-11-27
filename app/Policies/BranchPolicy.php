<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class BranchPolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'branches.view');
    }

    public function view(User $user, Branch $branch): bool
    {
        return $this->belongsToCurrentTenant($branch) && $this->allows($user, 'branches.view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'branches.create');
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->belongsToCurrentTenant($branch) && $this->allows($user, 'branches.update');
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $this->belongsToCurrentTenant($branch) && $this->allows($user, 'branches.delete');
    }
}
