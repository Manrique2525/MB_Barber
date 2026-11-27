<?php

namespace Tests\Feature\Agenda;

use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\Branch;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32BlockGAuditTest extends TestCase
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

    private function setupFixture(string $slug = 'alfa'): array
    {
        $tenant = $this->createTenant('Tenant '.ucfirst($slug), $slug);
        $owner = $this->createMember($tenant, 'owner');
        $data = $this->withTenant($tenant, function () use ($tenant) {
            $branch = Branch::factory()->for($tenant)->create(['timezone' => 'America/Santo_Domingo', 'is_active' => true]);
            $barber = Barber::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);

            return compact('branch', 'barber');
        });

        return array_merge(compact('tenant', 'owner'), $data);
    }

    public function test_booking_settings_mutation_creates_audit_log_with_tenant_actor_and_context(): void
    {
        $s = $this->setupFixture();
        $payload = [
            'slot_interval_minutes' => 20, 'min_booking_notice_minutes' => 60, 'max_booking_horizon_days' => 30,
            'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false,
            'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true,
        ];
        $this->actingAsTenant($s['owner'], $s['tenant'])->put($this->tenantPath($s['tenant'], 'booking-settings'), $payload)->assertRedirect();

        $log = AuditLog::query()->where('tenant_id', $s['tenant']->id)->where('action', 'booking_settings.saved')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($s['owner']->id, $log->user_id);
        $this->assertSame('booking_settings', $log->module);
        $this->assertSame('success', $log->result);
        $this->assertSame('global', data_get($log->context, 'scope'));
        $this->assertSame($s['tenant']->id, $log->tenant_id);
    }

    public function test_schedule_mutations_are_audited(): void
    {
        $s = $this->setupFixture();
        $this->actingAsTenant($s['owner'], $s['tenant'])->post($this->tenantPath($s['tenant'], 'barbers/'.$s['barber']->public_id.'/schedules'), [
            'branch_public_id' => $s['branch']->public_id, 'day_of_week' => 1, 'start_time_local' => '09:00', 'end_time_local' => '11:00', 'crosses_midnight' => false, 'is_active' => true,
        ])->assertRedirect();
        $schedule = $this->withTenant($s['tenant'], fn () => BarberSchedule::query()->firstOrFail());

        $this->actingAsTenant($s['owner'], $s['tenant'])->put($this->tenantPath($s['tenant'], 'barbers/'.$s['barber']->public_id.'/schedules/'.$schedule->public_id), [
            'branch_public_id' => $s['branch']->public_id, 'day_of_week' => 1, 'start_time_local' => '10:00', 'end_time_local' => '12:00', 'crosses_midnight' => false, 'is_active' => true,
        ])->assertRedirect();

        $this->actingAsTenant($s['owner'], $s['tenant'])->delete($this->tenantPath($s['tenant'], 'barbers/'.$s['barber']->public_id.'/schedules/'.$schedule->public_id))->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $s['tenant']->id, 'action' => 'barber_schedule.created', 'module' => 'barber_schedules', 'result' => 'success']);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $s['tenant']->id, 'action' => 'barber_schedule.updated', 'module' => 'barber_schedules', 'result' => 'success']);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $s['tenant']->id, 'action' => 'barber_schedule.deleted', 'module' => 'barber_schedules', 'result' => 'success']);
    }

    public function test_time_off_mutations_are_audited(): void
    {
        $s = $this->setupFixture();
        $this->actingAsTenant($s['owner'], $s['tenant'])->post($this->tenantPath($s['tenant'], 'barbers/'.$s['barber']->public_id.'/time-offs'), [
            'type' => 'day_off', 'start_at_local' => '2026-11-23 09:00', 'end_at_local' => '2026-11-23 11:00', 'local_timezone' => 'America/Santo_Domingo', 'reason' => 'Descanso',
        ])->assertRedirect();
        $timeOff = $this->withTenant($s['tenant'], fn () => BarberTimeOff::query()->firstOrFail());

        $this->actingAsTenant($s['owner'], $s['tenant'])->put($this->tenantPath($s['tenant'], 'barbers/'.$s['barber']->public_id.'/time-offs/'.$timeOff->public_id), [
            'type' => 'block', 'start_at_local' => '2026-11-23 10:00', 'end_at_local' => '2026-11-23 12:00', 'local_timezone' => 'America/Santo_Domingo', 'reason' => 'Bloqueo',
        ])->assertRedirect();
        $this->actingAsTenant($s['owner'], $s['tenant'])->delete($this->tenantPath($s['tenant'], 'barbers/'.$s['barber']->public_id.'/time-offs/'.$timeOff->public_id))->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $s['tenant']->id, 'action' => 'barber_time_off.created', 'module' => 'barber_time_offs']);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $s['tenant']->id, 'action' => 'barber_time_off.updated', 'module' => 'barber_time_offs']);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $s['tenant']->id, 'action' => 'barber_time_off.deleted', 'module' => 'barber_time_offs']);
    }

    public function test_failed_validation_does_not_create_success_audit_for_settings(): void
    {
        $s = $this->setupFixture();
        $countBefore = AuditLog::query()->where('tenant_id', $s['tenant']->id)->where('action', 'booking_settings.saved')->count();
        $this->actingAsTenant($s['owner'], $s['tenant'])->put($this->tenantPath($s['tenant'], 'booking-settings'), [
            'slot_interval_minutes' => 15, 'min_booking_notice_minutes' => -1, 'max_booking_horizon_days' => 0,
            'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false,
            'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true,
        ])->assertSessionHasErrors(['min_booking_notice_minutes', 'max_booking_horizon_days']);
        $countAfter = AuditLog::query()->where('tenant_id', $s['tenant']->id)->where('action', 'booking_settings.saved')->count();
        $this->assertSame($countBefore, $countAfter);
    }

    public function test_audit_logs_are_isolated_between_tenants(): void
    {
        $a = $this->setupFixture('alfa');
        $b = $this->setupFixture('beta');
        $payload = ['slot_interval_minutes' => 20, 'min_booking_notice_minutes' => 60, 'max_booking_horizon_days' => 30, 'cancellation_window_minutes' => 120, 'no_show_tolerance_minutes' => 15, 'allow_public_booking' => false, 'default_assignment_mode' => 'manual', 'allow_midnight_crossing' => false, 'is_active' => true];
        $this->actingAsTenant($a['owner'], $a['tenant'])->put($this->tenantPath($a['tenant'], 'booking-settings'), $payload)->assertRedirect();
        $this->actingAsTenant($b['owner'], $b['tenant'])->put($this->tenantPath($b['tenant'], 'booking-settings'), $payload)->assertRedirect();

        $this->actingAsTenant($a['owner'], $a['tenant'])->get($this->tenantPath($a['tenant'], 'audit'))->assertOk()
            ->assertInertia(fn ($page) => $page->component('App/Audit/Index')->where('available', true));
        $aLogs = AuditLog::query()->where('tenant_id', $a['tenant']->id)->pluck('tenant_id')->unique()->all();
        $this->assertSame([$a['tenant']->id], array_values($aLogs));
    }

    public function test_audit_routes_do_not_expose_update_or_delete(): void
    {
        $s = $this->setupFixture();
        $log = AuditLog::query()->create(['tenant_id' => $s['tenant']->id, 'user_id' => $s['owner']->id, 'action' => 'branch.created', 'module' => 'branches', 'result' => 'success', 'created_at' => now()]);
        $this->actingAsTenant($s['owner'], $s['tenant'])->put($this->tenantPath($s['tenant'], 'audit/'.$log->id), [])->assertNotFound();
        $this->actingAsTenant($s['owner'], $s['tenant'])->delete($this->tenantPath($s['tenant'], 'audit/'.$log->id))->assertNotFound();
        $this->assertFalse(Route::has('app.audit.update'));
        $this->assertFalse(Route::has('app.audit.destroy'));
    }

    public function test_user_without_audit_view_cannot_read_audit_index(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $staff = $this->createMember($tenant, 'staff');
        $this->actingAsTenant($staff, $tenant)->get($this->tenantPath($tenant, 'audit'))->assertForbidden();
    }
}
