# 41 — Matriz ejecutiva de decisiones del propietario

## A. Propósito y límites

- **Fecha**: 24/11/2026.
- **Objetivo**: permitir que el propietario responda `P-01` a `P-10` sin volver a leer los informes técnicos completos.
- **Estado técnico de partida**: [39 — Validación final consolidada](39-validacion-final-etapa-3.2.md), dictamen **VALIDACIÓN FINAL APROBADA — PREPARADA PARA ACEPTACIÓN FORMAL CON OBSERVACIONES** (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:228`).
- **No hace este documento**: no acepta Etapa 3.2, no autoriza Etapa 3.3, no aprueba criterios parciales o pendientes, no ejecuta pruebas, no modifica código, migraciones, pruebas, configuración, respaldos ni bases de datos.
- **Verificación aplicada**: las opciones y recomendaciones del expediente 40 se contrastaron con los documentos 31, 38, 39 y fuentes primarias. No se reproducen tres imprecisiones del expediente 40: rollback no es bloqueante por defecto; la evidencia documental sí exige disposición formal; y la ambigüedad de reintentos se cita en `39:203`, no en `39:207`.
- **Convención**: «Sí, como pronunciamiento» significa que el propietario debe pronunciarse, pero no que exista un defecto técnico que impida la aceptación.

## B. Panorama ejecutivo

- No hay un defecto funcional nuevo demostrado que obligue a reabrir la implementación (`docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:126`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:230`).
- La corrida final ya se ejecutó: 24 suites relevantes, 179/179 pruebas, 883 assertions, 0 fallos, 0 errores, 0 omitidas (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:86`).
- Quedan **condiciones formales de decisión**, no una nueva ronda de validación: evidencia documental no primaria, observaciones abiertas y aceptación exprés (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:135-137`; `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:127-134`).
- D-08, D-15 y D-20 permanecen sin evaluar y no se resuelven aquí (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:207`).
- Etapa 3.3 sigue detenida; requiere aceptación formal de 3.2 y autorización expresa separada (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:355`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:232`).

## C. Revisión especial obligatoria

### C.1 D-08, D-15 y D-20

| Asunto | Qué representan realmente | Definición y estado | Dependencias previas | Relación directa con aceptación 3.2 | ¿Pueden diferirse? |
|---|---|---|---|---|---|
| D-08 | Lealtad: devengo, vencimiento y redondeo. Base híbrida ya aprobada; falta vigencia y operación. | Registro pendiente: `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:950`. Detalle: `docs/fase-0.6.1/04-propuesta-de-resolucion.md:157-173`. | D-05, D-07 y D-20 (`docs/fase-0.6.1/04-propuesta-de-resolucion.md:171`). | No directa. Se conserva como `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN` (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:153`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:207`). | Sí, para 3.2. No puede diferirse al implementar consolidación de lealtad. |
| D-15 | Cuenta de cliente multi-tenant: una cuenta global, perfiles independientes por tenant, selección explícita de barbería y aislamiento operativo. | Registro pendiente: `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:956`. Detalle: `docs/fase-0.6.1/04-propuesta-de-resolucion.md:286-299`. | D-14, D-07 y D-19 (`docs/fase-0.6.1/04-propuesta-de-resolucion.md:297`). | No directa. El doc 38 la lista como condición formal pendiente (`docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:132`), mientras el doc 31 indica que no debe resolverse para completar la aceptación de 3.2 (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:153`). | Sí, para 3.2. No puede diferirse al implementar portal multi-tenant o vinculación de cuentas. |
| D-20 | Retención y PII: marco validado legalmente, conservación de finanzas/auditoría, anonimización operativa, `legal_hold` y exportación previa. | Registro pendiente: `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:959`. Condición externa: `:965`. Detalle: `docs/fase-0.6.1/04-propuesta-de-resolucion.md:377-391`. | D-14, D-15 y D-19 (`docs/fase-0.6.1/04-propuesta-de-resolucion.md:389`). | No directa para la funcionalidad 3.2 de agenda. Sí es obligatoria antes de operar con datos reales. | Sí, para 3.2 y entornos QA. No puede diferirse antes de producción con datos reales. |

