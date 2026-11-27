<?php

namespace App\Support;

final class EmailNormalizer
{
    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    public static function normalizeOrNull(mixed $email): ?string
    {
        if ($email === null || trim((string) $email) === '') {
            return null;
        }

        $normalized = self::normalize((string) $email);

        return $normalized === '' ? null : $normalized;
    }
}
