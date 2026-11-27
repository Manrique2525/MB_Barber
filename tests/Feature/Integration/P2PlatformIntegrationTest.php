<?php

namespace Tests\Feature\Integration;

use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Platform\PlatformAdminDirectory;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

final class P2PlatformIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->clear();
    }

    public function test_platform_login_dashboard_directories_and_audit_flow(): void
    {
        [$user] = $this->createPlatformAdmin([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::ORGANIZATIONS_VIEW,
            PlatformPermissionCatalog::ADMINS_VIEW,
            PlatformPermissionCatalog::AUDIT_VIEW,
        ]);

        $this->from('/sistema/acceso')
            ->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->post('/sistema/acceso', ['email' => strtoupper($user->email), 'password' => 'password'])
            ->assertRedirect('/sistema/panel');

        $this->get('/sistema/panel')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('Platform/Dashboard'));

        $this->get('/sistema/organizaciones')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('Platform/Organizations/Index'));

        $this->get('/sistema/administradores')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('Platform/Admins/Index'));

        $admin = PlatformAdmin::factory()->for(User::factory()->create([
            'email' => 'detalle-'.$this->token().'@example.com',
        ]))->create();

        $this->get('/sistema/administradores/'.PlatformAdminDirectory::reference((int) $admin->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Platform/Admins/Show')
                ->missing('admin.password')
            );

        $before = PlatformAuditLog::query()
            ->where('action', 'platform.auth.login.success')
            ->count();

        PlatformAuditLog::query()->create([
            'actor_user_id' => null,
            'actor_platform_admin_id' => null,
            'actor_role' => 'super_admin',
            'action' => 'platform.auth.login.success',
            'module' => 'platform.auth',
            'result' => 'success',
            'entity_type' => null,
            'entity_id' => null,
            'context' => null,
            'before' => null,
            'after' => null,
            'created_at' => now()->addDay(),
        ]);

        $this->get('/sistema/auditoria?action=platform.auth.login.success&result=success')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Platform/Audit/Index')
                ->where('events.total', $before + 1)
                ->where('filters.action', 'platform.auth.login.success')
            );
    }

    public function test_platform_organization_creation_and_detail_flow(): void
    {
        [$user, $admin] = $this->createPlatformAdmin([
            PlatformPermissionCatalog::ORGANIZATIONS_VIEW,
            PlatformPermissionCatalog::ORGANIZATIONS_MANAGE,
        ]);
        $owner = User::factory()->create(['email' => 'owner-e2e-'.$this->token().'@example.com']);
        $token = $this->token();

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->actingAs($user, 'platform')
            ->post('/sistema/organizaciones', [
                'name' => 'Organización E2E '.$token,
                'slug' => 'organizacion-e2e-'.$token,
                'owner_email' => $owner->email,
            ])
            ->assertRedirect('/sistema/organizaciones')
            ->assertSessionHas('success');

        $tenant = Tenant::query()->where('slug', 'organizacion-e2e-'.$token)->firstOrFail();

        $this->assertTrue(PlatformAuditLog::query()
            ->where('actor_platform_admin_id', $admin->id)
            ->where('entity_type', 'tenant')
            ->where('entity_id', $tenant->public_id)
            ->exists());

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones/'.$tenant->public_id)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Platform/Organizations/Show')
                ->where('organization.public_id', $tenant->public_id)
            );
    }

    public function test_plan_catalog_renders_empty_state_without_fabricated_records(): void
    {
        [$user] = $this->createPlatformAdmin([
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
        ]);

        $this->actingAs($user, 'platform')
            ->get('/sistema/planes')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Platform/Plans/Index')
                ->where('plans.total', 0)
                ->has('plans.data', 0)
            );
    }

    /** @param list<string> $permissions @return array{0: User, 1: PlatformAdmin} */
    private function createPlatformAdmin(array $permissions): array
    {
        $user = User::factory()->create(['email' => 'admin-e2e-'.$this->token().'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync($permissions);

        return [$user, $admin];
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
