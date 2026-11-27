# 12 — Preparación técnica de implementación (Etapa 3.0)

## Metadatos
- **Etapa**: 3.0 — Preparación técnica (documental)
- **Fecha**: 2026-11-23
- **Estado**: preparación completada a nivel documental; **implementación NO autorizada**
- **Alcance**: análisis del código real + plan técnico ejecutable para 3.1–3.8. Sin código funcional, sin migraciones, sin BD, sin cambios de configuración/dependencias.
- **Decisiones**: D-AR-01..D-AR-16 aprobadas e incorporadas; no se reabren salvo contradicción técnica real (ninguna detectada que invalide la decisión; se documentan riesgos/condiciones de implementación).

## 1. Estado real del código inspeccionado

### 1.1 Multi-tenancy y contexto
| Componente | Archivo real | Estado real | Observación para Agenda |
|---|---|---|---|
| Contexto request-scoped | `app/Support/TenantContext.php` | Mantiene tenant, membership, user, permisos (`hasPermission/hasAnyPermission/isOwner`); scoped en contenedor. | Reutilizable tal cual. Booking debe leer tenant/membership/user/permisos desde aquí; no aceptar `tenant_id` del cliente. |
| Sesión de tenant | `app/Support/TenantSession.php` | Guarda `tenant_context.tenant_id` y `tenant_context.membership_id`. | Reutilizable. No requiere cambios para Agenda. |
| Resolución de tenant | `app/Http/Middleware/ResolveTenant.php` | Normaliza slug, valida reservado/canónico, exige auth, membership activa, coherencia sesión, carga permisos; redirige alias solo GET/HEAD. | Reutilizable. Todas las rutas agenda deben quedar dentro de `Route::prefix('app/{tenantSlug}')->middleware('tenant')`. |
| Slugs | `app/Support/TenantSlugService.php`, `config/tenant.php` | Normalización, reserva, alias/current, transacción. | Sin impacto directo. |
| Contenedor | `app/Providers/AppServiceProvider.php` | `TenantContext` scoped; Gate `view-system-status`. | Sin cambios requeridos por Agenda salvo futuros gates específicos (no recomendados; preferir policies). |
| Middleware stack | `bootstrap/app.php` | Alias `tenant` y `permission`; `ResolveTenant` antes de autenticación en prioridad. | Reutilizable. Rutas nuevas pueden usar `permission:...` o policies en FormRequest/controller. |

### 1.2 Aislamiento y modelos
| Componente | Archivo real | Estado real | Observación |
|---|---|---|---|
| Scope tenant | `app/Models/Concerns/BelongsToTenant.php` | Global scope por `tenant_id` con `TenantContext`; asigna tenant en create; impide mover/cambiar tenant en update; lanza `LogicException` si consulta sin contexto. | Aplicar a todos los modelos Agenda. Para servicios de dominio que necesiten consultas cross-context controladas, usar `withoutGlobalScope('tenant')` solo con filtro explícito `tenant_id` y justificación (evitar por defecto). |
| Public ID | `app/Models/Concerns/HasPublicId.php` | ULID `public_id`, route key `public_id`. | Usar en todas las entidades Agenda expuestas. |
| Tenant | `app/Models/Tenant.php`, migración `2026_11_18_000001_create_tenancy_and_access_tables.php` | Campos: `public_id,name,slug,currency_code,currency_scale,is_active`. Sin `timezone`. | D-AR-01 requiere `timezone` IANA. |
| Branch | `app/Models/Branch.php`, `2026_11_18_000003_create_branches_table.php` | `name,address,phone,is_active`, unique `(tenant_id,name)`. Sin `timezone`. | D-AR-01 requiere `timezone` nullable override. |
| Service | `app/Models/Service.php`, `2026_11_18_000005_create_services_table.php` | `duration_minutes,price_minor,tax_included,is_active`. Sin buffers. | D-AR-05 requiere `buffer_before_minutes`, `buffer_after_minutes`. |
| Barber | `app/Models/Barber.php`, `2026_11_20_000002_create_barbers_table.php` | `user_id` nullable, unique `(tenant_id,user_id)`, FK compuesta a `tenant_memberships(tenant_id,user_id)` restrict, índices por tenant/activo/nombre. | Base para D-AR-06. Necesita relación con schedules/time offs/appointments futuras. |
| Customer | `app/Models/Customer.php`, `2026_11_18_000004_create_customers_table.php` | `user_id` nullable, email/phone normalizados, unique `(tenant_id,user_id)`. FK compuesta a membership agregada en `2026_11_19_000001_tenant_integrity_constraints.php`. | Reutilizable como cliente de cita; `customer_id` nullable en cita por política walk-in. |
| User | `app/Models/User.php` | `name,email,email_normalized,password`, relaciones memberships/customers/barbers. | Sin cambios de esquema previstos. |
| TenantMembership | `app/Models/TenantMembership.php`, migración tenancy | `tenant_id,user_id,role_id,is_active`, unique `(tenant_id,user_id)`. | Ya es base de vínculo barbero/usuario. |
| Role/Permission | `app/Models/Role.php`, `Permission.php`, migración tenancy | Role tenant-scoped; Permission global catálogo por slug; pivote `permission_role`. | Extender catálogo y sync. |
| AuditLog | `app/Models/AuditLog.php`, `2026_11_20_000001_create_audit_logs_table.php` | Sin `BelongsToTenant`; filtra por `tenant_id` manual en consultas; `timestamps=false`, `created_at` useCurrent; `context` JSON; morph auditable string. | Reutilizar `AuditLogger`. Decidir si modelos Agenda nuevos usan `AuditLog` con `tenant_id` explícito; considerar política de tenant-scope en consultas siempre por tenant. |

