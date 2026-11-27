<?php

namespace App\Http\Requests\App;

use App\Models\Barber;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BarberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barber = $this->barber();

        if ($this->route('barber') !== null && $barber === null) {
            abort(404);
        }

        return $barber === null
            ? $this->user()->can('create', Barber::class)
            : $this->user()->can('update', $barber);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('user_id') === '') {
            $this->merge(['user_id' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->tenantId();
        $barber = $this->barber();

        $userRules = [
            'nullable',
            'integer',
            'exists:users,id',
            Rule::exists('tenant_memberships', 'user_id')->where(
                fn ($query) => $query->where('tenant_id', $tenantId)->where('is_active', true),
            ),
        ];

        if ($this->filled('user_id')) {
            $userRules[] = Rule::unique('barbers', 'user_id')
                ->where('tenant_id', $tenantId)
                ->ignore($barber?->id);
        }

        return [
            'first_name' => ['required', 'string', 'min:1', 'max:80'],
            'last_name' => ['required', 'string', 'min:1', 'max:80'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'avatar_path' => ['nullable', 'string', 'max:255'],
            'user_id' => $userRules,
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'first_name.required' => 'El nombre es obligatorio.',
            'first_name.string' => 'El nombre no es válido.',
            'first_name.min' => 'El nombre no puede estar vacío.',
            'first_name.max' => 'El nombre no puede superar los 80 caracteres.',
            'last_name.required' => 'Los apellidos son obligatorios.',
            'last_name.string' => 'Los apellidos no son válidos.',
            'last_name.min' => 'Los apellidos no pueden estar vacíos.',
            'last_name.max' => 'Los apellidos no pueden superar los 80 caracteres.',
            'email.string' => 'El correo electrónico no es válido.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.max' => 'El correo electrónico no puede superar los 255 caracteres.',
            'phone.string' => 'El teléfono no es válido.',
            'phone.max' => 'El teléfono no puede superar los 40 caracteres.',
            'avatar_path.string' => 'La ruta del avatar no es válida.',
            'avatar_path.max' => 'La ruta del avatar no puede superar los 255 caracteres.',
            'user_id.integer' => 'El usuario vinculado no es válido.',
            'user_id.exists' => 'El usuario debe ser un miembro activo de esta organización.',
            'user_id.unique' => 'Ese usuario ya está vinculado a otro barbero de esta organización.',
            'is_active.boolean' => 'El estado del barbero no es válido.',
        ];
    }

    private function barber(): ?Barber
    {
        $value = $this->route('barber');

        if ($value instanceof Barber) {
            return $value;
        }

        return is_string($value)
            ? Barber::query()->where('public_id', $value)->first()
            : null;
    }
}
