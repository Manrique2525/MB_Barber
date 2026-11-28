<?php

namespace App\Support\Loyalty;

final class LoyaltyAnalyticsDefinitions
{
    public const FILTER_MOVEMENTS = ['all', 'earn', 'reverse', 'expire', 'adjustment'];

    public const ACCOUNT_STATUSES = ['all', 'active', 'inactive'];

    public const FILTER_MOVEMENT_LABELS = [
        'all' => 'Todos los movimientos',
        'earn' => 'Acumulaciones',
        'reverse' => 'Reversiones',
        'expire' => 'Vencimientos',
        'adjustment' => 'Ajustes',
    ];

    public const ACCOUNT_STATUS_LABELS = [
        'all' => 'Todos los estados',
        'active' => 'Programas activos',
        'inactive' => 'Programas desactivados',
    ];

    public const PER_PAGE = [15, 25, 50];

    public const MAX_RANGE_DAYS = 365;

    public const EXPIRING_WINDOW_DAYS = 30;

    public const MAX_EXPORT_ROWS = 5000;

    public const EXPORT_FORMATS = ['csv', 'xlsx'];

    public const EXPORT_REPORTS = [
        'summary' => [
            'label' => 'Resumen de cuentas de lealtad',
            'description' => 'Indicadores contables del periodo con los filtros aplicados.',
            'filename' => 'resumen-cuentas',
            'formats' => ['csv', 'xlsx'],
        ],
        'account_balances' => [
            'label' => 'Saldos por cliente',
            'description' => 'Saldos derivados del ledger para cada cuenta del espacio.',
            'filename' => 'saldos-por-cliente',
            'formats' => ['csv', 'xlsx'],
        ],
        'movements' => [
            'label' => 'Movimientos del ledger',
            'description' => 'Movimientos contabilizados con fechas, tipos y puntos.',
            'filename' => 'movimientos-ledger',
            'formats' => ['csv', 'xlsx'],
        ],
        'expirations' => [
            'label' => 'Puntos vencidos y próximos a vencer',
            'description' => 'Vencimientos del periodo y lotes activos próximos a expirar.',
            'filename' => 'puntos-vencidos',
            'formats' => ['csv', 'xlsx'],
        ],
        'programs' => [
            'label' => 'Actividad por programa',
            'description' => 'Cuentas, actividad y saldos agrupados por programa.',
            'filename' => 'actividad-programas',
            'formats' => ['csv', 'xlsx'],
        ],
        'series' => [
            'label' => 'Evolución por periodo',
            'description' => 'Movimientos, clientes activos y puntos por periodo.',
            'filename' => 'evolucion-periodo',
            'formats' => ['csv', 'xlsx'],
        ],
        'all' => [
            'label' => 'Todos los reportes',
            'description' => 'Libro con todas las hojas disponibles en formato Excel.',
            'filename' => 'reporte-completo',
            'formats' => ['xlsx'],
        ],
    ];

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

    public static function exportReportValues(): array
    {
        return array_keys(self::EXPORT_REPORTS);
    }

    public static function exportReport(string $report): ?array
    {
        return self::EXPORT_REPORTS[$report] ?? null;
    }

    public static function exportFormats(string $report): array
    {
        return self::exportReport($report)['formats'] ?? [];
    }

    public static function exportFilenamePart(string $report): string
    {
        return self::exportReport($report)['filename'] ?? 'reporte';
    }

    public static function exportLabel(string $report): string
    {
        return self::exportReport($report)['label'] ?? 'Reporte';
    }

    public static function filterMovementLabel(string $value): string
    {
        return self::FILTER_MOVEMENT_LABELS[$value] ?? 'Todos los movimientos';
    }

    public static function statusLabel(string $value): string
    {
        return self::ACCOUNT_STATUS_LABELS[$value] ?? 'Todos los estados';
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
