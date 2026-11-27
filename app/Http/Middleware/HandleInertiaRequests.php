<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name', 'MB Barber'),
            'auth' => fn () => $request->user() === null ? null : [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
            ],
            'customerAuth' => fn () => Auth::guard('customer')->user() === null ? null : [
                'name' => Auth::guard('customer')->user()->name,
                'email' => Auth::guard('customer')->user()->email,
            ],
            'tenant' => function (): ?array {
                $tenant = app(TenantContext::class)->tenant();

                return $tenant === null ? null : [
                    'public_id' => $tenant->public_id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'currency_code' => $tenant->currency_code,
                    'currency_scale' => $tenant->currency_scale,
                ];
            },
            'role' => function (): ?array {
                $role = app(TenantContext::class)->membership()?->role;

                return $role === null ? null : [
                    'name' => $role->name,
                    'slug' => $role->slug,
                ];
            },
            'own_barber' => function (): ?array {
                $barber = app(TenantContext::class)->ownBarber();

                if ($barber === null) {
                    return null;
                }

                $payload = [
                    'available' => true,
                    'display_name' => $barber->full_name,
                ];

                if (filled($barber->public_id)) {
                    $payload['public_id'] = $barber->public_id;
                }

                return $payload;
            },
            'permissions' => fn () => app(TenantContext::class)->permissions(),
            'canViewSystemStatus' => fn () => $request->user() !== null
                && Gate::forUser($request->user())->allows('view-system-status'),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'duplicateCandidates' => fn () => $request->session()->get('duplicate_candidates'),
            ],
        ];
    }
}
