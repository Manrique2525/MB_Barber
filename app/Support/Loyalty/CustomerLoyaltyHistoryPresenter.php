<?php

namespace App\Support\Loyalty;

use App\Models\LoyaltyLedgerEntry;

final readonly class CustomerLoyaltyHistoryPresenter
{
    public static function present(LoyaltyLedgerEntry $entry): array
    {
        $movement = (string) ($entry->metadata['movement_type'] ?? '');
        $points = (int) $entry->delta_points;

        return [
            'date' => $entry->created_at?->toDateString() ?? '',
            'type' => self::type($movement),
            'description' => self::description($movement),
            'credited_points' => max(0, $points),
            'debited_points' => max(0, -$points),
            'status' => 'confirmado',
        ];
    }

    private static function type(string $movement): string
    {
        return match ($movement) {
            'sale.earn' => 'Acumulación',
            'refund.reverse', 'cancellation.reverse' => 'Reversión',
            'lot.expire' => 'Vencimiento',
            'adjustment.credit', 'adjustment.debit' => 'Ajuste',
            default => 'Movimiento',
        };
    }

    private static function description(string $movement): string
    {
        return match ($movement) {
            'sale.earn' => 'Puntos obtenidos por un servicio realizado.',
            'refund.reverse' => 'Se ajustaron puntos por un reembolso.',
            'cancellation.reverse' => 'Se ajustaron puntos por una cancelación.',
            'lot.expire' => 'Los puntos vencieron y dejaron de estar disponibles.',
            'adjustment.credit', 'adjustment.debit' => 'La barbería registró un ajuste de puntos.',
            default => 'Movimiento registrado en tu cuenta.',
        };
    }
}
