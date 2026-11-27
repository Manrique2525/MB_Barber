# Resolución comercial C-08-S2 — Montos, moneda, cobros, prorrateo y créditos

## Estado del documento

**Estado:** **APROBADA** el 26 de noviembre de 2026 por el propietario del producto. Texto aprobado íntegro en las secciones 14 y 16.1; registro formal en la sección 17. La aprobación es comercial y documental: no modifica decisiones históricas, no altera D-18 y no autoriza implementación, bases de datos, migraciones, cobros automáticos, cálculos fiscales, enforcement, asignación plan-organización ni ejecución de pruebas.

Trabajo exclusivamente documental. No implementa precios, cobros, migraciones, modelos, servicios, controladores, rutas, frontend, permisos, identidades ni configuración. No conecta a bases de datos, no ejecuta SQL, Artisan ni PHPUnit, no selecciona pasarela de pagos y no crea commits, push ni despliegues.

Los importes usados en ejemplos son **ilustrativos**, no precios aprobados. La implementación futura debe usar unidades menores enteras conforme a D-18.

---

## 1. Fuente original y significado exacto de C-08-S2

Fuente original: `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:86-94`.

> «Los cambios de plan no guardan monto, moneda ni regla de prorrateo».

**Evidencia original:** `08` línea 45 tiene `subscription_plan_changes` con `apply_mode`, `effective_at` y `status`, pero no monto, moneda ni prorrateo; `07` línea 464 deja el prorrateo pendiente.

**Impacto original:** «si se aprueba prorrateo, no hay soporte para auditar el cobro; si no se aprueba, el campo no es necesario».

**Resolución propuesta original:** «mantener D-11 como “sin prorrateo en MVP”; si se aprueba después, agregar monto/moneda/regla en una migración aditiva».

**Severidad original:** Media.

Correspondencias posteriores:

| Fuente | Referencia | Uso |
|---|---|---|
| `docs/producto/separacion-c08-identidad-y-propuestas-s2.md:15`, `:102-123` | `C-08` comercial se cita como `C-08-S2`. | Evita confundirlo con `C-08-S0` de auditoría técnica S0. |
| `docs/fase-0.6.1/01-matriz-decisiones.md:33`, `:46` | D-11 depende de D-10, D-12 y D-18; `C-08-S2` aprobada el 26/11/2026. | Conserva dependencias y estado vigente. |
| `docs/fase-0.6.1/04-propuesta-de-resolucion.md:214-227` | P-11 propuso sin prorrateo, cambios al siguiente periodo, excepción manual, sin crédito automático. | Base histórica de la propuesta actual. |
| `docs/producto/s2-planes-versiones-parcial.md:20-51` | S2 parcial excluye precios, moneda, facturación, pagos y renovación. | La propuesta es regla comercial futura, no implementación. |

Significado exacto de la decisión pendiente: definir monto, moneda, prorrateo, créditos, saldos, mecanismo de confirmación de pagos, ajustes y auditoría comercial para cambios de plan, sin reabrir D-10, D-11, D-12, D-18 ni `C-07-S2`.

---

## 2. Dependencias y límites ya aprobados

| Decisión | Estado | Contenido que limita esta propuesta |
|---|---|---|
| `C-07-S2` | APROBADA | `limit_unit` y `enforcement` forman parte de la versión inmutable del plan. No autoriza enforcement operativo. |
| D-10 | APROBADA | Límites `hard`/`soft`; sin cobros automáticos por excedentes. Ningún excedente genera cargo. |
| D-11 | APROBADA | Cambios programados al siguiente periodo; sin prorrateo ni crédito automático; upgrade inmediato solo como excepción manual auditada; no autoriza cobro automático. |
| D-12 | APROBADA | Renovación manual o confirmada por defecto; sin cobros automáticos; 7 días de gracia y modo solo lectura. |
| D-18 | APROBADA CON CONDICIONES | Arquitectura monetaria aprobada; fiscalidad activa no aprobada. No autoriza prorrateo, crédito comercial ni cobro recurrente. |
| Arquitectura S2/S3 | Documentada, no implementada | Catálogo, versión, asignación, vigencia y pago son conceptos separados; no hay tablas, migraciones ni proveedor de pagos. |

### D-18: qué permite y qué restringe

Permite:

- Una moneda por tenant, con MXN como moneda inicial recomendada, sin hardcodearla en el modelo (`02-decisiones-aprobadas.md:723-724`, `03-decisiones-pendientes-y-condiciones.md:258`).
- Código ISO 4217; importes en unidades menores enteras; tasas en puntos base o escala equivalente versionada (`:725-727`, `:259-261`).
- Prohibición de `FLOAT`/`DOUBLE` para dinero, descuentos, tasas y comisiones (`:728`, `:262`).
- Moneda congelada por operación financiera y sin conversión FX ni multi-moneda en MVP (`:729-730`, `:763`, `:264-265`).
- Precio de catálogo con impuestos incluidos por defecto, configurable por servicio; impuestos desactivados hasta validación profesional (`:731-732`, `:269-273`).
- Snapshots históricos; pagos, anticipos, pagos parciales y reembolsos como operaciones separadas, auditables e idempotentes (`:733-735`, `:299-324`).
- Separación conceptual entre total de venta, total cobrado histórico, total reembolsado, cobro neto y saldo pendiente (`:806-824`).

