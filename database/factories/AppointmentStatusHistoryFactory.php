<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AppointmentStatusHistory> */
class AppointmentStatusHistoryFactory extends Factory
{
    protected $model = AppointmentStatusHistory::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'appointment_id' => Appointment::factory(),
            'from_status' => null,
            'to_status' => Appointment::STATUS_PENDING,
            'changed_by_user_id' => null,
            'changed_by_type' => 'user',
            'reason' => null,
            'metadata' => null,
            'created_at' => now()->utc(),
        ];
    }
}
