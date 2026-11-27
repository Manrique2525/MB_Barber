<?php

namespace Tests\Feature\Barbers;

use App\Models\Barber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class BarberAuthorizationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_staff_without_barbers_permissions_cannot_access_barbers_routes(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');

        $this->actingAsTenant($staff, $tenant)
            ->get($this->tenantPath($tenant, 'barbers'))
            ->assertForbidden();
        $this->actingAsTenant($staff, $tenant)
            ->get($this->tenantPath($tenant, 'barbers/create'))
            ->assertForbidden();
        $this->actingAsTenant($staff, $tenant)
            ->post($this->tenantPath($tenant, 'barbers'), [
                'first_name' => 'X',
                'last_name' => 'Y',
            ])
            ->assertForbidden();
    }

    public function test_cannot_read_or_mutate_barber_from_another_tenant_by_public_id(): void
    {
        $tenantA = $this->createTenant('Tenant A', 'tenant-a');
        $tenantB = $this->createTenant('Tenant B', 'tenant-b');
        $ownerA = $this->createMember($tenantA, 'owner');
        $ownerB = $this->createMember($tenantB, 'owner');

        $this->actingAsTenant($ownerB, $tenantB)->post($this->tenantPath($tenantB, 'barbers'), [
            'first_name' => 'Solo',
            'last_name' => 'B',
            'is_active' => true,
        ])->assertRedirect();
        $barberB = Barber::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenantB->id)->firstOrFail();

        $this->actingAsTenant($ownerA, $tenantA)
            ->get($this->tenantPath($tenantA, 'barbers/'.$barberB->public_id))
            ->assertNotFound();
        $this->actingAsTenant($ownerA, $tenantA)
            ->get($this->tenantPath($tenantA, 'barbers/'.$barberB->public_id.'/edit'))
            ->assertNotFound();
        $this->actingAsTenant($ownerA, $tenantA)
            ->put($this->tenantPath($tenantA, 'barbers/'.$barberB->public_id), [
                'first_name' => 'Hack',
                'last_name' => 'Ed',
            ])
            ->assertNotFound();
        $this->actingAsTenant($ownerA, $tenantA)
            ->patch($this->tenantPath($tenantA, 'barbers/'.$barberB->public_id.'/toggle'))
            ->assertNotFound();
        $this->actingAsTenant($ownerA, $tenantA)
            ->delete($this->tenantPath($tenantA, 'barbers/'.$barberB->public_id))
            ->assertNotFound();

        $this->assertDatabaseHas('barbers', ['id' => $barberB->id, 'first_name' => 'Solo']);
    }
}