- D-14 aprobada queda sujeta a D-08, D-15 y D-20 para consolidación de lealtad, cuentas globales y retención (`docs/fase-0.6.2/02-decisiones-aprobadas.md:454-478`, `:502-508`).
- Ninguna recomendación convierte una decisión pendiente en aprobada; se requiere respuesta expresa del propietario y, cuando aplique, validación externa (`docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:969-971`).
- Advertencia de trazabilidad: los documentos 38 y 39 asocian la ambigüedad de reintentos con `D-08` (`docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:28-32`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:203`), pero el D-08 canónico es lealtad, no concurrencia. Este documento mantiene ambos asuntos separados.

### C.2 Ambigüedad «3 reintentos» frente a «3 intentos»

| Aspecto | Hallazgo |
|---|---|
| Diferencia funcional | «3 reintentos» = 1 intento inicial + 3 reintentos, hasta 4 ejecuciones. «3 intentos totales» = 1 intento inicial + 2 reintentos, hasta 3 ejecuciones (`docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:423`). |
| Documentos con «3 reintentos» | `docs/etapa-3/agenda-reservaciones/04-disponibilidad-y-concurrencia.md:82`; `docs/etapa-3/agenda-reservaciones/08-plan-de-pruebas-y-aceptacion.md:43`; `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md:15`, `:37`; `docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:439`, `:551`, `:623`. |
| Documentos con «3 intentos totales» | `docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:423`; `docs/fase-0.6.2/04-impacto-arquitectonico.md:226-233`. |
| Regla implementada | No existe regla operativa de reintentos para escritura de reservaciones en Etapa 3.2. Las rutas expuestas son configuración y disponibilidad (`routes/web.php:90-105`); el servicio de disponibilidad solo lee ocupación (`app/Services/Agenda/AppointmentAvailabilityService.php:194-208`); el modelo de locks es estructura de datos (`app/Models/BarberBookingLock.php:11-23`); la transacción pertenece a 3.3 (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:208-210`). |
| Recomendación de lenguaje | Documentar: «Máximo 3 intentos totales por operación: 1 intento inicial + 2 reintentos. Las menciones a “3 reintentos” son redacción ambigua; la semántica operativa se fijará en código y pruebas en 3.3». No cambia política ni código. |
| Registro de la ambigüedad | `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:28-32`, `:119`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:203`. |

### C.3 Criterios FR/SR/TR que requieren pronunciamiento

> Ninguno de los estados `PENDIENTE`, `PARCIAL`, `DOCUMENTADO — SIN IMPLEMENTACIÓN` ni `NO EVALUADA` se declara aprobado. Para los cinco identificadores con ID canónico en el doc 31, la definición original anterior al doc 31 se registra como `DEFINICIÓN NO LOCALIZADA`; las filas indican el respaldo técnico sin ID.

| Criterio | Definición con ID y respaldo original | Evidencia real | Estado comprobado | ¿Obligatorio para aceptar 3.2? | Recomendación |
|---|---|---|---|---|---|
| FR-14 | ID canónico en `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:90`. Antes del doc 31 no se localizó el ID; respaldo sin ID en `docs/etapa-3/agenda-reservaciones/02-alcance-y-reglas-de-negocio.md:54-55`, `docs/etapa-3/agenda-reservaciones/04-disponibilidad-y-concurrencia.md:36-38`, `docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:461-462`. | `app/Http/Requests/App/Availability/AvailabilityRequest.php:31-37` no expone `dst`, `fold` ni `offset`; `app/Services/Agenda/AppointmentAvailabilityService.php:249-258` convierte DST inválido en 422 seguro; `tests/Feature/Agenda/AgendaStage32F13DstHttpTest.php:116-128`, `:142-178`. | `PENDIENTE — RECHAZO SEGURO DEMOSTRADO` (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:156`). | No, si el propietario acepta el contrato conservador (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:90`, `:140`). | Documentar como observación aceptada; decidir desambiguación antes de reservación pública/3.3. |
| TR-05 | ID canónico en `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:114`. Respaldo sin ID: R12 en `docs/etapa-3/agenda-reservaciones/17-plan-remediacion-etapa-3.2.md:77`. | `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:129-137`; `docs/etapa-3/agenda-reservaciones/28-remediacion-bloque-h-rendimiento.md:25-41`, `:47-50`; `tests/Feature/Agenda/AgendaStage32BlockHPerformanceTest.php:150-155` no afirma umbral de latencia. | `PARCIAL` (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:170`). | No, si se acepta como deuda (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:114`, `:168`). | Documentar deuda; no optimizar sin SLA o autorización. |
| TR-07 | ID canónico en `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:116`. Respaldo sin ID en `docs/etapa-3/agenda-reservaciones/05-arquitectura-backend.md:63-71`, `docs/etapa-3/agenda-reservaciones/06-arquitectura-frontend.md:4`, `docs/etapa-3/agenda-reservaciones/08-plan-de-pruebas-y-aceptacion.md:8`, `docs/etapa-3/agenda-reservaciones/16-auditoria-final-etapa-3.2.md:93-95`. | Mensajes backend en español (`app/Services/Agenda/AppointmentAvailabilityService.php:241`, `:244`, `:255`, `:263`); typecheck/build (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:92-94`); sin runner E2E (`package.json:5-11`). | `PARCIAL` (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:172`). | No, si se acepta la limitación de E2E/QA visual. | Documentar observación; QA manual/smoke solo si el propietario lo exige o antes de UI pública. |
| SR-09 | ID canónico en `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:104`. Respaldo sin ID en `docs/etapa-3/agenda-reservaciones/17-plan-remediacion-etapa-3.2.md:75`, `docs/etapa-3/agenda-reservaciones/27-remediacion-bloque-g-auditoria-mutaciones.md:11`, `:44`, `docs/etapa-3/agenda-reservaciones/29-reconciliacion-final-r13-etapa-3.2.md:96`. | `app/Support/AuditLogger.php:17-45` permite `result` y contexto saneado; `tests/Feature/Agenda/AgendaStage32BlockGAuditTest.php:96-107` demuestra que un fallo de validación no crea log falso de éxito; mutaciones exitosas auditadas (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:164`). | `PENDIENTE POR DECISIÓN` (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:165`). | No, si se acepta como observación (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:104`, `:174-176`). | Documentar brecha de trazabilidad; definir alcance antes de API pública solo si se requiere. |
| TR-01 | ID canónico en `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:110`. Respaldo sin ID en `docs/etapa-3/agenda-reservaciones/14-validacion-mysql-etapa-3.1.md:4`, `:45-46`, `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md:68-72`, `docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:543`. | 27 tablas y 25 migraciones (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:187`); `down()` lanza excepción antes de cambios (`database/migrations/2026_11_19_000002_normalize_email_columns.php:43-50`). | `PARCIAL EN CORRIDA / DEMOSTRADO HISTÓRICAMENTE` (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:166`). | No según `31:110`; sí si el propietario mantiene `09:69` como requisito formal. | Aceptar `up()` histórico y recuperación hacia adelante, o exigir prueba aislada de `down()`. |

