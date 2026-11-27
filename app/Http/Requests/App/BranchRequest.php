<?php

namespace App\Http\Requests\App;

use App\Models\Branch;
use App\Rules\IanaTimezone;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $branch = $this->branch();

        if ($this->route('branch') !== null && $branch === null) {
            abort(404);
        }

        return $branch === null
            ? $this->user()->can('create', Branch::class)
            : $this->user()->can('update', $branch);
    }

    protected function prepareForValidation(): void
    {
        $timezone = $this->input('timezone');

        if (is_string($timezone) && trim($timezone) === '') {
            $this->merge(['timezone' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->tenantId();
        $branch = $this->branch();

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                Rule::unique('branches', 'name')
                    ->where('tenant_id', $tenantId)
                    ->ignore($branch?->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'timezone' => ['nullable', 'string', 'max:64', new IanaTimezone],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la sucursal es obligatorio.',
            'name.string' => 'El nombre de la sucursal debe ser un texto.',
            'name.min' => 'El nombre de la sucursal debe tener al menos 2 caracteres.',
            'name.max' => 'El nombre de la sucursal no debe superar los 120 caracteres.',
            'name.unique' => 'Ya existe una sucursal con ese nombre en el tenant.',
            'address.string' => 'La dirección debe ser un texto.',
            'address.max' => 'La dirección no debe superar los 255 caracteres.',
            'phone.string' => 'El teléfono debe ser un texto.',
            'phone.max' => 'El teléfono no debe superar los 40 caracteres.',
            'timezone.string' => 'La zona horaria debe ser un texto.',
            'timezone.max' => 'La zona horaria no debe superar los 64 caracteres.',
            'is_active.boolean' => 'El estado activo debe ser verdadero o falso.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'timezone' => 'zona horaria',
        ];
    }

    private function branch(): ?Branch
    {
        $value = $this->route('branch');

        if ($value instanceof Branch) {
            return $value;
        }

        return is_string($value)
            ? Branch::query()->where('public_id', $value)->first()
            : null;
    }
}
