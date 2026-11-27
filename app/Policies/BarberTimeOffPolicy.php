<?php

namespace App\Policies;

use App\Models\Barber;
use App\Models\BarberTimeOff;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class BarberTimeOffPolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'barber_time_offs.view')
            || $this->allows($user, 'appointments.view')
            || $this->allows($user, 'appointments.view_all_barbers')
            || $this->allows($user, 'appointments.view_own');
    }

    public function view(User $user, BarberTimeOff $timeOff): bool
    {
        if (! $this->belongsToCurrentTenant($timeOff)) {
            return false;
        }

        if ($this->allows($user, 'barber_time_offs.view') || $this->allows($user, 'appointments.view') || $this->allows($user, 'appointments.view_all_barbers')) {
            return true;
        }

        $barber = $timeOff->relationLoaded('barber') ? $timeOff->barber : $timeOff->barber()->withoutGlobalScope('tenant')->first();

        return $barber instanceof Barber && $this->canViewOwnBarberResource($user, $barber);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'barber_time_offs.manage');
    }

    public function update(User $user, BarberTimeOff $timeOff): bool
    {
        return $this->belongsToCurrentTenant($timeOff) && $this->allows($user, 'barber_time_offs.manage');
    }

    public function delete(User $user, BarberTimeOff $timeOff): bool
    {
        return $this->belongsToCurrentTenant($timeOff) && $this->allows($user, 'barber_time_offs.manage');
    }
}
