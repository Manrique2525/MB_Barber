<?php

namespace App\Support;

final class AuditContextSanitizer
{
    private const MAX_DEPTH = 4;

    /**
     * @param  array<mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitize(array $data, int $depth = 0): array
    {
        if ($depth > self::MAX_DEPTH) {
            return [];
        }

        $sanitized = [];

        foreach ($data as $key => $value) {
            $stringKey = (string) $key;

            if (self::isSensitiveKey($stringKey)) {
                continue;
            }

            if (is_array($value)) {
                $nested = self::sanitize($value, $depth + 1);
                if ($nested !== []) {
                    $sanitized[$stringKey] = $nested;
                }

                continue;
            }

            if (is_scalar($value) || $value === null) {
                $sanitized[$stringKey] = $value;
            }
        }

        return $sanitized;
    }

    private static function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);

        foreach (['password', 'token', 'secret', 'credential', 'authorization', 'cookie', 'session', 'remember', 'hash', 'hint', 'qr'] as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }
}
