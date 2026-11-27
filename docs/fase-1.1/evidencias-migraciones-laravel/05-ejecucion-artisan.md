# 05 — Ejecución de Artisan (migraciones reales)

- **Fecha/hora:** 2026-11-19 16:57:31 -06:00
- **Fase:** 1.1 — Etapa 4 (ejecución real de migraciones mediante Artisan)
- **Herramientas:** PHP 8.4.23 (Herd CLI), Laravel Framework 13.42.0, cliente MySQL 8.4.13
- **Destino demostrado previamente:** `mb_barber_migtest_20261119` @ 127.0.0.1:3307, MySQL84 (UUID esperado), usuario `mb_barber_migtest@127.0.0.1` (variables de entorno de proceso, sin modificar archivos persistentes)

## 1. Estado inicial (antes de ejecutar migraciones)

| Comando | Fecha/hora (aprox.) | EC | Resultado |
|---|---|---:|---|
| `php artisan migrate:status` | 2026-11-19 16:54:xx -06:00 (sesión de ejecución) | 1 | `ERROR  Migration table not found.` (base temporal vacía, sin tabla `migrations`) |

## 2. Ejecución de migraciones

| Comando | Fecha/hora | EC | Salida resumida |
|---|---|---:|---|
| `php artisan migrate --force` | 2026-11-19 16:54:19 -06:00 | 0 | `Preparing database` / `Creating migration table` (27.90ms). `Running migrations`: 10 migraciones ejecutadas en batch 1, todas `DONE` (ver detalle). |

### Migraciones ejecutadas (batch 1)

| Migración | Resultado | Tiempo reportado |
|---|---|---:|
| `0001_01_01_000000_create_users_table` | DONE | 55.87ms |
| `0001_01_01_000001_create_cache_table` | DONE | 30.49ms |
| `0001_01_01_000002_create_jobs_table` | DONE | 54.46ms |
| `2026_11_18_000001_create_tenancy_and_access_tables` | DONE | 362.19ms |
| `2026_11_18_000002_add_email_normalized_to_users_table` | DONE | 32.55ms |
| `2026_11_18_000003_create_branches_table` | DONE | 101.20ms |
| `2026_11_18_000004_create_customers_table` | DONE | 182.21ms |
| `2026_11_18_000005_create_services_table` | DONE | 69.00ms |
| `2026_11_19_000001_tenant_integrity_constraints` | DONE | 119.90ms |
| `2026_11_19_000002_normalize_email_columns` | DONE | 2.58ms |

- **Migraciones detectadas:** 10. **Ejecutadas:** 10. **Fallidas:** 0.

## 3. Estado final tras ejecución

| Verificación | Resultado | EC |
|---|---|---:|
| `php artisan migrate:status` | 10 migraciones en estado `[1] Ran` | 0 |
| Inspección en BD temporal (`information_schema.tables` / `migrations`) | 18 tablas base totales: `branches, cache, cache_locks, customers, failed_jobs, job_batches, jobs, migrations, password_reset_tokens, permission_role, permissions, roles, services, sessions, tenant_memberships, tenant_slugs, tenants, users`; tabla `migrations` con 10 registros (batch 1) en el orden esperado | 0 |

## 4. Prueba de rollback en entorno temporal (verificación operativa, Etapa 4/6 preliminar)

> Ejecutada en `mb_barber_migtest_20261119` con destino verificado; no se usaron `migrate:fresh/refresh/reset` ni `db:wipe`.

| Comando | EC | Resultado |
|---|---:|---|
| `php artisan migrate:rollback --force` | 0 | Revirtió las 10 migraciones del batch 1 (todas `DONE` en `down`) |
| `php artisan migrate:status` | 0 | 10 migraciones `Pending` |
| `php artisan migrate --path=database/migrations/0001_01_01_000000_create_users_table.php --force` | 0 | Migración individual ejecutada (`[1] Ran`) |
| Inspección BD | 0 | Tablas presentes: `migrations, password_reset_tokens, sessions, users` (coherente con migración base de usuarios) |
| `php artisan migrate:rollback --path=database/migrations/0001_01_01_000000_create_users_table.php --force` | 0 | Reversión individual exitosa |
| `php artisan migrate:status` | 0 | 10 migraciones `Pending` |

**Estado posterior a esta prueba:** base temporal en estado limpio (sin tablas de aplicación, migraciones pendientes), apta para ejecutar escenarios M-01 a M-08 con puntos de corte controlados.

## 5. Integridad de bases protegidas (verificación posterior)

| Esquema | Tablas (conteo) | Registros en `migrations` | Observación |
|---|---:|---:|---|
| `mb_barber` | 18 | 10 | Sin cambios |
| `mb_barber_testing` | 18 | 10 | Sin cambios |
| `mb_barber_migration_audit` | (no modificado; sin uso como destino de migraciones) | N/A | Conservada para auditoría |

## 6. Incidencias en esta etapa

- No se registraron fallos de migración ni cambios parciales no controlados durante `migrate --force`.
- No se modificaron archivos de migración, código de aplicación ni configuraciones persistentes.