<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actor_platform_admin_id')->nullable()->constrained('platform_admins')->nullOnDelete();
            $table->string('actor_role', 50)->nullable();
            $table->string('action', 100);
            $table->string('module', 100);
            $table->string('result', 30);
            $table->string('entity_type', 150)->nullable();
            $table->string('entity_id', 100)->nullable();
            $table->string('request_id', 100)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('session_fingerprint', 100)->nullable();
            $table->json('context')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['action', 'created_at']);
            $table->index(['module', 'created_at']);
            $table->index(['result', 'created_at']);
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['actor_platform_admin_id', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
            $table->index('request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_audit_logs');
    }
};
