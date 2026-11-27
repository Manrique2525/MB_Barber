<?php

namespace App\Http\Middleware\Platform;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformGuest
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('platform')->check()) {
            return $next($request);
        }

        return redirect()->route('platform.dashboard');
    }
}
