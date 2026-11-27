# 04 — Configuración temporal de Laravel

- **Fecha/hora:** 2026-11-19 16:57:09 -06:00
- **Fase:** 1.1 — Etapa 3 (conexión temporal de Laravel)

## Principio aplicado

- No se modificaron archivos persistentes: `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php` ni `config/*.php`.
- No existe `bootstrap/cache/config.php` (verificado), por lo que no había configuración cacheada que fijara una conexión incorrecta.
- La conexión se configuró exclusivamente mediante **variables de entorno temporales del proceso** PowerShell donde se ejecutó Artisan.
- No se mostró ni registró el valor de `DB_PASSWORD`.

## Variables de entorno temporales utilizadas (valores sensibles omitidos)

| Variable | Valor |
|---|---|
| `APP_ENV` | `local` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3307` |
| `DB_DATABASE` | `mb_barber_migtest_20261119` |
| `DB_USERNAME` | `mb_barber_migtest` |
| `DB_PASSWORD` | (definida en proceso, no mostrada) |
| `DB_CHARSET` | `utf8mb4` |

## Comprobaciones previas y demostración del destino efectivo

### 1) Verificación independiente (cliente MySQL, cuenta temporal)

Antes de ejecutar Artisan se comprobó mediante conexión TCP directa a 127.0.0.1:3307 con `mb_barber_migtest`:

| Consulta | Resultado observado | EC |
|---|---|---|
| `SELECT VERSION(), @@port, @@hostname, @@server_uuid, CURRENT_USER(), USER(), DATABASE()` | 8.4.13, 3307, DESOFT, `741b35c4-e380-11f1-a2bd-d843ae7bc832`, `mb_barber_migtest@127.0.0.1`, `mb_barber_migtest@localhost`, `NULL` | 0 |
| `USE mb_barber_migtest_20261119; SELECT DATABASE(), @@port, CURRENT_USER()` | `mb_barber_migtest_20261119`, 3307, `mb_barber_migtest@127.0.0.1` | 0 |

### 2) Verificación de que Laravel recibe las variables y conecta al destino correcto

| Comprobación | Resultado | EC |
|---|---|---|
| `php artisan tinker`: `DB::selectOne('select database() as db, @@port as port, version() as ver, current_user() as cu, @@server_uuid as uuid, @@hostname as host')` | `{"db":"mb_barber_migtest_20261119","port":3307,"ver":"8.4.13","cu":"mb_barber_migtest@127.0.0.1","uuid":"741b35c4-e380-11f1-a2bd-d843ae7bc832","host":"DESOFT"}` | 0 |
| Destino efectivo demostrado | La conexión resuelta por Laravel apunta **exclusivamente** a `mb_barber_migtest_20261119` en MySQL84 (127.0.0.1:3307, UUID esperado) con la cuenta temporal | Sí |

> **Nota técnica:** un intento previo de volcar `config('database.connections...')` vía `tinker --execute` produjo error de sintaxis en la expresión de una sola línea (`EC=1`, `Error Undefined constant "database"`) por comillas/escape en PowerShell; no se trató de una falla de conexión. La prueba efectiva con `DB::selectOne` (EC 0) demostró el destino real utilizado por Laravel. En ejecuciones posteriores de escenarios se repitió la validación de destino antes de operaciones críticas.

### 3) Confirmación de aislamiento de la cuenta temporal

- La cuenta `mb_barber_migtest@127.0.0.1` no tiene acceso a `mb_barber`, `mb_barber_testing` ni `mb_barber_migration_audit` (verificado por pruebas de denegación 1142/1044, documento 03).

### 4) Conexiones alternativas

- No se detectó uso de `--env=migration` ni modificación de archivos de entorno/configuración.
- `.env`/`.env.migration`/`.env.testing` permanecen sin cambios; las variables de proceso prevalecieron para la sesión de Artisan.
- Antes de cada bloque de ejecución se verificó el destino efectivo (`database()`, `@@port`, `current_user()`, `@@server_uuid`) con `DB::selectOne`.

## Conclusión

La configuración temporal de Laravel quedó demostrada hacia `mb_barber_migtest_20261119` en MySQL84 (3307) sin modificar archivos persistentes. No se ejecutaron migraciones hasta demostrar el destino correcto.