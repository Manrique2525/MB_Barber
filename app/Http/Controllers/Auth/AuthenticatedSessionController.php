<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\TenantMembership;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use App\Support\TenantSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): Response
    {
        app(TenantContext::class)->clear();

        return Inertia::render('Auth/Login', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(LoginRequest $request, TenantSession $session): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $memberships = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->with(['tenant', 'role' => fn ($query) => $query->withoutGlobalScope('tenant')])
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->get()
            ->filter(fn (TenantMembership $membership): bool => $membership->tenant?->is_active === true)
            ->values();

        if ($memberships->isEmpty()) {
            AuditLogger::log('auth.login.blocked', 'auth', 'failure', context: ['reason' => 'no_active_tenant_membership']);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Tu cuenta no tiene acceso a ningún espacio activo.',
            ]);
        }

        if ($memberships->count() === 1) {
            $membership = $memberships->first();
            $session->bind($membership);
            AuditLogger::log('auth.login.succeeded', 'auth', 'success', tenantId: $membership->tenant_id);

            return redirect()->route('app.dashboard', [
                'tenantSlug' => $membership->tenant->slug,
            ]);
        }

        $session->clear();
        AuditLogger::log('auth.login.succeeded', 'auth', 'success', context: ['requires_tenant_selection' => true]);

        return redirect()->route('tenant.select');
    }

    public function destroy(Request $request, TenantSession $session): RedirectResponse
    {
        $tenantId = app(TenantContext::class)->tenantId() ?? $session->tenantId();
        AuditLogger::log('auth.logout', 'auth', 'success', tenantId: $tenantId);

        app(TenantContext::class)->clear();
        $session->clear();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
