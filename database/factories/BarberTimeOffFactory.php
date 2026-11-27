<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\BarberTimeOff;
use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BarberTimeOff> */
class BarberTimeOffFactory extends Factory
{
    protected $model = BarberTimeOff::class;

    public function definition(): array
    {
        $start = now()->utc()->addDay()->startOfHour();

        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => null,
            'barber_id' => Barber::factory(),
            'type' => 'day_off',
            'start_at_utc' => $start,
            'end_at_utc' => $start->copy()->addHours(2),
            'local_timezone' => 'UTC',
            'reason' => 'Ausencia de prueba',
            'created_by_user_id' => null,
        ];
    }

    public function forBranch(Branch $branch): static
    {
        return $this->state(fn () => [
            'tenant_id' => $branch->tenant_id,
            'branch_id' => $branch->id,
        ]);
    }
}
