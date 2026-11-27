<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('service_name_snapshot', 120);
            $table->unsignedSmallInteger('duration_minutes_snapshot');
            $table->unsignedBigInteger('price_minor_snapshot')->default(0);
            $table->boolean('tax_included_snapshot')->default(true);
            $table->unsignedSmallInteger('buffer_before_minutes_snapshot')->default(0);
            $table->unsignedSmallInteger('buffer_after_minutes_snapshot')->default(0);
            $table->timestamps();

            $table->unique(['appointment_id', 'sort_order'], 'appointment_services_order_unique');
            $table->index(['tenant_id', 'appointment_id'], 'appointment_services_tenant_appointment_idx');

            $table->foreign(['tenant_id', 'appointment_id'], 'appointment_services_tenant_appointment_fk')
                ->references(['tenant_id', 'id'])
                ->on('appointments')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign(['tenant_id', 'service_id'], 'appointment_services_tenant_service_fk')
                ->references(['tenant_id', 'id'])
                ->on('services')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_services');
    }
};
