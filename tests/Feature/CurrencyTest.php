<?php

namespace Tests\Feature;

use App\Support\Currency;
use App\Support\TenantProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_iso_codes_expose_their_canonical_scale(): void
    {
        $this->assertSame(2, Currency::scale('mxn'));
        $this->assertSame(0, Currency::scale('JPY'));
        $this->assertSame(3, Currency::scale('KWD'));
        $this->assertSame(4, Currency::scale('CLF'));
        $this->assertSame(0, Currency::scale('XAF'));
        $this->assertNull(Currency::scale('ZZZ'));
    }

    public function test_currency_and_scale_must_match_iso_4217(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Currency::assertValid('MXN', 3);
    }

    public function test_tenant_provisioning_rejects_an_unknown_currency(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(TenantProvisioner::class)->provision('Moneda inválida', 'moneda-inválida', 'ZZZ');
    }

    public function test_tenant_provisioning_rejects_a_mismatched_scale(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(TenantProvisioner::class)->provision('Escala inválida', 'escala-inválida', 'JPY', 2);
    }
}
