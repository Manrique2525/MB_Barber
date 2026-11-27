<?php

namespace App\Services\Loyalty;

use App\Models\LoyaltyAccount;
use App\Models\LoyaltyLedgerEntry;
use App\Models\LoyaltyPointLot;
use App\Models\LoyaltyProgram;
use App\Support\AuditLogger;
use App\Support\Loyalty\LoyaltyAdjustment;
use App\Support\Loyalty\LoyaltyBalance;
use App\Support\Loyalty\LoyaltyBalanceReconciliation;
use App\Support\Loyalty\LoyaltyBaseCalculator;
use App\Support\Loyalty\LoyaltyBusinessDate;
use App\Support\Loyalty\LoyaltyEligibility;
use App\Support\Loyalty\LoyaltyIdempotencyFingerprint;
use App\Support\Loyalty\LoyaltyIntegerGuard;
use App\Support\Loyalty\LoyaltyLotExpiration;
use App\Support\Loyalty\LoyaltyOperation;
use App\Support\Loyalty\LoyaltyReversal;
use App\Support\Loyalty\LoyaltyRuleSnapshot;
use App\Support\Loyalty\PointsCalculator;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class LoyaltyLedgerEngine
{
    private readonly LoyaltyBaseCalculator $baseCalculator;

    public function __construct(private readonly PointsCalculator $calculator)
    {
        $this->baseCalculator = new LoyaltyBaseCalculator;
    }

    public function evaluate(LoyaltyOperation $operation, LoyaltyProgram $program): LoyaltyEligibility
    {
        $this->assertTenant($operation->tenantId);

        if ((int) $program->tenant_id !== $operation->tenantId) {
            throw new LoyaltyIntegrityException('El programa pertenece a otro tenant.');
        }

        $reasons = [];

        if (! $operation->serviceCompleted) {
            $reasons[] = 'servicio no completado';
        }

        if (! $operation->saleSettled) {
            $reasons[] = 'venta no saldada';
        }

        if ($reasons !== []) {
            return LoyaltyEligibility::pending($reasons);
        }

        if (! $program->is_active) {
            return LoyaltyEligibility::blocked(['programa desactivado sin derecho histórico definido']);
        }

        try {
            $this->readProgramConfiguration($program);
        } catch (LoyaltyIntegrityException) {
            return LoyaltyEligibility::blocked(['tasa de puntos no configurada']);
        }

        return LoyaltyEligibility::eligible();
    }

    public function earn(LoyaltyAccount $account, LoyaltyOperation $operation): LoyaltyLedgerEntry
    {
        $this->assertTenant($operation->tenantId);
        $this->assertAccount($account, $operation->tenantId);

        $program = $account->program;

        if ($program === null) {
            throw new LoyaltyIntegrityException('La cuenta no tiene programa asociado.');
        }

        $eligibleMinor = $this->baseCalculator->calculate($operation);
        $replaySnapshot = LoyaltyRuleSnapshot::fromOperation($operation);
        $calculation = $this->calculator->calculate($operation, $eligibleMinor);
        LoyaltyIntegerGuard::assertPoints($calculation->points, 'Los puntos calculados');
        LoyaltyIntegerGuard::assertPoints($calculation->visits, 'Las visitas calculadas');

        $payload = [
            'account_public_id' => (string) $account->public_id,
            'base_minor' => $eligibleMinor,
            'business_date' => $operation->businessDate,
            'discount_minor' => $operation->discountMinor,
            'gross_service_minor' => $operation->grossServiceMinor,
            'ineligible_minor' => $operation->ineligibleMinor,
            'movement_type' => 'sale.earn',
            'points' => $calculation->points,
            'program_id' => (int) $program->id,
            'refund_minor' => $operation->refundMinor,
            'rule_snapshot' => $replaySnapshot->toArray(),
            'sale_settled' => $operation->saleSettled,
            'service_completed' => $operation->serviceCompleted,
            'source_public_id' => $operation->sourcePublicId,
            'source_type' => $operation->sourceType,
            'tax_minor' => $operation->taxMinor,
            'tenant_id' => $operation->tenantId,
            'tip_minor' => $operation->tipMinor,
            'visits' => $calculation->visits,
        ];

        return DB::transaction(function () use ($account, $operation, $program, $calculation, $eligibleMinor, $payload): LoyaltyLedgerEntry {
            $lockedAccount = $this->lockAccount((int) $account->id);

            $existing = $this->findEntry($operation->tenantId, $operation->idempotencyKey);

            if ($existing !== null) {
                $this->assertReplay($existing, $payload);

                return $existing;
            }

            $snapshot = $this->snapshotForOperation($program, $operation);
            $eligibility = $this->evaluate($operation, $program);

            if (! $eligibility->isEligible()) {
                throw new LoyaltyEligibilityException(
                    'Operación no elegible: '.implode('; ', $eligibility->reasons),
                );
            }

            $metadata = [
                'account_public_id' => (string) $account->public_id,
                'base_minor' => $eligibleMinor,
                'business_date' => $operation->businessDate,
                'calculation' => $calculation->toArray(),
                'idempotency_fingerprint' => LoyaltyIdempotencyFingerprint::make($payload),
                'idempotency_payload' => $payload,
                'movement_type' => 'sale.earn',
                'program_id' => (int) $program->id,
                'rule_snapshot' => $snapshot->toArray(),
                'source_public_id' => $operation->sourcePublicId,
            ];

            try {
                $entry = $this->createEntry(
                    $operation->tenantId,
                    (int) $lockedAccount->id,
                    $operation->idempotencyKey,
                    $calculation->points,
                    $calculation->visits,
                    $operation->sourceType,
                    'sale.earn',
                    $metadata,
                );

                if ($calculation->points > 0) {
                    $this->createLot($entry, $lockedAccount, $snapshot, $calculation->points, $operation->sourcePublicId);
                }

                $this->assertCoherent((int) $lockedAccount->id, $operation->tenantId);

                AuditLogger::log('loyalty_ledger.earn', 'loyalty', 'success', tenantId: $operation->tenantId, auditable: $entry, context: [
                    'entry_public_id' => $entry->public_id,
                    'account_public_id' => $account->public_id,
                    'source_public_id' => $operation->sourcePublicId,
                ]);

                return $entry;
            } catch (QueryException $exception) {
                $existing = $this->findEntry($operation->tenantId, $operation->idempotencyKey);

                if ($existing !== null && $this->isDuplicateKey($exception)) {
                    $this->assertReplay($existing, $payload);

                    return $existing;
                }

                throw $exception;
            }
        });
    }

    public function reverse(LoyaltyAccount $account, LoyaltyReversal $reversal): LoyaltyLedgerEntry
    {
        $this->assertTenant($reversal->tenantId);
        $this->assertAccount($account, $reversal->tenantId);

        $program = $account->program;

        if ($program === null) {
            throw new LoyaltyIntegrityException('La cuenta no tiene programa asociado.');
        }

        return DB::transaction(function () use ($account, $program, $reversal): LoyaltyLedgerEntry {
            $lockedAccount = $this->lockAccount((int) $account->id);

            $original = LoyaltyLedgerEntry::query()
                ->where('tenant_id', $reversal->tenantId)
                ->where('public_id', $reversal->originalPublicId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $original->account_id !== (int) $account->id) {
                throw new LoyaltyIntegrityException('El movimiento original pertenece a otra cuenta.');
            }

            $originalMetadata = $original->metadata ?? [];

            if (($originalMetadata['movement_type'] ?? null) !== 'sale.earn') {
                throw new LoyaltyIntegrityException('Sólo se pueden reversar devengos.');
            }

            if (($originalMetadata['source_public_id'] ?? null) !== $reversal->sourcePublicId) {
                throw new LoyaltyIntegrityException('La referencia del reverso no coincide con el devengo original.');
            }

            if ((int) ($originalMetadata['program_id'] ?? 0) !== (int) $program->id) {
                throw new LoyaltyIntegrityException('El devengo original pertenece a otro programa.');
            }

            $snapshot = LoyaltyRuleSnapshot::fromArray($originalMetadata['rule_snapshot'] ?? []);
            $baseMinor = (int) ($originalMetadata['base_minor'] ?? 0);

            if ($baseMinor <= 0) {
                throw new LoyaltyIntegrityException('El devengo original no tiene base verificable.');
            }

            $originalPoints = abs((int) $original->delta_points);

            if ($originalPoints <= 0) {
                throw new LoyaltyIntegrityException('El devengo original no tiene puntos reversables.');
            }

            if ($reversal->total) {
                $points = $originalPoints;
                $visits = abs((int) $original->delta_visits);
                $reversedMinor = $baseMinor;
            } else {
                $operation = $this->operationFromSnapshot($reversal, $snapshot, $reversal->refundMinor);
                $calculation = $this->calculator->calculate($operation, $reversal->refundMinor);
                LoyaltyIntegerGuard::assertPoints($calculation->points, 'Los puntos del reverso');

                $points = $calculation->points;
                $visits = 0;
                $reversedMinor = $reversal->refundMinor;
            }

            if ($points <= 0) {
                throw new LoyaltyIntegrityException('El reverso no genera puntos negativos.');
            }

            $payload = $this->reversalPayload(
                $reversal->tenantId,
                $account,
                $program,
                $original,
                $reversal,
                $snapshot,
                $points,
                $visits,
            );

            $existing = $this->findEntry($reversal->tenantId, $reversal->idempotencyKey);

            if ($existing !== null) {
                $this->assertReplay($existing, $payload);

                return $existing;
            }

            $totals = $this->reversalTotals(
                $reversal->tenantId,
                (int) $account->id,
                (string) $original->public_id,
            );

            if ($totals['points'] >= $originalPoints) {
                throw new LoyaltyIntegrityException('El devengo original ya fue revertido totalmente.');
            }

            if ($reversal->total && $totals['points'] > 0) {
                throw new LoyaltyIntegrityException('No se puede revertir totalmente un devengo ya revertido.');
            }

            if (! $reversal->total && $reversal->refundMinor > $baseMinor - $totals['minor']) {
                throw new LoyaltyIntegrityException('El reembolso parcial excede la base pendiente de reverso.');
            }

            if ($points > $originalPoints - $totals['points']) {
                throw new LoyaltyIntegrityException('El reverso excede los puntos pendientes del devengo original.');
            }

            $availableLots = $this->lotsForOriginal($reversal->tenantId, (int) $account->id, (int) $original->id);
            $availablePoints = LoyaltyIntegerGuard::sum($availableLots->map(fn (LoyaltyPointLot $lot): int => (int) $lot->remaining_points)->all());

            if ($points > $availablePoints) {
                throw new LoyaltyIntegrityException('Los lotes del devengo original no cubren el reverso.');
            }

            $movement = $reversal->sourceType === LoyaltyOperation::SOURCE_CANCELLATION
                ? 'cancellation.reverse'
                : 'refund.reverse';

            $metadata = [
                'account_public_id' => (string) $account->public_id,
                'business_date' => $reversal->businessDate,
                'idempotency_fingerprint' => LoyaltyIdempotencyFingerprint::make($payload),
                'idempotency_payload' => $payload,
                'movement_type' => $movement,
                'original_public_id' => (string) $original->public_id,
                'program_id' => (int) $program->id,
                'reversed_minor' => $reversedMinor,
                'reversed_points' => $points,
                'reversal_of' => (string) $original->public_id,
                'rule_snapshot' => $snapshot->toArray(),
                'source_public_id' => $reversal->sourcePublicId,
                'total' => $reversal->total,
            ];

            try {
                $entry = $this->createEntry(
                    $reversal->tenantId,
                    (int) $lockedAccount->id,
                    $reversal->idempotencyKey,
                    -$points,
                    -$visits,
                    $reversal->sourceType,
                    $movement,
                    $metadata,
                );

                if ($points > 0) {
                    $this->consumeLots(
                        $lockedAccount,
                        $points,
                        (string) $entry->public_id,
                        LoyaltyPointLot::STATUS_REVERSED,
                        'reversed_by_entry',
                        (int) $original->id,
                    );
                }

                $this->assertCoherent((int) $lockedAccount->id, $reversal->tenantId);

                AuditLogger::log('loyalty_ledger.reverse', 'loyalty', 'success', tenantId: $reversal->tenantId, auditable: $entry, context: [
                    'entry_public_id' => $entry->public_id,
                    'original_public_id' => $original->public_id,
                ]);

                return $entry;
            } catch (QueryException $exception) {
                $existing = $this->findEntry($reversal->tenantId, $reversal->idempotencyKey);

                if ($existing !== null && $this->isDuplicateKey($exception)) {
                    $this->assertReplay($existing, $payload);

                    return $existing;
                }

                throw $exception;
            }
        });
    }

    public function expire(LoyaltyPointLot $lot, string $businessDate): ?LoyaltyLedgerEntry
    {
        LoyaltyBusinessDate::assertValid($businessDate);
        $tenantId = (int) $lot->tenant_id;
        $this->assertTenant($tenantId);

        $idempotencyKey = LoyaltyLotExpiration::idempotencyKey($lot, $businessDate);

        return DB::transaction(function () use ($lot, $businessDate, $tenantId, $idempotencyKey): ?LoyaltyLedgerEntry {
            $lockedAccount = $this->lockAccount((int) $lot->account_id);

            $lockedLot = LoyaltyPointLot::query()
                ->where('tenant_id', $tenantId)
                ->whereKey($lot->id)
                ->lockForUpdate()
                ->firstOrFail();

            $snapshot = LoyaltyRuleSnapshot::fromArray($lockedLot->metadata['rule_snapshot'] ?? []);
            $existing = $this->findEntry($tenantId, $idempotencyKey);

            if ($existing !== null) {
                $this->assertReplay(
                    $existing,
                    $this->expiryPayload($tenantId, (int) $lockedAccount->id, $lockedLot, $businessDate, $snapshot, abs((int) $existing->delta_points)),
                );
                LoyaltyLotExpiration::assertNotRevived($lockedLot);

                return $existing;
            }

            $points = LoyaltyLotExpiration::expirablePoints($lockedLot, $snapshot, $businessDate, $tenantId);

            if ($points === 0) {
                return null;
            }

            $payload = $this->expiryPayload($tenantId, (int) $lockedAccount->id, $lockedLot, $businessDate, $snapshot, $points);

            $metadata = [
                'account_public_id' => (string) $lockedAccount->public_id,
                'business_date' => $businessDate,
                'idempotency_fingerprint' => LoyaltyIdempotencyFingerprint::make($payload),
                'idempotency_payload' => $payload,
                'lot_public_id' => (string) $lockedLot->public_id,
                'movement_type' => 'lot.expire',
                'rule_snapshot' => $snapshot->toArray(),
            ];

            try {
                $entry = $this->createEntry(
                    $tenantId,
                    (int) $lockedAccount->id,
                    $idempotencyKey,
                    -$points,
                    0,
                    'lot.expire',
                    'lot.expire',
                    $metadata,
                );

                $lockedLot->update([
                    'remaining_points' => 0,
                    'status' => LoyaltyPointLot::STATUS_EXPIRED,
                    'expired_at' => now(),
                    'metadata' => array_merge($lockedLot->metadata ?? [], ['expired_by_entry' => $entry->public_id]),
                ]);

                $this->assertCoherent((int) $lockedAccount->id, $tenantId);

                AuditLogger::log('loyalty_ledger.expire', 'loyalty', 'success', tenantId: $tenantId, auditable: $entry, context: [
                    'entry_public_id' => $entry->public_id,
                    'lot_public_id' => $lockedLot->public_id,
                ]);

                return $entry;
            } catch (QueryException $exception) {
                $existing = $this->findEntry($tenantId, $idempotencyKey);

                if ($existing !== null && $this->isDuplicateKey($exception)) {
                    $this->assertReplay($existing, $payload);

                    return $existing;
                }

                throw $exception;
            }
        });
    }

    public function adjust(LoyaltyAccount $account, LoyaltyAdjustment $adjustment): LoyaltyLedgerEntry
    {
        $this->assertTenant($adjustment->tenantId);
        $this->assertAccount($account, $adjustment->tenantId);

        $program = $account->program;

        if ($program === null) {
            throw new LoyaltyIntegrityException('La cuenta no tiene programa asociado.');
        }

        $replaySnapshot = $adjustment->ruleSnapshot;
        $movement = $adjustment->points > 0 ? 'adjustment.credit' : 'adjustment.debit';

        $payload = [
            'account_public_id' => (string) $account->public_id,
            'business_date' => $replaySnapshot->businessDate,
            'movement_type' => $movement,
            'points' => $adjustment->points,
            'program_id' => (int) $program->id,
            'reason' => $adjustment->reason,
            'rule_snapshot' => $replaySnapshot->toArray(),
            'source_public_id' => $adjustment->sourcePublicId,
            'tenant_id' => $adjustment->tenantId,
        ];

        return DB::transaction(function () use ($account, $adjustment, $program, $replaySnapshot, $movement, $payload): LoyaltyLedgerEntry {
            $lockedAccount = $this->lockAccount((int) $account->id);

            $existing = $this->findEntry($adjustment->tenantId, $adjustment->idempotencyKey);

            if ($existing !== null) {
                $this->assertReplay($existing, $payload);

                return $existing;
            }

            $snapshot = $this->snapshotForAdjustment($program, $replaySnapshot);

            $metadata = [
                'account_public_id' => (string) $account->public_id,
                'business_date' => $snapshot->businessDate,
                'idempotency_fingerprint' => LoyaltyIdempotencyFingerprint::make($payload),
                'idempotency_payload' => $payload,
                'movement_type' => $movement,
                'program_id' => (int) $program->id,
                'reason' => $adjustment->reason,
                'rule_snapshot' => $snapshot->toArray(),
                'source_public_id' => $adjustment->sourcePublicId,
            ];

            try {
                $entry = $this->createEntry(
                    $adjustment->tenantId,
                    (int) $lockedAccount->id,
                    $adjustment->idempotencyKey,
                    $adjustment->points,
                    0,
                    'adjustment',
                    $movement,
                    $metadata,
                );

                if ($adjustment->points > 0) {
                    $this->createLot(
                        $entry,
                        $lockedAccount,
                        $snapshot,
                        $adjustment->points,
                        $adjustment->sourcePublicId,
                    );
                } else {
                    $this->consumeLots($lockedAccount, abs($adjustment->points), (string) $entry->public_id);
                }

                $this->assertCoherent((int) $lockedAccount->id, $adjustment->tenantId);

                AuditLogger::log('loyalty_ledger.adjust', 'loyalty', 'success', tenantId: $adjustment->tenantId, auditable: $entry, context: [
                    'entry_public_id' => $entry->public_id,
                    'account_public_id' => $account->public_id,
                ]);

                return $entry;
            } catch (QueryException $exception) {
                $existing = $this->findEntry($adjustment->tenantId, $adjustment->idempotencyKey);

                if ($existing !== null && $this->isDuplicateKey($exception)) {
                    $this->assertReplay($existing, $payload);

                    return $existing;
                }

                throw $exception;
            }
        });
    }

    public function balance(LoyaltyAccount $account, int $pendingPoints = 0): LoyaltyBalance
    {
        $this->assertTenant((int) $account->tenant_id);
        $this->assertAccount($account, (int) $account->tenant_id);

        $entries = $this->entriesFor((int) $account->id, (int) $account->tenant_id);

        return LoyaltyBalance::fromEntries($entries, $pendingPoints);
    }

    public function reconcile(LoyaltyAccount $account): LoyaltyBalanceReconciliation
    {
        $this->assertTenant((int) $account->tenant_id);
        $this->assertAccount($account, (int) $account->tenant_id);

        return $this->reconciliationFor((int) $account->id, (int) $account->tenant_id);
    }

    public function fifoLots(LoyaltyAccount $account): Collection
    {
        $this->assertTenant((int) $account->tenant_id);
        $this->assertAccount($account, (int) $account->tenant_id);

        return $this->lotsFor($account, null);
    }

    private function assertTenant(int $tenantId): void
    {
        $context = app(TenantContext::class);

        if (! $context->hasTenant() || $context->tenantId() !== $tenantId) {
            throw new LoyaltyIntegrityException('La operación no pertenece al tenant activo.');
        }
    }

    private function assertAccount(LoyaltyAccount $account, int $tenantId): void
    {
        if ((int) $account->tenant_id !== $tenantId) {
            throw new LoyaltyIntegrityException('La cuenta pertenece a otro tenant.');
        }
    }

    private function lockAccount(int $accountId): LoyaltyAccount
    {
        return LoyaltyAccount::query()
            ->whereKey($accountId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function findEntry(int $tenantId, string $idempotencyKey): ?LoyaltyLedgerEntry
    {
        return LoyaltyLedgerEntry::query()
            ->where('tenant_id', $tenantId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    private function assertReplay(?LoyaltyLedgerEntry $existing, array $payload): void
    {
        if ($existing !== null) {
            LoyaltyIdempotencyFingerprint::assertReplayMatches($existing->metadata, $payload);
        }
    }

    private function isDuplicateKey(QueryException $exception): bool
    {
        return $exception->getCode() === '23000'
            || str_contains(strtoupper((string) $exception->getMessage()), 'DUPLICATE ENTRY');
    }

    private function readProgramConfiguration(LoyaltyProgram $program): array
    {
        $ruleVersion = (string) ($program->points_rule_version ?? '');
        $rateNum = $program->points_rate_num;
        $rateDen = $program->points_rate_den;
        $expiryMonths = (int) ($program->points_expiry_months ?? 0);

        if ($ruleVersion === '' || $rateNum === null || $rateDen === null) {
            throw new LoyaltyIntegrityException('La configuración de puntos del programa está incompleta.');
        }

        LoyaltyIntegerGuard::assertRate((int) $rateNum, (int) $rateDen);
        LoyaltyIntegerGuard::assertExpiryMonths($expiryMonths);

        return [
            'expiryMonths' => $expiryMonths,
            'rateDen' => (int) $rateDen,
            'rateNum' => (int) $rateNum,
            'ruleVersion' => $ruleVersion,
        ];
    }

    private function snapshotForOperation(LoyaltyProgram $program, LoyaltyOperation $operation): LoyaltyRuleSnapshot
    {
        $config = $this->readProgramConfiguration($program);

        if (
            $operation->rateNum !== $config['rateNum']
            || $operation->rateDen !== $config['rateDen']
            || $operation->expiryMonths !== $config['expiryMonths']
            || $operation->ruleVersion !== $config['ruleVersion']
        ) {
            throw new LoyaltyIntegrityException('La operación contradice la configuración autorizada del programa.');
        }

        return new LoyaltyRuleSnapshot(
            $config['ruleVersion'],
            $config['rateNum'],
            $config['rateDen'],
            $config['expiryMonths'],
            $operation->timezone,
            $operation->businessDate,
            'floor',
            $operation->currencyCode,
        );
    }

    private function snapshotForAdjustment(LoyaltyProgram $program, LoyaltyRuleSnapshot $snapshot): LoyaltyRuleSnapshot
    {
        $config = $this->readProgramConfiguration($program);

        if (
            $snapshot->rateNum !== $config['rateNum']
            || $snapshot->rateDen !== $config['rateDen']
            || $snapshot->expiryMonths !== $config['expiryMonths']
            || $snapshot->ruleVersion !== $config['ruleVersion']
        ) {
            throw new LoyaltyIntegrityException('El ajuste contradice la configuración autorizada del programa.');
        }

        return $snapshot;
    }

    private function operationFromSnapshot(LoyaltyReversal $reversal, LoyaltyRuleSnapshot $snapshot, int $refundMinor): LoyaltyOperation
    {
        return new LoyaltyOperation(
            $reversal->tenantId,
            $reversal->sourceType,
            $reversal->sourcePublicId,
            $reversal->idempotencyKey,
            true,
            true,
            $refundMinor,
            0,
            0,
            0,
            0,
            0,
            $snapshot->currencyCode,
            $reversal->businessDate,
            $snapshot->timezone,
            $snapshot->rateNum,
            $snapshot->rateDen,
            $snapshot->expiryMonths,
            $snapshot->ruleVersion,
        );
    }

    private function reversalPayload(
        int $tenantId,
        LoyaltyAccount $account,
        LoyaltyProgram $program,
        LoyaltyLedgerEntry $original,
        LoyaltyReversal $reversal,
        LoyaltyRuleSnapshot $snapshot,
        int $points,
        int $visits,
    ): array {
        $movement = $reversal->sourceType === LoyaltyOperation::SOURCE_CANCELLATION
            ? 'cancellation.reverse'
            : 'refund.reverse';

        return [
            'account_public_id' => (string) $account->public_id,
            'business_date' => $reversal->businessDate,
            'movement_type' => $movement,
            'original_public_id' => (string) $original->public_id,
            'origin_lot_public_ids' => $this->allLotsForOriginal($tenantId, (int) $account->id, (int) $original->id)
                ->pluck('public_id')
                ->map(fn ($value): string => (string) $value)
                ->sort()
                ->values()
                ->all(),
            'points' => $points,
            'program_id' => (int) $program->id,
            'refund_minor' => $reversal->refundMinor,
            'rule_snapshot' => $snapshot->toArray(),
            'source_public_id' => $reversal->sourcePublicId,
            'source_type' => $reversal->sourceType,
            'tenant_id' => $tenantId,
            'total' => $reversal->total,
            'visits' => $visits,
        ];
    }

    private function expiryPayload(
        int $tenantId,
        int $accountId,
        LoyaltyPointLot $lot,
        string $businessDate,
        LoyaltyRuleSnapshot $snapshot,
        int $points,
    ): array {
        return [
            'account_id' => $accountId,
            'business_date' => $businessDate,
            'lot_public_id' => (string) $lot->public_id,
            'movement_type' => 'lot.expire',
            'points' => $points,
            'rule_snapshot' => $snapshot->toArray(),
            'tenant_id' => $tenantId,
        ];
    }

    private function reversalTotals(int $tenantId, int $accountId, string $originalPublicId): array
    {
        $points = [];
        $minor = [];

        $entries = LoyaltyLedgerEntry::query()
            ->where('tenant_id', $tenantId)
            ->where('account_id', $accountId)
            ->get();

        foreach ($entries as $entry) {
            $metadata = $entry->metadata ?? [];

            if (
                ($metadata['reversal_of'] ?? null) !== $originalPublicId
                || ! in_array($metadata['movement_type'] ?? null, ['refund.reverse', 'cancellation.reverse'], true)
            ) {
                continue;
            }

            $points[] = abs((int) $entry->delta_points);
            $minor[] = max(0, (int) ($metadata['reversed_minor'] ?? 0));
        }

        return [
            'minor' => LoyaltyIntegerGuard::sum($minor),
            'points' => LoyaltyIntegerGuard::sum($points),
        ];
    }

    private function entriesFor(int $accountId, int $tenantId): Collection
    {
        return LoyaltyLedgerEntry::query()
            ->where('tenant_id', $tenantId)
            ->where('account_id', $accountId)
            ->orderBy('id')
            ->get();
    }

    private function reconciliationFor(int $accountId, int $tenantId): LoyaltyBalanceReconciliation
    {
        $lots = LoyaltyPointLot::query()
            ->where('tenant_id', $tenantId)
            ->where('account_id', $accountId)
            ->orderBy('id')
            ->get();

        return LoyaltyBalanceReconciliation::calculate($this->entriesFor($accountId, $tenantId), $lots);
    }

    private function assertCoherent(int $accountId, int $tenantId): void
    {
        $reconciliation = $this->reconciliationFor($accountId, $tenantId);

        if (! $reconciliation->consistent) {
            throw new LoyaltyIntegrityException('El ledger y los lotes de puntos no están reconciliados.');
        }
    }

    private function lotsFor(LoyaltyAccount $account, ?int $sourceEntryId): Collection
    {
        $query = LoyaltyPointLot::query()
            ->where('tenant_id', (int) $account->tenant_id)
            ->where('account_id', $account->id)
            ->whereIn('status', [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED])
            ->where('remaining_points', '>', 0);

        if ($sourceEntryId !== null) {
            $query->where('ledger_entry_id', $sourceEntryId);
        }

        return $query
            ->orderByRaw('expires_at is null, expires_at asc, earned_at asc, id asc')
            ->get();
    }

    private function allLotsForOriginal(int $tenantId, int $accountId, int $sourceEntryId): Collection
    {
        return LoyaltyPointLot::query()
            ->where('tenant_id', $tenantId)
            ->where('account_id', $accountId)
            ->where('ledger_entry_id', $sourceEntryId)
            ->orderBy('id')
            ->get();
    }

    private function lotsForOriginal(int $tenantId, int $accountId, int $sourceEntryId): Collection
    {
        return LoyaltyPointLot::query()
            ->where('tenant_id', $tenantId)
            ->where('account_id', $accountId)
            ->where('ledger_entry_id', $sourceEntryId)
            ->whereIn('status', [LoyaltyPointLot::STATUS_AVAILABLE, LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED])
            ->where('remaining_points', '>', 0)
            ->orderByRaw('expires_at is null, expires_at asc, earned_at asc, id asc')
            ->get();
    }

    private function createEntry(
        int $tenantId,
        int $accountId,
        string $idempotencyKey,
        int $points,
        int $visits,
        string $sourceType,
        string $reason,
        array $metadata,
    ): LoyaltyLedgerEntry {
        LoyaltyIntegerGuard::assertPoints(abs($points), 'Los puntos de la entrada');
        LoyaltyIntegerGuard::assertPoints(abs($visits), 'Las visitas de la entrada');

        return LoyaltyLedgerEntry::query()->create([
            'tenant_id' => $tenantId,
            'account_id' => $accountId,
            'idempotency_key' => $idempotencyKey,
            'delta_points' => $points,
            'delta_visits' => $visits,
            'source_type' => $sourceType,
            'source_id' => null,
            'reason' => $reason,
            'metadata' => $metadata,
        ]);
    }

    private function createLot(
        LoyaltyLedgerEntry $entry,
        LoyaltyAccount $account,
        LoyaltyRuleSnapshot $snapshot,
        int $points,
        string $sourcePublicId,
    ): LoyaltyPointLot {
        LoyaltyIntegerGuard::assertPoints($points, 'Los puntos del lote', false);

        return LoyaltyPointLot::query()->create([
            'tenant_id' => (int) $entry->tenant_id,
            'account_id' => (int) $account->id,
            'ledger_entry_id' => (int) $entry->id,
            'original_points' => $points,
            'remaining_points' => $points,
            'status' => LoyaltyPointLot::STATUS_AVAILABLE,
            'earned_at' => $this->earnedAt($snapshot),
            'expires_at' => LoyaltyLotExpiration::expiresAt($snapshot),
            'metadata' => [
                'account_public_id' => (string) $account->public_id,
                'business_date' => $snapshot->businessDate,
                'entry_public_id' => $entry->public_id,
                'program_id' => (int) $account->program_id,
                'rule_snapshot' => $snapshot->toArray(),
                'source_public_id' => $sourcePublicId,
            ],
        ]);
    }

    private function consumeLots(
        LoyaltyAccount $account,
        int $points,
        string $entryPublicId,
        string $terminalStatus = LoyaltyPointLot::STATUS_CONSUMED,
        string $metadataKey = 'consumed_by_entry',
        ?int $sourceEntryId = null,
    ): void {
        LoyaltyIntegerGuard::assertPoints($points, 'Los puntos a consumir', false);

        $remaining = $points;

        foreach ($this->lotsFor($account, $sourceEntryId) as $lot) {
            if ($remaining <= 0) {
                break;
            }

            $lockedLot = LoyaltyPointLot::query()
                ->where('tenant_id', (int) $account->tenant_id)
                ->whereKey($lot->id)
                ->lockForUpdate()
                ->firstOrFail();

            $available = (int) $lockedLot->remaining_points;

            if ($available <= 0) {
                continue;
            }

            $take = min($remaining, $available);
            $newRemaining = $available - $take;

            $lockedLot->update([
                'remaining_points' => $newRemaining,
                'status' => $newRemaining === 0
                    ? $terminalStatus
                    : LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED,
                'consumed_at' => now(),
                'reversed_at' => $newRemaining === 0 && $terminalStatus === LoyaltyPointLot::STATUS_REVERSED
                    ? now()
                    : $lockedLot->reversed_at,
                'metadata' => array_merge($lockedLot->metadata ?? [], [$metadataKey => $entryPublicId]),
            ]);

            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new LoyaltyIntegrityException('Saldo disponible insuficiente para la operación.');
        }
    }

    private function earnedAt(LoyaltyRuleSnapshot $snapshot): CarbonImmutable
    {
        $earned = CarbonImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $snapshot->businessDate.' 00:00:00',
            $snapshot->timezone,
        );

        if ($earned === false) {
            throw new LoyaltyIntegrityException('Fecha comercial no válida.');
        }

        return $earned->utc();
    }
}
