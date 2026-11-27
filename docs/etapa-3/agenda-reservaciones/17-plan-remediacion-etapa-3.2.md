# 17 — Plan de remediación Etapa 3.2 (Agenda y Reservaciones)

## 1. Resumen ejecutivo
- **Estado actual**: Etapa 3.2 **NO APTA PARA CIERRE** (auditoría `16-auditoria-final-etapa-3.2.md`, 2026-11-23).
- **Objetivo**: definir un plan técnico ejecutable para cerrar brechas de evidencia, riesgos y defectos reales de Etapa 3.2, sin implementar Etapa 3.3.
- **Conclusión de análisis**: no se identifican defectos críticos/altos explotados en la evidencia ejecutada; el bloqueo principal es **cobertura insuficiente** para reglas D-AR aplicables a 3.2 y algunas pruebas de seguridad/auditoría faltantes. Existen riesgos técnicos (rendimiento N+1, contrato cache scoped) que no bloquean por sí mismos pero requieren decisión/documentación.
- **Intervención**: solo planificación/análisis. Sin cambios de código, pruebas, esquema, datos, config, dependencias o servicios.

## 2. Estado actual (base auditada)
| Área | Estado | Evidencia |
|---|---|---|
| Hardening `view_own` disponibilidad/horarios/ausencias | Demostrado parcial | `AgendaStage32HttpTest`: acceso propio, ajeno 403, sin barber vinculado 403 |
| Aislamiento tenant/branch básico | Demostrado parcial | Pruebas cross-tenant branch/settings/barber/time-off; `BelongsToTenant` fail-closed |
| Booking settings RBAC | Demostrado | Owner/Admin con permiso OK; Admin sin permiso 403; Staff 403 |
| TZ/DST dominio | Demostrado parcial | `AgendaStage32Test` DST inexistente/ambigua/selección explícita |
| Disponibilidad/buffers/horizon/min notice | Demostrado parcial | Pruebas dominio/HTTP focalizadas; faltan casos límite HTTP |
| Cache BookingSettingsResolver | Demostrado parcial | Scoped + forget + pruebas aislamiento/invalidación; falta contrato container explícito |
| Auditoría mutaciones | Demostrado parcial | Logs creados en settings/schedules/time-offs; faltan casos de no duplicado/saneamiento/validación fallida |
| Rendimiento | No medido | Análisis estático: N+1 por barbero en disponibilidad |
| Regresión/typecheck/build | PASS | AgendaStage32 24/73; Auth|Tenant|Branch|Barber|Service 18/50; typecheck/build OK |

## 3. Análisis de hallazgos de auditoría

### B1 — Cobertura D-AR insuficiente (Alta, bloquea 3.2)
- **Clasificación**: FALTA DE COBERTURA / EVIDENCIA INSUFICIENTE (no defecto funcional demostrado).
- **Defecto real**: No demostrado. La implementación existente cubre partes de D-AR-01/02/03/05/10/11/12/13.
- **Qué falta**: pruebas HTTP/dominio explícitas para: override TZ sucursal efectivo en disponibilidad; herencia sucursal sin TZ; servicio con duración no múltiplo de 15 (40/50/75) con slot 15 vía endpoint; multi-servicio 2-3 servicios comprobando buffer antes del primero y después del último, sin buffers internos; cruce medianoche permitido/rechazado; mapeo ISO día; min notice/horizon por HTTP en límite exacto/antes/después.
- **Riesgo**: cerrar 3.2 sin evidencia de reglas normativas.
- **Autorización adicional**: No, salvo si al escribir pruebas se detecta defecto que requiera cambio de esquema/datos QA.

### B2 — Denegación mutación para view_own/barber sin manage (Media, bloquea 3.2)
- **Clasificación**: FALTA DE COBERTURA (riesgo de regresión de seguridad).
- **Defecto real**: No demostrado. Policies exigen `manage` para create/update/delete; controllers autorizan. Falta prueba HTTP explícita.
- **Qué falta**: pruebas donde usuario con `appointments.view_own`/rol barber sin `barber_schedules.manage`/`barber_time_offs.manage` intenta POST/PUT/DELETE; debe recibir 403 y no mutar BD.
- **Autorización adicional**: No.

