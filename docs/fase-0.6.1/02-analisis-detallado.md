# Fase 0.6.1 — Análisis detallado de las 22 decisiones

## 1. Método

Cada decisión se analiza con el formato solicitado: problema, alternativas, consecuencias, recomendación, impacto de posponer y propuesta para el propietario.

Las referencias abreviadas corresponden a:

- `10`: `docs/fase-0.6/10-decisiones-pendientes-y-riesgos.md`.
- `07`: reglas de negocio.
- `08`: diccionario de datos.
- `05`/`06`: dominio y entidad-relación.
- `03`/`04`: multi-tenancy, identidad y seguridad.

Ninguna propuesta se declara aprobada en el análisis original. D-07 ya fue aprobada previamente; D-03 y D-08 tienen una parte aprobada y otra pendiente.

Nota posterior: el 25/11/2026 el propietario aprobó expresamente D-10, D-11 y D-12 como paquete con registro individual. Las etiquetas `PENDIENTE DE APROBACIÓN` de este análisis conservan el estado histórico del documento; el registro formal y los textos íntegros están en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`.

---

## D-01 — Identificación del tenant en la URL

**Tema:** resolución del tenant y estabilidad de la identidad pública.

**Situación actual:** `03` propone `/app/{tenantSlug}` y `/b/{tenantSlug}`, pero `10` no fija la estrategia ni el tratamiento de cambios de slug, dominios o enumeración.

**A. Problema.** El sistema debe resolver la barbería antes de autenticar, consultar o reservar, sin usar IDs internos y sin depender para siempre del nombre comercial. También debe permitir cambiar de URL sin romper enlaces, cookies ni datos.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Ruta por slug | `/app/{slug}` y `/b/{slug}` | Simple, barata y suficiente para MVP; URL menos personalizada. |
| B. Subdominio | `{slug}.mb-barber.mx` | Mejor marca y cookies; exige DNS wildcard, TLS y más operación. |
| C. Dominio propio | `barberia.com` con verificación | Máxima marca; gran complejidad de TLS, verificación y soporte. |
| D. Mixto | Ruta en MVP y dominios después | Equilibrio; exige resolver tenant por host y por ruta desde el inicio. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A tiene menor costo y fricción; C mejora marca pero complica el alta. |
| Barbero / cliente | A es claro y fácil de compartir; B/C se sienten más profesionales. |
| Operación / finanzas | A no añade costo; B/C añaden certificados, DNS y soporte. |
| Técnica / complejidad / escalabilidad | A es simple y escalable; D exige un resolver de host y ruta. |
| Seguridad | Slugs públicos permiten enumeración; se mitiga con 404 genérico, rate limit y no exponer estados internos. |
| Modelo de datos | `tenant_id` y `public_id` son la identidad; el slug es alias editable, nunca FK. |

**D. Recomendación.** Alternativa A para el MVP, diseñando el resolver para que mañana acepte host (D). El tenant se identifica internamente por `tenant_id`; el slug es editable y puede tener alias con redirect 301. No se usa el nombre comercial como clave permanente.

**E. Impacto de posponer.** **Bloquea arquitectura.** Sin esta decisión no se pueden cerrar rutas, middleware, cookies, enlaces públicos ni pruebas de aislamiento.

**F. Propuesta para el propietario.** Aprobar ruta por slug en el MVP, con `tenant_id`/`public_id` como identidad permanente, slug editable con alias y redirect, y soporte futuro de subdominios/dominios mediante `tenant_domains`. Los recursos internos seguirán usando ULID, no IDs secuenciales.

**Prioridad:** P0 · **Dependencias:** D-14, D-15 · **Documentos:** `03`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-02 — Política de reservaciones pendientes y holds

**Tema:** retención temporal de horarios y confirmación.

**Situación actual:** `07` propone `hold_expires_at` y bloqueo por barbero/día, pero no fija duración, depósito ni estado exacto.

**A. Problema.** Hay que evitar que dos clientes reserven el mismo horario sin bloquear indefinidamente la agenda por carritos abandonados. Reservar temporalmente no es lo mismo que confirmar.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Sin hold | Solo confirmadas bloquean | Cero abandono; riesgo de carrera y doble pago. |
| B. Hold corto | 10 min configurables, expira | Protege intención de compra; requiere job confiable. |
| C. Hold con depósito | Bloquea tras anticipo | Reduce abuso; añade pagos y reembolsos. |
| D. Aprobación manual | La barbería confirma | Control total; mala experiencia y carga operativa. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B reduce dobles reservas sin cobrar; C protege ingresos pero añade fricción. |
| Barbero / cliente | B muestra contador y libera solo; D puede frustrar al cliente. |
| Operación / finanzas | B no mueve dinero; C exige conciliación y devoluciones. |
| Técnica / complejidad / escalabilidad | B exige job, transacción y bloqueo; C exige pasarela. |
| Seguridad | Un hold vencido no debe bloquear; el job debe fallar cerrado. |
| Modelo de datos | `status`, `hold_expires_at` y `barber_day_locks`; no se requiere tabla nueva. |

**D. Recomendación.** Alternativa B: hold de 10 minutos, configurable entre 5 y 20, sin depósito en el MVP; el staff confirma de inmediato. El hold se crea en transacción con bloqueo por barbero/día y se libera por job idempotente.

**E. Impacto de posponer.** **Bloquea modelo de datos y módulo de agenda.** Sin semántica de hold no se puede definir concurrencia, estados ni pruebas de doble reserva.

**F. Propuesta para el propietario.** Aprobar hold de 10 minutos configurable, sin depósito en el MVP, con expiración automática, contador visible y confirmación inmediata para reservas administrativas. Un hold vencido no bloquea y no genera venta.

**Prioridad:** P0 · **Dependencias:** D-03, D-21 · **Documentos:** `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-03 — Cancelación y no-show

