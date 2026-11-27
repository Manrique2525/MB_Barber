<?php

namespace App\Support;

use Illuminate\Http\Request;

final class LoyaltyCardValidationLimiter
{
    public const NAME = 'loyalty-card-validation';

    public const ATTEMPTS_PER_MINUTE = 30;

    public static function key(Request $request): string
    {
        $tenantId = app(TenantContext::class)->tenantId();
        $userId = $request->user()?->getAuthIdentifier();

        return self::NAME.'|'.($tenantId ?? 'none').'|'.($userId ?? 'guest').'|'.($request->ip() ?? 'unknown');
    }
}
