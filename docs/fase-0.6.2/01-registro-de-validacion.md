# Fase 0.6.2 — Registro de validación

## 1. Alcance

Este registro contiene únicamente respuestas expresas del propietario. El silencio no se interpreta como aprobación.

**Fecha de actualización:** 2026-11-18.
**Decisiones revisadas:** D-01, D-02, D-07, D-14, D-16, D-18, D-21 y D-22.
**Decisiones no revisadas:** D-03 a D-06, D-08 a D-13, D-15, D-17, D-19 y D-20.

## 2. Estados utilizados

| Estado | Significado |
|---|---|
| PENDIENTE | No hay respuesta expresa del propietario y la decisión aún no se ha presentado. |
| PRESENTADA — PENDIENTE DE RESPUESTA | La decisión ya se presentó; no hay respuesta expresa y no se registra aprobación. |
| APROBADA | Aprobada sin ambigüedades de producto pendientes. |
| APROBADA CON CONDICIONES | Aprobada, pero con condiciones técnicas delimitadas que deben cumplirse en implementación. |
| MODIFICACIÓN SOLICITADA | El propietario pidió cambios; no está cerrada. |
| RECHAZADA | Rechazada expresamente. |
| POSPUESTA | Diferida expresamente; no bloquea lo que se va a implementar. |

## 3. Registro