**Tema:** ventana, penalización, devolución y efectos.

**Situación actual:** está aprobado que el no-show se registra y no bloquea permanentemente. La ventana, el depósito y la penalización siguen abiertos.

**A. Problema.** Se debe definir cuándo cancelar es gratis, qué pasa con el anticipo, si se cobra no-show y cómo se comunica, sin castigar automáticamente al cliente.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Sin penalización | Cancelación libre | Buena experiencia; barbería absorbe el lucro cesante. |
| B. Política configurable | Default 24 h, depósito y fee opcional | Equilibrio; más reglas y comunicación. |
| C. Política estricta | Sin reembolso y fee alto | Protege agenda; riesgo reputacional y de consumo. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B le permite proteger agenda sin una regla única para todos. |
| Barbero / cliente | B es predecible si se muestra antes de reservar. |
| Operación / finanzas | B exige reembolsos, cargos y conciliación; A es más simple. |
| Técnica / complejidad / escalabilidad | B requiere snapshot de política, estados y auditoría. |
| Seguridad | Excepciones administrativas deben requerir permiso y motivo. |
| Modelo de datos | Política y snapshot en cita; devoluciones y cargos ya previstos. |

**D. Recomendación.** Alternativa B: ventana configurable con default de 24 horas; depósito reembolsable antes del corte y retenido después solo si fue divulgado; no-show fee opcional; una inasistencia nunca bloquea permanentemente; reincidencia se revisa manualmente.

**E. Impacto de posponer.** **Bloquea el módulo de cancelaciones, devoluciones y parte de lealtad.** No bloquea la creación básica de citas.

**F. Propuesta para el propietario.** Aprobar una política configurable por barbería, default 24 h, con snapshot en cada cita, depósito reembolsable antes del corte, no-show fee opcional y excepciones auditadas. No habrá bloqueo automático permanente por una sola inasistencia.

**Prioridad:** P1 · **Dependencias:** D-02, D-04, D-08, D-18 · **Documentos:** `07`, `08`, `10` · **Estado:** PARCIAL — no-show sin bloqueo ya aprobado

---

## D-04 — Base de comisión

**Tema:** monto sobre el que se calcula la comisión.

**Situación actual:** `07` propone `base_type` configurable; `10` deja abiertas cuatro bases.

**A. Problema.** Si la base no es determinista, el barbero y el propietario pueden calcular montos distintos. También hay que definir qué pasa con descuentos, impuestos, propinas y devoluciones.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Precio bruto | Comisión sobre precio de lista | Simple; paga comisión sobre dinero no cobrado. |
| B. Ingreso neto | Precio menos descuentos/promociones, antes de impuesto y propina | Alinea costo con ingreso; puede reducir comisión por promociones. |
| C. Monto cobrado | Solo dinero efectivamente cobrado | Máxima protección de caja; complica anticipos y devoluciones. |
| D. Configurable | `base_type` por regla | Flexible; aumenta pruebas y riesgo de configuraciones inconsistentes. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B protege margen; A puede pagar de más; D permite políticas por barbero. |
| Barbero / cliente | B es explicable si se muestra el desglose; A favorece al barbero. |
| Operación / finanzas | B simplifica conciliación; C exige seguimiento de cobros parciales. |
| Técnica / complejidad / escalabilidad | D exige snapshot y validaciones; B es el default más seguro. |
| Seguridad | Sin snapshot, un cambio de regla podría alterar el pasado. |
| Modelo de datos | `base_type`, `base_amount_minor`, `rule_snapshot` y reversos. |

**D. Recomendación.** Alternativa B como default: ingreso neto por servicio después de descuentos y promociones, antes de impuestos y propinas. Permitir `base_type` solo entre bruto/neto con snapshot; no recalcular historia. Las devoluciones generan ajuste negativo proporcional.

**E. Impacto de posponer.** **Bloquea el módulo de comisiones y nómina.** El esquema puede existir, pero no puede implementarse el cálculo.

**F. Propuesta para el propietario.** Aprobar base default “neto por servicio”, con snapshot obligatorio de base, regla y monto. Los descuentos reducen la comisión; impuestos y propinas quedan fuera. Las devoluciones revierten la comisión de forma proporcional y auditada.

