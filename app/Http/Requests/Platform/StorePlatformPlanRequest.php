<?php

namespace App\Http\Requests\Platform;

use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class StorePlatformPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app()->bound(PlatformContext::class) ? app(PlatformContext::class) : null;

        return $context !== null
            && $context->hasPermission(PlatformPermissionCatalog::PLANS_MANAGE);
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));
        $key = trim((string) $this->input('key'));

        $this->merge([
            'name' => $name,
            'key' => Str::slug($key !== '' ? $key : $name),
            'description' => $this->normalizeDescription($this->input('description')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'key' => [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('plans', 'key'),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del plan es obligatorio.',
            'name.min' => 'El nombre del plan debe tener al menos 2 caracteres.',
            'name.max' => 'El nombre del plan no puede superar los 120 caracteres.',
            'key.required' => 'El identificador del plan es obligatorio.',
            'key.regex' => 'El identificador solo puede contener letras minúsculas, números y guiones.',
            'key.max' => 'El identificador no puede superar los 80 caracteres.',
            'key.unique' => 'Ya existe un plan con ese identificador.',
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
