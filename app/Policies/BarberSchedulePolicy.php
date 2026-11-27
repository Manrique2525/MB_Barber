<?php

namespace App\Policies;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class BarberSchedulePolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'barber_schedules.view')
            || $this->allows($user, 'appointments.view')
            || $this->allows($user, 'appointments.view_all_barbers')
            || $this->allows($user, 'appointments.view_own');
    }

    public function view(User $user, BarberSchedule $schedule): bool
    {
        if (! $this->belongsToCurrentTenant($schedule)) {
            return false;
        }

        if ($this->allows($user, 'barber_schedules.view') || $this->allows($user, 'appointments.view') || $this->allows($user, 'appointments.view_all_barbers')) {
            return true;
        }

        $barber = $schedule->relationLoaded('barber') ? $schedule->barber : $schedule->barber()->withoutGlobalScope('tenant')->first();

        return $barber instanceof Barber && $this->canViewOwnBarberResource($user, $barber);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'barber_schedules.manage');
    }

    public function update(User $user, BarberSchedule $schedule): bool
    {
        return $this->belongsToCurrentTenant($schedule) && $this->allows($user, 'barber_schedules.manage');
    }

    public function delete(User $user, BarberSchedule $schedule): bool
    {
        return $this->belongsToCurrentTenant($schedule) && $this->allows($user, 'barber_schedules.manage');
    }
}
