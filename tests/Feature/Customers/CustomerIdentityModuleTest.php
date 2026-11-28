<?php

namespace Tests\Feature\Customers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class CustomerIdentityModuleTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_loyalty_card_issues_and_rotates_opaque_tokens_without_storing_them(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $this->grantLoyaltyCardManageForTest($tenant);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        $token = null;
        $this->actingAsTenant($owner, $tenant)
            ->post('/app/'.$tenant->slug.'/customers/'.$customer->public_id.'/loyalty-card')
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$token): void {
                $page
                    ->component('App/Customers/LoyaltyCard')
                    ->where('token', function (?string $value) use (&$token): bool {
                        $token = $value;

                        return $value !== null && str_starts_with($value, 'mbc_');
                    });
            });

        $this->assertNotNull($token);
        $this->assertSame(1, $customer->loyaltyCard()->count());
        $this->assertDatabaseMissing('loyalty_cards', ['token_hash' => $token]);

        $oldHash = $customer->loyaltyCard()->firstOrFail()->token_hash;
        $rotatedToken = null;
        $this->actingAsTenant($owner, $tenant)
            ->patch('/app/'.$tenant->slug.'/customers/'.$customer->public_id.'/loyalty-card/rotate')
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$rotatedToken, $token): void {
                $page
                    ->component('App/Customers/LoyaltyCard')
                    ->where('token', function (?string $value) use (&$rotatedToken, $token): bool {
                        $rotatedToken = $value;

                        return $value !== null
                            && $value !== $token
                            && str_starts_with($value, 'mbc_');
                    });
            });

        $this->assertNotNull($rotatedToken);
        $this->assertSame(1, $customer->loyaltyCard()->count());
        $this->assertDatabaseMissing('loyalty_cards', ['token_hash' => $oldHash]);
        $this->assertDatabaseHas('loyalty_cards', [
            'id' => $customer->loyaltyCard()->firstOrFail()->id,
            'token_hash' => hash('sha256', $rotatedToken),
        ]);

        $logs = AuditLog::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->whereIn('action', ['loyalty_card.issued', 'loyalty_card.rotated'])
            ->get(['action', 'context']);

        $this->assertCount(2, $logs);

        foreach ($logs as $log) {
            $json = json_encode($log->context, JSON_THROW_ON_ERROR);
            $this->assertStringNotContainsString($token, $json);
            $this->assertStringNotContainsString(hash('sha256', $token), $json);
            $this->assertStringNotContainsString($rotatedToken, $json);
        }
    }

    public function test_customers_update_alone_does_not_authorize_loyalty_card_operations(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAsTenant($owner, $tenant)
            ->post('/app/'.$tenant->slug.'/customers/'.$customer->public_id.'/loyalty-card')
            ->assertForbidden();

        $this->actingAsTenant($owner, $tenant)
            ->patch('/app/'.$tenant->slug.'/customers/'.$customer->public_id.'/loyalty-card/rotate')
            ->assertForbidden();

        $this->assertSame(0, $customer->loyaltyCard()->count());
    }

    public function test_merge_keeps_source_as_canonical_reference(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $source = Customer::factory()->create(['tenant_id' => $tenant->id, 'first_name' => 'Origen']);
        $destination = Customer::factory()->create(['tenant_id' => $tenant->id, 'first_name' => 'Destino']);

        $this->actingAsTenant($owner, $tenant)
            ->post('/app/'.$tenant->slug.'/customers/'.$source->public_id.'/merge', [
                'destination_public_id' => $destination->public_id,
                'reason' => 'Duplicado confirmado por teléfono y correo.',
            ])
            ->assertRedirect('/app/'.$tenant->slug.'/customers');

        $this->assertSame($destination->id, $source->fresh()->merged_into_customer_id);
        $this->assertDatabaseMissing('customers', ['id' => $source->id, 'merged_into_customer_id' => null]);
    }

    public function test_merge_of_two_global_accounts_is_blocked(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $source = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => User::factory()->create()->id,
        ]);
        $destination = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => User::factory()->create()->id,
        ]);

        $this->actingAsTenant($owner, $tenant)
            ->post('/app/'.$tenant->slug.'/customers/'.$source->public_id.'/merge', [
                'destination_public_id' => $destination->public_id,
                'reason' => 'Duplicado detectado.',
            ])
            ->assertSessionHas('error');

        $this->assertNull($source->fresh()->merged_into_customer_id);
    }

    public function test_customer_portal_only_exposes_profiles_of_the_authenticated_user(): void
    {
        [$tenant] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $this->createMember($other);

        $account = User::factory()->create();
        Customer::factory()->create(['tenant_id' => $tenant->id, 'user_id' => $account->id]);
        $foreign = Customer::factory()->create(['tenant_id' => $other->id]);

        $this->actingAs($account, 'customer')
            ->get('/mi-cuenta')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Dashboard')
                ->has('profiles', 1)
            );

        $this->actingAs($account, 'customer')
            ->get('/mi-cuenta/tiendas/'.$other->slug)
            ->assertNotFound();

        $this->assertNotSame($account->id, $foreign->user_id);
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $owner = $this->createMember($tenant);

        return [$tenant, $owner];
    }
}
