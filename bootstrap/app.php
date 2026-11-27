<?php

use App\Console\Scheduling\LoyaltyExpirySchedule;
use App\Http\Middleware\Customer\AuthenticateCustomer;
use App\Http\Middleware\Customer\EnsureCustomerAccount;
use App\Http\Middleware\Customer\RedirectIfCustomerAuthenticated;
use App\Http\Middleware\EnsureTenantPermission;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\Platform\EnsurePlatformAdminActive;
use App\Http\Middleware\Platform\EnsurePlatformAuthenticated;
use App\Http\Middleware\Platform\EnsurePlatformContext;
use App\Http\Middleware\Platform\EnsurePlatformGuest;
use App\Http\Middleware\Platform\EnsurePlatformPermission;
use App\Http\Middleware\Platform\HandlePlatformInertiaRequests;
use App\Http\Middleware\Platform\PreventTenantContextInPlatform;
use App\Http\Middleware\Platform\RejectContaminatedPlatformSession;
use App\Http\Middleware\Platform\StartPlatformSession;
use App\Http\Middleware\Platform\ValidatePlatformCsrfToken;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => require __DIR__.'/../routes/platform.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->group('platform', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            RejectContaminatedPlatformSession::class,
            StartPlatformSession::class,
            ValidatePlatformCsrfToken::class,
            SubstituteBindings::class,
            HandlePlatformInertiaRequests::class,
        ]);

        $middleware->alias([
            'tenant' => ResolveTenant::class,
            'permission' => EnsureTenantPermission::class,
            'customer.auth' => AuthenticateCustomer::class,
            'customer.guest' => RedirectIfCustomerAuthenticated::class,
            'customer.account' => EnsureCustomerAccount::class,
            'platform.auth' => EnsurePlatformAuthenticated::class,
            'platform.guest' => EnsurePlatformGuest::class,
            'platform.active' => EnsurePlatformAdminActive::class,
            'platform.no-tenant' => PreventTenantContextInPlatform::class,
            'platform.context' => EnsurePlatformContext::class,
            'platform.permission' => EnsurePlatformPermission::class,
        ]);

        $middleware->prependToPriorityList(AuthenticatesRequests::class, ResolveTenant::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, StartPlatformSession::class);
        $middleware->prependToPriorityList(StartPlatformSession::class, RejectContaminatedPlatformSession::class);
    })
    ->withSchedule(function (Schedule $schedule): void {
        LoyaltyExpirySchedule::register($schedule);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();
            $renderAsPage = in_array($status, [403, 404, 419, 429, 503], true)
                || ($status === 500 && ! config('app.debug'));

            if ($renderAsPage && ! $request->expectsJson()) {
                return Inertia::render('Error', ['status' => $status])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }

            return $response;
        });
    })->create();
