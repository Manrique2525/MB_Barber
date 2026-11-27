<?php

namespace App\Services\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\Tenant;
use App\Support\Loyalty\CustomerLoyaltyHistoryPresenter;
use App\Support\Loyalty\CustomerLoyaltySnapshot;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class CustomerLoyaltyReadService
{
    private const PER_PAGE = 8;

    public function __construct(private LoyaltyLedgerEngine $engine) {}

    public function read(Customer $customer, Tenant $tenant, int $page): CustomerLoyaltySnapshot
    {
        $context = app(TenantContext::class);

        if (
            (int) $customer->tenant_id !== (int) $tenant->id
            || ! $context->hasTenant()
            || $context->tenantId() !== (int) $tenant->id
        ) {
            return $this->unavailable('context_mismatch');
        }

        $card = LoyaltyCard::query()
            ->where('tenant_id', $tenant->id)
            ->where('customer_id', $customer->id)
            ->first();

        if ($card === null) {
            return new CustomerLoyaltySnapshot(
                CustomerLoyaltySnapshot::STATUS_NO_CARD,
                null,
                null,
                $this->emptyHistory(),
                'Esta barbería aún no te ha emitido una tarjeta de lealtad.',
            );
        }

        $account = LoyaltyAccount::query()
            ->where('tenant_id', $tenant->id)
            ->where('card_id', $card->id)
            ->with('program')
            ->first();

        if ($account === null) {
            return new CustomerLoyaltySnapshot(
                CustomerLoyaltySnapshot::STATUS_NO_ACCOUNT,
                null,
                null,
                $this->emptyHistory(),
                'Tu tarjeta aún no tiene una cuenta de puntos asociada.',
            );
        }

        try {
            $program = $account->program;

            if ($program === null) {
                return $this->unavailable('missing_program');
            }

            $reconciliation = $this->engine->reconcile($account);

            if (! $reconciliation->consistent) {
                return $this->unavailable('inconsistent_balances');
            }

            $balance = $this->engine->balance($account);
            $upcomingLots = $this->engine->fifoLots($account)
                ->filter(fn ($lot): bool => $lot->expires_at !== null && $lot->expires_at->isFuture());

            $history = LoyaltyLedgerEntry::query()
                ->where('tenant_id', $tenant->id)
                ->where('account_id', $account->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE, ['*'], 'page', $page)
                ->through(fn (LoyaltyLedgerEntry $entry): array => CustomerLoyaltyHistoryPresenter::present($entry))
                ->toArray();

            $status = $program->is_active
                ? CustomerLoyaltySnapshot::STATUS_READY
                : CustomerLoyaltySnapshot::STATUS_PROGRAM_INACTIVE;

            return new CustomerLoyaltySnapshot(
                $status,
                [
                    'name' => (string) $program->name,
                    'active' => (bool) $program->is_active,
                ],
                [
                    'available_points' => $balance->availablePoints,
                    'expiring_points' => (int) $upcomingLots->sum(fn ($lot): int => (int) $lot->remaining_points),
                    'nearest_expiration_date' => $upcomingLots->first()?->expires_at?->toDateString(),
                    'historical_points' => $balance->historicalPoints,
                    'expired_points' => $balance->expiredPoints,
                    'reverted_points' => $balance->revertedPoints,
                ],
                $history,
                $program->is_active
                    ? 'Consulta en solo lectura. Los saldos se muestran tal como los registra la barbería.'
                    : 'El programa de lealtad está desactivado; los datos se muestran solo para consulta.',
            );
        } catch (Throwable $exception) {
            Log::warning('customer_loyalty.read_unavailable', ['reason' => $exception::class]);

            return $this->unavailable('read_failed');
        }
    }

    private function emptyHistory(): array
    {
        return [
            'current_page' => 1,
            'data' => [],
            'from' => null,
            'last_page' => 1,
            'per_page' => self::PER_PAGE,
            'to' => null,
            'total' => 0,
        ];
    }

    private function unavailable(string $reason): CustomerLoyaltySnapshot
    {
        Log::warning('customer_loyalty.read_unavailable', ['reason' => $reason]);

        return new CustomerLoyaltySnapshot(
            CustomerLoyaltySnapshot::STATUS_UNAVAILABLE,
            null,
            null,
            $this->emptyHistory(),
            'No pudimos cargar tus puntos en este momento. Intenta nuevamente más tarde.',
        );
    }
}
