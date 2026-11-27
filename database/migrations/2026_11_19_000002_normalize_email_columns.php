<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Detección preventiva: debe ejecutarse antes de cualquier UPDATE y usar
        // exactamente la misma semántica de normalización que el backfill.
        $this->detectarColisionesProspectivasEnUsuarios();

        DB::transaction(function (): void {
            DB::table('users')
                ->select(['id', 'email'])
                ->orderBy('id')
                ->chunkById(100, function ($users): void {
                    foreach ($users as $user) {
                        DB::table('users')
                            ->where('id', $user->id)
                            ->update([
                                'email_normalized' => $this->normalizarCorreo((string) $user->email),
                            ]);
                    }
                });

            DB::table('customers')
                ->select(['id', 'email'])
                ->orderBy('id')
                ->chunkById(100, function ($customers): void {
                    foreach ($customers as $customer) {
                        DB::table('customers')
                            ->where('id', $customer->id)
                            ->update([
                                'email_normalized' => $this->normalizarCorreoONulo($customer->email),
                            ]);
                    }
                });
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'La migración 2026_11_19_000002_normalize_email_columns es explícitamente irreversible porque transforma y normaliza datos de correo. '
            .'No se ha ejecutado ningún cambio de estructura ni de datos. '
            .'La recuperación debe realizarse mediante una copia de seguridad verificada o una migración correctiva hacia adelante. '
            .'No debe utilizarse migrate:rollback para intentar restaurar valores originales; esta política aplica a entornos de desarrollo, pruebas y producción.'
        );
    }

    /**
     * Detecta colisiones prospectivas en users.email_normalized (columna con restricción única)
     * comparando el valor normalizado que realmente se almacenaría para cada registro.
     * No realiza escrituras y aborta antes del primer UPDATE si existe cualquier colisión.
     */
    private function detectarColisionesProspectivasEnUsuarios(): void
    {
        $conteos = [];
        $valoresColisionados = [];

        DB::table('users')
            ->select(['id', 'email'])
            ->orderBy('id')
            ->chunkById(100, function ($users) use (&$conteos, &$valoresColisionados): void {
                foreach ($users as $user) {
                    $normalizado = $this->normalizarCorreo((string) $user->email);
                    $conteos[$normalizado] = ($conteos[$normalizado] ?? 0) + 1;

                    if ($conteos[$normalizado] > 1) {
                        $valoresColisionados[$normalizado] = true;
                    }
                }
            });

        if ($valoresColisionados === []) {
            return;
        }

        $idsPorValor = [];
        foreach (array_keys($valoresColisionados) as $valor) {
            $idsPorValor[$valor] = [];
        }

        DB::table('users')
            ->select(['id', 'email'])
            ->orderBy('id')
            ->chunkById(100, function ($users) use (&$idsPorValor): void {
                foreach ($users as $user) {
                    $normalizado = $this->normalizarCorreo((string) $user->email);

                    if (array_key_exists($normalizado, $idsPorValor)) {
                        $idsPorValor[$normalizado][] = (int) $user->id;
                    }
                }
            });

        ksort($idsPorValor);

        $grupos = [];
        foreach ($idsPorValor as $ids) {
            sort($ids);
            $grupos[] = '['.implode(', ', $ids).']';
        }

        throw new RuntimeException(
            'No es posible normalizar correos: se detectaron colisiones prospectivas en la tabla users, columna email_normalized. '
            .'Grupos en colisión: '.count($grupos).'. '
            .'Identificadores de registros afectados por grupo: '.implode('; ', $grupos).'. '
            .'Resuelva los datos duplicados antes de volver a ejecutar la migración. '
            .'No se realizó ninguna modificación de datos.'
        );
    }

    /**
     * Regla de normalización congelada en la migración para garantizar reproducibilidad
     * histórica (equivalente a la semántica vigente de EmailNormalizer::normalize).
     */
    private function normalizarCorreo(string $correo): string
    {
        return mb_strtolower(trim($correo), 'UTF-8');
    }

    /**
     * Regla de normalización congelada en la migración para valores anulables
     * (equivalente a la semántica vigente de EmailNormalizer::normalizeOrNull).
     */
    private function normalizarCorreoONulo(mixed $correo): ?string
    {
        if ($correo === null || trim((string) $correo) === '') {
            return null;
        }

        $normalizado = $this->normalizarCorreo((string) $correo);

        return $normalizado === '' ? null : $normalizado;
    }
};
