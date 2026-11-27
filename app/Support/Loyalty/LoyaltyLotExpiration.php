<?php

namespace App\Support\Loyalty;

use App\Models\LoyaltyPointLot;
use App\Services\Loyalty\LoyaltyIntegrityException;
use Carbon\CarbonImmutable;

final readonly class LoyaltyLotExpiration
{
    public static function idempotencyKey(LoyaltyPointLot $lot, string $businessDate): string
    {
        LoyaltyBusinessDate::assertValid($businessDate);

        return 'expiry:'.(string) $lot->public_id.':'.$businessDate;
    }

    public static function expirablePoints(
        LoyaltyPointLot $lot,
        LoyaltyRuleSnapshot $snapshot,
        string $businessDate,
        int $tenantId,
    ): int {
        LoyaltyBusinessDate::assertValid($businessDate);

        if ((int) $lot->tenant_id !== $tenantId) {
            throw new LoyaltyIntegrityException('El lote pertenece a otro tenant.');
        }

        if (! in_array($lot->status, [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED], true)) {
            return 0;
        }

        $remaining = (int) $lot->remaining_points;

        if ($remaining <= 0 || $lot->expires_at === null) {
            return 0;
        }

        $expiresLocal = $lot->expires_at->timezone($snapshot->timezone)->toDateString();

        if ($businessDate <= $expiresLocal) {
            return 0;
        }

        LoyaltyIntegerGuard::assertPoints($remaining, 'Los puntos vencidos', false);

        return $remaining;
    }

    public static function assertNotRevived(LoyaltyPointLot $lot): void
    {
        if (
            in_array($lot->status, [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED], true)
            && (int) $lot->remaining_points > 0
        ) {
            throw new LoyaltyIntegrityException('Un lote vencido no puede volver a estar disponible.');
        }
    }

    public static function expiresAt(LoyaltyRuleSnapshot $snapshot): ?CarbonImmutable
    {
        if ($snapshot->expiryMonths === 0) {
            return null;
        }

        $earned = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $snapshot->businessDate,
            $snapshot->timezone,
        );

        if ($earned === false) {
            throw new LoyaltyIntegrityException('Fecha comercial no válida.');
        }

        $absoluteMonth = ((int) $earned->format('Y') * 12) + ((int) $earned->format('m') - 1) + $snapshot->expiryMonths;
        $year = intdiv($absoluteMonth, 12);
        $month = ($absoluteMonth % 12) + 1;
        $day = min(
            (int) $earned->format('d'),
            CarbonImmutable::create($year, $month, 1, 0, 0, 0, $snapshot->timezone)->daysInMonth,
        );

        return CarbonImmutable::create($year, $month, $day, 23, 59, 59, $snapshot->timezone)->utc();
    }
}
