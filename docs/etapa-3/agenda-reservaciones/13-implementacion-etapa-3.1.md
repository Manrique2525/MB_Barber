# 13 — Implementación Etapa 3.1 (Base de datos, RBAC y modelos)

## Estado
- **Etapa**: 3.1 — Base de datos, RBAC y modelos de Agenda y Reservaciones
- **Fecha**: 2026-11-23
- **Autorización**: autorizada por el propietario para iniciar implementación de 3.1. **No autoriza 3.2 ni motor de reservaciones/UI.**
- **Resultado**: implementación estructural creada en código (migraciones, modelos, RBAC, factories, pruebas). **No se ejecutaron migraciones ni pruebas que escriban en bases protegidas.**

## Restricciones respetadas
- No se modificó ni ejecutó contra `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration`.
- No se tocó MySQL80 ni sus bases.
- No se ejecutó `migrate:fresh/refresh/reset/db:wipe` ni SQL manual para simular migraciones.
- No se modificó `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php`.
- No se instalaron dependencias, no se hizo commit/push/deploy.
- No se alteraron datos QA existentes.

## Migraciones creadas (orden M1-M12)
| Orden | Archivo | Propósito |
|---:|---|---|
| M1 | `database/migrations/2026_11_21_000001_add_timezone_to_tenants_table.php` | Agrega `tenants.timezone` string(64) default `UTC`. |
| M2 | `database/migrations/2026_11_21_000002_add_timezone_to_branches_table.php` | Agrega `branches.timezone` nullable. |
| M3 | `database/migrations/2026_11_21_000003_add_buffers_to_services_table.php` | Agrega `services.buffer_before_minutes/buffer_after_minutes` unsigned smallint default 0. |
| M4 | `database/migrations/2026_11_21_000004_add_tenant_unique_support_indexes.php` | Agrega unique soporte `(tenant_id,id)` en `tenants,branches,customers,services,barbers` si faltan. |
| M5 | `database/migrations/2026_11_21_000005_create_booking_settings_table.php` | Crea `booking_settings` con `scope_key` generado (`COALESCE(branch_id,0)`) y unique `(tenant_id,scope_key)`. |
| M6 | `database/migrations/2026_11_21_000006_create_barber_schedules_table.php` | Crea `barber_schedules` (ISO 1-7, TIME local, crosses_midnight default false). |
| M7 | `database/migrations/2026_11_21_000007_create_barber_time_offs_table.php` | Crea `barber_time_offs` con rangos UTC datetime(6). |
| M8 | `database/migrations/2026_11_21_000008_create_barber_booking_locks_table.php` | Crea `barber_booking_locks` unique `(tenant_id,barber_id)`. |
| M9 | `database/migrations/2026_11_21_000009_create_appointments_table.php` | Crea `appointments` con ocupación UTC, snapshots, estados, unique soporte `(tenant_id,id)`. |
| M10 | `database/migrations/2026_11_21_000010_create_appointment_services_table.php` | Crea `appointment_services` con snapshots duración/precio/buffers. |
| M11 | `database/migrations/2026_11_21_000011_create_appointment_status_histories_table.php` | Crea historial inmutable (sin updated_at). |
| M12 | `database/migrations/2026_11_21_000012_sync_agenda_permissions.php` | Sync idempotente de permisos Agenda y rol Barbero vía `TenantProvisioner`. |

## Relaciones y tenant-safe
- Todas las tablas Agenda incluyen `tenant_id`.
- FKs compuestas tenant-safe usadas donde hay soporte: `booking_settings`->`branches(tenant_id,id)`, `barber_schedules`->`branches/barbers`, `barber_time_offs`->`branches/barbers`, `barber_booking_locks`->`barbers`, `appointments`->`branches/barbers/customers`, `appointment_services`->`appointments/services`, `appointment_status_histories`->`appointments`.
- M4 agrega unique `(tenant_id,id)` en tablas padre faltantes; M9 agrega unique `(tenant_id,id)` en `appointments` para hijos.
- No se usa `foreign_key_checks=0`. No se confía solo en `BelongsToTenant`; se refuerza con FKs y validación de contexto.
- Políticas de borrado: appointments no hacen cascade destructivo desde branches/barbers/customers (restrict/null según caso); históricos dependen de appointment con cascade controlado solo para hijos de cita.

## Modelos creados/modificados
- **Creados**: `BookingSetting`, `BarberSchedule`, `BarberTimeOff`, `BarberBookingLock`, `Appointment`, `AppointmentService`, `AppointmentStatusHistory`.
- **Modificados**: `Tenant` (+timezone), `Branch` (+timezone), `Service` (+buffers), `Barber` (+relaciones schedules/timeOffs/appointments/bookingLock).
- **Convenciones**: `BelongsToTenant` y `HasPublicId` donde corresponde; `BarberBookingLock` sin public_id (técnico); `AppointmentStatusHistory` sin timestamps Eloquent, `created_at` datetime(6).
- **Asignación masiva**: no se incluye `tenant_id` como confiable desde cliente; modelos mantienen `$fillable` pero la regla sigue siendo asignar por contexto servidor/controladores.

## RBAC
- **PermissionCatalog**: agregó 14 permisos Agenda/booking/schedules/time-offs. `owner` mantiene todos; `admin` excluye `tenant.update` y `booking_settings.manage`; `staff` recibe permisos operativos limitados; `barber` recibe `tenant.view, appointments.view_own, appointments.manage_status, barber_schedules.view, barber_time_offs.view, customers.view`.
- **TenantProvisioner**: `provisionRoles()` ahora incluye rol `barber`; `roleDefinitions()` centraliza catálogo por rol; `syncPermissionsForAuthorizedRoles()` genérico; `syncAgendaPermissions()` crea rol barbero en tenants existentes y sincroniza permisos idempotentes sin modificar membresías ni otorgar `booking_settings.manage` a admin por accidente.
- **Data migration M12**: ejecuta `syncAgendaPermissions()` en despliegue futuro autorizado.

