<?php

namespace App\Services\Operations;

use App\Models\Tenant;
use App\Support\TenantContext;

final class AppointmentControlCenterService
{
    public function __construct(
        private readonly OperationalActivityService $activity,
        private readonly AppointmentCareService $appointments,
    ) {}

    /** @param array<string, mixed> $filters */
    public function index(Tenant $tenant, array $filters, TenantContext $context): array
    {
        $activity = $this->activity->signals($tenant, $this->activityFilters($filters), $context);
        $appointments = $this->appointments->index($tenant, $filters, $context);

        return [
            'available' => $appointments['available'],
            'generated_at' => $appointments['generated_at'],
            'date' => $appointments['date'],
            'timezone' => $appointments['timezone'],
            'scope' => $appointments['scope'],
            'filters' => $appointments['filters'],
            'options' => $appointments['options'],
            'summary' => $appointments['summary'],
            'items' => $appointments['items'],
            'activity_summary' => $activity['summary'],
            'live' => $activity['live'],
            'workload' => $activity['workload'],
            'incidents' => $activity['incidents'],
            'timeline' => $activity['timeline'],
            'unavailable' => $appointments['unavailable'],
            'notice' => $this->notice((string) $appointments['notice']),
            'context_links' => $this->contextLinks($tenant, $filters, $context),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function activityFilters(array $filters): array
    {
        return [
            'date' => (string) $filters['date'],
            'branch' => (string) $filters['branch'],
            'barber' => (string) $filters['barber'],
            'section' => 'all',
            'per_page' => (int) $filters['per_page'],
            'page' => (int) $filters['page'],
            'appointment' => (string) $filters['appointment'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, string>>
     */
    private function contextLinks(Tenant $tenant, array $filters, TenantContext $context): array
    {
        $query = [
            'tenantSlug' => $tenant->slug,
            'date' => (string) $filters['date'],
            'branch' => (string) $filters['branch'],
            'barber' => (string) $filters['barber'],
        ];

        if ((string) $filters['appointment'] !== '') {
            $query['appointment'] = (string) $filters['appointment'];
        }

        $links = [
            [
                'key' => 'activity',
                'label' => 'Centro de actividad',
                'description' => 'Pulso, carga, incidencias e historial completo de la jornada.',
                'href' => route('app.activity.index', $query, false),
            ],
            [
                'key' => 'care',
                'label' => 'Atención de citas',
                'description' => 'Detalle operativo por cita con su seguimiento de estados.',
                'href' => route('app.appointments.care.index', $query + [
                    'status' => (string) $filters['status'],
                    'time_window' => (string) $filters['time_window'],
                ], false),
            ],
            [
                'key' => 'availability',
                'label' => 'Disponibilidad',
                'description' => 'Consulta de horarios disponibles con las reglas actuales.',
                'href' => route('app.availability.index', ['tenantSlug' => $tenant->slug], false),
            ],
        ];

        if ($context->hasPermission('branches.view')) {
            $links[] = [
                'key' => 'branches',
                'label' => 'Sucursales',
                'description' => 'Consulta las sucursales y sus zonas horarias registradas.',
                'href' => route('app.branches.index', ['tenantSlug' => $tenant->slug], false),
            ];
        }

        if ($context->hasPermission('barbers.view')) {
            $links[] = [
                'key' => 'barbers',
                'label' => 'Barberos',
                'description' => 'Consulta la plantilla y el contexto operativo de cada barbero.',
                'href' => route('app.barbers.index', ['tenantSlug' => $tenant->slug], false),
            ];
        }

        if ($context->hasPermission('booking_settings.view')) {
            $links[] = [
                'key' => 'booking_settings',
                'label' => 'Reservaciones',
                'description' => 'Revisa la configuración vigente de reservaciones.',
                'href' => route('app.booking-settings.edit', ['tenantSlug' => $tenant->slug], false),
            ];
        }

        return $links;
    }

    private function notice(string $appointmentNotice): string
    {
        return $appointmentNotice
            .' El pulso, la carga de trabajo y las incidencias integradas respetan la fecha, la sucursal y el barbero seleccionados.';
    }
}
