# Fase 0.6 — Modelo de dominio

## 1. Convenciones

- Tenant raíz: barbería (`tenants`); sucursal: `branches`.
- Toda entidad operativa tiene `tenant_id` y, cuando aplica, `branch_id`.
- Identificador interno `id`; identificador público `public_id` en entidades expuestas.
- Dinero en unidades menores enteras; tasas en puntos base.
- Tiempos en UTC; la zona de la sucursal se usa para presentación y reglas locales.
- Registros históricos, financieros, de comisión, lealtad y auditoría son append-only.
- Los estados se modelan con enums cerrados.
- Las relaciones entre tablas del mismo tenant usan FKs compuestas.
- No se usan polimorfismos libres para datos financieros críticos.

## 2. Dominio Plataforma SaaS

| Entidad | Propósito | Campos principales | Relaciones |
|---|---|---|---|
| `tenants` | Barbería cliente del SaaS | `public_id`, `slug`, `name`, `status`, `timezone`, `currency`, `locale`, `trial_ends_at` | Tiene branches, memberships, customers, subscriptions, datos operativos |
| `branches` | Sucursal operativa | `public_id`, `tenant_id`, `name`, `code`, `timezone`, `address_*`, `status`, `is_default` | Pertenece a tenant; tiene agenda, caja, horarios, roles con alcance |
| `tenant_settings` | Configuración flexible | `tenant_id`, `key`, `value_json`, `updated_by_user_id` | Pertenece a tenant |
| `plans` | Producto comercial | `public_id`, `key`, `name`, `status` | Tiene versiones |
| `plan_versions` | Versión inmutable de plan | `plan_id`, `version`, `status`, `price_minor`, `currency`, `billing_interval`, `trial_days`, `published_at` | Tiene features; es referenciada por suscripciones y cambios |
| `plan_features` | Beneficio o límite de una versión | `plan_version_id`, `feature_key`, `enabled`, `limit_value`, `overage_policy`, `config_json` | Pertenece a versión |
| `plan_change_applications` | Registra alcance de una publicación | `plan_version_id`, `applied_scope`, `applies_to_all`, `note`, `created_by_user_id` | Referencia versión; puede originar cambios de suscripción |
| `subscriptions` | Contrato vigente de un tenant | `tenant_id`, `plan_version_id`, `status`, `current_period_start/end`, `trial_ends_at`, `grace_ends_at`, `cancel_at_period_end` | Pertenece a tenant; referencia versión; tiene eventos y cambios |
| `subscription_events` | Historial de estados y acciones | `subscription_id`, `event_type`, `from_json`, `to_json`, `created_at` | Pertenece a suscripción |
| `subscription_plan_changes` | Cambio planificado o aplicado por suscripción | `subscription_id`, `from_plan_version_id`, `to_plan_version_id`, `apply_mode`, `effective_at`, `status` | Pertenece a suscripción |
| `platform_admins` | Identidad de plataforma | `user_id`, `role`, `status`, `mfa_required`, `granted_by_user_id` | Usuario global; no tenant |
| `platform_audit_logs` | Auditoría de plataforma | `actor_user_id`, `action`, `entity_type`, `entity_id`, `before_json`, `after_json`, `ip` | No tenant; append-only |

### Decisión de versionado

`plans` es el contenedor estable; `plan_versions` es inmutable después de publicarse. Una suscripción apunta a una versión concreta. Los cambios de beneficios o límites crean una nueva versión y registran su alcance. Nunca se sobrescribe una versión usada históricamente.

### Decisión de suscripción única

Un tenant debe tener una suscripción vigente como máximo. Se propone una columna generada `current_flag` (`1` para la vigente, `NULL` para las demás) con índice único `(tenant_id, current_flag)`. MySQL permite varios `NULL` en un índice único.

## 3. Dominio Identidad y acceso

