# Decisión D-08 — Devengo, disponibilidad, vencimiento y consolidación de puntos

- **Fecha:** 27 de noviembre de 2026.
- **Naturaleza:** **APROBADA POR EL PROPIETARIO el 27/11/2026.** Las nueve decisiones listadas en la sección 10 son obligatorias.
- **Alcance:** reglas de devengo, disponibilidad, vencimiento, desactivación, versionado y alcance de D-08. El núcleo técnico fue implementado en el Bloque 9 y endurecido en el Bloque 9.2 sin migraciones ni cambios de base de datos.
- **Dependencia activa:** D-05 no resuelve expresamente el redondeo aplicable a puntos; el cálculo quedó aislado y no se activan devengos reales hasta resolver ese bloqueo.
- **Bloqueo de fuente:** no existe módulo de ventas, pagos ni reembolsos en el código; no se crearon modelos ni relaciones para simularlos. El motor recibe datos explícitos y no está conectado a eventos comerciales.
- **Regla de gobernanza:** la aprobación de D-08 no aprueba D-05, D-09, D-15, D-19, D-20 bloque B ni autorizaciones de implementación distintas de las reglas aquí aprobadas.

## 1. Estado heredado

| Fuente | Contenido vigente |
|---|---|
| `docs/fase-0.6.2/02-decisiones-aprobadas.md:334-399` | D-07 aprobada: una tarjeta por `(tenant_id, customer_id)`, una cuenta por `(card_id, program_id)`, ledger inmutable y QR opaco. |
| `docs/fase-0.6.1/02-analisis-detallado.md:285-319` | Base híbrida aprobada: puntos por gasto y sellos por visita. Subconjunto abierto: momento de devengo, vencimiento y redondeo. |
| `docs/fase-0.6.1/04-propuesta-de-resolucion.md:157-173` | P-08 propone devengo al completar y cobrar, 12 meses configurables, FIFO, expiración compensatoria y reversos. |
| `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:948-950` | D-08 continúa `PENDIENTE`; depende de D-05, D-07 y D-20. |
| `docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:24-32` | D-08 no puede diferirse al implementar consolidación de lealtad; no resuelve reintentos genéricos ni cuenta global. |
| `database/migrations/2026_11_26_000011_create_loyalty_structure.php:11-91` | Existen `loyalty_programs`, `loyalty_cards`, `loyalty_accounts` y `loyalty_ledger_entries`, sin movimientos ni operación de puntos. |

La existencia de tablas **no** implica funcionalidad terminada. Hoy no hay devengo, saldo, vencimiento, canje, consumo FIFO ni notificaciones.

## 2. Glosario operativo

| Término | Definición propuesta |
|---|---|
| Punto | Unidad entera de lealtad, sin fracciones. |
| Visita / sello | Unidad binaria por ocasión elegible; una venta elegible genera a lo sumo un sello. |
| Base híbrida | Acumulación simultánea de puntos por gasto neto y de un sello por visita. Ya aprobada; no se reabre. |
| Devengo | Hecho que crea el derecho: servicio completado **y** venta cobrada en su totalidad. |
| Disponible | Punto devengado, no vencido, no revertido y no consumido. |
| Pendiente | Operación aún no devengada; es informativa, no entra al ledger ni puede canjearse. |
| Lote | Conjunto de puntos devengados por un mismo movimiento, con fecha de devengo y vigencia propia. |
| Vencimiento | Movimiento compensatorio que reduce puntos de un lote vencido; nunca edición del saldo. |
| Reverso | Movimiento negativo que anula total o parcialmente un devengo previo. |
| Regla versionada | Snapshot de la regla aplicable al devengo; no se reescribe retrospectivamente. |

## 3. Recomendación resumida

