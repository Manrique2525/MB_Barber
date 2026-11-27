<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_index_only_lists_branches_from_the_current_tenant(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');

        Branch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Sucursal Propia']);
        Branch::factory()->create(['tenant_id' => $other->id, 'name' => 'Sucursal Ajena']);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/branches')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Branches/Index')
                ->has('branches.data', 1)
                ->where('branches.data.0.name', 'Sucursal Propia')
            );
    }

    public function test_owner_can_create_a_branch(): void
    {
        [$tenant, $user] = $this->ownerContext();

        $response = $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/branches', [
            'name' => 'Centro',
            'address' => 'Av. Principal 100',
            'phone' => '55 1234 5678',
            'timezone' => 'America/Santo_Domingo',
            'is_active' => true,
        ]);

        $response->assertRedirect('/app/'.$tenant->slug.'/branches');
        $this->assertDatabaseHas('branches', [
            'tenant_id' => $tenant->id,
            'name' => 'Centro',
            'timezone' => 'America/Santo_Domingo',
        ]);
    }

    public function test_branch_name_must_be_unique_within_the_tenant(): void
    {
        [$tenant, $user] = $this->ownerContext();

        Branch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Centro']);

        $response = $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/branches', [
            'name' => 'Centro',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame(1, Branch::query()->count());
    }

    public function test_cross_tenant_branches_cannot_be_edited_or_deleted(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $foreign = Branch::factory()->create(['tenant_id' => $other->id]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/branches/'.$foreign->public_id.'/edit')
            ->assertNotFound();

        $this->actingAsTenant($user, $tenant)
            ->delete('/app/'.$tenant->slug.'/branches/'.$foreign->public_id)
            ->assertNotFound();
    }

    public function test_staff_cannot_create_a_branch(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');

        $this->actingAsTenant($staff, $tenant)
            ->post('/app/acme/branches', ['name' => 'No permitido'])
            ->assertForbidden();
    }

    public function test_partial_update_preserves_is_active_when_it_is_not_sent(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sucursal inactiva',
            'timezone' => 'America/New_York',
            'is_active' => false,
        ]);
        $branch->refresh();

        $this->actingAsTenant($user, $tenant)->put(
            '/app/'.$tenant->slug.'/branches/'.$branch->public_id,
            [
                'name' => 'Sucursal inactiva',
                'address' => 'Av. Actualizada 200',
            ],
        )->assertRedirect('/app/'.$tenant->slug.'/branches');

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'address' => 'Av. Actualizada 200',
            'timezone' => 'America/New_York',
            'is_active' => false,
        ]);
    }

    public function test_edit_payload_includes_the_branch_timezone(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'timezone' => 'America/New_York',
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/branches/'.$branch->public_id.'/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Branches/Edit')
                ->where('branch.timezone', 'America/New_York')
            );
    }

    public function test_owner_can_update_and_clear_the_branch_timezone(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'timezone' => 'America/Santo_Domingo',
        ]);

        $this->actingAsTenant($user, $tenant)->put(
            '/app/'.$tenant->slug.'/branches/'.$branch->public_id,
            [
                'name' => $branch->name,
                'timezone' => 'America/New_York',
            ],
        )->assertRedirect('/app/'.$tenant->slug.'/branches');

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'timezone' => 'America/New_York',
        ]);

        $this->actingAsTenant($user, $tenant)->put(
            '/app/'.$tenant->slug.'/branches/'.$branch->public_id,
            [
                'name' => $branch->name,
                'timezone' => '',
            ],
        )->assertRedirect('/app/'.$tenant->slug.'/branches');

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'timezone' => null,
        ]);
    }

    public function test_invalid_branch_timezone_is_rejected(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'timezone' => 'America/Santo_Domingo',
        ]);

        $this->actingAsTenant($user, $tenant)->put(
            '/app/'.$tenant->slug.'/branches/'.$branch->public_id,
            [
                'name' => $branch->name,
                'timezone' => 'Zona/No_Valida',
            ],
        )->assertSessionHasErrors('timezone');

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'timezone' => 'America/Santo_Domingo',
        ]);
    }

    public function test_index_exposes_effective_timezone_for_own_and_inherited_branches(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $tenant->update(['timezone' => 'America/Mexico_City']);

        Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sucursal heredada',
            'timezone' => null,
        ]);
        Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Sucursal propia',
            'timezone' => 'America/Cancun',
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/branches')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('branches.data.0.name', 'Sucursal heredada')
                ->where('branches.data.0.organization.name', 'Acme')
                ->where('branches.data.0.timezone_effective', 'America/Mexico_City')
                ->where('branches.data.0.timezone_origin', 'inherited')
                ->where('branches.data.0.timezone_origin_label', 'Heredada')
                ->where('branches.data.0.timezone_status', 'valid')
                ->where('branches.data.1.name', 'Sucursal propia')
                ->where('branches.data.1.timezone_effective', 'America/Cancun')
                ->where('branches.data.1.timezone_origin', 'own')
                ->where('branches.data.1.timezone_origin_label', 'Propia')
            );
    }

    public function test_edit_exposes_tenant_timezone_and_effective_timezone(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $tenant->update(['timezone' => 'America/Mexico_City']);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'timezone' => null,
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/branches/'.$branch->public_id.'/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('branch.timezone', null)
                ->where('branch.timezone_effective', 'America/Mexico_City')
                ->where('branch.timezone_origin', 'inherited')
                ->where('organization.name', 'Acme')
                ->where('organization.timezone', 'America/Mexico_City')
            );
    }

    public function test_missing_tenant_timezone_is_explicit_without_utc_fallback(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $tenant->update(['timezone' => null]);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'timezone' => null,
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/branches/'.$branch->public_id.'/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('branch.timezone_effective', null)
                ->where('branch.timezone_status', 'unavailable')
                ->where('organization.timezone', null)
            );
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $user = $this->createMember($tenant);

        return [$tenant, $user];
    }
}
