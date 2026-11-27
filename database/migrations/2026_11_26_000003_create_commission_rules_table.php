<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('public_id', 26)->unique();
            $table->string('target_type', 20);
            $table->foreignId('barber_id')->nullable();
            $table->foreignId('service_id')->nullable();
            $table->string('calculation_type', 20);
            $table->unsignedBigInteger('fixed_amount_minor')->nullable();
            $table->unsignedInteger('rate_bps')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'target_type', 'is_active'], 'commission_rules_tenant_target_active_index');
            $table->index(['tenant_id', 'barber_id'], 'commission_rules_tenant_barber_index');
            $table->index(['tenant_id', 'service_id'], 'commission_rules_tenant_service_index');

            $table->foreign(['tenant_id', 'barber_id'], 'commission_rules_tenant_barber_fk')
                ->references(['tenant_id', 'id'])
                ->on('barbers')
                ->cascadeOnDelete();

            $table->foreign(['tenant_id', 'service_id'], 'commission_rules_tenant_service_fk')
                ->references(['tenant_id', 'id'])
                ->on('services')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
