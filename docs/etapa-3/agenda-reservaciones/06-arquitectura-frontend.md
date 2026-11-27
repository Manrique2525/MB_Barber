# 06 — Arquitectura frontend

## 1. Contexto
Inertia React + TypeScript + Tailwind 4. Reutilizar `AppLayout`, patrones existentes. Textos visibles en español.

## 2. Vistas
| Vista | MVP | Contenido |
|---|---:|---|
| Día | Sí | Columnas por barbero/timeline sucursal, citas, estados, origen, walk-in. |
| Semana | Sí | Resumen ocupación/huecos por día/barbero. |
| Mensual | Opcional | Conteos/carga. |
| Agenda por barbero | Sí | Default para rol Barbero (propia). |
| Consolidada sucursal | Sí | Para permisos de vista general. |

## 3. Componentes propuestos
- `AgendaToolbar`: fecha, vista, hoy/anterior/siguiente, filtros sucursal/barbero/estado.
- `AgendaDayView`, `AgendaWeekView`, `AgendaMonthSummary` opcional.
- `AppointmentBlock`: hora local, cliente, servicios, estado, origen, indicadores.
- `AppointmentDialog`: crear/editar; multi-servicio; selector barbero; slot picker; resumen ocupación.
- `AppointmentDetailDrawer`: detalle, historial, acciones transición.
- `AvailabilitySlotPicker`: slots cada 15 min default; respeta anticipación/horizonte.
- `ServiceMultiSelect`: suma duración real; muestra buffers efectivos (primero/último).
- `BookingSettingsForm`: interval, anticipación, horizonte, cancelación, no-show, midnight crossing, asignación, reserva pública futura.
- `ScheduleEditor`: ISO día 1-7, TIME 24h local, cruce medianoche si habilitado.
- `TimeOffDialog`.
- `AppointmentStatusBadge`, `AppointmentSourceBadge`.

## 4. Flujos clave

### Crear reservación
1. Sucursal (muestra TZ efectiva).
2. Cliente.
3. Servicios múltiples (mismo barbero MVP).
4. Barbero.
5. Fecha/hora local en slots válidos (anticipación mínima y horizonte aplicados).
6. Resumen: atención, buffers efectivos, ocupación total, precio.
7. Guardar; si conflicto/refresco, mantener datos ingresados.

### Cancelar / no-show
- Cancelar: mostrar ventana vigente; si fuera de ventana, solo UI para Owner/Admin con capacidad y motivo de excepción; backend valida.
- No-show: disponible solo tras tolerancia y con permiso; nunca para in_service/completed.

## 5. Configuración booking (D-AR-16)
- Visible/editable solo para Owner, o Admin con `booking_settings.manage`.
- Staff/Barbero: sin acceso de edición; opcionalmente lectura si se otorga `booking_settings.view`.
- UI oculta controles, backend impone.

## 6. Contratos TS propuestos
- `AppointmentStatus`, `AppointmentSource`, `AppointmentServiceItem`, `AppointmentRecord`, `AvailabilitySlot`, `BookingSettings`, `BarberScheduleRecord`, `BarberTimeOffRecord`.
- Incluir campos: `total_buffer_before_minutes`, `total_buffer_after_minutes`, `occupied_start_at_utc`, `occupied_end_at_utc`, `local_timezone`.

## 7. UX y accesibilidad
- Color + texto para estados.
- Mensajes claros para DST, hora inexistente/ambigua, anticipación, horizonte, ventana cancelación, tolerancia no-show.
- Focus visible, teclado, labels, contraste.
- Sin doble submit.

## 8. Rendimiento
- Carga por rango visible.
- `only`/partial reload.
- Memoización.
- Sin polling agresivo.