<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('scope_key')->virtualAs('COALESCE(branch_id, 0)');
            $table->unsignedSmallInteger('slot_interval_minutes')->default(15);
            $table->unsignedInteger('min_booking_notice_minutes')->default(120);
            $table->unsignedSmallInteger('max_booking_horizon_days')->default(60);
            $table->unsignedInteger('cancellation_window_minutes')->default(120);
            $table->unsignedInteger('no_show_tolerance_minutes')->default(15);
            $table->boolean('allow_public_booking')->default(false);
            $table->string('default_assignment_mode', 20)->default('manual');
            $table->boolean('allow_midnight_crossing')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'scope_key'], 'booking_settings_tenant_scope_unique');
            $table->index(['tenant_id', 'branch_id', 'is_active'], 'booking_settings_tenant_branch_active_idx');

            $table->foreign(['tenant_id', 'branch_id'], 'booking_settings_tenant_branch_fk')
                ->references(['tenant_id', 'id'])
                ->on('branches')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_settings');
    }
};