Restringe:

- `tax_rate_bps = 0` no representa por sí solo ausencia de configuración fiscal; tasa cero no equivale a exención (`:742-753`, `:272-274`).
- CFDI, cancelaciones, sustituciones, retenciones, datos fiscales y activación fiscal quedan fuera del MVP o requieren validación profesional (`:869-874`, `:343-348`).
- No se crean tablas ni migraciones en esta fase (`:884`).
- No aprueba base ni redondeo de comisiones, propinas, prorrateo, créditos comerciales ni cobro automático (`:851-867`, `:337-341`).

Conclusión: D-18 fija la **forma monetaria**, no la **política comercial de cobro**. Esta propuesta no puede usar D-18 como autorización general de cobros.

### Precisión B — Tratamiento fiscal

- Las versiones de planes podrán conservar **metadatos descriptivos** relacionados con información fiscal, como estado fiscal declarado, desactivado/no configurado, referencia de validación pendiente y versión del criterio documentado. Estos metadatos son descriptivos y no constituyen reglas ejecutables.
- Mientras la fiscalidad activa esté pospuesta, el sistema no calculará, trasladará, retendrá ni generará obligaciones fiscales.
- No se implementarán cálculos fiscales ni se asumirán reglas tributarias no aprobadas. `tax_rate_bps = 0` no equivale a exención ni a configuración fiscal ausente.
- El precio de planes se registra como importe comercial; cualquier activación fiscal, CFDI, cancelación, sustitución o retención requiere decisión independiente y validación profesional previa.

---

## 3. Principios de la propuesta

1. El catálogo de precios y la asignación de un plan a una organización son conceptos distintos.
2. Una versión publicada de plan es inmutable: precio, moneda, periodicidad y estado fiscal publicados se conservan.
3. Un cambio de precio crea una nueva versión; nunca edita una versión publicada.
4. El precio contratado por una organización se congela en su asignación y en cada periodo.
5. Ningún cambio de catálogo afecta retroactivamente una asignación vigente.
6. No hay cobro automático, prorrateo automático ni crédito automático en el MVP.
7. Los cambios ordinarios de plan son efectivos al siguiente periodo, conforme a D-11.
8. El pago es un registro manual separado del precio, la asignación y la vigencia.
9. Todo ajuste comercial conserva actor, motivo, fecha, valor anterior, valor nuevo y auditoría cuando corresponda.
10. La propuesta es aplicable solo después de aprobación expresa y autorización de implementación separada.

---

## 4. A. Precio y moneda

### Alternativas evaluadas

| Alternativa | Descripción | Ventaja | Desventaja / riesgo |
|---|---|---|---|
| A1. Precio único mensual | Solo precio mensual por versión. | Muy simple. | Obliga a derivar el anual por fórmula; crea ambigüedad comercial. |
| A2. Precio mensual y anual explícitos | Cada versión publica precio mensual y precio anual; el anual no se deriva automáticamente. | Claridad, comparación directa y snapshot inequívoco. | Requiere publicar dos importes por versión. |
| A3. Precio por negociación | Cada asignación negocia su precio. | Flexibilidad comercial. | Alto riesgo de inconsistencia, discriminación y auditoría débil. |
| A4. Catálogo multi-moneda | Mismo plan con precios en varias monedas. | Expansión internacional. | Contradice D-18 en MVP: sin FX ni multi-moneda. |

### Recomendación A

Se recomienda **A2 con restricción de moneda única**:

- Cada versión publicada de un plan puede publicar **precio mensual y precio anual explícitos**.
- El precio anual es un importe publicado, no `precio mensual × 12`. Si existe un beneficio anual, se expresa en el precio anual publicado.
- Se permite **precio gratuito** con importe `0`. El plan gratuito no genera pago, saldo ni cobro; sí conserva versión, moneda y auditoría.
- La moneda observable pertenece al tenant conforme a D-18. Para MVP, el catálogo solo publica precios en **MXN**, moneda inicial recomendada por D-18; un tenant con otra moneda no puede contratar hasta una decisión futura de catálogo/migración.
- La versión de plan conserva la moneda de la publicación como dato congelado, sin habilitar conversión ni multi-moneda.
- Toda publicación nueva de precio crea una nueva versión de plan.
- La versión histórica conserva precio, moneda, periodicidad, estado fiscal y snapshot originales.
- Un cambio de precio puede tener alcance de **nuevas asignaciones** o **renovaciones**, siempre registrado y autorizado. No puede aplicarse de forma retroactiva a periodos ya iniciados.
- El alcance por defecto es **solo nuevas asignaciones**. Aplicar un precio distinto a renovaciones requiere registro explícito en la publicación y confirmación del propietario antes de la renovación.
- El precio de catálogo se expresa como importe comercial con metadatos fiscales descriptivos congelados; con impuestos desactivados en MVP, el estado fiscal se registra como desactivado/no configurado, no únicamente como tasa cero.

### Precisión A — Moneda del MVP

