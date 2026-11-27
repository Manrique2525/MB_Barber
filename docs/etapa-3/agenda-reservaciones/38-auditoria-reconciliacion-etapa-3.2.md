# 38 — Auditoría de reconciliación de Etapa 3.2 después de F-01, F-11, F-12 y F-13

## A. Encabezado, objetivo y alcance

- **Fecha**: 24/11/2026.
- **Objetivo**: reconciliar técnicamente, funcionalmente y documentalmente la Etapa 3.2 después de las intervenciones F-01, F-11, F-12 y F-13, y dejar un paquete de preparación para aceptación formal sin otorgarla.
- **Naturaleza**: auditoría de lectura, trazabilidad, código y documentación.
- **No ejecutado en esta auditoría**: pruebas, migraciones, comandos Artisan, SQL, conexión a bases de datos, restauración de respaldos ni cambios funcionales.
- **No autorizado en esta auditoría**: resolución de D-08, D-15 o D-20; implementación de desambiguación DST HTTP; optimización R12; auditoría 403/422; Etapa 3.3; commit, push o deploy.
- **Base de referencia**: [31 — Preparación de aceptación formal](31-preparacion-aceptacion-formal-etapa-3.2.md), veredicto técnico **B — IMPLEMENTADA Y VALIDADA CON OBSERVACIONES** según [29](29-reconciliacion-final-r13-etapa-3.2.md).
- **Protocolo vigente para cualquier corrida futura**: [21 — Protocolo operativo de respaldos y pruebas](21-protocolo-operativo-respaldos-y-pruebas.md).

## B. Inventario y reconciliación documental

- El corpus documental revisado comprende los documentos 01 a 37, incluidas reconstrucciones documentales y originales ilegibles; este documento 38 se agrega como cierre de reconciliación.
- La documentación sostiene de forma predominante que la Etapa 3.2 fue implementada, validada por bloques y revisada posteriormente, pero **no cerrada formalmente**.
- [README.md](../README.md) conserva una contradicción histórica:
  - `README.md:4`, `:8`, `:9` y `:10` describen implementación 3.1 validada y hardening 3.2 en validación, con veredicto B y bloques A-H ejecutados/reportados.
  - `README.md:19` todavía indica «Implementación | No autorizada | No crear migraciones/modelos/controladores/UI/rutas/código funcional».
  - `README.md:112` todavía afirma que no se modificó código funcional, migraciones, BD ni configuraciones protegidas.
  - Reconciliación: `:19` y `:112` son remanentes de la etapa de diseño 3.0, no una descripción vigente. No se modifican en esta auditoría; se registran como deuda documental.
- El listado de documentos de `README.md:22-57` llega hasta el documento 35 y no incluye los documentos 36 y 37; se registra como desactualización documental, sin alterar el README en esta intervención.
- Persisten limitaciones históricas ya conocidas:
  - Doc 19 ausente; reconstrucción no primaria.
  - Docs 24, 25 y 26 originales ilegibles; reconstrucciones parciales no primarias.
  - Doc 20 reconstruido, no primario.
  - Mojibake en documentación histórica relevante, sin efecto funcional demostrado.
- Existe ambigüedad documental no resuelta sobre reintentos:
  - `04-disponibilidad-y-concurrencia.md:82`: «máximo 3 reintentos controlados».
  - `08-plan-de-pruebas-y-aceptacion.md:43`: «Máx 3 reintentos controlados».
  - `12-preparacion-tecnica-implementacion.md:423`: «3 reintentos totales controlados (1 intento inicial + 2 reintentos, o 3 intentos; fijar definición en código y tests…)».
  - Reconciliación: la semántica exacta queda pendiente y se asocia a D-08/3.3; no se resuelve aquí.
- Conclusión documental: la documentación es suficiente para mantener el veredicto B con observaciones, pero insuficiente para declarar aceptación formal o corregir unilateralmente contradicciones históricas.

## C. Inventario y reconciliación de código

