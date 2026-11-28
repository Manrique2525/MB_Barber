<?php

namespace Tests\Unit\Loyalty;

use App\Support\Exports\SafeCellValue;
use PHPUnit\Framework\TestCase;

final class SafeCellValueTest extends TestCase
{
    public function test_neutraliza_valores_que_podrian_interpretarse_como_formulas(): void
    {
        foreach (['=SUM(A1:A2)', '+cmd', '@SUM', '-2+3', "\t=SUM(A1)"] as $value) {
            $this->assertStringStartsWith("'", SafeCellValue::text($value));
        }

        $this->assertSame("'  =SUM(A1:A2)", SafeCellValue::text('  =SUM(A1:A2)'));
        $this->assertSame('Ana', SafeCellValue::text('Ana'));
    }

    public function test_elimina_caracteres_de_control(): void
    {
        $this->assertSame('Ab', SafeCellValue::text("A\x00b"));
        $this->assertSame("'=SUM(A1)", SafeCellValue::text("=SUM(\x01A1)"));
        $this->assertSame('', SafeCellValue::text(null));
        $this->assertSame('Sí', SafeCellValue::text(true));
    }
}
