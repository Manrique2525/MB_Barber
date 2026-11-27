<?php

namespace App\Console\Commands;

use App\Support\TenantProvisioner;
use Illuminate\Console\Command;

class SyncAuditViewPermission extends Command
{
    protected $signature = 'mb:permissions:sync-audit-view';

    protected $description = 'Incorpora de forma idempotente el permiso audit.view a roles autorizados en tenants existentes.';

    public function handle(TenantProvisioner $provisioner): int
    {
        $result = $provisioner->syncAuditViewPermission();

        $this->info('Permiso audit.view asegurado.');
        $this->line('Permiso creado: '.($result['permission_created'] ? 'sí' : 'no'));
        $this->line('Roles actualizados: '.$result['roles_updated']);

        return self::SUCCESS;
    }
}
