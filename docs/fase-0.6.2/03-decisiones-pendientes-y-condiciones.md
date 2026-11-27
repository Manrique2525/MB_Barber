# Fase 0.6.2 — Decisiones pendientes y condiciones

## 1. D-02 — Holds y reservaciones pendientes

**Estado:** APROBADA CON CONDICIONES
**Prioridad:** P0
**Concepto:** hold sin depósito, con token opaco, expiración lógica y exclusión transaccional.

### Decisiones expresas del propietario

- Duración inicial de 10 minutos.
- Configurable por barbería entre 5 y 20 minutos.
- Sin depósito obligatorio en el MVP.
- Reservaciones del personal confirmadas inmediatamente.
- Reservaciones públicas con hold temporal.
- Liberación al confirmar, cancelar o expirar.
- Sin extensión de holds en el MVP.

### Ambigüedades resueltas

| Ambigüedad | Decisión |
|---|---|
| Propiedad del hold público | Token opaco, aleatorio y robusto; se guarda solo el hash. |
| Umbrales antiabuso | 2 por cliente, 2 por sesión, 10 por IP/15 min, 20 por IP/24 h; configurables. |
| Estado del hold vencido | Deja de bloquear por fecha; pasa a `expired` de forma perezosa; job idempotente limpia. |
| HTTP al confirmar vencido | `410 Gone`. |
| Extensión de hold | No permitida en el MVP; se crea uno nuevo. |
| Capacidad de sucursal | El MVP cubre solo barbero; recursos compartidos quedan diferidos. |
| Holds multidía | Se bloquean todas las fechas operativas, en orden ascendente, con zona horaria de la barbería. |
| Walk-ins y reprogramaciones | Usan el mismo protocolo de exclusión; walk-ins sin hold y reprogramaciones atómicas. |

### Códigos HTTP aprobados

- `410 Gone`: hold expirado o inválido por expiración.
- `409 Conflict`: horario no disponible o conflicto de concurrencia.
- `403 Forbidden`: solicitante sin autorización sobre el hold.
- `422 Unprocessable Content`: datos de entrada inválidos.

No se expone información sensible sobre otros clientes o reservaciones.

### Condiciones técnicas restantes

1. **Token de hold:** definir `appointments.hold_token_hash` o estructura equivalente; no existe en el diccionario actual.
2. **Capacidad de recursos compartidos:** el MVP solo contempla barbero; si un servicio requiere un recurso limitado, se bloquea hasta una decisión posterior.
3. **Locks operativos:** asegurar la creación previa de filas de `barber_day_locks`, prohibir su borrado y documentar el proceso.
4. **Reintentos:** definir límite, backoff, jitter y telemetría ante deadlocks.
5. **Pruebas de concurrencia:** ejecutar la batería de `04-impacto-arquitectonico.md`.
6. **D-16:** resuelta. La nulabilidad y la asignación de walk-ins se rigen por D-16; no se altera el protocolo de D-02.
7. **ADR:** documentar la decisión y sus límites cuando se autoricen ADR definitivos.

### Mecanismo de exclusión

El mecanismo definitivo se documenta en `04-impacto-arquitectonico.md`, sección “Mecanismo de exclusión de D-02”.

Resumen:

- Mutex por `(tenant_id, barber_id, business_date)`.
- Creación previa de filas con `INSERT ... ON DUPLICATE KEY UPDATE`.
- Bloqueo de todas las fechas en orden determinista.
- `REPEATABLE READ` por defecto con `SELECT ... FOR UPDATE`.
- Lectura actual para solapamientos; no se usa una lectura de snapshot no bloqueante para decidir el write.
- Confirmación con revalidación de estado, vigencia, propietario y solapamiento.
- Expiración lógica independiente del job.
- Reprogramación atómica con bloqueo de fechas antiguas y nuevas.
- Walk-ins con barbero usando el mismo protocolo.
- Reintentos controlados ante deadlocks.

No se detectó un fallo fatal. D-02 no se marca como completamente aprobada debido a las condiciones técnicas anteriores.

## 2. D-14 — Identidad y duplicados de clientes

**Estado:** APROBADA CON CONDICIONES
**Prioridad:** P0
**Concepto:** `users` global; `customers` por tenant; email/teléfono de cliente no únicos; detección y fusión administrativa auditada dentro del tenant.

### Condiciones aprobadas

#### Identidad y unicidad

- `users` es la identidad global.
- `customers` es el perfil operativo por tenant.
- El email global es único únicamente en `users`.
- El teléfono y el email de `customers` se normalizan e indexan, nunca son únicos.
- Un usuario puede tener como máximo un perfil por tenant.
- La regla se garantiza con `UNIQUE (tenant_id, user_id)`: MySQL permite múltiples `NULL`, por lo que los invitados sin usuario no se bloquean.
- No se introduce `user_unique_key` para esta regla. Si el diccionario de Fase 0.6 lo conserva, debe justificarse y no sustituye la restricción anterior.

#### Detección de duplicados

- Señales: teléfono normalizado, email normalizado y nombre.
- La coincidencia exacta genera candidatos, no fusión automática.
- Se muestran perfiles y relaciones antes de ejecutar.
- Se exigen permisos administrativos, motivo y confirmación explícita.
- La detección no cruza tenants.

#### Integridad de la fusión

- Transacción atómica e idempotente.
- Si falla un paso, se revierte toda la operación.
- El origen se conserva como referencia redirigida al destino canónico.
- Se impiden ciclos y se resuelven cadenas de fusiones sucesivas.
- No se permite fusionar entre tenants.
- Se bloquean origen y destino antes de modificar relaciones.

#### Vinculación de cuentas

- D-14 no fusiona registros `users`.
- Si ambos perfiles tienen cuentas globales diferentes, se bloquea la fusión hasta resolver D-15.
- Si un perfil tiene cuenta y el otro es invitado, no se asume que sean la misma persona.
- La vinculación respeta las verificaciones de D-15.

#### Lealtad

- No se modifican ni eliminan movimientos históricos del ledger.
- La tarjeta superviviente conserva trazabilidad de las tarjetas involucradas.
- La consolidación se hace mediante movimientos auditables y compensatorios.
- Las reglas de consolidación de saldos se difieren a D-08.
- No se inventan reglas de consolidación en esta fase.
- Se impide duplicar puntos y canjes.

#### Consentimientos y privacidad

- No se heredan automáticamente consentimientos de marketing.
- Se preserva el historial y se aplica el estado más restrictivo ante contradicciones.
- No se almacenan snapshots innecesarios de PII.
- Se mantiene compatibilidad con D-20.

#### Relaciones históricas

- Se reasocian las relaciones operativas que dependan del cliente: citas, ventas, cupones, notas y demás aplicables.
- No se alteran importes, impuestos, comisiones ni hechos históricos.
- Las estadísticas derivadas se recalculan; no se asume que todas deban actualizarse directamente.

#### Trazabilidad

- Se registran origen, destino, tenant, actor, fecha, motivo y resultado.
- La reversión es compensatoria, auditada y sujeta a las mismas reglas de integridad; no es borrado ni restauración silenciosa.

### Dependencias pendientes

- **D-08:** algoritmo detallado de consolidación de lealtad.
- **D-15:** vinculación de cuentas globales.
- **D-20:** retención y anonimización.
- **D-16:** resuelta para la representación de walk-ins; D-14 mantiene el requisito de cliente mínimo.

D-14 no se marca como completamente aprobada en sus dependencias. La dirección de identidad y fusión sí está aprobada.

## 3. D-16 — Walk-ins unificados y asignación por servicio

**Estado:** APROBADA CON CONDICIONES
**Prioridad:** P0
**Concepto:** barbero por `appointment_item`; sin `appointments.barber_id`; walk-in sin barbero permitido y sin bloqueo artificial de agenda.

### Condiciones aprobadas

#### Asignación por servicio

- Cada `appointment_item` representa un servicio dentro de una cita.
- La asignación corresponde al servicio, no a la cita completa.
- Una misma cita puede tener varios servicios con barberos diferentes.
- No se incorpora `appointments.barber_id`.
- `appointment_items.barber_id` puede ser `NULL` cuando no haya asignación y el estado lo permita.
- No se usan barberos ficticios ni valores artificiales.
- En el MVP, cada ítem tiene como máximo un barbero asignado.

#### Validación

