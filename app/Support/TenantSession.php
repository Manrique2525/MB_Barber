<?php

namespace App\Support;

use App\Models\TenantMembership;

class TenantSession
{
    private const TENANT_ID = 'tenant_context.tenant_id';

    private const MEMBERSHIP_ID = 'tenant_context.membership_id';

    public function bind(TenantMembership $membership): void
    {
        session([
            self::TENANT_ID => $membership->tenant_id,
            self::MEMBERSHIP_ID => $membership->id,
        ]);
    }

    public function tenantId(): ?int
    {
        $value = session(self::TENANT_ID);

        return is_numeric($value) ? (int) $value : null;
    }

    public function membershipId(): ?int
    {
        $value = session(self::MEMBERSHIP_ID);

        return is_numeric($value) ? (int) $value : null;
    }

    public function clear(): void
    {
        session()->forget([self::TENANT_ID, self::MEMBERSHIP_ID]);
    }
}
