<?php

namespace Tests\Feature\Agenda;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Agenda\AppointmentAvailabilityService;
use App\Services\Agenda\BarberScheduleService;
use App\Services\Agenda\BarberTimeOffService;
use App\Services\Agenda\BookingSettingsResolver;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32BlockDAvailabilityTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function withTenant(Tenant $tenant, callable $callback): mixed
    {
        $previous = app(TenantContext::class)->tenant();
        app(TenantContext::class)->setTenant($tenant);
        try {
            return $callback();
        } finally {
            if ($previous !== null) {
                app(TenantContext::class)->setTenant($previous);
            } else {
                app(TenantContext::class)->clear();
            }
        }
    }

    /** @return array<string,mixed> */
    private function setupTenant(string $slug = 'alfa', string $tz = 'America/Santo_Domingo'): array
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

            return compact('branch', 'barber', 'service');
        });

        return array_merge(compact('tenant', 'owner', 'barberUser'), $data);
    }

    private function setSettings(Tenant $tenant, array $overrides = []): void
    {
        $this->withTenant($tenant, function () use ($tenant, $overrides) {
            $payload = array_merge([
                'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => 0, 'max_booking_horizon_days' => 60,
                'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15,
                'allow_public_booking' => false, 'default_assignment_mode' => 'manual',
                'allow_midnight_crossing' => false, 'is_active' => true,
            ], $overrides);
            BookingSetting::query()->withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $tenant->id, 'branch_id' => null],
                array_merge($payload, ['tenant_id' => $tenant->id, 'branch_id' => null])
            );
            app(BookingSettingsResolver::class)->forget($tenant->id);
        });
    }

    private function createSchedule(Tenant $tenant, Barber $barber, Branch $branch, array $attrs = []): BarberSchedule
    {
        return $this->withTenant($tenant, fn () => BarberSchedule::query()->create(array_merge([
            'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
            'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '11:00:00',
            'crosses_midnight' => false, 'is_active' => true,
        ], $attrs)));
    }

    public function test_schedule_iso_day_mapping_and_day_off_returns_no_slots(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant();
        $this->setSettings($tenant);
        $this->createSchedule($tenant, $barber, $branch, ['day_of_week' => 1]); // Monday only
        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z'); // Mon
        $mon = $this->actingAsTenant($owner, $tenant)->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $mon->assertOk();
        $this->assertNotEmpty($mon->json('barbers.0.slots'));
        $sun = $this->actingAsTenant($owner, $tenant)->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-29&service_ids[]='.$service->id); // Sun
        $sun->assertOk();
        $this->assertSame([], $sun->json('barbers.0.slots'));
        CarbonImmutable::setTestNow();
    }

    public function test_multiple_periods_same_day_and_no_schedule_barber(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant();
        $this->setSettings($tenant);
        $this->createSchedule($tenant, $barber, $branch, ['day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00']);
        $this->createSchedule($tenant, $barber, $branch, ['day_of_week' => 1, 'start_time_local' => '11:00:00', 'end_time_local' => '12:00:00']);
        $barberNoSchedule = $this->withTenant($tenant, fn () => Barber::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]));
        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $result = $this->withTenant($tenant, fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($branch, '2026-11-23', [$service->id]));
        $byId = collect($result['barbers'])->keyBy('public_id');
        $slots = collect($byId[$barber->public_id]['slots'])->pluck('start_local')->all();
        $this->assertContains('09:00', $slots);
        $this->assertNotContains('10:00', $slots); // gap/boundary
        $this->assertContains('11:00', $slots);
        $this->assertSame([], $byId[$barberNoSchedule->public_id]['slots']);
        CarbonImmutable::setTestNow();
    }

    public function test_schedule_overlap_and_invalid_times_rejected(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $this->setSettings($tenant);
        $this->createSchedule($tenant, $barber, $branch, ['day_of_week' => 2, 'start_time_local' => '09:00:00', 'end_time_local' => '11:00:00']);
        $svc = app(BarberScheduleService::class);
        $this->withTenant($tenant, function () use ($svc, $barber, $branch) {
            try {
                $svc->create($barber, ['branch_public_id' => $branch->public_id, 'day_of_week' => 2, 'start_time_local' => '10:30', 'end_time_local' => '12:00', 'is_active' => true]);
                $this->fail('Se esperaba solapamiento.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('start_time_local', $e->errors());
            }
            try {
                $svc->create($barber, ['branch_public_id' => $branch->public_id, 'day_of_week' => 3, 'start_time_local' => '11:00', 'end_time_local' => '10:00', 'is_active' => true]);
                $this->fail('Se esperaba horario inválido.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('end_time_local', $e->errors());
            }
        });
    }

    public function test_midnight_crossing_disabled_rejected_enabled_generates_slots(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant();
        $this->setSettings($tenant, ['allow_midnight_crossing' => false]);
        $svc = app(BarberScheduleService::class);
        $this->withTenant($tenant, function () use ($svc, $barber, $branch) {
            try {
                $svc->create($barber, ['branch_public_id' => $branch->public_id, 'day_of_week' => 1, 'start_time_local' => '22:00', 'end_time_local' => '02:00', 'crosses_midnight' => true, 'is_active' => true]);
                $this->fail('Cruce debía rechazarse.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('crosses_midnight', $e->errors());
            }
        });

        $this->setSettings($tenant, ['allow_midnight_crossing' => true]);
        $this->withTenant($tenant, fn () => $svc->create($barber, ['branch_public_id' => $branch->public_id, 'day_of_week' => 1, 'start_time_local' => '22:00', 'end_time_local' => '02:00', 'crosses_midnight' => true, 'is_active' => true]));
        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $response = $this->actingAsTenant($owner, $tenant)->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $response->assertOk();
        $starts = collect($response->json('barbers.0.slots'))->pluck('start_local')->all();
        $this->assertContains('22:00', $starts);
        $this->assertContains('23:30', $starts);
        $this->assertContains('00:00', $starts);
        $this->assertContains('01:30', $starts);
        CarbonImmutable::setTestNow();
    }

    public function test_time_off_full_partial_multiday_and_other_barber_tenant(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');
        $this->setSettings($a['tenant']);
        $this->setSettings($b['tenant']);
        $this->createSchedule($a['tenant'], $a['barber'], $a['branch'], ['day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '13:00:00']);
        $otherBarber = $this->withTenant($a['tenant'], fn () => Barber::factory()->create(['tenant_id' => $a['tenant']->id, 'is_active' => true]));
        $this->createSchedule($a['tenant'], $otherBarber, $a['branch'], ['day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '13:00:00']);
        $this->createSchedule($b['tenant'], $b['barber'], $b['branch'], ['day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '13:00:00']);

        $this->withTenant($a['tenant'], function () use ($a) {
            BarberTimeOff::query()->create([
                'tenant_id' => $a['tenant']->id, 'barber_id' => $a['barber']->id, 'branch_id' => $a['branch']->id,
                'type' => 'vacation', 'local_timezone' => 'America/Santo_Domingo',
                'start_at_utc' => '2026-11-23T14:00:00Z', 'end_at_utc' => '2026-11-23T15:00:00Z', // 10:00-11:00 local
            ]);
        });

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $resA = $this->withTenant($a['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($a['branch'], '2026-11-23', [$a['service']->id]));
        $byA = collect($resA['barbers'])->keyBy('public_id');
        $slotsA = collect($byA[$a['barber']->public_id]['slots'])->pluck('start_local')->all();
        $slotsOther = collect($byA[$otherBarber->public_id]['slots'])->pluck('start_local')->all();
        $this->assertNotContains('10:00', $slotsA);
        $this->assertNotContains('10:30', $slotsA);
        $this->assertContains('09:00', $slotsA);
        $this->assertContains('11:00', $slotsA);
        $this->assertContains('10:00', $slotsOther); // other barber unaffected

        $resB = $this->withTenant($b['tenant'], fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($b['branch'], '2026-11-23', [$b['service']->id]));
        $slotsB = collect($resB['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertContains('10:00', $slotsB); // other tenant unaffected
        CarbonImmutable::setTestNow();
    }

    public function test_time_off_multiday_and_outside_schedule(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant();
        $this->setSettings($tenant);
        $this->createSchedule($tenant, $barber, $branch, ['day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '11:00:00']);
        $this->createSchedule($tenant, $barber, $branch, ['day_of_week' => 2, 'start_time_local' => '09:00:00', 'end_time_local' => '11:00:00']);
        $this->withTenant($tenant, fn () => BarberTimeOff::query()->create([
            'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => null, 'type' => 'vacation', 'local_timezone' => 'America/Santo_Domingo',
            'start_at_utc' => '2026-11-23T13:00:00Z', 'end_at_utc' => '2026-11-25T13:00:00Z', // covers Mon/Tue local
        ]));
        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $mon = $this->withTenant($tenant, fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($branch, '2026-11-23', [$service->id]));
        $tue = $this->withTenant($tenant, fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($branch, '2026-11-24', [$service->id]));
        $this->assertSame([], $mon['barbers'][0]['slots']);
        $this->assertSame([], $tue['barbers'][0]['slots']);
        CarbonImmutable::setTestNow();
    }

    public function test_time_off_invalid_range_and_cross_tenant_ids_rejected(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');
        $svc = app(BarberTimeOffService::class);
        $this->withTenant($a['tenant'], function () use ($svc, $a, $b) {
            try {
                $svc->create($a['barber'], ['type' => 'block', 'start_at_local' => '2026-11-23 10:00', 'end_at_local' => '2026-11-23 09:00', 'local_timezone' => 'America/Santo_Domingo']);
                $this->fail('Rango inválido debía fallar');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('end_at_utc', $e->errors());
            }
            try {
                $svc->create($a['barber'], ['type' => 'block', 'start_at_local' => '2026-11-23 10:00', 'end_at_local' => '2026-11-23 11:00', 'branch_public_id' => $b['branch']->public_id, 'local_timezone' => 'America/Santo_Domingo']);
                $this->fail('Branch cross-tenant debía fallar');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('branch_public_id', $e->errors());
            }
        });
    }

    public function test_availability_respects_exact_end_buffer_and_existing_appointment(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $service = $this->withTenant($tenant, fn () => Service::factory()->for($tenant)->create(['duration_minutes' => 30, 'buffer_before_minutes' => 5, 'buffer_after_minutes' => 10, 'is_active' => true]));
        $this->setSettings($tenant, ['slot_interval_minutes' => 15]);
        $this->createSchedule($tenant, $barber, $branch, ['day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00']);
        $this->withTenant($tenant, fn () => Appointment::query()->withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'barber_id' => $barber->id,
            'status' => Appointment::STATUS_PENDING, 'source' => Appointment::SOURCE_PANEL_ADMIN,
            'local_timezone' => 'America/Santo_Domingo',
            'start_at_utc' => '2026-11-23T14:00:00Z', 'end_at_utc' => '2026-11-23T14:30:00Z',
            'occupied_start_at_utc' => '2026-11-23T13:55:00Z', 'occupied_end_at_utc' => '2026-11-23T14:40:00Z',
            'total_duration_minutes' => 30, 'total_buffer_before_minutes' => 5, 'total_buffer_after_minutes' => 10,
            'total_price_minor' => 1000, 'currency_code' => 'DOP',
        ]));

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $result = $this->withTenant($tenant, fn () => app(AppointmentAvailabilityService::class)->availabilityForBranch($branch, '2026-11-23', [$service->id], $barber));
        $starts = collect($result['barbers'][0]['slots'])->pluck('start_local')->all();
        $this->assertContains('09:15', $starts); // first possible: occupied 09:10 >= 09:00
        $this->assertNotContains('09:00', $starts);
        $this->assertNotContains('09:30', $starts);
        $this->assertNotContains('10:00', $starts);
        $this->assertNotContains('10:15', $starts);
        $this->assertContains('11:00', $starts); // occupied 10:55-11:40 does not overlap appointment occupied 09:55-10:40
        $this->assertContains('11:15', $starts); // occupied 11:10-11:55, no overlap
        $this->assertNotContains('11:30', $starts); // occupied ends 12:10 > 12:00
        CarbonImmutable::setTestNow();
    }

    public function test_availability_is_tenant_and_barber_scoped_over_http(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');
        $this->setSettings($a['tenant']);
        $this->createSchedule($a['tenant'], $a['barber'], $a['branch']);

        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$b['branch']->public_id.'&date=2026-11-23&service_ids[]='.$a['service']->id)
            ->assertStatus(404);

        $barberMember = $a['barberUser'];
        $this->actingAsTenant($barberMember, $a['tenant'])
            ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$a['branch']->public_id.'&date=2026-11-23&service_ids[]='.$a['service']->id.'&barber_public_id='.$b['barber']->public_id)
            ->assertStatus(403);

        $foreignService = $this->withTenant($b['tenant'], fn () => Service::factory()->for($b['tenant'])->create(['is_active' => true]));
        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$a['branch']->public_id.'&date=2026-11-23&service_ids[]='.$foreignService->id)
            ->assertStatus(422);
    }

    public function test_availability_does_not_create_or_block_appointments(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant();
        $this->setSettings($tenant);
        $this->createSchedule($tenant, $barber, $branch);
        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $before = $this->withTenant($tenant, fn () => Appointment::query()->withoutGlobalScope('tenant')->count());
        $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id)
            ->assertOk();
        $after = $this->withTenant($tenant, fn () => Appointment::query()->withoutGlobalScope('tenant')->count());
        $this->assertSame($before, $after);
        CarbonImmutable::setTestNow();
    }
}
