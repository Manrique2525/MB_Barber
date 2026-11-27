<?php

namespace App\Http\Requests\App;

use App\Models\LoyaltyProgram;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoyaltyProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        $program = $this->program();

        if ($this->route('program') !== null && $program === null) {
            abort(404);
        }

        return $program === null
            ? $this->user()->can('create', LoyaltyProgram::class)
            : $this->user()->can('update', $program);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'code' => strtoupper(trim((string) $this->input('code'))),
            'description' => filled($this->input('description'))
                ? trim((string) $this->input('description'))
                : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->tenantId();
        $program = $this->program();

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
                Rule::unique('loyalty_programs', 'code')
                    ->where('tenant_id', $tenantId)
                    ->ignore($program?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del programa es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 2 caracteres.',
            'name.max' => 'El nombre no puede superar los 80 caracteres.',
            'code.required' => 'El código del programa es obligatorio.',
            'code.max' => 'El código no puede superar los 40 caracteres.',
            'code.regex' => 'El código solo puede usar letras mayúsculas, números, guiones y guiones bajos.',
            'code.unique' => 'Ya existe un programa con ese código en esta organización.',
            'description.max' => 'La descripción no puede superar los 1000 caracteres.',
            'is_active.boolean' => 'El estado del programa no es válido.',
        ];
    }

    private function program(): ?LoyaltyProgram
    {
        $value = $this->route('program');

        if ($value instanceof LoyaltyProgram) {
            return $value;
        }

        return is_string($value)
            ? LoyaltyProgram::query()->where('public_id', $value)->first()
            : null;
    }
}