| Tema | Regla recomendada |
|---|---|
| **A. Devengo** | Al completar el servicio y cobrar la venta en su totalidad. Nunca al reservar, registrar la venta ni recibir un anticipo aislado. |
| **Pagos parciales/anticipos** | No generan puntos por sí solos. El devengo ocurre cuando la venta queda saldada y el servicio está completado; el anticipo se imputa a esa venta, no se cuenta dos veces. |
| **Descuentos** | Puntos sobre el importe neto efectivamente cobrado por servicios elegibles, después de descuentos y reembolsos, sin impuestos ni propinas. `floor` una sola vez por venta devengada. |
| **Cancelaciones/reembolsos** | Antes del devengo: no hay movimiento. Después: movimiento compensatorio con referencia al devengo original; nunca borrado ni edición. |
| **B. Disponibilidad** | Inmediata desde el devengo. Se consultan por separado `pendiente`, `disponible`, `vencido` y `revertido`; sólo `disponible` es susceptible de uso futuro. |
| **Reversión antes de disponibilidad** | La operación pendiente desaparece; no se crea asiento. Si ya devengó, se revierte por asiento compensatorio. |
| **C. Vencimiento** | Individual por lote desde la fecha de devengo; 12 meses calendario por defecto, configurable por programa, `0 = sin vencimiento`. Consumo futuro FIFO. |
| **Programa desactivado** | No devenga operaciones nuevas; los lotes existentes conservan su vencimiento original. Sin aceleración automática. |
| **Notificación** | Aviso informativo 30 días antes del vencimiento, sujeto a D-19 y D-20 bloque B. Hoy no se envía nada. |
| **D. Consolidación** | Saldo = suma de deltas del ledger por cuenta. Sin saldos disponibles negativos por redondeo ni ajustes no autorizados. Historial append-only. |
| **E. Consistencia** | Transacción atómica, idempotencia por clave tenant-scoped, bloqueo de cuenta, ledger inmutable, reversos compensatorios y zona horaria del tenant. |

## A. Devengo

### A.1 Momento

**Recomendación:** devengar cuando se cumplen simultáneamente:

1. el servicio o la línea de servicio está en estado `completed`;
2. la venta asociada está `paid` / saldada;
3. existe una tarjeta y una cuenta de programa elegible activas en el tenant;
4. la operación no está cancelada, reembolsada ni marcada como no-show.

No se devenga con la reservación, con la creación de la venta, con un pago parcial ni con un anticipo que aún no cubre el total.

### A.2 Alternativas evaluadas

| Alternativa | Resultado | Razón |
|---|---|---|
| Devengo al reservar | Descartada | Genera derechos por servicios no ejecutados y pasivos antes del hecho generador. |
| Devengo al registrar la venta | Descartada | La venta puede quedar impaga; requiere revertir masivamente. |
| Devengo al completar el servicio, sin exigir cobro | Descartada | Introduce puntos por operaciones no liquidadas. |
| Devengo proporcional por cada pago parcial | Descartada para el MVP | Fragmenta el `floor`, multiplica idempotencias y requiere Regla de reparto de anticipos no aprobada. |
| **Completar + cobrar totalmente** | **Recomendada** | Coincide con P-08, reduce reversos y mantiene un único evento por venta. |

Si el propietario desea acumulación proporcional por abonos, esa es una modificación expresa de D-08 y debe aprobarse por separado; no se asume por inferencia.

### A.3 Anticipos y pagos parciales

- El anticipo es una imputación de pago a una venta futura o abierta; **no** es un evento de puntos.
- Los pagos parciales actualizan el estado de cobro de la venta y el importe `pendiente`, pero no insertan filas en `loyalty_ledger_entries`.
- Cuando el último pago cancela el saldo y el servicio ya está completado, se calcula el devengo sobre el total neto de la venta, incluyendo anticipos ya aplicados, con una sola clave de idempotencia.
- Un reembolso de anticipo antes del devengo sólo ajusta el importe pendiente; no genera asiento negativo.

### A.4 Base, descuentos y redondeo

- Base recomendada: importe neto cobrado por servicios elegibles, después de descuentos aplicados y reembolsos, excluyendo impuestos y propinas.
- La base neta exacta de comisiones pertenece a D-04 y sigue pendiente; D-08 no la aprueba ni la modifica.
- El redondeo recomendado heredado es `floor` por transacción de devengo (venta), sin fracciones y sin compensar entre líneas. D-05 mantiene su propia aprobación pendiente.
- Una venta con varios servicios genera un solo cálculo de puntos y un solo sello; no se aplica `floor` por línea.
- Si un descuento proviene de promoción o cupón, su compatibilidad con lealtad pertenece a D-09 y no se decide aquí.

### A.5 Cancelación, no-show y devolución