- **MXN es la única moneda permitida** para organizaciones y contratos del MVP.
- No se permite asignar un plan denominado en MXN a una organización configurada con otra moneda.
- No habrá conversión de moneda, tipo de cambio ni operaciones multidivisa.
- Cualquier ampliación futura a otra moneda requiere una decisión independiente; `C-08-S2` no la habilita por inferencia.

---

## 5. B. Periodicidad y vigencia comercial

### Alternativas evaluadas

| Periodicidad | Valoración |
|---|---|
| Mensual | Necesaria. Periodo claro, renovación predecible y baja complejidad. |
| Anual | Necesaria si se publica precio anual explícito. Requiere fecha de inicio y fin inequívocas. |
| Personalizada | No recomendada en MVP. Cada periodo personalizado introduce reglas de gracia, renovación, reportes y saldos diferentes. |

### Recomendación B

- MVP: **mensual y anual** únicamente.
- Cada asignación registra fecha efectiva de inicio, periodicidad contratada, precio contratado y fecha de fin del periodo.
- La renovación sigue D-12: manual o confirmada por defecto, **sin cobro automático**.
- Un cambio de periodicidad mensual↔anual se trata como cambio de plan conforme a D-11: efectivo al siguiente periodo, sin prorrateo ni crédito automático.
- La transición entre mensual y anual conserva el precio contratado del periodo en curso; el nuevo precio publicado aplica solo al nuevo periodo.
- No se aceptan periodos personalizados sin decisión posterior.

---

## 6. C. Prorrateo

Todos los ejemplos son ilustrativos y usan unidades monetarias para facilitar la lectura; no son precios aprobados. La implementación futura debe aplicar enteros, unidades menores y redondeo determinista conforme a D-18.

### C.1 Sin prorrateo

- **Fórmula conceptual:** cargo por cambio en el periodo actual = `0`; cargo del siguiente periodo = precio contratado de la nueva versión.
- **Ejemplo:** plan A `100.00`/mes. Upgrade a plan B `150.00` el día 15 de 30. No se cobra ni se abona nada hoy; desde el siguiente periodo aplica `150.00`.
- **Ventajas:** coincide con D-11; simple; sin movimientos de dinero no auditados; evita saldos fraccionarios.
- **Desventajas:** menos flexibilidad para upgrades inmediatos; el cliente espera al siguiente periodo.
- **Consecuencia comercial:** el cambio es predecible y comunicable; no genera crédito.
- **Riesgos de inconsistencia:** bajos, siempre que la fecha efectiva quede registrada.
- **Historial y auditoría:** solicitud, motivo, actor, fecha, versión anterior, versión nueva, fecha efectiva y vista previa; sin evento monetario.

### C.2 Prorrateo completo

- **Fórmula conceptual:** `cargo = round_half_up(precio_nuevo_minor × días_restantes / duración_del_periodo)`.
- **Ejemplo:** precio nuevo `150.00`, 15 de 30 días restantes → cargo ilustrativo `75.00`.
- **Ventajas:** el usuario paga solo el tiempo futuro del nuevo plan.
- **Desventajas:** requiere convención de días, redondeo, moneda, manejo de impuestos y auditoría de cobro.
- **Consecuencia comercial:** permite cobro inmediato; contradice D-11 si se aplica automáticamente.
- **Riesgos de inconsistencia:** altos si se recalculan importes ya pagados o se mezclan convenciones de periodo.
- **Historial y auditoría:** exige snapshot del precio, días usados, días restantes, fórmula, redondeo y resultado.
- **Autorización adicional:** requeriría modificar o excepcionar expresamente D-11; no puede aprobarse por inferencia en C-08-S2.

### C.3 Crédito proporcional

- **Fórmula conceptual:** `crédito = round_half_up(precio_anterior_minor × días_no_usados / duración_del_periodo)`; el crédito puede aplicarse al nuevo importe o conservarse como saldo.
- **Ejemplo:** precio anterior `100.00`, 15 de 30 días no usados → crédito ilustrativo `50.00`; si el nuevo precio es `150.00`, importe resultante `100.00`.
- **Ventajas:** mejora la experiencia en downgrades o cambios inmediatos.
- **Desventajas:** requiere ledger de créditos, origen, vigencia, conciliación y prevención de doble uso.
- **Consecuencia comercial:** genera saldos que pueden afectar renovaciones futuras.
- **Riesgos de inconsistencia:** altos; el crédito puede quedar huérfano, vencer o aplicarse dos veces.
- **Historial y auditoría:** exige snapshot del crédito, saldo anterior, saldo posterior y operación de aplicación.
- **Autorización adicional:** D-11 prohíbe crédito automático; requeriría decisión expresa posterior.

### C.4 Ajuste manual autorizado

- **Fórmula conceptual:** no existe fórmula automática; Super Admin registra un importe concreto con motivo y aprobación.
- **Ejemplo:** saldo pendiente `100.00`; Super Admin concede descuento manual `20.00` → saldo `80.00`, con evento separado.
- **Ventajas:** atiende casos excepcionales sin crear regla recurrente.
- **Desventajas:** depende de control humano y evidencia.
- **Consecuencia comercial:** no cambia la política de precios ni crea precedente automático.
- **Riesgos de inconsistencia:** medios si falta motivo, aprobación o vista previa.
- **Historial y auditoría:** actor, motivo, fecha, importe, valor anterior, valor nuevo, evidencia y aprobación.