### C.4 R12 y rendimiento

- **Funcionamiento correcto**: no hay fallo de cálculo ni resultado incorrecto atribuido a R12; FR-12 queda demostrado con R12 (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:154`).
- **Escalabilidad**: N+1 comprobado, `Q(N) = 3 + 3N`; con N=20 hay 63 consultas, 108.81 ms SQL y 192.13 ms PHP (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:129-135`; `docs/etapa-3/agenda-reservaciones/28-remediacion-bloque-h-rendimiento.md:34-41`, `:47-49`).
- **SLA**: no hay umbral definido; el harness no afirma límite de latencia (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:167`; `tests/Feature/Agenda/AgendaStage32BlockHPerformanceTest.php:150-155`).
- **Optimización futura**: batch/preload es opcional y requiere autorización (`docs/etapa-3/agenda-reservaciones/28-remediacion-bloque-h-rendimiento.md:50-57`; `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:143`, `:166-168`).
- **Conclusión**: las métricas no justifican bloquear la aceptación por sí mismas; justifican deuda documentada. Bloquearía solo si el propietario define un SLA o exige evidencia con carga representativa.

### C.5 Auditoría 403/422

- 403 es denegación por autorización; 422 es validación de entrada inválida (`docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:32-38`).
- Hoy se registran mutaciones exitosas de Agenda; no hay eventos dedicados para denegaciones o validaciones fallidas (`docs/etapa-3/agenda-reservaciones/27-remediacion-bloque-g-auditoria-mutaciones.md:11`, `:16-31`, `:44`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:164-165`, `:201`).
- No es un requisito cerrado incumplido: el doc 31 dice que no bloquea si el propietario lo acepta como observación (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:104`, `:174-176`).
- Clasificación correcta: brecha de trazabilidad/observabilidad, con posible relevancia de seguridad si el propietario la exige (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:350`). No prueba por sí sola una vulnerabilidad ni pérdida de logs de mutación exitosa.

### C.6 DST

- La disponibilidad HTTP recibe `date`, no datetime local ambiguo, y no expone `dst`, `fold` ni `offset` (`app/Http/Requests/App/Availability/AvailabilityRequest.php:31-37`; `docs/etapa-3/agenda-reservaciones/37-remediacion-f13-dst-http.md:27-31`).
- El dominio sí permite selección explícita, pero el HTTP no la usa (`app/Services/Agenda/TenantTimezoneResolver.php:56-64`).
- F-13 convierte horas inexistentes/ambiguas en 422 seguras, sin trazas ni nombres internos (`app/Services/Agenda/AppointmentAvailabilityService.php:249-258`; `tests/Feature/Agenda/AgendaStage32F13DstHttpTest.php:116-128`, `:142-178`).
- Es suficiente para la disponibilidad de 3.2 si se acepta el contrato conservador (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:90`, `:140`, `:182-184`, `:351`).
- Antes de crear reservaciones en 3.3 debe decidirse si se requiere selección explícita de ocurrencia y, de ser así, definir parámetro/flag, semántica, respuesta y UI (`docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:461-463`; `docs/etapa-3/agenda-reservaciones/37-remediacion-f13-dst-http.md:103`, `:105`, `:110`). No se modifica el contrato HTTP en este documento.

### C.7 E2E, rollback y suite global

| Validación | Valor real | Efecto de su ausencia |
|---|---|---|
| E2E / QA visual | Detecta defectos de formularios, mensajes, navegación y estados vacíos/errores no cubiertos por PHPUnit, typecheck o build (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:297-299`; `docs/etapa-3/agenda-reservaciones/16-auditoria-final-etapa-3.2.md:93-95`). | No bloquea por sí sola si se acepta como observación; impide afirmar «E2E verificado» (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:172`, `:204`). |
| `down()` de migraciones | Prueba reversibilidad en BD desechable autorizada (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:226-235`; `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md:68-72`). | No ejecutada (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:166`, `:205`). La migración irreversible lanza excepción antes de cambios y la recuperación es por copia o migración correctiva (`database/migrations/2026_11_19_000002_normalize_email_columns.php:43-50`). No bloquea salvo que se mantenga `09:69` como requisito. |
| Suite completa del proyecto | Detecta regresiones fuera del alcance filtrado; la corrida real cubre 179 pruebas relevantes (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:59-86`). | No ejecutada (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:289`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:174`, `:206`). No invalida el PASS por alcance, pero impide afirmar PASS global. `phpunit.xml:26-29` apunta a BD protegida. |

