<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('barber_id');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('created_by_type', 30)->nullable();
            $table->string('source', 30);
            $table->string('status', 30);
            $table->dateTime('start_at_utc', 6);
            $table->dateTime('end_at_utc', 6);
            $table->dateTime('occupied_start_at_utc', 6);
            $table->dateTime('occupied_end_at_utc', 6);
            $table->string('local_timezone', 64);
            $table->unsignedSmallInteger('total_duration_minutes');
            $table->unsignedSmallInteger('total_buffer_before_minutes')->default(0);
            $table->unsignedSmallInteger('total_buffer_after_minutes')->default(0);
            $table->unsignedBigInteger('total_price_minor')->default(0);
            $table->char('currency_code', 3);
            $table->text('notes')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->dateTime('cancelled_at_utc', 6)->nullable();
            $table->dateTime('no_show_at_utc', 6)->nullable();
            $table->dateTime('completed_at_utc', 6)->nullable();
            $table->dateTime('confirmed_at_utc', 6)->nullable();
            $table->dateTime('checked_in_at_utc', 6)->nullable();
            $table->dateTime('in_service_at_utc', 6)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'barber_id', 'occupied_start_at_utc', 'occupied_end_at_utc'], 'appointments_barber_occupancy_idx');
            $table->index(['tenant_id', 'branch_id', 'start_at_utc'], 'appointments_branch_start_idx');
            $table->index(['tenant_id', 'status', 'start_at_utc'], 'appointments_status_start_idx');
            $table->unique(['tenant_id', 'id'], 'appointments_tenant_id_id_unique');
            $table->index(['tenant_id', 'customer_id', 'start_at_utc'], 'appointments_customer_start_idx');

            $table->foreign(['tenant_id', 'branch_id'], 'appointments_tenant_branch_fk')
                ->references(['tenant_id', 'id'])
                ->on('branches')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'barber_id'], 'appointments_tenant_barber_fk')
                ->references(['tenant_id', 'id'])
                ->on('barbers')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'customer_id'], 'appointments_tenant_customer_fk')
                ->references(['tenant_id', 'id'])
                ->on('customers')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
