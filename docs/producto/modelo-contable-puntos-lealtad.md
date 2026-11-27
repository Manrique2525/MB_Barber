# Modelo contable de puntos de lealtad

- **Fecha:** 27 de noviembre de 2026.
- **Naturaleza:** **APROBADO POR EL PROPIETARIO** como modelo contable de D-08. El núcleo técnico fue implementado en el Bloque 9.
- **Relación:** desarrolla las decisiones de `docs/producto/decision-devengo-vencimiento-puntos.md`.
- **Dependencia activa:** D-05 no resuelve el redondeo aplicable a puntos; el cálculo quedó aislado y no se activan devengos reales.
- **Bloqueo de fuente:** no hay ventas, pagos ni reembolsos implementados; el motor no está conectado a eventos comerciales inexistentes.
- **Alcance:** reglas contables, estado, idempotencia, concurrencia, reversión, lotes, vencimiento y auditoría. No habilita canjes, promociones ni cuenta global.
- **Endurecimiento Bloque 9.2:** idempotencia por huella de payload, reversos limitados a los lotes del devengo original, validación estricta de entradas, configuración persistida como fuente de verdad y reconciliación ledger/lotes. Sin migraciones ni cambios de base de datos.

## 1. Principio rector

El saldo no se almacena como una columna editable: se **deriva** de un ledger append-only por cuenta. Todo hecho que aumenta o disminuye derechos del cliente produce una entrada nueva, con fuente, motivo, idempotencia y snapshot de la regla aplicable.

La tarjeta identifica; el ledger contabiliza. El token QR nunca participa en este modelo.

## 2. Mapa sobre la estructura actual

| Estructura actual | Uso en el modelo propuesto | Limitación actual |
|---|---|---|
| `loyalty_programs` | Define el ámbito de la regla y el aislamiento contable por programa. | No contiene `expiry_days` ni `rule_version`; no se modifica aquí. |
| `loyalty_cards` | Identidad de lealtad por `(tenant_id, customer_id)`. No guarda puntos. | Ya existente; sin implicaciones de puntos. |
| `loyalty_accounts` | Cuenta contable por `(card_id, program_id)`; `version` sirve de control de concurrencia. | No contiene saldo materializado; correcto para el modelo. |
| `loyalty_ledger_entries` | Único registro de movimientos: `delta_points`, `delta_visits`, fuente, motivo, metadata e idempotencia. | No contiene `expires_at`, `remaining_points` ni `rule_version`; el lote es conceptual hasta futura decisión. |
| `loyalty_redemptions` | Mencionado por D-07 para canjes futuros. | No existe; pertenece a D-09 y no se crea. |

## 3. Invariantes

1. Todo movimiento pertenece exactamente a un `tenant_id`, una cuenta y un programa.
2. Ningún movimiento referencia una cuenta de otro tenant.
3. `loyalty_ledger_entries` es append-only: sin `UPDATE`, sin `DELETE`, sin reedición de motivos.
4. Un devengo sólo ocurre si el servicio está completado y la venta está totalmente cobrada.
5. Un anticipo o pago parcial nunca entra al ledger como puntos.
6. Una venta elegible produce como máximo un devengo y un sello.
7. Los puntos son enteros; el redondeo es `floor` por transacción de devengo, sujeto a D-05.
8. Los movimientos negativos se crean como compensatorios o ajustes, nunca como borrado.
9. El saldo disponible no puede ser negativo por redondeo ni por ajuste no autorizado.
10. Cada movimiento viable de ID o fuente usa `public_id`; nunca token, hash de token ni PII.
11. La regla vigente se congela en cada movimiento; los cambios futuros no reescriben el pasado.
12. La auditoría y la metadata no contienen token, `token_hash`, `token_hint`, correo, teléfono ni saldo inesperado.

## 4. Estados

### 4.1 Estado de la operación comercial

