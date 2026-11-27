<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_customer_contact_data_is_normalized_without_enforcing_uniqueness(): void
    {
        [$tenant, $user] = $this->ownerContext();

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/customers', [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ANA@Example.COM',
            'phone' => '55 1234 5678',
            'is_active' => true,
        ])->assertRedirect('/app/'.$tenant->slug.'/customers');

        $customer = Customer::query()->firstOrFail();

        $this->assertSame('ANA@Example.COM', $customer->email);
        $this->assertSame('ana@example.com', $customer->email_normalized);
        $this->assertSame('+525512345678', $customer->phone_e164);
    }

    public function test_duplicate_email_and_phone_are_allowed_between_customers(): void
    {
        [$tenant, $user] = $this->ownerContext();

        foreach (['Ana', 'Rosa'] as $firstName) {
            $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/customers', [
                'first_name' => $firstName,
                'last_name' => 'Pérez',
                'email' => 'compartido@example.com',
                'phone' => '55 1234 5678',
            ])->assertRedirect('/app/'.$tenant->slug.'/customers');
        }

        $this->assertSame(2, Customer::query()->count());
    }

    public function test_a_user_can_only_be_linked_to_one_customer_per_tenant(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $linkedUser = User::factory()->create();

        $url = '/app/'.$tenant->slug.'/customers';

        $this->actingAsTenant($user, $tenant)->post($url, [
            'first_name' => 'Cliente',
            'last_name' => 'Uno',
            'user_id' => $linkedUser->id,
        ])->assertRedirect($url);

        $response = $this->actingAsTenant($user, $tenant)->post($url, [
            'first_name' => 'Cliente',
            'last_name' => 'Dos',
            'user_id' => $linkedUser->id,
        ]);

        $response->assertSessionHasErrors('user_id');
        $this->assertSame(1, Customer::query()->count());
    }

    public function test_index_searches_by_name_email_and_phone(): void
    {
        [$tenant, $user] = $this->ownerContext();

        Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Buscado',
            'last_name' => 'Cliente',
            'email' => 'buscado@example.com',
            'email_normalized' => 'buscado@example.com',
        ]);
        Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Otro',
            'last_name' => 'Cliente',
        ]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/customers?q=Buscado')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Customers/Index')
                ->has('customers.data', 1)
                ->where('customers.data.0.first_name', 'Buscado')
            );
    }

    public function test_cross_tenant_customers_cannot_be_edited_or_deleted(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $foreign = Customer::factory()->create(['tenant_id' => $other->id]);

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/customers/'.$foreign->public_id.'/edit')
            ->assertNotFound();

        $this->actingAsTenant($user, $tenant)
            ->delete('/app/'.$tenant->slug.'/customers/'.$foreign->public_id)
            ->assertNotFound();
    }

    public function test_a_global_user_can_have_one_profile_in_each_tenant(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');
        $otherOwner = $this->createMember($other);
        $linkedUser = User::factory()->create();

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/customers', [
            'first_name' => 'Mismo',
            'last_name' => 'Usuario',
            'user_id' => $linkedUser->id,
        ])->assertRedirect('/app/'.$tenant->slug.'/customers');

        $this->actingAsTenant($otherOwner, $other)->post('/app/'.$other->slug.'/customers', [
            'first_name' => 'Mismo',
            'last_name' => 'Usuario',
            'user_id' => $linkedUser->id,
        ])->assertRedirect('/app/'.$other->slug.'/customers');

        $this->assertSame(2, Customer::query()->withoutGlobalScope('tenant')->where('user_id', $linkedUser->id)->count());
    }

    public function test_a_global_user_without_membership_can_be_linked(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $linkedUser = User::factory()->create();

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/customers', [
            'first_name' => 'Cliente',
            'last_name' => 'Global',
            'user_id' => $linkedUser->id,
        ])->assertRedirect('/app/'.$tenant->slug.'/customers');

        $this->assertDatabaseHas('customers', [
            'tenant_id' => $tenant->id,
            'user_id' => $linkedUser->id,
        ]);
    }

    public function test_partial_update_preserves_the_linked_user(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $linkedUser = $this->createMember($tenant, 'staff');
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $linkedUser->id,
            'first_name' => 'Vinculado',
        ]);
        $customer->refresh();

        $this->actingAsTenant($user, $tenant)->put(
            '/app/'.$tenant->slug.'/customers/'.$customer->public_id,
            [
                'first_name' => 'Vinculado',
                'last_name' => 'Actualizado',
            ],
        )->assertRedirect('/app/'.$tenant->slug.'/customers');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'user_id' => $linkedUser->id,
            'last_name' => 'Actualizado',
        ]);
    }

    public function test_duplicate_candidates_are_reported_without_blocking_the_save(): void
    {
        [$tenant, $user] = $this->ownerContext();

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/customers', [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'dup@example.com',
            'phone' => '55 1234 5678',
        ])->assertRedirect();

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/customers', [
            'first_name' => 'Rosa',
            'last_name' => 'Pérez',
            'email' => 'DUP@example.com',
            'phone' => '5512345678',
        ])->assertSessionHas([
            'duplicate_candidates.0.full_name' => 'Ana Pérez',
            'duplicate_candidates.0.signals.0' => 'correo electrónico',
            'duplicate_candidates.0.signals.1' => 'teléfono',
        ]);

        $this->assertSame(2, Customer::query()->count());

        $this->actingAsTenant($user, $tenant)
            ->get('/app/'.$tenant->slug.'/customers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.duplicateCandidates.0.full_name', 'Ana Pérez')
            );
    }

    public function test_duplicate_detection_does_not_cross_tenants(): void
    {
        [$tenant, $user] = $this->ownerContext();
        $other = $this->createTenant('Otro Tenant', 'otro-tenant');

        Customer::factory()->create([
            'tenant_id' => $other->id,
            'first_name' => 'Ajena',
            'last_name' => 'Pérez',
            'email' => 'compartido@example.com',
            'email_normalized' => 'compartido@example.com',
            'phone_e164' => '+525512345678',
        ]);

        $this->actingAsTenant($user, $tenant)->post('/app/'.$tenant->slug.'/customers', [
            'first_name' => 'Local',
            'last_name' => 'Pérez',
            'email' => 'compartido@example.com',
            'phone' => '55 1234 5678',
        ])->assertSessionMissing('duplicate_candidates');
    }

    /** @return array{0: Tenant, 1: User} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme');
        $user = $this->createMember($tenant);

        return [$tenant, $user];
    }
}
