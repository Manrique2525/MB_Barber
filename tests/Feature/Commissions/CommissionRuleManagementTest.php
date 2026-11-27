<?php

namespace Tests\Feature\Commissions;

use App\Models\Barber;
use App\Models\CommissionRule;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class CommissionRuleManagementTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_owner_can_create_filter_update_toggle_and_delete_rules_with_audit(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $barber = Barber::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Ana',
            'last_name' => 'López',
        ]);
        $service = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Corte clásico',
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'commissions'), [
                'target_type' => 'barber',
                'calculation_type' => 'fixed',
                'barber_id' => $barber->public_id,
                'fixed_amount' => '45.50',
                'is_active' => true,
            ])
            ->assertRedirect($this->tenantPath($tenant, 'commissions'))
            ->assertSessionHas('success', 'Regla de comisión creada.');

        $rule = CommissionRule::query()->where('barber_id', $barber->id)->firstOrFail();

        $this->assertSame(4550, (int) $rule->fixed_amount_minor);
        $this->assertNull($rule->rate_bps);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'commission_rule.created',
            'module' => 'commissions',
            'result' => 'success',
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'commissions?type=barber&status=active&q=Ana'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Commissions/Index')
                ->where('rules.total', 1)
                ->where('rules.data.0.target_label', 'Ana López')
                ->where('rules.data.0.value_display', 'MXN 45.50')
                ->where('filters.type', 'barber')
                ->where('summary.active', 1)
            );

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'commissions/'.$rule->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Commissions/Show')
                ->where('rule.public_id', $rule->public_id)
                ->where('history.0.action', 'commission_rule.created')
                ->where('can_update', true)
            );

        $this->actingAsTenant($owner, $tenant)
            ->put($this->tenantPath($tenant, 'commissions/'.$rule->public_id), [
                'target_type' => 'service',
                'calculation_type' => 'percentage',
                'service_id' => $service->public_id,
                'rate_bps' => 1250,
                'is_active' => true,
            ])
            ->assertRedirect($this->tenantPath($tenant, 'commissions'))
            ->assertSessionHas('success', 'Regla de comisión actualizada.');

        $rule->refresh();

        $this->assertNull($rule->barber_id);
        $this->assertSame($service->id, (int) $rule->service_id);
        $this->assertNull($rule->fixed_amount_minor);
        $this->assertSame(1250, (int) $rule->rate_bps);

        $this->actingAsTenant($owner, $tenant)
            ->patch($this->tenantPath($tenant, 'commissions/'.$rule->public_id.'/toggle?q=Corte&page=1'))
            ->assertRedirect($this->tenantPath($tenant, 'commissions?q=Corte&page=1'))
            ->assertSessionHas('success', 'Regla desactivada.');

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'commission_rule.deactivated',
            'module' => 'commissions',
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->delete($this->tenantPath($tenant, 'commissions/'.$rule->public_id))
            ->assertRedirect($this->tenantPath($tenant, 'commissions'))
            ->assertSessionHas('success', 'Regla de comisión eliminada.');

        $this->assertDatabaseCount('commission_rules', 0);
    }

    public function test_fixed_and_percentage_values_are_validated_without_storing_floats(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'commissions'), [
                'target_type' => 'barber',
                'calculation_type' => 'fixed',
                'barber_id' => $barber->public_id,
                'fixed_amount' => '45.555',
            ])
            ->assertSessionHasErrors('fixed_amount');

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'commissions'), [
                'target_type' => 'barber',
                'calculation_type' => 'percentage',
                'barber_id' => $barber->public_id,
                'rate_bps' => 10001,
            ])
            ->assertSessionHasErrors('rate_bps');

        $this->assertDatabaseCount('commission_rules', 0);
    }

    public function test_cross_tenant_targets_cannot_be_used(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $foreignBarber = Barber::factory()->create(['tenant_id' => $other->id]);

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'commissions'), [
                'target_type' => 'barber',
                'calculation_type' => 'percentage',
                'barber_id' => $foreignBarber->public_id,
                'rate_bps' => 1500,
            ])
            ->assertSessionHasErrors('barber_id');

        $this->assertDatabaseCount('commission_rules', 0);
    }

    public function test_staff_cannot_manage_commission_rules(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAsTenant($staff, $tenant)
            ->get($this->tenantPath($tenant, 'commissions'))
            ->assertForbidden();

        $this->actingAsTenant($staff, $tenant)
            ->post($this->tenantPath($tenant, 'commissions'), [
                'target_type' => 'barber',
                'calculation_type' => 'fixed',
                'barber_id' => $barber->public_id,
                'fixed_amount' => '10.00',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('commission_rules', 0);
    }

    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme-'.uniqid());
        $owner = $this->createMember($tenant, 'owner');

        return [$tenant, $owner];
    }
}