### B3 — N+1 disponibilidad por barbero (Media, no bloquea)
- **Clasificación**: RIESGO DE RENDIMIENTO.
- **Defecto real**: No comprobado como fallo; riesgo potencial por diseño actual.
- **Evidencia**: `AppointmentAvailabilityService::availabilityForBranch` itera barberos y llama `availabilityForBarber`, que ejecuta consultas de schedules/timeOffs/appointments por barbero.
- **Riesgo**: degradación con muchos barberos/citas por sucursal.
- **Autorización adicional**: No para análisis/pruebas; **Sí** si se propone índice nuevo, cambio de esquema, cache externo o reescritura mayor.

### B4 — Evidencia auditoría incompleta (Media, bloquea 3.2)
- **Clasificación**: FALTA DE COBERTURA.
- **Defecto real**: No demostrado. `AuditLogger` sanea claves sensibles y registra mutaciones; pruebas verifican existencia de logs.
- **Qué falta**: pruebas de no duplicado por mutación; no log en validación fallida (422) / autorización fallida si el diseño no debe loguear; contexto sin campos sensibles; presencia de actor/tenant/auditable/resultado/scope.
- **Autorización adicional**: No. Si se decide cambiar semántica de auditoría (transaccional/obligatoria), requiere decisión de arquitectura.

### B5 — BookingSettingsResolver seguro solo por scoped (Baja, no bloquea)
- **Clasificación**: RIESGO TÉCNICO / DEUDA TÉCNICA menor.
- **Defecto real**: No. Está registrado `scoped` en `AppServiceProvider`; `forget()` invalida por instancia.
- **Qué falta**: prueba de contrato de contenedor (resolver scoped) y prueba de invalidación tras mutación en misma request/resolución.
- **Autorización adicional**: No.

### B6 — D-AR-04/07/08/09/14/15 fuera de alcance (Informativa)
- **Clasificación**: FUERA DEL ALCANCE.
- **Defecto real**: No aplica a 3.2.
- **Acción**: mantener excluido de remediación 3.2; registrar como dependencia de 3.3/3.4/3.8.
- **Autorización adicional**: No.

## 4. Matriz de remediación obligatoria

