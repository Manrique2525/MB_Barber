<?php

namespace App\Support\Loyalty;

interface PointsCalculator
{
    public function calculate(LoyaltyOperation $operation, int $eligibleMinor): LoyaltyCalculation;
}
