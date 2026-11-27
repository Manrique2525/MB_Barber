<?php

namespace App\Support\Loyalty;

interface LoyaltyExpiryCommandInvoker
{
    public function invoke(string $tenantPublicId, ?string $businessDate, bool $dryRun): array;
}
