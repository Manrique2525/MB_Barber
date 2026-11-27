<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AppointmentService> */
class AppointmentServiceFactory extends Factory
{
    protected $model = AppointmentService::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'appointment_id' => Appointment::factory(),
            'service_id' => Service::factory(),
            'sort_order' => 1,
            'service_name_snapshot' => 'Servicio de prueba',
            'duration_minutes_snapshot' => 30,
            'price_minor_snapshot' => 15000,
            'tax_included_snapshot' => true,
            'buffer_before_minutes_snapshot' => 0,
            'buffer_after_minutes_snapshot' => 0,
        ];
    }
}
