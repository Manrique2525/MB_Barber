<?php

namespace App\Http\Requests\Platform;

use App\Services\Platform\PlanChangeScopeService;
use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPermissionCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class PublishPlatformPlanVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app()->bound(PlatformContext::class) ? app(PlatformContext::class) : null;

        return $context !== null
            && $context->hasPermission(PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH);
    }

    protected function prepareForValidation(): void
    {
        $effectiveAt = trim((string) $this->input('effective_at'));

        $this->merge([
            'scope' => trim((string) $this->input('scope')),
            'effective_at' => $effectiveAt === '' ? null : $effectiveAt,
            'notes' => trim((string) $this->input('notes')),
            'confirm' => $this->boolean('confirm'),
        ]);
    }

    public function rules(): array
    {
        return [
            'scope' => ['required', 'string', Rule::in(PlanChangeScopeService::values())],
            'effective_at' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'scope.required' => 'El alcance de la publicación es obligatorio.',
            'scope.in' => 'El alcance de la publicación no es válido.',
            'effective_at.date_format' => 'La fecha indicada debe tener el formato AAAA-MM-DD.',
            'notes.required' => 'Debes explicar el motivo de la publicación.',
            'notes.min' => 'El motivo debe tener al menos 10 caracteres.',
            'notes.max' => 'El motivo no puede superar los 1000 caracteres.',
            'confirm.accepted' => 'Debes confirmar explícitamente la publicación.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $scope = (string) $this->input('scope');
            $effectiveAt = $this->input('effective_at');

            if ($scope === PlanChangeScopeService::SCOPE_IMMEDIATE && $effectiveAt === null) {
                $validator->errors()->add('effective_at', 'El alcance inmediato requiere una fecha indicada.');
            }
        });
    }

    public function effectiveAt(): ?CarbonImmutable
    {
        $value = $this->input('effective_at');

        return is_string($value) && $value !== '' ? CarbonImmutable::parse($value) : null;
    }
}
