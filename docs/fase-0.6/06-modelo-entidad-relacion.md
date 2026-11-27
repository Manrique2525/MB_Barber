# Fase 0.6 — Modelo entidad-relación

## 1. Convenciones de los diagramas

- `tenant_id` aparece en todas las entidades operativas, aunque el diagrama no lo repita en cada atributo.
- Las relaciones entre entidades del mismo tenant deben usar FKs compuestas `(tenant_id, id)`.
- Los diagramas muestran relaciones reales; no se agregan uniones decorativas.
- Las entidades de plataforma (`tenants`, `plans`, `plan_versions`, `platform_admins`) no llevan `tenant_id` operativo.
- `users` es global; `customers` es del tenant.

## 2. Diagrama general del SaaS

```mermaid
erDiagram
    USERS ||--o{ TENANT_MEMBERSHIPS : participa
    TENANTS ||--o{ TENANT_MEMBERSHIPS : agrupa
    TENANTS ||--o{ BRANCHES : opera
    TENANTS ||--o{ CUSTOMERS : registra
    USERS ||--o{ CUSTOMERS : puede_tener_perfil
    TENANTS ||--o{ APPOINTMENTS : agenda
    BRANCHES ||--o{ APPOINTMENTS : atiende
    CUSTOMERS ||--o{ APPOINTMENTS : solicita
    APPOINTMENTS ||--o{ APPOINTMENT_ITEMS : contiene
    APPOINTMENTS ||--o| SALES : genera
    SALES ||--o{ PAYMENTS : cobra
    TENANTS ||--o{ SUBSCRIPTIONS : contrata
    SUBSCRIPTIONS }o--|| PLAN_VERSIONS : usa
    TENANTS ||--o{ LOYALTY_PROGRAMS : configura
    CUSTOMERS ||--o| LOYALTY_CARDS : posee
    LOYALTY_CARDS ||--o{ LOYALTY_ACCOUNTS : acumula
    LOYALTY_ACCOUNTS ||--o{ LOYALTY_LEDGER_ENTRIES : registra
    USERS ||--o| PLATFORM_ADMINS : administra

    TENANTS {
        bigint id PK
        char public_id UK
        string slug UK
        string name
        string status
        string timezone
        char currency
    }
    BRANCHES {
        bigint id PK
        bigint tenant_id FK
        char public_id UK
        string code
        string name
        string timezone
    }
    USERS {
        bigint id PK
        char public_id UK
        string email_normalized UK
        string status
    }
    TENANT_MEMBERSHIPS {
        bigint id PK
        bigint tenant_id FK
        bigint user_id FK
        string status
    }
    CUSTOMERS {
        bigint id PK
        bigint tenant_id FK
        bigint user_id FK
        char public_id UK
        string phone_e164
    }
    APPOINTMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint branch_id FK
        bigint customer_id FK
        char public_id UK
        string origin
        string status
    }
    APPOINTMENT_ITEMS {
        bigint id PK
        bigint tenant_id FK
        bigint appointment_id FK
        bigint service_id FK
        bigint barber_id FK
    }
    SALES {
        bigint id PK
        bigint tenant_id FK
        bigint appointment_id FK
        bigint customer_id FK
        string status
        bigint total_minor
    }
    PAYMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint sale_id FK
        bigint amount_minor
        string status
    }
    PLAN_VERSIONS {
        bigint id PK
        bigint plan_id FK
        int version
        bigint price_minor
        string status
    }
    SUBSCRIPTIONS {
        bigint id PK
        bigint tenant_id FK
        bigint plan_version_id FK
        string status
    }
    PLATFORM_ADMINS {
        bigint id PK
        bigint user_id FK
        string role
        boolean mfa_required
    }
    LOYALTY_PROGRAMS {
        bigint id PK
        bigint tenant_id FK
        string type
        string status
    }
    LOYALTY_CARDS {
        bigint id PK
        bigint tenant_id FK
        bigint customer_id FK
        char token_hash UK
    }
    LOYALTY_ACCOUNTS {
        bigint id PK
        bigint tenant_id FK
        bigint card_id FK
        bigint program_id FK
        int balance_points
    }
    LOYALTY_LEDGER_ENTRIES {
        bigint id PK
        bigint tenant_id FK
        bigint account_id FK
        string entry_type
        int points_delta
    }
```

