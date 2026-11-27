<?php

namespace Tests\Feature\Agenda;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Agenda\AppointmentAvailabilityService;
use App\Services\Agenda\BookingSettingsResolver;
use App\Services\Agenda\BookingSettingsService;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaStage32Test extends TestCase
{
    use RefreshDatabase;

    private function provisionTenantRoles(Tenant $tenant): void
    {
        $defs = [
            'owner' => ['name' => 'Owner', 'permissions' => PermissionCatalog::owner()],
            'admin' => ['name' => 'Admin', 'permissions' => PermissionCatalog::admin()],
            'staff' => ['name' => 'Staff', 'permissions' => PermissionCatalog::staff()],
            'barber' => ['name' => 'Barbero', 'permissions' => PermissionCatalog::barber()],
        ];
        foreach ($defs as $slug => $definition) {
            $role = Role::query()->withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $slug],
                ['name' => $definition['name'], 'description' => null, 'is_system' => true]
            );
            $permissionIds = Permission::query()->whereIn('slug', $definition['permissions'])->pluck('id');
            $role->permissions()->sync($permissionIds);
        }
    }

    private function provisionTenant(string $slug = 'alfa'): array
    {
        $tenant = Tenant::factory()->create(['slug' => $slug, 'timezone' => 'America/Santo_Domingo']);
        $this->provisionTenantRoles($tenant);
        app(TenantContext::class)->setTenant($tenant);
        $branch = Branch::factory()->for($tenant)->create(['timezone' => 'America/Santo_Domingo']);
        $owner = User::factory()->create();
        TenantMembership::query()->withoutGlobalScope('tenant')->create(['tenant_id' => $tenant->id, 'user_id' => $owner->id, 'role_id' => Role::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('slug', 'owner')->value('id'), 'is_active' => true]);
        $barberRole = Role::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('slug', 'barber')->first();
        $barberUser = User::factory()->create();
        TenantMembership::query()->withoutGlobalScope('tenant')->create(['tenant_id' => $tenant->id, 'user_id' => $barberUser->id, 'role_id' => $barberRole->id, 'is_active' => true]);
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $barberUser->id, 'is_active' => true]);
        $service = Service::factory()->for($tenant)->create(['duration_minutes' => 30, 'buffer_before_minutes' => 5, 'buffer_after_minutes' => 10, 'is_active' => true]);

        return compact('tenant', 'branch', 'owner', 'barberUser', 'barber', 'service');
    }

    public function test_booking_settings_resolves_branch_override_and_defaults(): void
    {
        ['tenant' => $tenant, 'branch' => $branch] = $this->provisionTenant();
        $resolver = app(BookingSettingsResolver::class);
        $resolver = new BookingSettingsResolver;
        $defaults = $resolver->resolve($tenant, $branch);
        $this->assertSame(15, $defaults['slot_interval_minutes']);
        BookingSetting::query()->create(['tenant_id' => $tenant->id, 'branch_id' => null, 'slot_interval_minutes' => 20, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true]);
        BookingSetting::query()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'slot_interval_minutes' => 30, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true]);
        $resolver = new BookingSettingsResolver;
        $resolved = $resolver->resolve($tenant, $branch);
        $this->assertSame(30, $resolved['slot_interval_minutes']);
    }

    public function test_timezone_resolver_rejects_nonexistent_dst_time(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $this->expectException(\InvalidArgumentException::class);
        $resolver->toUtc('2026-03-08 02:30:00', 'America/New_York');
    }

    public function test_timezone_resolver_requires_explicit_ambiguous_dst_selection(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $this->expectException(\InvalidArgumentException::class);
        $resolver->toUtc('2026-11-01 01:30:00', 'America/New_York');
    }

    public function test_timezone_resolver_accepts_explicit_ambiguous_dst_selection(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $dst = $resolver->toUtc('2026-11-01 01:30:00', 'America/New_York', true, true);
        $standard = $resolver->toUtc('2026-11-01 01:30:00', 'America/New_York', true, false);
        $this->assertSame('2026-11-01T05:30:00+00:00', $dst->toIso8601String());
        $this->assertSame('2026-11-01T06:30:00+00:00', $standard->toIso8601String());
    }

    public function test_availability_excludes_time_off_and_appointments_and_uses_buffers(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->provisionTenant();
        BarberSchedule::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id, 'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true, 'created_by_user_id' => null]);
        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        Appointment::query()->withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'barber_id' => $barber->id, 'customer_id' => null, 'public_id' => 'apt_test_block', 'status' => Appointment::STATUS_CONFIRMED, 'source' => Appointment::SOURCE_PANEL_ADMIN, 'local_timezone' => 'America/Santo_Domingo',
            'start_at_utc' => '2026-11-23 14:00:00', 'end_at_utc' => '2026-11-23 14:30:00',
            'occupied_start_at_utc' => '2026-11-23 13:55:00', 'occupied_end_at_utc' => '2026-11-23 14:40:00',
            'total_duration_minutes' => 30, 'total_buffer_before_minutes' => 5, 'total_buffer_after_minutes' => 10,
            'total_price_minor' => 1000, 'currency_code' => 'DOP',
        ]);
        BarberTimeOff::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id, 'type' => 'block', 'start_at_utc' => '2026-11-23T15:00:00Z', 'end_at_utc' => '2026-11-23T15:30:00Z', 'local_timezone' => 'America/Santo_Domingo', 'reason' => 'Bloqueo']);
        BookingSetting::query()->create(['tenant_id' => $tenant->id, 'branch_id' => null, 'slot_interval_minutes' => 30, 'min_booking_notice_minutes' => 0, 'max_booking_horizon_days' => 60, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true]);

        $result = app(AppointmentAvailabilityService::class)->availabilityForBranch($branch, '2026-11-23', [$service->id], $barber);
        $slots = collect($result['barbers'][0]['slots'])->pluck('start_at_utc')->all();
        $this->assertNotContains('2026-11-23T13:00:00+00:00', $slots); // buffer antes fuera de ventana
        $this->assertNotContains('2026-11-23T14:00:00+00:00', $slots);
        $this->assertNotContains('2026-11-23T14:30:00+00:00', $slots);
        $this->assertNotContains('2026-11-23T15:00:00+00:00', $slots);
        $this->assertNotContains('2026-11-23T15:30:00+00:00', $slots); // buffer despuÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â©s excede ventana
        CarbonImmutable::setTestNow();
    }

    public function test_availability_enforces_horizon_and_min_notice(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->provisionTenant();
        BarberSchedule::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id, 'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00', 'crosses_midnight' => false, 'is_active' => true, 'created_by_user_id' => null]);
        BookingSetting::query()->create(['tenant_id' => $tenant->id, 'branch_id' => null, 'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 1, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true]);
        CarbonImmutable::setTestNow('2026-11-23T12:30:00Z');
        $result = app(AppointmentAvailabilityService::class)->availabilityForBranch($branch, '2026-11-23', [$service->id], $barber);
        $slots = collect($result['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertNotContains('09:00', $slots);
        $result2 = app(AppointmentAvailabilityService::class)->availabilityForBranch($branch, '2026-11-30', [$service->id], $barber);
        $this->assertSame([], $result2['barbers'][0]['slots']);
        CarbonImmutable::setTestNow();
    }

    public function test_booking_settings_resolver_is_scoped_and_does_not_mix_tenants_or_branches(): void
    {
        $ctx = app(TenantContext::class);
        $a = $this->provisionTenant('alfa');
        $ctx->setTenant($a['tenant']);
        $a2 = Branch::factory()->for($a['tenant'])->create(['timezone' => 'America/Santo_Domingo']);
        BookingSetting::query()->withoutGlobalScope('tenant')->create(['tenant_id' => $a['tenant']->id, 'branch_id' => null, 'slot_interval_minutes' => 20, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true]);
        BookingSetting::query()->withoutGlobalScope('tenant')->create(['tenant_id' => $a['tenant']->id, 'branch_id' => $a2->id, 'slot_interval_minutes' => 30, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true]);

        $ctx->clear();
        $b = $this->provisionTenant('beta');
        $ctx->setTenant($b['tenant']);
        BookingSetting::query()->withoutGlobalScope('tenant')->create(['tenant_id' => $b['tenant']->id, 'branch_id' => null, 'slot_interval_minutes' => 10, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true]);

        $resolver = app(BookingSettingsResolver::class);
        $ctx->setTenant($a['tenant']);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
        $this->assertSame(30, $resolver->resolve($a['tenant'], $a2)['slot_interval_minutes']);
        $ctx->setTenant($b['tenant']);
        $this->assertSame(10, $resolver->resolve($b['tenant'], $b['branch'])['slot_interval_minutes']);
        $ctx->setTenant($a['tenant']);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
    }

    public function test_booking_settings_resolver_cache_is_invalidated_after_mutation(): void
    {
        $a = $this->provisionTenant('alfa');
        $resolver = app(BookingSettingsResolver::class);
        $this->assertSame(15, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);

        app(TenantContext::class)->setTenant($a['tenant']);
        app(BookingSettingsService::class)->saveGlobal([
            'slot_interval_minutes' => 20, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60,
            'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false,
            'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true,
        ]);

        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
    }
}
