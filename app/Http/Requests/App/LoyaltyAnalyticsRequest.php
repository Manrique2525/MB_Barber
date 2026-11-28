<?php

namespace App\Http\Requests\App;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Support\Loyalty\LoyaltyAnalyticsDefinitions;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class LoyaltyAnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->can('viewAny', AuditLog::class)
            && $this->user()->can('viewAny', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        $today = CarbonImmutable::now('UTC')->toDateString();
        $dateFrom = $this->stringQuery('date_from', '');
        $dateTo = $this->stringQuery('date_to', '');

        $dateFrom = $this->validDate($dateFrom)
            ? $dateFrom
            : CarbonImmutable::now('UTC')->subDays(29)->toDateString();
        $dateTo = $this->validDate($dateTo) ? $dateTo : $today;

        $program = $this->stringQuery('program', 'all');
        $movement = $this->stringQuery('movement', 'all');
        $status = $this->stringQuery('status', 'all');
        $perPage = $this->integerQuery('per_page', 15);

        $this->merge([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'program' => $program === 'all' || preg_match('/^[A-Z0-9]{1,40}$/i', $program) === 1
                ? $program
                : 'all',
            'movement' => in_array($movement, LoyaltyAnalyticsDefinitions::FILTER_MOVEMENTS, true)
                ? $movement
                : 'all',
            'status' => in_array($status, LoyaltyAnalyticsDefinitions::ACCOUNT_STATUSES, true)
                ? $status
                : 'all',
            'per_page' => in_array($perPage, LoyaltyAnalyticsDefinitions::PER_PAGE, true) ? $perPage : 15,
        ]);
    }

    public function rules(): array
    {
        return [
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'program' => ['required', 'string', 'max:40'],
            'movement' => ['required', 'in:'.implode(',', LoyaltyAnalyticsDefinitions::FILTER_MOVEMENTS)],
            'status' => ['required', 'in:'.implode(',', LoyaltyAnalyticsDefinitions::ACCOUNT_STATUSES)],
            'per_page' => ['required', 'integer', 'in:'.implode(',', LoyaltyAnalyticsDefinitions::PER_PAGE)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $from = (string) $this->input('date_from');
            $to = (string) $this->input('date_to');

            if (! $this->validDate($from) || ! $this->validDate($to)) {
                return;
            }

            $days = abs(CarbonImmutable::parse($to, 'UTC')->diffInDays(CarbonImmutable::parse($from, 'UTC')));

            if ($days > LoyaltyAnalyticsDefinitions::MAX_RANGE_DAYS) {
                $validator->errors()->add('date_to', 'El rango máximo de consulta es de 365 días.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
            'program.max' => 'El programa seleccionado no es válido.',
            'movement.in' => 'El tipo de movimiento seleccionado no es válido.',
            'status.in' => 'El estado seleccionado no es válido.',
            'per_page.in' => 'La cantidad de resultados por página no es válida.',
        ];
    }

    protected function stringQuery(string $key, string $default): string
    {
        $value = $this->query($key, $default);

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    protected function integerQuery(string $key, int $default): int
    {
        $value = $this->query($key, $default);

        return is_scalar($value) && filter_var($value, FILTER_VALIDATE_INT) !== false
            ? (int) $value
            : $default;
    }

    private function validDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC');

        return $parsed !== false && $parsed->toDateString() === $date;
    }
}
