# Fase 0.6 — Diccionario de datos preliminar

## 1. Convenciones

| Convención | Decisión |
|---|---|
| PK | `id BIGINT UNSIGNED` |
| ID público | `public_id CHAR(26)` ULID, único |
| Tenant | `tenant_id BIGINT UNSIGNED NOT NULL` en entidades operativas |
| Sucursal | `branch_id BIGINT UNSIGNED` cuando el registro es de sucursal |
| Fecha/hora | `DATETIME(6)` en UTC; `business_date DATE` en zona de sucursal |
| Dinero | `amount_minor BIGINT`; nunca `FLOAT`/`DOUBLE` |
| Porcentaje | `rate_bps INT` (10000 = 100%) |
| Moneda | `currency CHAR(3)` ISO 4217 |
| Estados | `VARCHAR(32)` con enum de aplicación y validación |
| Booleanos | `TINYINT(1)` |
| JSON | Solo configuración/snapshot validado; no sustituye columnas consultables |
| Auditoría | `created_at`, `updated_at`; logs append-only sin `updated_at` |
| Borrado | `deleted_at` solo en maestros; nunca en ledger, pagos, comisiones ni auditoría |
| Unicidad tenant | `UNIQUE (tenant_id, id)` en toda tabla tenant-owned para FKs compuestas |
| Índices | Prefijo `tenant_id`; luego columnas selectivas |

### Tipos de sensibilidad

- **Público:** información comercial sin PII.
- **Interno:** operación sin datos personales.
- **Confidencial:** PII, finanzas, comisiones, contactos.
- **Restringido:** secretos, hashes, tokens, auditoría, plataforma.

Las decisiones abiertas de `10-decisiones-pendientes-y-riesgos.md` prevalecen sobre este diccionario. Donde se asume una opción (por ejemplo, walk-ins unificados o una tarjeta de lealtad por cliente/tenant), se trata de una recomendación provisional sujeta a aprobación.

