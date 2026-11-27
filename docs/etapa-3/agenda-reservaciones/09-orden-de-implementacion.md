# 09 â€” Orden de implementaciÃ³n

## 1. Premisas
- D-AR-01..D-AR-16 aprobadas documentalmente (23/11/2026).
- **No iniciar implementaciÃ³n sin autorizaciÃ³n expresa del propietario del producto**.
- No modificar cÃ³digo/BD/configuraciones protegidas en esta etapa.
- Cada fase futura requiere pruebas, evidencia y rollback documental.

## 2. Secuencia incremental

### Fase 3.0 â€” PreparaciÃ³n tÃ©cnica (completada documentalmente; implementaciÃ³n pendiente de autorizaciÃ³n)
- Estado: **completada en documentaciÃ³n** el 2026-11-23. Ver [12-preparacion-tecnica-implementacion.md](12-preparacion-tecnica-implementacion.md).
- Cerrar detalles tÃ©cnicos menores: polÃ­tica exacta cruce medianoche en MVP, UX horas ambiguas DST, orden locks mÃºltiples futuro, formato excepciÃ³n administrativa.
- DiseÃ±ar migraciones tenant-safe: 	enants.timezone, ranches.timezone, services.buffer_*, nuevas tablas, unique(tenant_id,id) soporte FKs compuestas.
- Definir estrategia creaciÃ³n lock rows (arber_booking_locks) y reintentos deadlock (mÃ¡x 3).
- Revisar impacto en PermissionCatalog, TenantProvisioner, roles, policies.
- Entregables: doc 12, checklist de migraciÃ³n segura, dependencias y criterios 3.1â€“3.8.
### Fase 3.1 â€” Base de datos y catÃ¡logo
- Migraciones/Ã­ndices/constraints/FKs.
- Extender catÃ¡logo permisos y rol Barbero; sync idempotente.
- Modelos/factories/seeders.
- Pruebas en entorno autorizado.

