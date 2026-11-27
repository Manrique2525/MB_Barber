<?php

namespace Tests\Unit\Commissions;

use App\Services\Commissions\CommissionPriorityNotApprovedException;
use App\Services\Commissions\CommissionRuleResolver;
use Tests\TestCase;

class CommissionRuleResolverTest extends TestCase
{
    public function test_resolution_stays_blocked_until_priority_is_approved(): void
    {
        $resolver = new CommissionRuleResolver;

        $this->assertFalse($resolver->isAvailable());

        $this->expectException(CommissionPriorityNotApprovedException::class);
        $this->expectExceptionMessage('D-04');

        $resolver->resolve(['barber-rule', 'service-rule']);
    }
}
