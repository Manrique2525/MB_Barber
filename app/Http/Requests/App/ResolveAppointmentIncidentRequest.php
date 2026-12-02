<?php

namespace App\Http\Requests\App;

use App\Services\Operations\AppointmentIncidentService;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;

final class ResolveAppointmentIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = $this->tenantContext();

        return $this->canViewActivity($context)
            && AppointmentIncidentService::canManage($context);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('resolution_note')) {
            return;
        }

        $this->merge([
            'resolution_note' => is_scalar($this->input('resolution_note'))
                ? trim((string) $this->input('resolution_note'))
                : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'resolution_note.max' => 'La nota de resolución no puede superar los 2000 caracteres.',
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
