# Fase 0.6.1 — Matriz de decisiones

## 1. Alcance y método

Esta matriz revisa las **22 decisiones** registradas en `docs/fase-0.6/10-decisiones-pendientes-y-riesgos.md` y las cruza con los documentos 01 a 09 de la Fase 0.6.

No se modifica ningún documento anterior. Ninguna propuesta de esta fase se marca como aprobada.

**Hallazgo de conteo:** el documento fuente contiene exactamente `D-01` a `D-22`; no hay decisiones faltantes ni adicionales.

## 2. Estados

| Estado | Significado |
|---|---|
| PENDIENTE | Requiere decisión del propietario. |
| PARCIAL | Una parte fue aprobada previamente; queda un subconjunto abierto. |
| APROBADA PREVIAMENTE | Decisión ya dada en el contexto del producto; no se reabre. |

## 3. Matriz completa

| ID | Tema | Prioridad | Recomendación | Alternativas evaluadas | Dependencias | Estado |
|---|---|---|---|---|---|---|
| D-01 | Identidad del tenant en URL | P0 | Ruta por slug en MVP, con resolución desacoplada y soporte futuro de dominios; `tenant_id` interno, slug editable y alias con redirect. | Ruta, subdominio, dominio propio, mixto. | D-14, D-15, rutas, cookies, seguridad. | PENDIENTE |
| D-02 | Reservaciones pendientes y holds | P0 | Hold de 10 minutos configurable (5–20), sin depósito en MVP, expiración por job; staff confirma de inmediato. | Sin hold, hold corto, hold con depósito, aprobación manual. | D-03, D-21, concurrencia. | PENDIENTE |
| D-03 | Cancelación y no-show | P1 | Política configurable por tenant; default 24 h; depósito reembolsable antes del corte; no-show fee opcional y divulgado; sin bloqueo permanente automático. | Sin penalización, ventana configurable, política estricta. | D-02, D-04, D-08, D-18. | PARCIAL |
| D-04 | Base de comisión | P1 | Base default: ingreso neto por servicio después de descuentos y promociones, antes de impuestos y propinas; snapshot obligatorio. | Bruto, neto, cobrado, configurable. | D-05, D-18, D-21, D-22. | PENDIENTE |
| D-05 | Redondeo de comisiones y puntos | P1 | Comisión: mitad hacia arriba al centavo por entrada; puntos: `floor` por transacción; aritmética entera y reversos exactos. | Half-up, half-even, floor, configurable. | D-04, D-08. | PENDIENTE |
| D-06 | Propinas | P2 | Sin propinas en MVP; si se aprueban después: monto separado, 100 % al barbero, excluido de comisión e impuestos, ajustes auditados. | Sin propinas, propina directa, bolsa compartida, propina en venta. | D-04, D-18, D-22. | PENDIENTE |
| D-07 | Tarjeta de lealtad única | P0 | Mantener una tarjeta por cliente/tenant con una cuenta por programa; no reabrir. | Única aprobada, una por programa, sin tarjeta. | D-08, D-15, D-20. | APROBADA PREVIAMENTE |
| D-08 | Base y vencimiento de lealtad | P1 | Mantener acumulación híbrida aprobada; puntos y sellos se devengan al completar/pagar; default 12 meses de vigencia configurable; `floor` por transacción. | Sin vencimiento, antigüedad, inactividad, por campaña. | D-05, D-07, D-20. | PARCIAL |
| D-09 | Apilamiento de promociones | P1 | Sin apilamiento por defecto; una promoción y un cupón como máximo; combinación solo con `stackable=true` y permiso; cupón redimido en ledger. | Sin apilar, apilado explícito, apilado libre. | D-04, D-08, D-21. | PENDIENTE |
| D-10 | Límites de planes y exceso | P1 | Límites duros para recursos estructurales y blandos con aviso para actividad; sin cobro automático de excedentes en MVP. | Bloqueo, aviso, cobro, solo UI, reducción. | D-11, D-12. | APROBADA el 25/11/2026 |
| D-11 | Prorrateo y cambios de plan | P1 | Sin prorrateo en MVP; upgrade/downgrade al siguiente periodo; excepción inmediata solo manual y auditada. | Sin prorrateo, prorrateo completo, crédito proporcional. | D-10, D-12, D-18. | APROBADA el 25/11/2026 |
| D-12 | Gracia, suspensión y datos por impago | P1 | Gracia de 7 días configurable; después, solo lectura; no borrar datos; exportación disponible; retención según D-20. | Corte inmediato, gracia fija, solo lectura, suspensión total. | D-10, D-11, D-20. | APROBADA el 25/11/2026 |
| D-13 | Soporte e impersonación del Super Admin | P1 | Sin impersonación en MVP; soporte excepcional, temporal, auditado y de solo lectura, con consentimiento y MFA. | Impersonación total, solo lectura, sin acceso, soporte iniciado por tenant. | D-20, seguridad de plataforma. | PENDIENTE |
| D-14 | Identidad y duplicados de clientes | P0 | Identidad global separada del perfil operativo; email global único solo para cuentas; teléfono normalizado indexado, no único; detección y fusión auditada. | Teléfono único, email único por tenant, sin unicidad, compuesta. | D-15, D-07, D-20. | PENDIENTE |
| D-15 | Cuenta de cliente y multi-tenant | P1 | Un usuario global puede tener perfiles independientes por tenant; selección explícita; nunca mezclar datos ni consentimientos. | Una cuenta global con perfiles, cuentas separadas, sin portal. | D-14, D-07, D-19. | PENDIENTE |
| D-16 | Walk-ins unificados | P0 | Aprobar `appointments` con `origin=walk_in`, horario nullable y cola por `queue_entered_at`; no crear tabla `walk_ins`. | Tabla separada, unificado, solo cola. | D-02, D-21, D-22. | PENDIENTE |
| D-17 | Precios y servicios por sucursal | P1 | Permitir override de precio/duración por sucursal en `branch_services`, con snapshot en venta y desactivación por sucursal. | Precio global, override, catálogo separado. | D-18, D-21. | PENDIENTE |
| D-18 | Impuestos y moneda | P0 | Una moneda por tenant, montos en unidades menores y campos de impuesto desglosados; impuesto en 0 en MVP; sin conversión multi-moneda. | Sin impuestos, impuesto incluido, desglosado, multi-moneda. | D-04, D-11, D-17. | PENDIENTE |
| D-19 | Canales de notificación | P2 | Email transaccional en MVP; canales adicionales después; consentimiento de marketing separado; entregas idempotentes. | Solo email, email+SMS, WhatsApp, push. | D-15, D-20, D-12. | PENDIENTE |
| D-20 | Retención y eliminación de PII | P1 | Conservar finanzas/auditoría con base legal; anonimizar PII tras retención o solicitud; bloqueo legal; no borrar historial financiero. | Conservar todo, anonimizar, borrar, retención configurable. | D-14, D-15, D-19. | PENDIENTE |
| D-21 | Una venta por cita en MVP | P0 | Una relación 1:0..1 con `UNIQUE (tenant_id, appointment_id)`; varias líneas por venta; ventas no ligadas a cita permitidas. | Una venta, varias ventas, sin relación. | D-16, D-22. | PENDIENTE |
| D-22 | Fuente de la comisión | P0 | Comisión por `appointment_item`, con snapshot de regla, base y monto; la venta aporta contexto financiero. | Por ítem de cita, por ítem de venta, por venta. | D-04, D-21. | PENDIENTE |

