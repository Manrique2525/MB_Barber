<?php

namespace Tests\Feature\Agenda;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Agenda\BookingSettingsResolver;
use App\Services\Agenda\ServiceDurationCalculator;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32BlockCServicesBuffersTest extends TestCase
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
    private function setupTenant(string $slug = 'alfa', string $tenantTz = 'America/Santo_Domingo'): array
    {
        $tenant = $this->createTenant('Tenant '.ucfirst($slug), $slug);
        $tenant->timezone = $tenantTz;
        $tenant->save();
        $owner = $this->createMember($tenant, 'owner');
        $barberUser = $this->createMember($tenant, 'barber');
        $data = $this->withTenant($tenant, function () use ($tenant, $barberUser, $tenantTz) {
            $branch = Branch::factory()->for($tenant)->create(['timezone' => $tenantTz, 'is_active' => true]);
            $barber = Barber::factory()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $barberUser->id,
                'is_active' => true,
                'first_name' => 'Ana',
                'last_name' => 'Lopez',
            ]);

            return compact('branch', 'barber');
        });

        return array_merge(compact('tenant', 'owner', 'barberUser'), $data);
    }

    private function createService(Tenant $tenant, array $attrs = []): Service
    {
        return $this->withTenant($tenant, fn () => Service::factory()->for($tenant)->create(array_merge([
            'is_active' => true,
            'duration_minutes' => 30,
            'buffer_before_minutes' => 0,
            'buffer_after_minutes' => 0,
            'price_minor' => 1000,
        ], $attrs)));
    }

    private function createSchedule(Tenant $tenant, Barber $barber, Branch $branch, int $day = 1, string $start = '09:00:00', string $end = '12:00:00'): BarberSchedule
    {
        return $this->withTenant($tenant, fn () => BarberSchedule::query()->create([
            'tenant_id' => $tenant->id,
            'barber_id' => $barber->id,
            'branch_id' => $branch->id,
            'day_of_week' => $day,
            'start_time_local' => $start,
            'end_time_local' => $end,
            'crosses_midnight' => false,
            'is_active' => true,
        ]));
    }

    private function setBookingSettings(Tenant $tenant, array $overrides = []): void
    {
        $this->withTenant($tenant, function () use ($tenant, $overrides) {
            BookingSetting::query()->withoutGlobalScope('tenant')->create(array_merge([
                'tenant_id' => $tenant->id,
                'branch_id' => null,
                'slot_interval_minutes' => 15,
                'min_booking_notice_minutes' => 0,
                'max_booking_horizon_days' => 60,
                'cancellation_window_minutes' => 120,
                'no_show_tolerance_minutes' => 15,
                'allow_public_booking' => false,
                'default_assignment_mode' => 'manual',
                'allow_midnight_crossing' => false,
                'is_active' => true,
            ], $overrides));
            app(BookingSettingsResolver::class)->forget($tenant->id);
        });
    }

    public function test_single_service_non_multiple_of_15_uses_real_duration_for_slots(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $service = $this->createService($tenant, ['duration_minutes' => 40, 'buffer_before_minutes' => 0, 'buffer_after_minutes' => 0]);
        $this->setBookingSettings($tenant, ['slot_interval_minutes' => 15]);
        $this->createSchedule($tenant, $barber, $branch, 1, '09:00:00', '11:00:00');

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z'); // 04:00 SD
        $response = $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $response->assertOk();
        $slots = collect($response->json('barbers.0.slots'));
        $starts = $slots->pluck('start_local')->all();
        $this->assertContains('09:00', $starts);
        $this->assertContains('09:15', $starts);
        $this->assertContains('09:30', $starts);
        $this->assertContains('10:00', $starts);
        $this->assertContains('10:15', $starts);
        $this->assertNotContains('10:30', $starts); // 10:30+40=11:10 exceeds 11:00
        foreach ($slots as $slot) {
            $start = CarbonImmutable::parse($slot['start_at_utc']);
            $end = CarbonImmutable::parse($slot['end_at_utc']);
            $this->assertSame(40, (int) $start->diffInMinutes($end));
        }
        $response->assertJsonPath('service_summary.total_duration_minutes', 40);
        $response->assertJsonPath('service_summary.occupied_minutes', 40);
        CarbonImmutable::setTestNow();
    }

    public function test_multi_service_buffers_use_first_before_and_last_after_only(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $s1 = $this->createService($tenant, ['name' => 'Corte', 'duration_minutes' => 30, 'buffer_before_minutes' => 10, 'buffer_after_minutes' => 5, 'price_minor' => 100]);
        $s2 = $this->createService($tenant, ['name' => 'Barba', 'duration_minutes' => 20, 'buffer_before_minutes' => 99, 'buffer_after_minutes' => 99, 'price_minor' => 200]);
        $s3 = $this->createService($tenant, ['name' => 'Tratamiento', 'duration_minutes' => 30, 'buffer_before_minutes' => 7, 'buffer_after_minutes' => 15, 'price_minor' => 300]);
        $this->setBookingSettings($tenant, ['slot_interval_minutes' => 15]);
        $this->createSchedule($tenant, $barber, $branch, 1, '09:00:00', '13:00:00');

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $url = $this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$s1->id.'&service_ids[]='.$s2->id.'&service_ids[]='.$s3->id;
        $response = $this->actingAsTenant($owner, $tenant)->getJson($url);
        $response->assertOk();
        $response->assertJsonPath('service_summary.total_duration_minutes', 80);
        $response->assertJsonPath('service_summary.buffer_before_minutes', 10);
        $response->assertJsonPath('service_summary.buffer_after_minutes', 15);
        $response->assertJsonPath('service_summary.occupied_minutes', 105);
        $response->assertJsonPath('service_summary.total_price_minor', 600);

        $slots = collect($response->json('barbers.0.slots'));
        $first = $slots->firstWhere('start_local', '09:15'); // 09:15 service start => occupied 09:05 inside 09:00 window
        $this->assertNotNull($first);
        $this->assertSame('10:35', $first['end_local']); // 80 min
        $this->assertSame('2026-11-23T13:05:00+00:00', $first['occupied_start_at_utc']); // 09:05 SD = 13:05Z
        $this->assertSame('2026-11-23T14:50:00+00:00', $first['occupied_end_at_utc']);   // 10:50 SD = 14:50Z
        $this->assertNull($slots->firstWhere('start_local', '09:00')); // occupied would start 08:50 before window
        CarbonImmutable::setTestNow();
    }

    public function test_service_duration_calculator_uses_first_and_last_buffers(): void
    {
        ['tenant' => $tenant] = $this->setupTenant();
        $s1 = $this->createService($tenant, ['duration_minutes' => 30, 'buffer_before_minutes' => 5, 'buffer_after_minutes' => 10, 'price_minor' => 100]);
        $s2 = $this->createService($tenant, ['duration_minutes' => 20, 'buffer_before_minutes' => 99, 'buffer_after_minutes' => 15, 'price_minor' => 200]);

        $summary = app(ServiceDurationCalculator::class)->summarize([$s1, $s2]);
        $this->assertSame(50, $summary['total_duration_minutes']);
        $this->assertSame(5, $summary['buffer_before_minutes']);
        $this->assertSame(15, $summary['buffer_after_minutes']);
        $this->assertSame(70, $summary['occupied_minutes']);
        $this->assertSame(300, $summary['total_price_minor']);
    }

    public function test_multi_service_summary_preserves_requested_order(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $s1 = $this->createService($tenant, ['duration_minutes' => 30, 'buffer_before_minutes' => 5, 'buffer_after_minutes' => 1, 'price_minor' => 100]);
        $s2 = $this->createService($tenant, ['duration_minutes' => 20, 'buffer_before_minutes' => 2, 'buffer_after_minutes' => 9, 'price_minor' => 200]);
        $this->setBookingSettings($tenant);
        $this->createSchedule($tenant, $barber, $branch);

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $url = $this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$s2->id.'&service_ids[]='.$s1->id;
        $response = $this->actingAsTenant($owner, $tenant)->getJson($url);
        $response->assertOk();
        $response->assertJsonPath('service_summary.service_ids', [$s2->id, $s1->id]);
        $response->assertJsonPath('service_summary.buffer_before_minutes', 2);
        $response->assertJsonPath('service_summary.buffer_after_minutes', 1);
        CarbonImmutable::setTestNow();
    }

    public function test_availability_rejects_inactive_service(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch] = $this->setupTenant();
        $service = $this->createService($tenant, ['is_active' => false]);
        $this->setBookingSettings($tenant);
        $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id)
            ->assertStatus(422);
    }

    public function test_availability_rejects_service_from_other_tenant(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');
        $foreignService = $this->createService($b['tenant'], ['is_active' => true]);
        $this->setBookingSettings($a['tenant']);
        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$a['branch']->public_id.'&date=2026-11-23&service_ids[]='.$foreignService->id)
            ->assertStatus(422);
    }

    public function test_availability_rejects_empty_service_ids(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch] = $this->setupTenant();
        $this->setBookingSettings($tenant);
        $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23')
            ->assertStatus(422);
    }

    public function test_availability_ignores_duplicate_service_ids_without_changing_summary(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $service = $this->createService($tenant, ['duration_minutes' => 30, 'buffer_before_minutes' => 5, 'buffer_after_minutes' => 10, 'price_minor' => 100]);
        $this->setBookingSettings($tenant, ['slot_interval_minutes' => 15]);
        $this->createSchedule($tenant, $barber, $branch);

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $url = $this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id.'&service_ids[]='.$service->id;
        $response = $this->actingAsTenant($owner, $tenant)->getJson($url);
        $response->assertOk();
        $response->assertJsonPath('service_summary.total_duration_minutes', 30);
        $response->assertJsonPath('service_summary.buffer_before_minutes', 5);
        $response->assertJsonPath('service_summary.buffer_after_minutes', 10);
        $response->assertJsonPath('service_summary.occupied_minutes', 45);
        $response->assertJsonPath('service_summary.total_price_minor', 100);
        $this->assertCount(1, $response->json('service_summary.service_ids'));
        CarbonImmutable::setTestNow();
    }

    public function test_appointment_service_snapshots_remain_unchanged_after_service_update(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $service = $this->createService($tenant, ['name' => 'Corte', 'duration_minutes' => 40, 'buffer_before_minutes' => 5, 'buffer_after_minutes' => 10, 'price_minor' => 1000, 'tax_included' => true]);
        $appointment = $this->withTenant($tenant, fn () => Appointment::query()->withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'barber_id' => $barber->id, 'customer_id' => null,
            'status' => Appointment::STATUS_PENDING, 'source' => Appointment::SOURCE_PANEL_ADMIN,
            'local_timezone' => 'America/Santo_Domingo',
            'start_at_utc' => '2026-11-23T13:00:00Z', 'end_at_utc' => '2026-11-23T13:40:00Z',
            'occupied_start_at_utc' => '2026-11-23T12:55:00Z', 'occupied_end_at_utc' => '2026-11-23T13:50:00Z',
            'total_duration_minutes' => 40, 'total_buffer_before_minutes' => 5, 'total_buffer_after_minutes' => 10,
            'total_price_minor' => 1000, 'currency_code' => 'DOP',
        ]));
        $snapshot = $this->withTenant($tenant, fn () => AppointmentService::query()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'service_id' => $service->id,
            'sort_order' => 1,
            'service_name_snapshot' => $service->name,
            'duration_minutes_snapshot' => $service->duration_minutes,
            'price_minor_snapshot' => $service->price_minor,
            'tax_included_snapshot' => $service->tax_included,
            'buffer_before_minutes_snapshot' => $service->buffer_before_minutes,
            'buffer_after_minutes_snapshot' => $service->buffer_after_minutes,
        ]));

        $this->withTenant($tenant, function () use ($service) {
            $service->update([
                'name' => 'Corte Premium',
                'duration_minutes' => 60,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'price_minor' => 2000,
            ]);
        });

        $fresh = $this->withTenant($tenant, fn () => AppointmentService::query()->findOrFail($snapshot->id));
        $this->assertSame('Corte', $fresh->service_name_snapshot);
        $this->assertSame(40, $fresh->duration_minutes_snapshot);
        $this->assertSame(1000, $fresh->price_minor_snapshot);
        $this->assertSame(5, $fresh->buffer_before_minutes_snapshot);
        $this->assertSame(10, $fresh->buffer_after_minutes_snapshot);
    }
}
