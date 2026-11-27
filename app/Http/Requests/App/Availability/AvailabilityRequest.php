<?php

namespace App\Http\Requests\App\Availability;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;

class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ctx = app(TenantContext::class);

        if (! ($ctx->hasPermission('appointments.view') || $ctx->hasPermission('appointments.view_all_barbers') || $ctx->hasPermission('appointments.view_own'))) {
            return false;
        }

        if ($ctx->mustLimitToOwnBarber()) {
            $own = $ctx->ownBarber();
            $requested = $this->input('barber_public_id');

            return $own !== null && ($requested === null || $requested === '' || $requested === $own->public_id);
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_public_id' => ['required', 'string'],
            'barber_public_id' => ['nullable', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer'],
        ];
    }
}
