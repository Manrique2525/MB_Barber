<?php

namespace App\Services\Operations;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\Executive\ExecutiveReportDefinitions;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class AppointmentCareService
{
    public const PER_PAGE = [15, 25, 50];

    private const TRANSITIONS = [
        'confirm' => [Appointment::STATUS_PENDING],
        'check_in' => [Appointment::STATUS_CONFIRMED],
        'start_service' => [Appointment::STATUS_CHECKED_IN],
        'complete' => [Appointment::STATUS_IN_SERVICE],
        'cancel' => [
            Appointment::STATUS_PENDING,
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_CHECKED_IN,
        ],
        'mark_no_show' => [
            Appointment::STATUS_PENDING,
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_CHECKED_IN,
        ],
    ];

    private const ACTION_PERMISSIONS = [
        'confirm' => 'appointments.manage_status',
        'check_in' => 'appointments.manage_status',
        'start_service' => 'appointments.manage_status',
        'complete' => 'appointments.manage_status',
        'cancel' => 'appointments.cancel',
        'mark_no_show' => 'appointments.mark_no_show',
    ];

    private const ACTION_LABELS = [
        'confirm' => 'Confirmar cita',
        'check_in' => 'Registrar llegada',
        'start_service' => 'Iniciar atención',
        'complete' => 'Finalizar atención',
        'cancel' => 'Cancelar cita',
        'mark_no_show' => 'Marcar no asistió',
    ];

    private const ROUTE_REASONS = [
        'confirm' => 'El sistema no expone una ruta HTTP para confirmar citas; D-AR-08 continúa sin implementación.',
        'check_in' => 'El sistema no expone una ruta HTTP para registrar llegadas; D-AR-08 continúa sin implementación.',
        'start_service' => 'El sistema no expone una ruta HTTP para iniciar atenciones; D-AR-08 continúa sin implementación.',
        'complete' => 'El sistema no expone una ruta HTTP para finalizar atenciones; D-AR-08 continúa sin implementación.',
        'cancel' => 'El sistema no expone una ruta HTTP para cancelar citas; D-AR-14 continúa sin implementación.',
        'mark_no_show' => 'El sistema no expone una ruta HTTP para marcar no asistencia; D-AR-15 continúa sin implementación.',
    ];

    private const TIMELINE_STEPS = [
        ['key' => 'confirmed', 'label' => 'Confirmada', 'column' => 'confirmed_at_utc'],
        ['key' => 'checked_in', 'label' => 'Llegada registrada', 'column' => 'checked_in_at_utc'],
        ['key' => 'in_service', 'label' => 'Atención iniciada', 'column' => 'in_service_at_utc'],
        ['key' => 'completed', 'label' => 'Atención finalizada', 'column' => 'completed_at_utc'],
        ['key' => 'cancelled', 'label' => 'Cancelada', 'column' => 'cancelled_at_utc'],
        ['key' => 'no_show', 'label' => 'No asistió', 'column' => 'no_show_at_utc'],
    ];

    public function __construct(
        private readonly TenantTimezoneResolver $timezoneResolver,
        private readonly AppointmentDayScope $scope,
    ) {}

    public function index(Tenant $tenant, array $filters, TenantContext $context): array
    {
        $now = CarbonImmutable::now('UTC');
        $tenantTimezone = $this->timezoneResolver->resolve($tenant);
        $timezones = $this->scope->timezones($tenant, $tenantTimezone);
        $bounds = $this->scope->dayBounds((string) $filters['date'], $timezones);
        $base = $this->scope->baseQuery($tenant, $filters, $context);

        return [
            'available' => true,
            'generated_at' => $this->scope->localMoment($now, $tenantTimezone),
            'date' => (string) $filters['date'],
            'timezone' => $tenantTimezone,
            'scope' => $context->mustLimitToOwnBarber() ? 'own_barber' : 'tenant',
            'filters' => [
                'date' => (string) $filters['date'],
                'branch' => (string) $filters['branch'],
                'barber' => (string) $filters['barber'],
                'status' => (string) $filters['status'],
                'time_window' => (string) $filters['time_window'],
                'per_page' => (int) $filters['per_page'],
                'page' => (int) $filters['page'],
                'appointment' => (string) $filters['appointment'],
            ],
            'options' => $this->options($tenant, $context),
            'summary' => $this->summary($base, $bounds, $now),
            'items' => $this->items($base, $bounds, $now, $filters, $context, $tenant),
            'unavailable' => $this->unavailable(),
            'notice' => $this->notice($tenantTimezone, $timezones),
        ];
    }

