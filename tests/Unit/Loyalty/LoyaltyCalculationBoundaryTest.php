<?php

namespace Tests\Unit\Loyalty;

use App\Services\Loyalty\LoyaltyPointsRoundingPendingException;
use App\Support\Loyalty\D05PendingPointsCalculator;
use App\Support\Loyalty\LoyaltyBaseCalculator;
use App\Support\Loyalty\LoyaltyOperation;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class LoyaltyCalculationBoundaryTest extends TestCase
{
    public function test_production_calculator_remains_blocked_by_d05(): void
    {
        $this->expectException(LoyaltyPointsRoundingPendingException::class);

        (new D05PendingPointsCalculator)->calculate($this->operation(), 20000);
    }

    public function test_base_excludes_taxes_tips_discounts_and_ineligible_amounts(): void
    {
        $operation = $this->operation([
            'grossServiceMinor' => 30000,
            'discountMinor' => 2000,
            'refundMinor' => 1000,
            'taxMinor' => 3200,
            'tipMinor' => 2500,
            'ineligibleMinor' => 500,
        ]);

        $this->assertSame(20800, (new LoyaltyBaseCalculator)->calculate($operation));
    }

    public function test_sensitive_identifiers_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->operation(['idempotencyKey' => 'sale:token-abc:earn']);
    }

    private function operation(array $overrides = []): LoyaltyOperation
    {
        return new LoyaltyOperation(...array_merge([
            'tenantId' => 1,
            'sourceType' => LoyaltyOperation::SOURCE_SALE,
            'sourcePublicId' => 'sale-01JTEST',
            'idempotencyKey' => 'sale:01JTEST:earn',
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
}
