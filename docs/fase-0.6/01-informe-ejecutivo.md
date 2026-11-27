# Fase 0.6 — Informe ejecutivo

**Proyecto:** MB Barber
**Fase:** arquitectura funcional, modelo de dominio y diseño multi-tenant
**Fecha:** 14 de noviembre de 2026
**Alcance:** análisis y documentación; sin implementación
**Clasificación:** **B — ARQUITECTURA LISTA CON CONDICIONES**

## 1. Resumen de arquitectura

MB Barber se diseña como un **monolito modular Laravel 13** con base de datos compartida y discriminador de tenant. Cada barbería es un tenant; cada tenant puede tener varias sucursales. Todos los registros operativos llevan `tenant_id` y, cuando corresponde, `branch_id`.

La seguridad no depende de un único global scope. Se propone defensa en profundidad:

1. resolución de contexto de tenant en el servidor;
2. políticas y permisos por acción y sucursal;
3. consultas explícitamente filtradas;
4. claves foráneas compuestas que impiden relaciones entre tenants;
5. identificadores públicos opacos para exposición externa;
6. jobs, caché, archivos y exportaciones con contexto obligatorio;
7. auditoría y pruebas negativas de aislamiento.

La identidad global vive en `users`; la pertenencia a una barbería vive en `tenant_memberships`; los clientes son registros del tenant en `customers` y pueden enlazarse opcionalmente a una cuenta global. Los roles son del tenant, los permisos son un catálogo global y las asignaciones pueden limitarse a una sucursal. El Super Admin opera en un plano separado.

Se propone unificar reservaciones y walk-ins en `appointments` con distinto origen y ciclo operativo; esta unificación requiere aprobación. Los movimientos financieros, de comisiones y de lealtad son registros históricos inmutables; los errores se corrigen con movimientos compensatorios.

## 2. Decisiones aprobadas respetadas

- Multi-tenancy con base de datos compartida.
- Una barbería puede tener una o varias sucursales.
- Aislamiento de datos por barbería.
- Super Admin separado de la operación ordinaria.
- Propietarios, barberos, roles y permisos adaptables.
- Reservaciones de clientes, personal, walk-ins, cancelaciones, reprogramaciones, asistencia y no-show.
- No bloqueo automático permanente por una sola inasistencia.
- Reservaciones como invitado y cuenta opcional para clientes.
- Cuenta obligatoria únicamente para lealtad.
- Separación entre consentimiento de marketing y notificaciones transaccionales.
- Servicios, precios, duraciones, barberos, disponibilidad y sucursales configurables.
- Comisiones configurables con prioridad y congelación histórica.
- Cobro único predeterminado, con anticipos y pagos parciales.
- Programas de lealtad múltiples por barbería, tarjeta virtual con identificador opaco y ledger inmutable.
- Planes versionados con alcance de aplicación registrado.
- Super Admin con gestión de planes, límites, suscripciones e historial.

## 3. Hallazgos principales

1. **El tenant correcto es la barbería, no la sucursal.** La sucursal es una unidad operativa del tenant y no debe convertirse en un segundo nivel de aislamiento informal.
2. **Los usuarios deben ser globales y las pertenencias locales.** Un usuario puede pertenecer a más de una barbería sin compartir roles ni datos operativos.
3. **Los clientes no deben ser una tabla global.** El perfil del cliente es del tenant; la cuenta global solo identifica a la persona. Esto evita filtraciones entre barberías.
4. **El rol “Cliente” no pertenece al RBAC del personal.** El cliente es un actor de portal con políticas propias; no debe poder recibir permisos internos.
5. **Los walk-ins no necesitan una tabla paralela de reservaciones.** Un `appointment` con origen `walk_in` y sin horario planificado evita duplicar estados, historial, ventas y comisiones.
6. **MySQL no ofrece restricciones de exclusión por rango.** La prevención de doble reservación requiere transacción, bloqueo por barbero/día y consulta de solapamiento; una restricción única no resuelve el problema.
7. **Las reglas de comisión deben congelarse en la operación.** La entrada de comisión debe guardar la regla aplicada, su versión, la base y el resultado; no debe recalcularse con reglas futuras.
8. **Los planes deben ser versiones inmutables.** Las suscripciones deben apuntar a una versión concreta y los cambios deben registrar si aplican de inmediato o en renovación.
9. **La lealtad necesita un ledger, no solo un saldo.** El saldo es una proyección; la fuente de verdad son movimientos inmutables con idempotencia y reversos compensatorios.
10. **El importe monetario no debe usar punto flotante.** Se propone dinero en unidades menores enteras y tasas en puntos base.
11. **La instancia MySQL actual no es el destino final.** MySQL 8.0.46 está fuera de soporte; la arquitectura asume MySQL 8.4 LTS.
12. **La autorización del frontend no es seguridad.** Ocultar acciones en React es solo experiencia de usuario; el backend debe denegar siempre.

