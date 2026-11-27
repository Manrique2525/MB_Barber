<?php

namespace Tests\Unit\Loyalty;

use App\Models\LoyaltyLedgerEntry;
use App\Support\Loyalty\CustomerLoyaltyHistoryPresenter;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class CustomerLoyaltyHistoryPresenterTest extends TestCase
{
    public function test_presenta_solo_datos_comprensibles_y_seguros(): void
    {
        $entry = new LoyaltyLedgerEntry([
            'delta_points' => 120,
            'delta_visits' => 1,
            'metadata' => [
                'movement_type' => 'sale.earn',
                'idempotency_key' => 'sale:secreto:earn',
                'token_hash' => 'hash-sensible',
                'public_id' => 'entry-public-id',
                'source_id' => 9876,
            ],
        ]);
        $entry->created_at = CarbonImmutable::parse('2026-11-27 10:15:00');

        $presented = CustomerLoyaltyHistoryPresenter::present($entry);

        $this->assertSame([
            'date' => '2026-11-27',
            'type' => 'Acumulación',
            'description' => 'Puntos obtenidos por un servicio realizado.',
            'credited_points' => 120,
            'debited_points' => 0,
            'status' => 'confirmado',
        ], $presented);
        $this->assertStringNotContainsString('secreto', (string) json_encode($presented));
        $this->assertStringNotContainsString('hash-sensible', (string) json_encode($presented));
        $this->assertStringNotContainsString('entry-public-id', (string) json_encode($presented));
    }

    public function test_clasifica_movimientos_de_baja_y_vencimiento(): void
    {
        $this->assertSame('Reversión', $this->typeOf('refund.reverse'));
        $this->assertSame('Reversión', $this->typeOf('cancellation.reverse'));
        $this->assertSame('Vencimiento', $this->typeOf('lot.expire'));
        $this->assertSame('Ajuste', $this->typeOf('adjustment.credit'));
        $this->assertSame('Movimiento', $this->typeOf('otro'));
    }

    private function typeOf(string $movement): string
    {
        $entry = new LoyaltyLedgerEntry([
            'delta_points' => -20,
            'metadata' => ['movement_type' => $movement],
        ]);

        return CustomerLoyaltyHistoryPresenter::present($entry)['type'];
    }
}
