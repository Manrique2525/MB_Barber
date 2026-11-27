<?php

namespace Tests\Feature\Platform;

use App\Models\PlatformAdmin;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Services\Platform\PlatformAdminService;
use App\Support\Platform\PlatformAuditLogger;
use App\Support\Platform\PlatformPermissionCatalog;
use App\Support\Platform\PlatformSessionPayloadReader;
use App\Support\TenantContext;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class PlatformIsolationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        cache()->flush();
        app(TenantContext::class)->clear();
    }

    public function test_platform_login_uses_dedicated_cookie_without_tenant_session(): void
    {
        [$user] = $this->createPlatformUser();

        $response = $this->loginPlatform($user);

        $response->assertRedirect('/sistema/panel');

        $cookieNames = array_map(
            fn ($cookie): string => $cookie->getName(),
            $response->headers->getCookies(),
        );

        $this->assertContains((string) config('platform.session.cookie'), $cookieNames);
        $this->assertNotContains((string) config('session.cookie'), $cookieNames);
        $this->assertTrue(Auth::guard('platform')->check());
        $this->assertFalse(Auth::guard('web')->check());
        $this->assertFalse(app('platform.session.store')->has('tenant_context'));
    }

    public function test_user_without_platform_admin_profile_cannot_login(): void
    {
        $user = User::factory()->create(['email' => 'sin-perfil-'.$this->token().'@example.com']);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
        ];
        $before = $this->auditLogCount($filters);

        $this->loginPlatform($user)->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_suspended_platform_admin_cannot_login(): void
    {
        [$user] = $this->createPlatformUser([PlatformPermissionCatalog::DASHBOARD_VIEW], 'suspended');

        $this->loginPlatform($user)->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
    }

    public function test_revoked_platform_admin_cannot_login(): void
    {
        [$user] = $this->createPlatformUser([PlatformPermissionCatalog::DASHBOARD_VIEW], 'revoked');

        $this->loginPlatform($user)->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
    }

    public function test_platform_admin_without_dashboard_permission_cannot_login(): void
    {
        [$user] = $this->createPlatformUser([PlatformPermissionCatalog::ADMINS_VIEW]);

        $this->loginPlatform($user)->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
    }

    public function test_tenant_login_does_not_authenticate_platform_guard(): void
    {
        $tenant = $this->createTenant('Acme '.$this->token(), 'acme-'.$this->token());
        $user = $this->createMember($tenant, 'owner', ['email' => 'owner-'.$this->token().'@example.com']);

        $this->from('/login')
            ->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect('/app/'.$tenant->slug);

        $this->assertTrue(Auth::guard('web')->check());
        $this->assertFalse(Auth::guard('platform')->check());
    }

    public function test_tenant_session_cannot_open_platform_dashboard(): void
    {
        $tenant = $this->createTenant('Acme '.$this->token(), 'acme-'.$this->token());
        $user = $this->createMember($tenant, 'owner', ['email' => 'owner-'.$this->token().'@example.com']);

        $this->from('/login')
            ->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect('/app/'.$tenant->slug);

        $this->get('/sistema/panel')->assertRedirect('/sistema/acceso');
        $this->assertFalse(Auth::guard('platform')->check());
    }

    public function test_platform_session_cannot_open_tenant_dashboard(): void
    {
        $tenant = $this->createTenant('Acme '.$this->token(), 'acme-'.$this->token());
        [$user] = $this->createPlatformUser();
        $this->addMember($tenant, $user);

        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $this->get('/app/'.$tenant->slug)->assertRedirect('/login');
        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_platform_dashboard_requires_platform_permission(): void
    {
        [$user] = $this->createPlatformUser([PlatformPermissionCatalog::ADMINS_VIEW]);
        $this->actingAs($user, 'platform');

        $this->get('/sistema/panel')->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function test_tenant_context_in_platform_session_is_denied(): void
    {
        [$user] = $this->createPlatformUser();
        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $sessionId = $this->persistPlatformSessionPayload(['tenant_context.tenant_id' => 1]);
        $filters = [
            'action' => PlatformAuditLogger::CONTEXT_VIOLATION,
            'result' => 'denied',
        ];
        $before = $this->auditLogCount($filters);

        $this->withCookie((string) config('platform.session.cookie'), $sessionId)
            ->get('/sistema/panel')
            ->assertStatus(Response::HTTP_FORBIDDEN)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', Response::HTTP_FORBIDDEN));

        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_platform_rejects_root_flat_and_nested_tenant_context_shapes(): void
    {
        [$user] = $this->createPlatformUser();
        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $payloads = [
            ['tenant_context' => []],
            ['tenant_context' => null],
            ['tenant_context' => false],
            ['tenant_context' => ''],
            ['tenant_context' => ['metadata' => ['value' => 'marca']]],
            ['tenant_context.tenant_id' => 1],
            ['tenant_context.branch_id' => 0],
        ];
        $filters = [
            'action' => PlatformAuditLogger::CONTEXT_VIOLATION,
            'result' => 'denied',
        ];
        $before = $this->auditLogCount($filters);

        foreach ($payloads as $payload) {
            $sessionId = $this->persistPlatformSessionPayload($payload);

            $this->withCookie((string) config('platform.session.cookie'), $sessionId)
                ->get('/sistema/panel')
                ->assertStatus(Response::HTTP_FORBIDDEN)
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Error')
                    ->where('status', Response::HTTP_FORBIDDEN));
        }

        $this->assertSame($before + count($payloads), $this->auditLogCount($filters));
    }

    public function test_unrelated_session_keys_do_not_trigger_platform_context_violation(): void
    {
        [$user] = $this->createPlatformUser();
        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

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
            ->get('/sistema/panel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Platform/Dashboard'));

        $this->assertSame($before, $this->auditLogCount($filters));
    }

    public function test_platform_session_payload_read_failure_fails_closed(): void
    {
        [$user] = $this->createPlatformUser();
        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $sessionId = app('platform.session.store')->getId();
        $filters = [
            'action' => PlatformAuditLogger::CONTEXT_VIOLATION,
            'result' => 'denied',
        ];
        $before = $this->auditLogCount($filters);

        app()->instance(PlatformSessionPayloadReader::class, new class implements PlatformSessionPayloadReader
        {
            public function read(string $sessionId): array
            {
                throw new RuntimeException('fallo controlado de lectura');
            }
        });

        $this->withCookie((string) config('platform.session.cookie'), $sessionId)
            ->get('/sistema/panel')
            ->assertStatus(Response::HTTP_FORBIDDEN)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error')
                ->where('status', Response::HTTP_FORBIDDEN));

        $this->assertSame($before + 1, $this->auditLogCount($filters));

        $log = PlatformAuditLog::query()->where($filters)->latest('id')->firstOrFail();
        $context = json_encode($log->context ?? [], JSON_THROW_ON_ERROR);

        $this->assertSame('session_payload_read_failed', $log->context['reason'] ?? null);
        $this->assertStringNotContainsString('fallo controlado de lectura', $context);
    }

    public function test_platform_post_requests_require_csrf_token(): void
    {
        $this->from('/sistema/acceso')->post('/sistema/acceso', [
            'email' => 'admin-'.$this->token().'@example.com',
            'password' => 'password',
        ])->assertStatus(419);
    }

    public function test_successful_platform_login_writes_audit_without_secrets(): void
    {
        [$user, $admin] = $this->createPlatformUser();

        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $log = PlatformAuditLog::query()
            ->where('action', PlatformAuditLogger::LOGIN_SUCCESS)
            ->where('actor_user_id', $user->getAuthIdentifier())
            ->where('actor_platform_admin_id', $admin->getKey())
            ->firstOrFail();

        $this->assertSame((int) $user->getAuthIdentifier(), $log->actor_user_id);
        $this->assertSame((int) $admin->getKey(), $log->actor_platform_admin_id);
        $this->assertSame('super_admin', $log->actor_role);
        $this->assertSame([], $log->context ?? []);
    }

    public function test_failed_platform_login_writes_audit(): void
    {
        [$user] = $this->createPlatformUser();
        $filters = [
            'action' => PlatformAuditLogger::LOGIN_FAILURE,
            'result' => 'failure',
        ];
        $before = $this->auditLogCount($filters);

        $this->from('/sistema/acceso')->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/acceso', [
            'email' => $user->email,
            'password' => 'incorrecta',
        ])->assertRedirect('/sistema/acceso');

        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_platform_login_is_throttled(): void
    {
        [$user] = $this->createPlatformUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/sistema/acceso')->withHeaders([
                'Sec-Fetch-Site' => 'same-origin',
            ])->post('/sistema/acceso', [
                'email' => $user->email,
                'password' => 'incorrecta',
            ])->assertRedirect('/sistema/acceso');
        }

        $this->from('/sistema/acceso')->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
            'Accept' => 'application/json',
        ])->post('/sistema/acceso', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertStatus(429)->assertJsonValidationErrors('email');
    }

    public function test_required_audit_failure_prevents_platform_admin_creation(): void
    {
        $user = User::factory()->create(['email' => 'sin-auditoria-'.$this->token().'@example.com']);
        $event = 'eloquent.creating: '.PlatformAuditLog::class;

        Event::listen($event, function (): bool {
            throw new RuntimeException('Auditoría no disponible.');
        });

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('No se pudo registrar la auditoría de plataforma');

            app(PlatformAdminService::class)->create(
                $user,
                'super_admin',
                null,
                'AUT-001',
                [PlatformPermissionCatalog::DASHBOARD_VIEW],
            );
        } finally {
            Event::forget($event);
        }
    }

    public function test_password_reset_invalidates_platform_sessions(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'reset-'.$this->token().'@example.com']);
        DB::table('platform_sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->getAuthIdentifier(),
            'payload' => 'YToxOntzOjE6ImEiO2k6MTt9',
            'last_activity' => now()->timestamp,
        ]);

        $this->from('/forgot-password')
            ->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->from('/reset-password/'.$notification->token)
                ->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
                ->post('/reset-password', [
                    'token' => $notification->token,
                    'email' => $user->email,
                    'password' => 'new-password-123',
                    'password_confirmation' => 'new-password-123',
                ])->assertRedirect('/login');

            return true;
        });

        $this->assertDatabaseMissing('platform_sessions', [
            'user_id' => $user->getAuthIdentifier(),
        ]);
    }

    public function test_logout_invalidates_platform_session(): void
    {
        [$user] = $this->createPlatformUser();
        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $this->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/salida')->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertFalse(app('platform.session.store')->has(
            'login_platform_'.sha1(SessionGuard::class),
        ));
    }

    public function test_platform_admin_without_tenant_membership_can_authenticate(): void
    {
        [$user] = $this->createPlatformUser();

        $this->assertDatabaseMissing('tenant_memberships', [
            'user_id' => $user->getAuthIdentifier(),
        ]);

        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $this->assertTrue(Auth::guard('platform')->check());
        $this->get('/sistema/panel')->assertOk();
    }

    public function test_login_parameters_cannot_self_assign_platform_privileges(): void
    {
        $tenant = $this->createTenant('Acme '.$this->token(), 'acme-'.$this->token());
        $user = $this->createMember($tenant, 'owner', [
            'email' => 'owner-sin-plataforma-'.$this->token().'@example.com',
        ]);

        $this->from('/sistema/acceso')->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/acceso', [
            'email' => $user->email,
            'password' => 'password',
            'role' => 'super_admin',
            'permissions' => [PlatformPermissionCatalog::DASHBOARD_VIEW],
            'platform_admin_id' => 999,
            'user_id' => $user->getAuthIdentifier(),
        ])->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertDatabaseMissing('platform_admins', [
            'user_id' => $user->getAuthIdentifier(),
        ]);
    }

    public function test_logout_platform_does_not_destroy_tenant_session(): void
    {
        $tenant = $this->createTenant('Acme '.$this->token(), 'acme-'.$this->token());
        [$user] = $this->createPlatformUser();
        $this->addMember($tenant, $user);

        $this->from('/login')
            ->withHeaders(['Sec-Fetch-Site' => 'same-origin'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect($this->tenantPath($tenant));

        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $this->assertTrue(Auth::guard('web')->check());

        $this->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/salida')->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertTrue(Auth::guard('web')->check());
        $this->get($this->tenantPath($tenant))->assertOk();
    }

    public function test_deactivating_platform_admin_closes_existing_session(): void
    {
        [$user, $admin] = $this->createPlatformUser();

        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $admin->update(['status' => 'suspended']);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'failure',
            'actor_user_id' => $user->getAuthIdentifier(),
        ];
        $before = $this->auditLogCount($filters);

        $this->get('/sistema/panel')->assertRedirect('/sistema/acceso');

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_revoking_platform_permission_closes_platform_access(): void
    {
        [$user, $admin] = $this->createPlatformUser();

        $this->loginPlatform($user)->assertRedirect('/sistema/panel');

        $admin->permissions()->sync([]);
        $filters = [
            'action' => PlatformAuditLogger::ACCESS_DENIED,
            'result' => 'denied',
            'actor_user_id' => $user->getAuthIdentifier(),
        ];
        $before = $this->auditLogCount($filters);

        $this->get('/sistema/panel')->assertStatus(Response::HTTP_FORBIDDEN);

        $this->assertSame($before + 1, $this->auditLogCount($filters));
    }

    public function test_required_login_audit_failure_prevents_platform_session(): void
    {
        [$user] = $this->createPlatformUser();
        $event = 'eloquent.creating: '.PlatformAuditLog::class;

        Event::listen($event, function (): bool {
            throw new RuntimeException('Auditoría no disponible.');
        });

        try {
            $this->loginPlatform($user)->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);
        } finally {
            Event::forget($event);
        }

        $this->assertFalse(Auth::guard('platform')->check());
        $this->assertFalse(app('platform.session.store')->has('login_platform_'.sha1(SessionGuard::class)));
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

    /**
     * @param  list<string>  $permissions
     * @return array{App\Models\User, App\Models\PlatformAdmin}
     */
    private function createPlatformUser(array $permissions = [PlatformPermissionCatalog::DASHBOARD_VIEW], string $status = 'active'): array
    {
        $user = User::factory()->create(['email' => 'admin-'.uniqid().'@example.com']);
        $admin = PlatformAdmin::factory()->for($user)->create(['status' => $status]);
        $admin->permissions()->sync($permissions);

        return [$user, $admin];
    }

    private function loginPlatform(User $user)
    {
        return $this->from('/sistema/acceso')->withHeaders([
            'Sec-Fetch-Site' => 'same-origin',
        ])->post('/sistema/acceso', [
            'email' => strtoupper($user->email),
            'password' => 'password',
        ]);
    }
}
