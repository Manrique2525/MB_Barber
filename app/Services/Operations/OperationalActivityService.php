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

final class OperationalActivityService
{
    public const SECTIONS = ['all', 'attention', 'upcoming', 'cancelled', 'completed', 'no_show'];

    public const PER_PAGE = [15, 25, 50];

    public function __construct(
        private readonly TenantTimezoneResolver $timezoneResolver,
        private readonly AppointmentDayScope $scope,
    ) {}

    /** @param array<string, mixed> $filters */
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
                'section' => (string) $filters['section'],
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

    /** @param array<string, array{start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    private function summary(Builder $base, array $bounds, CarbonImmutable $now): array
    {
        $definitions = [
            'attention' => ['Requiere atención', 'warning'],
            'upcoming' => ['Próximas', 'neutral'],
            'cancelled' => ['Canceladas', 'neutral'],
            'completed' => ['Completadas', 'success'],
            'no_show' => ['No asistió', 'danger'],
        ];

        $summary = [];
        $total = 0;

        foreach ($definitions as $section => [$label, $tone]) {
            $query = clone $base;
            $this->scope->applySection($query, $section, $bounds, $now);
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
            'label' => 'Actividades del día',
            'count' => $total,
            'tone' => 'primary',
        ]);

        return $summary;
    }

    /**
     * @param  array<string, array{start: CarbonImmutable, end_exclusive: CarbonImmutable}>  $bounds
     * @param  array<string, mixed>  $filters
     */
    private function items(
        Builder $base,
        array $bounds,
        CarbonImmutable $now,
        array $filters,
        TenantContext $context,
        Tenant $tenant,
    ): array {
        $query = clone $base;
        $this->scope->applySection($query, (string) $filters['section'], $bounds, $now);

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
                'appointments.occupied_start_at_utc',
                'appointments.occupied_end_at_utc',
                'appointments.local_timezone',
                'appointments.cancellation_reason',
                'appointments.cancelled_at_utc',
                'appointments.completed_at_utc',
                'appointments.no_show_at_utc',
            ])
            ->with([
                'branch:id,public_id,name,timezone',
                'barber:id,public_id,first_name,last_name',
                'customer:id,public_id,first_name,last_name,is_active',
                'services:id,appointment_id,service_name_snapshot,duration_minutes_snapshot,sort_order',
            ])
            ->orderBy('appointments.start_at_utc')
            ->orderBy('appointments.public_id')
            ->paginate((int) $filters['per_page'], ['*'], 'page', (int) $filters['page']);

        return $this->paginatorPayload($paginator, $now, $context, $tenant);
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

    /** @return array<string, mixed> */
    private function item(Appointment $appointment, CarbonImmutable $now, TenantContext $context, Tenant $tenant): array
    {
        $timezone = $this->scope->safeTimezone($appointment->local_timezone, $this->timezoneResolver->resolve($tenant));
        $section = $this->sectionFor($appointment, $now);
        $priority = $this->priorityFor($section, $appointment, $now);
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
            'status' => $appointment->status,
            'status_label' => ExecutiveReportDefinitions::STATUS_LABELS[$appointment->status] ?? $appointment->status,
            'priority' => $priority['key'],
            'priority_label' => $priority['label'],
            'reason' => $priority['reason'],
            'date' => $this->timezoneResolver->toLocal($appointment->start_at_utc, $timezone)->toDateString(),
            'time' => $this->timezoneResolver->toLocal($appointment->start_at_utc, $timezone)->format('H:i'),
            'end_time' => $this->timezoneResolver->toLocal($appointment->end_at_utc, $timezone)->format('H:i'),
            'timezone' => $timezone,
            'timezone_origin' => $branch !== null && $branch->timezone !== null ? 'branch' : 'tenant',
            'event' => $this->event($appointment, $timezone),
            'branch' => $branch === null ? null : [
                'public_id' => $branch->public_id,
                'name' => $branch->name,
                'timezone' => $this->scope->safeTimezone(
                    $branch->timezone ?: $this->timezoneResolver->resolve($tenant),
                    $this->timezoneResolver->resolve($tenant),
                ),
            ],
            'barber' => $barber === null ? null : [
                'public_id' => $barber->public_id,
                'name' => trim($barber->first_name.' '.$barber->last_name),
            ],
            'customer' => $customer === null ? null : [
                'public_id' => $customer->public_id,
                'display_name' => $customer->full_name,
                'is_active' => (bool) $customer->is_active,
                'is_merged' => $customer->isMerged(),
            ],
            'services' => $services,
            'pending_services' => in_array($section, ['attention', 'upcoming'], true)
                ? array_column($services, 'name')
                : [],
            'cancellation_reason' => $appointment->status === Appointment::STATUS_CANCELLED
                ? $appointment->cancellation_reason
                : null,
            'actions' => $this->actions($appointment, $context, $tenant),
        ];
    }

    /** @return array<string, string|null> */
    private function event(Appointment $appointment, string $timezone): array
    {
        $column = AppointmentDayScope::TERMINAL_COLUMNS[$appointment->status] ?? null;
        $moment = $column === null ? null : $appointment->{$column};

        if (! $moment instanceof CarbonImmutable && $moment !== null) {
            $moment = CarbonImmutable::instance($moment);
        }

        return [
            'label' => match ($appointment->status) {
                Appointment::STATUS_CANCELLED => 'Cancelada',
                Appointment::STATUS_COMPLETED => 'Completada',
                Appointment::STATUS_NO_SHOW => 'No asistió',
                default => null,
            },
            'date' => $moment === null ? null : $this->timezoneResolver->toLocal($moment, $timezone)->toDateString(),
            'time' => $moment === null ? null : $this->timezoneResolver->toLocal($moment, $timezone)->format('H:i'),
        ];
    }

    private function sectionFor(Appointment $appointment, CarbonImmutable $now): string
    {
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

    /** @return array{key: string, label: string, reason: string} */
    private function priorityFor(string $section, Appointment $appointment, CarbonImmutable $now): array
    {
        if ($section === 'attention') {
            if ($appointment->status === Appointment::STATUS_IN_SERVICE) {
                return ['key' => 'high', 'label' => 'Atención inmediata', 'reason' => 'La cita está en servicio.'];
            }

            if ($appointment->status === Appointment::STATUS_CHECKED_IN) {
                return ['key' => 'high', 'label' => 'Atención inmediata', 'reason' => 'La cita tiene check-in registrado.'];
            }

            return ['key' => 'high', 'label' => 'Atención inmediata', 'reason' => 'La hora de inicio ya pasó y la cita no tiene estado terminal.'];
        }

        if ($section === 'upcoming') {
            return ['key' => 'medium', 'label' => 'Programada', 'reason' => 'La cita conserva un estado no terminal y su hora está por venir.'];
        }

        return [
            'key' => 'low',
            'label' => 'Registro del día',
            'reason' => 'El evento ya fue registrado; no requiere una acción automática.',
        ];
    }

    private function sectionLabel(string $section): string
    {
        return match ($section) {
            'attention' => 'Requiere atención',
            'upcoming' => 'Próximas',
            'cancelled' => 'Canceladas',
            'completed' => 'Completadas',
            'no_show' => 'No asistió',
            default => 'Actividad',
        };
    }

    /** @return list<array<string, mixed>> */
    private function actions(Appointment $appointment, TenantContext $context, Tenant $tenant): array
    {
        $route = ['tenantSlug' => $tenant->slug];
        $actions = [];

        $actions[] = $this->linkAction(
            'view_activity',
            'Ver detalle',
            route('app.activity.index', $route + [
                'date' => $this->timezoneResolver->toLocal(
                    $appointment->start_at_utc,
                    $this->scope->safeTimezone($appointment->local_timezone, $this->timezoneResolver->resolve($tenant)),
                )->toDateString(),
                'appointment' => $appointment->public_id,
            ], false),
        );

        $customer = $appointment->customer;
        $actions[] = $customer !== null && $context->hasPermission('customers.view')
            ? $this->linkAction(
                'view_customer',
                'Ver cliente',
                route('app.customers.show', $route + ['customer' => $customer->public_id], false),
            )
            : $this->unavailableAction(
                'view_customer',
                'Ver cliente',
                $customer === null
                    ? 'La cita no tiene un cliente asociado.'
                    : 'Se requiere el permiso customers.view.',
            );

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

        $actions[] = $this->unavailableAction(
            'manage_appointment',
            'Gestionar cita',
            'El sistema no expone una ruta para cambiar el estado de la cita.',
        );
        $actions[] = $this->unavailableAction(
            'create_appointment',
            'Crear cita',
            'El sistema no expone un flujo HTTP de creación de citas.',
        );

        return $actions;
    }

    /** @return array<string, mixed> */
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

    /** @return array<string, mixed> */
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
        $branches = $context->hasPermission('branches.view')
            ? Branch::query()->where('tenant_id', $tenant->id)->orderBy('name')->get([
                'id', 'public_id', 'name', 'timezone',
            ])->map(fn (Branch $branch): array => [
                'value' => $branch->public_id,
                'label' => $branch->name,
                'timezone' => $this->scope->safeTimezone(
                    $branch->timezone ?: $this->timezoneResolver->resolve($tenant),
                    $this->timezoneResolver->resolve($tenant),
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

        $sections = [];
        foreach (self::SECTIONS as $section) {
            $sections[] = [
                'value' => $section,
                'label' => $section === 'all' ? 'Todas las actividades' : $this->sectionLabel($section),
            ];
        }

        return [
            'branches' => $branches,
            'barbers' => $barbers,
            'sections' => $sections,
            'per_page' => self::PER_PAGE,
        ];
    }

    /** @return list<array<string, string>> */
    private function unavailable(): array
    {
        return [
            [
                'key' => 'commercial_follow_up',
                'label' => 'Seguimiento comercial',
                'reason' => 'No existen ventas, pagos, descuentos ni reembolsos registrados en el sistema.',
            ],
            [
                'key' => 'recent_modifications',
                'label' => 'Modificaciones recientes',
                'reason' => 'El modelo solo registra el estado actual y su historial de transiciones; no hay un registro confiable de cambios de campo que permita clasificarlos como actividad.',
            ],
            [
                'key' => 'notifications',
                'label' => 'Avisos automáticos',
                'reason' => 'Las decisiones D-19 y D-20 bloque B no autorizan notificaciones de vencimiento.',
            ],
        ];
    }

    /** @param list<string> $timezones */
    private function notice(string $tenantTimezone, array $timezones): string
    {
        $suffix = count($timezones) > 1
            ? ' Los horarios se muestran en la zona registrada en cada cita; la fecha de referencia del espacio es '.$tenantTimezone.'.'
            : ' Los horarios se muestran en '.$tenantTimezone.'.';

        return 'Actividades reales derivadas de citas y sus estados registrados.'.$suffix;
    }
}
