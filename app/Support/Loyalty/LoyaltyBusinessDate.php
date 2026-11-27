<?php

namespace App\Support\Loyalty;

use DateTimeImmutable;
use InvalidArgumentException;

final class LoyaltyBusinessDate
{
    public static function assertValid(string $value): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $parsed === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $parsed->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException('La fecha comercial debe tener formato Y-m-d y ser válida.');
        }
    }
}
