<?php

namespace App\Support;

use InvalidArgumentException;

final class Currency
{
    /** @return array<int, string> */
    public static function codes(): array
    {
        return array_keys(self::catalog());
    }

    public static function isSupported(string $code): bool
    {
        return array_key_exists(strtoupper($code), self::catalog());
    }

    public static function scale(string $code): ?int
    {
        return self::catalog()[strtoupper($code)] ?? null;
    }

    public static function assertValid(string $code, int $scale): void
    {
        $normalized = strtoupper($code);
        $expected = self::scale($normalized);

        if ($expected === null) {
            throw new InvalidArgumentException('El código de moneda no es compatible con ISO 4217.');
        }

        if ($expected !== $scale) {
            throw new InvalidArgumentException('La escala de la moneda no coincide con ISO 4217.');
        }
    }

    /** @return array<string, int> */
    private static function catalog(): array
    {
        /** @var array<string, int> $codes */
        $codes = config('currency.codes', []);

        return $codes;
    }
}
