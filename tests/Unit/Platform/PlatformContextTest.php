<?php

namespace Tests\Unit\Platform;

use App\Models\PlatformAdmin;
use App\Models\PlatformPermission;
use App\Models\User;
use App\Support\Platform\PlatformContext;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Http\Request;
use Tests\TestCase;

final class PlatformContextTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    public function test_context_is_built_without_tenant_fields(): void
    {
        $context = $this->makeContext();

        $this->assertSame(11, $context->userId);
        $this->assertSame(22, $context->platformAdminId);
        $this->assertSame('super_admin', $context->role);
        $this->assertSame([PlatformPermissionCatalog::DASHBOARD_VIEW], $context->permissions);
        $this->assertSame('req-123', $context->requestId);
        $this->assertFalse(property_exists($context, 'tenant_id'));
        $this->assertFalse(property_exists($context, 'tenantId'));
    }

    public function test_context_is_immutable(): void
    {
        $context = $this->makeContext();

        try {
            $context->role = 'owner';
            $this->fail('El contexto platform debe ser inmutable.');
        } catch (\Error $exception) {
            $this->assertStringContainsString('readonly', $exception->getMessage());
        }
    }

    private function makeContext(): PlatformContext
    {
        $user = new User(['name' => 'Admin', 'email' => 'admin@example.com']);
        $user->id = 11;

        $permission = new PlatformPermission(['slug' => 'platform.dashboard.view']);
        $admin = new PlatformAdmin(['role' => 'super_admin', 'status' => 'active']);
        $admin->id = 22;
        $admin->user_id = 11;
        $admin->setRelation('permissions', collect([$permission]));

        $request = Request::create('/sistema/panel', 'GET', [], [], [], [
            'HTTP_X_REQUEST_ID' => 'req-123',
        ]);

        return PlatformContext::fromRequest($request, $user, $admin);
    }
}
