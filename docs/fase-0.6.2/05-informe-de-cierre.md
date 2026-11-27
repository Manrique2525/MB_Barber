# Fase 0.6.2 — Informe de cierre

## 1. Clasificación

**C — CIERRE CONDICIONADO (Opción B, Fase 0.6.4)**

La arquitectura base se considera suficientemente definida para iniciar una implementación incremental y controlada. No es un cierre absoluto: quedan 14 decisiones pendientes y D-02, D-14, D-16, D-18, D-21 y D-22 mantienen condiciones técnicas delimitadas.

Este cierre no aprueba ninguna decisión pendiente, no declara el producto listo para producción y no autoriza el inicio de la Fase 0.7. Cada módulo deberá superar su gate de entrada antes de implementarse.

Nota posterior: el 25/11/2026 el propietario aprobó expresamente D-10, D-11 y D-12 como paquete con registro individual. Los conteos de 14 decisiones pendientes en este informe corresponden al cierre del 18/11/2026; el estado actual es de 11 decisiones pendientes. La aprobación posterior no autoriza implementación.

## 2. Estado actual

| Concepto | Resultado |
|---|---:|
| Decisiones totales | 22 |
| Revisadas con respuesta expresa | 8 |
| APROBADA | 1 (D-01) |
| APROBADA CON CONDICIONES | 6 (D-02, D-14, D-16, D-18, D-21, D-22) |
| APROBADA PREVIAMENTE | 1 (D-07) |
| PENDIENTE | 14 |
| ADR generados | 0 |

### 2.1 Acuerdos del cierre condicionado

- La arquitectura base queda documentada y suficientemente definida para una implementación incremental.
- La Fase 0.6.2 queda cerrada de forma condicionada, no absoluta.
- Las 14 decisiones pendientes conservan su estado y no se aprueban en bloque.
- Cada módulo tendrá un gate de entrada obligatorio.
- Una decisión pendiente bloquea únicamente los módulos afectados, salvo riesgo transversal.
- Las condiciones de las decisiones aprobadas se convierten en criterios técnicos, pruebas o gates.
- D-20 debe resolverse antes de producción con datos reales, sin bloquear necesariamente los módulos iniciales.
- El inicio de la Fase 0.7 requiere autorización expresa posterior.

### P0

| Decisión | Estado |
|---|---|
| D-01 URL/tenant | APROBADA |
| D-02 Holds | APROBADA CON CONDICIONES |
| D-07 Tarjeta única | APROBADA PREVIAMENTE |
| D-14 Clientes | APROBADA CON CONDICIONES |
| D-16 Walk-ins | APROBADA CON CONDICIONES |
| D-18 Moneda/impuestos | APROBADA CON CONDICIONES |
| D-21 Venta por cita | APROBADA CON CONDICIONES |
| D-22 Comisión por ítem | APROBADA CON CONDICIONES |

## 3. Verificación de contradicciones

### D-01

No contradice la arquitectura de rutas por slug de `03`. Las ambigüedades quedaron resueltas:

- unicidad global del slug: sí, garantizada en persistencia;
- slugs reservados: lista centralizada;
- política de redirects: 302 inicial; 301 solo con cambio definitivo y política de conservación;
- vínculo sesión-tenant: sesión de servidor con revalidación en cada solicitud;
- historial de alias: registro central de slugs actuales e históricos;
- sucursal: `public_id` estable validado contra el tenant.

La recomendación anterior de 301 por 90 días queda modificada. No se aplica 301 automáticamente.

### D-02

No contradice la existencia de `barber_day_locks`. La recomendación anterior de `07` (hold solo con depósito/confirmación) queda sustituida por la decisión del propietario de permitir hold sin depósito.

El mecanismo de exclusión está documentado en `04-impacto-arquitectonico.md`. La validación técnica no detectó un fallo fatal:

- las filas de mutex se crean antes de bloquear;
- el orden de adquisición es determinista;
- se bloquean todas las fechas operativas;
- la consulta de solapamiento usa lectura actual con `FOR UPDATE`;
- el aislamiento definitivo es `REPEATABLE READ` con locking reads; no se exige `READ COMMITTED`;
- la expiración lógica no depende del job;
- la confirmación revalida vigencia, propietario y solapamiento;
- la reprogramación es atómica;
- los walk-ins con barbero usan el mismo protocolo;
- se contemplan timezone de sucursal y reintentos ante deadlocks.

