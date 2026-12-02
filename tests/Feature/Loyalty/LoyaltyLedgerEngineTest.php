<?php

namespace Tests\Feature\Loyalty;

use App\Models\Customer;
use App\Models\LoyaltyAccount;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Services\Loyalty\LoyaltyEligibilityException;
use App\Services\Loyalty\LoyaltyIdempotencyConflictException;
use App\Services\Loyalty\LoyaltyIntegrityException;
use App\Services\Loyalty\LoyaltyLedgerEngine;
use App\Support\Loyalty\LoyaltyCalculation;
use App\Support\Loyalty\LoyaltyEligibility;
use App\Support\Loyalty\LoyaltyOperation;
use App\Support\Loyalty\LoyaltyReversal;
use App\Support\Loyalty\PointsCalculator;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

final class LoyaltyLedgerEngineTest extends TestCase
{
    use CreatesTenants, DatabaseTransactions;

    private Tenant $tenant;

    private Tenant $otherTenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('Ledger Tenant A', 'ledger-a-'.Str::lower(Str::random(8)));
        $this->otherTenant = $this->createTenant('Ledger Tenant B', 'ledger-b-'.Str::lower(Str::random(8)));

        Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        Customer::factory()->create(['tenant_id' => $this->otherTenant->id]);

        $this->useTenant($this->tenant);
    }

    protected function tearDown(): void
    {
        app(TenantContext::class)->clear();

        parent::tearDown();
    }

    public function test_earn_requires_completed_service_and_settled_sale(): void
    {
        $account = $this->makeAccount($this->tenant);

        $pending = $this->engine()->evaluate(
            $this->operation(['serviceCompleted' => false, 'saleSettled' => true]),
            $account->program,
        );

        $this->assertSame(LoyaltyEligibility::PENDING, $pending->status);

        try {
            $this->engine()->earn($account, $this->operation(['serviceCompleted' => false]));
            $this->fail('El devengo debió bloquearse.');
        } catch (LoyaltyEligibilityException) {
        }

        $this->assertSame(0, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());

        $entry = $this->engine()->earn($account, $this->operation());

        $this->assertSame(200, (int) $entry->delta_points);
        $this->assertSame(1, (int) $entry->delta_visits);
        $this->assertSame(1, LoyaltyPointLot::query()->where('account_id', $account->id)->count());
    }

    public function test_advance_without_settled_sale_creates_no_points(): void
    {
        $account = $this->makeAccount($this->tenant);
        $operation = $this->operation(['saleSettled' => false, 'grossServiceMinor' => 10000]);

        $this->assertSame(LoyaltyEligibility::PENDING, $this->engine()->evaluate($operation, $account->program)->status);

        try {
            $this->engine()->earn($account, $operation);
            $this->fail('El anticipo no debió devengar puntos.');
        } catch (LoyaltyEligibilityException) {
        }

        $this->assertSame(0, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_partial_payment_creates_no_points(): void
    {
        $account = $this->makeAccount($this->tenant);
        $operation = $this->operation(['saleSettled' => false, 'grossServiceMinor' => 20000, 'refundMinor' => 8000]);

        $this->expectException(LoyaltyEligibilityException::class);

        $this->engine()->earn($account, $operation);
    }

    public function test_discount_reduces_the_eligible_base(): void
    {
        $account = $this->makeAccount($this->tenant);

        $entry = $this->engine()->earn($account, $this->operation([
            'grossServiceMinor' => 20000,
            'discountMinor' => 5000,
        ]));

        $this->assertSame(150, (int) $entry->delta_points);
        $this->assertSame(15000, $entry->metadata['base_minor']);
    }

    public function test_taxes_and_tips_are_excluded(): void
    {
        $account = $this->makeAccount($this->tenant);

        $entry = $this->engine()->earn($account, $this->operation([
            'grossServiceMinor' => 25000,
            'taxMinor' => 3000,
            'tipMinor' => 2000,
        ]));

        $this->assertSame(20000, $entry->metadata['base_minor']);
        $this->assertSame(200, (int) $entry->delta_points);
    }

    public function test_partial_refund_reverses_points_and_consumes_fifo(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());
        $lot = $this->lotFor($earn);

        $reversal = $this->engine()->reverse($account, $this->reversal([
            'originalPublicId' => $earn->public_id,
            'sourcePublicId' => $earn->metadata['source_public_id'],
            'refundMinor' => 5000,
            'total' => false,
        ]));

        $this->assertSame(-50, (int) $reversal->delta_points);
        $this->assertSame(0, (int) $reversal->delta_visits);
        $this->assertSame('refund.reverse', $reversal->metadata['movement_type']);
        $this->assertSame(150, (int) $lot->fresh()->remaining_points);
        $this->assertSame(LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED, $lot->fresh()->status);
    }

    public function test_cancellation_reverses_total_points_and_visit(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());

        $reversal = $this->engine()->reverse($account, $this->reversal([
            'originalPublicId' => $earn->public_id,
            'sourcePublicId' => $earn->metadata['source_public_id'],
            'sourceType' => LoyaltyOperation::SOURCE_CANCELLATION,
            'total' => true,
        ]));

        $this->assertSame(-200, (int) $reversal->delta_points);
        $this->assertSame(-1, (int) $reversal->delta_visits);
        $this->assertSame('cancellation.reverse', $reversal->metadata['movement_type']);
        $this->assertSame(0, (int) $this->lotFor($earn)->fresh()->remaining_points);
        $this->assertSame(LoyaltyPointLot::STATUS_REVERSED, $this->lotFor($earn)->fresh()->status);
    }

    public function test_multiple_services_in_one_sale_produce_one_entry_and_one_visit(): void
    {
        $account = $this->makeAccount($this->tenant);

        $entry = $this->engine()->earn($account, $this->operation(['grossServiceMinor' => 50000]));

        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
        $this->assertSame(1, (int) $entry->delta_visits);
        $this->assertSame(500, (int) $entry->delta_points);
    }

    public function test_repeated_event_is_idempotent(): void
    {
        $account = $this->makeAccount($this->tenant);
        $operation = $this->operation();

        $first = $this->engine()->earn($account, $operation);
        $second = $this->engine()->earn($account, $operation);

        $this->assertSame($first->public_id, $second->public_id);
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
        $this->assertSame(1, LoyaltyPointLot::query()->where('account_id', $account->id)->count());
    }

    public function test_duplicate_key_collision_is_protected_by_unique_index_and_lock(): void
    {
        $account = $this->makeAccount($this->tenant);
        $indexes = Schema::getIndexes('loyalty_ledger_entries');

        $this->assertContains('loyalty_ledger_tenant_idempotency_unique', array_column($indexes, 'name'));

        $operation = $this->operation();
        $first = $this->engine()->earn($account, $operation);
        $second = $this->engine()->earn($account, $operation);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_rule_snapshot_is_frozen_per_operation(): void
    {
        $account = $this->makeAccount($this->tenant);
        $first = $this->engine()->earn($account, $this->operation());

        $account->program->update([
            'points_rate_num' => 20,
            'points_rule_version' => 'v2',
        ]);

        $second = $this->engine()->earn($account, $this->operation([
            'rateNum' => 20,
            'ruleVersion' => 'v2',
        ]));

        $this->assertSame('v1', $first->metadata['rule_snapshot']['rule_version']);
        $this->assertSame(10, $first->metadata['rule_snapshot']['rate_num']);
        $this->assertSame('v2', $second->metadata['rule_snapshot']['rule_version']);
        $this->assertSame(20, $second->metadata['rule_snapshot']['rate_num']);
    }

    public function test_fifo_order_uses_earliest_expiry_first(): void
    {
        $account = $this->makeAccount($this->tenant);

        $account->program->update(['points_expiry_months' => 12]);
        $later = $this->engine()->earn($account, $this->operation([
            'expiryMonths' => 12,
            'businessDate' => '2026-01-01',
        ]));

        $account->program->update(['points_expiry_months' => 1]);
        $sooner = $this->engine()->earn($account, $this->operation([
            'expiryMonths' => 1,
            'businessDate' => '2026-01-01',
        ]));

        $ordered = $this->engine()->fifoLots($account);

        $this->assertSame($this->lotFor($sooner)->id, $ordered->first()->id);
        $this->assertSame($this->lotFor($later)->id, $ordered->last()->id);
    }

    public function test_twelve_calendar_months_uses_tenant_timezone_end_of_day(): void
    {
        $account = $this->makeAccount($this->tenant);

        $entry = $this->engine()->earn($account, $this->operation([
            'businessDate' => '2026-01-31',
            'expiryMonths' => 12,
        ]));

        $expires = CarbonImmutable::parse((string) $this->lotFor($entry)->expires_at, 'UTC')
            ->timezone('America/Mexico_City');

        $this->assertSame('2027-01-31', $expires->toDateString());
        $this->assertSame('23:59:59', $expires->format('H:i:s'));
    }

    public function test_zero_expiry_never_expires(): void
    {
        $account = $this->makeAccount($this->tenant);
        $account->program->update(['points_expiry_months' => 0]);
        $entry = $this->engine()->earn($account, $this->operation(['expiryMonths' => 0]));
        $lot = $this->lotFor($entry);

        $this->assertNull($lot->expires_at);
        $this->assertNull($this->engine()->expire($lot, '2030-01-01'));
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_configuration_change_does_not_recalculate_history(): void
    {
        $account = $this->makeAccount($this->tenant);
        $entry = $this->engine()->earn($account, $this->operation());

        $account->program->update([
            'points_rate_num' => 50,
            'points_rate_den' => 100,
            'points_expiry_months' => 1,
            'points_rule_version' => 'v9',
        ]);

        $this->assertSame(200, (int) $entry->fresh()->delta_points);
        $this->assertSame(12, $entry->fresh()->metadata['rule_snapshot']['expiry_months']);
        $this->assertSame(200, (int) $this->lotFor($entry)->original_points);
    }

    public function test_deactivated_program_blocks_new_earn_without_changing_history(): void
    {
        $account = $this->makeAccount($this->tenant);
        $entry = $this->engine()->earn($account, $this->operation());

        $account->program->update(['is_active' => false]);

        try {
            $this->engine()->earn($account, $this->operation());
            $this->fail('Programa desactivado no debió devengar.');
        } catch (LoyaltyEligibilityException) {
        }

        $this->assertSame(200, (int) $entry->fresh()->delta_points);
        $this->assertSame(LoyaltyPointLot::STATUS_AVAILABLE, $this->lotFor($entry)->fresh()->status);
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_operations_from_another_tenant_are_rejected(): void
    {
        $account = $this->makeAccount($this->tenant);
        $this->useTenant($this->otherTenant);

        try {
            $this->engine()->earn($account, $this->operation(['tenantId' => (int) $this->tenant->id]));
            $this->fail('Operación entre tenants debió rechazarse.');
        } catch (LoyaltyIntegrityException) {
        }

        $this->assertSame(0, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_ledger_entries_are_append_only(): void
    {
        $account = $this->makeAccount($this->tenant);
        $entry = $this->engine()->earn($account, $this->operation());

        $this->assertFalse($entry->update(['delta_points' => 999]));
        $this->assertFalse($entry->delete());
        $this->assertSame(200, (int) $entry->fresh()->delta_points);
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_total_refund_creates_compensatory_entry_and_preserves_original(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());

        $reversal = $this->engine()->reverse($account, $this->reversal([
            'originalPublicId' => $earn->public_id,
            'sourcePublicId' => $earn->metadata['source_public_id'],
            'total' => true,
        ]));

        $this->assertSame(200, (int) $earn->fresh()->delta_points);
        $this->assertSame(-200, (int) $reversal->delta_points);
        $this->assertSame($earn->public_id, $reversal->metadata['original_public_id']);
        $this->assertSame(0, (int) $this->lotFor($earn)->fresh()->remaining_points);
    }

    public function test_expiration_sends_no_automatic_notifications(): void
    {
        Mail::fake();
        Notification::fake();

        $account = $this->makeAccount($this->tenant);
        $entry = $this->engine()->earn($account, $this->operation([
            'businessDate' => '2026-01-01',
            'expiryMonths' => 12,
        ]));
        $lot = $this->lotFor($entry);

        $expiration = $this->engine()->expire($lot, '2027-01-02');

        $this->assertNotNull($expiration);
        $this->assertSame(-200, (int) $expiration->delta_points);
        $this->assertSame(LoyaltyPointLot::STATUS_EXPIRED, $lot->fresh()->status);
        Notification::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_same_key_with_different_payload_conflicts(): void
    {
        $account = $this->makeAccount($this->tenant);
        $operation = $this->operation();
        $first = $this->engine()->earn($account, $operation);

        $conflict = $this->operation([
            'idempotencyKey' => $operation->idempotencyKey,
            'sourcePublicId' => $operation->sourcePublicId,
            'grossServiceMinor' => 30000,
        ]);

        try {
            $this->engine()->earn($account, $conflict);
            $this->fail('La clave con payload distinto debió rechazarse.');
        } catch (LoyaltyIdempotencyConflictException) {
        }

        $this->assertSame($first->public_id, $this->engine()->earn($account, $operation)->public_id);
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_replay_keeps_original_result_after_configuration_change(): void
    {
        $account = $this->makeAccount($this->tenant);
        $operation = $this->operation();
        $first = $this->engine()->earn($account, $operation);

        $account->program->update([
            'points_rate_num' => 20,
            'points_rule_version' => 'v2',
        ]);

        $replay = $this->engine()->earn($account, $operation);

        $this->assertSame($first->public_id, $replay->public_id);
        $this->assertSame('v1', $replay->metadata['rule_snapshot']['rule_version']);
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_operation_cannot_inject_conflicting_program_configuration(): void
    {
        $account = $this->makeAccount($this->tenant);

        try {
            $this->engine()->earn($account, $this->operation(['rateNum' => 99]));
            $this->fail('La operación debió rechazar la tasa contradictoria.');
        } catch (LoyaltyIntegrityException) {
        }

        $this->assertSame(0, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_partial_reversal_does_not_touch_lots_from_other_earnings(): void
    {
        $account = $this->makeAccount($this->tenant);
        $first = $this->engine()->earn($account, $this->operation());
        $second = $this->engine()->earn($account, $this->operation());

        $this->engine()->reverse($account, $this->reversal([
            'originalPublicId' => $first->public_id,
            'sourcePublicId' => $first->metadata['source_public_id'],
            'refundMinor' => 5000,
            'total' => false,
        ]));

        $this->assertSame(150, (int) $this->lotFor($first)->fresh()->remaining_points);
        $this->assertSame(200, (int) $this->lotFor($second)->fresh()->remaining_points);
        $this->assertSame(LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED, $this->lotFor($first)->fresh()->status);
        $this->assertSame(LoyaltyPointLot::STATUS_AVAILABLE, $this->lotFor($second)->fresh()->status);
    }

    public function test_reversal_cannot_exceed_points_pending_from_original_earning(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());

        $this->engine()->reverse($account, $this->reversal([
            'originalPublicId' => $earn->public_id,
            'sourcePublicId' => $earn->metadata['source_public_id'],
            'refundMinor' => 5000,
            'total' => false,
        ]));

        try {
            $this->engine()->reverse($account, $this->reversal([
                'originalPublicId' => $earn->public_id,
                'sourcePublicId' => $earn->metadata['source_public_id'],
                'total' => true,
            ]));
            $this->fail('El segundo reverso debió superar el saldo pendiente del devengo.');
        } catch (LoyaltyIntegrityException) {
        }

        $this->assertSame(150, (int) $this->lotFor($earn)->fresh()->remaining_points);
        $this->assertSame(2, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
    }

    public function test_reversal_rejects_source_reference_that_does_not_match_original(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());

        $this->expectException(LoyaltyIntegrityException::class);

        $this->engine()->reverse($account, $this->reversal([
            'originalPublicId' => $earn->public_id,
            'sourcePublicId' => 'refund-otra-referencia',
            'total' => true,
        ]));
    }

    public function test_expiration_rejects_invalid_business_date(): void
    {
        $account = $this->makeAccount($this->tenant);
        $entry = $this->engine()->earn($account, $this->operation([
            'businessDate' => '2026-01-01',
            'expiryMonths' => 12,
        ]));

        $this->expectException(InvalidArgumentException::class);

        $this->engine()->expire($this->lotFor($entry), '2027-1-2');
    }

    public function test_ledger_and_lots_are_reconciled_after_mutations(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());

        $this->engine()->reverse($account, $this->reversal([
            'originalPublicId' => $earn->public_id,
            'sourcePublicId' => $earn->metadata['source_public_id'],
            'refundMinor' => 5000,
            'total' => false,
        ]));

        $reconciliation = $this->engine()->reconcile($account);

        $this->assertTrue($reconciliation->consistent);
        $this->assertSame(150, $reconciliation->ledgerAvailablePoints);
        $this->assertSame(150, $reconciliation->lotAvailablePoints);
        $this->assertSame(50, $reconciliation->debitedPoints);
        $this->assertSame(50, $reconciliation->lotReducedPoints);
    }

    public function test_full_partial_reversal_replay_after_lot_is_exhausted(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());
        $reversal = $this->reversal([
            'originalPublicId' => $earn->public_id,
            'sourcePublicId' => $earn->metadata['source_public_id'],
            'refundMinor' => 20000,
            'total' => false,
        ]);

        $first = $this->engine()->reverse($account, $reversal);
        $replay = $this->engine()->reverse($account, $reversal);

        $this->assertSame($first->public_id, $replay->public_id);
        $this->assertSame(2, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
        $this->assertSame(0, (int) $this->lotFor($earn)->fresh()->remaining_points);
    }

    public function test_reversal_cannot_cross_tenant_boundary(): void
    {
        $account = $this->makeAccount($this->tenant);
        $earn = $this->engine()->earn($account, $this->operation());

        $this->useTenant($this->otherTenant);

        $caught = null;

        try {
            $this->engine()->reverse($account, $this->reversal([
                'tenantId' => (int) $this->tenant->id,
                'originalPublicId' => $earn->public_id,
                'sourcePublicId' => $earn->metadata['source_public_id'],
                'total' => true,
            ]));
            $this->fail('El reverso entre tenants debió rechazarse.');
        } catch (LoyaltyIntegrityException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(LoyaltyIntegrityException::class, $caught);
        $this->useTenant($this->tenant);
        $this->assertSame(1, LoyaltyLedgerEntry::query()->where('account_id', $account->id)->count());
        $this->assertSame(200, (int) $earn->fresh()->delta_points);
        $this->assertSame(1, LoyaltyPointLot::query()
            ->where('account_id', $account->id)
            ->where('ledger_entry_id', $earn->id)
            ->count());
    }

    private function engine(): LoyaltyLedgerEngine
    {
        return new LoyaltyLedgerEngine(new class implements PointsCalculator
        {
            public function calculate(LoyaltyOperation $operation, int $eligibleMinor): LoyaltyCalculation
            {
                return new LoyaltyCalculation(intdiv($eligibleMinor, 100), 1);
            }
        });
    }

    private function useTenant(Tenant $tenant): void
    {
        app(TenantContext::class)->setTenant($tenant);
    }

    private function makeAccount(Tenant $tenant): LoyaltyAccount
    {
        $this->useTenant($tenant);

        $customer = Customer::query()
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $program = LoyaltyProgram::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Programa prueba',
            'code' => 'pts-'.Str::lower(Str::random(10)),
            'description' => null,
            'is_active' => true,
            'points_expiry_months' => 12,
            'points_rule_version' => 'v1',
            'points_rate_num' => 10,
            'points_rate_den' => 100,
        ]);

        $token = 'test-card-'.Str::ulid();
        $card = LoyaltyCard::query()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'token_hash' => hash('sha256', $token),
            'token_hint' => substr($token, -4),
            'issued_at' => now(),
        ]);

        return LoyaltyAccount::query()->create([
            'tenant_id' => $tenant->id,
            'card_id' => $card->id,
            'program_id' => $program->id,
        ]);
    }

    private function operation(array $overrides = []): LoyaltyOperation
    {
        $sourcePublicId = $overrides['sourcePublicId'] ?? 'sale-'.Str::ulid();

        return new LoyaltyOperation(...array_merge([
            'tenantId' => app(TenantContext::class)->tenantId(),
            'sourceType' => LoyaltyOperation::SOURCE_SALE,
            'sourcePublicId' => $sourcePublicId,
            'idempotencyKey' => 'sale:'.$sourcePublicId.':earn',
            'serviceCompleted' => true,
            'saleSettled' => true,
            'grossServiceMinor' => 20000,
            'discountMinor' => 0,
            'refundMinor' => 0,
            'taxMinor' => 0,
            'tipMinor' => 0,
            'ineligibleMinor' => 0,
            'currencyCode' => 'MXN',
            'businessDate' => '2026-01-31',
            'timezone' => 'America/Mexico_City',
            'rateNum' => 10,
            'rateDen' => 100,
            'expiryMonths' => 12,
            'ruleVersion' => 'v1',
        ], $overrides));
    }

    private function reversal(array $overrides = []): LoyaltyReversal
    {
        return new LoyaltyReversal(...array_merge([
            'tenantId' => app(TenantContext::class)->tenantId(),
            'originalPublicId' => 'missing',
            'idempotencyKey' => 'refund:'.Str::ulid().':reverse',
            'sourceType' => LoyaltyOperation::SOURCE_REFUND,
            'sourcePublicId' => 'refund-'.Str::ulid(),
            'refundMinor' => 0,
            'businessDate' => '2026-02-01',
            'timezone' => 'America/Mexico_City',
            'total' => true,
        ], $overrides));
    }

    private function lotFor(LoyaltyLedgerEntry $entry): LoyaltyPointLot
    {
        return LoyaltyPointLot::query()
            ->where('ledger_entry_id', $entry->id)
            ->firstOrFail();
    }
}