### Fase 3.2 â€” ConfiguraciÃ³n booking y dominio disponibilidad
- Estado: **hardening aplicado y validaciÃ³n focalizada ejecutada; no cerrada**. RemediaciÃ³n en curso por bloques (plan 17).
- Implementado base: `TenantTimezoneResolver`, `BookingSettingsResolver`, `BookingSettingsService`, `BarberScheduleService`, `BarberTimeOffService`, `ServiceDurationCalculator`, `AppointmentAvailabilityService`, controllers/requests/policies/rutas/UI.
- Hardening: `appointments.view_own` acotado al barbero vinculado (`Barber.user_id` + `TenantContext`), denegaciÃ³n segura sin vÃ­nculo, aislamiento tenant-safe/branch-safe reforzado, `BookingSettingsResolver` scoped + invalidaciÃ³n tras mutaciÃ³n, auditorÃ­a en mutaciones administrativas.
- Bloque A (seguridad/RBAC): implementado con observaciones [18](18-remediacion-bloque-a-seguridad-rbac.md).
- Bloque B (TZ/DST): implementado con observaciones [22](22-remediacion-bloque-b-tz-dst.md). Pruebas: AgendaStage32 45/147 PASS, regresión focalizada 29/102 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`.
- Bloque C (servicios/duración real/multi-servicio/buffers): implementado con observaciones [23](23-remediacion-bloque-c-servicios-buffers.md). Pruebas: AgendaStage32BlockC 9/49 PASS, AgendaStage32 54/197 PASS, regresión focalizada 38/152 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`.
- Bloque D (horarios/ausencias/disponibilidad): implementado con observaciones [24 original ilegible](24-remediacion-bloque-d-horarios-ausencias-disponibilidad.md) / [24 reconstrucción documental](24-remediacion-bloque-d-horarios-ausencias-disponibilidad-reconstruccion-documental.md). Pruebas: AgendaStage32BlockD 10/39 PASS, AgendaStage32 64/236 PASS, regresión focalizada 42/167 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`.
- Bloque E (anticipación mínima/horizonte máximo): implementado con observaciones [25 original ilegible](25-remediacion-bloque-e-anticipacion-horizonte.md) / [25 reconstrucción documental](25-remediacion-bloque-e-anticipacion-horizonte-reconstruccion-documental.md). Pruebas: AgendaStage32BlockE 9/24 PASS, AgendaStage32 73/260 PASS, regresión focalizada 43/170 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`.
- Bloque F (caché/configuración, R11): implementado con observaciones [26 original ilegible](26-remediacion-bloque-f-cache-configuracion.md) / [26 reconstrucción documental](26-remediacion-bloque-f-cache-configuracion-reconstruccion-documental.md). Pruebas: AgendaStage32BlockF 9/27 PASS, AgendaStage32 82/287 PASS, regresión focalizada 48/188 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`.
- Pendiente: Bloques G-I según [17](17-plan-remediacion-etapa-3.2.md); no cerrar 3.2.
### Fase 3.3 â€” Booking transaccional
- `AppointmentBookingService` central con lock por barbero, upsert lock row, solape, snapshots, historial, auditorÃ­a.
- Reintentos deadlock mÃ¡x 3.
- Pruebas de concurrencia obligatorias.

### Fase 3.4 â€” Estados operativos y excepciones
- `AppointmentStatusService`: matriz D-AR-08, cancel window D-AR-14, no-show tolerance D-AR-15, excepciones auditadas.
- Permisos `appointments.mark_no_show`, cancel/status.
- Pruebas RBAC/transiciones.

### Fase 3.5 â€” UI Agenda MVP
- DÃ­a/semana, filtros, modal crear/editar multi-servicio, slot picker, detalle/historial.
- Vista propia barbero.
- Typecheck/build/pruebas manuales autorizadas.

### Fase 3.6 â€” Horarios, ausencias y booking settings UI
- ScheduleEditor ISO 1-7, TimeOff, BookingSettingsForm.
- Permisos D-AR-16 en UI y backend.

### Fase 3.7 â€” Endurecimiento
- Rendimiento, observabilidad, cache invalidation, pruebas carga/concurrencia.
- Evidencia de ausencia de bypass.

### Fase 3.8 â€” Walk-in/cola futura
- `queue_tickets` y flujo operativo sobre nÃºcleo comÃºn.
- Sin citas artificiales pasadas.

## 3. Dependencias
- 3.1 antes de 3.2.
- 3.2 antes de 3.3.
- 3.3 antes de 3.4/3.5.
- 3.4 antes de liberar operaciones sensibles.

## 4. Rollback
- Migraciones con `down()` probadas en entorno no productivo autorizado.
- Cambios permisos idempotentes; no eliminar permisos en uso sin anÃ¡lisis.
- Feature flag por tenant.
- Preservar datos/auditorÃ­a.

## 5. Criterio de entrada a implementaciÃ³n
- AutorizaciÃ³n expresa del propietario.
- Detalles tÃ©cnicos menores cerrados.
- Plan migraciÃ³n tenant-safe revisado.
- Plan pruebas concurrencia aprobado.
- Entorno/BD autorizados.

## 6. Estado real de remediación 3.2 (2026-11-23)
- Bloques A-H: reportados como completados con observaciones (docs 18,22-28). **Discrepancia documental R13**: docs 24-26 originales ilegibles (3 bytes) y doc 19 ausente; Bloque J generó reconstrucciones trazables [19](19-auditoria-incidente-base-qa-bloque-a-reconstruccion-documental.md), [24](24-remediacion-bloque-d-horarios-ausencias-disponibilidad-reconstruccion-documental.md), [25](25-remediacion-bloque-e-anticipacion-horizonte-reconstruccion-documental.md), [26](26-remediacion-bloque-f-cache-configuracion-reconstruccion-documental.md) y [30](30-informe-recuperacion-evidencias.md). Ver [29](29-reconciliacion-final-r13-etapa-3.2.md).
- **Bloque I (R13, reconciliación documental)**: completado con observaciones. Veredicto técnico Etapa 3.2: **B — IMPLEMENTADA Y VALIDADA CON OBSERVACIONES**; no equivale a aceptación formal ni autoriza Etapa 3.3.
- **Bloque K (preparación de aceptación formal)**: completado documentalmente con [31](31-preparacion-aceptacion-formal-etapa-3.2.md). Define criterios, matriz de requisitos, pendientes, frontera 3.2/3.3, plan de pruebas consolidado no ejecutado, protocolo 21 y propuestas de decisión. No declara aceptación formal, no autoriza Etapa 3.3, no ejecuta pruebas/DB y no modifica código.
- Pendientes: disponer de originales o declarar excepción documental para docs 19,24-26; consolidar evidencia final autorizada bajo protocolo 21; decisiones sobre optimización R12, auditoría 403/422, contrato DST HTTP; aceptación formal del propietario. D-08/D-15/D-20 permanecen **NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN**.
- **D-AR-17 / F-11 (2026-11-24)**: aprobada y ejecutada; alcance de ausencias por sucursal/global definido en [34](34-decision-alcance-ausencias-por-sucursal.md) y resuelto con evidencia en [35](35-remediacion-f11-ausencias-por-sucursal.md). No declara aceptación formal ni autoriza Etapa 3.3.