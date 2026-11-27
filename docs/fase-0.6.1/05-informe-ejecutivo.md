# Fase 0.6.1 — Informe ejecutivo

## 1. Clasificación de la fase

**B — LISTO CON CONDICIONES**

Las 22 decisiones fueron recuperadas y analizadas, y cada una tiene una propuesta concreta. La fase queda lista para revisión del propietario, pero no se declara cerrada porque tres frentes requieren validación externa antes de convertir las propuestas en ADR:

- **D-18:** tratamiento fiscal y alcance de impuestos.
- **D-19:** proveedor y costo de canales de notificación.
- **D-20:** plazos legales de retención y anonimización.

Además, D-10, D-11 y D-12 dependen de la política comercial que el propietario defina para sus planes.

## 2. Decisiones revisadas

| Concepto | Resultado |
|---|---:|
| Decisiones recuperadas | 22 |
| Pendientes de aprobación | 19 |
| Parcialmente aprobadas | 2 |
| Aprobadas previamente | 1 |
| Documentos fuente revisados | 01 a 10 de Fase 0.6 |

**Discrepancias documentales:** `10` sigue marcando D-07 como recomendada y D-08 como pendiente de base, aunque el contexto aprobado ya confirma la tarjeta única y la acumulación híbrida. Se registró en `03-contradicciones-y-riesgos.md`; no se modificó el documento anterior.

## 3. Distribución por prioridad

| Prioridad | Cantidad | Decisiones |
|---|---:|---|
| P0 | 8 | D-01, D-02, D-07, D-14, D-16, D-18, D-21, D-22 |
| P1 | 12 | D-03, D-04, D-05, D-08, D-09, D-10, D-11, D-12, D-13, D-15, D-17, D-20 |
| P2 | 2 | D-06, D-19 |

D-07 está incluida en P0 por su carácter estructural, pero ya fue aprobada previamente.

## 4. Bloqueos principales

### P0 — No aprobar el modelo de datos sin resolver

- **D-01:** define rutas, resolución de tenant, cookies y enlaces públicos.
- **D-02:** define holds, expiración y concurrencia de agenda.
- **D-07:** identidad de lealtad ya aprobada; debe reflejarse correctamente.
- **D-14:** separa identidad global de cliente operativo y evita unicidad por teléfono.
- **D-16:** decide si walk-ins viven en `appointments` o en una tabla separada.
- **D-18:** fija moneda, impuestos y unidades menores.
- **D-21:** fija una venta por cita.
- **D-22:** fija comisión por ítem de cita.

### P1 — Bloquean módulos específicos

Comisiones (D-04, D-05), lealtad (D-08), promociones (D-09), suscripciones (D-10, D-11, D-12), soporte (D-13), portal de cliente (D-15), precios por sucursal (D-17) y privacidad (D-20).

### P2 — Pueden esperar

Propinas (D-06) y canales adicionales de notificación (D-19) no bloquean el MVP.

## 5. Recomendaciones principales

1. **URL:** ruta por slug con `tenant_id`/`public_id` permanente, alias y redirect; dominios después.
2. **Agenda:** hold de 10 minutos configurable, sin depósito en MVP, con expiración por job.
3. **Clientes:** el teléfono no es identificador universal; email único solo para cuenta; fusión auditada por tenant.
4. **Walk-ins:** unificar en `appointments` con `origin=walk_in` y cola.
5. **Ventas:** una venta por cita en MVP; ventas sin cita permitidas.
6. **Comisiones:** base neta por servicio, snapshot obligatorio, redondeo mitad hacia arriba y origen en `appointment_item`.
7. **Lealtad:** tarjeta única aprobada, cuentas por programa, devengo híbrido, vigencia default de 12 meses y `floor`.
8. **Promociones:** sin apilamiento por defecto, máximo una promoción más un cupón y ledger de canjes.
9. **Planes:** límites duros estructurales y blandos de actividad, sin cobro automático en MVP.
10. **Cobro:** sin prorrateo en MVP; cambios al siguiente periodo.
11. **Impago:** 7 días de gracia, luego solo lectura, sin borrado automático.
12. **Soporte:** sin impersonación en MVP; acceso excepcional solo lectura, temporal y auditado.
13. **Impuestos:** una moneda por tenant, campos desglosados e impuesto 0 en MVP.
14. **Notificaciones:** email transaccional primero; marketing con consentimiento separado.
15. **Privacidad:** conservar finanzas/auditoría, anonimizar PII y bloquear por legal hold.

## 6. Riesgos críticos

1. **Fuga entre tenants** por consultas sin contexto o FKs insuficientes.
2. **Doble reserva** por ausencia de bloqueo y transacción.
3. **Doble cobro o doble comisión** por falta de unicidad por cita/ítem.
4. **Doble canje de cupón** por confiar en un contador mutable.
5. **Comisión histórica alterada** por no congelar regla, base y monto.
6. **Pasivo de lealtad sin control** por vencimiento no representado.
7. **Acceso de soporte sin control** si se habilita impersonación sin auditoría.
8. **PII expuesta** en logs, notificaciones o exportaciones.
9. **Impuesto/moneda mal modelados** si se activan sin snapshot.
10. **Cambio de slug** sin alias ni redirect.

Las mitigaciones están en `03-contradicciones-y-riesgos.md`.

## 7. Contradicciones que requieren corrección antes de implementar

- `appointment_items.barber_id` y bloqueo deben ser nullable para walk-ins pendientes.
- `commission_rules` necesita claves de alcance para unicidad con NULL.
- `sale_promotions` y `coupons.used_count` necesitan ledger/transacción, no solo unicidad y contador.
- `loyalty_ledger_entries` necesita estrategia de expiración FIFO.
- `plan_features` necesita unidad y tipo de enforcement.
- `support_sessions` no existe; si se aprueba soporte, debe diseñarse.
- `customers` necesita detección y fusión de duplicados.
- `appointments` necesita snapshot de política de cancelación.
- `subscription_plan_changes` no soporta prorrateo.
- `sale_items.appointment_item_id` necesita unicidad si se confirma una línea por ítem.

No se corrigieron los documentos de Fase 0.6; se deja constancia para la siguiente decisión.

## 8. Archivos creados

Exactamente cinco archivos en `docs/fase-0.6.1/`:

1. `01-matriz-decisiones.md`
2. `02-analisis-detallado.md`
3. `03-contradicciones-y-riesgos.md`
4. `04-propuesta-de-resolucion.md`
5. `05-informe-ejecutivo.md`

## 9. Confirmación de alcance

- No se modificó código.
- No se crearon migraciones, modelos, controladores, tablas ni bases de datos.
- No se ejecutaron migraciones.
- No se instalaron dependencias.
- No se modificaron documentos de Fase 0.6 ni de Fase 0.5.
- No se crearon ADR definitivos.
- Ninguna propuesta de esta fase se marca como aprobada.

## 10. Siguiente paso

El propietario debe revisar `01-matriz-decisiones.md` y `04-propuesta-de-resolucion.md`, y responder APROBAR / MODIFICAR / RECHAZAR para cada decisión.

Orden recomendado:

1. Cerrar el paquete P0.
2. Validar D-18 con criterio fiscal y D-20 con criterio legal.
3. Aprobar D-04, D-05 y D-08 antes de comisiones/lealtad.
4. Convertir únicamente las decisiones aprobadas en ADR.
5. No iniciar Fase 0.7 ni implementación hasta recibir aprobación explícita.
