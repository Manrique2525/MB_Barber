<?php

namespace Tests\Unit\Platform;

use App\Support\AuditContextSanitizer;
use PHPUnit\Framework\TestCase;

final class AuditContextSanitizerTest extends TestCase
{
    public function test_sensitive_keys_are_removed_recursively(): void
    {
        $sanitized = AuditContextSanitizer::sanitize([
            'reason' => 'rate_limit',
            'password' => 'secreto',
            'nested' => [
                'token' => 'abc',
                'token_hash' => 'hash-abc',
                'hint' => 'ABC1',
                'qr_data_url' => 'data:image/png;base64,abc',
                'approval_reference' => 'AUT-123',
            ],
        ]);

        $this->assertSame('rate_limit', $sanitized['reason']);
        $this->assertArrayNotHasKey('password', $sanitized);
        $this->assertArrayNotHasKey('token', $sanitized['nested']);
        $this->assertArrayNotHasKey('token_hash', $sanitized['nested']);
        $this->assertArrayNotHasKey('hint', $sanitized['nested']);
        $this->assertArrayNotHasKey('qr_data_url', $sanitized['nested']);
        $this->assertSame('AUT-123', $sanitized['nested']['approval_reference']);
    }

    public function test_non_scalar_values_are_discarded_and_depth_is_limited(): void
    {
        $sanitized = AuditContextSanitizer::sanitize([
            'object' => (object) ['value' => 1],
            'number' => 7,
            'deep' => ['a' => ['b' => ['c' => ['d' => ['e' => 'too-deep']]]]],
        ]);

        $this->assertArrayNotHasKey('object', $sanitized);
        $this->assertSame(7, $sanitized['number']);
        $this->assertArrayNotHasKey('deep', $sanitized);
    }
}