**Prioridad:** P1 · **Dependencias:** D-05, D-18, D-21, D-22 · **Documentos:** `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-05 — Redondeo de comisiones y puntos

**Tema:** aritmética y redondeo determinista.

**Situación actual:** `07` propone mitad hacia arriba para comisión y `floor` para puntos, pero `10` no lo aprueba.

**A. Problema.** Los porcentajes en puntos base y los puntos de lealtad pueden producir fracciones. Sin una regla única, dos implementaciones o dos liquidaciones pueden diferir.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Mitad hacia arriba | Redondeo comercial al centavo | Fácil de explicar; puede pagar centavos de más. |
| B. Mitad par | Redondeo bancario | Reduce sesgo acumulado; menos intuitivo para el barbero. |
| C. Hacia abajo | Trunca siempre | Nunca paga de más; puede percibirse injusto. |
| D. Configurable | Política por regla | Flexible; multiplica pruebas y reclamos. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A es la más fácil de comunicar y auditar. |
| Barbero / cliente | A es comprensible; B requiere explicación. |
| Operación / finanzas | A puede generar diferencias mínimas; se acota por entrada. |
| Técnica / complejidad / escalabilidad | A/B/C son deterministas; D es más costosa. |
| Seguridad | Se debe guardar política y versión para reconstruir. |
| Modelo de datos | `rounding_policy` y snapshot; puntos con `floor`. |

**D. Recomendación.** Comisión: mitad hacia arriba al centavo, calculada por entrada y almacenada. Puntos: `floor` por transacción, sin fracciones ni compensación entre transacciones. Tasas en puntos base y aritmética entera, nunca `float`.

**E. Impacto de posponer.** **Bloquea la implementación de comisiones y lealtad**, aunque no el esquema básico.

**F. Propuesta para el propietario.** Aprobar mitad hacia arriba para comisiones y `floor` para puntos, con política versionada y pruebas de reversos. Los ajustes manuales no podrán cambiar el redondeo histórico.

**Prioridad:** P1 · **Dependencias:** D-04, D-08 · **Documentos:** `07`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-06 — Propinas

**Tema:** tratamiento de propinas.

**Situación actual:** `07` dice que no están aprobadas y que no deben mezclarse con la comisión.

**A. Problema.** Si se aceptan propinas, hay que decidir si son separadas, si se reparten, si se incluyen en la venta y cómo se liquidan.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Sin propinas en MVP | Se registran fuera del sistema | Menor complejidad; el sistema no controla su reparto. |
| B. Propina directa separada | 100 % al barbero, fuera de comisión | Clara y justa; requiere campo y liquidación. |
| C. Bolsa compartida | Se reparte entre participantes | Útil en equipos; más reglas y disputas. |
| D. Propina dentro de la venta | Se suma al total | Fácil de cobrar; riesgo de mezclar ingresos y comisión. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A evita alcance; B da control si el mercado lo exige. |
| Barbero / cliente | B es transparente; D puede confundir la base de comisión. |
| Operación / finanzas | B exige conciliación separada; A no. |
| Técnica / complejidad / escalabilidad | A es mínima; C es la más compleja. |
| Seguridad | Ajustes de propina deben ser auditados. |
| Modelo de datos | A no requiere campos; B añade `tip_minor` y asignación. |

**D. Recomendación.** Alternativa A para el MVP: no procesar propinas. Si se habilitan después, usar B: monto separado, 100 % al barbero, excluido de comisión, impuestos y venta de servicios, con ajustes auditados. No usar C sin una decisión expresa.

**E. Impacto de posponer.** **Puede posponerse sin retrabajo importante.** Añadir campos de propina es aditivo y no cambia la arquitectura central.

**F. Propuesta para el propietario.** Mantener propinas fuera del MVP. Si se aprueban en el futuro, se registrarán por separado, se asignarán al barbero y no formarán parte de la comisión ni del precio del servicio.

**Prioridad:** P2 · **Dependencias:** D-04, D-18, D-22 · **Documentos:** `07`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-07 — Tarjeta de lealtad única

**Tema:** identidad de lealtad por cliente y barbería.

**Situación actual:** ya está aprobada una tarjeta virtual única por cliente y barbería, con múltiples programas. `10` todavía la listaba como recomendada; esta fase la trata como decisión previa.

**A. Problema.** Evitar que un cliente tenga un QR distinto por programa y que los saldos se mezclen o dupliquen.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Tarjeta única | Una tarjeta por cliente/tenant, cuentas por programa | Aprobada; buena UX; ledgers separados. |
| B. Tarjeta por programa | Un QR por programa | Aísla programas; peor UX y más soporte. |
| C. Sin tarjeta | Solo cuenta digital | Menos fricción de emisión; pierde identidad presencial. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A reduce soporte y unifica la relación con el cliente. |
| Barbero / cliente | A permite un solo QR y una vista clara por programa. |
| Operación / finanzas | A exige cuentas separadas para no mezclar pasivos. |
| Técnica / complejidad / escalabilidad | A añade una capa `card → accounts`; es la más limpia. |
| Seguridad | Token opaco y hash; no exponer IDs internos. |
| Modelo de datos | `loyalty_cards` única por cliente/tenant; `loyalty_accounts` por programa. |

**D. Recomendación.** Mantener A sin cambios. No se reabre la decisión; solo se valida que cada programa tenga su propia cuenta y ledger.

**E. Impacto de posponer.** **No aplica:** la decisión ya está aprobada y el modelo actual es coherente.

**F. Propuesta para el propietario.** Ratificar la tarjeta única por cliente/barbería con una cuenta por programa. No se requiere una nueva aprobación.

**Prioridad:** P0 · **Dependencias:** D-08, D-15, D-20 · **Documentos:** `05`, `07`, `08` · **Estado:** APROBADA PREVIAMENTE

---

## D-08 — Base y vencimiento de lealtad

**Tema:** acumulación, vigencia y reversos.

**Situación actual:** está aprobada la acumulación por visitas y por puntos/gasto. `10` todavía pregunta por la base; el subconjunto realmente abierto es vencimiento, momento de devengo y redondeo.

**A. Problema.** Se debe definir cuándo se gana, cuándo se acredita, si vence y cómo se revierte, sin crear pasivos incontrolables ni clientes sorprendidos.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Sin vencimiento | Puntos y sellos permanentes | Simple y favorable; pasivo crece indefinidamente. |
| B. Vencimiento por antigüedad | 12 meses desde el devengo, FIFO | Controla pasivo; requiere job y FIFO. |
| C. Vencimiento por inactividad | 12 meses sin visita | Premia actividad; puede castigar al cliente ocasional. |
| D. Vencimiento por campaña | Regla específica por promoción | Flexible; difícil de comunicar. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B controla pasivo con una regla fácil de comunicar. |
| Barbero / cliente | B es predecible si se muestra la fecha; C puede sorprender. |
| Operación / finanzas | B requiere job de expiración y reporte de pasivo. |
| Técnica / complejidad / escalabilidad | B exige FIFO y ledger; A es más simple. |
| Seguridad | La expiración debe ser un movimiento, nunca edición de saldo. |
| Modelo de datos | `expiry_days` ya existe; falta vínculo de expiración por entrada o cálculo FIFO. |

**D. Recomendación.** Mantener la base híbrida aprobada. Devengar al completar y cobrar la venta, nunca al reservar. Puntos y sellos con vigencia default de 12 meses, configurable (0 = sin vencimiento), consumo FIFO y expiración como movimiento compensatorio. No acumular en canceladas o no-show; reversar si se devuelve la venta.

**E. Impacto de posponer.** **Bloquea el módulo de lealtad y el reporte de pasivo**, aunque la tarjeta y el ledger puedan existir.

**F. Propuesta para el propietario.** Aprobar devengo al completar/pagar, vigencia default de 12 meses configurable, FIFO, expiración por movimiento y reversos por devolución. La acumulación híbrida por visitas y gasto ya está aprobada y no se modifica.

**Prioridad:** P1 · **Dependencias:** D-05, D-07, D-20 · **Documentos:** `07`, `08`, `10` · **Estado:** PARCIAL — base híbrida ya aprobada

---

## D-09 — Apilamiento de promociones

**Tema:** combinación de descuentos, cupones y lealtad.

**Situación actual:** `07` propone `stackable`; `10` deja abiertos límites, combinación y autorización.

**A. Problema.** Sin reglas explícitas, el cliente puede acumular descuentos no previstos y el margen se vuelve impredecible.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Sin apilamiento | Una promoción o un cupón por venta | Margen protegido; menos flexibilidad comercial. |
| B. Apilamiento explícito | `stackable=true` y permiso | Flexible y controlado; más pruebas. |
| C. Apilamiento libre | Todos los descuentos se suman | Máxima promoción; alto riesgo de abuso. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A/B protegen margen; C puede vender por debajo del costo. |
| Barbero / cliente | B permite campañas; C puede confundir el precio final. |
| Operación / finanzas | A es simple; B exige prioridad y topes. |
| Técnica / complejidad / escalabilidad | B requiere validación y ledger de cupones; C es caótico. |
| Seguridad | Excepciones deben requerir permiso y auditoría. |
| Modelo de datos | `stackable`, `sale_promotions`, cupón redimido y topes atómicos. |

**D. Recomendación.** Alternativa B acotada: sin apilamiento por defecto; máximo una promoción automática y un cupón por venta; combinación solo si `stackable=true` y el rol tiene permiso; lealtad no se combina salvo decisión expresa. Cada cupón se redime en un registro atómico, no solo con un contador.

**E. Impacto de posponer.** **Bloquea el módulo de promociones y parte de ventas.** No bloquea el cobro básico.

**F. Propuesta para el propietario.** Aprobar “no apilar por defecto”, con combinación explícita, límite de una promoción más un cupón, permisos para excepciones y prevención de doble canje mediante ledger.

**Prioridad:** P1 · **Dependencias:** D-04, D-08, D-21 · **Documentos:** `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-10 — Límites de planes y exceso

