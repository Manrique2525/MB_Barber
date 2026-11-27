<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'duration_minutes' => fake()->randomElement([15, 30, 45, 60, 90]),
            'buffer_before_minutes' => 0,
            'buffer_after_minutes' => 0,
            'price_minor' => fake()->randomElement([15000, 25000, 35000, 45000]),
            'tax_included' => true,
            'is_active' => true,
        ];
    }
}