    private function applyAttention(Builder $query, array $bounds, CarbonImmutable $now): void
    {
        $this->scope->applyScheduleWindow($query, $bounds);
        $query->where(function (Builder $outer) use ($now): void {
            $outer->where('appointments.status', Appointment::STATUS_CHECKED_IN)
                ->orWhere(function (Builder $late) use ($now): void {
                    $late->whereIn('appointments.status', AppointmentDayScope::OVERDUE_STATUSES)
                        ->where('appointments.start_at_utc', '<', $now);
                });
        });
    }

    private function summary(Builder $base, array $bounds, CarbonImmutable $now): array
    {
        $definitions = [
            'attention' => ['Requiere atención', 'warning'],
            'upcoming' => ['Próximas', 'neutral'],
            'in_service' => ['En servicio', 'primary'],
            'completed' => ['Finalizadas', 'success'],
            'cancelled' => ['Canceladas', 'neutral'],
            'no_show' => ['No asistió', 'danger'],
        ];

        $summary = [];
        $total = 0;

        foreach ($definitions as $section => [$label, $tone]) {
            $query = clone $base;

            if ($section === 'attention') {
                $this->applyAttention($query, $bounds, $now);
            } elseif ($section === 'in_service') {
                $this->scope->applySection($query, 'all', $bounds, $now);
                $query->where('appointments.status', Appointment::STATUS_IN_SERVICE);
            } else {
                $this->scope->applySection($query, $section, $bounds, $now);
            }

            $count = $query->count();
            $total += $count;
            $summary[] = [
                'key' => $section,
                'label' => $label,
                'count' => $count,
                'tone' => $tone,
            ];
        }

        array_unshift($summary, [
            'key' => 'all',
            'label' => 'Citas del día',
            'count' => $total,
            'tone' => 'primary',
        ]);

        return $summary;
    }

    private function items(
        Builder $base,
        array $bounds,
        CarbonImmutable $now,
        array $filters,
        TenantContext $context,
        Tenant $tenant,
    ): array {
        $query = clone $base;
        $this->scope->applySection($query, 'all', $bounds, $now);
        $this->applyFilters($query, $filters, $bounds);

        $paginator = $query
            ->select([
                'appointments.id',
                'appointments.public_id',
                'appointments.tenant_id',
                'appointments.branch_id',
                'appointments.barber_id',
                'appointments.customer_id',
                'appointments.status',
                'appointments.start_at_utc',
                'appointments.end_at_utc',
                'appointments.local_timezone',
                'appointments.notes',
                'appointments.total_price_minor',
                'appointments.currency_code',
                'appointments.cancellation_reason',
                'appointments.confirmed_at_utc',
                'appointments.checked_in_at_utc',
                'appointments.in_service_at_utc',
                'appointments.completed_at_utc',
                'appointments.cancelled_at_utc',
                'appointments.no_show_at_utc',
            ])
            ->with([
                'branch:id,public_id,name,timezone',
                'barber:id,public_id,first_name,last_name',
                'customer:id,public_id,first_name,last_name,email,phone,is_active',
                'services:id,appointment_id,service_name_snapshot,duration_minutes_snapshot,sort_order',
            ])
            ->orderBy('appointments.start_at_utc')
            ->orderBy('appointments.public_id')
            ->paginate((int) $filters['per_page'], ['*'], 'page', (int) $filters['page']);

        return $this->paginatorPayload($paginator, $now, $context, $tenant);
    }

    private function applyFilters(Builder $query, array $filters, array $bounds): void
    {
        $status = (string) $filters['status'];

        if ($status !== 'all') {
            $query->where('appointments.status', $status);
        }

        $this->scope->applyTimeWindow($query, (string) $filters['time_window'], $bounds);
    }

    private function paginatorPayload(
        LengthAwarePaginator $paginator,
        CarbonImmutable $now,
        TenantContext $context,
        Tenant $tenant,
    ): array {
        $data = $paginator->getCollection()->map(
            fn (Appointment $appointment): array => $this->item($appointment, $now, $context, $tenant),
        )->all();

        return [
            'current_page' => $paginator->currentPage(),
            'data' => $data,
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];
    }

