<?php

namespace App\Http\Middleware\Platform;

use App\Support\Platform\PlatformAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformAdminActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('platform')->user();

        if ($user === null) {
            return redirect()->route('platform.login');
        }

        $admin = $user->platformAdmin;

        if ($admin !== null && $admin->isActive()) {
            return $next($request);
        }

        PlatformAuditLogger::record(
            PlatformAuditLogger::ACCESS_DENIED,
            'platform.auth',
            'failure',
            context: [
                'reason' => $admin === null ? 'missing_platform_admin' : 'inactive_platform_admin',
                'status' => $admin?->status,
            ],
            actorUserId: (int) $user->getAuthIdentifier(),
            actorRole: $admin?->role,
        );

        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login')->withErrors([
            'email' => 'La cuenta de plataforma no está activa.',
        ]);
    }
}
