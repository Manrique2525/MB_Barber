<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Support\EmailNormalizer;
use App\Support\PhoneNormalizer;
use App\Support\TenantContext;
use App\Support\TenantProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Stage2IntegrationSeeder extends Seeder
{
    public function run(): void
    {
        $this->guardEnvironment();
        $this->guardConnection();

        $provisioner = app(TenantProvisioner::class);
        $provisioner->ensurePermissions();

        $alfa = $this->ensureTenant($provisioner, 'Barber?a Alfa', 'alfa');
        $beta = $this->ensureTenant($provisioner, 'Barber?a Beta', 'beta');

        $this->seedTenantData($alfa, 'alfa');
        $this->seedTenantData($beta, 'beta');
    }

    private function guardEnvironment(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Stage2IntegrationSeeder no puede ejecutarse en producci?n.');
        }
    }

    private function guardConnection(): void
    {
        $connection = DB::connection();
        $name = $connection->getDatabaseName();
        $port = (int) $connection->getConfig('port');
        $expectedDb = 'mb_barber_stage2_integration';
        $expectedPort = (int) (env('DOCKER_MYSQL_PORT', 3310));

        if ($name !== $expectedDb || $port !== $expectedPort) {
            throw new RuntimeException(
                "Conexi?n no autorizada para Stage2IntegrationSeeder. Esperado {$expectedDb}:{$expectedPort}, actual {$name}:{$port}."
            );
        }
    }

    private function ensureTenant(TenantProvisioner $provisioner, string $name, string $slug): Tenant
    {
        $tenant = Tenant::query()->where('slug', $slug)->first();
        if ($tenant) {
            $provisioner->ensurePermissions();
            $provisioner->provisionRoles($tenant);
            if ($tenant->name !== $name) {
                $tenant->name = $name;
                $tenant->save();
            }

            return $tenant;
        }

        return $provisioner->provision($name, $slug);
    }

    private function seedTenantData(Tenant $tenant, string $key): void
    {
        $context = app(TenantContext::class);
        $previousTenant = $context->tenant();
        $context->setTenant($tenant);
        try {
            $this->seedBranches($tenant, $key);
            $this->seedServices($tenant, $key);
            $this->seedCustomers($tenant, $key);
            $this->seedBarbers($tenant, $key);
        } finally {
            if ($previousTenant) {
                $context->setTenant($previousTenant);
            } else {
                $context->clear();
            }
        }
    }

    private function seedBranches(Tenant $tenant, string $key): void
    {
        $rows = $key === 'alfa'
            ? [['name' => 'Sucursal Centro Alfa', 'address' => 'Av. Central 100', 'phone' => '5550001001']]
            : [['name' => 'Sucursal Centro Beta', 'address' => 'Av. Beta 200', 'phone' => '5550002001']];

        foreach ($rows as $row) {
            Branch::query()->withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $row['name']],
                ['address' => $row['address'], 'phone' => $row['phone'], 'is_active' => true]
            );
        }
    }

    private function seedServices(Tenant $tenant, string $key): void
    {
        $rows = $key === 'alfa'
            ? [['name' => 'Corte cl?sico QA-ENTREGA-2.9', 'duration_minutes' => 30, 'price_minor' => 15000, 'description' => 'Servicio demo Alfa']]
            : [['name' => 'Corte beta QA-ENTREGA-2.9', 'duration_minutes' => 30, 'price_minor' => 16000, 'description' => 'Servicio demo Beta']];

        foreach ($rows as $row) {
            Service::query()->withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $row['name']],
                $row + ['tax_included' => true, 'is_active' => true]
            );
        }
    }

    private function seedCustomers(Tenant $tenant, string $key): void
    {
        $rows = $key === 'alfa'
            ? [['first_name' => 'Ana', 'last_name' => 'L?pez QA-ENTREGA-2.9', 'email' => 'ana.qa29.alfa@demo.test', 'phone' => '5551111001']]
            : [['first_name' => 'Beto', 'last_name' => 'Ruiz QA-ENTREGA-2.9', 'email' => 'beto.qa29.beta@demo.test', 'phone' => '5552222001']];

        foreach ($rows as $row) {
            $email = EmailNormalizer::normalizeOrNull($row['email']);
            $phone = $row['phone'];
            Customer::query()->withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenant->id, 'email_normalized' => $email],
                [
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'email' => $email,
                    'phone' => $phone,
                    'phone_e164' => PhoneNormalizer::toE164($phone),
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedBarbers(Tenant $tenant, string $key): void
    {
        $rows = $key === 'alfa'
            ? [['first_name' => 'Luis', 'last_name' => 'P?rez QA-ENTREGA-2.9', 'email' => 'luis.qa29.alfa@demo.test', 'phone' => '5553333001']]
            : [['first_name' => 'Mario', 'last_name' => 'D?az QA-ENTREGA-2.9', 'email' => 'mario.qa29.beta@demo.test', 'phone' => '5554444001']];

        foreach ($rows as $row) {
            Barber::query()->withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenant->id, 'email' => $row['email']],
                $row + ['is_active' => true]
            );
        }
    }
}
