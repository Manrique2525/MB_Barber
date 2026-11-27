# Arquitectura Etapa 2 (Fase B.1 - estado actual)

## Stack y base
- Backend: Laravel 13 + Inertia Laravel 3, PHP 8.4.23.
- Frontend: React 19.3.1, TypeScript 5.9.3, `@inertiajs/react`, Tailwind CSS 4, Vite 8.3.8.
- DB objetivo: MySQL 8.4 LTS (entorno documentado: MySQL 8.4.13 `127.0.0.1:3307` en trabajo previo). No se modifican bases/configuraciones protegidas en B.1.
- Idioma: `es` / `es_MX`.

## Organización B.1
- **Rutas:** `routes/web.php` incluye auth/recuperación (guest, throttled), selección de tenant y espacio `app/{tenantSlug}` con dashboard, auditoría (`/audit`), settings, branches, customers, services y barberos (`resource` + `PATCH /barbers/{barber}/toggle`).
- **Multi-tenant:** `TenantContext`, `TenantSession`, `TenantSlugService`, `ResolveTenant`, scope `BelongsToTenant`, policies/permisos por `public_id`.
- **Autenticación/recuperación:** controladores/requests Auth, broker nativo con `email_normalized`, respuestas anti-enumeración, invalidación de sesiones driver-aware en reset.
- **Auditoría:** `AuditLog` (migración pendiente), `AuditLogger` (saneamiento recursivo fail-safe), `AuditLogPolicy` (`audit.view`), `AuditLogController`/`AuditLogIndexRequest`, vista `resources/js/pages/App/Audit/Index.tsx`.
- **Barberos:** `Barber` (migración pendiente), `BarberPolicy`, `BarberRequest`, `BarberController` (CRUD/show/toggle, filtros, resiliencia sin tabla), factory, vistas `resources/js/pages/App/Barbers/*` y `BarberForm`.
- **Dashboard:** métricas reales/estados explícitos, actividad condicionada a `audit.view` y disponibilidad de `audit_logs`, alineación de barberos con fallback sin migración.
- **Permisos:** `PermissionCatalog` con `audit.view` y `barbers.*`; sync idempotente preparado (`TenantProvisioner`, comando `mb:permissions:sync-audit-view`, migración `2026_11_20_000003`).

## Flujo de acceso
1. Login por `email_normalized`, regeneración de sesión y resolución de membresías activas.
2. 0/1/>1 membresías: bloqueo, acceso directo o selección explícita.
3. `ResolveTenant`: valida slug/canonización, sesión/membresía coherente y tenant activo; aplica contexto y permisos.

## Estado
- Implementación B.1 integrada en código (backend/frontend/pruebas/docs). Migraciones y sincronización de permisos en BD, así como pruebas Feature/integración y verificación runtime, pendientes por restricciones de entorno protegido.
- Fase 1.1 no cerrada; D-08/D-15/D-20 `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.
