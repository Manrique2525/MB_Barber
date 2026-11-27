# 40 — Expediente de decisiones del propietario para la Etapa 3.2

## A. Propósito, estado y límites

- **Fecha**: 24/11/2026.
- **Objetivo**: presentar al propietario las decisiones pendientes, la evidencia disponible, la evidencia faltante y las consecuencias reales de cada opción antes de cualquier aceptación formal.
- **Estado técnico de partida**: [39 — Validación final consolidada](39-validacion-final-etapa-3.2.md), dictamen **VALIDACIÓN FINAL APROBADA — PREPARADA PARA ACEPTACIÓN FORMAL CON OBSERVACIONES** (`39:228`).
- **Resultados de partida**: 179/179 pruebas aprobadas, 883 assertions, 0 fallos, 0 errores, 0 omitidas; PHP lint 15/15; typecheck PASS; build PASS; respaldo QA verificado; siete hashes protegidos idénticos (`39:59-86`, `39:88-95`, `39:36-51`).
- **No hace este documento**: no acepta, no cierra, no autoriza Etapa 3.3, no implementa soluciones, no ejecuta pruebas, no conecta a MySQL, no modifica código, migraciones, pruebas, configuración ni bases de datos.
- **Historial conservado**: no se actualizan los documentos 31, 38 ni 39; este expediente se entrega como documento separado para no alterar contenido histórico.
- **Regla de lectura**: los hechos se citan con fuente; las recomendaciones son interpretación técnica para la decisión del propietario, no decisiones adoptadas.

## B. Método y trazabilidad

### B.1 Fuentes consultadas

- `docs/etapa-3/agenda-reservaciones/21-protocolo-operativo-respaldos-y-pruebas.md`.
- `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md`.
- `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md`.
- `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md`.
- Documentos originales y de remediación: 02, 04, 05, 06, 08, 09, 12, 13, 14, 16, 17, 18, 22, 27, 28, 29, 34, 35, 36 y 37.
- Código observable: `app/Services/Agenda/`, `app/Http/Requests/App/Availability/AvailabilityRequest.php`, `app/Http/Controllers/App/AvailabilityController.php`, `app/Support/AuditLogger.php`, `app/Models/BarberBookingLock.php`, `routes/web.php` y migraciones bajo `database/migrations/`.
- Pruebas como evidencia documental: suites `tests/Feature/Agenda/`, `tests/Feature/Audit/`, `tests/Unit/AuditLoggerSanitizationTest.php` y artefactos `storage/framework/testing/block-h-metrics.json` y `block-h-cache-metrics.json`.

### B.2 Definiciones originales con identificador exacto

- **DEFINICIÓN NO LOCALIZADA**: no se localizó ninguno de los identificadores exactos `FR-14`, `TR-05`, `TR-07`, `SR-09` ni `TR-01` en documentación anterior al doc 31.
- Se buscó en `docs/etapa-3/agenda-reservaciones/*.md`, `docs/etapa-3/README.md`, `README.md`, documentos de diseño 02, 04, 05, 06, 08, 09, 12, documentos de implementación/auditoría 13-18, documentos de remediación 22-29 y 34-37, además de código y pruebas relacionadas.
- La primera definición canónica localizada con esos IDs es la matriz del doc 31 (`31:71-129`); el doc 38 confirma que esa matriz sigue vigente (`38:71-75`).
- Los documentos anteriores respaldan el significado técnico **sin usar esos IDs**; por eso cada ficha distingue «definición canónica con ID» de «respaldo original sin ID».
- Advertencia importante: `38:89` indica que R1-R14 no deben confundirse con FR-01 a FR-14. Un R puede estar completado/documentado mientras su criterio FR/SR/TR correspondiente sigue parcial o pendiente.

## C. Criterios que requieren decisión o aclaración

### C.1 FR-14 — Contrato HTTP para desambiguación DST de datetime local

