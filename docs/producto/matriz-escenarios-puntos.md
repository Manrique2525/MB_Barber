# Matriz de escenarios — Devengo, vencimiento y consolidación de puntos

- **Fecha:** 27 de noviembre de 2026.
- **Naturaleza:** **APROBADA POR EL PROPIETARIO** como matriz de escenarios de D-08. Las pruebas aprobadas se implementaron en el Bloque 9, con cálculo aislado por D-05.
- **Propósito:** traducir las decisiones D-08 a escenarios verificables. Los escenarios marcados `BLOQUEADO` siguen sin ejecutarse.
- **Estado de ejecución:** 23 pruebas automatizadas del Bloque 9 pasaron. El Bloque 9.2 añadió endurecimiento contable; 26 pruebas unitarias con 60 aserciones pasaron y las pruebas de integración aisladas quedaron preparadas pero no ejecutadas sobre BD protegida; no se conectaron ventas, pagos ni reembolsos inexistentes.
- **Documentos relacionados:** `docs/producto/decision-devengo-vencimiento-puntos.md`, `docs/producto/modelo-contable-puntos-lealtad.md`.

## Leyenda

| Símbolo | Significado |
|---|---|
| `P` | Estado pendiente informativo; **sin entrada en ledger**. |
| `+N` | Devengo de `N` puntos enteros. |
| `+1` / `-1` | Alta o reversión de visita/sello. |
| `-N` | Movimiento negativo compensatorio, de vencimiento o de ajuste. |
| `D` | Saldo disponible. |
| `R` | Movimiento revertido. |
| `V` | Lote vencido. |
| `BLOQUEADO` | No se decide o habilita aquí; depende de D-09, D-15, D-19 o D-20 bloque B. |

Toda clave de idempotencia es por tenant. Ningún escenario incluye token, hash ni pista en movimientos o auditoría.

## 1. Escenarios obligatorios

| ID | Escenario | Hecho evaluado | Movimiento ledger esperado | Saldo y visibilidad | Invariante verificada | Dependencias |
|---|---|---|---|---|---|---|
| ES-01 | Venta pagada completamente | Servicio `completed`, venta `paid`, programa activo y tarjeta vigente | `+N` puntos y `+1` visita con clave `sale:{sale_public_id}:earn` | `D` inmediato; sin `P` residual | Un devengo por venta; un sello por visita | D-05 para `floor` |
| ES-02 | Venta con anticipo | Anticipo recibido antes de completar el servicio | Anticipo: `P`, sin asiento. Al completar y saldar: `+N`, `+1` | Antes: no disponible. Después: `D` | Anticipo imputado una sola vez; nunca enteros duplicados | D-04 para imputación exacta |
| ES-03 | Venta con pago parcial | Venta abierta con pagos parciales | Cada abono: `P`, sin asiento. Sólo al saldo cero y servicio completado: `+N`, `+1` | Mientras tanto: `P`; después: `D` | Sin acumulación progresiva por abono | Aprobación expresa si se quiere proporcional |
| ES-04 | Servicio cancelado | Cancelación antes o después del devengo | Antes: `P` se limpia, sin asiento. Después: `-N`, `-1` | Antes: sin saldo. Después: disminuye; el sello se revierte | Cancelación antes del devengo no crea derechos; después se compensa | D-03 para política de cancelación |
| ES-05 | Completado y posteriormente reembolsado | Reembolso total o parcial tras ES-01 | Total: `-N`, `-1`. Parcial: `-N'`, sin `-1` salvo reverso total | Disminuye; el asiento original queda en historial | Reverso por asiento, nunca borrado; sin recálculo | D-09 si los puntos ya fueron canjeados |
| ES-06 | Descuento aplicado | Venta con descuento no promocional | `+floor(neto_tras_descuento * tasa)` y `+1` | `D` sobre base neta | Descuento se deduce antes del cálculo; `floor` una vez | D-04, D-05; D-09 si es cupón/promo |
| ES-07 | Cliente con varios servicios en una venta | Una venta con varias líneas elegibles | Un `+N` sobre suma neta de líneas; un solo `+1` | `D` agregado por programa | No se aplica `floor` por línea ni un sello por servicio | Regla de programa único por venta |
| ES-08 | Puntos vencidos | Lote alcanza 12 meses configurados | Por lote FIFO: `-remaining_points`, clave `expiry:{lot_public_id}:{fecha_comercial}` | Lote pasa a `V`; saldo no negativo | Expiración es movimiento; nunca edición del saldo | Aviso previo bloqueado por D-19/D-20B |
| ES-09 | Programa desactivado | `is_active=false` con lotes existentes y ventas abiertas | Sin nuevos `sale.earn`; lotes existentes conservan `expires_at`; `P` no se convierte | Saldos consultables; sin aceleración | Desactivar no reescribe derechos ya devengados | D-20B para cualquier cancelación masiva |
| ES-10 | Cambio de reglas del programa | Vigencia, tasa o versión cambia entre dos ventas | Cada `sale.earn` congela `rule_version`; la regla nueva aplica sólo al futuro | Saldos antiguos estables | Sin recálculo retrospectivo | D-05 para redondeo versionado |
| ES-11 | Operación repetida por error o reintento | Misma venta enviada dos veces con la misma clave | Primera: `+N`, `+1`. Segunda: sin asiento nuevo; devuelve resultado original | Saldo idéntico al de una sola operación | Idempotencia `(tenant_id, idempotency_key)` | D-05 no; gobernanza de reintentos separada |
| ES-12 | Dos operaciones simultáneas sobre la misma cuenta | Dos ventas elegibles concurrentes | Bloqueo de cuenta/unicidad; una entrada gana, la otra espera y valida clave | Dos entradas distintas si las fuentes son distintas; ninguna duplicada | `version` evita sobrescritura; sin saldo perdido | Aislamiento de BD y política de bloqueo |

