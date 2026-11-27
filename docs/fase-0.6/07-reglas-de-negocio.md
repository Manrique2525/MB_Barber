# Fase 0.6 — Reglas de negocio

## 1. Convenciones

- **Aprobado:** decisión de producto ya dada.
- **Propuesto:** recomendación arquitectónica sujeta a aprobación.
- **Pendiente:** no debe implementarse hasta que el propietario decida.
- El dinero se calcula en unidades menores enteras.
- Las tasas se expresan en puntos base.
- Las operaciones sensibles son transaccionales e idempotentes.
- Los registros históricos no se actualizan destructivamente.

## 2. Reservaciones y agenda

### 2.1 Horarios y zonas horarias

**Propuesto:**

- La sucursal tiene zona horaria IANA.
- La agenda se almacena en UTC (`DATETIME(6)`), no en hora local ambigua.
- La fecha operativa (`business_date`) se calcula en la zona de la sucursal para reportes y bloqueos.
- Los horarios semanales se guardan como hora local + día de semana.
- Los cambios de horario de verano se resuelven al generar las ocurrencias locales; no se convierten horarios pasados.
- Una sucursal puede cerrar después de medianoche; la regla de cruce debe ser explícita.

**Pendiente:** política exacta para citas que cruzan medianoche y para cambios de horario de verano en zonas no habituales.

### 2.2 Duración y buffers

**Propuesto:**

- La duración efectiva es la del servicio, salvo override de sucursal aprobado.
- El tiempo ocupado de un item es `duración + buffer_antes + buffer_después`.
- La cita completa ocupa desde el mínimo `blocking_start_at` hasta el máximo `blocking_end_at` de sus items.
- Los buffers se aplican por barbero, no por sucursal.

**Pendiente:** si un buffer compartido entre servicios consecutivos se cuenta una o dos veces.

### 2.3 Prevención de doble reservación

**Aprobado:** no deben existir reservaciones incompatibles para el mismo barbero.

**Propuesto:**

1. Abrir transacción.
2. Bloquear `barber_day_locks` por `(tenant_id, barber_id, business_date)` con `SELECT ... FOR UPDATE`.
3. Verificar que el barbero está activo, pertenece a la sucursal y tiene el servicio habilitado.
4. Verificar disponibilidad contra horarios, ausencias y bloqueos.
5. Buscar solapamiento:

```text
existente.blocking_start_at < nuevo.blocking_end_at
AND existente.blocking_end_at > nuevo.blocking_start_at
```

6. Considerar solo estados que bloquean.
7. Insertar cita e items.
8. Confirmar transacción.

**Estados que bloquean (propuesto):** `pending` con hold vigente, `confirmed`, `waiting` cuando ya tiene barbero, `in_service`.

**Estados que no bloquean:** `cancelled`, `no_show`, `completed` una vez liberado el recurso, `pending` vencido.

MySQL no tiene exclusion constraints por rango. La restricción única no puede impedir solapamientos; el bloqueo y la transacción son obligatorios. Si se requiere alta concurrencia, se puede usar una tabla de slots precalculados, pero no se adopta en el MVP.

### 2.4 Reservación pendiente y hold

**Pendiente:** si una reservación pendiente bloquea el horario.

Alternativas:

| Alternativa | Ventaja | Riesgo |
|---|---|---|
| Solo confirmadas bloquean | Evita bloqueos falsos | Dos personas pueden pagar por el mismo slot |
| Pendiente bloquea por N minutos | Protege la intención de compra | Requiere expiración y job confiable |
| Pendiente bloquea solo con depósito | Reduce abuso | Añade complejidad de pagos |
| Pendiente no bloquea y se confirma al pagar | Simple | Mala experiencia y carrera |

Recomendación: hold corto y explícito (`hold_expires_at`) solo si se implementa reservación pública con depósito o confirmación; mientras no se apruebe, usar confirmación inmediata o solo estados confirmados.

### 2.5 Asignación automática de barbero

**Aprobado:** debe existir asignación automática.

**Propuesto:**

1. Filtrar barberos activos de la sucursal.
2. Exigir servicio habilitado.
3. Exigir disponibilidad y ausencia de bloqueos.
4. Exigir ausencia de solapamiento.
5. Ordenar por:
   - menor carga del día;
   - prioridad configurada;
   - rotación/equidad;
   - menor duración de desplazamiento interno, si aplica.
6. Si no hay candidato, ofrecer alternativas de horario o barbero.
7. Si el cliente no elige, no crear una asignación arbitraria.

**Pendiente:** criterio de desempate y si el cliente puede rechazar el barbero automático.

### 2.6 Reprogramación

**Propuesto:**