| Campo | Contenido |
|---|---|
| Identificador | `FR-14` |
| Definición original | **DEFINICIÓN NO LOCALIZADA** con ID antes del doc 31. Definición canónica vigente (`31:90`): «Contrato HTTP para desambiguación DST de datetime local». Respaldos originales sin ID: «Hora inexistente (DST salto adelante): rechazar con mensaje claro» y «Hora ambigua (DST salto atrás): no adivinar; requerir desambiguación explícita o rechazar con mensaje claro» (`02:54-55`); «Inexistente: rechazar con error claro», «Ambigua: no adivinar; requerir desambiguación explícita o rechazar» (`04:36-38`); «MVP: rechazar y pedir hora distinta/confirmación explícita; si se soporta desambiguación, requerir offset/flag explícito» (`12:461-462`). |
| Fuente primaria | Definición con ID: `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:90`. Respaldos sin ID: `02-alcance-y-reglas-de-negocio.md:54-55`, `04-disponibilidad-y-concurrencia.md:36-38`, `12-preparacion-tecnica-implementacion.md:461-462`. Estado final: `39:156`. |
| Estado actual | `PARCIAL — RECHAZO SEGURO DEMOSTRADO` (`39:156`). No es DEMOSTRADO completo: falta contrato de desambiguación. |
| Evidencia disponible | Corrida final: `AgendaStage32F13DstHttpTest` 8/8, 100 assertions (`39:73`); `AvailabilityRequest` solo acepta `branch_public_id`, `barber_public_id`, `date` y `service_ids`, sin `dst`, `fold`, `offset` ni datetime local (`AvailabilityRequest.php:31-37`); `localToUtc()` convierte `InvalidArgumentException` en error 422 en `date` sin exponer `trace`, `exception`, SQL ni nombres de clase (`AppointmentAvailabilityService.php:249-258`; `AgendaStage32F13DstHttpTest.php:116-128`). Histórico: `37:33-49`, `37:55-63`, `22:13`, `22:84`. |
| Evidencia faltante | Decisión del propietario sobre contrato conservador vs. desambiguación explícita. Si se eligiera desambiguación: definición de parámetro/mecanismo, semántica de `offset`/`fold`, contrato de respuesta, UI y pruebas que acepten una ocurrencia ambigua. No existe hoy. |
| Consecuencia | Aceptar sin resolver conserva un contrato seguro pero limitado: horas ambiguas se rechazan. El riesgo aparece cuando el futuro flujo público necesite aceptar una de las dos ocurrencias; no hay evidencia de fallo funcional en la disponibilidad actual. |
| Dependencias | Disponibilidad HTTP actual, futura reservación pública, Etapa 3.3, `TenantTimezoneResolver`, contrato API/UI y la fragilidad latente de `toUtc()` en selección explícita (`37:105`, `38:122`). |
| Recomendación técnica | Aceptar el rechazo seguro para 3.2 y decidir el contrato antes de 3.3/reservación pública. No agregar parámetros ni cambiar el contrato en este expediente. |
| Decisión del propietario | Debe aprobar o rechazar el contrato conservador actual y, si lo rechaza, exigir una definición de desambiguación antes de la aceptación formal o condicionarla a 3.3. |

### C.2 TR-05 — Rendimiento de disponibilidad

| Campo | Contenido |
|---|---|
| Identificador | `TR-05` |
| Definición original | **DEFINICIÓN NO LOCALIZADA** con ID antes del doc 31. Definición canónica (`31:114`): «Rendimiento de disponibilidad». Respaldos originales sin ID: R12 «B3: Rendimiento N+1 disponibilidad», acción «Documentar consultas actuales por escenario (1 barber, N barbers); proponer optimización futura batch/preload; no implementar» y aceptación «Informe técnico con conteo estimado y umbral de riesgo; sin cambio código» (`17:77`). |
| Fuente primaria | Definición con ID: `31:114`. Origen sin ID: `17-plan-remediacion-etapa-3.2.md:77`. Medición: `28-remediacion-bloque-h-rendimiento.md:25-32`, `:47-62`. Estado final: `39:170`. |
| Estado actual | `PARCIAL` (`39:170`). La medición existe; la optimización y el SLA no. |
| Evidencia disponible | Corrida final: `AgendaStage32BlockHPerformanceTest` 2/2, 9 assertions (`39:84`); artefacto actual con `Q(N)=3+3N`, N=1→6 consultas/12.89 ms SQL/20.568 ms PHP, N=5→18/27.45/48.905, N=20→63/108.81/192.13 (`39:129-137`). Histórico: slots y tiempos distintos en `28:28-32`; misma fórmula y conteos de consultas. Cache frío/caliente actual en `39:136`. |
| Evidencia faltante | SLA o umbral aprobado; medición con concurrencia real, N>20, volumen representativo, múltiples sucursales/servicios, ausencias/citas densas, latencia p95/p99, tasas de timeout/error y `EXPLAIN/ANALYZE`. El harness no afirma umbral de latencia: `AgendaStage32BlockHPerformanceTest.php:150-154`. |
| Consecuencia | No hay evidencia de fallo funcional, pero sí una limitación de escalabilidad real. Aceptarla sin SLA impide exigir rendimiento en producción o extrapolar QA a producción (`28:49`, `28:59-62`, `31:167`). |
| Dependencias | `AppointmentAvailabilityService`, futura reservación pública, posibles índices/migración futura, TR-09 y decisión sobre R12. |
| Recomendación técnica | Aceptar R12 como deuda documentada para el MVP si no existe apetito/SLA definido; convertirlo en trabajo obligatorio solo cuando se defina un umbral, aparezca carga real o se prepare 3.3/reservación pública. |
| Decisión del propietario | Debe aceptar la deuda sin SLA o exigir un SLA/mediciones adicionales antes de la aceptación formal. |

### C.3 TR-07 — Manejo de errores y validaciones en español

