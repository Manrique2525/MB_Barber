<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Support\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        $currency = strtoupper((string) config('currency.default', 'MXN'));

        return [
            'name' => fake()->company(),
            'slug' => Str::lower((string) Str::ulid()),
            'currency_code' => $currency,
            'currency_scale' => Currency::scale($currency) ?? 2,
            'is_active' => true,
        ];
    }
}
