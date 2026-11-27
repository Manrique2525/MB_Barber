# Fase 0.6.1 — Propuesta de resolución

## 1. Cómo usar este documento

Cada propuesta está redactada para que el propietario pueda:

- **APROBAR** sin cambios.
- **MODIFICAR** indicando la regla concreta.
- **RECHAZAR** y elegir otra alternativa.

Ninguna propuesta está aprobada. D-07 ya fue aprobada previamente y solo se ratifica.

## 2. Paquete mínimo P0

Para desbloquear la arquitectura deben resolverse primero:

1. `D-01` URL y resolución de tenant.
2. `D-02` holds y reservaciones pendientes.
3. `D-14` identidad y duplicados de clientes.
4. `D-16` walk-ins unificados.
5. `D-18` moneda e impuestos.
6. `D-21` una venta por cita.
7. `D-22` comisión por ítem de cita.

`D-07` ya está aprobada. Sin este paquete no se debe aprobar el modelo de datos.

---

## D-01 — URL y resolución de tenant

**Propuesta P-01.** Aprobar ruta por slug en el MVP:

- Panel: `/app/{tenantSlug}`.
- Reserva pública: `/b/{tenantSlug}`.
- Sucursal: identificador público o slug validado dentro del tenant.
- `tenant_id` y `public_id` son la identidad permanente; el slug es editable.
- Cambio de slug: alias anterior y redirect 301 por al menos 90 días.
- Resolver preparado para host futuro (`tenant_domains`), sin implementarlo aún.
- Recursos internos con ULID; no IDs secuenciales en URL.
- 404 genérico, rate limit y sin exponer estados internos.

**Condiciones:** el slug no se usa como FK ni como identidad legal.
**Depende de:** D-14, D-15.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-02 — Holds y reservaciones pendientes

**Propuesta P-02.** Aprobar:

- Hold de 10 minutos, configurable entre 5 y 20.
- Sin depósito en el MVP.
- Staff confirma de inmediato; cliente público espera confirmación o pago según flujo.
- `hold_expires_at` obligatorio en hold.
- Job idempotente libera holds vencidos.
- Bloqueo por `(tenant, barber, business_date)` y verificación de solapamiento.
- Un hold vencido no bloquea, no genera venta y no cuenta como visita.

**Condiciones:** el hold no reemplaza la confirmación ni crea una venta.
**Depende de:** D-03, D-21.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-03 — Cancelación y no-show

**Propuesta P-03.** Aprobar una política configurable por barbería:

- Ventana default: 24 horas antes.
- Antes del corte: depósito reembolsable.
- Después del corte: depósito retenido solo si fue divulgado.
- No-show fee opcional, previamente aceptado.
- Reprogramación sujeta a disponibilidad y a la misma política.
- No bloquear permanentemente por una inasistencia.
- Reincidencia: revisión manual y posible depósito futuro.
- Guardar snapshot de la política aceptada en la cita.
- Excepciones administrativas con permiso y motivo.

**Condiciones:** no se cobrará una penalización no divulgada.
**Depende de:** D-02, D-04, D-08, D-18.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PARCIAL — el no-show sin bloqueo permanente ya está aprobado.

---

## D-04 — Base de comisión

**Propuesta P-04.** Aprobar como default:

- Base = ingreso neto del servicio después de descuentos y promociones.
- Antes de impuestos y propinas.
- Devoluciones generan ajuste negativo proporcional.
- `base_type` permitido solo `gross`/`net`; default `net`.
- Snapshot obligatorio: regla, base, tasa, monto, fecha y versión.
- No recalcular comisiones históricas.

**Condiciones:** una promoción financiada por la barbería no se compensa con comisión sobre bruto salvo ajuste explícito.
**Depende de:** D-05, D-18, D-21, D-22.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-05 — Redondeo

**Propuesta P-05.** Aprobar:

- Comisión: mitad hacia arriba al centavo, por entrada.
- Puntos: `floor` por transacción, sin fracciones.
- Tasas en puntos base; aritmética entera.
- Reversos usan el mismo redondeo y no recalculan la historia.
- Guardar `rounding_policy` versionada.

**Condiciones:** nunca usar `float` ni redondear por línea si la comisión es por ítem.
**Depende de:** D-04, D-08.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-06 — Propinas

**Propuesta P-06.** Mantener fuera del MVP. Si se aprueban después:

- Monto separado del precio del servicio.
- 100 % al barbero.
- Excluidas de comisión, impuestos y lealtad.
- Ajustes administrativos auditados.
- Sin bolsa compartida salvo decisión expresa.