- Los servicios que requieren barbero deben tener asignación válida antes de confirmar una reserva con horario.
- Los servicios que no requieren barbero no reciben asignaciones artificiales.
- El barbero debe estar activo, pertenecer al tenant, trabajar en la sucursal y ser compatible con el servicio.
- Una cita confirmada no puede quedar en un estado incompatible con las necesidades de sus servicios.
- Las reglas críticas se protegen en backend y, cuando sea posible, en persistencia.

#### Walk-ins

- Se representan como `appointments` con `origin = walk_in`.
- Se permite registrarlos sin barbero asignado.
- Pueden esperar y recibir barbero después.
- Un walk-in sin asignación no bloquea a todos los barberos ni genera mutex artificiales.
- La espera no reserva tiempo de un barbero.
- La asignación posterior valida disponibilidad y es atómica.
- La capacidad de sucursal se controla independientemente de la disponibilidad de barberos.
- No toda cita sin barbero se convierte automáticamente en reserva de agenda.

#### Estados

- Se distinguen estados de cita y de ítem.
- Se contemplan registro, espera, asignación pendiente, asignado, en atención, finalizado y cancelado/abandonado, según corresponda.
- Una cita confirmada con servicios que requieren barbero no puede tener ítems sin asignación.
- No se crean estados redundantes ni transiciones inválidas.
- Si la cola requiere entidad independiente, debe justificarse.

#### D-02

- Las reservas con barbero respetan el mutex aprobado.
- Asignaciones y reasignaciones validan intervalos y son transaccionales.
- Los bloqueos multi-barbero se adquieren en orden determinista.
- Los walk-ins sin barbero no generan bloqueos de agenda.
- No se modifica retroactivamente D-02.

#### Historial y ejecución

- Se distingue barbero inicial, barbero actual y barbero ejecutor.
- Se conserva historial de reasignaciones para auditoría y atribución.
- Una reasignación no sobrescribe silenciosamente la ejecución histórica.

#### Ventas y comisiones

- Se mantiene comisión por `appointment_item`.
- La comisión se atribuye según la ejecución efectiva y las reglas aprobadas.
- Se conservan snapshots de reglas, porcentajes e importes.
- Los cambios de asignación no alteran comisiones devengadas o liquidadas.
- Se mantiene compatibilidad con una venta por cita y pagos parciales.
- No se confunde barbero asignado con barbero ejecutor.
- La base y el redondeo dependen de D-04 y D-05; la fuente formal de la comisión está aprobada con condiciones en D-22. D-21 ya está aprobada con condiciones y D-18 fija moneda, precisión, impuesto y snapshots.

#### Integridad

Se impide:

- asignar barberos de otro tenant;
- asignar barberos incompatibles con la sucursal;
- asignar barberos inactivos;
- asignar servicios incompatibles;
- duplicar asignaciones activas no permitidas;
- dejar estados de cita e ítem contradictorios.

#### Capacidad

- Disponibilidad de barberos y capacidad de sucursal son conceptos separados.
- No se asume que el número de barberos equivale a la capacidad total.
- No se implementan recursos compartidos avanzados en el MVP sin necesidad demostrada.
- El modelo concreto de capacidad queda pendiente de implementación.
- Un servicio sin barbero que dependa de capacidad de sucursal no modelada no se habilita en el MVP.

### Condiciones restantes

1. Definir enum y máquina de estados de cita e ítem.
2. Definir historial de asignaciones y distinción asignado/ejecutor.
3. Definir modelo mínimo de capacidad de sucursal o excluir del MVP las operaciones que lo requieran.
4. Resolver si un mismo servicio puede requerir varios barberos; el modelo cubre un barbero por ítem y varios ítems por cita.
5. Implementar las condiciones de D-22 para la fuente de comisión; D-21 ya está aprobada con condiciones.
6. Definir pruebas de asignación, reasignación, ejecución, aislamiento y concurrencia.
7. Documentar adaptaciones de D-02 en el ADR cuando se autorice.

D-16 no se marca como completamente cerrada por estas condiciones. El modelo de asignación por servicio y los walk-ins sin barbero sí están aprobados.

## 4. D-18 — Moneda, importes, impuestos y precisión

**Estado:** APROBADA CON CONDICIONES
**Prioridad:** P0
**Concepto:** una moneda por tenant, importes enteros en unidades menores, impuesto configurable con tasa 0 en MVP, snapshots históricos y sin fiscalidad activa.

### Condiciones aprobadas

#### Moneda y precisión

- Una moneda por tenant; MXN inicial recomendada.
- Código ISO 4217; no se asume que todas las monedas tengan dos decimales.
- Importes en unidades menores enteras.
- Tasas en puntos base o escala versionada.
- Prohibido `FLOAT` y `DOUBLE` para dinero, descuentos, tasas y comisiones.
- Moneda congelada por venta, pago, reembolso y comisión.
- Sin conversión FX ni multi-moneda en MVP.
- Moneda inmutable después de la primera operación financiera.

#### Precio e impuesto

- Precio de catálogo con impuestos incluidos por defecto, configurable por servicio.
- Tasa o clasificación fiscal por concepto; no una tasa global obligatoria.
- Impuestos desactivados hasta validación profesional.
- `tax_rate_bps = 0` no representa por sí solo ausencia de configuración fiscal.
- Se distingue entre impuesto desactivado/no configurado, tasa cero explícita y clasificación fiscal especial.
- Tasa cero no equivale automáticamente a exención.
- El snapshot conserva estado fiscal, clasificación, tasa, `tax_included`, base e impuesto.

#### Redondeo

- Mitad hacia arriba en límites definidos.
- Impuesto por línea; impuesto de venta = suma de líneas.
- Total de venta = suma de totales de línea.
- Descuentos globales por mayor resto.
- Desempate por clave estable e inmutable de línea.
- Sin redondeo repetido entre pasos.
- Ajustes explícitos como `rounding_adjustment_minor`.

#### Ejemplo corregido

> Ejemplo con tasa ilustrativa del 10%, no fiscal.

- Servicio A: 250.00 − 25.00 = 225.00.
- Servicio B: 180.00 − 0.00 = 180.00.
- Venta: 250.00 + 180.00 = 430.00; 430.00 − 25.00 = 405.00.
- Líneas: 225.00 + 180.00 = 405.00.
- Base ilustrativa: 204.55 + 163.64 = 368.19.
- Impuesto ilustrativo: 20.45 + 16.36 = 36.81.
- Total: 368.19 + 36.81 = 405.00.

#### Cobros y reembolsos

- Se separan total de venta, total cobrado histórico, total reembolsado, cobro neto y saldo pendiente.
- No se usa `pagado` de forma ambigua.
- Un reembolso no elimina ni modifica el cobro original.
- Reembolsos independientes, idempotentes y auditables.
- No exceden lo cobrado ni lo reembolsable por línea.
- El reembolso conserva descuento e impuesto originales.
- Pagos y reembolsos usan transacción, bloqueo de venta e idempotencia.

#### Snapshots

Se conserva por venta y línea:

- moneda y precisión;
- precio original;
- descuentos;
- base gravable;
- estado y clasificación fiscal;
- tasa aplicada;
- indicador de impuesto incluido;
- impuesto;
- total;
- versión de reglas de redondeo.

Los cambios posteriores de catálogo, configuración fiscal o moneda no alteran la historia.

#### Cambio de moneda

- Inmutable después de la primera operación financiera.
- Cambio futuro solo por migración administrativa controlada y fecha de corte.
- Historia conserva la moneda original; no se convierte automáticamente.
- Se contemplan citas futuras, anticipos, saldos abiertos y comisiones pendientes.
- No se mezclan monedas en una misma venta.
- Reportes segmentados por moneda.

#### Comisiones y propinas

- D-18 no aprueba base ni redondeo de comisión; D-04 y D-05 siguen pendientes y D-22 ya está aprobada con condiciones.
- Snapshots de base, tasa, regla, moneda y resultado.
- Ajustes compensatorios por reembolsos.
- No se asume comisión sobre el total cobrado.
- Propinas separadas de precio, impuestos y comisiones; D-06 pendiente.

#### Frontera fiscal

- No se activan impuestos ni facturación fiscal sin validación de contador o asesor fiscal mexicano.
- Venta, pago e impuesto calculado no equivalen a cumplimiento fiscal ni a CFDI.
- CFDI, cancelaciones, sustituciones, retenciones y datos fiscales quedan fuera del MVP.
- No se inventan tasas, exenciones ni obligaciones.