## 2. Plataforma SaaS

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `tenants` | `id`, `public_id`, `slug`, `name`, `legal_name`, `status`, `timezone`, `currency`, `locale`, `trial_ends_at`, timestamps | BIGINT, CHAR(26), VARCHAR(80), VARCHAR(150), VARCHAR(32), VARCHAR(64), CHAR(3), VARCHAR(10), DATETIME(6) | PK; `public_id`; `slug`; `status` | `slug` URL-safe; `currency` ISO; `timezone` IANA; no borrado físico con datos | Plataforma | Interno/confidencial |
| `branches` | `id`, `public_id`, `tenant_id`, `name`, `code`, `timezone`, `address_line1`, `city`, `state`, `postal_code`, `country`, `phone_e164`, `status`, `is_default` | BIGINT, CHAR(26), VARCHAR(...), CHAR(2), TINYINT(1) | `(tenant_id, public_id)`; `(tenant_id, code)`; `(tenant_id, status)` | Una default por tenant (aplicación); `tenant_id` inmutable | Tenant | Confidencial |
| `tenant_settings` | `tenant_id`, `key`, `value_json`, `updated_by_user_id`, timestamps | BIGINT, VARCHAR(100), JSON | `(tenant_id, key)` | Validación por clave; no secretos | Tenant | Interno |
| `plans` | `id`, `public_id`, `key`, `name`, `status`, `created_by_user_id`, timestamps | BIGINT, CHAR(26), VARCHAR(60), VARCHAR(150), VARCHAR(32) | `public_id`; `key` | No borrar con versiones usadas | Plataforma | Interno |
| `plan_versions` | `id`, `plan_id`, `version`, `status`, `name`, `description`, `price_minor`, `currency`, `billing_interval`, `trial_days`, `published_at`, `created_by_user_id` | BIGINT, INT, VARCHAR, BIGINT, CHAR(3), VARCHAR(20), INT, DATETIME | `(plan_id, version)`; `(status)` | Inmutable tras `published`; versión > 0; precio >= 0 | Plataforma | Confidencial |
| `plan_features` | `id`, `plan_version_id`, `feature_key`, `enabled`, `limit_value`, `overage_policy`, `config_json` | BIGINT, VARCHAR(80), TINYINT(1), INT, VARCHAR(20), JSON | `(plan_version_id, feature_key)` | `feature_key` del catálogo; `limit_value` >= 0 | Plataforma | Interno |
| `plan_change_applications` | `id`, `plan_version_id`, `applied_scope`, `applies_to_all`, `note`, `created_by_user_id`, `created_at` | BIGINT, VARCHAR(20), TINYINT(1), TEXT, DATETIME | `(plan_version_id, created_at)` | `applied_scope` en `immediate/new_renewals`; auditoría obligatoria | Plataforma | Confidencial |
| `subscriptions` | `id`, `tenant_id`, `plan_version_id`, `status`, `current_period_start`, `current_period_end`, `trial_ends_at`, `grace_ends_at`, `cancel_at_period_end`, `canceled_at`, `started_at`, `current_flag` | BIGINT, DATE, TINYINT(1), DATETIME | `(tenant_id, current_flag)` único; `(tenant_id, status)`; `plan_version_id` | `current_flag` generado; una vigente por tenant; fechas coherentes | Tenant | Confidencial |
| `subscription_events` | `id`, `subscription_id`, `event_type`, `from_json`, `to_json`, `actor_user_id`, `created_at` | BIGINT, VARCHAR(40), JSON, DATETIME | `(subscription_id, created_at)` | Append-only | Tenant | Confidencial |
| `subscription_plan_changes` | `id`, `subscription_id`, `from_plan_version_id`, `to_plan_version_id`, `apply_mode`, `effective_at`, `status`, `created_by_user_id` | BIGINT, VARCHAR(20), DATE, VARCHAR(20) | `(subscription_id, effective_at)` | No borrar; `apply_mode` explícito | Tenant | Confidencial |
| `platform_admins` | `id`, `user_id`, `role`, `status`, `mfa_required`, `granted_by_user_id`, `granted_at`, `revoked_at` | BIGINT, VARCHAR(30), TINYINT(1), DATETIME | `user_id`; `status` | Solo plataforma; no asignable desde tenant | Plataforma | Restringido |
| `platform_audit_logs` | `id`, `actor_user_id`, `action`, `entity_type`, `entity_id`, `before_json`, `after_json`, `ip_address`, `user_agent`, `created_at` | BIGINT, VARCHAR(100), VARCHAR(120), BIGINT, JSON, VARCHAR(45), VARCHAR(512) | `(created_at)`; `(entity_type, entity_id)` | Append-only; JSON redactado | Plataforma | Restringido |

## 3. Identidad y acceso

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `users` | `id`, `public_id`, `name`, `email_normalized`, `password_hash`, `phone_e164`, `locale`, `timezone`, `status`, `email_verified_at`, `last_login_at`, timestamps | BIGINT, CHAR(26), VARCHAR(150), VARCHAR(254), VARCHAR(255), VARCHAR(20), VARCHAR(10), VARCHAR(64), VARCHAR(32) | `public_id`; `email_normalized`; `status` | Email normalizado; password hash; no borrar con historial financiero | Global | Restringido |
| `tenant_memberships` | `id`, `tenant_id`, `user_id`, `status`, `default_branch_id`, `job_title`, `invited_by_user_id`, `joined_at`, `ended_at` | BIGINT, VARCHAR(30), VARCHAR(100), DATETIME | `(tenant_id, user_id)`; `(tenant_id, status)` | Membership activa para operar; branch default válido | Tenant | Confidencial |
| `roles` | `id`, `tenant_id`, `key`, `name`, `is_system`, `status`, `created_by_user_id` | BIGINT, VARCHAR(60), VARCHAR(120), TINYINT(1), VARCHAR(20) | `(tenant_id, key)`; `(tenant_id, status)` | `key` estable; owner no eliminable | Tenant | Interno |
| `permissions` | `id`, `key`, `plane`, `module`, `action`, `description`, `risk_level` | BIGINT, VARCHAR(100), VARCHAR(20), VARCHAR(60), VARCHAR(60), TEXT, VARCHAR(20) | `key` | Catálogo global; `plane` tenant/platform | Global | Interno |
| `role_permissions` | `id`, `tenant_id`, `role_id`, `permission_id` | BIGINT | `(tenant_id, role_id, permission_id)` | Rol y permiso existentes; no permisos platform en rol tenant | Tenant | Interno |
| `role_assignments` | `id`, `tenant_id`, `tenant_membership_id`, `role_id`, `branch_id`, `branch_scope_key`, `assigned_by_user_id`, `assigned_at` | BIGINT | `(tenant_id, tenant_membership_id, role_id, branch_scope_key)` | `branch_scope_key` generado (0 = todas); branch del tenant; no autoascenso | Tenant | Confidencial |
| `auth_events` | `id`, `user_id`, `tenant_id`, `event_type`, `ip_address`, `user_agent`, `occurred_at` | BIGINT, VARCHAR(30), VARCHAR(45), VARCHAR(512), DATETIME | `(user_id, occurred_at)`; `(tenant_id, occurred_at)` | Append-only; no tokens | Global/Tenant | Confidencial |
| `user_sessions` | `id`, `user_id`, `session_id_hash`, `ip_address`, `user_agent`, `last_seen_at`, `revoked_at` | BIGINT, CHAR(64), VARCHAR(45), VARCHAR(512), DATETIME | `session_id_hash` | Opcional; hash de sesión; no guardar sesión cruda | Global | Restringido |

