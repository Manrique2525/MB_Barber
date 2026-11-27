# 03 — Modelo de datos y relaciones

## 1. Principios
- Convenciones existentes: PK bigint, `public_id` ULID en recursos expuestos, `tenant_id` + `BelongsToTenant`, timestamps, `is_active` donde aplique.
- Integridad multi-tenant en BD y app: global scopes no sustituyen FKs/constraints.
- Snapshots históricos para duración, precio, buffers, TZ efectiva, origen y estado.
- Sin migraciones/BD ejecutadas en esta etapa.

## 2. Cambios aprobados impactando modelo
D-AR-01..D-AR-16. En particular: TZ tenant/branch (01), slots/buffers (02,05,10), multi-servicio (03), estados/historial/origen (07,08), configuración anticipación/horizonte/cancelación/no-show (12-15), RBAC booking_settings (16), días ISO y horarios locales (11).

## 3. Entidades existentes impactadas (diseño futuro)

### 3.1 `tenants`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| timezone | varchar(64) | No | TZ IANA predeterminada (D-AR-01). |

### 3.2 `branches`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| timezone | varchar(64) | Sí | Override; null hereda tenant (D-AR-01). |

### 3.3 `services`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| buffer_before_minutes | smallint unsigned | No | Default 0 (D-AR-05). |
| buffer_after_minutes | smallint unsigned | No | Default 0 (D-AR-05). |

### 3.4 Soporte FKs compuestas tenant-safe
Evaluar `UNIQUE(tenant_id,id)` en tablas padre (`branches`, `barbers`, `customers`, `services`, `appointments`, y otras según necesidad) para habilitar FKs compuestas. **No ejecutar**; requiere migración segura en entorno autorizado.

## 4. Nuevas entidades propuestas

### 4.1 `booking_settings`
Configuración por tenant y override por sucursal.

| Campo | Tipo | Nulo | Default/regla |
|---|---|---:|---|
| id | bigint PK | No | |
| public_id | char(26) unique | No | |
| tenant_id | fk tenants | No | |
| branch_id | fk branches | Sí | Null = default tenant. |
| slot_interval_minutes | smallint unsigned | No | 15 (D-AR-02). |
| min_booking_notice_minutes | int unsigned | No | 120 (D-AR-12). |
| max_booking_horizon_days | smallint unsigned | No | 60 (D-AR-13). |
| cancellation_window_minutes | int unsigned | No | 120 (D-AR-14). |
| no_show_tolerance_minutes | int unsigned | No | 15 (D-AR-15). |
| allow_public_booking | bool | No | false. |
| default_assignment_mode | varchar(20) | No | `manual`. |
| allow_midnight_crossing | bool | No | false recomendado MVP (D-AR-11). |
| is_active | bool | No | true. |
| timestamps | | No | |

Constraints: `unique(tenant_id, branch_id)`, checks de rangos razonables (>0, límites máximos). No `allow_overlaps`; D-AR-04 prohíbe solapes incompatibles.

### 4.2 `barber_schedules`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| id | bigint PK | No | |
| public_id | char(26) unique | No | |
| tenant_id | fk tenants | No | |
| branch_id | fk branches | No | |
| barber_id | fk barbers | No | |
| day_of_week | tinyint unsigned | No | ISO 8601: 1=Lun..7=Dom (D-AR-11). |
| start_time_local | time | No | 24h local. |
| end_time_local | time | No | 24h local; puede ser menor que inicio solo si cruce medianoche habilitado y regla explícita. |
| crosses_midnight | bool | No | false default. |
| is_active | bool | No | |
| effective_from | date | Sí | |
| effective_until | date | Sí | |
| timestamps | | No | |

Constraints: validar rango; si `crosses_midnight=false` entonces `end_time_local > start_time_local`; si true, fin se interpreta en día siguiente. Índice `(tenant_id, barber_id, branch_id, day_of_week, is_active)`. FKs compuestas tenant-safe.

### 4.3 `barber_time_offs`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| id | bigint PK | No | |
| public_id | char(26) unique | No | |
| tenant_id | fk tenants | No | |
| branch_id | fk branches | Sí | Null = alcance general definido por regla. |
| barber_id | fk barbers | No | |
| type | varchar(30) | No | day_off/vacation/sick_leave/break/block/other. |
| start_at_utc | datetime(6) | No | |
| end_at_utc | datetime(6) | No | |
| local_timezone | varchar(64) | No | TZ usada al registrar. |
| reason | varchar(255) | Sí | |
| created_by_user_id | fk users | Sí | |
| timestamps | | No | |

Constraints: `check(end_at_utc > start_at_utc)`, índice `(tenant_id, barber_id, start_at_utc, end_at_utc)`.

### 4.4 `barber_booking_locks`
Tabla técnica para serialización por barbero (D-AR-04).

| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| id | bigint PK | No | |
| tenant_id | fk tenants | No | |
| barber_id | fk barbers | No | |
| created_at/updated_at | timestamps | No | |

Constraints: `unique(tenant_id, barber_id)`, FK compuesta tenant-safe a barbers. **Creación de filas**: debe garantizarse antes de `FOR UPDATE`; no asumir que bloquear fila inexistente serializa. Estrategia: upsert idempotente (`INSERT ... ON DUPLICATE KEY UPDATE updated_at=updated_at`) o creación al registrar barbero, seguida de `SELECT ... FOR UPDATE` en la misma transacción. Manejar carrera de creación con retry controlado.

