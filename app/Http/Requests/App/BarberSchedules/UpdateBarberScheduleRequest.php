<?php

namespace App\Http\Requests\App\BarberSchedules;

use App\Models\Barber;
use App\Models\BarberSchedule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBarberScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schedule = $this->route('schedule');

        if ($schedule instanceof BarberSchedule) {
            return $this->user()?->can('update', $schedule) ?? false;
        }

        $barberPublicId = $this->route('barber');
        $schedulePublicId = is_string($schedule) ? $schedule : null;

        if (! is_string($barberPublicId) || ! is_string($schedulePublicId)) {
            return false;
        }

        $barber = Barber::query()->where('public_id', $barberPublicId)->firstOrFail();

        $model = BarberSchedule::query()
            ->where('public_id', $schedulePublicId)
            ->where('barber_id', $barber->id)
            ->firstOrFail();

        return $this->user()?->can('update', $model) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_public_id' => ['sometimes', 'string'],
            'day_of_week' => ['sometimes', 'integer', 'min:1', 'max:7'],
            'start_time_local' => ['sometimes', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time_local' => ['sometimes', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'crosses_midnight' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date'],
        ];
    }
}
