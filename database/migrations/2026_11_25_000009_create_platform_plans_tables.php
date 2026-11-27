<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 100)->unique();
            $table->string('key', 80)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by_platform_admin_id')
                ->nullable()
                ->constrained('platform_admins')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 100)->unique();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('summary', 160);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('published_scope', 40)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by_platform_admin_id')
                ->nullable()
                ->constrained('platform_admins')
                ->nullOnDelete();
            $table->foreignId('published_by_platform_admin_id')
                ->nullable()
                ->constrained('platform_admins')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['plan_id', 'version']);
            $table->index(['plan_id', 'status']);
            $table->index(['plan_id', 'published_at']);
            $table->index(['status', 'published_at']);
        });

        Schema::create('plan_change_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 100)->unique();
            $table->foreignId('plan_version_id')->constrained('plan_versions')->cascadeOnDelete();
            $table->string('scope', 40);
            $table->timestamp('effective_at')->nullable();
            $table->text('notes');
            $table->foreignId('created_by_platform_admin_id')
                ->nullable()
                ->constrained('platform_admins')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique('plan_version_id');
            $table->index(['scope', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_change_applications');
        Schema::dropIfExists('plan_versions');
        Schema::dropIfExists('plans');
    }
};
