<?php

namespace Tests\Unit\Platform;

use App\Support\Platform\PlatformPermissionCatalog;
use PHPUnit\Framework\TestCase;

final class PlatformPermissionCatalogTest extends TestCase
{
    public function test_catalog_contains_only_platform_permissions(): void
    {
        $permissions = PlatformPermissionCatalog::all();

        $this->assertSame([
            PlatformPermissionCatalog::DASHBOARD_VIEW,
            PlatformPermissionCatalog::ADMINS_VIEW,
            PlatformPermissionCatalog::ADMINS_MANAGE,
            PlatformPermissionCatalog::ORGANIZATIONS_VIEW,
            PlatformPermissionCatalog::ORGANIZATIONS_MANAGE,
            PlatformPermissionCatalog::AUDIT_VIEW,
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
            PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
        ], $permissions);

        foreach ($permissions as $permission) {
            $this->assertStringStartsWith('platform.', $permission);
            $this->assertTrue(PlatformPermissionCatalog::isValid($permission));
        }
    }

    public function test_unknown_permission_is_rejected(): void
    {
        $this->assertFalse(PlatformPermissionCatalog::isValid('appointments.view'));
        $this->assertFalse(PlatformPermissionCatalog::isValid('platform.unknown'));
    }
}