| Hecho | Tratamiento recomendado |
|---|---|
| Cancelación antes de completar/cobrar | Sin puntos ni sello; se limpia el estado pendiente informativo. |
| No-show | Sin puntos ni sello. |
| Cancelación después de devengar | Movimiento compensatorio negativo con la misma magnitud del devengo original. |
| Reembolso parcial | Reverso proporcional calculado con la misma regla sobre el importe reembolsado, limitado al devengo original; sin recalcular el histórico. |
| Corrección administrativa | Movimiento separado con motivo y actor, nunca edición del asiento original. |

## B. Disponibilidad

### B.1 Estados visibles

Se recomienda exponer cuatro magnitudes separadas:

1. **Pendiente:** operaciones abiertas o pagas parcialmente; informativo, sin ledger.
2. **Disponible:** puntos devengados no vencidos, no revertidos y no consumidos.
3. **Vencido:** puntos retirados por movimiento de expiración.
4. **Revertido / ajustado:** puntos anulados por reverso o corrección.

Sólo la magnitud `disponible` debe considerarse utilizable por una futura capacidad de canje.

### B.2 Periodo de espera

**Recomendación:** sin periodo de espera artificial tras el devengo. El servicio completado y cobrado genera disponibilidad inmediata.

Alternativa descartada: retener puntos 7 o 30 días para cubrir devoluciones. Produce sorpresa para el cliente, aumento de soporte y un segundo estado de “pendiente” difícil de explicar. La protección adecuada es el reverso compensatorio, no la retención.

### B.3 Reversión antes de disponibilidad

- Si la venta se cancela antes del devengo: no existe asiento que revertir; el estado pendiente desaparece.
- Si el servicio se revierte después del devengo: se crea un asiento negativo referenciado al devengo original.
- Mientras D-09 no habilite canjes, no puede existir consumo previo al reverso; por eso el caso “puntos ya gastados” queda bloqueado y no se resuelve aquí.

## C. Vencimiento

### C.1 Regla recomendada

- Cada devengo crea un lote con fecha propia de generación.
- Vigencia default: **12 meses calendario** desde la fecha de devengo.
- Configurable por programa: entero positivo en meses; `0 = sin vencimiento`.
- Consumo futuro en orden FIFO: lote más antiguo primero; desempate por identificador del asiento.
- La expiración se registra como movimiento negativo por lote, con motivo uniforme y clave de idempotencia propia.

### C.2 Alternativas descartadas

| Alternativa | Resultado | Razón |
|---|---|---|
| Sin vencimiento | Descartada como default | Pasivo creciente e indefinido; D-08 exige control. |
| Vencimiento por inactividad | Descartada | Penaliza al cliente ocasional y depende de visitas, no del derecho devengado. |
| Vencimiento por campaña | Descartada para D-08 | Pertenece al lenguaje de promociones; depende de D-09. |
| Vencimiento general al desactivar programa | Descartada sin aprobación | Cambia una condición ya devengada y puede tener implicaciones legales/comerciales. |
| **Vencimiento individual por lote** | **Recomendada** | Predecible, auditable y compatible con FIFO. |

### C.3 Programa desactivado

- `is_active = false` bloquea nuevos devengos en ese programa.
- No cancela, acelera ni extiende lotes ya devengados.
- Los saldos de programas inactivos siguen consultables para reporte y soporte.
- Las operaciones pendientes no se convierten en puntos por la desactivación.
- Cualquier política de cancelación masiva de puntos requiere aprobación del propietario y validación con D-20 bloque B.

### C.4 Notificación

- Recomendación: aviso informativo único 30 días antes del vencimiento del lote, con fecha efectiva y programa.
- Dependencias: D-19 decide proveedor/canal; D-20 bloque B decide retención, consentimiento y datos personales utilizables.
- Estado: **bloqueada**. No se envía notificación ni se almacena nueva PII en este bloque.

## D. Consolidación y saldo

### D.1 Cálculo

Saldo disponible por `(tenant_id, card_id, program_id)`:

`Σ deltas positivos devengados - Σ vencimientos - Σ reversos - Σ ajustes negativos - Σ canjes futuros`

Los canjes futuros dependen de D-09 y no se habilitan aquí.

### D.2 Saldos negativos

- El redondeo no puede producir negativos porque todos los deltas de devengo son enteros y `floor` se aplica una vez por venta.
- Un ajuste administrativo negativo no debe exceder el saldo disponible salvo motivo explícito y aprobación de política separada.
- Un reverso posterior a un devengo consume el saldo disponible; si D-09 llegara a permitir canjes previos, el tratamiento del excedente negativo debe decidirse con D-09 antes de implementarse.
- Nunca se corrige un saldo borrando o editando el ledger.