| Campo | Contenido |
|---|---|
| Identificador | `TR-07` |
| Definición original | **DEFINICIÓN NO LOCALIZADA** con ID antes del doc 31. Definición canónica (`31:116`): «Manejo de errores y validaciones en español». Respaldos originales sin ID: «Errores de negocio (español)» (`05:63-71`), «Textos visibles en español» (`06:4`), «errores en español» (`08:8`) y «Validar en QA manual que errores 403/422 se muestran en español» (`16:95`). |
| Fuente primaria | Definición con ID: `31:116`. Respaldos sin ID: `05-arquitectura-backend.md:63-71`, `06-arquitectura-frontend.md:4`, `08-plan-de-pruebas-y-aceptacion.md:8`, `16-auditoria-final-etapa-3.2.md:94-95`. Estado final: `39:172`. |
| Estado actual | `PARCIAL` (`39:172`). Backend cubierto; E2E/QA visual exhaustivo no. |
| Evidencia disponible | Backend en español observable en `AppointmentAvailabilityService.php:241`, `:244`, `:255`, `:263`; `AgendaStage32HttpTest` 22/22, 90 assertions (`39:74`); `npm run typecheck` y `npm run build` PASS (`39:92-94`). |
| Evidencia faltante | E2E automatizado o QA visual estructurado de formularios, mensajes en español, navegación y estados vacíos/errores; verificación manual específica de 403/422 en UI (`16:95`). No existe runner E2E en `package.json:5-11`. |
| Consecuencia | Pueden existir defectos de UX o mensajes no verificados en pantalla. No afecta la corrección del backend, pero impide afirmar «UI verificada E2E». |
| Dependencias | Páginas Inertia de settings/horarios/ausencias/disponibilidad, validaciones HTTP, permisos RBAC y, si se decide implementarlo, auditoría 403/422. |
| Recomendación técnica | Aceptar como observación de alcance para 3.2; exigir smoke QA/visual antes de reservación pública o Etapa 3.3. No repetir validación completa solo por este punto. |
| Decisión del propietario | Debe aceptar la limitación documentada o exigir evidencia E2E/QA manual antes de la aceptación formal. |

### C.4 SR-09 — Auditoría de respuestas 403/422

| Campo | Contenido |
|---|---|
| Identificador | `SR-09` |
| Definición original | **DEFINICIÓN NO LOCALIZADA** con ID antes del doc 31. Definición canónica (`31:104`): «Auditoría de respuestas 403/422». Respaldos originales sin ID: R10 incluía «Decisión si fallos 403/422 deben auditarse» (`17:75`); «`AuditLogger` no se invoca en fallos de validación/autorización por diseño actual; se documenta como decisión pendiente» (`27:11`). |
| Fuente primaria | Definición con ID: `31:104`. Respaldos sin ID: `17-plan-remediacion-etapa-3.2.md:75`, `27-remediacion-bloque-g-auditoria-mutaciones.md:11`, `:44`, `29-reconciliacion-final-r13-etapa-3.2.md:96`. Estado final: `39:165`. |
| Estado actual | `PENDIENTE POR DECISIÓN` (`39:165`). No es fallo nuevo; no era requisito cerrado del alcance aprobado (`31:104`, `31:174-176`). |
| Evidencia disponible | Mutaciones exitosas auditadas: `booking_settings.saved`, `barber_schedule.created|updated|deleted`, `barber_time_off.created|updated|deleted` con tenant, actor, acción, módulo, resultado, auditable y contexto saneado (`27:16-20`, `:24-31`; `39:164`). Validación fallida no crea log de mutación exitosa (`27:28`). Bloque G 7/7, 41 assertions (`39:77`). |
| Evidencia faltante | Decisión formal; taxonomía de eventos 403 vs. 422; implementación y pruebas si se decide auditar. Hoy no hay log dedicado de denegación por autorización ni de validación fallida en flujos Agenda. |
| Consecuencia | Falta traza de denegaciones y validaciones, con riesgo de observabilidad/seguridad/cumplimiento (`31:350`). No demuestra por sí sola una vulnerabilidad ni pérdida de logs de mutación exitosa. |
| Dependencias | Policies, FormRequests, `AuditLogger`, tabla `audit_logs`, vista/consola de auditoría y contrato de seguridad; 403 y 422 son eventos distintos. |
| Recomendación técnica | Aceptar como observación si no era requisito cerrado; si se decide resolver, definir alcance mínimo antes de implementar: cómo se registra cada evento, qué contexto se sanea y qué pruebas lo demuestran. |
| Decisión del propietario | Debe aceptar la ausencia actual o exigir auditoría mínima de 403/422 con alcance y prioridad definidos. |

### C.5 TR-01 — Migraciones y esquema M1-M12 ejecutables en MySQL aislado

