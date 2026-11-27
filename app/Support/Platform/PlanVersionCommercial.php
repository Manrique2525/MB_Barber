<?php

namespace App\Support\Platform;

use App\Support\Currency;
use App\Support\Money;
use InvalidArgumentException;
use RuntimeException;

final class PlanVersionCommercial
{
    public const CURRENCY_MXN = 'MXN';

    public const PERIOD_MONTHLY = 'monthly';

    public const PERIOD_ANNUAL = 'annual';

    public const ENFORCEMENT_HARD = 'hard';

    public const ENFORCEMENT_SOFT = 'soft';

    private const LIMITS = [
        'branches' => [
            'label' => 'Sucursales',
            'unit' => 'sucursales',
            'enforcement' => self::ENFORCEMENT_HARD,
        ],
        'active_users' => [
            'label' => 'Usuarios activos',
            'unit' => 'usuarios activos',
            'enforcement' => self::ENFORCEMENT_HARD,
        ],
        'loyalty_programs' => [
            'label' => 'Programas de lealtad',
            'unit' => 'programas de lealtad',
            'enforcement' => self::ENFORCEMENT_HARD,
        ],
        'monthly_appointments' => [
            'label' => 'Citas mensuales',
            'unit' => 'citas por mes',
            'enforcement' => self::ENFORCEMENT_SOFT,
        ],
        'monthly_activity' => [
            'label' => 'Actividad mensual',
            'unit' => 'actividades por mes',
            'enforcement' => self::ENFORCEMENT_SOFT,
        ],
    ];

    public static function currencyCodes(): array
    {
        return [self::CURRENCY_MXN];
    }

    public static function billingPeriods(): array
    {
        return [
            ['value' => self::PERIOD_MONTHLY, 'label' => 'Mensual'],
            ['value' => self::PERIOD_ANNUAL, 'label' => 'Anual'],
        ];
    }

    public static function billingPeriodLabel(?string $period): ?string
    {
        if ($period === null) {
            return null;
        }

        return match ($period) {
            self::PERIOD_MONTHLY => 'Mensual',
            self::PERIOD_ANNUAL => 'Anual',
            default => 'Periodicidad no identificada',
        };
    }

    public static function limitDefinitions(): array
    {
        return self::LIMITS;
    }

    public static function limitKeys(): array
    {
        return array_keys(self::LIMITS);
    }

    public static function limitUnits(): array
    {
        return array_values(array_unique(array_column(self::LIMITS, 'unit')));
    }

    public static function enforcementValues(): array
    {
        return [self::ENFORCEMENT_HARD, self::ENFORCEMENT_SOFT];
    }

    public static function enforcementLabel(string $enforcement): string
    {
        return match ($enforcement) {
            self::ENFORCEMENT_HARD => 'Hard',
            self::ENFORCEMENT_SOFT => 'Soft',
            default => 'No identificado',
        };
    }

    public static function limitLabel(string $featureKey): string
    {
        return self::LIMITS[$featureKey]['label'] ?? $featureKey;
    }

    public static function normalize(array $data): array
    {
        $currency = strtoupper(trim((string) ($data['currency_code'] ?? '')));

        if ($currency !== self::CURRENCY_MXN) {
            throw new RuntimeException('La moneda debe ser MXN para el MVP.');
        }

        $scale = Currency::scale($currency);

        if ($scale === null) {
            throw new RuntimeException('La escala de la moneda no está configurada.');
        }

        $billingPeriod = trim((string) ($data['billing_period'] ?? ''));

        if (! in_array($billingPeriod, [self::PERIOD_MONTHLY, self::PERIOD_ANNUAL], true)) {
            throw new RuntimeException('La periodicidad debe ser mensual o anual.');
        }

        return [
            'monthly_price_minor' => self::amount($data['monthly_price'] ?? null, $scale, 'precio mensual'),
            'annual_price_minor' => self::amount($data['annual_price'] ?? null, $scale, 'precio anual'),
            'currency_code' => $currency,
            'billing_period' => $billingPeriod,
            'limits' => self::limits($data['limits'] ?? []),
        ];
    }

    private static function amount(mixed $value, int $scale, string $label): int
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw new RuntimeException('El '.$label.' no es válido.');
        }

        if (is_float($value)) {
            throw new RuntimeException('El '.$label.' debe capturarse como texto decimal.');
        }

        try {
            return Money::toMinor((string) $value, $scale);
        } catch (InvalidArgumentException $exception) {
            throw new RuntimeException('El '.$label.' no es válido.', 0, $exception);
        }
    }

    private static function limits(mixed $limits): array
    {
        if ($limits === null || $limits === '') {
            return [];
        }

        if (! is_array($limits)) {
            throw new RuntimeException('La lista de límites no es válida.');
        }

        $normalized = [];
        $seen = [];

        foreach ($limits as $limit) {
            if (! is_array($limit)) {
                throw new RuntimeException('Cada límite debe tener una estructura válida.');
            }

            $featureKey = trim((string) ($limit['feature_key'] ?? ''));
            $definition = self::LIMITS[$featureKey] ?? null;

            if ($definition === null) {
                throw new RuntimeException('La clave de límite no es válida.');
            }

            if (isset($seen[$featureKey])) {
                throw new RuntimeException('El límite '.$definition['label'].' está duplicado.');
            }

            $seen[$featureKey] = true;

            $rawValue = $limit['limit_value'] ?? null;

            if (! is_int($rawValue) && ! (is_string($rawValue) && preg_match('/^\d+$/', $rawValue) === 1)) {
                throw new RuntimeException('El valor del límite '.$definition['label'].' debe ser un entero no negativo.');
            }

            $limitValue = (int) $rawValue;

            if ($limitValue < 0 || $limitValue > 1000000000) {
                throw new RuntimeException('El valor del límite '.$definition['label'].' está fuera del rango permitido.');
            }

            $unit = trim((string) ($limit['limit_unit'] ?? ''));

            if ($unit !== $definition['unit']) {
                throw new RuntimeException('La unidad del límite '.$definition['label'].' no es válida.');
            }

            $enforcement = trim((string) ($limit['enforcement'] ?? ''));

            if (! in_array($enforcement, self::enforcementValues(), true)) {
                throw new RuntimeException('El enforcement del límite '.$definition['label'].' no es válido.');
            }

            if ($enforcement !== $definition['enforcement']) {
                throw new RuntimeException('El límite '.$definition['label'].' requiere enforcement '.$definition['enforcement'].'.');
            }

            $normalized[] = [
                'feature_key' => $featureKey,
                'limit_value' => $limitValue,
                'limit_unit' => $unit,
                'enforcement' => $enforcement,
            ];
        }

        return $normalized;
    }
}
