# Fase 0.6 — Decisiones pendientes y riesgos

## 1. Uso de este documento

Las decisiones de este documento **no están aprobadas**. Cada una bloquea el módulo indicado hasta que el propietario del producto decida. La implementación no debe elegir “la opción más fácil” de forma silenciosa.

Estados:

- **Abierta:** requiere decisión.
- **Recomendada:** existe una recomendación técnica, pero falta aprobación.
- **Aprobada:** decisión de producto ya existente.
- **Diferida:** no se implementa en el MVP.

## 2. Registro de decisiones abiertas

### D-01 — Identificación del tenant en la URL

**Estado:** Abierta
**Módulo afectado:** tenancy, rutas, autenticación, reservación pública
**Pregunta:** ¿El tenant se identifica por ruta (`/app/{slug}`), subdominio (`barberia.mb-barber.com`) o dominio propio?

| Alternativa | Ventaja | Desventaja |
|---|---|---|
| Ruta por slug | Simple, rápido, fácil de depurar | URLs largas; marca menos personalizada |
| Subdominio | Aislamiento visual; cookies más claras | Requiere DNS wildcard y certificados |
| Dominio propio | Imagen profesional | Complejidad operativa y de TLS |
| Mixto | Ruta en MVP, dominio después | Requiere diseño de resolución estable |

**Recomendación:** ruta por slug en MVP, con resolución de tenant desacoplada para añadir subdominios/dominios después.
**Impacto si no se decide:** no se pueden definir rutas, cookies ni enlaces públicos.

### D-02 — Política de reservaciones pendientes

**Estado:** Abierta
**Módulo afectado:** agenda, pagos
**Pregunta:** ¿Una reservación pendiente bloquea el horario? ¿Por cuánto tiempo? ¿Requiere depósito?

Alternativas: solo confirmadas bloquean; hold corto; hold solo con depósito; pendiente no bloquea.

**Recomendación:** si hay reservación pública, usar hold corto con expiración y job; si no, confirmación inmediata.
**Impacto:** doble reservación, abandono de carrito, experiencia del cliente y carga de jobs.

### D-03 — Cancelación y no-show

**Estado:** Abierta
**Módulo afectado:** agenda, pagos, lealtad
**Pregunta:** ¿Qué ventana de cancelación existe? ¿Hay penalización? ¿Se devuelve el anticipo? ¿Se cobra no-show? ¿Se afectan puntos?

**Aprobado:** no bloqueo permanente automático por una sola inasistencia.
**Recomendación:** registrar no-show; permitir política configurable de depósito futuro; no bloquear automáticamente sin revisión.
**Impacto:** reembolsos, ingresos, disputas y pasivo de lealtad.

### D-04 — Base de comisión

**Estado:** Abierta
**Módulo afectado:** comisiones, pagos
**Pregunta:** ¿La comisión se calcula sobre precio bruto, neto de descuentos, monto cobrado o monto neto de devoluciones?

**Recomendación:** hacerlo configurable por regla y congelar la base usada.
**Impacto:** nómina, confianza del barbero y conciliación.

### D-05 — Redondeo de comisiones y puntos

**Estado:** Abierta
**Módulo afectado:** comisiones, lealtad
**Pregunta:** ¿Se redondea hacia abajo, hacia arriba o al más cercano? ¿En qué momento?

**Recomendación:** aritmética entera, política única documentada y tests.
**Impacto:** diferencias de centavos acumuladas y reclamos.

### D-06 — Propinas

**Estado:** Diferida / Abierta
**Módulo afectado:** pagos, comisiones
**Pregunta:** ¿Se admiten propinas? ¿Van al barbero completo, se comparten o se excluyen de comisión?

No se deben mezclar con el precio del servicio sin decisión.

### D-07 — Tarjeta de lealtad única

**Estado:** Recomendada
**Módulo afectado:** lealtad
**Pregunta:** ¿Una tarjeta por cliente y tenant, con varias cuentas de programa, o una tarjeta por programa?

**Recomendación:** una tarjeta por cliente/tenant y una cuenta por programa.
**Impacto:** UX del QR, modelo de saldos y canjes.

### D-08 — Base y vencimiento de lealtad

**Estado:** Abierta
**Módulo afectado:** lealtad
**Pregunta:** ¿Se acumula por monto pagado, neto, visita o híbrido? ¿Los puntos vencen? ¿Por antigüedad o inactividad?

**Impacto:** pasivo contable, expiración, reportes y satisfacción.

### D-09 — Apilamiento de promociones

**Estado:** Abierta
**Módulo afectado:** promociones, ventas
**Pregunta:** ¿Se pueden combinar promociones? ¿Con lealtad? ¿Con cupones? ¿Quién autoriza excepciones?

**Recomendación:** `stackable` explícito, límites y permisos; no combinaciones implícitas.
**Impacto:** precio final, margen y abuso.

