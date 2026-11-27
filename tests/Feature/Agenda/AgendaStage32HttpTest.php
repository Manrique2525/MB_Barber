<?php

namespace Tests\Feature\Agenda;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaStage32HttpTest extends TestCase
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
    private function setupTenant(string $slug = 'alfa'): array
    {
        $tenant = $this->createTenant('Tenant '.ucfirst($slug), $slug);
        $owner = $this->createMember($tenant, 'owner');
        $admin = $this->createMember($tenant, 'admin');
        $staff = $this->createMember($tenant, 'staff');
        $barberUser = $this->createMember($tenant, 'barber');

        $data = $this->withTenant($tenant, function () use ($tenant, $barberUser) {
            $branch = Branch::factory()->for($tenant)->create(['timezone' => 'America/Santo_Domingo', 'is_active' => true]);
            $barber = Barber::factory()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $barberUser->id,
                'is_active' => true,
                'first_name' => 'Juan',
                'last_name' => 'Perez',
            ]);
            $service = Service::factory()->for($tenant)->create([
                'name' => 'Corte',
                'duration_minutes' => 30,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 10,
                'is_active' => true,
                'price_minor' => 1000,
            ]);

            return compact('branch', 'barber', 'service');
        });

        return array_merge(compact('tenant', 'owner', 'admin', 'staff', 'barberUser'), $data);
    }

    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'slot_interval_minutes' => 15,
            'min_booking_notice_minutes' => 120,
            'max_booking_horizon_days' => 60,
            'cancellation_window_minutes' => 120,
            'no_show_tolerance_minutes' => 15,
            'allow_public_booking' => false,
            'default_assignment_mode' => 'manual',
            'allow_midnight_crossing' => false,
            'is_active' => true,
        ], $overrides);
    }

    public function test_owner_can_view_and_update_booking_settings_global_and_branch(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch] = $this->setupTenant();
        $this->actingAsTenant($owner, $tenant)
            ->get($this->tenantPath($tenant, 'booking-settings'))
            ->assertOk();

        $this->put($this->tenantPath($tenant, 'booking-settings'), $this->validSettings(['slot_interval_minutes' => 20]))
            ->assertRedirect();

        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('booking_settings', [
            'tenant_id' => $tenant->id, 'branch_id' => null, 'slot_interval_minutes' => 20,
        ]));

        $this->put($this->tenantPath($tenant, 'booking-settings/branches/'.$branch->public_id), $this->validSettings(['slot_interval_minutes' => 30]))
            ->assertRedirect();

        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('booking_settings', [
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'slot_interval_minutes' => 30,
        ]));
    }

    public function test_admin_with_explicit_permission_can_manage_booking_settings(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->setupTenant();
        $role = Role::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('slug', 'admin')->firstOrFail();
        $role->permissions()->syncWithoutDetaching(Permission::query()->whereIn('slug', ['booking_settings.view', 'booking_settings.manage'])->pluck('id'));

        $this->actingAsTenant($admin, $tenant)->get($this->tenantPath($tenant, 'booking-settings'))->assertOk();
        $this->put($this->tenantPath($tenant, 'booking-settings'), $this->validSettings(['slot_interval_minutes' => 10]))->assertRedirect();
    }

    public function test_admin_without_permission_gets_403_on_booking_settings(): void
    {
        ['tenant' => $tenant, 'admin' => $admin] = $this->setupTenant();
        $role = Role::query()->withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('slug', 'admin')->firstOrFail();
        $role->permissions()->detach(Permission::query()->whereIn('slug', ['booking_settings.view', 'booking_settings.manage'])->pluck('id'));

        $this->actingAsTenant($admin, $tenant)->get($this->tenantPath($tenant, 'booking-settings'))->assertForbidden();
        $this->put($this->tenantPath($tenant, 'booking-settings'), $this->validSettings())->assertForbidden();
    }

    public function test_staff_without_admin_permission_cannot_modify_booking_settings(): void
    {
        ['tenant' => $tenant, 'staff' => $staff] = $this->setupTenant();
        $this->actingAsTenant($staff, $tenant)->put($this->tenantPath($tenant, 'booking-settings'), $this->validSettings())->assertForbidden();
    }

    public function test_tenant_cannot_access_other_tenant_booking_settings_or_branch(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');

        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->get('/app/'.$b['tenant']->slug.'/booking-settings')
            ->assertForbidden();

        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->put($this->tenantPath($a['tenant'], 'booking-settings/branches/'.$b['branch']->public_id), $this->validSettings())
            ->assertNotFound();
    }

    public function test_cannot_manipulate_tenant_id_from_frontend(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');

        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->put($this->tenantPath($a['tenant'], 'booking-settings'), $this->validSettings(['tenant_id' => $b['tenant']->id]))
            ->assertRedirect();

        $this->withTenant($b['tenant'], fn () => $this->assertDatabaseMissing('booking_settings', ['tenant_id' => $b['tenant']->id]));
        $this->withTenant($a['tenant'], fn () => $this->assertDatabaseHas('booking_settings', ['tenant_id' => $a['tenant']->id, 'branch_id' => null]));
    }

    public function test_cannot_register_time_off_for_barber_of_other_tenant(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');

        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->post($this->tenantPath($a['tenant'], 'barbers/'.$b['barber']->public_id.'/time-offs'), [
                'type' => 'day_off',
                'start_at_local' => '2026-12-01 09:00:00',
                'end_at_local' => '2026-12-01 10:00:00',
                'local_timezone' => 'America/Santo_Domingo',
            ])->assertNotFound();
    }

    public function test_cannot_consume_other_tenant_branch_in_availability(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');

        $this->actingAsTenant($a['owner'], $a['tenant'])
            ->getJson($this->tenantPath($a['tenant'], 'availability/slots').'?branch_public_id='.$b['branch']->public_id.'&date=2026-11-23&service_ids[]='.$a['service']->id)
            ->assertNotFound();
    }

    public function test_availability_does_not_expose_private_appointment_fields(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber, 'service' => $service] = $this->setupTenant();
        $this->withTenant($tenant, function () use ($tenant, $branch, $barber) {
            BarberSchedule::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id, 'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true]);
            Appointment::query()->withoutGlobalScope('tenant')->create([
                'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'barber_id' => $barber->id, 'customer_id' => null,
                'status' => Appointment::STATUS_CONFIRMED, 'source' => Appointment::SOURCE_PANEL_ADMIN,
                'local_timezone' => 'America/Santo_Domingo', 'start_at_utc' => '2026-11-23 14:00:00', 'end_at_utc' => '2026-11-23 14:30:00',
                'occupied_start_at_utc' => '2026-11-23 14:00:00', 'occupied_end_at_utc' => '2026-11-23 14:30:00',
                'total_duration_minutes' => 30, 'total_buffer_before_minutes' => 0, 'total_buffer_after_minutes' => 0,
                'total_price_minor' => 1000, 'currency_code' => 'DOP', 'notes' => 'SECRETO',
            ]);
        });
        CarbonImmutable::setTestNow('2026-11-23T08:00:00Z');
        $response = $this->actingAsTenant($owner, $tenant)
            ->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id);
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringNotContainsString('SECRETO', $content);
        $this->assertStringNotContainsString('customer', strtolower($content));
        $this->assertStringNotContainsString('notes', strtolower($content));
        CarbonImmutable::setTestNow();
    }

    public function test_schedule_crud_and_overlap_validation(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch, 'barber' => $barber] = $this->setupTenant();
        $this->actingAsTenant($owner, $tenant);
        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'), [
            'branch_public_id' => $branch->public_id, 'day_of_week' => 1, 'start_time_local' => '09:00', 'end_time_local' => '17:00', 'crosses_midnight' => false, 'is_active' => true,
        ])->assertRedirect();

        $schedule = $this->withTenant($tenant, fn () => BarberSchedule::query()->firstOrFail());
        $this->put($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules/'.$schedule->public_id), [
            'start_time_local' => '10:00', 'end_time_local' => '18:00',
        ])->assertRedirect();
        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('barber_schedules', ['id' => $schedule->id, 'start_time_local' => '10:00:00']));

        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'), [
            'branch_public_id' => $branch->public_id, 'day_of_week' => 1, 'start_time_local' => '11:00', 'end_time_local' => '12:00', 'crosses_midnight' => false, 'is_active' => true,
        ])->assertSessionHasErrors();

        $this->delete($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules/'.$schedule->public_id))->assertRedirect();
        $this->withTenant($tenant, fn () => $this->assertDatabaseMissing('barber_schedules', ['id' => $schedule->id]));
    }

    public function test_time_off_crud_and_validation(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'barber' => $barber, 'branch' => $branch] = $this->setupTenant();
        $this->actingAsTenant($owner, $tenant);
        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs'), [
            'branch_public_id' => $branch->public_id, 'type' => 'vacation', 'start_at_local' => '2026-12-01 09:00:00', 'end_at_local' => '2026-12-01 18:00:00', 'local_timezone' => 'America/Santo_Domingo', 'reason' => 'Vacaciones',
        ])->assertRedirect();

        $timeOff = $this->withTenant($tenant, fn () => BarberTimeOff::query()->firstOrFail());
        $this->put($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs/'.$timeOff->public_id), ['reason' => 'Actualizado'])->assertRedirect();
        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('barber_time_offs', ['id' => $timeOff->id, 'reason' => 'Actualizado']));

        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs'), [
            'type' => 'day_off', 'start_at_local' => '2026-12-02 10:00:00', 'end_at_local' => '2026-12-02 09:00:00', 'local_timezone' => 'America/Santo_Domingo',
        ])->assertSessionHasErrors();

        $this->delete($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs/'.$timeOff->public_id))->assertRedirect();
        $this->withTenant($tenant, fn () => $this->assertDatabaseMissing('barber_time_offs', ['id' => $timeOff->id]));
    }

    public function test_barber_view_own_can_only_access_own_availability_schedules_and_time_offs(): void
    {
        ['tenant' => $tenant, 'barber' => $barber, 'barberUser' => $barberUser, 'branch' => $branch, 'service' => $service] = $this->setupTenant();
        $other = $this->withTenant($tenant, fn () => Barber::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true, 'first_name' => 'Otro', 'last_name' => 'Barbero']));
        $this->withTenant($tenant, function () use ($tenant, $barber, $other, $branch) {
            BarberSchedule::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id, 'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true]);
            BarberSchedule::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $other->id, 'branch_id' => $branch->id, 'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true]);
            BarberTimeOff::query()->create(['tenant_id' => $tenant->id, 'barber_id' => $other->id, 'branch_id' => $branch->id, 'type' => 'day_off', 'start_at_utc' => '2026-12-01T13:00:00Z', 'end_at_utc' => '2026-12-01T14:00:00Z', 'local_timezone' => 'America/Santo_Domingo']);
        });
        $this->actingAsTenant($barberUser, $tenant);

        $this->get($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'))->assertOk();
        $this->get($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/schedules'))->assertForbidden();
        $this->get($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/time-offs'))->assertForbidden();
        $this->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&barber_public_id='.$other->public_id.'&date=2026-11-23&service_ids[]='.$service->id)->assertForbidden();
        $this->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id)->assertOk()->assertJsonCount(1, 'barbers')->assertJsonPath('barbers.0.public_id', $barber->public_id);
    }

    public function test_barber_view_own_without_linked_barber_is_denied_safely(): void
    {
        ['tenant' => $tenant, 'branch' => $branch, 'service' => $service] = $this->setupTenant();
        $orphan = $this->createMember($tenant, 'barber');
        $this->actingAsTenant($orphan, $tenant);
        $this->getJson($this->tenantPath($tenant, 'availability/slots').'?branch_public_id='.$branch->public_id.'&date=2026-11-23&service_ids[]='.$service->id)->assertForbidden();
    }

    public function test_booking_settings_mutations_write_audit_logs(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'branch' => $branch] = $this->setupTenant();
        $this->actingAsTenant($owner, $tenant);
        $this->put($this->tenantPath($tenant, 'booking-settings'), $this->validSettings(['slot_interval_minutes' => 20]))->assertRedirect();
        $this->put($this->tenantPath($tenant, 'booking-settings/branches/'.$branch->public_id), $this->validSettings(['slot_interval_minutes' => 30]))->assertRedirect();
        $this->withTenant($tenant, function () use ($tenant, $branch) {
            $this->assertDatabaseHas('audit_logs', ['tenant_id' => $tenant->id, 'action' => 'booking_settings.saved', 'module' => 'booking_settings']);
            $log = AuditLog::query()->where('tenant_id', $tenant->id)->where('action', 'booking_settings.saved')->where('context->scope', 'branch')->first();
            $this->assertNotNull($log);
            $this->assertSame($branch->public_id, $log->context['branch_public_id'] ?? null);
        });
    }

    public function test_schedule_and_time_off_mutations_write_audit_logs(): void
    {
        ['tenant' => $tenant, 'owner' => $owner, 'barber' => $barber, 'branch' => $branch] = $this->setupTenant();
        $this->actingAsTenant($owner, $tenant);
        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'), ['branch_public_id' => $branch->public_id, 'day_of_week' => 1, 'start_time_local' => '09:00', 'end_time_local' => '17:00', 'crosses_midnight' => false, 'is_active' => true])->assertRedirect();
        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs'), ['branch_public_id' => $branch->public_id, 'type' => 'vacation', 'start_at_local' => '2026-12-01 09:00:00', 'end_at_local' => '2026-12-01 18:00:00', 'local_timezone' => 'America/Santo_Domingo'])->assertRedirect();
        $this->withTenant($tenant, function () use ($tenant) {
            $this->assertDatabaseHas('audit_logs', ['tenant_id' => $tenant->id, 'action' => 'barber_schedule.created', 'module' => 'barber_schedules']);
            $this->assertDatabaseHas('audit_logs', ['tenant_id' => $tenant->id, 'action' => 'barber_time_off.created', 'module' => 'barber_time_offs']);
        });
    }

    public function test_cannot_manipulate_other_tenant_branch_in_schedule_or_time_off(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');
        $this->actingAsTenant($a['owner'], $a['tenant']);
        $this->post($this->tenantPath($a['tenant'], 'barbers/'.$a['barber']->public_id.'/schedules'), ['branch_public_id' => $b['branch']->public_id, 'day_of_week' => 1, 'start_time_local' => '09:00', 'end_time_local' => '17:00', 'crosses_midnight' => false, 'is_active' => true])->assertSessionHasErrors('branch_public_id');
        $this->post($this->tenantPath($a['tenant'], 'barbers/'.$a['barber']->public_id.'/time-offs'), ['branch_public_id' => $b['branch']->public_id, 'type' => 'vacation', 'start_at_local' => '2026-12-01 09:00:00', 'end_at_local' => '2026-12-01 18:00:00', 'local_timezone' => 'America/Santo_Domingo'])->assertSessionHasErrors('branch_public_id');
    }

    public function test_barber_view_own_cannot_create_update_or_delete_own_schedule(): void
    {
        ['tenant' => $tenant, 'barber' => $barber, 'barberUser' => $barberUser, 'branch' => $branch] = $this->setupTenant();
        $schedule = $this->withTenant($tenant, fn () => BarberSchedule::query()->create([
            'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
            'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00',
            'crosses_midnight' => false, 'is_active' => true,
        ]));
        $this->actingAsTenant($barberUser, $tenant);

        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'), [
            'branch_public_id' => $branch->public_id, 'day_of_week' => 2, 'start_time_local' => '09:00', 'end_time_local' => '17:00', 'crosses_midnight' => false, 'is_active' => true,
        ])->assertForbidden();
        $this->withTenant($tenant, fn () => $this->assertDatabaseCount('barber_schedules', 1));

        $this->put($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules/'.$schedule->public_id), [
            'start_time_local' => '10:00', 'end_time_local' => '11:00',
        ])->assertForbidden();
        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('barber_schedules', ['id' => $schedule->id, 'start_time_local' => '09:00:00']));

        $this->delete($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules/'.$schedule->public_id))->assertForbidden();
        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('barber_schedules', ['id' => $schedule->id]));
    }

    public function test_barber_view_own_cannot_create_update_or_delete_own_time_off(): void
    {
        ['tenant' => $tenant, 'barber' => $barber, 'barberUser' => $barberUser, 'branch' => $branch] = $this->setupTenant();
        $timeOff = $this->withTenant($tenant, fn () => BarberTimeOff::query()->create([
            'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
            'type' => 'vacation', 'start_at_utc' => '2026-12-01T13:00:00Z', 'end_at_utc' => '2026-12-01T14:00:00Z',
            'local_timezone' => 'America/Santo_Domingo', 'reason' => 'Original',
        ]));
        $this->actingAsTenant($barberUser, $tenant);

        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs'), [
            'branch_public_id' => $branch->public_id, 'type' => 'day_off', 'start_at_local' => '2026-12-02 09:00:00', 'end_at_local' => '2026-12-02 10:00:00', 'local_timezone' => 'America/Santo_Domingo',
        ])->assertForbidden();
        $this->withTenant($tenant, fn () => $this->assertDatabaseCount('barber_time_offs', 1));

        $this->put($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs/'.$timeOff->public_id), ['reason' => 'Manipulado'])->assertForbidden();
        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('barber_time_offs', ['id' => $timeOff->id, 'reason' => 'Original']));

        $this->delete($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs/'.$timeOff->public_id))->assertForbidden();
        $this->withTenant($tenant, fn () => $this->assertDatabaseHas('barber_time_offs', ['id' => $timeOff->id]));
    }

    public function test_barber_view_own_cannot_mutate_other_barber_resources(): void
    {
        ['tenant' => $tenant, 'barberUser' => $barberUser, 'branch' => $branch] = $this->setupTenant();
        $other = $this->withTenant($tenant, fn () => Barber::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]));
        $schedule = $this->withTenant($tenant, fn () => BarberSchedule::query()->create([
            'tenant_id' => $tenant->id, 'barber_id' => $other->id, 'branch_id' => $branch->id,
            'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true,
        ]));
        $timeOff = $this->withTenant($tenant, fn () => BarberTimeOff::query()->create([
            'tenant_id' => $tenant->id, 'barber_id' => $other->id, 'branch_id' => $branch->id,
            'type' => 'day_off', 'start_at_utc' => '2026-12-01T13:00:00Z', 'end_at_utc' => '2026-12-01T14:00:00Z', 'local_timezone' => 'America/Santo_Domingo',
        ]));
        $this->actingAsTenant($barberUser, $tenant);

        $this->post($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/schedules'), ['branch_public_id' => $branch->public_id, 'day_of_week' => 2, 'start_time_local' => '09:00', 'end_time_local' => '10:00', 'crosses_midnight' => false, 'is_active' => true])->assertForbidden();
        $this->put($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/schedules/'.$schedule->public_id), ['start_time_local' => '10:00'])->assertForbidden();
        $this->delete($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/schedules/'.$schedule->public_id))->assertForbidden();
        $this->post($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/time-offs'), ['branch_public_id' => $branch->public_id, 'type' => 'day_off', 'start_at_local' => '2026-12-03 09:00:00', 'end_at_local' => '2026-12-03 10:00:00', 'local_timezone' => 'America/Santo_Domingo'])->assertForbidden();
        $this->put($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/time-offs/'.$timeOff->public_id), ['reason' => 'X'])->assertForbidden();
        $this->delete($this->tenantPath($tenant, 'barbers/'.$other->public_id.'/time-offs/'.$timeOff->public_id))->assertForbidden();

        $this->withTenant($tenant, function () use ($schedule, $timeOff) {
            $this->assertDatabaseHas('barber_schedules', ['id' => $schedule->id, 'start_time_local' => '09:00:00']);
            $this->assertDatabaseHas('barber_time_offs', ['id' => $timeOff->id, 'reason' => null]);
            $this->assertDatabaseCount('barber_schedules', 1);
            $this->assertDatabaseCount('barber_time_offs', 1);
        });
    }

    public function test_view_own_without_linked_barber_cannot_access_own_resources(): void
    {
        ['tenant' => $tenant, 'barber' => $barber, 'branch' => $branch] = $this->setupTenant();
        $orphan = $this->createMember($tenant, 'barber');
        $schedule = $this->withTenant($tenant, fn () => BarberSchedule::query()->create([
            'tenant_id' => $tenant->id, 'barber_id' => $barber->id, 'branch_id' => $branch->id,
            'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true,
        ]));
        $this->actingAsTenant($orphan, $tenant);

        $this->get($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'))->assertForbidden();
        $this->get($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/time-offs'))->assertForbidden();
        $this->post($this->tenantPath($tenant, 'barbers/'.$barber->public_id.'/schedules'), ['branch_public_id' => $branch->public_id, 'day_of_week' => 2, 'start_time_local' => '09:00', 'end_time_local' => '10:00', 'crosses_midnight' => false, 'is_active' => true])->assertForbidden();
        $this->withTenant($tenant, fn () => $this->assertDatabaseCount('barber_schedules', 1));
    }

    public function test_barber_role_cannot_modify_booking_settings(): void
    {
        ['tenant' => $tenant, 'barberUser' => $barberUser] = $this->setupTenant();
        $this->actingAsTenant($barberUser, $tenant);
        $this->get($this->tenantPath($tenant, 'booking-settings'))->assertForbidden();
        $this->put($this->tenantPath($tenant, 'booking-settings'), $this->validSettings())->assertForbidden();
    }

    public function test_cannot_access_other_tenant_schedule_or_time_off_resource(): void
    {
        $a = $this->setupTenant('alfa');
        $b = $this->setupTenant('beta');
        $bSchedule = $this->withTenant($b['tenant'], fn () => BarberSchedule::query()->create([
            'tenant_id' => $b['tenant']->id, 'barber_id' => $b['barber']->id, 'branch_id' => $b['branch']->id,
            'day_of_week' => 1, 'start_time_local' => '09:00:00', 'end_time_local' => '12:00:00', 'crosses_midnight' => false, 'is_active' => true,
        ]));
        $bTimeOff = $this->withTenant($b['tenant'], fn () => BarberTimeOff::query()->create([
            'tenant_id' => $b['tenant']->id, 'barber_id' => $b['barber']->id, 'branch_id' => $b['branch']->id,
            'type' => 'day_off', 'start_at_utc' => '2026-12-01T13:00:00Z', 'end_at_utc' => '2026-12-01T14:00:00Z', 'local_timezone' => 'America/Santo_Domingo',
        ]));

        $this->actingAsTenant($a['owner'], $a['tenant']);
        $this->get($this->tenantPath($a['tenant'], 'barbers/'.$b['barber']->public_id.'/schedules'))->assertNotFound();
        $this->get($this->tenantPath($a['tenant'], 'barbers/'.$b['barber']->public_id.'/time-offs'))->assertNotFound();
        $this->put($this->tenantPath($a['tenant'], 'barbers/'.$b['barber']->public_id.'/schedules/'.$bSchedule->public_id), ['start_time_local' => '10:00'])->assertNotFound();
        $this->delete($this->tenantPath($a['tenant'], 'barbers/'.$b['barber']->public_id.'/schedules/'.$bSchedule->public_id))->assertNotFound();
        $this->put($this->tenantPath($a['tenant'], 'barbers/'.$b['barber']->public_id.'/time-offs/'.$bTimeOff->public_id), ['reason' => 'X'])->assertNotFound();
        $this->delete($this->tenantPath($a['tenant'], 'barbers/'.$b['barber']->public_id.'/time-offs/'.$bTimeOff->public_id))->assertNotFound();

        $this->withTenant($b['tenant'], function () use ($bSchedule, $bTimeOff) {
            $this->assertDatabaseHas('barber_schedules', ['id' => $bSchedule->id, 'start_time_local' => '09:00:00']);
            $this->assertDatabaseHas('barber_time_offs', ['id' => $bTimeOff->id]);
        });
    }
}
