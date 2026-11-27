<?php

namespace App\Http\Requests\App;

use App\Rules\IanaTimezone;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;

class TenantTimezoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(TenantContext::class)->hasPermission('tenant.update');
    }

    protected function prepareForValidation(): void
    {
        $timezone = $this->input('timezone');

        if ($timezone === null || (is_string($timezone) && trim($timezone) === '')) {
            $this->merge(['timezone' => 'UTC']);

            return;
        }

        if (is_string($timezone)) {
            $this->merge(['timezone' => trim($timezone)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'timezone' => ['required', 'string', 'max:64', new IanaTimezone],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'timezone.required' => 'Debe indicar la zona horaria de la organización.',
            'timezone.string' => 'La zona horaria debe ser un texto.',
            'timezone.max' => 'La zona horaria no debe superar los 64 caracteres.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'timezone' => 'zona horaria',
        ];
    }
}
