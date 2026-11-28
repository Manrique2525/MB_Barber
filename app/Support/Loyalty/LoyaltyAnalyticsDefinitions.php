<?php

namespace App\Support\Loyalty;

final class LoyaltyAnalyticsDefinitions
{
    public const FILTER_MOVEMENTS = ['all', 'earn', 'reverse', 'expire', 'adjustment'];

    public const ACCOUNT_STATUSES = ['all', 'active', 'inactive'];

    public const PER_PAGE = [15, 25, 50];

    public const MAX_RANGE_DAYS = 365;

    public const EXPIRING_WINDOW_DAYS = 30;

    public const MOVEMENT_TYPES = [
        'sale.earn' => [
            'label' => 'Acumulaciones',
            'description' => 'Puntos contabilizados por ventas elegibles.',
            'group' => 'earn',
        ],
        'refund.reverse' => [
            'label' => 'Reversiones por reembolso',
            'description' => 'Puntos revertidos por reembolso.',
            'group' => 'reverse',
        ],
        'cancellation.reverse' => [
            'label' => 'Reversiones por cancelación',
            'description' => 'Puntos revertidos por cancelación.',
            'group' => 'reverse',
        ],
        'lot.expire' => [
            'label' => 'Vencimientos',
            'description' => 'Puntos vencidos del ledger.',
            'group' => 'expire',
        ],
        'adjustment.credit' => [
            'label' => 'Ajustes positivos',
            'description' => 'Puntos acreditados por ajuste autorizado.',
            'group' => 'adjustment',
        ],
        'adjustment.debit' => [
            'label' => 'Ajustes negativos',
            'description' => 'Puntos debitados por ajuste autorizado.',
            'group' => 'adjustment',
        ],
    ];

    public static function labels(): array
    {
        return collect(self::MOVEMENT_TYPES)
            ->map(fn (array $definition): string => $definition['label'])
            ->all();
    }

    public static function movementValues(string $group): array
    {
        if ($group === 'all') {
            return array_keys(self::MOVEMENT_TYPES);
        }

        return collect(self::MOVEMENT_TYPES)
            ->filter(fn (array $definition): bool => $definition['group'] === $group)
            ->keys()
            ->all();
    }

    public static function movementLabel(string $movement): string
    {
        return self::MOVEMENT_TYPES[$movement]['label'] ?? 'Movimiento';
    }

    public static function movementGroup(string $movement): string
    {
        return self::MOVEMENT_TYPES[$movement]['group'] ?? 'other';
    }
}
