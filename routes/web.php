<?php

use App\Http\Controllers\App\AppointmentCareController;
use App\Http\Controllers\App\AppointmentControlCenterController;
use App\Http\Controllers\App\AppointmentIncidentController;
use App\Http\Controllers\App\AuditLogController;
use App\Http\Controllers\App\AvailabilityController;
use App\Http\Controllers\App\BarberController;
use App\Http\Controllers\App\BarberScheduleController;
use App\Http\Controllers\App\BarberServiceController;
use App\Http\Controllers\App\BarberTimeOffController;
use App\Http\Controllers\App\BookingSettingsController;
use App\Http\Controllers\App\BranchController;
use App\Http\Controllers\App\CommissionRuleController;
use App\Http\Controllers\App\CustomerController;
use App\Http\Controllers\App\CustomerMergeController;
use App\Http\Controllers\App\CustomerProfileController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\ExecutiveController;
use App\Http\Controllers\App\LoyaltyAnalyticsController;
use App\Http\Controllers\App\LoyaltyCardController;
use App\Http\Controllers\App\LoyaltyOperationsController;
use App\Http\Controllers\App\LoyaltyProgramController;
use App\Http\Controllers\App\OperationalActivityController;
use App\Http\Controllers\App\ServiceController;
use App\Http\Controllers\App\TenantSettingsController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\TenantSelectionController;
use App\Http\Controllers\Customer\AuthenticatedSessionController as CustomerAuthenticatedSessionController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Support\LoyaltyCardValidationLimiter;
use App\Support\PermissionCatalog;
use App\Support\SystemStatus;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome', [
    'stack' => [
        'backend' => 'Laravel '.app()->version(),
        'runtime' => 'PHP '.PHP_VERSION,
        'frontend' => 'React 19 + TypeScript',
        'styling' => 'Tailwind CSS 4',
        'database' => 'MySQL 8.4 LTS',
    ],
]))->name('home');

