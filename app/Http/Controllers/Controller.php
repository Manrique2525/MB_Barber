<?php

namespace App\Http\Controllers;

use App\Support\TenantContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    protected function tenantRoute(string $name): string
    {
        return route($name, [
            'tenantSlug' => app(TenantContext::class)->tenant()->slug,
        ]);
    }
}
