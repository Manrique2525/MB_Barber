<?php

namespace Tests\Unit\Loyalty;

use App\Services\Loyalty\LoyaltyCardService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class LoyaltyCardTokenTest extends TestCase
{
    public function test_token_is_opaque_hashed_and_hinted_without_exposing_the_hash(): void
    {
        $service = new LoyaltyCardService;
        $reflection = new ReflectionClass($service);

        $token = $this->invoke($reflection, $service, 'newToken');
        $hash = $this->invoke($reflection, $service, 'hash', $token);
        $hint = $this->invoke($reflection, $service, 'hint', $token);

        $this->assertMatchesRegularExpression('/^mbc_[A-Za-z0-9]{48}$/', $token);
        $this->assertSame(hash('sha256', $token), $hash);
        $this->assertSame(substr($token, -4), $hint);
        $this->assertNotSame($token, $hash);
        $this->assertStringNotContainsString($token, $hash);
    }

    /** @param array<int, mixed> $arguments */
    private function invoke(ReflectionClass $reflection, object $object, string $method, mixed ...$arguments): mixed
    {
        $invocation = $reflection->getMethod($method);

        return $invocation->invokeArgs($object, $arguments);
    }
}
