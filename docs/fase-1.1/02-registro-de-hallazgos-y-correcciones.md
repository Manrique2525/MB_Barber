# Fase 1.1 — Registro de hallazgos y correcciones

- **Fecha:** 2026-11-19
- **Auditoría de origen:** Fase 1, veredicto «no apta para cierre ni revisión funcional con datos reales».
- **Estado general:** Hallazgos B-1 y C-1 a C-14 corregidos en código; pendientes de revisión independiente.

## 1. Hallazgo BLOQUEANTE

| ID | Hallazgo original | Corrección | Evidencia | Estado |
|---|---|---|---|---|
| B-1 | Fuga cross-tenant de PII: `customers.user_id` podía apuntar a un usuario con membresía activa solo en otro tenant. | `CustomerRequest` valida `users.id` y membresía activa del `tenant_id` actual; FK compuesta `customers(tenant_id,user_id)` → `tenant_memberships(tenant_id,user_id)`; prueba de usuario ajeno y de membresía inactiva. | `app/Http/Requests/App/CustomerRequest.php`, `database/migrations/2026_11_19_000001_tenant_integrity_constraints.php`, `tests/Feature/CustomerManagementTest.php`. | Corregido |

## 2. Hallazgos de corrección obligatoria

| ID | Hallazgo original | Corrección | Archivos principales | Prueba | Estado |
|---|---|---|---|---|---|
| C-1 | Catálogo de slugs reservados incompleto frente a D-01. | Se ampliaron `auth`, `billing`, `platform`, `register`, `status`, `system` y se conservaron los já existentes. | `config/tenant.php`, `app/Http/Requests/App/TenantSettingsRequest.php`. | `TenantSettingsTest::test_every_reserved_slug_is_rejected`. | Corregido |
| C-2 | `SESSION_SECURE_COOKIE` dependía de variable manual y no seguía HTTPS. | Valor por defecto derivado de `APP_URL`: `str_starts_with(..., 'https://')`. `HttpOnly=true` y `SameSite=lax` verificados. | `config/session.php`, `tests/Feature/AuthenticationTest.php`. | `AuthenticationTest::test_session_cookie_flags_follow_the_https_configuration`. | Corregido |
| C-3 | `/sistema` público, con estados estáticos y contradicción sobre MySQL. | Ruta protegida por `auth` y gate `view-system-status` solo para propietarios activos. `SystemStatus` calcula conexión, migraciones y assets en la petición; no expone host, usuario ni credenciales. | `routes/web.php`, `app/Providers/AppServiceProvider.php`, `app/Support/SystemStatus.php`, `resources/js/pages/SystemStatus.tsx`. | `TechnicalPagesTest` (invitado redirigido, owner 200, staff 403). | Corregido |
| C-4 | Precio y validación hardcodeados a 2 decimales. | Escala del tenant aplicada en `ServiceRequest`, `Money`, `ServiceController`, `ServiceForm` y shared props. | `app/Http/Requests/App/ServiceRequest.php`, `app/Http/Controllers/App/ServiceController.php`, `resources/js/components/forms/ServiceForm.tsx`. | `ServiceManagementTest::test_prices_use_the_currency_scale_of_each_tenant`. | Corregido |
| C-5 | Desbordamiento del entero en conversión monetaria. | `Money::MAX_MINOR = PHP_INT_MAX`, comparación lexicográfica de dígitos antes del cast y validación de escala 0-4. | `app/Support/Money.php`. | `MoneyTest` (overflow, escala 0, escala 3, escala 4, escala inválida). | Corregido |
| C-6 | Moneda y escala arbitrarias; modelo con `MXN`/`2` hardcodeados. | Catálogo ISO 4217 con escala canónica en `config/currency.php`; `Currency::assertValid()` en `TenantProvisioner`; defaults del modelo trasladados a configuración, aprovisionador y factory. | `config/currency.php`, `app/Support/Currency.php`, `app/Support/TenantProvisioner.php`, `app/Models/Tenant.php`, `database/factories/TenantFactory.php`. | `CurrencyTest` (códigos, escalas, rechazo de moneda desconocida y escala inválida). | Corregido |
| C-7 | Updates parciales sobrescribían booleanos ausentes con `true`. | `ServiceController`, `BranchController` y `CustomerController` solo escriben flags cuando la petición los incluye. | Controladores `App/ServiceController.php`, `App/BranchController.php`, `App/CustomerController.php`. | Pruebas de update parcial en `ServiceManagementTest` y `BranchManagementTest`. | Corregido |
| C-8 | Editar un cliente sin `user_id` desvinculaba al usuario. | `CustomerRecord.user_id` expuesto por payload; `CustomerForm` inicializa el campo con el vínculo actual. | `app/Http/Controllers/App/CustomerController.php`, `resources/js/types/index.ts`, `resources/js/components/forms/CustomerForm.tsx`. | `CustomerManagementTest::test_partial_update_preserves_the_linked_user`. | Corregido |
| C-9 | D-14 no ofrecía detección de duplicados. | `CustomerDuplicateDetector` busca candidatos por email normalizado, teléfono E.164 y nombre normalizado, solo dentro del tenant, máximo 5, sin bloquear ni fusionar. El aviso se muestra en el formulario vía flash Inertia. | `app/Support/CustomerDuplicateDetector.php`, `app/Http/Controllers/App/CustomerController.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/components/forms/CustomerForm.tsx`, `resources/js/types/index.ts`. | `CustomerManagementTest` (candidatos reportados sin bloquear y sin cruce de tenants). | Corregido |
| C-10 | Scope global no fail-closed y registro podía moverse entre tenants. | `BelongsToTenant` lanza `LogicException` sin contexto y bloquea cambio de `tenant_id` en `updating`. | `app/Models/Concerns/BelongsToTenant.php`. | `TenantResolutionTest` (consulta sin contexto y movimiento de tenant). | Corregido |
| C-11 | Dashboard autorizado solo en frontend. | `DashboardController` ejecuta `abort_unless($context->hasPermission('tenant.view'), 403)`. | `app/Http/Controllers/App/DashboardController.php`. | `TenantResolutionTest::test_staff_without_tenant_view_permission_cannot_open_the_dashboard`. | Corregido |
| C-12 | Tenant preseleccionado y sesión no regenerada al seleccionar. | `SelectTenant` inicia en `null`; `show()` limpia contexto y sesión; `store()` regenera sesión antes de bind; `ResolveTenant` valida `membership_id` de sesión. | `resources/js/pages/Auth/SelectTenant.tsx`, `app/Http/Controllers/Auth/TenantSelectionController.php`, `app/Http/Middleware/ResolveTenant.php`. | `AuthenticationTest` y `TenantResolutionTest::test_a_stale_membership_id_in_session_is_rejected`. | Corregido |
| C-13 | FKs simples permitían referencias entre tenants. | Migración nueva agrega índice único `roles(tenant_id,id)` y reemplaza FKs simples por compuestas en `tenant_memberships` y `customers`. | `database/migrations/2026_11_19_000001_tenant_integrity_constraints.php`. | `TenantResolutionTest::test_composite_foreign_keys_reject_cross_tenant_references`. | Corregido |
| C-14 | Normalización de email dispersa e inconsistente. | `EmailNormalizer` centraliza trim + `mb_strtolower`; se usa en `User`, login,RateLimiter key, creación de tenant, clientes y detector de duplicados. Migración nueva backfillea `users` y `customers` con prechequeo de duplicados. | `app/Support/EmailNormalizer.php`, `app/Models/User.php`, `app/Http/Requests/Auth/LoginRequest.php`, `app/Console/Commands/CreateTenant.php`, `app/Http/Controllers/App/CustomerController.php`, `app/Support/CustomerDuplicateDetector.php`, `database/migrations/2026_11_19_000002_normalize_email_columns.php`. | `AuthenticationTest::test_login_accepts_uppercase_and_padded_email` y migración aplicada. | Corregido |

## 3. Hallazgo adicional detectado durante la regresión

| ID | Hallazgo | Corrección | Evidencia |
|---|---|---|---|
| AD-1 | En rutas anidadas `/app/{tenantSlug}/.../{id}`, el parámetro de ruta `tenantSlug` se asignaba al argumento del controlador esperado como `id` en `edit`, `update` y `destroy` de sucursales, clientes y servicios. Las pruebas de update válido no existían en Fase 1. | Se agregó el argumento `string $tenantSlug` antes del identificador del recurso en los tres controladores. | `app/Http/Controllers/App/BranchController.php`, `app/Http/Controllers/App/CustomerController.php`, `app/Http/Controllers/App/ServiceController.php`; pruebas de update parcial. |

## 4. Decisiones no alteradas

- No se aprobó ni implementó D-15: vinculación de cuentas multi-tenant.
- No se aprobó ni implementó D-08: consolidación de lealtad.
- No se aprobó ni implementó D-20: retención y anonimización.
- No se ejecutó fusión administrativa de clientes; D-14 solo quedó cubierta en su parte de detección.
- No se crearon módulos, tenants demo ni datos de producción.
