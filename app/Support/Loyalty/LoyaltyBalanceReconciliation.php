<?php

namespace App\Support\Loyalty;

use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use InvalidArgumentException;

final readonly class LoyaltyBalanceReconciliation
{
    public function __construct(
        public int $creditedPoints,
        public int $debitedPoints,
        public int $ledgerAvailablePoints,
        public int $lotOriginalPoints,
        public int $lotReducedPoints,
        public int $lotAvailablePoints,
        public bool $consistent,
    ) {}

    public static function calculate(iterable $entries, iterable $lots): self
    {
        $credited = [];
        $debited = [];
        $accountIds = [];
        $metadataComplete = true;

        foreach ($entries as $entry) {
            if (! $entry instanceof LoyaltyLedgerEntry) {
                throw new InvalidArgumentException('Se esperaban entradas de ledger.');
            }

            if (! self::entryMetadataIsComplete($entry)) {
                $metadataComplete = false;
            }

            if ($entry->account_id !== null) {
                $accountIds[] = (int) $entry->account_id;
            }

            $delta = (int) $entry->delta_points;

            if ($delta > 0) {
                $credited[] = $delta;
            } elseif ($delta < 0) {
                $debited[] = abs($delta);
            }
        }

        $original = [];
        $reduced = [];
        $available = [];

        foreach ($lots as $lot) {
            if (! $lot instanceof LoyaltyPointLot) {
                throw new InvalidArgumentException('Se esperaban lotes de puntos.');
            }

            if (! self::lotMetadataIsComplete($lot)) {
                $metadataComplete = false;
            }

            if ($lot->account_id !== null) {
                $accountIds[] = (int) $lot->account_id;
            }

            $originalPoints = (int) $lot->original_points;
            $remainingPoints = (int) $lot->remaining_points;

            if ($originalPoints < 0 || $remainingPoints < 0 || $remainingPoints > $originalPoints) {
                throw new InvalidArgumentException('El lote tiene puntos incoherentes.');
            }

            $original[] = $originalPoints;
            $reduced[] = $originalPoints - $remainingPoints;

            if (
                $remainingPoints > 0
                && in_array($lot->status, [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED], true)
            ) {
                $available[] = $remainingPoints;
            }
        }

        $creditedPoints = LoyaltyIntegerGuard::sum($credited);
        $debitedPoints = LoyaltyIntegerGuard::sum($debited);
        $ledgerAvailablePoints = $creditedPoints - $debitedPoints;
        $lotOriginalPoints = LoyaltyIntegerGuard::sum($original);
        $lotReducedPoints = LoyaltyIntegerGuard::sum($reduced);
        $lotAvailablePoints = LoyaltyIntegerGuard::sum($available);

        return new self(
            $creditedPoints,
            $debitedPoints,
            $ledgerAvailablePoints,
            $lotOriginalPoints,
            $lotReducedPoints,
            $lotAvailablePoints,
            $metadataComplete
                && count(array_unique($accountIds)) <= 1
                && $ledgerAvailablePoints === $lotAvailablePoints
                && $debitedPoints === $lotReducedPoints
                && $creditedPoints === $lotOriginalPoints,
        );
    }

    private static function entryMetadataIsComplete(LoyaltyLedgerEntry $entry): bool
    {
        $metadata = $entry->metadata;

        if (! is_array($metadata)) {
            return false;
        }

        if (! is_string($metadata['idempotency_fingerprint'] ?? null) || $metadata['idempotency_fingerprint'] === '') {
            return false;
        }

        if (! is_string($metadata['movement_type'] ?? null) || $metadata['movement_type'] === '') {
            return false;
        }

        return self::snapshotIsComplete($metadata['rule_snapshot'] ?? null);
    }

    private static function lotMetadataIsComplete(LoyaltyPointLot $lot): bool
    {
        $metadata = $lot->metadata;

        if (! is_array($metadata)) {
            return false;
        }

        return self::snapshotIsComplete($metadata['rule_snapshot'] ?? null);
    }

    private static function snapshotIsComplete(mixed $snapshot): bool
    {
        if (! is_array($snapshot)) {
            return false;
        }

        try {
            LoyaltyRuleSnapshot::fromArray($snapshot);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
