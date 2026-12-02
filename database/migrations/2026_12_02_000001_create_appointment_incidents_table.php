<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_incidents', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('appointment_id');
            $table->foreignId('reported_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->string('status', 20)->default('open');
            $table->text('description');
            $table->text('resolution_note')->nullable();
            $table->dateTime('resolved_at_utc', 6)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'created_at'], 'appointment_incidents_status_created_idx');
            $table->index(['tenant_id', 'appointment_id', 'created_at'], 'appointment_incidents_appointment_created_idx');
            $table->index(['tenant_id', 'resolved_at_utc'], 'appointment_incidents_resolved_idx');

            $table->foreign(['tenant_id', 'appointment_id'], 'appointment_incidents_tenant_appointment_fk')
                ->references(['tenant_id', 'id'])
                ->on('appointments')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_incidents');
    }
};
