<?php

namespace App\Http\Requests\App;

use App\Models\Service;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = $this->service();

        if ($this->route('service') !== null && $service === null) {
            abort(404);
        }

        return $service === null
            ? $this->user()->can('create', Service::class)
            : $this->user()->can('update', $service);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $context = app(TenantContext::class);
        $tenantId = $context->tenantId();
        $service = $this->service();
        $scale = $context->tenant()->currency_scale;
        $fraction = $scale > 0 ? '(\.\d{1,'.$scale.'})?' : '';

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                Rule::unique('services', 'name')
                    ->where('tenant_id', $tenantId)
                    ->ignore($service?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'buffer_before_minutes' => ['sometimes', 'integer', 'min:0', 'max:480'],
            'buffer_after_minutes' => ['sometimes', 'integer', 'min:0', 'max:480'],
            'price' => ['required', 'string', 'regex:/^\d{1,9}'.$fraction.'$/'],
            'tax_included' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del servicio es obligatorio.',
            'name.string' => 'El nombre del servicio no es válido.',
            'name.min' => 'El nombre debe tener al menos 2 caracteres.',
            'name.max' => 'El nombre no puede superar los 120 caracteres.',
            'name.unique' => 'Ya existe un servicio con ese nombre en esta organización.',
            'description.string' => 'La descripción no es válida.',
            'description.max' => 'La descripción no puede superar los 2000 caracteres.',
            'duration_minutes.required' => 'La duración es obligatoria.',
            'duration_minutes.integer' => 'La duración debe indicarse en minutos enteros.',
            'duration_minutes.min' => 'La duración mínima es de 5 minutos.',
            'duration_minutes.max' => 'La duración máxima es de 480 minutos.',
            'buffer_before_minutes.integer' => 'El buffer anterior debe indicarse en minutos enteros.',
            'buffer_before_minutes.min' => 'El buffer anterior no puede ser negativo.',
            'buffer_before_minutes.max' => 'El buffer anterior no puede superar los 480 minutos.',
            'buffer_after_minutes.integer' => 'El buffer posterior debe indicarse en minutos enteros.',
            'buffer_after_minutes.min' => 'El buffer posterior no puede ser negativo.',
            'buffer_after_minutes.max' => 'El buffer posterior no puede superar los 480 minutos.',
            'price.required' => 'El precio es obligatorio.',
            'price.string' => 'El precio no es válido.',
            'price.regex' => 'El precio no es válido para la moneda configurada.',
            'tax_included.boolean' => 'El impuesto debe estar incluido o no incluido.',
            'is_active.boolean' => 'El estado del servicio no es válido.',
        ];
    }

    private function service(): ?Service
    {
        $value = $this->route('service');

        if ($value instanceof Service) {
            return $value;
        }

        return is_string($value)
            ? Service::query()->where('public_id', $value)->first()
            : null;
    }
}
