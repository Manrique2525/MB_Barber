<?php

namespace App\Http\Requests\Platform;

use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class UpdatePlatformPlanRequest extends FormRequest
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
            'name' => trim((string) $this->input('name')),
            'description' => $this->normalizeDescription($this->input('description')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del plan es obligatorio.',
            'name.min' => 'El nombre del plan debe tener al menos 2 caracteres.',
            'name.max' => 'El nombre del plan no puede superar los 120 caracteres.',
            'description.max' => 'La descripción no puede superar los 1000 caracteres.',
        ];
    }

    private function normalizeDescription(mixed $description): ?string
    {
        if (! is_string($description)) {
            return null;
        }

        $normalized = trim($description);

        return $normalized === '' ? null : $normalized;
    }
}