| Componente | Evidencia observable | Reconciliación |
|---|---|---|
| Persistencia de buffers de servicio | `app/Models/Service.php:12-22` incluye `buffer_before_minutes` y `buffer_after_minutes` en `Fillable`. | F-01 queda cerrado en código; coincide con doc 32. |
| Resolución de zona horaria | `TenantTimezoneResolver::resolve()` `:14-19`, validación IANA `:21-35`, conversión local/UTC `:37-68`, zona local `:70-78`. | F-12 queda descartado: la TZ efectiva se resuelve branch → tenant → UTC. |
| Configuración booking | `BookingSettingsResolver.php:16-29`, caché `:31-49`, global+override `:52-87`, `forBranchId()` `:90-98`, merge `:101-126`; `AppServiceProvider.php:21` registra scoped. | Contrato observable coincide con doc 31; requiere corrida final para consolidar evidencia. |
| Cálculo de servicios | `ServiceDurationCalculator.php:15-49`; buffers extremos y `occupied_minutes` `:46`. | Coincide con R5/R6 y FR-07/FR-08. |
| Horarios | `BarberScheduleService.php:21-81`, normalización `:84-136`, anti-solape `:139-201`, validación de tiempo `:203-221`. | Coincide con FR-05; evidencia original Bloque D sigue no primaria. |
| Ausencias | `BarberTimeOffService.php:23-76`, normalización `:80-127`, parseo `:128-143`, tenant `:145-155`. | Coincide con FR-06 y D-AR-17. |
| Disponibilidad | `AppointmentAvailabilityService.php:39-69`, `:72-123`, `:126-160`, `:176-192`, `:195-209`, `:212-235`, `:238-247`, `:290-306`. | Motor presente; N+1 de R12 documentado, no optimizado. |
| Rechazo DST HTTP de F-13 | `AppointmentAvailabilityService.php:16`, `:144`, `:146`, `:148`, `:153`, `:154`, `:178`, `:179`, `:197`, `:198`, `localToUtc()` `:249-258`. | `InvalidArgumentException` se convierte en `ValidationException` con error en `date`; evita HTTP 500 sin agregar parámetros de contrato. |
| Endpoint HTTP | `routes/web.php:105`; `AvailabilityController::index()` y `::show()`; `AvailabilityRequest`. | Contrato de éxito de F-12 se mantiene; no se agregó `dst`, `fold` ni `offset`. |
| Auditoría | Servicios de settings/horarios/ausencias y `AuditLogger` con saneamiento; suites BlockG y auditoría existentes. | Mutaciones exitosas auditadas; auditoría 403/422 sigue pendiente de decisión. |
| Esquema/tenant | Migraciones, modelos FKs compuestas, policies, `AgendaSchemaTest`, `AgendaRbacTest`. | Coincide con SR-01 a SR-05 y TR-01 a TR-04. |

- No se encontró evidencia de implementación transaccional de reservación, confirmación/cancelación operativa, máquina de estados completa, walk-in/cola/no-show ni desambiguación DST HTTP explícita; todos permanecen fuera de Etapa 3.2 o en etapa posterior.
- No se realizaron cambios de código durante esta auditoría.

## D. Matriz de cierre F-01 / F-11 / F-12 / F-13

| Hallazgo | Estado previo | Evidencia de cierre | Regresión relevante | Reconciliación |
|---|---|---|---|---|
| F-01 — persistencia HTTP de buffers | `RESUELTO CON EVIDENCIA` (doc 32) | `Service.php:12-22`; `AgendaStage32F01ServiceBuffersHttpTest.php`; 7/7, 49 assertions | F-01 `7/7`, 49 assertions; BlockB `15/15`, 38 assertions; `AgendaStage32Test` `8/8`, 19 assertions; Http `22/22`, 90 assertions; BlockD `10/10`, 39 assertions; F11 `3/3`, 16 assertions; typecheck OK | Cerrado; no reabrir. |
| F-11 — ausencias por sucursal | `RESUELTO CON EVIDENCIA` (docs 34/35) | D-AR-17 aprobada; `timeOffIntervals()` y filtro `branch_id = sucursal OR branch_id IS NULL` en `AppointmentAvailabilityService.php:176-192`; `AgendaStage32F11TimeOffBranchScopeTest.php` 3/3, 16 assertions | F11 `3/3`, 16 assertions; F01 `7/7`, 49 assertions; BlockD `10/10`, 39 assertions; Http `22/22`, 90 assertions | Cerrado; no reabrir. Respaldar cualquier ejecución futura según protocolo 21. |
| F-12 — zona horaria HTTP | `DIAGNÓSTICO DESCARTADO CON EVIDENCIA` (doc 36) | `TenantTimezoneResolver`, controlador/request/ruta intactos; `AgendaStage32F12TimezoneHttpTest.php` 8/8, 34 assertions | F12 `8/8`, 34 assertions; Http `22/22`, 90 assertions; BlockB `15/15`, 38 assertions; BlockE `9/9`, 24 assertions; F11 `3/3`, 16 assertions; typecheck OK | No clasificar como defecto corregido. Sin cambios funcionales. |
| F-13 — DST inexistente/ambigua HTTP | `RESUELTO CON EVIDENCIA` (doc 37) | Fallo previo demostrado: 8 tests, 0 passed, 8 failed, HTTP 500; corrección en `localToUtc()`; prueba final 8/8, 100 assertions | F13 `8/8`, 100 assertions; BlockB `15/15`, 38 assertions; `AgendaStage32Test` `8/8`, 19 assertions; F12 `8/8`, 34 assertions; BlockD `10/10`, 39 assertions; F01 `7/7`, 49 assertions; F11 `3/3`, 16 assertions; Http `22/22`, 90 assertions; typecheck OK | Cerrado con contrato conservador. La desambiguación explícita sigue pendiente de decisión. |

