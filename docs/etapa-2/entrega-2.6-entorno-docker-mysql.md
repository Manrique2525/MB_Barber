# Entrega 2.6 - Entorno Docker MySQL aislado y validación de integración (Etapa 2)

- **Fecha:** 2026-11-20
- **Alcance:** Entorno MySQL 8.4.13 en Docker (aislado, 127.0.0.1:3310) para integración/pruebas de Etapa 2 B.1. Sin modificar instancias/bases protegidas ni archivos de configuración protegidos del repositorio.
- **Estado global:** **APROBADO CON OBSERVACIONES (alcance Docker)**. Migraciones B.1 aplicadas y verificadas, suites Unit/Feature ejecutadas en verde sobre la BD Docker autorizada (con 1 suite omitida por salvaguarda de diseño). Fase 1.1 y Etapa 2 no cerradas; D-08, D-15, D-20: `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.

## 1. Infraestructura Docker creada
- **Archivos (repositorio):** `infra/docker/mysql/compose.yaml`, `infra/docker/mysql/README.md`, `infra/docker/mysql/.env.example`, `infra/docker/mysql/.gitignore`.
- **Archivo local de secretos:** `infra/docker/mysql/.env` (ignorado por Git; no versionado; no expuesto). Contiene parámetros de contenedor/BD/usuario/puerto y contraseñas robustas generadas localmente.
- **Imagen/contenedor/volumen/red:**
  - Contenedor: `mb-barber-mysql-integration` (`mysql:8.4.13`, estado `running`, health `healthy`).
  - Puerto publicado: `127.0.0.1:3310 -> 3306/tcp` (solo loopback).
  - Volumen persistente exclusivo: `mb_barber_mysql_integration_data` (driver local).
  - Base de datos: `mb_barber_stage2_integration`.
  - Usuario de aplicación/pruebas: `mb_barber_stage2_test` (no root para Laravel/PHPUnit).
- **Aislamiento:** independiente de `MySQL80`/3306 y `MySQL84`/3307; no se usó `down -v` ni `prune`; contenedores/volúmenes ajenos preservados.
- **Herramientas:** Docker 29.7.2 / Compose v5.3.1 (motor iniciado localmente para la operación).

## 2. Identidad, salud y configuración del servidor
- **Verificación en contenedor:** `@@version=8.4.13`, `@@port=3306` (mapeado a host `127.0.0.1:3310`), `@@character_set_server=utf8mb4`, `@@collation_server=utf8mb4_unicode_ci`.
- **Conexión Laravel (efímera, verificada por `php artisan tinker`):** `driver=mysql | host=127.0.0.1 | port=3310 | database=mb_barber_stage2_integration | username=mb_barber_stage2_test | server=8.4.13 | server_port=3306`.
- **Salud:** contenedor `healthy` durante validaciones.

## 3. Privilegios y aislamiento de acceso
- **Cuenta de aplicación (`mb_barber_stage2_test`):** `USAGE` en `*.*` y privilegios mínimos sobre `` `mb_barber_stage2_integration`.* ``: `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES` (sin `GRANT OPTION`, sin privilegios globales adicionales).
- **Pruebas de capacidad/acceso:**
  - CRUD en tabla de prueba dentro de la BD autorizada: correcto.
  - `CREATE DATABASE` desde la cuenta de aplicación: denegado (`1044`, acceso insuficiente) — confirma ausencia de privilegios administrativos/globales de creación.
  - Reinicio del contenedor: datos/estado conservados (volumen persistente).
- **Bases/instancias protegidas no accedidas ni modificadas:** `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, MySQL80/3306, MySQL84/3307.

## 4. Configuración efímera utilizada (sin tocar archivos protegidos)
- **Laravel/Artisan:** variables de entorno de proceso (`APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3310`, `DB_DATABASE=mb_barber_stage2_integration`, `DB_USERNAME`, `DB_PASSWORD`, `DB_URL=''`) cargadas desde `infra/docker/mysql/.env` sin impresión de secretos; sin modificar `.env`, `.env.testing`, `.env.migration`, `phpunit.xml` ni `config/database.php`.
- **PHPUnit:** copia temporal **fuera del repositorio** (`%TEMP%\phpunit.mb-barber-stage2.docker.xml`) con conexión apuntando al entorno Docker; utilizada para suites; **eliminada de forma segura al finalizar** (contenido sobrescrito y archivo borrado). `phpunit.xml` del repositorio permanece intacto (apunta a `mb_barber_testing`).

