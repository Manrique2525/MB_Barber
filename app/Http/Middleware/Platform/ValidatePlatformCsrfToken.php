<?php

namespace App\Http\Middleware\Platform;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

final class ValidatePlatformCsrfToken extends PreventRequestForgery
{
    protected function runningUnitTests()
    {
        return false;
    }

    protected function getTokenFromRequest($request)
    {
        return $request->input('_token') ?: $request->header('X-CSRF-TOKEN');
    }

    public function shouldAddXsrfTokenCookie()
    {
        return false;
    }
}
