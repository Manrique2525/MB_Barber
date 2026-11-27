# Fase 0.6.1 — Contradicciones y riesgos

## 1. Método

Se cruzaron las 22 decisiones con los documentos 01 a 09 de la Fase 0.6. No se corrigieron los documentos originales. Los hallazgos se registran para que el propietario los resuelva antes de implementar.

Severidad:

- **Crítica:** puede producir pérdida de datos, cobro incorrecto, fuga entre tenants o abuso financiero.
- **Alta:** bloquea integridad, conciliación o una decisión estructural.
- **Media:** genera retrabajo o ambigüedad operativa.
- **Baja:** mejora de claridad o consistencia documental.

## 2. Hallazgos cruzados

### C-01 — D-07 figura como pendiente aunque ya está aprobada

**Evidencia:** `10` línea 81 marca D-07 como “Recomendada”; el contexto de esta fase la declara aprobada y `07` línea 313 ya asume tarjeta única.

**Impacto:** una decisión ya cerrada aparece como abierta y puede reabrirse por error.

**Resolución propuesta:** tratarla como **APROBADA PREVIAMENTE** y no someterla a nueva votación. No modificar el documento anterior; dejar constancia en la matriz.

**Severidad:** Media (documental), Alta si se reabre.

### C-02 — D-08 mezcla una base aprobada con un subconjunto pendiente

**Evidencia:** `07` línea 308 declara aprobada la acumulación por visitas y puntos/gasto; `07` línea 319 y `10` línea 92 siguen preguntando por la base.

**Impacto:** se puede discutir de nuevo una decisión ya tomada y retrasar lealtad.

**Resolución propuesta:** declarar aprobada la base híbrida; dejar abiertos solo vencimiento, momento de devengo y redondeo.

**Severidad:** Alta.

### C-03 — Walk-ins sin barbero chocan con `appointment_items` no nullable

**Evidencia:** `05` línea 201 y `07` línea 144 permiten walk-in con barbero pendiente; `08` línea 77 describe `appointment_items.barber_id` y `blocking_start_at` sin declarar nulabilidad; `06` tampoco la muestra.

**Impacto:** si `barber_id` o los campos de bloqueo son `NOT NULL`, no se puede implementar la cola de walk-ins sin barbero.

**Resolución propuesta:** declarar `barber_id`, `blocking_start_at` y `blocking_end_at` nullable para walk-ins pendientes, con validación de que al iniciar el servicio ya exista barbero y bloqueo coherente.

**Severidad:** Crítica para el módulo de agenda/cola.

### C-04 — La unicidad de `commission_rules` no funciona con NULL

**Evidencia:** `08` línea 100 define `UNIQUE (tenant_id, barber_id, service_id, category_id, effective_from)`, pero `barber_id`, `service_id` y `category_id` son opcionales.

**Impacto:** MySQL permite múltiples filas con NULL en columnas de un índice único; se pueden crear reglas duplicadas y comisiones ambiguas.

**Resolución propuesta:** usar claves de alcance generadas (`barber_scope_key`, `service_scope_key`, `category_scope_key`) o validación transaccional; prohibir empates no deterministas.

**Severidad:** Alta.

### C-05 — Cupones y contadores permiten doble canje o bloqueo de usos legítimos

**Evidencia:** `08` línea 122 define `UNIQUE (tenant_id, coupon_id)` en `sale_promotions`; `08` línea 121 usa `used_count` mutable en `coupons`.

**Impacto:** un cupón con `max_uses > 1` no puede usarse en dos ventas por la unicidad; y un contador mutable sin bloqueo permite carreras y doble canje.

**Resolución propuesta:** registrar cada canje en un ledger de cupones con unicidad por venta/cupón e idempotencia; incrementar el contador dentro de una transacción con bloqueo. No usar el contador como fuente única.

**Severidad:** Crítica para promociones.

### C-06 — La expiración de lealtad no tiene representación explícita

**Evidencia:** `08` línea 113 tiene `expiry_days` en la versión del programa; `08` línea 117 no tiene `expires_at` ni vínculo de expiración por entrada.

**Impacto:** se puede configurar vencimiento, pero no saber qué puntos vencieron sin recalcular todo el ledger; el pasivo y los reversos quedan ambiguos.

**Resolución propuesta:** definir si se agrega `expires_at` por entrada o un proceso FIFO documentado; la expiración debe ser un movimiento compensatorio, no una edición de saldo.

**Severidad:** Alta.

### C-07 — Los límites de plan no tienen unidad ni tipo de enforcement