| ID | Hallazgo | Clasificación | Prioridad | Archivo/componente | Acción propuesta | Prueba de aceptación | Dependencias | Autorización |
|---|---|---|---|---|---|---|---|---|
| R1 | B2: Falta prueba denegación mutación `view_own`/barber sin manage en horarios | FALTA DE COBERTURA | P1 | `tests/Feature/Agenda/AgendaStage32HttpTest.php`, `BarberSchedulePolicy`, `BarberScheduleController`, requests store/update/delete | Agregar pruebas HTTP POST/PUT/DELETE con rol barber/`view_own` sin `barber_schedules.manage`; afirmar 403 y ausencia de cambios en BD. | Usuario barber/view_own recibe 403 en create/update/delete de horario propio/ajeno; conteo/estado BD inalterado. | Ninguna. | No |
| R2 | B2: Falta prueba denegación mutación `view_own`/barber sin manage en ausencias | FALTA DE COBERTURA | P1 | `AgendaStage32HttpTest.php`, `BarberTimeOffPolicy`, `BarberTimeOffController`, requests | Agregar pruebas HTTP POST/PUT/DELETE con rol barber/`view_own` sin `barber_time_offs.manage`. | 403 y BD inalterada en create/update/delete de ausencia. | R1 patrón compartido. | No |
| R3 | B1/D-AR-01: Override TZ sucursal y herencia no probados por HTTP | EVIDENCIA INSUFICIENTE | P2 | `TenantTimezoneResolver`, `AppointmentAvailabilityService`, `AvailabilityController`, tests | Diseñar pruebas HTTP de disponibilidad con tenant TZ A, branch TZ B (override) y branch sin TZ (hereda tenant). | Slots/horas locales calculadas con TZ efectiva; respuesta incluye timezone efectiva. | Datos de prueba con TZ distintas. | No |
| R4 | B1/D-AR-01: DST inexistente/ambigua cobertura HTTP/flujo completo | EVIDENCIA INSUFICIENTE | P2 | `TenantTimezoneResolver`, requests/servicios que aceptan datetime local, tests | Agregar casos dominio/HTTP según endpoint aplicable: hora inexistente rechazada; ambigua rechazada sin selección; selección explícita solo si contrato la soporta. | Error claro y sin escritura en inexistente; ambigua requiere desambiguación o se rechaza según contrato actual. | Definir contrato de `dst` donde aplique. | No |
| R5 | B1/D-AR-02: Duración no múltiplo de 15 con slot 15 por HTTP | EVIDENCIA INSUFICIENTE | P2 | `AppointmentAvailabilityService`, `AvailabilityController`, tests HTTP | Crear servicio 40/50/75 min, slot 15; consultar disponibilidad. | Slots inician cada 15 min; fin/ocupación respeta duración real + buffers; no se redondea duración. | R3 fixtures TZ/horario. | No |
| R6 | B1/D-AR-10: Multi-servicio buffers primero/último, sin internos | EVIDENCIA INSUFICIENTE | P2 | `ServiceDurationCalculator`, `AppointmentAvailabilityService`, tests | Caso 2-3 servicios: S1(30,before10,after5), S2(20,before99,after99), S3(30,before7,after15) => duración 80, buffer_before 10, buffer_after 15, occupied 105. | `service_summary` y slots reflejan solo buffers extremos; internos no suman. | Ninguna. | No |
| R7 | B1/D-AR-11: ISO día 1-7 y cruce medianoche | EVIDENCIA INSUFICIENTE | P2 | `BarberScheduleService`, `AppointmentAvailabilityService`, requests, tests | Probar día ISO 1=lunes...7=domingo; horario cruza medianoche con `allow_midnight_crossing` activo/inactivo y `crosses_midnight`. | Día correcto mapeado; cruce permitido solo cuando config y flag lo permiten; sin cruce genera rechazo/cálculo correcto. | Revisar contrato actual de `allow_midnight_crossing`. | No |
| R8 | B1/D-AR-12: Anticipación mínima límite exacto HTTP | EVIDENCIA INSUFICIENTE | P2 | `AppointmentAvailabilityService`, endpoint availability, settings | Pruebas con `Carbon::setTestNow`: slot antes de min notice excluido; exactamente en límite según regla (definir <= o <); después incluido si libre. | Backend rechaza/excluye slots dentro de ventana; no depende de UI. | Aclarar semántica exacta "dentro/fuera" en doc/implementación. | No |
| R9 | B1/D-AR-13: Horizonte máximo límite exacto HTTP | EVIDENCIA INSUFICIENTE | P2 | `AppointmentAvailabilityService`, endpoint availability, settings | Pruebas: fecha = hoy+horizon permitida; hoy+horizon+1 rechazada/vacía. | Límite consistente backend; selector/contrato UI coherente. | R8. | No |
| R10 | B4: Auditoría mutaciones — completitud y saneamiento | FALTA DE COBERTURA | P2 | `AuditLogger`, `BookingSettingsService`, `BarberScheduleService`, `BarberTimeOffService`, tests | Pruebas: un log por mutación exitosa; contiene action/module/result/tenant/user/auditable/context; sin campos sensibles; validación fallida no crea log de mutación exitosa. | Assertions sobre `audit_logs` count y payload saneado. | Decisión si fallos 403/422 deben auditarse. | No |
| R11 | B5: Contrato container scoped de BookingSettingsResolver | RIESGO TÉCNICO | P3 | `AppServiceProvider`, `BookingSettingsResolver`, tests | Prueba que `app(BookingSettingsResolver::class)` es misma instancia dentro request/container scope y que `forget` afecta resolución siguiente. | Misma instancia scoped; tras mutación por service, resolución refleja valor nuevo. | Ninguna. | No |
| R12 | B3: Rendimiento N+1 disponibilidad | RIESGO DE RENDIMIENTO | P3 | `AppointmentAvailabilityService` | Documentar consultas actuales por escenario (1 barber, N barbers); proponer optimización futura batch/preload; no implementar. | Informe técnico con conteo estimado y umbral de riesgo; sin cambio código. | Puede requerir DB::listen en prueba controlada futura. | No para análisis; Sí para índice/esquema/cambio mayor |
| R13 | Brecha docs: conciliar 15/16/README tras remediación | DEUDA TÉCNICA | P2 | Docs etapa 3.2 | Al ejecutar remediación futura, actualizar evidencia/resultados en doc 15 o doc de cierre; no en esta intervención. | Documentación refleja pruebas/comandos/resultados reales. | R1-R11 ejecutados. | No |
| R14 | D-AR-04 transaccional, D-AR-07/08/09/14/15 | FUERA DEL ALCANCE | P3 | Etapas 3.3/3.4/3.8 | No implementar. Registrar dependencias y precondiciones. | Ninguna acción en 3.2; checklist de exclusión explícito. | Roadmap etapa 3.3+. | No |

