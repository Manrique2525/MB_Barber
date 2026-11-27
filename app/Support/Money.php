<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public const MAX_MINOR = PHP_INT_MAX;

    public static function toMinor(string|int $amount, int $scale = 2): int
    {
        self::assertScale($scale);

        $value = trim((string) $amount);
        $fraction = $scale > 0 ? '(?:\.\d{1,'.$scale.'})?' : '';

        if (preg_match('/^\d{1,15}'.$fraction.'$/', $value) !== 1) {
            throw new InvalidArgumentException('El importe monetario no es válido.');
        }

        $parts = array_pad(explode('.', $value, 2), 2, '');
        $digits = ltrim($parts[0].str_pad($parts[1], $scale, '0'), '0');

        if ($digits === '') {
            return 0;
        }

        $maximum = (string) self::MAX_MINOR;

        if (strlen($digits) > strlen($maximum)
            || (strlen($digits) === strlen($maximum) && strcmp($digits, $maximum) > 0)) {
            throw new InvalidArgumentException('El importe monetario excede el límite permitido.');
        }

        return (int) $digits;
    }

    public static function decimal(int $minor, int $scale = 2): string
    {
        self::assertScale($scale);

        if ($minor < 0) {
            throw new InvalidArgumentException('El importe monetario no puede ser negativo.');
        }

        if ($scale === 0) {
            return (string) $minor;
        }

        $digits = str_pad((string) $minor, $scale + 1, '0', STR_PAD_LEFT);

        return substr($digits, 0, -$scale).'.'.substr($digits, -$scale);
    }

    public static function format(int $minor, string $currencyCode, int $scale = 2): string
    {
        return trim($currencyCode.' '.self::decimal($minor, $scale));
    }

    private static function assertScale(int $scale): void
    {
        if ($scale < 0 || $scale > 4) {
            throw new InvalidArgumentException('La escala monetaria no es válida.');
        }
    }
}