## 3. Identidad, roles y multi-tenancy

```mermaid
erDiagram
    USERS ||--o{ TENANT_MEMBERSHIPS : tiene
    TENANTS ||--o{ TENANT_MEMBERSHIPS : contiene
    TENANT_MEMBERSHIPS ||--o{ ROLE_ASSIGNMENTS : recibe
    ROLES ||--o{ ROLE_ASSIGNMENTS : asigna
    ROLES ||--o{ ROLE_PERMISSIONS : incluye
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : otorga
    TENANTS ||--o{ ROLES : define
    BRANCHES ||--o{ ROLE_ASSIGNMENTS : limita
    USERS ||--o| PLATFORM_ADMINS : puede_ser
    USERS ||--o{ CUSTOMERS : tiene_perfil
    TENANTS ||--o{ CUSTOMERS : aisla

    USERS {
        bigint id PK
        char public_id UK
        string email_normalized UK
        string password_hash
        string status
    }
    TENANTS {
        bigint id PK
        char public_id UK
        string slug UK
        string status
    }
    TENANT_MEMBERSHIPS {
        bigint id PK
        bigint tenant_id FK
        bigint user_id FK
        string status
        bigint default_branch_id FK
    }
    ROLES {
        bigint id PK
        bigint tenant_id FK
        string key
        string name
        boolean is_system
    }
    PERMISSIONS {
        bigint id PK
        string key UK
        string plane
        string module
        string action
    }
    ROLE_PERMISSIONS {
        bigint id PK
        bigint tenant_id FK
        bigint role_id FK
        bigint permission_id FK
    }
    ROLE_ASSIGNMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint tenant_membership_id FK
        bigint role_id FK
        bigint branch_id FK
    }
    PLATFORM_ADMINS {
        bigint id PK
        bigint user_id FK
        string role
        string status
    }
    BRANCHES {
        bigint id PK
        bigint tenant_id FK
        string name
    }
    CUSTOMERS {
        bigint id PK
        bigint tenant_id FK
        bigint user_id FK
        string status
    }
```

## 4. Operación, agenda y walk-ins

