# Fase 1.1 — Migraciones e integridad

- **Fecha:** 2026-11-19
- **Motor:** MySQL 8.4.13 LTS.
- **Cuenta de migración:** `mb_barber_migrator` mediante entorno `migration`.
- **Base de aplicación:** `mb_barber`.
- **Base de pruebas:** `mb_barber_testing`, migrada automáticamente por `RefreshDatabase`.

## 1. Migraciones nuevas

### 1.1 `2026_11_19_000001_tenant_integrity_constraints.php`

**Objetivo:** impedir referencias entre tenants a nivel de base de datos.

Cambios en `up()`:

1. `roles`: agrega `UNIQUE (tenant_id, id)` con nombre `roles_tenant_id_id_unique`.
2. `tenant_memberships`: elimina `tenant_memberships_role_id_foreign` y crea `tenant_memberships_tenant_id_role_id_foreign`:
   - Columnas locales: `(tenant_id, role_id)`.
   - Referencia: `roles(tenant_id, id)`.
   - `ON UPDATE CASCADE`, `ON DELETE RESTRICT`.
3. `customers`: elimina `customers_user_id_foreign` y crea `customers_tenant_id_user_id_membership_foreign`:
   - Columnas locales: `(tenant_id, user_id)`.
   - Referencia: `tenant_memberships(tenant_id, user_id)`.
   - `ON UPDATE CASCADE`, `ON DELETE RESTRICT`.

Prechequeos antes de tocar el esquema:

- Membresías con rol de otro tenant.
- Clientes con `user_id` sin membresía en su mismo tenant.
- Clientes vinculados a membresías inactivas.

Si algún prechequeo encuentra datos, la migración lanza `RuntimeException` y no modifica el esquema. No se borra ni se reescribe dato alguno.

`down()` restaura las FKs simples originales y elimina el índice único agregado. No elimina tablas ni columnas.

Resultado en `mb_barber`:

```text
2026_11_19_000001_tenant_integrity_constraints -> DONE
```

### 1.2 `2026_11_19_000002_normalize_email_columns.php`

**Objetivo:** dejar `users.email_normalized` y `customers.email_normalized` en una única forma canónica usando el mismo normalizador de la aplicación.

Cambios en `up()`:

1. Detecta duplicados existentes en `users.email_normalized` antes de actualizar.
2. Recorre `users` en chunks de 100 por `id` y aplica `EmailNormalizer::normalize()` sobre `email`.
3. Recorre `customers` en chunks de 100 por `id` y aplica `EmailNormalizer::normalizeOrNull()` sobre `email`.

Si existen duplicados normalizados, la migración se detiene con `RuntimeException`. No se eliminan cuentas ni se fusionan registros.

`down()` restaura el criterio previo `LOWER(TRIM(email))` como mecanismo de reversión no destructivo.

Resultado en `mb_barber`:

```text
2026_11_19_000002_normalize_email_columns -> 4.87ms DONE
```

## 2. Migraciones de Fase 1 no modificadas

No se editaron migraciones ya ejecutadas de Fase 1:

- `2026_11_18_000001_create_tenancy_and_access_tables.php`
- `2026_11_18_000002_add_email_normalized_to_users_table.php`
- `2026_11_18_000003_create_branches_table.php`
- `2026_11_18_000004_create_customers_table.php`
- `2026_11_18_000005_create_services_table.php`

Las correcciones de integridad y normalización se hicieron exclusivamente con migraciones nuevas.

## 3. Validación en aplicación

La base de datos es la última defensa. Además:

- `CustomerRequest` valida memberships activas del tenant actual.
- `BelongsToTenant` falla cerrado sin contexto y bloquea cambios de `tenant_id`.
- `TenantProvisioner` valida moneda y escala ISO antes de crear un tenant.
- `User` y `LoginRequest` usan `EmailNormalizer`.
- `ResolveTenant` valida `tenant_id` y `membership_id` de sesión.

## 4. Pruebas de integridad

| Prueba | Verificación |
|---|---|
| `TenantResolutionTest::test_composite_foreign_keys_reject_cross_tenant_references` | Rechazo de inserción directa de membresía con rol ajeno y de cliente con usuario ajeno. |
| `TenantResolutionTest::test_tenant_scoped_queries_fail_closed_without_a_context` | Sin contexto no se consultan modelos tenant-scoped. |
| `TenantResolutionTest::test_an_existing_record_cannot_be_moved_to_another_tenant` | No se puede mover un registro existente a otro tenant. |
| `CustomerManagementTest` | Rechazo de usuarios ajenos y de membresías inactivas; preservación de vínculo en update. |
| `AuthenticationTest::test_login_accepts_uppercase_and_padded_email` | Normalización compartida de email en login. |

## 5. Comandos ejecutados

```powershell
& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' artisan migrate --env=migration --force
& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' artisan test --compact
```

No se ejecutaron `migrate:fresh`, `db:wipe`, `DROP TABLE` ni eliminación de bases.