### D-07

Compatible con `05`, `07` y `08`. No hay contradicción nueva. `10` la marcaba como pendiente, pero ya estaba aprobada; se mantiene como decisión previa.

### D-14

La aprobación es compatible con `users` global y `customers` por tenant. La regla “un perfil por usuario y tenant” se garantiza con `UNIQUE (tenant_id, user_id)`; al ser `user_id` nullable, MySQL permite múltiples invitados con `NULL`.

No se adopta `user_unique_key` para esta regla. El diccionario de Fase 0.6 lo menciona; si se conserva, debe justificarse y no sustituye la restricción.

La fusión queda limitada a:

- mismo tenant;
- permiso administrativo, motivo y confirmación;
- transacción atómica e idempotente;
- origen redirigido al destino canónico;
- resolución de cadenas y rechazo de ciclos;
- bloqueo de fusión si hay dos cuentas globales distintas;
- verificación D-15 si un perfil es invitado y el otro tiene cuenta;
- ledger de lealtad sin edición ni borrado, con consolidación diferida a D-08;
- consentimientos sin herencia automática y con estado más restrictivo;
- reasociación de relaciones sin alterar importes, impuestos, comisiones ni hechos históricos;
- estadísticas recalculables;
- auditoría sin PII innecesaria.

D-14 no está completamente cerrada en sus dependencias: D-08, D-15 y D-20 siguen pendientes.

### D-16

D-16 es compatible con `appointments` 1:N `appointment_items` y con D-02. Resuelve la nulabilidad sin crear barberos ficticios y sin bloquear agenda por walk-ins en espera:

- barbero por `appointment_item`; no se incorpora `appointments.barber_id`;
- `appointment_items.barber_id` nullable solo cuando el estado lo permite;
- servicios con barbero requieren asignación válida antes de confirmar;
- walk-in sin barbero puede esperar y asignarse después;
- la espera no reserva tiempo ni genera mutex;
- la asignación posterior es atómica y usa el protocolo de D-02;
- se distingue barbero asignado, actual y ejecutor;
- comisión por ítem y atribución al ejecutor, con snapshots;
- capacidad de sucursal separada de la disponibilidad de barberos.

No contradice D-02: las reservas y asignaciones con barbero usan el mismo mutex; los walk-ins sin barbero no lo usan. D-16 no reescribe D-02.

D-16 no está completamente cerrada: estados exactos, historial de reasignaciones, capacidad de sucursal, posible multi-barbero por servicio y detalles de venta/comisión dependen de implementación, D-18, D-21 y las condiciones de D-22.

### D-18

D-18 es compatible con la arquitectura financiera existente y con D-16. Se aprueba la arquitectura monetaria, no una fiscalidad activa:

- una moneda por tenant; MXN inicial recomendada;
- ISO 4217 y unidades menores enteras; tasas en puntos base;
- sin `FLOAT` ni `DOUBLE` para dinero, tasas, descuentos o comisiones;
- moneda congelada por venta, pago, reembolso y comisión;
- precio de catálogo con impuesto incluido por defecto, configurable por servicio;
- impuesto configurable por concepto, con tasa 0 hasta validación profesional;
- `tax_rate_bps = 0` no representa por sí solo ausencia de configuración fiscal;
- tasa cero no se interpreta como exención;
- snapshots por venta y línea;
- pagos, anticipos y reembolsos separados, auditables e idempotentes;
- reembolsos que no modifican la venta original;
- redondeo determinista y descuentos globales por mayor resto con clave estable;
- cambio de moneda inmutable salvo migración controlada;
- sin multi-moneda, conversión FX ni CFDI en MVP.

El ejemplo monetario queda corregido: 250.00 + 180.00 = 430.00; 430.00 − 25.00 = 405.00; 225.00 + 180.00 = 405.00. Con tasa ilustrativa del 10%, base 368.19 + impuesto 36.81 = 405.00. La tasa es un ejemplo, no una tasa fiscal.