**Tema:** enforcement de límites comerciales.

**Situación actual:** `07` recomienda límites duros estructurales y blandos de actividad; `10` no fija el comportamiento.

**A. Problema.** El plan debe limitar recursos sin romper la operación ni cobrar automáticamente un excedente que nadie aprobó.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Bloqueo duro | Impide crear al llegar al límite | Control claro; puede frustrar al propietario. |
| B. Solo aviso | Permite y notifica | Buena experiencia; no protege el plan. |
| C. Cobro automático | Factura el exceso | Monetiza; exige medición y facturación. |
| D. Híbrido | Duro estructural, blando operativo | Equilibrio; requiere clasificar cada límite. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | D evita sorpresas y mantiene control. |
| Barbero / cliente | D no interrumpe la operación por actividad normal. |
| Operación / finanzas | D no cobra excedentes en MVP; requiere reporte. |
| Técnica / complejidad / escalabilidad | D exige `limit_unit` y `enforcement`; C exige medición. |
| Seguridad | El backend debe validar, no solo la UI. |
| Modelo de datos | `plan_features` necesita unidad y tipo de enforcement. |

**D. Recomendación.** Alternativa D: límites duros para sucursales, usuarios activos y programas; límites blandos con aviso para citas o actividad; sin cobro automático en MVP. Toda validación se hace en backend y se registra.

**E. Impacto de posponer.** **Bloquea el módulo de suscripciones y provisión de tenants.** No bloquea la agenda básica.

**F. Propuesta para el propietario.** Aprobar límites duros estructurales y blandos de actividad, sin cobro automático de exceso en el MVP. El plan definirá unidad, límite y política de aviso.

