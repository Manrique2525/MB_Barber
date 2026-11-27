<?php

namespace App\Http\Middleware\Platform;

use App\Support\Platform\PlatformContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

final class HandlePlatformInertiaRequests extends Middleware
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
            'csrfToken' => fn () => $request->session()->token(),
            'platformAuth' => function (): ?array {
                $user = Auth::guard('platform')->user();

                if ($user === null || ! app()->bound(PlatformContext::class)) {
                    return null;
                }

                $context = app(PlatformContext::class);

                return [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $context->role,
                    'permissions' => $context->permissions,
                ];
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
