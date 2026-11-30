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

    private const ACTIVE_STATUSES = [
        Appointment::STATUS_PENDING,
        Appointment::STATUS_CONFIRMED,
        Appointment::STATUS_CHECKED_IN,
        Appointment::STATUS_IN_SERVICE,
    ];

    private const OVERDUE_STATUSES = [
        Appointment::STATUS_PENDING,
        Appointment::STATUS_CONFIRMED,
    ];

    private const LIVE_STATUSES = [
        Appointment::STATUS_CHECKED_IN,
        Appointment::STATUS_IN_SERVICE,
    ];

    private const TERMINAL_COLUMNS = [
        Appointment::STATUS_CANCELLED => 'cancelled_at_utc',
        Appointment::STATUS_COMPLETED => 'completed_at_utc',
        Appointment::STATUS_NO_SHOW => 'no_show_at_utc',
    ];

    public function __construct(
        private readonly TenantTimezoneResolver $timezoneResolver,
    ) {}

    /** @param array<string, mixed> $filters */
    public function index(Tenant $tenant, array $filters, TenantContext $context): array
    {
        $now = CarbonImmutable::now('UTC');
        $tenantTimezone = $this->timezoneResolver->resolve($tenant);
        $timezones = $this->timezones($tenant, $tenantTimezone);
        $bounds = $this->dayBounds((string) $filters['date'], $timezones);
        $base = $this->baseQuery($tenant, $filters, $context);

        return [
            'available' => true,
            'generated_at' => $this->localMoment($now, $tenantTimezone),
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

    /** @return list<string> */
    private function timezones(Tenant $tenant, string $tenantTimezone): array
    {
        $timezones = [$tenantTimezone];

        foreach (Branch::query()->where('tenant_id', $tenant->id)->pluck('timezone') as $timezone) {
            if ($timezone === null || $timezone === '') {
                continue;
            }

            $timezones[] = $this->safeTimezone((string) $timezone, $tenantTimezone);
        }

        foreach (Appointment::query()->where('tenant_id', $tenant->id)->distinct()->pluck('local_timezone') as $timezone) {
            $timezones[] = $this->safeTimezone((string) $timezone, $tenantTimezone);
        }

        return array_values(array_unique($timezones));
    }

    private function safeTimezone(string $timezone, string $fallback): string
    {
        try {
            return $this->timezoneResolver->assertValidTimezone($timezone);
        } catch (\InvalidArgumentException) {
            return $fallback;
        }
    }

    /** @param list<string> $timezones @return array<string, array{start: CarbonImmutable, end_exclusive: CarbonImmutable}> */
    private function dayBounds(string $date, array $timezones): array
    {
        $bounds = [];

        foreach ($timezones as $timezone) {
            $bounds[$timezone] = [
                'start' => CarbonImmutable::parse($date.' 00:00:00', $timezone)->utc(),
                'end_exclusive' => CarbonImmutable::parse($date.' 00:00:00', $timezone)->addDay()->utc(),
            ];
        }

        return $bounds;
    }

    /** @param array<string, mixed> $filters */
    private function baseQuery(Tenant $tenant, array $filters, TenantContext $context): Builder
    {
        $query = Appointment::query()->where('appointments.tenant_id', $tenant->id);
        $branchId = $this->resolveId(Branch::class, (string) $filters['branch'], $tenant);
        $barberId = $this->resolveId(Barber::class, (string) $filters['barber'], $tenant);
        $appointmentId = $this->resolveId(Appointment::class, (string) $filters['appointment'], $tenant);

        if ($branchId !== null) {
            $query->where('appointments.branch_id', $branchId);
        }

        if ($context->mustLimitToOwnBarber()) {
            $ownBarber = $context->ownBarber();
            $requestedBarber = (string) $filters['barber'];

            if ($ownBarber === null || ($requestedBarber !== 'all' && $requestedBarber !== $ownBarber->public_id)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('appointments.barber_id', $ownBarber->id);
            }
        } elseif ($barberId !== null) {
            $query->where('appointments.barber_id', $barberId);
        }

        if ($appointmentId !== null) {
            $query->where('appointments.id', $appointmentId);
        }

        return $query;
    }

    private function resolveId(string $modelClass, string $publicId, Tenant $tenant): ?int
    {
        if ($publicId === '' || $publicId === 'all') {
            return null;
        }

        $id = $modelClass::query()
            ->where('tenant_id', $tenant->id)
            ->where('public_id', $publicId)
            ->value('id');

        return $id === null ? null : (int) $id;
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
            $this->applySection($query, $section, $bounds, $now);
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
        $this->applySection($query, (string) $filters['section'], $bounds, $now);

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
        $timezone = $this->safeTimezone($appointment->local_timezone, $this->timezoneResolver->resolve($tenant));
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
                'timezone' => $this->safeTimezone(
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
        $column = self::TERMINAL_COLUMNS[$appointment->status] ?? null;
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
        if (in_array($appointment->status, self::LIVE_STATUSES, true)) {
            return 'attention';
        }

        if (in_array($appointment->status, self::OVERDUE_STATUSES, true)) {
            return $appointment->start_at_utc->lessThan($now) ? 'attention' : 'upcoming';
        }

        return in_array($appointment->status, array_keys(self::TERMINAL_COLUMNS), true)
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
                    $this->safeTimezone($appointment->local_timezone, $this->timezoneResolver->resolve($tenant)),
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

    /** @param array<string, array{start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    private function applySection(Builder $query, string $section, array $bounds, CarbonImmutable $now): void
    {
        switch ($section) {
            case 'attention':
                $this->applyScheduleWindow($query, $bounds);
                $query->where(function (Builder $outer) use ($now): void {
                    $outer->whereIn('appointments.status', self::LIVE_STATUSES)
                        ->orWhere(function (Builder $late) use ($now): void {
                            $late->whereIn('appointments.status', self::OVERDUE_STATUSES)
                                ->where('appointments.start_at_utc', '<', $now);
                        });
                });
                break;
            case 'upcoming':
                $this->applyScheduleWindow($query, $bounds);
                $query->whereIn('appointments.status', self::OVERDUE_STATUSES)
                    ->where('appointments.start_at_utc', '>=', $now);
                break;
            case 'cancelled':
            case 'completed':
            case 'no_show':
                $query->where('appointments.status', $section)
                    ->whereNotNull('appointments.'.self::TERMINAL_COLUMNS[$section]);
                $this->applyEventWindow($query, $bounds, self::TERMINAL_COLUMNS[$section]);
                break;
            case 'all':
            default:
                $query->where(function (Builder $outer) use ($bounds): void {
                    $outer->where(function (Builder $active) use ($bounds): void {
                        $active->whereIn('appointments.status', self::ACTIVE_STATUSES);
                        $this->applyScheduleWindow($active, $bounds);
                    })->orWhere(function (Builder $terminal) use ($bounds): void {
                        $terminal->where(function (Builder $statuses): void {
                            foreach (self::TERMINAL_COLUMNS as $status => $column) {
                                $statuses->orWhere(function (Builder $one) use ($status, $column): void {
                                    $one->where('appointments.status', $status)
                                        ->whereNotNull('appointments.'.$column);
                                });
                            }
                        });
                        $this->applyAnyEventWindow($terminal, $bounds);
                    });
                });
                break;
        }
    }

    /** @param array<string, array{start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    private function applyScheduleWindow(Builder $query, array $bounds): void
    {
        $query->where(function (Builder $outer) use ($bounds): void {
            foreach ($bounds as $timezone => $range) {
                $outer->orWhere(function (Builder $inner) use ($timezone, $range): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where('appointments.start_at_utc', '>=', $range['start'])
                        ->where('appointments.start_at_utc', '<', $range['end_exclusive']);
                });
            }
        });
    }

    /** @param array<string, array{start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    private function applyEventWindow(Builder $query, array $bounds, string $column): void
    {
        $query->where(function (Builder $outer) use ($bounds, $column): void {
            foreach ($bounds as $timezone => $range) {
                $outer->orWhere(function (Builder $inner) use ($timezone, $range, $column): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where('appointments.'.$column, '>=', $range['start'])
                        ->where('appointments.'.$column, '<', $range['end_exclusive']);
                });
            }
        });
    }

    /** @param array<string, array{start: CarbonImmutable, end_exclusive: CarbonImmutable}> $bounds */
    private function applyAnyEventWindow(Builder $query, array $bounds): void
    {
        $query->where(function (Builder $outer) use ($bounds): void {
            foreach ($bounds as $timezone => $range) {
                $outer->orWhere(function (Builder $inner) use ($timezone, $range): void {
                    $inner->where('appointments.local_timezone', $timezone)
                        ->where(function (Builder $events) use ($range): void {
                            foreach (self::TERMINAL_COLUMNS as $column) {
                                $events->orWhere(function (Builder $one) use ($column, $range): void {
                                    $one->where('appointments.'.$column, '>=', $range['start'])
                                        ->where('appointments.'.$column, '<', $range['end_exclusive']);
                                });
                            }
                        });
                });
            }
        });
    }

    private function options(Tenant $tenant, TenantContext $context): array
    {
        $branches = $context->hasPermission('branches.view')
            ? Branch::query()->where('tenant_id', $tenant->id)->orderBy('name')->get([
                'id', 'public_id', 'name', 'timezone',
            ])->map(fn (Branch $branch): array => [
                'value' => $branch->public_id,
                'label' => $branch->name,
                'timezone' => $this->safeTimezone(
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

    /** @return array{date: string, time: string} */
    private function localMoment(CarbonImmutable $moment, string $timezone): array
    {
        $local = $this->timezoneResolver->toLocal($moment, $timezone);

        return [
            'date' => $local->toDateString(),
            'time' => $local->format('H:i'),
        ];
    }
}
