<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EmailNormalizer;
use App\Support\TenantProvisioner;
use App\Support\TenantSlugService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateTenant extends Command
{
    protected $signature = 'mb:tenant:create
        {--name= : Nombre visible del tenant}
        {--slug= : Identificador público del tenant}
        {--owner-name= : Nombre del propietario}
        {--owner-email= : Correo del propietario}
        {--password= : Contraseña inicial del propietario}';

    protected $description = 'Crea un tenant, sus roles y un propietario inicial.';

    public function handle(TenantProvisioner $provisioner, TenantSlugService $slugs): int
    {
        $name = (string) ($this->option('name') ?: $this->ask('Nombre del tenant'));
        $slug = (string) ($this->option('slug') ?: $this->ask('Slug del tenant', Str::slug($name)));
        $ownerName = (string) ($this->option('owner-name') ?: $this->ask('Nombre del propietario'));
        $ownerEmail = (string) ($this->option('owner-email') ?: $this->ask('Correo del propietario'));

        $password = (string) ($this->option('password') ?: $this->secret('Contraseña del propietario'));

        if ($this->option('password') === null) {
            $confirmation = (string) $this->secret('Repite la contraseña');

            if ($password !== $confirmation) {
                $this->error('Las contraseñas no coinciden.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'name' => $name,
            'slug' => $slug,
            'owner_name' => $ownerName,
            'owner_email' => $ownerEmail,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => ['required', 'string', 'max:80'],
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'owner_email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            $slug = $slugs->assertAvailable($slug);
        } catch (ValidationException $exception) {
            foreach ($exception->errors()['slug'] ?? [] as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (User::query()->where('email_normalized', EmailNormalizer::normalize($ownerEmail))->exists()) {
            $this->error('Ya existe un usuario con ese correo.');

            return self::FAILURE;
        }

        [$tenant, $user] = DB::transaction(function () use (
            $provisioner,
            $name,
            $slug,
            $ownerName,
            $ownerEmail,
            $password,
        ): array {
            $tenant = $provisioner->provision($name, $slug);

            $user = User::query()->create([
                'name' => $ownerName,
                'email' => $ownerEmail,
                'password' => $password,
            ]);

            $provisioner->createOwner($tenant, $user);

            return [$tenant, $user];
        });

        $this->info("Tenant creado: {$tenant->name} ({$tenant->slug})");
        $this->line("Propietario: {$user->email}");

        return self::SUCCESS;
    }
}
