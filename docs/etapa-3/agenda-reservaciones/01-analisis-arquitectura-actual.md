# 01 — Análisis de arquitectura actual

## 1. Resumen ejecutivo
MB Barber tiene base multi-tenant operativa en Laravel + Inertia React + TypeScript + MySQL. Resuelve identidad tenant, membresías, permisos, aislamiento por `tenant_id`, auditoría básica y CRUDs base. **No existe implementación de agenda/reservaciones**; el dashboard solo tiene placeholder `appointments_today` `pending_module` (`app/Http/Controllers/App/DashboardController.php`).

D-AR-01..D-AR-16 aprobadas el 23/11/2026. Este documento contrasta la base real con el impacto requerido.

## 2. Evidencia revisada (código real)

### 2.1 Multi-tenant y contexto
- `app/Support/TenantContext.php`: contexto request-scoped (tenant, membership, user, permisos).
- `app/Support/TenantSession.php`: sesión `tenant_context.tenant_id`, `tenant_context.membership_id`.
- `app/Http/Middleware/ResolveTenant.php`: slug normalizado/reservado/canónico, auth, membership activa, coherencia sesión, carga permisos.
- `app/Support/TenantSlugService.php`, `config/tenant.php`: slugs reservados/alias/current.
- `app/Providers/AppServiceProvider.php`: `TenantContext` scoped.

### 2.2 Aislamiento de datos
- `app/Models/Concerns/BelongsToTenant.php`: global scope por `tenant_id`; asignación/validación create/update; exige contexto en consultas.
- `app/Models/Concerns/HasPublicId.php`: ULID `public_id`, route key.
- Tenant-scoped: `Branch`, `Customer`, `Service`, `Barber`, `Role`, `TenantMembership`. `AuditLog` filtra por tenant pero no usa `BelongsToTenant`.

### 2.3 Autorización
- `app/Http/Middleware/EnsureTenantPermission.php`: permiso por contexto/membresía.
- `app/Policies/Concerns/ChecksTenantPermissions.php`: tenant actual + usuario + permiso + pertenencia.
- Policies: Branch/Customer/Service/Barber/Tenant/Audit.
- `app/Support/PermissionCatalog.php`: `tenant.*`, `team.view`, `audit.view`, `branches.*`, `customers.*`, `services.*`, `barbers.*`. **No hay permisos agenda/reservas/horarios/configuración booking**.
- `app/Support/TenantProvisioner.php`: roles owner/admin/staff; sync idempotente `audit.view`.

### 2.4 Datos existentes relevantes
- `tenants`: `public_id`, `name`, `slug`, `currency_code`, `currency_scale`, `is_active`. **Sin `timezone`** (D-AR-01).
- `branches`: nombre/dirección/teléfono/activo. **Sin `timezone`, sin horarios** (D-AR-01, D-AR-11).
- `services`: `duration_minutes`, `price_minor`, `tax_included`, active. **Sin buffers** (D-AR-05).
- `barbers`: perfil, `user_id` nullable, unique tenant+user, FK compuesta a `tenant_memberships`; active. **Base para cuenta individual** (D-AR-06).
- `customers`: perfil, `user_id` nullable, email/phone normalizados.
- `audit_logs`: acción, módulo, auditable morph, result, context JSON, created_at.

### 2.5 Backend/UI
- Rutas tenant: `/app/{tenantSlug}` middleware `tenant`.
- Patrón CRUD: Controller + FormRequest + Policy + `AuditLogger` + Inertia.
- Frontend: `AppLayout` filtra nav por permisos; `resources/js/types/index.ts` contratos; páginas App existentes.
- `config/app.php`: `timezone='UTC'`, locale `es`.

## 3. Contraste con decisiones aprobadas

| Decisión | Estado actual | Impacto |
|---|---|---|
| D-AR-01 TZ tenant/sucursal heredable, UTC | Sin TZ en tenants/branches | Agregar TZ IANA, herencia, conversión UTC/local, DST, horas inexistentes/ambiguas. |
| D-AR-02 slots 15 min, duración real | `duration_minutes` libre; sin motor slots | `slot_interval_minutes` default 15; separar presentación de duración. |
| D-AR-03 multi-servicio, mismo barbero MVP | No hay citas | `appointments` + `appointment_services` con snapshots. |
| D-AR-04 no solape por barbero, transaccional | No hay booking | Servicio central, lock por barbero, verificación solape, sin bypass. |
| D-AR-05 buffers por servicio | Services sin buffers | Buffers en services + snapshots en cita. |
| D-AR-06 cuenta barbero acotada | `barbers.user_id` opcional; sin rol barbero | Rol/permisos, policies alcance propio, UI propia. |
| D-AR-07 origen explícito + actor | No hay citas | `source`, `created_by_*`, contexto; reserva pública futura. |
| D-AR-08 máquina estados | No hay estados | Estado + historial + servicio transiciones. |
| D-AR-09 walk-in núcleo común | No hay citas/cola | `source=walk_in`; `queue_tickets` futuro; sin citas pasadas artificiales. |
| D-AR-10 buffers multi-servicio primero/último | No existe | Cálculo ocupación: buffer antes primero + duración todos + buffer después último. |
| D-AR-11 ISO 8601 días, TIME local 24h | No hay horarios | `barber_schedules` day_of_week 1-7, start/end TIME local, TZ efectiva, cruce medianoche. |
| D-AR-12 anticipación mínima 2h | No existe | `booking_settings.min_booking_notice_minutes` default 120; validación backend. |
| D-AR-13 horizonte máximo 60 días | No existe | `booking_settings.max_booking_horizon_days` default 60; backend+selector. |
| D-AR-14 ventana cancelación 2h | No existe | `booking_settings.cancellation_window_minutes` default 120; excepción admin auditada. |
| D-AR-15 tolerancia no-show 15 min | No existe | `booking_settings.no_show_tolerance_minutes` default 15; no automático; nunca desde in_service/completed. |
| D-AR-16 admin booking_settings por permiso | No existe | `booking_settings.manage/view`; Owner completo; Admin solo con permiso; Staff/Barbero no. |

## 4. Capacidades reutilizables
- Aislamiento tenant: `BelongsToTenant`, policies, TenantContext.
- Identidad pública: `HasPublicId` ULID.
- RBAC: `PermissionCatalog`, `TenantProvisioner`, middleware, ChecksTenantPermissions.
- Auditoría: `AuditLogger` + `audit_logs`; agregar historial de estados de cita.
- UI: layout/nav por permisos, patrones form/tabla/modal.

## 5. Brechas y riesgos
1. **TZ/DST/cruce medianoche**: sin modelo TZ efectiva y reglas horarias no hay agenda confiable.
2. **Concurrencia**: requiere serialización por barbero con lock row garantizada; no basta validación app.
3. **Integridad tenant-safe**: FKs compuestas deseables; tablas existentes pueden requerir `unique(tenant_id,id)`.
4. **RBAC**: nuevos permisos agenda y rol barbero sin elevar privilegios.
5. **Configuración booking**: defaults y excepciones administrativas auditadas deben ser backend-authoritative.
6. **Rendimiento**: calendario por rango requiere índices y payload acotado.
7. **Walk-in/cola**: núcleo común, sin citas artificiales pasadas.

## 6. Conclusión
La fundación es compatible. La implementación futura debe seguir D-AR-01..D-AR-16, no iniciar sin autorización expresa, y demostrar concurrencia, TZ/DST y aislamiento con pruebas.