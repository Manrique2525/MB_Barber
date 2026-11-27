<?php

namespace App\Http\Requests\App\BarberTimeOffs;

use App\Models\Barber;
use App\Models\BarberTimeOff;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBarberTimeOffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $timeOff = $this->route('timeOff');

        if ($timeOff instanceof BarberTimeOff) {
            return $this->user()?->can('update', $timeOff) ?? false;
        }

        $barberPublicId = $this->route('barber');
        $timeOffPublicId = is_string($timeOff) ? $timeOff : null;

        if (! is_string($barberPublicId) || ! is_string($timeOffPublicId)) {
            return false;
        }

        $barber = Barber::query()->where('public_id', $barberPublicId)->firstOrFail();

        $model = BarberTimeOff::query()
            ->where('public_id', $timeOffPublicId)
            ->where('barber_id', $barber->id)
            ->firstOrFail();

        return $this->user()?->can('update', $model) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_public_id' => ['nullable', 'string'],
            'type' => ['sometimes', 'string', 'in:day_off,vacation,sick_leave,personal,block,exception'],
            'start_at_local' => ['sometimes', 'string'],
            'end_at_local' => ['sometimes', 'string'],
            'local_timezone' => ['nullable', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
