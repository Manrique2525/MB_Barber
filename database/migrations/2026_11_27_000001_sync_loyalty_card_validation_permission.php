<?php

use App\Support\TenantProvisioner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(TenantProvisioner::class)->syncLoyaltyCardValidationPermission();
    }

    public function down(): void {}
};
