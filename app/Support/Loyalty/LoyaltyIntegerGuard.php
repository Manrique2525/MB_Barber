<?php

namespace App\Support\Loyalty;

use InvalidArgumentException;

final class LoyaltyIntegerGuard
{
    public const MAX_POINTS = 2147483647;

    public const MAX_EXPIRY_MONTHS = 65535;

    public static function assertTenantId(int $value): void
    {
        if ($value <= 0) {
            throw new InvalidArgumentException('El tenant debe ser válido.');
        }
    }

    public static function assertNonNegative(int $value, string $label): void
    {
        if ($value < 0) {
            throw new InvalidArgumentException("{$label} no puede ser negativo.");
        }
    }

    public static function assertPoints(int $value, string $label, bool $allowZero = true): void
    {
        self::assertNonNegative($value, $label);

        if (! $allowZero && $value === 0) {
            throw new InvalidArgumentException("{$label} no puede ser cero.");
        }

        if ($value > self::MAX_POINTS) {
            throw new InvalidArgumentException("{$label} supera el límite de almacenamiento.");
        }
    }

    public static function assertExpiryMonths(int $value): void
    {
        self::assertNonNegative($value, 'La vigencia');

        if ($value > self::MAX_EXPIRY_MONTHS) {
            throw new InvalidArgumentException('La vigencia supera el límite de almacenamiento.');
        }
    }

    public static function assertRate(int $numerator, int $denominator): void
    {
        self::assertNonNegative($numerator, 'El numerador de la tasa');

        if ($denominator <= 0) {
            throw new InvalidArgumentException('El denominador de la tasa debe ser positivo.');
        }
    }

    /** @param list<int> $values */
    public static function sum(array $values): int
    {
        $total = 0;

        foreach ($values as $value) {
            if ($value > 0 && $total > PHP_INT_MAX - $value) {
                throw new InvalidArgumentException('La suma de importes desborda el entero.');
            }

            if ($value < 0 && $total < PHP_INT_MIN - $value) {
                throw new InvalidArgumentException('La suma de importes desborda el entero.');
            }

            $total += $value;
        }

        return $total;
    }

    public static function multiplyAndFloor(int $minor, int $numerator, int $denominator): int
    {
        self::assertRate($numerator, $denominator);

        if ($numerator !== 0 && $minor > intdiv(PHP_INT_MAX, $numerator)) {
            throw new InvalidArgumentException('El cálculo de puntos desborda el entero.');
        }

        $points = intdiv($minor * $numerator, $denominator);
        self::assertPoints($points, 'Los puntos calculados');

        return $points;
    }
}
