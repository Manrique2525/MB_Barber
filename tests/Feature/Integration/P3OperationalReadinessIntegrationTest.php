<?php

namespace Tests\Feature\Integration;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class P3OperationalReadinessIntegrationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->clear();
    }

    public function test_dashboard_uses_real_metrics_and_keeps_pending_states_explicit(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        Branch::factory()->create(['tenant_id' => $tenant->id]);
        Service::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);
        Customer::factory()->create(['tenant_id' => $tenant->id]);
        Barber::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant))
            ->assertOk()
            ->assertInertia(function (Assert $page): Assert {
                $page->component('App/Dashboard')
                    ->where('highlights.branches', 1)
                    ->where('cards.0.key', 'sales')
                    ->where('cards.0.status', 'pending_module')
                    ->where('cards.0.value', null)
                    ->where('cards.0.empty_title', 'Sin ventas registradas')
                    ->where('cards.1.key', 'appointments_today')
                    ->where('cards.1.status', 'pending_module')
                    ->where('cards.2.key', 'customers')
                    ->where('cards.2.status', 'ready')
                    ->where('cards.2.value', 1)
                    ->where('cards.3.key', 'active_barbers')
                    ->where('cards.3.value', 1)
                    ->where('cards.4.key', 'services')
                    ->where('cards.4.value', 1);

                return $page;
            });
    }

    public function test_availability_index_uses_branch_timezone_and_own_barber_scope(): void
    {
        [$tenant] = $this->ownerContext();
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'timezone' => 'America/Bogota',
        ]);
        $barberUser = $this->createMember($tenant, 'barber', [
            'email' => 'barbero-'.$this->token().'@example.com',
        ]);
        $barber = Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $barberUser->id,
            'is_active' => true,
        ]);

        $foreign = $this->foreignTenant('Integración ajena agenda '.$this->token());
        Barber::factory()->create(['tenant_id' => $foreign->id, 'is_active' => true]);

        $this->actingAsTenant($barberUser, $tenant)
            ->get($this->tenantPath($tenant, 'availability'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($branch, $barber): Assert {
                $page->component('App/Availability/Index')
                    ->where('timezone', 'America/Mexico_City')
                    ->where('branch_timezones.'.$branch->public_id, 'America/Bogota')
                    ->where('limitsToOwnBarber', true)
                    ->has('barbers', 1)
                    ->where('barbers.0.public_id', $barber->public_id);

                return $page;
            });
    }

    public function test_schedules_index_exposes_branch_timezone(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'timezone' => 'America/Bogota',
        ]);
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($branch): Assert {
                $page->component('App/Schedules/Index')
                    ->where('timezone', 'America/Mexico_City')
                    ->where('branch_timezones.'.$branch->public_id, 'America/Bogota');

                return $page;
            });
    }

    public function test_customer_portal_excludes_inactive_tenants_and_isolates_profiles(): void
    {
        [$tenant] = $this->ownerContext();
        $email = 'portal-'.$this->token().'@example.com';
        $account = User::factory()->create(['email' => $email]);
        $this->addMember($tenant, $account, 'staff');
        Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $account->id,
        ]);

        $inactive = $this->foreignTenant('Integración inactiva '.$this->token());
        $inactive->update(['is_active' => false]);
        $this->addMember($inactive, $account, 'staff');
        Customer::factory()->create([
            'tenant_id' => $inactive->id,
            'user_id' => $account->id,
        ]);

        $other = $this->foreignTenant('Integración ajena portal '.$this->token());

        $this->post('/mi-cuenta/login', ['email' => $email, 'password' => 'password'])
            ->assertRedirect('/mi-cuenta');

        $this->get('/mi-cuenta')
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($tenant): Assert {
                $page->component('Customer/Dashboard')
                    ->has('profiles', 1)
                    ->where('profiles.0.tenant.slug', $tenant->slug);

                return $page;
            });

        $this->get('/mi-cuenta/tiendas/'.$inactive->slug)->assertNotFound();
        $this->get('/mi-cuenta/tiendas/'.$other->slug)->assertNotFound();
        $this->post('/mi-cuenta/logout')->assertRedirect('/mi-cuenta/login');
    }

    private function foreignTenant(string $label): Tenant
    {
        app(TenantContext::class)->clear();

        return $this->createTenant($label);
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Integración operativa '.$this->token());
        $owner = $this->createMember($tenant, 'owner', [
            'email' => 'owner-op-'.$this->token().'@example.com',
        ]);

        return [$tenant, $owner];
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