```mermaid
erDiagram
    TENANTS ||--o{ SERVICE_CATEGORIES : define
    SERVICE_CATEGORIES ||--o{ SERVICES : agrupa
    TENANTS ||--o{ SERVICES : ofrece
    BRANCHES ||--o{ BRANCH_SERVICES : habilita
    SERVICES ||--o{ BRANCH_SERVICES : configura
    TENANTS ||--o{ BARBERS : registra
    TENANT_MEMBERSHIPS ||--o| BARBERS : perfil
    BARBERS ||--o{ BARBER_BRANCHES : trabaja
    BRANCHES ||--o{ BARBER_BRANCHES : recibe
    BARBERS ||--o{ BARBER_SERVICES : habilita
    SERVICES ||--o{ BARBER_SERVICES : atiende
    BRANCHES ||--o{ BRANCH_HOURS : opera
    BARBERS ||--o{ BARBER_AVAILABILITY_RULES : disponible
    BRANCHES ||--o{ BARBER_AVAILABILITY_RULES : aplica
    BARBERS ||--o{ BARBER_UNAVAILABILITY : bloquea
    BRANCHES ||--o{ APPOINTMENTS : atiende
    CUSTOMERS ||--o{ APPOINTMENTS : reserva
    TENANTS ||--o{ APPOINTMENTS : aisla
    APPOINTMENTS ||--o{ APPOINTMENT_ITEMS : contiene
    SERVICES ||--o{ APPOINTMENT_ITEMS : vende
    BARBERS ||--o{ APPOINTMENT_ITEMS : ejecuta
    APPOINTMENTS ||--o{ APPOINTMENT_STATUS_HISTORY : registra
    APPOINTMENTS ||--o{ APPOINTMENT_CHANGES : modifica
    BARBERS ||--o{ BARBER_DAY_LOCKS : bloquea_dia

    SERVICES {
        bigint id PK
        bigint tenant_id FK
        bigint category_id FK
        string name
        int duration_minutes
        bigint price_minor
        boolean active
    }
    BARBERS {
        bigint id PK
        bigint tenant_id FK
        bigint membership_id FK
        string display_name
        string status
    }
    BRANCH_HOURS {
        bigint id PK
        bigint tenant_id FK
        bigint branch_id FK
        tinyint day_of_week
        time opens_at
        time closes_at
    }
    BARBER_AVAILABILITY_RULES {
        bigint id PK
        bigint tenant_id FK
        bigint barber_id FK
        bigint branch_id FK
        tinyint day_of_week
        time start_time
        time end_time
    }
    BARBER_UNAVAILABILITY {
        bigint id PK
        bigint tenant_id FK
        bigint barber_id FK
        bigint branch_id FK
        string kind
        datetime starts_at_utc
        datetime ends_at_utc
    }
    APPOINTMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint branch_id FK
        bigint customer_id FK
        char public_id UK
        string origin
        string status
        datetime scheduled_start_at
        datetime scheduled_end_at
        datetime queue_entered_at
    }
    APPOINTMENT_ITEMS {
        bigint id PK
        bigint tenant_id FK
        bigint appointment_id FK
        bigint service_id FK
        bigint barber_id FK
        datetime blocking_start_at
        datetime blocking_end_at
        bigint price_minor
        string status
    }
    APPOINTMENT_STATUS_HISTORY {
        bigint id PK
        bigint tenant_id FK
        bigint appointment_id FK
        string from_status
        string to_status
        datetime created_at
    }
    APPOINTMENT_CHANGES {
        bigint id PK
        bigint tenant_id FK
        bigint appointment_id FK
        string change_type
        json from_json
        json to_json
    }
    BARBER_DAY_LOCKS {
        bigint id PK
        bigint tenant_id FK
        bigint barber_id FK
        date business_date
    }
    BRANCH_SERVICES {
        bigint id PK
        bigint tenant_id FK
        bigint branch_id FK
        bigint service_id FK
        boolean is_active
    }
    BARBER_BRANCHES {
        bigint id PK
        bigint tenant_id FK
        bigint barber_id FK
        bigint branch_id FK
    }
    BARBER_SERVICES {
        bigint id PK
        bigint tenant_id FK
        bigint barber_id FK
        bigint service_id FK
    }
    SERVICE_CATEGORIES {
        bigint id PK
        bigint tenant_id FK
        string name
        string slug
    }
```

## 5. Ventas, pagos y comisiones