| ID | Tema | Prioridad | Estado | Decisión registrada | Condiciones / notas | Fecha |
|---|---|---|---|---|---|---|
| D-01 | Identidad del tenant en URL | P0 | APROBADA | Rutas `/app/{tenantSlug}` y `/b/{tenantSlug}`; slug global único, editable y con alias; sesión vinculada al tenant; sucursal por `public_id`. | Ambigüedades resueltas. Detalle en `02-decisiones-aprobadas.md` y `04-impacto-arquitectonico.md`. | 2026-11-17 |
| D-02 | Holds y reservaciones pendientes | P0 | APROBADA CON CONDICIONES | Hold de 10 min (5–20 configurable), sin depósito; token opaco; expiración lógica; exclusión con mutex por barbero/día y locking reads. | Pasa de `MODIFICACIÓN SOLICITADA` a `APROBADA CON CONDICIONES` tras validación técnica. D-16 ya resolvió la nulabilidad de barbero/bloqueo. Condiciones en `03-decisiones-pendientes-y-condiciones.md`. | 2026-11-17 |
| D-03 | Cancelación y no-show | P1 | PENDIENTE | Sin respuesta en esta fase. | Parte de no-show ya aprobada en Fase 0.6. | — |
| D-04 | Base de comisión | P1 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-05 | Redondeo de comisiones y puntos | P1 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-06 | Propinas | P2 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-07 | Tarjeta de lealtad única | P0 | APROBADA PREVIAMENTE | Una tarjeta por cliente y barbería, cuentas independientes por programa, QR opaco y ledger inmutable. | No requiere nueva aprobación; el propietario ordenó mantenerla. | 2026-11-17 |
| D-08 | Base y vencimiento de lealtad | P1 | PENDIENTE | Sin respuesta en esta fase. | Base híbrida ya aprobada; vencimiento/redondeo abiertos. | — |
| D-09 | Apilamiento de promociones | P1 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-10 | Límites de planes y exceso | P1 | APROBADA | Registro posterior del 25/11/2026; texto íntegro en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. | Estado original en esta validación: `PENDIENTE`. Aprobada por el propietario el 25/11/2026 como paquete con registro individual; sin implementación autorizada. | 25/11/2026 |
| D-11 | Prorrateo y cambios de plan | P1 | APROBADA | Registro posterior del 25/11/2026; texto íntegro en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. | Estado original en esta validación: `PENDIENTE`. Aprobada por el propietario el 25/11/2026 como paquete con registro individual; sin implementación autorizada. | 25/11/2026 |
| D-12 | Gracia, suspensión y datos por impago | P1 | APROBADA | Registro posterior del 25/11/2026; texto íntegro en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. | Estado original en esta validación: `PENDIENTE`. Aprobada por el propietario el 25/11/2026 como paquete con registro individual; sin implementación autorizada. | 25/11/2026 |
| D-13 | Soporte e impersonación | P1 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-14 | Identidad y duplicados de clientes | P0 | APROBADA CON CONDICIONES | `users` global; `customers` por tenant; email/teléfono de cliente no únicos; detección y fusión administrativa auditada dentro del tenant. | Condiciones de identidad, fusión, lealtad, consentimientos y trazabilidad en `03-decisiones-pendientes-y-condiciones.md`. Depende de D-08, D-15 y D-20; D-16 ya definió la representación de walk-ins. | 2026-11-17 |
| D-15 | Cuenta de cliente multi-tenant | P1 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-16 | Walk-ins unificados | P0 | APROBADA CON CONDICIONES | Alternativa B: barbero por `appointment_item`; sin `appointments.barber_id`; `barber_id` y bloqueo nullable solo con estado válido; walk-in sin barbero no bloquea agenda. | Condiciones de asignación, estados, D-02, historial, comisiones, integridad y capacidad en `03-decisiones-pendientes-y-condiciones.md` y `04-impacto-arquitectonico.md`. D-18 fija moneda, precisión e impuesto; D-21 y D-22 ya están aprobadas con condiciones. | 2026-11-17 |
| D-17 | Precios y servicios por sucursal | P1 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-18 | Moneda, importes, impuestos y precisión | P0 | APROBADA CON CONDICIONES | Alternativa B: una moneda por tenant, ISO 4217, unidades menores enteras, tasas en bps, impuesto configurable con tasa 0 en MVP, snapshots y sin fiscalidad activa. | Condiciones de estado fiscal, cobros/reembolsos, ejemplo corregido, descuentos, snapshots, cambio de moneda, comisiones, propinas y frontera fiscal en `03-decisiones-pendientes-y-condiciones.md`. Depende de D-04, D-05, D-06, D-11, D-17 y D-20; la fuente de comisión está en D-22, aprobada con condiciones; D-21 también está aprobada con condiciones. | 2026-11-17 |
| D-19 | Canales de notificación | P2 | PENDIENTE | Sin respuesta en esta fase. | — | — |
| D-20 | Retención y eliminación de PII | P1 | PENDIENTE | Sin respuesta en esta fase. | Requiere validación legal cuando se revise. | — |
| D-21 | Una venta por cita en MVP | P0 | APROBADA CON CONDICIONES | Alternativa A: una venta por cita, líneas múltiples, pagos/anticipos/reembolsos separados, ventas directas sin cita y `UNIQUE (tenant_id, appointment_id)`. | Condiciones de estados de venta, unicidad por ítem, idempotencia, integridad entre tenants, anticipos, correcciones y alcance futuro en `03-decisiones-pendientes-y-condiciones.md` y `04-impacto-arquitectonico.md`. Depende de D-16 y D-18; D-22 se aprobó por separado con condiciones; no aprueba D-03/D-04/D-05/D-06. | 2026-11-17 |
| D-22 | Fuente de la comisión | P0 | APROBADA CON CONDICIONES — ALTERNATIVA C | `commission_entries` es el registro principal e histórico de la comisión; no depende exclusivamente de cita, venta ni pagos. Referencia obligatoria al `appointment_item` ejecutado y al barbero ejecutor; venta y línea opcionales; snapshots, ajustes y liquidaciones separadas. | Base, devengo, prioridad y política de reembolsos en D-04; redondeo en D-05; propinas en D-06. La venta directa sin ítem no genera comisión automática; el servicio ejecutado sin venta sigue pendiente. Detalle en `02-decisiones-aprobadas.md`, `03-decisiones-pendientes-y-condiciones.md` y `04-impacto-arquitectonico.md`. | 2026-11-18 |

## 4. Resumen

Resumen histórico de la validación del 18/11/2026:

