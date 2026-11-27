<?php

namespace App\Support\Platform;

use App\Models\PlatformAuditLog;
use App\Support\AuditContextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class PlatformAuditLogger
{
    public const LOGIN_SUCCESS = 'platform.auth.login.success';

    public const LOGIN_FAILURE = 'platform.auth.login.failure';

    public const LOGIN_THROTTLED = 'platform.auth.login.throttled';

    public const LOGOUT = 'platform.auth.logout';

    public const ACCESS_DENIED = 'platform.auth.access_denied';

    public const CONTEXT_VIOLATION = 'platform.context.violation';

    public const ADMIN_CREATED = 'platform.admin.created';

    public const ADMIN_STATUS_CHANGED = 'platform.admin.status_changed';

    public const ADMIN_ROLE_CHANGED = 'platform.admin.role_changed';

    public const ADMIN_PERMISSIONS_CHANGED = 'platform.admin.permissions_changed';

    public const ORGANIZATION_CREATED = 'platform.organization.created';

    public const PLAN_CREATED = 'platform.plan.created';

    public const PLAN_UPDATED = 'platform.plan.updated';

    public const PLAN_VERSION_CREATED = 'platform.plan.version_created';

    public const PLAN_VERSION_PUBLISHED = 'platform.plan.version_published';

    public const PLAN_DISCONTINUED = 'platform.plan.discontinued';

    public const PLAN_VERSION_DISCONTINUED = 'platform.plan.version_discontinued';

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function record(
        string $action,
        string $module,
        string $result = 'success',
        array $context = [],
        array $before = [],
        array $after = [],
        ?int $actorUserId = null,
        ?int $actorPlatformAdminId = null,
        ?string $actorRole = null,
        ?string $entityType = null,
        ?string $entityId = null,
        bool $required = false,
    ): void {
        $request = app()->bound('request') ? app('request') : null;
        $platformContext = app()->bound(PlatformContext::class) ? app(PlatformContext::class) : null;

        if ($platformContext !== null) {
            $actorUserId ??= $platformContext->userId;
            $actorPlatformAdminId ??= $platformContext->platformAdminId;
            $actorRole ??= $platformContext->role;
        }

        $requestId = $platformContext?->requestId ?? self::requestId($request);
        $ipAddress = $platformContext?->ipAddress ?? $request?->ip();
        $userAgent = $platformContext?->userAgent ?? self::userAgent($request);
        $sessionFingerprint = $platformContext?->sessionFingerprint ?? self::sessionFingerprint($request);

        if ($platformContext !== null) {
            $context = array_merge($platformContext->toAuditContext(), $context);
        }

        $sanitizedContext = AuditContextSanitizer::sanitize($context);
        $sanitizedBefore = AuditContextSanitizer::sanitize($before);
        $sanitizedAfter = AuditContextSanitizer::sanitize($after);

        try {
            PlatformAuditLog::query()->create([
                'actor_user_id' => $actorUserId,
                'actor_platform_admin_id' => $actorPlatformAdminId,
                'actor_role' => $actorRole === null ? null : substr($actorRole, 0, 50),
                'action' => substr($action, 0, 100),
                'module' => substr($module, 0, 100),
                'result' => substr($result, 0, 30),
                'entity_type' => $entityType === null ? null : substr($entityType, 0, 150),
                'entity_id' => $entityId === null ? null : substr($entityId, 0, 100),
                'request_id' => substr($requestId, 0, 100),
                'ip_address' => $ipAddress === null ? null : substr($ipAddress, 0, 45),
                'user_agent' => $userAgent,
                'session_fingerprint' => $sessionFingerprint,
                'context' => $sanitizedContext === [] ? null : $sanitizedContext,
                'before' => $sanitizedBefore === [] ? null : $sanitizedBefore,
                'after' => $sanitizedAfter === [] ? null : $sanitizedAfter,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            if ($required) {
                throw new RuntimeException(
                    'No se pudo registrar la auditoría de plataforma; la operación no continúa.',
                    previous: $exception,
                );
            }
        }
    }

    private static function requestId(?Request $request): string
    {
        $header = $request?->header('X-Request-Id');

        if (is_string($header) && $header !== '') {
            return substr($header, 0, 100);
        }

        return (string) Str::uuid();
    }

    private static function userAgent(?Request $request): ?string
    {
        $userAgent = $request?->userAgent();

        return $userAgent === null ? null : substr($userAgent, 0, 1000);
    }

    private static function sessionFingerprint(?Request $request): ?string
    {
        if ($request === null || ! $request->hasSession()) {
            return null;
        }

        return substr(hash_hmac('sha256', $request->session()->getId(), (string) config('app.key')), 0, 100);
    }
}
