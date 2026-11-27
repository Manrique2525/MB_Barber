# 31 — Preparación de aceptación formal de Etapa 3.2

## 1. Objetivo y alcance

- **Objetivo**: preparar, sin ejecutar la corrida final ni declarar cierre, un paquete de decisión para que el propietario determine si la Etapa 3.2 puede aceptarse formalmente como entrega técnica.
- **Bloque**: K — Preparación de aceptación formal.
- **Alcance**: documental y de evaluación. Se inspecciona evidencia existente, se definen criterios objetivos, se clasifican pendientes, se separa el alcance de Etapas 3.2 y 3.3, y se prepara el protocolo de una futura corrida final.
- **Restricción principal**: **este bloque no acepta, no cierra, no ejecuta pruebas y no toca bases de datos**.
- **No incluido**: implementación, cambios de código/pruebas/migraciones/configuración/infraestructura, ejecución de PHPUnit/Artisan/SQL, creación o restauración de BD, Git destructivo, commit/push/deploy, Etapa 3.3.
- **Principio rector**: no buscar una aprobación artificial; explicitar qué se entrega, qué evidencia lo respalda, qué deuda se acepta y qué queda para etapas posteriores.

### Fuentes inspeccionadas
- `docs/etapa-3/README.md`.
- `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md`.
- `docs/etapa-3/agenda-reservaciones/10-registro-decisiones-aprobadas.md`, `11-registro-decisiones-adicionales.md`.
- `docs/etapa-3/agenda-reservaciones/13-implementacion-etapa-3.1.md`, `14-validacion-mysql-etapa-3.1.md`, `15-implementacion-etapa-3.2.md`, `16-auditoria-final-etapa-3.2.md`.
- `docs/etapa-3/agenda-reservaciones/17-plan-remediacion-etapa-3.2.md`, `18-remediacion-bloque-a-seguridad-rbac.md`, `20-investigacion-respaldos-externos-qa.md`, `21-protocolo-operativo-respaldos-y-pruebas.md`, `22-remediacion-bloque-b-tz-dst.md`, `23-remediacion-bloque-c-servicios-buffers.md`, `27-remediacion-bloque-g-auditoria-mutaciones.md`, `28-remediacion-bloque-h-rendimiento.md`, `29-reconciliacion-final-r13-etapa-3.2.md`, `30-informe-recuperacion-evidencias.md`, `32-remediacion-f01-persistencia-buffers.md`, `33-remediacion-f11-alcance-ausencias.md`, `34-decision-alcance-ausencias-por-sucursal.md`, `35-remediacion-f11-ausencias-por-sucursal.md`, `36-remediacion-f12-zona-horaria-http.md`, `37-remediacion-f13-dst-http.md`, `38-auditoria-reconciliacion-etapa-3.2.md`, `39-validacion-final-etapa-3.2.md`.
- Reconstrucciones documentales 19, 24, 25 y 26.
- Existencia de suites en `tests/Feature/Agenda/`, `tests/Unit/AuditLoggerSanitizationTest.php`, `tests/Feature/Audit/`, y páginas frontend en `resources/js/pages/App/`.

### Jerarquía de evidencia usada
- **Nivel 1 — Primaria**: informe original legible con comandos/resultados verificables, o prueba existente cuya ejecución consta en documento original legible.
- **Nivel 2 — Técnica observable**: código/prueba presente en workspace, sin ejecución verificada en esta intervención.
- **Nivel 3 — Secundaria**: índices, reportes posteriores o reconstrucciones que citan resultados, pero no sustituyen un informe original.
- **Nivel 4 — Referencial**: menciones indirectas sin contenido original recuperable.
- Las reconstrucciones documentales 19, 24, 25 y 26, y el doc 20, **no son evidencia primaria**.

## 2. Estado actual

- Veredicto técnico vigente: **B — IMPLEMENTADA Y VALIDADA CON OBSERVACIONES** (doc 29). No equivale a aceptación formal.
- Fase 1.1 y Etapa 2: **no cerradas**.
- D-08, D-15 y D-20: **NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN**.
- D-AR-01 a D-AR-16: aprobadas el 23/11/2026; no se modifican ni reabren en este bloque.
- Etapa 3.2 implementa configuración booking, TZ efectiva, horarios, ausencias, buffers, servicios múltiples en disponibilidad/cálculo, anticipación mínima, horizonte máximo, motor de disponibilidad, hardening RBAC/tenant, cache scoped y auditoría de mutaciones.
- La Etapa 3.2 **no implementa** confirmación transaccional, bloqueo concurrente real de reservación, reprogramación/cancelación operativa, máquina de estados completa, walk-in/cola/no-show operativos ni reservación pública completa.
- Recuperación documental (Bloque J):
  - Doc 19: ausente y no recuperable en workspace.
  - Docs 24, 25 y 26: originales ilegibles (3 bytes, BOM UTF-8); reconstrucciones parciales creadas, no primarias.
  - Doc 20: reconstrucción documental existente, no primaria.
  - Sin historial Git recuperable.
- Pendientes técnicos conocidos:
  - R12: N+1 comprobado en disponibilidad; optimización batch/preload no implementada.
  - Auditoría de respuestas 403/422: no implementada; decisión pendiente.
  - Contrato HTTP de desambiguación DST: pendiente/limitado; rechazo seguro sin selección implícita demostrado en doc 37.
  - Corrida final consolidada: no ejecutada en este bloque.
- No se identificó en esta revisión documental un defecto funcional nuevo que, por sí solo, cambie el veredicto B. La revisión independiente posterior identificó F-01, corregido y evidenciado en el doc 32; no cambia por sí solo el veredicto B. También identificó F-11; tras D-AR-17 aprobada (doc 34) y remediación con evidencia (doc 35), queda `RESUELTO CON EVIDENCIA`, sin cambiar por sí solo el veredicto B. F-12 fue investigado en el endpoint HTTP real y quedó `DIAGNÓSTICO DESCARTADO CON EVIDENCIA` (doc 36), sin cambiar por sí solo el veredicto B. F-13 identificó y corrigió un rechazo inseguro 500 ante horas DST inexistentes/ambiguas, quedando `RESUELTO CON EVIDENCIA` (doc 37), sin otorgar aceptación formal. Los bloqueos formales siguen siendo de evidencia, ejecución consolidada y decisión del propietario.

