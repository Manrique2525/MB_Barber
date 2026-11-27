<?php

namespace App\Services\Platform;

use App\Models\User;
use App\Support\EmailNormalizer;
use Illuminate\Support\Facades\Auth;

final class PlatformAccessService
{
    /**
     * @param  array{email_normalized: string, password: string}  $credentials
     */
    public function findAuthenticatedUser(array $credentials): ?User
    {
        if (! Auth::guard('platform')->validate($credentials)) {
            return null;
        }

        $email = EmailNormalizer::normalize($credentials['email_normalized']);

        if ($email === '') {
            return null;
        }

        return User::query()->where('email_normalized', $email)->first();
    }
}
