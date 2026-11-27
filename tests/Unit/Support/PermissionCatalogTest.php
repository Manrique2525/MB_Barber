<?php

namespace Tests\Unit\Support;

use App\Support\PermissionCatalog;
use PHPUnit\Framework\TestCase;

final class PermissionCatalogTest extends TestCase
{
    public function test_card_management_is_unassigned_and_validation_is_owner_admin_only(): void
    {
        $all = PermissionCatalog::all();

        $this->assertArrayHasKey(PermissionCatalog::LOYALTY_CARDS_MANAGE, $all);
        $this->assertArrayHasKey(PermissionCatalog::LOYALTY_CARDS_VALIDATE, $all);
        $this->assertSame([PermissionCatalog::LOYALTY_CARDS_MANAGE], PermissionCatalog::unassigned());
        $this->assertContains(PermissionCatalog::LOYALTY_CARDS_VALIDATE, PermissionCatalog::owner());
        $this->assertContains(PermissionCatalog::LOYALTY_CARDS_VALIDATE, PermissionCatalog::admin());
        $this->assertNotContains(PermissionCatalog::LOYALTY_CARDS_VALIDATE, PermissionCatalog::staff());
        $this->assertNotContains(PermissionCatalog::LOYALTY_CARDS_VALIDATE, PermissionCatalog::barber());

        foreach ([
            PermissionCatalog::owner(),
            PermissionCatalog::admin(),
            PermissionCatalog::staff(),
            PermissionCatalog::barber(),
        ] as $rolePermissions) {
            $this->assertNotContains(PermissionCatalog::LOYALTY_CARDS_MANAGE, $rolePermissions);
        }
    }
}