### 1.3 RBAC y autorización
| Componente | Archivo real | Estado real | Observación |
|---|---|---|---|
| Catálogo | `app/Support/PermissionCatalog.php` | 20 permisos: tenant/team/audit/branches/customers/services/barbers. Owner=all, Admin=all excepto `tenant.update`, Staff=subconjunto. | Agregar permisos Agenda en 3.1. No modificar ahora. |
| Provisioner | `app/Support/TenantProvisioner.php` | `ensurePermissions()`, `provisionRoles()`, `syncAuditViewPermission()` idempotente para `audit.view`, `createOwner()`. Patrón de sync por permiso+roles autorizados. | Extender con sync Agenda similar a `syncAuditViewPermission`, preferiblemente método genérico `syncPermissionForAuthorizedRoles(string $permission)` o método específico por lote. |
| Middleware permiso | `app/Http/Middleware/EnsureTenantPermission.php` | Verifica auth, contexto user/membership y permisos. | Reutilizable en rutas nuevas. |
| Policy trait | `app/Policies/Concerns/ChecksTenantPermissions.php` | `allows()` exige tenant actual, usuario contexto coincide, permiso; `belongsToCurrentTenant()`. | Reutilizable; para `view_own` barbero se necesita lógica adicional (barber.user_id == user.id y/o appointment.barber.user_id). |
| Policies existentes | `app/Policies/*.php` | Patrón CRUD por permiso módulo. `AuditLogPolicy` solo viewAny/view. | Crear policies Agenda con alcance propio. |
| Rutas | `routes/web.php` | Todas bajo `/app/{tenantSlug}` + `tenant`; recursos branches/customers/services/barbers; settings; audit. | Añadir rutas Agenda en mismo grupo. |

### 1.4 Patrón backend/UI
| Área | Estado real | Reutilización |
|---|---|---|
| Controllers | Delgados, autorizan, usan FormRequest, `AuditLogger`, devuelven Inertia/redirect. | Copiar patrón para Agenda. |
| FormRequests | `authorize()` con policy/model, reglas con `Rule::unique` tenant-scoped, resolución por `public_id`. | Extender con validaciones de negocio delegadas a servicios donde sea complejo. |
| AuditLogger | `app/Support/AuditLogger.php`: sanitize recursiva, excluye claves sensibles, captura excepciones y reporta. | Reutilizar; ampliar contexto de cita sin PII innecesaria. |
| Frontend | `resources/js/layouts/AppLayout.tsx` nav por permisos; `resources/js/types/index.ts`; páginas `App/*`; componentes `components/app/*`, `components/ui/*`. | Agregar item Agenda y tipos/páginas nuevas. |
| Dashboard | `DashboardController` tiene tarjeta `appointments_today` en `pending_module`. | En 3.5 cambiar a estado real/ready cuando módulo esté implementado y autorizado. |

### 1.5 Pruebas y guardrails
| Componente | Estado real | Implicación |
|---|---|---|
| `phpunit.xml` | DB default `mb_barber_testing:3307`, `DB_CONNECTION=mysql`. | Pruebas nuevas deben correr ahí o en BD testing autorizada equivalente. |
| `tests/TestCase.php` | Bloquea `mb_barber_stage2_integration:3310`; `withoutVite()`. | Mantener. No usar RefreshDatabase contra 3310. |
| Tests existentes | Feature auth/tenancy/branches/customers/services/barbers/audit/dashboard; Unit helpers. | Añadir suites Agenda sin romper existentes. |
| CI/local | No inspeccionado workflow CI; scripts composer/phpunit presentes. | Validar con comandos existentes. |

## 2. Arquitectura reutilizable

### 2.1 Reutilizar sin cambios estructurales
- `TenantContext`, `TenantSession`, `ResolveTenant`, `TenantSlugService`.
- `BelongsToTenant`, `HasPublicId`.
- `EnsureTenantPermission`, `ChecksTenantPermissions`.
- `AuditLogger` (posible extensión menor de contexto, no de contrato).
- Layout Inertia, patrón de páginas, tipos compartidos, componentes UI existentes.
- Patrón de `TenantProvisioner` para permisos idempotentes.

### 2.2 Extender con compatibilidad
- `PermissionCatalog`: añadir permisos Agenda y rol `barber`.
- `TenantProvisioner`: sync de nuevos permisos para tenants existentes; provisión de rol `barber`.
- `DashboardController`: cambiar tarjeta `appointments_today` a datos reales cuando aplique.
- `AppLayout.tsx` y `resources/js/types/index.ts`: navegación y contratos Agenda.
- `routes/web.php`: rutas Agenda.
- Modelos `Tenant`, `Branch`, `Service`, `Barber`: campos/relaciones nuevas.

### 2.3 Crear nuevo
- Migraciones Agenda (7 tablas nuevas + 4 columnas en tablas existentes).
- Modelos: `BookingSetting`, `BarberSchedule`, `BarberTimeOff`, `BarberBookingLock`, `Appointment`, `AppointmentService`, `AppointmentStatusHistory` (y futuro `QueueTicket` en 3.8).
- Servicios: `AppointmentBookingService`, `AvailabilityService`, `AppointmentStatusService`, `BookingSettingsResolver`, `ScheduleService`, `TimeOffService`, `AppointmentCalendarQuery`.
- FormRequests, Policies, Controllers, Resources/DTOs de respuesta.
- Páginas/componentes Agenda.
- Factories/seeders/pruebas.

## 3. Componentes que deben modificarse / crearse

### 3.1 Backend — modificar
| Archivo | Cambio previsto | Etapa | Riesgo |
|---|---|---|---|
| `app/Support/PermissionCatalog.php` | Agregar permisos Agenda y lista `barber()`; ajustar `owner/admin/staff` según matriz D-AR-06/16. | 3.1 | Medio: impacto en roles existentes; requiere sync idempotente. |
| `app/Support/TenantProvisioner.php` | Incluir rol `barber` en `provisionRoles()`; método sync para permisos nuevos (patrón `syncAuditViewPermission`). | 3.1 | Medio: no debe modificar roles no autorizados. |
| `app/Models/Tenant.php` | Agregar `timezone` a fillable/casts si aplica. | 3.1 | Bajo. |
| `app/Models/Branch.php` | Agregar `timezone` a fillable. | 3.1 | Bajo. |
| `app/Models/Service.php` | Agregar buffers a fillable/casts/defaults. | 3.1 | Bajo. |
| `app/Models/Barber.php` | Relaciones `schedules`, `timeOffs`, `appointments`, `bookingLock`. | 3.1 | Bajo. |
| `app/Http/Controllers/App/DashboardController.php` | Reemplazar `appointments_today` pending por conteo real con permiso. | 3.5 | Bajo. |
| `routes/web.php` | Rutas Agenda/settings/schedules/time-offs/availability. | 3.2-3.6 | Bajo. |
| `database/seeders/PermissionSeeder.php` | Ya usa `ensurePermissions()`; cubrirá nuevos permisos. | 3.1 | Bajo. |

