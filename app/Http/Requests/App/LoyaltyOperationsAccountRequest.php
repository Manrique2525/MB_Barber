<?php

namespace App\Http\Requests\App;

use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;

class LoyaltyOperationsAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->can('viewAny', AuditLog::class)
            && $this->user()->can('viewAny', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        $movement = (string) $this->query('movement', 'all');
        $lot = (string) $this->query('lot', 'all');
        $dateFrom = (string) $this->query('date_from', '');
        $dateTo = (string) $this->query('date_to', '');

        $this->merge([
            'movement' => in_array($movement, ['all', 'earn', 'reverse', 'expire', 'adjustment'], true)
                ? $movement
                : 'all',
            'lot' => in_array($lot, ['all', 'upcoming', 'due', 'expired', 'closed', 'no_expiry'], true)
                ? $lot
                : 'all',
            'date_from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1 ? $dateFrom : null,
            'date_to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1 ? $dateTo : null,
            'per_page' => (int) $this->query('per_page', 15),
        ]);
    }

    public function rules(): array
    {
        return [
            'movement' => ['required', 'in:all,earn,reverse,expire,adjustment'],
            'lot' => ['required', 'in:all,upcoming,due,expired,closed,no_expiry'],
            'date_from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:date_to'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['required', 'integer', 'in:15,25,50'],
        ];
    }
}
