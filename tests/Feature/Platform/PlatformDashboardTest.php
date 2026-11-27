<?php

namespace Tests\Feature\Platform;

use App\Models\Branch;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\Tenant;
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

final class PlatformDashboardTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    private const BASE = '/sistema/panel';

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_authorized_admin_sees_all_executive_metrics(): void
    {
        $before = $this->baselineCounts();
        [$user] = $this->createAdmin();
        $active = $this->createTenant('Activa '.$this->token());
        $inactive = $this->createTenant('Inactiva '.$this->token());
        $inactive->update(['is_active' => false]);
        Branch::factory()->create(['tenant_id' => $active->id]);
        Branch::factory()->create(['tenant_id' => $inactive->id]);
        $this->createAdmin([PlatformPermissionCatalog::DASHBOARD_VIEW], 'suspended');
        $this->auditLog();
        $this->auditLog();

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Dashboard')
                ->where('metrics.metrics.0.key', 'organizations_total')
                ->where('metrics.metrics.0.value', $before['tenants'] + 2)
                ->where('metrics.metrics.1.key', 'organizations_active')
                ->where('metrics.metrics.1.value', $before['active'] + 1)
                ->where('metrics.metrics.2.key', 'organizations_inactive')
                ->where('metrics.metrics.2.value', $before['inactive'] + 1)
                ->where('metrics.metrics.3.key', 'branches_total')
                ->where('metrics.metrics.3.value', $before['branches'] + 2)
                ->where('metrics.metrics.4.key', 'platform_admins_total')
                ->where('metrics.metrics.4.value', $before['admins'] + 2)
                ->where('metrics.metrics.5.key', 'audit_events_total')
                ->where('metrics.metrics.5.value', $before['audit'] + 2)
                ->where('metrics.time_zone', 'America/Mexico_City')
            );
    }

    public function test_active_and_inactive_organizations_are_counted_by_is_active(): void
    {
        $before = $this->baselineCounts();
        [$user] = $this->createAdmin();

        foreach ([1, 2] as $index) {
            $this->createTenant('Activa '.$index.' '.$this->token());
        }

        foreach ([1, 2, 3] as $index) {
            $tenant = $this->createTenant('Inactiva '.$index.' '.$this->token());
            $tenant->update(['is_active' => false]);
        }

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics.metrics.0.value', $before['tenants'] + 5)
                ->where('metrics.metrics.1.value', $before['active'] + 2)
                ->where('metrics.metrics.2.value', $before['inactive'] + 3)
            );
    }

    public function test_branch_count_does_not_duplicate_relations(): void
    {
        $before = $this->baselineCounts();
        [$user] = $this->createAdmin();
        $first = $this->createTenant('Sucursales '.$this->token());
        $second = $this->createTenant('Sucursales dos '.$this->token());

        Branch::factory()->count(2)->create(['tenant_id' => $first->id]);
        Branch::factory()->create(['tenant_id' => $second->id]);

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics.metrics.3.value', $before['branches'] + 3)
            );
    }

    public function test_platform_admin_count_includes_all_real_statuses(): void
    {
        $before = $this->baselineCounts();
        [$user] = $this->createAdmin();
        $this->createAdmin([PlatformPermissionCatalog::DASHBOARD_VIEW], 'suspended');
        $this->createAdmin([PlatformPermissionCatalog::DASHBOARD_VIEW], 'revoked');

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics.metrics.4.value', $before['admins'] + 3)
            );
    }

    public function test_recent_events_are_limited_ordered_and_sanitized(): void
    {
        [$user] = $this->createAdmin();

        foreach (range(1, 7) as $index) {
            $this->auditLog([
                'created_at' => Carbon::parse('2038-01-19 03:00:'.$index),
                'actor_user_id' => $user->getAuthIdentifier(),
                'action' => PlatformAuditLogger::LOGIN_SUCCESS,
                'context' => ['password' => 'secreto-'.$index, 'token' => 'token-'.$index],
            ]);
        }

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('metrics.recent_events', 5)
                ->where('metrics.recent_events.0.action', PlatformAuditLogger::LOGIN_SUCCESS)
                ->where('metrics.recent_events.0.action_label', 'Ingreso correcto')
                ->where('metrics.recent_events.0.result_label', 'Correcto')
                ->where('metrics.recent_events.0.actor_name', $user->name)
                ->where('metrics.recent_events.4.created_at', fn ($value): bool => Carbon::parse($value)->equalTo(Carbon::parse('2038-01-19 03:00:03 UTC')))
                ->missing('metrics.recent_events.0.context')
                ->missing('metrics.recent_events.0.before')
                ->missing('metrics.recent_events.0.after')
                ->missing('metrics.recent_events.0.ip_address')
                ->missing('metrics.recent_events.0.request_id')
                ->missing('metrics.recent_events.0.entity_id')
            );
    }

    public function test_recent_organizations_are_limited_and_ordered(): void
    {
        [$user] = $this->createAdmin();
        $oldest = null;
        $newest = null;

        foreach (range(1, 7) as $index) {
            $tenant = $this->createTenant('Reciente '.$index.' '.$this->token());
            $tenant->forceFill([
                'created_at' => Carbon::parse('2038-01-19 03:00:'.$index),
            ])->save();

            $oldest ??= $tenant;
            $newest = $tenant;
        }

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('metrics.recent_organizations', 5)
                ->where('metrics.recent_organizations.0.public_id', $newest->public_id)
                ->where('metrics.recent_organizations.4.created_at', fn ($value): bool => Carbon::parse($value)->equalTo(Carbon::parse('2038-01-19 03:00:03 UTC')))
                ->missing('metrics.recent_organizations.0.id')
                ->missing('metrics.recent_organizations.0.tenant_id')
            );

        $this->assertNotSame($oldest->public_id, $newest->public_id);
    }

    public function test_empty_platform_renders_safe_zero_values(): void
    {
        $before = $this->baselineCounts();

        if ($before['tenants'] > 0 || $before['branches'] > 0 || $before['admins'] > 0 || $before['audit'] > 0) {
            $this->markTestSkipped('La base de integración contiene datos persistentes; el estado vacío no es reproducible sin borrarlos.');
        }

        [$user] = $this->createAdmin();

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics.metrics.0.value', 0)
                ->where('metrics.metrics.1.value', 0)
                ->where('metrics.metrics.2.value', 0)
                ->where('metrics.metrics.3.value', 0)
                ->where('metrics.metrics.4.value', 1)
                ->where('metrics.metrics.5.value', 0)
                ->has('metrics.recent_events', 0)
                ->has('metrics.recent_organizations', 0)
            );
    }

    public function test_dashboard_permission_is_required_and_denial_is_logged(): void
    {
        [$user] = $this->createAdmin([PlatformPermissionCatalog::ORGANIZATIONS_VIEW]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $user->getAuthIdentifier(),
        ];
        $before = PlatformAuditLog::query()->where($filters)->count();

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertForbidden();

        $this->assertSame($before + 1, PlatformAuditLog::query()->where($filters)->count());
    }

    public function test_tenant_guard_cannot_open_platform_dashboard(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Inquilino panel '.$token, 'inquilino-panel-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'inquilino-panel-'.$token.'@example.com']);

        $this->actingAs($user)
            ->get(self::BASE)
            ->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_dashboard_does_not_bind_or_depend_on_tenant_context(): void
    {
        [$user] = $this->createAdmin();
        $tenant = $this->createTenant('Contexto '.$this->token());

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk();

        $this->assertFalse(app(TenantContext::class)->hasTenant());
        $this->assertTrue($tenant->exists);
    }

    public function test_sensitive_information_is_not_exposed_in_dashboard_props(): void
    {
        [$user] = $this->createAdmin();
        $this->auditLog([
            'actor_user_id' => $user->getAuthIdentifier(),
            'context' => [
                'password' => 'clave',
                'token' => 'token',
                'secret' => 'secreto',
                'ip_address' => '127.0.0.1',
            ],
        ]);

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('metrics.password')
                ->missing('metrics.token')
                ->missing('metrics.secret')
                ->missing('metrics.ip_address')
                ->missing('metrics.recent_events.0.context')
                ->missing('metrics.recent_events.0.user_agent')
                ->missing('metrics.recent_events.0.session_fingerprint')
                ->missing('platform.password')
                ->missing('platform.token')
            );
    }

    /**
     * @param  list<string>  $permissions
     * @return array{0: User, 1: PlatformAdmin}
     */
    private function createAdmin(array $permissions = [PlatformPermissionCatalog::DASHBOARD_VIEW], string $status = 'active'): array
    {
        $token = $this->token();
        $user = User::factory()->create([
            'name' => 'Administrador '.$token,
            'email' => 'admin-'.$token.'@example.com',
        ]);
        $admin = PlatformAdmin::factory()->for($user)->create(['status' => $status]);
        $admin->permissions()->sync($permissions);

        return [$user, $admin];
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

    /** @return array{tenants:int,active:int,inactive:int,branches:int,admins:int,audit:int} */
    private function baselineCounts(): array
    {
        $organizations = Tenant::query()
            ->selectRaw('COUNT(tenants.id) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN tenants.is_active = 1 THEN 1 ELSE 0 END), 0) as active')
            ->selectRaw('COALESCE(SUM(CASE WHEN tenants.is_active = 0 THEN 1 ELSE 0 END), 0) as inactive')
            ->first();

        return [
            'tenants' => (int) ($organizations->total ?? 0),
            'active' => (int) ($organizations->active ?? 0),
            'inactive' => (int) ($organizations->inactive ?? 0),
            'branches' => Branch::query()->withoutGlobalScope('tenant')->count(),
            'admins' => PlatformAdmin::query()->count(),
            'audit' => PlatformAuditLog::query()->count(),
        ];
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