## 4. Operación

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `service_categories` | `id`, `tenant_id`, `name`, `slug`, `sort_order`, `active` | BIGINT, VARCHAR(120), VARCHAR(80), INT, TINYINT(1) | `(tenant_id, slug)` | Slug único por tenant; no borrar con servicios | Tenant | Público/interno |
| `services` | `id`, `public_id`, `tenant_id`, `category_id`, `name`, `slug`, `description`, `duration_minutes`, `buffer_before_minutes`, `buffer_after_minutes`, `price_minor`, `currency`, `active`, `sort_order` | BIGINT, CHAR(26), VARCHAR(150), VARCHAR(80), TEXT, INT, BIGINT, CHAR(3), TINYINT(1) | `(tenant_id, public_id)`; `(tenant_id, slug)`; `(tenant_id, category_id, active)` | Duración > 0; buffers >= 0; precio >= 0; categoría del tenant | Tenant | Público/interno |
| `branch_services` | `id`, `tenant_id`, `branch_id`, `service_id`, `is_active`, `price_override_minor`, `duration_override_minutes` | BIGINT, TINYINT(1), BIGINT, INT | `(tenant_id, branch_id, service_id)` | Branch y servicio del tenant; override >= 0 | Tenant | Interno |
| `barbers` | `id`, `public_id`, `tenant_id`, `membership_id`, `display_name`, `bio`, `color`, `status`, `accepts_walk_ins` | BIGINT, CHAR(26), VARCHAR(150), TEXT, CHAR(7), VARCHAR(20), TINYINT(1) | `(tenant_id, public_id)`; `(tenant_id, membership_id)` | Membership activa del tenant; un perfil por membership | Tenant | Confidencial |
| `barber_branches` | `id`, `tenant_id`, `barber_id`, `branch_id`, `is_primary` | BIGINT, TINYINT(1) | `(tenant_id, barber_id, branch_id)` | Ambos del tenant; primary único lógico | Tenant | Interno |
| `barber_services` | `id`, `tenant_id`, `barber_id`, `service_id`, `is_active` | BIGINT, TINYINT(1) | `(tenant_id, barber_id, service_id)` | Ambos del tenant | Tenant | Interno |
| `branch_hours` | `id`, `tenant_id`, `branch_id`, `day_of_week`, `opens_at`, `closes_at`, `is_closed` | BIGINT, TINYINT, TIME, TINYINT(1) | `(tenant_id, branch_id, day_of_week)` | `day_of_week` 0-6; horas válidas; cierre puede cruzar medianoche | Tenant | Interno |
| `barber_availability_rules` | `id`, `tenant_id`, `barber_id`, `branch_id`, `day_of_week`, `start_time`, `end_time`, `effective_from`, `effective_to`, `is_active` | BIGINT, TINYINT, TIME, DATE, TINYINT(1) | `(tenant_id, barber_id, branch_id, day_of_week, effective_from)` | Barbero y branch del tenant; fin > inicio o cruce explícito | Tenant | Interno |
| `barber_unavailability` | `id`, `tenant_id`, `barber_id`, `branch_id`, `kind`, `starts_at_utc`, `ends_at_utc`, `reason`, `created_by_user_id` | BIGINT, VARCHAR(20), DATETIME(6), TEXT | `(tenant_id, barber_id, starts_at_utc)` | Fin > inicio; kind break/time_off/manual_block | Tenant | Confidencial |
| `barber_day_locks` | `id`, `tenant_id`, `barber_id`, `business_date` | BIGINT, DATE | `(tenant_id, barber_id, business_date)` | Técnica; no exponer | Tenant | Interno |
| `appointments` | `id`, `public_id`, `tenant_id`, `branch_id`, `customer_id`, `origin`, `status`, `scheduled_start_at`, `scheduled_end_at`, `queue_entered_at`, `started_at`, `completed_at`, `hold_expires_at`, `booked_by_user_id`, `notes`, `total_minor`, `currency` | BIGINT, CHAR(26), VARCHAR(20), VARCHAR(30), DATETIME(6), TEXT, BIGINT, CHAR(3) | `(tenant_id, public_id)`; `(tenant_id, branch_id, scheduled_start_at)`; `(tenant_id, customer_id, scheduled_start_at)`; `(tenant_id, status, queue_entered_at)` | `origin` online/staff/walk_in; scheduled requiere fechas; walk_in sin horario; total >= 0 | Tenant | Confidencial |
| `appointment_items` | `id`, `tenant_id`, `appointment_id`, `service_id`, `barber_id`, `position`, `service_name_snapshot`, `duration_minutes`, `price_minor`, `discount_minor`, `tax_minor`, `total_minor`, `blocking_start_at`, `blocking_end_at`, `status` | BIGINT, INT, VARCHAR(150), BIGINT, DATETIME(6), VARCHAR(30) | `(tenant_id, appointment_id, position)`; `(tenant_id, barber_id, blocking_start_at, blocking_end_at)` | Servicio del tenant; barbero del tenant; blocking coherente | Tenant | Confidencial |
| `appointment_status_history` | `id`, `tenant_id`, `appointment_id`, `from_status`, `to_status`, `reason`, `changed_by_user_id`, `created_at` | BIGINT, VARCHAR(30), TEXT, DATETIME | `(tenant_id, appointment_id, created_at)` | Append-only; transición válida | Tenant | Confidencial |
| `appointment_changes` | `id`, `tenant_id`, `appointment_id`, `change_type`, `from_json`, `to_json`, `reason`, `changed_by_user_id`, `created_at` | BIGINT, VARCHAR(30), JSON, TEXT, DATETIME | `(tenant_id, appointment_id, created_at)` | Append-only; no editar pasado | Tenant | Confidencial |

