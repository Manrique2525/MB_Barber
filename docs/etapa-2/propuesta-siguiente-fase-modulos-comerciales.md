# Propuesta técnica — Siguiente fase módulos comerciales

## Base actual (observada)
- Laravel 13 + Inertia React + MySQL, multi-tenant por `tenant_id` con `BelongsToTenant`, `TenantContext`, policies por permiso, rutas `/app/{tenantSlug}/...`, auditoría `audit_logs`, catálogo de permisos y roles Owner/Admin/Staff.
- Módulos existentes: tenants/slugs, memberships/roles/perms, branches, customers, services, barbers, settings, audit. Pruebas focalizadas en BD testing 3307.

## Orden recomendado
1. **Agenda y reservaciones** (núcleo operativo; depende de branches/services/barbers/customers).
2. **Walk-in y gestión de turnos** (extiende agenda con cola misma jornada).
3. **Punto de venta y pagos parciales** (depende de citas/turnos/servicios; requiere caja/pagos).
4. **Comisiones** (depende de ventas/servicios/barberos liquidados).
5. **Lealtad y promociones** (depende de clientes/ventas).
6. **Reportes operativos y financieros** (depende de datos consolidados anteriores).

## 1) Agenda y reservaciones
- **Objetivo**: programar citas por tenant/sucursal/barbero/servicio con control de solapamiento.
- **Funcionalidades**: calendario día/semana, crear/editar/cancelar/reprogramar, estado cita, disponibilidad barbero, bloqueo horario, notas.
- **Entidades**: `appointments` (tenant_id, branch_id, barber_id, customer_id, start_at, end_at, status, source, notes, public_id, totals snapshot), `appointment_service` (appointment_id, service_id, price_minor, duration_minutes), `barber_schedules`/`barber_time_off` (fase mínima).
- **Permisos**: `appointments.view/create/update/cancel/manage`. Policies + tenant scope.
- **Reglas**: no solapar barbero/sucursal; validar pertenencia tenant de FK; duración desde servicios; zona horaria tenant; auditoría de cambios.
- **Criterios aceptación**: crear cita válida, impedir solape, impedir cross-tenant FKs, cancelar/reprogramar con auditoría, pruebas feature + aislamiento.

## 2) Walk-in y gestión de turnos
- **Objetivo**: cola presencial sin reserva previa.
- **Funcionalidades**: ticket turno, estado (waiting/in_service/done/cancelled/no_show), asignación barbero, orden por llegada/prioridad.
- **Entidades**: `queue_tickets` (tenant_id, branch_id, customer_id nullable, barber_id nullable, service_id nullable, status, queued_at, started_at, finished_at, public_id).
- **Permisos**: `queue.view/create/update/manage`.
- **Reglas**: transición de estados válida; no cerrar sin resultado; integración opcional con cita convertida.
- **Criterios**: crear turno, asignar barbero, transiciones válidas, aislamiento tenant.

## 3) Punto de venta y pagos parciales
- **Objetivo**: cobrar servicios/productos, anticipos y pagos parciales.
- **Funcionalidades**: ticket/venta, líneas, descuentos/impuestos, pagos múltiples, saldo pendiente, cierre.
- **Entidades**: `sales`, `sale_items`, `payments` (tenant_id, sale_id, amount_minor, method, paid_at, reference, status), `cash_sessions` opcional.
- **Permisos**: `sales.view/create/update/void`, `payments.create/refund`.
- **Reglas**: dinero en minor units; suma pagos <= total o saldo controlado; no editar venta cerrada sin permiso/auditoría; idempotencia pagos.
- **Criterios**: venta con pago parcial, saldo correcto, no cross-tenant, auditoría, pruebas de concurrencia básica.

## 4) Comisiones
- **Objetivo**: calcular y liquidar comisiones por barbero/servicio/venta.
- **Funcionalidades**: reglas por servicio/barbero, cálculo por venta pagada, periodo de liquidación, ajuste manual auditado.
- **Entidades**: `commission_rules`, `commission_entries`, `commission_settlements`.
- **Permisos**: `commissions.view/manage/settle`.
- **Reglas**: calcular sobre montos pagados/netos definidos; no duplicar por misma venta; liquidación inmutable con ajustes compensatorios.
- **Criterios**: regla aplicada correctamente, liquidación reproducible, auditoría.

## 5) Lealtad y promociones
- **Objetivo**: retención de clientes con puntos/promociones.
- **Funcionalidades**: acumulación puntos, canje, cupones/promos por vigencia/uso.
- **Entidades**: `loyalty_accounts`, `loyalty_movements`, `promotions`, `promotion_redemptions`.
- **Permisos**: `loyalty.view/manage`, `promotions.view/manage`.
- **Reglas**: no saldo negativo; vencimiento; límite de uso; no aplicar promo incompatible.
- **Criterios**: acumular/canjear, promo válida/rechazada, aislamiento tenant.

## 6) Reportes operativos y financieros
- **Objetivo**: visibilidad de operación y finanzas.
- **Funcionalidades**: ventas, citas, ocupación barberos, comisiones, cartera/saldos, filtros por fecha/sucursal.
- **Entidades**: principalmente vistas/queries agregadas; tablas resumen opcionales solo si performance lo exige.
- **Permisos**: `reports.view/financial.view`.
- **Reglas**: datos por tenant, filtros seguros, exportes sin PII sensible innecesaria.
- **Criterios**: métricas coinciden con transacciones fuente, control de acceso.

## Dependencias transversales
- Migraciones seguras y reversibles; FKs compuestas tenant donde aplique; `public_id` en recursos expuestos.
- FormRequests, Policies, TenantContext, AuditLogger en toda mutación.
- Pruebas feature de RBAC/aislamiento/validación en BD testing 3307; no tocar 3310 integración con RefreshDatabase.
- No iniciar implementación comercial hasta cerrar pendientes críticos de 2.9.5.