### Condiciones restantes

1. Definir campos y estados de configuración fiscal distintos de la tasa.
2. Definir campos inequívocos de cobro histórico, reembolso, cobro neto y saldo.
3. Implementar snapshots por venta y línea.
4. Implementar distribución por mayor resto con clave estable.
5. Definir migración de moneda y tratamiento de saldos/comisiones pendientes.
6. Mantener D-04, D-05 y D-06 pendientes; D-22 ya está aprobada con condiciones; D-21 también.
7. Validar profesionalmente cualquier activación fiscal.
8. Definir pruebas de precisión, redondeo, pagos, reembolsos, snapshots y cambio de moneda.

D-18 no se marca como completamente cerrada por estas condiciones. La arquitectura monetaria y los snapshots sí están aprobados.

## 5. D-21 — Una venta por cita en el MVP

**Estado:** APROBADA CON CONDICIONES — ALTERNATIVA A
**Prioridad:** P0
**Tema:** cardinalidad entre `appointments` y `sales`.

> Esta sección registra la decisión aprobada y sus condiciones. D-22 se aprobó por separado con condiciones; D-21 no resuelve D-03, D-04, D-05 o D-06.

### 5.1 Problema que resuelve

La relación cita-venta determina cómo se cobran los servicios, cómo se imputan pagos y reembolsos, cómo se atribuyen comisiones y cómo se concilian los ingresos. Si una cita puede generar varias ventas sin una regla clara, aumentan el riesgo de cobros duplicados, comisiones duplicadas, saldos inconsistentes y reportes difíciles de reconstruir. Si se impide toda venta adicional, deben definirse con precisión las correcciones y los servicios añadidos después del cierre.

D-21 no decide la base ni el redondeo de comisiones, no activa propinas, no define la política de cancelación y no sustituye D-22.

### 5.2 Contexto y dependencias

- **D-16:** la asignación de barbero vive en `appointment_items`; una cita puede tener varios servicios con barberos distintos; un walk-in puede no tener barbero; se distingue asignado, actual y ejecutor.
- **D-18:** una moneda por tenant; importes enteros; venta, pagos y reembolsos separados; anticipos y pagos parciales; snapshots; saldo y cobro neto inequívocos.
- **D-02:** el hold no crea una venta ni reemplaza la confirmación.
- **D-03:** cancelación, no-show y posibles penalizaciones siguen pendientes.
- **D-04, D-05 y D-06:** base de comisión, redondeo de comisión y propinas siguen pendientes. **D-22:** fuente formal de la comisión aprobada con condiciones.
- **D-14:** identidad del cliente y walk-ins; no se altera esa decisión.
- **D-17:** precios por sucursal; el snapshot de la línea debe conservar el precio aplicado.

### 5.3 Alternativas

#### Alternativa A — Una venta por cita

Una cita puede generar como máximo una venta. La venta tiene varias líneas de servicio. Los pagos, anticipos y reembolsos se registran como operaciones separadas de esa venta. Las ventas directas sin cita se permiten con `appointment_id` nulo.

**Ventajas:**

- Una sola venta concentra el total, el saldo y la conciliación de la cita.
- Varios servicios y varios barberos se representan como líneas, sin fragmentar el cobro.
- Un cobro único o varios pagos parciales no requieren varias ventas.
- Reduce el riesgo de doble comisión y de doble imputación de un pago.
- Facilita reportes por cita, cliente, sucursal y periodo.
- Permite snapshots financieros coherentes con D-18.
- La restricción de unicidad es una defensa fuerte y verificable en persistencia.

**Desventajas:**

- No permite facturación separada por pagador dentro de la misma cita.
- Una reemisión completa de la venta no puede crear una segunda venta para la misma cita sin un procedimiento especial.
- Una corrección posterior al cierre debe hacerse con ajustes, reembolsos o líneas correctivas, no con una nueva venta.
- Si en el futuro se requiere split billing o ventas separadas por barbero, habrá que migrar la cardinalidad.
- `UNIQUE (tenant_id, appointment_id)` también impide una segunda venta si la primera quedó cancelada; la corrección debe resolverse sin crear otra.

**Impacto en datos:**

- `sales.appointment_id` nullable.
- `UNIQUE (tenant_id, appointment_id)`.
- Varias filas en `sale_items` por venta.
- `sale_items.appointment_item_id` nullable, único cuando no es nulo.
- Pagos y reembolsos cuelgan de la venta, no de la cita.
- Comisiones se relacionan con el ítem y la venta; la fuente formal está aprobada con condiciones en D-22.

#### Alternativa B — Varias ventas por cita

Una cita puede generar varias ventas, por ejemplo una por barbero, por pagador, por momento de cobro o por sucursal.

**Ventajas:**

- Permite recibos o cobros separados por pagador.
- Podría reflejar servicios ejecutados en momentos muy distintos.
- Podría utilizarse para ventas adicionales de productos o servicios no previstos.

**Desventajas:**

- Un mismo `appointment_item` podría facturarse dos veces.
- Un pago podría aplicarse a la venta equivocada.
- Las comisiones podrían duplicarse o atribuirse dos veces.
- Los totales de la cita se reparten entre ventas y la conciliación requiere agrupar.
- Los reembolsos y ajustes necesitan una asignación entre ventas.
- Aumenta la complejidad de idempotencia y de bloqueo.
- No resuelve por sí sola la separación de barberos: eso ya se modela por ítem.
- No resuelve varios métodos de pago: eso ya se modela con varios pagos en una venta.

**Impacto en datos:**

- `sales.appointment_id` deja de ser único.
- Se necesita una clave de propósito o una tabla de enlace para distinguir ventas.
- Se necesita unicidad por `appointment_item_id` para impedir doble facturación.
- Reportes y conciliaciones deben agrupar por cita.
- La venta deja de ser el documento financiero único de la cita.

#### Alternativa C — Modelo flexible con enlace intermedio

Se crea una tabla de enlace entre citas y ventas, por ejemplo `sale_appointment_links`, que permite una o varias ventas por cita y, eventualmente, una venta que cubra varias citas.

**Ventajas:**

- Es la opción más flexible para split billing, múltiples pagadores y agrupaciones futuras.
- Permite conservar la venta como entidad independiente.
- Puede soportar una venta que agrupe varias citas si el producto lo requiere.

**Desventajas:**

- En el MVP no existe una necesidad validada de varias ventas por cita.
- Introduce ambigüedad sobre qué líneas pertenecen a qué cita.
- Exige reglas adicionales para totales, impuestos, pagos, reembolsos y comisiones.
- Aumenta el costo de integridad, pruebas y mantenimiento.
- No elimina la necesidad de impedir doble facturación del mismo ítem.
- Una venta multi-cita complica la atribución de sucursal, cliente y moneda.
- La flexibilidad se paga con invariantes más difíciles de garantizar.

### 5.4 Comparación por dimensión

| Dimensión | A. Una venta por cita | B. Varias ventas | C. Enlace flexible |
|---|---|---|---|
| Modelo de datos | `appointment_id` nullable + único; líneas múltiples | Varias ventas por cita; se necesita propósito | Tabla de enlace; relación N:M |
| Integridad referencial | Fuerte y simple | Requiere unicidad por ítem y control de propósito | Requiere invariantes de enlace y de líneas |
| Duplicidad de venta | La bloquea la restricción única | Debe bloquearse por reglas adicionales | Debe bloquearse por reglas adicionales |
| Duplicidad de cobro | Se controla con pagos e idempotencia | Mayor riesgo de imputación cruzada | Mayor riesgo de imputación cruzada |
| Pagos parciales | Varios pagos sobre una venta | Pagos repartidos entre ventas | Pagos repartidos entre ventas |
| Reembolsos | Contra pago y venta; asignación por línea | Requiere decidir contra qué venta | Requiere decidir contra qué venta y cita |
| Cancelaciones | Venta conservada; líneas canceladas/ajustadas | Varias ventas pueden quedar huérfanas | Varios enlaces pueden quedar inconsistentes |
| Multi-servicio | Líneas múltiples; una sola venta | Varias ventas; se pierde la unidad | Varias ventas o una venta multi-cita |
| Multi-barbero | Líneas con ejecutor distinto | No requiere varias ventas | No requiere varias ventas |
| Walk-ins | Una venta por cita; asignación posterior | Puede crear ventas prematuras | Enlaces pueden preceder a la asignación |
| Comisiones | Por ítem; una venta como contexto | Riesgo de duplicar por venta | Riesgo de duplicar por enlace |
| Reportes | Ingreso por cita y por línea | Requiere agrupar por cita | Requiere interpretar el enlace |
| Auditoría | Venta y líneas inmutables; pagos separados | Más documentos que conciliar | Más relaciones que auditar |
| Evolución | Migración controlada si se necesita B/C | Complejidad inmediata | Flexibilidad inmediata con costo alto |

