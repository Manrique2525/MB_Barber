# 06 - Validación M-01..M-08 (ejecución real controlada)

- Fecha ejecución: 2026-11-20 08:18:16 -06:00 a 08:29:35 -06:00
- Motor/destino: MySQL 8.4.13 (`@@version`), `127.0.0.1:3307`, `@@server_uuid=741b35c4-e380-11f1-a2bd-d843ae7bc832`, `@@hostname=DESOFT`
- Base/cuenta: `mb_barber_migtest_20261119` / `mb_barber_migtest@127.0.0.1` (mínimos privilegios sobre schema temporal; credencial temporal rotada en memoria por sesión y rotada a valor no registrado al cierre)
- Verificación de destino: `DB::selectOne('select database() db, @@port p, current_user() cu, @@server_uuid u, version() v')` ejecutada antes de operaciones relevantes; resultados `ok=True` con `db/port/cu/u` esperados (101 verificaciones registradas en `m01-m08-ejecucion.log` + verificaciones en `m01-m08-completion.log`)
- Evidencia cruda: `docs/fase-1.1/evidencias-migraciones-laravel/m01-m08-ejecucion.log`, `docs/fase-1.1/evidencias-migraciones-laravel/m01-m08-completion.log`
- Método: por escenario, reset del esquema temporal (DROP de todas las tablas), `migrate --path=... --force` hasta el estado base requerido, seed sintético, ejecución/chequeo del caso, y chequeos SQL. No se usó `migrate:fresh/refresh/reset/db:wipe`. Nota: una ejecución inicial quedó abortada por timeout de herramienta con `M-08` incompleto (log truncado tras 3 pruebas de services/branch-check inicial); `M-08` se completó en corrida de terminación controlada (`m01-m08-completion.log`).

## M-01 - Flujo íntegro válido (migraciones objetivo + datos consistentes)
- Base aplicada: 0001..2026_11_18_000005 (`M01_BASE_OK=True`).
- Seed: tenant/slug/rol/usuario/membresía activa y 2 clientes (1 vinculado a usuario con membresía, 1 sin `user_id`) consistentes. `M01_SEED_EC=0`.
- Migración: `php artisan migrate --path=database/migrations/2026_11_19_000001_tenant_integrity_constraints.php --force` → `EC=0`.
- Chequeos: constraints presentes (`roles_tenant_id_id_unique`, `tenant_memberships_tenant_id_role_id_foreign`, `customers_tenant_id_user_id_membership_foreign`); registro en `migrations` (`batch 9`); `invalid_roles=0`, `missing_m=0`, `inactive_m=0`.
- Resultado observado: **PASS (aplica y valida con datos consistentes)**.

## M-02 - Roles/membresías cruzadas entre tenants (debe fallar/bloquear)
- Seed inconsistente: membership en tenant 2 con `role_id` de tenant 1. `invalid_roles` pre-migración = 1.
- Migración `000001` → `EC=1`, `RuntimeException`: "No se puede migrar: existen 1 membresías con un rol de otro tenant." (`2026_11_19_000001... FAIL 2.69ms`).
- Post-chequeo: migración no registrada (`count=0`), constraints objetivo no creados. Esquema no avanzó con 000001.
- Resultado observado: **PASS esperado (bloqueo correcto por prevalidación)**.

## M-03 - Customer vinculado a usuario sin membership en tenant (debe fallar/bloquear)
- Seed inconsistente: `customers.user_id` con usuario sin `tenant_memberships` en el tenant. `missing_m` pre-migración = 1.
- Migración `000001` → `EC=1`, `RuntimeException`: "No se puede migrar: existen 1 clientes vinculados a usuarios sin membresía en su tenant." (`FAIL 3.05ms`).
- Post-chequeo: migración no registrada, constraint `customers_tenant_id_user_id_membership_foreign` no creado.
- Resultado observado: **PASS esperado (bloqueo correcto)**.

## M-04 - Customer vinculado a membership inactiva (debe fallar/bloquear)
- Seed inconsistente: membership `is_active=0` y customer vinculado a ese usuario/tenant. `inactive_m` pre-migración = 1.
- Migración `000001` → `EC=1`, `RuntimeException`: "No se puede migrar: existen 1 clientes vinculados a membresías inactivas." (`FAIL 3.48ms`).
- Post-chequeo: migración no registrada.
- Resultado observado: **PASS esperado (bloqueo correcto)**.