**Condiciones:** no se mezclarán con la venta de servicios.
**Depende de:** D-04, D-18, D-22.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-07 — Tarjeta de lealtad única

**Propuesta P-07.** Ratificar sin cambios:

- Una tarjeta por cliente y barbería.
- Una cuenta por programa.
- Token opaco; no usar ID interno.
- Ledger separado por cuenta.

**Condiciones:** ya aprobada; no se reabre.
**Depende de:** D-08, D-15, D-20.
**Decisión solicitada:** RATIFICAR (no requiere nueva aprobación).
**Estado:** APROBADA PREVIAMENTE.

---

## D-08 — Lealtad: devengo, vencimiento y redondeo

**Propuesta P-08.** Mantener la base híbrida aprobada y aprobar:

- Devengo al completar y cobrar, nunca al reservar.
- Una visita = un sello, sin importar cuántos servicios.
- Puntos por gasto neto; `floor` por transacción.
- Vigencia default de 12 meses, configurable (0 = sin vencimiento).
- Consumo FIFO.
- Expiración como movimiento compensatorio.
- Sin acumulación en canceladas o no-show.
- Reversos por devolución o corrección.

**Condiciones:** la base híbrida ya está aprobada; solo se decide vigencia y operación.
**Depende de:** D-05, D-07, D-20.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PARCIAL — base híbrida ya aprobada.

---

## D-09 — Promociones y cupones

**Propuesta P-09.** Aprobar:

- Sin apilamiento por defecto.
- Máximo una promoción automática y un cupón por venta.
- `stackable=true` solo con permiso y reglas explícitas.
- Lealtad no se combina con promoción salvo decisión expresa.
- Cada canje se registra en un ledger de cupones.
- Límite global y por cliente con transacción.
- Prevención de doble canje por idempotencia.

**Condiciones:** no se usará `used_count` como única fuente de verdad.
**Depende de:** D-04, D-08, D-21.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-10 — Límites de planes

**Propuesta P-10.** Aprobar:

- Límites duros: sucursales, usuarios activos, programas.
- Límites blandos con aviso: citas o actividad mensual.
- Sin cobro automático de excedentes en MVP.
- Validación en backend.
- `limit_unit` y `enforcement` en el catálogo de features.
- Aviso al 80 % y bloqueo al 100 % solo en límites duros.

**Condiciones:** la actividad no se bloqueará sin aviso previo.
**Depende de:** D-11, D-12.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-11 — Prorrateo y cambios de plan

**Propuesta P-11.** Aprobar:

- Sin prorrateo en MVP.
- Cambios efectivos al siguiente periodo.
- Downgrade al final del periodo.
- Excepción inmediata solo manual, con factura y auditoría.
- Sin crédito automático.

**Condiciones:** se revisará al habilitar cobro recurrente.
**Depende de:** D-10, D-12, D-18.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-12 — Gracia y suspensión

**Propuesta P-12.** Aprobar:

- 7 días de gracia configurables.
- Después: solo lectura para el propietario; escrituras y jobs operativos bloqueados.
- Sin borrado automático de datos.
- Exportación disponible.
- Retención y anonimización según D-20.
- Avisos antes del corte.

**Condiciones:** la suspensión no elimina historial financiero.
**Depende de:** D-10, D-11, D-20.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-13 — Soporte e impersonación

**Propuesta P-13.** Aprobar:

- Sin impersonación en el MVP.
- Soporte solo con logs, métricas y datos agregados.
- Si se habilita acceso excepcional: consentimiento del tenant, MFA, temporal, solo lectura y auditado.
- Prohibido desde soporte: pagos, comisiones, lealtad y cambios de propietario.

**Condiciones:** no se implementará una “puerta trasera” genérica.
**Depende de:** D-20, seguridad de plataforma.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-14 — Identidad y duplicados de clientes

**Propuesta P-14.** Aprobar:

- `users` = identidad global.
- `customers` = perfil operativo por tenant.
- Email único global solo para cuentas.
- Email de cliente indexado, no único.
- Teléfono E.164 indexado, no único.
- Invitado sin `user_id`.
- Detección de duplicados por teléfono, email y nombre.
- Fusión solo dentro del tenant, auditada, preservando citas, ventas y lealtad.
- Nunca fusionar entre tenants.

**Condiciones:** el teléfono no será identificador universal.
**Depende de:** D-15, D-07, D-20.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-15 — Cuenta de cliente multi-tenant

**Propuesta P-15.** Aprobar:

- Una cuenta global.
- Varios perfiles independientes por tenant.
- Selección explícita de barbería en el portal.
- Citas, ventas, lealtad y consentimientos aislados por tenant.
- Sin vista consolidada de datos operativos entre tenants.

**Condiciones:** el portal nunca mezclará datos de dos barberías.
**Depende de:** D-14, D-07, D-19.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-16 — Walk-ins unificados

**Propuesta P-16.** Aprobar:

- Un solo modelo `appointments`.
- `origin = walk_in`.
- Horario planificado nullable.
- `queue_entered_at` y estados de cola.
- Barbero y bloqueo nullable hasta iniciar.
- Venta y comisión por el mismo flujo.
- No crear tabla `walk_ins`.

**Condiciones:** la cola se ordena por llegada y prioridad operativa aprobada.
**Depende de:** D-02, D-21, D-22.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-17 — Precios por sucursal

**Propuesta P-17.** Aprobar:

- Precio y duración base por tenant.
- Override opcional por sucursal.
- Desactivación de servicio por sucursal.
- Snapshot de precio/duración en venta.
- Auditoría del override.

**Condiciones:** no duplicar servicios por sucursal.
**Depende de:** D-18, D-21.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-18 — Moneda e impuestos

**Propuesta P-18.** Aprobar:

- Una moneda por tenant y por transacción.
- Importes en unidades menores enteras.
- `tax_minor`, `tax_rate_bps` y `tax_included` en el modelo.
- Impuesto en 0 en el MVP.
- Snapshot de moneda/impuesto en venta.
- Sin conversión multi-moneda.
- Sin facturación fiscal completa.

**Condiciones:** cualquier activación fiscal requiere validación legal/contable.
**Depende de:** D-04, D-11, D-17.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-19 — Notificaciones

**Propuesta P-19.** Aprobar:

- Email transaccional en MVP.
- Eventos: confirmación, cancelación, reprogramación y recordatorio.
- Marketing solo con consentimiento explícito.
- Preferencias por canal/tema.
- Entregas idempotentes.
- Proveedor abstraído.
- SMS/WhatsApp/push después.

**Condiciones:** marketing y transaccional no comparten consentimiento.
**Depende de:** D-15, D-20, D-12.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-20 — Retención y PII

**Propuesta P-20.** Aprobar el marco, sujeto a revisión legal:

- Conservar finanzas, comisiones, pagos y auditoría.
- Anonimizar PII operativa tras el plazo o solicitud.
- `legal_hold` bloquea eliminación.
- No borrar ledger, pagos, comisiones ni auditoría.
- Exportación antes de anonimizar.
- Plazos exactos validados legalmente.

**Condiciones:** no se hardcodearán plazos sin validación legal.
**Depende de:** D-14, D-15, D-19.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-21 — Una venta por cita

**Propuesta P-21.** Aprobar:

- `UNIQUE (tenant_id, appointment_id)` en `sales`.
- Varias líneas por venta.
- Ventas sin cita permitidas con `appointment_id` nulo.
- Sin ventas adicionales por cita en MVP.
- Comisión ligada al ítem de cita.

**Condiciones:** una cita no puede generar dos ventas.
**Depende de:** D-16, D-22.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## D-22 — Comisión por ítem de cita

**Propuesta P-22.** Aprobar:

- `commission_entries.appointment_item_id` como origen.
- `sale_id` como contexto financiero.
- Snapshot de regla, base y monto.
- Único por ítem de cita y barbero.
- Ajustes por devolución, no recálculo.
- Cortesía: la regla decide si comisiona.

**Condiciones:** no se calculará comisión por total de venta.
**Depende de:** D-04, D-21.
**Decisión solicitada:** APROBAR / MODIFICAR / RECHAZAR.
**Estado:** PENDIENTE DE APROBACIÓN.

---

## 3. Orden sugerido de aprobación

1. Aprobar el paquete P0: D-01, D-02, D-14, D-16, D-18, D-21, D-22.
2. Aprobar D-04, D-05 y D-08 antes de comisiones/lealtad.
3. Aprobar D-09 y D-20 antes de promociones/privacidad.
4. Aprobar D-10, D-11 y D-12 antes de suscripciones.
5. Aprobar D-03, D-13, D-15, D-17 y D-19 según el módulo.
6. Diferir D-06 y D-19 parcialmente si el MVP no los necesita.

## 4. Regla de cierre

Una propuesta solo pasa a ADR cuando el propietario la aprueba de forma explícita. Esta fase no crea ADR ni modifica el modelo.