## 5. Clientes

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `customers` | `id`, `public_id`, `tenant_id`, `user_id`, `first_name`, `last_name`, `phone_e164`, `email_normalized`, `birthday`, `notes`, `status`, `source`, `user_unique_key` | BIGINT, CHAR(26), VARCHAR(120), VARCHAR(20), VARCHAR(254), DATE, TEXT, VARCHAR(30) | `(tenant_id, public_id)`; `(tenant_id, user_unique_key)`; `(tenant_id, phone_e164)`; `(tenant_id, email_normalized)`; `(tenant_id, last_name, first_name)` | `user_unique_key` generado; phone/email normalizados; no unique de teléfono hasta aprobar | Tenant | Confidencial/PII |
| `customer_consents` | `id`, `tenant_id`, `customer_id`, `consent_type`, `status`, `policy_version`, `source`, `granted_at`, `revoked_at`, `ip_address`, `user_agent` | BIGINT, VARCHAR(40), VARCHAR(20), VARCHAR(20), VARCHAR(40), DATETIME, VARCHAR(45), VARCHAR(512) | `(tenant_id, customer_id, consent_type, granted_at)` | Historial; no sobrescribir; marketing separado | Tenant | Confidencial |
| `customer_stats` | `id`, `tenant_id`, `customer_id`, `total_visits`, `total_spend_minor`, `last_visit_at`, `no_show_count`, `updated_at` | BIGINT, INT, BIGINT, DATETIME | `(tenant_id, customer_id)` | Proyección reconstruible; no fuente de verdad | Tenant | Confidencial |
| `customer_notes` | `id`, `tenant_id`, `customer_id`, `body`, `visibility`, `created_by_user_id`, timestamps | BIGINT, TEXT, VARCHAR(20) | `(tenant_id, customer_id, created_at)` | Visible según permiso; post-MVP | Tenant | Confidencial |

