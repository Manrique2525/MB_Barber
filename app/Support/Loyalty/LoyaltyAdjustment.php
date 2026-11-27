<?php

namespace App\Support\Loyalty;

use InvalidArgumentException;

final readonly class LoyaltyAdjustment
{
    public function __construct(
        public int $tenantId,
        public string $idempotencyKey,
        public int $points,
        public string $reason,
        public string $sourcePublicId,
        public LoyaltyRuleSnapshot $ruleSnapshot,
    ) {
        LoyaltyIntegerGuard::assertTenantId($tenantId);
        LoyaltyIntegerGuard::assertPoints($points, 'Los puntos del ajuste', false);

        if ($reason === '' || strlen($reason) > 120 || preg_match('/\s/', $reason) === 1) {
            throw new InvalidArgumentException('Motivo de ajuste no válido.');
        }

        self::assertSafeIdentifier($idempotencyKey, 'clave de idempotencia');
        self::assertSafeIdentifier($sourcePublicId, 'identificador de ajuste');

        if (preg_match('/(token|hash|hint|email|correo|telefono|phone)/i', $reason.$sourcePublicId.$idempotencyKey) === 1) {
            throw new InvalidArgumentException('El ajuste no puede contener datos sensibles.');
        }
    }

    private static function assertSafeIdentifier(string $value, string $label): void
    {
        if ($value === '' || strlen($value) > 80 || preg_match('/\s/', $value) === 1) {
            throw new InvalidArgumentException("El {$label} no es válido.");
        }
    }
}