## 3. Criterios de aceptación

Aceptar formalmente Etapa 3.2 significa que el propietario, con evidencia suficiente:

1. Reconoce el alcance real entregado y lo diferencia explícitamente de Etapa 3.3+.
2. Acepta o rechaza documentadamente las observaciones abiertas y la deuda técnica conocida.
3. Cuenta con una corrida final consolidada ejecutada bajo protocolo 21 en BD QA desechable y aislada autorizada.
4. Confirma que no se afectaron bases protegidas ni configuraciones protegidas.
5. Decide qué hacer con la evidencia documental no recuperable.
6. Emite aceptación explícita; el veredicto técnico B no la sustituye.
7. Mantiene D-08, D-15 y D-20 como **NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN**.

### Niveles de confianza
- **ALTA**: evidencia primaria legible y/o prueba con ejecución documentada en informe original.
- **MEDIA**: prueba/código existe y hay reporte secundario coherente; falta corrida consolidada.
- **BAJA**: solo reconstrucción, referencia indirecta o ausencia de evidencia primaria.

### Estados
- **DEMOSTRADO**: comportamiento implementado y evidenciado en alcance 3.2.
- **PARCIAL**: implementado pero con cobertura limitada o evidencia no primaria.
- **PENDIENTE**: requiere ejecución/decisión futura.
- **FUERA DE ALCANCE 3.2**: pertenece a etapa posterior.

## 4. Matriz de requisitos

### A. Requisitos funcionales

| ID | Criterio | Tipo | Evidencia disponible | Conf. | Estado | ¿Bloquea? | Justificación |
|---|---|---|---|---|---|---|---|
| FR-01 | Configuración de disponibilidad por tenant y sucursal, con global/override/herencia | Funcional | Docs 10/11/15/16; `AgendaStage32Test`, `AgendaStage32HttpTest`; tests BlockF existentes | MEDIA | PARCIAL | No, si corrida final pasa | Implementación reportada; D/F originales no primarios; requiere consolidación. |
| FR-02 | Resolución de zona horaria efectiva branch → tenant → UTC | Funcional | Docs 22/36 con ejecución; `TenantTimezoneResolver`; tests `AgendaStage32BlockBTzDstTest` y `AgendaStage32F12TimezoneHttpTest` | ALTA | DEMOSTRADO EN HTTP | No | Override, herencia, fallback UTC y contrato HTTP verificados sin cambios funcionales. |
| FR-03 | Validación de zonas IANA y conversión local/UTC | Funcional | Docs 16/22; `TenantTimezoneResolver`; tests TZ/DST | ALTA | DEMOSTRADO | No | Cobertura unitaria/dominio documentada. |
| FR-04 | DST inexistente/ambigua en dominio; ambigua requiere selección explícita | Funcional | Docs 16/22/37; `AgendaStage32Test`, `AgendaStage32BlockBTzDstTest`, `AgendaStage32F13DstHttpTest` | ALTA | DEMOSTRADO EN DOMINIO Y HTTP | No | Comportamiento conservador verificado en dominio y rechazo HTTP seguro verificado sin parámetros nuevos. |
| FR-05 | Horarios laborales ISO 1-7, TIME local, rangos/solapes y cruce medianoche condicionado | Funcional | Docs 17/22; test BlockD existente; reconstrucción 24 | MEDIA | PARCIAL | Sí, hasta corrida final | Original D ilegible; cobertura observable pero no primaria. |
| FR-06 | Ausencias/descansos parciales, completos, multi-día y por barbero | Funcional | Test BlockD existente; reconstrucción 24; docs 33,34,35; regresión ejecutada | MEDIA | DEMOSTRADO EN ALCANCE F-11 | No, salvo corrida final | D-AR-17 aprobada y filtro local/global verificado con motor real; la limitación documental original de Bloque D permanece por original ilegible. |
| FR-07 | Buffers antes/después y aplicación en disponibilidad | Funcional | Docs 23/32 con ejecución; `ServiceDurationCalculator`; tests BlockC y F-01 HTTP | ALTA | DEMOSTRADO | No | R5/R6 cubiertos en informe legible; persistencia HTTP corregida y verificada en doc 32. |
| FR-08 | Servicios múltiples, duración real y buffers primero/último sin suma interna | Funcional | Doc 23; `AgendaStage32BlockCServicesBuffersTest`; `AgendaSchemaTest` | ALTA | DEMOSTRADO EN ALCANCE 3.2 | No | Snapshots en cita real pertenecen a 3.3. |
| FR-09 | Snapshots de duración/precio/buffers en modelo | Funcional | Doc 14; `AgendaSchemaTest`; doc 23 | ALTA | DEMOSTRADO EN ESQUEMA | No | Persistencia mostrada; creación operativa de cita fuera de alcance. |
| FR-10 | Anticipación mínima configurable, backend definitivo y límite exacto | Funcional | Test BlockE existente; reconstrucción 25; docs 10/11/16/29 | MEDIA | PARCIAL | Sí, hasta corrida final | Exactitud reportada pero sin original legible. |
| FR-11 | Horizonte máximo configurable, límite incluido y límite+1 sin slots | Funcional | Test BlockE existente; reconstrucción 25; docs 10/11/29 | MEDIA | PARCIAL | Sí, hasta corrida final | Misma limitación que FR-10. |
| FR-12 | Motor de disponibilidad para uno/varios barberos y exclusión de ocupación | Funcional | Docs 16/28; tests `AgendaStage32Test`, BlockD, BlockH | MEDIA | PARCIAL | No, si corrida final pasa | N+1 documentado como riesgo, no defecto funcional. |
| FR-13 | Protección multi-tenant en disponibilidad/config/horarios/ausencias | Funcional | Docs 16/18/22; `AgendaStage32HttpTest`, tests BlockD | ALTA | DEMOSTRADO | No | Casos cross-tenant documentados. |
| FR-14 | Contrato HTTP para desambiguación DST de datetime local | Funcional | Docs 22/29/37; no hay parámetro `dst` en disponibilidad; rechazo seguro ejecutado | BAJA | PENDIENTE — RECHAZO SEGURO DEMOSTRADO | No, si propietario acepta contrato conservador | Requiere decisión para aceptar ocurrencias; no debe inventarse solución en este bloque. |

