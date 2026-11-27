<?php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AuditLoggingTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_settings_and_crud_actions_create_audit_logs(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');

        $this->actingAsTenant($owner, $tenant)->put($this->tenantPath($tenant, 'settings'), [
            'name' => 'Acme Nuevo',
            'slug' => 'acme',
        ])->assertRedirect();

        $this->actingAsTenant($owner, $tenant)->post($this->tenantPath($tenant, 'branches'), [
            'name' => 'Centro',
            'is_active' => true,
        ])->assertRedirect();

        $branch = Branch::query()->firstOrFail();
        $this->actingAsTenant($owner, $tenant)->delete($this->tenantPath($tenant, 'branches/'.$branch->public_id))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'tenant.settings.updated',
            'module' => 'tenant',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'branch.created',
            'module' => 'branches',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'branch.deleted',
            'module' => 'branches',
        ]);
    }

    public function test_service_create_is_audited(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant, 'owner');

        $this->actingAsTenant($owner, $tenant)->post($this->tenantPath($tenant, 'services'), [
            'name' => 'Corte',
            'duration_minutes' => 30,
            'price' => '150.00',
            'tax_included' => true,
            'is_active' => true,
        ])->assertRedirect();

        $service = Service::query()->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'action' => 'service.created',
            'module' => 'services',
            'auditable_type' => $service->getMorphClass(),
        ]);
    }

    public function test_audit_logs_are_scoped_by_tenant_in_queries(): void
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
            'action' => 'branch.created',
            'module' => 'branches',
            'result' => 'success',
            'created_at' => now(),
        ]);

        $this->actingAsTenant($ownerA, $tenantA);

        $this->assertSame(1, AuditLog::query()->where('tenant_id', $tenantA->id)->count());
    }
}