### D.3 Ajustes administrativos

- Todo ajuste es una entrada nueva con actor, motivo, fecha, tenant, cuenta y referencia.
- Los ajustes no recalculan reglas históricas ni cambian el `rule_version` de devengos anteriores.
- La autorización para ajustes requiere un permiso específico que hoy no existe; no se inventa ni se asigna en D-08.

### D.4 Historial auditable

- `loyalty_ledger_entries` es append-only: sin `UPDATE` ni `DELETE`.
- Cada entrada conserva `public_id`, tenant, cuenta, idempotencia, delta de puntos, delta de visitas, tipo de fuente, id de fuente, motivo, metadata y fecha.
- Los snapshots de regla, desglose económico completo, zona horaria y programa viajan en metadata sin exponer token, hash, PII ni secretos.
- La metadata conserva `idempotency_fingerprint` y el payload original como evidencia; la comparación se hace contra el payload de la solicitud; sin huella en una entrada previa, el reintento falla explícitamente.

## E. Precisión y consistencia

| Requisito | Regla técnica recomendada |
|---|---|
| Transaccionalidad | Devengo, entrada de ledger, incremento de versión de cuenta y auditoría en una sola transacción de BD. |
| Idempotencia | Clave única por tenant derivada de la fuente estable, por ejemplo `sale:{sale_public_id}:earn`. Misma clave y mismo payload devuelven el resultado original; misma clave con payload distinto falla con conflicto. |
| Concurrencia | Bloqueo de la fila de cuenta e inserción única de la clave; `loyalty_accounts.version` como control de cambios concurrentes. |
| Ledger inmutable | Sólo `INSERT`. Correcciones y vencimientos son entradas nuevas. |
| Reversión | Entrada negativa con referencia al devengo y a la referencia de origen; mismo tenant, cuenta y programa; acumulado limitado; nunca borrado. |
| Fechas | Timestamps en UTC; fecha comercial y vencimiento calculados en la zona horaria del tenant, con `Y-m-d` estricto en entradas. |
| Doble acumulación | Un devengo por venta elegible; clave de idempotencia por tenant y estado final de la fuente verificado antes de insertar. |
| Aislamiento | Ninguna operación puede referenciar cuenta, tarjeta, cliente o programa de otro tenant. |

## 5. Dependencias y bloqueos separados

| Decisión | Qué depende de ella | Bloqueo concreto |
|---|---|---|
| **D-05** | Redondeo exacto de puntos y reversos | El documento usa `floor` como propuesta heredada. Si D-05 aprueba otra regla, D-08 debe revisarse antes de implementar. |
| **D-07** | Tarjeta única y cuentas por programa | Ya aprobada; no se reabre. |
| **D-09** | Canje, consumo FIFO efectivo, apilamiento con promociones y reverso después de canje | D-08 define lotes y FIFO como modelo, pero no habilita gasto ni descuento. Reverso con puntos ya consumidos queda sin decidir. |
| **D-15** | Cuenta global multi-tenant del cliente | D-08 sólo consolida dentro de `(tenant_id, card_id, program_id)`. No decide titularidad global ni participación entre tenants. |
| **D-19** | Notificación de vencimiento | Sin proveedor/canal aprobado no se envía aviso. |
| **D-20 bloque B** | Retención del ledger, anonimización y datos de contacto para avisos | El ledger no se elimina; la notificación y cualquier tratamiento de PII quedan bloqueados. |
| **D-04 / D-18** | Base neta e impuestos | D-08 propone base neta sin impuestos ni propinas, pero no cierra la definición fiscal de D-04/D-18. |

## 6. Impacto técnico

- El núcleo técnico usa las migraciones autorizadas del Bloque 9: configuración de puntos en `loyalty_programs`, `loyalty_point_lots` y unicidad `(tenant_id, idempotency_key)` en `loyalty_ledger_entries`.
- El Bloque 9.2 no requirió cambio de esquema: la huella viaja en metadata, el origen del reverso se identifica con `public_id`, `source_public_id` y `loyalty_point_lots.ledger_entry_id`.
- No existe tabla de canjes; D-07 la menciona como `loyalty_redemptions`, pero D-09 sigue pendiente y no se crea nada aquí.
- `loyalty_accounts.version` existe y es compatible con control de concurrencia.
- La auditoría actual sanea claves sensibles; la metadata del motor debe prohibir explícitamente `token`, `token_hash`, `token_hint`, correo, teléfono y saldos inesperados en logs.