| Campo | Contenido |
|---|---|
| Identificador | `TR-01` |
| Definición original | **DEFINICIÓN NO LOCALIZADA** con ID antes del doc 31. Definición canónica (`31:110`): «Migraciones y esquema M1-M12 ejecutables en MySQL aislado». Respaldo original sin ID: «Se creó un entorno MySQL 8.4.13 nuevo y aislado, se ejecutaron M1-M12…, la segunda ejecución quedó limpia» (`14:4`); «Ejecución final completa: M1-M12 en estado Ran» y «Segunda ejecución … Nothing to migrate» (`14:45-46`). |
| Fuente primaria | Definición con ID: `31:110`. Respaldo sin ID: `14-validacion-mysql-etapa-3.1.md:4`, `:45-46`; `09-orden-de-implementacion.md:68-72`; `12-preparacion-tecnica-implementacion.md:543`. Estado final: `39:166`. |
| Estado actual | `PARCIAL EN CORRIDA / DEMOSTRADO HISTÓRICAMENTE` (`39:166`). `up()` e idempotencia histórica demostrados; `down()` y `migrate:fresh` no ejecutados en la corrida final. |
| Evidencia disponible | Estado final de BD QA: 27 tablas y 25 migraciones (`39:187`). Histórico: M1-M12 Ran y segunda corrida `Nothing to migrate` en `mb_barber_agenda31_validation` (`14:45-46`). Política actual de recuperación por copia o migración correctiva hacia adelante (`2026_11_19_000002_normalize_email_columns.php:43-50`). |
| Evidencia faltante | Ejecución de `down()` en BD desechable autorizada, o decisión formal de aceptar la política de irreversibilidad. No hay evidencia de reversión automática completa. |
| Consecuencia | No puede afirmarse reversibilidad automática. Un `migrate:rollback` podría fallar en la migración irreversible o eliminar columnas/índices si se ejecuta sin control (`09:69`; migración citada). No afecta la ejecución `up()` ya demostrada. |
| Dependencias | Protocolo 21, política de respaldos/recuperación, reconciliación de Fase 1.1 y decisión sobre si `09:69` sigue siendo requisito formal. |
| Recomendación técnica | Aceptar la evidencia histórica de `up()`/idempotencia y documentar la recuperación hacia adelante; no ejecutar rollback sin autorización expresa y BD desechable. Si `09:69` se mantiene como obligatorio, se necesita evidencia antes de aceptación formal. |
| Decisión del propietario | Debe aceptar la política de recuperación hacia adelante o exigir prueba de `down()` aislada antes de la aceptación formal. |

## D. Análisis de decisiones y observaciones adicionales

### D.1 R12 — Rendimiento y consultas N+1

**Hechos comprobados**

- R12 fue clasificado originalmente como `RIESGO DE RENDIMIENTO`, prioridad P3, con acción documentar y proponer optimización futura, sin implementar (`17:77`).
- La fórmula `Q(N)=3+3N` se confirmó en la corrida final (`39:135`) y coincide con el patrón de código: tres consultas comunes y tres consultas por barbero (`28:34-41`).
- Métricas vigentes: N=1→6 consultas, 12.89 ms SQL, 20.568 ms PHP; N=5→18, 27.45 ms, 48.905 ms; N=20→63, 108.81 ms, 192.13 ms (`39:129-137`).
- No hay SLA ni umbral definido (`31:167`, `39:137`).
- La optimización batch/preload está documentada como propuesta futura no implementada (`28:50-57`).

**Interpretación técnica**

- No es un defecto funcional: no hay fallo de cálculo, pérdida de datos ni resultado incorrecto atribuido a R12. Es una **limitación de escalabilidad** comprobada.
- El impacto crece linealmente con el número de barberos. Con N=20 ya hay 63 consultas; con N>20 no hay medición. La medición local no permite estimar producción.
- Puede aceptarse como observación para el MVP **solo si el propietario lo decide**, porque el propio marco de aceptación dice que no bloquea «si deuda aceptada» (`31:114`).

**Mediciones necesarias para SLA**

1. Latencia p95/p99 por N y por volumen de slots, no solo totales de una corrida.
2. N>20, múltiples sucursales, multi-servicio, ausencias/citas densas y concurrencia real.
3. Volumen de datos representativo, no solo datos sintéticos pequeños (`28:59-62`).
4. `EXPLAIN/ANALYZE` y evidencia de índices sobre `barber_schedules`, `barber_time_offs` y `appointments`.
5. Tasas de timeout/error bajo carga y decisión numérica del propietario.

**Recomendación**: aceptar como deuda documentada para 3.2; convertir en trabajo obligatorio antes de 3.3/reservación pública, cuando se defina un SLA, o si mediciones reales muestran degradación inaceptable. No optimizar ahora sin umbral que justifique el cambio.

### D.2 Auditoría HTTP 403/422

**Hechos comprobados**

- Hoy se registran mutaciones exitosas de configuración, horarios y ausencias (`27:16-20`; `39:164`).
- `AuditLogger` soporta un campo `result` y saneamiento de contexto, pero en flujos Agenda no se invoca para fallos de validación/autorización (`27:11`, `:14`; `AuditLogger.php:17-44`).
- La validación fallida no crea un log falso de mutación exitosa (`27:28`).
- Auditar 403/422 quedó como decisión abierta en R10 (`17:75`) y sigue pendiente (`27:44`, `39:165`, `39:201`).

**Interpretación**

- 403 es denegación por autorización; 422 es validación fallida. No deben mezclarse en un mismo evento sin distinción.
- No era obligatorio cerrado de 3.2 (`31:104`, `31:174-176`). El riesgo es de trazabilidad/observabilidad, no un nuevo defecto funcional.
- Aceptarlo sin resolver significa que no habrá evidencia centralizada de intentos denegados o formularios inválidos en Agenda.

**Alcance mínimo si se decide resolver**

- Definir eventos separados para denegación 403 y validación 422 en endpoints Agenda.
- Registrar tenant, usuario, acción, módulo, resultado, motivo controlado y contexto saneado.
- Evitar duplicar logs de mutación exitosa.
- Pruebas que distingan 403 de 422 y verifiquen ausencia de secretos en contexto.