## 5. Bloques de trabajo propuestos

### Bloque A — Seguridad y permisos (primero)
- **Objetivo**: cerrar brechas de evidencia RBAC/view_own en mutaciones y accesos.
- **Hallazgos**: R1, R2; refuerza D-AR-06, D-AR-16.
- **Archivos probables**: `tests/Feature/Agenda/AgendaStage32HttpTest.php` (o nuevo test dedicado), policies/controllers/requests de schedules/time-offs/booking settings.
- **Pruebas a agregar**:
  - Barber con `appointments.view_own` y barber vinculado: GET propio 200, GET ajeno 403, POST/PUT/DELETE horario propio 403, POST/PUT/DELETE ausencia propia 403.
  - Usuario barber sin vínculo: GET/POST/PUT/DELETE rutas propias 403 seguro.
  - Staff sin permisos settings: GET/PUT booking settings 403 (ya existe parcial; agregar caso barbero rol explícito).
  - Manipulación IDs: `barber_public_id` ajeno en availability 403; branch ajeno 404/422 según contrato; IDs cross-tenant 404.
- **Dependencias**: ninguna.
- **Riesgos de regresión**: bajo; solo agregar pruebas. Si falla, indica defecto real.
- **Criterio de aprobación**: todas las pruebas nuevas pasan; no se relajan policies.
- **Condición para avanzar**: A aprobado.

### Bloque B — Zona horaria y DST
- **Objetivo**: demostrar D-AR-01/D-AR-11 en casos límite.
- **Hallazgos**: R3, R4, R7.
- **Archivos probables**: `TenantTimezoneResolver`, `AppointmentAvailabilityService`, tests dominio/HTTP.
- **Pruebas a agregar** (fechas/zona reales):
  | Caso | Zona | Fecha/hora local | Resultado esperado | Motivo |
  |---|---|---|---|---|
  | Override sucursal | Tenant `America/Santo_Domingo`, Branch `America/New_York` | 2026-11-23 09:00 NY | Slots calculados en NY; response timezone NY | D-AR-01 override |
  | Herencia sucursal | Tenant `America/Santo_Domingo`, Branch sin TZ | 2026-11-23 09:00 SD | Usa TZ tenant | D-AR-01 herencia |
  | DST inexistente | `America/New_York` | 2026-03-08 02:30 | Rechazo/InvalidArgument; sin escritura | Hora no existe |
  | DST ambigua sin selección | `America/New_York` | 2026-11-01 01:30 | Rechazo claro | Ambigüedad |
  | DST ambigua con selección | `America/New_York` | 2026-11-01 01:30 dst=true/false | 05:30Z / 06:30Z | Desambiguación explícita |
  | ISO lunes/domingo | TZ tenant | 2026-11-23 (lunes=1), 2026-11-29 (domingo=7) | Horario aplica solo día correcto | D-AR-11 |
  | Cruce medianoche permitido | TZ tenant, allow_midnight_crossing true | 22:00-02:00 | Ventana cruza día; slots post-medianoche válidos | D-AR-11 |
  | Cruce medianoche no permitido | allow false | 22:00-02:00 | Rechazo de configuración o no genera ventana inválida | Regla config |
