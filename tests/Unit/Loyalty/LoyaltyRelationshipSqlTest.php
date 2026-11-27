<?php

namespace Tests\Unit\Loyalty;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;

final class LoyaltyRelationshipSqlTest extends TestCase
{
    private ?Container $previousContainer = null;

    private ?TenantContext $context = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $container = new Container;
        Container::setInstance($container);

        $this->context = new TenantContext;
        $container->instance(TenantContext::class, $this->context);

        $capsule = new Capsule($container);
        $capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $tenant = new Tenant;
        $tenant->id = 1;
        $this->context->setTenant($tenant);
    }

    protected function tearDown(): void
    {
        $this->context?->clear();
        Model::unsetConnectionResolver();

        if ($this->previousContainer !== null) {
            Container::setInstance($this->previousContainer);
        }

        parent::tearDown();
    }

    public function test_program_metric_relations_only_reference_existing_columns(): void
    {
        $program = new LoyaltyProgram;
        $program->id = 1;

        $queries = [
            $program->accounts()->getQuery()->toSql(),
            $program->cards()->getQuery()->toSql(),
            $program->ledgerEntries()->getQuery()->toSql(),
            LoyaltyProgram::query()->whereHas('accounts')->toSql(),
        ];

        foreach ($queries as $sql) {
            $this->assertStringNotContainsString('loyalty_program_id', $sql);
            $this->assertStringNotContainsString('loyalty_card_id', $sql);
            $this->assertStringNotContainsString('loyalty_account_id', $sql);
        }
    }

    public function test_program_account_relation_uses_program_id_and_tenant_scope(): void
    {
        $program = new LoyaltyProgram;
        $program->id = 1;

        $sql = $program->accounts()->getQuery()->toSql();

        $this->assertStringContainsString('program_id', $sql);
        $this->assertStringContainsString('tenant_id', $sql);
        $this->assertStringNotContainsString('loyalty_program_id', $sql);
        $this->assertStringContainsString('tenant_id', LoyaltyProgram::query()->whereHas('accounts')->toSql());
    }

    public function test_card_account_relation_uses_card_id_and_tenant_scope(): void
    {
        $card = new LoyaltyCard;
        $card->id = 1;

        $sql = $card->accounts()->getQuery()->toSql();

        $this->assertStringContainsString('card_id', $sql);
        $this->assertStringContainsString('tenant_id', $sql);
        $this->assertStringNotContainsString('loyalty_card_id', $sql);
    }

    public function test_program_card_and_ledger_relations_keep_tenant_scope(): void
    {
        $program = new LoyaltyProgram;
        $program->id = 1;

        $cards = $program->cards()->getQuery()->toSql();
        $ledger = $program->ledgerEntries()->getQuery()->toSql();

        $this->assertStringContainsString('program_id', $cards);
        $this->assertStringContainsString('card_id', $cards);
        $this->assertStringContainsString('tenant_id', $cards);
        $this->assertStringContainsString('program_id', $ledger);
        $this->assertStringContainsString('account_id', $ledger);
        $this->assertStringContainsString('tenant_id', $ledger);
    }

    public function test_account_relations_use_declared_foreign_keys(): void
    {
        $account = new LoyaltyAccount;
        $account->id = 1;
        $account->card_id = 2;
        $account->program_id = 3;

        $ledger = new LoyaltyLedgerEntry;
        $ledger->id = 1;
        $ledger->account_id = $account->id;

        $cardSql = $account->card()->getQuery()->toSql();
        $programSql = $account->program()->getQuery()->toSql();
        $ledgerSql = $account->ledgerEntries()->getQuery()->toSql();
        $relatedAccountSql = $ledger->account()->getQuery()->toSql();

        $this->assertStringContainsString('loyalty_cards', $cardSql);
        $this->assertStringContainsString('id', $cardSql);
        $this->assertStringContainsString('loyalty_programs', $programSql);
        $this->assertStringContainsString('id', $programSql);
        $this->assertStringContainsString('account_id', $ledgerSql);
        $this->assertStringContainsString('loyalty_accounts', $relatedAccountSql);
        $this->assertStringContainsString('id', $relatedAccountSql);
        $this->assertStringNotContainsString('loyalty_account_id', $relatedAccountSql);
    }
}
