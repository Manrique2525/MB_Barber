# 37 — Remediación F-13: validación HTTP de horarios DST inexistentes y ambiguos

## 1. Identificación
- **Fecha**: 24 de noviembre de 2026.
- **Hallazgo F-13**: posible falta de cobertura/comportamiento seguro HTTP ante horas locales inexistentes o ambiguas por DST.
- **Endpoint inspeccionado**: `GET /app/{tenantSlug}/availability/slots`.
- **Decisions aplicables**: D-AR-01 y D-AR-11. No se modificaron.
- **Veredicto**: **RESUELTO CON EVIDENCIA**.

## 2. Objetivo y alcance
- Verificar que disponibilidad HTTP no normalice ni seleccione implícitamente horas DST inexistentes o ambiguas.
- Corregir únicamente la brecha demostrable sin introducir parámetros HTTP nuevos ni cambiar el contrato de respuesta.
- No modificar F-01, F-11, decisiones pendientes, reservación/confirmación/cancelación/reprogramación ni Etapa 3.3.

## 3. Referencias a decisiones
- D-AR-01: TZ IANA por tenant con override por sucursal, herencia y persistencia de instantes en UTC; DST y horas inexistentes/ambiguas contempladas (`10-registro-decisiones-aprobadas.md:17`).
- D-AR-11: días ISO 1-7 y horarios locales `TIME` resueltos en TZ efectiva (`10-registro-decisiones-aprobadas.md:27`, `11-registro-decisiones-adicionales.md:16`).
- Reglas operativas: hora inexistente se rechaza; hora ambigua no se adivina y requiere selección explícita o rechazo (`02-alcance-y-reglas-de-negocio.md:54-55`, `04-disponibilidad-y-concurrencia.md:35-38`).

## 4. Estado previo y archivos inspeccionados
- Documentos: [21](21-protocolo-operativo-respaldos-y-pruebas.md), [31](31-preparacion-aceptacion-formal-etapa-3.2.md), [36](36-remediacion-f12-zona-horaria-http.md), [10](10-registro-decisiones-aprobadas.md), [11](11-registro-decisiones-adicionales.md), [22](22-remediacion-bloque-b-tz-dst.md).
- Código: `routes/web.php`, `AvailabilityController.php`, `AvailabilityRequest.php`, `TenantTimezoneResolver.php`, `AppointmentAvailabilityService.php`, `BarberTimeOffService.php`, `bootstrap/app.php`.
- Pruebas: `AgendaStage32Test.php`, `AgendaStage32BlockBTzDstTest.php`, `AgendaStage32F12TimezoneHttpTest.php`, `AgendaStage32BlockDAvailabilityTest.php`.
- Recorrido real: Request valida `date` (`Y-m-d`) y `service_ids`; el controlador pasa la sucursal y la fecha al servicio; el servicio resuelve TZ efectiva y convierte horarios locales del horario y límites del día mediante `TenantTimezoneResolver::toUtc()`; la respuesta JSON conserva `date`, `timezone`, `barbers[].slots[].start_local`, `start_at_utc`, `end_local` y `end_at_utc`.

## 5. Diagnóstico
- **Dominio**: `TenantTimezoneResolver::toUtc()` detecta hora local inválida en `:46-48`, hora inexistente en `:52-54` y hora ambigua sin selección en `:56-59`. Soporta selección explícita `allowAmbiguous + dst` en `:61-64`, pero el HTTP no expone esa opción.
- **Servicio**: `AppointmentAvailabilityService` convertía horarios de `barber_schedules` y límites de día con `toUtc()` sin capturar `InvalidArgumentException`. Cualquier hora DST inexistente/ambigua configurada para la fecha consultada propagaba la excepción hasta el handler global.
- **HTTP**: `AvailabilityRequest` no acepta `dst`, `fold`, `offset` ni datetime local; solo `date`. Antes de la corrección, una fecha de transición con horario local en gap/overlap devolvía **500** con traza en el entorno de prueba, en lugar de un rechazo de validación seguro.
- **Diferencias**: el dominio era conservador y el time-off HTTP ya mapeada errores a validación; el endpoint de disponibilidad no tenía ese mapeo.
- **Cobertura previa**: dominio cubierto en `AgendaStage32Test` y `AgendaStage32BlockBTzDstTest`; HTTP de TZ cubierto en F-12; rechazo HTTP DST cubierto solo para time-off. No existía prueba HTTP de disponibilidad con fecha de transición DST real.

