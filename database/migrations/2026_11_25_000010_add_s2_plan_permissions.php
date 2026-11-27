<?php

use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = PlatformPermissionCatalog::definitions();
        $now = now();

        foreach ([
            PlatformPermissionCatalog::PLANS_VIEW,
            PlatformPermissionCatalog::PLANS_MANAGE,
            PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
        ] as $slug) {
            DB::table('platform_permissions')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => $definitions[$slug]['name'],
                    'description' => $definitions[$slug]['description'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    public function down(): void
    {
        DB::table('platform_permissions')
            ->whereIn('slug', [
                PlatformPermissionCatalog::PLANS_VIEW,
                PlatformPermissionCatalog::PLANS_MANAGE,
                PlatformPermissionCatalog::PLAN_VERSIONS_PUBLISH,
            ])
            ->delete();
    }
};