D-18 no aprueba D-21; D-21 se aprobó por separado con condiciones. La base y el redondeo de comisiones siguen en D-04 y D-05; la fuente de comisión está aprobada con condiciones en D-22. Las propinas siguen en D-06. La activación fiscal requiere validación de contador o asesor fiscal mexicano.

D-18 no está completamente cerrada: faltan campos y estados fiscales, campos inequívocos de cobro/reembolso/saldo, snapshots, migración de moneda, pruebas y validación fiscal.

### D-21

D-21 quedó **APROBADA CON CONDICIONES — Alternativa A**: una venta por cita, con varias líneas, pagos/anticipos/reembolsos separados, ventas directas sin cita y `UNIQUE (tenant_id, appointment_id)`.

La aprobación preserva la unidad financiera de la cita y evita crear una venta por servicio, por barbero o por intento de finalización. Varios servicios y varios barberos se representan con líneas y ejecutores por línea. Los anticipos y pagos parciales se representan con varios pagos. Los reembolsos no crean otra venta ni borran la original.

Se aprueba el ciclo conceptual: abierta, cerrada y cancelada/anulada. La venta se crea en el primer evento financiero o al iniciar/finalizar la ejecución, nunca por un hold. Abierta → cerrada al conciliar ítems y totales; abierta → cancelada antes del cierre; cerrada → cancelada solo por anulación auditada. Una venta cancelada no se reabre ni se reemplaza por otra.

Riesgos principales: duplicar ventas o líneas, imputar pagos a otra cita, duplicar comisiones, reembolsar sin asignar la línea afectada, enlazar tenant/sucursal incorrectos y editar ventas históricas. La restricción única también impide una segunda venta aunque la primera se cancele; la corrección debe ser compensatoria.

D-22 se aprobó por separado con condiciones; D-21 no resuelve D-03, D-04, D-05 o D-06. Varias ventas por cita, split billing, venta multi-cita, división de un ítem en varias líneas, reemisión completa, facturación fiscal y ventas por sucursal dentro de una misma cita quedan fuera del MVP o requieren decisión posterior.

### D-22

D-22 quedó **APROBADA CON CONDICIONES — ALTERNATIVA C**.

`commission_entries` es el registro principal e histórico de la comisión; no depende exclusivamente de la cita, la venta ni los pagos. Conserva tenant, ítem ejecutado, barbero ejecutor, venta y línea opcionales, regla, snapshot, base, tasa o importe, moneda, resultado, versión de precisión y redondeo, fechas, estado y trazabilidad.

`appointment_item_id` es obligatorio para la comisión base del MVP; `barber_id` identifica al ejecutor real y una reasignación posterior no modifica el histórico. Se impide más de una comisión base por ítem, con idempotencia y unicidad. `sale_id` y `sale_item_id` son opcionales, del mismo tenant y correspondientes al ítem. No se asume que la comisión se genere al cobrar ni que se liquide al generarse.

`commission_adjustments` registra correcciones, reversos, ajustes por reembolsos y diferencias, con motivo, importe, moneda, fecha, autor y trazabilidad, sin borrar la comisión original. Un reembolso no revierte automáticamente la comisión; la política queda sujeta a D-04.

`commission_settlements` y `commission_settlement_items` conservan barbero, tenant, fecha, moneda, importe, detalle, referencias, autor, auditoría, estado y trazabilidad. Se permiten liquidaciones parciales y completas, se impide sobreliquidar y los ajustes posteriores se conservan como movimientos independientes.

La Alternativa A (solo ítem de cita) refleja el trabajo real pero no concilia por sí sola descuentos, impuestos, cobros y reembolsos. La Alternativa B (solo línea de venta) se alinea con caja pero pierde servicios ejecutados no vendidos. La Alternativa C conserva ambas referencias y evita recálculos retroactivos.

Riesgos principales: duplicar comisiones por reintentos, atribuir al barbero asignado en vez del ejecutor, recalcular el histórico por cambios de regla o venta, liquidar antes del devengo, reembolsar sin ajuste cuando D-04 lo exija, incluir una entrada en dos liquidaciones y crear comisiones para ventas directas sin ejecución verificable.

D-22 no aprueba D-04, D-05 ni D-06. La base, el devengo, la prioridad, la política de reembolsos, el redondeo y las propinas siguen pendientes. La política de servicios ejecutados sin venta sigue pendiente; la venta directa sin `appointment_item` no genera comisión automática en el MVP.

