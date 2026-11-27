<?php

namespace App\Http\Middleware;

use App\Models\TenantMembership;
use App\Support\TenantContext;
use App\Support\TenantSession;
use App\Support\TenantSlugService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantSlugService $slugs,
        private readonly TenantContext $context,
        private readonly TenantSession $session,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = $this->slugs->normalize((string) $request->route('tenantSlug'));

        if ($slug === '' || $this->slugs->isReserved($slug)) {
            abort(404);
        }

        $record = $this->slugs->find($slug);

        if ($record === null || $record->tenant === null || ! $record->tenant->is_active) {
            abort(404);
        }

        $tenant = $record->tenant;

        if ($record->state === 'alias' || $tenant->slug !== $record->slug) {
            if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
                abort(404);
            }

            return redirect()->to($this->canonicalUrl($request, $tenant->slug), 302);
        }

        $this->context->clear();
        $this->context->setTenant($tenant);

        if (Auth::check()) {
            $user = Auth::user();
            $this->context->setUser($user);

            $membership = TenantMembership::query()
                ->withoutGlobalScope('tenant')
                ->with('role.permissions')
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->first();

            if ($membership === null) {
                abort(403, 'No perteneces a este espacio.');
            }

            $sessionTenantId = $this->session->tenantId();

            if ($sessionTenantId === null) {
                return redirect()->route('tenant.select');
            }

            if ($sessionTenantId !== $tenant->id) {
                abort(403, 'La sesión está vinculada a otro espacio.');
            }

            if ($this->session->membershipId() !== $membership->id) {
                abort(403, 'La sesión está vinculada a otra membresía.');
            }

            $this->context->setMembership($membership);
            $this->context->setPermissions($membership->role->permissions);
        }

        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }

    private function canonicalUrl(Request $request, string $currentSlug): string
    {
        $segments = explode('/', $request->path());

        if (($segments[0] ?? null) === 'app' && isset($segments[1])) {
            $segments[1] = $currentSlug;
        }

        $url = url('/'.implode('/', $segments));

        return $request->getQueryString() === null
            ? $url
            : $url.'?'.$request->getQueryString();
    }
}