Nota de nomenclatura y aprobación posterior: las contradicciones comerciales `C-07` y `C-08` de `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-94` se citan fuera de su fuente como `C-07-S2` y `C-08-S2`. El `C-08` técnico de auditoría platform se cita como `C-08-S0`. `C-07-S2` fue **APROBADA** el 25/11/2026 como contrato conceptual de unidad/enforcement. D-10, D-11 y D-12 fueron **APROBADAS** el 25/11/2026 como paquete con registro individual por el propietario del producto; textos íntegros en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. `C-08-S2` fue **APROBADA** el 26/11/2026 por el propietario del producto; texto aprobado y registro formal en `docs/producto/propuesta-resolucion-c08-s2.md`. Esta nota no autoriza implementación; correspondencia en `docs/producto/separacion-c08-identidad-y-propuestas-s2.md`.

## 4. Distribución de prioridades

| Prioridad | Cantidad | Decisiones |
|---|---:|---|
| P0 | 8 | D-01, D-02, D-07, D-14, D-16, D-18, D-21, D-22 |
| P1 | 12 | D-03, D-04, D-05, D-08, D-09, D-10, D-11, D-12, D-13, D-15, D-17, D-20 |
| P2 | 2 | D-06, D-19 |

**Nota:** D-07 ya estaba aprobada; se incluye en P0 por su carácter estructural, no porque requiera una nueva decisión.

## 5. Dependencias que condicionan el cierre

1. **D-01** condiciona rutas, autenticación, cookies, enlaces públicos y la forma de resolver el tenant.
2. **D-02 + D-16 + D-21** condicionan el ciclo de vida de la cita, la cola y la venta.
3. **D-14 + D-15** condicionan clientes, portal, lealtad y privacidad.
4. **D-04 + D-05 + D-22** condicionan comisiones, nómina y conciliación.
5. **D-18** condiciona ventas, comisiones, planes y comprobantes.
6. **D-10 + D-11 + D-12** condicionan suscripciones y facturación.
7. **D-20** condiciona privacidad, retención, soporte y notificaciones.

## 6. Decisiones que no deben aprobarse en bloque

No conviene aprobar las 22 como paquete único. Primero deben cerrarse los P0; después los P1 del módulo que se implementará; los P2 pueden esperar sin bloquear la arquitectura.

## 7. Estado de esta matriz

Todas las propuestas están **PENDIENTES DE APROBACIÓN**, salvo D-07, que ya fue aprobada previamente. D-03 y D-08 tienen una parte aprobada y otra pendiente.