### B. Requisitos de seguridad

| ID | Criterio | Tipo | Evidencia disponible | Conf. | Estado | ¿Bloquea? | Justificación |
|---|---|---|---|---|---|---|---|
| SR-01 | Aislamiento multi-tenant con `BelongsToTenant`, FKs compuestas y validación servidor | Seguridad | Docs 13/14/16/18; `AgendaSchemaTest`, `AgendaStage32HttpTest` | ALTA | DEMOSTRADO | No | Fallo cerrado y FK cross-tenant rechazada con evidencia. |
| SR-02 | RBAC owner/admin con permiso/admin sin permiso/staff/barbero | Seguridad | Docs 14/16/18; `AgendaRbacTest`, `AgendaStage32HttpTest` | ALTA | DEMOSTRADO | No | Matriz documentada y probada. |
| SR-03 | Alcance `appointments.view_own` limitado al barbero vinculado | Seguridad | Docs 15/16/18; `TenantContext`, `AgendaStage32HttpTest` | ALTA | DEMOSTRADO | No | Acceso propio/ajeno y sin vínculo cubiertos. |
| SR-04 | Denegación de mutación sin permisos manage | Seguridad | Doc 18 con ejecución; tests HTTP Bloque A | ALTA | DEMOSTRADO | No | POST/PUT/DELETE denegados sin mutación. |
| SR-05 | Protección contra acceso cross-tenant/cross-branch y manipulación de identificadores | Seguridad | Docs 18/22; `AgendaStage32HttpTest`, BlockD | ALTA | DEMOSTRADO | No | 404/403/422 según contrato existente. |
| SR-06 | Validaciones backend de entradas de configuración, horarios y ausencias | Seguridad | Docs 15/16/22; tests BlockE, Http | MEDIA | PARCIAL | No, si corrida final pasa | Cobertura amplia; casos D/E requieren consolidación. |
| SR-07 | Integridad de configuración booking (scope global/branch, defaults, sin cruce tenant) | Seguridad | Docs 14/16; `AgendaSchemaTest`, BlockF existente | MEDIA | PARCIAL | No | Esquema demostrado; contrato cache requiere corrida final. |
| SR-08 | Registro de mutaciones relevantes de settings, horarios y ausencias | Seguridad | Doc 27 con ejecución; `AgendaStage32BlockGAuditTest` | ALTA | DEMOSTRADO | No | Logs de éxito saneados y sin duplicado. |
| SR-09 | Auditoría de respuestas 403/422 | Seguridad | No implementada; decisión pendiente en doc 17/27/29 | BAJA | PENDIENTE | No, si propietario decide aceptarla como observación | No era requisito cerrado del alcance aprobado; requiere decisión. |

### C. Requisitos técnicos

| ID | Criterio | Tipo | Evidencia disponible | Conf. | Estado | ¿Bloquea? | Justificación |
|---|---|---|---|---|---|---|---|
| TR-01 | Migraciones y esquema M1-M12 ejecutables en MySQL aislado | Técnico | Doc 14 con ejecución; migraciones presentes | ALTA | DEMOSTRADO | No | Ejecución final limpia y segunda corrida `Nothing to migrate`. |
| TR-02 | Tablas, columnas, índices y constraints esperados | Técnico | Docs 13/14; `AgendaSchemaTest`; inspección `SHOW CREATE TABLE` | ALTA | DEMOSTRADO | No | Cobertura primaria disponible. |
| TR-03 | Relaciones e integridad referencial tenant-safe | Técnico | Docs 13/14; `AgendaSchemaTest` | ALTA | DEMOSTRADO | No | FKs compuestas y rechazo cross-tenant demostrados. |
| TR-04 | Idempotencia de sync de permisos | Técnico | Docs 13/14; `AgendaRbacTest` | ALTA | DEMOSTRADO | No | Segunda sincronización sin creación/actualización. |
| TR-05 | Rendimiento de disponibilidad | Técnico | Doc 28 con medición; `AgendaStage32BlockHPerformanceTest`; artefactos JSON | ALTA | PARCIAL | No, si deuda aceptada | N+1 comprobado; impacto a escala es riesgo potencial. |
| TR-06 | Cache de configuración scoped e invalidación | Técnico | Docs 15/16/29; test BlockF existente; reconstrucción 26 | MEDIA | PARCIAL | Sí, hasta corrida final | Contrato observable pero original F ilegible. |
| TR-07 | Manejo de errores y validaciones en español | Técnico | Docs 15/16/22; tests HTTP; páginas Inertia | MEDIA | PARCIAL | No, si validación final/corrección de UX se acepta | No hay evidencia E2E exhaustiva de mensajes. |
| TR-08 | Consistencia temporal UTC/local y TZ efectiva | Técnico | Docs 16/22; tests TZ/DST | ALTA | DEMOSTRADO EN ALCANCE 3.2 | No | Persistencia de citas reales corresponde a 3.3. |
| TR-09 | Calidad de pruebas 3.2 | Técnico | Docs 16/18/22/23/27/28 y reconstrucciones D/E/F | MEDIA | PARCIAL | Sí, hasta corrida final | Falta corrida consolidada y evidencia original D/E/F. |
| TR-10 | TypeScript y build de producción | Técnico | `package.json` con `typecheck`/`build`; resultados en docs 16/22/23/27 | ALTA | DEMOSTRADO HISTÓRICAMENTE | No, si se repite en corrida final | Requiere repetición consolidada. |

### D. Requisitos operativos