### 3.2 Backend — crear
| Archivo propuesto | Responsabilidad | Etapa |
|---|---|---|
| `app/Models/BookingSetting.php` | Config booking tenant/branch. | 3.1 |
| `app/Models/BarberSchedule.php` | Horario laboral local ISO. | 3.1 |
| `app/Models/BarberTimeOff.php` | Ausencias/bloqueos. | 3.1 |
| `app/Models/BarberBookingLock.php` | Fila lock por barbero. | 3.1 |
| `app/Models/Appointment.php` | Cita, snapshots, ocupación UTC. | 3.1 |
| `app/Models/AppointmentService.php` | Servicios snapshot por cita. | 3.1 |
| `app/Models/AppointmentStatusHistory.php` | Historial inmutable. | 3.1 |
| `app/Support/BookingSettingsResolver.php` | Resuelve config efectiva tenant/branch + defaults. | 3.2 |
| `app/Support/AvailabilityService.php` | Disponibilidad, DST, slots, ventanas. | 3.2 |
| `app/Support/ScheduleService.php` | Validación/expansión horarios. | 3.2 |
| `app/Support/TimeOffService.php` | Ausencias y conflictos. | 3.2 |
| `app/Support/AppointmentBookingService.php` | Motor transaccional central. | 3.3 |
| `app/Support/AppointmentStatusService.php` | Matriz estados/reglas D-AR-08/14/15. | 3.4 |
| `app/Support/AppointmentCalendarQuery.php` | Feed agenda por rango. | 3.5 |
| `app/Http/Controllers/App/AgendaController.php` | Vista agenda + events feed. | 3.5 |
| `app/Http/Controllers/App/AppointmentController.php` | CRUD/reprogramación. | 3.3/3.5 |
| `app/Http/Controllers/App/AppointmentStatusController.php` | Transiciones/no-show/cancel. | 3.4 |
| `app/Http/Controllers/App/AvailabilityController.php` | Slots. | 3.2/3.5 |
| `app/Http/Controllers/App/BookingSettingsController.php` | Config booking. | 3.6 |
| `app/Http/Controllers/App/BarberScheduleController.php` | Horarios. | 3.6 |
| `app/Http/Controllers/App/BarberTimeOffController.php` | Ausencias. | 3.6 |
| Policies Agenda | `AppointmentPolicy`, `BookingSettingPolicy`, `BarberSchedulePolicy`, `BarberTimeOffPolicy`. | 3.1/3.4 |
| FormRequests Agenda | Store/Update/Cancel/Status/NoShow/Availability/Settings/Schedule/TimeOff. | 3.2-3.4 |

### 3.3 Frontend — crear/modificar
| Archivo | Cambio | Etapa |
|---|---|---|
| `resources/js/types/index.ts` | Tipos Appointment/BookingSettings/Schedule/TimeOff/Availability. | 3.2+ |
| `resources/js/layouts/AppLayout.tsx` | Ítem nav Agenda (permiso `appointments.view` o `appointments.view_own`). | 3.5 |
| `resources/js/pages/App/Agenda/Index.tsx` | Vista principal. | 3.5 |
| `resources/js/pages/App/BookingSettings/Edit.tsx` | Configuración. | 3.6 |
| `resources/js/pages/App/BarberSchedules/*` | Gestión horarios. | 3.6 |
| `resources/js/pages/App/BarberTimeOffs/*` | Gestión ausencias. | 3.6 |
| Componentes `resources/js/components/agenda/*` | Toolbar, Day/Week, Block, Dialog, Drawer, SlotPicker. | 3.5 |

## 4. Modelo de datos definitivo propuesto

### 4.1 Cambios en tablas existentes

#### `tenants` (alter)
| Columna | Tipo | Null | Default | Notas |
|---|---|---:|---|---|
| `timezone` | `string(64)` | No | `America/Mexico_City` o valor definido por provisión; decidir default operacional en 3.1 (recomendado: `UTC` solo si no hay dato; mejor exigir TZ explícita en provisión futura). | IANA. Validar en app contra `timezone_identifiers_list()`. |

> Decisión técnica recomendada: default inicial `UTC` en migración para no romper filas existentes, y backfill/regla de provisión a TZ real del tenant. Documentar como paso obligatorio de 3.1.

#### `branches` (alter)
| Columna | Tipo | Null | Default | Notas |
|---|---|---:|---|---|
| `timezone` | `string(64)` | Sí | `null` | Null = hereda tenant (D-AR-01). |

#### `services` (alter)
| Columna | Tipo | Null | Default | Notas |
|---|---|---:|---|---|
| `buffer_before_minutes` | `unsignedSmallInteger` | No | `0` | D-AR-05. |
| `buffer_after_minutes` | `unsignedSmallInteger` | No | `0` | D-AR-05. |

### 4.2 Tablas nuevas

#### `booking_settings`
| Columna | Tipo | Null | Default/Regla |
|---|---|---:|---|
| `id` | bigint PK | No | |
| `public_id` | char(26) unique | No | ULID |
| `tenant_id` | FK tenants cascade | No | |
| `branch_id` | FK branches cascade | Sí | null = default tenant |
| `slot_interval_minutes` | unsignedSmallInteger | No | 15 |
| `min_booking_notice_minutes` | unsignedInteger | No | 120 |
| `max_booking_horizon_days` | unsignedSmallInteger | No | 60 |
| `cancellation_window_minutes` | unsignedInteger | No | 120 |
| `no_show_tolerance_minutes` | unsignedInteger | No | 15 |
| `allow_public_booking` | boolean | No | false |
| `default_assignment_mode` | string(20) | No | `manual` |
| `allow_midnight_crossing` | boolean | No | false |
| `is_active` | boolean | No | true |
| timestamps | | No | |

