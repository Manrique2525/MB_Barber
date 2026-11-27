<?php

namespace App\Policies;

use App\Models\BookingSetting;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class BookingSettingPolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'booking_settings.view');
    }

    public function view(User $user, BookingSetting $setting): bool
    {
        return $this->belongsToCurrentTenant($setting) && $this->allows($user, 'booking_settings.view');
    }

    public function update(User $user, ?BookingSetting $setting = null): bool
    {
        if ($setting !== null && ! $this->belongsToCurrentTenant($setting)) {
            return false;
        }

        return $this->allows($user, 'booking_settings.manage');
    }
}
