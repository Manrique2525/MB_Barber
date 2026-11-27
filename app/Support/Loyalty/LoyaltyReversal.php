<?php

namespace App\Support\Loyalty;

use DateTimeZone;
use InvalidArgumentException;

final readonly class LoyaltyReversal
{
    public function __construct(
        public int $tenantId,
        public string $originalPublicId,
        public string $idempotencyKey,
        public string $sourceType,
        public string $sourcePublicId,
        public int $refundMinor,
        public string $businessDate,
        public string $timezone,
        public bool $total,
    ) {
        LoyaltyIntegerGuard::assertTenantId($tenantId);
        LoyaltyIntegerGuard::assertNonNegative($refundMinor, 'El importe reembolsado');

        if (! in_array($sourceType, [LoyaltyOperation::SOURCE_REFUND, LoyaltyOperation::SOURCE_CANCELLATION], true)) {
            throw new InvalidArgumentException('Tipo de fuente de reverso no permitido.');
        }

        if ($total && $refundMinor !== 0) {
            throw new InvalidArgumentException('Un reverso total no puede declarar importe parcial.');
        }

        if (! $total && $refundMinor <= 0) {
            throw new InvalidArgumentException('Un reverso parcial requiere importe mayor que cero.');
        }

        self::assertSafeIdentifier($originalPublicId, 'movimiento original');
        self::assertSafeIdentifier($idempotencyKey, 'clave de idempotencia');
        self::assertSafeIdentifier($sourcePublicId, 'identificador de fuente');
        LoyaltyBusinessDate::assertValid($businessDate);

        if (! in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            throw new InvalidArgumentException('Zona horaria no válida.');
        }
    }

    private static function assertSafeIdentifier(string $value, string $label): void
    {
        if ($value === '' || strlen($value) > 80 || preg_match('/\s/', $value) === 1) {
            throw new InvalidArgumentException("El {$label} no es válido.");
        }

        if (preg_match('/(token|hash|hint|email|correo|telefono|phone)/i', $value) === 1) {
            throw new InvalidArgumentException("El {$label} no puede contener datos sensibles.");
        }
    }
}
