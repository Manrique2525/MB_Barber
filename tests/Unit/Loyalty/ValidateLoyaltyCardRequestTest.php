<?php

namespace Tests\Unit\Loyalty;

use App\Http\Requests\App\ValidateLoyaltyCardRequest;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class ValidateLoyaltyCardRequestTest extends TestCase
{
    public function test_token_is_read_only_from_the_request_body(): void
    {
        $request = ValidateLoyaltyCardRequest::create(
            '/app/acme/loyalty-card/validate?token=mbc_from_query',
            'POST',
            ['token' => 'mbc_from_body'],
        );

        $this->assertSame('mbc_from_body', $this->bodyToken($request));
    }

    public function test_query_token_is_ignored_when_body_is_absent(): void
    {
        $request = ValidateLoyaltyCardRequest::create(
            '/app/acme/loyalty-card/validate?token=mbc_from_query',
            'POST',
        );

        $this->assertNull($this->bodyToken($request));
    }

    public function test_json_body_token_is_supported(): void
    {
        $request = ValidateLoyaltyCardRequest::create(
            '/app/acme/loyalty-card/validate',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['token' => 'mbc_from_json']),
        );

        $this->assertSame('mbc_from_json', $this->bodyToken($request));
    }

    private function bodyToken(ValidateLoyaltyCardRequest $request): ?string
    {
        $method = (new ReflectionClass($request))->getMethod('bodyToken');

        return $method->invoke($request);
    }
}