| Estado | Entrada en ledger | Descripción |
|---|---|---|
| `pending` | No | Venta abierta, reserva, anticipo o pago parcial. Puede cambiar; no genera derechos. |
| `eligible` | No | Servicio completado y venta saldada, esperando contabilización atómica. |
| `earned` | Sí | Devengo confirmado; crea un lote disponible. |
| `reverted` | Sí | Existió devengo y fue compensado totalmente. |
| `expired` | Sí | Lote vencido y retirado por movimiento compensatorio. |
| `adjusted` | Sí | Corrección administrativa autorizada. |

### 4.2 Estado del lote de puntos

El lote se persiste en `loyalty_point_lots`; cada entrada positiva que otorga puntos crea un lote con estado y vencimiento propios.

| Estado del lote | Significado |
|---|---|
| `available` | Devengado, no vencido, no revertido, no consumido. |
| `partially_consumed` | Consumo futuro ya aplicó parte del lote; depende de D-09. |
| `consumed` | Consumo futuro agotó el lote; depende de D-09. |
| `expired` | Retirado por vencimiento. |
| `reversed` | Retirado por reverso del devengo original. |

## 5. Tipos de movimiento

| `source_type` / reason | Delta puntos | Delta visitas | Cuándo | Idempotencia sugerida |
|---|---:|---:|---|---|
| `sale.earn` | `+N` | `+1` | Servicio completado y venta saldada. | `sale:{sale_public_id}:earn` |
| `refund.reverse` | `-N'` | `-1` si reverso total | Reembolso total o parcial posterior. | `refund:{refund_public_id}:reverse` |
| `cancellation.reverse` | `-N` | `-1` | Cancelación posterior al devengo. | `cancellation:{sale_public_id}:reverse` |
| `lot.expire` | `-N` | `0` | Lote alcanza su vigencia. | `expiry:{lot_public_id}:{business_date}` |
| `adjustment.credit` | `+N` | `0` o `+1` si decisión expresa | Ajuste administrativo positivo. | `adjustment:{adjustment_public_id}` |
| `adjustment.debit` | `-N` | `0` o `-1` si decisión expresa | Ajuste administrativo negativo dentro del saldo disponible. | `adjustment:{adjustment_public_id}` |
| `redemption.spend` | `-N` | `0` | **Sólo futuro D-09.** No se habilita aquí. | `redemption:{redemption_public_id}` |

`N'` en un reembolso parcial se calcula sobre el importe reembolsado con la misma regla de redondeo, sin recalcular el devengo original.

## 6. Cálculo del saldo

Por cuenta `(tenant_id, card_id, program_id)`:

```
saldo_contable = Σ delta_points

saldo_disponible = saldo_contable
visitas_disponibles = Σ delta_visits
```

Reglas:

- Las entradas `pending` no existen en el ledger, por lo que no afectan el saldo.
- Los movimientos de expiración, reverso y ajuste negativo se suman con signo negativo.
- Las operaciones que llevarían el saldo disponible por debajo de cero se rechazan o quedan como ajuste pendiente de autorización; no se materializa saldo negativo.
- El caso “reverso después de canje” depende de D-09: D-08 no decide cómo absorber un saldo negativo generado por consumo previo.
- Reportes futuros pueden mostrar `pendiente`, `disponible`, `vencido` y `revertido` como magnitudes separadas, sin confundirlas con el saldo contable.
- **Fuente de verdad del saldo:** el ledger. `remaining_points` de los lotes es estado operativo de expiración/reversión, no una segunda contabilidad.
- **Reconciliación verificable:** para cada cuenta se comparan altas del ledger contra `original_points` de lotes, bajas del ledger contra reducciones de lotes y saldo disponible contra suma de `remaining_points` de lotes activos.
- **Saldo contable:** `sum(delta_points)` del ledger; representa el derecho históricamente devengado menos reversos, vencimientos y ajustes.
- **Saldo operativo:** suma de `remaining_points` de lotes en estado `available` o `partially_consumed`; representa puntos aún no agotados por vencimiento, ajuste o reverso.
- La reconciliación no corrige ni ignora diferencias: exige coincidencia exacta de altas, bajas, saldo contable y saldo operativo; además marca como inconsistente cualquier entrada o lote sin snapshot verificable, huella de idempotencia o tipo de movimiento, o con `account_id` distinto dentro del conjunto reconciliado. Toda mutación del motor debe terminar reconciliada; una discrepancia se rechaza con error de integridad.

