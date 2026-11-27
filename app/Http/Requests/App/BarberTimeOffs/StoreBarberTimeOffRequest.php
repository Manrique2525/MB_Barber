<?php

namespace App\Http\Requests\App\BarberTimeOffs;

use App\Models\BarberTimeOff;
use Illuminate\Foundation\Http\FormRequest;

class StoreBarberTimeOffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BarberTimeOff::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_public_id' => ['nullable', 'string'],
            'type' => ['required', 'string', 'in:day_off,vacation,sick_leave,personal,block,exception'],
            'start_at_local' => ['required', 'string'],
            'end_at_local' => ['required', 'string'],
            'local_timezone' => ['nullable', 'string', 'max:64'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
