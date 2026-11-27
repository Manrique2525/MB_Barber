<?php

namespace Tests\Feature\Platform;

use App\Models\Branch;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class PlatformOrganizationsTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_organization_directory_requires_platform_permission(): void
    {
        [$user] = $this->createPlatformUser([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::ADMINS_VIEW,
        ]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $user->getAuthIdentifier(),
        ];
        $before = $this->auditLogCount($filters);

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones')
            ->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_tenant_session_cannot_open_organization_directory(): void
    {
        $this->get('/sistema/organizaciones')->assertRedirect('/sistema/acceso');

        $tenant = $this->createTenant('Acme '.$this->token(), 'acme-'.$this->token());
        $user = $this->createMember($tenant, 'owner', ['email' => 'owner-'.$this->token().'@example.com']);

        $this->from('/login')
            ->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect('/app/'.$tenant->slug);

        $this->get('/sistema/organizaciones')->assertRedirect('/sistema/acceso');
        $this->assertFalse(Auth::guard('platform')->check());
    }

    public function test_platform_admin_without_tenant_membership_lists_all_organizations(): void
    {
        $token = $this->token();
        $first = $this->createTenant('Alfa '.$token, 'alfa-'.$token);
        $second = $this->createTenant('Beta '.$token, 'beta-'.$token);
        Branch::factory()->create(['tenant_id' => $first->id, 'name' => 'Sucursal Centro '.$token]);
        [$user] = $this->createPlatformUser();

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q='.$token.'&sort=name&direction=asc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Organizations/Index')
                ->where('organizations.total', 2)
                ->has('organizations.data', 2)
                ->where('organizations.data.0.public_id', $first->public_id)
                ->where('organizations.data.0.name', 'Alfa '.$token)
                ->where('organizations.data.0.slug', 'alfa-'.$token)
                ->where('organizations.data.0.is_active', true)
                ->where('organizations.data.0.branches_count', 1)
                ->where('organizations.data.1.public_id', $second->public_id)
                ->where('organizations.data.1.branches_count', 0)
                ->where('filters.sort', 'name')
                ->missing('organizations.data.0.id')
                ->missing('organizations.data.0.currency_code')
                ->missing('organizations.data.0.permissions')
            );

        $this->assertFalse(app(TenantContext::class)->hasTenant());
        $this->assertFalse(app(TenantContext::class)->hasPermission('tenant.view'));

        app(TenantContext::class)->setTenant($first);
        $this->assertSame(1, Branch::query()->count());
        $this->assertSame(0, Branch::query()->where('tenant_id', $second->id)->count());
        app(TenantContext::class)->clear();
    }

    public function test_search_matches_name_slug_or_public_id_without_wildcard_injection(): void
    {
        $token = $this->token();
        $alpha = $this->createTenant('Alfa Barber '.$token, 'alfa-barber-'.$token);
        $this->createTenant('Beta Barber '.$token, 'beta-barber-'.$token);
        [$user] = $this->createPlatformUser();

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q='.rawurlencode('Alfa Barber '.$token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('organizations.data', 1)
                ->where('organizations.data.0.public_id', $alpha->public_id)
            );

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q='.rawurlencode($alpha->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('organizations.data', 1)
                ->where('organizations.data.0.public_id', $alpha->public_id)
            );

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q=%25'.rawurlencode($token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('organizations.data', 0));
    }

    public function test_status_filter_uses_is_active_without_invented_states(): void
    {
        $token = $this->token();
        $active = $this->createTenant('Activa '.$token, 'activa-'.$token);
        $inactive = $this->createTenant('Inactiva '.$token, 'inactiva-'.$token);
        $inactive->forceFill(['is_active' => false])->save();
        [$user] = $this->createPlatformUser();

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q='.$token.'&status=inactive')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('organizations.data', 1)
                ->where('organizations.data.0.public_id', $inactive->public_id)
                ->where('filters.status', 'inactive')
            );

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q='.$token.'&status=archived')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('organizations.data', 2)
                ->where('filters.status', 'all')
            );

        $this->assertTrue($active->fresh()->is_active);
    }

    public function test_sort_direction_and_pagination_use_safe_whitelists(): void
    {
        $token = $this->token();
        foreach (range(1, 16) as $index) {
            $this->createTenant('Organización '.$index.' '.$token, 'organizacion-'.$index.'-'.$token);
        }
        [$user] = $this->createPlatformUser();

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q='.$token.'&sort=id&direction=drop&per_page=999&page=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'created_at')
                ->where('filters.direction', 'desc')
                ->where('filters.per_page', 15)
                ->where('organizations.per_page', 15)
                ->has('organizations.data', 15)
            );

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones?q='.$token.'&sort=branches_count&direction=asc&per_page=25')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'branches_count')
                ->where('filters.direction', 'asc')
                ->where('filters.per_page', 25)
                ->has('organizations.data', 16)
            );
    }

    public function test_tenant_context_contamination_still_denies_organization_directory(): void
    {
        [$user] = $this->createPlatformUser();

        $this->from('/sistema/acceso')->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/acceso', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/sistema/panel');

        $sessionId = $this->persistPlatformSessionPayload(['tenant_context.tenant_id' => 1]);
        $filters = [
            'action' => PlatformAuditLogger::CONTEXT_VIOLATION,
            'result' => 'denied',
        ];
        $before = $this->auditLogCount($filters);

        $this->withCookie((string) config('platform.session.cookie'), $sessionId)
            ->get('/sistema/organizaciones')
            ->assertStatus(Response::HTTP_FORBIDDEN)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', Response::HTTP_FORBIDDEN));

        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_organization_directory_rejects_all_tenant_context_shapes(): void
    {
        [$user] = $this->createPlatformUser();

        $this->from('/sistema/acceso')->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/acceso', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/sistema/panel');

        $payloads = [
            ['tenant_context' => []],
            ['tenant_context' => null],
            ['tenant_context' => false],
            ['tenant_context' => ''],
            ['tenant_context' => ['metadata' => ['value' => 'marca']]],
            ['tenant_context.tenant_id' => 1],
            ['tenant_context.metadata.value' => 'x'],
        ];
        $filters = [
            'action' => PlatformAuditLogger::CONTEXT_VIOLATION,
            'result' => 'denied',
        ];
        $before = $this->auditLogCount($filters);

        foreach ($payloads as $payload) {
            $sessionId = $this->persistPlatformSessionPayload($payload);

            $this->withCookie((string) config('platform.session.cookie'), $sessionId)
                ->get('/sistema/organizaciones')
                ->assertStatus(Response::HTTP_FORBIDDEN)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Error')
                    ->where('status', Response::HTTP_FORBIDDEN));
        }

        $this->assertSame($before + count($payloads), $this->auditLogCount($filters));
    }

    public function test_unrelated_session_keys_allow_organization_directory(): void
    {
        [$user] = $this->createPlatformUser();

        $this->from('/sistema/acceso')->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/acceso', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/sistema/panel');

        $sessionId = $this->persistPlatformSessionPayload([
            'tenant_contextual' => 'no-es-contexto',
            'foo.tenant_context.tenant_id' => 1,
            'other_context.tenant_id' => 1,
        ]);
        $filters = [
            'action' => PlatformAuditLogger::CONTEXT_VIOLATION,
            'result' => 'denied',
        ];
        $before = $this->auditLogCount($filters);

        $this->withCookie((string) config('platform.session.cookie'), $sessionId)
            ->get('/sistema/organizaciones')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Platform/Organizations/Index'));

        $this->assertSame($before, $this->auditLogCount($filters));
    }

    public function test_organization_directory_has_no_mutation_routes(): void
    {
        $routes = collect(Route::getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'sistema/organizaciones'));

        $directory = $routes->first(fn ($route): bool => $route->getName() === 'platform.organizations.index');
        $detail = $routes->first(fn ($route): bool => $route->getName() === 'platform.organizations.show');
        $store = $routes->first(fn ($route): bool => $route->getName() === 'platform.organizations.store');

        $this->assertNotNull($directory);
        $this->assertNotNull($detail);
        $this->assertNotNull($store);
        $this->assertSame([], array_values(array_diff($directory->methods(), ['GET', 'HEAD'])));
        $this->assertSame([], array_values(array_diff($detail->methods(), ['GET', 'HEAD'])));

        $mutations = $routes
            ->flatMap(fn ($route): array => $route->methods())
            ->reject(fn (string $method): bool => in_array($method, ['GET', 'HEAD', 'POST'], true))
            ->unique()
            ->values()
            ->all();

        $this->assertSame([], $mutations);
        $this->assertContains('POST', $store->methods());
        $this->assertContains('platform.auth', $store->middleware());
        $this->assertContains(
            'platform.permission:'.PlatformPermissionCatalog::ORGANIZATIONS_MANAGE,
            $store->middleware(),
        );
    }

    private function persistPlatformSessionPayload(array $payload): string
    {
        $store = app('platform.session.store');
        $attributes = $store->all();
        $store->flush();

        foreach ($attributes as $key => $value) {
            $store->put((string) $key, $value);
        }

        foreach ($payload as $key => $value) {
            $store->put((string) $key, $value);
        }

        $store->save();

        return $store->getId();
    }

    private function auditLogCount(array $filters): int
    {
        return PlatformAuditLog::query()->where($filters)->count();
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }

    private function createPlatformUser(array $permissions = []): array
    {
        $permissions = $permissions === []
            ? [
                PlatformPermissionCatalog::DASHBOARD_VIEW,
                PlatformPermissionCatalog::ORGANIZATIONS_VIEW,
            ]
            : $permissions;

        $user = User::factory()->create(['email' => 'admin-'.uniqid().'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync($permissions);

        return [$user, $admin];
    }
}