## 7. Riesgos

| Riesgo | Mitigación propuesta |
|---|---|
| Doble acumulación por reintento | Idempotencia tenant-scoped y unicidad de fuente. |
| Pasivo ilimitado | Vencimiento por lote y reporte de saldo por programa. |
| Puntos por ventas impagas | Exigir servicio completado y venta saldada. |
| Reversos que borran historial | Sólo movimientos compensatorios. |
| Cambio de regla que altera saldos antiguos | Snapshot por devengo y no recálculo retrospectivo. |
| Saldo negativo por ajuste | Límite al saldo disponible y motivo obligatorio. |
| Notificación con PII sin base legal | Bloqueo por D-19 y D-20 bloque B. |
| Confusión entre pendiente y disponible | Cuatro magnitudes separadas en UI/reportes futuros. |

## 8. Invariantes

1. Un devengo por venta elegible, nunca por reserva ni anticipo aislado.
2. Un sello por visita, con independencia del número de servicios.
3. Puntos enteros; `floor` por transacción de devengo.
4. Toda modificación de saldo es una entrada nueva e inmutable.
5. Toda reversión referencia al movimiento original.
6. Ningún movimiento cruza tenants, programas, tarjetas o cuentas.
7. Ningún movimiento expone token, hash, hint ni PII en metadata o auditoría.
8. El saldo disponible nunca es negativo por redondeo ni por ajuste no autorizado.
9. Las reglas se aplican por versión snapshot; el histórico no se reescribe.
10. D-08 no habilita canjes, promociones, beneficios, cuenta global ni borrado.

## 9. Casos de prueba derivados

Los casos ejecutables están en `docs/producto/matriz-escenarios-puntos.md`. Los casos del Bloque 9 se ejecutaron con 23 pruebas y 65 aserciones; el Bloque 9.2 añadió 26 pruebas unitarias con 60 aserciones y casos aislados de conflicto, replay, reversos, fechas y reconciliación, sin ejecutarlos sobre BD protegida. Cubren: venta pagada, anticipo, pago parcial, cancelación, reembolso, descuento, múltiples servicios, vencimiento, programa desactivado, cambio de reglas, reintento y concurrencia.

## 10. Decisiones aprobadas por el propietario

1. **Momento de devengo:** completar + cobrar totalmente, con anticipos y parciales como pendientes.
2. **Base:** neto cobrado por servicios elegibles, sin impuestos ni propinas, con descuentos deducidos antes del cálculo.
3. **Redondeo:** `floor` una sola vez por venta queda aprobado dentro de D-08, pero su aplicación efectiva está sujeta a D-05; no se activa hasta resolver esa dependencia.
4. **Disponibilidad:** inmediata al devengo, sin periodo de espera, con `pendiente/disponible/vencido/revertido` separados.
5. **Vencimiento:** 12 meses calendario configurables por programa, `0 = sin vencimiento`, por lote y FIFO.
6. **Desactivación:** no acelera vencimientos, no convierte pendientes en disponibles y no altera movimientos históricos.
7. **Aviso previo:** 30 días antes queda aprobado como regla comercial, pero bloqueado por D-19 y D-20 bloque B; no se implementa notificación.
8. **Versionado:** snapshot por devengo, sin recálculo retrospectivo.
9. **Alcance:** D-08 no habilita canjes, promociones, cupones, cuenta global multi-tenant ni retención/eliminación.

## 11. Regla de cierre

D-08 está **APROBADA, IMPLEMENTADA como núcleo técnico y ENDURECIDA en el Bloque 9.2**. El motor quedó aislado: el calculador de producción lanza una excepción mientras D-05 no resuelva su aplicación, y no existe fuente de verdad de ventas, pagos ni reembolsos que permita conectar devengos reales. No se aprobaron D-05, D-09, D-15, D-19 ni D-20 bloque B; no se crearon permisos ni se habilitaron canjes, promociones, cuenta global, notificaciones ni eliminación de datos.
