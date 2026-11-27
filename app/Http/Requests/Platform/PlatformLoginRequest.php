<?php

namespace App\Http\Requests\Platform;

use App\Support\EmailNormalizer;
use App\Support\Platform\PlatformAuditLogger;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class PlatformLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        $allowed = RateLimiter::attempt(
            $this->throttleKey(),
            5,
            fn (): bool => true,
            60,
        );

        if ($allowed) {
            return true;
        }

        PlatformAuditLogger::record(
            PlatformAuditLogger::LOGIN_THROTTLED,
            'platform.auth',
            'failure',
            context: ['reason' => 'rate_limit'],
        );

        throw ValidationException::withMessages([
            'email' => 'Demasiados intentos de acceso. Intenta nuevamente en un minuto.',
        ])->status(429);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function normalizedEmail(): string
    {
        return EmailNormalizer::normalize((string) $this->input('email'));
    }

    private function throttleKey(): string
    {
        return 'platform-login|'.$this->ip().'|'.$this->normalizedEmail();
    }
}