Índices/constraints: `unique(tenant_id, branch_id)` (MySQL permite múltiples NULL en unique; aceptar solo un registro tenant-default por convención app + unique parcial no nativo; alternativa: `branch_id` no null y usar branch sentinel no viable. **Decisión técnica**: usar `unique(tenant_id, branch_id)` y reforzar en app que solo una fila con `branch_id IS NULL` por tenant; adicionalmente índice/consulta de control. Alternativa más estricta: columna `scope_key` generada (`COALESCE(branch_id,0)`) unique con tenant, si se acepta columna técnica). Documentar elección final en 3.1.

#### `barber_schedules`
| Columna | Tipo | Null | Default/Regla |
|---|---|---:|---|
| id/public_id/tenant_id | estándar | No | |
| `branch_id` | FK branches | No | |
| `barber_id` | FK barbers | No | |
| `day_of_week` | unsignedTinyInteger | No | ISO 1-7 |
| `start_time_local` | time | No | 24h local |
| `end_time_local` | time | No | 24h local |
| `crosses_midnight` | boolean | No | false |
| `is_active` | boolean | No | true |
| `effective_from` | date | Sí | |
| `effective_until` | date | Sí | |
| timestamps | | No | |

Índices: `(tenant_id, barber_id, day_of_week, is_active)`, `(tenant_id, branch_id, day_of_week)`. Checks app/DB: `day_of_week between 1 and 7`; si no cruza medianoche `end_time_local > start_time_local`.

#### `barber_time_offs`
| Columna | Tipo | Null | Default/Regla |
|---|---|---:|---|
| id/public_id/tenant_id | estándar | No | |
| `branch_id` | FK branches | Sí | |
| `barber_id` | FK barbers | No | |
| `type` | string(30) | No | enum lógico |
| `start_at_utc` | datetime(6) | No | |
| `end_at_utc` | datetime(6) | No | |
| `local_timezone` | string(64) | No | snapshot TZ usada |
| `reason` | string(255) | Sí | |
| `created_by_user_id` | FK users nullOnDelete | Sí | |
| timestamps | | No | |

Índices: `(tenant_id, barber_id, start_at_utc, end_at_utc)`. Check: `end_at_utc > start_at_utc`.

#### `barber_booking_locks`
| Columna | Tipo | Null | Default/Regla |
|---|---|---:|---|
| `id` | bigint PK | No | |
| `tenant_id` | FK tenants cascade | No | |
| `barber_id` | FK barbers cascade | No | |
| timestamps | | No | |

Constraints: `unique(tenant_id, barber_id)`. Índice implícito por unique. Sin `public_id` (tabla técnica interna).

#### `appointments`
| Columna | Tipo | Null | Default/Regla |
|---|---|---:|---|
| id/public_id/tenant_id | estándar | No | |
| `branch_id` | FK branches | No | |
| `barber_id` | FK barbers | No | MVP requerido |
| `customer_id` | FK customers | Sí | walk-in/política |
| `created_by_user_id` | FK users nullOnDelete | Sí | |
| `created_by_type` | string(30) | Sí | user/customer/system |
| `source` | string(30) | No | D-AR-07 |
| `status` | string(30) | No | D-AR-08 |
| `start_at_utc` | datetime(6) | No | |
| `end_at_utc` | datetime(6) | No | |
| `occupied_start_at_utc` | datetime(6) | No | D-AR-10 |
| `occupied_end_at_utc` | datetime(6) | No | D-AR-10 |
| `local_timezone` | string(64) | No | snapshot TZ efectiva |
| `total_duration_minutes` | unsignedSmallInteger | No | |
| `total_buffer_before_minutes` | unsignedSmallInteger | No | |
| `total_buffer_after_minutes` | unsignedSmallInteger | No | |
| `total_price_minor` | unsignedBigInteger | No | |
| `currency_code` | char(3) | No | snapshot |
| `notes` | text | Sí | |
| `cancellation_reason` | string(255) | Sí | |
| `cancelled_at_utc` | datetime(6) | Sí | |
| `no_show_at_utc` | datetime(6) | Sí | |
| `completed_at_utc` | datetime(6) | Sí | |
| `confirmed_at_utc` | datetime(6) | Sí | |
| `checked_in_at_utc` | datetime(6) | Sí | |
| `in_service_at_utc` | datetime(6) | Sí | |
| timestamps/softDeletes? | | | `deleted_at` nullable solo si se justifica; preferir estados finales. |

Índices: `(tenant_id, barber_id, occupied_start_at_utc, occupied_end_at_utc)`, `(tenant_id, branch_id, start_at_utc)`, `(tenant_id, status, start_at_utc)`, `(tenant_id, customer_id, start_at_utc)`, `(tenant_id, created_at)`.

#### `appointment_services`
| Columna | Tipo | Null | Default/Regla |
|---|---|---:|---|
| id/tenant_id | estándar | No | |
| `appointment_id` | FK appointments cascade | No | |
| `service_id` | FK services nullOnDelete | Sí | catálogo puede cambiar |
| `sort_order` | unsignedSmallInteger | No | |
| `service_name_snapshot` | string(120) | No | |
| `duration_minutes_snapshot` | unsignedSmallInteger | No | |
| `price_minor_snapshot` | unsignedBigInteger | No | |
| `tax_included_snapshot` | boolean | No | |
| `buffer_before_minutes_snapshot` | unsignedSmallInteger | No | |
| `buffer_after_minutes_snapshot` | unsignedSmallInteger | No | |
| timestamps | | No | |

Unique `(appointment_id, sort_order)`. Índice `(tenant_id, appointment_id)`.

