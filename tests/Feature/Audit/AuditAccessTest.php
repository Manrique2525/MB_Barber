<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AuditAccessTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_user_with_audit_view_can_consult_audit_logs_with_filters_and_pagination(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');

        AuditLog::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'action' => 'barber.created',
            'module' => 'barbers',
            'result' => 'success',
            'created_at' => now(),
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'audit?module=barbers&result=success'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Audit/Index')
                ->where('available', true)
                ->has('logs.data', 1)
                ->where('filters.module', 'barbers')
                ->where('filters.result', 'success')
            );
    }

    public function test_user_without_audit_view_cannot_consult_audit_logs(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');

        $this->actingAsTenant($staff, $tenant)
            ->get($this->tenantPath($tenant, 'audit'))
            ->assertForbidden();
    }

    public function test_audit_consultation_is_isolated_between_tenants(): void
    {
        $tenantA = $this->createTenant('Tenant A', 'tenant-a');
        $tenantB = $this->createTenant('Tenant B', 'tenant-b');
        $ownerA = $this->createMember($tenantA, 'owner');

        AuditLog::query()->create([
            'tenant_id' => $tenantA->id,
            'action' => 'branch.created',
            'module' => 'branches',
            'result' => 'success',
            'created_at' => now(),
        ]);
        AuditLog::query()->create([
            'tenant_id' => $tenantB->id,
            'action' => 'service.created',
            'module' => 'services',
            'result' => 'success',
            'created_at' => now(),
        ]);

        $this->actingAsTenant($ownerA, $tenantA)
            ->get($this->tenantPath($tenantA, 'audit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Audit/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.module', 'branches')
            );
    }

    public function test_audit_index_validates_date_range_filter(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');

        $this->actingAsTenant($owner, $tenant)
            ->from($this->tenantPath($tenant, 'audit'))
            ->get($this->tenantPath($tenant, 'audit?date_from=2026-11-30&date_to=2026-11-01'))
            ->assertRedirect($this->tenantPath($tenant, 'audit'))
            ->assertSessionHasErrors('date_to');
    }
}