## 7. base de cálculo y redondeo

### 7.1 Base

La base propuesta es el importe neto cobrado por servicios elegibles:

- incluye anticipos imputados a la venta cuando el servicio se completa y el saldo se cierra;
- deduce descuentos aplicados y reembolsos;
- excluye impuestos y propinas;
- no incluye ventas canceladas, no-show ni operaciones de otro tenant.

La definición neta exacta de D-04 y el tratamiento fiscal de D-18 permanecen pendientes. D-08 propone una base contable de lealtad, no una decisión fiscal.

### 7.2 Fórmula entera

La tasa se almacena como fracción entera por unidad menor, por ejemplo `rate_num / rate_den`, congelada en el snapshot del movimiento:

```
puntos = floor((net_minor * rate_num) / rate_den)
```

- `net_minor` es entero en la unidad menor de la moneda del tenant.
- No se usan floats.
- `floor` se aplica **una vez por venta devengada**, no por línea de servicio ni por pago.
- Un reembolso parcial usa la misma fracción sobre `refund_minor`.

D-05 debe aprobar o modificar esta regla antes de implementarla.

## 8. Vencimiento y FIFO

### 8.1 Lote

Cada `sale.earn` crea conceptualmente un lote con:

- `lot_public_id`: derivado del movimiento de devengo;
- `earned_at`: fecha/hora comercial del devengo;
- `expires_at`: `earned_at + vigencia` en la zona horaria del tenant, o nulo si `vigencia = 0`;
- `original_points`, `remaining_points`;
- `rule_version` y `program_id`;
- `source_type`, `source_id`, `idempotency_key`.

Estos atributos se persisten en `loyalty_point_lots` y se congelan también en el metadata del movimiento de ledger.

### 8.2 Expiración

- El proceso de expiración evalúa lotes `available` o `partially_consumed` cuya fecha comercial superó `expires_at`.
- Por cada lote vencido se inserta `lot.expire` con delta negativo igual a `remaining_points`.
- La expiración nunca edita el lote original ni ajusta directamente una columna de saldo.
- Si la ejecución se repite, la clave `expiry:{lot_public_id}:{business_date}` evita duplicar.
- Los puntos pendientes no expire: aún no son lotes.

### 8.3 Consumo FIFO

Cuando D-09 habilite canjes, el consumo debe seguir:

1. lotes con `expires_at` no nulo, ordenados por `expires_at`, luego `earned_at`, luego identificador;
2. después, lotes sin vencimiento, por `earned_at` y identificador;
3. saltar lotes vencidos, revertidos o agotados;
4. consumir como máximo `remaining_points` por lote.

D-08 define la intención FIFO; no implementa ni habilita consumo.

## 9. Reversos y ajustes

### 9.1 Reverso

Un reverso referencia el movimiento original en `metadata` mediante su `public_id`, motivo y fuente desencadenante. Reglas:

- mismo tenant, cuenta y programa que el devengo;
- referencia inequívoca formada por `original_public_id` y `source_public_id`, verificada contra la metadata del devengo;
- delta negativo exacto para reverso total;
- para reverso parcial, delta calculado con el snapshot congelado sobre el importe reembolsado;
- el reverso total queda prohibido cuando ya existe reverso parcial del mismo devengo;
- el acumulado de reversos no puede superar los puntos originales ni la base pendiente;
- sólo se consumen lotes cuyo `ledger_entry_id` es el devengo original; nunca lotes ajenos de la misma cuenta;
- si el devengo original incluyó un sello, el reverso total incluye `-1` en `delta_visits`;
- no se recalculan reglas históricas ni se editan entradas previas.

### 9.2 Ajustes