**Recomendación**: tratar como decisión del propietario; si no hay requisito de cumplimiento, aceptar como observación y definir el alcance antes de 3.3 si la futura API pública aumenta la superficie de denegaciones.

### D.3 Contrato HTTP para fechas DST ambiguas

**Comportamiento actual comprobado**

- El endpoint de disponibilidad recibe `date` (`Y-m-d`), no datetime local; no expone `dst`, `fold` ni `offset` (`AvailabilityRequest.php:31-37`; `routes/web.php:105`).
- Hora inexistente: se rechaza con 422, error en `date`, mensaje seguro y sin fugas de excepción (`37:33-49`; `AgendaStage32F13DstHttpTest.php:116-128`).
- Hora ambigua: se rechaza; `dst=true` enviado en pruebas se ignora y no selecciona ocurrencia (`AgendaStage32F13DstHttpTest.php:142-178`).
- Selección explícita: existe en dominio (`TenantTimezoneResolver.php:61-64`) pero no está expuesta por HTTP. La rama explícita conserva fragilidad latente no modificada (`37:105`, `38:122`).

**Interpretación**

- La disponibilidad actual no solicita una hora local ambigua: trabaja con fecha y horarios configurados. Por eso el rechazo seguro no bloquea la validación de 3.2.
- El contrato de desambiguación afecta principalmente al futuro flujo de creación de reservaciones públicas/Etapa 3.3 (`31:182-184`, `37:103`, `37:110`).
- No se debe agregar parámetro ni cambiar contrato en este expediente.

**Recomendación**: conservar el contrato conservador para 3.2 y decidir antes de 3.3 si se acepta solo rechazo o se define un mecanismo explícito de ocurrencia.

### D.4 Reintentos, timeout, respuesta perdida y duplicación

**Implementado hoy**

- Existe la tabla `barber_booking_locks` con unicidad tenant/barbero y su modelo (`13:27`; `AgendaSchemaTest.php:167-174`; `BarberBookingLock.php:15`).
- La disponibilidad excluye ocupación existente (`AppointmentAvailabilityService.php:194-208`, `:101-102`).
- No existe `AppointmentBookingService` operativo, ni flujo con `FOR UPDATE`, reintentos 1213/1205, idempotency key o escritura transaccional de reservación (`31:208-210`; búsqueda en `app/` sin resultados para esos mecanismos en flujo Agenda).

**Planeado, no implementado**

- `AppointmentBookingService` con transacción InnoDB, upsert de locks y lock pesimista (`04:51`, `:57-60`).
- Reintentos ante deadlock/lock wait timeout y backoff (`04:81-86`; `12:421-426`).
- Idempotencia futura vía UI/idempotency key (`12:428-430`).
- Conflictos 409 y escritura atómica de cita/servicios/historial/auditoría están en el diseño de 3.3+, no en 3.2 (`12:402-414`; `17:79`).

**Ambigüedad documental**

- `04:82` y `08:43` dicen «máximo 3 reintentos controlados».
- `12:423` dice «3 reintentos totales controlados (1 intento inicial + 2 reintentos, o 3 intentos; fijar definición en código y tests…)».
- `38:28-32` y `39:203` conservan la ambigüedad y la ligan a D-08/3.3. El D-08 canónico del registro de decisiones corresponde a lealtad, no a concurrencia; por eso no debe resolverse aquí.

**Garantías actuales**

- Timeout durante una solicitud: no hay contrato de reintento implementado en reservación.
- Reintento de petición: no hay idempotencia de negocio en 3.2.
- Respuesta perdida tras operación exitosa: no hay mecanismo de recuperación demostrado.
- Duplicación: el diseño reconoce que doble click podría generar citas distintas sin idempotencia (`12:428-430`). La tabla de locks no por sí sola evita duplicación sin el servicio transaccional.

**Recomendación**: no tratar como defecto de 3.2; mantener fuera de alcance y resolver la semántica de reintentos/idempotencia antes de 3.3 o reservación pública.

### D.5 E2E, rollback y suite completa

| Limitación | Riesgo concreto | Validado por otros medios | Prueba adicional que aportaría valor | ¿Bloquea? |
|---|---|---|---|---|
| No se ejecutó suite E2E completa | Fallos de UX/integración en formularios, mensajes, navegación y estados no detectados por PHPUnit/tsc/build (`31:297-299`; `39:204`). | Páginas Inertia, `typecheck`/`build` PASS y suites HTTP backend PASS (`39:74`, `:92-94`). | QA manual/visual estructurado o smoke E2E en BD QA desechable, con pasos/evidencia y sin credenciales. No hay runner en `package.json:5-11`. | No bloquea por sí sola si se acepta como observación; sí bloquea cualquier afirmación de «E2E verificado». |
| No se ejecutó rollback `down()` | No puede afirmarse reversibilidad automática. `migrate:rollback` podría fallar o eliminar estructura (`09:69`; `2026_11_19_000002_normalize_email_columns.php:43-50`). | `up()` e idempotencia históricas (`14:45-46`); estado final 25 migraciones/27 tablas (`39:187`); política de recuperación hacia adelante. | En BD desechable autorizada y con respaldo: aplicar `up()`, ejecutar `down()` por migración reversible, verificar excepción esperada en la irreversible y comprobar recuperación por copia. | Condicional: bloqueante si se mantiene `09:69` como requisito formal; observación si se acepta la política de recuperación. |
| No se ejecutó suite completa del proyecto | Pueden existir regresiones fuera del alcance filtrado; no es válido afirmar PASS global (`31:289`; `39:174`, `:206`). | 24 suites relevantes, 179/179 tests y regresiones seleccionadas en PASS (`39:59-86`). | Suite completa con configuración que apunte a BD QA autorizada y respaldo verificado, registrando BD real, resultados y duración. `phpunit.xml:26-29` apunta a BD protegida, por lo que no debe ejecutarse sin override seguro. | No bloquea la afirmación de corrida relevante; bloquea cualquier afirmación de PASS global si no se ejecuta. Se vuelve bloqueante solo si el propietario lo exige como condición de aceptación. |

