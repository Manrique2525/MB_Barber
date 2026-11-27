<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loyalty_programs', function (Blueprint $table): void {
            $table->unsignedSmallInteger('points_expiry_months')->default(12)->after('is_active');
            $table->string('points_rule_version', 20)->default('v1')->after('points_expiry_months');
            $table->unsignedBigInteger('points_rate_num')->nullable()->after('points_rule_version');
            $table->unsignedBigInteger('points_rate_den')->nullable()->after('points_rate_num');
        });
    }

    public function down(): void
    {
        Schema::table('loyalty_programs', function (Blueprint $table): void {
            $table->dropColumn([
                'points_expiry_months',
                'points_rule_version',
                'points_rate_num',
                'points_rate_den',
            ]);
        });
    }
};
