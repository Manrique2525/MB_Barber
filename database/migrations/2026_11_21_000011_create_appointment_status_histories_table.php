<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('changed_by_type', 30)->nullable();
            $table->string('reason', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->dateTime('created_at', 6)->useCurrent();

            $table->index(['tenant_id', 'appointment_id', 'created_at'], 'appointment_status_histories_appointment_created_idx');
            $table->index(['tenant_id', 'to_status', 'created_at'], 'appointment_status_histories_status_created_idx');

            $table->foreign(['tenant_id', 'appointment_id'], 'appointment_status_histories_tenant_appointment_fk')
                ->references(['tenant_id', 'id'])
                ->on('appointments')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_status_histories');
    }
};