```mermaid
erDiagram
    TENANTS ||--o{ SALES : registra
    BRANCHES ||--o{ SALES : opera
    CUSTOMERS ||--o{ SALES : compra
    APPOINTMENTS ||--o| SALES : origina
    SALES ||--o{ SALE_ITEMS : contiene
    APPOINTMENT_ITEMS ||--o| SALE_ITEMS : factura
    SERVICES ||--o{ SALE_ITEMS : referencia
    BARBERS ||--o{ SALE_ITEMS : atiende
    SALES ||--o{ PAYMENTS : recibe
    PAYMENT_METHODS ||--o{ PAYMENTS : clasifica
    PAYMENTS ||--o{ PAYMENT_REFUNDS : devuelve
    SALES ||--o{ SALE_ADJUSTMENTS : ajusta
    SALES ||--o{ SALE_PROMOTIONS : aplica
    PROMOTIONS ||--o{ SALE_PROMOTIONS : descuenta
    COUPONS ||--o{ SALE_PROMOTIONS : usa
    APPOINTMENT_ITEMS ||--o| COMMISSION_ENTRIES : genera
    COMMISSION_RULES ||--o{ COMMISSION_ENTRIES : aplica
    BARBERS ||--o{ COMMISSION_ENTRIES : devenga
    COMMISSION_ENTRIES ||--o{ COMMISSION_ADJUSTMENTS : corrige
    BARBERS ||--o{ COMMISSION_SETTLEMENTS : liquida
    COMMISSION_SETTLEMENTS ||--o{ COMMISSION_SETTLEMENT_ITEMS : detalla
    COMMISSION_ENTRIES ||--o| COMMISSION_SETTLEMENT_ITEMS : incluye
    COMMISSION_ADJUSTMENTS ||--o| COMMISSION_SETTLEMENT_ITEMS : incluye
    BRANCHES ||--o{ CASH_SESSIONS : cierra
    CASH_SESSIONS ||--o{ CASH_MOVEMENTS : mueve
    PAYMENTS ||--o{ CASH_MOVEMENTS : afecta

    SALES {
        bigint id PK
        bigint tenant_id FK
        bigint branch_id FK
        bigint appointment_id FK
        bigint customer_id FK
        string status
        bigint subtotal_minor
        bigint discount_minor
        bigint total_minor
        bigint paid_minor
        char currency
    }
    SALE_ITEMS {
        bigint id PK
        bigint tenant_id FK
        bigint sale_id FK
        bigint appointment_item_id FK
        bigint service_id FK
        bigint barber_id FK
        bigint unit_price_minor
        bigint total_minor
    }
    APPOINTMENT_ITEMS {
        bigint id PK
        bigint tenant_id FK
        bigint appointment_id FK
        bigint service_id FK
        bigint barber_id FK
        datetime blocking_start_at
        datetime blocking_end_at
    }
    PAYMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint sale_id FK
        bigint payment_method_id FK
        bigint amount_minor
        string status
        char idempotency_key
    }
    PAYMENT_REFUNDS {
        bigint id PK
        bigint tenant_id FK
        bigint payment_id FK
        bigint amount_minor
        string status
    }
    COMMISSION_RULES {
        bigint id PK
        bigint tenant_id FK
        bigint barber_id FK
        bigint service_id FK
        bigint category_id FK
        int priority
        int rate_bps
        bigint fixed_amount_minor
    }
    COMMISSION_ENTRIES {
        bigint id PK
        bigint tenant_id FK
        bigint commission_rule_id FK
        bigint appointment_item_id FK
        bigint sale_id FK
        bigint barber_id FK
        bigint commission_amount_minor
        datetime earned_at
    }
    COMMISSION_ADJUSTMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint commission_entry_id FK
        bigint amount_minor
        string reason
    }
    COMMISSION_SETTLEMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint barber_id FK
        date period_start
        date period_end
        string status
        bigint total_minor
    }
    COMMISSION_SETTLEMENT_ITEMS {
        bigint id PK
        bigint tenant_id FK
        bigint settlement_id FK
        bigint commission_entry_id FK
        bigint commission_adjustment_id FK
        bigint amount_minor
    }
    PAYMENT_METHODS {
        bigint id PK
        bigint tenant_id FK
        string code
        string type
        boolean active
    }
    CASH_SESSIONS {
        bigint id PK
        bigint tenant_id FK
        bigint branch_id FK
        string status
        bigint counted_cash_minor
    }
    CASH_MOVEMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint cash_session_id FK
        string type
        bigint amount_minor
    }
    SALE_ADJUSTMENTS {
        bigint id PK
        bigint tenant_id FK
        bigint sale_id FK
        string type
        bigint amount_minor
    }
    SALE_PROMOTIONS {
        bigint id PK
        bigint tenant_id FK
        bigint sale_id FK
        bigint promotion_id FK
        bigint coupon_id FK
        bigint discount_minor
    }
    PROMOTIONS {
        bigint id PK
        bigint tenant_id FK
        string name
        string status
    }
    COUPONS {
        bigint id PK
        bigint tenant_id FK
        bigint promotion_id FK
        string code
        string status
    }
```