## E. Matriz global de clasificación

| Asunto | Categoría | Justificación con evidencia |
|---|---|---|
| FR-14 / contrato DST | **DECISIÓN DEL PROPIETARIO** | `31:90` exige decisión; `39:156` es PARCIAL; `37:103`, `:110` la reservan para producto/3.3. |
| TR-05 / R12 | **DECISIÓN DEL PROPIETARIO** | `31:114` no bloquea «si deuda aceptada»; `39:170` PARCIAL; sin SLA (`31:167`, `39:137`). |
| SR-09 / auditoría 403/422 | **DECISIÓN DEL PROPIETARIO** | `31:104`, `17:75`, `27:11`, `39:165`; no era requisito cerrado. |
| TR-07 / E2E y QA visual | **DECISIÓN DEL PROPIETARIO** | `31:116`, `16:95`, `39:172`, `:204`; solo aceptable si el propietario lo decide. |
| TR-01 / rollback `down()` | **DECISIÓN DEL PROPIETARIO** | `31:235`, `09:69`, `39:166`; se vuelve BLOQUEANTE si se mantiene `09:69` como obligatorio. |
| Suite completa del proyecto | **DECISIÓN DEL PROPIETARIO** | `31:289`, `39:174`, `:206`; define si se exige PASS global o se acepta alcance filtrado. |
| R12 optimización batch/preload | **DEUDA TÉCNICA** | `28:50-57` la propone como futura y requiere autorización; no implementada. |
| Normalización UTF-8/índices documentales | **DEUDA TÉCNICA** | `31:141-145`, `38:113-115`; no altera comportamiento demostrado. |
| Reintentos, timeout, idempotencia y duplicación | **FUERA DE ALCANCE** | `17:79`, `31:208-210`, `39:207`; pertenece a 3.3+ y D-08 queda no evaluado. |
| Etapa 3.3 / reservación pública / transaccionalidad | **FUERA DE ALCANCE** | `39:220-224`; este expediente no la inicia ni autoriza. |
| Evidencia 19/24/25/26 y doc 20 | **ACEPTABLE CON OBSERVACIONES** | `38:23-27`, `39:198`; brecha documental conocida, no nuevo defecto funcional. |
| Contradicciones de README y índice documental | **ACEPTABLE CON OBSERVACIONES** | `38:17-22`, `39:199`; deuda documental, sin evidencia de impacto funcional. |
| D-08, D-15 y D-20 | **NO EVALUADO** | `31:153`, `31:375`, `39:207`; conservan `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`. |
| Aceptación formal/cierre | **DECISIÓN DEL PROPIETARIO** | `39:228-232`; la validación no la otorga. |

**Bloqueantes identificados**: no hay un bloqueante funcional nuevo. Existen decisiones que pueden volverse bloqueantes si el propietario las exige como condición: rollback `down()`, E2E/QA visual, suite completa global, SLA de R12 o auditoría 403/422. La aceptación formal tampoco puede emitirse mientras las decisiones del propietario sigan sin resolverse.

## F. Ruta mínima para avanzar

### F.1 Decisiones que el propietario puede tomar ahora

1. FR-14: conservar rechazo seguro para 3.2 o exigir contrato de desambiguación antes de aceptación.
2. TR-05/R12: aceptar deuda sin SLA o exigir SLA/mediciones adicionales.
3. SR-09: aceptar ausencia de auditoría 403/422 o definir alcance mínimo.
4. TR-07: aceptar limitación E2E/QA visual o exigir evidencia manual/smoke.
5. TR-01: aceptar evidencia histórica `up()` y política de recuperación hacia adelante o exigir prueba de `down()` en BD aislada.
6. Alcance de suite: aceptar corrida relevante 179/179 o exigir suite completa con override seguro.
7. Evidencia documental/contradicciones: aceptar brecha como observación o exigir correcciones documentales.

### F.2 Correcciones documentales necesarias

- Registrar por escrito las decisiones anteriores en un documento de decisiones del propietario.
- Si se aceptan observaciones, hacer explícito cuáles se aceptan con riesgo y cuáles pasan a deuda técnica.
- Si se mantienen contradicciones de README/índice, conservar la declaración de deuda documental ya existente; no reescribir históricos sin autorización.
- No actualizar doc 31/38/39 en esta intervención salvo que el propietario lo solicite expresamente como paso posterior.

