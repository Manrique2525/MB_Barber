<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barber_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id');
            $table->foreignId('service_id');
            $table->timestamps();

            $table->unique(['tenant_id', 'barber_id', 'service_id'], 'barber_services_tenant_barber_service_unique');
            $table->index(['tenant_id', 'barber_id'], 'barber_services_tenant_barber_index');
            $table->index(['tenant_id', 'service_id'], 'barber_services_tenant_service_index');

            $table->foreign(['tenant_id', 'barber_id'], 'barber_services_tenant_barber_fk')
                ->references(['tenant_id', 'id'])
                ->on('barbers')
                ->cascadeOnDelete();

            $table->foreign(['tenant_id', 'service_id'], 'barber_services_tenant_service_fk')
                ->references(['tenant_id', 'id'])
                ->on('services')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barber_services');
    }
};
