<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LoyaltyProgramMetricsTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    public function test_list_and_detail_report_real_counts_without_touching_other_tenants(): void
    {
        [$tenant, $owner] = $this->ownerContext();
        $other = $this->createTenant('Otro tenant', 'otro-'.uniqid());

        $this->actingAsTenant($owner, $tenant);
        $this->useTenant($tenant);

        $program = $this->createProgram($tenant, 'Programa Alpha', 'ALPHA');
        $this->createProgram($tenant, 'Programa Beta', 'BETA');

        $accountOne = $this->createAccount($tenant, $this->createCard($tenant), $program);
        $accountTwo = $this->createAccount($tenant, $this->createCard($tenant), $program);

        $this->createLedgerEntry($tenant, $accountOne, 'alpha-entry-one');
        $this->createLedgerEntry($tenant, $accountOne, 'alpha-entry-two');
        $this->createLedgerEntry($tenant, $accountTwo, 'alpha-entry-three');

        $this->useTenant($other);
        $foreignProgram = $this->createProgram($other, 'Programa Ajeno', 'AJENO');
        $foreignAccount = $this->createAccount($other, $this->createCard($other), $foreignProgram);
        $this->createLedgerEntry($other, $foreignAccount, 'foreign-entry');

        $this->useTenant($tenant);
        $this->actingAsTenant($owner, $tenant);

        $before = [
            'programs' => LoyaltyProgram::query()->count(),
            'accounts' => LoyaltyAccount::query()->count(),
            'cards' => LoyaltyCard::query()->count(),
            'ledger' => LoyaltyLedgerEntry::query()->count(),
            'program' => $program->fresh()?->toArray(),
        ];

        $this->get($this->tenantPath($tenant, 'loyalty-programs'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyPrograms/Index')
                ->where('programs.total', 2)
                ->where('summary.total', 2)
                ->where('summary.with_accounts', 1)
                ->where('programs.data.0.accounts_count', 2)
                ->where('programs.data.0.cards_count', 2)
                ->where('programs.data.1.accounts_count', 0)
                ->where('programs.data.1.cards_count', 0));

        $this->get($this->tenantPath($tenant, 'loyalty-programs/'.$program->public_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/LoyaltyPrograms/Show')
                ->where('program.public_id', $program->public_id)
                ->where('program.accounts_count', 2)
                ->where('program.cards_count', 2)
                ->where('program.ledger_entries_count', 3));

        $this->get($this->tenantPath($tenant, 'loyalty-programs/'.$foreignProgram->public_id))
            ->assertNotFound();

        $this->assertSame($before, [
            'programs' => LoyaltyProgram::query()->count(),
            'accounts' => LoyaltyAccount::query()->count(),
            'cards' => LoyaltyCard::query()->count(),
            'ledger' => LoyaltyLedgerEntry::query()->count(),
            'program' => $program->fresh()?->toArray(),
        ]);
    }

    /** @return array{0: mixed, 1: mixed} */
    private function ownerContext(): array
    {
        $tenant = $this->createTenant('Acme', 'acme-'.uniqid());
        $owner = $this->createMember($tenant, 'owner');

        return [$tenant, $owner];
    }

    private function useTenant(Tenant $tenant): void
    {
        app(TenantContext::class)->setTenant($tenant);
    }

    private function createProgram(Tenant $tenant, string $name, string $code): LoyaltyProgram
    {
        return LoyaltyProgram::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'code' => $code,
            'description' => null,
            'is_active' => true,
        ]);
    }

    private function createCard(Tenant $tenant): LoyaltyCard
    {
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        return LoyaltyCard::query()->forceCreate([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'token_hash' => hash('sha256', Str::random(32)),
            'token_hint' => substr(Str::random(8), 0, 8),
            'issued_at' => now(),
        ]);
    }

    private function createAccount(Tenant $tenant, LoyaltyCard $card, LoyaltyProgram $program): LoyaltyAccount
    {
        return LoyaltyAccount::query()->create([
            'tenant_id' => $tenant->id,
            'card_id' => $card->id,
            'program_id' => $program->id,
        ]);
    }

    private function createLedgerEntry(Tenant $tenant, LoyaltyAccount $account, string $key): LoyaltyLedgerEntry
    {
        return LoyaltyLedgerEntry::query()->create([
            'tenant_id' => $tenant->id,
            'account_id' => $account->id,
            'idempotency_key' => $key.'-'.Str::random(6),
            'delta_points' => 10,
            'delta_visits' => 1,
            'source_type' => 'manual_test',
            'source_id' => null,
            'reason' => 'Prueba de métricas de lealtad',
            'metadata' => ['test' => true],
        ]);
    }
}
