<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;
use App\Support\PermissionCatalog;

class LoyaltyCardPolicy
{
    use ChecksTenantPermissions;

    public function manage(User $user): bool
    {
        return $this->allows($user, PermissionCatalog::LOYALTY_CARDS_MANAGE);
    }

    public function validate(User $user): bool
    {
        return $this->allows($user, PermissionCatalog::LOYALTY_CARDS_VALIDATE);
    }
}