## D. Decisiones P-01 a P-10

### P-01 — FR-14: contrato HTTP DST

| Campo | Contenido |
|---|---|
| Identificador | `P-01` |
| Tema | `FR-14`: rechazo DST seguro versus desambiguación HTTP explícita. |
| Situación actual comprobada | Horas inexistentes y ambiguas se rechazan con 422 en `date`, sin exponer excepciones; no hay parámetros `dst`, `fold` ni `offset` (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:156`; `tests/Feature/Agenda/AgendaStage32F13DstHttpTest.php:116-128`, `:142-178`). |
| Qué necesita decidir el propietario | Si para Etapa 3.2 acepta el contrato conservador o prefiere rediseñarlo ahora; y si la desambiguación se define antes de 3.3. |
| Opciones disponibles | (1) Aceptar contrato actual. (2) Definir antes de 3.3. (3) Rediseñar ahora (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:351`). |
| Ventajas y desventajas | (1) Cierra sin cambio de contrato y es seguro; rechaza horas ambiguas. (2) Evita decidir sin flujo público; deja una condición para 3.3. (3) Permite aceptar una ocurrencia; amplía API, UI y pruebas sin evidencia de necesidad en 3.2. |
| Recomendación técnica | (1) para 3.2 y (2) como condición antes de reservación pública. |
| Consecuencia de aceptar la recomendación | Observación documentada; FR-14 sigue `PENDIENTE — RECHAZO SEGURO DEMOSTRADO`, no `DEMOSTRADO`. |
| Consecuencia de posponer | El comportamiento seguro sigue vigente, pero 3.3 no tendrá contrato definido para datetime local ambiguo. |
| ¿Afecta la aceptación formal de 3.2? | No técnicamente; sí requiere pronunciamiento expreso (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:137`, `:351`). |
| ¿Afecta alcance o preparación de 3.3? | Sí: la creación pública de reservaciones puede necesitar selección explícita (`docs/etapa-3/agenda-reservaciones/37-remediacion-f13-dst-http.md:110`). |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:90`, `:140`, `:182-184`, `:351`; `docs/etapa-3/agenda-reservaciones/37-remediacion-f13-dst-http.md:103`, `:110`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:156`. |

### P-02 — TR-05 / R12: deuda de rendimiento

| Campo | Contenido |
|---|---|
| Identificador | `P-02` |
| Tema | `TR-05`: N+1 de disponibilidad sin SLA. |
| Situación actual comprobada | `Q(N) = 3 + 3N`; N=20 produce 63 consultas; no hay umbral ni medición con carga representativa (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:129-137`). |
| Qué necesita decidir el propietario | Si acepta R12 como deuda conocida, autoriza optimización futura o condiciona el cierre a nuevas mediciones. |
| Opciones disponibles | (1) Aceptar deuda. (2) Autorizar batch/preload. (3) Condicionar cierre (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:349`). |
| Ventajas y desventajas | (1) Evita cambio prematuro; asume riesgo de escala. (2) Reduce riesgo futuro; introduce cambio no autorizado en 3.2. (3) Fuerza evidencia adicional; retrasa decisión sin SLA definido. |
| Recomendación técnica | (1), con revisión futura si aparece carga real o se prepara reservación pública. |
| Consecuencia de aceptar la recomendación | R12 queda `DOCUMENTADO — SIN IMPLEMENTACIÓN`; TR-05 permanece `PARCIAL`, no aprobado. |
| Consecuencia de posponer | No hay criterio objetivo para decidir cuándo optimizar. |
| ¿Afecta la aceptación formal de 3.2? | No si se acepta como deuda (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:114`, `:168`). |
| ¿Afecta alcance o preparación de 3.3? | Condicionalmente, si la disponibilidad pública dependerá de él. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/17-plan-remediacion-etapa-3.2.md:77`; `docs/etapa-3/agenda-reservaciones/28-remediacion-bloque-h-rendimiento.md:47-57`; `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:114`, `:143`, `:166-168`, `:349`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:170`. |

### P-03 — SR-09: auditoría de respuestas 403/422