- Respaldos verificado históricamente:
  - Pre-F-11: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-f11-20261124-095326.sql`, SHA-256 `972325F771A122A6F6807206E7E382B6564AF0F6BEDFB09ABA17B671B6BE28BA`, 47496 bytes.
  - Pre-F-12: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-f12-20261124-100630.sql`, SHA-256 `CC93CC6F3C737B00ADD910ED479AD94FBA305F7376A1C5F0B6364B42D72635C2`, 47578 bytes.
  - Pre-F-13: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-f13-20261124-102038.sql`, SHA-256 `9422A673744BB8F8F17DF5BC948366CFC3DD66709B262FF2EFE7E8FAE1FBA908`, 47559 bytes.
- Estos respaldos son evidencia histórica; no se reutilizan ni restauran automáticamente en esta auditoría.

## E. Criterios FR/SR/TR/OR y veredicto B

- La matriz vigente continúa siendo la del doc 31:
  - FR-01 a FR-14: `31-preparacion-aceptacion-formal-etapa-3.2.md:77-90`.
  - SR-01 a SR-09: `:96-104`.
  - TR-01 a TR-10: `:110-119`.
  - OR-01 a OR-05: `:125-129`.
- Después de F-01/F-11/F-12/F-13:
  - FR-02, FR-03 y FR-04 conservan confianza ALTA y estado DEMOSTRADO en dominio/HTTP.
  - FR-06 pasa a DEMOSTRADO EN ALCANCE F-11, con limitación documental histórica.
  - FR-07 conserva DEMOSTRADO y evidencia HTTP reforzada por F-01.
  - FR-14 conserva PENDIENTE — RECHAZO SEGURO DEMOSTRADO; no se crea contrato de selección de ocurrencias DST.
  - SR-04 no cambia; F-13 corrige robustez de validación, no autorización.
  - TR-05/R12 sigue PARCIAL: N+1 comprobado, sin optimización ni SLA.
  - OR-01 a OR-04 siguen siendo condiciones operativas de una corrida futura.
- No se identifica evidencia que obligue a cambiar el veredicto técnico **B — IMPLEMENTADA Y VALIDADA CON OBSERVACIONES**.
- El veredicto B continúa sin ser aceptación formal.

## F. Matriz R1-R14

- R1-R14 son identificadores del plan de remediación [17](17-plan-remediacion-etapa-3.2.md) y del cierre [29](29-reconciliacion-final-r13-etapa-3.2.md); **no deben confundirse con FR-01 a FR-14**.
- Definición canónica: `17-plan-remediacion-etapa-3.2.md:66-79`.
- Estado final canónico: `29-reconciliacion-final-r13-etapa-3.2.md:25-38`.

| ID | Correspondencia principal | Estado en doc 29 | Reconciliación actual |
|---|---|---|---|
| R1 | SR-04 / mutaciones RBAC en horarios | COMPLETADO CON OBSERVACIONES | Sin cambios; doc 18 con mojibake, prueba HTTP existente. |
| R2 | SR-04 / mutaciones RBAC en ausencias | COMPLETADO CON OBSERVACIONES | Sin cambios; misma limitación documental. |
| R3 | FR-02 / FR-03, TZ efectiva HTTP | COMPLETADO CON OBSERVACIONES | Reforzado por F-12 sin cambiar código. |
| R4 | FR-04 / FR-14, DST HTTP | COMPLETADO CON OBSERVACIONES | Reforzado por F-13 en rechazo seguro; desambiguación sigue pendiente. |
| R5 | FR-07 / FR-08, duración real | COMPLETADO CON OBSERVACIONES | Sin cambios; F-01 refuerza persistencia de buffers. |
| R6 | FR-08, buffers extremos multi-servicio | COMPLETADO CON OBSERVACIONES | Sin cambios. |
| R7 | FR-05, ISO y cruce medianoche | COMPLETADO CON OBSERVACIONES | Sin cambios; original Bloque D no primario. |
| R8 | FR-10, anticipación mínima | COMPLETADO CON OBSERVACIONES | Sin cambios; original Bloque E no primario. |
| R9 | FR-11, horizonte máximo | COMPLETADO CON OBSERVACIONES | Sin cambios; original Bloque E no primario. |
| R10 | SR-08, auditoría de mutaciones | COMPLETADO CON OBSERVACIONES | Sin cambios; 403/422 requiere decisión. |
| R11 | TR-06, resolver scoped | COMPLETADO CON OBSERVACIONES | Sin cambios; original Bloque F no primario. |
| R12 | TR-05, N+1 disponibilidad | DOCUMENTADO — SIN IMPLEMENTACIÓN | Sin cambios; `Q=3+3N`, sin SLA ni optimización. |
| R13 | Brecha documental 15/16/README | COMPLETADO CON OBSERVACIONES | Parcialmente reconciliado; se registra contradicción actual de README en sección B. |
| R14 | Transaccional/estados/walk-in/post-3.2 | FUERA DEL ALCANCE DE ETAPA 3.2 | Sin cambios; no mediante esta auditoría. |

## G. Observaciones abiertas

1. **Documentación de estado**: contradicción remanente en `README.md:19` y `:112`; no altera código pero sí claridad de entrega.
2. **Índice documental**: `README.md` no lista docs 36 y 37; doc 31 sí los referencia.
3. **Evidencia histórica no primaria**: docs 19 ausente y 24/25/26 ilegibles; reconstrucciones no sustituyen la evidencia original.
4. **Mojibake histórico**: docs 15, 18, 22, 27 y 28; no hay cambio funcional demostrado.
5. **R12**: N+1 comprobado con `Q=3+3N`; sin SLA, sin optimización y sin extrapolar QA a producción.
6. **Auditoría 403/422**: no implementada; mutaciones exitosas sí auditadas.
7. **DST HTTP**: rechazo seguro demostrado; contrato de desambiguación explícita pendiente.
8. **Reintentos deadlock**: ambigüedad entre «3 reintentos» y «3 intentos totales»; ligada a D-08 y fuera de alcance.
9. **Corrida final consolidada**: no ejecutada en esta auditoría; existen ejecuciones focales y por bloque documentadas.
10. **E2E frontend**: no hay runner/cobertura verificada; evidencia limitada a páginas, typecheck y build históricos.
11. **Fragilidad latente documentada**: `TenantTimezoneResolver::toUtc()` en rama de selección explícita no fue modificada por F-13 porque el HTTP actual no la usa; no debe resolverse sin autorización.

## H. Bloqueantes y decisiones pendientes

- No se identifica un bloqueante funcional nuevo posterior a F-13 que obligue a reabrir la implementación 3.2.
- Condiciones formales que impiden declarar la aceptación:
  1. Corrida final consolidada pendiente de autorización y ejecución bajo protocolo 21.
  2. Disposición formal de la evidencia documental no recuperable.
  3. Decisión del propietario sobre R12, auditoría 403/422 y contrato DST HTTP.
  4. Aceptación formal explícita no emitida.
  5. D-08, D-15 y D-20 permanecen `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.
  6. Etapa 3.3 permanece no autorizada y no iniciada.
