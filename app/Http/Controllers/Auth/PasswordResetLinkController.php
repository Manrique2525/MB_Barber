<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public function create(): Response
    {
        app(TenantContext::class)->clear();

        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink([
            'email_normalized' => $request->normalizedEmail(),
        ]);

        if ($status === Password::RESET_THROTTLED) {
            AuditLogger::log('auth.password_reset_requested', 'auth', 'blocked', context: ['reason' => 'throttled']);

            return back()->withErrors([
                'email' => __($status),
            ]);
        }

        AuditLogger::log('auth.password_reset_requested', 'auth', 'requested');

        // Respuesta uniforme para no revelar si la cuenta existe.
        return back()->with('status', __('passwords.sent'));
    }
}