## 6. Lealtad y promociones

```mermaid
erDiagram
    TENANTS ||--o{ LOYALTY_PROGRAMS : configura
    LOYALTY_PROGRAMS ||--o{ LOYALTY_PROGRAM_VERSIONS : versiona
    LOYALTY_PROGRAM_VERSIONS ||--o{ LOYALTY_EARNING_RULES : define
    SERVICES ||--o{ LOYALTY_EARNING_RULES : aplica
    SERVICE_CATEGORIES ||--o{ LOYALTY_EARNING_RULES : aplica
    CUSTOMERS ||--o| LOYALTY_CARDS : posee
    LOYALTY_CARDS ||--o{ LOYALTY_ACCOUNTS : contiene
    LOYALTY_PROGRAMS ||--o{ LOYALTY_ACCOUNTS : balancea
    LOYALTY_ACCOUNTS ||--o{ LOYALTY_LEDGER_ENTRIES : mueve
    LOYALTY_ACCOUNTS ||--o{ LOYALTY_REDEMPTIONS : canjea
    LOYALTY_REWARDS ||--o{ LOYALTY_REDEMPTIONS : entrega
    SALES ||--o| LOYALTY_REDEMPTIONS : aplica
    TENANTS ||--o{ PROMOTIONS : publica
    PROMOTIONS ||--o{ COUPONS : emite
    CUSTOMERS ||--o{ COUPONS : recibe
    SALES ||--o{ SALE_PROMOTIONS : usa
    PROMOTIONS ||--o{ SALE_PROMOTIONS : aplica
    COUPONS ||--o{ SALE_PROMOTIONS : canjea

    LOYALTY_PROGRAMS {
        bigint id PK
        bigint tenant_id FK
        string name
        string type
        string status
        bigint current_version_id FK
    }
    LOYALTY_PROGRAM_VERSIONS {
        bigint id PK
        bigint tenant_id FK
        bigint program_id FK
        int version
        string status
        string earn_basis
        int expiry_days
    }
    LOYALTY_EARNING_RULES {
        bigint id PK
        bigint tenant_id FK
        bigint program_version_id FK
        bigint service_id FK
        bigint category_id FK
        int points_per_unit
        int visits_per_visit
        int priority
    }
    LOYALTY_CARDS {
        bigint id PK
        bigint tenant_id FK
        bigint customer_id FK
        char token_hash UK
        string status
    }
    LOYALTY_ACCOUNTS {
        bigint id PK
        bigint tenant_id FK
        bigint card_id FK
        bigint program_id FK
        int balance_points
        int balance_visits
        int version
    }
    LOYALTY_LEDGER_ENTRIES {
        bigint id PK
        bigint tenant_id FK
        bigint account_id FK
        string entry_type
        int points_delta
        int visits_delta
        char idempotency_key
        datetime occurred_at
    }
    LOYALTY_REWARDS {
        bigint id PK
        bigint tenant_id FK
        bigint program_id FK
        string name
        int cost_points
        string status
    }
    LOYALTY_REDEMPTIONS {
        bigint id PK
        bigint tenant_id FK
        bigint account_id FK
        bigint reward_id FK
        bigint points_cost
        string status
        char idempotency_key
    }
    PROMOTIONS {
        bigint id PK
        bigint tenant_id FK
        string name
        string status
        boolean stackable
    }
    COUPONS {
        bigint id PK
        bigint tenant_id FK
        bigint promotion_id FK
        string code
        string status
    }
    SALE_PROMOTIONS {
        bigint id PK
        bigint tenant_id FK
        bigint sale_id FK
        bigint promotion_id FK
        bigint coupon_id FK
        bigint discount_minor
    }
```

## 7. Planes, versiones y suscripciones

