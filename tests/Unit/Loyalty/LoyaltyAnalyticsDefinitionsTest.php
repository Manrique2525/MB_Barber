<?php

namespace Tests\Unit\Loyalty;

use App\Support\Loyalty\LoyaltyAnalyticsDefinitions;
use App\Support\Loyalty\LoyaltyBalance;
use InvalidArgumentException;
use Tests\TestCase;

final class LoyaltyAnalyticsDefinitionsTest extends TestCase
{
    public function test_agrupa_movimientos_segun_el_ledger_existente(): void
    {
        $this->assertSame(['sale.earn'], LoyaltyAnalyticsDefinitions::movementValues('earn'));
        $this->assertSame(
            ['refund.reverse', 'cancellation.reverse'],
            LoyaltyAnalyticsDefinitions::movementValues('reverse'),
        );
        $this->assertSame(['lot.expire'], LoyaltyAnalyticsDefinitions::movementValues('expire'));
        $this->assertSame(
            ['adjustment.credit', 'adjustment.debit'],
            LoyaltyAnalyticsDefinitions::movementValues('adjustment'),
        );
        $this->assertCount(6, LoyaltyAnalyticsDefinitions::movementValues('all'));
    }

    public function test_construye_saldos_agregados_con_tipos_enteros(): void
    {
        $balance = LoyaltyBalance::fromAggregate([
            'available_points' => '120',
            'historical_points' => '200',
            'expired_points' => '50',
            'reverted_points' => '30',
            'adjustment_points' => '-10',
            'visits' => '4',
        ]);

        $this->assertSame(120, $balance->availablePoints);
        $this->assertSame(200, $balance->historicalPoints);
        $this->assertSame(50, $balance->expiredPoints);
        $this->assertSame(30, $balance->revertedPoints);
        $this->assertSame(-10, $balance->adjustmentPoints);
        $this->assertSame(0, $balance->pendingPoints);
        $this->assertSame(4, $balance->visits);
    }

    public function test_rechaza_saldos_agregados_negativos(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LoyaltyBalance::fromAggregate(['available_points' => -1]);
    }
}
