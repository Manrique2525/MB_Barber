<?php

namespace App\Rules;

use App\Services\Agenda\TenantTimezoneResolver;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

final class IanaTimezone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        try {
            app(TenantTimezoneResolver::class)->assertValidIanaTimezone((string) $value);
        } catch (InvalidArgumentException) {
            $fail('La zona horaria debe ser un identificador IANA válido.');
        }
    }
}
