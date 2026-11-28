<?php

namespace Tests\Unit\Executive;

use App\Models\Tenant;
use App\Services\Agenda\TenantTimezoneResolver;
use App\Services\Executive\ExecutivePeriod;
use App\Support\Executive\ExecutiveReportDefinitions;
use Tests\TestCase;

final class ExecutiveDefinitionsTest extends TestCase
{
    public function test_reportes_solo_incluyen_fuentesoperativas_reales(): void
    {
        $this->assertSame([
            'summary',
            'daily',
            'services',
            'barbers',
            'branches',
            'customers',
            'appointments',
            'all',
        ], ExecutiveReportDefinitions::reportValues());

        $this->assertSame(['csv', 'xlsx'], ExecutiveReportDefinitions::exportFormats('appointments'));
        $this->assertSame(['xlsx'], ExecutiveReportDefinitions::exportFormats('all'));
        $this->assertSame('libro-ejecutivo', ExecutiveReportDefinitions::exportFilenamePart('all'));
        $this->assertSame('No asistió', ExecutiveReportDefinitions::statusLabel('no_show'));
    }

    public function test_metricas_no_disponibles_se_declaran_explicitamente(): void
    {
        $labels = collect(ExecutiveReportDefinitions::UNAVAILABLE_METRICS)
            ->pluck('label')
            ->all();

        $this->assertContains('Ventas e ingresos por periodo', $labels);
        $this->assertContains('Ticket promedio y comparación comercial', $labels);
        $this->assertContains('Pagos y métodos de pago', $labels);
        $this->assertContains('Comisiones y ledger de comisiones', $labels);
        $this->assertContains('Utilidad, margen o ganancias', $labels);
    }

    public function test_periodo_respeta_la_zona_horaria_del_espacio(): void
    {
        $tenant = new Tenant(['timezone' => 'Asia/Tokyo']);
        $period = new ExecutivePeriod(
            $tenant,
            ['date_from' => '2026-11-01', 'date_to' => '2026-11-30'],
            app(TenantTimezoneResolver::class),
        );

        $bounds = $period->appointmentBounds(['Asia/Tokyo']);

        $this->assertSame('2026-10-31 15:00:00', $bounds['Asia/Tokyo']['start']->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-30 15:00:00', $bounds['Asia/Tokyo']['end_exclusive']->format('Y-m-d H:i:s'));
        $this->assertSame('day', $period->granularity());
    }
}