## 6. Finanzas

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `sales` | `id`, `public_id`, `tenant_id`, `branch_id`, `appointment_id`, `customer_id`, `status`, `subtotal_minor`, `discount_minor`, `tax_minor`, `total_minor`, `paid_minor`, `currency`, `sold_at`, `created_by_user_id` | BIGINT, CHAR(26), VARCHAR(30), BIGINT, CHAR(3), DATETIME(6) | `(tenant_id, public_id)`; `UNIQUE (tenant_id, appointment_id)`; `(tenant_id, branch_id, sold_at)`; `(tenant_id, customer_id, sold_at)` | Totales >= 0; balance derivado; una venta por cita en MVP; no borrar | Tenant | Confidencial |
| `sale_items` | `id`, `tenant_id`, `sale_id`, `service_id`, `barber_id`, `appointment_item_id`, `description_snapshot`, `quantity`, `unit_price_minor`, `discount_minor`, `tax_minor`, `total_minor` | BIGINT, VARCHAR(190), INT, BIGINT | `(tenant_id, sale_id)`; `(tenant_id, barber_id)`; `(tenant_id, appointment_item_id)` | quantity > 0; importes >= 0; snapshots inmutables | Tenant | Confidencial |
| `payment_methods` | `id`, `tenant_id`, `code`, `name`, `type`, `active`, `requires_reference` | BIGINT, VARCHAR(40), VARCHAR(80), VARCHAR(20), TINYINT(1) | `(tenant_id, code)` | type cash/card/transfer/other; no borrar usados | Tenant | Interno |
| `payments` | `id`, `public_id`, `tenant_id`, `sale_id`, `payment_method_id`, `amount_minor`, `currency`, `status`, `paid_at`, `external_reference`, `provider`, `idempotency_key`, `created_by_user_id` | BIGINT, CHAR(26), VARCHAR(30), BIGINT, CHAR(3), DATETIME, VARCHAR(190), VARCHAR(128) | `(tenant_id, idempotency_key)`; `(tenant_id, sale_id, status)`; `(tenant_id, provider, external_reference)` | amount > 0; status válido; append-only tras succeeded | Tenant | Restringido |
| `payment_refunds` | `id`, `public_id`, `tenant_id`, `payment_id`, `sale_id`, `amount_minor`, `reason`, `status`, `processed_at`, `approved_by_user_id`, `idempotency_key` | BIGINT, CHAR(26), BIGINT, TEXT, VARCHAR(20), DATETIME, VARCHAR(128) | `(tenant_id, idempotency_key)`; `(tenant_id, payment_id, status)` | No exceder pagado; permiso; compensatorio | Tenant | Restringido |
| `sale_adjustments` | `id`, `tenant_id`, `sale_id`, `type`, `amount_minor`, `reason`, `approved_by_user_id`, `created_at` | BIGINT, VARCHAR(30), BIGINT, TEXT, DATETIME | `(tenant_id, sale_id, created_at)` | Append-only; monto distinto de cero; permiso | Tenant | Confidencial |
| `commission_rules` | `id`, `public_id`, `tenant_id`, `barber_id`, `service_id`, `category_id`, `priority`, `rule_type`, `rate_bps`, `fixed_amount_minor`, `base_type`, `effective_from`, `effective_to`, `status`, `created_by_user_id` | BIGINT, CHAR(26), INT, VARCHAR(20), INT, BIGINT, VARCHAR(20), DATE, VARCHAR(20) | `(tenant_id, barber_id, service_id, category_id, effective_from)`; `(tenant_id, status)` | Exactamente porcentaje o fijo; rate 0-10000; vigencias coherentes | Tenant | Confidencial |
| `commission_entries` | `id`, `public_id`, `tenant_id`, `commission_rule_id`, `appointment_item_id`, `sale_id`, `barber_id`, `base_amount_minor`, `rate_bps`, `fixed_amount_minor`, `commission_amount_minor`, `rule_snapshot`, `earned_at` | BIGINT, CHAR(26), BIGINT, INT, JSON, DATETIME | `(tenant_id, public_id)`; `(tenant_id, appointment_item_id, barber_id)`; `(tenant_id, barber_id, earned_at)` | Append-only; snapshot obligatorio; no recalcular | Tenant | Confidencial |
| `commission_adjustments` | `id`, `tenant_id`, `commission_entry_id`, `amount_minor`, `reason`, `created_by_user_id`, `idempotency_key`, `created_at` | BIGINT, TEXT, VARCHAR(128), DATETIME | `(tenant_id, idempotency_key)`; `(tenant_id, commission_entry_id)` | Append-only; reverso/ajuste; permiso | Tenant | Confidencial |
| `commission_settlements` | `id`, `public_id`, `tenant_id`, `barber_id`, `period_start`, `period_end`, `status`, `total_minor`, `approved_by_user_id`, `paid_at` | BIGINT, CHAR(26), DATE, VARCHAR(20), BIGINT, DATETIME | `(tenant_id, barber_id, period_start, period_end)` | Periodo válido; no solapar liquidaciones; aprobación | Tenant | Confidencial |
| `commission_settlement_items` | `id`, `tenant_id`, `settlement_id`, `commission_entry_id`, `commission_adjustment_id`, `amount_minor` | BIGINT | `(tenant_id, settlement_id)`; `UNIQUE (tenant_id, commission_entry_id)`; `UNIQUE (tenant_id, commission_adjustment_id)` | Exactamente una fuente; monto coherente; inmutable; una entrada/ajuste en una sola liquidación | Tenant | Confidencial |
| `cash_sessions` | `id`, `tenant_id`, `branch_id`, `opened_by_user_id`, `closed_by_user_id`, `opened_at`, `closed_at`, `opening_float_minor`, `expected_cash_minor`, `counted_cash_minor`, `variance_minor`, `status`, `notes` | BIGINT, DATETIME, BIGINT, VARCHAR(20), TEXT | `(tenant_id, branch_id, opened_at)`; `(tenant_id, status)` | Una sesión abierta por sucursal; variance calculada | Tenant | Confidencial |
| `cash_movements` | `id`, `tenant_id`, `cash_session_id`, `type`, `payment_id`, `amount_minor`, `reason`, `created_by_user_id`, `created_at` | BIGINT, VARCHAR(30), BIGINT, TEXT, DATETIME | `(tenant_id, cash_session_id, created_at)` | Sesión abierta; tipo válido; append-only | Tenant | Confidencial |