- Reprogramar es una transacción que libera el bloqueo anterior y crea/actualiza el nuevo.
- Se registra `appointment_changes` con valores anteriores y nuevos.
- No se edita el pasado: una cita completada no se reprograma; se corrige con un ajuste administrativo auditado.
- Si la cita tenía pago, la política de conservación/depósito debe evaluarse antes de mover.
- La nueva franja se valida con las mismas reglas de concurrencia.

### 2.7 Cancelación

**Aprobado:** se admiten cancelaciones.

**Pendiente:** ventana de cancelación, penalización, devolución y efecto en lealtad.

Propuesto:

- Registrar actor, motivo y estado anterior.
- No borrar la cita; cambiar estado y conservar historial.
- Si hay pago, generar devolución o crédito según política.
- Si hay puntos, reversar solo si la política lo indica.
- No aplicar bloqueo permanente automático al cliente.

### 2.8 No-show

**Aprobado:** la inasistencia se registra por reservación y no bloquea permanentemente por una sola vez.

**Propuesto:**

- `no_show` es un estado de la cita, con actor y fecha.
- Se conserva historial por cliente.
- Se puede configurar un cargo o penalización, pero requiere aprobación.
- Se puede requerir depósito futuro tras reincidencia, con revisión; no bloqueo permanente automático.
- No se debe modificar retroactivamente una cita completada.

### 2.9 Walk-ins

**Aprobado:** se admiten walk-ins con operación rápida o completa.

**Propuesto:**

- Un walk-in es una `appointment` con `origin = walk_in`.
- No tiene horario planificado; entra en cola con `queue_entered_at`.
- La operación rápida registra cliente mínimo, servicio y barbero; la completa añade datos, consentimientos y notas.
- Al iniciar el servicio se asigna barbero y se fijan tiempos reales.
- La venta se genera desde la cita, igual que una reservación.
- El orden de la cola es una política operativa; no se hardcodea en el esquema.

### 2.10 Disponibilidad

Reglas propuestas:

- Horario de sucursal y horario de barbero deben intersectar.
- Una ausencia o bloqueo prevalece sobre la disponibilidad semanal.
- Un barbero no puede estar en dos sucursales al mismo tiempo.
- Un barbero no puede tener dos items solapados, aunque sean de la misma cita.
- La disponibilidad considera buffers y duración.
- Los bloqueos manuales deben ser auditados.

### 2.11 Capacidad y sucursal

**Pendiente:** si la sucursal tiene capacidad máxima por franja independiente de barberos. Para MB Barber, la capacidad se deriva de barberos disponibles; no se agrega un límite de sucursal hasta que se apruebe.

## 3. Comisiones

### 3.1 Base de cálculo

**Pendiente:** la base puede ser:

- precio bruto del servicio;
- precio después de descuentos;
- monto efectivamente cobrado;
- monto neto después de devoluciones.

Recomendación: usar `base_type` configurable y congelar la base usada en cada entrada. No cambiar la base retroactivamente.

### 3.2 Tipo de comisión

**Aprobado:** fija o porcentual, por barbero y por servicio, con prioridad.

**Propuesto:**

- `rate_bps` para porcentaje (10000 = 100%).
- `fixed_amount_minor` para monto fijo.
- Una regla no puede tener ambos a la vez.
- La regla aplicable se resuelve al devengar la comisión, no al pagar la liquidación.
- Se guarda snapshot de la regla y del cálculo.

### 3.3 Prioridad

Propuesta de mayor a menor:

1. barbero + servicio específico;
2. barbero + categoría;
3. barbero + regla general;
4. servicio específico;
5. categoría;
6. regla general del tenant;
7. sin comisión.

Dentro del mismo nivel, `priority` numérico y luego vigencia más reciente. Las reglas deben ser disjuntas o tener un desempate determinista. Si dos reglas empatan, se debe rechazar la configuración, no elegir al azar.

### 3.4 Vigencia y cambios

**Aprobado:** los cambios posteriores no alteran comisiones históricas.

**Propuesto:**

- `effective_from` y `effective_to` en la regla.
- No se edita una regla usada; se desactiva y se crea una nueva.
- La entrada de comisión guarda regla, versión lógica, base, tasa, monto y fecha de devengo.
- El cálculo se hace al completar el servicio o al confirmar la venta según la política aprobada.
- Las devoluciones generan ajustes negativos; no se borra la comisión original.
- La liquidación congela las entradas incluidas.

### 3.5 Redondeo

**Pendiente:** redondeo de porcentajes.

Propuesta: calcular en unidades menores con aritmética entera, redondear al centavo más cercano con mitad hacia arriba, y documentar la regla. Nunca usar `round()` sobre float.

### 3.6 Propinas

