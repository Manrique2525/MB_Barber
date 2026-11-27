<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Appointment> */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        $start = now()->utc()->addDay()->setTime(10, 0, 0);
        $end = $start->copy()->addMinutes(30);

        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'barber_id' => Barber::factory(),
            'customer_id' => Customer::factory(),
            'created_by_user_id' => null,
            'created_by_type' => 'user',
            'source' => Appointment::SOURCE_PANEL_ADMIN,
            'status' => Appointment::STATUS_PENDING,
            'start_at_utc' => $start,
            'end_at_utc' => $end,
            'occupied_start_at_utc' => $start,
            'occupied_end_at_utc' => $end,
            'local_timezone' => 'UTC',
            'total_duration_minutes' => 30,
            'total_buffer_before_minutes' => 0,
            'total_buffer_after_minutes' => 0,
            'total_price_minor' => 15000,
            'currency_code' => 'MXN',
            'notes' => null,
            'cancellation_reason' => null,
            'cancelled_at_utc' => null,
            'no_show_at_utc' => null,
            'completed_at_utc' => null,
            'confirmed_at_utc' => null,
            'checked_in_at_utc' => null,
            'in_service_at_utc' => null,
        ];
    }
}