- **Dependencias**: A no bloquea, pero conveniente después.
- **Riesgos**: ajustes de fixtures; posible hallazgo de defecto real en TZ efectiva HTTP.
- **Criterio**: casos pasan en `mb_barber_agenda32_test:3311`.
- **Avance**: B aprobado.

### Bloque C — Servicios múltiples y buffers
- **Objetivo**: demostrar D-AR-02/03 parcial/05 parcial/10.
- **Hallazgos**: R5, R6.
- **Archivos**: `ServiceDurationCalculator`, `AppointmentAvailabilityService`, tests.
- **Pruebas**:
  - 1 servicio 40 min, slot 15, buffers 0/0: inicios cada 15, duración real 40.
  - 2 servicios: S1 30min b5/a10, S2 20min b99/a15 => total 50, buffer_before 5, buffer_after 15, occupied 70.
  - 3 servicios: S1 30 b10/a5, S2 20 b99/a99, S3 30 b7/a15 => total 80, buffer_before 10, buffer_after 15.
  - Buffer cero: sin desplazamiento.
  - Cambio posterior en config servicio: no aplica a snapshots (fuera 3.2 operacional; solo documentar si no hay cita). Para disponibilidad, usa config actual; prueba que cambio de buffer cambia disponibilidad futura.
- **Dependencias**: B recomendable por TZ fixtures.
- **Riesgos**: bajo.
- **Criterio**: `service_summary` y slots correctos.

### Bloque D — Horarios, ausencias y disponibilidad
- **Objetivo**: cubrir CP-03/04/08/09/29 equivalentes de 3.2.
- **Hallazgos**: R7 parcial, brechas doc 16.
- **Archivos**: `BarberScheduleService`, `BarberTimeOffService`, `AppointmentAvailabilityService`, tests HTTP.
- **Pruebas**: día sin horario = sin slots; descanso/time-off parcial excluye solo rango; time-off completo excluye día; solape horario rechazado (ya existe); horario cruza medianoche (B); citas bloqueantes excluyen (ya existe); dos barberos disponibles devuelven slots separados.
- **Dependencias**: B/C.
- **Riesgos**: fixtures complejos.
- **Criterio**: respuestas HTTP y dominio coherentes.

### Bloque E — Anticipación mínima y horizonte
- **Objetivo**: D-AR-12/13 evidencia HTTP/límite exacto.
- **Hallazgos**: R8, R9.
- **Archivos**: `AppointmentAvailabilityService`, settings, tests.
- **Pruebas**: min notice 120 min: now=12:00Z, slot 13:59Z excluido, 14:00Z incluido/excluido según semántica implementada (documentar), 14:01Z incluido. Horizon 60 días: fecha límite incluida, límite+1 sin slots. Override config: cambiar a 30 min / 30 días y verificar efecto.
- **Dependencias**: settings funcional.
- **Riesgos**: semántica de límite exacto debe confirmarse con regla aprobada.
- **Criterio**: backend consistente; sin bypass por parámetro.

### Bloque F — Caché y configuración
- **Objetivo**: cerrar B5/R11.
- **Hallazgos**: R11.
- **Archivos**: `BookingSettingsResolver`, `AppServiceProvider`, `BookingSettingsService`, tests.
- **Pruebas**: resolver scoped misma instancia; mutación global invalida; mutación branch invalida branch y no corrompe global; tenant A/B aislados (ya existe, mantener).
- **Dependencias**: ninguna.
- **Riesgos**: bajo.
- **Criterio**: pruebas pasan; no se cambia a singleton.

### Bloque G — Auditoría
- **Objetivo**: cerrar B4/R10.
- **Hallazgos**: R10.
- **Archivos**: `AuditLogger`, servicios agenda, tests.
- **Pruebas**: create/update/delete horario genera 1 log por acción con action/module/result/tenant_id/auditable_type/auditable_id/context esperado; igual ausencias/settings; validación fallida no crea log de éxito; contexto no contiene password/token/secret/cookie/authorization.
- **Dependencias**: A patrones.
- **Riesgos**: decidir si 403/422 deben auditarse (hoy AuditLogger no se llama en validación). No cambiar comportamiento sin decisión.
- **Criterio**: evidencia de logs correctos y saneados.

