<?php

namespace App\Support;

final class PhoneNormalizer
{
    public static function toE164(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $value = trim($phone);

        if ($value === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($value, '+')) {
            return '+'.$digits;
        }

        if (strlen($digits) === 10) {
            return '+52'.$digits;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '52')) {
            return '+'.$digits;
        }

        if (strlen($digits) >= 8 && strlen($digits) <= 15) {
            return '+'.$digits;
        }

        return null;
    }
}
