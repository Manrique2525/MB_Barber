<?php

namespace App\Http\Requests\App;

use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Support\Executive\ExecutiveReportDefinitions;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ExecutiveReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->can('viewAny', AuditLog::class)
            && $user->can('viewAny', Customer::class)
            && $user->can('viewAny', Branch::class)
            && $user->can('viewAny', Barber::class)
            && $user->can('viewAny', Service::class);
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

        $report = $this->stringQuery('report', 'summary');
        $status = $this->stringQuery('status', 'all');
        $perPage = $this->integerQuery('per_page', 15);

        $this->merge([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'branch' => $this->publicIdQuery('branch'),
            'barber' => $this->publicIdQuery('barber'),
            'service' => $this->publicIdQuery('service'),
            'status' => in_array($status, ExecutiveReportDefinitions::FILTER_STATUSES, true)
                ? $status
                : 'all',
            'per_page' => in_array($perPage, ExecutiveReportDefinitions::PER_PAGE, true) ? $perPage : 15,
            'report' => in_array($report, ExecutiveReportDefinitions::reportValues(), true)
                ? $report
                : 'summary',
        ]);
    }

    public function rules(): array
    {
        return [
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'branch' => ['required', 'string', 'max:40'],
            'barber' => ['required', 'string', 'max:40'],
            'service' => ['required', 'string', 'max:40'],
            'status' => ['required', 'in:'.implode(',', ExecutiveReportDefinitions::FILTER_STATUSES)],
            'per_page' => ['required', 'integer', 'in:'.implode(',', ExecutiveReportDefinitions::PER_PAGE)],
            'report' => ['required', 'in:'.implode(',', ExecutiveReportDefinitions::reportValues())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $from = (string) $this->input('date_from');
            $to = (string) $this->input('date_to');

            if ($this->validDate($from) && $this->validDate($to)) {
                $days = abs((int) CarbonImmutable::parse($to, 'UTC')->diffInDays(CarbonImmutable::parse($from, 'UTC')));

                if ($days > ExecutiveReportDefinitions::MAX_RANGE_DAYS) {
                    $validator->errors()->add('date_to', 'El rango máximo de consulta es de 365 días.');
                }
            }

            foreach ([
                'branch' => Branch::class,
                'barber' => Barber::class,
                'service' => Service::class,
            ] as $key => $modelClass) {
                $value = (string) $this->input($key);

                if ($value !== 'all' && ! $modelClass::query()->where('public_id', $value)->exists()) {
                    $validator->errors()->add($key, 'El filtro seleccionado no es válido para este espacio.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
            'status.in' => 'El estado seleccionado no es válido.',
            'per_page.in' => 'La cantidad de resultados por página no es válida.',
            'report.in' => 'El reporte seleccionado no es válido.',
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

    private function publicIdQuery(string $key): string
    {
        $value = $this->stringQuery($key, 'all');

        return $value === 'all' || preg_match('/^[A-Z0-9]{1,40}$/i', $value) === 1
            ? $value
            : 'all';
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