### 5.5 Escenarios obligatorios

1. **Cita con tres servicios y un único cobro.** Una venta con tres líneas; un pago por el total. No se crean tres ventas. D-22 aprueba que las comisiones se registren por ítem ejecutado, no por el total de la venta.
2. **Cita con tres servicios y dos barberos.** Una venta con tres líneas; cada línea conserva su barbero ejecutor. No se separa la venta por barbero. Un solo pago puede cubrir todo.
3. **Anticipo y liquidación posterior.** La venta se crea antes del primer pago. El anticipo y la liquidación son dos pagos de la misma venta; el saldo se deriva de total, cobros y reembolsos.
4. **Pago parcial y cancelación de un servicio.** Antes del cierre financiero se cancela o ajusta la línea y se recalcula el total. Después del cierre se usa un ajuste o reembolso; no se borra la línea histórica ni se crea una segunda venta.
5. **Reembolso parcial después de una comisión.** El reembolso se registra contra el pago y se asigna a la línea afectada. La comisión original no se recalcula ni se borra; si D-04 determina un ajuste, este se registra conforme a D-22.
6. **Cita cancelada con anticipo.** La venta se conserva con sus pagos. Se cancelan las líneas y se reembolsa o se aplica la penalización que defina D-03. No se elimina la venta ni se crea otra para la misma cita.
7. **Walk-in sin barbero que después recibe asignación.** La venta puede existir antes de la asignación. La línea se vincula al ítem; el ejecutor se conserva al ejecutarse. No se crea otra venta al asignar barbero.
8. **Solicitud duplicada de finalización o generación de venta.** Se usa una clave de idempotencia, se bloquea la cita y se intenta crear la venta. La restricción única es la última defensa; la segunda solicitud devuelve la venta existente o un conflicto, nunca otra venta.
9. **Corrección de servicio o importe después de generar la venta.** Antes del cierre se corrige la línea con trazabilidad. Después del cierre se usa un ajuste, una línea correctiva o un reembolso; no se edita destructivamente. Una reemisión completa requiere una decisión posterior y no se resuelve creando otra venta.

### 5.6 Decisión aprobada

**APROBADA CON CONDICIONES — Alternativa A: una venta por cita, con ventas directas sin cita.**

La venta es el documento financiero de la cita. La cita puede tener cero o una venta. La venta tiene una o varias líneas; cada línea puede referenciar un `appointment_item`. Los pagos, anticipos y reembolsos son operaciones separadas. Las ventas sin cita se permiten con `appointment_id` nulo.

La aprobación se basa en que:

- una cita es la unidad operativa del servicio;
- una venta es la unidad de cobro, no de pago;
- varios barberos ya se representan por ítem y no requieren varias ventas;
- varios métodos de pago ya se representan con varios pagos;
- los anticipos y pagos parciales no requieren varias ventas;
- una única venta reduce el riesgo de doble comisión y de imputación ambigua;
- la restricción única permite demostrar la ausencia de duplicidad;
- B y C no tienen una necesidad de producto validada en el MVP.

**Restricción aprobada:**

```text
UNIQUE (tenant_id, appointment_id)
```

Consecuencias:

- Una cita no puede tener dos ventas, incluidas las canceladas.
- Varias ventas directas sin cita siguen permitidas porque `appointment_id` es nulo; en MySQL varios `NULL` no colisionan.
- La restricción no impide pagos duplicados; eso se controla con idempotencia de pagos.
- La restricción no garantiza por sí sola que la cita, la venta, la sucursal y el cliente pertenezcan al mismo tenant; se requieren claves compuestas o validación transaccional.
- La restricción no impide dos líneas para el mismo ítem; se exige unicidad adicional por `(tenant_id, appointment_item_id)` cuando no sea nulo.
- El vínculo `appointment_id` debe fijarse al crear la venta y no reasignarse silenciosamente.
- Una reemisión completa no se resuelve con una segunda venta; requiere una decisión arquitectónica posterior.

### 5.7 Anticipos y ciclo de vida

Un anticipo se registra como pago de una venta identificable. No se espera a que todos los servicios hayan sido ejecutados y no se crea una segunda venta. La venta puede crearse en el primer evento financiero o al iniciar/finalizar la ejecución, nunca por un hold ni por una reserva todavía sin operación financiera.

Estados conceptuales de la venta:

- **Abierta:** existe la venta, puede recibir pagos, anticipos y reembolsos, y sus líneas pueden ajustarse con trazabilidad antes del cierre.
- **Cerrada:** los servicios están finalizados o cancelados y los totales quedan congelados; solo se admiten pagos, reembolsos y ajustes compensatorios.
- **Cancelada o anulada:** la venta queda inválida como operación activa, pero permanece en el historial; los importes se resuelven con reembolsos o compensaciones.

Transiciones:

- No se crea venta por un hold.
- La venta se crea como abierta en el primer evento financiero o al iniciar/finalizar la ejecución.
- Abierta → cerrada cuando los ítems están finalizados o cancelados y los totales están conciliados.
- Abierta → cancelada cuando se anula la venta completa antes del cierre.
- Cerrada → cancelada solo mediante una anulación auditada; no se reabre ni se reemite con otra venta.
- Una cancelación de línea no equivale a cancelar la venta completa.
- Una venta cancelada no se reabre ni se sustituye por una segunda venta.

Los nombres exactos del enum y los detalles de la máquina de estados se definirán en implementación, respetando estas transiciones.

### 5.8 Modelo e integridad aprobados

- `sales`: `appointment_id` nullable, inmutable; `UNIQUE (tenant_id, appointment_id)`; `branch_id` y `customer_id` coherentes con la cita cuando exista; moneda del tenant.
- `sale_items`: varias líneas por venta; `appointment_item_id` nullable; `UNIQUE (tenant_id, appointment_item_id)` cuando no sea nulo; snapshots de servicio, precio, descuento, impuesto y ejecutor cuando corresponda.
- Cada línea debe corresponder a un ítem de la cita de su venta; se requiere FK compuesta, columna de apoyo o validación transaccional equivalente.
- `payments`: pertenecen a la venta; varios pagos permitidos; idempotencia por tenant.
- `payment_refunds`: pertenecen al pago y a la venta; reembolso total o parcial; asignación a línea cuando D-18 la exija.
- `sale_adjustments`: correcciones posteriores sin editar la venta original.
- `commission_entries`: contexto de venta y vínculo al `appointment_item`; la fuente formal está aprobada con condiciones en D-22.
- Claves foráneas compuestas o validación equivalente para impedir vínculos entre tenants.
- No se borran ventas, líneas, pagos, reembolsos ni ajustes; se corrigen con estado y operaciones compensatorias.
- Los pagos y reembolsos no se convierten en ventas.

### 5.9 Idempotencia y concurrencia

- La creación o finalización de venta recibe una clave de idempotencia.
- Se bloquea la cita dentro de la transacción antes de crear o recuperar la venta.
- Se intenta insertar la venta; si la restricción única rechaza, se relee la venta existente.
- La misma clave con el mismo payload devuelve el mismo resultado; con payload distinto devuelve conflicto.
- Pagos y reembolsos usan sus propias claves y bloqueos, conforme a D-18.
- La anulación de cita y el cierre de venta deben coordinarse para no dejar saldos huérfanos.

### 5.10 Riesgos

- Crear una venta por cada servicio o por cada barbero.
- Crear una venta nueva al reintentar la finalización.
- Cobrar dos veces una línea por no tener unicidad por `appointment_item_id`.
- Aplicar un pago a una venta de otra cita.
- Reembolsar sin asignar la línea afectada.
- Recalcular o borrar comisiones después de un reembolso.
- Reabrir una venta cerrada mediante edición destructiva.
- Enlazar una venta con una cita de otro tenant o sucursal.
- Convertir un hold o un walk-in en venta antes de que exista operación financiera.
- Intentar resolver split billing o reemisión completa dentro de A sin una decisión adicional.