#### `appointment_status_histories`
| Columna | Tipo | Null | Default/Regla |
|---|---|---:|---|
| id/tenant_id | bigint | No | |
| `appointment_id` | FK appointments cascade | No | |
| `from_status` | string(30) | Sí | null en creación |
| `to_status` | string(30) | No | |
| `changed_by_user_id` | FK users nullOnDelete | Sí | |
| `changed_by_type` | string(30) | Sí | |
| `reason` | string(255) | Sí | |
| `metadata` | json | Sí | sin secretos/PII innecesaria |
| `created_at` | datetime(6) | No | inmutable; sin updated_at |

Índices: `(tenant_id, appointment_id, created_at)`, `(tenant_id, to_status, created_at)`.

## 5. Orden de migraciones

> Orden propuesto para ejecución futura autorizada. Nombres de archivo serán los timestamps reales al momento de crear. No crear ahora.

| Orden | Migración | Tipo | Depende de | Notas tenant-safe |
|---:|---|---|---|---|
| M1 | `add_timezone_to_tenants_table` | alter | tenants existente | Default seguro para filas existentes; backfill definido. |
| M2 | `add_timezone_to_branches_table` | alter | branches | Nullable. |
| M3 | `add_buffers_to_services_table` | alter | services | Default 0. |
| M4 | `add_tenant_unique_support_indexes` (si se aprueba) | alter | tenants/branches/barbers/customers/services | Agrega `unique(tenant_id,id)` en tablas padre necesarias para FKs compuestas. Evaluar colisiones y plan online. |
| M5 | `create_booking_settings_table` | create | tenants, branches, (M4 opcional) | Unique `(tenant_id, branch_id)` + regla app/scope_key. |
| M6 | `create_barber_schedules_table` | create | tenants, branches, barbers | Índices por barbero/día. |
| M7 | `create_barber_time_offs_table` | create | tenants, branches, barbers, users | Índice por rango UTC. |
| M8 | `create_barber_booking_locks_table` | create | tenants, barbers | Unique `(tenant_id, barber_id)`. |
| M9 | `create_appointments_table` | create | tenants, branches, barbers, customers, users | Índices rango ocupado. |
| M10 | `create_appointment_services_table` | create | appointments, services | Unique appointment+sort_order. |
| M11 | `create_appointment_status_histories_table` | create | appointments, users | Sin updated_at. |
| M12 | `sync_agenda_permissions` (data migration) | data | permissions/roles | Idempotente; patrón `TenantProvisioner`. |

### 5.1 Estrategia para `unique(tenant_id,id)`
- **Necesidad**: permitir FKs compuestas tenant-safe como `(tenant_id, branch_id) -> branches(tenant_id,id)`.
- **Tablas candidatas**: `branches`, `barbers`, `customers`, `services`, `appointments`, `tenant_memberships` (ya tiene unique tenant+user; no id), `roles` (ya tiene `roles_tenant_id_id_unique` según migración integridad).
- **Riesgo**: agregar unique en tablas con datos existentes es seguro si `(id)` ya es PK; unique `(tenant_id,id)` es redundante pero válido. Costo índice adicional.
- **Plan**: crear en migración separada M4 antes de FKs compuestas. Verificar en MySQL 8.4 con `ALGORITHM=INPLACE, LOCK=NONE` cuando sea posible; si no, ventana controlada.
- **Alternativa**: si se omite M4, usar FKs simples + validación estricta app + checks en tests. **No recomendado** para el núcleo de citas por riesgo cross-tenant.

## 6. Estrategia tenant-safe

1. **Modelo**: todos los modelos Agenda usan `BelongsToTenant` y `HasPublicId` (excepto lock técnico sin public_id; sí tenant-scope).
2. **BD**: `tenant_id` NOT NULL + FK a tenants; índices comienzan con `tenant_id` en consultas frecuentes.
3. **FKs compuestas**: preferidas para relaciones críticas (`appointments->branches/barbers/customers`, `appointment_services->appointments/services`, `schedules/time_offs/locks->barbers`).
4. **Validación app**: FormRequests resuelven modelos por `public_id` dentro del tenant (global scope activo). Policies verifican `belongsToCurrentTenant`.
5. **No confiar en cliente**: ignorar `tenant_id`, `created_by_user_id` manipulado fuera de contexto autorizado; source/actor se derivan del contexto.
6. **Consultas rango**: siempre filtrar `tenant_id` y rango UTC; no consultas globales.
7. **Cache**: claves incluyen `tenant_id`, `branch_id`, rango, filtros.
8. **Auditoría**: siempre `tenant_id` del contexto.

## 7. Integración RBAC

### 7.1 Permisos propuestos (no agregar ahora)
| Permiso | Descripción | Owner | Admin | Staff | Barbero |
|---|---|---:|---:|---:|---:|
| `appointments.view` | Ver agenda operativa | Sí | Sí | Sí | No |
| `appointments.view_own` | Ver propia agenda | Sí | Sí | Sí | Sí |
| `appointments.view_all_barbers` | Ver agendas de otros barberos | Sí | Sí | Opcional | No |
| `appointments.create` | Crear reservas | Sí | Sí | Sí | No por defecto |
| `appointments.update` | Editar/reprogramar/reasignar | Sí | Sí | Sí | No por defecto |
| `appointments.cancel` | Cancelar | Sí | Sí | Sí | No por defecto |
| `appointments.manage_status` | Transiciones operativas | Sí | Sí | Sí | Propias permitidas (policy) |
| `appointments.mark_no_show` | Marcar no-show | Sí | Sí | Opcional explícito | Solo propia si explícito |
| `barber_schedules.view` | Ver horarios | Sí | Sí | Sí | Sí (propios) |
| `barber_schedules.manage` | Gestionar horarios | Sí | Sí | No por defecto | No por defecto |
| `barber_time_offs.view` | Ver ausencias | Sí | Sí | Sí | Sí (propias) |
| `barber_time_offs.manage` | Gestionar ausencias | Sí | Sí | No por defecto | No por defecto |
| `booking_settings.view` | Ver configuración booking | Sí | Sí | No | No |
| `booking_settings.manage` | Gestionar configuración booking | Sí | Solo si explícito | No | No |

