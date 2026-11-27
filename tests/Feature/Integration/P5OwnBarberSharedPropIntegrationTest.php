<?php

namespace Tests\Feature\Integration;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Barber;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class P5OwnBarberSharedPropIntegrationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->clear();
    }

    public function test_guest_page_shares_null_own_barber(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(function (Assert $page): Assert {
                $page->component('Welcome')->where('own_barber', null);

                return $page;
            });
    }

    public function test_authenticated_user_without_barber_profile_shares_null_own_barber(): void
    {
        $tenant = $this->createTenant('Integración shared sin perfil '.$this->token());
        $owner = $this->createMember($tenant, 'owner', [
            'email' => 'shared-sin-perfil-'.$this->token().'@example.com',
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'availability'))
            ->assertOk()
            ->assertInertia(function (Assert $page): Assert {
                $page->where('own_barber', null);

                return $page;
            });
    }

    public function test_active_own_barber_is_shared_with_minimal_whitelist(): void
    {
        $tenant = $this->createTenant('Integración shared propio '.$this->token());
        $user = $this->createMember($tenant, 'barber', [
            'email' => 'shared-activo-'.$this->token().'@example.com',
        ]);
        $barber = $this->barber($tenant, $user, true, [
            'email' => 'perfil-'.$this->token().'@example.com',
            'phone' => '+57000000000',
            'avatar_path' => 'avatars/'.$this->token().'.png',
        ]);
        $other = $this->barber($tenant, null);

        $this->actingAsTenant($user, $tenant)
            ->get($this->tenantPath($tenant, 'availability'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($barber): Assert {
                $page->where('own_barber.available', true)
                    ->where('own_barber.public_id', $barber->public_id)
                    ->where('own_barber.display_name', $barber->full_name)
                    ->missing('own_barber.user_id')
                    ->missing('own_barber.tenant_id')
                    ->missing('own_barber.id')
                    ->missing('own_barber.email')
                    ->missing('own_barber.phone')
                    ->missing('own_barber.avatar_path')
                    ->missing('own_barber.permissions')
                    ->missing('own_barber.barbers')
                    ->missing('own_barber.branch_name');

                return $page;
            });

        $prop = $this->ownBarberProp();
        $this->assertIsArray($prop);

        $keys = array_keys($prop);
        sort($keys);

        $this->assertSame(['available', 'display_name', 'public_id'], $keys);
        $this->assertSame($barber->public_id, $prop['public_id']);
        $this->assertStringNotContainsString((string) $barber->email, (string) json_encode($prop));
        $this->assertStringNotContainsString((string) $barber->phone, (string) json_encode($prop));
        $this->assertStringNotContainsString($other->public_id, (string) json_encode($prop));
    }

    public function test_inactive_barber_profile_shares_null_own_barber(): void
    {
        $tenant = $this->createTenant('Integración shared perfil inactivo '.$this->token());
        $owner = $this->createMember($tenant, 'owner', [
            'email' => 'shared-inactivo-'.$this->token().'@example.com',
        ]);
        $this->barber($tenant, $owner, false);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'availability'))
            ->assertOk()
            ->assertInertia(function (Assert $page): Assert {
                $page->where('own_barber', null);

                return $page;
            });
    }

    public function test_inactive_membership_shares_null_own_barber(): void
    {
        $tenant = $this->createTenant('Integración shared membresía inactiva '.$this->token());
        $user = User::factory()->create([
            'email' => 'shared-membresia-'.$this->token().'@example.com',
        ]);
        $membership = $this->addMember($tenant, $user, 'barber');
        $this->barber($tenant, $user);
        $inactive = $this->deactivateMembership($membership);

        $this->actingAs($user);
        $this->bindContext($user, $tenant, $inactive);

        $this->assertNull($this->ownBarberProp());
    }

    public function test_tenant_switch_uses_the_profile_of_the_current_tenant_only(): void
    {
        $first = $this->createTenant('Integración shared tenant A '.$this->token());
        $second = $this->createTenant('Integración shared tenant B '.$this->token());
        $user = User::factory()->create([
            'email' => 'shared-multi-tenant-'.$this->token().'@example.com',
        ]);
        $this->addMember($first, $user, 'barber');
        $this->addMember($second, $user, 'barber');
        $firstBarber = $this->barber($first, $user);
        $secondBarber = $this->barber($second, $user);

        $this->actingAsTenant($user, $first)
            ->get($this->tenantPath($first, 'availability'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($firstBarber): Assert {
                $page->where('own_barber.public_id', $firstBarber->public_id);

                return $page;
            });

        $this->actingAsTenant($user, $second)
            ->get($this->tenantPath($second, 'availability'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($secondBarber): Assert {
                $page->where('own_barber.public_id', $secondBarber->public_id);

                return $page;
            });

        $prop = $this->ownBarberProp();
        $this->assertIsArray($prop);
        $this->assertSame($secondBarber->public_id, $prop['public_id']);
        $this->assertNotSame($firstBarber->public_id, $prop['public_id']);
    }

    public function test_other_tenant_never_exposes_another_barber_profile(): void
    {
        $tenant = $this->createTenant('Integración shared propio '.$this->token());
        $user = $this->createMember($tenant, 'barber', [
            'email' => 'shared-aislamiento-'.$this->token().'@example.com',
        ]);
        $this->barber($tenant, $user);
        $foreign = $this->createTenant('Integración shared ajeno '.$this->token());
        $this->barber($foreign, null);

        $this->actingAsTenant($user, $tenant)
            ->get($this->tenantPath($foreign, 'availability'))
            ->assertForbidden();
    }

    /** @param array<string, mixed> $attributes */
    private function barber(Tenant $tenant, ?User $user, bool $active = true, array $attributes = []): Barber
    {
        return Barber::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'user_id' => $user?->id,
            'is_active' => $active,
        ], $attributes));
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

    private function bindContext(User $user, Tenant $tenant, ?TenantMembership $membership): void
    {
        $context = app(TenantContext::class);
        $context->clear();
        $context->setTenant($tenant);
        $context->setUser($user);
        $context->setMembership($membership);
        $context->setPermissions(['appointments.view_own']);
    }

    private function ownBarberProp(): mixed
    {
        $shared = (new HandleInertiaRequests)->share(request());

        return ($shared['own_barber'])();
    }

    private function token(): string
    {
        return Str::lower(Str::random(12));
    }
}
