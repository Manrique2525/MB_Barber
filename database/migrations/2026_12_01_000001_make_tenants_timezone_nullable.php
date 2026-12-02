<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('timezone', 64)->nullable()->default('UTC')->change();
        });
    }

    public function down(): void
    {
        DB::table('tenants')->whereNull('timezone')->update(['timezone' => 'UTC']);

        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('timezone', 64)->nullable(false)->default('UTC')->change();
        });
    }
};