    private function item(Appointment $appointment, CarbonImmutable $now, TenantContext $context, Tenant $tenant): array
    {
        $tenantTimezone = $this->timezoneResolver->resolve($tenant);
        $timezone = $this->scope->safeTimezone($appointment->local_timezone, $tenantTimezone);
        $section = $this->sectionFor($appointment, $now);
        $priority = $this->priorityFor($section);
        $branch = $appointment->branch;
        $barber = $appointment->barber;
        $customer = $appointment->customer;
        $services = $appointment->services
            ->sortBy('sort_order')
            ->map(fn ($service): array => [
                'name' => (string) $service->service_name_snapshot,
                'duration_minutes' => (int) $service->duration_minutes_snapshot,
            ])
            ->values()
            ->all();

        return [
            'public_id' => $appointment->public_id,
            'section' => $section,
            'section_label' => $this->sectionLabel($section),
            'status' => (string) $appointment->status,
            'status_label' => ExecutiveReportDefinitions::STATUS_LABELS[$appointment->status] ?? $appointment->status,
            'priority' => $priority['key'],
            'priority_label' => $priority['label'],
            'reason' => $priority['reason'],
            'date' => $this->timezoneResolver->toLocal($appointment->start_at_utc, $timezone)->toDateString(),
            'time' => $this->timezoneResolver->toLocal($appointment->start_at_utc, $timezone)->format('H:i'),
            'end_time' => $this->timezoneResolver->toLocal($appointment->end_at_utc, $timezone)->format('H:i'),
            'timezone' => $timezone,
            'timezone_origin' => $branch !== null && $branch->timezone !== null ? 'branch' : 'tenant',
            'branch' => $branch === null ? null : [
                'public_id' => $branch->public_id,
                'name' => $branch->name,
                'timezone' => $this->scope->safeTimezone(
                    $branch->timezone ?: $tenantTimezone,
                    $tenantTimezone,
                ),
            ],
            'barber' => $barber === null ? null : [
                'public_id' => $barber->public_id,
                'name' => trim($barber->first_name.' '.$barber->last_name),
            ],
            'customer' => $customer === null ? null : [
                'public_id' => $customer->public_id,
                'display_name' => $customer->full_name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'is_active' => (bool) $customer->is_active,
                'is_merged' => $customer->isMerged(),
            ],
            'services' => $services,
            'pending_services' => in_array($section, ['attention', 'upcoming', 'in_service'], true)
                ? array_column($services, 'name')
                : [],
            'notes' => $appointment->notes,
            'cancellation_reason' => $appointment->status === Appointment::STATUS_CANCELLED
                ? $appointment->cancellation_reason
                : null,
            'estimated_price' => [
                'minor' => (int) $appointment->total_price_minor,
                'currency' => (string) $appointment->currency_code,
                'notice' => 'Precio estimado de catálogo; no constituye venta ni comprobante de pago.',
            ],
            'timeline' => $this->timeline($appointment, $timezone),
            'actions' => $this->actions($appointment, $context, $tenant),
        ];
    }

    private function sectionFor(Appointment $appointment, CarbonImmutable $now): string
    {
        if ($appointment->status === Appointment::STATUS_IN_SERVICE) {
            return 'in_service';
        }

        if (in_array($appointment->status, AppointmentDayScope::LIVE_STATUSES, true)) {
            return 'attention';
        }

        if (in_array($appointment->status, AppointmentDayScope::OVERDUE_STATUSES, true)) {
            return $appointment->start_at_utc->lessThan($now) ? 'attention' : 'upcoming';
        }

        return in_array($appointment->status, array_keys(AppointmentDayScope::TERMINAL_COLUMNS), true)
            ? $appointment->status
            : 'upcoming';
    }

    private function priorityFor(string $section): array
    {
        if ($section === 'attention' || $section === 'in_service') {
            return [
                'key' => 'high',
                'label' => 'Atención prioritaria',
                'reason' => 'La cita requiere seguimiento inmediato según su estado y horario registrado.',
            ];
        }

        if ($section === 'upcoming') {
            return [
                'key' => 'medium',
                'label' => 'Programada',
                'reason' => 'La cita conserva un estado no terminal y su hora está por venir.',
            ];
        }

        return [
            'key' => 'low',
            'label' => 'Registro del día',
            'reason' => 'La cita ya tiene un estado terminal registrado.',
        ];
    }

