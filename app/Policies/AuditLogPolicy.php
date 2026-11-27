<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;
use App\Support\TenantContext;

class AuditLogPolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        $context = app(TenantContext::class);

        return $context->tenantId() !== null
            && $context->user() !== null
            && $context->user()->is($user)
            && $context->membership() !== null
            && $context->hasPermission('audit.view');
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $this->belongsToCurrentTenant($auditLog) && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
