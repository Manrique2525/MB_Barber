<?php

namespace App\Http\Requests\App;

use App\Models\CommissionRule;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommissionRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $rule = $this->rule();

        if ($this->route('commission') !== null && $rule === null) {
            abort(404);
        }

        return $rule === null
            ? $this->user()->can('create', CommissionRule::class)
            : $this->user()->can('update', $rule);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'target_type' => trim((string) $this->input('target_type')),
            'calculation_type' => trim((string) $this->input('calculation_type')),
        ]);
    }

    public function rules(): array
    {
        $context = app(TenantContext::class);
        $tenantId = $context->tenantId();
        $scale = $context->tenant()->currency_scale;
        $fraction = $scale > 0 ? '(\.\d{1,'.$scale.'})?' : '';

        return [
            'target_type' => ['required', 'string', 'in:barber,service'],
            'calculation_type' => ['required', 'string', 'in:fixed,percentage'],
            'barber_id' => [
                'exclude_if:target_type,service',
                'required_if:target_type,barber',
                'string',
                'max:26',
                Rule::exists('barbers', 'public_id')->where('tenant_id', $tenantId),
            ],
            'service_id' => [
                'exclude_if:target_type,barber',
                'required_if:target_type,service',
                'string',
                'max:26',
                Rule::exists('services', 'public_id')->where('tenant_id', $tenantId),
            ],
            'fixed_amount' => [
                'exclude_if:calculation_type,percentage',
                'required_if:calculation_type,fixed',
                'string',
                'regex:/^\d{1,9}'.$fraction.'$/',
            ],
            'rate_bps' => [
                'exclude_if:calculation_type,fixed',
                'required_if:calculation_type,percentage',
                'integer',
                'min:1',
                'max:10000',
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'target_type.required' => 'El tipo de regla es obligatorio.',
            'target_type.in' => 'El tipo de regla debe ser barbero o servicio.',
            'calculation_type.required' => 'El tipo de cálculo es obligatorio.',
            'calculation_type.in' => 'El cálculo debe ser fijo o porcentual.',
            'barber_id.required_if' => 'Selecciona un barbero.',
            'barber_id.string' => 'El barbero seleccionado no es válido.',
            'barber_id.exists' => 'El barbero seleccionado no pertenece a esta organización.',
            'service_id.required_if' => 'Selecciona un servicio.',
            'service_id.string' => 'El servicio seleccionado no es válido.',
            'service_id.exists' => 'El servicio seleccionado no pertenece a esta organización.',
            'fixed_amount.required_if' => 'El importe fijo es obligatorio.',
            'fixed_amount.string' => 'El importe fijo no es válido.',
            'fixed_amount.regex' => 'El importe fijo no es válido para la moneda configurada.',
            'rate_bps.required_if' => 'El porcentaje es obligatorio.',
            'rate_bps.integer' => 'El porcentaje debe indicarse en puntos base enteros.',
            'rate_bps.min' => 'El porcentaje debe ser mayor que cero.',
            'rate_bps.max' => 'El porcentaje no puede superar el 100%.',
            'is_active.boolean' => 'El estado de la regla no es válido.',
        ];
    }

    private function rule(): ?CommissionRule
    {
        $value = $this->route('commission');

        if ($value instanceof CommissionRule) {
            return $value;
        }

        return is_string($value)
            ? CommissionRule::query()->where('public_id', $value)->first()
            : null;
    }
}
