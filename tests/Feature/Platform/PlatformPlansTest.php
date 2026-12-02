<?php

namespace Tests\Feature\Platform;

use App\Models\Plan;
use App\Models\PlanChangeApplication;
use App\Models\PlanVersion;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Services\Platform\PlanChangeScopeService;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

final class PlatformPlansTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_plan_catalog_requires_platform_permission(): void
    {
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
        ]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $user->getAuthIdentifier(),
        ];
        $before = $this->auditLogCount($filters);

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes')
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_authorized_admin_can_list_plans_without_internal_identifiers(): void
    {
        $token = $this->token();
        $this->plan(['key' => 'basico-'.$token, 'name' => 'Básico '.$token]);
        [$user] = $this->createPlatformUser();

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes?q='.$token)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Plans/Index')
                ->where('plans.total', 1)
                ->has('plans.data', 1)
                ->where('plans.data.0.key', 'basico-'.$token)
                ->where('plans.data.0.name', 'Básico '.$token)
                ->where('plans.data.0.status', 'draft')
                ->missing('plans.data.0.id')
                ->missing('plans.data.0.created_by_platform_admin_id')
            );

        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_create_plan_requires_manage_permission(): void
    {
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
        ]);

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes', [
                'name' => 'Plan sin permiso',
                'key' => 'sin-permiso',
            ])
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_authorized_admin_can_create_plan_and_audit_it(): void
    {
        [$user, $admin] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
        ]);
        $name = 'Profesional '.$this->token();

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes', [
                'name' => $name,
                'key' => '',
                'description' => 'Plan de prueba sin datos comerciales.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('plans', [
            'name' => $name,
            'status' => 'draft',
            'created_by_platform_admin_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => PlatformAuditLogger::PLAN_CREATED,
            'result' => 'success',
            'actor_platform_admin_id' => $admin->id,
            'entity_type' => 'plan',
        ]);
    }

    public function test_plan_detail_hides_internal_identifiers(): void
    {
        $plan = $this->plan();
        [$user] = $this->createPlatformUser();

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes/'.$plan->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Plans/Show')
                ->where('plan.public_id', $plan->public_id)
                ->where('plan.key', $plan->key)
                ->where('plan.published_version', null)
                ->has('versions', 0)
                ->missing('plan.id')
                ->missing('plan.created_by_platform_admin_id')
            );
    }

    public function test_version_creation_requires_manage_permission(): void
    {
        $plan = $this->plan();
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
        ]);

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones', [
                'summary' => 'Versión sin permiso',
            ])
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_authorized_admin_can_create_immutable_draft_version(): void
    {
        $plan = $this->plan();
        [$user] = $this->createPlatformUser();

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones', $this->commercialPayload([
                'summary' => 'Ajustes de catálogo',
                'notes' => 'Cambios documentales con precios y límites explícitos.',
            ]))
            ->assertRedirect();

        $version = PlanVersion::query()->forPlan($plan)->firstOrFail();

        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'plan_id' => $plan->id,
            'version' => 1,
            'summary' => 'Ajustes de catálogo',
            'monthly_price_minor' => 19900,
            'annual_price_minor' => 199000,
            'currency_code' => 'MXN',
            'billing_period' => 'monthly',
            'status' => 'draft',
        ]);
        $this->assertSame(2, $version->limits()->count());
        $this->assertDatabaseHas('plan_version_limits', [
            'plan_version_id' => $version->id,
            'feature_key' => 'branches',
            'limit_value' => 2,
            'limit_unit' => 'sucursales',
            'enforcement' => 'hard',
        ]);
        $this->assertDatabaseHas('plan_version_limits', [
            'plan_version_id' => $version->id,
            'feature_key' => 'monthly_appointments',
            'limit_value' => 500,
            'limit_unit' => 'citas por mes',
            'enforcement' => 'soft',
        ]);
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => PlatformAuditLogger::PLAN_VERSION_CREATED,
            'result' => 'success',
            'entity_type' => 'plan_version',
            'entity_id' => $version->public_id,
        ]);
    }

    public function test_publish_requires_publish_permission(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
        ]);

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', [
                'scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
                'notes' => 'Publicación de prueba sin efecto comercial.',
                'confirm' => true,
            ])
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_publish_records_explicit_scope_without_application_effects(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [$user, $admin] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
            PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
        ]);

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', [
                'scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
                'notes' => 'Publicación registrada sin aplicar cambios.',
                'confirm' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'status' => 'published',
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
            'published_by_platform_admin_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => 'active',
        ]);
        $this->assertSame(1, PlanChangeApplication::query()->count());
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => PlatformAuditLogger::PLAN_VERSION_PUBLISHED,
            'result' => 'success',
            'entity_type' => 'plan_version',
            'entity_id' => $version->public_id,
        ]);
    }

    public function test_published_version_cannot_be_published_twice(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
            PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
        ]);

        $payload = [
            'scope' => PlanChangeScopeService::SCOPE_NEW_AND_RENEWALS,
            'notes' => 'Primera publicación registrada correctamente.',
            'confirm' => true,
        ];

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', $payload)
            ->assertRedirect();

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', $payload)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, PlanChangeApplication::query()->count());
    }

    public function test_immediate_scope_requires_effective_date(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
            PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
        ]);

        $response = $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', [
                'scope' => PlanChangeScopeService::SCOPE_IMMEDIATE,
                'effective_at' => '',
                'notes' => 'Publicación inmediata sin fecha indicada.',
                'confirm' => true,
            ]);

        $this->assertPlatformValidationError($response, 'effective_at');
    }

    public function test_publish_requires_explicit_confirmation(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
            PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
        ]);

        $response = $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', [
                'scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
                'notes' => 'Publicación sin confirmación explícita.',
                'confirm' => false,
            ]);

        $this->assertPlatformValidationError($response, 'confirm');

        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'status' => 'draft',
        ]);
    }

    public function test_published_version_content_cannot_be_overwritten_or_deleted(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [, $admin] = $this->createPlatformUser();
        $version->update([
            'status' => 'published',
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
            'published_at' => now(),
            'published_by_platform_admin_id' => $admin->id,
        ]);

        try {
            $version->update(['summary' => 'Resumen sobrescrito']);
            $this->fail('La versión publicada permitió sobrescribir su contenido.');
        } catch (RuntimeException) {
        }

        try {
            $version->delete();
            $this->fail('La versión publicada permitió eliminarse.');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'summary' => 'Versión inicial',
            'status' => 'published',
        ]);
    }

    public function test_plan_key_is_immutable_after_creation(): void
    {
        $plan = $this->plan();
        $originalKey = $plan->key;

        try {
            $plan->update(['key' => 'clave-modificada']);
            $this->fail('El identificador del plan permitió modificarse.');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'key' => $originalKey,
        ]);
    }

    public function test_version_numbers_are_consecutive_and_unique(): void
    {
        $plan = $this->plan();
        [$user] = $this->createPlatformUser();
        $endpoint = '/sistema/planes/'.$plan->public_id.'/versiones';

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post($endpoint, array_merge([
                'summary' => 'Primera versión del plan',
            ], $this->commercialPayload()))
            ->assertRedirect();
        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post($endpoint, array_merge([
                'summary' => 'Segunda versión del plan',
            ], $this->commercialPayload()))
            ->assertRedirect();

        $this->assertDatabaseHas('plan_versions', [
            'plan_id' => $plan->id,
            'version' => 1,
        ]);
        $this->assertDatabaseHas('plan_versions', [
            'plan_id' => $plan->id,
            'version' => 2,
        ]);
        $this->assertSame(2, PlanVersion::query()->forPlan($plan)->count());
    }

    public function test_current_published_version_uses_deterministic_order(): void
    {
        $plan = $this->plan();
        $first = $this->version($plan);
        $second = PlanVersion::query()->create([
            'plan_id' => $plan->id,
            'version' => 2,
            'summary' => 'Versión posterior',
            'status' => 'draft',
        ]);
        $samePublishedAt = now()->toDateTimeString();

        PlanVersion::query()->whereKey($first->id)->update([
            'status' => 'published',
            'published_at' => $samePublishedAt,
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
        ]);
        PlanVersion::query()->whereKey($second->id)->update([
            'status' => 'published',
            'published_at' => $samePublishedAt,
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
        ]);

        $current = PlanVersion::query()->forPlan($plan)->currentPublished()->first();

        $this->assertSame(2, (int) $current?->version);
    }

    public function test_version_creation_rejects_currency_other_than_mxn(): void
    {
        $plan = $this->plan();
        [$user] = $this->createPlatformUser();

        $response = $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones', $this->commercialPayload([
                'currency_code' => 'USD',
            ]));

        $this->assertPlatformValidationError($response, 'currency_code');

        $this->assertSame(0, PlanVersion::query()->forPlan($plan)->count());
    }

    public function test_version_creation_rejects_invalid_enforcement_for_limit(): void
    {
        $plan = $this->plan();
        [$user] = $this->createPlatformUser();

        $response = $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones', $this->commercialPayload([
                'limits' => [
                    [
                        'feature_key' => 'branches',
                        'limit_value' => 2,
                        'limit_unit' => 'sucursales',
                        'enforcement' => 'soft',
                    ],
                ],
            ]));

        $this->assertPlatformValidationError($response, 'limits');

        $this->assertSame(0, PlanVersion::query()->forPlan($plan)->count());
    }

    public function test_zero_prices_are_allowed_for_free_plans(): void
    {
        $plan = $this->plan();
        [$user] = $this->createPlatformUser();

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones', $this->commercialPayload([
                'summary' => 'Plan gratuito',
                'monthly_price' => '0',
                'annual_price' => '0.00',
                'limits' => [],
            ]))
            ->assertRedirect();

        $version = PlanVersion::query()->forPlan($plan)->firstOrFail();

        $this->assertSame(0, (int) $version->monthly_price_minor);
        $this->assertSame(0, (int) $version->annual_price_minor);
        $this->assertSame(0, $version->limits()->count());
    }

    public function test_limit_rows_are_immutable(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        $limit = $version->limits()->firstOrFail();

        try {
            $limit->update(['limit_value' => 999]);
            $this->fail('El límite de la versión permitió modificarse.');
        } catch (RuntimeException) {
        }

        try {
            $limit->delete();
            $this->fail('El límite de la versión permitió eliminarse.');
        } catch (RuntimeException) {
        }

        $this->assertDatabaseHas('plan_version_limits', [
            'id' => $limit->id,
            'limit_value' => 2,
        ]);
    }

    public function test_plan_detail_exposes_commercial_snapshot_after_publication(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [$user] = $this->createPlatformUser();

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', [
                'scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
                'notes' => 'Publicación con datos comerciales visibles.',
                'confirm' => true,
            ])
            ->assertRedirect();

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes/'.$plan->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Plans/Show')
                ->where('plan.published_version.commercial.currency_code', 'MXN')
                ->where('plan.published_version.commercial.monthly_price', '199.00')
                ->where('plan.published_version.commercial.annual_price', '1990.00')
                ->where('plan.published_version.commercial.billing_period', 'monthly')
                ->where('plan.published_version.commercial.billing_period_label', 'Mensual')
                ->where('plan.published_version.commercial.limits.0.feature_key', 'branches')
                ->where('plan.published_version.commercial.limits.0.enforcement', 'hard')
                ->has('versions', 1)
                ->where('versions.0.is_current', true)
                ->where('versions.0.commercial.monthly_price_minor', 19900)
            );
    }

    public function test_version_cannot_be_created_as_published(): void
    {
        $plan = $this->plan();

        try {
            PlanVersion::query()->create([
                'plan_id' => $plan->id,
                'version' => 1,
                'summary' => 'Publicación directa no autorizada',
                'status' => 'published',
            ]);
            $this->fail('La versión permitió crearse como publicada.');
        } catch (RuntimeException) {
        }

        $this->assertSame(0, PlanVersion::query()->forPlan($plan)->count());
    }

    public function test_limits_cannot_be_added_to_published_version(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [, $admin] = $this->createPlatformUser();
        $version->update([
            'status' => 'published',
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
            'published_at' => now(),
            'published_by_platform_admin_id' => $admin->id,
        ]);

        try {
            $version->limits()->create([
                'feature_key' => 'active_users',
                'limit_value' => 10,
                'limit_unit' => 'usuarios activos',
                'enforcement' => 'hard',
            ]);
            $this->fail('La versión publicada permitió añadir límites.');
        } catch (RuntimeException) {
        }

        $this->assertSame(1, $version->limits()->count());
    }

    public function test_version_without_commercial_data_cannot_be_published(): void
    {
        $plan = $this->plan();
        $version = PlanVersion::query()->create([
            'plan_id' => $plan->id,
            'version' => 1,
            'summary' => 'Versión histórica sin datos comerciales',
            'status' => 'draft',
        ]);
        [$user] = $this->createPlatformUser();

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/publicar', [
                'scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
                'notes' => 'Publicación intentada sin datos comerciales.',
                'confirm' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'status' => 'draft',
        ]);
    }

    public function test_plan_discontinuation_requires_manage_permission(): void
    {
        $plan = $this->plan(['status' => 'active']);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
        ]);

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/descontinuar', [
                'reason' => 'El plan ya no estará disponible para nuevas contrataciones.',
                'confirm' => true,
            ])
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => 'active',
        ]);
    }

    public function test_authorized_admin_can_discontinue_plan_and_preserve_history(): void
    {
        $plan = $this->plan(['status' => 'active']);
        $version = $this->version($plan);
        [$user, $admin] = $this->createPlatformUser();
        $version->update([
            'status' => 'published',
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
            'published_at' => now(),
            'published_by_platform_admin_id' => $admin->id,
        ]);
        $reason = 'El plan fue sustituido por una nueva propuesta comercial.';

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/descontinuar', [
                'reason' => $reason,
                'confirm' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => 'discontinued',
        ]);
        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'status' => 'discontinued',
            'summary' => 'Versión inicial',
        ]);

        $log = PlatformAuditLog::query()
            ->where('action', PlatformAuditLogger::PLAN_DISCONTINUED)
            ->where('entity_type', 'plan')
            ->where('entity_id', $plan->public_id)
            ->firstOrFail();

        $this->assertSame($admin->id, $log->actor_platform_admin_id);
        $this->assertNotNull($log->created_at);
        $this->assertSame($reason, $log->context['notes']);
        $this->assertContains($version->public_id, $log->context['version_public_ids']);
    }

    public function test_plan_discontinuation_requires_explicit_confirmation(): void
    {
        $plan = $this->plan(['status' => 'active']);
        [$user] = $this->createPlatformUser();

        $response = $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/descontinuar', [
                'reason' => 'Descontinuación intentada sin confirmación explícita.',
                'confirm' => false,
            ]);

        $this->assertPlatformValidationError($response, 'confirm');

        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => 'active',
        ]);
    }

    public function test_version_discontinuation_requires_publish_permission(): void
    {
        $plan = $this->plan(['status' => 'active']);
        $version = $this->version($plan);
        [, $admin] = $this->createPlatformUser();
        $version->update([
            'status' => 'published',
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
            'published_at' => now(),
            'published_by_platform_admin_id' => $admin->id,
        ]);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
        ]);

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/descontinuar', [
                'reason' => 'La versión deja de estar disponible para nuevas asignaciones.',
                'confirm' => true,
            ])
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'status' => 'published',
        ]);
    }

    public function test_authorized_admin_can_discontinue_published_version(): void
    {
        $plan = $this->plan(['status' => 'active']);
        $version = $this->version($plan);
        [$user, $admin] = $this->createPlatformUser();
        $version->update([
            'status' => 'published',
            'published_scope' => PlanChangeScopeService::SCOPE_NEW_ONLY,
            'published_at' => now(),
            'published_by_platform_admin_id' => $admin->id,
        ]);
        $reason = 'La versión queda retirada para nuevas asignaciones.';

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/planes/'.$plan->public_id.'/versiones/'.$version->public_id.'/descontinuar', [
                'reason' => $reason,
                'confirm' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('plan_versions', [
            'id' => $version->id,
            'status' => 'discontinued',
            'summary' => 'Versión inicial',
        ]);
        $this->assertDatabaseHas('plans', [
            'id' => $plan->id,
            'status' => 'active',
        ]);

        $log = PlatformAuditLog::query()
            ->where('action', PlatformAuditLogger::PLAN_VERSION_DISCONTINUED)
            ->where('entity_type', 'plan_version')
            ->where('entity_id', $version->public_id)
            ->firstOrFail();

        $this->assertSame($admin->id, $log->actor_platform_admin_id);
        $this->assertNotNull($log->created_at);
        $this->assertSame($reason, $log->context['notes']);
        $this->assertSame($plan->public_id, $log->context['plan_public_id']);

        $version->refresh();

        try {
            $version->update(['summary' => 'Resumen sobrescrito']);
            $this->fail('La versión descontinuada permitió sobrescribir su contenido.');
        } catch (RuntimeException) {
        }

        try {
            $version->delete();
            $this->fail('La versión descontinuada permitió eliminarse.');
        } catch (RuntimeException) {
        }
    }

    public function test_version_comparison_requires_plan_view_permission(): void
    {
        $plan = $this->plan();
        $from = $this->version($plan);
        $to = PlanVersion::query()->create([
            'plan_id' => $plan->id,
            'version' => 2,
            'summary' => 'Versión posterior',
            'status' => 'draft',
        ]);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
        ]);

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes/'.$plan->public_id.'/versiones/comparar?from='.$from->public_id.'&to='.$to->public_id)
            ->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_authorized_admin_can_compare_versions_of_the_same_plan(): void
    {
        $plan = $this->plan();
        $from = $this->version($plan);
        $from->limits()->create([
            'feature_key' => 'monthly_appointments',
            'limit_value' => 500,
            'limit_unit' => 'citas por mes',
            'enforcement' => 'soft',
        ]);
        $to = PlanVersion::query()->create([
            'plan_id' => $plan->id,
            'version' => 2,
            'summary' => 'Versión posterior',
            'notes' => 'Versión de prueba con datos comerciales.',
            'monthly_price_minor' => 24900,
            'annual_price_minor' => 249000,
            'currency_code' => 'MXN',
            'billing_period' => 'annual',
            'status' => 'draft',
        ]);
        $to->limits()->create([
            'feature_key' => 'branches',
            'limit_value' => 4,
            'limit_unit' => 'sucursales',
            'enforcement' => 'hard',
        ]);
        $to->limits()->create([
            'feature_key' => 'monthly_appointments',
            'limit_value' => 800,
            'limit_unit' => 'citas por mes',
            'enforcement' => 'soft',
        ]);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
        ]);

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes/'.$plan->public_id.'/versiones/comparar?from='.$from->public_id.'&to='.$to->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Plans/Versions/Compare')
                ->where('comparison.from.public_id', $from->public_id)
                ->where('comparison.to.public_id', $to->public_id)
                ->where('comparison.summary.added', 0)
                ->where('comparison.summary.removed', 0)
                ->where('comparison.summary.modified', 6)
                ->where('comparison.summary.total_changes', 6)
                ->where('comparison.field_groups.1.rows.1.from_display', 'MXN 199.00')
                ->where('comparison.field_groups.1.rows.1.to_display', 'MXN 249.00')
                ->where('comparison.limit_changes.0.change', 'modified')
                ->where('comparison.limit_changes.1.change', 'modified')
                ->missing('comparison.from.id')
                ->missing('comparison.limit_changes.0.id')
                ->missing('plan.id')
            );
    }

    public function test_versions_from_another_plan_cannot_be_compared(): void
    {
        $plan = $this->plan();
        $from = $this->version($plan);
        $otherPlan = $this->plan();
        $foreignVersion = $this->version($otherPlan);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
        ]);

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes/'.$plan->public_id.'/versiones/comparar?from='.$from->public_id.'&to='.$foreignVersion->public_id)
            ->assertRedirect('/sistema/planes/'.$plan->public_id)
            ->assertSessionHas('error');
    }

    public function test_comparison_requires_two_distinct_versions(): void
    {
        $plan = $this->plan();
        $version = $this->version($plan);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
        ]);

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes/'.$plan->public_id.'/versiones/comparar?from='.$version->public_id.'&to='.$version->public_id)
            ->assertRedirect('/sistema/planes/'.$plan->public_id)
            ->assertSessionHas('error');
    }

    public function test_comparison_marks_missing_commercial_data_as_unavailable(): void
    {
        $plan = $this->plan();
        $from = $this->version($plan);
        $from->limits()->create([
            'feature_key' => 'monthly_appointments',
            'limit_value' => 500,
            'limit_unit' => 'citas por mes',
            'enforcement' => 'soft',
        ]);
        $to = PlanVersion::query()->create([
            'plan_id' => $plan->id,
            'version' => 2,
            'summary' => 'Versión sin datos comerciales',
            'status' => 'draft',
        ]);
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
        ]);

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes/'.$plan->public_id.'/versiones/comparar?from='.$from->public_id.'&to='.$to->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Plans/Versions/Compare')
                ->where('comparison.field_groups.1.rows.1.to_display', 'Sin información disponible')
                ->where('comparison.limit_changes.0.change', 'removed')
                ->where('comparison.limit_changes.1.change', 'removed')
            );
    }

    public function test_tenant_session_cannot_open_plan_catalog(): void
    {
        $this->get('/sistema/planes')->assertRedirect('/sistema/acceso');
        $this->assertFalse(Auth::guard('platform')->check());
    }

    private function auditLogCount(array $filters): int
    {
        return PlatformAuditLog::query()->where($filters)->count();
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }

    private function plan(array $attributes = []): Plan
    {
        $token = $this->token();

        return Plan::query()->create(array_merge([
            'key' => 'plan-'.$token,
            'name' => 'Plan '.$token,
            'description' => 'Plan de prueba.',
            'status' => 'draft',
        ], $attributes));
    }

    private function version(Plan $plan): PlanVersion
    {
        $version = PlanVersion::query()->create([
            'plan_id' => $plan->id,
            'version' => 1,
            'summary' => 'Versión inicial',
            'notes' => 'Versión de prueba con datos comerciales.',
            'monthly_price_minor' => 19900,
            'annual_price_minor' => 199000,
            'currency_code' => 'MXN',
            'billing_period' => 'monthly',
            'status' => 'draft',
        ]);

        $version->limits()->create([
            'feature_key' => 'branches',
            'limit_value' => 2,
            'limit_unit' => 'sucursales',
            'enforcement' => 'hard',
        ]);

        return $version;
    }

    private function commercialPayload(array $overrides = []): array
    {
        return array_merge([
            'summary' => 'Versión comercial de prueba',
            'monthly_price' => '199.00',
            'annual_price' => '1990.00',
            'currency_code' => 'MXN',
            'billing_period' => 'monthly',
            'limits' => [
                [
                    'feature_key' => 'branches',
                    'limit_value' => 2,
                    'limit_unit' => 'sucursales',
                    'enforcement' => 'hard',
                ],
                [
                    'feature_key' => 'monthly_appointments',
                    'limit_value' => 500,
                    'limit_unit' => 'citas por mes',
                    'enforcement' => 'soft',
                ],
            ],
        ], $overrides);
    }

    private function assertPlatformValidationError(TestResponse $response, string $key): void
    {
        $this->assertInstanceOf(RedirectResponse::class, $response->baseResponse);

        $session = $response->baseResponse->getSession();
        $this->assertNotNull($session);

        $errors = $session->get('errors');
        $this->assertNotNull($errors);
        $this->assertTrue($errors->getBag('default')->has($key));
    }

    private function createPlatformUser(array $permissions = []): array
    {
        $permissions = $permissions === []
            ? [
                PlatformPermissionCatalog::DASHBOARD_VIEW,
                PlatformPermissionCatalog::PLANS_VIEW,
                PlatformPermissionCatalog::PLANS_MANAGE,
                PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
            ]
            : $permissions;

        $user = User::factory()->create(['email' => 'admin-'.$this->token().'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync($permissions);

        return [$user, $admin];
    }
}
