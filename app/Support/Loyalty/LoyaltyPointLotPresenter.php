<?php

namespace App\Support\Loyalty;

use App\Models\LoyaltyPointLot;

final readonly class LoyaltyPointLotPresenter
{
    public static function present(LoyaltyPointLot $lot): array
    {
        $status = (string) $lot->status;
        $expiryState = self::expiryState($lot);

        return [
            'status' => $status,
            'status_label' => self::statusLabel($status),
            'expiry_state' => $expiryState,
            'expiry_label' => self::expiryLabel($expiryState),
            'original_points' => (int) $lot->original_points,
            'remaining_points' => (int) $lot->remaining_points,
            'earned_at' => $lot->earned_at?->toDateString(),
            'expires_at' => $lot->expires_at?->toDateString(),
            'closed_at' => self::closedAt($lot),
        ];
    }

    private static function expiryState(LoyaltyPointLot $lot): string
    {
        $status = (string) $lot->status;

        if ($status === LoyaltyPointLot::STATUS_EXPIRED) {
            return 'expired';
        }

        if (in_array($status, [LoyaltyPointLot::STATUS_CONSUMED, LoyaltyPointLot::STATUS_REVERSED], true)) {
            return 'closed';
        }

        if ($lot->expires_at === null) {
            return 'no_expiry';
        }

        return $lot->expires_at->isPast() ? 'due' : 'upcoming';
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            LoyaltyPointLot::STATUS_AVAILABLE => 'Disponible',
            LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED => 'Parcialmente consumido',
            LoyaltyPointLot::STATUS_CONSUMED => 'Consumido',
            LoyaltyPointLot::STATUS_EXPIRED => 'Vencido',
            LoyaltyPointLot::STATUS_REVERSED => 'Revertido',
            default => 'Estado no disponible',
        };
    }

    private static function expiryLabel(string $state): string
    {
        return match ($state) {
            'expired' => 'Vencido',
            'due' => 'Fecha pasada',
            'upcoming' => 'Por vencer',
            'no_expiry' => 'Sin vencimiento',
            default => 'Cerrado',
        };
    }

    private static function closedAt(LoyaltyPointLot $lot): ?string
    {
        return $lot->expired_at?->toDateString()
            ?? $lot->reversed_at?->toDateString()
            ?? $lot->consumed_at?->toDateString();
    }
}