    private function sectionLabel(string $section): string
    {
        return match ($section) {
            'attention' => 'Requiere atención',
            'upcoming' => 'Próxima',
            'in_service' => 'En servicio',
            'completed' => 'Finalizada',
            'cancelled' => 'Cancelada',
            'no_show' => 'No asistió',
            default => 'Cita',
        };
    }

    private function timeline(Appointment $appointment, string $timezone): array
    {
        $entries = [];

        foreach (self::TIMELINE_STEPS as $step) {
            $moment = $appointment->{$step['column']};

            if ($moment === null) {
                continue;
            }

            $local = $this->timezoneResolver->toLocal($moment, $timezone);
            $entries[] = [
                'key' => $step['key'],
                'label' => $step['label'],
                'date' => $local->toDateString(),
                'time' => $local->format('H:i'),
            ];
        }

        return $entries;
    }

    private function actions(Appointment $appointment, TenantContext $context, Tenant $tenant): array
    {
        $route = ['tenantSlug' => $tenant->slug];
        $localDate = $this->timezoneResolver->toLocal(
            $appointment->start_at_utc,
            $this->scope->safeTimezone($appointment->local_timezone, $this->timezoneResolver->resolve($tenant)),
        )->toDateString();
        $actions = [];

        $actions[] = $this->linkAction(
            'view_detail',
            'Ver detalle de la cita',
            route('app.appointments.care.index', $route + [
                'date' => $localDate,
                'appointment' => $appointment->public_id,
            ], false),
        );

        $customer = $appointment->customer;
        $customerHref = $customer !== null && $context->hasPermission('customers.view')
            ? route('app.customers.show', $route + ['customer' => $customer->public_id], false)
            : null;

        $actions[] = $customerHref === null
            ? $this->unavailableAction(
                'view_customer',
                'Ver cliente',
                $customer === null
                    ? 'La cita no tiene un cliente asociado.'
                    : 'Se requiere el permiso customers.view.',
            )
            : $this->linkAction('view_customer', 'Ver cliente', $customerHref);

        $actions[] = $customerHref === null
            ? $this->unavailableAction(
                'view_profile_360',
                'Ver Perfil 360',
                $customer === null
                    ? 'La cita no tiene un cliente asociado.'
                    : 'Se requiere el permiso customers.view.',
            )
            : $this->linkAction('view_profile_360', 'Ver Perfil 360', $customerHref);

        $barber = $appointment->barber;
        $canViewBarber = $context->hasPermission('barbers.view')
            || ($context->mustLimitToOwnBarber() && $context->ownBarber()?->id === $barber?->id);

        $actions[] = $barber !== null && $canViewBarber
            ? $this->linkAction(
                'view_barber',
                'Ver barbero',
                route('app.barbers.show', $route + ['barber' => $barber->public_id], false),
            )
            : $this->unavailableAction(
                'view_barber',
                'Ver barbero',
                $barber === null
                    ? 'La cita no tiene un barbero asociado.'
                    : 'No existe un flujo de consulta autorizado para este barbero.',
            );

        $branch = $appointment->branch;
        $actions[] = $branch !== null && $context->hasPermission('branches.update')
            ? $this->linkAction(
                'view_branch',
                'Abrir sucursal',
                route('app.branches.edit', $route + ['branch' => $branch->public_id], false),
            )
            : $this->unavailableAction(
                'view_branch',
                'Abrir sucursal',
                $branch === null
                    ? 'La cita no tiene una sucursal asociada.'
                    : 'Se requiere el permiso branches.update; no existe una ruta de solo lectura para sucursales.',
            );

        $actions[] = $this->linkAction(
            'view_activity',
            'Ver en centro de actividad',
            route('app.activity.index', $route + [
                'date' => $localDate,
                'appointment' => $appointment->public_id,
            ], false),
        );

        foreach (self::ACTION_LABELS as $key => $label) {
            $actions[] = $this->transitionAction($appointment, $context, $key, $label);
        }

        $actions[] = $this->unavailableAction(
            'view_sale',
            'Ver venta relacionada',
            'No existen ventas, pagos, descuentos ni reembolsos registrados en el sistema.',
        );
        $actions[] = $this->unavailableAction(
            'edit_appointment',
            'Modificar cita',
            'El sistema no expone un flujo HTTP para modificar citas.',
        );
        $actions[] = $this->unavailableAction(
            'create_appointment',
            'Crear cita',
            'El sistema no expone un flujo HTTP de creación de citas.',
        );

        return $actions;
    }