- Estas condiciones se tratan como observaciones/condicionantes de preparación, no como una nueva falla funcional detectada en esta auditoría.

## I. Plan de validación final propuesto

- Ejecutar solo con autorización expresa, en BD QA desechable y aislada, nunca en `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration` ni MySQL80.
- Antes de ejecutar:
  1. Verificar host, puerto, contenedor/instancia, usuario y versión MySQL reales sin exponer credenciales.
  2. Confirmar nombre exacto de la BD y que no es protegida.
  3. Verificar conexión efectiva desde Laravel y MySQL.
  4. Generar respaldo completo fuera del repositorio, sin sobrescribir respaldos anteriores.
  5. Calcular SHA-256, tamaño, fecha/hora, BD, host, puerto y ruta; verificar integridad sin restaurar.
  6. Verificar ausencia de PHPUnit concurrente.
- Ejecutar secuencialmente, registrando exit code, tests, passed, failed, errors, skipped, assertions y duración:

```powershell
php artisan test --filter=AgendaSchemaTest
php artisan test --filter=AgendaRbacTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32Test
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32HttpTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockBTzDstTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockCServicesBuffersTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockDAvailabilityTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockEMinNoticeHorizonTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockFCacheConfigurationTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockGAuditTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockHPerformanceTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F01ServiceBuffersHttpTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F11TimeOffBranchScopeTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F12TimezoneHttpTest
php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F13DstHttpTest
npm run typecheck
npm run build
```

