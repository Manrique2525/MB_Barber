<?php

namespace App\Http\Requests\Platform;

use App\Support\EmailNormalizer;
use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class StorePlatformOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app()->bound(PlatformContext::class) ? app(PlatformContext::class) : null;

        return $context !== null
            && $context->hasPermission(PlatformPermissionCatalog::ORGANIZATIONS_MANAGE);
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'name' => $name,
            'owner_email' => EmailNormalizer::normalize((string) $this->input('owner_email')),
            'slug' => Str::slug($slug !== '' ? $slug : $name),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            ],
            'owner_email' => [
                'required',
                'email',
                'max:255',
                Rule::exists('users', 'email_normalized'),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la organización es obligatorio.',
            'name.min' => 'El nombre de la organización debe tener al menos 2 caracteres.',
            'name.max' => 'El nombre de la organización no puede superar los 120 caracteres.',
            'slug.required' => 'El identificador de la organización es obligatorio.',
            'slug.regex' => 'El identificador solo puede contener letras minúsculas, números y guiones.',
            'slug.max' => 'El identificador no puede superar los 80 caracteres.',
            'owner_email.required' => 'El correo del propietario es obligatorio.',
            'owner_email.email' => 'El correo del propietario no es válido.',
            'owner_email.exists' => 'No existe un usuario con ese correo electrónico.',
        ];
    }
}
