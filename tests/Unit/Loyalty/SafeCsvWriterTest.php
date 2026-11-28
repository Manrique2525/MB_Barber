<?php

namespace Tests\Unit\Loyalty;

use App\Support\Exports\SafeCsvWriter;
use Tests\TestCase;

final class SafeCsvWriterTest extends TestCase
{
    public function test_genera_csv_utf8_con_bom_y_proteccion_contra_formulas(): void
    {
        $response = (new SafeCsvWriter)->stream([
            ['Encabezado', 'Puntos'],
            ['=SUM(A1:A2)', 12],
            ["\t+cmd", 7],
        ], 'reporte.csv');

        ob_start();
        $response->sendContent();
        $content = (string) ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Encabezado,Puntos', $content);
        $this->assertStringContainsString("'=SUM(A1:A2)", $content);
        $this->assertStringContainsString("'\t+cmd", $content);
        $this->assertStringContainsString('reporte.csv', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }
}
