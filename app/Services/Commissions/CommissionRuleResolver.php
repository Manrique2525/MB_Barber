<?php

namespace App\Services\Commissions;

final class CommissionRuleResolver
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function resolve(array $rules): never
    {
        throw CommissionPriorityNotApprovedException::pending();
    }
}