    private function transitionAction(
        Appointment $appointment,
        TenantContext $context,
        string $key,
        string $label,
    ): array {
        if (! in_array($appointment->status, self::TRANSITIONS[$key], true)) {
            return $this->unavailableAction(
                $key,
                $label,
                'La cita no está en un estado compatible con esta acción.',
            );
        }

        $permission = self::ACTION_PERMISSIONS[$key];

        if (! $context->hasPermission($permission)) {
            return $this->unavailableAction(
                $key,
                $label,
                'Se requiere el permiso '.$permission.'.',
            );
        }

        return $this->unavailableAction($key, $label, self::ROUTE_REASONS[$key]);
    }

    private function linkAction(string $key, string $label, string $href): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'kind' => 'link',
            'href' => $href,
            'method' => 'GET',
            'enabled' => true,
            'reason' => null,
        ];
    }

    private function unavailableAction(string $key, string $label, string $reason): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'kind' => 'unavailable',
            'href' => null,
            'method' => null,
            'enabled' => false,
            'reason' => $reason,
        ];
    }

    private function options(Tenant $tenant, TenantContext $context): array
    {
        $tenantTimezone = $this->timezoneResolver->resolve($tenant);
        $branches = $context->hasPermission('branches.view')
            ? Branch::query()->where('tenant_id', $tenant->id)->orderBy('name')->get([
                'id', 'public_id', 'name', 'timezone',
            ])->map(fn (Branch $branch): array => [
                'value' => $branch->public_id,
                'label' => $branch->name,
                'timezone' => $this->scope->safeTimezone(
                    $branch->timezone ?: $tenantTimezone,
                    $tenantTimezone,
                ),
            ])->all()
            : [];

        $barbers = $context->hasPermission('barbers.view')
            ? Barber::query()->where('tenant_id', $tenant->id)->orderBy('first_name')->get([
                'id', 'public_id', 'first_name', 'last_name',
            ])->map(fn (Barber $barber): array => [
                'value' => $barber->public_id,
                'label' => trim($barber->first_name.' '.$barber->last_name),
            ])->all()
            : [];

        $statuses = [];
        foreach (ExecutiveReportDefinitions::FILTER_STATUSES as $status) {
            $statuses[] = [
                'value' => $status,
                'label' => ExecutiveReportDefinitions::STATUS_LABELS[$status] ?? $status,
            ];
        }

        $timeWindows = [];
        foreach (AppointmentDayScope::TIME_WINDOWS as $window) {
            $timeWindows[] = [
                'value' => $window,
                'label' => AppointmentDayScope::TIME_WINDOW_LABELS[$window],
            ];
        }

        return [
            'branches' => $branches,
            'barbers' => $barbers,
            'statuses' => $statuses,
            'time_windows' => $timeWindows,
            'per_page' => self::PER_PAGE,
        ];
    }

    private function unavailable(): array
    {
        return [
            [
                'key' => 'lifecycle_transitions',
                'label' => 'Cambios de estado',
                'reason' => 'D-AR-08 define la secuencia real, pero el sistema no expone rutas HTTP para ejecutarla; no se inventan transiciones.',
            ],
            [
                'key' => 'rescheduling',
                'label' => 'Reprogramación',
                'reason' => 'No existe un flujo HTTP para reprogramar citas ni una decisión aprobada que permita automatizarlo.',
            ],
            [
                'key' => 'sales_follow_up',
                'label' => 'Seguimiento comercial',
                'reason' => 'No existen ventas, pagos, descuentos ni reembolsos registrados en el sistema.',
            ],
            [
                'key' => 'notifications',
                'label' => 'Avisos automáticos',
                'reason' => 'Las decisiones D-19 y D-20 bloque B no autorizan notificaciones de vencimiento.',
            ],
        ];
    }

    private function notice(string $tenantTimezone, array $timezones): string
    {
        $suffix = count($timezones) > 1
            ? ' Los horarios se muestran en la zona registrada en cada cita; la fecha de referencia del espacio es '.$tenantTimezone.'.'
            : ' Los horarios se muestran en '.$tenantTimezone.'.';

        return 'Citas reales del día con seguimiento derivado de sus estados registrados.'.$suffix
            .' Las operaciones de atención permanecen deshabilitadas porque el sistema no expone rutas de cambio de estado.';
    }
}
