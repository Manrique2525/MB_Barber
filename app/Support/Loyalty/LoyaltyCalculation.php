<?php

namespace App\Support\Loyalty;

use InvalidArgumentException;

final readonly class LoyaltyCalculation
{
    public function __construct(
        public int $points,
        public int $visits,
    ) {
        if ($points < 0 || $visits < 0) {
            throw new InvalidArgumentException('Los deltas calculados no pueden ser negativos.');
        }
    }

    public function toArray(): array
    {
        return [
            'points' => $this->points,
            'visits' => $this->visits,
        ];
    }
}