No están aprobadas. Si se incorporan, deben ser una línea separada, no parte de la comisión por servicio, salvo decisión expresa.

## 4. Pagos y ventas

### 4.1 Estructura

- Una venta tiene líneas de servicio y totales.
- Un cobro único es el flujo predeterminado de UI.
- Se permiten anticipos y pagos parciales.
- Un pago pertenece a una venta y a un método.
- Una devolución pertenece a un pago y a una venta.

### 4.2 Totales

```text
subtotal = suma de líneas antes de descuentos
total = subtotal - descuentos + impuestos
paid = suma de pagos exitosos - devoluciones exitosas
balance = total - paid
```

**Pendiente:** impuestos. En MVP se puede fijar `tax_minor = 0` y no simular una fiscalidad no aprobada.

### 4.3 Sobrepagos

**Pendiente.** Alternativas:

- rechazar el sobrepago;
- dejar crédito a favor del cliente;
- devolver el excedente;
- permitir propina separada.

Recomendación: rechazar o registrar propina explícita; no crear saldo a favor sin un ledger de crédito.

### 4.4 Idempotencia

- Cada comando de pago, devolución o canje recibe una `idempotency_key` generada por el cliente o por el servidor.
- La clave es única por tenant y operación.
- Reintentar con la misma clave devuelve el mismo resultado.
- Reintentar con la misma clave y payload distinto devuelve conflicto.
- La transacción y la clave se confirman juntas.

### 4.5 Duplicados

Controles:

1. unique `(tenant_id, idempotency_key)`;
2. unique de referencia externa cuando exista pasarela;
3. transacción con bloqueo de venta;
4. estado de pago verificado antes de insertar;
5. pruebas de doble clic y reintento.

### 4.6 Devoluciones

- Devolución total o parcial contra pago.
- No puede exceder el monto pagado menos devoluciones previas.
- Requiere permiso y motivo.
- Genera movimiento compensatorio.
- Impacta comisión y lealtad según política aprobada.
- No se edita el pago original.

### 4.7 Caja

**Post-MVP recomendado:**

- Sesión de caja por sucursal y turno.
- Fondo inicial, movimientos, conteo y diferencia.
- Los pagos en efectivo se asocian a la sesión abierta.
- El cierre no modifica pagos; registra conteo y varianza.
- Las diferencias requieren aprobación y auditoría.

### 4.8 Conciliación

- Pagos manuales se concilian con caja.
- Pagos electrónicos se conciliarán con proveedor cuando exista.
- Estados `pending`, `succeeded`, `failed`, `refunded`, `partially_refunded`.
- Un pago fallido no reduce saldo.
- Un pago en revisión no debe marcarse como cobrado sin confirmación.

## 5. Lealtad

### 5.1 Programas

**Aprobado:** múltiples programas por barbería; acumulación por visitas y por puntos/gasto.

**Propuesto:**

- Cada programa tiene versiones inmutables.
- La tarjeta es única por cliente y tenant.
- Cada programa tiene una cuenta dentro de la tarjeta.
- El saldo es una proyección del ledger.

### 5.2 Acumulación

**Pendiente:** base de acumulación.

Alternativas:

- por monto pagado;
- por monto neto después de descuentos;
- por servicio completado;
- por visita, independientemente del monto;
- híbrida.

Propuesta:

- `earn_basis` en la versión del programa;
- reglas por servicio/categoría con prioridad;
- idempotencia por venta/item;
- no acumular en citas canceladas o no-show;
- definir si se acumula al completar o al pagar.

### 5.3 Redondeo

**Pendiente.** Propuesta: acumular puntos enteros, redondear hacia abajo por transacción y no compensar fracciones entre transacciones. Documentar si se usa `floor` o mitad hacia arriba.

### 5.4 Vencimiento

**Pendiente.** Alternativas:

- no vencer;
- vencer por antigüedad;
- vencer por inactividad;
- vencer por campaña.

Si se aprueba, un job inserta movimientos de expiración; nunca edita el saldo directamente.

### 5.5 Canje

**Aprobado:** canjes atómicos e idempotentes.

**Propuesto:**

1. Abrir transacción.
2. Bloquear la cuenta con `SELECT ... FOR UPDATE`.
3. Verificar saldo vigente y estado de la recompensa.
4. Verificar idempotency key.
5. Insertar redención y movimiento negativo.
6. Actualizar proyección de saldo.
7. Registrar venta o beneficio aplicado.
8. Confirmar.

Un canje no puede quedar parcialmente aplicado. Si falla la venta, se revierte la transacción o se compensa con un movimiento explícito.

### 5.6 Reversos