| Entidad | Propósito | Campos principales | Relaciones |
|---|---|---|---|
| `users` | Identidad global | `public_id`, `name`, `email_normalized`, `password_hash`, `phone_e164`, `locale`, `timezone`, `status` | Tiene memberships, customer profiles, platform admin opcional |
| `tenant_memberships` | Pertenencia a barbería | `tenant_id`, `user_id`, `status`, `default_branch_id`, `joined_at` | Usuario + tenant; recibe roles |
| `roles` | Rol de tenant | `tenant_id`, `key`, `name`, `is_system`, `status` | Tiene permisos; se asigna a memberships |
| `permissions` | Catálogo global de acciones | `key`, `plane`, `module`, `action`, `risk_level` | Se asigna a roles |
| `role_permissions` | Permisos de un rol | `tenant_id`, `role_id`, `permission_id` | Rol del tenant + permiso global |
| `role_assignments` | Rol efectivo y alcance | `tenant_id`, `tenant_membership_id`, `role_id`, `branch_id` | Membership + rol + sucursal opcional |
| `auth_events` | Eventos de autenticación | `user_id`, `tenant_id`, `event_type`, `ip`, `user_agent`, `occurred_at` | Opcional, seguridad |
| `user_sessions` | Dispositivos/sesiones activas | `user_id`, `session_id_hash`, `ip`, `user_agent`, `last_seen_at` | Opcional, post-MVP |

### Decisión de cliente

`customers` no es una tabla global. Un usuario global puede tener un perfil de cliente en varios tenants, pero cada perfil es independiente y solo visible en su tenant. La cuenta es opcional para reservar y obligatoria para lealtad.

## 4. Dominio Operación

| Entidad | Propósito | Campos principales | Relaciones |
|---|---|---|---|
| `service_categories` | Agrupa servicios | `tenant_id`, `name`, `slug`, `sort_order`, `active` | Tiene servicios |
| `services` | Servicio vendible | `tenant_id`, `public_id`, `category_id`, `name`, `slug`, `duration_minutes`, `buffer_before_minutes`, `buffer_after_minutes`, `price_minor`, `currency`, `active` | Categoría; barberos; citas; líneas de venta |
| `branch_services` | Disponibilidad/precio por sucursal | `tenant_id`, `branch_id`, `service_id`, `is_active`, `price_override_minor`, `duration_override_minutes` | Sucursal + servicio |
| `barbers` | Perfil operativo del barbero | `tenant_id`, `public_id`, `membership_id`, `display_name`, `bio`, `color`, `status`, `accepts_walk_ins` | Membership; sucursales; servicios; citas |
| `barber_branches` | Sucursales del barbero | `tenant_id`, `barber_id`, `branch_id`, `is_primary` | Barbero + sucursal |
| `barber_services` | Servicios habilitados | `tenant_id`, `barber_id`, `service_id`, `is_active` | Barbero + servicio |
| `branch_hours` | Horario semanal de sucursal | `tenant_id`, `branch_id`, `day_of_week`, `opens_at`, `closes_at`, `is_closed` | Sucursal |
| `barber_availability_rules` | Disponibilidad semanal | `tenant_id`, `barber_id`, `branch_id`, `day_of_week`, `start_time`, `end_time`, `effective_from`, `effective_to` | Barbero + sucursal |
| `barber_unavailability` | Descansos, ausencias y bloqueos | `tenant_id`, `barber_id`, `branch_id`, `kind`, `starts_at_utc`, `ends_at_utc`, `reason` | Barbero; sucursal opcional |
| `barber_day_locks` | Bloqueo técnico por barbero/día | `tenant_id`, `barber_id`, `business_date` | Barbero; usado para concurrencia |
| `appointments` | Cita o walk-in | `tenant_id`, `public_id`, `branch_id`, `customer_id`, `origin`, `status`, `scheduled_start_at`, `scheduled_end_at`, `queue_entered_at`, `hold_expires_at` | Sucursal, cliente, items, ventas, historial |
| `appointment_items` | Servicios de la cita | `tenant_id`, `appointment_id`, `service_id`, `barber_id`, `position`, `blocking_start_at`, `blocking_end_at`, `price_minor`, `status` | Cita + servicio + barbero |
| `appointment_status_history` | Historial de estados | `tenant_id`, `appointment_id`, `from_status`, `to_status`, `reason`, `changed_by_user_id` | Cita; append-only |
| `appointment_changes` | Reprogramaciones, cancelaciones y reasignaciones | `tenant_id`, `appointment_id`, `change_type`, `from_json`, `to_json`, `reason`, `changed_by_user_id` | Cita; append-only |