| ID | Criterio | Tipo | Evidencia disponible | Conf. | Estado | ¿Bloquea? | Justificación |
|---|---|---|---|---|---|---|---|
| OR-01 | Respaldo completo previo a pruebas que modifiquen BD | Operativo | Doc 21; respaldos pre-B a H documentados | ALTA | PROCEDIMIENTO VIGENTE | Sí, para corrida final | Debe generarse y verificarse antes de ejecutar. |
| OR-02 | BD QA aislada y desechable, nunca protegida | Operativo | Docs 14/16/21/29; historial de BD QA autorizada | MEDIA | PENDIENTE DE SELECCIÓN | Sí | Este bloque no elige ni configura base. |
| OR-03 | Reproducibilidad de resultados consolidados | Operativo | No existe corrida final consolidada posterior a Bloque H | BAJA | PENDIENTE | Sí | Condición explícita del doc 29. |
| OR-04 | Registro de comandos, resultados, BD, hash y estado final | Operativo | Procedimiento en doc 21; evidencia parcial por bloque | MEDIA | PARCIAL | Sí, para corrida final | Debe consolidarse en un registro único. |
| OR-05 | Ausencia de afectación a BDs protegidas y archivos protegidos | Operativo | Docs 14/16/17/18/22/23/27/28/29 | ALTA | DEMOSTRADO HISTÓRICAMENTE | No, si se confirma en corrida final | Verificación final requerida. |

## 5. Clasificación de pendientes

| Categoría | Pendiente | Evaluación | Acción correspondiente |
|---|---|---|---|
| **1. BLOQUEANTE PARA ACEPTACIÓN** | Corrida final consolidada no ejecutada | Doc 29 la exige como condición de aceptación; este bloque no puede ejecutarla. | Autorizar BD QA desechable, respaldo y ejecución secuencial bajo protocolo 21. |
| **1. BLOQUEANTE PARA ACEPTACIÓN** | Disposición formal de evidencia no recuperable | Doc 19 ausente; docs 24-26 reconstruidos no primarios; doc 20 reconstrucción. | Que el propietario acepte la brecha documental, aporte originales o condicione la aceptación. |
| **1. BLOQUEANTE PARA ACEPTACIÓN** | Decisión propietario sobre observaciones abiertas | R12, 403/422, DST HTTP y frontend sin E2E requieren pronunciamiento. | Emitir decisiones explícitas; el equipo no debe decidir en su nombre. |
| **2. OBSERVACIÓN ACEPTABLE** | R12 N+1 comprobado | Problema real, pero sin SLA definido y sin evidencia de fallo funcional. | Aceptar como deuda conocida o autorizar optimización futura. |
| **2. OBSERVACIÓN ACEPTABLE** | Auditoría 403/422 no implementada | Plan 17 dejó la decisión abierta; mutaciones exitosas sí se auditan. | Aceptar como limitación o decidir cambio posterior. |
| **2. OBSERVACIÓN ACEPTABLE** | Contrato HTTP DST conservador | Hora ambigua/inexistente se rechaza de forma segura; rechazo HTTP verificado en doc 37; falta contrato de desambiguación. | Aceptar para 3.2 y decidir antes de reservación pública/3.3. |
| **2. OBSERVACIÓN ACEPTABLE** | Mojibake en docs históricos | Dificulta lectura pero no modifica comportamiento. | Normalizar en bloque documental futuro, sin tocar históricos aquí. |
| **2. OBSERVACIÓN ACEPTABLE** | `AuditLogController::summary()` no diferencia acciones agenda | Riesgo cosmético/UX de auditoría, no pérdida de logs. | Diferir a mejora de observabilidad. |
| **3. DEUDA TÉCNICA DIFERIBLE** | Optimización batch/preload de R12 | Cambio de código con prueba de conteo; no autorizado en 3.2. | Planificar como 3.7 o bloque autorizado posterior. |
| **3. DEUDA TÉCNICA DIFERIBLE** | Pruebas E2E/manuales de frontend | Páginas y typecheck/build existen; no se verificó suite E2E. | Agregar QA manual/estructural en futura etapa de UI o hardened QA. |
| **3. DEUDA TÉCNICA DIFERIBLE** | Normalización UTF-8 de documentación | No altera funcionalidad. | Bloque documental separado, sin sobrescribir históricos. |
| **4. REQUIERE DECISIÓN DEL PROPIETARIO** | Aceptar observaciones documentales | No puede resolverse técnicamente sin originales. | Decisión formal: aceptar riesgo, aportar evidencia o no aceptar. |
| **4. REQUIERE DECISIÓN DEL PROPIETARIO** | Aceptar R12 como deuda | No hay SLA/apetito de riesgo definido en este bloque. | Decidir: aceptar, autorizar optimización, o condicionar cierre. |
| **4. REQUIERE DECISIÓN DEL PROPIETARIO** | Auditar fallos 403/422 | Cambio de semántica de seguridad/auditoría. | Decisión de arquitectura/seguridad antes de implementar. |
| **4. REQUIERE DECISIÓN DEL PROPIETARIO** | Contrato DST HTTP | Afecta API futura y reservación pública. | Definir contrato antes de 3.3, sin implementarlo aquí. |
| **RESUELTO — D-AR-17** | Alcance de ausencias por sucursal/global (F-11) | Decisión aprobada el 24/11/2026: `branch_id` con ID aplica solo a esa sucursal; `NULL` aplica como global dentro del tenant; sin relación nueva barbero-sucursal. | Cerrado por decisión aprobada; F-11 resuelto con evidencia en doc 35, sin implicar aceptación formal de Etapa 3.2. |
| **4. REQUIERE DECISIÓN DEL PROPIETARIO** | Aceptación formal y autorización de 3.3 | No otorgada por este documento. | Decisión explícita posterior a corrida final. |
| **5. ETAPA POSTERIOR** | Confirmación transaccional, concurrencia, estados, cancelación, walk-in/cola/no-show | Fuera del alcance 3.2 según docs 14/16/17/29. | Mantener en roadmap sin adelantar decisiones. |
| **5. ETAPA POSTERIOR** | D-08, D-15, D-20 | **NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN**. | No resolver para completar aceptación de 3.2. |

### Evaluación expresa de R12 — N+1

| Barberos | Consultas | SQL acumulado | PHP total |
|---:|---:|---:|---:|
| 1 | 6 | 38.31 ms | 48.722 ms |
| 5 | 18 | 34.76 ms | 60.644 ms |
| 20 | 63 | 127.72 ms | 249.46 ms |

