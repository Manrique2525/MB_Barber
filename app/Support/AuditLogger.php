<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class AuditLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function log(
        string $action,
        string $module,
        string $result = 'success',
        ?int $tenantId = null,
        ?Model $auditable = null,
        array $context = [],
    ): void {
        try {
            $tenantId ??= app(TenantContext::class)->tenantId();
            $user = Auth::user();

            $sanitized = self::sanitize($context);

            AuditLog::query()->create([
                'tenant_id' => $tenantId,
                'user_id' => $user?->id,
                'action' => $action,
                'module' => $module,
                'auditable_type' => $auditable?->getMorphClass(),
                'auditable_id' => $auditable?->getKey(),
                'result' => $result,
                'context' => $sanitized === [] ? null : $sanitized,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param  array<mixed>  $data
     * @return array<string, mixed>
     */
    private static function sanitize(array $data, int $depth = 0): array
    {
        return AuditContextSanitizer::sanitize($data, $depth);
    }

    private static function isSensitiveKey(string $key): bool
    {
        return AuditContextSanitizer::sanitize([$key => 'valor']) === [];
    }
}
