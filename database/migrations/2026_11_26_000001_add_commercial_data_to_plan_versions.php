<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_versions', function (Blueprint $table): void {
            $table->unsignedBigInteger('monthly_price_minor')->nullable()->after('notes');
            $table->unsignedBigInteger('annual_price_minor')->nullable()->after('monthly_price_minor');
            $table->string('currency_code', 3)->nullable()->after('annual_price_minor');
            $table->string('billing_period', 20)->nullable()->after('currency_code');
        });

        Schema::create('plan_version_limits', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 100)->unique();
            $table->foreignId('plan_version_id')->constrained('plan_versions')->cascadeOnDelete();
            $table->string('feature_key', 60);
            $table->unsignedBigInteger('limit_value');
            $table->string('limit_unit', 80);
            $table->string('enforcement', 10);
            $table->timestamps();

            $table->unique(['plan_version_id', 'feature_key']);
            $table->index(['feature_key', 'enforcement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_version_limits');

        Schema::table('plan_versions', function (Blueprint $table): void {
            $table->dropColumn([
                'monthly_price_minor',
                'annual_price_minor',
                'currency_code',
                'billing_period',
            ]);
        });
    }
};