### 7.2 Rol Barbero
- Agregar `barber` en `PermissionCatalog::barber()` y en `TenantProvisioner::provisionRoles()`.
- Permisos mínimos sugeridos: `tenant.view`, `appointments.view_own`, `barber_schedules.view` (propios), `barber_time_offs.view` (propios), `customers.view` solo si política/alcance lo permite para atención; evaluar mínimo necesario para evitar exposición.
- **No** incluir permisos admin/booking settings/manage global.

### 7.3 Reconciliación con tenants existentes
- Implementar sync idempotente tipo `syncAgendaPermissions()` en `TenantProvisioner`, siguiendo patrón `syncAuditViewPermission()`:
  - crear permisos faltantes;
  - adjuntar a roles autorizados solo si faltan;
  - no quitar permisos personalizados;
  - registrar conteo actualizado.
- Para rol `barber` en tenants existentes: crear rol si no existe con permisos definidos; no asignar membresías automáticamente.

### 7.4 Alcance propio (view_own)
- `AppointmentPolicy::view`: permite si tiene `appointments.view` y pertenece al tenant; o si tiene `appointments.view_own` y el barbero de la cita está vinculado al usuario (`$appointment->barber->user_id === $user->id`).
- Acciones de estado propias: permitir solo si policy confirma propiedad + permiso específico.
- Todas las consultas de barbero deben incluir `tenant_id` y, para alcance propio, `barber_id` resuelto desde el barbero vinculado al usuario activo.

### 7.5 Booking settings (D-AR-16)
- `BookingSettingPolicy`: `view` requiere `booking_settings.view`; `update` requiere `booking_settings.manage`.
- Admin obtiene `booking_settings.manage` solo si catálogo/provisión lo asigna explícitamente; por defecto recomendación: **Owner sí, Admin no**, salvo decisión operativa explícita. D-AR-16 permite Admin con permiso explícito; el plan técnico debe soportarlo.

## 8. Estrategia de concurrencia

### 8.1 Invariante
Para un mismo `(tenant_id, barber_id)`, no pueden existir dos reservas bloqueantes con ocupación efectiva solapada. La ocupación usa `[occupied_start_at_utc, occupied_end_at_utc)`.

### 8.2 Servicio central obligatorio
`App\Support\AppointmentBookingService` será el único punto de escritura para:
- crear cita;
- reprogramar;
- cambiar barbero;
- cambiar servicios/duración/buffers;
- cancelar/no-show/completar cuando impacte ocupación o estado.

Controladores/Jobs/Commands no deben escribir `appointments` directamente.

### 8.3 Garantía de lock row (punto crítico)
`SELECT ... FOR UPDATE` sobre fila inexistente no serializa. Estrategia obligatoria:
1. Dentro de transacción, ejecutar upsert idempotente:
   ```sql
   INSERT INTO barber_booking_locks (tenant_id, barber_id, created_at, updated_at)
   VALUES (?, ?, NOW(6), NOW(6))
   ON DUPLICATE KEY UPDATE updated_at = updated_at;
   ```
2. Inmediatamente `SELECT id FROM barber_booking_locks WHERE tenant_id = ? AND barber_id = ? FOR UPDATE`.
3. Con lock adquirido, consultar solapes y escribir.

Mitigación adicional: crear lock row al crear barbero (hook/service) para reducir primer insert concurrente; el upsert en booking sigue siendo obligatorio como defensa.

### 8.4 Flujo transaccional
1. Normalizar input, validar permisos y reglas de negocio (anticipación/horizonte/DST/TZ/source).
2. Resolver barbero/branch/customer/services tenant-scoped.
3. Calcular snapshots y ocupación (D-AR-10).
4. `DB::transaction(...)`.
5. Upsert lock row + `FOR UPDATE`.
6. Consultar citas bloqueantes solapadas:
   - estados: `pending,confirmed,checked_in,in_service`;
   - excluir cita actual si update;
   - solape: `existing.occupied_start_at_utc < new.occupied_end_at_utc AND existing.occupied_end_at_utc > new.occupied_start_at_utc`.
7. Si solape: lanzar excepción de negocio 409/conflicto.
8. Persistir appointment, appointment_services, status history, audit log (según decisión de consistencia; ver 11).
9. Commit.

### 8.5 Reprogramación y cambio de barbero
- **Mismo barbero**: lock sobre mismo barbero.
- **Cambio de barbero**: adquirir locks en orden determinístico por `barber_id` asc para evitar deadlocks; validar solape en barbero destino; actualizar cita atómicamente.
- **MVP**: un barbero por cita; el diseño soporta extensión.

### 8.6 Deadlocks/timeouts/reintentos
- Capturar `QueryException` deadlock (MySQL 1213) y lock wait timeout (1205).
- Máximo **3 reintentos** totales controlados (1 intento inicial + 2 reintentos, o 3 intentos; fijar definición en código y tests; recomendación: hasta 3 intentos totales).
- Backoff corto exponencial con jitter pequeño (ej. 50ms, 100ms).
- Solo reintentar si no hubo efecto parcial fuera de transacción; toda la operación debe estar dentro de transacción.
- Log estructurado: tenant_id, barber_id(s), operación, intento, error_code.

### 8.7 Idempotencia
- UI: deshabilitar submit y usar token/idempotency key opcional en 3.3+.
- Backend: para create, considerar `Idempotency-Key` header opcional en fase posterior; mínimo MVP: transacción + lock evita doble reserva real, pero doble click puede generar 2 citas distintas si slots distintos no, si misma request repetida sí podría; mitigación MVP: unique de negocio opcional no recomendado. Priorizar protección contra solape (requisito D-AR-04).

### 8.8 Escenarios de prueba concurrentes (MySQL 8.4 real)
| Escenario | Método | Esperado |
|---|---|---|
| Dos creates mismo barbero/hora | dos procesos paralelos / `pcntl_fork` no en Windows; usar procesos PHP paralelos o Symfony Process/Artisan commands concurrentes | 1 éxito, 1 conflicto |
| Create sin citas previas | misma carrera | lock row upsert impide doble booking |
| Reprogramación concurrente misma cita | dos updates | una gana, otra conflicto/stale |
| Cambio barbero concurrente | A mueve a barbero X, B crea en X mismo intervalo | solo uno |
| Reintento deadlock | inducir orden inverso locks | reintenta <=3 y resuelve o falla controlado |
| Cancelación vs reprogramación | concurrentes | estado final consistente |
| No-show tras tolerancia concurrente | dos operadores | una transición válida, otra rechazada |

