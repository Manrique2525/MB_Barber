# 02 — Alcance y reglas de negocio

## 1. Objetivo
Diseñar el módulo **Agenda y Reservaciones** para MB Barber como capacidad SaaS multi-tenant, con aislamiento estricto, múltiples sucursales/barberos/servicios/clientes, y evolución segura hacia Walk-in/cola.

## 2. Decisiones aprobadas incorporadas
Aplica D-AR-01..D-AR-16 (aprobadas 23/11/2026). No son pendientes de aprobación. Ver [10-registro-decisiones-aprobadas.md](10-registro-decisiones-aprobadas.md) y [11-registro-decisiones-adicionales.md](11-registro-decisiones-adicionales.md).

## 3. Alcance MVP (diseño autorizado para implementación futura)

### Incluido
- Agenda por sucursal y barbero: día y semana; mensual opcional como carga/resumen.
- Crear, editar, reprogramar, cancelar y cambiar estado de reservaciones.
- Múltiples servicios por reservación, mismo barbero en MVP (D-AR-03).
- Disponibilidad por horarios, ausencias, buffers, citas bloqueantes, TZ efectiva (D-AR-01/02/05/10/11).
- Configuración booking: anticipación mínima, horizonte máximo, ventana cancelación, tolerancia no-show, intervalo slots, políticas (D-AR-12..16).
- Historial de estados y auditoría (D-AR-08).
- Origen explícito y actor/contexto (D-AR-07).
- Cuenta individual barbero con acceso acotado (D-AR-06).
- Compatibilidad walk-in con núcleo común (D-AR-09).

### Excluido del MVP
- UI pública de reserva cliente (arquitectura preparada).
- Walk-in/cola operativa completa.
- Pagos, anticipos, POS, comisiones, lealtad, notificaciones masivas, optimización IA.
- Distintos barberos por servicio dentro de la misma reservación.
- Proceso automático/scheduler de no-show.

## 4. Actores y alcance

| Actor | Alcance por defecto | Restricciones |
|---|---|---|
| Owner | Control completo del tenant en agenda y configuración booking | Dentro de su tenant. |
| Admin | Operación administrativa de agenda; puede gestionar booking_settings solo con `booking_settings.manage` | Sin elevación automática a Owner. |
| Staff | Operación diaria autorizada (consultar agenda operativa, crear/editar/cancelar/cambiar estados según permisos) | Sin configuración global por defecto; sin no-show sin permiso específico. |
| Barbero | Cuenta individual: propia agenda, propias reservaciones, datos necesarios de clientes, propios horarios/disponibilidad, estados propios permitidos | Sin sucursales/configuración/permisos/agendas ajenas/privilegios admin automáticos. |
| Cliente | Origen de reserva futuro/presente según canal | UI pública posterior. |

## 5. Glosario
- **Reservación**: atención con inicio/fin, tenant, sucursal, barbero, servicios, estado y origen.
- **TZ efectiva**: `branch.timezone ?? tenant.timezone` (D-AR-01).
- **Intervalo de presentación**: granularidad de slots, default 15 min configurable (D-AR-02). No igual a duración.
- **Duración real**: suma de duraciones snapshot de servicios; puede ser no múltiplo de 15.
- **Buffer**: bloqueo antes/después por servicio, congelado en snapshot (D-AR-05).
- **Ocupación efectiva**: intervalo bloqueante total que considera duración de todos los servicios y buffers efectivos (D-AR-10).
- **Walk-in**: atención sin cita previa, mismo núcleo de ocupación, origen `walk_in` (D-AR-09).

