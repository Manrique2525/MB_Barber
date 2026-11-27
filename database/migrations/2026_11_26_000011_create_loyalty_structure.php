<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_programs', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('code', 40);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'code'], 'loyalty_programs_tenant_code_unique');
            $table->unique(['tenant_id', 'id'], 'loyalty_programs_tenant_id_id_unique');
            $table->index(['tenant_id', 'is_active'], 'loyalty_programs_tenant_active_index');
        });

        Schema::create('loyalty_cards', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('customer_id');
            $table->char('token_hash', 64)->unique();
            $table->string('token_hint', 8);
            $table->json('merged_customer_ids')->nullable();
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamp('rotated_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'customer_id'], 'loyalty_cards_tenant_customer_unique');
            $table->unique(['tenant_id', 'id'], 'loyalty_cards_tenant_id_id_unique');
            $table->foreign(['tenant_id', 'customer_id'], 'loyalty_cards_tenant_customer_fk')
                ->references(['tenant_id', 'id'])
                ->on('customers')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        Schema::create('loyalty_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('card_id');
            $table->unsignedBigInteger('program_id');
            $table->unsignedBigInteger('version')->default(0);
            $table->timestamps();

            $table->unique(['card_id', 'program_id'], 'loyalty_accounts_card_program_unique');
            $table->unique(['tenant_id', 'id'], 'loyalty_accounts_tenant_id_id_unique');
            $table->foreign(['tenant_id', 'card_id'], 'loyalty_accounts_tenant_card_fk')
                ->references(['tenant_id', 'id'])
                ->on('loyalty_cards')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreign(['tenant_id', 'program_id'], 'loyalty_accounts_tenant_program_fk')
                ->references(['tenant_id', 'id'])
                ->on('loyalty_programs')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        Schema::create('loyalty_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('account_id');
            $table->string('idempotency_key', 80);
            $table->integer('delta_points')->default(0);
            $table->integer('delta_visits')->default(0);
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('reason', 120);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['tenant_id', 'idempotency_key'], 'loyalty_ledger_tenant_idempotency_unique');
            $table->index(['tenant_id', 'account_id', 'created_at'], 'loyalty_ledger_account_created_index');
            $table->foreign(['tenant_id', 'account_id'], 'loyalty_ledger_tenant_account_fk')
                ->references(['tenant_id', 'id'])
                ->on('loyalty_accounts')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_ledger_entries');
        Schema::dropIfExists('loyalty_accounts');
        Schema::dropIfExists('loyalty_cards');
        Schema::dropIfExists('loyalty_programs');
    }
};
