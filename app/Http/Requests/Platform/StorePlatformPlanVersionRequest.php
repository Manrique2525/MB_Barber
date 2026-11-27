<?php

namespace App\Http\Requests\Platform;

use App\Support\Platform\PlanVersionCommercial;
use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use RuntimeException;

final class StorePlatformPlanVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app()->bound(PlatformContext::class) ? app(PlatformContext::class) : null;

        return $context !== null
            && $context->hasPermission(PlatformPermissionCatalog::PLANS_MANAGE);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'summary' => trim((string) $this->input('summary')),
            'notes' => $this->normalizeNotes($this->input('notes')),
            'monthly_price' => trim((string) $this->input('monthly_price')),
            'annual_price' => trim((string) $this->input('annual_price')),
            'currency_code' => strtoupper(trim((string) $this->input('currency_code'))),
            'billing_period' => trim((string) $this->input('billing_period')),
            'limits' => $this->normalizeLimits($this->input('limits')),
        ]);
    }

    public function rules(): array
    {
        return [
            'summary' => ['required', 'string', 'min:3', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'monthly_price' => ['required', 'string', 'regex:/^\d{1,15}(\.\d{1,2})?$/', 'max:18'],
            'annual_price' => ['required', 'string', 'regex:/^\d{1,15}(\.\d{1,2})?$/', 'max:18'],
            'currency_code' => ['required', 'string', Rule::in(PlanVersionCommercial::currencyCodes())],
            'billing_period' => ['required', 'string', Rule::in([
                PlanVersionCommercial::PERIOD_MONTHLY,
                PlanVersionCommercial::PERIOD_ANNUAL,
            ])],
            'limits' => ['nullable', 'array', 'max:5'],
            'limits.*.feature_key' => ['required', 'string', Rule::in(PlanVersionCommercial::limitKeys())],
            'limits.*.limit_value' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'limits.*.limit_unit' => ['required', 'string', Rule::in(PlanVersionCommercial::limitUnits())],
            'limits.*.enforcement' => ['required', 'string', Rule::in(PlanVersionCommercial::enforcementValues())],
        ];
    }

    public function messages(): array
    {
        return [
            'summary.required' => 'El resumen de la versión es obligatorio.',
            'summary.min' => 'El resumen debe tener al menos 3 caracteres.',
            'summary.max' => 'El resumen no puede superar los 160 caracteres.',
            'notes.max' => 'Las notas no pueden superar los 1000 caracteres.',
            'monthly_price.required' => 'El precio mensual es obligatorio.',
            'monthly_price.string' => 'El precio mensual no es válido.',
            'monthly_price.regex' => 'El precio mensual debe tener hasta dos decimales y no puede ser negativo.',
            'monthly_price.max' => 'El precio mensual no es válido.',
            'annual_price.required' => 'El precio anual es obligatorio.',
            'annual_price.string' => 'El precio anual no es válido.',
            'annual_price.regex' => 'El precio anual debe tener hasta dos decimales y no puede ser negativo.',
            'annual_price.max' => 'El precio anual no es válido.',
            'currency_code.required' => 'La moneda es obligatoria.',
            'currency_code.in' => 'La moneda debe ser MXN para el MVP.',
            'billing_period.required' => 'La periodicidad es obligatoria.',
            'billing_period.in' => 'La periodicidad debe ser mensual o anual.',
            'limits.array' => 'La lista de límites no es válida.',
            'limits.max' => 'No pueden registrarse más de cinco límites por versión.',
            'limits.*.feature_key.required' => 'La clave del límite es obligatoria.',
            'limits.*.feature_key.in' => 'La clave del límite no es válida.',
            'limits.*.limit_value.required' => 'El valor del límite es obligatorio.',
            'limits.*.limit_value.integer' => 'El valor del límite debe ser un entero no negativo.',
            'limits.*.limit_value.min' => 'El valor del límite debe ser un entero no negativo.',
            'limits.*.limit_value.max' => 'El valor del límite está fuera del rango permitido.',
            'limits.*.limit_unit.required' => 'La unidad del límite es obligatoria.',
            'limits.*.limit_unit.in' => 'La unidad del límite no es válida.',
            'limits.*.enforcement.required' => 'El enforcement del límite es obligatorio.',
            'limits.*.enforcement.in' => 'El enforcement debe ser hard o soft.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            try {
                PlanVersionCommercial::normalize($this->all());
            } catch (RuntimeException $exception) {
                $validator->errors()->add($this->errorField($exception->getMessage()), $exception->getMessage());
            }
        });
    }

    private function normalizeNotes(mixed $notes): ?string
    {
        if (! is_string($notes)) {
            return null;
        }

        $normalized = trim($notes);

        return $normalized === '' ? null : $normalized;
    }

    private function normalizeLimits(mixed $limits): array
    {
        if (! is_array($limits)) {
            return [];
        }

        $normalized = [];

        foreach ($limits as $limit) {
            if (! is_array($limit)) {
                continue;
            }

            $value = $limit['limit_value'] ?? null;

            if (is_string($value) && preg_match('/^\d+$/', trim($value)) === 1) {
                $value = (int) trim($value);
            }

            $normalized[] = [
                'feature_key' => trim((string) ($limit['feature_key'] ?? '')),
                'limit_value' => $value,
                'limit_unit' => trim((string) ($limit['limit_unit'] ?? '')),
                'enforcement' => trim((string) ($limit['enforcement'] ?? '')),
            ];
        }

        return $normalized;
    }

    private function errorField(string $message): string
    {
        if (str_contains($message, 'límite')) {
            return 'limits';
        }

        if (str_contains($message, 'mensual')) {
            return 'monthly_price';
        }

        if (str_contains($message, 'anual')) {
            return 'annual_price';
        }

        if (str_contains($message, 'moneda')) {
            return 'currency_code';
        }

        if (str_contains($message, 'periodicidad')) {
            return 'billing_period';
        }

        return 'limits';
    }
}
