<?php

namespace Tests\Feature\Agenda;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Agenda\AppointmentAvailabilityService;
use App\Services\Agenda\BookingSettingsResolver;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32F11TimeOffBranchScopeTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private const DATE = '2026-11-23';

    private const TIMEZONE = 'America/Santo_Domingo';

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
    private function setupTenant(string $slug): array
    {
        $tenant = $this->createTenant('Tenant '.ucfirst($slug), $slug);
        $tenant->timezone = self::TIMEZONE;
        $tenant->save();
        $barberUser = $this->createMember($tenant, 'barber');

        return $this->withTenant($tenant, function () use ($tenant, $barberUser) {
            $branches = [
                'a' => Branch::factory()->for($tenant)->create(['timezone' => self::TIMEZONE, 'is_active' => true, 'name' => 'Sucursal A']),
                'b' => Branch::factory()->for($tenant)->create(['timezone' => self::TIMEZONE, 'is_active' => true, 'name' => 'Sucursal B']),
            ];
            $barber = Barber::factory()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $barberUser->id,
                'is_active' => true,
                'first_name' => 'Ana',
                'last_name' => 'Lopez',
            ]);
            $service = Service::factory()->for($tenant)->create([
                'duration_minutes' => 30,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'is_active' => true,
                'price_minor' => 1000,
            ]);
            foreach ($branches as $branch) {
                BarberSchedule::query()->create([
                    'tenant_id' => $tenant->id,
                    'barber_id' => $barber->id,
                    'branch_id' => $branch->id,
                    'day_of_week' => 1,
                    'start_time_local' => '09:00:00',
                    'end_time_local' => '11:00:00',
                    'crosses_midnight' => false,
                    'is_active' => true,
                ]);
            }

            return compact('tenant', 'branches', 'barber', 'service');
        });
    }

    private function setSettings(Tenant $tenant): void
    {
        $this->withTenant($tenant, function () use ($tenant) {
            BookingSetting::query()->withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $tenant->id, 'branch_id' => null],
                [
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
                ]
            );
            app(BookingSettingsResolver::class)->forget($tenant->id);
        });
    }

    private function createTimeOff(Tenant $tenant, int $barberId, ?int $branchId, string $startUtc, string $endUtc): void
    {
        $this->withTenant($tenant, fn () => BarberTimeOff::query()->create([
            'tenant_id' => $tenant->id,
            'barber_id' => $barberId,
            'branch_id' => $branchId,
            'type' => 'block',
            'start_at_utc' => $startUtc,
            'end_at_utc' => $endUtc,
            'local_timezone' => self::TIMEZONE,
        ]));
    }

    /** @return array<string,mixed> */
    private function availability(Tenant $tenant, Branch $branch, Service $service): array
    {
        return $this->withTenant($tenant, fn () => app(AppointmentAvailabilityService::class)
            ->availabilityForBranch($branch, self::DATE, [$service->id]));
    }

    /** @return list<string> */
    private function slotStarts(array $result, string $barberPublicId): array
    {
        $barber = collect($result['barbers'])->firstWhere('public_id', $barberPublicId);
        $starts = collect($barber['slots'])->pluck('start_local')->all();

        $this->assertCount(count(array_unique($starts)), $starts);

        return $starts;
    }

    public function test_local_time_off_blocks_only_its_branch_within_same_tenant(): void
    {
        $setup = $this->setupTenant('alfa');
        $this->setSettings($setup['tenant']);
        $this->createTimeOff(
            $setup['tenant'],
            $setup['barber']->id,
            $setup['branches']['a']->id,
            '2026-11-23T14:00:00Z',
            '2026-11-23T15:00:00Z'
        );

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        try {
            $slotsA = $this->slotStarts(
                $this->availability($setup['tenant'], $setup['branches']['a'], $setup['service']),
                $setup['barber']->public_id
            );
            $slotsB = $this->slotStarts(
                $this->availability($setup['tenant'], $setup['branches']['b'], $setup['service']),
                $setup['barber']->public_id
            );
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSame(['09:00', '09:15', '09:30'], $slotsA);
        $this->assertSame(['09:00', '09:15', '09:30', '09:45', '10:00', '10:15', '10:30'], $slotsB);
    }

    public function test_global_time_off_blocks_all_branches_but_not_other_tenant(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');
        $this->setSettings($a['tenant']);
        $this->setSettings($b['tenant']);
        $this->createTimeOff(
            $a['tenant'],
            $a['barber']->id,
            null,
            '2026-11-23T14:00:00Z',
            '2026-11-23T14:30:00Z'
        );

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        try {
            $slotsA = $this->slotStarts(
                $this->availability($a['tenant'], $a['branches']['a'], $a['service']),
                $a['barber']->public_id
            );
            $slotsAcrossBranch = $this->slotStarts(
                $this->availability($a['tenant'], $a['branches']['b'], $a['service']),
                $a['barber']->public_id
            );
            $slotsOtherTenant = $this->slotStarts(
                $this->availability($b['tenant'], $b['branches']['a'], $b['service']),
                $b['barber']->public_id
            );
        } finally {
            CarbonImmutable::setTestNow();
        }

        $expected = ['09:00', '09:15', '09:30', '10:30'];
        $this->assertSame($expected, $slotsA);
        $this->assertSame($expected, $slotsAcrossBranch);
        $this->assertSame(['09:00', '09:15', '09:30', '09:45', '10:00', '10:15', '10:30'], $slotsOtherTenant);
    }

    public function test_local_and_global_time_offs_coexist_with_exact_temporal_boundaries(): void
    {
        $setup = $this->setupTenant('alfa');
        $this->setSettings($setup['tenant']);
        $this->createTimeOff(
            $setup['tenant'],
            $setup['barber']->id,
            $setup['branches']['a']->id,
            '2026-11-23T14:00:00Z',
            '2026-11-23T15:00:00Z'
        );
        $this->createTimeOff(
            $setup['tenant'],
            $setup['barber']->id,
            null,
            '2026-11-23T14:00:00Z',
            '2026-11-23T14:30:00Z'
        );

        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        try {
            $slotsA = $this->slotStarts(
                $this->availability($setup['tenant'], $setup['branches']['a'], $setup['service']),
                $setup['barber']->public_id
            );
            $slotsB = $this->slotStarts(
                $this->availability($setup['tenant'], $setup['branches']['b'], $setup['service']),
                $setup['barber']->public_id
            );
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSame(['09:00', '09:15', '09:30'], $slotsA);
        $this->assertSame(['09:00', '09:15', '09:30', '10:30'], $slotsB);
        $this->assertNotContains('09:45', $slotsA);
        $this->assertNotContains('09:45', $slotsB);
    }
}
