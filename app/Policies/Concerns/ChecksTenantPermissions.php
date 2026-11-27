<?php

namespace App\Policies\Concerns;

use App\Models\Barber;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait ChecksTenantPermissions
{
    protected function allows(User $user, string $permission): bool
    {
        $context = app(TenantContext::class);

        return $context->tenantId() !== null
            && $context->user() !== null
            && $context->user()->is($user)
            && $context->hasPermission($permission);
    }

    protected function belongsToCurrentTenant(Model $model): bool
    {
        $tenantId = app(TenantContext::class)->tenantId();

        return $tenantId !== null && (int) $model->tenant_id === $tenantId;
    }

    protected function canViewOwnBarberResource(User $user, Barber $barber): bool
    {
        if (! $this->allows($user, 'appointments.view_own')) {
            return false;
        }

        $context = app(TenantContext::class);
        $own = $context->ownBarber();

        return $own !== null && (int) $own->id === (int) $barber->id && $this->belongsToCurrentTenant($barber);
    }

    protected function hasGlobalBarberViewPermission(User $user): bool
    {
        return $this->allows($user, 'appointments.view')
            || $this->allows($user, 'appointments.view_all_barbers')
            || $this->allows($user, 'barber_schedules.view')
            || $this->allows($user, 'barber_time_offs.view');
    }
}