## 4. Condiciones técnicas restantes

1. **Token de hold:** definir `appointments.hold_token_hash` o estructura equivalente; no existe en el diccionario actual.
2. **Capacidad de recursos compartidos:** el MVP solo cubre barbero; cualquier recurso adicional requiere una decisión posterior.
3. **Locks operativos:** garantizar la creación previa de filas de `barber_day_locks` y prohibir su borrado.
4. **Reintentos:** definir límite, backoff, jitter y telemetría ante deadlocks.
5. **Pruebas de concurrencia:** ejecutar la batería definida en `04-impacto-arquitectonico.md`.
6. **D-16:** definir enum y máquina de estados; historial de asignaciones y ejecutor; capacidad mínima de sucursal; multi-barbero por servicio; pruebas de asignación y reasignación. La nulabilidad base ya está resuelta.
7. **D-16 dependencias:** D-21 y D-22 ya están aprobadas con condiciones; D-04 y D-05 definen base y redondeo; D-18 fija moneda, impuesto y snapshots.
8. **D-18:** definir estados fiscales distintos de la tasa; campos inequívocos de cobro, reembolso, cobro neto y saldo; snapshots; distribución por mayor resto; migración de moneda; pruebas de precisión y reembolsos.
9. **D-18 límites:** validar profesionalmente cualquier activación fiscal; no activar CFDI ni impuestos por anticipación; mantener D-04, D-05 y D-06 pendientes; D-21 y D-22 ya están aprobadas con condiciones.
10. **D-21:** definir la máquina exacta de estados; restricción que garantiza que una línea pertenece a la cita de su venta; imputación de anticipos y pagos por línea; reembolsos posteriores al cierre; corrección sin reemisión.
11. **D-21 límites:** no crear varias ventas por cita, split billing, venta multi-cita, división de un ítem en varias líneas ni reemisión mediante segunda venta; D-22 se aprobó por separado con condiciones.
12. **D-14:** implementar `UNIQUE (tenant_id, user_id)`, resolución canónica, fusión atómica/idempotente, rechazo de ciclos y auditoría; justificar o retirar `user_unique_key`.
13. **D-14 dependencias:** cerrar D-08 para consolidación de lealtad, D-15 para vinculación de cuentas y D-20 para retención/anonimización.
14. **D-22:** implementar el ledger aprobado con ítem ejecutado y ejecutor obligatorios, venta y línea opcionales, snapshots inmutables, ajustes compensatorios y liquidaciones separadas; definir con D-04 base, devengo, prioridad y reembolsos, con D-05 redondeo y con D-06 propinas; mantener pendiente la política de servicios ejecutados sin venta.
15. **ADR:** documentar D-01, D-02, D-14, D-16, D-18, D-21 y D-22 cuando el propietario autorice ADR definitivos.

## 5. Ambigüedades restantes

### D-01

Ninguna de producto. Solo quedan requisitos de implementación y la redacción del ADR.

### D-02

No quedan ambigüedades de producto. Las condiciones restantes son técnicas y están delimitadas. D-02 no se marca como completamente aprobada.

### D-14

No quedan ambigüedades de producto sobre identidad, unicidad, detección y límites de la fusión. Permanecen dependencias explícitas de D-08, D-15 y D-20, además de las condiciones técnicas de implementación. D-14 no se marca como completamente cerrada.

### D-16

No quedan ambigüedades de producto sobre asignación por ítem, ausencia de `appointments.barber_id` ni walk-ins sin barbero. Permanecen condiciones de implementación sobre el enum y la máquina de estados, el historial asignado/ejecutor y la capacidad de sucursal. La posibilidad de varios barberos para un mismo servicio no está cubierta por el modelo de un barbero por ítem y requiere decisión posterior si se confirma. La venta y la comisión mantienen dependencias de D-18, D-21 y D-22.

### D-18

No quedan ambigüedades de producto sobre moneda única, precisión entera, impuesto preparado con tasa 0, snapshots y pagos/reembolsos separados. Permanecen condiciones de implementación sobre estados fiscales, campos de saldo, snapshots, migración de moneda y pruebas. La activación fiscal requiere validación de contador o asesor fiscal mexicano. D-18 no aprueba D-21 ni la base de comisión de D-04; D-22 ya está aprobada con condiciones para la fuente.

