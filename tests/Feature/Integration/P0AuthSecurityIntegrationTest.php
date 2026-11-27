<?php

namespace Tests\Feature\Integration;

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class P0AuthSecurityIntegrationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->clear();
    }

    public function test_owner_login_dashboard_cross_tenant_block_and_logout(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Integración owner '.$token);
        $email = 'owner-'.$token.'@example.com';
        $owner = $this->createMember($tenant, 'owner', ['email' => $email]);

        $this->post('/login', [
            'email' => strtoupper($email),
            'password' => 'password',
        ])
            ->assertRedirect($this->tenantPath($tenant));

        $this->assertAuthenticatedAs($owner);
        $this->assertEquals($tenant->id, session('tenant_context.tenant_id'));
        $this->get($this->tenantPath($tenant))->assertOk();

        $other = $this->foreignTenant('Integración ajena '.$token);
        $this->get($this->tenantPath($other))->assertForbidden();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull(session('tenant_context.tenant_id'));
    }

    public function test_staff_login_keeps_session_but_cannot_create_branches(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Integración staff '.$token);
        $email = 'staff-'.$token.'@example.com';
        $staff = $this->createMember($tenant, 'staff', ['email' => $email]);

        $this->post('/login', ['email' => $email, 'password' => 'password'])
            ->assertRedirect($this->tenantPath($tenant));

        $this->assertAuthenticatedAs($staff);
        $this->assertNotNull(session('tenant_context.membership_id'));
        $this->get($this->tenantPath($tenant))->assertOk();
        $this->post($this->tenantPath($tenant, 'branches'), ['name' => 'No permitida '.$token])
            ->assertForbidden();
    }

    public function test_customer_login_portal_isolation_and_logout(): void
    {
        $token = $this->token();
        $tenant = $this->createTenant('Integración cliente '.$token);
        $email = 'cliente-'.$token.'@example.com';
        $account = User::factory()->create(['email' => $email]);
        $this->addMember($tenant, $account, 'staff');
        Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $account->id,
        ]);

        $this->post('/mi-cuenta/login', [
            'email' => strtoupper($email),
            'password' => 'password',
        ])->assertRedirect('/mi-cuenta');

        $this->assertAuthenticatedAs($account, 'customer');
        $this->get('/mi-cuenta')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Customer/Dashboard')
                ->has('profiles', 1)
            );

        $other = $this->foreignTenant('Integración ajena cliente '.$token);
        Customer::factory()->create(['tenant_id' => $other->id]);

        $this->get('/mi-cuenta/tiendas/'.$other->slug)->assertNotFound();
        $this->post('/mi-cuenta/logout')->assertRedirect('/mi-cuenta/login');
        $this->assertGuest('customer');
    }

    public function test_guests_cannot_reach_tenant_or_platform_protected_routes(): void
    {
        $tenant = $this->createTenant('Integración invitado '.$this->token());

        $this->get($this->tenantPath($tenant))->assertRedirect('/login');
        $this->get('/sistema/panel')->assertRedirect('/sistema/acceso');
        $this->get('/mi-cuenta')->assertRedirect('/mi-cuenta/login');
    }

    private function foreignTenant(string $label): Tenant
    {
        app(TenantContext::class)->clear();

        return $this->createTenant($label);
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
