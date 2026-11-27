# 07 - Rollback (ejecución controlada)

- Contexto: base temporal `mb_barber_migtest_20261119` en MySQL84 3307, destino verificado (`db/port/current_user/@@server_uuid`) antes de operaciones de rollback.
- Criterio: "el rollback debe aplicarse a los casos o migraciones donde sea pertinente y seguro dentro del alcance autorizado, especialmente para las migraciones objetivo sujetas a validación" (`09-plan-de-cierre-evidencias.md`).

## 1) Rollback de migración 000001 (tras M-01 válido)
- Secuencia (log `m01-m08-ejecucion.log`, 08:18:29): tras aplicar `2026_11_19_000001_tenant_integrity_constraints` con éxito y validar M-01, se ejecutó `php artisan migrate:rollback --path=database/migrations/2026_11_19_000001_tenant_integrity_constraints.php --force` → `M01_ROLLBACK_EC=0`.
- Post-chequeo:
  - Constraints objetivo ausentes: `COUNT(*)=0` en `information_schema.TABLE_CONSTRAINTS` para `roles_tenant_id_id_unique`, `tenant_memberships_tenant_id_role_id_foreign`, `customers_tenant_id_user_id_membership_foreign`.
  - Registro de migración eliminado: `COUNT(*)=0` en `migrations` para `2026_11_19_000001_tenant_integrity_constraints`.
- Resultado: **rollback exitoso y verificable** (estructura/registro revertidos).

## 2) Rollback de migración 000002 (tras M-06 válido)
- Secuencia (log `m01-m08-ejecucion.log`, 08:19:46): tras aplicar `2026_11_19_000002_normalize_email_columns` con éxito en escenario sin colisiones (M-06), se ejecutó `php artisan migrate:rollback --path=database/migrations/2026_11_19_000002_normalize_email_columns.php --force` → `M06_ROLLBACK_EC=0`.
- Post-chequeo:
  - Registro de migración eliminado: `COUNT(*)=0` para `2026_11_19_000002_normalize_email_columns`.
  - Estado de datos tras `down()` (según implementación `DB::raw('LOWER(TRIM(email))')` en users/customers):
    - `users`: `email_normalized` = `foo@bar.test`, `baz@qux.test` (equivalente funcional al estado normalizado para esos valores).
    - `customers`: id1 `client@mail.test`, id2 `NULL`, id3 `''` (cadena vacía). Antes del rollback (post-up M-06) id3 era `NULL` (normalizador devolvió `NULL` para vacío); el `down()` aplicó `LOWER(TRIM(email))` produciendo `''` en vez de `NULL`.
- Resultado: **rollback de registro/ejecución exitoso (`EC=0`)**, con diferencia semántica documentada en `customers.email_normalized` para email vacío (`NULL` tras `up` vs `''` tras `down`) derivada de la lógica de `down()` frente a `EmailNormalizer::normalizeOrNull` (ver incidencias).

## 3) Casos no sujetos a rollback por no haberse aplicado la migración objetivo
- M-02, M-03, M-04 (000001) y M-05 (000002): la migración objetivo falló/bloqueó con `EC!=0` y no quedó registrada en `migrations` ni con constraints/efectos objetivo persistidos según chequeos; por tanto no aplica `migrate:rollback` sobre ellas (no hay paso aplicado que revertir en la tabla de migraciones).

## 4) Limpieza/rollback de estado del entorno temporal (alcance autorizado)
- Al finalizar cada bloque de escenarios y en cierre se ejecutó reset controlado del esquema temporal: `DROP TABLE IF EXISTS` de todas las tablas en `mb_barber_migtest_20261119` con `FOREIGN_KEY_CHECKS=0/1` (solo dentro del schema temporal). Verificaciones finales: `SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='mb_barber_migtest_20261119'` → `0` (registrado en `m01-m08-ejecucion.log` y `m01-m08-completion.log`/consulta final). Estado final: schema temporal limpio (sin tablas ni historial de migraciones).
- No se ejecutaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`. No se afectaron otros schemas.
