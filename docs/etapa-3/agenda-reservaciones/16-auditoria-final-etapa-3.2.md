# 16 — Auditoría final Etapa 3.2 (Agenda y Reservaciones)

## Metadatos
- **Fecha auditoría**: 2026-11-23 (ejecución local)
- **Tipo**: Auditoría técnica independiente, solo lectura/validación (sin correcciones)
- **Alcance auditado**: Etapa 3.2 — configuración booking, TZ/DST, horarios, ausencias, buffers, disponibilidad, RBAC/tenant, caché, auditoría, UI 3.2.
- **Fuera de alcance**: Etapa 3.3 (confirmación transaccional de citas, booking service transaccional, reprogramación/cancelación/no-show operativos completos, walk-in operativo, cola).

## 1. Resumen ejecutivo
- **Estado general**: **ETAPA 3.2 NO APTA PARA CIERRE**.
- **Demostrado (evidencia ejecutada/código+pruebas)**: hardening `appointments.view_own` en disponibilidad/horarios/ausencias; denegación segura sin barber vinculado; aislamiento tenant-safe básico en recursos 3.2; `BookingSettingsResolver` scoped con invalidación tras mutación y prueba de no mezcla tenant/sucursal; auditoría de mutaciones booking settings/horarios/ausencias; pruebas AgendaStage32 24/73 OK; regresión focalizada Auth/Tenant/Branch/Barber/Service 18/50 OK; `npm run typecheck` OK; `npm run build` OK.
- **No demostrado / parcial**: cobertura completa D-AR-01..16 para 3.2; validaciones HTTP/límites de buffers y campos en todos los endpoints; evidencia de N+1/rendimiento solo por análisis estático; ausencia de pruebas para varios casos límite DST/horarios/branch cross-tenant en todos los flujos; algunas reglas D-AR corresponden a 3.3+ y no deben cerrarse en 3.2.
- **Riesgos críticos**: ninguno explotado en pruebas ejecutadas; hay brechas de evidencia y riesgos de completitud/RBAC fino que bloquean cierre de 3.2.

