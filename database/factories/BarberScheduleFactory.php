<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\BarberSchedule;
use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BarberSchedule> */
class BarberScheduleFactory extends Factory
{
    protected $model = BarberSchedule::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'barber_id' => Barber::factory(),
            'day_of_week' => 1,
            'start_time_local' => '09:00:00',
            'end_time_local' => '18:00:00',
            'crosses_midnight' => false,
            'is_active' => true,
            'effective_from' => null,
            'effective_until' => null,
        ];
    }
}
