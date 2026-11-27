<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class NewPasswordController extends Controller
{
    public function create(string $token): Response
    {
        app(TenantContext::class)->clear();

        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => request()->string('email')->toString(),
            'status' => session('status'),
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $resetUser = null;

        $status = Password::reset(
            [
                'email_normalized' => $request->normalizedEmail(),
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function (User $user, string $password) use (&$resetUser): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $this->invalidateUserSessions($user);
                $this->invalidatePlatformUserSessions($user);

                $resetUser = $user;
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            AuditLogger::log('auth.password_reset', 'auth', 'success', auditable: $resetUser);

            return redirect()->route('login')->with('status', __('passwords.reset'));
        }

        AuditLogger::log('auth.password_reset', 'auth', 'failure', context: [
            'reason' => $status === Password::RESET_THROTTLED ? 'throttled' : 'invalid_token',
        ]);

        $errorKey = $status === Password::RESET_THROTTLED ? 'email' : 'token';

        return back()->withErrors([
            $errorKey => __($status),
        ]);
    }

    private function invalidateUserSessions(User $user): void
    {
        if ((string) config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');

        try {
            $connection = config('session.connection');
            $query = $connection ? DB::connection($connection)->table($table) : DB::table($table);
            $query->where('user_id', $user->getAuthIdentifier())->delete();
        } catch (Throwable $exception) {
            // No bloquea el restablecimiento si el almacenamiento de sesiones no es compatible.
            report($exception);
        }
    }

    private function invalidatePlatformUserSessions(User $user): void
    {
        $table = (string) config('platform.session.table', 'platform_sessions');

        try {
            $connection = config('platform.session.connection');
            $query = $connection ? DB::connection($connection)->table($table) : DB::table($table);
            $query->where('user_id', $user->getAuthIdentifier())->delete();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