## 2. Escenarios complementarios de control

| ID | Escenario | Resultado esperado | Invariante | Estado |
|---|---|---|---|---|
| ES-13 | Ajuste administrativo negativo mayor que el saldo | Se rechaza o queda pendiente de autorización; no se materializa saldo negativo | Sin saldo negativo indebido | Propuesto; permiso no existe |
| ES-14 | Operación con cuenta de otro tenant | Se deniega antes de insertar; respuesta uniforme | Aislamiento multi-tenant | Propuesto |
| ES-15 | Metadata de punto con token o PII | Se prohíbe; la entrada no se crea o se sanea antes de auditoría | Sin secretos en ledger/auditoría | Propuesto |
| ES-16 | Notificación de vencimiento | No se envía en este bloque; policy futura 30 días antes | Sin PII no autorizada | BLOQUEADO por D-19 y D-20B |
| ES-17 | Canje futuro con FIFO | Consumo de lotes más antiguos primero | FIFO y no doble gasto | BLOQUEADO por D-09 |
| ES-18 | Consolidación tras fusión de clientes dentro del tenant | No se mezclan saldos hasta que D-08 defina regla aprobada | D-14 no consolida puntos por inferencia | Requiere aprobación D-08 + D-15 |
| ES-19 | Misma clave con payload distinto | Conflicto de idempotencia; no se inserta ni se devuelve la entrada previa como éxito | Huella canónica por tenant y clave | Bloque 9.2 |
| ES-20 | Reintento tras cambio de configuración | Devuelve el resultado histórico sin recalcular | Snapshot congelado | Bloque 9.2 |
| ES-21 | Reverso con devengos múltiples en la cuenta | Sólo se reducen lotes del `ledger_entry_id` original | Sin reverso cruzado de lotes ajenos | Bloque 9.2 |
| ES-22 | Reversos parcial y posterior total | El segundo se rechaza por exceder puntos pendientes | Acumulado de reversos | Bloque 9.2 |
| ES-23 | Fecha comercial no normalizada | Se rechaza antes de cualquier mutación | Formato estricto `Y-m-d` | Bloque 9.2 |
| ES-24 | Ledger y lotes divergentes | Mutación rechazada por falta de reconciliación | Ledger como fuente de verdad | Bloque 9.2 |

## 3. Detalles críticos

### ES-01 — Venta pagada completamente

Criterios de aceptación futuros:

- Una sola fila en `loyalty_ledger_entries` para la venta.
- `delta_points = floor(neto_minor * tasa_num / tasa_den)` con enteros.
- `delta_visits = 1`.
- `metadata.rule_version` y `metadata.tenant_timezone` presentes.
- Sin token, hash, hint, correo ni teléfono en metadata o auditoría.
- Reintentar el mismo evento no incrementa el saldo.

### ES-02 y ES-03 — Anticipo y pago parcial

Criterios de aceptación futuros:

- Ninguna fila de ledger mientras la venta esté abierta o parcialmente pagada.
- El anticipo se imputa a la venta final; no crea un lote propio.
- La primera vez que servicio y cobro se completan, se calcula sobre el neto total, incluyendo anticipos.
- El reembolso de un anticipo antes del devengo no genera asiento negativo.
- La acumulación proporcional por abono queda descartada salvo aprobación expresa.

### ES-04 y ES-05 — Cancelación y reembolso

Criterios de aceptación futuros:

- Cancelación antes del devengo: cero entradas.
- Cancelación o reembolso después: nueva entrada negativa referenciada al `public_id` del devengo.
- Reembolso parcial: `-N'` calculado sobre el importe devuelto, sin recalcular `N` original.
- Reverso total con sello: `delta_visits = -1`.
- La fila original permanece inmutable.

### ES-06 y ES-07 — Descuento y múltiples servicios

Criterios de aceptación futuros:

- El descuento se aplica antes del cálculo de puntos.
- `floor` se aplica una vez sobre el neto agregado de la venta, no por línea.
- Un sello por venta elegible, aunque haya varios servicios.
- Si la venta no resuelve un único programa objetivo, el devengo se bloquea y se reporta; no se reparte por inferencia.

### ES-08 — Vencimiento

Criterios de aceptación futuros:

- El lote conserva su fecha de devengo original aunque cambie la regla del programa.
- La expiración usa FIFO por `expires_at`, `earned_at` e identificador.
- Se genera un movimiento por lote, con delta igual a los puntos restantes de ese lote.
- Repetir el job el mismo día comercial no duplica el movimiento.
- El saldo disponible nunca baja de cero por la expiración.

### ES-09 y ES-10 — Programa y reglas

Criterios de aceptación futuros:

- `is_active=false` bloquea nuevos devengos, no modifica lotes antiguos.
- Un cambio de regla no altera `expires_at`, `delta_points`, `rule_version` ni `metadata` de movimientos previos.
- Las consultas históricas pueden reconstruir la regla aplicada con el snapshot guardado.

### ES-11 y ES-12 — Idempotencia y concurrencia

Criterios de aceptación futuros:

- Misma clave + mismo tenant ⇒ una sola entrada.
- Claves distintas + mismo importe ⇒ dos entradas legítimas.
- Bajo concurrencia, la cuenta termina con todas las entradas válidas y sin saldo perdido.
- `loyalty_accounts.version` aumenta por cada mutación aceptada.
- No se usa el token QR como clave ni como parte de la metadata.

## 4. Bloqueos explícitos

| Tema | Decisión que falta | Efecto en esta matriz |
|---|---|---|
| Canjes y consumo FIFO real | D-09 | ES-17 se documenta pero no se habilita. |
| Reverso después de canje | D-09 | ES-05 se resuelve sólo mientras no exista consumo previo. |
| Cuenta global multi-tenant | D-15 | ES-18 no decide titularidad ni participación entre tenants. |
| Notificación de vencimiento | D-19 y D-20 bloque B | ES-16 no se implementa ni envía. |
| Retención/anonimización del ledger | D-20 bloque B | Ninguna fila puede borrarse ni anonimizarse por inferencia. |
| Base fiscal y redondeo final | D-04, D-05, D-18 | Fórmulas son propuestas, no decisiones aprobadas. |
| Permisos de puntos/ajustes | Decisión nueva | No se crean ni asignan permisos en este bloque. |

## 5. Regla de uso

Esta matriz es la lista de casos aprobados para D-08. Sus casos ejecutables se probaron en el Bloque 9 y se endurecieron en el Bloque 9.2 sin migraciones ni cambios de base de datos. Los casos `BLOQUEADO` no se ejecutan: D-09, D-15, D-19 y D-20 bloque B siguen sin aprobarse. D-05 mantiene el cálculo de producción aislado.