### Decisión sobre walk-ins

No se crea una tabla `walk_ins`. Un walk-in es una `appointment` con:

- `origin = walk_in`;
- `scheduled_start_at` y `scheduled_end_at` nulos;
- estado `waiting` al ingresar a la cola;
- `queue_entered_at` para ordenar la espera;
- items y barbero asignados al iniciar el servicio.

Esto unifica estados, historial, venta y comisión, y evita dos ciclos de vida divergentes. La cola puede ordenarse por `queue_entered_at` y prioridad operativa, que se define como política pendiente.

### Decisión de múltiples servicios

Una cita puede tener varios `appointment_items`. Cada item puede tener un barbero distinto. La ocupación se calcula por barbero con `blocking_start_at` y `blocking_end_at`, incluyendo buffers. Esto permite secuencias de servicios sin reservar un bloque global incorrecto.

## 5. Dominio Clientes

| Entidad | Propósito | Campos principales | Relaciones |
|---|---|---|---|
| `customers` | Cliente del tenant | `tenant_id`, `public_id`, `user_id` nullable, `first_name`, `last_name`, `phone_e164`, `email_normalized`, `birthday`, `notes`, `status` | Tenant; usuario opcional; citas, ventas, lealtad, consentimientos |
| `customer_consents` | Consentimiento de marketing | `tenant_id`, `customer_id`, `consent_type`, `status`, `policy_version`, `source`, `granted_at`, `revoked_at` | Cliente; historial |
| `customer_stats` | Proyección para recurrencia | `tenant_id`, `customer_id`, `total_visits`, `total_spend_minor`, `last_visit_at`, `no_show_count` | Cliente; reconstruible |
| `customer_notes` | Notas internas | `tenant_id`, `customer_id`, `body`, `visibility`, `created_by_user_id` | Cliente; post-MVP |

`customer_stats` no es fuente de verdad. Se puede reconstruir desde citas y ventas; si se usa, debe actualizarse por eventos idempotentes.

## 6. Dominio Finanzas

| Entidad | Propósito | Campos principales | Relaciones |
|---|---|---|---|
| `sales` | Venta de servicios | `tenant_id`, `public_id`, `branch_id`, `appointment_id`, `customer_id`, `status`, `subtotal_minor`, `discount_minor`, `tax_minor`, `total_minor`, `paid_minor`, `currency`, `sold_at` | Cita opcional, cliente, items, pagos, comisiones |
| `sale_items` | Línea de venta | `tenant_id`, `sale_id`, `appointment_item_id`, `service_id`, `barber_id`, `description_snapshot`, `quantity`, `unit_price_minor`, `discount_minor`, `tax_minor`, `total_minor` | Venta + item de cita + servicio/barbero |
| `payment_methods` | Métodos configurados | `tenant_id`, `code`, `name`, `type`, `active`, `requires_reference` | Tenant; pagos |
| `payments` | Movimiento de cobro | `tenant_id`, `public_id`, `sale_id`, `payment_method_id`, `amount_minor`, `status`, `paid_at`, `external_reference`, `idempotency_key` | Venta; devoluciones |
| `payment_refunds` | Devolución | `tenant_id`, `public_id`, `payment_id`, `sale_id`, `amount_minor`, `reason`, `status`, `processed_at`, `idempotency_key` | Pago/venta |
| `sale_adjustments` | Ajuste no monetario del cobro | `tenant_id`, `sale_id`, `type`, `amount_minor`, `reason`, `approved_by_user_id` | Venta; append-only |
| `commission_rules` | Regla configurable | `tenant_id`, `public_id`, `barber_id`, `service_id`, `category_id`, `priority`, `rule_type`, `rate_bps`, `fixed_amount_minor`, `base_type`, `effective_from`, `effective_to` | Barbero/servicio/categoría; entradas de comisión |
| `commission_entries` | Comisión devengada | `tenant_id`, `public_id`, `commission_rule_id`, `appointment_item_id`, `sale_id`, `barber_id`, `base_amount_minor`, `rate_bps`, `commission_amount_minor`, `rule_snapshot`, `earned_at` | Item, venta, barbero, regla |
| `commission_adjustments` | Reverso o corrección | `tenant_id`, `commission_entry_id`, `amount_minor`, `reason`, `created_by_user_id` | Entrada de comisión; append-only |
| `commission_settlements` | Liquidación por barbero/periodo | `tenant_id`, `public_id`, `barber_id`, `period_start`, `period_end`, `status`, `total_minor`, `approved_by_user_id`, `paid_at` | Barbero; items |
| `commission_settlement_items` | Detalle de liquidación | `tenant_id`, `settlement_id`, `commission_entry_id`, `commission_adjustment_id`, `amount_minor` | Liquidación + entrada/ajuste |
| `cash_sessions` | Cierre de caja | `tenant_id`, `branch_id`, `opened_by_user_id`, `closed_by_user_id`, `opening_float_minor`, `counted_cash_minor`, `variance_minor`, `status` | Sucursal; movimientos |
| `cash_movements` | Movimiento de efectivo | `tenant_id`, `cash_session_id`, `type`, `payment_id`, `amount_minor`, `reason` | Sesión; pago opcional |

