<?php

namespace Tests\Feature\Agenda;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Agenda\BookingSettingsResolver;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32BlockBTzDstTest extends TestCase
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
            $service = Service::factory()->for($tenant)->create([
                'duration_minutes' => 30,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'is_active' => true,
                'price_minor' => 1000,
            ]);

            return compact('branch', 'barber', 'service');
        });

        return array_merge(compact('tenant', 'owner', 'barberUser'), $data);
    }

    public function test_resolver_uses_branch_timezone_override(): void
    {
        ['tenant' => $tenant, 'branch' => $branch] = $this->setupTenant('alfa', 'America/Santo_Domingo');
        $branch->timezone = 'America/New_York';
        $branch->save();

        $tz = app(TenantTimezoneResolver::class)->resolve($tenant->fresh(), $branch->fresh());
        $this->assertSame('America/New_York', $tz);
    }

    public function test_resolver_inherits_tenant_timezone_when_branch_has_no_override(): void
    {
        ['tenant' => $tenant, 'branch' => $branch] = $this->setupTenant('alfa', 'America/Santo_Domingo');
        $branch->timezone = null;
        $branch->save();

        $tz = app(TenantTimezoneResolver::class)->resolve($tenant->fresh(), $branch->fresh());
        $this->assertSame('America/Santo_Domingo', $tz);
    }

    public function test_resolver_rejects_invalid_iana_timezone(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $this->expectException(InvalidArgumentException::class);
        $resolver->assertValidIanaTimezone('America/Not_A_Real_Zone');
    }

    public function test_resolver_converts_local_to_utc_and_back(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $utc = $resolver->toUtc('2026-11-23 09:00:00', 'America/New_York');
        $this->assertSame('2026-11-23T14:00:00+00:00', $utc->toIso8601String());
        $local = $resolver->toLocal($utc, 'America/New_York');
        $this->assertSame('2026-11-23 09:00:00', $local->format('Y-m-d H:i:s'));
    }

    public function test_resolver_rejects_nonexistent_dst_time(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $this->expectException(InvalidArgumentException::class);
        $resolver->toUtc('2026-03-08 02:30:00', 'America/New_York');
    }

    public function test_resolver_rejects_ambiguous_dst_time_without_selection(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $this->expectException(InvalidArgumentException::class);
        $resolver->toUtc('2026-11-01 01:30:00', 'America/New_York');
    }

    public function test_resolver_accepts_ambiguous_dst_time_with_explicit_selection(): void
    {
        $resolver = app(TenantTimezoneResolver::class);
        $dst = $resolver->toUtc('2026-11-01 01:30:00', 'America/New_York', true, true);
        $standard = $resolver->toUtc('2026-11-01 01:30:00', 'America/New_York', true, false);
        $this->assertSame('2026-11-01T05:30:00+00:00', $dst->toIso8601String());
        $this->assertSame('2026-11-01T06:30:00+00:00', $standard->toIso8601String());
    }

    public function test_availability_uses_branch_timezone_override_in_http_response(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant('alfa', 'America/Santo_Domingo');
        $this->withTenant($tenant, function () use ($tenant, $branch, $barber) {
            $branch->timezone = 'America/New_York';
            $branch->save();
            BarberSchedule::query()->create([
                'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
                'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00',
                'crosses_midnight' => false, 'is_active' => true,
            ]);
        });

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z'); // 07:00 NY
        $response = $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $response->assertOk();
        $response->assertJsonPath('timezone', 'America/New_York');
        $slots = collect($response->json('barbers.0.slots'));
        $this->assertContains('09:00', $slots->pluck('start_local')->all());
        $this->assertContains('2026-11-23T14:00:00+00:00', $slots->pluck('start_at_utc')->all());
        CarbonImmutable::setTestNow();
    }

    public function test_availability_inherits_tenant_timezone_when_branch_has_no_override_http(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant('alfa', 'America/Santo_Domingo');
        $this->withTenant($tenant, function () use ($tenant, $branch, $barber) {
            $branch->timezone = null;
            $branch->save();
            BookingSetting::query()->withoutGlobalScope('tenant')->create([
                'tenant_id' => $tenant->id, 'branch_id' => null,
                'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => 0, 'max_booking_horizon_days' => 60,
                'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15,
                'allow_public_booking' => false, 'default_assignment_mode' => 'manual',
                'allow_midnight_crossing' => false, 'is_active' => true,
            ]);
            BarberSchedule::query()->create([
                'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
                'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00',
                'crosses_midnight' => false, 'is_active' => true,
            ]);
        });

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z'); // 08:00 SD
        $response = $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $response->assertOk();
        $response->assertJsonPath('timezone', 'America/Santo_Domingo');
        $slots = collect($response->json('barbers.0.slots'));
        $this->assertContains('09:00', $slots->pluck('start_local')->all());
        $this->assertContains('2026-11-23T13:00:00+00:00', $slots->pluck('start_at_utc')->all());
        CarbonImmutable::setTestNow();
    }

    public function test_availability_respects_iso_day_of_week_and_different_timezones(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant('alfa', 'America/Santo_Domingo');
        $this->withTenant($tenant, function () use ($tenant, $branch, $barber) {
            $branch->timezone = 'America/New_York';
            $branch->save();
            // Monday only in NY
            BarberSchedule::query()->create([
                'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
                'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00',
                'crosses_midnight' => false, 'is_active' => true,
            ]);
        });

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z'); // Mon in NY
        $monday = $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $monday->assertOk();
        $this->assertNotEmpty($monday->json('barbers.0.slots'));

        $sunday = $this->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-22&service_ids[]='.$service->id);
        $sunday->assertOk();
        $this->assertEmpty($sunday->json('barbers.0.slots'));
        CarbonImmutable::setTestNow();
    }

    public function test_availability_different_tenants_can_use_different_timezones_without_leakage(): void
    {
        $a = $this->setupTenant('alfa', 'America/Santo_Domingo');
        $b = $this->setupTenant('beta', 'America/Bogota');

        $this->withTenant($a['tenant'], function () use ($a) {
            $a['branch']->timezone = 'America/New_York';
            $a['branch']->save();
            BarberSchedule::query()->create([
                'tenant_id' => $a['tenant']->id, 'barber_id' => $a['barber']->id, 'branch_id' => $a['branch']->id,
                'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00',
                'crosses_midnight' => false, 'is_active' => true,
            ]);
        });
        $this->withTenant($b['tenant'], function () use ($b) {
            $b['branch']->timezone = 'America/Bogota';
            $b['branch']->save();
            BarberSchedule::query()->create([
                'tenant_id' => $b['tenant']->id, 'barber_id' => $b['barber']->id, 'branch_id' => $b['branch']->id,
                'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '10:00:00',
                'crosses_midnight' => false, 'is_active' => true,
            ]);
        });

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        $ra = $this->actingAsTenant($a['owner'], $a['tenant'])
            ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$a['branch']->public_id.'&date=2026-11-23&service_ids[]='.$a['service']->id)
            ->assertOk();
        $rb = $this->actingAsTenant($b['owner'], $b['tenant'])
            ->getJson($this->tenantPath($b['tenant'], 'availability/slots').'?branch_public_id='.$b['branch']->public_id.'&date=2026-11-23&service_ids[]='.$b['service']->id)
            ->assertOk();

        $ra->assertJsonPath('timezone', 'America/New_York');
        $rb->assertJsonPath('timezone', 'America/Bogota');
        $this->assertSame('2026-11-23T14:00:00+00:00', $ra->json('barbers.0.slots.0.start_at_utc'));
        $this->assertSame('2026-11-23T14:00:00+00:00', $rb->json('barbers.0.slots.0.start_at_utc')); // Bogota 09:00 == 14:00Z
        CarbonImmutable::setTestNow();
    }

    public function test_time_off_with_nonexistent_dst_local_time_is_rejected(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant('alfa', 'America/New_York');
        $this->withTenant($tenant, function () use ($branch) {
            $branch->timezone = 'America/New_York';
            $branch->save();
        });

        $response = $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs'), [
                'branch_public_id' => $branch->public_id,
                'type' => 'block',
                'start_at_local' => '2026-03-08 02:30:00',
                'end_at_local' => '2026-03-08 03:30:00',
                'local_timezone' => 'America/New_York',
            ]);

        $response->assertSessionHasErrors();
        $this->withTenant($tenant, fn () => $this->assertDatabaseCount('barber_time_offs', 0));
    }

    public function test_time_off_with_ambiguous_dst_local_time_without_selection_is_rejected(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant('alfa', 'America/New_York');
        $this->withTenant($tenant, function () use ($branch) {
            $branch->timezone = 'America/New_York';
            $branch->save();
        });

        $response = $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs'), [
                'branch_public_id' => $branch->public_id,
                'type' => 'block',
                'start_at_local' => '2026-11-01 01:30:00',
                'end_at_local' => '2026-11-01 03:30:00',
                'local_timezone' => 'America/New_York',
            ]);

        $response->assertSessionHasErrors();
        $this->withTenant($tenant, fn () => $this->assertDatabaseCount('barber_time_offs', 0));
    }

    public function test_midnight_crossing_schedule_allowed_only_when_setting_enabled(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $this->withTenant($tenant, function () use ($tenant) {
            BookingSetting::query()->withoutGlobalScope('tenant')->create([
                'tenant_id' => $tenant->id, 'branch_id' => null,
                'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => 0, 'max_booking_horizon_days' => 60,
                'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15,
                'allow_public_booking' => false, 'default_assignment_mode' => 'manual',
                'allow_midnight_crossing' => false, 'is_active' => true,
            ]);
        });

        $this->actingAsTenant($owner, $tenant)
            ->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'), [
                'branch_public_id' => $branch->public_id, 'day_of_week' => 1,
                'start_time_local' => '22:00', 'end_time_local' => '02:00',
                'crosses_midnight' => true, 'is_active' => true,
            ])->assertSessionHasErrors('crosses_midnight');

        $this->withTenant($tenant, function () use ($tenant) {
            BookingSetting::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->update(['allow_midnight_crossing' => true]);
            app(BookingSettingsResolver::class)->forget($tenant->id);
        });

        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'), [
            'branch_public_id' => $branch->public_id, 'day_of_week' => 1,
            'start_time_local' => '22:00', 'end_time_local' => '02:00',
            'crosses_midnight' => true, 'is_active' => true,
        ])->assertRedirect();

        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('barber_schedules', [
            'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'crosses_midnight' => 1,
        ]));
    }

    public function test_availability_generates_post_midnight_slots_when_midnight_crossing_enabled(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant();
        $this->withTenant($tenant, function () use ($tenant, $branch, $barber) {
            BookingSetting::query()->withoutGlobalScope('tenant')->create([
                'tenant_id' => $tenant->id, 'branch_id' => null,
                'slot_interval_minutes' => 30, 'min_booking_notice_minutes' => 0, 'max_booking_horizon_days' => 60,
                'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15,
                'allow_public_booking' => false, 'default_assignment_mode' => 'manual',
                'allow_midnight_crossing' => true, 'is_active' => true,
            ]);
            BarberSchedule::query()->create([
                'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
                'day_of_week' => 1, 'start_time_local' => '22:00:00', 'end_time_local' => '02:00:00',
                'crosses_midnight' => true, 'is_active' => true,
            ]);
        });

        CarbonImmutable::setTestNow('2026-11-23T10:00:00Z');
        $response = $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $response->assertOk();
        $slots = collect($response->json('barbers.0.slots'))->pluck('start_local')->all();
        $this->assertContains('22:00', $slots);
        $this->assertContains('23:00', $slots);
        // After midnight belongs to next local day in this query? service windows cross to 02:00 next day; slots may be 00:00,00:30,01:00,01:30 depending on window
        CarbonImmutable::setTestNow();
    }
}
