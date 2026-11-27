<?php

namespace Tests\Feature\Platform;

use App\Models\AuditLog;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class PlatformAuditTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    private const BASE = '/sistema/auditoria';

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_authorized_admin_can_view_safe_audit_events(): void
    {
        [$admin] = $this->platformAdmin();
        $log = $this->auditLog([
            'actor_user_id' => $admin->id,
            'actor_role' => 'super_admin',
            'action' => PlatformAuditLogger::LOGIN_SUCCESS,
            'result' => 'success',
            'context' => ['role' => 'super_admin', 'password' => 'no-debe-aparecer'],
            'after' => ['status' => 'active'],
        ]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Audit/Index')
                ->where('events.total', 1)
                ->where('events.data.0.action', $log->action)
                ->where('events.data.0.action_label', 'Ingreso correcto')
                ->where('events.data.0.result_label', 'Correcto')
                ->where('events.data.0.actor.name', $admin->name)
                ->where('events.data.0.actor.role', 'super_admin')
                ->where('events.data.0.details.0.label', 'Rol')
                ->where('events.data.0.details.0.value', 'super_admin')
                ->where('events.data.0.details.1.label', 'Estado')
                ->where('events.data.0.details.1.source', 'Estado posterior')
                ->missing('events.data.0.context')
                ->missing('events.data.0.before')
                ->missing('events.data.0.after')
                ->missing('events.data.0.ip_address')
                ->missing('events.data.0.user_agent')
                ->missing('events.data.0.session_fingerprint')
                ->missing('events.data.0.request_id')
                ->missing('events.data.0.id')
            );

        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_view_permission_is_required_and_denial_is_logged(): void
    {
        $token = $this->token();
        $user = User::factory()->create(['email' => 'sin-auditoria-'.$token.'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync([PlatformPermissionCatalog::DASHBOARD_VIEW]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $user->id,
        ];
        $before = PlatformAuditLog::query()->where($filters)->count();

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertForbidden();

        $this->assertSame($before + 1, PlatformAuditLog::query()->where($filters)->count());
    }

    public function test_tenant_guard_cannot_open_platform_audit(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Inquilino auditoría '.$token, 'inquilino-auditoria-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'inquilino-auditoria-'.$token.'@example.com']);

        $this->actingAs($user)
            ->get(self::BASE)
            ->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_invalid_filters_are_ignored_safely(): void
    {
        [$admin] = $this->platformAdmin();
        $this->auditLog(['actor_user_id' => $admin->id]);

        $query = http_build_query([
            'action' => 'borrar-todo',
            'module' => 'borrar-todo',
            'result' => 'inventado',
            'actor' => 'cualquiera',
            'entity_type' => 'secreto',
            'organization' => 'no-es-un-ulid',
            'date_from' => '2026-99-99',
            'date_to' => '2025-01-01',
            'per_page' => 999,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?'.$query)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.total', 1)
                ->where('filters.action', 'all')
                ->where('filters.module', 'all')
                ->where('filters.result', 'all')
                ->where('filters.actor', 'all')
                ->where('filters.entity_type', 'all')
                ->where('filters.organization', '')
                ->where('filters.date_from', null)
                ->where('filters.date_to', null)
                ->where('filters.per_page', 15)
            );
    }

    public function test_module_filter_only_accepts_known_modules(): void
    {
        [$admin] = $this->platformAdmin();
        $this->auditLog([
            'action' => PlatformAuditLogger::PLAN_CREATED,
            'module' => 'platform.plans',
        ]);
        $this->auditLog([
            'action' => PlatformAuditLogger::PLAN_VERSION_CREATED,
            'module' => 'platform.plans.versions',
        ]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?module=platform.plans.versions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.module', 'platform.plans.versions')
                ->where('events.total', 1)
                ->where('events.data.0.module', 'platform.plans.versions')
                ->where('events.data.0.module_label', 'Versiones de planes')
                ->where('events.data.0.action_label', 'Versión de plan creada')
            );

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?module=inventado')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.module', 'all')
                ->where('events.total', 2)
            );
    }

    public function test_reversed_or_too_wide_date_range_is_discarded(): void
    {
        [$admin] = $this->platformAdmin();
        $this->auditLog(['created_at' => Carbon::parse('2026-01-15 10:00:00')]);
        $this->auditLog(['created_at' => Carbon::parse('2026-03-15 10:00:00')]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?date_from=2026-03-15&date_to=2026-01-15')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.date_from', null)
                ->where('filters.date_to', null)
                ->where('events.total', 2)
            );

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?date_from=2025-01-01&date_to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.date_from', null)
                ->where('filters.date_to', null)
                ->where('events.total', 2)
            );
    }

    public function test_pagination_is_stable_and_actor_filter_uses_safe_identifiers(): void
    {
        [$admin] = $this->platformAdmin();
        $other = User::factory()->create(['email' => 'otro-'.$this->token().'@example.com']);
        $sameTime = '2026-11-20 10:00:00';

        $mine = $this->auditLog([
            'created_at' => Carbon::parse($sameTime),
            'actor_user_id' => $admin->id,
            'action' => PlatformAuditLogger::ADMIN_CREATED,
        ]);
        $otherEvent = $this->auditLog([
            'created_at' => Carbon::parse($sameTime),
            'actor_user_id' => $other->id,
            'action' => PlatformAuditLogger::LOGOUT,
        ]);
        $this->auditLog([
            'created_at' => Carbon::parse('2026-11-19 10:00:00'),
            'actor_user_id' => $admin->id,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?actor=me&per_page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.total', 2)
                ->where('events.per_page', 2)
                ->has('events.data', 2)
                ->where('events.data.0.action', $mine->action)
            );

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?per_page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.total', 3)
                ->where('events.data.0.action', $otherEvent->action)
            );
    }

    public function test_organization_filter_only_accepts_public_ids_of_tenant_events(): void
    {
        [$admin] = $this->platformAdmin();
        $publicId = (string) Str::ulid();

        $this->auditLog(['entity_type' => 'tenant', 'entity_id' => $publicId]);
        $this->auditLog(['entity_type' => 'platform_admin', 'entity_id' => $publicId]);
        $this->auditLog(['entity_type' => 'tenant', 'entity_id' => (string) Str::ulid()]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?organization='.Str::lower($publicId))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.organization', $publicId)
                ->where('events.total', 1)
                ->where('events.data.0.entity_type', 'tenant')
                ->where('events.data.0.entity_id', $publicId)
            );
    }

    public function test_tenant_settings_event_is_available_and_filterable(): void
    {
        $before = AuditLog::query()->where('action', 'tenant.settings.updated')->count();
        [$admin] = $this->platformAdmin();
        $token = $this->token();
        $tenant = $this->createTenant('Organización auditada '.$token, 'organizacion-auditada-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'audit-tenant-'.$token.'@example.com']);

        $this->tenantSettingsAuditLog([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'created_at' => now()->addDay(),
            'context' => [
                'tenant' => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                ],
                'timezone' => [
                    'previous' => 'America/Mexico_City',
                    'current' => 'America/Bogota',
                ],
                'changed_fields' => ['timezone'],
                'password' => 'no-debe-aparecer',
            ],
        ]);
        $this->auditLog(['action' => PlatformAuditLogger::PLAN_CREATED, 'module' => 'platform.plans']);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?action=tenant.settings.updated')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('options.actions', fn ($actions): bool => collect($actions)->contains(
                    fn ($option): bool => data_get($option, 'value') === 'tenant.settings.updated'
                        && data_get($option, 'label') === 'Configuración de organización actualizada',
                ))
                ->where('filters.action', 'tenant.settings.updated')
                ->where('events.total', $before + 1)
                ->where('events.data.0.action', 'tenant.settings.updated')
                ->where('events.data.0.action_label', 'Configuración de organización actualizada')
                ->where('events.data.0.module', 'tenant')
                ->where('events.data.0.module_label', 'Configuración de organización')
                ->where('events.data.0.entity_type_label', 'Organización')
                ->where('events.data.0.entity_id', $tenant->public_id)
                ->where('events.data.0.actor.name', $user->name)
                ->where('events.data.0.details', fn ($details): bool => collect($details)->map(fn ($detail): array => (array) $detail)->values()->all() === [
                    ['label' => 'Campos modificados', 'value' => 'timezone', 'source' => 'Contexto'],
                    ['label' => 'Organización', 'value' => $tenant->name, 'source' => 'Contexto'],
                    ['label' => 'Organización', 'value' => $tenant->slug, 'source' => 'Contexto'],
                    ['label' => 'Zona horaria', 'value' => 'America/Mexico_City', 'source' => 'Estado anterior'],
                    ['label' => 'Zona horaria', 'value' => 'America/Bogota', 'source' => 'Estado posterior'],
                ])
                ->missing('events.data.0.context')
                ->missing('events.data.0.password')
                ->missing('events.data.0.tenant_id')
                ->missing('events.data.0.user_id')
            );
    }

    public function test_tenant_settings_event_can_be_filtered_by_organization_public_id(): void
    {
        [$admin] = $this->platformAdmin();
        $token = $this->token();
        $tenant = $this->createTenant('Organización filtrable '.$token, 'organizacion-filtrable-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'audit-filter-'.$token.'@example.com']);
        $other = $this->createTenant('Otra organización '.$token, 'otra-organizacion-'.$token);

        $this->tenantSettingsAuditLog([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $this->tenantSettingsAuditLog([
            'tenant_id' => $other->id,
            'user_id' => null,
        ]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE.'?organization='.Str::lower($tenant->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.organization', $tenant->public_id)
                ->where('events.total', 1)
                ->where('events.data.0.entity_id', $tenant->public_id)
            );
    }

    public function test_tenant_audit_logs_are_not_mixed_into_platform_audit(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Aislamiento '.$token, 'aislamiento-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'aislamiento-'.$token.'@example.com']);
        [$admin] = $this->platformAdmin();

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'action' => PlatformAuditLogger::LOGIN_SUCCESS,
            'module' => 'platform.auth',
            'result' => 'success',
            'context' => ['password' => 'secreto'],
            'created_at' => now(),
        ]);
        $this->auditLog(['actor_user_id' => $admin->id]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.total', 1)
                ->where('events.data.0.actor.name', $admin->name)
                ->missing('events.data.0.context')
            );
    }

    public function test_sensitive_stored_values_are_never_exposed(): void
    {
        [$admin] = $this->platformAdmin();
        $this->auditLog([
            'actor_user_id' => $admin->id,
            'context' => [
                'password' => 'clave',
                'token' => 'token',
                'secret' => 'secreto',
                'email' => 'secreto@example.com',
                'ip_address' => '127.0.0.1',
                'reason' => 'texto libre',
            ],
            'after' => [
                'role' => 'super_admin',
                'status' => 'active',
                'permissions' => [PlatformPermissionCatalog::AUDIT_VIEW],
            ],
        ]);

        $this->actingAs($admin, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.data.0.details', [
                    ['label' => 'Rol', 'value' => 'super_admin', 'source' => 'Estado posterior'],
                    ['label' => 'Estado', 'value' => 'active', 'source' => 'Estado posterior'],
                    [
                        'label' => 'Permisos',
                        'value' => PlatformPermissionCatalog::AUDIT_VIEW,
                        'source' => 'Estado posterior',
                    ],
                ])
                ->missing('events.data.0.context')
                ->missing('events.data.0.before')
                ->missing('events.data.0.after')
                ->missing('events.data.0.password')
                ->missing('events.data.0.token')
                ->missing('events.data.0.email')
                ->missing('events.data.0.ip_address')
            );
    }

    public function test_empty_audit_list_is_supported(): void
    {
        [$admin] = $this->platformAdmin();

        $this->actingAs($admin, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('events.total', 0)
                ->has('events.data', 0)
            );
    }

    private function tenantSettingsAuditLog(array $overrides = []): AuditLog
    {
        return AuditLog::query()->create(array_merge([
            'tenant_id' => null,
            'user_id' => null,
            'action' => 'tenant.settings.updated',
            'module' => 'tenant',
            'auditable_type' => 'tenant',
            'auditable_id' => null,
            'result' => 'success',
            'context' => [
                'changed_fields' => ['timezone'],
                'timezone' => [
                    'previous' => 'America/Mexico_City',
                    'current' => 'America/Bogota',
                ],
            ],
            'created_at' => now(),
        ], $overrides));
    }

    private function auditLog(array $overrides = []): PlatformAuditLog
    {
        return PlatformAuditLog::query()->create(array_merge([
            'actor_user_id' => null,
            'actor_platform_admin_id' => null,
            'actor_role' => 'super_admin',
            'action' => PlatformAuditLogger::LOGIN_SUCCESS,
            'module' => 'platform.auth',
            'result' => 'success',
            'entity_type' => null,
            'entity_id' => null,
            'context' => null,
            'before' => null,
            'after' => null,
            'created_at' => now(),
        ], $overrides));
    }

    private function platformAdmin(array $permissions = []): array
    {
        $permissions = $permissions === []
            ? [
                PlatformPermissionCatalog::DASHBOARD_VIEW,
                PlatformPermissionCatalog::AUDIT_VIEW,
            ]
            : $permissions;

        $user = User::factory()->create(['email' => 'admin-'.$this->token().'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync($permissions);

        return [$user, $admin];
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
