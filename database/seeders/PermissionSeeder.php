<?php

namespace Database\Seeders;

use App\Support\TenantProvisioner;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(TenantProvisioner::class)->ensurePermissions();
    }
}
