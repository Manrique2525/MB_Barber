<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barber_booking_locks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'barber_id'], 'barber_booking_locks_tenant_barber_unique');

            $table->foreign(['tenant_id', 'barber_id'], 'barber_booking_locks_tenant_barber_fk')
                ->references(['tenant_id', 'id'])
                ->on('barbers')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barber_booking_locks');
    }
};