### F.3 Trabajo técnico indispensable

- **Ninguno por defecto** si el propietario acepta las observaciones anteriores y no cambia el alcance.
- Solo realizar trabajo técnico si una decisión lo exige:
  - rollback `down()` aislado;
  - QA manual/smoke E2E;
  - suite completa contra BD QA autorizada;
  - auditoría mínima 403/422;
  - SLA y medición ampliada de R12;
  - contrato DST de desambiguación.
- No repetir la validación completa sin una razón técnica concreta: cambio de código, cambio de configuración protegida, nueva evidencia exigida o decisión que modifique criterios.

### F.4 Trabajo que puede pasar a etapa posterior

- Optimización batch/preload de R12.
- Suite E2E automatizada y QA visual exhaustiva.
- Idempotencia, reintentos y transaccionalidad de reservación.
- Contrato DST de desambiguación para reservación pública.
- Normalización documental UTF-8 e índice de documentos.
- Auditoría 403/422 si se acepta como observación.

### F.5 Requisitos antes de comenzar Etapa 3.3

- Decisión formal de aceptación de Etapa 3.2, emitida por el propietario.
- Decisión sobre FR-14/contrato DST.
- Definición de semántica de reintentos y separación correcta de D-08/3.3 en la documentación.
- Decisión sobre R12/SLA si la disponibilidad pública dependerá de él.
- Decisión sobre SR-09 si la API pública requiere traza de 403/422.
- Mantener D-08, D-15 y D-20 como `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN` hasta autorización específica.

## DECISIONES PENDIENTES DEL PROPIETARIO

> Los identificadores `P-01` a `P-10` son propios de este expediente. No representan decisiones aprobadas.

### P-01 — FR-14: contrato DST

| Campo | Contenido |
|---|---|
| Situación actual | Rechazo seguro demostrado; no hay desambiguación HTTP (`39:156`). |
| Opciones reales | (1) Aceptar contrato conservador para 3.2. (2) Exigir contrato de desambiguación antes de aceptación. (3) Diferir decisión a 3.3 condicionando la aceptación. |
| Ventajas/desventajas | (1) No retrasa cierre y es seguro; limita horas ambiguas. (2) Reduce ambigüedad futura; introduce trabajo de API/UI. (3) Evita diseño apresurado; deja riesgo abierto para reservación pública. |
| Recomendación técnica | Opción (1) para 3.2 y opción (3) como condición explícita antes de 3.3. |
| Consecuencia de no decidir | No puede emitirse una aceptación informada sobre FR-14 y queda ambigüedad sobre contrato público. |

### P-02 — TR-05/R12: deuda de rendimiento

| Campo | Contenido |
|---|---|
| Situación actual | N+1 comprobado, sin SLA ni optimización (`39:170`). |
| Opciones reales | (1) Aceptar como deuda documentada. (2) Definir SLA y medir antes de aceptar. (3) Autorizar optimización futura ya. |
| Ventajas/desventajas | (1) Cierra sin cambio de código; asume riesgo de escala. (2) Hace explícito el umbral; retrasa decisión. (3) Reduce riesgo de escala; introduce cambio técnico no necesario hoy. |
| Recomendación técnica | Opción (1), con activación automática de revisión antes de 3.3 o cuando exista carga real. |
| Consecuencia de no decidir | No hay criterio para saber si R12 es aceptable ni cuándo debe resolverse. |

### P-03 — SR-09: auditoría 403/422

| Campo | Contenido |
|---|---|
| Situación actual | Mutaciones exitosas auditadas; denegaciones/validaciones no (`39:164-165`). |
| Opciones reales | (1) Aceptar como observación. (2) Exigir alcance mínimo de auditoría 403/422. (3) Diferir a 3.3 por superficie pública. |
| Ventajas/desventajas | (1) Sin cambio; pérdida de traza de intentos fallidos. (2) Mejora observabilidad; amplía alcance. (3) Prioriza por riesgo futuro; deja brecha actual. |
| Recomendación técnica | Opción (1) si no hay requisito de cumplimiento; opción (3) como condición previa a reservación pública. |
| Consecuencia de no decidir | No hay posición formal sobre riesgo de seguridad/observabilidad. |

### P-04 — TR-07: E2E y QA visual

| Campo | Contenido |
|---|---|
| Situación actual | Backend y build verificados; E2E/QA visual no (`39:172`, `:204`). |
| Opciones reales | (1) Aceptar como observación. (2) Exigir smoke QA manual antes de aceptación. (3) Autorizar suite E2E automatizada. |
| Ventajas/desventajas | (1) Evita trabajo innecesario; no afirma UI verificada. (2) Aporta evidencia de UX sin construir infraestructura. (3) Mayor cobertura; costo y plazo mayores. |
| Recomendación técnica | Opción (2) si la UI será usada pronto; si no, opción (1) con condición antes de 3.3. |
| Consecuencia de no decidir | La aceptación podría incluir una UI no verificada visualmente sin declaración explícita. |

### P-05 — TR-01: rollback `down()`