## 4. Contradicciones y ambigüedades detectadas

| Tema | Situación detectada | Propuesta |
|---|---|---|
| Walk-ins | Se listan como entidad separada, pero comparten estados, ventas y comisiones con las reservaciones | Unificar en `appointments` con `origin = walk_in` |
| Tarjeta única | “Una tarjeta por cliente” coexiste con múltiples programas por barbería | Una tarjeta por cliente y tenant; varias cuentas de programa dentro de la tarjeta |
| Rol Cliente | Aparece en la lista de roles, pero no es personal interno | Tratarlo como actor de portal, no como rol tenant |
| Identidad del cliente | Cuenta opcional, invitado y aislamiento por tenant | `users` global + `customers` por tenant + `user_id` opcional |
| Super Admin | “No administra operaciones” puede chocar con soporte real | Sin acceso operativo por defecto; modo soporte auditado solo si se aprueba |
| Cobro único | Es el valor predeterminado, pero se admiten anticipos y parciales | El modelo soporta ambos; la UI y la política definen el valor inicial |
| Comisiones | Se pide prioridad y congelamiento, pero no la base de cálculo | Dejar la base como decisión pendiente y guardar la utilizada |
| Límites de planes | No se define si el exceso bloquea, avisa o cobra | Modelar política configurable; aprobar comportamiento comercial |
| MySQL | El destino es 8.4 LTS, pero la máquina tiene 8.0.46 | No implementar persistencia real hasta migrar o aprobar entorno |
| Notificaciones | Marketing y transaccional deben separarse, pero no hay canales aprobados | Modelar consentimiento y preferencias por canal; definir canales después |

## 5. Riesgos críticos

| Riesgo | Impacto | Control propuesto |
|---|---|---|
| IDOR entre tenants | Exposición de datos de otra barbería | Contexto de tenant, rutas con ULID, policies, consultas filtradas y pruebas negativas |
| Relaciones cruzadas | Un servicio de un tenant usado por una cita de otro | FKs compuestas `(tenant_id, id)` y validación de pertenencia |
| Job sin tenant | Procesamiento o notificación de datos ajenos | Payload con `tenant_id`, middleware que reconstruye contexto y falla cerrado |
| Caché compartida | Datos de un tenant servidos a otro | Claves con tenant y prohibición de datos operativos en claves globales |
| Archivos públicos | Acceso a documentos de otra barbería | Disco privado, prefijo por tenant, URLs firmadas y policies |
| Doble reservación | Dos clientes en el mismo barbero y horario | Transacción, bloqueo por barbero/día y consulta de solapamiento |
| Pago duplicado | Cobro doble o comisión doble | Idempotency keys, transacciones y restricciones únicas |
| Canje duplicado | Puntos gastados dos veces | Ledger idempotente, bloqueo de cuenta y movimiento compensatorio |
| Comisión histórica alterada | Nómina incorrecta | Snapshot de regla y entradas inmutables |
| Plan histórico sobrescrito | Suscripciones con condiciones falsas | Versiones inmutables y referencia explícita |
| Elevación a Super Admin | Toma de control de la plataforma | Plano separado, MFA, auditoría y ausencia de endpoint tenant |
| PII filtrada | Daño legal y reputacional | Minimización, cifrado/control de acceso, retención y auditoría |