Route::middleware(['auth', 'can:view-system-status'])
    ->get('/sistema', fn (SystemStatus $status) => Inertia::render('SystemStatus', $status->payload()))
    ->name('system.status');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/select-tenant', [TenantSelectionController::class, 'show'])->name('tenant.select');
    Route::post('/select-tenant', [TenantSelectionController::class, 'store'])->name('tenant.select.store');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::prefix('mi-cuenta')->group(function (): void {
    Route::middleware('customer.guest')->group(function (): void {
        Route::get('/login', [CustomerAuthenticatedSessionController::class, 'create'])
            ->name('customer.login');
        Route::post('/login', [CustomerAuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('customer.login.store');
    });

    Route::middleware(['customer.auth', 'customer.account'])->group(function (): void {
        Route::get('/', [CustomerDashboardController::class, 'index'])
            ->name('customer.dashboard');
        Route::get('/tiendas/{tenantSlug}', [CustomerDashboardController::class, 'shop'])
            ->name('customer.shop');
        Route::post('/logout', [CustomerAuthenticatedSessionController::class, 'destroy'])
            ->name('customer.logout');
    });
});

Route::prefix('app/{tenantSlug}')
    ->middleware('tenant')
    ->group(function (): void {
        Route::middleware('auth')->group(function (): void {
            Route::get('/', DashboardController::class)->name('app.dashboard');

            Route::get('/audit', [AuditLogController::class, 'index'])
                ->name('app.audit.index');

            Route::get('/settings', [TenantSettingsController::class, 'edit'])->name('app.settings.edit');
            Route::put('/settings', [TenantSettingsController::class, 'update'])->name('app.settings.update');
            Route::put('/settings/timezone', [TenantSettingsController::class, 'updateTimezone'])
                ->name('app.settings.timezone.update');

            Route::resource('branches', BranchController::class)
                ->except(['show'])
                ->names('app.branches');

            Route::get('/customers/{customer}', [CustomerProfileController::class, 'show'])
                ->name('app.customers.show');
            Route::get('/customers/{customer}/duplicates', [CustomerMergeController::class, 'duplicates'])
                ->name('app.customers.duplicates');
            Route::post('/customers/{customer}/merge', [CustomerMergeController::class, 'merge'])
                ->name('app.customers.merge');
            Route::get('/customers/{customer}/loyalty-card', [LoyaltyCardController::class, 'show'])
                ->name('app.customers.loyalty-card');
            Route::post('/customers/{customer}/loyalty-card', [LoyaltyCardController::class, 'store'])
                ->middleware('permission:'.PermissionCatalog::LOYALTY_CARDS_MANAGE)
                ->name('app.customers.loyalty-card.store');
            Route::patch('/customers/{customer}/loyalty-card/rotate', [LoyaltyCardController::class, 'rotate'])
                ->middleware('permission:'.PermissionCatalog::LOYALTY_CARDS_MANAGE)
                ->name('app.customers.loyalty-card.rotate');
            Route::post('/loyalty-card/validate', [LoyaltyCardController::class, 'validateToken'])
                ->middleware([
                    'permission:'.PermissionCatalog::LOYALTY_CARDS_VALIDATE,
                    'throttle:'.LoyaltyCardValidationLimiter::NAME,
                ])
                ->name('app.loyalty-card.validate');

            Route::resource('customers', CustomerController::class)
                ->except(['show'])
                ->names('app.customers');

            Route::patch('/services/{service}/toggle', [ServiceController::class, 'toggle'])
                ->name('app.services.toggle');

            Route::resource('services', ServiceController::class)
                ->names('app.services');

            Route::resource('barbers', BarberController::class)
                ->names('app.barbers');
            Route::patch('/barbers/{barber}/toggle', [BarberController::class, 'toggle'])
                ->name('app.barbers.toggle');

            Route::patch('/commissions/{commission}/toggle', [CommissionRuleController::class, 'toggle'])
                ->name('app.commissions.toggle');
            Route::resource('commissions', CommissionRuleController::class)
                ->names('app.commissions');

            Route::get('/ejecutivo', [ExecutiveController::class, 'dashboard'])
                ->name('app.executive.dashboard');
            Route::get('/ejecutivo/reportes', [ExecutiveController::class, 'reports'])
                ->name('app.executive.reports');
            Route::get('/ejecutivo/reportes/export', [ExecutiveController::class, 'export'])
                ->name('app.executive.reports.export');

            Route::get('/loyalty/analytics', [LoyaltyAnalyticsController::class, 'index'])
                ->name('app.loyalty.analytics');
            Route::get('/loyalty/analytics/export', [LoyaltyAnalyticsController::class, 'export'])
                ->name('app.loyalty.analytics.export');
            Route::get('/loyalty/operations', [LoyaltyOperationsController::class, 'index'])
                ->name('app.loyalty.operations');
            Route::get('/loyalty/accounts/{account}', [LoyaltyOperationsController::class, 'account'])
                ->name('app.loyalty.operations.account');

            Route::patch('/loyalty-programs/{program}/toggle', [LoyaltyProgramController::class, 'toggle'])
                ->name('app.loyalty-programs.toggle');
            Route::resource('loyalty-programs', LoyaltyProgramController::class)
                ->parameters(['loyalty-programs' => 'program'])
                ->names('app.loyalty-programs');

            Route::get('/barbers/{barber}/services', [BarberServiceController::class, 'edit'])
                ->name('app.barbers.services.edit');
            Route::put('/barbers/{barber}/services', [BarberServiceController::class, 'update'])
                ->name('app.barbers.services.update');

            Route::get('/booking-settings', [BookingSettingsController::class, 'edit'])->name('app.booking-settings.edit');
            Route::put('/booking-settings', [BookingSettingsController::class, 'update'])->name('app.booking-settings.update');
            Route::put('/booking-settings/branches/{branch}', [BookingSettingsController::class, 'updateBranch'])->name('app.booking-settings.branches.update');

            Route::get('/barbers/{barber}/schedules', [BarberScheduleController::class, 'index'])->name('app.barbers.schedules.index');
            Route::post('/barbers/{barber}/schedules', [BarberScheduleController::class, 'store'])->name('app.barbers.schedules.store');
            Route::put('/barbers/{barber}/schedules/{schedule}', [BarberScheduleController::class, 'update'])->name('app.barbers.schedules.update');
            Route::delete('/barbers/{barber}/schedules/{schedule}', [BarberScheduleController::class, 'destroy'])->name('app.barbers.schedules.destroy');

            Route::get('/barbers/{barber}/time-offs', [BarberTimeOffController::class, 'index'])->name('app.barbers.time-offs.index');
            Route::post('/barbers/{barber}/time-offs', [BarberTimeOffController::class, 'store'])->name('app.barbers.time-offs.store');
            Route::put('/barbers/{barber}/time-offs/{timeOff}', [BarberTimeOffController::class, 'update'])->name('app.barbers.time-offs.update');
            Route::delete('/barbers/{barber}/time-offs/{timeOff}', [BarberTimeOffController::class, 'destroy'])->name('app.barbers.time-offs.destroy');

            Route::get('/availability', [AvailabilityController::class, 'index'])->name('app.availability.index');
            Route::get('/availability/slots', [AvailabilityController::class, 'show'])->name('app.availability.show');

            Route::get('/control-citas', [AppointmentControlCenterController::class, 'index'])
                ->name('app.appointments.control.index');

            Route::get('/actividad', [OperationalActivityController::class, 'index'])
                ->name('app.activity.index');
            Route::post('/actividad/incidencias', [AppointmentIncidentController::class, 'store'])
                ->name('app.activity.incidents.store');
            Route::patch('/actividad/incidencias/{incident}/resolver', [AppointmentIncidentController::class, 'resolve'])
                ->name('app.activity.incidents.resolve');

            Route::get('/atencion-citas', [AppointmentCareController::class, 'index'])
                ->name('app.appointments.care.index');
        });
    });
