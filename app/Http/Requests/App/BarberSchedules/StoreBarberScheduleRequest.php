<?php

namespace App\Http\Requests\App\BarberSchedules;

use App\Models\BarberSchedule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBarberScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BarberSchedule::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_public_id' => ['required', 'string'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'start_time_local' => ['required', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time_local' => ['required', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'crosses_midnight' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date'],
        ];
    }
}
