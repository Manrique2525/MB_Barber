<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $context = app(TenantContext::class);

        if (
            $request->user() === null
            || $context->user() === null
            || ! $context->user()->is($request->user())
            || $context->membership() === null
        ) {
            abort(403);
        }

        foreach ($permissions as $permission) {
            if (! $context->hasPermission($permission)) {
                abort(403);
            }
        }

        return $next($request);
    }
}
