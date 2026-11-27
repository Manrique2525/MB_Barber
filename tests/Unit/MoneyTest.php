<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_decimal_strings_to_minor_units_without_floats(): void
    {
        $this->assertSame(35050, Money::toMinor('350.50'));
        $this->assertSame(35000, Money::toMinor('350'));
        $this->assertSame(5, Money::toMinor('0.05'));
        $this->assertSame(0, Money::toMinor('0.00'));
    }

    public function test_it_formats_minor_units_as_decimal_strings(): void
    {
        $this->assertSame('350.50', Money::decimal(35050));
        $this->assertSame('0.05', Money::decimal(5));
        $this->assertSame('0.00', Money::decimal(0));
        $this->assertSame('MXN 350.50', Money::format(35050, 'MXN'));
    }

    public function test_it_supports_scales_from_zero_to_four(): void
    {
        $this->assertSame(1500, Money::toMinor('1500', 0));
        $this->assertSame('1500', Money::decimal(1500, 0));
        $this->assertSame(12345, Money::toMinor('12.345', 3));
        $this->assertSame('12.345', Money::decimal(12345, 3));
        $this->assertSame(123456, Money::toMinor('12.3456', 4));
        $this->assertSame('12.3456', Money::decimal(123456, 4));
    }

    public function test_it_rejects_invalid_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toMinor('10.999');
    }

    public function test_it_rejects_fractional_input_for_zero_scale(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toMinor('10.5', 0);
    }

    public function test_it_rejects_amounts_that_overflow_the_minor_unit_storage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('excede el límite permitido');

        Money::toMinor('999999999999999.9999', 4);
    }

    public function test_it_rejects_unsupported_scales(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::decimal(100, 5);
    }
}
