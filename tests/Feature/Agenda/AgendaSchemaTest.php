<?php

namespace Tests\Feature\Agenda;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentStatusHistory;
use App\Models\Barber;
use App\Models\BarberBookingLock;
use App\Models\BarberSchedule;
use App\Models\BarberTimeOff;
use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AgendaSchemaTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_agenda_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasTable('booking_settings'));
        $this->assertTrue(Schema::hasTable('barber_schedules'));
        $this->assertTrue(Schema::hasTable('barber_time_offs'));
        $this->assertTrue(Schema::hasTable('barber_booking_locks'));
        $this->assertTrue(Schema::hasTable('appointments'));
        $this->assertTrue(Schema::hasTable('appointment_services'));
        $this->assertTrue(Schema::hasTable('appointment_status_histories'));

        $this->assertTrue(Schema::hasColumns('tenants', ['timezone']));
        $this->assertTrue(Schema::hasColumns('branches', ['timezone']));
        $this->assertTrue(Schema::hasColumns('services', ['buffer_before_minutes', 'buffer_after_minutes']));
        $this->assertTrue(Schema::hasColumns('appointments', [
            'public_id', 'tenant_id', 'branch_id', 'barber_id', 'customer_id', 'source', 'status',
            'start_at_utc', 'end_at_utc', 'occupied_start_at_utc', 'occupied_end_at_utc',
            'total_buffer_before_minutes', 'total_buffer_after_minutes', 'local_timezone',
        ]));
    }

    public function test_booking_settings_scope_key_enforces_single_tenant_default_and_branch_override(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);

        BookingSetting::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => null]);
        $this->expectException(QueryException::class);
        BookingSetting::factory()->create(['tenant_id' => $tenant->id, 'branch_id' => null]);
    }

    public function test_booking_settings_allows_single_override_per_branch(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);

        BookingSetting::factory()->forBranch($branch)->create();
        $this->expectException(QueryException::class);
        BookingSetting::factory()->forBranch($branch)->create();
    }

    public function test_tenant_safe_foreign_keys_reject_cross_tenant_appointment_references(): void
    {
        $tenantA = $this->createTenant('A', 'tenant-a');
        $tenantB = $this->createTenant('B', 'tenant-b');

        $branchA = Branch::factory()->create(['tenant_id' => $tenantA->id]);
        $barberA = Barber::factory()->create(['tenant_id' => $tenantA->id]);
        $customerA = Customer::factory()->create(['tenant_id' => $tenantA->id]);

        $branchB = Branch::factory()->create(['tenant_id' => $tenantB->id]);
        $barberB = Barber::factory()->create(['tenant_id' => $tenantB->id]);
        $customerB = Customer::factory()->create(['tenant_id' => $tenantB->id]);

        $this->expectException(QueryException::class);
        Appointment::query()->withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenantA->id,
            'branch_id' => $branchB->id,
            'barber_id' => $barberA->id,
            'customer_id' => $customerA->id,
            'source' => Appointment::SOURCE_PANEL_ADMIN,
            'status' => Appointment::STATUS_PENDING,
            'start_at_utc' => now()->utc()->addDay(),
            'end_at_utc' => now()->utc()->addDay()->addMinutes(30),
            'occupied_start_at_utc' => now()->utc()->addDay(),
            'occupied_end_at_utc' => now()->utc()->addDay()->addMinutes(30),
            'local_timezone' => 'UTC',
            'total_duration_minutes' => 30,
            'currency_code' => 'MXN',
        ]);
    }

    public function test_appointment_service_snapshots_persist_independently_from_service_changes(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $service = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'duration_minutes' => 30,
            'price_minor' => 10000,
            'buffer_before_minutes' => 5,
            'buffer_after_minutes' => 10,
        ]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'customer_id' => $customer->id,
        ]);

        $item = AppointmentService::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'duration_minutes_snapshot' => 30,
            'price_minor_snapshot' => 10000,
            'buffer_before_minutes_snapshot' => 5,
            'buffer_after_minutes_snapshot' => 10,
        ]);

        $service->update([
            'duration_minutes' => 45,
            'price_minor' => 20000,
            'buffer_before_minutes' => 0,
            'buffer_after_minutes' => 0,
            'name' => 'Servicio modificado',
        ]);

        $item->refresh();
        $this->assertSame(30, $item->duration_minutes_snapshot);
        $this->assertSame(10000, $item->price_minor_snapshot);
        $this->assertSame(5, $item->buffer_before_minutes_snapshot);
        $this->assertSame(10, $item->buffer_after_minutes_snapshot);
        $this->assertNotSame('Servicio modificado', $item->service_name_snapshot);
    }

    public function test_appointment_status_history_can_be_persisted(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);
        $appointment = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'customer_id' => null,
        ]);

        $history = AppointmentStatusHistory::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'from_status' => null,
            'to_status' => Appointment::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('appointment_status_histories', ['id' => $history->id, 'to_status' => Appointment::STATUS_PENDING]);
    }

    public function test_barber_booking_lock_is_unique_per_tenant_and_barber(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);

        BarberBookingLock::factory()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id]);
        $this->expectException(QueryException::class);
        BarberBookingLock::factory()->create(['tenant_id' => $tenant->id, 'barber_id' => $barber->id]);
    }

    public function test_schedule_and_time_off_accept_tenant_scoped_relations(): void
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $barber = Barber::factory()->create(['tenant_id' => $tenant->id]);

        $schedule = BarberSchedule::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'barber_id' => $barber->id,
            'day_of_week' => 1,
        ]);
        $timeOff = BarberTimeOff::factory()->forBranch($branch)->create([
            'tenant_id' => $tenant->id,
            'barber_id' => $barber->id,
        ]);

        $this->assertTrue($schedule->exists);
        $this->assertTrue($timeOff->exists);
    }
}