### Recomendación C

Se recomienda **sin prorrateo en MVP**, con una única excepción: **ajuste manual autorizado**, no automático y no recurrente. El upgrade inmediato permitido por D-11 puede cambiar el acceso en fecha inmediata, pero **no autoriza cargo inmediato ni crédito**; cualquier efecto económico distinto requiere aprobación y registro manual.

---

## 7. D. Créditos y saldos

| Concepto | Definición | MVP | Regla de aplicación |
|---|---|---|---|
| Crédito promocional | Beneficio comercial concedido por campaña. | Posponer. | Requiere política de campaña, vigencia y elegibilidad. |
| Saldo a favor | Importe pagado o acreditado que supera el saldo pendiente. | Incluir solo como registro explícito. | No se aplica automáticamente; requiere decisión del propietario y auditoría. |
| Ajuste administrativo | Corrección manual de saldo, descuento o importe esperado. | Incluir. | Actor, motivo, fecha, antes/después y evidencia. |
| Reembolso | Devolución de importe efectivamente cobrado. | Incluir como operación separada. | No excede lo cobrado; no modifica el pago original; idempotente y auditable conforme a D-18. |
| Descuento | Reducción del importe esperado de un periodo o asignación. | Incluir solo manual y no recurrente. | Aprobación, motivo, importe o bps, periodo, actor y auditoría. |
| Crédito por interrupción | Compensación por indisponibilidad del servicio. | Posponer. | Requiere política de SLA aprobada. |

Regla general: ningún crédito, descuento, saldo o reembolso se aplica automáticamente sin una regla aprobada. Todo saldo a favor conserva moneda tenant, origen, fecha, importe en unidades menores y estado; nunca se convierte ni se mezcla con otro tenant.

---

## 8. E. Cobros y confirmación de pagos

| Opción | Compatibilidad | Recomendación |
|---|---|---|
| Registro manual de pago por Super Admin | Compatible con el estado actual; no requiere proveedor. | **Recomendado para MVP.** |
| Confirmación manual por Super Admin | Equivale al registro manual si incluye evidencia, importe, moneda, fecha, referencia, actor e idempotencia. | **Recomendado.** |
| Confirmación por el propietario con evidencia | Posible conceptualmente; requiere canal de evidencia y portal o flujo de carga. | Futuro; requiere decisión posterior. |
| Integración con pasarela | Posible en el futuro; hoy no hay proveedor, configuración ni autorización. | Fuera de MVP; no elegir proveedor. |

Reglas propuestas:

1. La existencia de un precio no crea un cargo.
2. La asignación de un plan genera un importe esperado y un saldo pendiente informativo.
3. El pago se registra manualmente como operación separada, nunca editando precio, versión, asignación ni periodo.
4. Toda confirmación manual conserva referencia de evidencia, importe, moneda, fecha, actor e identificador de idempotencia.
5. No se programa cobro recurrente ni cargo automático.
6. La pasarela futura requiere decisión separada, selección de proveedor, configuración autorizada y pruebas; C-08-S2 no la inicia.

---

## 9. F. Ajustes administrativos

| Operación | Condiciones propuestas |
|---|---|
| Modificar precio del catálogo | Crear nueva versión de plan; actor, motivo, fecha, versión anterior, versión nueva, alcance y auditoría. Nunca editar versión publicada. |
| Conceder descuento | Manual, no recurrente, con importe o bps, motivo, periodo afectado, aprobación y vista previa del saldo resultante. |
| Registrar ajuste manual | Registro separado con actor, motivo, fecha, valor anterior, valor nuevo, evidencia y moneda tenant. |
| Corregir un pago | Crear corrección o ajuste compensatorio; no borrar ni sobrescribir el pago original. |
| Registrar saldo a favor | Origen explícito, importe, moneda, fecha, propietario beneficiario y estado; sin aplicación automática. |
| Aplicar excepción comercial | Consentimiento verificable del propietario, motivo, actor, fecha, versión anterior, versión nueva, vista previa, impacto económico y auditoría. |

Toda operación administrativa queda vinculada al tenant, a la asignación correspondiente y al periodo comercial, sin exponer secretos ni datos fiscales no aprobados.

---

## 10. Escenarios obligatorios

Los doce escenarios usan importes ilustrativos, no precios aprobados.