**Prioridad:** P1 · **Dependencias:** D-11, D-12 · **Documentos:** `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-11 — Prorrateo y cambios de plan

**Tema:** cobro y vigencia de upgrades/downgrades.

**Situación actual:** `07` dice no implementar prorrateo sin decisión; `08` guarda el cambio pero no la regla de cobro.

**A. Problema.** Un cambio de plan puede generar cobros, créditos o periodos truncados. Sin regla, la facturación y el acceso quedan ambiguos.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Sin prorrateo | Cambio al siguiente periodo | Simple y predecible; upgrade no es inmediato. |
| B. Prorrateo completo | Cobra/creditiza proporcional | Justo; exige facturación y cálculo. |
| C. Crédito manual | Solo con aprobación | Flexible; carga operativa. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A evita complejidad; B permite upgrade inmediato. |
| Barbero / cliente | A puede retrasar mejoras; B es más justo. |
| Operación / finanzas | A es simple; B exige conciliación. |
| Técnica / complejidad / escalabilidad | A es mínima; B requiere motor de facturación. |
| Seguridad | Cambios manuales deben auditarse. |
| Modelo de datos | `subscription_plan_changes` ya existe; falta monto/regla si B. |

**D. Recomendación.** Alternativa A para el MVP: cambios efectivos al siguiente periodo, sin prorrateo ni crédito automático. Una excepción inmediata se factura manualmente y se audita. Revisar B cuando exista pasarela y facturación.

**E. Impacto de posponer.** **Bloquea el módulo de facturación y cambios de plan.** No bloquea el acceso básico.

**F. Propuesta para el propietario.** Aprobar cambios al siguiente periodo sin prorrateo en el MVP, con excepciones manuales auditadas. El prorrateo se evaluará al habilitar cobro recurrente.

**Prioridad:** P1 · **Dependencias:** D-10, D-12, D-18 · **Documentos:** `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-12 — Gracia, suspensión y datos por impago

**Tema:** continuidad del servicio y conservación de datos.

**Situación actual:** `08` tiene `grace_ends_at`; `07` propone solo lectura, pero no fija duración ni datos.

**A. Problema.** El impago no debe borrar información ni cortar la operación de inmediato sin oportunidad de regularizar.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Corte inmediato | Suspensión al vencer | Simple; alta fricción y riesgo de pérdida. |
| B. Gracia + solo lectura | 7 días y luego lectura | Equilibrio; requiere estados y avisos. |
| C. Suspensión total | Bloquea todo | Protege cobro; impide consultar y exportar. |
| D. Sin suspensión | Solo aviso | Buena relación; riesgo de impago. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B da tiempo y conserva acceso de consulta. |
| Barbero / cliente | B evita cortes abruptos; C afecta la operación. |
| Operación / finanzas | B requiere job, avisos y estado; A es simple. |
| Técnica / complejidad / escalabilidad | B añade estados y middleware de solo lectura. |
| Seguridad | La suspensión no debe permitir escrituras ni jobs activos. |
| Modelo de datos | `grace_ends_at` existe; falta estado de solo lectura y retención. |

**D. Recomendación.** Alternativa B: 7 días de gracia configurables; después, solo lectura para el propietario y bloqueo de escrituras; nunca borrar datos automáticamente; exportación disponible; retención y anonimización según D-20.

**E. Impacto de posponer.** **Bloquea suscripciones y operación de impago**, pero no el MVP técnico.

**F. Propuesta para el propietario.** Aprobar 7 días de gracia, suspensión de escrituras y modo de solo lectura, sin borrado automático. La eliminación de datos se regirá por D-20.

