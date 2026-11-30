<?php

namespace App\Http\Requests\App;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Services\Operations\OperationalActivityService;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class OperationalActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = $this->tenantContext();

        return $context->hasAnyPermission([
            'appointments.view',
            'appointments.view_all_barbers',
            'appointments.view_own',
        ]);
    }

    protected function prepareForValidation(): void
    {
        $timezone = $this->tenantTimezone();

        $this->merge([
            'date' => $this->queryValue('date', CarbonImmutable::now($timezone)->toDateString()),
            'branch' => $this->queryValue('branch', 'all'),
            'barber' => $this->queryValue('barber', 'all'),
            'section' => $this->queryValue('section', 'all'),
            'per_page' => $this->queryValue('per_page', '15'),
            'page' => $this->queryValue('page', '1'),
            'appointment' => $this->queryValue('appointment', ''),
        ]);
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'branch' => ['required', 'string', 'max:40'],
            'barber' => ['required', 'string', 'max:40'],
            'section' => ['required', 'in:'.implode(',', OperationalActivityService::SECTIONS)],
            'per_page' => ['required', 'integer', 'in:'.implode(',', OperationalActivityService::PER_PAGE)],
            'page' => ['required', 'integer', 'min:1', 'max:100'],
            'appointment' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $context = $this->tenantContext();
            $tenantId = $context->tenant()?->id;
            $branch = (string) $this->input('branch');
            $barber = (string) $this->input('barber');
            $appointment = (string) $this->input('appointment');

            if ($branch !== 'all') {
                if (! $context->hasPermission('branches.view')) {
                    $validator->errors()->add('branch', 'No tienes permiso para filtrar por sucursal.');
                } elseif (! Branch::query()->where('tenant_id', $tenantId)->where('public_id', $branch)->exists()) {
                    $validator->errors()->add('branch', 'La sucursal seleccionada no pertenece a este espacio.');
                }
            }

            if ($barber !== 'all') {
                $ownBarber = $context->ownBarber();
                $allowedOwnBarber = $context->mustLimitToOwnBarber()
                    && $ownBarber !== null
                    && $ownBarber->public_id === $barber;

                if (! $context->hasPermission('barbers.view') && ! $allowedOwnBarber) {
                    $validator->errors()->add('barber', 'No tienes permiso para filtrar por barbero.');
                } elseif (! Barber::query()->where('tenant_id', $tenantId)->where('public_id', $barber)->exists()) {
                    $validator->errors()->add('barber', 'El barbero seleccionado no pertenece a este espacio.');
                }
            }

            if ($appointment !== '') {
                $record = Appointment::query()
                    ->where('tenant_id', $tenantId)
                    ->where('public_id', $appointment)
                    ->first();
                $ownBarber = $context->ownBarber();

                if ($record === null
                    || ($context->mustLimitToOwnBarber()
                        && ($ownBarber === null || (int) $record->barber_id !== (int) $ownBarber->id))) {
                    $validator->errors()->add('appointment', 'La actividad seleccionada no está disponible en este espacio.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'date.date_format' => 'La fecha debe tener el formato AAAA-MM-DD.',
            'section.in' => 'La sección seleccionada no es válida.',
            'per_page.in' => 'La cantidad de resultados por página no es válida.',
            'page.max' => 'La página solicitada no es válida.',
        ];
    }

    private function tenantContext(): TenantContext
    {
        return app(TenantContext::class);
    }

    private function tenantTimezone(): string
    {
        $context = $this->tenantContext();
        $tenant = $context->tenant();

        if ($tenant === null) {
            return 'UTC';
        }

        try {
            return app(TenantTimezoneResolver::class)->resolve($tenant);
        } catch (\InvalidArgumentException) {
            return 'UTC';
        }
    }

    private function queryValue(string $key, string $default): string
    {
        if (! $this->query->has($key)) {
            return $default;
        }

        $value = $this->query($key);

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