### 4.5 `appointments`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| id | bigint PK | No | |
| public_id | char(26) unique | No | |
| tenant_id | fk tenants | No | |
| branch_id | fk branches | No | |
| barber_id | fk barbers | No | MVP requerido. |
| customer_id | fk customers | Sí | Nullable según política walk-in. |
| created_by_user_id | fk users | Sí | Actor. |
| created_by_type | varchar(30) | Sí | user/customer/system. |
| source | varchar(30) | No | panel_admin/staff/cliente/walk_in (D-AR-07). |
| status | varchar(30) | No | D-AR-08. |
| start_at_utc | datetime(6) | No | Inicio atención. |
| end_at_utc | datetime(6) | No | Fin atención. |
| occupied_start_at_utc | datetime(6) | No | Inicio ocupado = start - buffer antes efectivo (D-AR-10). |
| occupied_end_at_utc | datetime(6) | No | Fin ocupado = end + buffer después efectivo. |
| local_timezone | varchar(64) | No | TZ efectiva snapshot. |
| total_duration_minutes | smallint unsigned | No | Suma duraciones servicios. |
| total_buffer_before_minutes | smallint unsigned | No | Buffer efectivo antes. |
| total_buffer_after_minutes | smallint unsigned | No | Buffer efectivo después. |
| total_price_minor | bigint unsigned | No | Snapshot. |
| currency_code | char(3) | No | Snapshot. |
| notes | text | Sí | |
| cancellation_reason | varchar(255) | Sí | Obligatorio en cancelación. |
| cancelled_at_utc | datetime(6) | Sí | |
| no_show_at_utc | datetime(6) | Sí | |
| completed_at_utc | datetime(6) | Sí | |
| confirmed_at_utc | datetime(6) | Sí | |
| checked_in_at_utc | datetime(6) | Sí | |
| in_service_at_utc | datetime(6) | Sí | |
| timestamps | | No | |
| deleted_at | datetime(6) | Sí | Excepcional; preferir estados finales. |

Constraints: checks de tiempo/ocupación; índices `(tenant_id,barber_id,occupied_start_at_utc,occupied_end_at_utc)`, `(tenant_id,branch_id,start_at_utc)`, `(tenant_id,status,start_at_utc)`, `(tenant_id,customer_id,start_at_utc)`. FKs compuestas tenant-safe.

### 4.6 `appointment_services`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| id | bigint PK | No | |
| tenant_id | fk tenants | No | |
| appointment_id | fk appointments | No | |
| service_id | fk services | Sí | Nullable si catálogo cambia. |
| sort_order | smallint unsigned | No | |
| service_name_snapshot | varchar(120) | No | |
| duration_minutes_snapshot | smallint unsigned | No | Duración real. |
| price_minor_snapshot | bigint unsigned | No | |
| tax_included_snapshot | bool | No | |
| buffer_before_minutes_snapshot | smallint unsigned | No | D-AR-05/10. |
| buffer_after_minutes_snapshot | smallint unsigned | No | D-AR-05/10. |
| timestamps | | No | |

Constraints: `unique(appointment_id, sort_order)`, FKs compuestas tenant-safe.

### 4.7 `appointment_status_histories`
| Campo | Tipo | Nulo | Regla |
|---|---|---:|---|
| id | bigint PK | No | |
| tenant_id | fk tenants | No | |
| appointment_id | fk appointments | No | |
| from_status | varchar(30) | Sí | Null creación. |
| to_status | varchar(30) | No | |
| changed_by_user_id | fk users | Sí | |
| changed_by_type | varchar(30) | Sí | user/system/customer. |
| reason | varchar(255) | Sí | Obligatorio según transición. |
| metadata | json | Sí | Sin secretos/PII innecesaria. |
| created_at | datetime(6) | No | Inmutable. |

Índices: `(tenant_id, appointment_id, created_at)`, `(tenant_id, to_status, created_at)`.

### 4.8 `queue_tickets` (futuro, D-AR-09)
No MVP. Campos base: tenant/branch/customer nullable/barber nullable/appointment nullable, source walk_in, status cola, timestamps operativos, notes. No citas artificiales pasadas.

## 5. Reglas de configuración (dónde vive qué)
| Dato | Vive en | Se congela en |
|---|---|---|
| TZ tenant/sucursal | tenants/branches | appointments.local_timezone |
| Slot interval, min notice, horizon, cancel window, no-show tolerance, midnight crossing | booking_settings | No se congela por cita, salvo que se decida snapshot de política; por defecto validar contra config vigente al momento de acción. |
| Duración y buffers de servicio | services | appointment_services snapshots + appointments totales |
| Precio/impuesto servicio | services | appointment_services snapshots + appointments total |
| Origen/actor | request/contexto | appointments + status_histories |
| Estado | appointments.status | appointment_status_histories |

## 6. Integridad tenant-safe
- `BelongsToTenant` en todos los modelos tenant-scoped.
- FKs compuestas `(tenant_id, foreign_id) -> parent(tenant_id, id)` donde se habiliten uniques de soporte.
- Policies/FormRequests/servicios resuelven IDs dentro del tenant.
- No confiar en global scope como única defensa.

## 7. Contradicciones resueltas
- `day_of_week` antes ambiguo 0-6 → **ISO 8601 1-7** (D-AR-11).
- Horarios antes sin formato definido → **TIME local 24h, no UTC** (D-AR-11).
- Buffers multi-servicio ambiguos → **primero/último, sin suma interna** (D-AR-10).
- `allow_overlaps` antes posible → eliminado por D-AR-04.
- No-show/cancelación sin ventanas → defaults y reglas D-AR-14/15.