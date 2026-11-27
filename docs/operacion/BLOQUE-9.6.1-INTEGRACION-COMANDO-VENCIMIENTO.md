# Bloque 9.6.1 — Integración real del comando de vencimiento

## Dictamen

**Bloque 9.6.1 completado.** La matriz de integración con persistencia real pasó `21/21` comprobaciones sobre MySQL `8.4.13` desechable, autorizada específicamente para este bloque.

No se encontró ningún defecto reproducible en el comando ni en la ruta de delegación al motor, por lo que **no se modificó código de aplicación**. Las únicas correcciones fueron en el harness temporal fuera del repositorio.

No se declara terminado el módulo completo de lealtad.

## Autorización ejecutada

Se ejecutó únicamente el entorno autorizado:

- Imagen: `mysql:8.4.13`.
- Versión verificada dentro del contenedor: `8.4.13`.
- Contenedor: `mb-barber-mysql-loyalty-961`.
- Volumen: `mb_barber_mysql_loyalty_961_data`.
- Base: `mb_barber_loyalty_961`.
- Host: `127.0.0.1`.
- Puerto anfitrión: `3317`.
- Usuario verificado: `root@%`.
- Configuración, scripts y evidencia: fuera del repositorio, bajo `C:\Users\desoft\AppData\Local\Temp\opencode\mb-barber-961-runtime` y `C:\Users\desoft\AppData\Local\Temp\opencode\mb-barber-961-evidence`.

No se modificaron `.env`, `phpunit.xml`, `config/database.php`, migraciones ni configuración compartida. No se creó configuración PHPUnit temporal porque no fue necesaria: el bootstrap temporal cargó el entorno autorizado en el proceso.

No se conectó a `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration`, `mb_barber_agenda32_test` ni a ninguna base persistente.

## Prechecks e identidad

Evidencia: `precheck-961.json` e `identity-initial-961.json`.

- Contenedor `mb-barber-mysql-loyalty-961` inexistente antes de la creación.
- Volumen `mb_barber_mysql_loyalty_961_data` inexistente antes de la creación.
- Puerto `3317` sin `LISTENING` antes de la creación.
- Identidad confirmada: `db_name=mb_barber_loyalty_961`, `server_port=3306`, `current_identity=root@%`, `server_version=8.4.13`, `tables_count=0`.
- Contenedores protegidos detectados y no tocados: `mb-barber-mysql-loyalty-d08-943`, `mb-barber-mysql-loyalty-d08-94`, `mb-barber-agenda31-validation`, `mb-barber-mysql-integration`.

## Respaldo inicial y migraciones

- Respaldo inicial: `backup-inicial-961.sql`.
- SHA-256: `B33A090CCC904970858D826CF07DC8BDAE990CD2F763F3994B8E0FBE03078A64`.
- Migraciones normales secuenciales ejecutadas con el entorno desechable: completas, sin `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`.
- Evidencia: `migrate-961.log`.

La base fue reiniciada dos veces durante el trabajo para repetir la matriz desde estado limpio; ambos reinicios afectaron exclusivamente `mb_barber_loyalty_961` y fueron seguidos de migración normal.

## Guard externo

Evidencia: `guard_961.php` y `guard-rejection-test` ejecutado sin dejar archivos con secretos.

El guard verifica:

- `DB_HOST=127.0.0.1`.
- `DB_PORT=3317`.
- `DB_DATABASE=mb_barber_loyalty_961`.
- `DB_USERNAME=root`.
- Contraseña presente.
- Identidad real del servidor: base, puerto interno `3306`, usuario `root` y versión `8.4.13`.

Prueba de rechazo ejecutada con un archivo de entorno modificado para otra base: Resultado `guard_rechazo_ok`, con mensaje `Entorno rechazado`. Ninguna prueba se ejecutó contra otra base.

## Datos de integración

Evidencia: `setup-961.json`.

Tenant A:

- `tenant_public_id=01M8FFGPC2Q3R806P0EBXVB2YW`.
- `tenant_id=1`, `account_id=1`.
- `entry_public_id=01M8FFGPDSXV48Q7ZNXFQZ3JDV`.
- `lot_public_id=01M8FFGPDX2ZYR1DCR40EHC2MV`.
- Lote `available`, `remaining_points=200`, `expires_at=2027-02-01T05:59:59+00:00`.

Tenant B:

- `tenant_public_id=01M8FFGPEVFT38THYG07PM51DD`.
- `tenant_id=2`, `account_id=2`.
- `entry_public_id=01M8FFGPFXDK5DCDSDNF1EVCC8`.
- `lot_public_id=01M8FFGPG0KCBX8Z3TBS16Q2WC`.
- Lote `available`, `remaining_points=200`, `expires_at=2027-02-01T05:59:59+00:00`.

Fecha comercial usada: `2027-02-01`.

## Matriz ejecutada

Evidencia completa: `integration-961.json`. Resultado: `all_passed=true`, `checks_passed=21`, `checks_total=21`.

### 1. Estado inicial

- A y B tenían cada uno un lote `available` vencido con `200` puntos.
- Ambos tenían reconciliación `consistent=true`.
- B nunca sirvió como objetivo del comando.

### 2. `--dry-run` sobre A

Salida:

`[simulación] Tenant: 01M8FFGPC2Q3R806P0EBXVB2YW | Fecha comercial: 2027-02-01 | Revisados: 1 | Vencidos simulados: 1 | Omitidos: 0 | Errores: 0 | Reconciliación: no evaluada | Resultado: simulacion`

Verificación:

- Exit `0`.
- Snapshot de A idéntico antes y después: `loyalty_ledger_entries`, movimientos, IDs públicos, `delta_points`, `loyalty_point_lots`, estados, puntos restantes, saldo y `audit_logs`.
- Snapshot de B idéntico antes y después; el comando no leyó ni mutó lotes de B.
- No se generaron movimientos `lot.expire`, no cambió el estado del lote y no se escribió auditoría.

### 3. Ejecución real sobre A

Salida:

`Tenant: 01M8FFGPC2Q3R806P0EBXVB2YW | Fecha comercial: 2027-02-01 | Revisados: 1 | Vencidos: 1 | Omitidos: 0 | Errores: 0 | Reconciliación: consistente | Resultado: correcto`

Estado persistido verificado:

- Entradas de ledger A: `2` (`sale.earn=1`, `lot.expire=1`).
- `delta_points_total=0`.
- Lote A: `expired`, `remaining_points=0`.
- Saldo A: `available_points=0`, `expired_points=200`, `historical_points=200`.
- Reconciliación A: `consistent=true`, con `ledger_available_points=0` y `lot_available_points=0`.
- El conteo informado `Vencidos: 1` coincide con el movimiento `lot.expire` persistido.
- Auditoría A: `loyalty_lots.expire=1`, `loyalty_ledger.expire=1`, `user_id=null`, sin secretos.
- B quedó idéntico a su snapshot inicial.

### 4. Repetición sobre A

Salida:

`Tenant: 01M8FFGPC2Q3R806P0EBXVB2YW | Fecha comercial: 2027-02-01 | Revisados: 0 | Vencidos: 0 | Omitidos: 0 | Errores: 0 | Reconciliación: no evaluada | Resultado: correcto`

Verificación:

- Exit `0`.
- No hay segundo movimiento `lot.expire`; el conteo persistido sigue en `1`.
- Ledger, lotes y saldo permanecen idénticos a la ejecución real.
- El lote ya está `expired`, por lo que sale de la consulta de candidatos; por eso `Revisados` y `Omitidos` son `0`. La expectativa inicial del harness de `Omitidos: 1` fue corregida: no era un defecto del comando.

### 5. Tenant inexistente

- Salida: `Tenant no encontrado.`
- Exit `1`.
- A y B sin mutaciones en ledger, lotes, saldos ni auditoría.

### 6. Tenant obligatorio

- Exit `1`.
- Excepción: `Symfony\Component\Console\Exception\RuntimeException: Not enough arguments (missing: "tenant").`
- No hubo procesamiento global: A y B permanecieron sin cambios.

### 7. Error del motor

Se creó una cuenta de error en A con un lote deliberadamente incoherente: ledger `200` puntos y lote `remaining_points=250`.

Salida:

`Tenant: 01M8FFGPC2Q3R806P0EBXVB2YW | Fecha comercial: 2027-02-01 | Revisados: 1 | Vencidos: 0 | Omitidos: 0 | Errores: 1 | Reconciliación: no evaluada | Resultado: errores_parciales`

`Error 1: App\Services\Loyalty\LoyaltyIntegrityException: El ledger y los lotes de puntos no están reconciliados.`

Verificación:

- Exit `1`, error visible y no disfrazado.
- Ledger, lote y saldo de la cuenta con error permanecen idénticos antes y después.
- Se registra auditoría `partial_error`, sin secretos.
- B permanece idéntico a su snapshot inicial.