| Campo | Contenido |
|---|---|
| Identificador | `P-03` |
| Tema | Existencia o no de traza de denegaciones y validaciones fallidas. |
| Situación actual comprobada | Mutaciones exitosas sí se auditan; no hay eventos dedicados para 403 ni 422 en flujos Agenda (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:164-165`; `docs/etapa-3/agenda-reservaciones/27-remediacion-bloque-g-auditoria-mutaciones.md:11`, `:44`). |
| Qué necesita decidir el propietario | Si acepta la brecha como observación, define implementación futura o bloquea. |
| Opciones disponibles | (1) Aceptar estado actual. (2) Decidir implementación futura. (3) Bloquear (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:350`). |
| Ventajas y desventajas | (1) Sin cambio; pérdida de traza de intentos fallidos. (2) Mejora observabilidad; requiere definir eventos 403 y 422 por separado. (3) Máxima cautela; convierte una brecha de trazabilidad en condición de cierre. |
| Recomendación técnica | (1) para 3.2 y (2) solo si una futura API pública requiere traza. |
| Consecuencia de aceptar la recomendación | SR-09 permanece `PENDIENTE POR DECISIÓN`; se documenta como riesgo de trazabilidad/observabilidad. |
| Consecuencia de posponer | Aumenta la superficie sin traza de denegaciones/validaciones. |
| ¿Afecta la aceptación formal de 3.2? | No si se acepta como observación (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:104`, `:174-176`). |
| ¿Afecta alcance o preparación de 3.3? | Condicionalmente, si la API pública requiere traza de seguridad. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:104`, `:139`, `:148`, `:170-176`, `:350`; `docs/etapa-3/agenda-reservaciones/27-remediacion-bloque-g-auditoria-mutaciones.md:11`, `:16-31`, `:44`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:165`, `:201`. |

### P-04 — TR-07: E2E y QA visual

| Campo | Contenido |
|---|---|
| Identificador | `P-04` |
| Tema | Alcance de verificación de frontend y mensajes en español. |
| Situación actual comprobada | Backend, typecheck y build verificados; no hay E2E ni QA visual exhaustivo (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:172`, `:204`; `package.json:5-11`). |
| Qué necesita decidir el propietario | Si acepta la limitación, exige QA manual como condición o programa QA estructural posterior. |
| Opciones disponibles | (1) Aceptar como observación/deuda. (2) Condicionar a QA manual/visual. (3) Programar QA manual/estructural en futura etapa de UI o hardened QA (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:144`). |
| Ventajas y desventajas | (1) Cierra sin trabajo adicional; no afirma UI verificada. (2) Aporta evidencia de UX; retrasa cierre. (3) Evita infraestructura E2E; deja riesgo de UI sin verificar hasta etapa posterior. |
| Recomendación técnica | (1) con (3) como trabajo posterior; (2) solo si la UI se usará de inmediato. |
| Consecuencia de aceptar la recomendación | TR-07 sigue `PARCIAL`; se prohíbe afirmar «E2E verificado». |
| Consecuencia de posponer | Pueden aparecer defectos de UX o mensajes no detectados por pruebas backend. |
| ¿Afecta la aceptación formal de 3.2? | No si se acepta como observación; sí requiere pronunciamiento (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:137`). |
| ¿Afecta alcance o preparación de 3.3? | No como compuerta formal; sí como mejora de calidad si hay UI pública. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/16-auditoria-final-etapa-3.2.md:93-95`; `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:116`, `:144`, `:297-299`, `:366`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:172`, `:204`; `package.json:5-11`. |

### P-05 — TR-01: rollback `down()` y recuperación

| Campo | Contenido |
|---|---|
| Identificador | `P-05` |
| Tema | Cobertura de reversión automática de migraciones. |
| Situación actual comprobada | `up()` e idempotencia históricos demostrados; `down()` no ejecutado; la migración irreversible lanza excepción antes de cambios (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:166`, `:205`; `database/migrations/2026_11_19_000002_normalize_email_columns.php:43-50`). |
| Qué necesita decidir el propietario | Si acepta la política de recuperación hacia adelante o exige evidencia aislada de `down()`. |
| Opciones disponibles | (1) Aceptar evidencia histórica de `up()` y recuperación hacia adelante. (2) Exigir prueba de `down()` en BD desechable. (3) Declarar que `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md:69` no aplica a esta entrega. |
| Ventajas y desventajas | (1) Coherente con la migración actual; no prueba reversión. (2) Aporta evidencia concreta; requiere autorización, respaldo y BD desechable. (3) Simplifica cierre; debe quedar como excepción formal. |
| Recomendación técnica | (1), o (3) con declaración explícita; (2) solo si el propietario mantiene `09:69` como requisito. |
| Consecuencia de aceptar la recomendación | No se afirma reversibilidad automática; la recuperación queda documentada por copia o migración correctiva. |
| Consecuencia de posponer | Permanece ambigüedad sobre si la falta de prueba de `down()` es condición de cierre. |
| ¿Afecta la aceptación formal de 3.2? | No según `31:110` y `39:166`; sí si el propietario exige `09:69`. |
| ¿Afecta alcance o preparación de 3.3? | No. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md:68-72`; `docs/etapa-3/agenda-reservaciones/14-validacion-mysql-etapa-3.1.md:45-46`; `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:110`, `:235`, `:322`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:166`, `:205`; `database/migrations/2026_11_19_000002_normalize_email_columns.php:43-50`. |

### P-06 — Suite completa del proyecto

| Campo | Contenido |
|---|---|
| Identificador | `P-06` |
| Tema | Alcance de la afirmación de pruebas: corrida relevante frente a PASS global. |
| Situación actual comprobada | 24 suites relevantes pasaron; la suite completa no se ejecutó (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:86`, `:174`, `:206`). |
| Qué necesita decidir el propietario | Si acepta el alcance filtrado o exige suite completa con configuración segura. |
| Opciones disponibles | (1) Aceptar la corrida relevante. (2) Exigir suite completa con BD QA autorizada y override seguro (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:353`). |
| Ventajas y desventajas | (1) Evita repetir trabajo válido; no afirma PASS global. (2) Detecta regresiones externas; requiere respaldo, configuración segura y tiempo adicional. |
| Recomendación técnica | (1), salvo cambio de código o decisión formal de exigir PASS global. |
| Consecuencia de aceptar la recomendación | La aceptación cubre el alcance de Etapa 3.2; no cubre toda la aplicación. |
| Consecuencia de posponer | Queda ambigüedad sobre qué alcance se está aceptando. |
| ¿Afecta la aceptación formal de 3.2? | No por sí sola (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:174`); sí si el propietario la exige. |
| ¿Afecta alcance o preparación de 3.3? | No, salvo que se modifique código antes de 3.3. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:289`, `:353`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:59-86`, `:174`, `:206`; `phpunit.xml:26-29`. |

