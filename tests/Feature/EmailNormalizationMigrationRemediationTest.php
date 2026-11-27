<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class EmailNormalizationMigrationRemediationTest extends TestCase
{
    /**
     * Migraciones previas requeridas para probar 2026_11_19_000002_normalize_email_columns.
     *
     * @var list<string>
     */
    private array $migracionesPrevias = [
        'database/migrations/0001_01_01_000000_create_users_table.php',
        'database/migrations/0001_01_01_000001_create_cache_table.php',
        'database/migrations/0001_01_01_000002_create_jobs_table.php',
        'database/migrations/2026_11_18_000001_create_tenancy_and_access_tables.php',
        'database/migrations/2026_11_18_000002_add_email_normalized_to_users_table.php',
        'database/migrations/2026_11_18_000003_create_branches_table.php',
        'database/migrations/2026_11_18_000004_create_customers_table.php',
        'database/migrations/2026_11_18_000005_create_services_table.php',
        'database/migrations/2026_11_19_000001_tenant_integrity_constraints.php',
    ];

    private string $rutaObjetivo = 'database/migrations/2026_11_19_000002_normalize_email_columns.php';

    protected function setUp(): void
    {
        parent::setUp();

        $this->asegurarBaseTemporal();
        $this->limpiarEsquema();
    }

    protected function tearDown(): void
    {
        if ($this->app !== null && $this->esBaseTemporal()) {
            $this->limpiarEsquema();
        }

        parent::tearDown();
    }

    public function test_p01_correos_diferentes_sin_colision_se_normalizan_correctamente(): void
    {
        $this->migrarHastaAntesDeObjetivo();

        DB::table('users')->insert([
            $this->usuarioFila(1, 'Usuario Uno', 'uno@example.com', 'uno@example.com'),
            $this->usuarioFila(2, 'Usuario Dos', 'dos@example.com', 'dos@example.com'),
        ]);

        $this->migrarObjetivo();

        $this->assertSame('uno@example.com', DB::table('users')->where('id', 1)->value('email_normalized'));
        $this->assertSame('dos@example.com', DB::table('users')->where('id', 2)->value('email_normalized'));
        $this->assertDatabaseHas('migrations', ['migration' => '2026_11_19_000002_normalize_email_columns']);
    }

    public function test_p02_correos_que_difieren_solo_por_mayusculas_no_pueden_coexistir_por_restricciones_previas(): void
    {
        $this->migrarHastaAntesDeObjetivo();

        DB::table('users')->insert($this->usuarioFila(1, 'Usuario Uno', 'Mayus@example.com', 'mayus@example.com'));

        $excepcion = null;
        try {
            DB::table('users')->insert($this->usuarioFila(2, 'Usuario Dos', 'mayus@example.com', 'mayus@example.com'));
        } catch (\Throwable $capturada) {
            $excepcion = $capturada;
        }

        $this->assertNotNull($excepcion, 'La restricción única previa de users.email debe impedir correos que solo difieren por mayúsculas bajo colación case-insensitive.');
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_p03_correos_que_difieren_por_espacios_detectan_colision_preventiva(): void
    {
        $this->migrarHastaAntesDeObjetivo();

        DB::table('users')->insert([
            $this->usuarioFila(1, 'Usuario Uno', '  espacio@example.com  ', '  espacio@example.com  '),
            $this->usuarioFila(2, 'Usuario Dos', 'espacio@example.com', 'espacio@example.com'),
        ]);

        $antes = $this->instantaneaUsuarios();

        try {
            $this->migrarObjetivo();
            $this->fail('Se esperaba una excepción por colisión prospectiva.');
        } catch (RuntimeException $excepcion) {
            $this->assertStringContainsString('colisiones prospectivas', $excepcion->getMessage());
            $this->assertStringContainsString('[1, 2]', $excepcion->getMessage());
            $this->assertStringNotContainsString('espacio@example.com', $excepcion->getMessage());
        }

        $this->assertSame($antes, $this->instantaneaUsuarios());
        $this->assertDatabaseMissing('migrations', ['migration' => '2026_11_19_000002_normalize_email_columns']);
    }

    public function test_p04_valores_nulos_en_clientes_se_conservan_como_nulos(): void
    {
        $this->migrarHastaAntesDeObjetivo();
        $this->sembrarTenantMinimo();

        DB::table('customers')->insert($this->clienteFila(1, 1, '01CUST00000000000000001', 'Cliente', 'Nulo', null, null));

        $this->migrarObjetivo();

        $this->assertNull(DB::table('customers')->where('id', 1)->value('email'));
        $this->assertNull(DB::table('customers')->where('id', 1)->value('email_normalized'));
    }

    public function test_p05_cadenas_vacias_en_clientes_se_normalizan_a_nulo(): void
    {
        $this->migrarHastaAntesDeObjetivo();
        $this->sembrarTenantMinimo();

        DB::table('customers')->insert($this->clienteFila(1, 1, '01CUST00000000000000002', 'Cliente', 'Vacio', '', ''));

        $this->migrarObjetivo();

        $this->assertSame('', DB::table('customers')->where('id', 1)->value('email'));
        $this->assertNull(DB::table('customers')->where('id', 1)->value('email_normalized'));
    }

    public function test_p06_detecta_varios_grupos_de_colision_simultaneos(): void
    {
        $this->migrarHastaAntesDeObjetivo();

        DB::table('users')->insert([
            $this->usuarioFila(1, 'A1', ' alpha@example.com ', ' alpha@example.com '),
            $this->usuarioFila(2, 'A2', 'alpha@example.com', 'alpha@example.com'),
            $this->usuarioFila(3, 'B1', '  beta@example.com', '  beta@example.com'),
            $this->usuarioFila(4, 'B2', 'beta@example.com ', 'beta@example.com '),
            $this->usuarioFila(5, 'C', 'unico@example.com', 'unico@example.com'),
        ]);

        $antes = $this->instantaneaUsuarios();

        try {
            $this->migrarObjetivo();
            $this->fail('Se esperaba una excepción por múltiples grupos de colisión.');
        } catch (RuntimeException $excepcion) {
            $mensaje = $excepcion->getMessage();
            $this->assertStringContainsString('Grupos en colisión: 2', $mensaje);
            $this->assertStringContainsString('[1, 2]', $mensaje);
            $this->assertStringContainsString('[3, 4]', $mensaje);
            $this->assertStringNotContainsString('alpha@example.com', $mensaje);
            $this->assertStringNotContainsString('beta@example.com', $mensaje);
        }

        $this->assertSame($antes, $this->instantaneaUsuarios());
        $this->assertDatabaseMissing('migrations', ['migration' => '2026_11_19_000002_normalize_email_columns']);
    }

    public function test_p07_detecta_colisiones_entre_bloques_de_procesamiento(): void
    {
        $this->migrarHastaAntesDeObjetivo();

        $filas = [];
        for ($i = 1; $i <= 150; $i++) {
            $correo = sprintf('usuario%03d@example.com', $i);
            $filas[] = $this->usuarioFila($i, 'Usuario '.$i, $correo, $correo);
        }

        $filas[0]['email'] = ' colision-bloque@example.com ';
        $filas[0]['email_normalized'] = ' colision-bloque@example.com ';
        $filas[149]['email'] = 'colision-bloque@example.com';
        $filas[149]['email_normalized'] = 'colision-bloque@example.com';

        foreach (array_chunk($filas, 50) as $lote) {
            DB::table('users')->insert($lote);
        }

        $antes = $this->instantaneaUsuarios();

        try {
            $this->migrarObjetivo();
            $this->fail('Se esperaba una excepción por colisión entre bloques.');
        } catch (RuntimeException $excepcion) {
            $this->assertStringContainsString('[1, 150]', $excepcion->getMessage());
            $this->assertStringNotContainsString('colision-bloque@example.com', $excepcion->getMessage());
        }

        $this->assertSame($antes, $this->instantaneaUsuarios());
        $this->assertDatabaseMissing('migrations', ['migration' => '2026_11_19_000002_normalize_email_columns']);
    }

    public function test_p08_p09_p10_p11_el_prechequeo_aborta_sin_updates_sin_pii_y_respeta_restricciones(): void
    {
        $this->migrarHastaAntesDeObjetivo();

        DB::table('users')->insert([
            $this->usuarioFila(1, 'Usuario Uno', ' PII@EXAMPLE.com ', ' PII@EXAMPLE.com '),
            $this->usuarioFila(2, 'Usuario Dos', 'pii@example.com', 'pii@example.com'),
        ]);

        $consultasUpdate = 0;
        DB::listen(function ($consulta) use (&$consultasUpdate): void {
            if (str_starts_with(strtolower(ltrim($consulta->sql)), 'update `users`')) {
                $consultasUpdate++;
            }
        });

        $antes = $this->instantaneaUsuarios();

        try {
            $this->migrarObjetivo();
            $this->fail('Se esperaba una excepción por colisión prospectiva.');
        } catch (RuntimeException $excepcion) {
            $mensaje = $excepcion->getMessage();
            $this->assertStringContainsString('users, columna email_normalized', $mensaje);
            $this->assertStringContainsString('Identificadores de registros afectados por grupo', $mensaje);
            $this->assertStringNotContainsString('pii@example.com', $mensaje);
            $this->assertStringNotContainsString('PII@EXAMPLE.com', $mensaje);
        }

        $this->assertSame(0, $consultasUpdate);
        $this->assertSame($antes, $this->instantaneaUsuarios());
        $this->assertDatabaseMissing('migrations', ['migration' => '2026_11_19_000002_normalize_email_columns']);

        $excepcionUnicidad = null;
        try {
            DB::table('users')->insert($this->usuarioFila(3, 'Usuario Tres', 'nuevo@example.com', ' PII@EXAMPLE.com '));
        } catch (\Throwable $excepcionCapturada) {
            $excepcionUnicidad = $excepcionCapturada;
        }

        $this->assertNotNull($excepcionUnicidad, 'La restricción única de email_normalized debe seguir activa.');
    }

    public function test_p12_p13_valor_detectado_coincide_con_el_escrito_y_la_migracion_es_idempotente(): void
    {
        $this->migrarHastaAntesDeObjetivo();
        $this->sembrarTenantMinimo();

        DB::table('users')->insert([
            $this->usuarioFila(1, 'Usuario Uno', '  Foo@Bar.test ', null),
            $this->usuarioFila(2, 'Usuario Dos', 'BAZ@qux.test', null),
        ]);
        DB::table('customers')->insert([
            $this->clienteFila(1, 1, '01CUST00000000000000011', 'Cliente', 'Uno', '  Client@Mail.TEST ', null),
            $this->clienteFila(2, 1, '01CUST00000000000000012', 'Cliente', 'Dos', '   ', null),
        ]);

        $this->migrarObjetivo();

        $this->assertSame('foo@bar.test', DB::table('users')->where('id', 1)->value('email_normalized'));
        $this->assertSame('baz@qux.test', DB::table('users')->where('id', 2)->value('email_normalized'));
        $this->assertSame('client@mail.test', DB::table('customers')->where('id', 1)->value('email_normalized'));
        $this->assertNull(DB::table('customers')->where('id', 2)->value('email_normalized'));

        $codigoEstado = Artisan::call('migrate', [
            '--path' => $this->rutaObjetivo,
            '--force' => true,
        ]);

        $this->assertSame(0, $codigoEstado);
        $this->assertStringContainsString('Nothing to migrate', Artisan::output());
        $this->assertSame(1, DB::table('migrations')->where('migration', '2026_11_19_000002_normalize_email_columns')->count());
        $this->assertSame('foo@bar.test', DB::table('users')->where('id', 1)->value('email_normalized'));
    }

    public function test_p14_p23_rollback_es_irreversible_controlado_y_preserva_estado(): void
    {
        $this->migrarHastaAntesDeObjetivo();
        $this->sembrarTenantMinimo();

        DB::table('users')->insert($this->usuarioFila(1, 'Usuario Uno', '  Foo@Bar.test ', null));
        DB::table('customers')->insert($this->clienteFila(1, 1, '01CUST00000000000000021', 'Cliente', 'Uno', '', null));

        $this->migrarObjetivo();

        $estructuraAntes = $this->instantaneaEstructuraRelevante();
        $datosUsuariosAntes = $this->instantaneaUsuarios();
        $datosClientesAntes = $this->instantaneaClientes();

        $consultasMutantes = [];
        DB::listen(function ($consulta) use (&$consultasMutantes): void {
            $sql = strtolower(ltrim($consulta->sql));
            if (str_starts_with($sql, 'update')
                || str_starts_with($sql, 'delete')
                || str_starts_with($sql, 'alter')
                || str_starts_with($sql, 'drop')
                || str_starts_with($sql, 'create')) {
                $consultasMutantes[] = $consulta->sql;
            }
        });

        $excepcion = null;
        $codigoEstado = null;
        $salida = '';

        try {
            $codigoEstado = Artisan::call('migrate:rollback', [
                '--path' => $this->rutaObjetivo,
                '--force' => true,
            ]);
            $salida = Artisan::output();
        } catch (RuntimeException $capturada) {
            $excepcion = $capturada;
            $salida = $capturada->getMessage();
        }

        $this->assertNotNull($excepcion, 'Se esperaba que down() abortara de forma explícita e irreversible.');
        $this->assertSame([], $consultasMutantes, 'down() no debe ejecutar sentencias DDL/DML mutantes.');
        $this->assertSame($estructuraAntes, $this->instantaneaEstructuraRelevante());
        $this->assertSame($datosUsuariosAntes, $this->instantaneaUsuarios());
        $this->assertSame($datosClientesAntes, $this->instantaneaClientes());
        $this->assertDatabaseHas('migrations', ['migration' => '2026_11_19_000002_normalize_email_columns']);
        $this->assertStringContainsString('explícitamente irreversible', $salida);
        $this->assertStringContainsString('copia de seguridad verificada', $salida);
        $this->assertStringContainsString('migración correctiva hacia adelante', $salida);
        $this->assertStringNotContainsString('Rolling back migrations: 1', $salida);
        $this->assertStringNotContainsString('Nothing to rollback', $salida);

        if ($codigoEstado !== null) {
            $this->assertNotSame(0, $codigoEstado);
        }
    }

    public function test_p22_un_codigo_de_salida_cero_no_puede_considerarse_rollback_exitoso_si_el_estado_cambia(): void
    {
        $this->migrarHastaAntesDeObjetivo();
        $this->sembrarTenantMinimo();
        DB::table('users')->insert($this->usuarioFila(1, 'Usuario Uno', 'prueba@example.com', null));
        $this->migrarObjetivo();

        $excepcion = null;
        $codigoEstado = null;

        try {
            $codigoEstado = Artisan::call('migrate:rollback', [
                '--path' => $this->rutaObjetivo,
                '--force' => true,
            ]);
        } catch (RuntimeException $capturada) {
            $excepcion = $capturada;
        }

        $continuaRegistrada = DB::table('migrations')
            ->where('migration', '2026_11_19_000002_normalize_email_columns')
            ->exists();

        $this->assertTrue(
            $excepcion !== null || ($codigoEstado !== null && $codigoEstado !== 0) || $continuaRegistrada,
            'No debe considerarse exitoso un rollback que no preserve el registro de migración ejecutada.'
        );
        $this->assertNotNull($excepcion, 'Se esperaba abortar explícitamente el intento de rollback irreversible.');
        $this->assertTrue($continuaRegistrada, 'El registro de la migración debe permanecer intacto.');
    }

    private function asegurarBaseTemporal(): void
    {
        $esperada = (string) env('DB_DATABASE');
        $actual = (string) DB::connection()->getDatabaseName();

        if ($esperada === '' || $actual !== $esperada || ! str_contains($esperada, 'mb_barber_migtest')) {
            $this->markTestSkipped('La conexión no apunta a la base temporal autorizada; prueba omitida por seguridad.');
        }
    }

    private function esBaseTemporal(): bool
    {
        $actual = (string) DB::connection()->getDatabaseName();

        return str_contains($actual, 'mb_barber_migtest');
    }

    private function limpiarEsquema(): void
    {
        if (! $this->esBaseTemporal()) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        foreach (Schema::getTableListing() as $tabla) {
            Schema::drop($tabla);
        }

        Schema::enableForeignKeyConstraints();
    }

    private function migrarHastaAntesDeObjetivo(): void
    {
        foreach ($this->migracionesPrevias as $ruta) {
            $codigo = Artisan::call('migrate', ['--path' => $ruta, '--force' => true]);
            $this->assertSame(0, $codigo, 'Falló la migración previa: '.$ruta.' '.Artisan::output());
        }
    }

    private function migrarObjetivo(): void
    {
        $codigo = Artisan::call('migrate', ['--path' => $this->rutaObjetivo, '--force' => true]);
        $this->assertSame(0, $codigo, 'Falló la migración objetivo: '.Artisan::output());
    }

    private function sembrarTenantMinimo(): void
    {
        $ahora = now();

        DB::table('tenants')->insert([
            'id' => 1,
            'public_id' => '01TENANT0000000000000001',
            'name' => 'Tenant Uno',
            'slug' => 'tenant-uno',
            'currency_code' => 'MXN',
            'currency_scale' => 2,
            'is_active' => 1,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        DB::table('tenant_slugs')->insert([
            'tenant_id' => 1,
            'slug' => 'tenant-uno',
            'state' => 'current',
            'retired_at' => null,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function usuarioFila(int $id, string $nombre, string $correo, ?string $correoNormalizado): array
    {
        $ahora = now();

        return [
            'id' => $id,
            'name' => $nombre,
            'email' => $correo,
            'email_verified_at' => $ahora,
            'password' => 'x',
            'remember_token' => null,
            'email_normalized' => $correoNormalizado,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function clienteFila(int $id, int $tenantId, string $publicId, string $nombre, string $apellido, ?string $correo, ?string $correoNormalizado): array
    {
        $ahora = now();

        return [
            'id' => $id,
            'public_id' => $publicId,
            'tenant_id' => $tenantId,
            'user_id' => null,
            'first_name' => $nombre,
            'last_name' => $apellido,
            'email' => $correo,
            'email_normalized' => $correoNormalizado,
            'phone' => null,
            'phone_e164' => null,
            'notes' => null,
            'is_active' => 1,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function instantaneaUsuarios(): array
    {
        return DB::table('users')->orderBy('id')->get()->map(fn ($fila) => (array) $fila)->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function instantaneaClientes(): array
    {
        return DB::table('customers')->orderBy('id')->get()->map(fn ($fila) => (array) $fila)->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function instantaneaEstructuraRelevante(): array
    {
        $columnasUsuarios = DB::select('SHOW COLUMNS FROM `users`');
        $columnasClientes = DB::select('SHOW COLUMNS FROM `customers`');
        $indicesUsuarios = DB::select('SHOW INDEX FROM `users`');

        return [
            'users_columns' => array_map(fn ($columna) => (array) $columna, $columnasUsuarios),
            'customers_columns' => array_map(fn ($columna) => (array) $columna, $columnasClientes),
            'users_indexes' => array_map(fn ($indice) => (array) $indice, $indicesUsuarios),
        ];
    }
}
