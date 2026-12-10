<?php

namespace App\Http\Requests\App;

use App\Models\Appointment;
use App\Models\AppointmentIncident;
use App\Services\Operations\AppointmentIncidentService;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreAppointmentIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = $this->tenantContext();

        return $this->canViewActivity($context)
            && AppointmentIncidentService::canManage($context);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'appointment' => is_scalar($this->input('appointment'))
                ? trim((string) $this->input('appointment'))
                : '',
            'type' => is_scalar($this->input('type'))
                ? trim((string) $this->input('type'))
                : '',
            'description' => is_scalar($this->input('description'))
                ? trim((string) $this->input('description'))
                : '',
        ]);
    }

    public function rules(): array
    {
        return [
            'appointment' => ['required', 'string', 'max:40'],
            'type' => ['required', 'string', 'in:'.implode(',', AppointmentIncident::TYPES)],
            'description' => ['required', 'string', 'min:3', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('appointment')) {
                return;
            }

            $context = $this->tenantContext();
            $tenantId = $context->tenant()?->id;
            $appointment = Appointment::query()
                ->where('tenant_id', $tenantId)
                ->where('public_id', (string) $this->input('appointment'))
                ->first();
            $ownBarber = $context->ownBarber();

            if ($appointment === null
                || ($context->mustLimitToOwnBarber()
                    && ($ownBarber === null || (int) $appointment->barber_id !== (int) $ownBarber->id))) {
                $validator->errors()->add('appointment', 'La cita seleccionada no está disponible en este espacio.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'appointment.required' => 'Selecciona una cita para registrar la incidencia.',
            'appointment.max' => 'La cita seleccionada no es válida.',
            'type.required' => 'Selecciona el tipo de incidencia.',
            'type.in' => 'El tipo de incidencia no es válido.',
            'description.required' => 'Describe la incidencia.',
            'description.min' => 'La descripción debe tener al menos 3 caracteres.',
            'description.max' => 'La descripción no puede superar los 2000 caracteres.',
        ];
    }

    private function tenantContext(): TenantContext
    {
        return app(TenantContext::class);
    }

    private function canViewActivity(TenantContext $context): bool
    {
        return $context->hasAnyPermission([
            'appointments.view',
            'appointments.view_all_barbers',
            'appointments.view_own',
        ]);
    }
}
