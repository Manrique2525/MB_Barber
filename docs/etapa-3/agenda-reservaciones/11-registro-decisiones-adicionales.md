# 11 — Registro de decisiones adicionales aprobadas (D-AR-10 a D-AR-17)

## Metadatos
- **Módulo**: Agenda y Reservaciones
- **Etapa**: 3 — Diseño técnico documental
- **Fecha de aprobación**: 23 de noviembre de 2026; D-AR-17: 24 de noviembre de 2026
- **Aprobado por**: Propietario del producto
- **Estado**: Decisiones de producto/técnicas de diseño aprobadas. D-AR-10..D-AR-16: implementación pendiente de autorización expresa. D-AR-17: ejecución de F-11 autorizada; detalle en doc 34 y evidencia en doc 35.
- **Relación**: Complementa [10-registro-decisiones-aprobadas.md](10-registro-decisiones-aprobadas.md) (D-AR-01..D-AR-09). El conjunto D-AR-01..D-AR-17 debe leerse como especificación reconciliada; D-AR-17 se detalla en [34-decision-alcance-ausencias-por-sucursal.md](34-decision-alcance-ausencias-por-sucursal.md).

## Registro

| ID | Decisión definitiva | Valores predeterminados | Configuración permitida | Documentos afectados | Impacto en modelo de datos | Impacto backend/frontend | Pruebas requeridas |
|---|---|---|---|---|---|---|---|
| D-AR-10 | Buffers multi-servicio: aplicar buffer anterior del primer servicio y buffer posterior del último servicio; no sumar buffers entre servicios consecutivos. Cada servicio conserva duración/precio congelados; buffers aplicados congelados en reservación. Ocupación total = duración de todos los servicios + buffers efectivos. | Buffer anterior: primer servicio; buffer posterior: último servicio. | Buffers por servicio configurables (D-AR-05). Agregación fija por regla, no configurable por reserva. | 02,03,04,05,06,08,09,10,README | Snapshots en `appointment_services`; totales/snapshots en `appointments` (`total_buffer_before_minutes`, `total_buffer_after_minutes`, `occupied_start/end`). | `AvailabilityService` y `AppointmentBookingService` calculan ocupación efectiva; UI muestra desglose atención vs bloqueo. | Multi-servicio con buffers, adyacencia antes/después, no suma interna, snapshots inmutables. |
| D-AR-11 | ISO 8601 para días: Lunes=1..Domingo=7. Horarios laborales locales como `TIME` 24h. Resolver con TZ efectiva de sucursal. No almacenar horarios laborales como timestamps UTC. Contemplar turnos que cruzan medianoche si se permiten. Validar rangos, descansos y excepciones. | Día ISO 8601; formato 24h. | Turnos cruzando medianoche solo si configuración lo permite explícitamente (default recomendado: no permitido en MVP hasta validar UX/operación). | 02,03,04,05,06,08,09 | `barber_schedules.day_of_week` tinyint 1-7; `start_time_local`/`end_time_local` TIME; campo/config para permitir cruce medianoche. | Cálculo disponibilidad expande horario a intervalos por fecha efectiva; UI selector horario local. | Lunes=1/Domingo=7, turno normal, turno cruza medianoche, validación rangos/descansos/excepciones. |
| D-AR-12 | Anticipación mínima de reservación: default 2 horas. Configurable por barbería. Aplicar en hora local efectiva de sucursal. Validación definitiva backend; frontend no omite. Aplica a todos los canales salvo excepción administrativa explícita autorizada y auditada. | 2 horas. | `booking_settings.min_booking_notice_minutes` por tenant/sucursal override si aplica. | 02,03,04,05,06,07,08,09 | `booking_settings.min_booking_notice_minutes` default 120. | Validación en `AvailabilityService`/`AppointmentBookingService`; UI deshabilita slots tempranos; excepción admin auditada. | Reserva dentro/fuera de ventana, canal público/staff, intento HTTP directo, excepción Owner/Admin auditada. |
| D-AR-13 | Horizonte máximo de reservación: default 60 días. Configurable por barbería. Calcular en TZ efectiva de sucursal. Validar backend y selector. No omitir por HTTP directo. Si configuración cambia y citas existentes quedan fuera, no invalidar automáticamente citas existentes; aplicar a nuevas reservas/reprogramaciones. | 60 días. | `booking_settings.max_booking_horizon_days` por tenant/sucursal override si aplica. | 02,03,04,05,06,08,09 | `booking_settings.max_booking_horizon_days` default 60. | Validación en disponibilidad/booking; UI limita calendario/selector. | Reserva en límite, fuera de límite, HTTP directo, cambio de configuración con citas existentes. |
| D-AR-14 | Ventana de cancelación: default hasta 2 horas antes del inicio. Configurable por barbería. Aplicar backend. Owner/Admin pueden tener excepción administrativa con permiso, motivo y auditoría. Cancelación autorizada libera ocupación; no borra historial. Reservaciones iniciadas (`in_service`) no se cancelan por flujo normal; solo excepción administrativa explícita si se define. | 2 horas antes del inicio. | `booking_settings.cancellation_window_minutes` default 120. | 02,03,05,06,07,08,09 | `booking_settings.cancellation_window_minutes`; campos motivo/historial ya previstos. | `AppointmentStatusService`/`AppointmentBookingService` validan ventana y excepción; UI muestra política. | Cancelación dentro/fuera ventana, excepción Owner/Admin auditada, cita iniciada, liberación ocupación, historial intacto. |
| D-AR-15 | Tolerancia no-show: default 15 minutos después del inicio programado. Configurable por barbería. No marcar automáticamente antes de tolerancia. Transición autorizada por permisos. Registrar actor, fecha y motivo cuando corresponda. Cita en `in_service` o `completed` nunca pasa a `no_show`. Afecta disponibilidad/reportes como estado final no bloqueante. No implementar scheduler/proceso automático todavía. | 15 minutos. | `booking_settings.no_show_tolerance_minutes` default 15. | 02,03,05,06,07,08,09 | `booking_settings.no_show_tolerance_minutes`; historial/status timestamps. | Validación backend de tolerancia/permisos; UI acción condicionada. | No-show antes/después tolerancia, sin permiso, cita in_service/completed, impacto disponibilidad/reportes. |
| D-AR-16 | Administración `booking_settings`: Owner control completo dentro de tenant. Admin puede gestionar solo si tiene permiso explícito `booking_settings.manage`. Staff no administra configuración global por defecto. Barbero no administra configuración global. Permisos integrados con RBAC existente. UI no sustituye Policies/validaciones backend. Capacidad administrativa nunca derivada solo del nombre del rol. | N/A (regla RBAC). | Permiso explícito `booking_settings.manage`; `booking_settings.view` separado. | 02,05,06,07,08,09,10,README | Sin campos adicionales; impacto en catálogo permisos futuro. | Policies/FormRequests/middleware verifican permiso; UI oculta según permisos. | Owner permitido, Admin con permiso permitido, Admin sin permiso denegado, Staff/Barbero denegados. |
| D-AR-17 | Alcance de ausencias: `branch_id` con ID aplica solo a esa sucursal del tenant; `branch_id IS NULL` aplica como global a todas las sucursales del mismo tenant donde opere el barbero; siempre se conservan `tenant_id` y `barber_id`; local y global coexisten; no se introduce relación barbero-sucursal. | `NULL` = global. | No configurable por reserva; regla fija aprobada. | 03,04,09,10,31,33,34,35,README | Sin campos adicionales; cambio semántico de filas existentes con `NULL`, sin migración ni reescritura de datos. | Consulta de `AppointmentAvailabilityService` aplica `(branch_id = sucursal OR branch_id IS NULL)` con closure; motor real de disponibilidad. | Local A vs B, global A+B, coexistencia, aislamiento tenant, límites temporales, regresión Bloque D. |