### Bloque H — Rendimiento (análisis, no implementación)
- **Objetivo**: cerrar R12 con conclusión fundamentada.
- **Hallazgos**: R12/B3.
- **Archivos**: `AppointmentAvailabilityService`.
- **Acción**: inspección estática; opcional prueba local de conteo consultas con `DB::listen` en BD autorizada solo si se autoriza ejecución; documentar. No optimizar.
- **Dependencias**: ninguna.
- **Riesgos**: sobreingeniería si se implementa sin evidencia.
- **Criterio**: clasificación PROBLEMA COMPROBADO / RIESGO POTENCIAL / OPTIMIZACIÓN OPCIONAL por caso.

### Bloque I — Regresión y aceptación
- **Objetivo**: evidencia final de no regresión.
- **Hallazgos**: R13 y cierre.
- **Pruebas/comandos** (ejecución futura autorizada, BD `mb_barber_agenda32_test:3311`):
  - `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32`
  - `php vendor/bin/phpunit -c phpunit.agenda32.xml --testsuite Feature --filter "Auth|Tenant|Branch|Barber|Service"`
  - Suites/policies/auditoría afectadas si existen.
  - `npm run typecheck`
  - `npm run build`
- **Criterio**: todo PASS, sin regresiones, evidencia documentada.

## 6. Dependencias y riesgos

| Dependencia/Riesgo | Impacto | Mitigación |
|---|---|---|
| Semántica límite exacto min notice/horizon (< vs <=) | Pruebas pueden fallar por interpretación | Confirmar contra D-AR-12/13 y código actual antes de escribir aserción final |
| Contrato DST en endpoints HTTP | Puede no haber parámetro de desambiguación | Verificar requests/controladores; si no existe, documentar como limitación/decisión |
| `allow_midnight_crossing` en settings vs flag horario | Ambigüedad de regla | Contrastar con D-AR-11 y servicio actual |
| Archivos compartidos: TenantContext, Policies, AvailabilityService | Regresión cruzada | Ejecutar bloque A antes de tocar comportamiento; cambios pequeños y pruebas focalizadas |
| Ejecución de pruebas solo en BD autorizada | Bloqueo operativo si credenciales/config cambian | Verificar conexión antes de cada suite; no tocar phpunit.xml protegido |
| Optimización rendimiento puede requerir esquema/índices | Fuera de autorización | Mantener como análisis; escalar autorización |

## 7. Plan de pruebas

### Matriz mínima por bloque
| Bloque | Tipo | Casos mínimos | Evidencia esperada |
|---|---|---:|---|
| A | HTTP/Feature seguridad | 8-12 | 403/404 correctos, sin mutación BD |
| B | Unit/Feature TZ/DST | 8-10 | conversiones y rechazos correctos |
| C | Unit/Feature buffers | 5-8 | `service_summary` y slots correctos |
| D | Feature disponibilidad | 6-10 | exclusiones/ventanas correctas |
| E | Feature límites | 6-8 | min notice/horizon exactos |
| F | Feature/unit cache | 3-5 | scoped/invalidación/aislamiento |
| G | Feature auditoría | 6-10 | 1 log por mutación, saneado, sin log en validación fallida |
| H | Análisis estático | N/A | tabla consultas/riesgo |
| I | Regresión | suites focalizadas | PASS con conteos |

### Diseño de casos críticos (detallado)
- **A1**: barber view_own autenticado, POST horario propio -> 403, `assertDatabaseCount` sin incremento.
- **A2**: barber view_own, PUT horario propio -> 403.
- **A3**: barber view_own, DELETE horario propio -> 403.
- **A4-A6**: igual para ausencias.
- **B1**: branch timezone `America/New_York`, tenant `America/Santo_Domingo`, fecha 2026-11-23, horario 09:00-10:00 local branch; disponibilidad devuelve slots en TZ NY.
- **C1**: servicios [30,b5,a10],[20,b99,a15] -> summary total 50, buffer_before 5, buffer_after 15, occupied 70.
- **E1**: min_notice 120, now 2026-11-23T12:00:00Z, slot start 14:00:00Z -> comportamiento según regla; 13:59:59Z excluido.
- **G1**: update booking settings exitoso -> exactamente +1 audit_log `booking_settings.saved`, contexto sin secretos.