## 7. Lealtad y promociones

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `loyalty_programs` | `id`, `public_id`, `tenant_id`, `name`, `type`, `status`, `current_version_id`, timestamps | BIGINT, CHAR(26), VARCHAR(150), VARCHAR(20), VARCHAR(20) | `(tenant_id, public_id)`; `(tenant_id, status)` | type visits/points/hybrid; current version publicada | Tenant | Interno |
| `loyalty_program_versions` | `id`, `tenant_id`, `program_id`, `version`, `status`, `earn_basis`, `expiry_days`, `rules_json`, `published_at`, `created_by_user_id` | BIGINT, INT, VARCHAR(20), VARCHAR(20), INT, JSON, DATETIME | `(tenant_id, program_id, version)`; `(tenant_id, status)` | Inmutable tras publicar; expiry >= 0 | Tenant | Interno |
| `loyalty_earning_rules` | `id`, `tenant_id`, `program_version_id`, `scope_type`, `service_id`, `category_id`, `points_per_unit`, `visits_per_visit`, `min_spend_minor`, `priority` | BIGINT, VARCHAR(20), INT, BIGINT | `(tenant_id, program_version_id, priority)`; `(tenant_id, service_id)`; `(tenant_id, category_id)` | Regla disjunta; valores >= 0; alcance del tenant | Tenant | Interno |
| `loyalty_cards` | `id`, `tenant_id`, `customer_id`, `token_hash`, `status`, `issued_at`, `revoked_at` | BIGINT, CHAR(64), VARCHAR(20), DATETIME | `(tenant_id, customer_id)`; `token_hash` | Token aleatorio; hash HMAC; una tarjeta por cliente/tenant | Tenant | Restringido |
| `loyalty_accounts` | `id`, `tenant_id`, `card_id`, `program_id`, `balance_points`, `balance_visits`, `version`, timestamps | BIGINT, INT, INT UNSIGNED | `(tenant_id, card_id, program_id)`; `(tenant_id, program_id)` | Saldo proyectado; version para concurrencia | Tenant | Confidencial |
| `loyalty_ledger_entries` | `id`, `public_id`, `tenant_id`, `account_id`, `entry_type`, `points_delta`, `visits_delta`, `source_type`, `source_id`, `reversal_of_entry_id`, `idempotency_key`, `metadata_json`, `occurred_at`, `created_by_user_id`, `created_at` | BIGINT, CHAR(26), INT, VARCHAR(20), VARCHAR(40), BIGINT, VARCHAR(128), JSON, DATETIME | `(tenant_id, account_id, idempotency_key)`; `(tenant_id, account_id, occurred_at)`; `(tenant_id, reversal_of_entry_id)` | Append-only; no update/delete; deltas != 0; source válido | Tenant | Confidencial |
| `loyalty_rewards` | `id`, `tenant_id`, `program_id`, `name`, `cost_points`, `reward_type`, `service_id`, `discount_minor`, `status`, `valid_from`, `valid_to` | BIGINT, VARCHAR(150), INT, VARCHAR(20), BIGINT, DATE | `(tenant_id, program_id, status)` | cost > 0; tipo válido; vigencia | Tenant | Interno |
| `loyalty_redemptions` | `id`, `public_id`, `tenant_id`, `account_id`, `reward_id`, `points_cost`, `reward_snapshot`, `status`, `sale_id`, `idempotency_key`, `redeemed_at`, `created_by_user_id` | BIGINT, CHAR(26), INT, JSON, VARCHAR(20), BIGINT, VARCHAR(128), DATETIME | `(tenant_id, idempotency_key)`; `(tenant_id, account_id, redeemed_at)` | Atómico; no doble canje; snapshot | Tenant | Confidencial |
| `promotions` | `id`, `public_id`, `tenant_id`, `name`, `discount_type`, `value_bps`, `amount_minor`, `min_spend_minor`, `starts_at`, `ends_at`, `max_redemptions`, `per_customer_limit`, `stackable`, `conditions_json`, `status`, `created_by_user_id` | BIGINT, CHAR(26), VARCHAR(150), VARCHAR(20), INT, BIGINT, DATETIME, INT, TINYINT(1), JSON, VARCHAR(20) | `(tenant_id, public_id)`; `(tenant_id, status, starts_at)` | Exactamente porcentaje o fijo; vigencia; límites >= 0 | Tenant | Interno |
| `coupons` | `id`, `tenant_id`, `promotion_id`, `code`, `customer_id`, `status`, `expires_at`, `max_uses`, `used_count` | BIGINT, VARCHAR(60), VARCHAR(40), DATETIME, INT | `(tenant_id, code)`; `(tenant_id, promotion_id, status)` | Código único; usado <= max; cliente del tenant | Tenant | Confidencial |
| `sale_promotions` | `id`, `tenant_id`, `sale_id`, `promotion_id`, `coupon_id`, `discount_minor`, `snapshot_json`, `created_at` | BIGINT, JSON, DATETIME | `(tenant_id, sale_id, promotion_id)`; `(tenant_id, coupon_id)` | Aplicación única por venta/promoción; snapshot | Tenant | Confidencial |