## Modelo de configuración definitivo propuesto

| Configuración | Ubicación | Default | Scope | Notas |
|---|---|---:|---|---|
| `timezone` | `tenants` / `branches.timezone` override | Tenant define; branch hereda | Tenant/Branch | D-AR-01. |
| `slot_interval_minutes` | `booking_settings` | 15 | Tenant/Branch | D-AR-02. |
| `min_booking_notice_minutes` | `booking_settings` | 120 | Tenant/Branch | D-AR-12. |
| `max_booking_horizon_days` | `booking_settings` | 60 | Tenant/Branch | D-AR-13. |
| `cancellation_window_minutes` | `booking_settings` | 120 | Tenant/Branch | D-AR-14. |
| `no_show_tolerance_minutes` | `booking_settings` | 15 | Tenant/Branch | D-AR-15. |
| `allow_public_booking` | `booking_settings` | false | Tenant/Branch | D-AR-07/UI futura. |
| `default_assignment_mode` | `booking_settings` | manual | Tenant/Branch | MVP manual/asistido. |
| `allow_midnight_crossing` | `booking_settings` o config explícita | false (recomendado MVP) | Tenant/Branch | D-AR-11. |
| `duration_minutes` | `services` | definido por servicio | Servicio | D-AR-02. |
| `buffer_before_minutes` | `services` | 0 | Servicio | D-AR-05. |
| `buffer_after_minutes` | `services` | 0 | Servicio | D-AR-05. |
| Snapshots de duración/precio/buffers/TZ/origen/estado | `appointments`, `appointment_services`, `appointment_status_histories` | N/A | Reservación | Inmutables salvo transición controlada/historial. |

## Reglas operativas cerradas por D-AR-10..16
- **Buffer multi-servicio**: antes del primero + después del último; sin suma interna.
- **Días/horarios**: ISO 8601 1-7, TIME local 24h, TZ efectiva sucursal.
- **Anticipación**: 2h default, backend definitivo.
- **Horizonte**: 60 días default, backend+selector.
- **Cancelación**: 2h antes default, excepción Owner/Admin auditada, libera ocupación, conserva historial.
- **No-show**: 15 min default, no automático, nunca desde in_service/completed.
- **Configuración**: Owner completo; Admin solo con `booking_settings.manage`; Staff/Barbero no.
- **Ausencias (D-AR-17)**: `branch_id` con ID es local a esa sucursal; `NULL` es global dentro del tenant; local y global coexisten; sin relación nueva barbero-sucursal.

## Riesgos técnicos pendientes (no resueltos documentalmente como garantía)
- Serialización MySQL debe demostrarse con pruebas concurrentes reales y sin rutas de bypass.
- Creación/garantía de filas `barber_booking_locks` antes de `FOR UPDATE` debe implementarse con upsert/transacción segura.
- Turnos cruzando medianoche incrementan complejidad DST/TZ; recomendado mantener desactivado en MVP salvo validación.
- Cambios de configuración no deben alterar snapshots de citas existentes; requiere pruebas de regresión.