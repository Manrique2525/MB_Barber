<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Tenant;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        $email = fake()->unique()->safeEmail();
        $phone = fake()->numerify('55########');

        return [
            'tenant_id' => Tenant::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => $email,
            'email_normalized' => Str::lower($email),
            'phone' => $phone,
            'phone_e164' => PhoneNormalizer::toE164($phone),
            'notes' => null,
            'is_active' => true,
        ];
    }
}
