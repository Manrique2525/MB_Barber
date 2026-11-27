<?php

namespace App\Support\Loyalty;

use App\Models\Tenant;

final readonly class DatabaseLoyaltyExpiryTenantSource implements LoyaltyExpiryTenantSource
{
    public function tenants(int $chunkSize): array
    {
        $tenants = [];
        $seen = [];

        Tenant::query()
            ->whereNotNull('public_id')
            ->orderBy('id')
            ->chunkById(max(1, $chunkSize), function ($chunk) use (&$tenants, &$seen): void {
                foreach ($chunk as $tenant) {
                    $publicId = trim((string) $tenant->public_id);

                    if ($publicId === '' || isset($seen[$publicId])) {
                        continue;
                    }

                    $seen[$publicId] = true;
                    $tenants[] = $tenant;
                }
            });

        return $tenants;
    }
}
