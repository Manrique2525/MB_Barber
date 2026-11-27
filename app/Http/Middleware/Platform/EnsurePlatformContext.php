<?php

namespace App\Http\Middleware\Platform;

use App\Models\User;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('platform')->user();

        if (! $user instanceof User) {
            PlatformAuditLogger::record(
                PlatformAuditLogger::ACCESS_DENIED,
                'platform.context',
                'failure',
                context: ['reason' => 'missing_platform_user'],
            );

            abort(403);
        }

        $admin = $user->platformAdmin;

        if ($admin === null || (int) $admin->user_id !== (int) $user->getAuthIdentifier() || ! $admin->isActive()) {
            PlatformAuditLogger::record(
                PlatformAuditLogger::ACCESS_DENIED,
                'platform.context',
                'failure',
                context: ['reason' => 'invalid_platform_admin'],
                actorUserId: (int) $user->getAuthIdentifier(),
            );

            abort(403);
        }

        $admin->loadMissing('permissions');
        app()->instance(PlatformContext::class, PlatformContext::fromRequest($request, $user, $admin));

        return $next($request);
    }
}
