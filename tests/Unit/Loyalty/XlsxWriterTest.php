<?php

namespace Tests\Unit\Loyalty;

use App\Support\Exports\XlsxWriter;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class XlsxWriterTest extends TestCase
{
    public function test_genera_un_libro_xlsx_valido_con_hojas_y_celdas_seguras(): void
    {
        $path = (new XlsxWriter)->write([
            [
                'name' => 'Resumen',
                'widths' => [30, 18],
                'rows' => [
                    ['values' => ['Resumen'], 'style' => 'title'],
                    ['values' => ['Cuentas', 3], 'style' => 'default'],
                    ['values' => ['=SUM(A1:A2)'], 'style' => 'default'],
                ],
            ],
            [
                'name' => 'Saldos por cliente',
                'widths' => [24],
                'rows' => [
                    ['values' => ['Cliente'], 'style' => 'header'],
                    ['values' => ['Ana']],
                ],
            ],
        ]);

        $this->assertFileExists($path);

        $zip = new ZipArchive;

        try {
            $this->assertTrue($zip->open($path) === true);
            $this->assertNotFalse($zip->getFromName('[Content_Types].xml'));
            $this->assertNotFalse($zip->getFromName('xl/styles.xml'));

            $workbook = (string) $zip->getFromName('xl/workbook.xml');
            $this->assertStringContainsString('name="Resumen"', $workbook);
            $this->assertStringContainsString('name="Saldos por cliente"', $workbook);

            $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertStringContainsString('<c r="B2" s="4" t="n"><v>3</v></c>', $sheet);
            $this->assertStringContainsString("'=SUM(A1:A2)", $sheet);
            $this->assertStringNotContainsString('<f', $sheet);

            $secondSheet = (string) $zip->getFromName('xl/worksheets/sheet2.xml');
            $this->assertStringContainsString('Cliente', $secondSheet);
        } finally {
            $zip->close();
            @unlink($path);
        }
    }
}