**Prioridad:** P1 · **Dependencias:** D-10, D-11, D-20 · **Documentos:** `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-13 — Soporte e impersonación del Super Admin

**Tema:** acceso de plataforma a datos de un tenant.

**Situación actual:** `03` exige acceso de soporte explícito, auditado y preferentemente de solo lectura; `04` deja abierta la impersonación.

**A. Problema.** El soporte necesita diagnosticar, pero el acceso total sin control es un riesgo crítico de privacidad y abuso.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Impersonación total | Super Admin actúa como usuario | Soporte potente; riesgo crítico y difícil de auditar. |
| B. Soporte de solo lectura | Sesión temporal y auditada | Diagnóstico seguro; no permite corregir datos. |
| C. Sin acceso | Solo logs y métricas | Máxima seguridad; soporte limitado. |
| D. Iniciado por tenant | El cliente autoriza la sesión | Consentimiento fuerte; fricción. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B/C protegen datos; A puede erosionar confianza. |
| Barbero / cliente | B no altera su operación; A puede confundir autoría. |
| Operación / finanzas | A permite correcciones; B/C obligan al tenant. |
| Técnica / complejidad / escalabilidad | B requiere sesión, consentimiento y auditoría. |
| Seguridad | A es el mayor riesgo; B debe ser temporal y con MFA. |
| Modelo de datos | Si B: `support_sessions` con actor, tenant, expiración y alcance. |

**D. Recomendación.** Alternativa C en el MVP: sin impersonación. Si se habilita soporte, usar B con consentimiento, MFA, expiración corta, solo lectura y auditoría; nunca permitir acciones financieras desde una sesión de soporte.

**E. Impacto de posponer.** **Bloquea el módulo de soporte de plataforma**, pero no la operación de tenants.

**F. Propuesta para el propietario.** Mantener el MVP sin impersonación. Si se aprueba soporte, será una sesión temporal de solo lectura, iniciada con consentimiento, auditada y sin acceso a pagos, comisiones o datos de otros tenants.

**Prioridad:** P1 · **Dependencias:** D-20, seguridad de plataforma · **Documentos:** `03`, `04`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-14 — Identidad y duplicados de clientes

**Tema:** separación entre identidad global y perfil operativo.

**Situación actual:** `08` indexa teléfono y email de cliente sin unicidad; `users` tiene email global. `10` pregunta si el teléfono debe ser único.

**A. Problema.** El teléfono es compartido, cambia y no es una identidad confiable. Si se vuelve clave única, se impiden familias, clientes sin email y visitas en varias barberías.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Teléfono único por tenant | Una ficha por teléfono | Evita duplicados; bloquea teléfonos compartidos y cambios. |
| B. Email único por tenant | Una ficha por email | Útil con cuenta; invitados y emails compartidos fallan. |
| C. Sin unicidad + detección/fusión | Índices y revisión | Flexible; requiere herramienta de fusión. |
| D. Clave compuesta | Teléfono + nombre | Reduce falsos positivos; no elimina duplicados. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | C evita perder clientes por datos compartidos; exige revisión. |
| Barbero / cliente | C permite familias y clientes sin email; puede crear duplicados. |
| Operación / finanzas | La fusión debe preservar citas, ventas y lealtad. |
| Técnica / complejidad / escalabilidad | C requiere detección, merge y auditoría. |
| Seguridad | Nunca fusionar entre tenants; PII y consentimiento se preservan. |
| Modelo de datos | Identidad global en `users`; perfil en `customers`; email único solo en cuenta; teléfono indexado. |

**D. Recomendación.** Alternativa C: identidad global separada del perfil del tenant. Email global único solo para `users`; email de cliente indexado, no único; teléfono E.164 indexado, no único. Detección de duplicados por teléfono, email y nombre, con fusión auditada y alcance limitado al tenant.

**E. Impacto de posponer.** **Bloquea modelo de datos de clientes y lealtad.** Sin esta decisión no se pueden definir unicidad, fusión ni cuenta de lealtad.

**F. Propuesta para el propietario.** Aprobar que el teléfono no sea identificador universal; que la cuenta global use email único y el perfil operativo sea independiente por tenant; y que exista detección y fusión auditada de duplicados dentro de una misma barbería.

**Prioridad:** P0 · **Dependencias:** D-15, D-07, D-20 · **Documentos:** `03`, `05`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-15 — Cuenta de cliente y multi-tenant

**Tema:** una cuenta global con perfiles independientes.

**Situación actual:** `04` y `05` ya permiten varios perfiles de cliente; `10` pregunta si el cliente puede verlos todos.

**A. Problema.** Un cliente puede visitar varias barberías. Debe poder autenticarse una vez sin que sus datos, citas o lealtad se mezclen entre tenants.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Cuenta global + perfiles | Un login, varios perfiles | Buena UX; exige selección y aislamiento. |
| B. Cuentas separadas | Un login por barbería | Aislamiento simple; mala experiencia. |
| C. Sin portal | Solo invitado | Menos alcance; pierde lealtad y autoservicio. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A fideliza sin compartir datos entre barberías. |
| Barbero / cliente | A es cómodo; requiere elegir barbería. |
| Operación / finanzas | A separa lealtad y ventas por tenant. |
| Técnica / complejidad / escalabilidad | A requiere contexto de perfil y selección explícita. |
| Seguridad | Nunca mostrar datos de un tenant en otro; consentimiento separado. |
| Modelo de datos | `users` global; `customers` por tenant; `user_unique_key` por tenant. |

**D. Recomendación.** Alternativa A: una cuenta global puede tener perfiles independientes por tenant. El portal muestra las barberías vinculadas, pero cada perfil, cita, venta, lealtad y consentimiento se consulta bajo el tenant seleccionado.

**E. Impacto de posponer.** **Bloquea el portal del cliente y parte de lealtad.** No bloquea la reserva como invitado.

**F. Propuesta para el propietario.** Aprobar una cuenta global con perfiles separados por barbería y selección explícita. Nunca se mezclarán citas, lealtad, consentimientos ni datos personales entre tenants.

**Prioridad:** P1 · **Dependencias:** D-14, D-07, D-19 · **Documentos:** `04`, `05`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-16 — Walk-ins unificados

**Tema:** entidad de cita para walk-ins.

**Situación actual:** `05` y `07` proponen `appointments` con `origin=walk_in`; `10` lo deja pendiente.

**A. Problema.** Si los walk-ins viven en otra tabla, se duplican estados, ventas, comisiones y reportes. Si se unifican, hay que aceptar que una cita puede no tener horario ni barbero al inicio.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Tabla separada | `walk_ins` independiente | Claridad de cola; duplica ciclos y reportes. |
| B. Unificado | `appointments` con origen | Un solo ciclo; requiere campos nullable y estados. |
| C. Solo cola | Walk-in no es cita hasta iniciar | Simple; pierde historial previo y venta vinculada. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B simplifica reportes y comisiones. |
| Barbero / cliente | B permite llegar, esperar y luego asignar barbero. |
| Operación / finanzas | B une venta, comisión y lealtad en un solo flujo. |
| Técnica / complejidad / escalabilidad | B requiere `scheduled_*` nullable y cola. |
| Seguridad | No cambia el aislamiento; el tenant sigue obligatorio. |
| Modelo de datos | `origin`, `queue_entered_at`, `started_at`, items con barbero nullable. |

**D. Recomendación.** Alternativa B: unificar en `appointments` con `origin=walk_in`, horario planificado nullable, `queue_entered_at` y estados de cola. No crear `walk_ins`.

**E. Impacto de posponer.** **Bloquea modelo de datos de agenda, ventas y comisiones.** Es una decisión estructural.

**F. Propuesta para el propietario.** Aprobar unificar walk-ins como `appointments` con origen, cola y horario nullable. La tabla separada no se implementará.

**Prioridad:** P0 · **Dependencias:** D-02, D-21, D-22 · **Documentos:** `05`, `06`, `07`, `08` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-17 — Precios y servicios por sucursal

**Tema:** catálogo con override por sucursal.

**Situación actual:** `08` ya tiene `branch_services` con precio y duración override; `10` no lo aprueba.

**A. Problema.** Una barbería con varias sucursales puede necesitar precios o duraciones distintas sin duplicar el catálogo.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Precio global | Un precio por tenant | Simple; no refleja sucursales. |
| B. Override por sucursal | Precio/duración opcional | Flexible; más complejidad. |
| C. Catálogo separado | Servicios independientes por sucursal | Aísla; duplica mantenimiento y reportes. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B permite precios locales sin duplicar servicios. |
| Barbero / cliente | B refleja la sucursal correcta. |
| Operación / finanzas | B exige snapshot al vender. |
| Técnica / complejidad / escalabilidad | B requiere validación de override y reportes. |
| Seguridad | El override debe ser del tenant y auditarse. |
| Modelo de datos | `branch_services.price_override_minor` y `duration_override_minutes`. |

**D. Recomendación.** Alternativa B: servicio global con override opcional por sucursal, desactivación por sucursal y snapshot de precio/duración en la venta.

**E. Impacto de posponer.** **Bloquea catálogo multi-sucursal y ventas**, pero no una sola sucursal.

**F. Propuesta para el propietario.** Aprobar precios y duraciones base por tenant con override opcional por sucursal, auditado y reflejado en el snapshot de la venta.

**Prioridad:** P1 · **Dependencias:** D-18, D-21 · **Documentos:** `05`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-18 — Impuestos y moneda

**Tema:** modelo financiero mínimo y expansión futura.

**Situación actual:** `07` propone `tax_minor = 0` en MVP; `08` ya tiene campos de moneda e impuesto, pero no una política de impuesto incluido/desglosado.

**A. Problema.** MB Barber operará en México, pero el modelo no debe quedar atado a una sola moneda ni a un impuesto simulado. Tampoco debe convertirse en un sistema fiscal completo sin necesidad.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Sin impuestos, una moneda | Solo MXN y `tax=0` | Simple; difícil de extender. |
| B. Una moneda + campos de impuesto | MXN, montos menores, `tax` desglosado | Equilibrio; listo para expansión. |
| C. Multi-moneda completa | Conversión y tasas | Máxima flexibilidad; gran complejidad. |
| D. Impuesto incluido | Precio final con impuesto embebido | Común en México; requiere desglose y snapshot. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B evita reconstruir finanzas al internacionalizar. |
| Barbero / cliente | B permite mostrar desglose si se activa. |
| Operación / finanzas | B exige consistencia de moneda y redondeo. |
| Técnica / complejidad / escalabilidad | B es moderada; C es alta. |
| Seguridad | No aplica directamente; integridad financiera sí. |
| Modelo de datos | `currency`, `tax_minor`, `tax_rate_bps`, `tax_included` y snapshots. |

**D. Recomendación.** Alternativa B: una moneda por tenant y por transacción, montos en unidades menores, campos de impuesto desglosado con `tax_included`, impuesto en 0 en el MVP. Sin conversión ni facturación fiscal. Guardar snapshot de moneda/impuesto en venta.

**E. Impacto de posponer.** **Bloquea modelo financiero, comisiones, planes y comprobantes.** Es P0.

**F. Propuesta para el propietario.** Aprobar una moneda por tenant, importes en unidades menores y campos de impuesto desglosado con impuesto 0 en el MVP. No habrá multi-moneda ni facturación fiscal; el diseño permitirá activarlos después sin reconstruir ventas.

**Prioridad:** P0 · **Dependencias:** D-04, D-11, D-17 · **Documentos:** `05`, `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-19 — Canales de notificación

