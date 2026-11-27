<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantPermissions;

class CustomerPolicy
{
    use ChecksTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'customers.view');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->belongsToCurrentTenant($customer) && $this->allows($user, 'customers.view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'customers.create');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->belongsToCurrentTenant($customer) && $this->allows($user, 'customers.update');
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->belongsToCurrentTenant($customer) && $this->allows($user, 'customers.delete');
    }
}