## M-05 - Colisiones de email normalizado
- Intento 1 (caso de plan `User@Example.com` / `user@example.com`): seed rechazado por MySQL antes de 000002 → `EC=1`, `ERROR 1062 ... users.users_email_unique` (la tabla `users` tiene unique sobre `email` desde 0001; collation impidió insertar variantes solo por mayúsculas del mismo valor). Caso literal del plan **no reproducible** por restricción previa del esquema.
- Intento 2 (escenario equivalente de colisión al normalizar): reset + base+000001; seed con `(' user@example.com ',' user@example.com ')` y `('user@example.com','user@example.com')` aceptado (`users.email` distintos por espacios). Pre-estado: `email_normalized` distintos (` user@example.com ` vs `user@example.com`) pero `LOWER(TRIM(email))` colisiona (`n=user@example.com, t=2`).
- Migración `000002` → `EC=1`, `Illuminate\Database\UniqueConstraintViolationException` SQLSTATE[23000]/1062 en `update users ... email_normalized = user@example.com where id = 1` (violación `users.users_email_normalized_unique`, `FAIL 11.52ms`). No lanzó el `RuntimeException` de prechequeo de `users.email_normalized` duplicados porque los valores almacenados no eran duplicados antes del backfill.
- Post-chequeo: migración no registrada (`count=0`); filas permanecen con `email_normalized` de pre-seed (sin actualización parcial observable en valores finales: id1 ` user@example.com `, id2 `user@example.com`).
- Resultado observado: **BLOQUEO por colisión detectado a nivel BD, pero no gestionado por la prevalidación esperada del plan y caso literal no reproducible** (ver incidencias/limitaciones).

## M-06 - Normalización correcta sin colisiones
- Seed (base+000001): users `  Foo@Bar.test `, `BAZ@qux.test`; customers `  Client@Mail.TEST `, `NULL`, `''` (vacío). `M06_SEED_EC=0`.
- Migración `000002` → `EC=0` (`DONE 4.90ms` aprox. en corrida de terminación; registrada).
- Post-chequeo: `users.email_normalized` → `foo@bar.test`, `baz@qux.test`; `customers.email_normalized` → `client@mail.test`, `NULL`, `NULL` (cadena vacía normalizada a `NULL` vía `EmailNormalizer::normalizeOrNull`). Correcto.
- Resultado observado: **PASS (normalización correcta sin colisiones)**.

## M-07 - Claves compuestas, FKs e integridad (rechazo de inconsistencias)
- Estado: 10 migraciones aplicadas (incl. 000001/000002). Seed consistente (2 tenants/slugs/roles, 1 user, 1 membership activa).
- Pruebas (todas rechazadas por BD con datos previos intactos según conteos finales):
  - `FK_membership_role_cross_tenant`: INSERT membership (tenant 2, role de tenant 1) → `EC=1`, `ERROR 1452 (23000)` FK `tenant_memberships_tenant_id_role_id_foreign` (`roles(tenant_id,id)`).
  - `FK_customer_membership_missing_for_tenant`: INSERT customer (tenant 2, user con membership solo en tenant 1) → `EC=1`, `ERROR 1452 (23000)` FK `customers_tenant_id_user_id_membership_foreign`.
  - `UQ_branches_tenant_name_duplicate`: INSERT dos branches mismo tenant/nombre → `EC=1`, `ERROR 1062 (23000)` unique `branches.branches_tenant_id_name_unique`.
- Conteos post-pruebas: `tenant_memberships=1`, `customers=0`, `branches=1` (solo registros válidos/previos; rechazos no persistieron).
- Resultado observado: **PASS (FKs compuestas/únicos rechazan inconsistencias)**.

## M-08 - Catálogos base (branches/services) válidos e inválidos
- Evidencia de terminación: `m01-m08-completion.log` (estado 10 migraciones aplicadas, seed tenant/slug).
- Pruebas:
  - `VALID_service`: INSERT service válido (duración 30, price_minor 15000, tax_included 1) → `EC=0`, fila persistida.
  - `INVALID_service_negative_price`: `price_minor=-1` → `EC=1`, `ERROR 1264 (22003) Out of range value for column 'price_minor'` (columna `bigint unsigned`).
  - `INVALID_duplicate_service_name_same_tenant`: nombre duplicado mismo tenant → `EC=1`, `ERROR 1062 (23000)` `services.services_tenant_id_name_unique`.
  - `VALID_branch`: INSERT branch válido → `EC=0`, fila persistida.
  - `INVALID_duplicate_branch_name_same_tenant`: nombre duplicado mismo tenant → `EC=1`, `ERROR 1062 (23000)` `branches.branches_tenant_id_name_unique`.
- Conteos finales de escenario: `services=1`, `branches=1` (solo válidos).
- Inspección de esquema (`information_schema.columns`): `branches/services` con claves esperadas (PK auto_increment, `public_id` unique, `tenant_id` index/FK en migraciones base, `name` varchar(120), `is_active` tinyint default 1; `services.duration_minutes` smallint unsigned default 30, `price_minor` bigint unsigned default 0, `tax_included` tinyint default 1). Defaults/tipos coherentes con restricciones observadas.
- Resultado observado: **PASS (catálogos aceptan válidos y rechazan inválidos según restricciones definidas)**.
