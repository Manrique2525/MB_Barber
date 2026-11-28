<?php

namespace App\Services\Loyalty;

use App\Exceptions\LoyaltyAnalyticsExportException;
use App\Models\LoyaltyPointLot;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Support\Loyalty\LoyaltyAnalyticsDefinitions;
use App\Support\Loyalty\LoyaltyBalance;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final readonly class LoyaltyAnalyticsReadService
{
    private const PER_PAGE = 15;

    public function index(Tenant $tenant, array $filters): array
    {
        $perPage = $this->perPage($filters);
        $page = $this->page();

        if (! $this->tablesReady()) {
            return $this->emptyReport($filters, $perPage, 'Aplica las migraciones de lealtad para habilitar este reporte.');
        }

        [$start, $end, $endExclusive] = $this->boundaries($filters);

        $programIds = $this->filteredAccountIds($tenant, $filters, $start, $end);
        $accountRows = $this->accountRows($tenant, $filters, $start, $endExclusive, $programIds);

        $balances = [];
        $inconsistent = false;

        foreach ($accountRows as $row) {
            try {
                $balances[] = LoyaltyBalance::fromAggregate($row);
            } catch (Throwable) {
                $inconsistent = true;
                $balances[] = LoyaltyBalance::fromAggregate([]);
            }
        }

        if ($inconsistent) {
            return $this->emptyReport($filters, $perPage, 'Los saldos del ledger no son coherentes; el reporte no puede presentarse.');
        }

        $movementTypes = $this->movementTypes($tenant, $filters, $start, $end);
        $series = $this->series($tenant, $filters, $start, $end);
        $expiring = $this->expiringLots($tenant, $filters, $end, $programIds);

        $availablePoints = (int) collect($balances)->sum(fn (LoyaltyBalance $balance): int => $balance->availablePoints);
        $earnType = collect($movementTypes)->firstWhere('value', 'sale.earn') ?? ['credited_points' => 0];
        $expireType = collect($movementTypes)->firstWhere('value', 'lot.expire') ?? ['debited_points' => 0];
        $earnedPoints = (int) $earnType['credited_points'];
        $expiredPoints = (int) $expireType['debited_points'];
        $revertedPoints = (int) collect($movementTypes)
            ->filter(fn (array $type): bool => str_contains((string) $type['value'], '.reverse'))
            ->sum(fn (array $type): int => $type['debited_points']);

        $accountsWithActivity = (int) $accountRows->filter(fn (array $row): bool => (int) $row['period_movements'] > 0)->count();
        $accounts = $accountRows->count();

        return [
            'available' => true,
            'filters' => $filters,
            'kpis' => [
                'accounts' => $accounts,
                'accounts_with_activity' => $accountsWithActivity,
                'accounts_without_activity' => $accounts - $accountsWithActivity,
                'available_points' => $availablePoints,
                'earned_points' => $earnedPoints,
                'expired_points' => $expiredPoints,
                'reverted_points' => $revertedPoints,
                'expiring_points' => (int) $expiring['points'],
                'expiring_accounts' => (int) $expiring['accounts'],
                'pending_points' => null,
                'pending_points_status' => 'not_available',
            ],
            'point_comparison' => [
                ['label' => 'Disponibles', 'value' => $availablePoints, 'available' => true],
                ['label' => 'Vencidos en el periodo', 'value' => $expiredPoints, 'available' => true],
                ['label' => 'Pendientes', 'value' => null, 'available' => false],
            ],
            'series' => [
                'granularity' => $this->granularity($start, $end),
                'points' => $series,
            ],
            'movement_types' => $movementTypes,
            'programs' => $this->programShares($accountRows, $balances),
            'movements' => $this->movements($tenant, $filters, $start, $end, $perPage, $page),
            'options' => [
                'programs' => $this->programOptions($tenant),
                'movements' => [
                    ['value' => 'all', 'label' => 'Todos los movimientos'],
                    ['value' => 'earn', 'label' => 'Acumulaciones'],
                    ['value' => 'reverse', 'label' => 'Reversiones'],
                    ['value' => 'expire', 'label' => 'Vencimientos'],
                    ['value' => 'adjustment', 'label' => 'Ajustes'],
                ],
                'statuses' => [
                    ['value' => 'all', 'label' => 'Todos los estados'],
                    ['value' => 'active', 'label' => 'Programas activos'],
                    ['value' => 'inactive', 'label' => 'Programas desactivados'],
                ],
                'per_page' => LoyaltyAnalyticsDefinitions::PER_PAGE,
                'export_reports' => $this->exportReportOptions(),
                'export_formats' => $this->exportFormatOptions(),
            ],
            'notice' => 'Reporte de solo lectura. Los saldos se derivan del ledger; los puntos pendientes no se calculan porque D-05 continúa pendiente.',
        ];
    }

    public function isAvailable(): bool
    {
        return $this->tablesReady();
    }

    public function exportSummary(Tenant $tenant, array $filters): array
    {
        if (! $this->tablesReady()) {
            throw new LoyaltyAnalyticsExportException('Aplica las migraciones de lealtad para exportar este reporte.');
        }

        [$start, $end, $endExclusive] = $this->boundaries($filters);
        $accountIds = $this->filteredAccountIds($tenant, $filters, $start, $end);

        $accounts = 0;
        $accountsWithActivity = 0;
        $availablePoints = 0;
        $programs = [];

        foreach ($this->accountRowsQuery($tenant, $filters, $start, $endExclusive, $accountIds)->cursor() as $row) {
            $balance = $this->balanceFromRow($row);

            $accounts++;
            $accountsWithActivity += (int) $row->period_movements > 0 ? 1 : 0;
            $availablePoints += $balance->availablePoints;
            $this->accumulateProgramShare($programs, $row, $balance);
        }

        $programs = collect($programs)
            ->sortBy(fn (array $program): string => strtolower($program['name']))
            ->values()
            ->all();
        $movementTypes = $this->movementTypes($tenant, $filters, $start, $end);
        $series = $this->series($tenant, $filters, $start, $end);
        $expiring = $this->expiringLots($tenant, $filters, $end, $accountIds);

        $earnType = collect($movementTypes)->firstWhere('value', 'sale.earn') ?? ['credited_points' => 0];
        $expireType = collect($movementTypes)->firstWhere('value', 'lot.expire') ?? ['debited_points' => 0];

        return [
            'kpis' => [
                'accounts' => $accounts,
                'accounts_with_activity' => $accountsWithActivity,
                'accounts_without_activity' => $accounts - $accountsWithActivity,
                'available_points' => $availablePoints,
                'earned_points' => (int) $earnType['credited_points'],
                'expired_points' => (int) $expireType['debited_points'],
                'reverted_points' => (int) collect($movementTypes)
                    ->filter(fn (array $type): bool => str_contains((string) $type['value'], '.reverse'))
                    ->sum(fn (array $type): int => $type['debited_points']),
                'expiring_points' => (int) $expiring['points'],
                'expiring_accounts' => (int) $expiring['accounts'],
                'pending_points' => null,
                'pending_points_status' => 'not_available',
            ],
            'series' => [
                'granularity' => $this->granularity($start, $end),
                'points' => $series,
            ],
            'movement_types' => $movementTypes,
            'programs' => $programs,
            'expiring' => $expiring,
            'account_count' => $accounts,
            'movement_count' => $this->movementRowsQuery($tenant, $filters, $start, $end)->count(),
        ];
    }

    public function accountBalancesForExport(Tenant $tenant, array $filters): Generator
    {
        if (! $this->tablesReady()) {
            throw new LoyaltyAnalyticsExportException('Aplica las migraciones de lealtad para exportar este reporte.');
        }

        [$start, $end, $endExclusive] = $this->boundaries($filters);
        $accountIds = $this->filteredAccountIds($tenant, $filters, $start, $end);

        foreach ($this->accountRowsQuery($tenant, $filters, $start, $endExclusive, $accountIds)->cursor() as $row) {
            yield $this->formatAccountBalanceRow($row);
        }
    }

    public function movementsForExport(Tenant $tenant, array $filters): Generator
    {
        if (! $this->tablesReady()) {
            throw new LoyaltyAnalyticsExportException('Aplica las migraciones de lealtad para exportar este reporte.');
        }

        [$start, $end] = $this->boundaries($filters);

        foreach ($this->movementRowsQuery($tenant, $filters, $start, $end)->cursor() as $row) {
            yield $this->formatMovementRow($row);
        }
    }

    private function accountRows(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $endExclusive, ?array $accountIds): Collection
    {
        return $this->accountRowsQuery($tenant, $filters, $start, $endExclusive, $accountIds)
            ->get()
            ->map(fn (object $row): array => (array) $row);
    }

    private function accountRowsQuery(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $endExclusive, ?array $accountIds): Builder
    {
        $snapshot = $this->snapshotQuery($tenant, $endExclusive);
        $period = $this->periodQuery($tenant, $start, CarbonImmutable::parse($filters['date_to'], 'UTC')->endOfDay());

        return DB::table('loyalty_accounts')
            ->join('loyalty_cards', 'loyalty_cards.id', '=', 'loyalty_accounts.card_id')
            ->join('customers', 'customers.id', '=', 'loyalty_cards.customer_id')
            ->join('loyalty_programs', 'loyalty_programs.id', '=', 'loyalty_accounts.program_id')
            ->leftJoinSub($snapshot, 'snapshot', function (JoinClause $join): void {
                $join->on('snapshot.tenant_id', '=', 'loyalty_accounts.tenant_id')
                    ->on('snapshot.account_id', '=', 'loyalty_accounts.id');
            })
            ->leftJoinSub($period, 'period', function (JoinClause $join): void {
                $join->on('period.tenant_id', '=', 'loyalty_accounts.tenant_id')
                    ->on('period.account_id', '=', 'loyalty_accounts.id');
            })
            ->where('loyalty_accounts.tenant_id', $tenant->id)
            ->when($filters['program'] !== 'all', fn (Builder $query) => $query->where('loyalty_programs.public_id', $filters['program']))
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->where('loyalty_programs.is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $query) => $query->where('loyalty_programs.is_active', false))
            ->when($accountIds !== null, fn (Builder $query) => $query->whereIn('loyalty_accounts.id', $accountIds))
            ->selectRaw('
                loyalty_accounts.id as id,
                loyalty_accounts.public_id as account_public_id,
                customers.public_id as customer_public_id,
                CONCAT(customers.first_name, " ", customers.last_name) as customer_name,
                loyalty_programs.public_id as program_public_id,
                loyalty_programs.name as program_name,
                loyalty_programs.is_active as program_active,
                COALESCE(snapshot.available_points, 0) as available_points,
                COALESCE(snapshot.historical_points, 0) as historical_points,
                COALESCE(snapshot.expired_points, 0) as expired_points,
                COALESCE(snapshot.reverted_points, 0) as reverted_points,
                COALESCE(snapshot.adjustment_points, 0) as adjustment_points,
                COALESCE(snapshot.visits, 0) as visits,
                COALESCE(period.movement_count, 0) as period_movements
            ')
            ->orderBy('customers.first_name')
            ->orderBy('customers.last_name');
    }

    private function balanceFromRow(object $row): LoyaltyBalance
    {
        try {
            return LoyaltyBalance::fromAggregate((array) $row);
        } catch (Throwable) {
            throw new LoyaltyAnalyticsExportException('Los saldos del ledger no son coherentes; el reporte no puede exportarse.');
        }
    }

    private function formatAccountBalanceRow(object $row): array
    {
        $balance = $this->balanceFromRow($row);

        return [
            'customer' => (string) $row->customer_name,
            'customer_public_id' => (string) $row->customer_public_id,
            'program' => (string) $row->program_name,
            'program_status' => (bool) $row->program_active ? 'Activo' : 'Inactivo',
            'available_points' => $balance->availablePoints,
            'historical_points' => $balance->historicalPoints,
            'expired_points' => $balance->expiredPoints,
            'reverted_points' => $balance->revertedPoints,
            'adjustment_points' => $balance->adjustmentPoints,
            'visits' => $balance->visits,
            'period_movements' => (int) $row->period_movements,
        ];
    }

    private function formatMovementRow(object $row): array
    {
        $credited = (int) $row->credited_points;
        $debited = (int) $row->debited_points;

        return [
            'public_id' => (string) $row->public_id,
            'date' => CarbonImmutable::parse($row->created_at, 'UTC')->toDateString(),
            'type' => (string) $row->movement_type,
            'type_label' => LoyaltyAnalyticsDefinitions::movementLabel((string) $row->movement_type),
            'customer' => (string) $row->customer_name,
            'customer_public_id' => (string) $row->customer_public_id,
            'program' => (string) $row->program_name,
            'credited_points' => $credited,
            'debited_points' => $debited,
            'net_points' => $credited - $debited,
        ];
    }

    private function snapshotQuery(Tenant $tenant, CarbonImmutable $endExclusive): Builder
    {
        $movement = $this->movementExpression('entries');

        return DB::table('loyalty_ledger_entries as entries')
            ->selectRaw('
                entries.tenant_id as tenant_id,
                entries.account_id as account_id,
                COALESCE(SUM(entries.delta_points), 0) as available_points,
                COALESCE(SUM(CASE WHEN entries.delta_points > 0 THEN entries.delta_points ELSE 0 END), 0) as historical_points,
                COALESCE(SUM(CASE WHEN '.$movement.' = ? AND entries.delta_points < 0 THEN -entries.delta_points ELSE 0 END), 0) as expired_points,
                COALESCE(SUM(CASE WHEN '.$movement.' IN (?, ?) AND entries.delta_points < 0 THEN -entries.delta_points ELSE 0 END), 0) as reverted_points,
                COALESCE(SUM(CASE WHEN '.$movement.' LIKE ? AND entries.delta_points <> 0 THEN entries.delta_points ELSE 0 END), 0) as adjustment_points,
                COALESCE(SUM(entries.delta_visits), 0) as visits
            ', [
                '$.movement_type',
                'lot.expire',
                '$.movement_type',
                'refund.reverse',
                'cancellation.reverse',
                '$.movement_type',
                'adjustment.%',
            ])
            ->where('entries.tenant_id', $tenant->id)
            ->where('entries.created_at', '<', $endExclusive)
            ->groupBy('entries.tenant_id', 'entries.account_id');
    }

    private function periodQuery(Tenant $tenant, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        $movement = $this->movementExpression('entries');

        return DB::table('loyalty_ledger_entries as entries')
            ->selectRaw('
                entries.tenant_id as tenant_id,
                entries.account_id as account_id,
                COUNT(*) as movement_count,
                COALESCE(SUM(CASE WHEN '.$movement.' = ? AND entries.delta_points > 0 THEN entries.delta_points ELSE 0 END), 0) as earned_points,
                COALESCE(SUM(CASE WHEN '.$movement.' = ? AND entries.delta_points < 0 THEN -entries.delta_points ELSE 0 END), 0) as expired_points
            ', ['$.movement_type', 'sale.earn', '$.movement_type', 'lot.expire'])
            ->where('entries.tenant_id', $tenant->id)
            ->whereBetween('entries.created_at', [$start, $end])
            ->groupBy('entries.tenant_id', 'entries.account_id');
    }

    private function filteredAccountIds(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $end): ?array
    {
        if ($filters['movement'] === 'all') {
            return null;
        }

        return $this->entryQuery($tenant, $filters, $start, $end)
            ->distinct()
            ->pluck('entries.account_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function entryQuery(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        $query = DB::table('loyalty_ledger_entries as entries')
            ->join('loyalty_accounts as accounts', 'accounts.id', '=', 'entries.account_id')
            ->join('loyalty_cards as cards', 'cards.id', '=', 'accounts.card_id')
            ->join('customers as customers', 'customers.id', '=', 'cards.customer_id')
            ->join('loyalty_programs as programs', 'programs.id', '=', 'accounts.program_id')
            ->where('entries.tenant_id', $tenant->id)
            ->where('accounts.tenant_id', $tenant->id)
            ->whereBetween('entries.created_at', [$start, $end])
            ->when($filters['program'] !== 'all', fn (Builder $query) => $query->where('programs.public_id', $filters['program']))
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->where('programs.is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $query) => $query->where('programs.is_active', false));

        if ($filters['movement'] !== 'all') {
            $values = LoyaltyAnalyticsDefinitions::movementValues($filters['movement']);
            $placeholders = implode(', ', array_fill(0, count($values), '?'));

            $query->whereRaw($this->movementExpression('entries').' IN ('.$placeholders.')', array_merge(['$.movement_type'], $values));
        }

        return $query;
    }

    private function movementTypes(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $movement = $this->movementExpression('entries');

        $rows = $this->entryQuery($tenant, $filters, $start, $end)
            ->selectRaw('
                '.$movement.' as movement_type,
                COUNT(*) as movements,
                COALESCE(SUM(CASE WHEN entries.delta_points > 0 THEN entries.delta_points ELSE 0 END), 0) as credited_points,
                COALESCE(SUM(CASE WHEN entries.delta_points < 0 THEN -entries.delta_points ELSE 0 END), 0) as debited_points
            ', ['$.movement_type'])
            ->groupBy('movement_type')
            ->get()
            ->keyBy(fn (object $row): string => (string) $row->movement_type);

        return collect(LoyaltyAnalyticsDefinitions::MOVEMENT_TYPES)
            ->map(function (array $definition, string $value) use ($rows): array {
                $row = $rows->get($value);
                $credited = (int) ($row->credited_points ?? 0);
                $debited = (int) ($row->debited_points ?? 0);

                return [
                    'value' => $value,
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                    'movements' => (int) ($row->movements ?? 0),
                    'credited_points' => $credited,
                    'debited_points' => $debited,
                    'net_points' => $credited - $debited,
                ];
            })
            ->values()
            ->all();
    }

    private function series(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $granularity = $this->granularity($start, $end);
        $bucketExpression = match ($granularity) {
            'week' => "DATE_FORMAT(DATE_SUB(entries.created_at, INTERVAL WEEKDAY(entries.created_at) DAY), '%Y-%m-%d')",
            'month' => "DATE_FORMAT(entries.created_at, '%Y-%m-01')",
            default => "DATE_FORMAT(entries.created_at, '%Y-%m-%d')",
        };
        $movement = $this->movementExpression('entries');

        $rows = $this->entryQuery($tenant, $filters, $start, $end)
            ->selectRaw('
                '.$bucketExpression.' as bucket,
                COUNT(*) as movements,
                COUNT(DISTINCT cards.customer_id) as active_customers,
                COALESCE(SUM(CASE WHEN '.$movement.' = ? AND entries.delta_points > 0 THEN entries.delta_points ELSE 0 END), 0) as earned_points,
                COALESCE(SUM(CASE WHEN '.$movement.' = ? AND entries.delta_points < 0 THEN -entries.delta_points ELSE 0 END), 0) as expired_points
            ', ['$.movement_type', 'sale.earn', '$.movement_type', 'lot.expire'])
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->keyBy(fn (object $row): string => (string) $row->bucket);

        $points = [];
        $cursor = match ($granularity) {
            'week' => $start->startOfWeek(CarbonImmutable::MONDAY),
            'month' => $start->startOfMonth(),
            default => $start->copy(),
        };

        while ($cursor->lte($end)) {
            $key = $this->bucketKey($cursor, $granularity);
            $row = $rows->get($key);

            $points[] = [
                'key' => $key,
                'label' => $this->bucketLabel($cursor, $granularity),
                'movements' => (int) ($row->movements ?? 0),
                'active_customers' => (int) ($row->active_customers ?? 0),
                'earned_points' => (int) ($row->earned_points ?? 0),
                'expired_points' => (int) ($row->expired_points ?? 0),
            ];

            $cursor = match ($granularity) {
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }

        return $points;
    }

    private function expiringLots(Tenant $tenant, array $filters, CarbonImmutable $end, ?array $accountIds): array
    {
        $windowEnd = $end->copy()->addDays(LoyaltyAnalyticsDefinitions::EXPIRING_WINDOW_DAYS);

        $query = DB::table('loyalty_point_lots as lots')
            ->join('loyalty_accounts as accounts', 'accounts.id', '=', 'lots.account_id')
            ->join('loyalty_programs as programs', 'programs.id', '=', 'accounts.program_id')
            ->where('lots.tenant_id', $tenant->id)
            ->whereIn('lots.status', [
                LoyaltyPointLot::STATUS_AVAILABLE,
                LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED,
            ])
            ->where('lots.remaining_points', '>', 0)
            ->whereNotNull('lots.expires_at')
            ->where('lots.expires_at', '>', $end)
            ->where('lots.expires_at', '<=', $windowEnd)
            ->when($filters['program'] !== 'all', fn (Builder $query) => $query->where('programs.public_id', $filters['program']))
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->where('programs.is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $query) => $query->where('programs.is_active', false))
            ->when($accountIds !== null, fn (Builder $query) => $query->whereIn('lots.account_id', $accountIds));

        $row = $query->selectRaw('
            COALESCE(SUM(lots.remaining_points), 0) as points,
            COUNT(DISTINCT lots.account_id) as accounts
        ')->first();

        return [
            'points' => (int) ($row->points ?? 0),
            'accounts' => (int) ($row->accounts ?? 0),
        ];
    }

    private function programShares(Collection $accountRows, array $balances): array
    {
        $programs = [];

        foreach ($accountRows as $index => $row) {
            $this->accumulateProgramShare($programs, (object) $row, $balances[$index]);
        }

        return collect($programs)
            ->sortBy(fn (array $program): string => strtolower($program['name']))
            ->values()
            ->all();
    }

    private function accumulateProgramShare(array &$programs, object $row, LoyaltyBalance $balance): void
    {
        $key = (string) $row->program_public_id;

        if (! isset($programs[$key])) {
            $programs[$key] = [
                'public_id' => $key,
                'name' => (string) $row->program_name,
                'active' => (bool) $row->program_active,
                'accounts' => 0,
                'accounts_with_activity' => 0,
                'available_points' => 0,
            ];
        }

        $programs[$key]['accounts']++;
        $programs[$key]['accounts_with_activity'] += (int) $row->period_movements > 0 ? 1 : 0;
        $programs[$key]['available_points'] += $balance->availablePoints;
    }

    private function movements(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $end, int $perPage, int $page): array
    {
        return $this->movementRowsQuery($tenant, $filters, $start, $end)
            ->paginate($perPage, ['*'], 'page', $page)
            ->through(fn (object $row): array => $this->formatMovementRow($row))
            ->withQueryString()
            ->toArray();
    }

    private function movementRowsQuery(Tenant $tenant, array $filters, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        $movement = $this->movementExpression('entries');

        return $this->entryQuery($tenant, $filters, $start, $end)
            ->selectRaw('
                entries.public_id as public_id,
                entries.created_at as created_at,
                '.$movement.' as movement_type,
                customers.public_id as customer_public_id,
                CONCAT(customers.first_name, " ", customers.last_name) as customer_name,
                programs.name as program_name,
                CASE WHEN entries.delta_points > 0 THEN entries.delta_points ELSE 0 END as credited_points,
                CASE WHEN entries.delta_points < 0 THEN -entries.delta_points ELSE 0 END as debited_points
            ', ['$.movement_type'])
            ->orderByDesc('entries.created_at')
            ->orderByDesc('entries.id');
    }

    private function exportReportOptions(): array
    {
        return collect(LoyaltyAnalyticsDefinitions::EXPORT_REPORTS)
            ->map(fn (array $definition, string $value): array => [
                'value' => $value,
                'label' => $definition['label'],
                'description' => $definition['description'],
                'formats' => $definition['formats'],
            ])
            ->values()
            ->all();
    }

    private function exportFormatOptions(): array
    {
        return [
            ['value' => 'csv', 'label' => 'CSV'],
            ['value' => 'xlsx', 'label' => 'Excel (.xlsx)'],
        ];
    }

    private function programOptions(Tenant $tenant): array
    {
        $programs = LoyaltyProgram::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get()
            ->map(fn (LoyaltyProgram $program): array => [
                'value' => (string) $program->public_id,
                'label' => $program->name.' · '.($program->is_active ? 'Activo' : 'Inactivo'),
            ])
            ->all();

        return array_merge([['value' => 'all', 'label' => 'Todos los programas']], $programs);
    }

    private function movementExpression(string $alias): string
    {
        return 'JSON_UNQUOTE(JSON_EXTRACT('.$alias.'.metadata, ?))';
    }

    private function boundaries(array $filters): array
    {
        return [
            CarbonImmutable::parse($filters['date_from'], 'UTC')->startOfDay(),
            CarbonImmutable::parse($filters['date_to'], 'UTC')->endOfDay(),
            CarbonImmutable::parse($filters['date_to'], 'UTC')->addDay()->startOfDay(),
        ];
    }

    private function granularity(CarbonImmutable $start, CarbonImmutable $end): string
    {
        $days = $start->diffInDays($end);

        if ($days <= 31) {
            return 'day';
        }

        if ($days <= 120) {
            return 'week';
        }

        return 'month';
    }

    private function bucketKey(CarbonImmutable $date, string $granularity): string
    {
        return match ($granularity) {
            'week' => $date->startOfWeek(CarbonImmutable::MONDAY)->toDateString(),
            'month' => $date->startOfMonth()->toDateString(),
            default => $date->toDateString(),
        };
    }

    private function bucketLabel(CarbonImmutable $date, string $granularity): string
    {
        if ($granularity === 'week') {
            return 'Semana '.$date->isoWeek();
        }

        if ($granularity === 'month') {
            return $this->monthLabel((int) $date->month).' '.substr((string) $date->year, -2);
        }

        return (int) $date->day.' '.$this->monthLabel((int) $date->month);
    }

    private function monthLabel(int $month): string
    {
        return [
            1 => 'ene', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'may', 6 => 'jun',
            7 => 'jul', 8 => 'ago', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dic',
        ][$month] ?? '';
    }

    private function emptyReport(array $filters, int $perPage, string $notice): array
    {
        return [
            'available' => false,
            'filters' => $filters,
            'kpis' => [
                'accounts' => 0,
                'accounts_with_activity' => 0,
                'accounts_without_activity' => 0,
                'available_points' => 0,
                'earned_points' => 0,
                'expired_points' => 0,
                'reverted_points' => 0,
                'expiring_points' => 0,
                'expiring_accounts' => 0,
                'pending_points' => null,
                'pending_points_status' => 'not_available',
            ],
            'point_comparison' => [],
            'series' => ['granularity' => 'day', 'points' => []],
            'movement_types' => [],
            'programs' => [],
            'movements' => [
                'current_page' => 1,
                'data' => [],
                'from' => null,
                'last_page' => 1,
                'per_page' => $perPage,
                'to' => null,
                'total' => 0,
            ],
            'options' => [
                'programs' => [],
                'movements' => [],
                'statuses' => [],
                'per_page' => LoyaltyAnalyticsDefinitions::PER_PAGE,
                'export_reports' => $this->exportReportOptions(),
                'export_formats' => $this->exportFormatOptions(),
            ],
            'notice' => $notice,
        ];
    }

    private function perPage(array $filters): int
    {
        $perPage = (int) ($filters['per_page'] ?? self::PER_PAGE);

        return in_array($perPage, LoyaltyAnalyticsDefinitions::PER_PAGE, true) ? $perPage : self::PER_PAGE;
    }

    private function page(): int
    {
        return max(1, min(request()->integer('page', 1), 10000));
    }

    private function tablesReady(): bool
    {
        return Schema::hasTable('loyalty_accounts')
            && Schema::hasTable('loyalty_cards')
            && Schema::hasTable('customers')
            && Schema::hasTable('loyalty_programs')
            && Schema::hasTable('loyalty_ledger_entries')
            && Schema::hasTable('loyalty_point_lots');
    }
}
