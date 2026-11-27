<?php

namespace Tests\Unit\Loyalty;

use App\Models\LoyaltyPointLot;
use App\Services\Loyalty\LoyaltyIntegrityException;
use App\Support\Loyalty\LoyaltyLotExpiration;
use App\Support\Loyalty\LoyaltyRuleSnapshot;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class LoyaltyLotExpirationTest extends TestCase
{
    public function test_expiration_date_uses_calendar_months_and_end_of_business_day(): void
    {
        $expires = LoyaltyLotExpiration::expiresAt($this->snapshot(12, '2026-01-31'));

        $this->assertNotNull($expires);
        $this->assertSame('2027-01-31', $expires->timezone('America/Mexico_City')->toDateString());
        $this->assertSame('23:59:59', $expires->timezone('America/Mexico_City')->format('H:i:s'));
    }

    public function test_lot_before_expiry_does_not_expire(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-31', 12));

        $this->assertSame(0, $this->expirable($lot, 12, '2026-02-01'));
    }

    public function test_lot_on_expiry_date_does_not_expire(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-31', 12));

        $this->assertSame(0, $this->expirable($lot, 12, '2027-01-31'));
    }

    public function test_lot_after_expiry_expires_once(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-31', 12));

        $this->assertSame(100, $this->expirable($lot, 12, '2027-02-01'));
    }

    public function test_partially_consumed_lot_expires_only_remaining_points(): void
    {
        $lot = $this->lot(50, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED, $this->expiresAt('2026-01-31', 12));

        $this->assertSame(50, $this->expirable($lot, 12, '2027-02-01'));
    }

    public function test_lot_without_remaining_points_does_not_expire(): void
    {
        $lot = $this->lot(0, LoyaltyPointLot::STATUS_CONSUMED, $this->expiresAt('2026-01-31', 12));

        $this->assertSame(0, $this->expirable($lot, 12, '2027-02-01'));
    }

    public function test_zero_expiry_configuration_never_expires(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, null);

        $this->assertNull(LoyaltyLotExpiration::expiresAt($this->snapshot(0, '2026-01-31')));
        $this->assertSame(0, $this->expirable($lot, 0, '2030-01-01'));
    }

    public function test_each_lot_uses_its_own_expiry_date(): void
    {
        $early = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-01', 1), 1, '01JEARLY');
        $late = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-01', 12), 1, '01JLATE');

        $this->assertSame(100, $this->expirable($early, 12, '2026-02-02'));
        $this->assertSame(0, $this->expirable($late, 12, '2026-02-02'));
    }

    public function test_repeated_expiration_uses_a_deterministic_key(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-31', 12), 1, '01JLOT');

        $first = LoyaltyLotExpiration::idempotencyKey($lot, '2027-02-01');
        $second = LoyaltyLotExpiration::idempotencyKey($lot, '2027-02-01');

        $this->assertSame('expiry:01JLOT:2027-02-01', $first);
        $this->assertSame($first, $second);
    }

    public function test_lot_from_another_tenant_is_rejected(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-31', 12), 1);

        $this->expectException(LoyaltyIntegrityException::class);

        LoyaltyLotExpiration::expirablePoints($lot, $this->snapshot(), '2027-02-01', 2);
    }

    public function test_historical_configuration_is_not_recalculated(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-31', 12));

        $this->assertSame(100, $this->expirable($lot, 12, '2027-02-01'));

        $changed = new LoyaltyRuleSnapshot(
            'v9',
            10,
            100,
            1,
            'America/Mexico_City',
            '2026-01-31',
            'floor',
            'MXN',
        );

        $this->assertSame(
            100,
            LoyaltyLotExpiration::expirablePoints($lot, $changed, '2027-02-01', 1),
        );
    }

    public function test_revived_expired_lot_is_rejected(): void
    {
        $lot = $this->lot(100, LoyaltyPointLot::STATUS_AVAILABLE, $this->expiresAt('2026-01-31', 12));

        $this->expectException(LoyaltyIntegrityException::class);

        LoyaltyLotExpiration::assertNotRevived($lot);
    }

    private function expirable(LoyaltyPointLot $lot, int $months, string $businessDate): int
    {
        return LoyaltyLotExpiration::expirablePoints(
            $lot,
            $this->snapshot($months, '2026-01-31'),
            $businessDate,
            1,
        );
    }

    private function expiresAt(string $businessDate, int $months): ?CarbonImmutable
    {
        return LoyaltyLotExpiration::expiresAt($this->snapshot($months, $businessDate));
    }

    private function lot(
        int $remaining,
        string $status,
        ?CarbonImmutable $expiresAt,
        int $tenantId = 1,
        string $publicId = '01JLOT00000000000000000000',
    ): LoyaltyPointLot {
        $lot = new LoyaltyPointLot;
        $lot->setRawAttributes([
            'tenant_id' => $tenantId,
            'public_id' => $publicId,
            'account_id' => 1,
            'ledger_entry_id' => 1,
            'original_points' => 100,
            'remaining_points' => $remaining,
            'status' => $status,
            'expires_at' => $expiresAt,
            'metadata' => ['rule_snapshot' => $this->snapshot()->toArray()],
        ], true);

        return $lot;
    }

    private function snapshot(int $months = 12, string $businessDate = '2026-01-31'): LoyaltyRuleSnapshot
    {
        return new LoyaltyRuleSnapshot(
            'v1',
            10,
            100,
            $months,
            'America/Mexico_City',
            $businessDate,
            'floor',
            'MXN',
        );
    }
}
