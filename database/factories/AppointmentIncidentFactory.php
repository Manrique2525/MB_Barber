<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\AppointmentIncident;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AppointmentIncident> */
class AppointmentIncidentFactory extends Factory
{
    protected $model = AppointmentIncident::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'appointment_id' => Appointment::factory(),
            'reported_by_user_id' => null,
            'resolved_by_user_id' => null,
            'type' => AppointmentIncident::TYPE_DELAY,
            'status' => AppointmentIncident::STATUS_OPEN,
            'description' => fake()->sentence(8),
            'resolution_note' => null,
            'resolved_at_utc' => null,
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => AppointmentIncident::STATUS_RESOLVED,
            'resolution_note' => fake()->sentence(6),
            'resolved_at_utc' => now()->utc(),
        ]);
    }
}
