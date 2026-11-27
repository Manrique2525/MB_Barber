<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\EmailNormalizer;
use App\Support\TenantProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class LocalDemoUsersSeeder extends Seeder
{
    /** @var list<array{role:string,tenant:string,email:string,name:string}> */
    private const DEMO_USERS = [
        ['role' => 'owner', 'tenant' => 'alfa', 'email' => 'owner@demo.test', 'name' => 'Owner Demo'],
        ['role' => 'admin', 'tenant' => 'alfa', 'email' => 'admin@demo.test', 'name' => 'Admin Demo'],
        ['role' => 'staff', 'tenant' => 'alfa', 'email' => 'staff@demo.test', 'name' => 'Staff Demo'],
        ['role' => 'owner', 'tenant' => 'beta', 'email' => 'owner@beta.test', 'name' => 'Owner Beta'],
    ];

    public function run(): void
    {
        $this->guardEnvironment();
        $this->guardConnection();

        $tenants = Tenant::query()
            ->whereIn('slug', ['alfa', 'beta'])
            ->get()
            ->keyBy('slug');

        foreach (['alfa', 'beta'] as $slug) {
            if (! $tenants->has($slug)) {
                throw new RuntimeException("No existe el tenant demo requerido: {$slug}.");
            }
        }

        $provisioner = app(TenantProvisioner::class);
        $provisioner->ensurePermissions();

        $rows = [];
        $generatedAt = now()->toIso8601String();

        DB::transaction(function () use ($tenants, &$rows, $generatedAt): void {
            foreach (self::DEMO_USERS as $spec) {
                $tenant = $tenants->get($spec['tenant']);
                // Roles ya provisionados; no crear ni modificar roles/membresías fuera del conjunto demo.

                $role = Role::query()
                    ->withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->where('slug', $spec['role'])
                    ->first();

                if (! $role) {
                    throw new RuntimeException("No existe el rol {$spec['role']} para tenant {$tenant->slug}.");
                }

                $email = EmailNormalizer::normalize($spec['email']);
                $password = $this->demoPassword();

                $user = User::query()->firstWhere('email_normalized', $email);
                if (! $user) {
                    $user = new User;
                    $user->email = $email;
                    $user->email_normalized = $email;
                    $user->forceFill(['email_verified_at' => now()]);
                }

                $user->name = $spec['name'];
                $user->email = $email;
                $user->email_normalized = $email;
                $user->password = Hash::make($password);
                if (! $user->email_verified_at) {
                    $user->forceFill(['email_verified_at' => now()]);
                }
                $user->save();

                TenantMembership::query()
                    ->withoutGlobalScope('tenant')
                    ->updateOrCreate(
                        ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                        ['role_id' => $role->id, 'is_active' => true]
                    );

                $rows[] = [
                    'role' => $spec['role'],
                    'tenant_name' => $tenant->name,
                    'tenant_slug' => $tenant->slug,
                    'email' => $email,
                    'password' => $password,
                    'generated_at' => $generatedAt,
                ];
            }
        });

        $this->writeCredentialsFile($rows, $generatedAt);
    }

    private function guardEnvironment(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('LocalDemoUsersSeeder no puede ejecutarse en producción.');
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
                "Conexión no autorizada para LocalDemoUsersSeeder. Esperado {$expectedDb}:{$expectedPort}, actual {$name}:{$port}."
            );
        }
    }

    private function demoPassword(): string
    {
        return '123456789';
    }

    /** @param list<array{role:string,tenant_name:string,tenant_slug:string,email:string,password:string,generated_at:string}> $rows */
    private function writeCredentialsFile(array $rows, string $generatedAt): void
    {
        $dir = storage_path('app/local');
        if (! is_dir($dir)) {
            if (! mkdir($dir, 0775, true) && ! is_dir($dir)) {
                throw new RuntimeException("No se pudo crear el directorio: {$dir}");
            }
        }

        $path = $dir.DIRECTORY_SEPARATOR.'ACCESOS-LOCALES.md';
        $lines = [];
        $lines[] = '# Accesos locales — MB Barber';
        $lines[] = '';
        $lines[] = '> Archivo local de desarrollo. No versionar. No usar en producción.';
        $lines[] = '> Generado por `Database\\Seeders\\LocalDemoUsersSeeder`.';
        $lines[] = '> Contraseña fija compartida por usuarios de prueba locales: 123456789.';
        $lines[] = '';
        $lines[] = '- Generado: '.$generatedAt;
        $lines[] = '- Entorno: '.app()->environment();
        $lines[] = '- Base: '.DB::connection()->getDatabaseName();
        $lines[] = '- Puerto: '.DB::connection()->getConfig('port');
        $lines[] = '';
        $lines[] = '| Rol | Barbería | Usuario | Contraseña |';
        $lines[] = '|---|---|---|---|';
        foreach ($rows as $row) {
            $role = ucfirst($row['role']);
            $lines[] = "| {$role} | {$row['tenant_name']} | {$row['email']} | {$row['password']} |";
        }
        $lines[] = '';
        $lines[] = '## Notas';
        $lines[] = '';
        $lines[] = '- Cuentas sintéticas para validación local sobre Docker 3310.';
        $lines[] = '- Si un login falla, ejecutar nuevamente este seeder contra la base de integración autorizada.';
        $lines[] = '- No compartir ni copiar estas credenciales a documentación versionada, capturas o logs.';
        $lines[] = '';

        $content = implode(PHP_EOL, $lines);
        $result = file_put_contents($path, $content, LOCK_EX);
        if ($result === false) {
            throw new RuntimeException("No se pudo escribir el archivo de credenciales: {$path}");
        }
    }
}
