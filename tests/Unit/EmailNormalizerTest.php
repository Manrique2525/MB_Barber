<?php

namespace Tests\Unit;

use App\Support\EmailNormalizer;
use PHPUnit\Framework\TestCase;

class EmailNormalizerTest extends TestCase
{
    public function test_normalize_convierte_a_minusculas_y_recorta_espacios(): void
    {
        $this->assertSame('foo@bar.test', EmailNormalizer::normalize('  Foo@Bar.test  '));
    }

    public function test_normalize_or_null_devuelve_nulo_para_nulo_o_vacio(): void
    {
        $this->assertNull(EmailNormalizer::normalizeOrNull(null));
        $this->assertNull(EmailNormalizer::normalizeOrNull(''));
        $this->assertNull(EmailNormalizer::normalizeOrNull('   '));
    }

    public function test_normalize_or_null_normaliza_valores_no_vacios(): void
    {
        $this->assertSame('cliente@mail.test', EmailNormalizer::normalizeOrNull('  Cliente@Mail.TEST '));
    }
}