## 5. Migraciones ejecutadas (BD Docker)
- **Comando:** `php artisan migrate --force` (entorno efímero verificado) — **exit 0** (`INFO Nothing to migrate` en ejecuciones posteriores; esquema ya aplicado).
- **Estado (`migrate:status`):** 13 migraciones en `[1] Ran`, incluyendo B.1:
  - `2026_11_20_000001_create_audit_logs_table` — Ran
  - `2026_11_20_000002_create_barbers_table` — Ran
  - `2026_11_20_000003_sync_audit_view_permission` — Ran
- **Comando de sincronización:** `php artisan mb:permissions:sync-audit-view` ejecutado 2 veces (idempotente): `Permiso audit.view asegurado. Permiso creado: no. Roles actualizados: 0` (ambas ejecuciones).

## 6. Tablas, índices, claves foráneas y permisos verificados
- **Tablas presentes:** `audit_logs`, `barbers`, `branches`, `cache`, `cache_locks`, `customers`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `permission_role`, `permissions`, `roles`, `services`, `sessions`, `tenant_memberships`, `tenant_slugs`, `tenants`, `users`.
- **`audit_logs`:** creada con columnas/contexto JSON, FKs a `tenants`/`users` (null on delete) e índices `(tenant_id,created_at)`, `(tenant_id,module,created_at)`, `(user_id,created_at)`, `(auditable_type,auditable_id)` según migración aplicada.
- **`barbers`:** creada con `public_id` único, FKs a `tenants` (CASCADE), `users` (SET NULL), unicidad `(tenant_id,user_id)`, índices `(tenant_id,is_active)` y `(tenant_id,last_name,first_name)`.
- **FK compuesta (verificada en `information_schema`):** `barbers_tenant_id_user_id_membership_foreign` (`tenant_id,user_id`) -> `tenant_memberships(tenant_id,user_id)` con `DELETE_RULE=RESTRICT`, `UPDATE_RULE=CASCADE`.
- **Permiso:** `audit.view` presente en `permissions` (conteo 1) e idempotente.

## 7. Pruebas automatizadas ejecutadas (Docker, config efímera)
| Suite / alcance | Resultado | Tests | Aserciones | Tiempo | Código salida | Notas |
|---|---:|---:|---:|---:|---:|---|
| Unit (`--testsuite Unit`) | OK | 17 | 53 | ~23 ms | 0 | Incluye saneamiento de auditoría. |
| Feature (todas las suites con BD, excl. `EmailNormalizationMigrationRemediationTest`) | OK | 83 | 538 | ~45 s | 0 | Auth/recuperación, multi-tenancy/tenant, autorización/módulos (barberos, sucursales, clientes, servicios), auditoría, dashboard, autenticación, moneda, páginas técnicas, settings. |
| `EmailNormalizationMigrationRemediationTest` | Omitida (segura) | 11 skipped | 0 | ~0.4 s | 0 | Salvaguarda: requiere base temporal `mb_barber_migtest`; no se ejecuta contra `mb_barber_stage2_integration`. |
| **Total ejecutado/omitido** | — | **111 (100 passed, 11 skipped)** | **591** | — | — | Sin fallos ni errores. |

## 8. Validaciones funcionales adicionales (evidencia)
- **Persistencia y CRUD de barberos / relación tenant-user / aislamiento entre tenants:** cubierto y en verde por `BarberManagementTest`, `BarberAuthorizationTest`, `TenantIsolationTest`, `TenantResolutionTest`, `TenantSettingsTest` y suites de módulos tenant-scoped.
- **FK compuesta y comportamiento RESTRICT al eliminar membresía asociada:** verificado por `information_schema` (RESTRICT/CASCADE) y por comprobación transaccional en tinker (eliminación de `tenant_memberships` asociada a `barbers` rechazada con excepción de consulta; transacción revertida sin residuos).
- **Eventos y acceso a auditoría:** cubierto y en verde por `AuditLoggingTest` y `AuditAccessTest`; `audit.view` sincronizado/idempotente.
- **Dashboard con datos reales (sin datos inventados):** cubierto y en verde por `DashboardStateTest`.
- **Autenticación y recuperación de acceso:** cubierto y en verde por `AuthenticationTest` y `PasswordRecoveryTest`.

