<?php

namespace Tests\Feature\Agenda;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Agenda\BookingSettingsResolver;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32F12TimezoneHttpTest extends TestCase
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
    private function setupTenant(string $slug, ?string $tenantTimezone = 'America/Mexico_City'): array
    {
        $tenant = $this->createTenant('Tenant '.ucfirst($slug), $slug);
        if ($tenantTimezone !== null) {
            $tenant->timezone = $tenantTimezone;
            $tenant->save();
        }
        $owner = $this->createMember($tenant, 'owner');
        $barberUser = $this->createMember($tenant, 'barber');

        return $this->withTenant($tenant, function () use ($tenant, $owner, $barberUser) {
            $branch = Branch::factory()->for($tenant)->create(['timezone' => null, 'is_active' => true]);
            $barber = Barber::factory()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $barberUser->id,
                'is_active' => true,
            ]);
            $service = Service::factory()->for($tenant)->create([
                'duration_minutes' => 30,
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'is_active' => true,
                'price_minor' => 1000,
            ]);

            return compact('tenant', 'owner', 'branch', 'barber', 'service');
        });
    }

    private function configureAvailability(array $setup, string $start = '09:00:00', string $end = '10:00:00'): void
    {
        $this->withTenant($setup['tenant'], function () use ($setup, $start, $end) {
            BookingSetting::query()->withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $setup['tenant']->id, 'branch_id' => null],
                [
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
            app(BookingSettingsResolver::class)->forget($setup['tenant']->id);
            BarberSchedule::query()->create([
                'tenant_id' => $setup['tenant']->id,
                'barber_id' => $setup['barber']->id,
                'branch_id' => $setup['branch']->id,
                'day_of_week' => 1,
                'start_time_local' => $start,
                'end_time_local' => $end,
                'crosses_midnight' => false,
                'is_active' => true,
            ]);
        });
    }

    /** @return array<string,mixed> */
    private function slotFromResponse(mixed $response): array
    {
        $barbers = $response->json('barbers');
        $slots = $barbers[0]['slots'] ?? [];

        return $slots[0] ?? [];
    }

    public function test_branch_timezone_override_is_used_by_endpoint_and_response(): void
    {
        $setup = $this->setupTenant('alfa', 'America/Mexico_City');
        $this->withTenant($setup['tenant'], function () use ($setup) {
            $setup['branch']->timezone = 'America/New_York';
            $setup['branch']->save();
        });
        $this->configureAvailability($setup);

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->tenantPath($setup['tenant'], 'availability/slots').'?branch_public_id='.$setup['branch']->public_id.'&date=2026-11-23&service_ids[]='.$setup['service']->id);
        } finally {
            CarbonImmutable::setTestNow();
        }

        $response->assertOk()
            ->assertJsonPath('date', '2026-11-23')
            ->assertJsonPath('timezone', 'America/New_York');
        $slot = $this->slotFromResponse($response);
        $this->assertSame('09:00', $slot['start_local']);
        $this->assertSame('09:30', $slot['end_local']);
        $this->assertSame('2026-11-23T14:00:00+00:00', $slot['start_at_utc']);
        $this->assertSame('2026-11-23T14:30:00+00:00', $slot['end_at_utc']);
    }

    public function test_endpoint_inherits_tenant_timezone_when_branch_has_no_override(): void
    {
        $setup = $this->setupTenant('alfa', 'America/Mexico_City');
        $this->configureAvailability($setup);

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->tenantPath($setup['tenant'], 'availability/slots').'?branch_public_id='.$setup['branch']->public_id.'&date=2026-11-23&service_ids[]='.$setup['service']->id);
        } finally {
            CarbonImmutable::setTestNow();
        }

        $response->assertOk()->assertJsonPath('timezone', 'America/Mexico_City');
        $slot = $this->slotFromResponse($response);
        $this->assertSame('09:00', $slot['start_local']);
        $this->assertSame('2026-11-23T15:00:00+00:00', $slot['start_at_utc']);
    }

    public function test_endpoint_falls_back_to_utc_when_tenant_uses_default_and_branch_has_no_override(): void
    {
        $setup = $this->setupTenant('alfa', null);
        $this->assertSame('UTC', $setup['tenant']->fresh()->timezone);
        $this->configureAvailability($setup);

        CarbonImmutable::setTestNow('2026-11-23T06:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->tenantPath($setup['tenant'], 'availability/slots').'?branch_public_id='.$setup['branch']->public_id.'&date=2026-11-23&service_ids[]='.$setup['service']->id);
        } finally {
            CarbonImmutable::setTestNow();
        }

        $response->assertOk()->assertJsonPath('timezone', 'UTC');
        $slot = $this->slotFromResponse($response);
        $this->assertSame('09:00', $slot['start_local']);
        $this->assertSame('2026-11-23T09:00:00+00:00', $slot['start_at_utc']);
    }

    public function test_endpoint_ignores_server_php_timezone_configuration(): void
    {
        $setup = $this->setupTenant('alfa', 'America/Mexico_City');
        $this->withTenant($setup['tenant'], function () use ($setup) {
            $setup['branch']->timezone = 'America/New_York';
            $setup['branch']->save();
        });
        $this->configureAvailability($setup);

        $previousPhpTimezone = date_default_timezone_get();
        $previousAppTimezone = config('app.timezone');
        date_default_timezone_set('Pacific/Kiritimati');
        config(['app.timezone' => 'Pacific/Kiritimati']);
        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->tenantPath($setup['tenant'], 'availability/slots').'?branch_public_id='.$setup['branch']->public_id.'&date=2026-11-23&service_ids[]='.$setup['service']->id);
        } finally {
            CarbonImmutable::setTestNow();
            date_default_timezone_set($previousPhpTimezone);
            config(['app.timezone' => $previousAppTimezone]);
        }

        $response->assertOk()->assertJsonPath('timezone', 'America/New_York');
        $this->assertSame('2026-11-23T14:00:00+00:00', $this->slotFromResponse($response)['start_at_utc']);
    }

    public function test_endpoint_does_not_apply_the_timezone_offset_twice_across_utc_day_boundary(): void
    {
        $setup = $this->setupTenant('alfa', 'America/Mexico_City');
        $this->withTenant($setup['tenant'], function () use ($setup) {
            $setup['branch']->timezone = 'America/New_York';
            $setup['branch']->save();
        });
        $this->configureAvailability($setup, '23:00:00', '23:30:00');

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->tenantPath($setup['tenant'], 'availability/slots').'?branch_public_id='.$setup['branch']->public_id.'&date=2026-11-23&service_ids[]='.$setup['service']->id);
        } finally {
            CarbonImmutable::setTestNow();
        }

        $response->assertOk()->assertJsonPath('timezone', 'America/New_York');
        $slot = $this->slotFromResponse($response);
        $this->assertSame('23:00', $slot['start_local']);
        $this->assertSame('2026-11-24T04:00:00+00:00', $slot['start_at_utc']);
        $this->assertSame('2026-11-24T04:30:00+00:00', $slot['end_at_utc']);
    }

    public function test_endpoint_rejects_branch_from_another_tenant(): void
    {
        $a = $this->setupTenant('alfa', 'America/Mexico_City');
        $b = $this->setupTenant('beta', 'America/Bogota');
        $this->configureAvailability($a);

        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$b['branch']->public_id.'&date=2026-11-23&service_ids[]='.$a['service']->id)
            ->assertNotFound();
    }

    public function test_endpoint_rejects_invalid_date_parameter_without_changing_contract(): void
    {
        $setup = $this->setupTenant('alfa', 'America/Mexico_City');
        $this->configureAvailability($setup);

        $this->actingAsTenant($setup['owner'], $setup['tenant'])
            ->getJson($this->tenantPath($setup['tenant'], 'availability/slots').'?branch_public_id='.$setup['branch']->public_id.'&date=23-11-2026&service_ids[]='.$setup['service']->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');
    }

    public function test_endpoint_keeps_timezone_isolation_between_tenants(): void
    {
        $a = $this->setupTenant('alfa', 'America/Mexico_City');
        $b = $this->setupTenant('beta', 'America/Bogota');
        $this->withTenant($a['tenant'], function () use ($a) {
            $a['branch']->timezone = 'America/New_York';
            $a['branch']->save();
        });
        $this->configureAvailability($a);
        $this->configureAvailability($b);

        CarbonImmutable::setTestNow('2026-11-23T12:00:00Z');
        try {
            $responseA = $this->actingAsTenant($a['owner'], $a['tenant'])
                ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$a['branch']->public_id.'&date=2026-11-23&service_ids[]='.$a['service']->id);
            $responseB = $this->actingAsTenant($b['owner'], $b['tenant'])
                ->getJson($this->tenantPath($b['tenant'], 'availability/slots').'?branch_public_id='.$b['branch']->public_id.'&date=2026-11-23&service_ids[]='.$b['service']->id);
        } finally {
            CarbonImmutable::setTestNow();
        }

        $responseA->assertOk()->assertJsonPath('timezone', 'America/New_York');
        $responseB->assertOk()->assertJsonPath('timezone', 'America/Bogota');
        $this->assertSame('2026-11-23T14:00:00+00:00', $this->slotFromResponse($responseA)['start_at_utc']);
        $this->assertSame('2026-11-23T14:00:00+00:00', $this->slotFromResponse($responseB)['start_at_utc']);
    }
}