- `adjustment.credit` y `adjustment.debit` son entradas explícitas con actor, motivo y referencia.
- Un ajuste negativo no puede exceder `saldo_disponible`.
- Los ajustes no se usan para “limpiar” errores de cálculo borrando entradas.
- El permiso que autorizará ajustes no existe hoy; requiere decisión separada y no se asigna aquí.

## 10. Idempotencia

La unicidad efectiva es `(tenant_id, idempotency_key)` en `loyalty_ledger_entries`.

Reglas:

- La clave se deriva de un identificador estable de la fuente, nunca del token QR ni de un timestamp de ejecución.
- Un reintento con la misma clave y el mismo payload devuelve la entrada original sin duplicar movimientos.
- La misma clave con payload distinto se rechaza con `LoyaltyIdempotencyConflictException`.
- La comparación usa una huella SHA-256 canónica guardada en `metadata.idempotency_fingerprint` y el payload reconstruido de la solicitud; `metadata.idempotency_payload` conserva el payload original como evidencia.
- La canonicalización ordena recursivamente claves de primer y demás niveles; distingue `null`, cero, entero y cadena, y trata fechas como cadenas `Y-m-d`.
- El payload incluye tenant, cuenta, programa, operación, desglose económico completo (`gross`, `discount`, `refund`, `tax`, `tip`, `ineligible`, `base`), estado de elegibilidad, puntos, visitas, referencia, lote cuando aplica y snapshot.
- Se excluyen `public_id`, timestamps de ejecución y resultados de auditoría porque son volátiles.
- No se comparan timestamps de ejecución, `public_id` generado ni resultados de auditoría.
- La unicidad `(tenant_id, idempotency_key)` sigue siendo la barrera final; la consulta previa es una optimización, no la garantía.
- Bajo concurrencia, el perdedor detecta la inserción única, recarga la entrada y valida la huella antes de devolverla.
- Dos operaciones comerciales distintas deben tener claves distintas aunque tengan el mismo importe.
- Las claves de expiración incluyen la fecha comercial para permitir una expiración por día sin duplicar.
- La clave está limitada por el tamaño actual de `idempotency_key` (80 caracteres); las plantillas propuestas cumplen ese límite.

## 11. Concurrencia

Para dos operaciones simultáneas sobre la misma cuenta:

1. se adquiere bloqueo de la fila `loyalty_accounts` o se usa la inserción única de idempotencia como barrera;
2. se valida el estado final de la fuente dentro de la transacción;
3. se inserta la entrada de ledger;
4. se incrementa `loyalty_accounts.version`;
5. se confirma la transacción.

La operación perdedora espera y, al reintentar, observa la clave existente y no duplica. `version` detecta cambios concurrentes y evita sobrescribir decisiones previas.

No se permite operar sin transacción ni compensar un fallo parcial con borrado.

## 12. Auditoría y metadata

### 12.1 Contenido permitido

- Identificadores públicos de venta, reembolso, ajuste, programa, tarjeta y cuenta.
- Importes enteros, moneda, tasa snapshot, regla versionada, zona horaria y motivo uniforme.
- Resultado de la operación y actor autorizado cuando aplique.

### 12.2 Contenido prohibido

- Token QR, `token_hash`, `token_hint` o cualquier derivación reversible del token.
- Correo, teléfono, nombre completo del cliente o identificadores innecesarios.
- Cuerpo del QR, URL con token, credenciales, cookies o sesiones.
- Mensajes de error internos que revelen existencia de otra cuenta o tenant.

`AuditLogger` sanea claves sensibles hoy, pero cualquier whitelist futura debe prohibir explícitamente hash/hint de tarjeta. La política fail-closed de auditoría para mutaciones de puntos requiere aprobación separada; no se define aquí.

## 13. Zona horaria y versionado

