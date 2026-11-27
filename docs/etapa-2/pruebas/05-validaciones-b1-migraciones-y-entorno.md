# Validaciones B.1 y estado de migraciones

## Actualización Entrega 2.6 (2026-11-20, entorno Docker aislado)
- **Entorno:** MySQL 8.4.13 en Docker `127.0.0.1:3310`, BD `mb_barber_stage2_integration`, contenedor `mb-barber-mysql-integration` (healthy), volumen `mb_barber_mysql_integration_data`. Configuración efímera (proceso/temp PHPUnit fuera del repo); sin modificar `.env*`, `phpunit.xml`, `config/database.php` ni bases/instancias protegidas (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, 3306/3307).
- **Migraciones B.1 (aplicadas en Docker):** `2026_11_20_000001_create_audit_logs_table`, `2026_11_20_000002_create_barbers_table`, `2026_11_20_000003_sync_audit_view_permission` en estado `[1] Ran` (`migrate:status` 13/13). `php artisan mb:permissions:sync-audit-view` idempotente (2 ejecuciones sin cambios). FK compuesta `barbers(tenant_id,user_id)->tenant_memberships(tenant_id,user_id)` verificada (RESTRICT/CASCADE); `audit.view` presente (conteo 1).
- **Pruebas (Docker):** Unit **17 passed, 53 assertions, exit 0**. Feature (todas las suites con BD excepto `EmailNormalizationMigrationRemediationTest`) **83 passed, 538 assertions, exit 0**. `EmailNormalizationMigrationRemediationTest` **11 skipped, 0 assertions, exit 0** por salvaguarda (requiere BD temporal `mb_barber_migtest`). Total: **100 passed, 11 skipped, 591 assertions**.
- **Corrección aplicada:** `tests/Feature/Auth/PasswordRecoveryTest.php::test_forgot_password_request_is_throttled` ajustada al throttling real del broker (usuario existente; respuesta anti-enumeración preservada). **Defecto transitorio previo:** errores `1050/1146` en ejecuciones anteriores por estado intermedio de BD; esquema final coherente y suites en verde en procesos limpios.
- **Detalle completo:** `docs/etapa-2/entrega-2.6-entorno-docker-mysql.md`.

## Validaciones seguras ejecutadas (reales, previas)
| Validación | Resultado | Código de salida | Evidencia |
|---|---|---:|---|
| `php -l` (archivos PHP B.1 modificados/creados clave) | Correcto, sin errores de sintaxis | 0 (por archivo) | Modelos, policies, requests, controllers, soporte, comando, factory, rutas, migraciones `2026_11_20_000001/000002/000003`, concern/pruebas nuevas |
| `npm run typecheck` (`tsc --noEmit`) | Correcto | 0 | Salida sin errores |
| `npm run build` (`vite build`) | Correcto | 0 | Build completado (~862 ms) |
| `vendor\bin\phpunit --testsuite Unit` | Correcto | 0 | 17 pruebas, 53 aserciones, 0 fallos, 0 errores (incluye `AuditLoggerSanitizationTest`; 1 fallo inicial de aserción corregido y suite re-ejecutada en verde) |

## Pruebas de integración (estado)
- **Docker (2026-11-20):** ejecutadas y en verde según tabla de Entrega 2.6 (Unit/Feature). `EmailNormalizationMigrationRemediationTest` omitida por salvaguarda de base temporal dedicada.
- **Entornos protegidos / configuración por defecto del repo:** `phpunit.xml` sigue apuntando a `mb_barber_testing:3307` (base protegida); no se ejecutaron pruebas de escritura contra bases protegidas. Las ejecuciones en Docker usaron configuración efímera externa.

## Migraciones B.1 (estado por entorno)

### `2026_11_20_000001_create_audit_logs_table.php`
- **Objetivo:** crear tabla `audit_logs` para registro append-only de eventos.
- **Estructura:** `id`, `tenant_id` nullable FK `tenants` (nullOnDelete), `user_id` nullable FK `users` (nullOnDelete), `action`(100), `module`(100), `auditable_type`(150)/`auditable_id`(100) nullable, `result`(30), `context` json nullable, `created_at` timestamp; índices `(tenant_id, created_at)`, `(tenant_id, module, created_at)`, `(user_id, created_at)`, `(auditable_type, auditable_id)`.
- **Dependencias/orden:** requiere `tenants` y `users`; ejecutada tras esquema base.
- **Reversibilidad:** `down()` elimina la tabla (pérdida de datos de auditoría si existieran).
- **Riesgos:** pérdida de historial si se revierte tras uso.
- **Estado:** **Aplicada en Docker 3310 (`mb_barber_stage2_integration`)**. No aplicada en entornos protegidos.

### `2026_11_20_000002_create_barbers_table.php`
- **Objetivo:** crear tabla `barbers` para perfiles de barbero por tenant.
- **Estructura:** `id`, `public_id`(26) unique, `tenant_id` FK `tenants` cascadeOnDelete, `user_id` nullable FK `users` nullOnDelete, nombres, contacto, `avatar_path`, `is_active`, timestamps; unique `(tenant_id,user_id)`; índices `(tenant_id,is_active)`, `(tenant_id,last_name,first_name)`; FK compuesta `(tenant_id,user_id)` -> `tenant_memberships(tenant_id,user_id)` con `restrict` en delete y `cascade` en update.
- **Dependencias/orden:** requiere `tenants`, `users` y `tenant_memberships` compatible.
- **Reversibilidad:** `down()` elimina la tabla.
- **Riesgos:** `restrict` impide eliminar membresías asociadas a barberos (integridad deseada). Verificada en Docker (RESTRICT/CASCADE).
- **Estado:** **Aplicada en Docker 3310**. No aplicada en entornos protegidos.

### `2026_11_20_000003_sync_audit_view_permission.php`
- **Objetivo:** sincronizar idempotentemente `audit.view` en roles autorizados de tenants existentes.
- **Mecanismo:** invoca `TenantProvisioner::syncAuditViewPermission()` (idempotente; no concede a roles no autorizados).
- **Dependencias/orden:** requiere tablas/código de permisos/roles; idempotente.
- **Reversibilidad:** `down()` no revoca (intencional).
- **Riesgos:** requiere consistencia de esquema; re-ejecutable.
- **Estado:** **Aplicada en Docker 3310**; comando de sync verificado idempotente. No aplicada en entornos protegidos.

## Propuesta de entorno MySQL aislado (histórica, Entrega 2.3)
- Documentada previamente (3307/3308, base/usuario dedicados). **Implementación alternativa ejecutada en Entrega 2.6 mediante Docker aislado (127.0.0.1:3310)**; MySQL80/3306 y MySQL84/3307 permanecen intactos.