## 8. Criterios de aceptación para cerrar Etapa 3.2
- [ ] B1-B5 resueltos con evidencia ejecutada o reclasificados con justificación formal.
- [ ] D-AR-01/02/10/11/12/13 aplicables a 3.2 demostrados con pruebas HTTP/dominio.
- [ ] D-AR-06/16 demostrados incluyendo denegaciones de mutación.
- [ ] D-AR-03/05 demostrados en alcance de disponibilidad/cálculo; snapshots/booking excluidos a 3.3.
- [ ] Cache scoped invalidada y sin mezcla tenant/sucursal.
- [ ] Auditoría mutaciones: completa, saneada, sin duplicados indebidos.
- [ ] Rendimiento: conclusión documentada; sin defecto crítico no mitigado.
- [ ] Regresión focalizada PASS en `mb_barber_agenda32_test:3311`.
- [ ] `npm run typecheck` PASS.
- [ ] `npm run build` PASS.
- [ ] Docs 15/16/17/README reconciliados con evidencia real.
- [ ] Sin defectos críticos/altos abiertos en alcance 3.2.

## 9. Elementos reservados para 3.3 / posteriores
- D-AR-04: bloqueo transaccional MySQL, `AppointmentBookingService`, confirmación sin solape.
- D-AR-07: origen/actor en flujo real de creación/modificación de cita.
- D-AR-08: máquina de estados/transiciones operativas.
- D-AR-09: walk-in operativo.
- D-AR-14: cancelación operativa con ventana/excepción/auditoría de negocio.
- D-AR-15: no-show operativo con tolerancia/reglas.
- Snapshots inmutables de cita confirmada, reprogramación, cola de espera.

## 10. Orden recomendado de ejecución
1. **Bloque A** (seguridad/RBAC evidencia) — bajo riesgo, alto valor de cierre.
2. **Bloque F** (cache contrato) — pequeño, aislado.
3. **Bloque G** (auditoría) — aislado, depende de entender mutaciones existentes.
4. **Bloque B** (TZ/DST) — base para disponibilidad.
5. **Bloque C** (servicios/buffers) — depende de fixtures.
6. **Bloque D** (horarios/ausencias/disponibilidad).
7. **Bloque E** (min notice/horizon).
8. **Bloque H** (rendimiento análisis).
9. **Bloque I** (regresión final y reconciliación documental).

## 11. Autorizaciones adicionales necesarias
| Ítem | Motivo | Tipo |
|---|---|---|
| Ejecución de pruebas futuras | Correr PHPUnit/npm contra BD autorizada | Autorización de ejecución QA |
| Cambios de código/pruebas | Implementar remediaciones R1-R11/R13 | Autorización de implementación |
| Cualquier índice/migración/esquema | Si rendimiento demuestra necesidad | Autorización específica de esquema + BD QA |
| Ajuste de semántica DST/ambigüedad en contrato HTTP | Si falta parámetro de desambiguación | Decisión de producto/arquitectura |
| Auditoría de fallos 403/422 | Si se decide loguear denegaciones/validaciones | Decisión de arquitectura/seguridad |

## 12. Recomendación final
- **No cerrar Etapa 3.2** aún. Ejecutar remediación por bloques A→I, priorizando evidencia de seguridad y cobertura D-AR aplicable.
- **Primer bloque**: A (Seguridad y permisos), por ser P1, bajo costo, sin dependencia y con impacto directo en criterio de aceptación.
- **Riesgo principal de cierre**: descubrir durante pruebas HTTP que alguna regla D-AR-01/02/10/11 tiene comportamiento distinto al aprobado; en ese caso clasificar como defecto real antes de tocar código.
- **Evitar**: introducir booking transaccional, estados, cancelación/no-show operativo o cambios de esquema en esta remediación.