**Evidencia:** `08` línea 41 tiene `limit_value` y `overage_policy`, pero no `limit_unit` ni `enforcement`; `07` línea 448 recomienda duro/blando sin campo explícito.

**Impacto:** un límite de 5 puede significar sucursales, usuarios o citas; el backend no puede validar de forma determinista.

**Resolución propuesta:** añadir `limit_unit` y `enforcement` (`hard`/`soft`) al modelo futuro; el MVP puede usar catálogo de features validado en aplicación.

**Severidad:** Media/Alta.

### C-08 — Los cambios de plan no guardan monto, moneda ni regla de prorrateo

**Evidencia:** `08` línea 45 tiene `subscription_plan_changes` con `apply_mode`, `effective_at` y `status`, pero no monto, moneda ni prorrateo; `07` línea 464 deja el prorrateo pendiente.

**Impacto:** si se aprueba prorrateo, no hay soporte para auditar el cobro; si no se aprueba, el campo no es necesario.

**Resolución propuesta:** mantener D-11 como “sin prorrateo en MVP”; si se aprueba después, agregar monto/moneda/regla en una migración aditiva.

**Severidad:** Media.

### C-09 — Soporte de plataforma sin modelo de sesión ni consentimiento

**Evidencia:** `03` línea 44 exige acceso de soporte explícito y auditado; `04` línea 247 deja abierta la impersonación; `08` no tiene `support_sessions` ni consentimiento de tenant.

**Impacto:** si se habilita soporte sin diseño, se puede acceder a datos de tenant sin trazabilidad suficiente.

**Resolución propuesta:** MVP sin impersonación. Si se habilita, crear sesión temporal, consentimiento, alcance, expiración, MFA y auditoría; prohibir acciones financieras.

**Severidad:** Crítica de seguridad si se implementa sin control.

### C-10 — Unicidad de cliente y fusión de duplicados no están definidas

**Evidencia:** `08` línea 85 indexa teléfono y email sin unicidad; `10` línea 144 pregunta por teléfono; no hay herramienta de fusión en `05` ni `08`.

**Impacto:** duplicados de cliente, lealtad partida, citas y ventas dispersas. Si se hace único el teléfono, se bloquean familias y clientes sin email.

**Resolución propuesta:** identidad global en `users`, perfil operativo en `customers`, email único solo para cuenta, teléfono indexado no único, detección y fusión auditada por tenant.

**Severidad:** Alta.

### C-11 — Impuestos y moneda están modelados sin política de cálculo

**Evidencia:** `08` líneas 77 y 94 tienen `tax_minor` y `currency`; `07` línea 246 deja impuestos pendientes; no hay `tax_rate_bps`, `tax_included` ni regla de descuento antes/después de impuesto.

**Impacto:** los campos existen, pero no se puede calcular ni auditar un impuesto; una expansión futura puede requerir reconstruir ventas.

**Resolución propuesta:** una moneda por tenant/transacción, `tax_minor` en 0 en MVP, `tax_rate_bps` y `tax_included` en el modelo futuro, snapshot por venta. Sin conversión multi-moneda.

**Severidad:** Alta.

### C-12 — Consentimiento de marketing aparece en dos lugares

**Evidencia:** `08` línea 86 tiene `customer_consents`; `08` línea 129 tiene `notification_preferences.opted_in`; `03` línea 188 exige preferencias y consentimiento.

**Impacto:** dos fuentes de verdad pueden contradecirse y enviar marketing sin consentimiento.

**Resolución propuesta:** `customer_consents` es la fuente legal; `notification_preferences` solo expresa canal/tema y debe derivar del consentimiento. No enviar marketing si no hay consentimiento vigente.

**Severidad:** Alta (privacidad).

### C-13 — No hay retención, anonimización ni legal hold

**Evidencia:** `08` línea 19 permite `deleted_at` solo en maestros; no hay `anonymized_at`, `deletion_requested_at` ni `legal_hold`; `10` línea 200 deja la política abierta.

**Impacto:** una solicitud de eliminación puede borrar historia financiera o no poder atenderse; el riesgo legal y de privacidad queda sin control.

**Resolución propuesta:** conservar finanzas/auditoría, anonimizar PII operativa, bloquear por legal hold y auditar. Validar plazos con asesoría legal.

**Severidad:** Alta.

### C-14 — No hay alias ni dominios de tenant

**Evidencia:** `03` líneas 32–33 usan slug; `08` línea 36 tiene `tenants.slug`; no hay `tenant_domains`, alias ni redirect.

**Impacto:** cambiar el slug rompe enlaces, QR y SEO; añadir dominios después exige migración de rutas.

