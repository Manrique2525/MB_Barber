<?php

namespace Tests\Unit\Loyalty;

use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Support\Loyalty\LoyaltyBalanceReconciliation;
use App\Support\Loyalty\LoyaltyRuleSnapshot;
use PHPUnit\Framework\TestCase;

final class LoyaltyReconciliationTest extends TestCase
{
    public function test_matching_ledger_and_lots_are_consistent(): void
    {
        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100)],
            [$this->lot(100, 100, LoyaltyPointLot::STATUS_AVAILABLE)],
        );

        $this->assertTrue($result->consistent);
        $this->assertSame(100, $result->creditedPoints);
        $this->assertSame(0, $result->debitedPoints);
        $this->assertSame(100, $result->ledgerAvailablePoints);
        $this->assertSame(100, $result->lotOriginalPoints);
        $this->assertSame(0, $result->lotReducedPoints);
        $this->assertSame(100, $result->lotAvailablePoints);
    }

    public function test_ledger_balance_greater_than_lots_is_inconsistent(): void
    {
        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100)],
            [$this->lot(100, 90, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED)],
        );

        $this->assertFalse($result->consistent);
        $this->assertSame(100, $result->ledgerAvailablePoints);
        $this->assertSame(90, $result->lotAvailablePoints);
    }

    public function test_lots_balance_greater_than_ledger_is_inconsistent(): void
    {
        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100)],
            [$this->lot(200, 200, LoyaltyPointLot::STATUS_AVAILABLE)],
        );

        $this->assertFalse($result->consistent);
        $this->assertSame(100, $result->ledgerAvailablePoints);
        $this->assertSame(200, $result->lotAvailablePoints);
    }

    public function test_expired_lots_require_the_compensating_entry(): void
    {
        $lot = $this->lot(100, 0, LoyaltyPointLot::STATUS_EXPIRED);

        $this->assertFalse(LoyaltyBalanceReconciliation::calculate([$this->entry(100)], [$lot])->consistent);

        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100), $this->entry(-100, 'lot.expire')],
            [$lot],
        );

        $this->assertTrue($result->consistent);
        $this->assertSame(100, $result->debitedPoints);
        $this->assertSame(100, $result->lotReducedPoints);
        $this->assertSame(0, $result->ledgerAvailablePoints);
        $this->assertSame(0, $result->lotAvailablePoints);
    }

    public function test_expired_lot_with_remaining_points_is_inconsistent(): void
    {
        $lot = $this->lot(100, 50, LoyaltyPointLot::STATUS_EXPIRED);

        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100), $this->entry(-50, 'lot.expire')],
            [$lot],
        );

        $this->assertFalse($result->consistent);
        $this->assertSame(50, $result->ledgerAvailablePoints);
        $this->assertSame(0, $result->lotAvailablePoints);
    }

    public function test_exhausted_lots_require_the_compensating_entry(): void
    {
        $lot = $this->lot(100, 0, LoyaltyPointLot::STATUS_CONSUMED);

        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100), $this->entry(-100, 'adjustment.debit')],
            [$lot],
        );

        $this->assertTrue($result->consistent);
        $this->assertSame(100, $result->debitedPoints);
        $this->assertSame(100, $result->lotReducedPoints);
    }

    public function test_lots_from_another_account_do_not_balance_the_ledger(): void
    {
        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100)],
            [$this->lot(100, 100, LoyaltyPointLot::STATUS_AVAILABLE, 2)],
        );

        $this->assertFalse($result->consistent);
        $this->assertSame(100, $result->ledgerAvailablePoints);
        $this->assertSame(100, $result->lotOriginalPoints);
    }

    public function test_compensating_movements_are_consistent(): void
    {
        $result = LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100), $this->entry(-30, 'refund.reverse')],
            [$this->lot(100, 70, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED)],
        );

        $this->assertTrue($result->consistent);
        $this->assertSame(70, $result->ledgerAvailablePoints);
        $this->assertSame(70, $result->lotAvailablePoints);
        $this->assertSame(30, $result->debitedPoints);
        $this->assertSame(30, $result->lotReducedPoints);
    }

    public function test_missing_snapshots_are_inconsistent(): void
    {
        $entryWithoutSnapshot = $this->entry(100);
        $entryWithoutSnapshot->metadata = [
            'idempotency_fingerprint' => str_repeat('a', 64),
            'movement_type' => 'sale.earn',
        ];

        $lotWithoutSnapshot = $this->lot(100, 100, LoyaltyPointLot::STATUS_AVAILABLE);
        $lotWithoutSnapshot->metadata = [];

        $this->assertFalse(LoyaltyBalanceReconciliation::calculate(
            [$entryWithoutSnapshot],
            [$this->lot(100, 100, LoyaltyPointLot::STATUS_AVAILABLE)],
        )->consistent);

        $this->assertFalse(LoyaltyBalanceReconciliation::calculate(
            [$this->entry(100)],
            [$lotWithoutSnapshot],
        )->consistent);
    }

    public function test_historical_incomplete_operations_are_inconsistent(): void
    {
        $withoutFingerprint = $this->entry(100);
        $withoutFingerprint->metadata = [
            'movement_type' => 'sale.earn',
            'rule_snapshot' => $this->snapshot()->toArray(),
        ];

        $withoutMovementType = $this->entry(100);
        $withoutMovementType->metadata = [
            'idempotency_fingerprint' => str_repeat('a', 64),
            'rule_snapshot' => $this->snapshot()->toArray(),
        ];

        $lot = $this->lot(100, 100, LoyaltyPointLot::STATUS_AVAILABLE);

        $this->assertFalse(LoyaltyBalanceReconciliation::calculate([$withoutFingerprint], [$lot])->consistent);
        $this->assertFalse(LoyaltyBalanceReconciliation::calculate([$withoutMovementType], [$lot])->consistent);
    }

    private function entry(int $points, string $movement = 'sale.earn'): LoyaltyLedgerEntry
    {
        return new LoyaltyLedgerEntry([
            'account_id' => 1,
            'delta_points' => $points,
            'metadata' => [
                'idempotency_fingerprint' => str_repeat('a', 64),
                'movement_type' => $movement,
                'rule_snapshot' => $this->snapshot()->toArray(),
            ],
        ]);
    }

    private function lot(int $original, int $remaining, string $status, int $accountId = 1): LoyaltyPointLot
    {
        return new LoyaltyPointLot([
            'account_id' => $accountId,
            'original_points' => $original,
            'remaining_points' => $remaining,
            'status' => $status,
            'metadata' => ['rule_snapshot' => $this->snapshot()->toArray()],
        ]);
    }

    private function snapshot(): LoyaltyRuleSnapshot
    {
        return new LoyaltyRuleSnapshot(
            'v1',
            10,
            100,
            12,
            'America/Mexico_City',
            '2026-02-01',
            'floor',
            'MXN',
        );
    }
}
