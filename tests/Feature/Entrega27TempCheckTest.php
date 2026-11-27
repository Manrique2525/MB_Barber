<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('e27temp')]
class Entrega27TempCheckTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    public function test_temp_checks(): void
    {
        $alfa = Tenant::where('slug', 'alfa')->firstOrFail();
        $ownerA = User::where('email', 'owner@demo.test')->firstOrFail();
        $m = TenantMembership::withoutGlobalScope('tenant')->where('tenant_id', $alfa->id)->where('user_id', $ownerA->id)->firstOrFail();
        $resp = $this->actingAs($ownerA)->withSession(['tenant_context.tenant_id' => $alfa->id, 'tenant_context.membership_id' => $m->id])->get('/app/alfa');
        $resp->assertOk();
    }
}
