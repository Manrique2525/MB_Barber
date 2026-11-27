<?php

namespace App\Http\Middleware\Platform;

use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformSessionPayloadReader;
use App\Support\Platform\TenantSessionContamination;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class RejectContaminatedPlatformSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $sessionId = $request->cookies->get((string) config('platform.session.cookie'));

        if (! is_string($sessionId) || $sessionId === '') {
            return $next($request);
        }

        try {
            $payload = app(PlatformSessionPayloadReader::class)->read($sessionId);
        } catch (Throwable) {
            PlatformAuditLogger::record(
                PlatformAuditLogger::CONTEXT_VIOLATION,
                'platform.context',
                'denied',
                context: [
                    'reason' => 'session_payload_read_failed',
                ],
                required: true,
            );

            abort(403, 'No se pudo verificar el aislamiento de la sesión platform.');
        }

        $tenantSessionKeys = TenantSessionContamination::keys($payload);

        if ($tenantSessionKeys !== []) {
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

        return $next($request);
    }
}
