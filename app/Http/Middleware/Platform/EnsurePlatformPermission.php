<?php

namespace App\Http\Middleware\Platform;

use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! app()->bound(PlatformContext::class)) {
            abort(403);
        }

        $context = app(PlatformContext::class);

        foreach ($permissions as $permission) {
            if ($context->hasPermission($permission)) {
                continue;
            }

            PlatformAuditLogger::record(
                PlatformAuditLogger::ACCESS_DENIED,
                'platform.access',
                'denied',
                context: [
                    'reason' => 'missing_permission',
                    'permission' => $permission,
                ],
            );

            abort(403);
        }

        return $next($request);
    }
}