### 5.11 Condiciones aprobadas y pendientes

**Aprobado:**

1. Cardinalidad 0..1 cita-venta.
2. `appointment_id` nullable e inmutable y `UNIQUE (tenant_id, appointment_id)`.
3. Varias líneas por venta; pagos, anticipos y reembolsos separados.
4. Ventas independientes sin cita con `appointment_id` nulo.
5. Unicidad por `appointment_item_id` cuando exista.
6. Idempotencia, bloqueo y creación transaccional.
7. Prohibición de cruces entre tenants y de ventas o líneas duplicadas.
8. Conservación histórica y correcciones compensatorias.
9. Prohibición de una segunda venta para una cita con venta anulada o cancelada.
10. Fuera del MVP: varias ventas por cita, split billing, venta multi-cita, división de un ítem en varias líneas y reemisión mediante segunda venta.

**Pendiente de implementación o de otras decisiones:**

- Enum y máquina exacta de estados de venta.
- Restricción exacta que garantiza que una línea pertenece a la cita de su venta.
- Imputación de anticipos y pagos por línea conforme a D-18.
- Tratamiento de reembolsos posteriores al cierre.
- Corrección de una venta sin reemisión.
- Base y redondeo: D-04 y D-05. Fuente de comisión: D-22, aprobada con condiciones.
- Propinas: D-06.
- Cancelación, no-show y penalizaciones: D-03.

### 5.12 Estado de aprobación

**APROBADA CON CONDICIONES — ALTERNATIVA A.** La cardinalidad, la unicidad, la integridad histórica, el manejo de anticipos y el alcance del MVP están aprobados. La máquina exacta de estados, la imputación por línea y las correcciones dependen de implementación. La comisión se rige por D-22 y por D-03, D-04, D-05 y D-06, que siguen pendientes.

## 6. D-22 — Fuente de la comisión

**Estado:** APROBADA CON CONDICIONES — ALTERNATIVA C.
**Fecha de registro:** 2026-11-18.
**Prioridad:** P0.
**Alternativa elegida:** C — registro de comisión independiente con referencias operativas y financieras.
**Propuesta preliminar de Fase 0.6.1:** Alternativa A — comisión por `appointment_item`.

> Esta sección registra la decisión aprobada con condiciones. No aprueba D-04, D-05 ni D-06, no reabre D-16, D-18 ni D-21 y no autoriza implementación.

### 6.1 Problema que resuelve D-22

La comisión debe tener una fuente de verdad que permita responder, sin ambigüedad:

- qué servicio ejecutado originó la comisión;
- qué barbero la devengó;
- qué regla se aplicó y con qué vigencia;
- qué base y qué importe se congelaron;
- qué relación tiene con la venta, el cobro y los reembolsos;
- qué parte fue calculada, devengada, liquidada o ajustada.

El problema no es solo calcular un porcentaje. Es conservar una obligación histórica cuando cambian la asignación, la venta, los pagos, las reglas o los reembolsos. Una comisión no debe desaparecer ni recalcularse silenciosamente porque una entidad operativa posterior cambie.

### 6.2 Conceptos que no deben confundirse

| Concepto | Significado aprobado | Fuente principal |
|---|---|---|
| Servicio reservado | Servicio incluido en una cita, todavía no ejecutado. | `appointment_items` |
| Servicio asignado | Ítem con barbero previsto; puede cambiar antes de ejecutar. | `appointment_items` + historial D-16 |
| Servicio ejecutado | Ítem con ejecución confirmada y ejecutor identificado. | `appointment_items` + historial D-16 |
| Servicio facturado | Ítem vinculado a una línea de venta. | `sale_items` |
| Venta generada | Documento financiero de la cita. | `sales` |
| Pago recibido | Cobro total o parcial contra la venta. | `payments` |
| Comisión calculada | Cálculo con snapshot, aún no necesariamente devengado. | `commission_entries` |
| Comisión devengada | Obligación reconocida según la política D-04. | `commission_entries` |
| Comisión pendiente de liquidación | Devengada y aún no incluida en una liquidación aprobada. | `commission_entries` |
| Comisión liquidada | Incluida en una liquidación aprobada o pagada. | `commission_settlements` |
| Comisión ajustada o revertida | Movimiento compensatorio posterior. | `commission_adjustments` |

La comisión calculada no es automáticamente pagable. La comisión devengada no es automáticamente liquidada. La comisión liquidada no se borra por un reembolso posterior.

### 6.3 Alternativas evaluadas

| Alternativa | Fuente principal | Descripción | Consecuencia principal |
|---|---|---|---|
| A. Por ítem de cita ejecutado | `appointment_items` | La comisión nace del servicio ejecutado; la venta es contexto financiero. | Refleja el trabajo real y permite comisión sin venta; exige conciliar descuentos, impuestos, cobros y reembolsos desde la venta. |
| B. Por línea de venta | `sale_items` | La comisión nace de la línea cobrada; el ejecutor se toma de la línea o del ítem relacionado. | Alinea con caja, pero pierde servicios ejecutados no facturados y puede distorsionar comisiones por cortesías, descuentos o ventas sin cita. |
| C. Ledger independiente con referencias | `commission_entries` | Registro propio de comisión que conserva referencias al ítem ejecutado, ejecutor, línea de venta, regla y snapshots. | Mayor integridad histórica y capacidad de conciliación; introduce más validaciones y una capa explícita de ledger. |
| D. Por pago individual | `payments` | Cada pago genera una comisión proporcional. | Útil solo si D-04 aprueba base de caja; fragmenta la comisión y complica reversos, liquidaciones y auditoría. No se recomienda como fuente principal. |

### 6.4 Análisis comparativo

**Alternativa A — ítem ejecutado.**

Ventajas:

- atribuye la comisión al trabajo efectivamente realizado;
- permite comisión cuando todavía no existe venta;
- respeta la asignación por ítem de D-16;
- evita comisión por una cita meramente reservada;
- conserva detalle por servicio y por ejecutor.

Límites:

- el ítem puede tener un precio distinto del precio finalmente vendido;
- descuentos de línea y descuentos globales viven en la venta;
- impuestos, anticipos, pagos parciales y reembolsos viven en el contexto financiero;
- si la venta no existe, la base definitiva puede quedar pendiente;
- una comisión calculada solo con el ítem puede no conciliar con caja.

**Alternativa B — línea de venta.**

Ventajas:

- concilia directamente con lo facturado;
- facilita reportes de venta y de margen;
- tiene una referencia natural a descuentos, impuestos y totales;
- los reembolsos se asignan a la línea afectada.

Límites:

- no hay comisión si el servicio se ejecutó pero no se facturó;
- una venta directa sin cita no tiene `appointment_item` y puede carecer de ejecución verificable;
- una cortesía puede eliminar o distorsionar la comisión si la regla no lo prohíbe;
- la línea puede cambiar antes del cierre y no conserva por sí sola la historia de la ejecución;
- no distingue bien entre barbero asignado y ejecutor real sin referencias adicionales;
- una comisión basada solo en la línea puede pagar por un servicio no ejecutado o no completado.

**Alternativa C — ledger independiente.**

Ventajas:

- separa la obligación de comisión de la operación y de la caja;
- conserva referencias al ítem ejecutado y a la línea de venta;
- permite comisión calculada antes de la venta y completar la referencia después;
- conserva snapshots de regla, base, moneda e importe;
- soporta pagos parciales y reembolsos mediante ajustes;
- permite conciliar por servicio, barbero, venta y liquidación;
- evita que una modificación posterior de la asignación o de la venta altere el histórico;
- es compatible con una liquidación separada.

Límites:

- requiere validar la coherencia entre ítem, línea, venta, ejecutor y tenant;
- necesita idempotencia y restricciones únicas claras;
- exige definir la política de ventas directas sin `appointment_item`;
- añade complejidad de conciliación y de estados;
- no sustituye D-04: sin política de base y devengo no se puede fijar el importe definitivo.

### 6.5 Decisión aprobada

Se aprueba la **Alternativa C** para el MVP, entendida como una evolución de A:

1. La **fuente operativa** de la comisión es el `appointment_item` efectivamente ejecutado y su ejecutor.
2. La **fuente financiera de contexto** es la línea de venta (`sale_item`) cuando exista.
3. La **fuente de verdad de la comisión** es `commission_entries`, no el ítem ni la línea por sí solos.
4. La **fuente de verdad de la liquidación** es `commission_settlements` y su detalle, separada de la comisión.
5. Los cambios posteriores se registran con `commission_adjustments`; no se edita ni se borra el histórico.