| Estado | Cantidad |
|---|---:|
| APROBADA | 1 |
| APROBADA CON CONDICIONES | 6 |
| APROBADA PREVIAMENTE | 1 |
| PENDIENTE | 14 |
| **Total** | **22** |

Estado actual tras el registro formal del 25/11/2026:

| Estado | Cantidad |
|---|---:|
| APROBADA | 4 |
| APROBADA CON CONDICIONES | 6 |
| APROBADA PREVIAMENTE | 1 |
| PENDIENTE | 11 |
| **Total** | **22** |

D-21 y D-22 están aprobadas con condiciones. D-10, D-11 y D-12 pasaron a `APROBADA` por respuesta expresa del propietario del 25/11/2026, conservando sus estados históricos en las notas de las filas. Quedan 11 decisiones pendientes sin respuesta.

## 5. Regla de actualización

Este registro solo se actualizará cuando el propietario responda expresamente. Las decisiones no revisadas permanecen pendientes, aunque exista una recomendación técnica en Fase 0.6.1. D-10, D-11 y D-12 se actualizaron el 25/11/2026 por respuesta expresa del propietario y no por inferencia. D-22 está registrada como aprobada con condiciones; su recomendación técnica no se confunde con una aprobación sin condiciones.

D-02 no se considera aprobada sin condiciones: su mecanismo es coherente, pero mantiene condiciones técnicas delimitadas antes de implementar. D-16 ya resolvió la nulabilidad de barbero/bloqueo en walk-ins y no modifica retroactivamente D-02.

D-14 queda aprobada con condiciones: el algoritmo de consolidación de lealtad se difiere a D-08, la vinculación de cuentas a D-15 y la retención de datos a D-20.

D-16 queda aprobada con condiciones: el modelo de asignación por servicio y los walk-ins sin barbero están aprobados, pero los estados exactos, el historial de reasignaciones, la capacidad de sucursal y los detalles de venta/comisión dependen de implementación, D-21 y las condiciones de D-22.

D-18 queda aprobada con condiciones: la arquitectura monetaria y los snapshots están aprobados; la activación fiscal, la base de comisión, el redondeo de comisiones y las propinas dependen de validación profesional y de D-04, D-05 y D-06. D-22 ya define el ledger de comisión, pero no fija la base ni el redondeo. La venta única por cita ya está aprobada con condiciones en D-21. El impuesto cero no se interpreta como exención.

D-21 queda aprobada con condiciones: Alternativa A, una venta por cita, con varias líneas, pagos/anticipos/reembolsos separados, ventas directas sin cita y `UNIQUE (tenant_id, appointment_id)`. Permanecen la máquina exacta de estados, la imputación por línea y las correcciones. D-22 se aprobó por separado con condiciones.

D-22 queda aprobada con condiciones — Alternativa C: `commission_entries` como ledger independiente, con referencia obligatoria al ítem ejecutado y al ejecutor, referencias financieras opcionales, snapshots inmutables, ajustes compensatorios y liquidaciones separadas. No resuelve D-04, D-05 ni D-06; tampoco reabre D-16, D-18 ni D-21.

## 6. Cierre condicionado de Fase 0.6.4

**Fecha:** 2026-11-18.

El propietario autorizó la Opción B: cierre condicionado de la arquitectura base y preparación de la Fase 0.7 con gates por módulo.

Este registro no cambia ningún estado ni conteo:

| Estado | Cantidad |
|---|---:|
| APROBADA | 1 |
| APROBADA CON CONDICIONES | 6 |
| APROBADA PREVIAMENTE | 1 |
| PENDIENTE | 14 |
| **Total** | **22** |
| ADR | 0 |

Las 14 decisiones pendientes conservaban su estado en esa fecha; ninguna fue aprobada por inferencia en el cierre del 18/11/2026. Registro posterior: el 25/11/2026 el propietario aprobó expresamente D-10, D-11 y D-12 como paquete con registro individual, quedando 11 decisiones pendientes. La Fase 0.7 no fue iniciada y requiere autorización expresa posterior.
