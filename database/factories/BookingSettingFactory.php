<?php

namespace Database\Factories;

use App\Models\BookingSetting;
use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BookingSetting> */
class BookingSettingFactory extends Factory
{
    protected $model = BookingSetting::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => null,
            'slot_interval_minutes' => 15,
            'min_booking_notice_minutes' => 120,
            'max_booking_horizon_days' => 60,
            'cancellation_window_minutes' => 120,
            'no_show_tolerance_minutes' => 15,
            'allow_public_booking' => false,
            'default_assignment_mode' => 'manual',
            'allow_midnight_crossing' => false,
            'is_active' => true,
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
