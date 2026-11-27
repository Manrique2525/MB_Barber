<?php

namespace Tests\Feature\Barbers;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class BarberManagementTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_owner_can_create_read_update_toggle_and_delete_barber(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');
        $memberUser = $this->createMember($tenant, 'staff', ['email' => 'staff@example.com']);

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'barbers'), [
                'first_name' => 'Juan',
                'last_name' => 'Pérez',
                'email' => 'juan@example.com',
                'phone' => '5512345678',
                'user_id' => $memberUser->id,
                'is_active' => true,
            ])
            ->assertRedirect($this->tenantPath($tenant, 'barbers'));

        $barber = Barber::query()->firstOrFail();
        $this->assertSame($tenant->id, $barber->tenant_id);
        $this->assertSame($memberUser->id, $barber->user_id);
        $this->assertTrue($barber->is_active);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'barbers'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Barbers/Index')
                ->where('available', true)
                ->has('barbers.data', 1)
            );

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'barbers/'.$barber->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Barbers/Show')
                ->where('barber.public_id', $barber->public_id)
            );

        $this->actingAsTenant($owner, $tenant)
            ->put($this->tenantPath($tenant, 'barbers/'.$barber->public_id), [
                'first_name' => 'Juan Carlos',
                'last_name' => 'Pérez',
                'email' => 'juan@example.com',
                'phone' => '5512345678',
                'user_id' => $memberUser->id,
                'is_active' => true,
            ])
            ->assertRedirect($this->tenantPath($tenant, 'barbers'));

        $this->assertSame('Juan Carlos', $barber->fresh()->first_name);

        $this->actingAsTenant($owner, $tenant)
            ->patch($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/toggle'))
            ->assertRedirect($this->tenantPath($tenant, 'barbers'));

        $this->assertFalse($barber->fresh()->is_active);

        $this->actingAsTenant($owner, $tenant)
            ->delete($this->tenantPath($tenant, 'barbers/'.$barber->public_id))
            ->assertRedirect($this->tenantPath($tenant, 'barbers'));

        $this->assertDatabaseMissing('barbers', ['id' => $barber->id]);
    }

    public function test_barber_actions_are_audited_including_activation_and_deactivation(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');

        $this->actingAsTenant($owner, $tenant)->post($this->tenantPath($tenant, 'barbers'), [
            'first_name' => 'Ana',
            'last_name' => 'López',
            'is_active' => true,
        ])->assertRedirect();

        $barber = Barber::query()->firstOrFail();

        $this->actingAsTenant($owner, $tenant)->patch($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/toggle'))
            ->assertRedirect();
        $this->actingAsTenant($owner, $tenant)->patch($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/toggle'))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $tenant->id, 'action' => 'barber.created', 'module' => 'barbers']);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $tenant->id, 'action' => 'barber.deactivated', 'module' => 'barbers']);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $tenant->id, 'action' => 'barber.activated', 'module' => 'barbers']);
    }

    public function test_cannot_associate_user_from_another_tenant_or_duplicate_association(): void
    {
        $tenantA = $this->createTenant('Tenant A', 'tenant-a');
        $tenantB = $this->createTenant('Tenant B', 'tenant-b');
        $ownerA = $this->createMember($tenantA, 'owner');
        $userB = $this->createMember($tenantB, 'staff');
        $userA = $this->createMember($tenantA, 'staff', ['email' => 'a@example.com']);

        $this->actingAsTenant($ownerA, $tenantA)
            ->post($this->tenantPath($tenantA, 'barbers'), [
                'first_name' => 'Otro',
                'last_name' => 'Tenant',
                'user_id' => $userB->id,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('user_id');

        $this->actingAsTenant($ownerA, $tenantA)->post($this->tenantPath($tenantA, 'barbers'), [
            'first_name' => 'Primero',
            'last_name' => 'Barbero',
            'user_id' => $userA->id,
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAsTenant($ownerA, $tenantA)
            ->post($this->tenantPath($tenantA, 'barbers'), [
                'first_name' => 'Segundo',
                'last_name' => 'Barbero',
                'user_id' => $userA->id,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('user_id');
    }

    public function test_deactivating_barber_profile_does_not_disable_global_user_account(): void
    {
        $tenantA = $this->createTenant('Tenant A', 'tenant-a');
        $tenantB = $this->createTenant('Tenant B', 'tenant-b');
        $ownerA = $this->createMember($tenantA, 'owner');
        $ownerB = $this->createMember($tenantB, 'owner');
        $user = $this->createMember($tenantA, 'staff', ['email' => 'multi@example.com']);
        $this->addMember($tenantB, $user, 'staff');

        $this->actingAsTenant($ownerA, $tenantA)->post($this->tenantPath($tenantA, 'barbers'), [
            'first_name' => 'Multi',
            'last_name' => 'Tenant',
            'user_id' => $user->id,
            'is_active' => true,
        ])->assertRedirect();
        $barberA = Barber::query()->where('tenant_id', $tenantA->id)->firstOrFail();

        $this->actingAsTenant($ownerB, $tenantB)->post($this->tenantPath($tenantB, 'barbers'), [
            'first_name' => 'Multi',
            'last_name' => 'Tenant',
            'user_id' => $user->id,
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAsTenant($ownerA, $tenantA)
            ->patch($this->tenantPath($tenantA, 'barbers/'.$barberA->public_id.'/toggle'))
            ->assertRedirect();

        $this->assertFalse($barberA->fresh()->is_active);
        $this->assertTrue(User::query()->findOrFail($user->id)->exists);
        $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $tenantB->id, 'user_id' => $user->id, 'is_active' => true]);
        $this->assertDatabaseHas('tenant_memberships', ['tenant_id' => $tenantA->id, 'user_id' => $user->id, 'is_active' => true]);
    }
}
