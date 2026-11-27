<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barber_time_offs', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->dateTime('start_at_utc', 6);
            $table->dateTime('end_at_utc', 6);
            $table->string('local_timezone', 64);
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'barber_id', 'start_at_utc', 'end_at_utc'], 'barber_time_offs_barber_range_idx');
            $table->index(['tenant_id', 'branch_id', 'start_at_utc'], 'barber_time_offs_branch_start_idx');

            $table->foreign(['tenant_id', 'branch_id'], 'barber_time_offs_tenant_branch_fk')
                ->references(['tenant_id', 'id'])
                ->on('branches')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreign(['tenant_id', 'barber_id'], 'barber_time_offs_tenant_barber_fk')
                ->references(['tenant_id', 'id'])
                ->on('barbers')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barber_time_offs');
    }
};
