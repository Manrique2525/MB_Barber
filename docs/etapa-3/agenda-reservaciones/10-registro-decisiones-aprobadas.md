# 10 — Registro de decisiones aprobadas (D-AR-01 a D-AR-17)

## Metadatos
- **Módulo**: Agenda y Reservaciones
- **Etapa**: 3 — Diseño técnico documental
- **Fecha de aprobación**: 23 de noviembre de 2026; D-AR-17: 24 de noviembre de 2026
- **Aprobado por**: Propietario del producto
- **Estado**: Decisiones aprobadas e incorporadas documentalmente. D-AR-01..D-AR-16: implementación pendiente de autorización expresa. D-AR-17: ejecución de F-11 autorizada; evidencia en [35-remediacion-f11-ausencias-por-sucursal.md](35-remediacion-f11-ausencias-por-sucursal.md).

## Cobertura
Este registro consolida las 17 decisiones aprobadas. El detalle operativo/ampliado de D-AR-10..D-AR-16 está en [11-registro-decisiones-adicionales.md](11-registro-decisiones-adicionales.md); D-AR-17 se detalla en [34-decision-alcance-ausencias-por-sucursal.md](34-decision-alcance-ausencias-por-sucursal.md).

## Registro consolidado

| ID | Decisión aprobada | Regla definitiva | Valores/default | Docs afectados | Impacto principal | Pruebas necesarias |
|---|---|---|---|---|---|---|
| D-AR-01 | Zona horaria | TZ IANA por tenant; override por sucursal; herencia tenant->sucursal; persistencia UTC; operación en TZ efectiva; DST y horas inexistentes/ambiguas contempladas. | N/A | 01-09,11,README | Modelo TZ, conversión UTC/local, UI, validaciones. | UTC/DST, herencia, hora inexistente/ambigua. |
| D-AR-02 | Granularidad y duración | Intervalo presentación configurable default 15 min; duración servicio no limitada a múltiplos de 15; motor calcula disponibilidad real. | 15 min | 02-09,11,README | Slots vs duración real. | Servicios 40/50/75, slots 15 min. |
| D-AR-03 | Múltiples servicios | Reservación con varios servicios; snapshot duración/precio por servicio; MVP mismo barbero; evolución futura posible. | N/A | 02-09,11,README | `appointment_services`, snapshots, UI. | Multi-servicio, snapshots, mismo barbero. |
| D-AR-04 | No solapamiento | Un barbero no puede tener solapamientos incompatibles; distintos barberos simultáneos; protección transaccional MySQL; sin bypass administrativo silencioso. | N/A | 02-09,11,README | Servicio central, locks, constraints. | Concurrencia create/reprogram/cambio barbero. |
| D-AR-05 | Buffers por servicio | Buffer antes/después configurable por servicio; congelado en snapshot de reservación; no retroactivo. | 0/0 por servicio | 02-09,11,README | Campos buffer servicio + snapshot cita. | Buffer antes/después, no retroactividad. |
| D-AR-06 | Acceso barbero | Cada barbero con cuenta individual; acceso a propia agenda/reservaciones/clientes necesarios/horarios; puede gestionar estados propios permitidos; sin privilegios admin automáticos. | N/A | 01-09,11,README | RBAC rol barbero, policies alcance propio. | Acceso propio/ajeno, escalamiento denegado. |
| D-AR-07 | Origen de reservación | Origen explícito `panel_admin`, `staff`, `cliente`, `walk_in`; registrar actor/contexto; origen != actor; arquitectura lista para reserva pública futura. | N/A | 02-09,11,README | Campos source/actor/contexto. | Orígenes, actor distinto, auditoría. |
| D-AR-08 | Máquina de estados | `pending->confirmed->checked_in->in_service->completed`; alternativos `cancelled`, `no_show`; transiciones validadas backend; historial con actor/fecha/from/to/motivo. | N/A | 02-09,11,README | `AppointmentStatusService`, historial. | Transiciones válidas/inválidas, historial. |
| D-AR-09 | Walk-in núcleo común | Walk-in usa mismo núcleo de ocupación; se distingue por origen/flujo; cola futura; sin citas artificiales pasadas; sin duplicar lógica. | N/A | 02-09,11,README | source walk_in, `queue_tickets` futuro. | Walk-in sin cita pasada artificial, núcleo común. |
| D-AR-10 | Buffers multi-servicio | Buffer anterior del primer servicio + buffer posterior del último; no sumar buffers internos consecutivos; congelar duración/precio/buffers aplicados. | Primer/último | 02-06,08,09,11,README | Cálculo ocupación total. | Multi-servicio 30/40 ejemplo, adyacencias. |
| D-AR-11 | Días y horarios | ISO 8601: Lun=1..Dom=7; horarios laborales `TIME` 24h local; resolver con TZ efectiva; no timestamps UTC para horarios base; contemplar cruce medianoche si se permite; validar rangos/descansos/excepciones. | Lun=1..Dom=7 | 02-06,08,09,11,README | `barber_schedules` local TIME. | Cruce medianoche, ISO day mapping. |
| D-AR-12 | Anticipación mínima | Default 2h; configurable por barbería; hora local efectiva sucursal; validación definitiva backend; frontend no omite; aplica todos los canales salvo excepción administrativa explícita auditada. | 120 min | 02-09,11,README | `booking_settings.min_booking_notice_minutes`. | Dentro/fuera ventana, bypass HTTP, excepción. |
| D-AR-13 | Horizonte máximo | Default 60 días; configurable por barbería; TZ efectiva sucursal; validar backend y selector; no omitir por HTTP directo; citas existentes no se invalidan automáticamente por cambio de config. | 60 días | 02-09,11,README | `booking_settings.max_booking_horizon_days`. | Límite, fuera límite, cambio config. |
| D-AR-14 | Ventana cancelación | Default 2h antes inicio; configurable por barbería; backend; Owner/Admin excepción con permiso/motivo/auditoría; cancelación autorizada libera ocupación; no borrar historial; citas iniciadas no se cancelan por flujo normal. | 120 min | 02-09,11,README | `booking_settings.cancellation_window_minutes`. | Dentro/fuera ventana, excepción, iniciada. |
| D-AR-15 | Tolerancia no-show | Default 15 min tras inicio; configurable por barbería; no automático antes de tolerancia; transición autorizada; registrar actor/fecha/motivo; `in_service`/`completed` nunca a `no_show`; sin scheduler automático aún. | 15 min | 02-09,11,README | `booking_settings.no_show_tolerance_minutes`. | Antes/después tolerancia, prohibiciones. |
| D-AR-16 | Admin booking_settings | Owner control completo; Admin gestiona solo con `booking_settings.manage`; Staff/Barbero no; RBAC existente; UI no sustituye backend; capacidad nunca derivada solo del nombre del rol. | N/A | 02,05-09,11,README | Policies/permisos booking settings. | Owner/Admin con/sin permiso, Staff/Barbero denegados. |
| D-AR-17 | Alcance de ausencias por sucursal | `branch_id` con ID: solo esa sucursal del tenant; `branch_id IS NULL`: global para todas las sucursales del mismo tenant donde opere el barbero; siempre `tenant_id` + `barber_id`; local y global coexisten; sin relación nueva barbero-sucursal. | `NULL` = global | 03,04,09,10,31,33,34,35,README | Consulta de ausencias en motor de disponibilidad; reinterpretación semántica sin migración ni reescritura de datos. | Local A vs B, global A+B, coexistencia, aislamiento tenant, límites temporales, regresión Bloque D. |

## Trazabilidad
- D-AR-01..D-AR-09: aprobadas 23/11/2026, reconciliadas en docs 01-09.
- D-AR-10..D-AR-16: aprobadas 23/11/2026, detalladas en doc 11 e incorporadas en docs 01-09 y README.
- D-AR-17: aprobada 24/11/2026, detallada en doc 34; cierra el alcance de ausencias por sucursal/global y habilita F-11.
- No quedan decisiones de producto pendientes de aprobación dentro de D-AR-01..D-AR-17. Persisten riesgos técnicos de implementación/prueba.