| # | Estado inicial | Evento | Comportamiento recomendado | Efecto económico | Registro histórico requerido | Riesgos | Decisiones adicionales |
|---:|---|---|---|---|---|---|---|
| 1 | Plan sin versión publicada. | Crear plan nuevo con precio mensual `100.00` y anual `1,080.00`. | Publicar versión inmutable con ambos precios explícitos, moneda MXN y estado fiscal desactivado/no configurado. | Ninguno hasta asignación. | Versión publicada, precios, moneda, periodicidad, actor, fecha y alcance. | Publicar precio anual derivado por fórmula no autorizada. | Definir si ambos precios son obligatorios para toda versión. |
| 2 | Versión vigente con organizaciones activas. | Cambiar precio del catálogo a `120.00`. | Crear nueva versión; alcance por defecto solo nuevas asignaciones; activas conservan `100.00`. | Ninguno para asignaciones vigentes. | Versión anterior, nueva, motivo, actor, fecha y alcance elegido. | Cambio retroactivo no consentido. | Definir comunicación y reglas de renovación con precio distinto. |
| 3 | Organización activa renovará con precio contratado `100.00`; catálogo publica `120.00`. | Renovación confirmada. | Renovar con `100.00` salvo decisión explícita y consentimiento para usar `120.00`; sin cobro automático. | Importe esperado según precio contratado o precio nuevo consentido. | Renovación, precio usado, versión usada, confirmación y actor. | Aumento silencioso; doble interpretación de “confirmada por defecto”. | Definir prueba de confirmación y aviso previo. |
| 4 | Organización mensual `100.00`, periodo activo. | Solicitar cambio a anual `1,080.00`. | Efectivo al siguiente periodo; sin prorrateo ni crédito. | Ninguno en periodo actual; anual aplica desde nuevo periodo. | Solicitud, fecha efectiva, versión anterior/nueva, vista previa. | Confundir cambio de periodicidad con cargo inmediato. | Definir si anual inicia al renovar mensual o en fecha contractual distinta. |
| 5 | Organización mensual `100.00`, día 15 de 30. | Upgrade inmediato a `150.00`. | Permitir acceso inmediato solo como excepción manual de D-11, con consentimiento, motivo, actor, fecha, versiones y auditoría; sin cargo automático. | Cargo inmediato = `0`; siguiente periodo = `150.00`, salvo ajuste manual aprobado. | Excepción, consentimiento, vista previa y evento sin movimiento de dinero. | Crear prorrateo encubierto o cobrar sin autorización. | Definir forma de consentimiento y quién puede autorizar la excepción. |
| 6 | Organización `150.00`, uso por encima de límites del plan inferior. | Downgrade a `100.00`. | Efectivo al siguiente periodo; sin crédito; D-10 congela crecimiento `hard` excedido. | Ningún crédito; siguiente periodo `100.00`. | Cambio, fecha efectiva, límites de ambas versiones, consecuencia D-10. | Crédito automático o pérdida de recursos existentes. | Definir comunicación de exceso y vista previa de límites. |
| 7 | Saldo pendiente `100.00`. | Super Admin concede descuento manual `20.00`. | Registrar descuento manual con motivo y aprobación; saldo resultante `80.00`. | Reducción no recurrente de `20.00`. | Valor anterior, nuevo, motivo, actor, fecha, aprobación. | Descuento repetido o aplicado a periodos futuros. | Definir límites de autoridad para descuentos. |
| 8 | Pago manual registrado por `100.00`. | Super Admin corrige importe a `90.00`. | Crear ajuste compensatorio; no editar pago original. | Cobro neto se ajusta `-10.00` con evidencia. | Pago original, ajuste, motivo, actor, fecha, antes/después. | Alterar historial financiero. | Definir evidencia aceptada para correcciones. |
| 9 | Asignación con saldo pendiente `100.00`. | Super Admin confirma pago manual. | Registrar pago separado con evidencia, referencia, moneda, fecha, actor e idempotencia. | Saldo pendiente = `0`; cobro neto = `100.00`. | Pago, referencia, evidencia, actor y estado del saldo. | Pago duplicado o confirmación sin evidencia. | Definir canon de evidencia y prohibir pagos en efectivo no documentados. |
| 10 | Saldo pendiente `100.00`. | Se confirma pago manual de `130.00`. | No aplicar automáticamente; registrar saldo a favor `30.00` solo con decisión explícita o devolverlo como reembolso. | `30.00` queda como saldo a favor o reembolso; nunca como pago duplicado. | Excedente, origen, moneda, decisión del propietario y auditoría. | Saldo huérfano, aplicación automática o moneda mezclada. | Definir política de saldos a favor y reembolsos de excedentes. |
| 11 | Pago confirmado `100.00`. | Se registra reembolso `40.00`. | Operación separada, idempotente, con motivo y aprobación; no modifica pago original. | Cobro neto = `60.00`; reembolsado = `40.00`. | Reembolso, pago relacionado, motivo, actor, fecha, límite verificado. | Reembolso mayor a lo cobrado o doble reembolso. | Definir motivos válidos y evidencia de reembolso. |
| 12 | Organización al fin del periodo sin renovación. | Vence sin renovar. | Aplicar D-12: gracia de 7 días, avisos, luego solo lectura; sin cargo, sin crédito y sin borrado. | Efecto económico = `0` por vencimiento. | Estado comercial, fechas de gracia y solo lectura, avisos. | Cobrar por vencimiento o confundir gracia con pago pendiente. | Definir canales de aviso y reanudación comercial. |

---

## 11. Compatibilidad arquitectónica

La propuesta respeta multi-tenancy compartido, aislamiento por tenant, versiones inmutables de planes, D-10/D-11/D-12, D-18 y la separación catálogo/versión/asignación/vigencia/pago. No propone tablas ni migraciones definitivas; los nombres son solo conceptuales.

