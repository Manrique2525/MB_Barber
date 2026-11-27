<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barbers', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 255)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('avatar_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'is_active']);
            $table->index(['tenant_id', 'last_name', 'first_name']);

            $table->foreign(['tenant_id', 'user_id'], 'barbers_tenant_id_user_id_membership_foreign')
                ->references(['tenant_id', 'user_id'])
                ->on('tenant_memberships')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barbers');
    }
};
