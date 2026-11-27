# Auditoría (Etapa 2 / B.1)

## Componentes
- **Migración (pendiente):** `database/migrations/2026_11_20_000001_create_audit_logs_table.php` crea `audit_logs` (append-only por diseño, sin `updated_at`; FKs nullable; índices por tenant/fecha, módulo, usuario y auditable). No aplicada.
- **Modelo:** `app/Models/AuditLog.php` (`$timestamps = false`, `context` array, relación usuario).
- **Logger:** `app/Support/AuditLogger.php` registra tenant (contexto/explícito), usuario autenticado, acción, módulo, auditable, resultado, contexto saneado y `created_at`. Saneamiento recursivo con límite de profundidad, excluye claves sensibles (`password`, `token`, `secret`, `credential`, `authorization`, `cookie`, `session`, `remember`) y valores no escalares; captura excepciones y las reporta sin interrumpir el flujo de negocio ni exponer información sensible.
- **Policy:** `app/Policies/AuditLogPolicy.php` permite lectura solo con `audit.view`, usuario/membresía/contexto coherentes y pertenencia del registro al tenant; create/update/delete denegados.
- **Consulta:** `GET /app/{tenantSlug}/audit` (`AuditLogController@index`, `AuditLogIndexRequest`) con aislamiento por tenant, filtros validados (`module`, `action`, `result`, `user_id`, `date_from`, `date_to`), paginación y respuesta sin `context` sensible. Si la tabla no está disponible, responde en modo no disponible controlado.

## Permisos y sincronización
- `audit.view` definido en `PermissionCatalog` (owner/admin; staff sin acceso).
- Sincronización idempotente preparada en `TenantProvisioner::syncAuditViewPermission()`, comando `php artisan mb:permissions:sync-audit-view` y migración `2026_11_20_000003_sync_audit_view_permission.php` (solo adjunta a roles autorizados existentes; no revoca en `down`). **No ejecutados** contra BD.

## Eventos registrados (B.1, según implementación)
- Autenticación/recuperación: intentos/fallos/bloqueos, login exitoso/selección, logout, solicitud y resultado de restablecimiento.
- Administración: `tenant.settings.updated`, `branch.*`, `customer.*`, `service.*`.
- Barberos: `barber.created`, `barber.updated`, `barber.activated`, `barber.deactivated`, `barber.deleted` (incluye cambios de estado detectados en edición).

## Limitaciones
- Persistencia real y consultas en BD no verificadas (migración no aplicada, Feature tests no ejecutados).
- Consistencia transaccional obligatoria de todos los eventos críticos no garantizada por diseño fail-safe del logger (prioriza no romper operaciones); evaluar por evento según criticidad.
- Fase 1.1 no cerrada; D-08/D-15/D-20 `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.
