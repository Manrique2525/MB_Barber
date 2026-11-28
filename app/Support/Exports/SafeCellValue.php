<?php

namespace App\Support\Exports;

final class SafeCellValue
{
    private const DANGEROUS_PREFIXES = ['=', '+', '-', '@'];

    public static function text(mixed $value): string
    {
        if ($value === null || is_bool($value)) {
            return $value === true ? 'Sí' : ($value === false ? 'No' : '');
        }

        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value) ?? '';
        $probe = ltrim($text, " \t\r\n");

        if ($probe === '') {
            return $text;
        }

        $first = $probe[0];

        if (in_array($first, self::DANGEROUS_PREFIXES, true) || in_array($first, ["\t", "\r", "\n"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
