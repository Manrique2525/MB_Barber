<?php

namespace App\Support\Loyalty;

interface LoyaltyExpiryTenantSource
{
    public function tenants(int $chunkSize): array;
}