## 8. Comunicación

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `notification_templates` | `id`, `tenant_id`, `key`, `channel`, `locale`, `subject`, `body`, `status`, `updated_by_user_id` | BIGINT, VARCHAR(80), VARCHAR(20), VARCHAR(10), VARCHAR(190), TEXT, VARCHAR(20) | `(tenant_id, key, channel, locale)` | Variables permitidas; no secretos | Tenant | Interno |
| `notification_preferences` | `id`, `tenant_id`, `recipient_type`, `recipient_id`, `topic`, `channel`, `opted_in`, timestamps | BIGINT, VARCHAR(20), BIGINT, VARCHAR(30), VARCHAR(20), TINYINT(1) | `(tenant_id, recipient_type, recipient_id, topic, channel)` | Destinatario del tenant; consentimiento marketing | Tenant | Confidencial |
| `notification_deliveries` | `id`, `tenant_id`, `recipient_type`, `recipient_id`, `template_id`, `channel`, `status`, `provider`, `provider_message_id`, `error_code`, `payload_snapshot`, `sent_at`, `created_at` | BIGINT, VARCHAR(20), BIGINT, VARCHAR(20), VARCHAR(30), VARCHAR(190), JSON, DATETIME | `(tenant_id, created_at)`; `(tenant_id, recipient_type, recipient_id)` | Append-only; no PII innecesaria; estado válido | Tenant | Confidencial |

