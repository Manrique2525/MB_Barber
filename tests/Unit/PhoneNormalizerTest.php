<?php

namespace Tests\Unit;

use App\Support\PhoneNormalizer;
use PHPUnit\Framework\TestCase;

class PhoneNormalizerTest extends TestCase
{
    public function test_it_normalizes_mexican_local_numbers(): void
    {
        $this->assertSame('+525512345678', PhoneNormalizer::toE164('55 1234 5678'));
        $this->assertSame('+525512345678', PhoneNormalizer::toE164('+52 55 1234 5678'));
    }

    public function test_it_preserves_international_numbers(): void
    {
        $this->assertSame('+14155550123', PhoneNormalizer::toE164('+1 (415) 555-0123'));
    }

    public function test_it_returns_null_for_empty_or_too_short_values(): void
    {
        $this->assertNull(PhoneNormalizer::toE164(null));
        $this->assertNull(PhoneNormalizer::toE164('   '));
        $this->assertNull(PhoneNormalizer::toE164('123'));
    }
}