## 6. Decisiones que requieren aprobación

Antes de implementar los dominios afectados se deben resolver, como mínimo:

1. identificación de tenant por ruta, subdominio o dominio propio;
2. política de reservaciones pendientes y depósitos;
3. cancelación, no-show y cobros asociados;
4. base de cálculo de comisiones y tratamiento de propinas;
5. alcance exacto de la tarjeta de lealtad y reglas de redondeo/vencimiento;
6. límites de planes y comportamiento al excederlos;
7. soporte o impersonación del Super Admin;
8. unicidad de teléfono/email de clientes;
9. precios por sucursal, impuestos y multi-moneda;
10. retención y eliminación de datos personales;
11. canales de notificación;
12. adopción del modelo unificado de walk-ins.

El detalle de alternativas e impactos está en `10-decisiones-pendientes-y-riesgos.md`.

## 7. Entidades principales

- Plataforma: `tenants`, `branches`, `plans`, `plan_versions`, `plan_features`, `subscriptions`, `platform_admins`.
- Identidad: `users`, `tenant_memberships`, `roles`, `permissions`, `role_permissions`, `role_assignments`.
- Operación: `service_categories`, `services`, `barbers`, `barber_branches`, `barber_services`, `branch_hours`, `barber_availability_rules`, `barber_unavailability`.
- Agenda: `appointments`, `appointment_items`, `appointment_status_history`, `appointment_changes`.
- Clientes: `customers`, `customer_consents`.
- Finanzas: `sales`, `sale_items`, `payments`, `payment_refunds`, `sale_adjustments`, `commission_rules`, `commission_entries`, `commission_settlements`.
- Lealtad: `loyalty_programs`, `loyalty_program_versions`, `loyalty_cards`, `loyalty_accounts`, `loyalty_ledger_entries`, `loyalty_rewards`, `loyalty_redemptions`, `promotions`, `coupons`, `sale_promotions`.
- Comunicación: `notification_templates`, `notification_preferences`, `notification_deliveries`.
- Control: `audit_logs`, `platform_audit_logs`, `idempotency_keys`, `files`.

## 8. Estrategia multi-tenant

La estrategia es **shared database + tenant_id + contexto obligatorio + FKs compuestas + autorización + auditoría**. No se afirma aislamiento absoluto: se afirma que, con los controles definidos y sus pruebas, la manipulación de un ID externo no debe permitir acceder a otro tenant. Los límites y las formas de fuga se detallan en `03-multi-tenancy-y-seguridad.md`.

## 9. Clasificación final

**B — ARQUITECTURA LISTA CON CONDICIONES**

La arquitectura es coherente y suficientemente completa para iniciar la implementación de los fundamentos, pero existen decisiones de producto y operación que deben aprobarse antes de implementar reservaciones, comisiones, lealtad, suscripciones y soporte del Super Admin.

No se declara la arquitectura aprobada por el hecho de haber producido estos documentos.

## 10. Entregables

Se crean exactamente diez documentos en `docs/fase-0.6`:

1. `01-informe-ejecutivo.md`
2. `02-arquitectura-general.md`
3. `03-multi-tenancy-y-seguridad.md`
4. `04-identidad-roles-y-permisos.md`
5. `05-modelo-de-dominio.md`
6. `06-modelo-entidad-relacion.md`
7. `07-reglas-de-negocio.md`
8. `08-diccionario-de-datos.md`
9. `09-estrategia-de-pruebas-e-implementacion.md`
10. `10-decisiones-pendientes-y-riesgos.md`

## 11. Confirmación de alcance

Esta fase no creó migraciones, tablas, modelos de negocio, controladores, APIs, autenticación, roles, multi-tenancy ni funcionalidades. No se modificaron dependencias, configuraciones globales, Herd, PATH, PHP, Composer ni la base de datos. Los documentos de fases anteriores no fueron modificados.

No se debe comenzar a programar hasta recibir aprobación explícita de esta arquitectura.
