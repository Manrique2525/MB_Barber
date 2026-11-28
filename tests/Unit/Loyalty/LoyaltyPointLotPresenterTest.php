<?php

namespace Tests\Unit\Loyalty;

use App\Models\LoyaltyPointLot;
use App\Support\Loyalty\LoyaltyPointLotPresenter;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class LoyaltyPointLotPresenterTest extends TestCase
{
    public function test_presenta_estado_real_de_vencimiento_sin_datos_internos(): void
    {
        $lot = new LoyaltyPointLot([
            'original_points' => 500,
            'remaining_points' => 200,
            'status' => LoyaltyPointLot::STATUS_PARTIALLY_CONSUMED,
            'earned_at' => CarbonImmutable::parse('2026-10-01 10:00:00'),
            'expires_at' => CarbonImmutable::parse('2026-12-31 23:59:59'),
            'metadata' => [
                'token_hash' => 'hash-sensible',
                'public_id' => 'lote-publico',
                'internal_reference' => 9876,
            ],
        ]);

        $presented = LoyaltyPointLotPresenter::present($lot);

        $this->assertSame([
            'status' => 'partially_consumed',
            'status_label' => 'Parcialmente consumido',
            'expiry_state' => 'upcoming',
            'expiry_label' => 'Por vencer',
            'original_points' => 500,
            'remaining_points' => 200,
            'earned_at' => '2026-10-01',
            'expires_at' => '2026-12-31',
            'closed_at' => null,
        ], $presented);
        $this->assertStringNotContainsString('hash-sensible', (string) json_encode($presented));
        $this->assertStringNotContainsString('lote-publico', (string) json_encode($presented));
        $this->assertStringNotContainsString('9876', (string) json_encode($presented));
    }

    public function test_distingue_vencido_fecha_pasada_sin_vencimiento_y_cerrado(): void
    {
        $this->assertSame('expired', $this->stateOf(LoyaltyPointLot::STATUS_EXPIRED, null));
        $this->assertSame('due', $this->stateOf(LoyaltyPointLot::STATUS_AVAILABLE, CarbonImmutable::parse('2020-01-01')));
        $this->assertSame('no_expiry', $this->stateOf(LoyaltyPointLot::STATUS_AVAILABLE, null));
        $this->assertSame('closed', $this->stateOf(LoyaltyPointLot::STATUS_REVERSED, null));
        $this->assertSame('closed', $this->stateOf(LoyaltyPointLot::STATUS_CONSUMED, null));
    }

    private function stateOf(string $status, ?CarbonImmutable $expiresAt): string
    {
        $lot = new LoyaltyPointLot([
            'status' => $status,
            'expires_at' => $expiresAt,
        ]);

        return LoyaltyPointLotPresenter::present($lot)['expiry_state'];
    }
}