### D-21

No quedan ambigüedades de producto sobre cardinalidad, venta directa sin cita, unicidad de venta, unicidad de línea, anticipos o conservación histórica. Permanecen condiciones de implementación sobre la máquina exacta de estados, la restricción que vincula cada línea con la cita de su venta, la imputación por línea, los reembolsos posteriores al cierre y las correcciones sin reemisión. Varias ventas por cita y split billing quedan fuera del MVP. D-22 se aprobó por separado con condiciones; D-21 no resuelve las reglas de cancelación y comisión.

### D-22

D-22 está aprobada con condiciones. La Alternativa C separa la comisión de la venta y de la liquidación. Permanecen decisiones de producto: base, devengo, prioridad y política de reembolsos (D-04), redondeo (D-05), propinas (D-06), comisión de servicio ejecutado sin venta y límites exactos de la liquidación parcial. La venta directa sin `appointment_item` no genera comisión automática en el MVP.

## 6. Documentos modificados en Fase 0.6.4

Exactamente los cinco documentos existentes de `docs/fase-0.6.2/`:

1. `01-registro-de-validacion.md`
2. `02-decisiones-aprobadas.md`
3. `03-decisiones-pendientes-y-condiciones.md`
4. `04-impacto-arquitectonico.md`
5. `05-informe-de-cierre.md`

No se creó un documento adicional. No se creó `docs/adr/` ni ningún ADR.

## 7. Confirmación de alcance

- No se modificó código.
- No se crearon migraciones, modelos, controladores, servicios ni tablas.
- No se modificó el modelo físico de base de datos.
- No se ejecutaron migraciones.
- No se instalaron ni modificaron dependencias.
- No se modificó configuración.
- No se modificaron documentos de Fase 0.6 ni 0.6.1.
- No se aprobó ninguna de las 14 decisiones pendientes.
- No se alteraron los estados de D-03 a D-06, D-08 a D-13, D-15, D-17, D-19 ni D-20.
- No se inició Fase 0.7, ningún módulo ni implementación.

## 8. Metodología de gates por módulo

Antes de iniciar un módulo se debe completar y registrar este gate:

| # | Verificación | Evidencia exigida |
|---:|---|---|
| 1 | Decisiones aprobadas necesarias | Referencia a la decisión y fecha de aprobación |
| 2 | Condiciones técnicas de decisiones aprobadas | Condición, criterio de aceptación y estado |
| 3 | Dependencias con otros módulos | Dependencias satisfechas o gates previos |
| 4 | Riesgos de seguridad | Riesgos, mitigaciones y pruebas negativas |
| 5 | Integridad de datos | Restricciones, transacciones e invariantes |
| 6 | Criterios de aceptación | Lista verificable y alcance explícito |
| 7 | Pruebas obligatorias | Casos, datos y resultado esperado |
| 8 | Decisiones pendientes que afecten el diseño | Identificación y bloqueo o exclusión del alcance |
| 9 | Alcance explícito del módulo | Qué incluye y qué no incluye |
| 10 | Autorización de inicio | Autorización expresa del usuario |

Si un módulo no cumple su gate:

- no se inicia ese módulo;
- se explica exactamente qué falta;
- no se detienen automáticamente módulos independientes que sí cumplan;
- no se crean soluciones provisionales que comprometan decisiones pendientes;
- no se marca ninguna condición como cumplida sin evidencia verificable.

## 9. Paquetes de decisión y gates

