<?php

namespace Tests\Unit\Loyalty;

use App\Models\Tenant;
use App\Models\User;
use App\Support\LoyaltyCardValidationLimiter;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Tests\TestCase;

final class LoyaltyCardValidationLimiterTest extends TestCase
{
    public function test_key_uses_tenant_actor_and_ip_but_never_the_token(): void
    {
        $tenant = new Tenant;
        $tenant->id = 17;
        $user = new User;
        $user->id = 42;

        app(TenantContext::class)->setTenant($tenant);

        $request = Request::create('/app/acme/loyalty-card/validate', 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
        ]);
        $request->setUserResolver(fn () => $user);

        $key = LoyaltyCardValidationLimiter::key($request);

        $this->assertStringContainsString('|17|42|127.0.0.1', $key);
        $this->assertStringNotContainsString('mbc_', $key);
        $this->assertSame(30, LoyaltyCardValidationLimiter::ATTEMPTS_PER_MINUTE);
    }
}
