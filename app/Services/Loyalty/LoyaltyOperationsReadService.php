<?php

namespace App\Services\Loyalty;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Support\Loyalty\CustomerLoyaltyHistoryPresenter;
use App\Support\Loyalty\LoyaltyPointLotPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as BaseCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

final readonly class LoyaltyOperationsReadService
{
    private const PER_PAGE = 15;

    public function __construct(private LoyaltyLedgerEngine $engine) {}

    public function index(Tenant $tenant, array $filters): array
    {
        $perPage = $this->perPage($filters);
        $page = $this->page();

        if (! $this->tablesReady()) {
            return [
                'available' => false,
                'filters' => $filters,
                'summary' => $this->emptySummary(),
                'accounts' => $this->emptyPaginator($perPage),
                'options' => $this->options(false),
                'notice' => 'Aplica la migración de lealtad para habilitar esta consulta.',
            ];
        }

        $cards = $this->cardQuery($filters)->get();
        $allCards = LoyaltyCard::query()->with(['customer', 'accounts.program'])->get();
        $rows = $this->buildRows($cards, $tenant);
        $allRows = $this->buildRows($allCards, $tenant);
        $rows = $this->filterRows($rows, (string) ($filters['status'] ?? 'all'));
        $rows = $rows->sortBy(fn (array $row): string => strtolower((string) $row['customer_name']))->values();

        return [
            'available' => true,
            'filters' => $filters,
            'summary' => $this->summary($allCards, $allRows),
            'accounts' => $this->paginateCollection($rows, $perPage, $page),
            'options' => $this->options(),
            'notice' => 'Consulta de solo lectura. Los saldos se obtienen del ledger y de los lotes registrados.',
        ];
    }

    public function show(Tenant $tenant, LoyaltyAccount $account, array $filters): array
    {
        if ((int) $account->tenant_id !== (int) $tenant->id) {
            abort(404);
        }

        $account->loadMissing(['card.customer', 'program']);

        if ($account->card === null || $account->card->customer === null) {
            abort(404);
        }

        $card = $account->card;
        $customer = $card->customer;
        $program = $account->program;
        $state = $this->accountState($account, $tenant);

        return [
            'available' => true,
            'filters' => $filters,
            'account' => [
                'public_id' => (string) $account->public_id,
                'customer_public_id' => (string) $customer->public_id,
                'customer_name' => (string) $customer->full_name,
                'customer_active' => (bool) $customer->is_active,
                'token_hint' => (string) $card->token_hint,
                'program' => $program === null ? null : [
                    'name' => (string) $program->name,
                    'code' => (string) $program->code,
                    'active' => (bool) $program->is_active,
                ],
                'status' => $state['status'],
                'status_label' => $this->statusLabel($state['status']),
                'consistent' => $state['consistent'],
            ],
            'summary' => $state['summary'],
            'history' => $this->history($account, $tenant, $filters),
            'lots' => $this->lots($account, $tenant, $filters),
            'options' => array_merge($this->options(), [
                'movements' => $this->movementOptions(),
                'lot_states' => $this->lotOptions(),
            ]),
            'notice' => 'Trazabilidad contable de solo lectura. No se registran movimientos desde esta pantalla.',
        ];
    }

    private function cardQuery(array $filters): Builder
    {
        $query = LoyaltyCard::query()
            ->with(['customer', 'accounts.program']);

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $term = addcslashes($search, '%_\\');

            $query->whereHas('customer', function ($query) use ($term): void {
                $query->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('public_id', 'like', "%{$term}%");
            });
        }

        $program = (string) ($filters['program'] ?? 'all');

        if ($program === 'no_account') {
            $query->doesntHave('accounts');
        } elseif ($program !== 'all') {
            $query->whereHas('accounts.program', fn ($query) => $query->where('public_id', $program));
        }

        return $query;
    }

    private function buildRows(BaseCollection $cards, Tenant $tenant): Collection
    {
        return $cards->flatMap(function (LoyaltyCard $card) use ($tenant): array {
            $customer = $card->customer;

            if ($customer === null) {
                return [];
            }

            $base = [
                'card_public_id' => (string) $card->public_id,
                'customer_public_id' => (string) $customer->public_id,
                'customer_name' => (string) $customer->full_name,
                'customer_active' => (bool) $customer->is_active,
                'token_hint' => (string) $card->token_hint,
            ];

            if ($card->accounts->isEmpty()) {
                return [array_merge($base, [
                    'account_public_id' => null,
                    'program' => null,
                    'status' => 'no_account',
                    'status_label' => 'Sin cuenta',
                    'summary' => null,
                    'consistent' => null,
                ])];
            }

            return $card->accounts->map(function (LoyaltyAccount $account) use ($base, $tenant): array {
                $program = $account->program;
                $state = $this->accountState($account, $tenant);

                return array_merge($base, [
                    'account_public_id' => (string) $account->public_id,
                    'program' => $program === null ? null : [
                        'name' => (string) $program->name,
                        'active' => (bool) $program->is_active,
                    ],
                    'status' => $state['status'],
                    'status_label' => $this->statusLabel($state['status']),
                    'summary' => $state['summary'],
                    'consistent' => $state['consistent'],
                ]);
            })->all();
        })->values();
    }

    private function filterRows(Collection $rows, string $status): Collection
    {
        if ($status === 'all') {
            return $rows;
        }

        return $rows->filter(fn (array $row): bool => $row['status'] === $status)->values();
    }

    private function accountState(LoyaltyAccount $account, Tenant $tenant): array
    {
        $unavailable = [
            'status' => 'unavailable',
            'consistent' => false,
            'summary' => null,
        ];

        try {
            if ((int) $account->tenant_id !== (int) $tenant->id) {
                return $unavailable;
            }

            $program = $account->program;

            if ($program === null) {
                return $unavailable;
            }

            if (! $this->engine->reconcile($account)->consistent) {
                return $unavailable;
            }

            $balance = $this->engine->balance($account);
            $upcomingLots = $this->engine->fifoLots($account)
                ->filter(fn (LoyaltyPointLot $lot): bool => $lot->expires_at !== null && $lot->expires_at->isFuture());

            return [
                'status' => $program->is_active ? 'active' : 'inactive',
                'consistent' => true,
                'summary' => [
                    'available_points' => $balance->availablePoints,
                    'expiring_points' => (int) $upcomingLots->sum(fn (LoyaltyPointLot $lot): int => (int) $lot->remaining_points),
                    'nearest_expiration_date' => $upcomingLots->first()?->expires_at?->toDateString(),
                    'historical_points' => $balance->historicalPoints,
                    'expired_points' => $balance->expiredPoints,
                    'reverted_points' => $balance->revertedPoints,
                ],
            ];
        } catch (Throwable $exception) {
            Log::warning('loyalty_operations.read_unavailable', ['reason' => $exception::class]);

            return $unavailable;
        }
    }

    private function history(LoyaltyAccount $account, Tenant $tenant, array $filters): array
    {
        $perPage = $this->perPage($filters);
        $movement = (string) ($filters['movement'] ?? 'all');

        $query = LoyaltyLedgerEntry::query()
            ->where('tenant_id', $tenant->id)
            ->where('account_id', $account->id);

        $movementTypes = [
            'earn' => ['sale.earn'],
            'reverse' => ['refund.reverse', 'cancellation.reverse'],
            'expire' => ['lot.expire'],
            'adjustment' => ['adjustment.credit', 'adjustment.debit'],
        ];

        if (isset($movementTypes[$movement])) {
            $query->whereIn('metadata->movement_type', $movementTypes[$movement]);
        }

        if (($filters['date_from'] ?? null) !== null) {
            $query->whereDate('created_at', '>=', (string) $filters['date_from']);
        }

        if (($filters['date_to'] ?? null) !== null) {
            $query->whereDate('created_at', '<=', (string) $filters['date_to']);
        }

        $history = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $this->page())
            ->through(fn (LoyaltyLedgerEntry $entry): array => CustomerLoyaltyHistoryPresenter::present($entry));

        return $history->withQueryString()->toArray();
    }

    private function lots(LoyaltyAccount $account, Tenant $tenant, array $filters): array
    {
        $perPage = $this->perPage($filters);
        $state = (string) ($filters['lot'] ?? 'all');

        $lots = LoyaltyPointLot::query()
            ->where('tenant_id', $tenant->id)
            ->where('account_id', $account->id)
            ->orderByDesc('expires_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (LoyaltyPointLot $lot): array => LoyaltyPointLotPresenter::present($lot));

        if ($state !== 'all') {
            $lots = $lots->filter(fn (array $lot): bool => $lot['expiry_state'] === $state)->values();
        }

        return $this->paginateCollection($lots, $perPage, $this->page('lots_page'));
    }

    private function summary(BaseCollection $cards, Collection $rows): array
    {
        $availablePoints = (int) $rows->sum(fn (array $row): int => (int) ($row['summary']['available_points'] ?? 0));
        $expiringPoints = (int) $rows->sum(fn (array $row): int => (int) ($row['summary']['expiring_points'] ?? 0));

        return [
            'cards' => $cards->count(),
            'accounts' => $rows->whereNotNull('account_public_id')->count(),
            'cards_without_account' => $rows->where('status', 'no_account')->count(),
            'programs' => LoyaltyProgram::query()->count(),
            'active_programs' => LoyaltyProgram::query()->where('is_active', true)->count(),
            'accounts_with_points' => $rows->filter(fn (array $row): bool => ($row['summary']['available_points'] ?? 0) > 0)->count(),
            'unavailable_accounts' => $rows->where('status', 'unavailable')->count(),
            'available_points' => $availablePoints,
            'expiring_points' => $expiringPoints,
            'lots_upcoming' => LoyaltyPointLot::query()
                ->whereIn('status', [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED])
                ->whereNotNull('expires_at')
                ->where('expires_at', '>', now())
                ->count(),
            'lots_expired' => LoyaltyPointLot::query()
                ->where('status', LoyaltyPointLot::STATUS_EXPIRED)
                ->count(),
        ];
    }

    private function emptySummary(): array
    {
        return [
            'cards' => 0,
            'accounts' => 0,
            'cards_without_account' => 0,
            'programs' => 0,
            'active_programs' => 0,
            'accounts_with_points' => 0,
            'unavailable_accounts' => 0,
            'available_points' => 0,
            'expiring_points' => 0,
            'lots_upcoming' => 0,
            'lots_expired' => 0,
        ];
    }

    private function paginateCollection(Collection $items, int $perPage, int $page): array
    {
        $paginator = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values()->all(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );

        return $paginator->toArray();
    }

    private function emptyPaginator(int $perPage): array
    {
        return [
            'current_page' => 1,
            'data' => [],
            'from' => null,
            'last_page' => 1,
            'per_page' => $perPage,
            'to' => null,
            'total' => 0,
        ];
    }

    private function options(bool $withPrograms = true): array
    {
        $programs = [['value' => 'no_account', 'label' => 'Sin cuenta']];

        if ($withPrograms) {
            $programs = LoyaltyProgram::query()
                ->orderBy('name')
                ->get()
                ->map(fn (LoyaltyProgram $program): array => [
                    'value' => (string) $program->public_id,
                    'label' => $program->name.' · '.($program->is_active ? 'Activo' : 'Inactivo'),
                ])
                ->prepend(['value' => 'no_account', 'label' => 'Sin cuenta'])
                ->values()
                ->all();
        }

        return [
            'programs' => $programs,
            'statuses' => [
                ['value' => 'all', 'label' => 'Todos'],
                ['value' => 'active', 'label' => 'Activos'],
                ['value' => 'inactive', 'label' => 'Programa desactivado'],
                ['value' => 'no_account', 'label' => 'Sin cuenta'],
                ['value' => 'unavailable', 'label' => 'No disponible'],
            ],
            'per_page' => [15, 25, 50],
        ];
    }

    private function movementOptions(): array
    {
        return [
            ['value' => 'all', 'label' => 'Todos'],
            ['value' => 'earn', 'label' => 'Acumulaciones'],
            ['value' => 'reverse', 'label' => 'Reversiones'],
            ['value' => 'expire', 'label' => 'Vencimientos'],
            ['value' => 'adjustment', 'label' => 'Ajustes'],
        ];
    }

    private function lotOptions(): array
    {
        return [
            ['value' => 'all', 'label' => 'Todos'],
            ['value' => 'upcoming', 'label' => 'Por vencer'],
            ['value' => 'due', 'label' => 'Fecha pasada'],
            ['value' => 'expired', 'label' => 'Vencidos'],
            ['value' => 'closed', 'label' => 'Cerrados'],
            ['value' => 'no_expiry', 'label' => 'Sin vencimiento'],
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'active' => 'Activo',
            'inactive' => 'Programa desactivado',
            'no_account' => 'Sin cuenta',
            'unavailable' => 'No disponible',
            default => 'No disponible',
        };
    }

    private function tablesReady(): bool
    {
        return Schema::hasTable('loyalty_cards')
            && Schema::hasTable('loyalty_accounts')
            && Schema::hasTable('loyalty_programs')
            && Schema::hasTable('loyalty_ledger_entries')
            && Schema::hasTable('loyalty_point_lots');
    }

    private function perPage(array $filters): int
    {
        $perPage = (int) ($filters['per_page'] ?? self::PER_PAGE);

        return in_array($perPage, [15, 25, 50], true) ? $perPage : self::PER_PAGE;
    }

    private function page(string $key = 'page'): int
    {
        return max(1, min(request()->integer($key, 1), 10000));
    }
}
