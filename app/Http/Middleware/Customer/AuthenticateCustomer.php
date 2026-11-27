<?php

namespace App\Http\Middleware\Customer;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;

class AuthenticateCustomer extends Authenticate
{
    protected function redirectTo(Request $request): ?string
    {
        return route('customer.login');
    }

    protected function authenticate($request, array $guards)
    {
        parent::authenticate($request, ['customer']);
    }
}