| Concepto | Definición propuesta | No debe confundirse con |
|---|---|---|
| Precio publicado del plan | Importe mensual/anual de una versión publicada, con moneda y tratamiento fiscal congelados. | Precio que paga una organización. |
| Precio contratado por una organización | Precio de la versión asignada al inicio del periodo. | Precio actual del catálogo. |
| Precio histórico de una asignación | Snapshot inmutable por periodo, renovación o cambio. | Recálculo con precios futuros. |
| Pago recibido | Operación manual separada, con evidencia e idempotencia. | Precio esperado o saldo. |
| Saldo pendiente | Importe esperado menos cobro neto, calculado y auditable. | `pagado` ambiguo. |
| Crédito o saldo a favor | Importe acreditado explícitamente, no aplicado automáticamente. | Pago negativo. |
| Ajuste administrativo | Corrección separada con antes/después, motivo y actor. | Edición del pago o del precio histórico. |

Reglas de integridad conceptuales:

- Importes en unidades menores enteras y moneda única por tenant.
- Sin conversión FX y sin mezcla de monedas.
- Estado fiscal registrado por separado; impuestos desactivados en MVP.
- Pagos y reembolsos no modifican precio, versión ni periodo.
- Toda operación comercial relevante es auditable y consultable por tenant.

---

## 12. Comparativa general y recomendación final para el MVP

| Dimensión | Elección recomendada | Justificación |
|---|---|---|
| Precio | Mensual y anual explícitos por versión; gratuito permitido. | Claridad y snapshot inmutable. |
| Moneda | MXN inicial; una moneda por tenant; sin multi-moneda. | Compatible con D-18. |
| Cambio de precio | Nueva versión; nunca edición retroactiva. | Protege asignaciones vigentes. |
| Periodicidad | Mensual y anual; sin periodos personalizados. | Evita complejidad innecesaria. |
| Renovación | Manual o confirmada; sin cobro automático. | Compatible con D-12. |
| Prorrateo | Ninguno; excepción solo ajuste manual autorizado. | Compatible con D-11. |
| Créditos | Solo saldo a favor explícito, descuento manual, reembolso manual y ajuste; sin aplicación automática. | Consistencia contable. |
| Pagos | Confirmación manual por Super Admin con evidencia. | Estado real del proyecto. |
| Pasarela | Fuera de MVP; decisión futura. | No seleccionar proveedor ni iniciar integración. |
| Auditoría | Actor, motivo, fecha, antes/después, evidencia y versión. | Trazabilidad comercial. |

Recomendación final: aprobar una política comercial simple de precios por versión, sin prorrateo, sin cobros automáticos y con pagos confirmados manualmente; posponer créditos promocionales, créditos por interrupción, periodos personalizados, multi-moneda, fiscalidad activa y pasarela de pagos.

---

## 13. Riesgos y mitigaciones

| Riesgo | Mitigación propuesta |
|---|---|
| Precio anual derivado incorrectamente. | Publicar precio anual explícito por versión. |
| Cambio retroactivo no consentido. | Precio congelado por asignación; cambios solo por nueva versión y alcance registrado. |
| Cobro automático accidental. | Precio genera importe esperado, nunca cargo; pago requiere confirmación manual. |
| Prorrateo encubierto en upgrade inmediato. | Acceso inmediato permitido por D-11; efecto económico manual y auditado. |
| Saldos ambiguos. | Separar saldo pendiente, cobro neto, reembolsado, saldo a favor y ajuste. |
| Error de moneda. | MXN única en MVP; sin conversión, tipo de cambio ni operaciones multidivisa; sin asignación a organizaciones con otra moneda. |
| Doble aplicación de crédito. | Sin aplicación automática; origen y estado por saldo; consentimiento y auditoría. |
| Activación fiscal prematura. | Metadatos fiscales solo descriptivos; sin cálculo, traslado, retención ni obligaciones fiscales; validación profesional y decisión independiente futuras. |
| Integración de pagos prematura. | Pasarela fuera de MVP y decisión separada. |
| Ajustes sin evidencia. | Motivo, actor, fecha, antes/después, aprobación y referencia obligatorios. |

---

## 14. Texto exacto propuesto para aprobación del propietario