- Fórmula observada: `Q(N) = 3 + 3N`.
- **N+1**: PROBLEMA COMPROBADO con `DB::listen` (doc 28).
- **Impacto en mayor escala**: RIESGO POTENCIAL; mediciones locales, sintéticas y sin concurrencia real.
- **Batch/preload**: OPTIMIZACIÓN OPCIONAL; no implementada y requiere autorización.
- **SLA/umbral**: no definido en la documentación; este bloque no lo inventa.
- **Conclusión**: no bloquea funcionalmente la entrega actual si el propietario acepta la deuda; sí debe figurar explícitamente como riesgo aceptado o condicionar una autorización futura.

### Evaluación expresa de auditoría 403/422

- Existe auditoría de mutaciones exitosas: `booking_settings.saved`, `barber_schedule.created|updated|deleted`, `barber_time_off.created|updated|deleted`, con tenant/actor/acción/módulo/resultado/auditable/contexto saneado (doc 27).
- Existen pruebas de que una validación fallida no crea log de mutación exitosa.
- No existe auditoría dedicada de respuestas 403/422 por decisión de diseño pendiente.
- El plan 17 trató la auditoría de fallos como decisión abierta, no como requisito cerrado de 3.2.
- Conclusión: **observación/decisión del propietario**, no defecto nuevo de este bloque.

### Evaluación expresa de DST HTTP

- Implementado: resolución IANA, TZ efectiva, conversión local/UTC, rechazo de hora inexistente, rechazo de hora ambigua sin selección y selección explícita en dominio.
- Probado: dominio en `AgendaStage32Test` y `AgendaStage32BlockBTzDstTest`; rechazo HTTP en time-off local documentado en doc 22.
- Disponibilidad HTTP: recibe `date` (`Y-m-d`), no datetime local ambiguo; no expone parámetro `dst`; los horarios locales internos con DST inexistente/ambigua se rechazan con 422 según doc 37.
- Falta: contrato para aceptar/desambiguar datetime local ambiguo donde aplique (especialmente antes de reservación pública/3.3).
- Conclusión: comportamiento actual seguro y conservador; contrato pendiente de decisión, no diseñado unilateralmente aquí.

### Evaluación expresa de evidencia documental

- La ausencia de documentación original **no prueba ausencia de implementación**.
- Las reconstrucciones 19/24/25/26 y el doc 20 son trazabilidad, no evidencia primaria.
- Salida formal propuesta: el propietario puede (a) exigir originales/logos externos, (b) aceptar la brecha con declaración explícita apoyada en corrida final, o (c) no aceptar hasta recuperarlos.
- No se debe afirmar PASS histórico D/E/F como evidencia primaria sin corrida final.

### D-08, D-15 y D-20

Se conserva exactamente:

`NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`

No se intenta resolverlos ni vincularlos como prerequisites nuevos de este bloque.

## 6. Frontera Etapa 3.2 / Etapa 3.3

| Funcionalidad | Etapa correspondiente | Estado actual | Evidencia | ¿Bloquea Etapa 3.2? |
|---|---|---|---|---|
| Configuración booking tenant/branch | 3.2 | Implementada con observaciones | Docs 15/16/29; tests Http/Stage32/BlockF | No |
| Resolución TZ/DST y horarios/ausencias | 3.2 | Implementada con evidencia parcial/variada | Docs 16/22; tests B/D | No |
| Motor de disponibilidad y buffers | 3.2 | Implementado con N+1 conocido | Docs 23/28; tests C/H | No |
| Confirmación transaccional de reservaciones | 3.3 | No implementada | Docs 12/16/17/29; sin `AppointmentBookingService` operativo | No |
| Prevención demostrada de colisiones concurrentes | 3.3 | No demostrada | Doc 16: lock transaccional fuera de alcance | No |
| Upsert de `barber_booking_locks` + `FOR UPDATE` | 3.3 | Estructura de tabla presente; flujo no implementado | Docs 13/14; `AgendaSchemaTest` | No |
| Reprogramación/reasignación | 3.3 | No implementada | Docs 12/17/29 | No |
| Snapshots en cita confirmada real | 3.3 | Esquema/factory demostrados; flujo no implementado | Docs 14/23; `AgendaSchemaTest` | No |
| Reservación pública completa | 3.3+ | No implementada; `allow_public_booking` solo configuración | Docs 10/11/16 | No |
| Cancelación y ventana/excepción auditada | 3.4 | No implementada | Docs 10/11/16/17 | No |
| Transiciones completas de estados e historial operativo | 3.4 | Estructura/historial presentes; servicio no implementado | Docs 13/14/16 | No |
| No-show operativo y tolerancia | 3.4 | No implementado | Docs 10/11/16 | No |
| Walk-in operativo | 3.8/3.3 | No implementado | Docs 12/17/29 | No |
| Cola operativa | 3.8 | No implementada | Docs 12/17 | No |

La disponibilidad 3.2 calcula y expone slots; **no confirma ni bloquea transaccionalmente una cita**.

## 7. Plan de pruebas consolidado — NO EJECUTADO

La futura corrida debe realizarse en secuencia, en una BD QA desechable y aislada que se seleccionará solo cuando exista autorización. No se elige ni configura base en este bloque.

### Grupo 1 — Migraciones y esquema

| Verificación propuesta | Archivo/base existente | Clasificación | Nota |
|---|---|---|---|
| Migraciones M1-M12 y segunda ejecución idempotente | Migraciones presentes; doc 14 | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Repetir en corrida final. |
| Tablas/columnas esperadas | `tests/Feature/Agenda/AgendaSchemaTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 14: 8 passed, 23 assertions. |
| Unique `booking_settings` global/branch | `AgendaSchemaTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Cubierto. |
| FKs tenant-safe y rechazo cross-tenant | `AgendaSchemaTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Cubierto. |
| Índices declarados en migraciones | Inspección `SHOW CREATE TABLE` en doc 14 | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | No hay aserción automática dedicada. |
| Rollback `down()` de migraciones | No se verificó en doc 14 | COBERTURA INSUFICIENTE | Requiere autorización y BD desechable; no ejecutar aquí. |
| Idempotencia sync permisos | `tests/Feature/Agenda/AgendaRbacTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 14: 6 passed, 33 assertions. |

### Grupo 2 — Configuración

