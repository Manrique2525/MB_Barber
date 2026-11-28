<?php

namespace App\Http\Requests\App;

use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;

class LoyaltyOperationsIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->can('viewAny', AuditLog::class)
            && $this->user()->can('viewAny', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        $program = trim((string) $this->query('program', 'all'));
        $status = (string) $this->query('status', 'all');

        $this->merge([
            'q' => trim((string) $this->query('q', '')),
            'program' => $program === 'no_account' || preg_match('/^[A-Z0-9]{1,40}$/i', $program) === 1
                ? $program
                : 'all',
            'status' => in_array($status, ['all', 'active', 'inactive', 'no_account', 'unavailable'], true)
                ? $status
                : 'all',
            'per_page' => (int) $this->query('per_page', 15),
        ]);
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'program' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:all,active,inactive,no_account,unavailable'],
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
