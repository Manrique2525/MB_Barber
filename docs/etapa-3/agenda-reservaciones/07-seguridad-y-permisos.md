# 07 — Seguridad y permisos

## 1. Objetivo
Definir RBAC y controles de seguridad para Agenda y Reservaciones, alineados con `TenantContext`, `TenantMembership`, `PermissionCatalog`, `TenantProvisioner`, Policies y `ChecksTenantPermissions`, incorporando D-AR-06, D-AR-07, D-AR-08, D-AR-12..D-AR-16.

## 2. Principios
- Denegar por defecto.
- Frontend no es autoridad.
- Global scopes no sustituyen FKs/Policies/validaciones.
- Capacidad administrativa nunca derivada solo del nombre del rol; siempre por permisos explícitos.
- Excepciones administrativas explícitas, autorizadas y auditadas.

## 3. Permisos propuestos (diseño; contrastar con catálogo real antes de implementar)

| Permiso | Descripción |
|---|---|
| `appointments.view` | Ver agenda/reservaciones del alcance operativo. |
| `appointments.view_own` | Ver solo agenda/reservaciones propias del barbero vinculado. |
| `appointments.view_all_barbers` | Ver agenda de otros barberos. |
| `appointments.create` | Crear reservaciones. |
| `appointments.update` | Editar/reprogramar/reasignar. |
| `appointments.cancel` | Cancelar reservaciones. |
| `appointments.manage_status` | Ejecutar transiciones operativas permitidas. |
| `appointments.mark_no_show` | Marcar no-show cuando aplique tolerancia/reglas. |
| `barber_schedules.view` | Ver horarios. |
| `barber_schedules.manage` | Gestionar horarios. |
| `barber_time_offs.view` | Ver ausencias/bloqueos. |
| `barber_time_offs.manage` | Gestionar ausencias/bloqueos. |
| `booking_settings.view` | Ver configuración booking. |
| `booking_settings.manage` | Gestionar configuración booking. |

## 4. Matriz RBAC definitiva propuesta

| Capacidad | Owner | Admin | Staff | Barbero |
|---|---:|---:|---:|---:|
| Control completo dentro del tenant | Sí | No | No | No |
| Ver agenda operativa general | Sí | Sí | Sí (sucursal/alcance autorizado) | No |
| Ver propia agenda/reservaciones | Sí | Sí | Sí | Sí |
| Ver agendas de otros barberos | Sí | Sí | Solo si `appointments.view_all_barbers` | No por defecto |
| Crear reservaciones | Sí | Sí | Si `appointments.create` | No por defecto |
| Editar/reprogramar | Sí | Sí | Si `appointments.update` | No por defecto |
| Cancelar | Sí | Sí | Si `appointments.cancel` | No por defecto |
| Excepción cancelación fuera de ventana | Sí, auditada | Sí, auditada, si permiso/política lo permite | No por defecto | No |
| Marcar no-show | Sí | Sí si `appointments.mark_no_show` | Solo si `appointments.mark_no_show` | Solo propia si permiso explícito |
| Gestionar estados operativos permitidos | Sí | Sí | Si `appointments.manage_status` | Propios permitidos |
| Ver datos necesarios de clientes propios | Sí | Sí | Sí | Sí |
| Ver/gestionar horarios | Sí | Sí según permisos | Ver si permiso; gestionar no por defecto | Ver propios; gestionar no por defecto |
| Ver/gestionar ausencias | Sí | Sí según permisos | Según permisos | Propias si se autoriza explícitamente |
| Ver booking_settings | Sí | Sí si `booking_settings.view` | No por defecto | No |
| Gestionar booking_settings | Sí | Solo si `booking_settings.manage` | No | No |
| Excepciones administrativas auditadas | Sí | Sí según permiso explícito | No por defecto | No |

## 5. Integración con arquitectura actual
- `TenantMembership` vincula usuario-tenant-rol.
- `barbers.user_id` vincula cuenta individual; membership activa requerida.
- `PermissionCatalog`/`TenantProvisioner` deberán extenderse en implementación futura, sin modificar ahora.
- Policies usan `ChecksTenantPermissions` + pertenencia tenant + alcance propio.

## 6. Controles por capa
- **Rutas/middleware**: `tenant`+`auth`+permission.
- **FormRequests**: autorización, validación negocio, source permitido, no tenant_id client-controlled.
- **Policies**: view/view_own, transición permitida, ventana/tolerancia/excepción.
- **Servicios**: revalidan reglas críticas; registran auditoría.

## 7. Aislamiento multi-tenant
- `BelongsToTenant` en modelos nuevos.
- FKs compuestas tenant-safe donde viable.
- Queries por rango siempre filtran tenant.
- Cache keys incluyen tenant.
- Tests Alfa/Beta IDOR/escritura cruzada.

## 8. Auditoría
- `AuditLogger` + `appointment_status_histories`.
- Registrar origen, actor, from/to, reason, excepción administrativa, timestamps.
- No secretos/PII innecesaria.

## 9. Riesgos
- Asignar `booking_settings.manage` a Admin sin gobernanza.
- Excepciones manuales sin auditoría.
- Endpoints públicos futuros requieren anti-abuso/rate limit/captcha/verificación.