### P-07 — Evidencia documental no primaria

| Campo | Contenido |
|---|---|
| Identificador | `P-07` |
| Tema | Disposición formal de evidencia histórica no recuperable. |
| Situación actual comprobada | Doc 19 ausente; docs 24, 25 y 26 reconstruidos; doc 20 reconstrucción (`docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:23-27`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:198`). |
| Qué necesita decidir el propietario | Aceptar la brecha, aportar originales o no aceptar/condicionar. |
| Opciones disponibles | (1) Aceptar la brecha con declaración explícita y la corrida final como evidencia actual. (2) Buscar/aportar originales o registros externos. (3) No aceptar hasta recuperarlos (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:136`, `:190`, `:348`, `:352`; `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:129`). |
| Ventajas y desventajas | (1) Cierra con trazabilidad actual; pérdida histórica irreversible. (2) Mejora auditoría; depende de fuentes externas. (3) Rigor máximo; puede retrasar indefinidamente. |
| Recomendación técnica | (1), apoyada en la corrida final verificada, salvo obligación de auditoría histórica. |
| Consecuencia de aceptar la recomendación | Se formaliza excepción documental con riesgo residual conocido; no se afirma PASS histórico como evidencia primaria. |
| Consecuencia de posponer | La aceptación formal no puede emitirse mientras falte la disposición (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:136`). |
| ¿Afecta la aceptación formal de 3.2? | Sí: disposición formal pendiente. |
| ¿Afecta alcance o preparación de 3.3? | Solo indirectamente, por la aceptación de 3.2. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:136`, `:186-190`, `:348`, `:352`, `:372`; `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:23-27`, `:129`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:198`. |

### P-08 — Contradicciones documentales

| Campo | Contenido |
|---|---|
| Identificador | `P-08` |
| Tema | README desactualizado e índice documental incompleto. |
| Situación actual comprobada | README conserva estados de diseño y no lista documentos 36-39; no afecta comportamiento (`docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:17-22`, `:112-113`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:199`). |
| Qué necesita decidir el propietario | Aceptar deuda documental, autorizar corrección separada o exigir corrección previa. |
| Opciones disponibles | (1) Aceptar como deuda documental. (2) Autorizar corrección documental posterior separada. (3) Exigir corrección antes de aceptar. |
| Ventajas y desventajas | (1) No altera funcionalidad; deja ruido documental. (2) Mejora claridad sin tocar históricos. (3) Ordena el expediente; retrasa cierre por trabajo no funcional. |
| Recomendación técnica | (2) como tarea separada posterior; no mezclar con la aceptación técnica. |
| Consecuencia de aceptar la recomendación | Las contradicciones quedan registradas como deuda documental. |
| Consecuencia de posponer | El expediente convive con documentación obsoleta sin plan de corrección. |
| ¿Afecta la aceptación formal de 3.2? | No. |
| ¿Afecta alcance o preparación de 3.3? | No. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:141-145`; `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:17-22`, `:112-113`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:199`. |

### P-09 — Reintentos, timeout e idempotencia