### D-10 — Límites de planes y exceso

**Estado:** Abierta
**Módulo afectado:** suscripciones, tenants
**Pregunta:** ¿Qué pasa al exceder sucursales, usuarios, citas o programas? ¿Bloqueo, aviso, cobro o reducción?

**Recomendación:** límites duros estructurales y blandos de actividad con aviso, hasta aprobar facturación por uso.
**Impacto:** ventas, experiencia y cobro.

### D-11 — Prorrateo y cambios de plan

**Estado:** Abierta
**Módulo afectado:** suscripciones
**Pregunta:** ¿Se prorratea al subir/bajar de plan? ¿Se cobra inmediato o en renovación? ¿Hay crédito?

**Impacto:** facturación, ingresos y conciliación.

### D-12 — Gracia, suspensión y datos por impago

**Estado:** Abierta
**Módulo afectado:** suscripciones, tenancy
**Pregunta:** ¿Cuántos días de gracia? ¿La suspensión es solo lectura? ¿Se eliminan datos? ¿Se exportan?

**Recomendación:** no eliminar datos automáticamente sin política de retención aprobada.
**Impacto:** continuidad, legal y experiencia.

### D-13 — Soporte e impersonación del Super Admin

**Estado:** Abierta
**Módulo afectado:** plataforma, seguridad
**Pregunta:** ¿El Super Admin puede entrar a un tenant? ¿Solo lectura? ¿Con consentimiento? ¿Con auditoría?

**Recomendación:** sin impersonación en MVP; si se aprueba, modo soporte explícito, temporal, auditado y preferentemente solo lectura.
**Impacto:** confianza, privacidad y riesgo de abuso.

### D-14 — Identidad y duplicados de clientes

**Estado:** Abierta
**Módulo afectado:** clientes
**Pregunta:** ¿El teléfono es único por tenant? ¿Qué pasa con teléfonos compartidos? ¿Email único global?

**Recomendación:** email global único; teléfono normalizado indexado, no único hasta definir política; detectar duplicados y permitir revisión.
**Impacto:** reservas duplicadas, lealtad y privacidad.

### D-15 — Cuenta de cliente y multi-tenant

**Estado:** Abierta
**Módulo afectado:** portal de cliente, lealtad
**Pregunta:** ¿Un cliente puede tener perfil en varias barberías con la misma cuenta? ¿Puede ver todos sus perfiles?

**Recomendación:** sí, con perfiles separados por tenant y selección explícita; nunca mezclar datos.
**Impacto:** UX, privacidad y soporte.

### D-16 — Walk-ins unificados

**Estado:** Recomendada
**Módulo afectado:** agenda, ventas
**Pregunta:** ¿Se aprueba modelar walk-ins como `appointments` con `origin = walk_in` en lugar de una tabla separada?

**Impacto:** simplifica historial, ventas y comisiones; cambia la expectativa de “entidad walk-in”.
**Recomendación:** aprobar la unificación.

### D-17 — Precios y servicios por sucursal

**Estado:** Abierta
**Módulo afectado:** catálogo, ventas
**Pregunta:** ¿Un servicio puede tener precio/duración distinta por sucursal? ¿Se permite desactivarlo por sucursal?

**Recomendación:** sí, con `branch_services` y override auditado.
**Impacto:** complejidad de catálogo y reportes.

### D-18 — Impuestos y moneda

**Estado:** Abierta
**Módulo afectado:** ventas, planes
**Pregunta:** ¿Se manejan impuestos? ¿Precio incluye impuesto? ¿Multi-moneda?

**Recomendación:** MVP sin impuestos simulados (`tax_minor = 0`) y una moneda por tenant; definir antes de facturación.
**Impacto:** cumplimiento y cálculo.

### D-19 — Canales de notificación

**Estado:** Abierta
**Módulo afectado:** comunicación
**Pregunta:** ¿Email, SMS, WhatsApp, push? ¿Qué proveedor? ¿Qué eventos son transaccionales?

**Recomendación:** iniciar con email transaccional y preferencias; añadir canales con aprobación.
**Impacto:** costo, consentimiento y operación.

### D-20 — Retención y eliminación de PII

**Estado:** Abierta
**Módulo afectado:** clientes, auditoría, finanzas
**Pregunta:** ¿Cuánto tiempo se conservan datos? ¿Qué se anonimiza? ¿Qué se conserva por obligación financiera?

**Recomendación:** asesoría legal; conservar finanzas/auditoría y anonimizar PII cuando sea legal.
**Impacto:** cumplimiento y confianza.

### D-21 — Una venta por cita en el MVP

**Estado:** Recomendada
**Módulo afectado:** ventas, pagos, comisiones
**Pregunta:** ¿Se aprueba una relación 1:0..1 entre cita y venta, con `UNIQUE (tenant_id, appointment_id)`?

