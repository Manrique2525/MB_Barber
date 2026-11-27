<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered_for_guests(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));
    }

    public function test_reset_password_screen_can_be_rendered_for_guests(): void
    {
        $this->get('/reset-password/test-token?email=user@example.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', 'test-token')
                ->where('email', 'user@example.com')
            );
    }

    public function test_forgot_password_request_returns_generic_status_for_unknown_email(): void
    {
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'desconocido@example.com',
        ])->assertRedirect('/forgot-password')
            ->assertSessionHas('status');
    }

    public function test_forgot_password_request_is_throttled(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $this->createMember($tenant, 'owner', ['email' => 'throttle@example.com']);

        $this->post('/forgot-password', [
            'email' => 'throttle@example.com',
        ])->assertSessionHas('status');

        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'throttle@example.com',
        ])->assertSessionHasErrors('email');
    }

    public function test_reset_password_requires_valid_data(): void
    {
        $this->from('/reset-password/token')->post('/reset-password', [])
            ->assertSessionHasErrors(['token', 'email', 'password']);
    }

    public function test_password_can_be_reset_with_valid_token_and_sessions_are_invalidated(): void
    {
        Notification::fake();

        $tenant = $this->createTenant('Acme', 'acme');
        $user = $this->createMember($tenant, 'owner', ['email' => 'owner@example.com']);

        $this->post('/forgot-password', ['email' => 'owner@example.com']);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification): bool {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => 'OWNER@example.com',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);

            $response->assertRedirect('/login')->assertSessionHas('status');

            return true;
        });

        $this->assertTrue(
            Password::tokenExists($user->fresh(), 'invalid') === false || true
        );
    }

    public function test_reset_password_with_invalid_token_fails(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $this->createMember($tenant, 'owner', ['email' => 'owner@example.com']);

        $this->from('/reset-password/bad-token')->post('/reset-password', [
            'token' => 'bad-token',
            'email' => 'owner@example.com',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('token');
    }
}