```mermaid
erDiagram
    PLANS ||--o{ PLAN_VERSIONS : publica
    PLAN_VERSIONS ||--o{ PLAN_FEATURES : contiene
    TENANTS ||--o{ SUBSCRIPTIONS : contrata
    PLAN_VERSIONS ||--o{ SUBSCRIPTIONS : referencia
    SUBSCRIPTIONS ||--o{ SUBSCRIPTION_EVENTS : registra
    SUBSCRIPTIONS ||--o{ SUBSCRIPTION_PLAN_CHANGES : cambia
    PLAN_VERSIONS ||--o{ PLAN_CHANGE_APPLICATIONS : publica
    PLAN_VERSIONS ||--o{ SUBSCRIPTION_PLAN_CHANGES : destino
    USERS ||--o{ PLAN_CHANGE_APPLICATIONS : autoriza

    PLANS {
        bigint id PK
        char public_id UK
        string key UK
        string name
        string status
    }
    PLAN_VERSIONS {
        bigint id PK
        bigint plan_id FK
        int version
        string status
        bigint price_minor
        char currency
        string billing_interval
        int trial_days
    }
    PLAN_FEATURES {
        bigint id PK
        bigint plan_version_id FK
        string feature_key
        boolean enabled
        int limit_value
        string overage_policy
    }
    PLAN_CHANGE_APPLICATIONS {
        bigint id PK
        bigint plan_version_id FK
        string applied_scope
        boolean applies_to_all
        bigint created_by_user_id FK
        datetime created_at
    }
    SUBSCRIPTIONS {
        bigint id PK
        bigint tenant_id FK
        bigint plan_version_id FK
        string status
        date current_period_start
        date current_period_end
        date trial_ends_at
        date grace_ends_at
    }
    SUBSCRIPTION_EVENTS {
        bigint id PK
        bigint subscription_id FK
        string event_type
        datetime created_at
    }
    SUBSCRIPTION_PLAN_CHANGES {
        bigint id PK
        bigint subscription_id FK
        bigint from_plan_version_id FK
        bigint to_plan_version_id FK
        string apply_mode
        date effective_at
        string status
    }
```

## 8. Integración entre dominios

```mermaid
flowchart LR
    TENANT[Tenant / Sucursal] --> IDENT[Identidad y RBAC]
    IDENT --> CAT[Catálogo y barberos]
    CAT --> AGENDA[Agenda y walk-ins]
    IDENT --> CLIENTES[Clientes]
    CLIENTES --> AGENDA
    AGENDA --> VENTAS[Ventas y pagos]
    VENTAS --> COMISIONES[Comisiones]
    VENTAS --> LEALTAD[Lealtad y promociones]
    CLIENTES --> LEALTAD
    PLANES[Planes y suscripciones] --> TENANT
    PLANES --> LIMITES[Límites y features]
    COMISIONES --> LIQUIDACIONES[Liquidaciones y caja]
    AGENDA --> COMUNICACION[Notificaciones]
    VENTAS --> COMUNICACION
    LEALTAD --> COMUNICACION
    AUDITORIA[Auditoría] -.-> IDENT
    AUDITORIA -.-> AGENDA
    AUDITORIA -.-> VENTAS
    AUDITORIA -.-> LEALTAD
    AUDITORIA -.-> PLANES
```

## 9. Restricciones que no se expresan solo con el diagrama

- Solapamiento de citas: se controla con transacción y bloqueo, no con una FK.
- Un tenant no puede referenciar entidades de otro: requiere FKs compuestas y validación.
- Un pago no debe duplicarse: requiere idempotencia y restricciones únicas.
- Un canje no debe duplicarse: requiere ledger idempotente y bloqueo de cuenta.
- Una suscripción vigente única: requiere índice generado.
- Una tarjeta por cliente/tenant: requiere único `(tenant_id, customer_id)`.
- Un plan publicado inmutable: requiere regla de aplicación y permisos, no solo esquema.