**Tema:** canales, consentimiento y entregas.

**Situación actual:** `08` tiene plantillas, preferencias y entregas; `10` no fija canales ni prioridad.

**A. Problema.** Las notificaciones transaccionales y el marketing tienen distinto consentimiento y criticidad. Enviar todo por WhatsApp o SMS desde el inicio eleva costo y riesgo.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Email transaccional | Confirmación, cambio, recordatorio | Bajo costo; menor apertura. |
| B. Email + SMS | Añade SMS para recordatorios | Mayor alcance; costo y consentimiento. |
| C. WhatsApp | Canal principal en México | Alto engagement; API, plantillas y costo. |
| D. Push | App móvil | Requiere app; no apto para MVP web. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A es barato y suficiente para MVP. |
| Barbero / cliente | A es familiar; C puede ser más directo. |
| Operación / finanzas | A tiene bajo costo; B/C añaden proveedor y tarifa. |
| Técnica / complejidad / escalabilidad | A es simple con abstracción de proveedor. |
| Seguridad | Marketing requiere opt-in separado; no mezclar con transaccional. |
| Modelo de datos | `notification_templates`, `preferences`, `deliveries`; falta política de retención. |

**D. Recomendación.** Alternativa A en MVP: email transaccional para confirmación, cancelación, reprogramación y recordatorio; preferencias por canal/tema; marketing solo con consentimiento explícito; entregas idempotentes y sin PII innecesaria. Abstraer proveedor para añadir SMS/WhatsApp después.

**E. Impacto de posponer.** **Puede posponerse sin retrabajo importante**, salvo la decisión de consentimiento, que debe existir antes de marketing.

**F. Propuesta para el propietario.** Aprobar email transaccional en el MVP, consentimiento de marketing separado y proveedor abstraído. SMS, WhatsApp y push quedan para una fase posterior.

**Prioridad:** P2 · **Dependencias:** D-15, D-20, D-12 · **Documentos:** `07`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-20 — Retención y eliminación de PII

**Tema:** conservación, anonimización y bloqueo legal.

