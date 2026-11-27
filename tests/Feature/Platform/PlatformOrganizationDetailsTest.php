<?php

namespace Tests\Feature\Platform;

use App\Models\Branch;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class PlatformOrganizationDetailsTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_authorized_admin_can_view_existing_organization(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Detalle '.$token, 'detalle-'.$token);
        $owner = $this->createMember($tenant, 'owner', ['email' => 'propietario-'.$token.'@example.com']);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sucursal Centro '.$token,
        ]);
        $admin = $this->createPlatformUser();

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.$tenant->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Organizations/Show')
                ->where('organization.public_id', $tenant->public_id)
                ->where('organization.name', $tenant->name)
                ->where('organization.slug', $tenant->slug)
                ->where('organization.is_active', true)
                ->where('organization.owner.available', true)
                ->where('organization.owner.name', $owner->name)
                ->where('organization.owner.email', $owner->email)
                ->where('organization.branches_count', 1)
                ->where('organization.members_count', 1)
                ->has('organization.branches', 1)
                ->where('organization.branches.0.public_id', $branch->public_id)
                ->where('organization.branches.0.name', $branch->name)
                ->missing('organization.id')
                ->missing('organization.owner.id')
                ->missing('organization.owner.password')
                ->missing('organization.owner.remember_token')
                ->missing('organization.owner.email_normalized')
                ->missing('organization.branches.0.id')
                ->missing('organization.branches.0.tenant_id')
            );

        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_unknown_organization_returns_not_found(): void
    {
        $admin = $this->createPlatformUser();

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.(string) Str::ulid())
            ->assertNotFound();
    }

    public function test_internal_tenant_id_is_not_used_as_detail_identifier(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Interno '.$token, 'interno-'.$token);
        $admin = $this->createPlatformUser();

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.$tenant->id)
            ->assertNotFound();
    }

    public function test_view_permission_is_required(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Permiso '.$token, 'permiso-'.$token);
        $admin = $this->createPlatformUser([PlatformPermissionCatalog::DASHBOARD_VIEW]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $admin->id,
        ];
        $before = $this->auditCount($filters);

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.$tenant->public_id)
            ->assertForbidden();

        $this->assertSame($before + 1, $this->auditCount($filters));
    }

    public function test_tenant_guard_cannot_open_platform_detail(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Inquilino '.$token, 'inquilino-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'inquilino-'.$token.'@example.com']);
        $other = $this->createTenant('Otro '.$token, 'otro-'.$token);

        $this->actingAs($user)
            ->get('/sistema/organizaciones/'.$other->public_id)
            ->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_detail_is_isolated_between_organizations(): void
    {
        $token = $this->token();
        $first = $this->createTenant('Primera '.$token, 'primera-'.$token);
        $second = $this->createTenant('Segunda '.$token, 'segunda-'.$token);
        $this->createMember($first, 'owner', ['email' => 'uno-'.$token.'@example.com']);
        $secondOwner = $this->createMember($second, 'owner', ['email' => 'dos-'.$token.'@example.com']);
        $firstBranch = Branch::factory()->create(['tenant_id' => $first->id, 'name' => 'Sucursal Primera '.$token]);
        $secondBranch = Branch::factory()->create([
            'tenant_id' => $second->id,
            'name' => 'Sucursal Segunda '.$token,
        ]);
        $admin = $this->createPlatformUser();

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.$second->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('organization.public_id', $second->public_id)
                ->where('organization.owner.email', $secondOwner->email)
                ->has('organization.branches', 1)
                ->where('organization.branches.0.public_id', $secondBranch->public_id)
                ->where('organization.branches.0.name', $secondBranch->name)
            );

        $this->assertDatabaseHas('branches', ['id' => $secondBranch->id, 'tenant_id' => $second->id]);
        $this->assertDatabaseMissing('branches', ['id' => $firstBranch->id, 'tenant_id' => $second->id]);
        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_missing_owner_is_reported_as_unavailable(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Sin propietario '.$token, 'sin-propietario-'.$token);
        $this->createMember($tenant, 'admin', ['email' => 'miembro-'.$token.'@example.com']);
        $admin = $this->createPlatformUser();

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.$tenant->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('organization.owner.available', false)
                ->where('organization.owner.name', null)
                ->where('organization.owner.email', null)
                ->where('organization.owner.reason', 'No hay un propietario activo con el rol existente.')
                ->where('organization.members_count', 1)
            );
    }

    public function test_ambiguous_owner_is_reported_as_unavailable(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Ambiguo '.$token, 'ambiguo-'.$token);
        $this->createMember($tenant, 'owner', ['email' => 'propietario-a-'.$token.'@example.com']);
        $this->createMember($tenant, 'owner', ['email' => 'propietario-b-'.$token.'@example.com']);
        $admin = $this->createPlatformUser();

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.$tenant->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('organization.owner.available', false)
                ->where('organization.owner.name', null)
                ->where('organization.owner.email', null)
                ->where(
                    'organization.owner.reason',
                    'Hay más de un propietario activo; no se muestra una elección arbitraria.',
                )
            );
    }

    public function test_counts_and_branch_relations_use_only_requested_tenant(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Conteos '.$token, 'conteos-'.$token);
        $this->createMember($tenant, 'owner', ['email' => 'propietario-'.$token.'@example.com']);
        $this->createMember($tenant, 'staff', ['email' => 'staff-a-'.$token.'@example.com']);
        $this->createMember($tenant, 'barber', ['email' => 'barbero-'.$token.'@example.com']);
        Branch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Sucursal Norte '.$token]);
        Branch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Sucursal Sur '.$token]);
        $admin = $this->createPlatformUser();

        $this->actingAs($admin, 'platform')
            ->get('/sistema/organizaciones/'.$tenant->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('organization.branches_count', 2)
                ->where('organization.members_count', 3)
                ->has('organization.branches', 2)
            );

        $this->assertSame(3, TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->count());
    }

    private function auditCount(array $filters): int
    {
        return PlatformAuditLog::query()->where($filters)->count();
    }

    private function createPlatformUser(array $permissions = []): User
    {
        $permissions = $permissions === []
            ? [
                PlatformPermissionCatalog::DASHBOARD_VIEW,
                PlatformPermissionCatalog::ORGANIZATIONS_VIEW,
            ]
            : $permissions;

        $user = User::factory()->create(['email' => 'admin-'.$this->token().'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync($permissions);

        return $user;
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