- Después de ejecutar:
  1. Registrar conteo de tablas, estado de migraciones y conteos relevantes.
  2. Comparar contra evidencia histórica sin ocultar desviaciones.
  3. No restaurar automáticamente.
  4. Emitir un único registro consolidado y someterlo al propietario junto con este documento.
- Regla de parada: si falla respaldo, verificación de integridad, aislamiento de BD o verificación de conexión, detener la corrida.

## J. Archivos y evidencia verificados en esta auditoría

- Documentos: 01-37, con atención especial a 15, 16, 17, 18, 21, 22, 23, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36 y 37.
- Código:
  - `app/Models/Service.php:12-22`.
  - `app/Services/Agenda/TenantTimezoneResolver.php:14-78`.
  - `app/Services/Agenda/BookingSettingsResolver.php:16-126`.
  - `app/Services/Agenda/ServiceDurationCalculator.php:15-49`.
  - `app/Services/Agenda/BarberScheduleService.php:21-221`.
  - `app/Services/Agenda/BarberTimeOffService.php:23-155`.
  - `app/Services/Agenda/AppointmentAvailabilityService.php:16-306`.
  - `app/Providers/AppServiceProvider.php:20-21`.
  - `routes/web.php:105`.
- Pruebas:
  - `tests/Feature/Agenda/AgendaStage32F01ServiceBuffersHttpTest.php`.
  - `tests/Feature/Agenda/AgendaStage32F11TimeOffBranchScopeTest.php`.
  - `tests/Feature/Agenda/AgendaStage32F12TimezoneHttpTest.php`.
  - `tests/Feature/Agenda/AgendaStage32F13DstHttpTest.php`.
  - Suites BlockA-H, `AgendaStage32Test`, `AgendaStage32HttpTest`, `AgendaSchemaTest` y `AgendaRbacTest`.
- Respaldos históricos y hashes listados en la sección D.
- No se generaron nuevos artefactos de ejecución en esta auditoría.

## K. Límites de esta auditoría

- No se ejecutaron pruebas, migraciones, Artisan, SQL ni build/typecheck en esta intervención.
- No se conectó a bases de datos ni se verificó el estado actual de esquema/datos más allá de código y documentación.
- No se restauraron ni sobrescribieron respaldos.
- No se modificaron código, pruebas, migraciones, configuración protegida, `.env`, `phpunit.xml`, `phpunit.agenda32.xml` ni infraestructura.
- No se resolvieron D-08, D-15 ni D-20.
- No se implementó contrato DST HTTP de selección explícita.
- No se optimizó R12 ni se define SLA.
- No se declaró aceptación formal ni se autorizó Etapa 3.3.
- No se realizó commit, push ni deploy.

## L. Dictamen

**PREPARACIÓN PARA ACEPTACIÓN FORMAL — CON OBSERVACIONES.**

- Fundamento: la Etapa 3.2 permanece técnicamente en veredicto B; F-01, F-11 y F-13 están resueltos con evidencia; F-12 está descartado con evidencia; R1-R14 no muestran un nuevo bloqueante funcional; no se encontró evidencia que obligue a reabrir la implementación general.
- Observaciones condicionantes: corrida final consolidada pendiente, evidencia histórica no primaria, contradicciones documentales remanentes, R12 sin SLA, auditoría 403/422 sin decisión, contrato DST HTTP conservador, ambigüedad de reintentos y decisiones D-08/D-15/D-20 no evaluadas.
- Este dictamen **no otorga aceptación formal**, **no autoriza Etapa 3.3** y **no sustituye** la decisión explícita del propietario posterior a la corrida final.