| Campo | Contenido |
|---|---|
| Identificador | `P-09` |
| Tema | Ambigüedad «3 reintentos» frente a «3 intentos totales» y alcance 3.3. |
| Situación actual comprobada | No hay regla implementada en 3.2; la escritura transaccional pertenece a 3.3 y la documentación usa dos redacciones (`docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:28-32`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:203`). |
| Qué necesita decidir el propietario | Si confirma fuera de alcance 3.2, fija la redacción ahora o defiere la definición a 3.3. |
| Opciones disponibles | (1) Confirmar fuera de 3.2 y unificar lenguaje a «3 intentos totales». (2) Dejar la ambigüedad y resolverla en 3.3. (3) Autorizar diseño/implementación anticipada con política explícita. |
| Ventajas y desventajas | (1) Evita confusión sin cambio técnico. (2) No consume tiempo ahora; traslada riesgo a 3.3. (3) Prepara 3.3; adelanta trabajo no autorizado y cambia alcance. |
| Recomendación técnica | (1); no implementar en 3.2. La semántica operativa se fijará en código y pruebas en 3.3. |
| Consecuencia de aceptar la recomendación | Se corrige lenguaje documental sin cambiar política ni código; D-08 sigue sin resolver y separado de concurrencia. |
| Consecuencia de posponer | 3.3 iniciaría con dos interpretaciones posibles de límite de ejecución. |
| ¿Afecta la aceptación formal de 3.2? | No. |
| ¿Afecta alcance o preparación de 3.3? | Sí: la semántica debe estar clara antes de diseñar reintentos e idempotencia. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/04-disponibilidad-y-concurrencia.md:82`; `docs/etapa-3/agenda-reservaciones/08-plan-de-pruebas-y-aceptacion.md:43`; `docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:423`, `:428-430`; `docs/etapa-3/agenda-reservaciones/17-plan-remediacion-etapa-3.2.md:79`; `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:208-210`; `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:28-32`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:203`. |

### P-10 — Aceptación formal de 3.2 y autorización de 3.3

| Campo | Contenido |
|---|---|
| Identificador | `P-10` |
| Tema | Cierre formal de Etapa 3.2 y decisión separada sobre Etapa 3.3. |
| Situación actual comprobada | Validación final aprobada con observaciones; aceptación no emitida; 3.3 no autorizada (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:220-232`). |
| Qué necesita decidir el propietario | Aceptar con observaciones, condicionar, rechazar; y mantener 3.3 detenida o autorizarla por separado. |
| Opciones disponibles | (1) Aceptar con observaciones documentadas. (2) Condicionar la aceptación a disposiciones formales pendientes. (3) No aceptar y solicitar trabajo adicional. Para 3.3: mantener detenida o autorizar expresamente (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:354-355`). |
| Ventajas y desventajas | (1) Cierra con riesgo conocido. (2) Alinea cierre con decisiones explícitas. (3) Máxima cautela; puede implicar trabajo innecesario. Autorizar 3.3 sin cierre previo adelanta motor transaccional sin aceptación. |
| Recomendación técnica | (2) para las disposiciones formales `P-07` y los pronunciamientos sobre observaciones; luego (1) si el propietario considera suficiente la evidencia actual. 3.3 permanece detenida hasta autorización separada. |
| Consecuencia de aceptar la recomendación | Etapa 3.2 se cierra por decisión expresa del propietario; Etapa 3.3 sigue supeditada a autorización separada. |
| Consecuencia de posponer | 3.2 permanece validada pero no aceptada; 3.3 permanece detenida. |
| ¿Afecta la aceptación formal de 3.2? | Sí: es la decisión misma. |
| ¿Afecta alcance o preparación de 3.3? | Sí: 3.3 depende de aceptación previa y autorización expresa. |
| Fuente documental exacta | `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:135-137`, `:354-355`, `:396`; `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:131`, `:134`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:220-232`. |

## E. Tabla resumen de las diez decisiones

| Decisión | Recomendación | ¿Bloquea aceptación 3.2? | ¿Afecta 3.3? | Prioridad |
|---|---|---|---|---|
| P-01 | Aceptar contrato conservador; definir desambiguación antes de 3.3. | No técnicamente; sí requiere pronunciamiento. | Sí. | P1 |
| P-02 | Aceptar R12 como deuda; sin optimización prematura. | No si se acepta como deuda. | Condicionalmente. | P1 |
| P-03 | Aceptar brecha 403/422 como observación; definir alcance solo si se requiere. | No si se acepta como observación. | Condicionalmente. | P1 |
| P-04 | Aceptar limitación E2E; programar QA posterior. | No si se acepta como observación. | No como compuerta; sí como calidad de UI. | P1 |
| P-05 | Aceptar `up()` histórico y recuperación hacia adelante. | No, salvo exigencia de `09:69`. | No. | P2 |
| P-06 | Aceptar corrida relevante 179/179 como alcance. | No por sí sola. | No, salvo cambios de código. | P2 |
| P-07 | Aceptar brecha documental con declaración y corrida final como evidencia actual. | Sí, disposición formal pendiente. | Solo indirectamente. | P0 |
| P-08 | Autorizar corrección documental separada. | No. | No. | P2 |
| P-09 | Unificar lenguaje a «3 intentos totales» sin cambiar política ni código. | No. | Sí. | P1 |
| P-10 | Condicionar a disposiciones formales, aceptar con observaciones y mantener 3.3 detenida. | Sí, es la decisión de cierre. | Sí. | P0 |

**Justificación de prioridades**

- `P0`: `P-07` porque la disposición de evidencia no recuperable se clasifica como bloqueante hasta que el propietario se pronuncia (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:136`; `docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:129`). `P-10` porque la aceptación formal no puede ser emitida por la auditoría (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:232`).
- `P1`: `P-01`, `P-02`, `P-03`, `P-04` y `P-09` requieren pronunciamiento para evitar riesgo de producto, trazabilidad, rendimiento o ambigüedad operativa, pero pueden resolverse documentalmente sin trabajo técnico inmediato.
- `P2`: `P-05`, `P-06` y `P-08` pueden documentarse y programarse; no hay evidencia de riesgo funcional actual. `P-05` pasaría a prioridad alta solo si el propietario mantiene `09:69` como requisito.
- `P3`: no se asigna a ninguna decisión porque las diez requieren algún pronunciamiento del propietario; los temas puramente informativos se tratan dentro de la revisión especial, no como decisiones.

## F. Recomendación global

1. **¿Existe actualmente algún defecto funcional demostrado que impida aceptar Etapa 3.2?** No. No se identificó un bloqueante funcional nuevo posterior a F-13 (`docs/etapa-3/agenda-reservaciones/38-auditoria-reconciliacion-etapa-3.2.md:126`; `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:230`).
2. **¿Qué decisiones son verdaderamente necesarias para aceptar formalmente?** La disposición formal de evidencia no primaria (`P-07`) y la decisión expresa de aceptación (`P-10`). Además, el propietario debe pronunciarse sobre `P-01`, `P-02`, `P-03`, `P-04`, `P-05`, `P-06`, `P-08` y `P-09`; aceptar una observación también es una disposición válida (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:137`, `:354`).
3. **¿Qué observaciones pueden aceptarse con riesgo documentado?** R12 sin SLA, contrato DST conservador, ausencia de auditoría 403/422, ausencia de E2E/QA visual, recuperación de migraciones hacia adelante, alcance limitado de suite y contradicciones documentales. La brecha de evidencia histórica `P-07` necesita disposición explícita, no simple silencio.
4. **¿Qué debería resolverse antes de comenzar Etapa 3.3?** Contrato DST (`P-01`), lenguaje de reintentos (`P-09`), aceptación formal y autorización separada (`P-10`). Condicionalmente, SLA de R12 y traza 403/422 si la reservación pública depende de ellos. D-20 debe resolverse antes de datos reales; D-08 y D-15 antes de módulos de lealtad/cuentas multi-tenant.
5. **¿Qué trabajo sería innecesario repetir?** La corrida final de 179 pruebas, las mediciones R12, la reconciliación F-01/F-11/F-12/F-13, la verificación de hashes y el respaldo ya verificado, salvo cambio de código, configuración o decisión que modifique criterios (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:86`, `:230`).
6. **¿Cuál es la ruta más corta y segura?** Responder `RESPUESTA DEL PROPIETARIO`; emitir aceptación formal de 3.2 con observaciones aceptadas; mantener 3.3 detenida; abrir una autorización separada para 3.3 y programar solo el trabajo posterior que el propietario elija. Aceptación de 3.2 y autorización de 3.3 son actos distintos (`docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:354-355`).

## RESPUESTA DEL PROPIETARIO

> No se han marcado opciones como aprobadas. Seleccione una opción por fila o escriba su instrucción expresa.

| Decisión | Recomendación de OpenCode | Opciones disponibles | Consecuencia resumida |
|---|---|---|---|
| P-01 | Aceptar contrato conservador para 3.2; definir desambiguación antes de 3.3. | Aceptar contrato actual / Definir antes de 3.3 / Rediseñar ahora. | Rechazo seguro vigente; sin cambio HTTP en 3.2. |
| P-02 | Aceptar deuda R12. | Aceptar deuda / Autorizar batch/preload / Condicionar cierre. | Sin optimización prematura; deuda documentada. |
| P-03 | Aceptar brecha 403/422 como observación. | Aceptar estado actual / Decidir implementación futura / Bloquear. | Sin logs de 403/422; trazabilidad limitada. |
| P-04 | Aceptar limitación E2E; QA posterior. | Aceptar observación / Condicionar a QA manual / Programar QA futura. | No se afirma E2E verificado. |
| P-05 | Aceptar `up()` histórico y recuperación hacia adelante. | Aceptar evidencia histórica / Exigir `down()` aislado / Declarar `09:69` no aplicable. | No se afirma reversibilidad automática. |
| P-06 | Aceptar corrida relevante 179/179. | Aceptar alcance filtrado / Exigir suite completa. | No se afirma PASS global. |
| P-07 | Aceptar brecha con declaración y corrida final como evidencia actual. | Aceptar brecha / Aportar originales / No aceptar hasta recuperarlos. | Excepción documental formal; necesario para cerrar. |
| P-08 | Autorizar corrección documental separada. | Aceptar deuda / Autorizar corrección posterior / Exigir corrección previa. | Ruido documental queda planeado, no funcional. |
| P-09 | Unificar lenguaje a «3 intentos totales» sin cambio de código. | Confirmar fuera de 3.2 y unificar / Deferir a 3.3 / Autorizar diseño anticipado. | Semántica clara para 3.3; sin cambio de política. |
| P-10 | Condicionar a P-07 y pronunciamientos; aceptar con observaciones; 3.3 detenida. | Aceptar con observaciones / Condicionar / No aceptar. Para 3.3: mantener detenida / autorizar por separado. | Cierre 3.2 y autorización 3.3 quedan separados. |
