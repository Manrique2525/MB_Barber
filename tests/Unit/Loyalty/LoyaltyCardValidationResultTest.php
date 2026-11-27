<?php

namespace Tests\Unit\Loyalty;

use App\Support\LoyaltyCardValidationResult;
use PHPUnit\Framework\TestCase;

final class LoyaltyCardValidationResultTest extends TestCase
{
    public function test_valid_result_exposes_only_the_approved_fields(): void
    {
        $this->assertSame([
            'valid' => true,
            'customer_name' => 'Ana Pérez',
            'card_status' => 'active',
        ], LoyaltyCardValidationResult::valid('Ana Pérez'));
    }

    public function test_invalid_result_is_uniform_and_has_no_customer_data(): void
    {
        $this->assertSame([
            'valid' => false,
            'customer_name' => null,
            'card_status' => null,
        ], LoyaltyCardValidationResult::invalid());
    }
}
