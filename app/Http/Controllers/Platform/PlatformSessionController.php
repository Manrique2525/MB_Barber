<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\PlatformLoginRequest;
use App\Models\User;
use App\Services\Platform\PlatformAccessService;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformSessionController extends Controller
{
    public function create(): Response
    {
        app(TenantContext::class)->clear();

        return Inertia::render('Platform/Auth/Login', [
            'status' => session('status'),
        ]);
    }

    public function store(PlatformLoginRequest $request, PlatformAccessService $access): RedirectResponse
    {
        $user = $access->findAuthenticatedUser([
            'email_normalized' => $request->normalizedEmail(),
            'password' => (string) $request->input('password'),
        ]);

        if ($user === null) {
            PlatformAuditLogger::record(
                PlatformAuditLogger::LOGIN_FAILURE,
                'platform.auth',
                'failure',
                context: ['reason' => 'invalid_credentials'],
            );

            throw ValidationException::withMessages([
                'email' => 'Las credenciales no son válidas para el acceso de plataforma.',
            ]);
        }

        $admin = $user->platformAdmin()->with('permissions')->first();

        if ($admin === null || ! $admin->isActive() || ! $admin->hasPermission(PlatformPermissionCatalog::DASHBOARD_VIEW)) {
            PlatformAuditLogger::record(
                PlatformAuditLogger::ACCESS_DENIED,
                'platform.auth',
                'denied',
                context: [
                    'reason' => $admin === null ? 'missing_platform_admin' : 'inactive_or_unauthorized_platform_admin',
                    'status' => $admin?->status,
                ],
                actorUserId: (int) $user->getAuthIdentifier(),
                actorRole: $admin?->role,
            );

            throw ValidationException::withMessages([
                'email' => 'Las credenciales no son válidas para el acceso de plataforma.',
            ]);
        }

        PlatformAuditLogger::record(
            PlatformAuditLogger::LOGIN_SUCCESS,
            'platform.auth',
            'success',
            actorUserId: (int) $user->getAuthIdentifier(),
            actorPlatformAdminId: (int) $admin->getKey(),
            actorRole: (string) $admin->role,
            required: true,
        );

        $request->session()->regenerate();
        Auth::guard('platform')->login($user);

        return redirect()->intended(route('platform.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::guard('platform')->user();
        $admin = $user instanceof User ? $user->platformAdmin : null;

        PlatformAuditLogger::record(
            PlatformAuditLogger::LOGOUT,
            'platform.auth',
            'success',
            actorUserId: $user === null ? null : (int) $user->getAuthIdentifier(),
            actorPlatformAdminId: $admin?->getKey() === null ? null : (int) $admin->getKey(),
            actorRole: $admin?->role,
        );

        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login')->with('status', 'Sesión de plataforma finalizada.');
    }
}