## 6. Matriz de escenarios DST

| Caso | Zona | Configuración local | Resultado previo | Resultado posterior |
|---|---|---|---|---|
| Inexistente con override | Sucursal `America/New_York` | `02:30-03:30` el 2026-03-08 | 500 | 422 con error en `date`, sin datos internos |
| Ambigua con override | Sucursal `America/New_York` | `01:30-03:30` el 2026-11-01, query con `dst=true` | 500 | 422 con error en `date`; `dst` ignorado |
| Ambigua con TZ del servidor alterada | `Pacific/Kiritimati` en PHP/app | Misma hora ambigua | 500 | 422; sin elección implícita |
| Inexistente con herencia | Branch `NULL`, tenant `America/New_York` | `02:30-03:30` el 2026-03-08 | 500 | 422 |
| Ambigua con herencia | Branch `NULL`, tenant `America/New_York` | `01:30-03:30` el 2026-11-01 | 500 | 422 |
| Válida antes/después de spring forward | `America/New_York` | `01:00-01:30` y `03:30-04:00` | 500 por rango adyacente inválido corregido en la prueba | 200; `01:00=06:00Z`, `03:30=07:30Z` |
| Válida antes/después de fall back | `America/New_York` | `00:00-00:30` y `03:30-04:00` | 500 por rango adyacente inválido corregido en la prueba | 200; `00:00=04:00Z`, `03:30=08:30Z` |
| Aislamiento entre tenants | Tenant A con gap, tenant B normal | Misma fecha de transición | A 500 / B 200 | A 422 / B 200 sin filtración |

## 7. Comportamiento esperado y observado
- Esperado: el endpoint devuelve 422 con error de validación en `date`, sin normalizar ni elegir ocurrencia DST, sin exponer excepciones, trazas ni datos de otros tenants.
- Observado antes de la corrección: 500 con `InvalidArgumentException` y traza interna en todas las pruebas nuevas.
- Observado después de la corrección: 8/8 pruebas nuevas PASS con 100 assertions; horarios válidos cercanos a la transición conservan contrato y conversiones UTC correctas.

## 8. Causa raíz
- El responsable de detectar DST es `TenantTimezoneResolver`, pero `AppointmentAvailabilityService` no traducía esa excepción de dominio al contrato HTTP de validación existente.
- No se modificó el resolver, no se duplicó detección DST y no se agregó lógica al controlador.

## 9. Cambios realizados
- Creado `tests/Feature/Agenda/AgendaStage32F13DstHttpTest.php`.
- Modificado `app/Services/Agenda/AppointmentAvailabilityService.php`:
  - `use InvalidArgumentException` en `:16`.
  - Todas las conversiones locales del servicio pasan por `localToUtc()` en `:144`, `:146`, `:148`, `:153`, `:154`, `:178`, `:179`, `:197` y `:198`.
  - `localToUtc()` en `:249-258` captura `InvalidArgumentException` y lanza `ValidationException` con error en `date` y mensaje seguro; no aplica offsets ni elecciones DST.
- No se crearon parámetros `dst`, `fold`, `offset` ni equivalentes.
- No se cambió el contrato de éxito: mismos campos raíz y de slots que F-12.
- No se modificaron F-01, F-11 ni docs 32, 34, 35 o 36.

## 10. Pruebas ejecutadas y resultados