> **C-08-S2 — Montos, moneda, cobros, prorrateo y créditos.** Se aprueba que cada versión publicada de un plan pueda publicar precio mensual y precio anual explícitos, con precio gratuito permitido cuando el importe sea cero. El precio anual no se deriva automáticamente del precio mensual. MXN es la única moneda permitida para organizaciones y contratos del MVP, conforme a la moneda inicial recomendada en D-18. No se permite asignar un plan denominado en MXN a una organización configurada con otra moneda; no habrá conversión de moneda, tipo de cambio ni operaciones multidivisa. Cualquier ampliación futura requiere una decisión independiente. Cada versión publicada conserva de forma inmutable precio, moneda, periodicidad y metadatos descriptivos relacionados con información fiscal; mientras la fiscalidad activa esté pospuesta, el sistema no calculará, trasladará, retendrá ni generará obligaciones fiscales, y no se implementarán cálculos fiscales ni reglas tributarias no aprobadas. Un cambio de precio crea una nueva versión y nunca modifica una versión publicada. Los cambios de precio aplican por defecto solo a nuevas asignaciones; cualquier aplicación a renovaciones requiere registro explícito y confirmación del propietario antes de la renovación, sin afectar retroactivamente periodos iniciados. Se aprueba únicamente periodicidad mensual y anual en el MVP; los periodos personalizados quedan pospuestos. Los cambios entre mensual y anual siguen D-11: efectivos al siguiente periodo, sin prorrateo ni crédito automático. Se aprueba sin prorrateo en el MVP. El upgrade inmediato permitido por D-11 puede alterar acceso solo como excepción manual, con consentimiento verificable, motivo, actor, fecha, versión anterior, versión nueva, vista previa y auditoría, sin cargo inmediato, sin crédito automático y sin prorrateo encubierto. Se aprueban como operaciones separadas el descuento manual no recurrente, el ajuste administrativo, el saldo a favor explícito y el reembolso manual, todos con actor, motivo, fecha, valor anterior, valor nuevo, evidencia cuando corresponda y auditoría; ninguno se aplica automáticamente sin regla aprobada. Quedan pospuestos el crédito promocional, el crédito por interrupción, los periodos personalizados, la multi-moneda, la facturación fiscal activa y la integración con pasarela de pagos. La existencia de un precio o de una asignación no autoriza cobro automático; el pago se confirma manualmente por Super Admin con evidencia, importe, moneda, fecha, referencia, actor e idempotencia. Esta aprobación no modifica D-10, D-11, D-12, D-18, `C-07-S2`, `C-07-S0` ni `C-08-S0`; no autoriza implementación, migraciones ni selección de proveedor de pagos, y requiere autorización separada para ejecutar estas reglas.

---

## 15. Verificación documental

- Consultadas las fuentes obligatorias y las referencias exactas de C-08-S2, D-10, D-11, D-12, D-18 y `C-07-S2`.
- No se modificaron fuentes históricas ni decisiones aprobadas.
- Registrada aprobación expresa del propietario del producto el 26/11/2026; texto aprobado conservado íntegramente en las secciones 14 y 16.1.
- No se diseñaron tablas, migraciones ni modelos definitivos.
- No se conectó a bases de datos ni se ejecutaron SQL, Artisan o PHPUnit.
- No se hicieron commits, push ni despliegues.

---

## 16. Texto aprobado y control de registro

**Estado:** APROBADA el 26/11/2026 por el propietario del producto. El bloque literal siguiente es el texto aprobado y no ha sido resumido ni alterado.

### 16.1 Texto aprobado literalmente

El texto literal aprobado es el siguiente y coincide con la sección 14:

> **C-08-S2 — Montos, moneda, cobros, prorrateo y créditos.** Se aprueba que cada versión publicada de un plan pueda publicar precio mensual y precio anual explícitos, con precio gratuito permitido cuando el importe sea cero. El precio anual no se deriva automáticamente del precio mensual. MXN es la única moneda permitida para organizaciones y contratos del MVP, conforme a la moneda inicial recomendada en D-18. No se permite asignar un plan denominado en MXN a una organización configurada con otra moneda; no habrá conversión de moneda, tipo de cambio ni operaciones multidivisa. Cualquier ampliación futura requiere una decisión independiente. Cada versión publicada conserva de forma inmutable precio, moneda, periodicidad y metadatos descriptivos relacionados con información fiscal; mientras la fiscalidad activa esté pospuesta, el sistema no calculará, trasladará, retendrá ni generará obligaciones fiscales, y no se implementarán cálculos fiscales ni reglas tributarias no aprobadas. Un cambio de precio crea una nueva versión y nunca modifica una versión publicada. Los cambios de precio aplican por defecto solo a nuevas asignaciones; cualquier aplicación a renovaciones requiere registro explícito y confirmación del propietario antes de la renovación, sin afectar retroactivamente periodos iniciados. Se aprueba únicamente periodicidad mensual y anual en el MVP; los periodos personalizados quedan pospuestos. Los cambios entre mensual y anual siguen D-11: efectivos al siguiente periodo, sin prorrateo ni crédito automático. Se aprueba sin prorrateo en el MVP. El upgrade inmediato permitido por D-11 puede alterar acceso solo como excepción manual, con consentimiento verificable, motivo, actor, fecha, versión anterior, versión nueva, vista previa y auditoría, sin cargo inmediato, sin crédito automático y sin prorrateo encubierto. Se aprueban como operaciones separadas el descuento manual no recurrente, el ajuste administrativo, el saldo a favor explícito y el reembolso manual, todos con actor, motivo, fecha, valor anterior, valor nuevo, evidencia cuando corresponda y auditoría; ninguno se aplica automáticamente sin regla aprobada. Quedan pospuestos el crédito promocional, el crédito por interrupción, los periodos personalizados, la multi-moneda, la facturación fiscal activa y la integración con pasarela de pagos. La existencia de un precio o de una asignación no autoriza cobro automático; el pago se confirma manualmente por Super Admin con evidencia, importe, moneda, fecha, referencia, actor e idempotencia. Esta aprobación no modifica D-10, D-11, D-12, D-18, `C-07-S2`, `C-07-S0` ni `C-08-S0`; no autoriza implementación, migraciones ni selección de proveedor de pagos, y requiere autorización separada para ejecutar estas reglas.

