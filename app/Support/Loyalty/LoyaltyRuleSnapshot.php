<?php

namespace App\Support\Loyalty;

use DateTimeZone;
use InvalidArgumentException;

final readonly class LoyaltyRuleSnapshot
{
    public function __construct(
        public string $ruleVersion,
        public int $rateNum,
        public int $rateDen,
        public int $expiryMonths,
        public string $timezone,
        public string $businessDate,
        public string $roundingPolicy,
        public string $currencyCode,
    ) {
        if (
            $ruleVersion === ''
            || $roundingPolicy === ''
            || strlen($currencyCode) !== 3
            || ! in_array($timezone, DateTimeZone::listIdentifiers(), true)
        ) {
            throw new InvalidArgumentException('Snapshot de regla no válido.');
        }

        LoyaltyIntegerGuard::assertRate($rateNum, $rateDen);
        LoyaltyIntegerGuard::assertExpiryMonths($expiryMonths);
        LoyaltyBusinessDate::assertValid($businessDate);
    }

    public static function fromOperation(LoyaltyOperation $operation): self
    {
        return new self(
            $operation->ruleVersion,
            $operation->rateNum,
            $operation->rateDen,
            $operation->expiryMonths,
            $operation->timezone,
            $operation->businessDate,
            'floor',
            $operation->currencyCode,
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['rule_version'] ?? ''),
            (int) ($data['rate_num'] ?? 0),
            (int) ($data['rate_den'] ?? 0),
            (int) ($data['expiry_months'] ?? 0),
            (string) ($data['timezone'] ?? ''),
            (string) ($data['business_date'] ?? ''),
            (string) ($data['rounding_policy'] ?? ''),
            (string) ($data['currency_code'] ?? ''),
        );
    }

    public function toArray(): array
    {
        return [
            'rule_version' => $this->ruleVersion,
            'rate_num' => $this->rateNum,
            'rate_den' => $this->rateDen,
            'expiry_months' => $this->expiryMonths,
            'timezone' => $this->timezone,
            'business_date' => $this->businessDate,
            'rounding_policy' => $this->roundingPolicy,
            'currency_code' => $this->currencyCode,
        ];
    }
}
