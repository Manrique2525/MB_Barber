<?php

namespace App\Support;

final class LoyaltyCardValidationResult
{
    public const STATUS_ACTIVE = 'active';

    /** @return array{valid: bool, customer_name: string|null, card_status: string|null} */
    public static function valid(string $customerName, string $cardStatus = self::STATUS_ACTIVE): array
    {
        return [
            'valid' => true,
            'customer_name' => $customerName,
            'card_status' => $cardStatus,
        ];
    }

    /** @return array{valid: bool, customer_name: string|null, card_status: string|null} */
    public static function invalid(): array
    {
        return [
            'valid' => false,
            'customer_name' => null,
            'card_status' => null,
        ];
    }
}
