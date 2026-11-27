<?php

namespace App\Support;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class SystemStatus
{
    /** @return array<string, mixed> */
    public function payload(): array
    {
        [$databaseStatus, $databaseValue, $databaseOk] = $this->databaseStatus();
        [$migrationStatus, $migrationValue, $migrationsOk] = $this->migrationStatus($databaseOk);

        $assetsOk = File::exists(public_path('build/manifest.json'));

        return [
            'environment' => [
                'app' => (string) config('app.name'),
                'environment' => app()->environment(),
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
                'databaseTarget' => 'MySQL 8.4 LTS',
                'databaseConnection' => (string) config('database.default'),
                'databaseStatus' => $databaseStatus,
                'migrations' => $migrationStatus,
                'databaseOk' => $databaseOk,
                'migrationsOk' => $migrationsOk,
            ],
            'checks' => [
                [
                    'label' => 'Backend Laravel',
                    'value' => 'Framework '.app()->version().' cargado',
                    'state' => 'ok',
                ],
                [
                    'label' => 'Runtime PHP',
                    'value' => 'PHP '.PHP_VERSION.' disponible',
                    'state' => 'ok',
                ],
                [
                    'label' => 'Autoload de Composer',
                    'value' => $this->composerValue(),
                    'state' => $this->composerOk() ? 'ok' : 'error',
                ],
                [
                    'label' => 'Frontend React',
                    'value' => $assetsOk ? 'Manifiesto de build encontrado' : 'Build no generado',
                    'state' => $assetsOk ? 'ok' : 'error',
                ],
                [
                    'label' => 'Estilos Tailwind',
                    'value' => $assetsOk ? 'Assets compilados disponibles' : 'Assets no compilados',
                    'state' => $assetsOk ? 'ok' : 'error',
                ],
                [
                    'label' => 'Base de datos MySQL',
                    'value' => $databaseValue,
                    'state' => $databaseOk ? 'ok' : 'error',
                ],
                [
                    'label' => 'Migraciones',
                    'value' => $migrationValue,
                    'state' => $migrationsOk ? 'ok' : 'error',
                ],
            ],
        ];
    }

    /** @return array{0: string, 1: string, 2: bool} */
    private function databaseStatus(): array
    {
        try {
            DB::connection()->getPdo();

            return ['Conectada', 'Conexión verificada en tiempo real', true];
        } catch (Throwable) {
            return ['No disponible', 'No se pudo verificar la conexión', false];
        }
    }

    /** @return array{0: string, 1: string, 2: bool} */
    private function migrationStatus(bool $databaseOk): array
    {
        if (! $databaseOk || ! Schema::hasTable('migrations')) {
            return ['No verificadas', 'No es posible consultar el estado de migraciones', false];
        }

        $applied = DB::table('migrations')->pluck('migration')->all();
        $expected = collect(glob(database_path('migrations/*.php')) ?: [])
            ->map(fn (string $path): string => basename($path, '.php'))
            ->values();

        $pending = $expected->diff($applied)->values();

        if ($pending->isNotEmpty()) {
            return [
                'Pendientes',
                $pending->count().' migración(es) pendiente(s) de '.$expected->count(),
                false,
            ];
        }

        return ['Ejecutadas', $expected->count().' migraciones aplicadas', true];
    }

    private function composerOk(): bool
    {
        return class_exists(Application::class)
            && File::exists(base_path('vendor/autoload.php'));
    }

    private function composerValue(): string
    {
        return $this->composerOk() ? 'Dependencias resueltas' : 'Autoload no disponible';
    }
}
