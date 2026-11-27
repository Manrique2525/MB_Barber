<?php

namespace Tests\Feature\Loyalty;

use App\Http\Middleware\ResolveTenant;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Loyalty\LoyaltyCardService;
use App\Support\LoyaltyCardValidationLimiter;
use App\Support\LoyaltyCardValidationResult;
use App\Support\PermissionCatalog;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LoyaltyCardValidationTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    public function test_valid_token_of_current_tenant_returns_minimal_response_without_mutations(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->createCustomer($tenant, ['first_name' => 'Ana', 'last_name' => 'Pérez']);
        $token = $this->issueToken($tenant, $customer);
        $this->authorizeValidator($tenant, $user, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $cardsBefore = LoyaltyCard::query()->count();
        $customersBefore = Customer::query()->count();
        $accountsBefore = LoyaltyAccount::query()->count();

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::valid('Ana Pérez'));

        $this->assertSame($cardsBefore, LoyaltyCard::query()->count());
        $this->assertSame($customersBefore, Customer::query()->count());
        $this->assertSame($accountsBefore, LoyaltyAccount::query()->count());
        $this->assertNoSecretsInValidationAudit($tenant, $token, $customer);
    }

    public function test_unknown_and_malformed_tokens_return_the_same_uniform_result(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $this->authorizeValidator($tenant, $user, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $unknown = 'mbc_'.str_repeat('A', 48);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $unknown])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::invalid());

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => 'malformado'])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::invalid());
    }

    public function test_token_from_another_tenant_cannot_be_enumerated(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $foreign = $this->createTenant('Otra barbería');
        $foreignCustomer = $this->createCustomer($foreign, ['first_name' => 'Foráneo', 'last_name' => 'Tarjeta']);
        $foreignToken = $this->issueToken($foreign, $foreignCustomer);

        $this->authorizeValidator($tenant, $user, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $foreignToken])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::invalid());
    }

    public function test_token_before_rotation_stops_resolving_immediately(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->createCustomer($tenant);
        $oldToken = $this->issueToken($tenant, $customer);
        $newToken = $this->withinTenant($tenant, fn () => app(LoyaltyCardService::class)->rotate($customer)['token']);

        $this->authorizeValidator($tenant, $user, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $oldToken])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::invalid());

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $newToken])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::valid($customer->fresh()->full_name));
    }

    public function test_inactive_customer_card_is_rejected_without_exposing_personal_data(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $customer = $this->createCustomer($tenant, ['is_active' => false]);
        $token = $this->issueToken($tenant, $customer);

        $this->authorizeValidator($tenant, $user, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
            ->assertOk()
            ->assertExactJson(LoyaltyCardValidationResult::invalid());
    }

    public function test_unauthenticated_request_is_not_a_validation_result(): void
    {
        [$tenant] = $this->ownerContext();
        $this->withoutMiddleware(ResolveTenant::class);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), [
            'token' => 'mbc_'.str_repeat('A', 48),
        ])->assertUnauthorized();
    }

    public function test_user_without_validation_permission_is_forbidden(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $this->authorizeValidator($tenant, $user, ['customers.view']);

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), [
            'token' => 'mbc_'.str_repeat('A', 48),
        ])->assertForbidden();
    }

    public function test_validation_is_throttled_per_tenant_actor_and_ip(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $this->authorizeValidator($tenant, $user, [PermissionCatalog::LOYALTY_CARDS_VALIDATE]);

        $request = Request::create($this->tenantPath($tenant, 'loyalty-card/validate'), 'POST', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
        ]);
        $request->setUserResolver(fn () => $user);
        RateLimiter::clear(LoyaltyCardValidationLimiter::key($request));

        $token = 'mbc_'.str_repeat('B', 48);

        for ($attempt = 1; $attempt <= LoyaltyCardValidationLimiter::ATTEMPTS_PER_MINUTE; $attempt++) {
            $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
                ->assertOk();
        }

        $this->postJson($this->tenantPath($tenant, 'loyalty-card/validate'), ['token' => $token])
            ->assertStatus(429);
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant);

        return [$tenant, $owner];
    }

    /** @param array<string, mixed> $attributes */
    private function createCustomer(Tenant $tenant, array $attributes = []): Customer
    {
        return $this->withinTenant(
            $tenant,
            fn () => Customer::factory()->create(array_merge(['tenant_id' => $tenant->id], $attributes)),
        );
    }

    private function issueToken(Tenant $tenant, Customer $customer): string
    {
        $token = $this->withinTenant(
            $tenant,
            fn () => app(LoyaltyCardService::class)->issue($customer)['token'],
        );

        $this->assertNotNull($token);

        return $token;
    }

    /** @param list<string> $permissions */
    private function authorizeValidator(Tenant $tenant, User $user, array $permissions): void
    {
        $membership = TenantMembership::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->actingAs($user);

        $context = app(TenantContext::class);
        $context->clear();
        $context->setTenant($tenant);
        $context->setUser($user);
        $context->setMembership($membership);
        $context->setPermissions($permissions);

        $this->withoutMiddleware(ResolveTenant::class);
    }

    private function assertNoSecretsInValidationAudit(Tenant $tenant, string $token, ?Customer $customer = null): void
    {
        $logs = AuditLog::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->whereIn('action', ['loyalty_card.validated', 'loyalty_card.validation_failed'])
            ->get(['context']);

        $this->assertNotCount(0, $logs);

        foreach ($logs as $log) {
            $json = json_encode($log->context, JSON_THROW_ON_ERROR);
            $this->assertStringNotContainsString($token, $json);
            $this->assertStringNotContainsString(hash('sha256', $token), $json);
            $this->assertStringNotContainsString(substr($token, -4), $json);

            if ($customer !== null) {
                $this->assertStringNotContainsString((string) $customer->email, $json);
                $this->assertStringNotContainsString((string) $customer->phone, $json);
            }
        }
    }

    private function withinTenant(Tenant $tenant, callable $callback): mixed
    {
        $context = app(TenantContext::class);
        $previousTenant = $context->tenant();
        $previousUser = $context->user();
        $previousMembership = $context->membership();
        $previousPermissions = $context->permissions();

        $context->clear();
        $context->setTenant($tenant);

        if ($previousUser !== null) {
            $context->setUser($previousUser);
        }

        try {
            return $callback();
        } finally {
            $context->clear();

            if ($previousTenant !== null) {
                $context->setTenant($previousTenant);
            }

            if ($previousUser !== null) {
                $context->setUser($previousUser);
            }

            $context->setMembership($previousMembership);
            $context->setPermissions($previousPermissions);
        }
    }
}
