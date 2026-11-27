<?php

namespace App\Support\Platform;

use Illuminate\Support\Arr;

final class TenantSessionContamination
{
    public static function keys(array $payload): array
    {
        $keys = [];

        foreach (array_keys(Arr::dot($payload)) as $key) {
            $key = (string) $key;

            if ($key === 'tenant_context' || str_starts_with($key, 'tenant_context.')) {
                $keys[] = $key;
            }
        }

        return $keys;
    }
}
