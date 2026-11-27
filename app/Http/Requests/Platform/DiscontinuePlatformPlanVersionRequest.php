<?php

namespace App\Http\Requests\Platform;

use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class DiscontinuePlatformPlanVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app()->bound(PlatformContext::class) ? app(PlatformContext::class) : null;

        return $context !== null
            && $context->hasPermission(PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => trim((string) $this->input('reason')),
            'confirm' => $this->boolean('confirm'),
        ]);
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Debes explicar el motivo de la descontinuación.',
            'reason.min' => 'El motivo debe tener al menos 10 caracteres.',
            'reason.max' => 'El motivo no puede superar los 500 caracteres.',
            'confirm.accepted' => 'Debes confirmar explícitamente la descontinuación.',
        ];
    }
}