La Alternativa A no se considera incorrecta, pero es insuficiente si se usa sola: no resuelve por sí misma la conciliación con la línea vendida, los pagos y los reembolsos. La Alternativa B se rechaza como fuente principal porque subordina la comisión a la facturación y pierde ejecuciones no vendidas. La Alternativa D solo queda condicionada a que D-04 elija base de caja, sin crear una segunda comisión por ítem.

### 6.6 Momento de generación, devengo y liquidación

| Momento | Qué debe ocurrir | Qué no se asume |
|---|---|---|
| Ejecución del servicio | Validar ítem ejecutado, ejecutor real, tenant y regla aplicable; crear o preparar el cálculo y su snapshot. | No se asume que la comisión ya sea pagable. |
| Venta | Vincular `sale_item` cuando exista; congelar el contexto financiero y validar la correspondencia con la cita. | No se crea otra comisión por el mismo ítem. |
| Pago o anticipo | Registrar el hecho financiero; si D-04 usa base de caja, registrar el devengo correspondiente. | No se presupone que todo pago devenga comisión ni que un anticipo cree una segunda comisión. |
| Devengo | Reconocer la obligación según D-04. | D-22 no decide si el devengo ocurre al ejecutar, al vender o al cobrar. |
| Liquidación | Incluir la comisión o sus ajustes en una liquidación aprobada. | No se modifica el importe original. |
| Pago de la liquidación | Registrar la salida de dinero al barbero. | No se confunde con el devengo ni con el cálculo. |

Debe existir una diferencia explícita entre `calculated_at`, `earned_at` y la fecha de liquidación/pago. D-04 decide el disparador del devengo. D-05 decide el redondeo. D-22 exige que el resultado quede congelado y sea auditable.

### 6.7 Base de cálculo

D-22 no aprueba la base. La base definitiva corresponde a D-04 y debe quedar congelada en la entrada de comisión.

| Factor | Efecto posible | Requisito de D-22 |
|---|---|---|
| Precio original | Puede ser la referencia bruta. | Guardar precio de ítem y precio de línea aplicables. |
| Descuento por línea | Puede reducir la base si D-04 usa neto. | Guardar descuento de línea y base resultante. |
| Descuento global | Debe distribuirse conforme a D-18. | Guardar la asignación usada y no recalcularla después. |
| Impuestos | Pueden incluirse o excluirse según D-04/D-18. | Guardar `tax_included`, impuesto y base. |
| Propinas | D-06 sigue pendiente. | Excluirlas de la comisión salvo decisión expresa. |
| Promociones | D-09 sigue pendiente. | Guardar promoción aplicada y su efecto si D-04 lo ordena. |
| Anticipos | Pueden afectar el devengo si la base es de caja. | No crear una comisión nueva por cada anticipo. |
| Pagos parciales | Pueden devengar proporcionalmente si D-04 lo decide. | Soportar devengo parcial sin duplicar la entrada. |
| Reembolsos totales o parciales | Generan ajuste, no recálculo destructivo. | Vincular el ajuste al reembolso y a la línea afectada. |

La entrada debe conservar `base_type`, `base_amount_minor`, moneda, descuentos, impuesto, propina aplicable, regla y versión de cálculo. La base histórica no se reconstruye con reglas futuras.

### 6.8 Atribución del barbero

- La comisión se atribuye al **barbero ejecutor** confirmado al ejecutar el servicio.
- El barbero inicialmente asignado no devenga por sí solo si otro ejecutó.
- Una reasignación antes de la ejecución cambia el ejecutor previsto; solo el ejecutor final devenga.
- Una reasignación después de la ejecución no cambia la comisión histórica.
- Varios servicios ejecutados por barberos distintos generan varias entradas, una por ítem.
- Un walk-in sin barbero no devenga hasta que exista asignación y ejecución válidas.
- Una asignación posterior es atómica y debe respetar D-16 y D-02.
- Si el ejecutor no está identificado, la comisión queda pendiente; no se inventa un barbero.
- Cambios administrativos posteriores se corrigen con ajuste auditado, no con edición del histórico.
- La atribución debe incluir tenant, sucursal y contexto de la cita/venta sin permitir cruces.

### 6.9 Reglas de comisión

- La regla aplicable se resuelve con la prioridad y vigencia que defina D-04.
- La entrada conserva `commission_rule_id`, el snapshot completo, la prioridad y la vigencia aplicada.
- Una regla usada no se edita; se desactiva y se crea otra versión.
- Un cambio posterior de regla no altera comisiones ya calculadas.
- La regla debe ser porcentual o fija, no ambas.
- Los porcentajes usan puntos base enteros; los importes usan unidades menores enteras.
- Si no hay regla aplicable, no se crea comisión automática; se registra el resultado de resolución.
- Si dos reglas empatan sin desempate determinista, la configuración se rechaza.
- La resolución no puede depender del orden de filas ni de una elección aleatoria.
- D-22 no decide la prioridad ni la base; solo exige que la resolución quede congelada.

### 6.10 Devengo, liquidación y ajustes

Estados conceptuales:

| Estado | Significado | Operaciones permitidas |
|---|---|---|
| Calculada | Existe snapshot y resultado, pero falta un hecho o aprobación. | Consultar, completar contexto, devengar o anular si no corresponde. |
| Devengada | Obligación reconocida según D-04. | Incluir en liquidación; ajustar si cambia el hecho. |
| Parcialmente liquidada | Parte incluida en liquidaciones; queda saldo. | Liquidar el resto o ajustar. |
| Liquidada | Incluida completamente en liquidaciones aprobadas/pagadas. | Solo ajustes compensatorios posteriores. |
| Ajustada o revertida | Tiene movimientos compensatorios. | Conservar original y ajustes; no borrar. |
| Anulada | El hecho que la originó no existe o se canceló antes de ejecutar. | Conservar traza; no liquidar. |

Cada liquidación conserva:

- barbero beneficiario;
- tenant;
- fecha;
- moneda;
- importe liquidado;
- detalle de las comisiones afectadas;
- referencia a los registros originales;
- autor y auditoría;
- estado y trazabilidad.

Reglas:

- La comisión se separa de la liquidación; una liquidación puede incluir varias entradas y ajustes.
- La liquidación y sus partidas son inmutables después de aprobarse o pagarse.
- Un reembolso no genera automáticamente una reversión de comisión; la política permanece sujeta a D-04. Si D-04 determina un ajuste, este es negativo y no recalcula la comisión original.
- Un reembolso posterior a la liquidación, cuando D-04 determine ajuste, se registra como movimiento independiente para la siguiente liquidación o saldo a favor; no borra lo pagado.
- Los ajustes posteriores a una liquidación se conservan como movimientos independientes y se reflejan en el saldo correspondiente.
- Una cancelación antes de ejecutar no genera comisión; si ya existía una entrada pendiente, se anula con traza.
- Una corrección de servicio se registra como ajuste, no como edición.
- El cierre de periodo congela lo incluido; los ajustes posteriores van al siguiente periodo.
- La liquidación parcial debe soportarse en el ledger aunque la UI inicial del MVP liquide completo.
- La suma liquidada nunca excede el importe devengado neto de ajustes.
- Una entrada o ajuste no puede incluirse dos veces en la misma liquidación.
- Los pagos del cliente no son liquidaciones al barbero y no se confunden con ellas.

### 6.11 Integridad y auditoría

- Un ítem ejecutado genera como máximo una comisión base en el MVP.
- El ejecutor debe pertenecer al mismo tenant y a la cita/ítem; no se permiten cruces.
- El `appointment_item_id` es obligatorio para la comisión automática de un servicio.
- La línea de venta es opcional mientras no exista; una vez vinculada no se reasigna silenciosamente.
- Si existe línea, debe pertenecer a la venta de la cita del ítem y ser la única línea de ese ítem conforme a D-21.
- La moneda debe coincidir con la venta o, si no existe venta, con el tenant.
- No se crea comisión para un ítem no ejecutado.
- No se modifica ni se borra una comisión histórica; se ajusta.
- Cada cálculo, ajuste y liquidación usa una clave de idempotencia.
- Las solicitudes duplicadas devuelven el registro existente o un conflicto, no otra comisión.
- El snapshot de regla, base, tasa, importe, moneda, precisión y redondeo es obligatorio e inmutable.
- Se registra actor, fecha, origen, aprobador y motivo de cada ajuste.
- Las restricciones únicas son la última defensa; la validación transaccional sigue siendo necesaria.
- Los cierres y liquidaciones se ejecutan en transacción con bloqueo de las entradas incluidas.
- Se prueban concurrencia, duplicidad, reembolsos, liquidaciones parciales y ajustes posteriores.

