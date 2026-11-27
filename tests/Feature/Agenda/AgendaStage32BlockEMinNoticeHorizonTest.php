<?php

namespace Tests\Feature\Agenda;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Service;
use App\Services\Agenda\AppointmentAvailabilityService;
use App\Services\Agenda\BookingSettingsResolver;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32BlockEMinNoticeHorizonTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function withTenant($tenant, callable $cb): mixed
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
        $barberUser = $this->createMember($tenant, 'barber');
        $data = $this->withTenant($tenant, function () use ($tenant, $barberUser, $tz) {
            $branch = Branch::factory()->for($tenant)->create(['timezone' => $tz, 'is_active' => true]);
            $barber = Barber::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $barberUser->id, 'is_active' => true, 'first_name' => 'Ana', 'last_name' => 'Lopez']);
            $service = Service::factory()->for($tenant)->create(['duration_minutes' => 30, 'buffer_before_minutes' => 0, 'buffer_after_minutes' => 0, 'is_active' => true, 'price_minor' => 1000]);
            BarberSchedule::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id, 'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true]);

            return compact('branch', 'barber', 'service');
        });

        return array_merge(compact('tenant', 'owner', 'barberUser'), $data);
    }

    private function setSettings($tenant, array $overrides = []): void
    {
        $this->withTenant($tenant, function () use ($tenant, $overrides) {
            BookingSetting::query()->withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $tenant->id, 'branch_id' => null],
                array_merge(['tenant_id' => $tenant->id, 'branch_id' => null, 'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true], $overrides)
            );
            app(BookingSettingsResolver::class)->forget($tenant->id);
        });
    }

    public function test_min_notice_default_excludes_before_limit_and_allows_exact_and_after(): void
    {
        $s = $this->setupFixture();
        $this->setSettings($s['tenant'], ['min_booking_notice_minutes' => 120]);
        CarbonImmutable::setTestNow('2026-11-23T11:00:00Z'); // 07:00 local SD
        $result = $this->withTenant($s['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($s['branch'], '2026-11-23', [$s['service']->id], $s['barber']));
        $starts = collect($result['barbers'][0]['slots'])->pluck('start_at_utc')->all();
        $this->assertNotContains('2026-11-23T12:45:00+00:00', $starts); // 08:45 local, 1:45h away
        $this->assertContains('2026-11-23T13:00:00+00:00', $starts);    // exact 2h
        $this->assertContains('2026-11-23T13:15:00+00:00', $starts);
        CarbonImmutable::setTestNow();
    }

    public function test_min_notice_custom_config_is_applied(): void
    {
        $s = $this->setupFixture();
        $this->setSettings($s['tenant'], ['min_booking_notice_minutes' => 30]);
        CarbonImmutable::setTestNow('2026-11-23T12:30:00Z'); // 08:30 local
        $result = $this->withTenant($s['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($s['branch'], '2026-11-23', [$s['service']->id], $s['barber']));
        $starts = collect($result['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertNotContains('08:45', $starts);
        $this->assertContains('09:00', $starts);
        CarbonImmutable::setTestNow();
    }

    public function test_horizon_default_allows_limit_date_and_rejects_next_day(): void
    {
        $s = $this->setupFixture();
        $this->setSettings($s['tenant'], ['max_booking_horizon_days' => 60]);
        // 2026-11-23 is Monday; limit is 2027-01-22? now local start +60 days
        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z'); // local 08:00, startOfDay 2026-11-23, +60 = 2027-01-22
        $limit = CarbonImmutable::parse('2026-11-23T12:00:00Z')->setTimezone('America/Santo_Domingo')->startOfDay()->addDays(60)->toDateString(); // 2027-01-22
        // ensure limit day is a Monday for schedule
        $this->withTenant($s['tenant'], fn () => BarberSchedule::query()->create(['tenant_id' => $s['tenant']->id, 'barber_id' => $s['barber']->id, 'branch_id' => $s['branch']->id, 'day_of_week' => CarbonImmutable::parse($limit)->dayOfWeekIso, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00', 'crosses_midnight' => false, 'is_active' => true]));
        $next = CarbonImmutable::parse($limit)->addDay()->toDateString();
        $this->withTenant($s['tenant'], fn () => BarberSchedule::query()->create(['tenant_id' => $s['tenant']->id, 'barber_id' => $s['barber']->id, 'branch_id' => $s['branch']->id, 'day_of_week' => CarbonImmutable::parse($next)->dayOfWeekIso, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00', 'crosses_midnight' => false, 'is_active' => true]));

        $ok = $this->withTenant($s['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($s['branch'], $limit, [$s['service']->id], $s['barber']));
        $bad = $this->withTenant($s['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($s['branch'], $next, [$s['service']->id], $s['barber']));
        $this->assertNotEmpty($ok['barbers'][0]['slots']);
        $this->assertSame([], $bad['barbers'][0]['slots']);
        CarbonImmutable::setTestNow();
    }

    public function test_horizon_custom_config_is_applied(): void
    {
        $s = $this->setupFixture();
        $this->setSettings($s['tenant'], ['max_booking_horizon_days' => 1]);
        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        $this->withTenant($s['tenant'], fn () => BarberSchedule::query()->create(['tenant_id' => $s['tenant']->id, 'barber_id' => $s['barber']->id, 'branch_id' => $s['branch']->id, 'day_of_week' => 2, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00', 'crosses_midnight' => false, 'is_active' => true])); // 2026-11-24 Tue
        $this->withTenant($s['tenant'], fn () => BarberSchedule::query()->create(['tenant_id' => $s['tenant']->id, 'barber_id' => $s['barber']->id, 'branch_id' => $s['branch']->id, 'day_of_week' => 3, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00', 'crosses_midnight' => false, 'is_active' => true])); // 2026-11-25 Wed
        $ok = $this->withTenant($s['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($s['branch'], '2026-11-24', [$s['service']->id], $s['barber']));
        $bad = $this->withTenant($s['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($s['branch'], '2026-11-25', [$s['service']->id], $s['barber']));
        $this->assertNotEmpty($ok['barbers'][0]['slots']);
        $this->assertSame([], $bad['barbers'][0]['slots']);
        CarbonImmutable::setTestNow();
    }

    public function test_limits_are_isolated_by_tenant(): void
    {
        $a = $this->setupFixture('alfa');
        $b = $this->setupFixture('beta');
        $this->setSettings($a['tenant'], ['min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 60]);
        $this->setSettings($b['tenant'], ['min_booking_notice_minutes' => 0, 'max_booking_horizon_days' => 5]);
        CarbonImmutable::setTestNow('2026-11-23T12:30:00Z'); // 08:30 local
        $resA = $this->withTenant($a['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($a['branch'], '2026-11-23', [$a['service']->id], $a['barber']));
        $resB = $this->withTenant($b['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($b['branch'], '2026-11-23', [$b['service']->id], $b['barber']));
        $startsA = collect($resA['barbers'][0]['slots'])->pluck('start_local')->all();
        $startsB = collect($resB['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertNotContains('09:00', $startsA);
        $this->assertContains('09:00', $startsB);
        $this->withTenant($b['tenant'], fn () => BarberSchedule::query()->create(['tenant_id' => $b['tenant']->id, 'barber_id' => $b['barber']->id, 'branch_id' => $b['branch']->id, 'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00', 'crosses_midnight' => false, 'is_active' => true]));
        $far = $this->withTenant($b['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($b['branch'], '2026-11-30', [$b['service']->id], $b['barber']));
        $this->assertSame([], $far['barbers'][0]['slots']);
        CarbonImmutable::setTestNow();
    }

    public function test_http_availability_respects_min_notice_and_horizon(): void
    {
        $s = $this->setupFixture();
        $this->setSettings($s['tenant'], ['min_booking_notice_minutes' => 120, 'max_booking_horizon_days' => 1]);
        CarbonImmutable::setTestNow('2026-11-23T12:30:00Z'); // 08:30 local
        $resp = $this->actingAsTenant($s['owner'], $s['tenant'])->getJson($this->tenantPath($s['tenant'], 'availability/slots').'?branch_public_id='.$s['branch']->public_id.'&date=2026-11-23&service_ids[]='.$s['service']->id);
        $resp->assertOk();
        $starts = collect($resp->json('barbers.0.slots'))->pluck('start_local')->all();
        $this->assertNotContains('09:00', $starts);
        $this->assertContains('10:30', $starts);

        $this->actingAsTenant($s['owner'], $s['tenant'])->getJson($this->tenantPath($s['tenant'], 'availability/slots').'?branch_public_id='.$s['branch']->public_id.'&date=2026-11-30&service_ids[]='.$s['service']->id)
            ->assertOk()->assertJsonPath('barbers.0.slots', []);
        CarbonImmutable::setTestNow();
    }

    public function test_min_notice_uses_effective_timezone_not_utc_server_assumption(): void
    {
        $s = $this->setupFixture('alfa', 'America/Santo_Domingo');
        $this->setSettings($s['tenant'], ['min_booking_notice_minutes' => 120]);
        // 12:00Z = 08:00 local SD; 10:00 local is 14:00Z, exactly 2h - allowed
        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        $result = $this->withTenant($s['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($s['branch'], '2026-11-23', [$s['service']->id], $s['barber']));
        $starts = collect($result['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertNotContains('09:45', $starts);
        $this->assertContains('10:00', $starts);
        CarbonImmutable::setTestNow();
    }

    public function test_booking_settings_request_rejects_invalid_min_notice_and_horizon(): void
    {
        $s = $this->setupFixture();
        $payload = [
            'slot_interval_minutes' => 15,
            'min_booking_notice_minutes' => -1,
            'max_booking_horizon_days' => 0,
            'cancellation_window_minutes' => 120,
            'no_show_tolerance_minutes' => 15,
            'allow_public_booking' => false,
            'default_assignment_mode' => 'manual',
            'allow_midnight_crossing' => false,
            'is_active' => true,
        ];
        $this->actingAsTenant($s['owner'], $s['tenant'])
            ->put($this->tenantPath($s['tenant'], 'booking-settings'), $payload)
            ->assertSessionHasErrors(['min_booking_notice_minutes', 'max_booking_horizon_days']);
    }

    public function test_availability_does_not_expose_slots_beyond_horizon_even_if_date_param_requested(): void
    {
        $s = $this->setupFixture();
        $this->setSettings($s['tenant'], ['max_booking_horizon_days' => 2]);
        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        $this->withTenant($s['tenant'], fn () => BarberSchedule::query()->create(['tenant_id' => $s['tenant']->id, 'barber_id' => $s['barber']->id, 'branch_id' => $s['branch']->id, 'day_of_week' => 4, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00', 'crosses_midnight' => false, 'is_active' => true]));
        $resp = $this->actingAsTenant($s['owner'], $s['tenant'])->getJson($this->tenantPath($s['tenant'], 'availability/slots').'?branch_public_id='.$s['branch']->public_id.'&date=2026-11-26&service_ids[]='.$s['service']->id);
        $resp->assertOk()->assertJsonPath('barbers.0.slots', []);
        CarbonImmutable::setTestNow();
    }
}
