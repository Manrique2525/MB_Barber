<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_point_lots', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('ledger_entry_id');
            $table->integer('original_points');
            $table->integer('remaining_points');
            $table->string('status', 20)->default('available');
            $table->timestamp('earned_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id'], 'loyalty_point_lots_tenant_id_unique');
            $table->unique(['tenant_id', 'ledger_entry_id'], 'loyalty_point_lots_tenant_entry_unique');
            $table->index(['tenant_id', 'account_id', 'status', 'expires_at'], 'loyalty_point_lots_account_status_expiry_index');
            $table->index(['tenant_id', 'status', 'expires_at'], 'loyalty_point_lots_tenant_status_expiry_index');

            $table->foreign(['tenant_id', 'account_id'], 'loyalty_point_lots_tenant_account_fk')
                ->references(['tenant_id', 'id'])
                ->on('loyalty_accounts')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'ledger_entry_id'], 'loyalty_point_lots_tenant_entry_fk')
                ->references(['tenant_id', 'id'])
                ->on('loyalty_ledger_entries')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_point_lots');
    }
};
