<?php

use App\Support\TenantProvisioner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(TenantProvisioner::class)->syncAuditViewPermission();
    }

    public function down(): void
    {
        // No se revoca automáticamente: la asignación puede ser intencional en entornos ya configurados.
    }
};