### 8. Auditoría

- Se verificaron entradas `loyalty_lots.expire`, `loyalty_ledger.expire`, `success` y `partial_error`.
- `user_id=null` en las entradas de consola.
- No se detectaron patrones `password`, `token`, `secret`, `credential`, `authorization`, `cookie`, `session` ni `remember` en el JSON de auditoría.

### 9. Aislamiento

- Todas las ejecuciones dirigidas a A dejaron B con el mismo ledger, lotes, saldo, reconciliación y auditoría que en el snapshot inicial.
- La escena de error también dejó B intacto.

## Correcciones

No hubo defectos de aplicación. Las correcciones fueron exclusivamente del harness temporal:

- Se corrigió una interpolación accidental `$$a` por `$a`.
- Se reescribió `setup-961.json` en UTF-8 tras una codificación inválida producida por `Tee-Object`.
- Se ajustó `snapshot961()` para capturar la excepción deliberada de reconciliación del lote corrupto sin abortar la corrida.
- Se ajustó la expectativa de repetición para reflejar la semántica real: un lote ya `expired` deja de ser candidato, por lo que `Revisados=0` y `Omitidos=0`.

No se modificaron comandos, servicios, modelos, migraciones, pruebas ni configuración del repositorio.

## Respaldo final y limpieza

- Respaldo final: `backup-final-961.sql`, `91284` bytes.
- SHA-256: `8ADC444F1E75C04894A77E50EFFD26B304A7718C7D1347BE168802DE703C954B`.
- El respaldo contiene `audit_logs`, `loyalty_ledger_entries`, `loyalty_point_lots` y datos insertados, incluido el lote A `expired` y el lote B `available`.
- Evidencia: `postcheck-961.json`.
- Contenedor `mb-barber-mysql-loyalty-961` eliminado.
- Volumen `mb_barber_mysql_loyalty_961_data` eliminado.
- No queda `LISTENING` en `3317`; sólo conexiones `TIME_WAIT` residuales generadas por la propia verificación.
- Contenedores protegidos verificados después de la limpieza con el mismo nombre, imagen, puerto y estado `healthy` del baseline.

## Validaciones ejecutadas

Secuenciales, sin suites completas ni paralelismo:

1. `php artisan test tests/Unit/Loyalty/ExpireLoyaltyLotsCommandTest.php`: `11/11`, `48 assertions`.
2. `php artisan test tests/Unit/Loyalty/LoyaltyLotExpirationTest.php tests/Unit/Loyalty/LoyaltyReconciliationTest.php`: `22/22`, `55 assertions`.
3. `php -l` sobre 7 archivos relacionados: `7/7` sin errores.
4. `vendor/bin/pint --test` focalizado: aprobado.
5. Matriz real `integration-961.php`: `21/21`.
6. Prueba de rechazo del guard: `guard_rechazo_ok`.
7. `git diff --check`: exit `0`.

No se usaron `RefreshDatabase`, `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe` sobre bases persistentes.

## Evaluación SQLite en memoria

- `PDO::getAvailableDrivers()` incluye `sqlite`.
- Sin modificar configuración, `DB_URL=sqlite:///:memory:` resuelve el driver.
- `DB_URL=sqlite:///:memory: php artisan migrate --force --no-interaction` falla en `database/migrations/2026_11_19_000001_tenant_integrity_constraints.php:20` con `RuntimeException: This database driver does not support dropping foreign keys by name.`
- SQLite no reproduce fielmente las claves foráneas compuestas ni `lockForUpdate()`, por lo que no se usó para integración.
- No se creó archivo SQLite ni se modificó configuración.

## Archivos modificados en el repositorio

- `docs/operacion/BLOQUE-9.6.1-INTEGRACION-COMANDO-VENCIMIENTO.md`.

No se modificaron `.env`, `phpunit.xml`, `config/database.php`, migraciones, modelos, servicios, comandos ni pruebas.

## Confirmación D-05

`D05PendingPointsCalculator` no fue modificado ni habilitado. Sigue siendo la implementación enlazada desde `AppServiceProvider`, pero el comando de vencimiento no invoca cálculo de puntos; sólo delega `expire()` y `reconcile()`.

## Estado Git

- No se inicializó Git.
- No se hicieron staging, commits ni push.
- No se usaron `git add .`, `git reset`, `git clean`, `git checkout`, `git restore` ni force push.
- No se alteraron los 54 archivos previamente tocados por Pint.
- No se publicó cambio alguno.