> Implementación de pruebas: usar procesos CLI separados contra BD testing MySQL autorizada, con barrera de inicio (archivo/tabla semáforo). No usar SQLite.

## 9. Estrategia temporal y DST

### 9.1 Reglas
- **Persistencia**: UTC en `datetime(6)` para citas/time offs/historial.
- **Horario base**: `TIME` local en `barber_schedules`; no UTC.
- **TZ efectiva**: `branch.timezone ?? tenant.timezone`.
- **Validación TZ**: solo IANA válidas (`DateTimeZone::listIdentifiers()` / `Carbon`).

### 9.2 Conversión
- Entrada usuario: fecha + hora local + TZ efectiva.
- Convertir a UTC con `CarbonImmutable` en TZ efectiva.
- Para mostrar: convertir UTC a TZ efectiva.

### 9.3 DST
| Caso | Comportamiento |
|---|---|
| Hora inexistente (spring forward) | Rechazar con error claro: "La hora seleccionada no existe en la zona horaria efectiva por cambio de horario." |
| Hora ambigua (fall back) | No adivinar. MVP: rechazar y pedir hora distinta/confirmación explícita; si se soporta desambiguación, requerir offset/flag explícito. Documentar en UI. |
| Cita que cruza cambio DST | Calcular por instantes UTC reales; duración en minutos de servicio se mantiene, diferencia reloj local puede variar. |

### 9.4 Cruce de medianoche
- D-AR-11 permite contemplarlo si se habilita. Default recomendado `allow_midnight_crossing=false`.
- Si se habilita: `crosses_midnight=true` y `end_time_local <= start_time_local` se interpreta como fin día siguiente; validar ventana máxima y solapes.

### 9.5 Anticipación/horizonte/cancelación/no-show
- Calcular siempre contra `now()` en UTC comparado con instantes UTC objetivo, o con hora local efectiva para reglas de negocio comunicadas; ser consistente: D-AR-12/13 dicen hora local efectiva de sucursal. Implementar comparando en TZ efectiva y convirtiendo a UTC para persistencia.
- `min_booking_notice_minutes`: `start_at_local < now_local + notice`.
- `max_booking_horizon_days`: `start_at_local > now_local + horizon_days`.
- `cancellation_window_minutes`: `now_local > start_at_local - window` => rechazar salvo excepción.
- `no_show_tolerance_minutes`: `now_local < start_at_local + tolerance` => rechazar.

## 10. Snapshots y reglas de negocio

### 10.1 Campos congelados
En `appointment_services`: nombre, duración, precio, tax_included, buffers before/after.
En `appointments`: start/end/occupied UTC, TZ efectiva, total duración, total buffers, total precio, currency, source, created_by.
En `appointment_status_histories`: from/to, actor, reason, metadata, timestamp.

### 10.2 Regla D-AR-10
- `total_buffer_before_minutes = first_service.buffer_before_minutes_snapshot`
- `total_buffer_after_minutes = last_service.buffer_after_minutes_snapshot`
- `total_duration_minutes = sum(duration_minutes_snapshot)`
- `occupied_start_at_utc = start_at_utc - total_buffer_before_minutes`
- `occupied_end_at_utc = end_at_utc + total_buffer_after_minutes`
- `end_at_utc = start_at_utc + total_duration_minutes`

No sumar buffers internos.

### 10.3 Inmutabilidad
- Cambios en `services` no actualizan snapshots.
- Cambios en booking_settings no invalidan citas existentes; aplican a nuevas acciones.

## 11. Auditoría

### 11.1 AuditLogger (sistema)
Usar `AuditLogger::log()` en acciones administrativas/configuración y eventos clave. Acciones sugeridas:
- `appointment.created`, `appointment.updated`, `appointment.rescheduled`, `appointment.cancelled`, `appointment.status_changed`, `appointment.no_show_marked`, `appointment.exception_granted`.
- `booking_settings.updated`.
- `barber_schedule.created/updated/deleted`.
- `barber_time_off.created/updated/deleted`.

Contexto permitido: public_ids, status from/to, source, reason, UTC timestamps, exception flags, counts. No incluir notas libres extensas si contienen PII sensible; evaluar truncado.

### 11.2 Historial de dominio
`appointment_status_histories` es fuente canónica de transiciones. No reemplaza AuditLog; se complementan:
- Historial: flujo de negocio de la cita.
- AuditLog: evento de seguridad/administración consultable en módulo auditoría.

Evitar duplicidad innecesaria: toda transición crea historial; además crea AuditLog cuando sea relevante para auditoría general (recomendado: sí para cancel/no-show/excepción/reprogramación; creación/confirmación opcional según volumen).

## 12. Dependencias entre componentes

```text
M1-M4 (schema base/soporte)
  -> M5-M11 (tablas Agenda)
    -> Modelos/Factories
      -> PermissionCatalog/TenantProvisioner + sync
        -> Policies/FormRequests
          -> BookingSettingsResolver/Schedule/TimeOff/Availability
            -> AppointmentBookingService (locks+transacción)
              -> AppointmentStatusService
                -> Controllers/Routes
                  -> UI Agenda/Settings
                    -> Endurecimiento/Evidencia
```

Dependencias críticas:
- `barber_booking_locks` antes de booking concurrente.
- `unique(tenant_id,id)` soporte antes de FKs compuestas (si se adopta).
- `BookingSettingsResolver` antes de Availability/Booking.
- `AvailabilityService` antes de UI slot picker.
- `AppointmentBookingService` antes de endpoints de mutación.

## 13. Plan 3.1–3.8

