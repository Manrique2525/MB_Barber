<?php

namespace App\Policies;

use App\Models\Barber;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class BarberPolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'barbers.view');
    }

    public function view(User $user, Barber $barber): bool
    {
        return $this->belongsToCurrentTenant($barber) && $this->allows($user, 'barbers.view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'barbers.create');
    }

    public function update(User $user, Barber $barber): bool
    {
        return $this->belongsToCurrentTenant($barber) && $this->allows($user, 'barbers.update');
    }

    public function delete(User $user, Barber $barber): bool
    {
        return $this->belongsToCurrentTenant($barber) && $this->allows($user, 'barbers.delete');
    }
}
