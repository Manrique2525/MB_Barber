<?php

namespace App\Support\Loyalty;

use App\Services\Loyalty\LoyaltyIdempotencyConflictException;
use App\Services\Loyalty\LoyaltyIntegrityException;
use JsonException;

final readonly class LoyaltyIdempotencyFingerprint
{
    public static function make(array $payload): string
    {
        $payload = self::canonicalize($payload);

        try {
            $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $exception) {
            throw new LoyaltyIntegrityException('No se puede serializar el payload de idempotencia.', 0, $exception);
        }

        return hash('sha256', $json);
    }

    public static function assertReplayMatches(mixed $metadata, array $payload): void
    {
        $stored = is_array($metadata) ? ($metadata['idempotency_fingerprint'] ?? null) : null;

        if (! is_string($stored) || $stored === '') {
            throw new LoyaltyIntegrityException('La entrada previa no tiene huella de idempotencia verificable.');
        }

        if (! hash_equals($stored, self::make($payload))) {
            throw new LoyaltyIdempotencyConflictException('La clave de idempotencia ya fue usada con otro payload.');
        }
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $canonical = [];

        foreach ($value as $key => $item) {
            $canonical[$key] = self::canonicalize($item);
        }

        ksort($canonical, SORT_STRING);

        return $canonical;
    }
}