## 9. Transversales

| Entidad | Campos principales | Tipos | Unicidad / índices | Restricciones | Tenant | Sensibilidad |
|---|---|---|---|---|---|---|
| `audit_logs` | `id`, `tenant_id`, `actor_user_id`, `action`, `entity_type`, `entity_id`, `before_json`, `after_json`, `ip_address`, `user_agent`, `created_at` | BIGINT, VARCHAR(100), VARCHAR(120), BIGINT, JSON, VARCHAR(45), VARCHAR(512), DATETIME | `(tenant_id, entity_type, entity_id, created_at)`; `(tenant_id, created_at)` | Append-only; JSON redactado; sin secretos | Tenant | Restringido |
| `idempotency_keys` | `id`, `tenant_id`, `scope`, `key`, `request_hash`, `status`, `response_code`, `response_body`, `expires_at`, timestamps | BIGINT, VARCHAR(40), VARCHAR(128), CHAR(64), VARCHAR(20), INT, JSON, DATETIME | `(tenant_id, scope, key)` | TTL; payload hash; no datos sensibles en body | Tenant | Restringido |
| `files` | `id`, `public_id`, `tenant_id`, `branch_id`, `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `checksum`, `visibility`, `uploaded_by_user_id`, `created_at` | BIGINT, CHAR(26), VARCHAR(40), VARCHAR(500), VARCHAR(190), VARCHAR(120), BIGINT, CHAR(64), VARCHAR(20) | `(tenant_id, public_id)`; `(disk, path)`; `(tenant_id, created_at)` | Disco privado; ruta por tenant; MIME validado; no ejecutable | Tenant | Confidencial |

## 10. Índices y restricciones transversales

1. Toda tabla tenant-owned: `UNIQUE (tenant_id, id)` y FK compuesta a padres.
2. `tenant_id` primero en índices compuestos.
3. `public_id` único global por tabla; no se usa como FK interna.
4. `users.email_normalized` único; no se permite email duplicado global.
5. `customers` no tiene unicidad de teléfono hasta aprobar la política; se indexa para búsqueda.
6. `appointments` se indexa por tenant/sucursal/fecha y tenant/barbero (a través de items).
7. `loyalty_ledger_entries` y `audit_logs` no admiten `UPDATE` ni `DELETE` en la aplicación.
8. `payments`, `payment_refunds`, `loyalty_redemptions` tienen idempotency key única por tenant.
9. `subscriptions` usa índice único generado para una vigente por tenant.
10. `role_assignments` usa índice generado para alcance nulo/todas las sucursales.
11. Los `CHECK` de base de datos refuerzan importes no negativos, tasas 0-10000 y vigencias.
12. Los JSON no se usan para relaciones críticas; solo snapshots y configuración validada.
13. `loyalty_programs.current_version_id` se agrega como FK después de crear `loyalty_program_versions`, para resolver la referencia circular sin desactivar integridad.

## 11. Datos sensibles y retención

| Categoría | Ejemplos | Control |
|---|---|---|
| PII | nombre, teléfono, email, cumpleaños, notas | Acceso por permiso, minimización, cifrado en tránsito, auditoría |
| Financiero | ventas, pagos, devoluciones, comisiones, liquidaciones | Acceso restringido, append-only, retención legal |
| Credenciales | password hash, tokens, MFA | Hash/secret manager, nunca logs, rotación |
| Lealtad | tarjeta, saldo, ledger | Token opaco, hash, acceso limitado |
| Auditoría | actor, IP, user agent, cambios | Append-only, retención, acceso restringido |
| Archivos | documentos, comprobantes | Disco privado, URLs firmadas, antivirus |

La retención exacta debe definirse con asesoría legal. Los registros financieros y de auditoría no deben borrarse por una solicitud de eliminación de cuenta; se debe anonimizar la PII cuando sea legalmente posible y conservar el mínimo necesario.
