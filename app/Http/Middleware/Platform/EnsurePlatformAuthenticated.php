<?php

namespace App\Http\Middleware\Platform;

use App\Support\Platform\PlatformAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('platform')->check()) {
            return $next($request);
        }

        PlatformAuditLogger::record(
            PlatformAuditLogger::ACCESS_DENIED,
            'platform.auth',
            'failure',
            context: ['reason' => 'unauthenticated'],
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Se requiere autenticación de plataforma.'], 401);
        }

        return redirect()->route('platform.login');
    }
}