| Verificación propuesta | Archivo/base existente | Clasificación | Nota |
|---|---|---|---|
| Config global, override y defaults | `AgendaStage32Test.php`, `AgendaStage32HttpTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 15/16. |
| Persistencia en `booking_settings` | `AgendaStage32HttpTest.php`, `AgendaSchemaTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Cubierto históricamente. |
| Cache scoped, misma instancia y `forget()` | `AgendaStage32BlockFCacheConfigurationTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Test verificado; original 26 ilegible. |
| Aislamiento tenant/branch de cache | `AgendaStage32BlockFCacheConfigurationTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Igual limitación. |
| Rechazo de valores inválidos min notice/horizon | `AgendaStage32BlockEMinNoticeHorizonTest.php`, Http | EXISTENTE — EJECUCIÓN PENDIENTE | Test existe; original 25 ilegible. |
| Disponibilidad refleja configuración tras mutación | `AgendaStage32BlockFCacheConfigurationTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Incluir en corrida final. |

### Grupo 3 — Tiempo y disponibilidad

| Verificación propuesta | Archivo/base existente | Clasificación | Nota |
|---|---|---|---|
| TZ efectiva override/herencia | `AgendaStage32BlockBTzDstTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 22. |
| DST inexistente/ambigua y selección explícita dominio | `AgendaStage32Test.php`, BlockB | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 16/22. |
| DST HTTP con desambiguación explícita | Sin contrato | NO EXISTE | Decisión pendiente; no diseñar aquí. |
| DST HTTP con rechazo seguro sin desambiguación | `AgendaStage32F13DstHttpTest.php`; doc 37 | EJECUTADA POSTERIORMENTE — FUERA DE ESTE BLOQUE | 8/100; gap/overlap, override/herencia, servidor, válidos y aislamiento. |
| ISO 1-7, sin horario, múltiples periodos | `AgendaStage32BlockDAvailabilityTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Original 24 ilegible. |
| Ausencias parciales/completas/multi-día | `AgendaStage32BlockDAvailabilityTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Igual. |
| Cruce medianoche permitido/rechazado | BlockB y BlockD | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN PARCIAL | Doc 22 cubre parte; D no primario. |
| Buffers y servicios 40/50/75 con slot 15 | `AgendaStage32BlockCServicesBuffersTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 23. |
| Multi-servicio buffers primero/último | `AgendaStage32BlockCServicesBuffersTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 23. |
| Persistencia HTTP de buffers en servicios | `tests/Feature/Agenda/AgendaStage32F01ServiceBuffersHttpTest.php` | EJECUTADA POSTERIORMENTE — FUERA DE ESTE BLOQUE | Doc 32: 7/49; creación, actualización, cero, validación, aislamiento y regresión. |
| Min notice exacto/antes/después | BlockE | EXISTENTE — EJECUCIÓN PENDIENTE | Original 25 ilegible. |
| Horizonte límite/límite+1 | BlockE | EXISTENTE — EJECUCIÓN PENDIENTE | Igual. |
| Uno/varios barberos y exclusión de citas | BlockD, BlockH | EXISTENTE — EJECUCIÓN PENDIENTE / PARCIAL | BlockH sí tiene medición; D no primario. |
| Conteo de consultas N+1 (`Q=3+3N`) | `AgendaStage32BlockHPerformanceTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 28. |

### Grupo 4 — Seguridad

| Verificación propuesta | Archivo/base existente | Clasificación | Nota |
|---|---|---|---|
| Aislamiento multi-tenant | `AgendaStage32HttpTest.php`, `AgendaSchemaTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/16/18. |
| Owner/admin/staff/barbero y permisos | `AgendaRbacTest.php`, `AgendaStage32HttpTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/16/18. |
| `view_own` propio/ajeno/sin vínculo | `AgendaStage32HttpTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 18. |
| Mutaciones denegadas sin manage | `AgendaStage32HttpTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 18. |
| Cross-tenant branch/barber/service/recursos | `AgendaStage32HttpTest.php`, BlockD | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN PARCIAL | Cobertura principal en doc 18. |
| Backend ignora `tenant_id` y valida `public_id` | `AgendaStage32HttpTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Cubierto. |
| Auditoría de mutaciones exitosas | `AgendaStage32BlockGAuditTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 27. |
| Auditoría de 403/422 | Sin implementación | NO EXISTE | Decisión pendiente. |

### Grupo 5 — Regresión

| Verificación propuesta | Archivo/base existente | Clasificación | Nota |
|---|---|---|---|
| Auth/Tenant/Branch/Service | `AuthenticationTest`, `TenantResolutionTest`, `BranchManagementTest`, `ServiceManagementTest` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/16/18/22/23. |
| Barber | `BarberAuthorizationTest`, `BarberManagementTest` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/16. |
| Auditoría general | `AuditLoggerSanitizationTest`, `AuditLoggingTest`, `AuditAccessTest` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 27: 10 passed, 64 assertions. |
| Agenda completa | `tests/Feature/Agenda/` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN PARCIAL | Doc 27: 103 passed, 384 assertions; repetir consolidado. |
| Suite completa del proyecto | No ejecutada históricamente en alcance | COBERTURA INSUFICIENTE | No afirmar PASS global. |

### Grupo 6 — Frontend

| Verificación propuesta | Archivo/base existente | Clasificación | Nota |
|---|---|---|---|
| TypeScript | `npm run typecheck` en `package.json` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Resultados en docs 16/22/23/27; repetir. |
| Build producción | `npm run build` en `package.json` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Resultados históricos; repetir. |
| Formularios y renderizado | Páginas `BookingSettings/Edit.tsx`, `Schedules/Index.tsx`, `TimeOffs/Index.tsx`, `Availability/Index.tsx` | COBERTURA INSUFICIENTE | Sin E2E automatizado verificado. |
| Mensajes en español, navegación, estados vacíos/errores | Páginas Inertia y validaciones backend | COBERTURA INSUFICIENTE | Requiere QA manual/visual autorizada. |
| E2E automatizado frontend | No se encontró runner/script de test E2E en `package.json` | NO EXISTE | No afirmar cobertura automatizada. |

## 8. Clasificación de pruebas existentes

| Prueba/archivo | Clasificación | Observación |
|---|---|---|
| `tests/Feature/Agenda/AgendaSchemaTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 14. |
| `tests/Feature/Agenda/AgendaRbacTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 14. |
| `tests/Feature/Agenda/AgendaStage32Test.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 15/16/27. |
| `tests/Feature/Agenda/AgendaStage32HttpTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 16/18. |
| `tests/Feature/Agenda/AgendaStage32BlockBTzDstTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 22: 15/38. |
| `tests/Feature/Agenda/AgendaStage32BlockCServicesBuffersTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 23: 9/49. |
| `tests/Feature/Agenda/AgendaStage32F01ServiceBuffersHttpTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 32: 7/49; remediación F-01. |
| `tests/Feature/Agenda/AgendaStage32BlockDAvailabilityTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Documento 24 original ilegible; existe código de prueba. |
| `tests/Feature/Agenda/AgendaStage32BlockEMinNoticeHorizonTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Documento 25 original ilegible; existe código de prueba. |
| `tests/Feature/Agenda/AgendaStage32BlockFCacheConfigurationTest.php` | EXISTENTE — EJECUCIÓN PENDIENTE | Documento 26 original ilegible; existe código de prueba. |
| `tests/Feature/Agenda/AgendaStage32BlockGAuditTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 27: 7/41. |
| `tests/Feature/Agenda/AgendaStage32BlockHPerformanceTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Doc 28: 2/9 y artefactos JSON. |
| `tests/Unit/AuditLoggerSanitizationTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/27. |
| `tests/Feature/Audit/AuditLoggingTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/27. |
| `tests/Feature/Audit/AuditAccessTest.php` | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/27. |
| Regresión Auth/Tenant/Branch/Barber/Service | EXISTENTE Y CON EVIDENCIA DE EJECUCIÓN | Docs 14/16/18/22/23. |
| Pruebas E2E frontend | NO EXISTE | No runner/cobertura verificada. |
| Rollback `down()` automatizado de migraciones | COBERTURA INSUFICIENTE | Requiere corrida autorizada si se exige. |

