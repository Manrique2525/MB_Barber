<?php

use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_permissions', function (Blueprint $table): void {
            $table->string('slug', 100)->primary();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_admin_permission', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_admin_id')->constrained('platform_admins')->cascadeOnDelete();
            $table->string('permission', 100)->constrained('platform_permissions', 'slug')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['platform_admin_id', 'permission']);
        });

        $now = now();

        foreach (PlatformPermissionCatalog::definitions() as $slug => $definition) {
            DB::table('platform_permissions')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_admin_permission');
        Schema::dropIfExists('platform_permissions');
    }
};
