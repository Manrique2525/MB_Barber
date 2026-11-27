<?php

use App\Support\TenantProvisioner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(TenantProvisioner::class)->syncAgendaPermissions();
    }

    public function down(): void
    {
        // No se revoca automáticamente: permisos/roles pueden estar en uso en tenants existentes.
    }
};