## 9. Protocolo de respaldo y ejecución para futura corrida

Basado en `21-protocolo-operativo-respaldos-y-pruebas.md`. Este bloque **no ejecuta ninguno de estos pasos operativos sobre BD**.

1. Identificar host, puerto, contenedor/instancia, usuario y versión MySQL reales; no basarse solo en nombre de archivo de entorno.
2. Confirmar nombre exacto de la base a usar.
3. Verificar que no corresponde a `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit` ni otra base protegida.
4. Confirmar que la base es exclusiva para QA, desechable y aislada; si no hay autorización para usar/crear una base así, detener.
5. Verificar conexión efectiva desde Laravel y MySQL; registrar comandos/resultados sin credenciales.
6. Realizar respaldo completo de esquema y datos (y rutinas/triggers/events si aplica) antes de cualquier operación que modifique BD.
7. Guardar respaldo fuera del repositorio, conservando respaldos anteriores y sin sobrescribirlos.
8. Calcular SHA-256 y registrar fecha/hora, BD, host, puerto, tamaño, ruta y usuario identificador.
9. Verificar existencia, legibilidad e integridad estructural del respaldo sin restaurarlo; si falla, **detener la futura ejecución**.
10. Verificar ausencia de PHPUnit concurrente antes de ejecutar; ejecutar suites secuencialmente.
11. Registrar para cada comando: fecha/hora, BD/host/puerto, exit code, tests, passed, failed, errors, skipped, assertions y duración.
12. Verificar estado final de BD: tablas, migraciones y conteos relevantes; documentar incidentes/desviaciones sin ocultarlos.
13. Conservar respaldos, hashes, artefactos y evidencia; no restaurar automáticamente.

**Regla de parada**: si el respaldo no puede generarse o verificarse, la corrida futura se detiene y se documenta el bloqueo.

## 10. Propuesta de decisión para el propietario

| # | Asunto | Situación actual | Riesgo | Impacto | Opciones razonables | Recomendación técnica | Autorización requerida |
|---:|---|---|---|---|---|---|---|
| 1 | Observaciones documentales | 19 ausente; 24-26 reconstruidos; 20 reconstrucción | Trazabilidad histórica incompleta | Auditoría/reapertura | Aceptar brecha, aportar originales, o no aceptar | Aceptar la brecha solo con declaración explícita y corrida final como evidencia actual | Decisión formal del propietario |
| 2 | Deuda R12 | N+1 comprobado `3+3N`; sin optimización | Degradación con más barberos | Rendimiento futuro, no funcional actual | Aceptar deuda, autorizar batch/preload, o condicionar cierre | Aceptar como deuda conocida si no existe SLA/apetito definido; optimizar en etapa posterior | Decisión de aceptación y, si aplica, autorización de cambio |
| 3 | Auditoría 403/422 | Solo mutaciones exitosas auditadas | Falta traza de denegaciones/validaciones | Seguridad/observabilidad | Aceptar estado actual, decidir implementación futura, o bloquear | Tratar como decisión de arquitectura/seguridad; no implementar en este bloque | Decisión del propietario/arquitectura |
| 4 | Contrato DST HTTP | Dominio robusto; HTTP conservador; sin `dst` param | Rechazo de horas ambiguas donde se requiera aceptarlas | API/futura reservación pública | Aceptar contrato actual, definir antes de 3.3, o rediseñar ahora | Aceptar para 3.2 y decidir contrato antes de 3.3 | Decisión de producto/API |
| 5 | Evidencia primaria no recuperable | Sin Git/historial; reconstrucciones no primarias | Afirmaciones históricas no verificables | Confianza de auditoría | Aceptar excepción, buscar externamente, o rechazar | Formalizar excepción documental con reconocimiento explícito del riesgo residual | Decisión formal |
| 6 | Corrida final consolidada | No ejecutada | Resultados no consolidados post-H | No puede pedirse aceptación informada | Autorizar y ejecutar, o aceptar sin ella | Requiere ejecución antes de cualquier decisión formal | Autorización QA + BD desechable aislada + backup verificado |
| 7 | Aceptación formal | Veredicto B vigente, no aceptación | Confusión entre técnico y negocio | Cierre/prematureza | Aceptar con observaciones, condicionar, o rechazar | Decidir después de corrida final y decisiones anteriores | Decisión explícita del propietario |
| 8 | Inicio Etapa 3.3 | No autorizada/iniciada | Adelantar motor transaccional sin cierre 3.2 | Roadmap/calidad | Mantener detenida o autorizar | Mantener no iniciada hasta aceptación formal y autorización expresa | Autorización expresa separada |

