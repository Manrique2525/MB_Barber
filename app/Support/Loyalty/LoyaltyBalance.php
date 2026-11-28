<?php

namespace App\Support\Loyalty;

use App\Models\LoyaltyLedgerEntry;
use InvalidArgumentException;

final readonly class LoyaltyBalance
{
    public function __construct(
        public int $availablePoints,
        public int $historicalPoints,
        public int $expiredPoints,
        public int $revertedPoints,
        public int $adjustmentPoints,
        public int $pendingPoints,
        public int $visits,
    ) {
        if ($availablePoints < 0 || $historicalPoints < 0 || $expiredPoints < 0 || $revertedPoints < 0 || $pendingPoints < 0 || $visits < 0) {
            throw new InvalidArgumentException('Los saldos no pueden ser negativos.');
        }
    }

    public static function fromEntries(iterable $entries, int $pendingPoints = 0): self
    {
        $available = 0;
        $historical = 0;
        $expired = 0;
        $reverted = 0;
        $adjustment = 0;
        $visits = 0;

        foreach ($entries as $entry) {
            if (! $entry instanceof LoyaltyLedgerEntry) {
                throw new InvalidArgumentException('Se esperaban entradas de ledger.');
            }

            $delta = (int) $entry->delta_points;
            $movement = (string) ($entry->metadata['movement_type'] ?? '');
            $available += $delta;
            $visits += (int) $entry->delta_visits;

            if ($delta > 0) {
                $historical += $delta;
            }

            if ($movement === 'lot.expire' && $delta < 0) {
                $expired += abs($delta);
            }

            if (in_array($movement, ['refund.reverse', 'cancellation.reverse'], true) && $delta < 0) {
                $reverted += abs($delta);
            }

            if (str_starts_with($movement, 'adjustment.') && $delta !== 0) {
                $adjustment += $delta;
            }
        }

        return new self($available, $historical, $expired, $reverted, $adjustment, $pendingPoints, $visits);
    }

    public static function fromAggregate(array $values): self
    {
        return new self(
            (int) ($values['available_points'] ?? 0),
            (int) ($values['historical_points'] ?? 0),
            (int) ($values['expired_points'] ?? 0),
            (int) ($values['reverted_points'] ?? 0),
            (int) ($values['adjustment_points'] ?? 0),
            (int) ($values['pending_points'] ?? 0),
            (int) ($values['visits'] ?? 0),
        );
    }
}
