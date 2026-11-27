# 14 - Revalidación controlada en MySQL84 (`mb_barber_migtest_20261119`)

## Identidad y condiciones de ejecución
- Destino verificado antes de operar: MySQL 8.4.13 en `127.0.0.1:3307`, `@@server_uuid=741b35c4-e380-11f1-a2bd-d843ae7bc832`, datadir `C:\ProgramData\MySQL\MySQL Server 8.4\Data\`, servicio `MySQL84` Running. `MySQL80` (3306) Running intacto.
- Usuario de ejecución: `mb_barber_migtest@127.0.0.1` con privilegios mínimos sobre `mb_barber_migtest_20261119` (credencial temporal rotada en memoria para la sesión de revalidación; no almacenada). Conexión confirmada: `DATABASE()` objetivo, `CURRENT_USER()=mb_barber_migtest@127.0.0.1`.
- Variables de entorno de proceso (sin persistir en archivos): `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=mb_barber_migtest_20261119`, `DB_USERNAME=mb_barber_migtest`, `DB_CHARSET=utf8mb4`, `DB_COLLATION=utf8mb4_unicode_ci`.
- Estado inicial de `mb_barber_migtest_20261119`: **0 tablas** (`SHOW TABLES` vacío).

## Escenario 1 - Ejecución completa sin colisiones (camino correcto)
- Comando: `php artisan migrate --force`
- Resultado: **EC 0**. Se creó tabla de migraciones y se ejecutaron en orden las 10 migraciones: `0001_01_01_000000_*`, `2026_11_18_000001..0005`, `2026_11_19_000001_tenant_integrity_constraints`, `2026_11_19_000002_normalize_email_columns` (todas `DONE`).
- Estado posterior: 18 tablas presentes y 10 registros en `migrations` (batch 1), incluyendo `2026_11_19_000002_normalize_email_columns`.

## Escenario 2 - Idempotencia segura de la migración objetivo
- Comando: `php artisan migrate --path=database/migrations/2026_11_19_000002_normalize_email_columns.php --force`
- Resultado: **EC 0**, salida `INFO  Nothing to migrate.` (sin reejecución ni duplicación de historial).

## Escenario 3 - Intento de rollback de migración irreversible (M-06, alternativa B)
- Comando: `php artisan migrate:rollback --path=database/migrations/2026_11_19_000002_normalize_email_columns.php --force`
- Resultado: **EC 1 (FAIL controlado)**, salida en español:
  - `Rolling back migrations.` seguido de `2026_11_19_000002_normalize_email_columns ... FAIL`
  - Mensaje: “La migración 2026_11_19_000002_normalize_email_columns es explícitamente irreversible porque transforma y normaliza datos de correo. No se ha ejecutado ningún cambio de estructura ni de datos. La recuperación debe realizarse mediante una copia de seguridad verificada o una migración correctiva hacia adelante. No debe utilizarse migrate:rollback para intentar restaurar valores originales; esta política aplica a entornos de desarrollo, pruebas y producción.”
- Verificación posterior: el registro de la migración objetivo **permanece** en `migrations` (`COUNT(*)=1`). No hubo restauración aproximada ni alteración reportada; el aborto ocurrió antes de cualquier DDL/DML (confirmado por pruebas con listener de consultas mutantes en `13`).

## Limpieza intermedia del temporal
- Se eliminaron todas las tablas de `mb_barber_migtest_20261119` mediante `DROP TABLE IF EXISTS` generado desde `information_schema` con `FOREIGN_KEY_CHECKS` deshabilitado temporalmente en sesión.
- Resultado: **EC 0**, `SHOW TABLES` vacío.

## Escenario 4 - Colisión prospectiva (M-05): aborto sin cambios parciales ni registro
- Preparación (solo en temporal): se migró el esquema previo hasta `2026_11_19_000001_tenant_integrity_constraints` y se insertaron 2 filas sintéticas en `users` con correos que colisionan por normalización (diferencia por espacios), dejando `email_normalized` en estado previo no normalizado.
- Estado antes del intento: `users.email_normalized` mostraba valores previos distintos solo por espacios (2 filas).
- Comando: `php artisan migrate --path=database/migrations/2026_11_19_000002_normalize_email_columns.php --force`
- Resultado: **EC 1 (FAIL controlado)**, mensaje en español:
  - “No es posible normalizar correos: se detectaron colisiones prospectivas en la tabla users, columna email_normalized. Grupos en colisión: 1. Identificadores de registros afectados por grupo: [1, 2]. Resuelva los datos duplicados antes de volver a ejecutar la migración. No se realizó ninguna modificación de datos.”
  - Sin exposición de correos/PII.
- Verificación posterior:
  - Datos de `users` **idénticos** al estado previo (sin escrituras parciales).
  - `migrations` **no** contiene `2026_11_19_000002_normalize_email_columns` (`COUNT(*)=0`).

## Limpieza final y estado posterior
- Limpieza final del temporal ejecutada (mismo procedimiento seguro): **EC 0**, `mb_barber_migtest_20261119` con **0 tablas**.
- Verificación administrativa (MySQL84): `mb_barber` y `mb_barber_testing` con 18 tablas y 10 migraciones cada una (36 tablas en total entre ambas); `mb_barber_migration_audit` preservada.
- Recursos sensibles preservados: `C:\Users\desoft\mysql84-recovery-secure\init_reset_20261119_144521.sql` y archivos de credenciales existentes sin modificaciones.

## Conclusión de revalidación
- M-05: la detección preventiva aborta antes de cualquier `UPDATE` ante colisiones, sin PII, sin escrituras parciales y sin registrar la migración. Camino sin colisiones normaliza correctamente.
- M-06 (alternativa B): rollback irreversible controlado en español, sin DDL/DML, sin restauración aproximada y sin falso positivo de éxito en historial.
- No se afectaron recursos protegidos. No se declara Fase 1.1 cerrada ni se inicia Etapa 2.