### 6.12 Modelo conceptual aprobado

| Entidad | Función | Referencias y campos clave |
|---|---|---|
| `commission_entries` | Obligación histórica de comisión. | `tenant_id`, `appointment_item_id`, `sale_id`/`sale_item_id` nullable, `barber_id` ejecutor, `commission_rule_id`, `rule_snapshot`, `base_type`, `base_amount_minor`, `rate_bps`, `fixed_amount_minor`, `commission_amount_minor`, `currency`, `precision_version`, `rounding_snapshot`, `policy_snapshot`, `calculated_at`, `earned_at`, `status`, `idempotency_key`, trazabilidad. |
| `commission_adjustments` | Ajuste o reverso compensatorio. | `commission_entry_id`, `amount_minor`, `currency`, `reason`, `source_type`, `source_id`, `idempotency_key`, `approved_by_user_id`, `created_at`, trazabilidad. |
| `commission_accrual_events` | Devengo parcial por pago, solo si D-04 elige base de caja. | `commission_entry_id`, `payment_id`, `amount_minor`, `occurred_at`, `idempotency_key`; append-only. |
| `commission_settlements` | Cabecera de liquidación por barbero/periodo. | `tenant_id`, `barber_id`, `settlement_date`, `period_start`, `period_end`, `currency`, `total_minor`, `status`, `approved_by_user_id`, `paid_at`, trazabilidad. |
| `commission_settlement_items` | Detalle de lo liquidado. | `settlement_id`, `source_type`, `source_id`, `amount_minor`; referencia a comisión o ajuste original; permite varias partidas por entrada si hay liquidación parcial. |
| `commission_rule_versions` o snapshot equivalente | Conservar la regla aplicada sin reescribirla. | Puede resolverse con `rule_snapshot` validado y reglas inmutables después de uso. |
| Historial de estados | Trazabilidad de cálculo, devengo, ajuste y liquidación. | Tabla append-only o auditoría financiera; no sustituye los importes. |

Restricciones aprobadas para el modelo conceptual:

- `UNIQUE (tenant_id, appointment_item_id)` para la comisión base del MVP, si el modelo definitivo confirma esa cardinalidad.
- `UNIQUE (tenant_id, sale_item_id)` cuando no sea nulo, como defensa contra doble comisión por línea.
- Si D-16 evoluciona a varios barberos por ítem, la unicidad anterior debe revisarse; ese escenario no está en el MVP.
- `UNIQUE (tenant_id, idempotency_key)` en entradas, ajustes y liquidaciones.
- `UNIQUE (tenant_id, settlement_id, source_type, source_id)` en partidas de liquidación.
- FKs compuestas con `tenant_id` o validación transaccional equivalente.
- Sin `DELETE` físico; sin `UPDATE` destructivo de importes o snapshots.
- La comisión base no se reemite; una corrección es un ajuste.

No se crean tablas ni migraciones en esta fase. El modelo está aprobado conceptualmente con condiciones y no autoriza implementación.

### 6.13 Escenarios obligatorios

| Escenario | Comportamiento esperado | Fuente histórica |
|---|---|---|
| 1. Cita con tres servicios y dos barberos | Tres entradas de comisión, una por ítem ejecutado; una venta con tres líneas; no se comisiona el total de venta. | `commission_entries` + `appointment_items` + `sale_items`. |
| 2. Servicio reasignado antes de ejecutar | Devenga el ejecutor final; la asignación previa queda en historial y no genera comisión. | Ítem + historial D-16 + entrada. |
| 3. Servicio reasignado después de ejecutar | No cambia la comisión; si fue un error, se ajusta con aprobación y traza. | Entrada original + ajuste. |
| 4. Walk-in sin barbero y asignación posterior | No devenga al registrarse; devenga cuando hay asignación y ejecución válidas. | Ítem + historial + entrada. |
| 5. Servicio ejecutado sin venta | Se registra cálculo/pendiente con el ítem; no se inventa venta ni se duplica comisión. Si D-04 permite devengo por servicio, puede quedar devengada pero no liquidada. | Entrada + ítem. |
| 6. Servicio vendido pero no pagado | La comisión existe según el momento que defina D-04; no se liquida por el solo hecho de vender si la base es de caja. | Entrada + venta + pagos. |
| 7. Servicio con anticipo y liquidación posterior | Una sola comisión; si D-04 es base de caja, el anticipo genera el devengo que corresponda y el pago posterior completa; no se crea otra comisión. | Entrada + pagos + eventos de devengo. |
| 8. Servicio con varios pagos parciales | No se crean varias comisiones; se registra el devengo parcial o se espera el hecho que D-04 defina. | Entrada + pagos + ajustes/devengo. |
| 9. Reembolso parcial después de calcular | Si D-04 determina ajuste, se registra un movimiento negativo proporcional a la línea; la comisión original permanece. | Entrada + ajuste + reembolso. |
| 10. Reembolso después de liquidar | Si D-04 determina ajuste, se registra para la siguiente liquidación o saldo a favor; no se borra ni se recalcula lo liquidado. | Entrada + ajuste + liquidación. |
| 11. Regla modificada después de ejecutar | Se conserva el snapshot de la regla aplicada; la nueva regla solo aplica hacia adelante. | Entrada + snapshot. |
| 12. Servicio cancelado antes de ejecutar | No se genera comisión; si existía una entrada pendiente, se anula con traza. | Ítem + entrada/anulación. |
| 13. Solicitud duplicada de ejecución o cálculo | La clave de idempotencia y la unicidad devuelven una sola entrada; no se duplica. | Entrada + idempotencia. |
| 14. Venta directa sin cita | La venta es válida por D-21, pero no genera comisión automática en el MVP sin `appointment_item` verificable. Si incluye un servicio ejecutado, debe existir un walk-in/itém vinculado o una decisión posterior expresa; la política sigue pendiente. | Venta + ítem o ajuste autorizado; nunca una comisión inferida por total de venta. |

### 6.14 Riesgos

- Duplicar comisiones por reintentos, ejecución repetida o falta de unicidad.
- Pagar comisión por un servicio reservado pero no ejecutado.
- Atribuir al barbero asignado en lugar del ejecutor.
- Recalcular el histórico al cambiar reglas, precios o asignaciones.
- Reembolsar sin asignar la línea afectada y dejar la comisión inflada.
- Liquidar una comisión calculada pero no devengada.
- Incluir una entrada en dos liquidaciones.
- Mezclar moneda, tenant o sucursal.
- Crear comisión automática para ventas directas sin ejecución verificable.
- Introducir una tabla de eventos o snapshots sin validación y volverla una segunda fuente de verdad.

### 6.15 Condiciones de implementación

1. Implementar la Alternativa C con `commission_entries` como registro principal e histórico; no crear tablas ni migraciones en esta fase.
2. Mantener `commission_entries` como fuente de verdad de la comisión y la liquidación como registro separado.
3. Exigir `appointment_item_id` y barbero ejecutor; aceptar `sale_id` y `sale_item_id` opcionales, del mismo tenant y correspondientes al ítem.
4. Garantizar una comisión base como máximo por ítem ejecutado, sujeta a la cardinalidad definitiva, con idempotencia y unicidad.
5. Definir snapshots inmutables de regla, base, moneda, precisión, redondeo, impuesto y descuentos aplicables.
6. Definir con D-04 base, momento de devengo, prioridad y política de reembolsos; D-22 no los aprueba.
7. Definir con D-05 la precisión, el redondeo y su versión.
8. Definir con D-06 el tratamiento de propinas.
9. Mantener pendiente la política de servicios ejecutados sin venta; no generar comisión automática en ventas directas sin `appointment_item` en el MVP.
10. Permitir liquidaciones parciales y completas, impedir sobreliquidación y conservar ajustes posteriores como movimientos independientes.
11. Validar aislamiento por tenant, snapshots inmutables, correcciones compensatorias, auditoría e idempotencia.
12. Definir pruebas de concurrencia, duplicidad, reembolsos, liquidaciones parciales y ajustes posteriores.
13. Documentar D-22 en ADR solo cuando el propietario lo autorice.

