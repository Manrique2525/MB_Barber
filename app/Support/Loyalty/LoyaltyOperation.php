<?php

namespace App\Support\Loyalty;

use DateTimeZone;
use InvalidArgumentException;

final readonly class LoyaltyOperation
{
    public const SOURCE_SALE = 'sale';

    public const SOURCE_REFUND = 'refund';

    public const SOURCE_CANCELLATION = 'cancellation';

    public const SOURCE_ADJUSTMENT = 'adjustment';

    public function __construct(
        public int $tenantId,
        public string $sourceType,
        public string $sourcePublicId,
        public string $idempotencyKey,
        public bool $serviceCompleted,
        public bool $saleSettled,
        public int $grossServiceMinor,
        public int $discountMinor,
        public int $refundMinor,
        public int $taxMinor,
        public int $tipMinor,
        public int $ineligibleMinor,
        public string $currencyCode,
        public string $businessDate,
        public string $timezone,
        public int $rateNum,
        public int $rateDen,
        public int $expiryMonths,
        public string $ruleVersion,
    ) {
        LoyaltyIntegerGuard::assertTenantId($tenantId);

        if (! in_array($sourceType, [self::SOURCE_SALE, self::SOURCE_REFUND, self::SOURCE_CANCELLATION, self::SOURCE_ADJUSTMENT], true)) {
            throw new InvalidArgumentException('Tipo de fuente no permitido.');
        }

        self::assertSafeIdentifier($sourcePublicId, 'identificador de fuente');
        self::assertSafeIdentifier($idempotencyKey, 'clave de idempotencia');

        if (strlen($sourcePublicId) > 80 || strlen($idempotencyKey) > 80) {
            throw new InvalidArgumentException('Identificadores demasiado largos.');
        }

        foreach ([$grossServiceMinor, $discountMinor, $refundMinor, $taxMinor, $tipMinor, $ineligibleMinor] as $amount) {
            LoyaltyIntegerGuard::assertNonNegative($amount, 'Los importes');
        }

        if (strlen($currencyCode) !== 3) {
            throw new InvalidArgumentException('La moneda debe tener código ISO de tres caracteres.');
        }

        LoyaltyBusinessDate::assertValid($businessDate);

        if (! in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            throw new InvalidArgumentException('Zona horaria no válida.');
        }

        LoyaltyIntegerGuard::assertRate($rateNum, $rateDen);
        LoyaltyIntegerGuard::assertExpiryMonths($expiryMonths);

        self::assertSafeIdentifier($ruleVersion, 'versión de regla');
    }

    private static function assertSafeIdentifier(string $value, string $label): void
    {
        if ($value === '' || preg_match('/\s/', $value) === 1) {
            throw new InvalidArgumentException("El {$label} no puede estar vacío ni contener espacios.");
        }

        if (preg_match('/(token|hash|hint|email|correo|telefono|phone)/i', $value) === 1) {
            throw new InvalidArgumentException("El {$label} no puede contener datos sensibles.");
        }
    }
}
