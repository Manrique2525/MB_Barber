<?php

namespace App\Support\Loyalty;

use App\Services\Loyalty\LoyaltyPointsRoundingPendingException;

final class D05PendingPointsCalculator implements PointsCalculator
{
    public function calculate(LoyaltyOperation $operation, int $eligibleMinor): LoyaltyCalculation
    {
        throw LoyaltyPointsRoundingPendingException::pending();
    }
}