## Factories
- **Actualizadas**: `TenantFactory` (timezone), `BranchFactory` (timezone), `ServiceFactory` (buffers).
- **Creadas**: `BookingSettingFactory`, `BarberScheduleFactory`, `BarberTimeOffFactory`, `BarberBookingLockFactory`, `AppointmentFactory`, `AppointmentServiceFactory`, `AppointmentStatusHistoryFactory`.
- Datos sintéticos, sin PII real, respetan tenant/relaciones.

## Pruebas creadas
- `tests/Feature/Agenda/AgendaSchemaTest.php`: tablas/columnas, scope_key booking_settings, unique branch override, FK cross-tenant rechazada, snapshots inmutables, historial, lock unique, schedules/time offs tenant-scoped.
- `tests/Feature/Agenda/AgendaRbacTest.php`: permisos en catálogo, admin sin `booking_settings.manage`, staff/barber sin admin global, rol barbero creado, sync idempotente, no crea memberships, no otorga `booking_settings.manage` a admin existente.

## Validaciones realizadas
- Inspección estática de archivos creados/modificados y coherencia con migraciones/modelos existentes.
- Revisión de restricciones: no se ejecutaron migraciones/pruebas contra BD; no se tocaron archivos protegidos.
- **No se ejecutó PHPUnit** en esta corrida porque el entorno de pruebas por defecto apunta a `mb_barber_testing:3307` (protegido por instrucción de esta etapa) y no se solicitó/creó BD aislada nueva.

## Validaciones pendientes (requieren BD nueva aislada y autorización)
1. Ejecutar migraciones M1-M12 en BD temporal nueva aislada (no reutilizar BDs protegidas).
2. Ejecutar `php artisan test --filter=AgendaSchemaTest --filter=AgendaRbacTest` en esa BD aislada.
3. Ejecutar suite relevante de regresión (tenancy/RBAC/barbers/services) en BD aislada.
4. Verificar en MySQL 8.4 que `scope_key` generado + unique funciona según versión/configuración; validar collation/índices.
5. Verificar que M4 no duplica unique existente en entornos con historial distinto.

## Riesgos identificados
- **No validado en BD real**: errores SQL/tipos/FKs/índices solo se detectarán al ejecutar en entorno aislado autorizado.
- **Unique `(tenant_id,id)`**: M4 asume tablas sin unique previo; usa check `information_schema`. Puede requerir ajuste si nombres/estado difieren.
- **`scope_key` generado**: depende de soporte MySQL para columna generada stored; compatible con MySQL 8.4 esperado, pero debe validarse.
- **RBAC sync en migración**: M12 usa `TenantProvisioner` en migración de datos; correcto para consistencia, pero debe ejecutarse en entorno autorizado con backup/plan.
- **Modelos sin policies/controllers**: intencional en 3.1; no exponer endpoints hasta 3.2+.
- **`booking_settings.manage` admin**: por defecto excluido; si negocio desea otorgarlo, debe ser asignación explícita posterior controlada.

## Archivos creados
- `database/migrations/2026_11_21_000001_add_timezone_to_tenants_table.php`
- `database/migrations/2026_11_21_000002_add_timezone_to_branches_table.php`
- `database/migrations/2026_11_21_000003_add_buffers_to_services_table.php`
- `database/migrations/2026_11_21_000004_add_tenant_unique_support_indexes.php`
- `database/migrations/2026_11_21_000005_create_booking_settings_table.php`
- `database/migrations/2026_11_21_000006_create_barber_schedules_table.php`
- `database/migrations/2026_11_21_000007_create_barber_time_offs_table.php`
- `database/migrations/2026_11_21_000008_create_barber_booking_locks_table.php`
- `database/migrations/2026_11_21_000009_create_appointments_table.php`
- `database/migrations/2026_11_21_000010_create_appointment_services_table.php`
- `database/migrations/2026_11_21_000011_create_appointment_status_histories_table.php`
- `database/migrations/2026_11_21_000012_sync_agenda_permissions.php`
- `app/Models/BookingSetting.php`
- `app/Models/BarberSchedule.php`
- `app/Models/BarberTimeOff.php`
- `app/Models/BarberBookingLock.php`
- `app/Models/Appointment.php`
- `app/Models/AppointmentService.php`
- `app/Models/AppointmentStatusHistory.php`
- `database/factories/BookingSettingFactory.php`
- `database/factories/BarberScheduleFactory.php`
- `database/factories/BarberTimeOffFactory.php`
- `database/factories/BarberBookingLockFactory.php`
- `database/factories/AppointmentFactory.php`
- `database/factories/AppointmentServiceFactory.php`
- `database/factories/AppointmentStatusHistoryFactory.php`
- `tests/Feature/Agenda/AgendaSchemaTest.php`
- `tests/Feature/Agenda/AgendaRbacTest.php`
- `docs/etapa-3/agenda-reservaciones/13-implementacion-etapa-3.1.md`

## Archivos modificados
- `app/Support/PermissionCatalog.php`
- `app/Support/TenantProvisioner.php`
- `app/Models/Tenant.php`
- `app/Models/Branch.php`
- `app/Models/Service.php`
- `app/Models/Barber.php`
- `database/factories/TenantFactory.php`
- `database/factories/BranchFactory.php`
- `database/factories/ServiceFactory.php`
- `docs/etapa-3/README.md`
- `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md` (estado 3.0 previamente actualizado; sin cambios funcionales adicionales de 3.1)
