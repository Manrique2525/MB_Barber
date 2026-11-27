<?php

use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $definition = PlatformPermissionCatalog::definitions()[PlatformPermissionCatalog::ORGANIZATIONS_MANAGE];
        $now = now();

        DB::table('platform_permissions')->updateOrInsert(
            ['slug' => PlatformPermissionCatalog::ORGANIZATIONS_MANAGE],
            [
                'name' => $definition['name'],
                'description' => $definition['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    public function down(): void
    {
        DB::table('platform_permissions')
            ->where('slug', PlatformPermissionCatalog::ORGANIZATIONS_MANAGE)
            ->delete();
    }
};
