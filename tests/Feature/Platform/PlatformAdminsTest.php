<?php

namespace Tests\Feature\Platform;

use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Support\Platform\PlatformAdminDirectory;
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

final class PlatformAdminsTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    private const BASE = '/sistema/administradores';

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_authorized_admin_can_view_directory_without_internal_identifiers(): void
    {
        $before = $this->adminTotal();
        [$user, $admin] = $this->createAdmin();
        $reference = PlatformAdminDirectory::reference((int) $admin->id);

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Admins/Index')
                ->where('admins.total', $before + 1)
                ->where('admins.data.0.reference', $reference)
                ->where('admins.data.0.name', $user->name)
                ->where('admins.data.0.email', $user->email)
                ->where('admins.data.0.role', 'super_admin')
                ->where('admins.data.0.status', 'active')
                ->where('admins.data.0.status_label', 'Activo')
                ->where('admins.data.0.created_at', $admin->created_at?->toIso8601String())
                ->missing('admins.data.0.id')
                ->missing('admins.data.0.admin_id')
                ->missing('admins.data.0.user_id')
                ->missing('admins.data.0.password')
                ->missing('admins.data.0.remember_token')
                ->missing('admins.data.0.email_normalized')
                ->missing('admins.data.0.granted_by_user_id')
                ->missing('admins.data.0.revoked_by_user_id')
            );

        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_authorized_admin_can_view_detail_with_catalog_permissions(): void
    {
        [$user, $admin] = $this->createAdmin();
        $reference = PlatformAdminDirectory::reference((int) $admin->id);
        $definitions = PlatformPermissionCatalog::definitions();

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'/'.$reference)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Admins/Show')
                ->where('admin.reference', $reference)
                ->where('admin.name', $user->name)
                ->where('admin.email', $user->email)
                ->where('admin.role', 'super_admin')
                ->where('admin.status', 'active')
                ->where('admin.status_label', 'Activo')
                ->where('admin.created_at', $admin->created_at?->toIso8601String())
                ->where('admin.updated_at', $admin->updated_at?->toIso8601String())
                ->where('admin.permissions', [
                    [
                        'slug' => PlatformPermissionCatalog::ADMINS_VIEW,
                        'name' => $definitions[PlatformPermissionCatalog::ADMINS_VIEW]['name'],
                        'description' => $definitions[PlatformPermissionCatalog::ADMINS_VIEW]['description'],
                    ],
                    [
                        'slug' => PlatformPermissionCatalog::DASHBOARD_VIEW,
                        'name' => $definitions[PlatformPermissionCatalog::DASHBOARD_VIEW]['name'],
                        'description' => $definitions[PlatformPermissionCatalog::DASHBOARD_VIEW]['description'],
                    ],
                ])
                ->missing('admin.id')
                ->missing('admin.user_id')
                ->missing('admin.password')
                ->missing('admin.remember_token')
                ->missing('admin.email_normalized')
                ->missing('admin.granted_by_user_id')
                ->missing('admin.revoked_by_user_id')
            );
    }

    public function test_platform_admin_reference_is_not_derived_from_user_identity(): void
    {
        [$user] = $this->createAdmin();

        User::factory()->create();

        [$targetUser, $targetAdmin] = $this->createAdmin();

        $this->assertGreaterThan((int) $targetAdmin->id, (int) $targetUser->id);

        $adminReference = PlatformAdminDirectory::reference((int) $targetAdmin->id);
        $userReference = PlatformAdminDirectory::reference((int) $targetUser->id);

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'/'.$adminReference)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('admin.reference', $adminReference)
                ->where('admin.email', $targetUser->email)
            );

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'/'.$userReference)
            ->assertNotFound();
    }

    public function test_unknown_admin_returns_not_found(): void
    {
        [$user] = $this->createAdmin();
        $unknown = 'adm_'.str_repeat('a', 32);

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'/'.$unknown)
            ->assertNotFound();
    }

    public function test_view_permission_is_required_and_denial_is_logged(): void
    {
        [$user, $admin] = $this->createAdmin([PlatformPermissionCatalog::DASHBOARD_VIEW]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $user->getAuthIdentifier(),
        ];
        $before = PlatformAuditLog::query()->where($filters)->count();

        $this->actingAs($user, 'platform')
            ->get(self::BASE)
            ->assertForbidden();

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'/'.PlatformAdminDirectory::reference((int) $admin->id))
            ->assertForbidden();

        $this->assertSame($before + 2, PlatformAuditLog::query()->where($filters)->count());
    }

    public function test_tenant_guard_cannot_open_platform_admin_pages(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Inquilino administradores '.$token, 'inquilino-admins-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'inquilino-admins-'.$token.'@example.com']);

        $this->actingAs($user, 'web')
            ->get(self::BASE)
            ->assertRedirect('/sistema/acceso');

        $this->actingAs($user, 'web')
            ->get(self::BASE.'/adm_'.str_repeat('b', 32))
            ->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_pagination_and_stable_order_are_preserved(): void
    {
        $before = $this->adminTotal();
        [$user, $admin] = $this->createAdmin([], 'Orden 1 '.$this->token());
        $admin->forceFill(['created_at' => Carbon::parse('2026-11-20 10:00:00')])->save();
        $created = [$admin];

        foreach ([2, 3, 4] as $index) {
            [, $record] = $this->createAdmin([], 'Orden '.$index.' '.$this->token());
            $record->forceFill(['created_at' => Carbon::parse('2026-11-20 10:00:00')])->save();
            $created[] = $record;
        }

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'?sort=created_at&direction=desc&per_page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('admins.total', $before + 4)
                ->where('admins.per_page', 2)
                ->where('admins.data.0.reference', PlatformAdminDirectory::reference((int) $created[0]->id))
                ->where('admins.data.1.reference', PlatformAdminDirectory::reference((int) $created[1]->id))
            );

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'?sort=created_at&direction=desc&per_page=2&page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('admins.current_page', 2)
                ->where('admins.total', $before + 4)
                ->where('admins.data.0.reference', PlatformAdminDirectory::reference((int) $created[2]->id))
            );
    }

    public function test_invalid_filters_are_ignored_safely(): void
    {
        $before = $this->adminTotal();
        [$user] = $this->createAdmin([], str_repeat('a', 120).' '.$this->token());

        $query = http_build_query([
            'q' => str_repeat('a', 200),
            'status' => 'inexistente',
            'role' => 'inventado',
            'sort' => 'password',
            'direction' => 'lateral',
            'per_page' => 999,
        ]);

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'?'.$query)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('admins.total', $before + 1)
                ->where('filters.q', str_repeat('a', 120))
                ->where('filters.status', 'all')
                ->where('filters.role', 'all')
                ->where('filters.sort', 'created_at')
                ->where('filters.direction', 'desc')
                ->where('filters.per_page', 15)
            );
    }

    public function test_users_without_platform_admin_profile_are_not_enumerable(): void
    {
        $token = $this->token();
        [$user] = $this->createAdmin();
        User::factory()->create([
            'name' => 'Usuario ajeno '.$token,
            'email' => 'ajeno-'.$token.'@example.com',
        ]);

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'?q='.urlencode('Usuario ajeno '.$token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('admins.total', 0)
                ->has('admins.data', 0)
            );
    }

    public function test_sensitive_information_is_not_exposed(): void
    {
        [$user, $admin] = $this->createAdmin();
        $reference = PlatformAdminDirectory::reference((int) $admin->id);

        $this->actingAs($user, 'platform')
            ->get(self::BASE.'/'.$reference)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('admin.password')
                ->missing('admin.remember_token')
                ->missing('admin.email_normalized')
                ->missing('admin.session')
                ->missing('admin.token')
                ->missing('admin.secret')
                ->missing('admin.credentials')
                ->missing('admin.permissions.0.pivot')
                ->missing('admin.permissions.0.created_at')
            );
    }

    /**
     * @param  list<string>  $permissions
     * @return array{0: User, 1: PlatformAdmin}
     */
    private function createAdmin(array $permissions = [], ?string $name = null): array
    {
        $token = $this->token();
        $permissions = $permissions === []
            ? [
                PlatformPermissionCatalog::DASHBOARD_VIEW,
                PlatformPermissionCatalog::ADMINS_VIEW,
            ]
            : $permissions;

        $user = User::factory()->create([
            'name' => $name ?? 'Administrador '.$token,
            'email' => 'admin-'.$token.'@example.com',
        ]);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync($permissions);

        return [$user, $admin];
    }

    private function adminTotal(): int
    {
        return PlatformAdmin::query()->count();
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
