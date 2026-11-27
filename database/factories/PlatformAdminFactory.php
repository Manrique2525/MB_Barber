<?php

namespace Database\Factories;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlatformAdmin>
 */
class PlatformAdminFactory extends Factory
{
    protected $model = PlatformAdmin::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role' => 'super_admin',
            'status' => 'active',
            'granted_by_user_id' => null,
            'granted_at' => now(),
            'revoked_by_user_id' => null,
            'revoked_at' => null,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'suspended',
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'revoked',
            'revoked_at' => now(),
        ]);
    }
}
