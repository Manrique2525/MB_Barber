<?php

namespace Tests\Feature\Loyalty;

use App\Http\Middleware\ResolveTenant;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\LoyaltyCardValidationLimiter;
use App\Support\LoyaltyCardValidationResult;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LoyaltyCardQrFlowTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    public function test_http_issued_token_is_validated_and_rotation_invalidates_previous_token(): void
    {
        [$tenant, $user, $membership] = $this->ownerMembership();
        $customer = $this->createCustomer($tenant);

        $this->activate(
            $tenant,
            $user,
            $membership,
            ['customers.view', PermissionCatalog::LOYALTY_CARDS_MANAGE],
        );

        $this->assertFalse(Schema::hasColumn('loyalty_cards', 'token'));

        $token = null;
        $this->post($this->tenantPath($tenant, 'customers/'.$customer->public_id.'/loyalty-card'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$token): void {
                $page->component('App/Customers/LoyaltyCard')
                    ->where('token', function (?string $value) use (&$token): bool {
                        $token = $value;

                        return $value !== null && preg_match('/^mbc_[A-Za-z0-9]{48}$/', $value) === 1;
                    });
            });

        $this->assertNotNull($token);
        $card = LoyaltyCard::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame(hash('sha256', $token), $card->token_hash);
        $this->assertSame(substr($token, -4), $card->token_hint);
        $this->assertDatabaseMissing('loyalty_cards', ['token_hash' => $token]);
        $this->assertSame(1, LoyaltyCard::query()->where('customer_id', $customer->id)->count());

        $this->get($this->tenantPath($tenant, 'customers/'.$customer->public_id.'/loyalty-card'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('token', null));

        $this->activate($tenant, $user, $membership, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);
        $this->clearValidationThrottle($tenant, $user);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::valid($customer->fresh()->full_name));

        $oldHash = $card->token_hash;
        $rotatedToken = null;

        $this->activate($tenant, $user, $membership, [PermissionCatalog::LOYALTY_CARDS_MANAGE]);
        $this->patch($this->tenantPath($tenant, 'customers/'.$customer->public_id.'/loyalty-card/rotate'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$rotatedToken, $token): void {
                $page->where('token', function (?string $value) use (&$rotatedToken, $token): bool {
                    $rotatedToken = $value;

                    return $value !== null
                        && $value !== $token
                        && preg_match('/^mbc_[A-Za-z0-9]{48}$/', $value) === 1;
                });
            });

        $this->assertNotNull($rotatedToken);
        $this->assertSame(1, LoyaltyCard::query()->where('customer_id', $customer->id)->count());
        $this->assertDatabaseMissing('loyalty_cards', ['token_hash' => $oldHash]);
        $this->assertSame(hash('sha256', $rotatedToken), $card->fresh()->token_hash);
        $this->assertSame(substr($rotatedToken, -4), $card->fresh()->token_hint);

        $this->activate($tenant, $user, $membership, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $this->clearValidationThrottle($tenant, $user);
        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::invalid());

        $this->clearValidationThrottle($tenant, $user);
        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $rotatedToken])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::valid($customer->fresh()->full_name));
    }

    public function test_validation_returns_503_with_uniform_body_when_card_table_is_unavailable(): void
    {
        [$tenant, $user, $membership] = $this->ownerMembership();

        Schema::shouldReceive('hasTable')->with('loyalty_cards')->andReturnFalse();

        $this->activate($tenant, $user, $membership, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), [
            'token' => 'mbc_'.str_repeat('Z', 48),
        ])->assertStatus(503)->assertExactJson(LoyaltyCardValidationResult::invalid());
    }

    private function ownerMembership(): array
    {
        $row = DB::table('tenant_memberships')
            ->join('roles', function ($join): void {
                $join->on('roles.id', '=', 'tenant_memberships.role_id')
                    ->on('roles.tenant_id', '=', 'tenant_memberships.tenant_id');
            })
            ->select([
                'tenant_memberships.id as membership_id',
                'tenant_memberships.tenant_id',
                'tenant_memberships.user_id',
            ])
            ->where('tenant_memberships.is_active', true)
            ->where('roles.slug', 'owner')
            ->orderBy('tenant_memberships.id')
            ->first();

        if ($row === null) {
            $this->markTestSkipped('No hay membresía owner activa para la prueba de flujo');
        }

        return [
            Tenant::query()->findOrFail($row->tenant_id),
            User::query()->findOrFail($row->user_id),
            TenantMembership::query()->withoutGlobalScope('tenant')->findOrFail($row->membership_id),
        ];
    }

    private function createCustomer(Tenant $tenant): Customer
    {
        $context = app(TenantContext::class);
        $context->clear();
        $context->setTenant($tenant);

        try {
            return Customer::factory()->create(['tenant_id' => $tenant->id]);
        } finally {
            $context->clear();
        }
    }

    private function activate(
        Tenant $tenant,
        User $user,
        TenantMembership $membership,
        array $permissions,
    ): void {
        $this->actingAs($user);

        $context = app(TenantContext::class);
        $context->clear();
        $context->setTenant($tenant);
        $context->setUser($user);
        $context->setMembership($membership);
        $context->setPermissions($permissions);

        $this->withoutMiddleware(ResolveTenant::class);
        $this->withoutMiddleware('csrf');
        $csrfToken = 'test-csrf-token';
        $this->withSession(['_token' => $csrfToken]);
        $this->withHeader('X-CSRF-TOKEN', $csrfToken);
    }

    private function clearValidationThrottle(Tenant $tenant, User $user): void
    {
        $request = Request::create($this->tenantPath($tenant, 'loyalty-card/validate'), 'POST');
        $request->setUserResolver(fn () => $user);
        RateLimiter::clear(LoyaltyCardValidationLimiter::key($request));
    }
}
