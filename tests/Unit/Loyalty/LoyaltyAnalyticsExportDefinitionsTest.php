<?php

namespace Tests\Unit\Loyalty;

use App\Support\Loyalty\LoyaltyAnalyticsDefinitions;
use PHPUnit\Framework\TestCase;

final class LoyaltyAnalyticsExportDefinitionsTest extends TestCase
{
    public function test_reportes_y_formatos_exportables_estan_delimitados(): void
    {
        $this->assertSame([
            'summary',
            'account_balances',
            'movements',
            'expirations',
            'programs',
            'series',
            'all',
        ], LoyaltyAnalyticsDefinitions::exportReportValues());

        $this->assertSame(['csv', 'xlsx'], LoyaltyAnalyticsDefinitions::EXPORT_FORMATS);
        $this->assertSame(['xlsx'], LoyaltyAnalyticsDefinitions::exportFormats('all'));
        $this->assertSame(['csv', 'xlsx'], LoyaltyAnalyticsDefinitions::exportFormats('movements'));
        $this->assertSame('resumen-cuentas', LoyaltyAnalyticsDefinitions::exportFilenamePart('summary'));
        $this->assertSame('Resumen de cuentas de lealtad', LoyaltyAnalyticsDefinitions::exportLabel('summary'));
        $this->assertSame(5000, LoyaltyAnalyticsDefinitions::MAX_EXPORT_ROWS);
    }

    public function test_etiquetas_de_filtros_son_seguras(): void
    {
        $this->assertSame('Todos los movimientos', LoyaltyAnalyticsDefinitions::filterMovementLabel('all'));
        $this->assertSame('Reversiones', LoyaltyAnalyticsDefinitions::filterMovementLabel('reverse'));
        $this->assertSame('Programas activos', LoyaltyAnalyticsDefinitions::statusLabel('active'));
        $this->assertSame('Todos los estados', LoyaltyAnalyticsDefinitions::statusLabel('../../etc/passwd'));
    }
}
