<?php

use App\Http\Controllers\Platform\PlatformAdminController;
use App\Http\Controllers\Platform\PlatformAuditController;
use App\Http\Controllers\Platform\PlatformDashboardController;
use App\Http\Controllers\Platform\PlatformOrganizationController;
use App\Http\Controllers\Platform\PlatformPlanController;
use App\Http\Controllers\Platform\PlatformPlanVersionController;
use App\Http\Controllers\Platform\PlatformSessionController;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Support\Facades\Route;

Route::prefix('sistema')
    ->middleware('platform')
    ->group(function (): void {
        Route::middleware('platform.guest')->group(function (): void {
            Route::get('/acceso', [PlatformSessionController::class, 'create'])
                ->name('platform.login');

            Route::post('/acceso', [PlatformSessionController::class, 'store'])
                ->name('platform.login.store');
        });

        Route::middleware(['platform.auth', 'platform.active', 'platform.no-tenant', 'platform.context'])
            ->group(function (): void {
                Route::get('/panel', [PlatformDashboardController::class, 'index'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::DASHBOARD_VIEW)
                    ->name('platform.dashboard');

                Route::get('/organizaciones', [PlatformOrganizationController::class, 'index'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::ORGANIZATIONS_VIEW)
                    ->name('platform.organizations.index');

                Route::get('/organizaciones/crear', [PlatformOrganizationController::class, 'create'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::ORGANIZATIONS_MANAGE)
                    ->name('platform.organizations.create');

                Route::get('/organizaciones/{tenant}', [PlatformOrganizationController::class, 'show'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::ORGANIZATIONS_VIEW)
                    ->name('platform.organizations.show');

                Route::post('/organizaciones', [PlatformOrganizationController::class, 'store'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::ORGANIZATIONS_MANAGE)
                    ->name('platform.organizations.store');

                Route::get('/planes', [PlatformPlanController::class, 'index'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_VIEW)
                    ->name('platform.plans.index');

                Route::get('/planes/crear', [PlatformPlanController::class, 'create'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plans.create');

                Route::post('/planes', [PlatformPlanController::class, 'store'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plans.store');

                Route::get('/planes/{plan}', [PlatformPlanController::class, 'show'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_VIEW)
                    ->name('platform.plans.show');

                Route::get('/planes/{plan}/editar', [PlatformPlanController::class, 'edit'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plans.edit');

                Route::put('/planes/{plan}', [PlatformPlanController::class, 'update'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plans.update');

                Route::get('/planes/{plan}/descontinuar', [PlatformPlanController::class, 'discontinueForm'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plans.discontinue_form');

                Route::post('/planes/{plan}/descontinuar', [PlatformPlanController::class, 'discontinue'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plans.discontinue');

                Route::get('/planes/{plan}/versiones/crear', [PlatformPlanVersionController::class, 'create'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plan_versions.create');

                Route::post('/planes/{plan}/versiones', [PlatformPlanVersionController::class, 'store'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_MANAGE)
                    ->name('platform.plan_versions.store');

                Route::get('/planes/{plan}/versiones/comparar', [PlatformPlanVersionController::class, 'compare'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLANS_VIEW)
                    ->name('platform.plan_versions.compare');

                Route::get('/planes/{plan}/versiones/{planVersion}/publicar', [PlatformPlanVersionController::class, 'publishForm'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH)
                    ->name('platform.plan_versions.publish_form');

                Route::post('/planes/{plan}/versiones/{planVersion}/publicar', [PlatformPlanVersionController::class, 'publish'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH)
                    ->name('platform.plan_versions.publish');

                Route::get('/planes/{plan}/versiones/{planVersion}/descontinuar', [PlatformPlanVersionController::class, 'discontinueForm'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH)
                    ->name('platform.plan_versions.discontinue_form');

                Route::post('/planes/{plan}/versiones/{planVersion}/descontinuar', [PlatformPlanVersionController::class, 'discontinue'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH)
                    ->name('platform.plan_versions.discontinue');

                Route::get('/auditoria', [PlatformAuditController::class, 'index'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::AUDIT_VIEW)
                    ->name('platform.audit.index');

                Route::get('/administradores', [PlatformAdminController::class, 'index'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::ADMINS_VIEW)
                    ->name('platform.admins.index');

                Route::get('/administradores/{platformAdmin}', [PlatformAdminController::class, 'show'])
                    ->middleware('platform.permission:'.PlatformPermissionCatalog::ADMINS_VIEW)
                    ->name('platform.admins.show');

                Route::post('/salida', [PlatformSessionController::class, 'destroy'])
                    ->name('platform.logout');
            });
    });
