<?php

namespace App\Services\Loyalty;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Support\Loyalty\LoyaltyBalanceReconciliation;
use App\Support\Loyalty\LoyaltyLotExpiryProcessor;

final readonly class LoyaltyLedgerExpiryProcessor implements LoyaltyLotExpiryProcessor
{
    public function __construct(private LoyaltyLedgerEngine $engine) {}

    public function expire(LoyaltyPointLot $lot, string $businessDate): ?LoyaltyLedgerEntry
    {
        return $this->engine->expire($lot, $businessDate);
    }

    public function reconcile(LoyaltyAccount $account): LoyaltyBalanceReconciliation
    {
        return $this->engine->reconcile($account);
    }
}