Ejecución de demostración previa:
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F13DstHttpTest` → **FAILED, 8 tests, 0 passed, 8 failed, 8 assertions, 9.529 s**; todas con status 500 por `InvalidArgumentException` no capturado.

Ejecuciones finales secuenciales:
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F13DstHttpTest` → **OK, 8 tests, 100 assertions, 19.785 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockBTzDstTest` → **OK, 15 tests, 38 assertions, 9.080 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32Test` → **OK, 8 tests, 19 assertions, 6.935 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F12TimezoneHttpTest` → **OK, 8 tests, 34 assertions, 9.070 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockDAvailabilityTest` → **OK, 10 tests, 39 assertions, 10.021 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F01ServiceBuffersHttpTest` → **OK, 7 tests, 49 assertions, 8.532 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F11TimeOffBranchScopeTest` → **OK, 3 tests, 16 assertions, 6.810 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32HttpTest` → **OK, 22 tests, 90 assertions, 16.982 s**.
- `php -l app/Services/Agenda/AppointmentAvailabilityService.php` → **No syntax errors detected**.
- `php -l tests/Feature/Agenda/AgendaStage32F13DstHttpTest.php` → **No syntax errors detected**.
- `npm run typecheck` → **OK**.

No hubo errores ni pruebas omitidas en la ejecución final.

## 11. Evidencia de respaldo QA
- Protocolo aplicado: [21](21-protocolo-operativo-respaldos-y-pruebas.md).
- Contenedor: `mb-barber-agenda31-validation`, imagen `mysql:8.4.13`, `127.0.0.1:3311->3306/tcp`, estado `healthy`.
- MySQL real: `8.4.13`, host interno `c9fe26f0bd11`, puerto interno `3306`.
- BD: `mb_barber_agenda32_test`, entorno `testing`, usuario identificador `root`; credenciales no registradas.
- Bases visibles: `information_schema`, `mb_barber_agenda31_validation`, `mb_barber_agenda32_test`, `mysql`, `performance_schema`, `sys`; ninguna base protegida.
- Verificación Laravel: `{"db":"mb_barber_agenda32_test","host":"127.0.0.1","port":"3311","user":"root","version":"8.4.13"}`.
- Respaldo: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-f13-20261124-102038.sql`.
- Fecha/hora del archivo: `2026-11-24 10:20:51`.
- Tamaño: `47559` bytes.
- SHA-256: `9422A673744BB8F8F17DF5BC948366CFC3DD66709B262FF2EFE7E8FAE1FBA908`.
- Verificado antes y después de las pruebas; mismo hash.
- Marcadores: `CREATE DATABASE` = sí, `USE mb_barber_agenda32_test` = sí, `Dump completed` = sí.
- Estado final: `27` tablas, `25` migraciones, MySQL `8.4.13`.
- No se restauró la BD; no se sobrescribió respaldo; no se ejecutaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`.
- No se detectó PHPUnit concurrente antes de la ejecución.

## 12. Riesgos y limitaciones
- El contrato HTTP conservador sigue sin desambiguación explícita; esa decisión de producto continúa pendiente para 3.3 o reservación pública.
- El error DST se reporta en el campo `date` porque es el parámetro de fecha de la consulta; el mensaje es genérico y seguro, sin exponer configuración interna.
- No se resolvió la fragilidad latente de `TenantTimezoneResolver::toUtc()` en la rama de selección explícita, porque el HTTP actual no la usa y cambiarla excedería F-13.
- No se agregó cobertura de cruce medianoche simultáneo con DST; era una limitación documental previa y no es necesaria para demostrar F-13.
- No se modificó el time-off; sus pruebas DST existentes siguen pasando.

## 13. Pendientes
- Decisión del propietario sobre contrato de desambiguación DST antes de reservación pública/Etapa 3.3.
- Corrida final consolidada de Etapa 3.2 sigue pendiente.
- No se otorgó aceptación formal ni se autorizó Etapa 3.3.
- No se realizaron commit, push ni deploy.

## 14. Dictamen
- **F-13: RESUELTO CON EVIDENCIA.**
- La brecha HTTP quedó demostrada con 8 fallos previos por 500 y corregida con mapeo mínimo en el servicio; las pruebas HTTP nuevas y todas las regresiones pertinentes se ejecutaron y pasaron, conservando el contrato y sin introducir parámetros de desambiguación.
