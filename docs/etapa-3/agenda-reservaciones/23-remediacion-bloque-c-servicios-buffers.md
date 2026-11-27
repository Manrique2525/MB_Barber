# Bloque C - Servicios, duración real, múltiples servicios y buffers

Fecha: 2026-11-23
Alcance: R5/R6, D-AR-02/D-AR-03/D-AR-05/D-AR-10 (`17-plan-remediacion-etapa-3.2.md`). Sin avance a Etapa 3.3.

## Resumen ejecutivo

- Veredicto: **B - Implementado con observaciones**.
- Se agregó cobertura reproducible para duración real no múltiplo de 15, buffers solo primero/último en multi-servicio, deduplicación de `service_ids` repetidos, rechazo de servicios inactivos/ajenos/vacíos, y persistencia de snapshots ante cambios posteriores del servicio.
- No se detectó brecha de código en `ServiceDurationCalculator` ni en `AppointmentAvailabilityService` para las reglas R5/R6 inspeccionadas; la remediación principal fue cerrar evidencia automatizada faltante.
- No se implementó creación/transacción de reservaciones multi-servicio (fuera del alcance actual autorizado de 3.2/3.3).

## Respaldo previo

- Archivo: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-bloque-c-20261123-150826.sql`
- SHA-256: `AF83B84F6BE1C1593C711893A01DCB338195EF1F8CDE511272CC627B1F95AFF2`
- Tamaño: `95314` bytes
- Timestamp: `2026-11-23 15:08:27 -06:00`
- Marcadores verificados: `CREATE DATABASE` y `Dump completed` presentes.
- Respaldos previos conservados: pre-Bloque B `3ED2A80C45AB083A243CE2A4CD9680739AD253A716DD5DEB7464E2B469E0964B`.

## Evidencia / alcance revisado

- Código revisado: `app/Services/Agenda/ServiceDurationCalculator.php`, `app/Services/Agenda/AppointmentAvailabilityService.php`, `app/Http/Requests/App/Availability/AvailabilityRequest.php`, `app/Http/Controllers/App/AvailabilityController.php`, modelos `Service/Appointment/AppointmentService`, migración `2026_11_21_000010_create_appointment_services_table.php`, factories y suites Agenda 3.2.
- Hallazgos R5: duración real se usa en cálculo (`total_duration_minutes`/fin de servicio), no se redondea a múltiplo de 15; `slot_interval_minutes` controla separación de inicio. `resolveServices` deduplica IDs y preserva orden solicitado.
- Hallazgos R6: `ServiceDurationCalculator` toma `buffer_before` del primer servicio y `buffer_after` del último; `occupied_minutes = buffer_before + total_duration + buffer_after`; sin buffers internos. Disponibilidad aplica `occupied_start/end` contra ventanas/solapes.
- Snapshots: `appointment_services` contiene snapshots de nombre/duración/precio/impuestos/buffers; prueba confirma que actualizar `Service` no modifica snapshot existente.

## Cambios aplicados

- `tests/Feature/Agenda/AgendaStage32BlockCServicesBuffersTest.php` (nuevo): 9 pruebas, 49 aserciones.
  - duración real 40 min con intervalo 15 min; fin real por slot; sin redondeo.
  - multi-servicio 30+20+30 con buffers 10/5, 99/99, 7/15 => before 10, after 15, occupied 105, precio 600.
  - `ServiceDurationCalculator` directo confirma primer/último buffer.
  - orden solicitado preservado en `service_summary.service_ids`.
  - rechazo servicios inactivos, ajenos al tenant, lista vacía.
  - IDs duplicados no alteran resumen ni cantidad de IDs efectivos.
  - snapshot de `appointment_services` inmutable ante cambios posteriores del servicio.

## Pruebas ejecutadas

| Comando | Resultado | Fecha/hora local |
|---|---:|---|
| `php artisan test -c phpunit.agenda32.xml --filter AgendaStage32BlockCServicesBuffersTest` | PASS 8/8, 46 assertions, 10.187s (corrida inicial; luego ampliada) | 2026-11-23 15:12 aprox. |
| `php artisan test -c phpunit.agenda32.xml --filter AgendaStage32BlockCServicesBuffersTest` | PASS 9/9, 49 assertions, 8.714s | 2026-11-23 15:13 aprox. |
| `php artisan test -c phpunit.agenda32.xml --filter AgendaStage32` | PASS 54/54, 197 assertions, 25.958s | 2026-11-23 15:14 aprox. |
| `php artisan test -c phpunit.agenda32.xml --testsuite Feature --filter "Auth|Tenant|Branch|Barber|Service"` | PASS 38/38, 152 assertions, 22.024s | 2026-11-23 15:14 aprox. |
| `npm run typecheck` | PASS | 2026-11-23 15:15 aprox. |
| `npm run build` | PASS (931ms) | 2026-11-23 15:15 aprox. |

## Verificación BD QA post-pruebas

- Conexión: `mb_barber_agenda32_test@127.0.0.1:3311` (MySQL 8.4.13, contenedor `mb-barber-agenda31-validation`).
- Estado: 27 tablas, 25 migraciones, 34 permisos.
- Conteos negocio: tenants/users/branches/barbers/services/customers/appointments/appointment_services/appointment_status_histories/booking_settings/barber_schedules/barber_time_offs = 0.

## Riesgos / observaciones

- No existe aún implementación operativa de creación de citas multi-servicio/transaccional; la evidencia cubre cálculo/disponibilidad/snapshots de modelo, no flujo completo de booking (Etapa 3.3).
- `resolveServices` deduplica IDs repetidos; esto evita inflar duración/precio por duplicado accidental, pero si en el futuro se decide permitir misma servicio intencionalmente repetido, habrá que cambiar contrato y validación.
- No se verificó UI Inertia específica de selección multi-servicio porque la disponibilidad actual se expone por endpoint JSON y no hay flujo de booking UI 3.3 implementado.
- `docs/etapa-3/agenda-reservaciones/20-investigacion-respaldos-externos-qa.md` fue reportado previamente pero no se encontró en disco al iniciar Bloque C; se recomienda regenerar/verificar antes de Bloques siguientes.
- Procesos PHP ajenos detectados antes de pruebas (`artisan serve`/servidores locales) no fueron tocados; no se observaron procesos PHPUnit concurrentes durante ejecuciones.

## Veredicto

**B - Implementado con observaciones**. R5/R6 tienen cobertura automatizada y comportamiento alineado en el alcance actual de disponibilidad/cálculo/snapshots; falta evidencia end-to-end de booking multi-servicio porque esa capacidad no está implementada en esta etapa.
