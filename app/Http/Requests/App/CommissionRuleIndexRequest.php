<?php

namespace App\Http\Requests\App;

use App\Models\CommissionRule;
use Illuminate\Foundation\Http\FormRequest;

class CommissionRuleIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', CommissionRule::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'q' => trim((string) $this->input('q', '')),
            'status' => trim((string) $this->input('status', '')),
            'type' => trim((string) $this->input('type', '')),
            'per_page' => (int) $this->input('per_page', 15),
        ]);
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:,active,inactive'],
            'type' => ['nullable', 'string', 'in:,barber,service'],
            'per_page' => ['required', 'integer', 'in:10,15,25,50'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.string' => 'La búsqueda no es válida.',
            'q.max' => 'La búsqueda no puede superar los 120 caracteres.',
            'status.in' => 'El estado debe ser todos, activo o inactivo.',
            'type.in' => 'El tipo debe ser todos, barbero o servicio.',
            'per_page.required' => 'El tamaño de página es obligatorio.',
            'per_page.integer' => 'El tamaño de página no es válido.',
            'per_page.in' => 'El tamaño de página debe ser 10, 15, 25 o 50.',
        ];
    }
}