## 11. Riesgos aceptables

Los siguientes pueden aceptarse **solo si el propietario lo decide explícitamente**:

- R12: N+1 comprobado con impacto potencial a escala y sin SLA definido.
- Auditoría 403/422 no implementada, con mutaciones exitosas sí auditadas.
- Contrato HTTP DST conservador sin desambiguación explícita.
- Evidencia documental D/E/F reconstruida/no primaria y doc 19 ausente.
- Mojibake en documentación histórica.
- Ausencia de E2E frontend; evidencia limitada a typecheck/build y páginas existentes.
- Cache `BookingSettingsResolver` con contrato scoped por instancia, sin cache distribuida/TTL.

## 12. Bloqueantes reales

1. **Corrida final consolidada pendiente**: no se ejecutó en este bloque y no existe registro único posterior a Bloque H.
2. **Disposición de evidencia no recuperable pendiente**: no puede resolverse unilateralmente sin originales o decisión formal.
3. **Decisiones abiertas del propietario pendientes**: R12, 403/422, DST HTTP, frontend/E2E y aceptación de observaciones.
4. **Aceptación formal no emitida**: el veredicto B no la sustituye.
5. **D-08/D-15/D-20 permanecen** `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`; no se resolvieron aquí.
6. **F-11 resuelto con evidencia**: D-AR-17 define el alcance local/global por sucursal dentro del tenant (doc 34); la corrección y las pruebas focales se documentan en doc 35. Ya no bloquea por decisión, sin declarar aceptación formal.

No se detectó en esta revisión documental un nuevo defecto funcional de código que por sí solo obligue a reabrir la implementación 3.2. La revisión independiente posterior detectó F-01; fue remediado y verificado en el doc 32 sin reabrir la implementación general. F-12 fue investigado en el endpoint HTTP real y quedó `DIAGNÓSTICO DESCARTADO CON EVIDENCIA` en el doc 36, sin obligar a reabrir la implementación general. F-13 identificó y corrigió un rechazo inseguro 500 en disponibilidad HTTP ante DST; quedó `RESUELTO CON EVIDENCIA` en el doc 37, sin otorgar aceptación formal.

## 13. Recomendación final

- Mantener el veredicto técnico **B — IMPLEMENTADA Y VALIDADA CON OBSERVACIONES**.
- No declarar aceptación formal en este bloque.
- Solicitar autorización para la corrida final consolidada bajo protocolo 21, en BD QA desechable y aislada, sin seleccionarla todavía en este documento.
- Presentar al propietario este paquete para que decida:
  - si acepta las observaciones documentales y técnicas;
  - si R12 se acepta como deuda o se autoriza optimización futura;
  - si exige auditoría 403/422;
  - si acepta el contrato DST actual;
  - si acepta formalmente Etapa 3.2;
  - si autoriza o no Etapa 3.3 en documento separado.
- No continuar automáticamente con otra fase.

## 14. Declaración

Este documento **prepara** la aceptación formal; **no la otorga**. La Etapa 3.2 permanece no aceptada formalmente. Etapa 3.3 permanece no autorizada y no iniciada. No se ejecutaron pruebas, migraciones ni operaciones sobre bases de datos durante este bloque.

Actualización posterior: la remediación F-01 se documenta en [32](32-remediacion-f01-persistencia-buffers.md). Esta actualización no modifica la decisión del Bloque K ni convierte al doc 31 en evidencia de corrida final.

Actualización F-11: el diagnóstico inicial se documenta en [33](33-remediacion-f11-alcance-ausencias.md); la decisión aprobada D-AR-17 en [34](34-decision-alcance-ausencias-por-sucursal.md); la corrección, las pruebas y la evidencia en [35](35-remediacion-f11-ausencias-por-sucursal.md). El hallazgo pasa a `RESUELTO CON EVIDENCIA`; esta actualización no otorga aceptación formal de Etapa 3.2 ni autoriza Etapa 3.3.

Actualización F-12: la investigación del endpoint HTTP real y las pruebas de sobrescritura, herencia, fallback UTC, zona del servidor, cruce de día, aislamiento y validación se documentan en [36](36-remediacion-f12-zona-horaria-http.md). El hallazgo pasa a `DIAGNÓSTICO DESCARTADO CON EVIDENCIA`; esta actualización no otorga aceptación formal de Etapa 3.2 ni autoriza Etapa 3.3.

Actualización F-13: la brecha HTTP con horas DST inexistentes/ambiguas, la corrección mínima en `AppointmentAvailabilityService` y la evidencia de ejecución se documentan en [37](37-remediacion-f13-dst-http.md). El hallazgo pasa a `RESUELTO CON EVIDENCIA`; el contrato de desambiguación explícita sigue pendiente de decisión, sin otorgar aceptación formal de Etapa 3.2 ni autorizar Etapa 3.3.

Actualización de auditoría de reconciliación: el dictamen posterior `PREPARACIÓN PARA ACEPTACIÓN FORMAL — CON OBSERVACIONES`, sus matrices de cierre F-01/F-11/F-12/F-13 y R1-R14, y el plan de validación final se documentan en [38](38-auditoria-reconciliacion-etapa-3.2.md). Esta actualización no otorga aceptación formal de Etapa 3.2, no autoriza Etapa 3.3 y no sustituye la corrida final consolidada ni las decisiones del propietario.

Actualización de validación final consolidada: la corrida ejecutada bajo protocolo 21 en `mb_barber_agenda32_test`, con respaldo verificado, 179/179 tests y 883 assertions en PASS, `typecheck`/`build` OK y archivos protegidos sin cambios, se documenta en [39](39-validacion-final-etapa-3.2.md) con dictamen `VALIDACIÓN FINAL APROBADA — PREPARADA PARA ACEPTACIÓN FORMAL CON OBSERVACIONES`. Esta actualización no otorga aceptación formal de Etapa 3.2, no autoriza Etapa 3.3 y no resuelve D-08, D-15 ni D-20.