- Nunca se borra un movimiento.
- Un reverso es un movimiento opuesto que referencia al original.
- El reverso debe ser idempotente.
- Si el movimiento original ya fue usado en un canje, el reverso no debe dejar saldo negativo sin una decisión explícita.
- Los ajustes manuales requieren permiso y motivo.

### 5.7 Integridad del ledger

- `loyalty_ledger_entries` es append-only.
- El saldo se recalcula desde el ledger.
- La cuenta tiene `version` para bloqueo optimista y bloqueo pesimista en canjes.
- No se permiten actualizaciones ni borrados.
- Los movimientos tienen `occurred_at` y `created_at`; no se confunden fecha de operación y fecha de registro.

## 6. Promociones y cupones

**Aprobado:** promociones sujetas a permisos.

**Pendiente:** apilamiento, combinabilidad, límites y elegibilidad.

Propuesto:

- Una promoción tiene vigencia, mínimo de compra y límite global/por cliente.
- Un cupón es un código único por tenant, opcionalmente asignado a un cliente.
- El canje se registra en `sale_promotions` y descuenta el uso del cupón en la misma transacción.
- No se permite doble canje por idempotencia y unique.
- Una promoción no debe modificar precios históricos; aplica un descuento explícito.
- La UI debe mostrar el descuento antes de confirmar.
- Las promociones no pueden combinarse si `stackable = false`.

## 7. Suscripciones y planes

### 7.1 Estados

Propuestos:

- `trialing`
- `active`
- `past_due`
- `grace`
- `suspended`
- `cancelled`
- `expired`

### 7.2 Versionado

**Aprobado:** los planes tienen historial y versionado; no se sobrescriben versiones históricas.

Propuesto:

- `plans` es el contenedor.
- `plan_versions` es inmutable después de publicar.
- `plan_features` pertenece a la versión.
- Una suscripción apunta a una versión.
- Cambiar un plan crea una nueva versión y registra el alcance.

### 7.3 Alcance del cambio

El Super Admin elige:

- **inmediato:** aplica a suscripciones existentes en la fecha indicada;
- **nuevas contrataciones y renovaciones:** las suscripciones actuales conservan su versión hasta renovar.

Se registra en `plan_change_applications` y, por suscripción afectada, en `subscription_plan_changes`. No se debe inferir el alcance después; queda histórico.

### 7.4 Límites

**Pendiente:** comportamiento al exceder.

Alternativas:

- bloquear la acción;
- permitir con aviso;
- cobrar excedente;
- limitar solo en UI;
- reducir funcionalidad.

Recomendación: límites duros para recursos estructurales (sucursales, usuarios) y límites blandos con aviso para actividad (citas del mes), hasta que exista facturación por uso. La política debe estar en `plan_features.overage_policy`.

### 7.5 Renovación y gracia

**Pendiente:** duración de gracia, suspensión y conservación de datos.

Propuesto:

- `current_period_end` define renovación.
- `grace_ends_at` permite regularizar.
- Al suspender, el tenant conserva datos y acceso de solo lectura limitado.
- No se eliminan datos automáticamente por impago sin política de retención aprobada.
- La cancelación no borra historial.

### 7.6 Prorrateo

**Pendiente.** No implementar prorrateo sin decisión comercial. El modelo puede guardar el cambio y el monto, pero la regla de cobro debe aprobarse.

## 8. Reglas transversales

1. Toda operación sensible registra actor, tenant, fecha y resultado.
2. Toda operación financiera o de lealtad es idempotente.
3. Ningún proceso modifica el pasado; se compensa.
4. Los estados se validan en el backend con transiciones permitidas.
5. Los jobs son reintentables y no duplican efectos.
6. Las notificaciones no son fuente de verdad.
7. Las reglas pendientes no se implementan por conveniencia técnica.
8. Las decisiones aprobadas se registran como ADR antes del código.

## 9. Catálogo de pendientes críticos

| Regla | Estado | Impacto |
|---|---|---|
| Hold de reservación pendiente | Pendiente | Concurrencia y experiencia |
| Cancelación y penalización | Pendiente | Pagos y lealtad |
| No-show fee | Pendiente | Pagos y cliente |
| Base de comisión | Pendiente | Nómina |
| Redondeo de comisión | Pendiente | Nómina |
| Propinas | Pendiente | Pagos y comisiones |
| Base de acumulación de lealtad | Pendiente | Pasivo de lealtad |
| Vencimiento de puntos | Pendiente | Pasivo y reportes |
| Apilamiento de promociones | Pendiente | Precio final |
| Límites de planes | Pendiente | Operación comercial |
| Prorrateo | Pendiente | Facturación |
| Impuestos | Pendiente | Cumplimiento |
| Sobrepagos | Pendiente | Saldo a favor |
| Multi-moneda | Pendiente | Arquitectura financiera |
