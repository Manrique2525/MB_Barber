<?php

namespace Tests\Unit\Platform;

use App\Support\Platform\PlatformAdminDirectory;
use Tests\TestCase;

final class PlatformAdminDirectoryTest extends TestCase
{
    public function test_reference_is_opaque_stable_and_distinct(): void
    {
        $first = PlatformAdminDirectory::reference(12345);
        $second = PlatformAdminDirectory::reference(12346);

        $this->assertStringStartsWith('adm_', $first);
        $this->assertSame(36, strlen($first));
        $this->assertSame($first, PlatformAdminDirectory::reference(12345));
        $this->assertNotSame($first, $second);
    }

    public function test_malformed_references_are_rejected_without_lookup(): void
    {
        $this->assertNull(PlatformAdminDirectory::resolve(''));
        $this->assertNull(PlatformAdminDirectory::resolve('12345'));
        $this->assertNull(PlatformAdminDirectory::resolve('adm_xyz'));
    }

    public function test_status_labels_match_real_platform_admin_statuses(): void
    {
        $this->assertSame([
            'active' => 'Activo',
            'suspended' => 'Suspendido',
            'revoked' => 'Revocado',
        ], PlatformAdminDirectory::STATUS_LABELS);
    }
}