**Situación actual:** no hay política aprobada; `08` conserva historial y no define retención ni anonimización.

**A. Problema.** Hay que equilibrar privacidad, obligaciones financieras y operación. Borrar todo destruye historial; conservar todo indefinidamente aumenta riesgo.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Conservar todo | Sin borrado | Simple; riesgo de privacidad. |
| B. Retención + anonimización | Plazos por tipo y bloqueo legal | Equilibrio; requiere jobs y revisión legal. |
| C. Borrado físico | Elimina registros | Cumple solicitud; rompe historial financiero. |
| D. Solo marketing | Borra marketing, conserva operación | Limitado; no resuelve PII operativa. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | B protege la operación y reduce riesgo. |
| Barbero / cliente | B permite eliminar datos personales sin perder historial financiero. |
| Operación / finanzas | B conserva ventas y auditoría. |
| Técnica / complejidad / escalabilidad | B requiere campos de anonimización, jobs y legal hold. |
| Seguridad | El borrado debe ser auditable y no romper FKs. |
| Modelo de datos | `anonymized_at`, `deletion_requested_at`, `legal_hold`, retención por tipo. |

**D. Recomendación.** Alternativa B: conservar finanzas y auditoría según obligación legal aplicable; anonimizar PII operativa tras el plazo o solicitud; bloquear eliminación si hay legal hold; nunca borrar ledger, pagos, comisiones ni auditoría. La política exacta debe validarse legalmente.

**E. Impacto de posponer.** **Bloquea privacidad, soporte y parte de clientes**, pero no el MVP técnico básico.

**F. Propuesta para el propietario.** Aprobar una política de retención y anonimización sujeta a revisión legal, con conservación de finanzas/auditoría, anonimización de PII operativa y bloqueo por legal hold. No se borrará automáticamente historial financiero.

**Prioridad:** P1 · **Dependencias:** D-14, D-15, D-19 · **Documentos:** `03`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-21 — Una venta por cita en el MVP

**Tema:** cardinalidad cita-venta.

**Situación actual:** `05` y `08` ya asumen una venta por cita; `10` lo deja como recomendación.

**A. Problema.** Varias ventas por cita pueden duplicar cobros, comisiones y conciliación. Una relación clara simplifica el MVP.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Una venta por cita | `UNIQUE (tenant, appointment_id)` | Simple; no permite ventas adicionales. |
| B. Varias ventas | N ventas por cita | Flexible; duplica cobros y comisiones. |
| C. Sin relación | Venta independiente | Simple; pierde trazabilidad. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A facilita conciliación y reportes. |
| Barbero / cliente | A evita cobros duplicados. |
| Operación / finanzas | A reduce casos borde; B permite retail. |
| Técnica / complejidad / escalabilidad | A es simple; B exige agrupar y validar. |
| Seguridad | A evita doble comisión por la misma cita. |
| Modelo de datos | `UNIQUE (tenant_id, appointment_id)`; ventas sin cita con null. |

**D. Recomendación.** Alternativa A para el MVP: una cita genera como máximo una venta; la venta puede tener varias líneas. Ventas no ligadas a cita se permiten con `appointment_id` nulo.

**E. Impacto de posponer.** **Bloquea modelo de ventas, pagos y comisiones.** Es P0.

**F. Propuesta para el propietario.** Aprobar una venta por cita en el MVP, con líneas múltiples y ventas independientes sin cita. No habrá ventas adicionales por cita hasta una fase posterior.

**Prioridad:** P0 · **Dependencias:** D-16, D-22 · **Documentos:** `05`, `06`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN

---

## D-22 — Fuente de la comisión

**Tema:** entidad que origina la comisión.

**Situación actual:** `08` y `05` ya referencian `appointment_item`; `10` lo deja como recomendación.

**A. Problema.** Si la comisión se calcula por línea de venta, un descuento o una cortesía puede alterar la comisión sin una regla explícita. Si se calcula por cita, se pierde el detalle por servicio.

**B. Alternativas.**

| Alternativa | Descripción | Consecuencias |
|---|---|---|
| A. Por ítem de cita | Comisión por servicio ejecutado | Trazable; requiere snapshot de venta. |
| B. Por ítem de venta | Comisión por línea cobrada | Alineada a caja; distorsiona cortesías. |
| C. Por venta | Comisión global | Simple; no distingue servicios/barberos. |

**C. Consecuencias.**

| Dimensión | Efecto |
|---|---|
| Propietario | A permite auditar por servicio y barbero. |
| Barbero / cliente | A refleja el trabajo real. |
| Operación / finanzas | A requiere conciliar con venta y devoluciones. |
| Técnica / complejidad / escalabilidad | A exige snapshot y relación con venta. |
| Seguridad | Evita comisión duplicada por la misma cita. |
| Modelo de datos | `commission_entries.appointment_item_id` + `sale_id`; único por ítem/barbero. |

**D. Recomendación.** Alternativa A: comisión por `appointment_item`, con snapshot de regla, base y monto; la venta aporta el contexto financiero. Si un servicio se cortesía, la regla decide si comisiona; no se infiere de la línea de venta.

**E. Impacto de posponer.** **Bloquea el modelo de comisiones y nómina.** Es P0.

**F. Propuesta para el propietario.** Aprobar comisión por ítem de cita, con snapshot y relación a la venta. La comisión no se calculará por línea de venta ni por total de venta.

**Prioridad:** P0 · **Dependencias:** D-04, D-21 · **Documentos:** `05`, `06`, `08`, `10` · **Estado:** PENDIENTE DE APROBACIÓN