**Recomendación:** sí para el MVP; ventas adicionales por cita quedan fuera de alcance.
**Impacto:** evita duplicar cobros y comisiones; simplifica conciliación y pruebas.

### D-22 — Fuente de la comisión

**Estado:** Recomendada
**Módulo afectado:** comisiones
**Pregunta:** ¿La comisión se genera por `appointment_item` (servicio ejecutado) o por `sale_item` (línea cobrada)?

**Recomendación:** por `appointment_item`, con snapshot del monto y regla; la venta solo aporta el contexto financiero.
**Impacto:** servicios incluidos, cortesías o descuentos no distorsionan la comisión sin una regla explícita.

## 3. Decisiones aprobadas que deben registrarse como ADR

Estas decisiones ya están dadas y no se deben cambiar sin aprobación explícita:

1. SaaS multi-tenant con base compartida.
2. Multi-sucursal por barbería.
3. Super Admin separado.
4. Roles y permisos adaptables.
5. Reservaciones de clientes, personal y walk-ins.
6. Historial, cancelación, reprogramación, no-show.
7. No bloqueo permanente automático por una inasistencia.
8. Reservación como invitado; cuenta opcional.
9. Cuenta obligatoria para lealtad.
10. Consentimiento de marketing separado.
11. Servicios, precios, duraciones y barberos configurables.
12. Comisiones configurables, priorizadas y congeladas.
13. Cobro único predeterminado con anticipos/parciales.
14. Programas de lealtad múltiples, tarjeta opaca y ledger inmutable.
15. Planes versionados con alcance de cambio registrado.

## 4. Riesgos residuales

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| Fuga entre tenants por error de consulta | Media | Crítico | Contexto, FKs, policies, pruebas negativas |
| Doble reservación concurrente | Media | Alto | Bloqueo por barbero/día y transacción |
| Pago duplicado | Media | Alto | Idempotencia y unique |
| Comisión histórica alterada | Media | Alto | Snapshot e inmutabilidad |
| Canje duplicado | Media | Alto | Ledger y bloqueo |
| Plan histórico sobrescrito | Baja/Media | Alto | Versiones inmutables |
| Elevación a Super Admin | Baja | Crítico | Plano separado y MFA |
| PII expuesta en logs/exports | Media | Crítico | Redacción, permisos y auditoría |
| Migración a MySQL 8.4 incompleta | Alta | Medio | Pruebas en 8.4 antes de producción |
| Deuda por reglas pendientes | Alta | Medio | ADR y bloqueo de módulos |
| Complejidad excesiva temprana | Media | Medio | MVP y patrones justificados |
| Crecimiento sin CI | Media | Medio | Pipeline obligatorio |

## 5. Preguntas para el propietario del producto

1. ¿La reservación pública debe confirmar al instante o requerir depósito?
2. ¿Qué política de cancelación y no-show se comunicará al cliente?
3. ¿La comisión se paga sobre lo cobrado o sobre el precio del servicio?
4. ¿Las propinas existen y cómo se reparten?
5. ¿La tarjeta de lealtad es una por barbería o una por programa?
6. ¿Los puntos vencen? ¿Con qué regla?
7. ¿Se pueden combinar promociones y cupones?
8. ¿Qué límites exactos tendrá cada plan y qué pasa al excederlos?
9. ¿Se prorratean los cambios de plan?
10. ¿El Super Admin puede impersonar barberías?
11. ¿El teléfono del cliente debe ser único por barbería?
12. ¿Un cliente puede ver sus perfiles de varias barberías?
13. ¿Se admiten precios por sucursal?
14. ¿Se manejan impuestos y multi-moneda?
15. ¿Qué canales de notificación se habilitan primero?
16. ¿Qué retención y eliminación de PII se aplicará?
17. ¿Cuál es el MVP comercial mínimo que se quiere vender?
18. ¿Se aprueba el modelo unificado de walk-ins?
19. ¿Se aprueba la ruta por slug para el MVP?
20. ¿Se aprueba el uso de dinero en unidades menores y tasas en puntos base?

## 6. Criterio para pasar a implementación

No se debe iniciar el módulo afectado hasta que:

- la decisión esté aprobada y registrada;
- exista una ADR;
- el modelo de datos y las pruebas negativas estén revisados;
- MySQL 8.4 LTS esté disponible para integración;
- el alcance del MVP esté acordado;
- la arquitectura de esta fase esté aprobada explícitamente.

## 7. Clasificación de la fase

**B — ARQUITECTURA LISTA CON CONDICIONES**

La arquitectura está documentada y es coherente para los fundamentos, pero las decisiones de producto y operación anteriores deben resolverse antes de implementar reservaciones avanzadas, comisiones, lealtad, suscripciones y soporte de plataforma.

No se declara la arquitectura aprobada. Se requiere revisión y aprobación explícita antes de programar.
