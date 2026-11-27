<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Platform\PlatformAdminService;
use App\Support\EmailNormalizer;
use App\Support\Platform\PlatformPermissionCatalog;
use Illuminate\Console\Command;
use RuntimeException;

final class CreatePlatformAdminCommand extends Command
{
    protected $signature = 'mb:platform:admin:create
        {--email= : Correo electrónico del usuario existente}
        {--role=super_admin : Rol de plataforma solicitado}
        {--permission=* : Permiso de plataforma a otorgar; se puede repetir}
        {--approval= : Referencia de aprobación del propietario}
        {--actor= : Identificador del usuario operador, opcional}
        {--force : Confirma la creación del perfil}';

    protected $description = 'Crea un perfil administrativo de plataforma con auditoría obligatoria';

    public function handle(PlatformAdminService $service): int
    {
        if (! $this->option('force')) {
            $this->error('Se requiere --force para crear un perfil de plataforma.');

            return self::FAILURE;
        }

        $email = trim((string) $this->option('email'));
        if ($email === '') {
            $this->error('Se requiere --email.');

            return self::FAILURE;
        }

        $approval = trim((string) $this->option('approval'));
        if ($approval === '') {
            $this->error('Se requiere --approval con la referencia de aprobación del propietario.');

            return self::FAILURE;
        }

        $role = (string) $this->option('role');
        if ($role !== 'super_admin') {
            $this->error('El único rol de plataforma disponible en S0 es super_admin.');

            return self::FAILURE;
        }

        $permissions = $this->option('permission');
        $permissions = is_array($permissions) ? array_values($permissions) : [];

        foreach ($permissions as $permission) {
            if (! is_string($permission) || ! PlatformPermissionCatalog::isValid($permission)) {
                $this->error('Uno de los permisos indicados no pertenece al catálogo platform.');

                return self::FAILURE;
            }
        }

        $user = User::query()
            ->where('email_normalized', EmailNormalizer::normalize($email))
            ->first();

        if ($user === null) {
            $this->error('No existe un usuario con ese correo electrónico.');

            return self::FAILURE;
        }

        $actor = null;
        $actorId = $this->option('actor');
        if ($actorId !== null && (string) $actorId !== '') {
            $actor = User::query()->find((int) $actorId);

            if ($actor === null) {
                $this->error('El operador indicado no existe.');

                return self::FAILURE;
            }
        }

        try {
            $admin = $service->create($user, $role, $actor, $approval, $permissions);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Perfil de plataforma creado para '.$user->email.'.');

        return self::SUCCESS;
    }
}
