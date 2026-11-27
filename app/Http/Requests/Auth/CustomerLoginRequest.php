<?php

namespace App\Http\Requests\Auth;

use App\Support\AuditLogger;
use App\Support\EmailNormalizer;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email_normalized' => EmailNormalizer::normalize((string) $this->input('email')),
            'password' => (string) $this->input('password'),
        ];

        if (! Auth::guard('customer')->attempt($credentials)) {
            RateLimiter::hit($this->throttleKey());
            AuditLogger::log('customer_auth.login.failed', 'customer_auth', 'failure', context: ['reason' => 'invalid_credentials']);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));
        AuditLogger::log('customer_auth.login.blocked', 'customer_auth', 'blocked', context: ['reason' => 'throttled']);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => RateLimiter::availableIn($this->throttleKey()),
                'minutes' => ceil(RateLimiter::availableIn($this->throttleKey()) / 60),
            ]),
        ]);
    }

    private function throttleKey(): string
    {
        return 'customer|'.Str::transliterate(
            EmailNormalizer::normalize((string) $this->input('email')).'|'.$this->ip(),
        );
    }
}
