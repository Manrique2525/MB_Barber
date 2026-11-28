<?php

namespace App\Services\Executive;

use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\Executive\ExecutiveReportDefinitions;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class ExecutiveReportService
{
    public function __construct(
        private TenantTimezoneResolver $timezoneResolver,
        private TenantContext $context,
        private ExecutiveDashboardService $dashboardService,
    ) {}

    public function report(Tenant $tenant, array $filters): array
    {
        $report = (string) $filters['report'];
        $scope = $this->scope($tenant, $filters);
        $definition = ExecutiveReportDefinitions::exportReport($report)
            ?? ExecutiveReportDefinitions::REPORTS['summary'];

        return [
            'available' => true,
            'filters' => $filters,
            'report' => $report,
            'definition' => [
                'label' => $definition['label'],
                'description' => $definition['description'],
            ],
            'table' => $this->table($tenant, $filters, $scope, $report, (int) $filters['per_page']),
            'options' => $this->dashboardService->options(),
            'notice' => 'Reporte de solo lectura. No se calculan ventas, pagos ni comisiones porque no existen estructuras contables reales para ellas.',
        ];
    }

    public function headers(string $report): array
    {
        return match ($report) {
            'summary' => ['Indicador', 'Valor', 'Detalle'],
            'daily' => ['Periodo', 'Clave', 'Citas', 'Completadas', 'Canceladas', 'No asistió'],
            'services' => ['Servicio', 'Identificador público', 'Reservas', 'Citas afectadas'],
            'barbers' => ['Barbero', 'Identificador público', 'Citas', 'Detalle'],
            'branches' => ['Sucursal', 'Identificador público', 'Citas', 'Detalle'],
            'customers' => ['Cliente', 'Identificador público', 'Alta', 'Citas completadas', 'Nuevo', 'Recurrente'],
            'appointments' => ['Fecha', 'Hora', 'Cita', 'Estado', 'Sucursal', 'Barbero', 'Cliente', 'Servicios reservados'],
            default => ['Detalle'],
        };
    }

    public function count(Tenant $tenant, array $filters): int
    {
        $report = (string) $filters['report'];
        $scope = $this->scope($tenant, $filters);

        if ($report === 'summary' || $report === 'daily') {
            $summary = $this->dashboardService->summary($tenant, $filters);

            return $report === 'summary'
                ? count($this->summaryRows($summary))
                : count($this->dailyRows($summary));
        }

        return match ($report) {
            'services' => $this->groupCount($this->servicesBuilder($tenant, $scope)),
            'barbers' => $this->groupCount($this->barbersBuilder($scope)),
            'branches' => $this->groupCount($this->branchesBuilder($scope)),
            'customers' => $this->groupCount($this->customersBuilder($tenant, $scope)),
            'appointments' => (int) $this->appointmentsBuilder($tenant, $scope)->count(),
            default => 0,
        };
    }

    public function forExport(Tenant $tenant, array $filters): Generator
    {
        $report = (string) $filters['report'];
        $scope = $this->scope($tenant, $filters);

        if ($report === 'summary') {
            foreach ($this->summaryRows($this->dashboardService->summary($tenant, $filters)) as $row) {
                yield $row;
            }

            return;
        }

        if ($report === 'daily') {
            foreach ($this->dailyRows($this->dashboardService->summary($tenant, $filters)) as $row) {
                yield $row;
            }

            return;
        }

        [$builder, $formatter] = match ($report) {
            'services' => [
                $this->servicesBuilder($tenant, $scope),
                fn (object $row): array => $this->formatServiceRow($row),
            ],
            'barbers' => [
                $this->barbersBuilder($scope),
                fn (object $row): array => $this->formatBarberRow($row),
            ],
            'branches' => [
                $this->branchesBuilder($scope),
                fn (object $row): array => $this->formatBranchRow($row),
            ],
            'customers' => [
                $this->customersBuilder($tenant, $scope),
                fn (object $row): array => $this->formatCustomerRow($row, $scope['period']),
            ],
            'appointments' => [
                $this->appointmentsBuilder($tenant, $scope),
                fn (object $row): array => $this->formatAppointmentRow($row, $scope['period']),
            ],
            default => [null, null],
        };

        if ($builder === null || $formatter === null) {
            return;
        }

        foreach ($builder->cursor() as $row) {
            yield $formatter($row);
        }
    }

    private function scope(Tenant $tenant, array $filters): array
    {
        $period = new ExecutivePeriod($tenant, $filters, $this->timezoneResolver);
        $query = new ExecutiveReportQuery($tenant, $filters, $period, $this->context);
        $context = $query->context();
        $bounds = $period->appointmentBounds($query->timezones($context));

        return [
            'period' => $period,
            'query' => $query,
            'context' => $context,
            'bounds' => $bounds,
        ];
    }

    private function table(Tenant $tenant, array $filters, array $scope, string $report, int $perPage): array
    {
        if ($report === 'summary') {
            return $this->plainTable($this->headers($report), $this->summaryRows($this->dashboardService->summary($tenant, $filters)));
        }

        if ($report === 'daily') {
            return $this->plainTable($this->headers($report), $this->dailyRows($this->dashboardService->summary($tenant, $filters)));
        }

        [$builder, $formatter] = match ($report) {
            'services' => [
                $this->servicesBuilder($tenant, $scope),
                fn (object $row): array => $this->formatServiceRow($row),
            ],
            'barbers' => [
                $this->barbersBuilder($scope),
                fn (object $row): array => $this->formatBarberRow($row),
            ],
            'branches' => [
                $this->branchesBuilder($scope),
                fn (object $row): array => $this->formatBranchRow($row),
            ],
            'customers' => [
                $this->customersBuilder($tenant, $scope),
                fn (object $row): array => $this->formatCustomerRow($row, $scope['period']),
            ],
            'appointments' => [
                $this->appointmentsBuilder($tenant, $scope),
                fn (object $row): array => $this->formatAppointmentRow($row, $scope['period']),
            ],
            default => [null, null],
        };

        if ($builder === null || $formatter === null) {
            return $this->plainTable($this->headers($report), []);
        }

        $paginator = $builder->paginate($perPage)->through($formatter);

        return [
            'headers' => $this->headers($report),
            'rows' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    private function plainTable(array $headers, array $rows): array
    {
        return [
            'headers' => $headers,
            'rows' => $rows,
            'pagination' => null,
        ];
    }

    private function summaryRows(array $summary): array
    {
        $kpis = $summary['kpis'];
        $rows = [
            ['Citas en periodo', $kpis['appointments'], 'Citas registradas según los filtros aplicados'],
            ['Citas completadas', $kpis['completed'], 'Estado definitivo completada'],
            ['Citas canceladas', $kpis['cancelled'], 'Estado definitivo cancelada'],
            ['No asistió', $kpis['no_shows'], 'Estado definitivo no asistió'],
            ['Servicios reservados', $kpis['services_reserved'], 'Líneas de servicio snapshotadas en citas'],
            ['Clientes nuevos', $kpis['new_customers'], 'Altas no fusionadas creadas en el periodo'],
            ['Clientes con citas completadas', $kpis['customers_with_completed'], 'Clientes no fusionados con al menos una cita completada'],
            ['Clientes recurrentes', $kpis['recurring_customers'], 'Clientes no fusionados con al menos dos citas completadas en el periodo'],
        ];

        foreach ($summary['comparison'] as $row) {
            $rows[] = [
                $row['label'].' (anterior)',
                $row['previous'],
                'Periodo inmediatamente anterior de igual duración',
            ];
            $rows[] = [
                $row['label'].' (cambio)',
                $row['delta'],
                'Diferencia contra el periodo anterior',
            ];
        }

        foreach ($summary['unavailable_metrics'] as $metric) {
            $rows[] = [$metric['label'], 'No disponible', $metric['reason']];
        }

        return $rows;
    }

    private function dailyRows(array $summary): array
    {
        return collect($summary['series']['points'])
            ->map(fn (array $point): array => [
                $point['label'],
                $point['key'],
                $point['appointments'],
                $point['completed'],
                $point['cancelled'],
                $point['no_shows'],
            ])
            ->all();
    }

    private function servicesBuilder(Tenant $tenant, array $scope): Builder
    {
        $appointmentIds = $scope['query']
            ->appointments($scope['context'], $scope['bounds'])
            ->clone()
            ->select('appointments.id');

        return DB::table('appointment_services')
            ->joinSub($appointmentIds, 'filtered_appointments', fn ($join) => $join
                ->on('filtered_appointments.id', '=', 'appointment_services.appointment_id'))
            ->leftJoin('services', 'services.id', '=', 'appointment_services.service_id')
            ->where('appointment_services.tenant_id', $tenant->id)
            ->selectRaw('
                COALESCE(appointment_services.service_name_snapshot, services.name) as name,
                services.public_id as public_id,
                COUNT(*) as reservations,
                COUNT(DISTINCT appointment_services.appointment_id) as appointments_count
            ')
            ->groupBy(
                'appointment_services.service_id',
                'appointment_services.service_name_snapshot',
                'services.public_id',
                'services.name',
            )
            ->orderByDesc('reservations')
            ->orderBy('name');
    }

    private function barbersBuilder(array $scope): Builder
    {
        return $scope['query']
            ->appointments($scope['context'], $scope['bounds'])
            ->join('barbers', 'barbers.id', '=', 'appointments.barber_id')
            ->selectRaw('barbers.public_id as public_id, CONCAT(barbers.first_name, " ", barbers.last_name) as name, COUNT(*) as total')
            ->groupBy('barbers.id', 'barbers.public_id', 'barbers.first_name', 'barbers.last_name')
            ->orderByDesc('total')
            ->orderBy('name');
    }

    private function branchesBuilder(array $scope): Builder
    {
        return $scope['query']
            ->appointments($scope['context'], $scope['bounds'])
            ->join('branches', 'branches.id', '=', 'appointments.branch_id')
            ->selectRaw('branches.public_id as public_id, branches.name as name, COUNT(*) as total')
            ->groupBy('branches.id', 'branches.public_id', 'branches.name')
            ->orderByDesc('total')
            ->orderBy('name');
    }

    private function customersBuilder(Tenant $tenant, array $scope): Builder
    {
        $completedCounts = $scope['query']
            ->appointments($scope['context'], $scope['bounds'], ['status' => 'completed'])
            ->whereNotNull('appointments.customer_id')
            ->join('customers', 'customers.id', '=', 'appointments.customer_id')
            ->whereNull('customers.merged_into_customer_id')
            ->selectRaw('appointments.customer_id as customer_id, COUNT(*) as completed_count')
            ->groupBy('appointments.customer_id');

        $tenantBounds = $scope['period']->tenantBounds();

        return DB::table('customers')
            ->leftJoinSub($completedCounts, 'completed', 'completed.customer_id', '=', 'customers.id')
            ->where('customers.tenant_id', $tenant->id)
            ->whereNull('customers.merged_into_customer_id')
            ->where(function (Builder $query) use ($tenantBounds): void {
                $query->whereBetween('customers.created_at', [
                    $tenantBounds['start'],
                    $tenantBounds['end_exclusive'],
                ])->orWhereRaw('COALESCE(completed.completed_count, 0) > 0');
            })
            ->selectRaw('
                customers.public_id as public_id,
                CONCAT(customers.first_name, " ", customers.last_name) as name,
                customers.created_at as created_at,
                COALESCE(completed.completed_count, 0) as completed_count
            ')
            ->orderByDesc('customers.created_at')
            ->orderBy('customers.first_name');
    }

    private function appointmentsBuilder(Tenant $tenant, array $scope): Builder
    {
        $serviceSummary = DB::table('appointment_services')
            ->where('tenant_id', $tenant->id)
            ->selectRaw('appointment_id, COUNT(*) as service_count, GROUP_CONCAT(service_name_snapshot ORDER BY sort_order SEPARATOR ", ") as service_names')
            ->groupBy('appointment_id');

        return $scope['query']
            ->appointments($scope['context'], $scope['bounds'])
            ->join('branches', 'branches.id', '=', 'appointments.branch_id')
            ->join('barbers', 'barbers.id', '=', 'appointments.barber_id')
            ->leftJoin('customers', 'customers.id', '=', 'appointments.customer_id')
            ->leftJoinSub($serviceSummary, 'service_summary', 'service_summary.appointment_id', '=', 'appointments.id')
            ->selectRaw('
                appointments.public_id as public_id,
                appointments.start_at_utc as start_at_utc,
                appointments.local_timezone as local_timezone,
                appointments.status as status,
                branches.name as branch_name,
                CONCAT(barbers.first_name, " ", barbers.last_name) as barber_name,
                CONCAT(customers.first_name, " ", customers.last_name) as customer_name,
                COALESCE(service_summary.service_names, "") as service_names
            ')
            ->orderByDesc('appointments.start_at_utc');
    }

    private function formatServiceRow(object $row): array
    {
        return [
            trim((string) $row->name),
            (string) ($row->public_id ?? ''),
            (int) $row->reservations,
            (int) $row->appointments_count,
        ];
    }

    private function formatBarberRow(object $row): array
    {
        return [
            trim((string) $row->name),
            (string) $row->public_id,
            (int) $row->total,
            'Citas asignadas en el periodo',
        ];
    }

    private function formatBranchRow(object $row): array
    {
        return [
            (string) $row->name,
            (string) $row->public_id,
            (int) $row->total,
            'Citas registradas en el periodo',
        ];
    }

    private function formatCustomerRow(object $row, ExecutivePeriod $period): array
    {
        $createdAt = CarbonImmutable::parse((string) $row->created_at, 'UTC');
        $bounds = $period->tenantBounds();
        $completed = (int) $row->completed_count;
        $isNew = $createdAt->greaterThanOrEqualTo($bounds['start'])
            && $createdAt->lessThan($bounds['end_exclusive']);

        return [
            trim((string) $row->name),
            (string) $row->public_id,
            $createdAt->format('Y-m-d'),
            $completed,
            $isNew ? 'Sí' : 'No',
            $completed >= 2 ? 'Sí' : 'No',
        ];
    }

    private function formatAppointmentRow(object $row, ExecutivePeriod $period): array
    {
        $timezone = (string) $row->local_timezone;

        return [
            $period->localDate($row->start_at_utc, $timezone),
            $period->localTime($row->start_at_utc, $timezone),
            (string) $row->public_id,
            ExecutiveReportDefinitions::statusLabel((string) $row->status),
            (string) $row->branch_name,
            trim((string) $row->barber_name),
            trim((string) $row->customer_name),
            (string) $row->service_names,
        ];
    }

    private function groupCount(Builder $builder): int
    {
        $subquery = (clone $builder)->reorder();

        return (int) DB::query()->fromSub($subquery, 'report_rows')->count();
    }
}
