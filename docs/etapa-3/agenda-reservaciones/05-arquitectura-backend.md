# 05 — Arquitectura backend

## 1. Principios
- Patrón actual: rutas tenant-scoped, FormRequest, Policy, Controller delgado, `AuditLogger`, Inertia/JSON parcial.
- Toda mutación de ocupación pasa por servicio central. Ningún controlador escribe citas directamente.
- Backend es autoridad para TZ, anticipación, horizonte, cancelación, no-show, transiciones y permisos.

## 2. Rutas propuestas (`/app/{tenantSlug}`)
| Método | Ruta | Nombre | Permiso | Nota |
|---|---|---|---|---|
| GET | `/agenda` | `app.agenda.index` | `appointments.view`/`appointments.view_own` | Calendario. |
| GET | `/agenda/events` | `app.agenda.events` | idem | Feed por rango. |
| POST | `/appointments` | `app.appointments.store` | `appointments.create` | Crear. |
| GET | `/appointments/{appointment}` | `app.appointments.show` | view/view_own | Detalle. |
| PUT/PATCH | `/appointments/{appointment}` | `app.appointments.update` | `appointments.update` | Editar/reprogramar. |
| POST | `/appointments/{appointment}/status` | `app.appointments.status` | `appointments.manage_status`/específico | Transición controlada. |
| POST | `/appointments/{appointment}/cancel` | `app.appointments.cancel` | `appointments.cancel` | Cancelar con motivo/reglas. |
| POST | `/appointments/{appointment}/no-show` | `app.appointments.no_show` | `appointments.mark_no_show` | Marcar no-show. |
| GET | `/availability` | `app.availability.index` | view/create | Slots disponibles. |
| GET/PUT | `/booking-settings` | `app.booking-settings.*` | `booking_settings.view/manage` | Configuración. |
| CRUD | `/barber-schedules` | `app.barber-schedules.*` | `barber_schedules.*` | Horarios. |
| CRUD | `/barber-time-offs` | `app.barber-time-offs.*` | `barber_time_offs.*` | Ausencias. |

Nombres de permisos son propuesta de diseño; contrastar con `PermissionCatalog` real antes de implementar. No modificar catálogo en esta etapa.

## 3. Controladores propuestos
`AgendaController`, `AppointmentController`, `AppointmentStatusController`, `AvailabilityController`, `BookingSettingsController`, `BarberScheduleController`, `BarberTimeOffController`. Todos delgados.

## 4. FormRequests
- `StoreAppointmentRequest`: servicios[], barbero, sucursal, cliente nullable, inicio local, notas, source permitido.
- `UpdateAppointmentRequest`: cambios con revalidación completa.
- `CancelAppointmentRequest`: motivo obligatorio, excepción administrativa opcional explícita.
- `MarkNoShowRequest`: motivo opcional/recomendado, valida tolerancia.
- `UpdateAppointmentStatusRequest`: `to_status`, motivo según transición.
- `AvailabilityRequest`: branch, barber, service_ids, date/range.
- `UpdateBookingSettingsRequest`: campos D-AR-12..16/02/11.
- Schedules/time offs requests con validación ISO day y TIME local.

Reglas comunes: `authorize()` por Policy; resolver public_ids tenant-scoped; rechazar tenant_id; validar TZ IANA; validar source/actor.

## 5. Servicios de dominio
| Servicio | Responsabilidad |
|---|---|
| `AppointmentBookingService` | Crear/reprogramar/cambios ocupación; transacción; lock; solape; snapshots; historial; auditoría. |
| `AvailabilityService` | Slots, TZ efectiva, DST, anticipación, horizonte, buffers, cruce medianoche. |
| `AppointmentStatusService` | Matriz D-AR-08, cancel window, no-show tolerance, excepciones auditadas. |
| `BookingSettingsResolver` | Config efectiva tenant/sucursal con defaults D-AR-12..16. |
| `ScheduleService` | Horarios ISO 8601, validación rangos/descansos/excepciones. |
| `TimeOffService` | Ausencias y detección citas afectadas. |
| `AppointmentCalendarQuery` | Feeds por rango optimizados. |

## 6. Reglas de validación backend obligatorias
- **Anticipación mínima**: rechazar creación/reprogramación fuera de ventana salvo excepción administrativa explícita autorizada y auditada (D-AR-12).
- **Horizonte máximo**: rechazar nuevas/reprogramaciones fuera de horizonte; citas existentes fuera por cambio de config no se invalidan automáticamente (D-AR-13).
- **Cancelación**: si fuera de ventana, solo Owner/Admin con permiso y excepción explícita; motivo y auditoría (D-AR-14).
- **No-show**: solo tras tolerancia; nunca desde `in_service`/`completed`; permiso `appointments.mark_no_show` (D-AR-15).
- **Buffers multi-servicio**: primer/último, sin suma interna (D-AR-10).
- **Horarios**: ISO 1-7, TIME local 24h, TZ efectiva, cruce medianoche solo si habilitado (D-AR-11).

## 7. Auditoría
Acciones: `appointment.created/updated/rescheduled/cancelled/status_changed/no_show`, `booking_settings.updated`, `barber_schedule.*`, `barber_time_off.*`, `appointment.exception_granted` (si se modela). Contexto: public_ids, source, actor, from/to, reason, start/end UTC, flags de excepción. Sin secretos/PII innecesaria.

## 8. Errores de negocio (español)
- Conflicto de disponibilidad.
- Fuera de anticipación mínima.
- Fuera de horizonte máximo.
- Cancelación fuera de ventana.
- No-show antes de tolerancia.
- Transición no permitida.
- Hora local inexistente/ambigua.
- Recurso fuera de tenant / sin permiso.

## 9. Caché
- Config efectiva: cache corta por tenant/branch con invalidación al actualizar settings.
- Feed agenda: cache corta por tenant/branch/range/filtros; invalidar en mutaciones.
- Availability: no cache largo.
- Claves siempre incluyen `tenant_id`.