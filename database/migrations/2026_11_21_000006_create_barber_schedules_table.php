<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barber_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time_local');
            $table->time('end_time_local');
            $table->boolean('crosses_midnight')->default(false);
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'barber_id', 'day_of_week', 'is_active'], 'barber_schedules_barber_day_active_idx');
            $table->index(['tenant_id', 'branch_id', 'day_of_week', 'is_active'], 'barber_schedules_branch_day_active_idx');

            $table->foreign(['tenant_id', 'branch_id'], 'barber_schedules_tenant_branch_fk')
                ->references(['tenant_id', 'id'])
                ->on('branches')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign(['tenant_id', 'barber_id'], 'barber_schedules_tenant_barber_fk')
                ->references(['tenant_id', 'id'])
                ->on('barbers')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barber_schedules');
    }
};