### 6.16 Estado de aprobación

**APROBADA CON CONDICIONES — ALTERNATIVA C.** El ledger independiente, la atribución al ejecutor, las referencias financieras opcionales, los snapshots, los ajustes compensatorios y la separación de liquidaciones están aprobados. D-04, D-05 y D-06 mantienen sus propios estados; D-16, D-18 y D-21 no se reabren. La política de servicios ejecutados sin venta sigue pendiente.

## 7. Decisiones P0

| ID | Tema | Estado | Condición principal |
|---|---|---|---|
| D-21 | Una venta por cita | APROBADA CON CONDICIONES | Alternativa A: `UNIQUE (tenant_id, appointment_id)`; condiciones en la sección 5. |
| D-22 | Fuente de la comisión | APROBADA CON CONDICIONES | Alternativa C; condiciones en la sección 6. |

D-01 está aprobada. D-02, D-14, D-16, D-18, D-21 y D-22 están aprobadas con condiciones. D-07 está aprobada previamente. D-22 no aprueba D-04, D-05 ni D-06.

## 8. Decisiones P1 y P2 aún pendientes

| ID | Tema | Prioridad | Estado | Condición principal |
|---|---|---|---|---|
| D-03 | Cancelación y no-show | P1 | PENDIENTE | Ventana, depósito, fee y snapshot de política. |
| D-04 | Base de comisión | P1 | PENDIENTE | Base neta y snapshot. |
| D-05 | Redondeo | P1 | PENDIENTE | Comisión half-up; puntos floor. |
| D-06 | Propinas | P2 | PENDIENTE | Fuera del MVP o separadas. |
| D-08 | Lealtad: devengo/vencimiento | P1 | PENDIENTE | Vigencia y FIFO sobre base híbrida ya aprobada. |
| D-09 | Promociones | P1 | PENDIENTE | Apilamiento y ledger de cupones. |
| D-10 | Límites de planes | P1 | APROBADA el 25/11/2026 | Duros/blandos y sin cobro automático. |
| D-11 | Prorrateo | P1 | APROBADA el 25/11/2026 | Sin prorrateo en MVP. |
| D-12 | Gracia y suspensión | P1 | APROBADA el 25/11/2026 | 7 días, solo lectura, sin borrado. |
| D-13 | Soporte e impersonación | P1 | PENDIENTE | Sin impersonación en MVP. |
| D-15 | Cuenta multi-tenant | P1 | PENDIENTE | Perfiles separados y selección explícita. |
| D-17 | Precios por sucursal | P1 | PENDIENTE | Override y snapshot. |
| D-19 | Notificaciones | P2 | PENDIENTE | Email transaccional primero. |
| D-20 | Retención y PII | P1 | PENDIENTE | Validación legal y anonimización. |

Nota de nomenclatura y aprobación posterior: las contradicciones comerciales `C-07` y `C-08` de `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-94` se citan fuera de su fuente como `C-07-S2` y `C-08-S2`. El `C-08` técnico de auditoría platform se cita como `C-08-S0`. `C-07-S2` fue **APROBADA** el 25/11/2026 como contrato conceptual; no autoriza implementación ni enforcement. D-10/D-11/D-12 fueron **APROBADAS** el 25/11/2026 por el propietario del producto como paquete con registro individual; textos íntegros en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. `C-08-S2` fue **APROBADA** el 26/11/2026 por el propietario del producto; texto aprobado y registro formal en `docs/producto/propuesta-resolucion-c08-s2.md`; correspondencia en `docs/producto/separacion-c08-identidad-y-propuestas-s2.md`. La aprobación no autoriza implementación ni cierra otras decisiones.

## 9. Condiciones externas

- **D-18:** validación fiscal/contable antes de activar impuestos.
- **D-19:** selección de proveedor y costo antes de SMS/WhatsApp.
- **D-20:** validación legal de plazos, anonimización y legal hold.

Estas condiciones no se eliminan por aprobar el resto del paquete.

## 10. Regla de cierre

Ninguna decisión pendiente de esta lista se considera aprobada por aparecer en una recomendación. Se requiere respuesta expresa del propietario y, si aplica, validación externa.

## 11. Cierre condicionado de Fase 0.6.4

**Fecha de registro:** 2026-11-18.

El propietario autorizó la Opción B: cierre condicionado de la arquitectura base y preparación de la Fase 0.7 con gates por módulo.

Este cierre, en su fecha histórica del 18/11/2026:

- no aprobó ninguna de las 14 decisiones entonces pendientes;
- no alteró sus prioridades ni estados;
- no convirtió recomendaciones en decisiones;
- no declaró el producto listo para producción;
- no autorizó el inicio de la Fase 0.7;
- no autorizó implementación, migraciones ni cambios de esquema.

Registro posterior: el 25/11/2026 el propietario aprobó expresamente D-10, D-11 y D-12 como paquete con registro individual. Esta aprobación no modifica el significado histórico de este cierre ni autoriza implementación.

## 12. Paquetes de decisión

| Paquete | Decisiones del paquete | Módulos afectados | Nota |
|---|---|---|---|
| Finanzas | D-04, D-05, D-06 | Comisiones, liquidaciones y propinas | D-04 y D-05 se resuelven juntos; D-06 es P2 y diferible si las propinas quedan fuera del MVP. |
| Operación | D-03 | Cancelaciones, no-show, depósitos y reembolsos | La cancelación básica sin efectos financieros puede separarse. |
| Lealtad y promociones | D-08, D-09 | Lealtad, puntos, canjes y promociones | D-08 conserva la base híbrida ya aprobada; D-09 sigue pendiente. |
| SaaS y suscripciones | D-10, D-11, D-12 | Planes, límites, cambios de plan, gracia y suspensión | Aprobadas el 25/11/2026 como paquete por dependencia circular documentada, con registro individual; sin implementación autorizada. |
| Identidad, privacidad y portal | D-15, D-19, D-20 | Portal, notificaciones, retención y PII | D-20 es obligatoria antes de producción con datos reales. |
| Catálogo | D-17 | Precios y duración por sucursal | Solo bloquea el alcance multi-sucursal. |
| Soporte | D-13 | Soporte e impersonación | El MVP puede continuar sin impersonación. |

D-06 no aparecía en el agrupamiento original de la instrucción de Fase 0.6.4. Se incorpora al paquete de Finanzas para preservar las 14 decisiones originales; su estado sigue siendo `PENDIENTE` y su prioridad P2. Tras la aprobación formal del 25/11/2026, D-10/D-11/D-12 ya no cuentan como pendientes.

## 13. Gates de entrada por módulo

Antes de iniciar un módulo se verificará:

1. Decisiones aprobadas necesarias.
2. Condiciones técnicas pendientes de decisiones previamente aprobadas.
3. Dependencias con otros módulos.
4. Riesgos de seguridad.
5. Integridad de datos.
6. Criterios de aceptación.
7. Pruebas obligatorias.
8. Decisiones pendientes que podrían afectar el diseño.
9. Alcance explícito del módulo.
10. Autorización de inicio.

Si el gate no se cumple:

- no se inicia el módulo afectado;
- se explica exactamente qué falta;
- no se detienen automáticamente módulos independientes que sí cumplan;
- no se crean soluciones provisionales que comprometan decisiones pendientes;
- no se marca ninguna condición como cumplida sin evidencia.

La metodología completa y el plan de transición están en `05-informe-de-cierre.md`.

## 14. Estado preservado

| Estado | Cantidad |
|---|---:|
| APROBADA | 4 |
| APROBADA CON CONDICIONES | 6 |
| APROBADA PREVIAMENTE | 1 |
| PENDIENTE | 11 |
| **Total** | **22** |
| ADR | 0 |

Estado actual tras el registro formal del 25/11/2026: D-10, D-11 y D-12 están **APROBADAS** por respuesta expresa del propietario, no por inferencia. Las 11 decisiones pendientes son D-03, D-04, D-05, D-06, D-08, D-09, D-13, D-15, D-17, D-19 y D-20. Tras el registro formal del 26/11/2026, `C-08-S2` está **APROBADA**; D-20 y la asociación plan↔organización siguen pendientes. La aprobación de `C-08-S2` no cerró ninguna de las 11 decisiones pendientes listadas. Texto aprobado y registro formal en `docs/producto/propuesta-resolucion-c08-s2.md`.
