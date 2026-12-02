<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\App\ResolveAppointmentIncidentRequest;
use App\Http\Requests\App\StoreAppointmentIncidentRequest;
use App\Models\Appointment;
use App\Models\Tenant;
use App\Services\Operations\AppointmentIncidentService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;

final class AppointmentIncidentController extends Controller
{
    public function __construct(
        private readonly AppointmentIncidentService $incidentService,
    ) {}

    public function store(StoreAppointmentIncidentRequest $request, string $tenantSlug): RedirectResponse
    {
        $context = app(TenantContext::class);
        $tenant = $context->tenant();

        if (! $tenant instanceof Tenant) {
            abort(404);
        }

        $data = $request->validated();
        $appointment = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->where('public_id', (string) $data['appointment'])
            ->firstOrFail();

        $this->incidentService->create($context, $appointment, $data);

        return redirect()->back()->with('success', 'Incidencia registrada. La cita conserva su estado actual.');
    }

    public function resolve(
        ResolveAppointmentIncidentRequest $request,
        string $tenantSlug,
        string $incident,
    ): RedirectResponse {
        $context = app(TenantContext::class);
        $tenant = $context->tenant();

        if (! $tenant instanceof Tenant) {
            abort(404);
        }

        $this->incidentService->resolve(
            $context,
            $incident,
            $request->validated('resolution_note'),
        );

        return redirect()->back()->with('success', 'Incidencia resuelta con trazabilidad de fecha y responsable.');
    }
}
