<?php

namespace App\Http\Requests\App\BookingSettings;

use App\Models\BookingSetting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', BookingSetting::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'slot_interval_minutes' => ['required', 'integer', 'in:5,10,15,20,30,60'],
            'min_booking_notice_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'max_booking_horizon_days' => ['required', 'integer', 'min:1', 'max:365'],
            'cancellation_window_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'no_show_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'allow_public_booking' => ['sometimes', 'boolean'],
            'default_assignment_mode' => ['required', 'string', 'in:manual,automatic'],
            'allow_midnight_crossing' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
