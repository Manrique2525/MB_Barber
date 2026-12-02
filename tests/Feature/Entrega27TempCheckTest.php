<?php

namespace Tests\Feature;

use App\Models\TenantMembership;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

#[Group('e27temp')]
class Entrega27TempCheckTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    protected $connectionsToTransact = ['mysql'];

    public function test_temp_checks(): void
    {
        $alfa = $this->createTenant('Alfa', 'alfa-'.uniqid());
        $ownerA = $this->createMember($alfa);
        $m = TenantMembership::withoutGlobalScope('tenant')->where('tenant_id', $alfa->id)->where('user_id', $ownerA->id)->firstOrFail();
        $resp = $this->actingAs($ownerA)->withSession(['tenant_context.tenant_id' => $alfa->id, 'tenant_context.membership_id' => $m->id])->get($this->tenantPath($alfa));
        $resp->assertOk();
    }
}