- Los timestamps se almacenan en UTC.
- La fecha comercial y el vencimiento se calculan en la zona horaria del tenant.
- “12 meses calendario” significa la misma fecha del mes siguiente en el año siguiente, con cierre al final del día comercial del tenant; no 365 días fijos. Sujeto a aprobación.
- Cada movimiento congela `rule_version`, tasa, vigencia y zona horaria.
- Un cambio de regla afecta sólo devengos posteriores; no altera lotes ni saldos ya contabilizados.
- **Fuente de verdad de configuración:** las columnas persistidas en `loyalty_programs` (`points_rate_num`, `points_rate_den`, `points_expiry_months`, `points_rule_version`). La operación no puede fijar libremente esos valores; si difieren, falla explícitamente.
- Los reintentos idempotentes se resuelven antes de validar la configuración vigente, para que un cambio posterior no reescriba ni bloquee el resultado histórico.
- Los reversos y vencimientos usan el snapshot histórico, nunca la configuración vigente.

## 14. Esquema aplicado

El Bloque 9 aplicó tres migraciones sobre `mb_barber_stage2_integration`:

- columnas `points_expiry_months`, `points_rule_version`, `points_rate_num` y `points_rate_den` en `loyalty_programs`;
- índice único `(tenant_id, id)` en `loyalty_ledger_entries` para claves foráneas compuestas por tenant;
- tabla `loyalty_point_lots` con puntos originales/restante, estado, fecha de devengo, expiración, reversión, consumo y metadata.

No se crearon tablas de canjes, promociones, cupones, cuenta global ni notificaciones. No se crearon permisos nuevos.

## 15. Casos de prueba previstos

Los escenarios detallados están en `docs/producto/matriz-escenarios-puntos.md`.

| ID | Caso | Objetivo |
|---|---|---|
| PC-01 | Venta pagada | Un devengo, un sello, saldo inmediato. |
| PC-02 | Anticipo | Sin puntos hasta completar y saldar. |
| PC-03 | Pago parcial | Sin puntos hasta saldar; sin acumulación progresiva. |
| PC-04 | Cancelación | Sin movimiento si es antes del devengo; compensación si es después. |
| PC-05 | Reembolso | Asiento negativo con referencia; sin borrado. |
| PC-06 | Descuento | Base neta y `floor` una vez por venta. |
| PC-07 | Múltiples servicios | Un sello; puntos sobre la suma neta. |
| PC-08 | Vencimiento | Movimiento por lote; FIFO; idempotencia diaria. |
| PC-09 | Programa inactivo | Sin nuevos devengos; lotes existentes sin aceleración. |
| PC-10 | Cambio de regla | Snapshot histórico; sin recálculo. |
| PC-11 | Reintento | Misma clave, una sola entrada. |
| PC-12 | Concurrencia | Bloqueo/version; una sola entrada ganadora. |
| PC-13 | Ajuste negativo | Rechazo si excede saldo disponible. |
| PC-14 | Aislamiento | Ninguna operación cruza tenant, cuenta ni programa. |
| PC-15 | Secretos | Ni token ni hash/hint aparecen en ledger o auditoría. |

## 16. Riesgos y dependencias

| Riesgo/dependencia | Estado |
|---|---|
| D-05 no resuelve puntos | `floor` por venta está aprobado en D-08, pero no se activa hasta resolver D-05; cálculo aislado. |
| D-09 pendiente | Sin canjes, sin consumo FIFO real, sin reverso post-canje. |
| D-15 pendiente | Sin cuenta global multi-tenant; consolidación sólo dentro del tenant. |
| D-19 pendiente | Sin notificación de vencimiento. |
| D-20 bloque B pendiente | Sin borrado, anonimización ni uso no autorizado de PII para avisos. |
| D-04/D-18 pendientes | Base fiscal exacta y tratamiento de impuestos no cerrados. |
| Fail-closed de auditoría | Requiere decisión antes de mutaciones de puntos. |

## 17. Cierre

Este modelo es la arquitectura contable aprobada, implementada como núcleo del Bloque 9 y endurecida en el Bloque 9.2. El cálculo de producción permanece bloqueado por D-05 y no hay fuente de verdad comercial conectada. No habilita canjes, promociones, cuenta global, notificaciones ni retención/eliminación; no crea permisos nuevos.
