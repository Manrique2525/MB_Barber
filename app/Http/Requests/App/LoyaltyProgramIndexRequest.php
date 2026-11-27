<?php

namespace App\Http\Requests\App;

use App\Models\LoyaltyProgram;
use Illuminate\Foundation\Http\FormRequest;

class LoyaltyProgramIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', LoyaltyProgram::class);
    }

    protected function prepareForValidation(): void
    {
        $status = (string) $this->query('status', 'all');

        $this->merge([
            'q' => trim((string) $this->query('q', '')),
            'status' => in_array($status, ['all', 'active', 'inactive'], true) ? $status : 'all',
            'per_page' => (int) $this->query('per_page', 15),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['required', 'in:all,active,inactive'],
            'per_page' => ['required', 'integer', 'in:15,25,50'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'La búsqueda no puede superar los 80 caracteres.',
            'status.in' => 'El estado seleccionado no es válido.',
            'per_page.in' => 'La cantidad de resultados por página no es válida.',
        ];
    }
}
