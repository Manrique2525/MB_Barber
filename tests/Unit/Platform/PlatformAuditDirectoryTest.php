<?php

namespace Tests\Unit\Platform;

use App\Support\Platform\PlatformAuditDirectory;
use PHPUnit\Framework\TestCase;

final class PlatformAuditDirectoryTest extends TestCase
{
    public function test_only_allowlisted_details_are_returned(): void
    {
        $details = PlatformAuditDirectory::safeDetails(
            [
                'role' => 'super_admin',
                'permissions' => ['platform.audit.view'],
                'status' => 'active',
                'email' => 'secreto@example.com',
                'password' => 'no-debe-aparecer',
            ],
            ['name' => 'Administrador anterior'],
            ['public_id' => '01JQF4Z8Q8QZ8QZ8QZ8QZ8QZ8Q'],
        );

        $this->assertSame([
            ['label' => 'Rol', 'value' => 'super_admin', 'source' => 'Contexto'],
            ['label' => 'Permisos', 'value' => 'platform.audit.view', 'source' => 'Contexto'],
            ['label' => 'Estado', 'value' => 'active', 'source' => 'Contexto'],
            ['label' => 'Nombre', 'value' => 'Administrador anterior', 'source' => 'Estado anterior'],
            ['label' => 'Identificador público', 'value' => '01JQF4Z8Q8QZ8QZ8QZ8QZ8QZ8Q', 'source' => 'Estado posterior'],
        ], $details);
    }

    public function test_sensitive_and_free_text_details_are_ignored(): void
    {
        $details = PlatformAuditDirectory::safeDetails(
            [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Navigator',
                'session_fingerprint' => 'huella',
                'request_id' => 'solicitud',
                'token' => 'token-secreto',
                'secret' => 'secreto',
                'reason' => 'texto libre del administrador',
                'context' => ['password' => 'clave'],
            ],
            null,
            null,
        );

        $this->assertSame([], $details);
    }

    public function test_organization_context_details_are_returned(): void
    {
        $details = PlatformAuditDirectory::safeDetails(
            [
                'changed_fields' => ['timezone'],
                'tenant' => [
                    'name' => 'Acme',
                    'slug' => 'acme',
                ],
            ],
            ['timezone' => 'America/Mexico_City'],
            ['timezone' => 'UTC'],
        );

        $this->assertContains(['label' => 'Organización', 'value' => 'Acme', 'source' => 'Contexto'], $details);
        $this->assertContains(['label' => 'Organización', 'value' => 'acme', 'source' => 'Contexto'], $details);
    }

    public function test_details_are_limited_and_ordered(): void
    {
        $details = PlatformAuditDirectory::safeDetails(
            [
                'role' => 'super_admin',
                'status' => 'active',
                'name' => 'Uno',
                'slug' => 'dos',
                'public_id' => 'tres',
                'permissions' => ['cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'],
            ],
            ['status' => 'diez'],
            ['name' => 'once'],
        );

        $this->assertCount(8, $details);
        $this->assertSame('Rol', $details[0]['label']);
        $this->assertSame('Permisos', $details[7]['label']);
        $this->assertSame('seis', $details[7]['value']);
    }
}