### 16.2 Alcance exacto

- Regla comercial aprobada para precios de planes, moneda, periodicidad, cambios de precio, pagos manuales, descuentos, ajustes, saldos y reembolsos.
- MXN como única moneda permitida para organizaciones y contratos del MVP, sin conversión, tipo de cambio ni operaciones multidivisa.
- Metadatos fiscales descriptivos en versiones de plan, sin cálculo, traslado, retención ni obligaciones fiscales mientras la fiscalidad activa esté pospuesta.
- Cambios de precio solo mediante nueva versión inmutable; sin retroactividad sobre periodos iniciados.
- Vigencia de mensual/anual, cambios al siguiente periodo conforme a D-11 y renovación sin cobro automático conforme a D-12.

### 16.3 Exclusiones

- No aprueba implementación de S2, tablas, migraciones, modelos, servicios, controladores, rutas, permisos ni configuración.
- No autoriza cobro automático, pasarela, selección de proveedor, prorrateo, crédito automático ni crédito promocional.
- No habilita multi-moneda, conversión FX, fiscalidad activa, CFDI, retenciones ni reglas tributarias no aprobadas.
- No modifica D-10, D-11, D-12, D-18, `C-07-S2`, `C-07-S0` ni `C-08-S0`; no resuelve `C-08-S0`, D-20 ni la asociación plan↔organización por inferencia.

### 16.4 Dependencias

- Aprobación expresa del propietario del producto registrada el 26/11/2026; no se activó por paso del tiempo ni por inferencia.
- Autorización separada para especificación técnica e implementación posterior.
- Respeto a D-10, D-11, D-12, D-18 y `C-07-S2` como decisiones ya aprobadas.
- Decisión independiente para ampliación de moneda, fiscalidad activa y proveedor de pagos.

### 16.5 Riesgos o contradicciones detectados

- Precio anual derivado por fórmula: mitigado con precio anual explícito por versión.
- Cambio retroactivo: mitigado con snapshot, nueva versión y alcance registrado.
- Cobro automático accidental: mitigado con pago manual y registro separado.
- Prorrateo encubierto en upgrade inmediato: mitigado con excepción manual D-11 sin cargo ni crédito.
- Error de moneda: mitigado con MXN única y prohibición de conversión u operaciones multidivisa.
- Activación fiscal prematura: mitigada con metadatos descriptivos y sin cálculos fiscales.
- Confusión de identificadores: `C-08-S2` comercial se mantiene separado de `C-08-S0`, y `C-07-S2` de `C-07-S0`.

### 16.6 Confirmación de aprobación

**`C-08-S2` APROBADA el 26 de noviembre de 2026 por el propietario del producto.** La aprobación se registra documentalmente en este documento y en los documentos de seguimiento vigentes. No se inventa nombre, firma ni mecanismo de autenticación. La aprobación no convierte la decisión en implementación autorizada.

---

## 17. Registro formal de aprobación

| Campo | Registro |
|---|---|
| Decisión | `C-08-S2` — Montos, moneda, cobros, prorrateo y créditos |
| Estado | **APROBADA** |
| Fecha de aprobación | 26 de noviembre de 2026 |
| Aprobador | Propietario del producto |
| Naturaleza | Decisión comercial y documental |
| Texto aprobado | Bloque literal de la sección 14, copiado sin resumen ni alteración en la sección 16.1 |
| Fuente original | `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:86-94` |
| Propuesta revisada | `docs/producto/propuesta-resolucion-c08-s2.md` |

### 17.1 Alcance registrado

- Precio mensual y anual explícitos por versión inmutable, con gratuidad permitida.
- MXN como única moneda permitida para organizaciones y contratos del MVP, sin conversión ni operaciones multidivisa.
- Metadatos fiscales descriptivos permitidos, sin cálculo, traslado, retención ni obligaciones fiscales mientras la fiscalidad activa permanezca pospuesta.
- Cambios al siguiente periodo, sin prorrateo automático y con pagos confirmados manualmente.

### 17.2 Límites de la aprobación

- No autoriza implementación en código, migraciones, bases de datos, SQL, Artisan ni PHPUnit.
- No autoriza cobros, pasarelas, prorrateos, créditos ni reembolsos automáticos.
- No autoriza cálculos fiscales, activación de enforcement, asignación plan-organización, cambios de configuración ni identidades.
- No autoriza commits, push ni despliegues. La ejecución requiere autorización independiente y revisión de dependencias.

### 17.3 Trazabilidad y dependencias conservadas

- La resolución aprobada deriva de la contradicción original `C-08` comercial y conserva su identificador calificado `C-08-S2`, separado de `C-08-S0`.
- No se modifica el estado ni el contenido de D-10, D-11, D-12, D-18, `C-07-S2`, `C-07-S0` ni `C-08-S0`.
- D-20 y la asociación plan-organización conservan su estado pendiente; la aprobación de `C-08-S2` no cierra otras decisiones.
