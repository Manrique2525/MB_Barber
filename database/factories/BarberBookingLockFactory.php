<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\BarberBookingLock;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BarberBookingLock> */
class BarberBookingLockFactory extends Factory
{
    protected $model = BarberBookingLock::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'barber_id' => Barber::factory(),
        ];
    }
}