## 6. Reglas de tiempo y zona horaria (D-AR-01, D-AR-11)
- Persistir fechas/horas operativas en UTC.
- Guardar TZ efectiva usada para trazabilidad.
- Mostrar/operar en TZ efectiva de sucursal.
- Horarios laborales se guardan como horas locales `TIME` 24h, no como timestamps UTC.
- Días de semana ISO 8601: Lunes=1, Martes=2, Miércoles=3, Jueves=4, Viernes=5, Sábado=6, Domingo=7.
- **Hora inexistente (DST salto adelante)**: rechazar con mensaje claro.
- **Hora ambigua (DST salto atrás)**: no adivinar; requerir desambiguación explícita o rechazar con mensaje claro.
- **Cruce de medianoche**: permitido solo si la configuración lo habilita explícitamente (`allow_midnight_crossing`, default recomendado false en MVP). Si se habilita, el horario se interpreta en TZ efectiva: inicio día D, fin día D+1; la disponibilidad y solapes se calculan sobre intervalos UTC reales. Validar que el rango no genere ambigüedad inválida.
- Cambios de TZ/config no recalculan automáticamente snapshots de citas existentes; afectan nuevas reservas/reprogramaciones según regla.

## 7. Servicios, buffers y ocupación (D-AR-02, D-AR-03, D-AR-05, D-AR-10)

### Regla de agregación multi-servicio
- Una reservación puede tener 1..N servicios.
- MVP: todos los servicios realizados por el mismo barbero.
- Cada ítem guarda snapshot: service_id nullable, nombre, duración, precio, tax_included, buffer_before, buffer_after, orden.
- Buffers efectivos:
  - **Buffer anterior aplicado** = buffer anterior del primer servicio.
  - **Buffer posterior aplicado** = buffer posterior del último servicio.
  - **No se suman buffers entre servicios consecutivos**.
- Ocupación total = buffer anterior aplicado + suma de duraciones de servicios + buffer posterior aplicado.

### Ejemplo normativo
Servicio A: 30 min, buffer anterior 5, posterior 10. Servicio B: 40 min, buffer anterior 10, posterior 5.
- Buffer anterior aplicado: 5 min.
- Duración servicios: 70 min.
- Buffer posterior aplicado: 5 min.
- Ocupación total: 80 min.

### Representación del intervalo ocupado
- `start_at_utc`: inicio de atención (inicio primer servicio).
- `end_at_utc`: fin de atención (inicio + suma duraciones).
- `occupied_start_at_utc = start_at_utc - buffer_before_efectivo`.
- `occupied_end_at_utc = end_at_utc + buffer_after_efectivo`.
- El motor de conflictos usa `occupied_*` para impedir solapes con citas anteriores/posteriores del mismo barbero.

## 8. Configuración operativa de reservas (D-AR-12..D-AR-16)

| Regla | Default | Configurable | Validación | Excepción |
|---|---:|---:|---|---|
| Anticipación mínima | 2 horas (120 min) | Por barbería | Backend definitiva; hora local efectiva sucursal | Solo excepción administrativa explícita, autorizada y auditada. |
| Horizonte máximo | 60 días | Por barbería | Backend y selector; TZ efectiva sucursal | No por HTTP directo. Citas existentes fuera de horizonte tras cambio: no invalidar automáticamente; nuevas/reprogramaciones sí validan. |
| Ventana cancelación | 2 horas antes (120 min) | Por barbería | Backend | Owner/Admin con permiso pueden excepción; motivo y auditoría obligatorios. |
| Tolerancia no-show | 15 min después inicio | Por barbería | Backend | No automática; transición autorizada por permiso. |

- Citas creadas manualmente por Owner/Admin: por defecto también cumplen anticipación mínima y horizonte, salvo excepción administrativa explícita autorizada y auditada (D-AR-12).
- Cancelación autorizada libera ocupación correctamente y conserva historial (D-AR-14).
- Reservación ya iniciada (`in_service`): no se cancela por flujo normal; solo excepción administrativa explícita si se define, con motivo y auditoría.
- No-show: no marcar antes de tolerancia; `in_service` o `completed` nunca pueden convertirse en `no_show` (D-AR-15). Sin scheduler automático.

## 9. Máquina de estados (D-AR-08, D-AR-14, D-AR-15)

