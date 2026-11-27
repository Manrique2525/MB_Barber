<?php

namespace Tests\Unit;

use App\Support\AuditLogger;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class AuditLoggerSanitizationTest extends TestCase
{
    public function test_sanitize_removes_sensitive_keys_recursively(): void
    {
        $input = [
            'name' => 'Barbero Uno',
            'password' => 'secreto',
            'nested' => [
                'token' => 'abc123',
                'remember_token' => 'xyz',
                'detail' => 'visible',
                'deeper' => [
                    'authorization' => 'Bearer x',
                    'cookie' => 'sid',
                    'session' => 'id',
                    'credential' => 'c',
                    'secret' => 's',
                    'kept' => 10,
                ],
            ],
            'list' => ['safe', 1, null],
        ];

        $result = $this->sanitize($input);

        $this->assertSame('Barbero Uno', $result['name']);
        $this->assertArrayNotHasKey('password', $result);
        $this->assertArrayNotHasKey('token', $result['nested']);
        $this->assertArrayNotHasKey('remember_token', $result['nested']);
        $this->assertSame('visible', $result['nested']['detail']);
        $this->assertArrayNotHasKey('authorization', $result['nested']['deeper']);
        $this->assertArrayNotHasKey('cookie', $result['nested']['deeper']);
        $this->assertArrayNotHasKey('session', $result['nested']['deeper']);
        $this->assertArrayNotHasKey('credential', $result['nested']['deeper']);
        $this->assertArrayNotHasKey('secret', $result['nested']['deeper']);
        $this->assertSame(10, $result['nested']['deeper']['kept']);
        $this->assertSame(['safe', 1, null], $result['list']);
    }

    public function test_sanitize_discards_non_scalar_and_non_array_values(): void
    {
        $object = (object) ['foo' => 'bar'];
        $input = [
            'ok_string' => 'texto',
            'ok_int' => 3,
            'ok_bool' => false,
            'ok_null' => null,
            'object' => $object,
            'nested' => [
                'resource_like' => $object,
                'kept' => 'sí',
            ],
        ];

        $result = $this->sanitize($input);

        $this->assertSame('texto', $result['ok_string']);
        $this->assertSame(3, $result['ok_int']);
        $this->assertFalse($result['ok_bool']);
        $this->assertNull($result['ok_null']);
        $this->assertArrayNotHasKey('object', $result);
        $this->assertArrayNotHasKey('resource_like', $result['nested']);
        $this->assertSame('sí', $result['nested']['kept']);
    }

    public function test_sanitize_limits_depth(): void
    {
        $input = ['a' => ['b' => ['c' => ['d' => ['e' => ['f' => 'profundo']]]]]];

        $result = $this->sanitize($input);

        $this->assertIsArray($result);
        $this->assertArrayNotHasKey('f', $result);
        $this->assertSame([], $result);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function sanitize(array $data): array
    {
        $ref = new ReflectionClass(AuditLogger::class);
        $method = $ref->getMethod('sanitize');
        $method->setAccessible(true);

        /** @var array<string, mixed> $result */
        $result = $method->invoke(null, $data);

        return $result;
    }
}
