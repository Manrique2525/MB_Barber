<?php

namespace Tests\Feature\Platform;

use App\Models\Branch;
use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\TenantContext;
use App\Support\TenantProvisioner;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class PlatformOrganizationCreationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_platform_admin_can_create_organization_with_existing_owner(): void
    {
        [$user, $admin] = $this->createPlatformAdmin();
        $owner = $this->createOwner();
        $payload = $this->payload([
            'slug' => '',
            'owner_email' => $owner->email,
            'tenant_id' => 999,
            'owner_id' => 999,
            'role' => 'super_admin',
            'permissions' => [PlatformPermissionCatalog::ADMINS_MANAGE],
        ]);

        $this->actingAs($user, 'platform')
            ->postOrganization($payload)
            ->assertRedirect('/sistema/organizaciones')
            ->assertSessionHas('success');

        $tenant = Tenant::query()->where('name', $payload['name'])->firstOrFail();
        $role = Role::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'owner')
            ->firstOrFail();

        $this->assertNotSame((string) $tenant->id, $tenant->public_id);
        $this->assertSame(Str::slug($payload['name']), $tenant->slug);
        $this->assertTrue($tenant->is_active);
        $this->assertSame(0, Branch::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count());
        $this->assertTrue(
            TenantMembership::query()
                ->withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $owner->id)
                ->where('role_id', $role->id)
                ->where('is_active', true)
                ->exists(),
        );
        $this->assertFalse(PlatformAdmin::query()->where('user_id', $owner->id)->exists());
        $this->assertSame(1, $this->auditSuccessCount($admin, $tenant));
        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    public function test_duplicate_slug_is_rejected_without_creating_organization(): void
    {
        $token = $this->token();
        $this->createTenant('Existente '.$token, 'duplicado-'.$token);
        [$user] = $this->createPlatformAdmin();
        $owner = $this->createOwner();
        $before = Tenant::query()->count();

        $response = $this->actingAs($user, 'platform')
            ->from('/sistema/organizaciones/crear')
            ->postOrganization($this->payload([
                'slug' => 'duplicado-'.$token,
                'owner_email' => $owner->email,
            ]))
            ->assertRedirect('/sistema/organizaciones/crear');

        $this->assertRedirectWithSessionError($response, 'slug', 'Ese identificador ya está en uso.');

        $this->assertSame($before, Tenant::query()->count());
        $this->assertSame(0, TenantMembership::query()->withoutGlobalScope('tenant')->where('user_id', $owner->id)->count());
        $this->assertSame(0, PlatformAuditLog::query()->where('action', PlatformAuditLogger::ORGANIZATION_CREATED)->count());
    }

    public function test_provided_slug_is_normalized_before_validation(): void
    {
        [$user] = $this->createPlatformAdmin();
        $owner = $this->createOwner();
        $token = $this->token();
        $name = 'Organización '.$token;
        $slug = 'Barberia Normalizada '.$token;

        $this->actingAs($user, 'platform')
            ->postOrganization($this->payload([
                'name' => $name,
                'slug' => $slug,
                'owner_email' => $owner->email,
            ]))
            ->assertRedirect('/sistema/organizaciones')
            ->assertSessionHas('success');

        $this->assertSame(
            Str::slug($slug),
            Tenant::query()->where('name', $name)->value('slug'),
        );
    }

    public function test_duplicate_public_id_is_rejected_and_rolled_back(): void
    {
        $token = $this->token();
        $existing = $this->createTenant('Publicado '.$token, 'publicado-'.$token);
        [$user] = $this->createPlatformAdmin();
        $owner = $this->createOwner();
        $event = 'eloquent.creating: '.Tenant::class;

        Event::listen($event, function (Tenant $tenant) use ($existing): void {
            $tenant->public_id = $existing->public_id;
        });

        try {
            $this->actingAs($user, 'platform')
                ->from('/sistema/organizaciones/crear')
                ->postOrganization($this->payload([
                    'name' => 'Nueva '.$token,
                    'slug' => 'nueva-'.$token,
                    'owner_email' => $owner->email,
                ]))
                ->assertRedirect('/sistema/organizaciones/crear')
                ->assertSessionHas('error', 'No fue posible crear la organización; verifica los datos únicos e inténtalo de nuevo.');
        } finally {
            Event::forget($event);
        }

        $this->assertSame(0, Tenant::query()->where('name', 'Nueva '.$token)->count());
        $this->assertSame(0, TenantMembership::query()->withoutGlobalScope('tenant')->where('user_id', $owner->id)->count());
        $this->assertSame(0, PlatformAuditLog::query()->where('action', PlatformAuditLogger::ORGANIZATION_CREATED)->count());
    }

    public function test_missing_owner_is_rejected(): void
    {
        [$user] = $this->createPlatformAdmin();
        $before = Tenant::query()->count();

        $response = $this->actingAs($user, 'platform')
            ->from('/sistema/organizaciones/crear')
            ->postOrganization($this->payload([
                'owner_email' => 'sin-usuario-'.$this->token().'@example.com',
            ]))
            ->assertRedirect('/sistema/organizaciones/crear');

        $this->assertRedirectWithSessionError($response, 'owner_email', 'No existe un usuario con ese correo electrónico.');

        $this->assertSame($before, Tenant::query()->count());
    }

    public function test_owner_linked_to_another_organization_keeps_original_membership(): void
    {
        $token = $this->token();
        $other = $this->createTenant('Anterior '.$token, 'anterior-'.$token);
        $owner = $this->createMember($other, 'owner', ['email' => 'propietario-'.$token.'@example.com']);
        [$user] = $this->createPlatformAdmin();

        $this->actingAs($user, 'platform')
            ->postOrganization($this->payload([
                'name' => 'Posterior '.$token,
                'slug' => 'posterior-'.$token,
                'owner_email' => $owner->email,
            ]))
            ->assertRedirect('/sistema/organizaciones')
            ->assertSessionHas('success');

        $new = Tenant::query()->where('slug', 'posterior-'.$token)->firstOrFail();
        $memberships = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('user_id', $owner->id)
            ->pluck('tenant_id')
            ->all();

        $this->assertCount(2, $memberships);
        $this->assertContains($other->id, $memberships);
        $this->assertContains($new->id, $memberships);
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_existing_owner_membership_is_idempotent(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Idempotente '.$token, 'idempotente-'.$token);
        $owner = $this->createOwner();
        $provisioner = app(TenantProvisioner::class);

        $first = $provisioner->createOwner($tenant, $owner);
        $second = $provisioner->createOwner($tenant, $owner);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $owner->id)
            ->count());
    }

    public function test_manage_permission_is_required_for_form_and_submission(): void
    {
        $token = $this->token();
        $user = User::factory()->create(['email' => 'sin-gestion-'.$token.'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::ORGANIZATIONS_VIEW,
        ]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $user->id,
        ];
        $before = $this->auditCount($filters);
        $payload = $this->payload();

        $this->actingAs($user, 'platform')
            ->get('/sistema/organizaciones/crear')
            ->assertForbidden();

        $this->actingAs($user, 'platform')
            ->postOrganization($payload)
            ->assertForbidden();

        $this->assertSame($before + 2, $this->auditCount($filters));
        $this->assertSame(0, Tenant::query()->where('name', $payload['name'])->count());
    }

    public function test_tenant_session_cannot_open_or_submit_creation_form(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Inquilino '.$token, 'inquilino-'.$token);
        $user = $this->createMember($tenant, 'owner', ['email' => 'inquilino-'.$token.'@example.com']);
        $payload = $this->payload();

        $this->actingAs($user)
            ->get('/sistema/organizaciones/crear')
            ->assertRedirect('/sistema/acceso');

        $this->actingAs($user)
            ->postOrganization($payload)
            ->assertRedirect('/sistema/acceso');

        $this->assertFalse(app(TenantContext::class)->hasTenant());
        $this->assertSame(0, Tenant::query()->where('name', $payload['name'])->count());
    }

    public function test_provisioning_failure_rolls_back_everything(): void
    {
        [$user] = $this->createPlatformAdmin();
        $owner = $this->createOwner();
        $payload = $this->payload(['owner_email' => $owner->email]);
        $event = 'eloquent.creating: '.Tenant::class;

        Event::listen($event, function (): bool {
            throw new RuntimeException('Falla controlada de aprovisionamiento.');
        });

        try {
            $this->actingAs($user, 'platform')
                ->from('/sistema/organizaciones/crear')
                ->postOrganization($payload)
                ->assertRedirect('/sistema/organizaciones/crear')
                ->assertSessionHas('error', 'Falla controlada de aprovisionamiento.');
        } finally {
            Event::forget($event);
        }

        $this->assertSame(0, Tenant::query()->where('name', $payload['name'])->count());
        $this->assertSame(0, TenantMembership::query()->withoutGlobalScope('tenant')->where('user_id', $owner->id)->count());
        $this->assertSame(0, PlatformAuditLog::query()->where('action', PlatformAuditLogger::ORGANIZATION_CREATED)->count());
    }

    public function test_required_audit_failure_rolls_back_organization_creation(): void
    {
        [$user] = $this->createPlatformAdmin();
        $owner = $this->createOwner();
        $payload = $this->payload(['owner_email' => $owner->email]);
        $event = 'eloquent.creating: '.PlatformAuditLog::class;

        Event::listen($event, function (): bool {
            throw new RuntimeException('Auditoría no disponible.');
        });

        try {
            $this->actingAs($user, 'platform')
                ->from('/sistema/organizaciones/crear')
                ->postOrganization($payload)
                ->assertRedirect('/sistema/organizaciones/crear')
                ->assertSessionHas('error', 'No se pudo registrar la auditoría de plataforma; la operación no continúa.');
        } finally {
            Event::forget($event);
        }

        $this->assertSame(0, Tenant::query()->where('name', $payload['name'])->count());
        $this->assertSame(0, TenantMembership::query()->withoutGlobalScope('tenant')->where('user_id', $owner->id)->count());
        $this->assertSame(0, PlatformAuditLog::query()->where('action', PlatformAuditLogger::ORGANIZATION_CREATED)->count());
    }

    public function test_created_organizations_keep_memberships_isolated(): void
    {
        [$user] = $this->createPlatformAdmin();
        $firstOwner = $this->createOwner();
        $secondOwner = $this->createOwner();
        $token = $this->token();

        $this->actingAs($user, 'platform')
            ->postOrganization($this->payload([
                'name' => 'Uno '.$token,
                'slug' => 'uno-'.$token,
                'owner_email' => $firstOwner->email,
            ]))
            ->assertRedirect('/sistema/organizaciones');

        $this->actingAs($user, 'platform')
            ->postOrganization($this->payload([
                'name' => 'Dos '.$token,
                'slug' => 'dos-'.$token,
                'owner_email' => $secondOwner->email,
            ]))
            ->assertRedirect('/sistema/organizaciones');

        $first = Tenant::query()->where('slug', 'uno-'.$token)->firstOrFail();
        $second = Tenant::query()->where('slug', 'dos-'.$token)->firstOrFail();

        $this->assertSame([$first->id], TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('user_id', $firstOwner->id)
            ->pluck('tenant_id')
            ->all());
        $this->assertSame([$second->id], TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('user_id', $secondOwner->id)
            ->pluck('tenant_id')
            ->all());
        $this->assertFalse(app(TenantContext::class)->hasTenant());
    }

    private function postOrganization(array $payload): TestResponse
    {
        return $this->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->post('/sistema/organizaciones', $payload);
    }

    private function auditSuccessCount(PlatformAdmin $admin, Tenant $tenant): int
    {
        return PlatformAuditLog::query()
            ->where('action', PlatformAuditLogger::ORGANIZATION_CREATED)
            ->where('result', 'success')
            ->where('actor_platform_admin_id', $admin->id)
            ->where('entity_type', 'tenant')
            ->where('entity_id', $tenant->public_id)
            ->count();
    }

    private function auditCount(array $filters): int
    {
        return PlatformAuditLog::query()->where($filters)->count();
    }

    private function payload(array $overrides = []): array
    {
        $token = $this->token();

        return array_merge([
            'name' => 'Organización '.$token,
            'slug' => 'organizacion-'.$token,
            'owner_email' => 'propietario-'.$token.'@example.com',
        ], $overrides);
    }

    private function createOwner(): User
    {
        return User::factory()->create(['email' => 'propietario-'.$this->token().'@example.com']);
    }

    private function createPlatformAdmin(): array
    {
        $user = User::factory()->create(['email' => 'admin-'.$this->token().'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create();
        $admin->permissions()->sync([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::ORGANIZATIONS_VIEW,
            PlatformPermissionCatalog::ORGANIZATIONS_MANAGE,
        ]);

        return [$user, $admin];
    }

    private function assertRedirectWithSessionError(TestResponse $response, string $key, string $message): void
    {
        $this->assertInstanceOf(RedirectResponse::class, $response->baseResponse);

        $session = $response->baseResponse->getSession();
        $this->assertNotNull($session);

        $errors = $session->get('errors');
        $this->assertNotNull($errors);
        $this->assertTrue($errors->getBag('default')->has($key));
        $this->assertContains($message, $errors->getBag('default')->get($key));
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