| Campo | Contenido |
|---|---|
| Situación actual | `up()`/idempotencia históricos; `down()` no ejecutado y migración irreversible documentada (`39:166`; migración `000002`). |
| Opciones reales | (1) Aceptar política de recuperación hacia adelante. (2) Exigir prueba de `down()` en BD aislada. (3) Declarar que `09:69` no aplica a esta entrega. |
| Ventajas/desventajas | (1) Coherente con política actual; no prueba reversión. (2) Da evidencia concreta; requiere BD desechable y respaldo. (3) Simplifica cierre; debe documentarse como excepción formal. |
| Recomendación técnica | Opción (1) o (3) con declaración explícita; opción (2) solo si se mantiene `09:69` como obligatorio. |
| Consecuencia de no decidir | Queda ambigüedad sobre si la falta de reversibilidad probada bloquea la aceptación. |

### P-06 — Suite completa del proyecto

| Campo | Contenido |
|---|---|
| Situación actual | Corrida relevante 179/179 PASS; suite global no ejecutada (`39:174`, `:206`). |
| Opciones reales | (1) Aceptar alcance filtrado. (2) Exigir suite completa con BD QA autorizada y override seguro. |
| Ventajas/desventajas | (1) Evita repetir trabajo validado; no afirma PASS global. (2) Detecta regresiones externas; requiere respaldo, configuración segura y tiempo adicional. |
| Recomendación técnica | Opción (1), salvo cambio de código fuera de alcance o decisión formal de exigir PASS global. |
| Consecuencia de no decidir | No queda claro si la aceptación cubre solo Etapa 3.2 o toda la aplicación. |

### P-07 — Evidencia documental no primaria

| Campo | Contenido |
|---|---|
| Situación actual | Doc 19 ausente; docs 24/25/26 reconstruidos; doc 20 reconstrucción (`38:23-27`, `39:198`). |
| Opciones reales | (1) Aceptar brecha con declaración de riesgo. (2) Exigir originales externos. (3) Condicionar aceptación hasta recuperarlos. |
| Ventajas/desventajas | (1) Cierra con trazabilidad actual; pérdida histórica permanente. (2) Mejora auditoría; depende de fuentes externas. (3) Máxima rigorosidad; puede retrasar indefinidamente. |
| Recomendación técnica | Opción (1), apoyada en la corrida final como evidencia actual, salvo que exista obligación de auditoría histórica. |
| Consecuencia de no decidir | La aceptación no define qué valor se da a la evidencia no recuperable. |

### P-08 — Contradicciones documentales

| Campo | Contenido |
|---|---|
| Situación actual | README de Etapa 3 y raíz conservan estados/versiones/listas desactualizados (`38:17-22`; `39:199`). |
| Opciones reales | (1) Aceptar como deuda documental. (2) Autorizar corrección documental posterior separada. (3) Exigir corrección antes de aceptar. |
| Ventajas/desventajas | (1) No altera comportamiento; deja ruido documental. (2) Mejora claridad sin tocar históricos. (3) Ordena expediente; retrasa cierre por trabajo no funcional. |
| Recomendación técnica | Opción (2) como tarea posterior separada; no mezclar con aceptación técnica. |
| Consecuencia de no decidir | El expediente queda conviviendo con documentación contradictoria sin plan de corrección. |

### P-09 — Reintentos, timeout e idempotencia

| Campo | Contenido |
|---|---|
| Situación actual | No implementado en 3.2; pertenece a 3.3+ (`17:79`, `31:208-210`). Existe ambigüedad «3 reintentos» vs. «3 intentos totales» (`38:28-32`). |
| Opciones reales | (1) Confirmar que queda fuera de 3.2 y fijar la semántica antes de 3.3. (2) Exigir resolución documental ahora sin implementación. (3) Autorizar diseño/implementación anticipada. |
| Ventajas/desventajas | (1) Respeta alcance; deja decisiones futuras. (2) Reduce ambigüedad sin código; trabajo documental. (3) Prepara 3.3; adelanta cambio no autorizado. |
| Recomendación técnica | Opción (2) como aclaración documental y (1) para alcance; no implementar en 3.2. |
| Consecuencia de no decidir | La ambigüedad seguirá ligada incorrectamente a D-08 y aparecerá nuevamente en 3.3. |

### P-10 — Aceptación formal y Etapa 3.3

| Campo | Contenido |
|---|---|
| Situación actual | Validación final aprobada con observaciones; aceptación no emitida; 3.3 no autorizada (`39:228-232`). |
| Opciones reales | (1) Emitir aceptación formal con observaciones documentadas. (2) Condicionar aceptación a decisiones P-01..P-09. (3) No aceptar y solicitar trabajo adicional. |
| Ventajas/desventajas | (1) Cierra técnicamente con riesgo conocido. (2) Alinea cierre con decisiones explícitas. (3) Máxima cautela; puede implicar trabajo innecesario si ya se aceptó evidencia actual. |
| Recomendación técnica | Opción (2) después de que el propietario responda P-01..P-09. Etapa 3.3 debe autorizarse en documento separado. |
| Consecuencia de no decidir | Etapa 3.2 permanece técnicamente validada pero formalmente no aceptada; 3.3 permanece detenida. |
