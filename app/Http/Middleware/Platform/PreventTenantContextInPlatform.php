<?php

namespace App\Http\Middleware\Platform;

use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\TenantSessionContamination;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PreventTenantContextInPlatform
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantContextBound = app()->bound(TenantContext::class) && app(TenantContext::class)->hasTenant();

        $tenantSessionKeys = $request->hasSession()
            ? TenantSessionContamination::keys($request->session()->all())
            : [];

        if (! $tenantContextBound && $tenantSessionKeys === []) {
            return $next($request);
        }

        PlatformAuditLogger::record(
            PlatformAuditLogger::CONTEXT_VIOLATION,
            'platform.context',
            'denied',
            context: [
                'reason' => 'tenant_context_detected',
                'keys' => $tenantSessionKeys,
            ],
            required: true,
        );

        abort(403, 'El contexto de plataforma no puede combinar datos de tenant.');
    }
}
