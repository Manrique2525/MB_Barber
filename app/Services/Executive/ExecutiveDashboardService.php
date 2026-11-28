<?php

namespace App\Services\Executive;

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Support\Executive\ExecutiveReportDefinitions;
use App\Support\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final readonly class ExecutiveDashboardService
{
    public function __construct(
        private TenantTimezoneResolver $timezoneResolver,
        private TenantContext $context,
    ) {}

    public function index(Tenant $tenant, array $filters): array
    {
        $summary = $this->summary($tenant, $filters);

        if (! $summary['available']) {
            return $summary + [
                'distributions' => [
                    'statuses' => [],
                    'barbers' => [],
                    'branches' => [],
                    'services' => [],
                ],
                'options' => $this->options(),
            ];
        }

        $period = new ExecutivePeriod($tenant, $filters, $this->timezoneResolver);
        $query = new ExecutiveReportQuery($tenant, $filters, $period, $this->context);
        $context = $query->context();
        $bounds = $period->appointmentBounds($query->timezones($context));

        return $summary + [
            'distributions' => [
                'statuses' => $this->statusDistribution($query->appointments($context, $bounds)),
                'barbers' => $this->rankByBarber($query->appointments($context, $bounds)),
                'branches' => $this->rankByBranch($query->appointments($context, $bounds)),
                'services' => $this->rankByService($tenant, $query->appointments($context, $bounds)),
            ],
            'options' => $this->options(),
        ];
    }

    public function summary(Tenant $tenant, array $filters): array
    {
        if (! $this->tablesReady()) {
            return $this->emptySummary($filters, 'Aplica las migraciones base para habilitar el dashboard ejecutivo.');
        }

        $period = new ExecutivePeriod($tenant, $filters, $this->timezoneResolver);
        $query = new ExecutiveReportQuery($tenant, $filters, $period, $this->context);
        $context = $query->context();
        $timezones = $query->timezones($context);
        $bounds = $period->appointmentBounds($timezones);
        $previousBounds = $period->appointmentBounds($timezones, true);

        $counts = $this->statusCounts($query->appointments($context, $bounds));
        $previousCounts = $this->statusCounts($query->previousAppointments($context, $previousBounds));
        $clients = $this->clientMetrics($tenant, $period, $query, $context, $bounds);
        $services = $this->serviceTotals($tenant, $query->appointments($context, $bounds));
        $series = $this->series($query->appointments($context, $bounds), $period);

        $total = $this->sumCounts($counts);
        $previousTotal = $this->sumCounts($previousCounts);
        $completed = (int) ($counts[Appointment::STATUS_COMPLETED] ?? 0);
        $previousCompleted = (int) ($previousCounts[Appointment::STATUS_COMPLETED] ?? 0);
        $cancelled = (int) ($counts[Appointment::STATUS_CANCELLED] ?? 0);
        $previousCancelled = (int) ($previousCounts[Appointment::STATUS_CANCELLED] ?? 0);
        $noShows = (int) ($counts[Appointment::STATUS_NO_SHOW] ?? 0);
        $previousNoShows = (int) ($previousCounts[Appointment::STATUS_NO_SHOW] ?? 0);

        $kpis = [
            'appointments' => $total,
            'completed' => $completed,
            'cancelled' => $cancelled,
            'no_shows' => $noShows,
            'services_reserved' => $services['reservations'],
            'new_customers' => $clients['new'],
            'recurring_customers' => $clients['recurring'],
            'customers_with_completed' => $clients['with_completed'],
        ];

        return [
            'available' => true,
            'filters' => $filters,
            'period' => [
                'current' => $period->dateRange(),
                'previous' => $period->dateRange(true),
                'timezone' => $period->tenantTimezone(),
                'granularity' => $period->granularity(),
            ],
            'access' => [
                'scope' => $context['scope'],
                'branch_restrictions' => 'none_configured',
                'restrictions_note' => 'No existe una regla de acceso por sucursal en el sistema actual; el filtro se valida contra el espacio activo.',
            ],
            'kpis' => $kpis,
            'comparison' => [
                $this->comparisonRow('Citas en periodo', $total, $previousTotal),
                $this->comparisonRow('Citas completadas', $completed, $previousCompleted),
                $this->comparisonRow('Citas canceladas', $cancelled, $previousCancelled),
                $this->comparisonRow('No asistió', $noShows, $previousNoShows),
            ],
            'series' => [
                'granularity' => $period->granularity(),
                'points' => $series,
            ],
            'unavailable_metrics' => ExecutiveReportDefinitions::UNAVAILABLE_METRICS,
            'notice' => 'Indicadores operativos de solo lectura. Las citas no se cuentan como ventas y no se calculan importes cobrados.',
        ];
    }

    private function emptySummary(array $filters, string $notice): array
    {
        return [
            'available' => false,
            'filters' => $filters,
            'period' => [
                'current' => ['from' => (string) $filters['date_from'], 'to' => (string) $filters['date_to']],
                'previous' => ['from' => '', 'to' => ''],
                'timezone' => 'UTC',
                'granularity' => 'day',
            ],
            'access' => [
                'scope' => 'tenant',
                'branch_restrictions' => 'none_configured',
                'restrictions_note' => 'No existe una regla de acceso por sucursal en el sistema actual.',
            ],
            'kpis' => array_fill_keys([
                'appointments',
                'completed',
                'cancelled',
                'no_shows',
                'services_reserved',
                'new_customers',
                'recurring_customers',
                'customers_with_completed',
            ], 0),
            'comparison' => [],
            'series' => ['granularity' => 'day', 'points' => []],
            'unavailable_metrics' => ExecutiveReportDefinitions::UNAVAILABLE_METRICS,
            'notice' => $notice,
        ];
    }

    private function comparisonRow(string $label, int $current, int $previous): array
    {
        return [
            'label' => $label,
            'current' => $current,
            'previous' => $previous,
            'delta' => $current - $previous,
        ];
    }

    private function statusCounts(Builder $query): array
    {
        $rows = $query->clone()
            ->selectRaw('appointments.status as status, COUNT(*) as total')
            ->groupBy('appointments.status')
            ->pluck('total', 'status')
            ->all();

        return collect($rows)->map(fn ($value): int => (int) $value)->all();
    }

    private function sumCounts(array $counts): int
    {
        return (int) array_sum($counts);
    }

    private function statusDistribution(Builder $query): array
    {
        $counts = $this->statusCounts($query);
        $tones = [
            Appointment::STATUS_COMPLETED => 'success',
            Appointment::STATUS_CANCELLED => 'danger',
            Appointment::STATUS_NO_SHOW => 'warning',
        ];

        return collect(ExecutiveReportDefinitions::FILTER_STATUSES)
            ->filter(fn (string $status): bool => $status !== 'all')
            ->map(fn (string $status): array => [
                'label' => ExecutiveReportDefinitions::statusLabel($status),
                'value' => (int) ($counts[$status] ?? 0),
                'detail' => 'Citas con este estado en el periodo',
                'tone' => $tones[$status] ?? 'primary',
            ])
            ->all();
    }

    private function rankByBarber(Builder $query): array
    {
        return $query->clone()
            ->join('barbers', 'barbers.id', '=', 'appointments.barber_id')
            ->selectRaw('barbers.public_id as public_id, CONCAT(barbers.first_name, " ", barbers.last_name) as name, COUNT(*) as total')
            ->groupBy('barbers.id', 'barbers.public_id', 'barbers.first_name', 'barbers.last_name')
            ->orderByDesc('total')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'public_id' => (string) $row->public_id,
                'label' => trim((string) $row->name),
                'value' => (int) $row->total,
                'detail' => 'Citas asignadas en el periodo',
            ])
            ->all();
    }

    private function rankByBranch(Builder $query): array
    {
        return $query->clone()
            ->join('branches', 'branches.id', '=', 'appointments.branch_id')
            ->selectRaw('branches.public_id as public_id, branches.name as name, COUNT(*) as total')
            ->groupBy('branches.id', 'branches.public_id', 'branches.name')
            ->orderByDesc('total')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'public_id' => (string) $row->public_id,
                'label' => (string) $row->name,
                'value' => (int) $row->total,
                'detail' => 'Citas registradas en el periodo',
            ])
            ->all();
    }

    private function rankByService(Tenant $tenant, Builder $query): array
    {
        $appointmentIds = $query->clone()->select('appointments.id');

        return DB::table('appointment_services')
            ->joinSub($appointmentIds, 'filtered_appointments', fn ($join) => $join
                ->on('filtered_appointments.id', '=', 'appointment_services.appointment_id'))
            ->where('appointment_services.tenant_id', $tenant->id)
            ->selectRaw('appointment_services.service_id as service_id, appointment_services.service_name_snapshot as name, COUNT(*) as total')
            ->groupBy('appointment_services.service_id', 'appointment_services.service_name_snapshot')
            ->orderByDesc('total')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (object $row): array => [
                'public_id' => $row->service_id === null ? null : $this->servicePublicId((int) $row->service_id),
                'label' => (string) $row->name,
                'value' => (int) $row->total,
                'detail' => 'Servicios reservados en el periodo',
            ])
            ->all();
    }

    private function serviceTotals(Tenant $tenant, Builder $query): array
    {
        $appointmentIds = $query->clone()->select('appointments.id');

        $row = DB::table('appointment_services')
            ->joinSub($appointmentIds, 'filtered_appointments', fn ($join) => $join
                ->on('filtered_appointments.id', '=', 'appointment_services.appointment_id'))
            ->where('appointment_services.tenant_id', $tenant->id)
            ->selectRaw('COUNT(*) as reservations, COUNT(DISTINCT appointment_services.appointment_id) as appointments')
            ->first();

        return [
            'reservations' => (int) ($row->reservations ?? 0),
            'appointments' => (int) ($row->appointments ?? 0),
        ];
    }

    private function servicePublicId(int $serviceId): ?string
    {
        $publicId = Service::query()->whereKey($serviceId)->value('public_id');

        return $publicId === null ? null : (string) $publicId;
    }

    private function clientMetrics(Tenant $tenant, ExecutivePeriod $period, ExecutiveReportQuery $query, array $context, array $bounds): array
    {
        $tenantBounds = $period->tenantBounds();
        $new = DB::table('customers')
            ->where('tenant_id', $tenant->id)
            ->whereNull('merged_into_customer_id')
            ->where('created_at', '>=', $tenantBounds['start'])
            ->where('created_at', '<', $tenantBounds['end_exclusive'])
            ->count();

        $completedQuery = $query->appointments($context, $bounds, ['status' => Appointment::STATUS_COMPLETED])
            ->whereNotNull('appointments.customer_id')
            ->join('customers', 'customers.id', '=', 'appointments.customer_id')
            ->whereNull('customers.merged_into_customer_id')
            ->select('appointments.customer_id')
            ->groupBy('appointments.customer_id')
            ->havingRaw('COUNT(*) >= 1');

        $withCompleted = DB::query()->fromSub($completedQuery, 'customers_with_completed')->count();

        $recurringQuery = (clone $completedQuery)->havingRaw('COUNT(*) >= 2');
        $recurring = DB::query()->fromSub($recurringQuery, 'recurring_customers')->count();

        return [
            'new' => (int) $new,
            'with_completed' => (int) $withCompleted,
            'recurring' => (int) $recurring,
        ];
    }

    private function series(Builder $query, ExecutivePeriod $period): array
    {
        $buckets = $period->bucketKeys();
        $series = [];

        foreach ($buckets as $key => $label) {
            $series[$key] = [
                'key' => (string) $key,
                'label' => (string) $label,
                'appointments' => 0,
                'completed' => 0,
                'cancelled' => 0,
                'no_shows' => 0,
            ];
        }

        $rows = $query->clone()
            ->select('appointments.start_at_utc', 'appointments.local_timezone', 'appointments.status')
            ->cursor();

        foreach ($rows as $row) {
            $localDate = $period->localDate($row->start_at_utc, (string) $row->local_timezone);
            $bucket = $period->bucket($localDate);
            $key = (string) $bucket['key'];

            if (! isset($series[$key])) {
                continue;
            }

            $series[$key]['appointments']++;

            if ($row->status === Appointment::STATUS_COMPLETED) {
                $series[$key]['completed']++;
            } elseif ($row->status === Appointment::STATUS_CANCELLED) {
                $series[$key]['cancelled']++;
            } elseif ($row->status === Appointment::STATUS_NO_SHOW) {
                $series[$key]['no_shows']++;
            }
        }

        return array_values($series);
    }

    public function options(): array
    {
        return [
            'branches' => Branch::query()
                ->orderBy('name')
                ->get(['public_id', 'name'])
                ->map(fn (Branch $branch): array => ['value' => (string) $branch->public_id, 'label' => $branch->name])
                ->all(),
            'barbers' => Barber::query()
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(['public_id', 'first_name', 'last_name'])
                ->map(fn (Barber $barber): array => [
                    'value' => (string) $barber->public_id,
                    'label' => $barber->full_name,
                ])
                ->all(),
            'services' => Service::query()
                ->orderBy('name')
                ->get(['public_id', 'name'])
                ->map(fn (Service $service): array => ['value' => (string) $service->public_id, 'label' => $service->name])
                ->all(),
            'statuses' => collect(ExecutiveReportDefinitions::FILTER_STATUSES)
                ->map(fn (string $status): array => [
                    'value' => $status,
                    'label' => ExecutiveReportDefinitions::statusLabel($status),
                ])
                ->all(),
            'per_page' => ExecutiveReportDefinitions::PER_PAGE,
            'reports' => collect(ExecutiveReportDefinitions::REPORTS)
                ->map(fn (array $definition, string $key): array => [
                    'value' => $key,
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                ])
                ->all(),
        ];
    }

    private function tablesReady(): bool
    {
        return Schema::hasTable('appointments')
            && Schema::hasTable('appointment_services')
            && Schema::hasTable('customers')
            && Schema::hasTable('branches')
            && Schema::hasTable('barbers')
            && Schema::hasTable('services');
    }
}