| Paquete | Decisiones pendientes | Módulos afectados | Regla |
|---|---|---|---|
| Finanzas | D-04, D-05, D-06 | Comisiones, liquidaciones y propinas | D-04 y D-05 se resuelven juntos; D-06 es P2 y diferible si las propinas quedan fuera del MVP. |
| Operación | D-03 | Cancelaciones, no-show, depósitos y reembolsos | La operación básica puede separarse; los efectos financieros requieren D-03. |
| Lealtad y promociones | D-08, D-09 | Lealtad, puntos, canjes y promociones | D-08 conserva la base híbrida aprobada; D-09 no se aprueba por inferencia. |
| SaaS y suscripciones | D-10, D-11, D-12 | Planes, límites, prorrateo y suspensión | Se tratan como paquete por dependencia circular documentada. |
| Identidad, privacidad y portal | D-15, D-19, D-20 | Portal, notificaciones, retención y PII | D-20 es obligatoria antes de producción con datos reales. |
| Catálogo | D-17 | Precios y duración por sucursal | Solo bloquea el alcance multi-sucursal; una sucursal puede usar precio base. |
| Soporte | D-13 | Soporte e impersonación | El MVP puede continuar sin impersonación; no se aprueba acceso implícito. |

D-06 se incorpora al paquete de Finanzas para preservar las 14 decisiones. Su estado sigue siendo `PENDIENTE` y su prioridad P2.

## 10. Plan de transición a Fase 0.7

La siguiente secuencia es una propuesta de orden. No constituye autorización para iniciar ningún módulo.

| Etapa | Alcance | Gate principal |
|---|---|---|
| 0 | Gates técnicos y preparación | Condiciones transversales y condiciones de D-02, D-14, D-16, D-18, D-21 y D-22 |
| 1 | Núcleo administrativo: tenant, identidad, autenticación, roles, permisos, sucursales, clientes y catálogo base | D-01, D-14, D-18 y D-21; D-17 solo para multi-sucursal |
| 2 | Operación: barberos, horarios, agenda, holds, reservaciones, walk-ins y ejecución | D-02 y D-16; D-03 solo para cancelación con efectos financieros |
| 3 | Finanzas: ventas, líneas, pagos, anticipos, reembolsos y caja | D-18 y D-21; D-03 para penalizaciones o reembolsos |
| 4 | Comisiones: ledger, ajustes, devengo y liquidaciones | D-04, D-05 y D-22; D-06 solo si se habilitan propinas |
| 5 | Lealtad y promociones: programas, puntos, canjes y promociones | D-08 y D-09 |
| 6 | SaaS: planes, límites, suscripciones, prorrateo, gracia y suspensión | D-10, D-11 y D-12 |
| 7 | Portal, privacidad y servicios complementarios: portal, notificaciones, retención y soporte | D-15, D-19, D-20 y D-13 |

Cualquier cambio de orden debe justificarse por una dependencia real. La Etapa 0 no implementa código. La Fase 0.7 no se inicia hasta recibir autorización expresa.

## 11. Condiciones técnicas abiertas

Siguen pendientes de implementación y no se consideran cumplidas:

- aislamiento multi-tenant;
- resolución del tenant y contexto de sesión;
- integridad de relaciones;
- concurrencia de reservas y asignaciones;
- locks y mecanismo de disponibilidad;
- idempotencia;
- máquina de estados de citas e ítems;
- integridad de ventas y líneas;
- snapshots financieros;
- ledger de comisiones;
- ajustes compensatorios;
- liquidaciones parciales;
- integridad del ledger de lealtad;
- auditoría;
- pruebas negativas de seguridad;
- pruebas de concurrencia;
- manejo de errores en español;
- prohibición de alterar registros financieros históricos de forma destructiva.

Ninguna de estas condiciones se marca como implementada o cumplida en esta fase.

## 12. Criterios del cierre condicionado

- Arquitectura base documentada.
- Decisiones aprobadas preservadas.
- Decisiones pendientes identificadas.
- Dependencias documentadas.
- Riesgos identificados.
- Gates por módulo definidos.
- Ninguna decisión pendiente aprobada por inferencia.
- Ninguna condición técnica presentada como cumplida sin evidencia.
- Fase 0.7 propuesta, pero todavía no iniciada.
- Las 22 decisiones no están resueltas.
- El producto no está declarado listo para producción.
- La arquitectura no está declarada completamente implementada.

## 13. Siguiente paso

La Fase 0.6.2 queda formalmente en **cierre condicionado**. Las 14 decisiones pendientes conservan su estado. La Fase 0.7 no fue iniciada.

La siguiente acción solo podrá ser el inicio de la Fase 0.7 cuando el propietario lo autorice expresamente. Antes de esa autorización no se implementará código, esquema, migraciones ni módulos.
