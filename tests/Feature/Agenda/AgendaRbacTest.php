<?php

namespace Tests\Feature\Agenda;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use App\Support\TenantProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaRbacTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_agenda_permissions_are_registered_in_catalog(): void
    {
        $all = PermissionCatalog::all();

        foreach ([
            'appointments.view',
            'appointments.view_own',
            'appointments.view_all_barbers',
            'appointments.create',
            'appointments.update',
            'appointments.cancel',
            'appointments.manage_status',
            'appointments.mark_no_show',
            'barber_schedules.view',
            'barber_schedules.manage',
            'barber_time_offs.view',
            'barber_time_offs.manage',
            'booking_settings.view',
            'booking_settings.manage',
        ] as $slug) {
            $this->assertArrayHasKey($slug, $all);
        }
    }

    public function test_admin_does_not_receive_booking_settings_manage_by_default(): void
    {
        $this->assertNotContains('booking_settings.manage', PermissionCatalog::admin());
        $this->assertContains('booking_settings.manage', PermissionCatalog::owner());
    }

    public function test_staff_and_barber_do_not_receive_global_booking_admin_permissions(): void
    {
        $this->assertNotContains('booking_settings.manage', PermissionCatalog::staff());
        $this->assertNotContains('booking_settings.view', PermissionCatalog::staff());
        $this->assertNotContains('barber_schedules.manage', PermissionCatalog::staff());
        $this->assertNotContains('barber_time_offs.manage', PermissionCatalog::staff());

        $this->assertNotContains('appointments.view_all_barbers', PermissionCatalog::barber());
        $this->assertNotContains('appointments.create', PermissionCatalog::barber());
        $this->assertNotContains('booking_settings.manage', PermissionCatalog::barber());
    }

    public function test_tenant_provisioner_creates_barber_role_with_expected_permissions(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');

        $barberRole = Role::query()->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'barber')
            ->first();

        $this->assertNotNull($barberRole);
        $slugs = $barberRole->permissions()->pluck('slug')->sort()->values()->all();
        $this->assertSame(collect(PermissionCatalog::barber())->sort()->values()->all(), $slugs);
    }

    public function test_sync_agenda_permissions_is_idempotent_and_does_not_create_memberships(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $provisioner = app(TenantProvisioner::class);

        $first = $provisioner->syncAgendaPermissions();
        $second = $provisioner->syncAgendaPermissions();

        $this->assertGreaterThanOrEqual(0, $first['permissions_created']);
        $this->assertSame(0, $second['permissions_created']);
        $this->assertSame(0, $second['roles_created']);
        $this->assertSame(0, $second['roles_updated']);

        $this->assertDatabaseMissing('tenant_memberships', ['tenant_id' => $tenant->id, 'role_id' => Role::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('slug', 'barber')->value('id')]);
    }

    public function test_sync_agenda_permissions_does_not_grant_booking_settings_manage_to_existing_admin(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $admin = Role::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('slug', 'admin')->firstOrFail();
        $manage = Permission::query()->where('slug', 'booking_settings.manage')->firstOrFail();

        $this->assertFalse($admin->permissions()->where('permissions.id', $manage->id)->exists());

        app(TenantProvisioner::class)->syncAgendaPermissions();
        $admin->refresh();

        $this->assertFalse($admin->permissions()->where('permissions.id', $manage->id)->exists());
    }
}