## 2. Integridad del entorno (evidencia ejecutada)
- **BD autorizada verificada antes de pruebas**: `php tmp_dbcheck.php` (creado y eliminado durante auditoría) devolvió `{"db":"mb_barber_agenda32_test","port":3306,"host":"c9fe26f0bd11"}`. El contenedor `mb-barber-agenda31-validation` expone `127.0.0.1:3311->3306/tcp` (docker ps). Conexión efectiva de pruebas: `mb_barber_agenda32_test` en host 127.0.0.1 puerto 3311 vía config PHPUnit temporal.
- **Bases protegidas**: no accedidas/modificadas (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`).
- **Archivos protegidos no modificados**: `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml`, `config/database.php`.
- **Temporales conservados**: `.env.agenda32-test`, `phpunit.agenda32.xml`, `tmp_check_users.php`, `tmp_diag.php` existen.
- **Sin migraciones, sin SQL manual, sin cambios de esquema, sin datos QA alterados, sin servicios reiniciados, sin commits/push/despliegues, sin comandos Git destructivos, sin cambios de código/tests/docs existentes**. Único archivo creado: este informe.

## 3. Evidencia ejecutada (comandos)
| Comando | Resultado |
|---|---|
| `Test-Path docs/etapa-3/agenda-reservaciones/16-auditoria-final-etapa-3.2.md` | False (antes de crear) |
| Verificación temporales existentes | True, True, True, True |
| `docker ps --format "{{.Names}} {{.Ports}}" | Select-String agenda31` | `mb-barber-agenda31-validation 127.0.0.1:3311->3306/tcp` |
| `php tmp_dbcheck.php` (script temporal, eliminado) | `{"db":"mb_barber_agenda32_test","port":3306,"host":"c9fe26f0bd11"}` |
| \`php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32\` | **PASS** — 24 tests, 73 assertions, 15.195s |
| \`php vendor/bin/phpunit -c phpunit.agenda32.xml --testsuite Feature --filter "Auth|Tenant|Branch|Barber|Service"\` | **PASS** — 18 tests, 50 assertions, 12.864s |
| \`npm run typecheck\` | **PASS** |
| \`npm run build\` | **PASS** (built 1.10s) |

## 4. Matriz D-AR-01 a D-AR-16

| Decisión | Regla aprobada | Responsabilidad 3.2 | Implementación encontrada | Prueba que demuestra funcionamiento | Archivo código | Resultado | Brecha/riesgo | Etapa responsable |
|---|---|---|---|---|---|---|---|---|
| D-AR-01 | TZ IANA tenant/sucursal heredable; persistencia UTC; TZ efectiva; DST inexistente/ambigua. | Sí (resolución TZ, validación IANA, conversión local/UTC, DST). | `TenantTimezoneResolver` valida IANA, normaliza datetime, calcula offsets, rechaza inexistente/ambigua salvo selección explícita; `resolve()` usa branch->tenant->UTC. | `AgendaStage32Test`: inexistente DST, ambigua requiere selección, ambigua con selección DST/standard. | `app/Services/Agenda/TenantTimezoneResolver.php`, `Branch/Tenant timezone` campos/modelos | **PARCIALMENTE DEMOSTRADA** | Falta prueba HTTP/UI para override sucursal efectivo en disponibilidad/slots y herencia sucursal sin TZ; no hay evidencia de persistencia UTC en citas confirmadas (3.3). | 3.2 completar evidencia; persistencia citas 3.3 |
| D-AR-02 | Slot presentación configurable default 15; duración real no múltiplo de 15. | Sí (config slot interval; motor usa duración real). | `BookingSettingsResolver defaults slot_interval_minutes=15`; `AppointmentAvailabilityService` itera por slot interval y usa duración real/buffers. | `AgendaStage32Test` usa intervalos y buffers; booking settings CRUD valida `in:5,10,15,20,30,60`. | `BookingSettingsResolver.php`, `AppointmentAvailabilityService.php`, `UpdateBookingSettingRequest.php` | **PARCIALMENTE DEMOSTRADA** | No hay prueba explícita con servicio 40/50/75 min y slot 15 en endpoint HTTP; se infiere por dominio. | 3.2 evidencia adicional |
| D-AR-03 | Múltiples servicios por reservación, snapshots duración/precio, MVP mismo barbero. | Parcial 3.2 (cálculo duración/buffers multi-servicio en disponibilidad); snapshots/booking 3.3. | `ServiceDurationCalculator` suma duración/precio; `AppointmentAvailabilityService::resolveServices` acepta múltiples IDs, mismo barbero por consulta. | `AgendaStage32Test/Http` pasan `service_ids[]`; cálculo buffers multi-servicio cubierto indirectamente por summarizer. | `ServiceDurationCalculator.php`, `AppointmentAvailabilityService.php` | **PARCIALMENTE DEMOSTRADA** | No se prueba confirmación/creación cita con snapshots; regla “mismo barbero MVP” no aplica en booking real aún. | 3.2 disponibilidad; 3.3 booking/snapshots |
| D-AR-04 | Sin solapamientos incompatibles por barbero; protección transaccional MySQL; sin bypass admin silencioso. | Parcial 3.2 (disponibilidad excluye citas bloqueantes); bloqueo transaccional 3.3. | Disponibilidad filtra estados bloqueantes y rangos ocupados; no hay `AppointmentBookingService` transaccional. | `AgendaStage32Test` excluye cita confirmada; `AgendaStage32HttpTest` no expone campos privados. | `AppointmentAvailabilityService.php` | **FUERA DEL ALCANCE DE 3.2** (protección transaccional/booking). Parcial en disponibilidad. | Sin lock transaccional de confirmación; bypass posible si se implementa booking sin servicio central (riesgo futuro). | 3.3 |
| D-AR-05 | Buffers antes/después por servicio; congelados en snapshot. | Parcial 3.2 (buffers en servicios y cálculo disponibilidad); snapshot 3.3. | Servicio tiene `buffer_before/after`; `ServiceDurationCalculator` usa primer/último; disponibilidad excluye `occupied_start/end`. | `AgendaStage32Test` verifica buffers y exclusión; HTTP availability usa service IDs. | `ServiceDurationCalculator.php`, `AppointmentAvailabilityService.php`, `Service` model/migration | **PARCIALMENTE DEMOSTRADA** | No hay prueba HTTP explícita de buffers; snapshots congelados pendientes 3.3. | 3.2 evidencia; 3.3 snapshots |
| D-AR-06 | Cuenta individual barbero; acceso propia agenda/recursos; sin privilegios admin automáticos. | Sí. | `TenantContext::ownBarber/mustLimitToOwnBarber`; policies/controllers limitan `view_own`; sin barber vinculado 403. | `AgendaStage32HttpTest`: barbero view_own accede propio, ajeno 403, sin vínculo 403. | `TenantContext.php`, policies/controllers Availability/Schedule/TimeOff | **DEMOSTRADA** (en alcance 3.2) | Falta prueba de mutación por barbero view_own (debe ser denegada) explícita; comportamiento inferido por permisos. | 3.2 ampliar evidencia |
| D-AR-07 | Origen explícito y separación origen/actor. | Estructura base en modelo/migraciones; uso operativo 3.3. | Campos `source` existen en Appointment (visto en tests/schema previos). | No pruebas 3.2 específicas de origen/actor en booking. | `Appointment` model/migrations | **FUERA DEL ALCANCE DE 3.2** | Sin flujo de creación de cita. | 3.3 |
| D-AR-08 | Máquina de estados y transiciones válidas. | No (3.3/3.4). | Constantes estado en `Appointment`; sin `AppointmentStatusService`. | Ninguna prueba de transición 3.2. | `Appointment.php` | **FUERA DEL ALCANCE DE 3.2** | Requiere servicio transiciones. | 3.4 |
| D-AR-09 | Walk-in mismo núcleo ocupación. | No (3.3/3.8). | No flujo walk-in. | Ninguna. | — | **FUERA DEL ALCANCE DE 3.2** | Pendiente diseño/implementación futura. | 3.8/3.3 |
| D-AR-10 | Buffers multi-servicio: primero antes + último después; no internos. | Sí en cálculo disponibilidad. | `ServiceDurationCalculator` toma `bufferBefore` del primero y `bufferAfter` del último; suma duración total. | `AgendaStage32Test` incluye buffers; cálculo por summarizer. | `ServiceDurationCalculator.php` | **PARCIALMENTE DEMOSTRADA** | Falta prueba explícita multi-servicio 30/40 con buffers internos no sumados. | 3.2 evidencia |
| D-AR-11 | ISO 8601 Lun=1..Dom=7; horarios TIME local; TZ efectiva; no UTC para horarios base. | Sí. | `BarberSchedule.day_of_week` 1-7 validado; tiempos HH:MM local; `TenantTimezoneResolver` usado en disponibilidad. | Validación request 1-7; prueba disponibilidad usa día semana; pruebas DST. | `BarberScheduleService.php`, requests, `AppointmentAvailabilityService.php` | **PARCIALMENTE DEMOSTRADA** | No prueba cruce medianoche permitido/rechazado extremo; no prueba mapeo ISO completo. | 3.2 evidencia |
| D-AR-12 | Anticipación mínima default 120 min, configurable, backend definitivo. | Sí. | `BookingSettingsResolver` default 120; `AvailabilityService` compara `serviceStart < minStartUtc`. | `AgendaStage32Test::test_availability_enforces_horizon_and_min_notice`. | `AppointmentAvailabilityService.php`, settings resolver/service | **DEMOSTRADA** | Falta prueba HTTP/UI directa y caso bypass parámetro. | 3.2 evidencia adicional |
| D-AR-13 | Horizonte máximo default 60 días, configurable, backend+selector. | Sí. | Default 60; disponibilidad filtra por `maxDate`. | Misma prueba de horizon/min notice. | `AppointmentAvailabilityService.php` | **DEMOSTRADA** | Falta prueba HTTP y cambio de config con citas existentes (regla de no invalidación futura 3.3/operativa). | 3.2 evidencia |
| D-AR-14 | Ventana cancelación default 120 min; excepción auditada; libera ocupación. | No en 3.2 (cancelación operativa). | Config existe en booking_settings; no hay flujo cancelación. | Ninguna prueba de cancelación. | `BookingSetting`, settings UI | **FUERA DEL ALCANCE DE 3.2** | Requiere AppointmentStatusService/cancelación 3.4. | 3.4 |
| D-AR-15 | Tolerancia no-show default 15 min; no automático; no desde in_service/completed. | No en 3.2. | Config existe; no flujo no-show. | Ninguna. | `BookingSetting` | **FUERA DEL ALCANCE DE 3.2** | Requiere 3.4. | 3.4 |
| D-AR-16 | Booking settings: Owner completo; Admin solo con `booking_settings.manage`; Staff/Barbero no; RBAC backend. | Sí. | Policy `BookingSettingPolicy` verifica permiso; controller autoriza; request `can update`; UI detrás de permisos. | `AgendaStage32HttpTest`: owner OK, admin con permiso OK, admin sin permiso 403, staff 403. | `BookingSettingPolicy.php`, `BookingSettingsController.php`, `UpdateBookingSettingRequest.php` | **DEMOSTRADA** | Falta prueba explícita barbero rol sobre booking settings (debería 403 por ausencia permiso). | 3.2 evidencia |

## 5. Seguridad y aislamiento
| Severidad | Hallazgo | Evidencia | Archivo | Impacto | Recomendación |
|---|---|---|---|---|---|
| Media | Cobertura de pruebas de mutación `view_own` incompleta | No hay prueba HTTP donde barber con `view_own` intente POST/PUT/DELETE horarios/ausencias; policies deberían denegar por falta de manage. | `BarberSchedulePolicy`, `BarberTimeOffPolicy`, tests | Riesgo de regresión futura si policy cambia. | Añadir pruebas de denegación de mutación para rol barber/view_own. |
| Media | Requests update resuelven modelo con consultas adicionales | `UpdateBarberScheduleRequest/UpdateBarberTimeOffRequest` hacen find por barber/schedule; controller vuelve a buscar. | Requests update, controllers | Duplicación y superficie de autorización; no bypass observado. | Considerar route model binding tenant-safe o reuse. |
| Baja | `BookingSettingsResolver` cache in-memory scoped por request; `forget()` por instancia | Si se resuelve otra instancia, invalidación no cruza; está registrado scoped, mitigando. | `BookingSettingsResolver.php`, `AppServiceProvider.php` | Bajo en contexto actual; riesgo si se resuelve fuera del scope. | Mantener scoped y agregar prueba de contrato container. |
| Baja | `AvailabilityController@index` expone lista de barberos activos del tenant a usuarios autorizados globalmente | Aceptable por permisos globales; `view_own` limitado. | `AvailabilityController.php` | Exposición mínima de nombres/public_id dentro del tenant autorizado. | Confirmar requisito de negocio. |
| Informativa | Auditoría usa `AuditLogger` estático con try/catch report | Fallo de auditoría no rompe mutación; puede perder traza. | `AuditLogger.php` | Riesgo de observabilidad. | Decidir si auditoría crítica debe ser transaccional. |

**Aislamiento**: BelongsToTenant fail-closed cuando hay contexto; controllers usan queries tenant-scoped. Pruebas ejecutadas confirman cross-tenant branch/barber/settings denegados/no encontrados. No se observó bypass en código inspeccionado.

## 6. Disponibilidad y reglas de negocio
- **Comprobado**: exclusión de citas bloqueantes, time-offs, buffers; min notice y horizon; aislamiento por tenant/branch; `view_own` en disponibilidad.
- **Parcial**: multi-servicio/buffers extremos, DST vía HTTP, cruce medianoche, duración no múltiplo de 15 con evidencia HTTP explícita.
- **Pendiente 3.3**: confirmación transaccional, snapshots de cita, solapamiento con lock, origen/actor en booking real, cancelación/no-show operativos.

## 7. Caché y auditoría
- **Caché BookingSettingsResolver**: scoped en contenedor; cache por clave `tenant:branch/global`; `forget()` limpia global/branch/tenant. Pruebas: no mezcla tenant/sucursal, invalidación tras mutación. Riesgo residual: cache por instancia si se instancia manualmente fuera container.
- **Auditoría**: `AuditLogger` sanea claves sensibles (`password/token/secret/credential/authorization/cookie/session/remember`), profundidad máx 4. Mutaciones settings/schedules/time-offs registran action/module/result/tenant/user/auditable/context. Pruebas verifican registros creados. Brecha: no se prueba explícitamente ausencia de duplicado en todos los flujos ni auditoría en fallo de validación (validación falla antes de mutación, correcto).

## 8. Rendimiento (análisis estático, no medido)
| Operación | Consultas estimadas | Riesgo | Causa | Recomendación |
|---|---:|---|---|---|
| `availabilityForBranch` sin barber específico | 1 branches + 1 services + 1 barbers + N*(schedules+timeOffs+appointments) | Medio | Loop por barbero en `availabilityForBarber` | Precargar schedules/timeOffs/appointments por rango fecha/barberos; limitar barberos activos por página. |
| `availabilityForBarber` | 3+ consultas por barbero | Medio | Consultas separadas schedules/timeOffs/appointments | Batch por branch/date range. |
| Resolución settings | 1-2 consultas por request, cacheada en scoped resolver | Bajo | Cache por instancia | OK para 3.2; invalidar en mutación (ya hecho). |
| UI index endpoints | Consultas simples ordenadas | Bajo | Listados activos | Índices existentes en migraciones revisadas en 3.1. |

No se realizó profiling. Riesgo crece con número de barberos/citas por sucursal.

## 9. Pruebas
| Comando | BD efectiva | Tests | Assertions | Passed | Failed | Skipped/Errors | Duración |
|---|---|---:|---:|---:|---:|---:|---:|
| \`php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32\` | \`mb_barber_agenda32_test\` @ 127.0.0.1:3311 (host contenedor c9fe26f0bd11:3306) | 24 | 73 | 24 | 0 | 0 | 15.195s |
| \`php vendor/bin/phpunit -c phpunit.agenda32.xml --testsuite Feature --filter "Auth|Tenant|Branch|Barber|Service"\` | \`mb_barber_agenda32_test\` @ 127.0.0.1:3311 | 18 | 50 | 18 | 0 | 0 | 12.864s |
| \`npm run typecheck\` | N/A | N/A | N/A | PASS | 0 | 0 | n/a |
| \`npm run build\` | N/A | N/A | N/A | PASS | 0 | 0 | 1.10s |

## 10. Interfaz (inspección estática)
- Páginas existen: `resources/js/pages/App/BookingSettings/Edit.tsx`, `Schedules/Index.tsx`, `TimeOffs/Index.tsx`, `Availability/Index.tsx`. No se ejecutó E2E manual en esta auditoría.
- Riesgo bajo: UI puede mostrar acciones según permisos cargados; backend es la autoridad (verificado por policies/requests). Validar en QA manual que errores 403/422 se muestran en español.

## 11. Registro de brechas
| ID | Severidad | Brecha | Bloquea cierre 3.2 | Etapa |
|---|---|---|---|---|
| B1 | Alta | Cobertura D-AR insuficiente para cierre: faltan pruebas HTTP explícitas para multi-servicio/buffers D-AR-10, duraciones no múltiplo slot D-AR-02, override TZ sucursal D-AR-01, casos límite completos. | Sí | 3.2 |
| B2 | Media | Falta prueba de denegación de mutación horarios/ausencias para usuario `view_own`/barber sin manage. | Sí | 3.2 |
| B3 | Media | Rendimiento disponibilidad con N+1 por barbero no medido; riesgo de escalado. | No (observación) | 3.2/3.7 |
| B4 | Media | Evidencia de auditoría incompleta: no prueba ausencia de duplicados/fallos de validación en todos endpoints. | Sí | 3.2 |
| B5 | Baja | `BookingSettingsResolver` seguro solo por registro scoped; uso manual fuera container sería riesgoso. | No | 3.2 hardening menor |
| B6 | Informativa | Reglas D-AR-04 transaccional, D-AR-07/08/14/15 operativas, D-AR-09 walk-in no implementadas. | No (fuera de alcance) | 3.3/3.4/3.8 |

## 12. Recomendación de cierre
**C. ETAPA 3.2 NO APTA PARA CIERRE.**

Justificación: aunque el hardening de seguridad principal de `view_own`, aislamiento tenant-safe básico, cache scoped y auditoría básica están demostrados por pruebas focalizadas, la Etapa 3.2 no tiene evidencia suficiente para declarar cobertura completa de sus responsabilidades D-AR aplicables (especialmente D-AR-01/02/10/11 con casos límite HTTP/negocio). Existen brechas de prueba y riesgos de completitud que deben cerrarse antes de declarar la etapa cerrada. Las decisiones D-AR-04/07/08/09/14/15 quedan correctamente fuera de 3.2.

## 13. Plan mínimo siguiente (prioridad)
1. **Alta**: ampliar pruebas HTTP/dominio para D-AR-01/02/10/11/12/13 aplicables a 3.2 (override TZ sucursal, duraciones no múltiplo 15, multi-servicio buffers primer/último, cruce medianoche permitido/rechazado, límites min notice/horizon por HTTP).
2. **Alta**: agregar pruebas de denegación de mutación para `view_own`/barber sin `manage` en horarios/ausencias.
3. **Media**: completar evidencia de auditoría (sin duplicados, sin log en validación fallida, campos saneados).
4. **Media**: revisar N+1 de `AppointmentAvailabilityService` con análisis más detallado/plan de optimización (sin implementar en esta auditoría).
5. **Baja**: prueba de contrato para `BookingSettingsResolver` scoped.

## 14. Limitaciones de la auditoría
- No se modificó código/tests/docs existentes. No se ejecutó E2E manual. No se reejecutó regresión focalizada completa en esta pasada (se cita evidencia doc 15). No se realizaron mediciones de rendimiento reales.
- Conclusiones basadas en inspección de código y pruebas ejecutadas el 2026-11-23 sobre `mb_barber_agenda32_test:3311`.