### Dinero

Todo importe se almacena como entero en unidades menores (`amount_minor`) con moneda. Las tasas se almacenan en puntos base (`rate_bps`, 10000 = 100%). No se usa `FLOAT` ni `DOUBLE`.

## 7. Dominio Lealtad y promociones

| Entidad | Propósito | Campos principales | Relaciones |
|---|---|---|---|
| `loyalty_programs` | Programa configurable | `tenant_id`, `public_id`, `name`, `type`, `status`, `current_version_id` | Versiones, cuentas, recompensas |
| `loyalty_program_versions` | Versión de reglas | `tenant_id`, `program_id`, `version`, `status`, `earn_basis`, `expiry_days`, `published_at` | Programa; reglas |
| `loyalty_earning_rules` | Regla de acumulación | `tenant_id`, `program_version_id`, `scope_type`, `service_id`, `category_id`, `points_per_unit`, `visits_per_visit`, `min_spend_minor`, `priority` | Versión; servicio/categoría |
| `loyalty_cards` | Tarjeta virtual única | `tenant_id`, `customer_id`, `token_hash`, `status`, `issued_at` | Cliente; cuentas |
| `loyalty_accounts` | Saldo por programa | `tenant_id`, `card_id`, `program_id`, `balance_points`, `balance_visits`, `version` | Tarjeta + programa; ledger |
| `loyalty_ledger_entries` | Movimiento inmutable | `tenant_id`, `public_id`, `account_id`, `entry_type`, `points_delta`, `visits_delta`, `source_type`, `source_id`, `reversal_of_entry_id`, `idempotency_key`, `occurred_at` | Cuenta; append-only |
| `loyalty_rewards` | Recompensa canjeable | `tenant_id`, `program_id`, `name`, `cost_points`, `reward_type`, `service_id`, `discount_minor`, `status` | Programa; canjes |
| `loyalty_redemptions` | Canje | `tenant_id`, `public_id`, `account_id`, `reward_id`, `points_cost`, `status`, `sale_id`, `idempotency_key`, `redeemed_at` | Cuenta, recompensa, venta |
| `promotions` | Promoción configurable | `tenant_id`, `public_id`, `name`, `discount_type`, `value_bps`, `amount_minor`, `min_spend_minor`, `starts_at`, `ends_at`, `status`, `stackable` | Cupones; ventas |
| `coupons` | Código canjeable | `tenant_id`, `promotion_id`, `code`, `customer_id`, `status`, `expires_at`, `max_uses`, `used_count` | Promoción; ventas |
| `sale_promotions` | Promoción aplicada a venta | `tenant_id`, `sale_id`, `promotion_id`, `coupon_id`, `discount_minor`, `snapshot_json` | Venta + promoción/cupón |

### Tarjeta única

