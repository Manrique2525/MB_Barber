<?php

namespace Tests\Unit\Platform;

use App\Support\Platform\PlatformOrganizationDetails;
use PHPUnit\Framework\TestCase;

final class PlatformOrganizationDetailsTest extends TestCase
{
    public function test_single_owner_is_available(): void
    {
        $this->assertSame([
            'available' => true,
            'name' => 'Ana López',
            'email' => 'ana@example.com',
            'reason' => null,
        ], PlatformOrganizationDetails::ownerState([
            ['name' => 'Ana López', 'email' => 'ana@example.com'],
        ]));
    }

    public function test_missing_owner_is_not_available(): void
    {
        $state = PlatformOrganizationDetails::ownerState([]);

        $this->assertFalse($state['available']);
        $this->assertNull($state['name']);
        $this->assertNull($state['email']);
        $this->assertSame('No hay un propietario activo con el rol existente.', $state['reason']);
    }

    public function test_ambiguous_owner_is_not_available(): void
    {
        $state = PlatformOrganizationDetails::ownerState([
            ['name' => 'Ana López', 'email' => 'ana@example.com'],
            ['name' => 'Bruno Pérez', 'email' => 'bruno@example.com'],
        ]);

        $this->assertFalse($state['available']);
        $this->assertNull($state['name']);
        $this->assertNull($state['email']);
        $this->assertSame(
            'Hay más de un propietario activo; no se muestra una elección arbitraria.',
            $state['reason'],
        );
    }
}
