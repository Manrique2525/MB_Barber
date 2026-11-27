<?php

namespace App\Support\Loyalty;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;

interface LoyaltyLotExpiryProcessor
{
    public function expire(LoyaltyPointLot $lot, string $businessDate): ?LoyaltyLedgerEntry;

    public function reconcile(LoyaltyAccount $account): LoyaltyBalanceReconciliation;
}
