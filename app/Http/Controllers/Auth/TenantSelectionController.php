<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\TenantMembership;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use App\Support\TenantSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TenantSelectionController extends Controller
{
    public function show(Request $request, TenantSession $session): Response|RedirectResponse
    {
        app(TenantContext::class)->clear();
        $session->clear();

        $memberships = $this->memberships($request);

        if ($memberships->isEmpty()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Tu cuenta no tiene acceso a ningún espacio activo.');
        }

        return Inertia::render('Auth/SelectTenant', [
            'tenants' => $memberships->map(fn (TenantMembership $membership): array => [
                'id' => $membership->tenant_id,
                'public_id' => $membership->tenant->public_id,
                'name' => $membership->tenant->name,
                'slug' => $membership->tenant->slug,
                'role' => $membership->role->name,
            ])->values(),
            'user' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
            ],
        ]);
    }

    public function store(Request $request, TenantSession $session): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer'],
        ]);

        $membership = $this->memberships($request)
            ->firstWhere('tenant_id', (int) $validated['tenant_id']);

        if ($membership === null) {
            abort(403, 'No tienes acceso a ese tenant.');
        }

        $request->session()->regenerate();
        $session->bind($membership);
        AuditLogger::log('auth.login.succeeded', 'auth', 'success', tenantId: $membership->tenant_id, context: [
            'selected_tenant' => true,
        ]);

        return redirect()->route('app.dashboard', [
            'tenantSlug' => $membership->tenant->slug,
        ]);
    }

    private function memberships(Request $request)
    {
        return TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->with(['tenant', 'role' => fn ($query) => $query->withoutGlobalScope('tenant')])
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->get()
            ->filter(fn (TenantMembership $membership): bool => $membership->tenant?->is_active === true)
            ->values();
    }
}
