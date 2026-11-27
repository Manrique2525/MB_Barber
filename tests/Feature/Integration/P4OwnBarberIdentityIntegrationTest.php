<?php

namespace Tests\Feature\Integration;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class P4OwnBarberIdentityIntegrationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->clear();
    }

    public function test_own_barber_requires_authentication_and_authenticated_user_to_match_context(): void
    {
        [$tenant, $user, $membership] = $this->barberContextFixture();
        $barber = $this->barber($tenant, $user);

        $this->actingAs($user);
        $this->bindContext($user, $tenant, $membership);

        $this->assertSame($barber->id, app(TenantContext::class)->ownBarber()?->id);

        Auth::guard('web')->logout();

        $this->assertNull(app(TenantContext::class)->ownBarber());

        $other = User::factory()->create(['email' => 'otro-'.$this->token().'@example.com']);
        $this->actingAs($other);

        $this->assertNull(app(TenantContext::class)->ownBarber());
    }

    public function test_own_barber_requires_active_membership_in_current_tenant(): void
    {
        $tenant = $this->createTenant('Integración identidad sin membresía '.$this->token());
        $outsider = User::factory()->create(['email' => 'sin-membresia-'.$this->token().'@example.com']);

        $this->actingAs($outsider);
        $this->bindContext($outsider, $tenant, null);

        $this->assertNull(app(TenantContext::class)->ownBarber());

        app(TenantContext::class)->clear();

        [$activeTenant, $member, $membership] = $this->barberContextFixture();
        $this->barber($activeTenant, $member);
        $inactive = $this->deactivateMembership($membership);

        $this->actingAs($member);
        $this->bindContext($member, $activeTenant, $inactive);

        $this->assertNull(app(TenantContext::class)->ownBarber());
    }

    public function test_own_barber_requires_linked_and_active_profile(): void
    {
        [$tenant, $user, $membership] = $this->barberContextFixture();

        $this->actingAs($user);
        $this->bindContext($user, $tenant, $membership);

        $this->assertNull(app(TenantContext::class)->ownBarber());

        app(TenantContext::class)->clear();

        [$activeTenant, $activeUser, $activeMembership] = $this->barberContextFixture();
        $inactiveBarber = $this->barber($activeTenant, $activeUser, false);

        $this->actingAs($activeUser);
        $this->bindContext($activeUser, $activeTenant, $activeMembership);

        $this->assertNull(app(TenantContext::class)->ownBarber());
        $this->assertFalse($inactiveBarber->is_active);
    }

    public function test_own_barber_is_scoped_to_current_tenant_and_user(): void
    {
        $tenant = $this->createTenant('Integración identidad tenant A '.$this->token());
        $foreign = $this->createTenant('Integración identidad tenant B '.$this->token());
        $user = User::factory()->create(['email' => 'multi-tenant-'.$this->token().'@example.com']);
        $membership = $this->addMember($tenant, $user, 'barber');
        $this->addMember($foreign, $user, 'barber');
        $foreignBarber = $this->barber($foreign, $user);

        $this->actingAs($user);
        $this->bindContext($user, $tenant, $membership);

        $this->assertNull(app(TenantContext::class)->ownBarber());
        $this->assertNotSame($tenant->id, $foreignBarber->tenant_id);
    }

    public function test_own_barber_switches_profile_per_current_tenant(): void
    {
        $first = $this->createTenant('Integración identidad principal '.$this->token());
        $second = $this->createTenant('Integración identidad secundaria '.$this->token());
        $user = User::factory()->create(['email' => 'perfiles-'.$this->token().'@example.com']);
        $firstMembership = $this->addMember($first, $user, 'barber');
        $secondMembership = $this->addMember($second, $user, 'barber');
        $firstBarber = $this->barber($first, $user);
        $secondBarber = $this->barber($second, $user);

        $this->actingAs($user);

        $this->bindContext($user, $first, $firstMembership);

        $this->assertSame($firstBarber->id, app(TenantContext::class)->ownBarber()?->id);

        $this->bindContext($user, $second, $secondMembership);

        $this->assertSame($secondBarber->id, app(TenantContext::class)->ownBarber()?->id);
    }

    public function test_client_provided_barber_identifier_cannot_bypass_own_scope(): void
    {
        $tenant = $this->createTenant('Integración identidad HTTP '.$this->token());
        $user = User::factory()->create(['email' => 'http-barbero-'.$this->token().'@example.com']);
        $this->addMember($tenant, $user, 'barber');
        $own = $this->barber($tenant, $user);
        $other = $this->barber($tenant, null);
        $foreign = $this->createTenant('Integración identidad HTTP ajena '.$this->token());
        $foreignBarber = $this->barber($foreign, null);
        $branch = Branch::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);
        $service = Service::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);

        $this->actingAsTenant($user, $tenant)
            ->get($this->tenantPath($tenant, 'availability'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($own): Assert {
                $page->component('App/Availability/Index')
                    ->where('limitsToOwnBarber', true)
                    ->has('barbers', 1)
                    ->where('barbers.0.public_id', $own->public_id);

                return $page;
            });

        foreach ([$other->public_id, $foreignBarber->public_id] as $requested) {
            $this->getJson($this->tenantPath($tenant, 'availability/slots?'.http_build_query([
                'branch_public_id' => $branch->public_id,
                'barber_public_id' => $requested,
                'date' => now()->addDay()->toDateString(),
                'service_ids' => [$service->id],
            ])))->assertForbidden();
        }
    }

    /** @return array{0: Tenant, 1: User, 2: TenantMembership} */
    private function barberContextFixture(): array
    {
        $tenant = $this->createTenant('Integración identidad '.$this->token());
        $user = User::factory()->create(['email' => 'barbero-'.$this->token().'@example.com']);
        $membership = $this->addMember($tenant, $user, 'barber');

        return [$tenant, $user, $membership];
    }

    private function barber(Tenant $tenant, ?User $user, bool $active = true): Barber
    {
        return Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user?->id,
            'is_active' => $active,
        ]);
    }

    private function deactivateMembership(TenantMembership $membership): TenantMembership
    {
        TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->whereKey($membership->id)
            ->update(['is_active' => false]);

        return TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->whereKey($membership->id)
            ->firstOrFail();
    }

    /** @param list<string> $permissions */
    private function bindContext(
        User $user,
        Tenant $tenant,
        ?TenantMembership $membership,
        array $permissions = ['appointments.view_own'],
    ): void {
        $context = app(TenantContext::class);
        $context->clear();
        $context->setTenant($tenant);
        $context->setUser($user);
        $context->setMembership($membership);
        $context->setPermissions($permissions);
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
