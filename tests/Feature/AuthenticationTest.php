<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EmailNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_login_binds_a_single_tenant_and_redirects_to_the_dashboard(): void
    {
        $tenant = $this->createTenant('Acme Barber', 'acme-barber');
        $user = $this->createMember($tenant, 'owner', ['email' => 'owner@example.com']);

        $response = $this->post('/login', [
            'email' => 'OWNER@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/app/acme-barber');
        $response->assertSessionHas('tenant_context.tenant_id', $tenant->id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_invalid_password_fails(): void
    {
        $tenant = $this->createTenant('Acme Barber', 'acme-barber');
        $this->createMember($tenant, 'owner', ['email' => 'owner@example.com']);

        $response = $this->from('/login')->post('/login', [
            'email' => 'owner@example.com',
            'password' => 'incorrecta',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_with_multiple_tenants_must_select_one(): void
    {
        $first = $this->createTenant('Primer Tenant', 'primer-tenant');
        $second = $this->createTenant('Segundo Tenant', 'segundo-tenant');
        $user = $this->createMember($first, 'owner', ['email' => 'multi@example.com']);
        $this->addMember($second, $user);

        $this->post('/login', [
            'email' => 'multi@example.com',
            'password' => 'password',
        ])->assertRedirect('/select-tenant');

        $response = $this->post('/select-tenant', [
            'tenant_id' => $second->id,
        ]);

        $response->assertRedirect('/app/segundo-tenant');
        $response->assertSessionHas('tenant_context.tenant_id', $second->id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_without_an_active_tenant_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'sin-tenant@example.com']);

        $response = $this->from('/login')->post('/login', [
            'email' => 'sin-tenant@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_accepts_uppercase_and_padded_email(): void
    {
        $tenant = $this->createTenant('Acme Barber', 'acme-barber');
        $user = $this->createMember($tenant, 'owner', ['email' => 'owner@example.com']);

        $this->post('/login', [
            'email' => '  OWNER@EXAMPLE.COM  ',
            'password' => 'password',
        ])->assertRedirect('/app/acme-barber');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('owner@example.com', $user->fresh()->email_normalized);
    }

    public function test_session_cookie_flags_follow_the_https_configuration(): void
    {
        $this->assertIsBool(config('session.secure'));
        $this->assertSame(
            str_starts_with((string) config('app.url'), 'https://'),
            config('session.secure'),
        );
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        $tenant = $this->createTenant('Acme Barber', 'acme-barber');
        $this->createMember($tenant, 'owner', ['email' => 'throttle@example.com']);
        RateLimiter::clear(EmailNormalizer::normalize('throttle@example.com').'|127.0.0.1');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'throttle@example.com',
                'password' => 'incorrecta',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'throttle@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_clears_the_tenant_binding(): void
    {
        $tenant = $this->createTenant('Acme Barber', 'acme-barber');
        $user = $this->createMember($tenant, 'owner');

        $this->actingAsTenant($user, $tenant);

        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $response->assertSessionMissing('tenant_context.tenant_id');
        $this->assertGuest();
    }
}
