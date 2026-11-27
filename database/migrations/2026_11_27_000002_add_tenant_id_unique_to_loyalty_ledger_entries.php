<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loyalty_ledger_entries', function (Blueprint $table): void {
            $table->unique(['tenant_id', 'id'], 'loyalty_ledger_tenant_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('loyalty_ledger_entries', function (Blueprint $table): void {
            $table->dropUnique('loyalty_ledger_tenant_id_unique');
        });
    }
};
