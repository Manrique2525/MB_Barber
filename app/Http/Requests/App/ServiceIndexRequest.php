<?php

namespace App\Http\Requests\App;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;

class ServiceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Service::class);
    }

    protected function prepareForValidation(): void
    {
        $status = trim((string) $this->input('status', 'all'));

        $this->merge([
            'q' => trim((string) $this->input('q', '')),
            'status' => $status === '' ? 'all' : $status,
            'per_page' => (int) $this->input('per_page', 15),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'string', 'in:all,active,inactive'],
            'per_page' => ['required', 'integer', 'in:10,15,25,50'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'q.string' => 'La búsqueda no es válida.',
            'q.max' => 'La búsqueda no puede superar los 120 caracteres.',
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado debe ser todos, activo o inactivo.',
            'per_page.required' => 'El tamaño de página es obligatorio.',
            'per_page.integer' => 'El tamaño de página no es válido.',
            'per_page.in' => 'El tamaño de página debe ser 10, 15, 25 o 50.',
        ];
    }
}
