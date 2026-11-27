<?php

namespace Tests\Feature\Agenda;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Agenda\AppointmentAvailabilityService;
use App\Services\Agenda\BookingSettingsResolver;
use App\Services\Agenda\BookingSettingsService;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32BlockFCacheConfigurationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function withTenant(Tenant $tenant, callable $cb): mixed
    {
        $prev = app(TenantContext::class)->tenant();
        app(TenantContext::class)->setTenant($tenant);
        try {
            return $cb();
        } finally {
            $prev ? app(TenantContext::class)->setTenant($prev) : app(TenantContext::class)->clear();
        }
    }

    private function setupFixture(string $slug = 'alfa', string $tz = 'America/Santo_Domingo'): array
    {
        $tenant = $this->createTenant('Tenant '.ucfirst($slug), $slug);
        $tenant->timezone = $tz;
        $tenant->save();
        $owner = $this->createMember($tenant, 'owner');
        $data = $this->withTenant($tenant, function () use ($tenant, $tz) {
            $branch = Branch::factory()->for($tenant)->create(['timezone' => $tz, 'is_active' => true]);
            $branch2 = Branch::factory()->for($tenant)->create(['timezone' => $tz, 'is_active' => true]);

            return compact('branch', 'branch2');
        });

        return array_merge(compact('tenant', 'owner'), $data);
    }

    private function saveGlobal(Tenant $tenant, array $data): BookingSetting
    {
        return $this->withTenant($tenant, fn () => app(BookingSettingsService::class)->saveGlobal(array_merge([
            'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60,
            'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false,
            'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true,
        ], $data)));
    }

    private function saveBranch(Tenant $tenant, Branch $branch, array $data): BookingSetting
    {
        return $this->withTenant($tenant, fn () => app(BookingSettingsService::class)->saveForBranch($branch, array_merge([
            'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60,
            'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false,
            'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true,
        ], $data)));
    }

    public function test_resolver_is_scoped_in_container_and_forget_refreshes_value(): void
    {
        $a = $this->setupFixture('alfa');
        $r1 = app(BookingSettingsResolver::class);
        $r2 = app(BookingSettingsResolver::class);
        $this->assertSame($r1, $r2);

        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 20]);
        $resolved = $r1->resolve($a['tenant'], $a['branch']);
        $this->assertSame(20, $resolved['slot_interval_minutes']);
    }

    public function test_tenant_isolation_no_cross_tenant_cache_leak(): void
    {
        $a = $this->setupFixture('alfa');
        $b = $this->setupFixture('beta');
        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 20]);
        $this->saveGlobal($b['tenant'], ['slot_interval_minutes' => 30]);

        $resolver = app(BookingSettingsResolver::class);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
        $this->assertSame(30, $resolver->resolve($b['tenant'], $b['branch'])['slot_interval_minutes']);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
    }

    public function test_branch_override_precedence_and_inheritance(): void
    {
        $a = $this->setupFixture('alfa');
        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 20, 'min_booking_notice_minutes' => 60]);
        $this->saveBranch($a['tenant'], $a['branch'], ['slot_interval_minutes' => 10, 'min_booking_notice_minutes' => 60]);

        $resolver = app(BookingSettingsResolver::class);
        $branchResolved = $resolver->resolve($a['tenant'], $a['branch']);
        $branch2Resolved = $resolver->resolve($a['tenant'], $a['branch2']);
        $this->assertSame(10, $branchResolved['slot_interval_minutes']);
        $this->assertSame('branch', $branchResolved['source']);
        $this->assertSame(20, $branch2Resolved['slot_interval_minutes']);
        $this->assertSame('tenant', $branch2Resolved['source']);
    }

    public function test_global_mutation_invalidates_cached_resolution(): void
    {
        $a = $this->setupFixture('alfa');
        $resolver = app(BookingSettingsResolver::class);
        $this->assertSame(15, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);

        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 30]);
        $this->assertSame(30, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
    }

    public function test_branch_mutation_invalidates_only_branch_scope(): void
    {
        $a = $this->setupFixture('alfa');
        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 20]);
        $resolver = app(BookingSettingsResolver::class);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch2'])['slot_interval_minutes']);

        $this->saveBranch($a['tenant'], $a['branch'], ['slot_interval_minutes' => 10]);
        $this->assertSame(10, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch2'])['slot_interval_minutes']);
    }

    public function test_branch_override_removal_restores_inheritance(): void
    {
        $a = $this->setupFixture('alfa');
        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 20]);
        $this->saveBranch($a['tenant'], $a['branch'], ['slot_interval_minutes' => 10]);
        $resolver = app(BookingSettingsResolver::class);
        $this->assertSame(10, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);

        $this->withTenant($a['tenant'], function () use ($a) {
            BookingSetting::query()->where('tenant_id', $a['tenant']->id)->where('branch_id', $a['branch']->id)->delete();
            app(BookingSettingsResolver::class)->forget($a['tenant']->id, $a['branch']->id);
        });

        $resolved = $resolver->resolve($a['tenant'], $a['branch']);
        $this->assertSame(20, $resolved['slot_interval_minutes']);
        $this->assertSame('tenant', $resolved['source']);
    }

    public function test_invalidation_is_isolated_between_tenants(): void
    {
        $a = $this->setupFixture('alfa');
        $b = $this->setupFixture('beta');
        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 20]);
        $this->saveGlobal($b['tenant'], ['slot_interval_minutes' => 30]);
        $resolver = app(BookingSettingsResolver::class);
        $this->assertSame(20, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
        $this->assertSame(30, $resolver->resolve($b['tenant'], $b['branch'])['slot_interval_minutes']);

        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 25]);
        $this->assertSame(25, $resolver->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
        $this->assertSame(30, $resolver->resolve($b['tenant'], $b['branch'])['slot_interval_minutes']);
    }

    public function test_availability_reflects_updated_settings_after_mutation(): void
    {
        $a = $this->setupFixture('alfa');
        $barber = $this->withTenant($a['tenant'], fn () => Barber::factory()->create(['tenant_id' => $a['tenant']->id, 'is_active' => true]));
        $service = $this->withTenant($a['tenant'], fn () => Service::factory()->for($a['tenant'])->create(['is_active' => true, 'duration_minutes' => 30]));
        $this->withTenant($a['tenant'], fn () => BarberSchedule::query()->create([
            'tenant_id' => $a['tenant']->id, 'barber_id' => $barber->id, 'branch_id' => $a['branch']->id,
            'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '11:00:00', 'crosses_midnight' => false, 'is_active' => true,
        ]));
        $this->saveGlobal($a['tenant'], ['min_booking_notice_minutes' => 120]);
        CarbonImmutable::setTestNow('2026-11-23T12:30:00Z');
        $res1 = $this->withTenant($a['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($a['branch'], '2026-11-23', [$service->id], $barber));
        $starts1 = collect($res1['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertNotContains('09:00', $starts1);

        $this->saveGlobal($a['tenant'], ['min_booking_notice_minutes' => 0]);
        $res2 = $this->withTenant($a['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($a['branch'], '2026-11-23', [$service->id], $barber));
        $starts2 = collect($res2['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertContains('09:00', $starts2);
        CarbonImmutable::setTestNow();
    }

    public function test_fresh_container_scope_gets_fresh_resolver_instance(): void
    {
        $a = $this->setupFixture('alfa');
        $this->saveGlobal($a['tenant'], ['slot_interval_minutes' => 20]);
        $r1 = app(BookingSettingsResolver::class);
        $this->assertSame(20, $r1->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);

        app()->forgetScopedInstances();
        $r2 = app(BookingSettingsResolver::class);
        $this->assertNotSame($r1, $r2);
        $this->assertSame(20, $r2->resolve($a['tenant'], $a['branch'])['slot_interval_minutes']);
    }
}
