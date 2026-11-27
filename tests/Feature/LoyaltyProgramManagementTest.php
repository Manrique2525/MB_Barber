<?php

namespace Tests\Feature;

use App\Models\LoyaltyProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LoyaltyProgramManagementTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_owner_can_manage_multiple_programs_with_filters_and_audit(): void
    {
        [$tenant, $owner] = $this->ownerContext();

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'loyalty-programs'), [
                'name' => 'Visitas',
                'code' => 'visitas',
                'description' => 'Programa base',
                'is_active' => true,
            ])
            ->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'))
            ->assertSessionHas('success', 'Programa creado. Las reglas de puntos siguen pendientes de decisión.');

        $program = LoyaltyProgram::query()->where('code', 'VISITAS')->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'loyalty_program.created',
            'module' => 'loyalty_programs',
            'result' => 'success',
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'loyalty-programs'), [
                'name' => 'Cumpleaños',
                'code' => 'CUMPLE',
                'is_active' => false,
            ])
            ->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'));

        $this->assertSame(2, LoyaltyProgram::query()->count());

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'loyalty-programs?q=Visitas&status=active&per_page=15'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyPrograms/Index')
                ->where('programs.total', 1)
                ->where('programs.data.0.code', 'VISITAS')
                ->where('filters.status', 'active')
                ->where('summary.total', 2)
                ->where('summary.active', 1)
                ->where('summary.with_accounts', 0)
            );

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyPrograms/Show')
                ->where('program.public_id', $program->public_id)
                ->where('program.ledger_entries_count', 0)
                ->where('history.0.action', 'loyalty_program.created')
                ->where('can_update', true)
            );

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id.'/edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyPrograms/Edit')
                ->where('program.public_id', $program->public_id)
            );

        $this->actingAsTenant($owner, $tenant)
            ->put($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id), [
                'name' => 'Visitas actualizadas',
                'code' => 'VISITAS',
                'description' => 'Descripción actualizada',
                'is_active' => true,
            ])
            ->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'))
            ->assertSessionHas('success', 'Programa actualizado.');

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'loyalty_program.updated',
            'module' => 'loyalty_programs',
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->patch($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id.'/toggle?q=Visitas&status=active&per_page=15&page=1'))
            ->assertRedirect($this->tenantPath($tenant, 'loyalty-programs?q=Visitas&status=active&per_page=15&page=1'))
            ->assertSessionHas('success', 'Programa desactivado.');

        $this->actingAsTenant($owner, $tenant)
            ->delete($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id))
            ->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'))
            ->assertSessionHas('success', 'Programa eliminado.');

        $this->assertDatabaseCount('loyalty_programs', 1);
    }

    public function test_programs_are_isolated_by_tenant_and_cannot_be_viewed_cross_tenant(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $other = $this->createTenant('Otro tenant', 'otro-tenant-'.uniqid());

        $foreign = LoyaltyProgram::query()->create([
            'tenant_id' => $other->id,
            'name' => 'Programa ajeno',
            'code' => 'AJENO',
            'is_active' => true,
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'loyalty-programs'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('programs.total', 0)
                ->where('summary.total', 0)
            );

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'loyalty-programs/'.$foreign->public_id))
            ->assertNotFound();
    }

    public function test_codes_are_validated_within_tenant_and_staff_cannot_manage_programs(): void
    {
        [$tenant, $owner] = $this->ownerContext();

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'loyalty-programs'), [
                'name' => 'Visitas',
                'code' => 'VISITAS',
            ])
            ->assertRedirect($this->tenantPath($tenant, 'loyalty-programs'));

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'loyalty-programs'), [
                'name' => 'Duplicado',
                'code' => 'visitas',
            ])
            ->assertSessionHasErrors('code');

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'loyalty-programs'), [
                'name' => 'Inválido',
                'code' => 'con espacio',
            ])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, LoyaltyProgram::query()->count());

        $staffTenant = $this->createTenant('Personal', 'personal-'.uniqid());
        $staff = $this->createMember($staffTenant, 'staff');

        $this->actingAsTenant($staff, $staffTenant)
            ->get($this->tenantPath($staffTenant, 'loyalty-programs'))
            ->assertForbidden();

        $this->actingAsTenant($staff, $staffTenant)
            ->post($this->tenantPath($staffTenant, 'loyalty-programs'), [
                'name' => 'Sin permiso',
                'code' => 'SINPERMISO',
            ])
            ->assertForbidden();
    }

    /** @return array{0: mixed, 1: mixed} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme-'.uniqid());
        $owner = $this->createMember($tenant, 'owner');

        return [$tenant, $owner];
    }
}