**Resolución propuesta:** `tenant_id`/`public_id` como identidad permanente; slug editable con alias y redirect; `tenant_domains` futuro con verificación y TLS.

**Severidad:** Media/Alta.

### C-15 — La política de cancelación no queda congelada en la cita

**Evidencia:** `07` líneas 113–123 describen la política; `08` línea 79 tiene `appointment_changes`, pero no un snapshot de política de cancelación.

**Impacto:** si la barbería cambia la política, no se puede reconstruir qué aceptó el cliente al reservar.

**Resolución propuesta:** guardar `cancellation_policy_snapshot` o campos equivalentes en la cita, con versión y fecha.

**Severidad:** Media/Alta.

### C-16 — Barberos con usuario y contraseña deben ser obligatorios

**Evidencia:** el contexto aprobado exige barberos con usuario y contraseña; `04` línea 21 y `05` línea 64 usan `membership_id`; `08` línea 69 lo declara, pero no explicita nulabilidad.

**Impacto:** si se permite `membership_id` nulo, se crean barberos sin identidad, contra la decisión aprobada.

**Resolución propuesta:** `barbers.membership_id` obligatorio y una membership activa por barbero; el barbero sin acceso no es un caso válido del MVP.

**Severidad:** Alta.

### C-17 — La relación venta-cita y la comisión ya están resueltas en el modelo, pero no aprobadas

**Evidencia:** `08` línea 94 tiene `UNIQUE (tenant_id, appointment_id)`; `08` línea 101 relaciona `commission_entries` con `appointment_item_id`; `10` líneas 205 y 214 las mantienen como recomendaciones.

**Impacto:** el modelo asume D-21/D-22 sin aprobación formal; una decisión contraria obligaría a migrar.

**Resolución propuesta:** aprobar D-21 y D-22 o corregir el modelo antes de implementar.

**Severidad:** Alta.

### C-18 — `sale_items.appointment_item_id` no tiene unicidad explícita

**Evidencia:** `08` línea 95 lo indexa, pero no lo declara único; `05` y `06` asumen una línea por ítem de cita.

**Impacto:** un mismo ítem de cita podría facturarse dos veces en la misma venta.

**Resolución propuesta:** `UNIQUE (tenant_id, sale_id, appointment_item_id)` o validación equivalente, si se confirma una línea por ítem.

**Severidad:** Media/Alta.

## 3. Riesgos residuales

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| Fuga de datos entre tenants | Media | Crítico | Contexto obligatorio, FKs compuestas, policies y pruebas negativas. |
| Doble reserva concurrente | Media | Alto | Bloqueo por barbero/día, transacción y hold con expiración. |
| Doble cobro o doble comisión | Media | Alto | Idempotencia, unicidad por cita/ítem y snapshot. |
| Comisión histórica alterada | Media | Alto | Append-only, snapshot y ajustes compensatorios. |
| Doble canje de cupón | Alta | Alto | Ledger de canjes, no solo contador. |
| Pasivo de lealtad sin control | Media | Alto | Vencimiento FIFO y reporte de pasivo. |
| PII en logs, exports o notificaciones | Media | Crítico | Redacción, permisos, retención y auditoría. |
| Acceso de soporte sin control | Baja/Media | Crítico | Sin impersonación en MVP; sesión temporal auditada si se aprueba. |
| Cambio de slug rompe enlaces | Media | Medio | Alias, redirect y `public_id` permanente. |
| Impuesto o moneda mal modelados | Media | Alto | Snapshot, moneda por transacción y política fiscal validada. |
| Prorrateo sin soporte | Media | Medio | No implementar en MVP; migración aditiva después. |
| Suspensión borra datos | Baja | Crítico | Solo lectura y retención aprobada. |
| Dependencia de proveedor de notificaciones | Media | Bajo/Medio | Abstracción de proveedor. |
| Deuda por reglas no aprobadas | Alta | Medio | ADR y bloqueo por módulo. |

## 4. Contradicciones que no se corrigen en esta fase

No se modifican `docs/fase-0.6/01` a `10`. Las correcciones propuestas deberán aplicarse en una fase documental posterior o al crear las ADR aprobadas. Esta fase solo deja el registro para decisión del propietario.

## 5. Conclusión

La arquitectura es coherente en sus fundamentos, pero hay **dos decisiones estructurales aún no aprobadas** (D-21 y D-22), **una decisión ya aprobada mal registrada** (D-07), **una decisión parcial** (D-08) y **varias restricciones de integridad insuficientes** en comisiones, cupones, clientes y lealtad. No se debe implementar el modelo financiero ni el de lealtad hasta cerrar los P0 y las restricciones críticas.