La tarjeta es única por cliente y tenant. Como un tenant puede tener varios programas, la tarjeta no almacena un solo saldo: `loyalty_accounts` mantiene una cuenta por programa. El QR contiene un token opaco; el backend busca por hash HMAC.

## 8. Dominio Comunicación

| Entidad | Propósito | Campos principales | Relaciones |
|---|---|---|---|
| `notification_templates` | Plantilla por tenant/canal | `tenant_id`, `key`, `channel`, `locale`, `subject`, `body`, `status` | Tenant; entregas |
| `notification_preferences` | Preferencia por destinatario | `tenant_id`, `recipient_type`, `recipient_id`, `topic`, `channel`, `opted_in` | Cliente/usuario |
| `notification_deliveries` | Historial de envíos | `tenant_id`, `recipient_type`, `recipient_id`, `template_id`, `channel`, `status`, `provider_message_id`, `error_code`, `sent_at` | Plantilla; destinatario |
| `customer_consents` | Consentimiento de marketing | Ver dominio clientes | Cliente |

Las notificaciones transaccionales no se mezclan con consentimiento de marketing. Un cliente puede recibir un recordatorio de cita y rechazar promociones.

## 9. Entidades transversales

| Entidad | Propósito |
|---|---|
| `audit_logs` | Auditoría de acciones de tenant |
| `platform_audit_logs` | Auditoría de plataforma |
| `idempotency_keys` | Evita duplicar pagos, devoluciones y canjes |
| `files` | Metadatos de archivos privados |
| `auth_events` | Eventos de autenticación y seguridad |

## 10. Entidades combinadas o pospuestas

| Sugerencia inicial | Decisión |
|---|---|
| `walk_ins` separado | Combinado en `appointments` con `origin` |
| `states` / `statuses` como tablas | Enums cerrados; no tablas de catálogo |
| `roles` separadas por tipo | Una tabla `roles` tenant + roles de plataforma separados |
| `profiles` separadas de usuario | Datos globales en `users`; perfil operativo en `barbers`/`customers` |
| `orders` y `sales` | Solo `sales`; no duplicar |
| `coupon_redemptions` independiente | `sale_promotions` registra la aplicación; cupón se descuenta de forma controlada |
| `customer_stats` como fuente de verdad | Proyección opcional reconstruible |
| `user_sessions` | Post-MVP, salvo necesidad de seguridad |
| `message_campaigns` | Post-MVP |
| Inventario/productos | Fuera de alcance actual |

## 11. Cardinalidades clave

- Tenant 1:N branches.
- Tenant 1:N memberships; user N:M tenants mediante memberships.
- Tenant 1:N customers; user 1:N customer profiles (uno por tenant como máximo).
- Tenant 1:N services; service N:M barbers; service N:M branches.
- Branch 1:N appointments; customer 1:N appointments.
- Appointment 1:N appointment_items; item N:1 service; item N:1 barber.
- Appointment 1:0..1 sale en el MVP; ventas adicionales por cita quedan fuera de alcance hasta aprobación.
- Sale 1:N payments; payment 1:N refunds.
- Barber 1:N commission_entries; appointment_item 1:0..1 commission_entry.
- Customer 1:0..1 loyalty_card por tenant; card 1:N loyalty_accounts; account 1:N ledger entries.
- Plan 1:N versions; version 1:N subscriptions; tenant 1:N subscriptions históricas, 1 vigente.
- Promotion 1:N coupons; sale N:M promotions mediante `sale_promotions`.

## 12. Reglas de integridad del dominio

1. Un `tenant_id` nunca cambia.
2. Un recurso de tenant no puede referenciar una entidad de otro tenant.
3. Una cita debe tener al menos un item para confirmarse.
4. Un item debe tener servicio y barbero al confirmarse; un walk-in puede tener barbero pendiente al entrar a la cola.
5. Un pago no puede superar el saldo sin una decisión explícita de sobrepago.
6. Una comisión debe referenciar un item y una regla aplicable al momento del devengo.
7. Un movimiento de lealtad no se edita ni se elimina.
8. Una tarjeta no se comparte entre clientes.
9. Una suscripción vigente referencia una versión publicada.
10. Un plan publicado no se modifica; se crea otra versión.
