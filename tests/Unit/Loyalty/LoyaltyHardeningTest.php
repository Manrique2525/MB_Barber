<?php

namespace Tests\Unit\Loyalty;

use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Services\Loyalty\LoyaltyIdempotencyConflictException;
use App\Services\Loyalty\LoyaltyIntegrityException;
use App\Services\Loyalty\LoyaltyPointsRoundingPendingException;
use App\Support\Loyalty\D05PendingPointsCalculator;
use App\Support\Loyalty\LoyaltyAdjustment;
use App\Support\Loyalty\LoyaltyBalanceReconciliation;
use App\Support\Loyalty\LoyaltyBusinessDate;
use App\Support\Loyalty\LoyaltyIdempotencyFingerprint;
use App\Support\Loyalty\LoyaltyIntegerGuard;
use App\Support\Loyalty\LoyaltyOperation;
use App\Support\Loyalty\LoyaltyReversal;
use App\Support\Loyalty\LoyaltyRuleSnapshot;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class LoyaltyHardeningTest extends TestCase
{
    public function test_fingerprint_is_stable_and_payload_sensitive(): void
    {
        $payload = ['tenant_id' => 1, 'points' => 100, 'rule_snapshot' => ['rule_version' => 'v1']];
        $same = ['rule_snapshot' => ['rule_version' => 'v1'], 'points' => 100, 'tenant_id' => 1];
        $different = ['tenant_id' => 1, 'points' => 200, 'rule_snapshot' => ['rule_version' => 'v1']];

        $this->assertSame(LoyaltyIdempotencyFingerprint::make($payload), LoyaltyIdempotencyFingerprint::make($same));
        $this->assertNotSame(LoyaltyIdempotencyFingerprint::make($payload), LoyaltyIdempotencyFingerprint::make($different));
    }

    public function test_replay_with_different_payload_raises_conflict(): void
    {
        $this->expectException(LoyaltyIdempotencyConflictException::class);

        LoyaltyIdempotencyFingerprint::assertReplayMatches(
            ['idempotency_fingerprint' => LoyaltyIdempotencyFingerprint::make(['points' => 100])],
            ['points' => 200],
        );
    }

    public function test_replay_without_fingerprint_raises_integrity_error(): void
    {
        $this->expectException(LoyaltyIntegrityException::class);

        LoyaltyIdempotencyFingerprint::assertReplayMatches([], ['points' => 100]);
    }

    public function test_business_date_rejects_non_normalized_and_invalid_dates(): void
    {
        foreach (['2026-1-2', '2026-02-30', '2026-13-01', '2026/01/02'] as $date) {
            try {
                LoyaltyBusinessDate::assertValid($date);
                $this->fail("La fecha {$date} debió rechazarse.");
            } catch (InvalidArgumentException $exception) {
                $this->assertInstanceOf(InvalidArgumentException::class, $exception);
            }
        }

        LoyaltyBusinessDate::assertValid('2026-02-28');
        $this->addToAssertionCount(1);
    }

    public function test_integer_guard_enforces_storage_limits_and_overflow(): void
    {
        LoyaltyIntegerGuard::assertPoints(2147483647, 'Puntos');
        LoyaltyIntegerGuard::assertExpiryMonths(65535);
        $this->assertSame(2000, LoyaltyIntegerGuard::multiplyAndFloor(20000, 10, 100));

        try {
            LoyaltyIntegerGuard::assertPoints(2147483648, 'Puntos');
            $this->fail('El límite de puntos debió rechazarse.');
        } catch (InvalidArgumentException $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        }

        try {
            LoyaltyIntegerGuard::multiplyAndFloor(PHP_INT_MAX, 100, 1);
            $this->fail('El desbordamiento debió rechazarse.');
        } catch (InvalidArgumentException $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        }
    }

    public function test_reversal_requires_coherent_total_and_partial_data(): void
    {
        $base = [
            'tenantId' => 1,
            'originalPublicId' => 'sale-01JTEST',
            'idempotencyKey' => 'refund:01JTEST:reverse',
            'sourceType' => LoyaltyOperation::SOURCE_REFUND,
            'sourcePublicId' => 'refund-01JTEST',
            'refundMinor' => 0,
            'businessDate' => '2026-02-01',
            'timezone' => 'America/Mexico_City',
            'total' => true,
        ];

        $reversal = new LoyaltyReversal(...$base);
        $this->assertTrue($reversal->total);
        $this->assertSame(0, $reversal->refundMinor);

        try {
            new LoyaltyReversal(...array_merge($base, ['total' => false]));
            $this->fail('El reverso parcial sin importe debió rechazarse.');
        } catch (InvalidArgumentException $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        }

        try {
            new LoyaltyReversal(...array_merge($base, ['businessDate' => '2026-2-1']));
            $this->fail('La fecha no normalizada debió rechazarse.');
        } catch (InvalidArgumentException $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        }
    }

    public function test_adjustment_validates_idempotency_key(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new LoyaltyAdjustment(
            1,
            'adjustment: token',
            100,
            'correccion',
            'adjust-01JTEST',
            $this->snapshot(),
        );
    }

    public function test_snapshot_rejects_invalid_business_date_and_expiry_limit(): void
    {
        foreach ([['businessDate' => '2026-2-1'], ['expiryMonths' => 65536]] as $override) {
            try {
                new LoyaltyRuleSnapshot(...array_merge([
                    'ruleVersion' => 'v1',
                    'rateNum' => 10,
                    'rateDen' => 100,
                    'expiryMonths' => 12,
                    'timezone' => 'America/Mexico_City',
                    'businessDate' => '2026-02-01',
                    'roundingPolicy' => 'floor',
                    'currencyCode' => 'MXN',
                ], $override));
                $this->fail('El snapshot inválido debió rechazarse.');
            } catch (InvalidArgumentException $exception) {
                $this->assertInstanceOf(InvalidArgumentException::class, $exception);
            }
        }

        $this->assertSame('v1', $this->snapshot()->ruleVersion);
    }

    public function test_reconciliation_detects_ledger_and_lot_divergence(): void
    {
        $entry = new LoyaltyLedgerEntry(['delta_points' => 100, 'metadata' => $this->entryMetadata()]);
        $lot = new LoyaltyPointLot([
            'original_points' => 100,
            'remaining_points' => 100,
            'status' => LoyaltyPointLot::STATUS_AVAILABLE,
            'metadata' => $this->lotMetadata(),
        ]);

        $this->assertTrue(LoyaltyBalanceReconciliation::calculate([$entry], [$lot])->consistent);

        $debit = new LoyaltyLedgerEntry([
            'delta_points' => -30,
            'metadata' => $this->entryMetadata('adjustment.debit'),
        ]);

        $this->assertFalse(LoyaltyBalanceReconciliation::calculate([$entry, $debit], [$lot])->consistent);
    }

    public function test_production_calculator_stays_blocked_by_d05(): void
    {
        $this->expectException(LoyaltyPointsRoundingPendingException::class);

        (new D05PendingPointsCalculator)->calculate(
            new LoyaltyOperation(
                1,
                LoyaltyOperation::SOURCE_SALE,
                'sale-01JTEST',
                'sale:01JTEST:earn',
                true,
                true,
                20000,
                0,
                0,
                0,
                0,
                0,
                'MXN',
                '2026-02-01',
                'America/Mexico_City',
                10,
                100,
                12,
                'v1',
            ),
            20000,
        );
    }

    public function test_fingerprint_canonicalizes_nested_arrays_and_preserves_types(): void
    {
        $payload = [
            'tenant_id' => 1,
            'rule_snapshot' => ['rate_num' => 10, 'rate_den' => 100],
            'base_minor' => 0,
            'refund_minor' => null,
            'business_date' => '2026-02-01',
        ];

        $reordered = [
            'business_date' => '2026-02-01',
            'refund_minor' => null,
            'base_minor' => 0,
            'rule_snapshot' => ['rate_den' => 100, 'rate_num' => 10],
            'tenant_id' => 1,
        ];

        $this->assertSame(LoyaltyIdempotencyFingerprint::make($payload), LoyaltyIdempotencyFingerprint::make($reordered));
        $this->assertNotSame(
            LoyaltyIdempotencyFingerprint::make($payload),
            LoyaltyIdempotencyFingerprint::make(array_merge($payload, ['refund_minor' => 0])),
        );
        $this->assertNotSame(
            LoyaltyIdempotencyFingerprint::make($payload),
            LoyaltyIdempotencyFingerprint::make(array_merge($payload, ['base_minor' => '0'])),
        );
    }

    public function test_fingerprint_survives_metadata_json_roundtrip(): void
    {
        $payload = [
            'tenant_id' => 1,
            'source_public_id' => 'sale-01JTEST',
            'base_minor' => 20000,
            'refund_minor' => null,
            'rule_snapshot' => $this->snapshot()->toArray(),
        ];

        $metadata = [
            'idempotency_fingerprint' => LoyaltyIdempotencyFingerprint::make($payload),
            'idempotency_payload' => $payload,
        ];

        $decoded = json_decode((string) json_encode($metadata), true);

        $this->assertIsArray($decoded);
        LoyaltyIdempotencyFingerprint::assertReplayMatches($decoded, $payload);
    }

    public function test_business_date_handles_leap_year_and_invalid_timezone(): void
    {
        LoyaltyBusinessDate::assertValid('2028-02-29');
        $this->addToAssertionCount(1);

        try {
            LoyaltyBusinessDate::assertValid('2027-02-29');
            $this->fail('El 29 de febrero no bisiesto debió rechazarse.');
        } catch (InvalidArgumentException $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        }

        try {
            new LoyaltyOperation(
                1,
                LoyaltyOperation::SOURCE_SALE,
                'sale-01JTEST',
                'sale:01JTEST:earn',
                true,
                true,
                20000,
                0,
                0,
                0,
                0,
                0,
                'MXN',
                '2026-02-01',
                'Zona/Inexistente',
                10,
                100,
                12,
                'v1',
            );
            $this->fail('La zona horaria inválida debió rechazarse.');
        } catch (InvalidArgumentException $exception) {
            $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        }
    }

    public function test_integer_guard_distinguishes_zero_negative_and_overflow(): void
    {
        LoyaltyIntegerGuard::assertPoints(0, 'Puntos');
        $this->assertSame(0, LoyaltyIntegerGuard::multiplyAndFloor(0, 10, 100));
        $this->assertSame(0, LoyaltyIntegerGuard::multiplyAndFloor(20000, 0, 100));

        foreach ([
            fn () => LoyaltyIntegerGuard::assertPoints(-1, 'Puntos'),
            fn () => LoyaltyIntegerGuard::assertPoints(0, 'Puntos', false),
            fn () => LoyaltyIntegerGuard::assertExpiryMonths(-1),
            fn () => LoyaltyIntegerGuard::assertRate(10, 0),
            fn () => LoyaltyIntegerGuard::sum([PHP_INT_MAX, 1]),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('El valor inválido debió rechazarse.');
            } catch (InvalidArgumentException $exception) {
                $this->assertInstanceOf(InvalidArgumentException::class, $exception);
            }
        }
    }

    private function entryMetadata(string $movement = 'sale.earn'): array
    {
        return [
            'idempotency_fingerprint' => str_repeat('a', 64),
            'movement_type' => $movement,
            'rule_snapshot' => $this->snapshot()->toArray(),
        ];
    }

    private function lotMetadata(): array
    {
        return ['rule_snapshot' => $this->snapshot()->toArray()];
    }

    private function snapshot(): LoyaltyRuleSnapshot
    {
        return new LoyaltyRuleSnapshot(
            'v1',
            10,
            100,
            12,
            'America/Mexico_City',
            '2026-02-01',
            'floor',
            'MXN',
        );
    }
}