### Estados
| Estado | Tipo | Bloquea ocupación | Descripción |
|---|---|---:|---|
| `pending` | normal | Sí | Creada, pendiente confirmación. |
| `confirmed` | normal | Sí | Confirmada. |
| `checked_in` | normal | Sí | Cliente llegó. |
| `in_service` | normal | Sí | Atención en curso. |
| `completed` | final | No | Finalizada. |
| `cancelled` | alternativo final | No | Cancelada con motivo. |
| `no_show` | alternativo final | No | No se presentó. |

### Transiciones permitidas
| Desde | Hacia | Quién puede (default) | Condiciones | Efecto |
|---|---|---|---|---|
| pending | confirmed | Owner/Admin/Staff; Barbero propia si autorizado | Permiso | Mantiene |
| pending | cancelled | Owner/Admin/Staff; Barbero propia si autorizado | Motivo; ventana cancelación o excepción admin auditada | Libera |
| confirmed | checked_in | Owner/Admin/Staff/Barbero propia | Permiso | Mantiene |
| confirmed | cancelled | Owner/Admin/Staff; Barbero propia si autorizado | Motivo; ventana cancelación o excepción admin auditada | Libera |
| confirmed | no_show | Owner/Admin/Staff con `appointments.mark_no_show`; Barbero propia si autorizado explícitamente | Tras tolerancia; motivo recomendado | Libera |
| checked_in | in_service | Owner/Admin/Staff/Barbero propia | Permiso | Mantiene |
| checked_in | cancelled | Owner/Admin | Motivo; excepción administrativa explícita/auditada | Libera |
| checked_in | no_show | Owner/Admin con permiso específico | Caso excepcional, tras tolerancia y motivo | Libera |
| in_service | completed | Owner/Admin/Staff/Barbero propia | Permiso | Libera al finalizar |
| in_service | cancelled | Owner/Admin | Solo excepción administrativa explícita, motivo y auditoría | Libera |

### Prohibidas
- Desde `completed`, `cancelled`, `no_show` a cualquier otro estado (salvo funcionalidad futura explícita no-MVP).
- Saltos no definidos.
- Asignación directa desde frontend.
- `no_show` antes de tolerancia.
- `no_show` desde `in_service` o `completed`.
- Cancelación sin motivo.

### Historial obligatorio
Cada transición registra: `tenant_id`, `appointment_id`, `from_status`, `to_status`, `changed_by_user_id`, `changed_by_type`, `reason`, `metadata` controlada, `created_at`.

## 10. Reglas por escenario
(Resumen operativo; detalle en matriz anterior y docs 04/07/08)
- **Reserva cliente/staff/admin**: validar TZ efectiva, horario, anticipación mínima, horizonte, disponibilidad, solape, permisos, origen/actor.
- **Reprogramación/cambio barbero/servicios/sucursal**: revalidar todo; usar servicio central; no solape.
- **Cancelación**: aplicar ventana y excepción auditada; liberar ocupación; conservar historial.
- **No-show**: tras tolerancia, con permiso, nunca desde in_service/completed.
- **Ausencia barbero**: crea time off; no auto-cancela citas; detecta afectadas.
- **Walk-in**: origen `walk_in`, núcleo común, sin cita artificial pasada; cola futura.

## 11. Criterios de aceptación de negocio
- TZ efectiva, DST y horas inexistentes/ambiguas manejadas.
- ISO 8601 días 1-7; horarios TIME local 24h.
- Slots 15 min default; duración real no múltiplo de 15.
- Multi-servicio mismo barbero; buffers primero/último; snapshots inmutables.
- Sin solapes incompatibles por barbero, incluso concurrencia.
- Anticipación 2h, horizonte 60 días, cancelación 2h, no-show 15 min por defecto.
- Excepciones administrativas explícitas y auditadas.
- Origen/actor/historial registrados.
- RBAC por permisos, no por nombre de rol.