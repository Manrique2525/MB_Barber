<?php

namespace App\Support\Loyalty;

use InvalidArgumentException;

final class LoyaltyBaseCalculator
{
    public function calculate(LoyaltyOperation $operation): int
    {
        $deductions = LoyaltyIntegerGuard::sum([
            $operation->discountMinor,
            $operation->refundMinor,
            $operation->taxMinor,
            $operation->tipMinor,
            $operation->ineligibleMinor,
        ]);

        if ($deductions > $operation->grossServiceMinor) {
            throw new InvalidArgumentException('Las deducciones superan el importe bruto elegible.');
        }

        return $operation->grossServiceMinor - $deductions;
    }
}