### 3.1 — Base de datos, permisos y modelos
- **Entregables**: migraciones M1-M12, modelos Eloquent, factories, seeders, sync permisos, rol barbero, pruebas estructurales.
- **Archivos**: migrations nuevas; `app/Models/*Agenda*`; `app/Support/PermissionCatalog.php`; `app/Support/TenantProvisioner.php`; factories/seeders; tests.
- **Criterios**: migran en MySQL 8.4 testing; rollback funciona; `BelongsToTenant` aplicado; permisos sync idempotente; sin regresión tests existentes.

### 3.2 — Configuración y disponibilidad
- **Entregables**: BookingSettingsResolver, ScheduleService, TimeOffService, AvailabilityService, endpoints/requests base.
- **Criterios**: TZ efectiva, ISO 1-7, TIME local, DST inexistente/ambigua, anticipación 120 min, horizonte 60 días, D-AR-10.

### 3.3 — Motor de reservaciones
- **Entregables**: AppointmentBookingService, create/reschedule/reassign, lock row upsert, solape, snapshots, historial.
- **Criterios**: pruebas concurrentes pasan; sin doble booking; deadlock retry <=3; sin escrituras parciales.

### 3.4 — Estados y auditoría
- **Entregables**: AppointmentStatusService, cancel/no-show/status endpoints, matriz D-AR-08/14/15, excepciones auditadas.
- **Criterios**: transiciones inválidas rechazadas; tolerancia/ventana aplicadas; audit trail completo.

### 3.5 — Interfaz Agenda
- **Entregables**: Agenda Index, day/week, modal create/edit, detail drawer, feed por rango.
- **Criterios**: permisos UI/backend alineados; barbero ve propia agenda; typecheck/build ok.

### 3.6 — Configuración operativa
- **Entregables**: BookingSettings UI, horarios, ausencias.
- **Criterios**: D-AR-16 aplicado; validación backend; UX clara.

### 3.7 — Endurecimiento
- **Entregables**: índices/performance, cache invalidation, pruebas regresión/carga/concurrencia, evidencia.
- **Criterios**: sin bypass; p95 consultas agenda aceptable; suite verde.

### 3.8 — Walk-in/cola futura
- **Entregables**: integración `source=walk_in`, base `queue_tickets` opcional, sin citas pasadas artificiales.
- **Criterios**: usa mismo motor de ocupación; sin duplicar reglas.

## 14. Pruebas y criterios de aceptación

### 14.1 Mínimo por etapa
- **3.1**: migraciones up/down, modelos relaciones, factories, sync permisos idempotente.
- **3.2**: unit DST/TZ/slots/buffers/horizonte/anticipación; feature endpoints availability/settings.
- **3.3**: integración booking + concurrencia real MySQL.
- **3.4**: feature matriz estados, cancel/no-show, RBAC.
- **3.5-3.6**: feature UI/Inertia, typecheck/build, smoke manual autorizado.
- **3.7**: regresión completa autorizada, seguridad cross-tenant, rendimiento.

### 14.2 Criterios globales de aceptación
- Cero solapes incompatibles por barbero en pruebas de concurrencia.
- Cero accesos cross-tenant exitosos.
- Snapshots inmutables tras cambios en catálogo/config.
- D-AR-01..16 cumplidas en comportamiento observable.
- Sin regresiones en suites Etapa 2.

## 15. Riesgos

| Riesgo | Severidad | Mitigación |
|---|---|---|
| Lock row inexistente no serializa | Alta | Upsert idempotente antes de `FOR UPDATE` + creación en alta barbero. |
| Rutas de escritura fuera del servicio central | Alta | Convención + revisión + pruebas; prohibir writes directos en controllers. |
| FKs simples permiten referencia cruzada si falla app | Alta | `unique(tenant_id,id)` + FKs compuestas. |
| DST ambigua/inexistente mal manejada | Alta | Validación explícita, errores claros, pruebas zona real. |
| Unique `(tenant_id, branch_id)` con NULL en MySQL | Media | scope_key generado o constraint app + índice único parcial simulado. |
| Cambios en PermissionCatalog afectan tenants existentes | Media | Sync idempotente, no retirar permisos. |
| Rendimiento feed agenda | Media | Índices por rango, payload acotado, cache corta. |
| Excepciones administrativas sin auditoría | Alta | Requerir reason, permiso, AuditLog + historial. |
| Deadlocks bajo carga | Media | Orden locks, transacciones cortas, retry <=3. |

## 16. Recomendaciones técnicas

1. **Iniciar 3.1 solo con autorización expresa** y en rama/espacio de trabajo controlado; no ejecutar contra BDs protegidas.
2. **Resolver antes de M4**: adoptar `unique(tenant_id,id)` en tablas padre críticas; es el mecanismo más robusto para tenant-safe FK.
3. **Definir scope_key para booking_settings** si se requiere unicidad estricta de default tenant (branch null) en MySQL.
4. **Implementar `syncAgendaPermissions()` genérico** en `TenantProvisioner` para evitar métodos ad hoc por permiso.
5. **Centralizar cálculo de ocupación** en un value object/servicio puro para evitar divergencias entre availability y booking.
6. **No activar `allow_midnight_crossing` en MVP** hasta pasar pruebas DST/cruce.
7. **Mantener AuditLog y StatusHistory separados**: historial para dominio, audit para seguridad/consulta administrativa.
8. **Pruebas de concurrencia reales**: script de procesos paralelos PHP CLI contra MySQL 8.4 testing autorizado; documentar evidencia.
9. **No declarar cierre Etapa 2/Fase 1.1**; mantener trazabilidad y restricciones históricas.

## 17. Criterio de terminación Etapa 3.0
- [x] Inspección de arquitectura real y archivos concretos.
- [x] Componentes reutilizables/modificar/crear identificados.
- [x] Modelo de datos propuesto.
- [x] Orden de migraciones definido.
- [x] Estrategia tenant-safe documentada.
- [x] Integración RBAC definida.
- [x] Estrategia de lock/concurrencia definida con límite de 3 reintentos.
- [x] Pruebas de concurrencia definidas.
- [x] Estrategia de fechas/DST documentada.
- [x] Plan 3.1–3.8 ejecutable.

**Siguiente paso**: esperar autorización expresa del propietario para iniciar Etapa 3.1. No implementar código en esta etapa.
