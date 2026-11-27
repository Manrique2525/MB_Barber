<?php

namespace App\Support\Loyalty;

use InvalidArgumentException;

final readonly class LoyaltyEligibility
{
    public const PENDING = 'pending';

    public const ELIGIBLE = 'eligible';

    public const BLOCKED = 'blocked';

    public function __construct(
        public string $status,
        public array $reasons,
    ) {
        if (! in_array($status, [self::PENDING, self::ELIGIBLE, self::BLOCKED], true)) {
            throw new InvalidArgumentException('Estado de elegibilidad no válido.');
        }
    }

    public static function pending(array $reasons): self
    {
        return new self(self::PENDING, $reasons);
    }

    public static function eligible(array $reasons = []): self
    {
        return new self(self::ELIGIBLE, $reasons);
    }

    public static function blocked(array $reasons): self
    {
        return new self(self::BLOCKED, $reasons);
    }

    public function isEligible(): bool
    {
        return $this->status === self::ELIGIBLE;
    }
}
