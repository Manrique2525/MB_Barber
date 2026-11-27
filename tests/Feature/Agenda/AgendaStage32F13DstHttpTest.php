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
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32F13DstHttpTest extends TestCase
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
    private function setupTenant(string $slug, ?string $branchTimezone = 'America/New_York'): array
    {
        $tenant = $this->createTenant('Tenant '.ucfirst($slug), $slug);
        $tenant->timezone = 'America/New_York';
        $tenant->save();
        $owner = $this->createMember($tenant, 'owner');
        $barberUser = $this->createMember($tenant, 'barber');

        return $this->withTenant($tenant, function () use ($tenant, $owner, $barberUser, $branchTimezone) {
            $branch = Branch::factory()->for($tenant)->create([
                'timezone' => $branchTimezone,
                'is_active' => true,
            ]);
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

    private function configureSettings(array $setup): void
    {
        $this->withTenant($setup['tenant'], function () use ($setup) {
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
        });
    }

    private function addSchedule(array $setup, string $start, string $end, int $dayOfWeek = 1): void
    {
        $this->withTenant($setup['tenant'], function () use ($setup, $start, $end, $dayOfWeek) {
            BarberSchedule::query()->create([
                'tenant_id' => $setup['tenant']->id,
                'barber_id' => $setup['barber']->id,
                'branch_id' => $setup['branch']->id,
                'day_of_week' => $dayOfWeek,
                'start_time_local' => $start,
                'end_time_local' => $end,
                'crosses_midnight' => false,
                'is_active' => true,
            ]);
        });
    }

    /** @param array<string,mixed> $extra */
    private function availabilityUrl(array $setup, string $date, array $extra = []): string
    {
        return $this->tenantPath($setup['tenant'], 'availability/slots').'?'.http_build_query(array_merge([
            'branch_public_id' => $setup['branch']->public_id,
            'date' => $date,
            'service_ids' => [$setup['service']->id],
        ], $extra));
    }

    private function assertSafeDstValidation(TestResponse $response): void
    {
        $response->assertStatus(422)->assertJsonValidationErrors('date');
        $json = $response->json();
        $this->assertIsArray($json);
        foreach (['exception', 'trace', 'file', 'line'] as $key) {
            $this->assertArrayNotHasKey($key, $json);
        }
        $body = (string) $response->getContent();
        foreach (['InvalidArgumentException', 'TenantTimezoneResolver', 'AppointmentAvailabilityService', 'SQLSTATE', '#0 '] as $needle) {
            $this->assertStringNotContainsString($needle, $body);
        }
    }

    /** @return array<string,mixed> */
    private function slotByLocal(TestResponse $response, string $local): array
    {
        $slots = $response->json('barbers.0.slots') ?? [];
        foreach ($slots as $slot) {
            if (($slot['start_local'] ?? null) === $local) {
                return $slot;
            }
        }
        $this->fail("No se encontró slot con start_local={$local}");
    }

    public function test_nonexistent_dst_time_with_branch_override_is_rejected_as_validation_error(): void
    {
        $setup = $this->setupTenant('alfa', 'America/New_York');
        $this->configureSettings($setup);
        $this->addSchedule($setup, '02:30:00', '03:30:00', 7);

        CarbonImmutable::setTestNow('2026-03-01T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->availabilityUrl($setup, '2026-03-08'));
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSafeDstValidation($response);
        $this->assertNull($response->json('timezone'));
        $this->assertNull($response->json('barbers'));
    }

    public function test_ambiguous_dst_time_with_branch_override_is_rejected_without_selection(): void
    {
        $setup = $this->setupTenant('alfa', 'America/New_York');
        $this->configureSettings($setup);
        $this->addSchedule($setup, '01:30:00', '03:30:00', 7);

        CarbonImmutable::setTestNow('2026-10-25T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->availabilityUrl($setup, '2026-11-01', ['dst' => 'true']));
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSafeDstValidation($response);
        $this->assertNull($response->json('timezone'));
        $this->assertNull($response->json('barbers'));
    }

    public function test_ambiguous_dst_rejection_does_not_depend_on_server_timezone(): void
    {
        $setup = $this->setupTenant('alfa', 'America/New_York');
        $this->configureSettings($setup);
        $this->addSchedule($setup, '01:30:00', '03:30:00', 7);

        $previousPhpTimezone = date_default_timezone_get();
        $previousAppTimezone = config('app.timezone');
        date_default_timezone_set('Pacific/Kiritimati');
        config(['app.timezone' => 'Pacific/Kiritimati']);
        CarbonImmutable::setTestNow('2026-10-25T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->availabilityUrl($setup, '2026-11-01'));
        } finally {
            CarbonImmutable::setTestNow();
            date_default_timezone_set($previousPhpTimezone);
            config(['app.timezone' => $previousAppTimezone]);
        }

        $this->assertSafeDstValidation($response);
        $this->assertNull($response->json('timezone'));
    }

    public function test_nonexistent_dst_time_is_detected_with_inherited_tenant_timezone(): void
    {
        $setup = $this->setupTenant('alfa', null);
        $this->configureSettings($setup);
        $this->addSchedule($setup, '02:30:00', '03:30:00', 7);

        CarbonImmutable::setTestNow('2026-03-01T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->availabilityUrl($setup, '2026-03-08'));
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSafeDstValidation($response);
        $this->assertNull($response->json('timezone'));
    }

    public function test_ambiguous_dst_time_is_detected_with_inherited_tenant_timezone(): void
    {
        $setup = $this->setupTenant('alfa', null);
        $this->configureSettings($setup);
        $this->addSchedule($setup, '01:30:00', '03:30:00', 7);

        CarbonImmutable::setTestNow('2026-10-25T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->availabilityUrl($setup, '2026-11-01'));
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSafeDstValidation($response);
        $this->assertNull($response->json('timezone'));
    }

    public function test_valid_local_times_around_spring_forward_keep_contract(): void
    {
        $setup = $this->setupTenant('alfa', 'America/New_York');
        $this->configureSettings($setup);
        $this->addSchedule($setup, '01:00:00', '01:30:00', 7);
        $this->addSchedule($setup, '03:30:00', '04:00:00', 7);

        CarbonImmutable::setTestNow('2026-03-01T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->availabilityUrl($setup, '2026-03-08'));
        } finally {
            CarbonImmutable::setTestNow();
        }

        $response->assertOk()
            ->assertJsonPath('date', '2026-03-08')
            ->assertJsonPath('timezone', 'America/New_York');
        $this->assertSame('2026-03-08T06:00:00+00:00', $this->slotByLocal($response, '01:00')['start_at_utc']);
        $this->assertSame('2026-03-08T07:30:00+00:00', $this->slotByLocal($response, '03:30')['start_at_utc']);
    }

    public function test_valid_local_times_around_fall_back_keep_contract(): void
    {
        $setup = $this->setupTenant('alfa', 'America/New_York');
        $this->configureSettings($setup);
        $this->addSchedule($setup, '00:00:00', '00:30:00', 7);
        $this->addSchedule($setup, '03:30:00', '04:00:00', 7);

        CarbonImmutable::setTestNow('2026-10-25T12:00:00Z');
        try {
            $response = $this->actingAsTenant($setup['owner'], $setup['tenant'])
                ->getJson($this->availabilityUrl($setup, '2026-11-01'));
        } finally {
            CarbonImmutable::setTestNow();
        }

        $response->assertOk()
            ->assertJsonPath('date', '2026-11-01')
            ->assertJsonPath('timezone', 'America/New_York');
        $this->assertSame('2026-11-01T04:00:00+00:00', $this->slotByLocal($response, '00:00')['start_at_utc']);
        $this->assertSame('2026-11-01T08:30:00+00:00', $this->slotByLocal($response, '03:30')['start_at_utc']);
    }

    public function test_dst_error_from_one_tenant_does_not_leak_into_another_tenant_response(): void
    {
        $a = $this->setupTenant('alfa', null);
        $b = $this->setupTenant('beta', 'America/New_York');
        $this->configureSettings($a);
        $this->configureSettings($b);
        $this->addSchedule($a, '02:30:00', '03:30:00', 7);
        $this->addSchedule($b, '09:00:00', '10:00:00', 7);

        CarbonImmutable::setTestNow('2026-03-01T12:00:00Z');
        try {
            $responseA = $this->actingAsTenant($a['owner'], $a['tenant'])
                ->getJson($this->availabilityUrl($a, '2026-03-08'));
            $responseB = $this->actingAsTenant($b['owner'], $b['tenant'])
                ->getJson($this->availabilityUrl($b, '2026-03-08'));
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSafeDstValidation($responseA);
        $responseB->assertOk()
            ->assertJsonPath('date', '2026-03-08')
            ->assertJsonPath('timezone', 'America/New_York');
        $this->assertSame('2026-03-08T13:00:00+00:00', $this->slotByLocal($responseB, '09:00')['start_at_utc']);
        $this->assertStringNotContainsString($a['branch']->public_id, (string) $responseB->getContent());
    }
}