## 9. Defectos encontrados y correcciones realizadas
- **Corregido (prueba):** `tests/Feature/Auth/PasswordRecoveryTest.php::test_forgot_password_request_is_throttled` ajustado para validar el throttling real del broker de restablecimiento de contraseña sobre un usuario existente (flujo: envío exitoso genera token y el siguiente intento dentro de la ventana devuelve error de throttle), alineado con el comportamiento de `PasswordBroker` (no throttle para usuario inexistente, respuesta anti-enumeración uniforme). Resultado: prueba y suite de recuperación en verde.
- **Inconsistencia transitoria de esquema (entregas previas, resuelta):** se observaron errores `1050/1146` (p.ej. tablas existentes/ausentes) durante ejecuciones anteriores atribuidos a estado intermedio de la BD por intentos previos. Se confirmó coherencia final (20 tablas, 13 migraciones registradas, `migrate:status`/`migrate --force` consistentes) y todas las suites objetivo se ejecutaron exitosamente en procesos limpios sobre el esquema estable. No se aplicaron comandos destructivos ni se afectaron entornos protegidos.

## 10. Riesgos residuales
- Validación acotada a la BD Docker `mb_barber_stage2_integration` (127.0.0.1:3310); **no** equivale a validación sobre `mb_barber_testing` ni bases protegidas.
- `EmailNormalizationMigrationRemediationTest` no ejecutada en esta BD por salvaguarda de base temporal dedicada (requiere `mb_barber_migtest`); su comportamiento no se revalidó aquí.
- Revocación completa de sesiones tras reset depende del driver (eliminación directa solo en driver `database`); entregabilidad SMTP, compatibilidad de tokens/expiración en entorno real no verificadas en ejecución.
- UI/navegador: inspección visual/consola y dashboard autenticado no validados en navegador real en este entorno.
- Gobernanza: D-08, D-15, D-20 `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`. Fase 1.1 y Etapa 2 no cerradas.

## 11. Archivos modificados/creados (Entrega 2.6)
- **Creados:** `infra/docker/mysql/compose.yaml`, `infra/docker/mysql/README.md`, `infra/docker/mysql/.env.example`, `infra/docker/mysql/.gitignore`, `docs/etapa-2/entrega-2.6-entorno-docker-mysql.md`.
- **Modificado (corrección de prueba):** `tests/Feature/Auth/PasswordRecoveryTest.php`.
- **Actualizados (documentación de estado):** `docs/etapa-2/pruebas/05-validaciones-b1-migraciones-y-entorno.md`, `docs/etapa-2/incidencias/06-incidencias-y-pendientes.md`.
- **No modificados (protegidos):** `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php`. Sin cambios en migraciones históricas ni evidencias de Fase 1.1.

## 12. Estado de entornos protegidos
- `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`: **no accedidas ni modificadas**.
- MySQL80/3306, MySQL84/3307, servicios Windows, PATH, Herd/PHP/Composer/Node globales: **sin cambios**.
- Sin commits/push ni operaciones Git destructivas.

## 13. Conservación y operación segura del entorno Docker
- Entorno conservado (contenedor/volumen activos, sin `-v`/prune). Operación: `docker compose -f infra/docker/mysql/compose.yaml up -d|stop|down` (nunca `down -v`). Reanudar pruebas con configuración efímera verificada y secretos locales no expuestos.
- Ver `infra/docker/mysql/README.md` para respaldo/restauración y actualización sin pérdida de datos.

## 14. Conclusión y próximos pasos recomendados
- **Conclusión:** la infraestructura Docker aislada y las migraciones B.1 son operables y verificadas en `mb_barber_stage2_integration` (MySQL 8.4.13, 3310) con Unit/Feature en verde y validaciones funcionales cubiertas por pruebas y comprobaciones de esquema/integridad.
- **Próximos pasos (bajo autorización):** (1) validar en navegador real (UI/consola, flujo autenticado y dashboard) y entregabilidad/driver de sesiones para recuperación de contraseña; (2) ejecutar/adecuar `EmailNormalizationMigrationRemediationTest` solo contra una base temporal dedicada autorizada (`mb_barber_migtest`); (3) cerrar evidencias de gobernanza (D-08, D-15, D-20) y formalizar Fase 1.1/Etapa 2 cuando corresponda.
