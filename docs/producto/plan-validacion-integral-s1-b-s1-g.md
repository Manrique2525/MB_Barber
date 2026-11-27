# Plan de validación integral S1-B a S1-G

Documento de preparación operativa. No ejecuta pruebas, no conecta a bases de datos, no ejecuta migraciones y no concede autorizaciones. La autorización de S0/S1-A está agotada; este plan no la reutiliza.

## 1. Objetivo y alcance

Preparar un expediente técnico para validar de forma independiente, controlada y secuencial:

- S1-B: registro de organizaciones.
- S1-C: detalle de organizaciones.
- S1-D: directorio y detalle de administradores platform.
- S1-E: directorio y consulta de auditoría.
- S1-F: dashboard Super Admin.
- S1-G: navegación y experiencia de administración.

Alcance documental: inventario real de pruebas, matriz funcional y de seguridad, resolución estática de bloqueos, dependencias, riesgos, orden propuesto, estrategia de respaldo, conteos esperados, autorizaciones pendientes, criterios de aceptación y comandos exactos propuestos sin ejecutar.

Los únicos cambios de código aplicados son la reparación condicional de `000008` y las correcciones estáticas de identidad en tests Platform. No se implementan funcionalidades nuevas. No se asume funcionamiento por existencia de controladores, componentes o tests.

**Nomenclatura oficial:** la nomenclatura operativa vigente en el repositorio es `S1-D = administradores` y `S1-E = auditoría`, según `docs/producto/expediente-validacion-integrada-s0-s1-qa.md:38-39` y la matriz de permisos/capacidades. La nomenclatura invertida del prompt anterior (`S1-D = auditoría`, `S1-E = administradores`) queda registrada sólo como correspondencia histórica. No se cambian rutas, permisos, controladores ni módulos funcionales por corregir documentación.

## 2. Estado de S0/S1-A aprobado

Evidencia autorizada y agotada:

- Suite: `vendor/bin/phpunit -c phpunit.s0s1a.xml --testsuite PlatformS0S1A`.
- Resultado: 36 pruebas PASS, 452 assertions, 0 FAIL, 0 ERROR, 0 SKIPPED, `EXIT_CODE=0`.
- Base: `mb_barber_agenda32_test`, host `127.0.0.1`, puerto `3311`, contenedor `mb-barber-agenda31-validation`, MySQL `8.4.13`.
- Estado posterior verificado: `platform_admins=0`, `platform_admin_permission=0`, `platform_sessions=0`, `platform_audit_logs=0`, `platform_permissions=6` y `6` distintos, `tenants=0`, `branches=0`.
- Respaldo previo conservado: `%USERPROFILE%\Documents\MB Barber Backups\mb_barber_agenda32_test-s0s1a-revalidacion-20261125-141820-6694.sql`, SHA-256 `33C4D9162867213994987E7816DC6A522046B77A655A7CE7786A9E8ABAC85613`.

Ese resultado valida únicamente `tests/Feature/Platform/PlatformIsolationTest.php` y `tests/Feature/Platform/PlatformOrganizationsTest.php` (`phpunit.s0s1a.xml:8-11`). No cubre S1-B a S1-G.

## 3. Inventario real de suites

| Archivo | Suite(s) | Inclusión | Archivos Platform incluidos | Entorno declarado | Observación |
|---|---|---|---|---|---|
| `phpunit.xml:8-13` | `Unit`, `Feature` | `tests/Unit`, `tests/Feature` | 6 Unit + 7 Feature | `mb_barber_testing` en `127.0.0.1:3307` (`phpunit.xml:26-29`) | Cubre los 103 métodos Platform, pero apunta a base prohibida. `composer test` usa este archivo; no utilizar. |
| `phpunit.s0s1a.xml:8-11` | `PlatformS0S1A` | 2 archivos explícitos | `PlatformIsolationTest.php`, `PlatformOrganizationsTest.php` | `mb_barber_agenda32_test` en `127.0.0.1:3311` (`phpunit.s0s1a.xml:14-20`) | 36 métodos aprobados; no repetir. |
| `phpunit.agenda32.xml:8-10` | `Feature` | `tests/Feature/Agenda` | Ninguno | `mb_barber_agenda32_test` en `127.0.0.1:3311` | No cubre Platform. Contiene credenciales en claro (`phpunit.agenda32.xml:20-21`); no reproducirlas en evidencia. |
| `phpunit.s1-validation.xml` | `PlatformS1B`, `PlatformS1C`, `PlatformS1D`, `PlatformS1E`, `PlatformS1F` | 8 archivos explícitos | 5 Feature + 3 Unit de módulo | `mb_barber_agenda32_test` en `127.0.0.1:3311` | Nuevo, creado y validado estáticamente; 61 métodos; sin ejecutar. Excluye S0/S1-A, Unit transversal y agenda. |

### 3.1 Configuración independiente S1-B a S1-F

`phpunit.s1-validation.xml` se basa en la estructura de `phpunit.s0s1a.xml`: `bootstrap="vendor/autoload.php"`, `colors="true"`, `cacheDirectory=".phpunit.cache"`, `APP_ENV=agenda32-test`, `APP_KEY` de prueba no productivo, `BCRYPT_ROUNDS=4`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3311`, `DB_DATABASE=mb_barber_agenda32_test`, `CACHE_STORE=array`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync` y `SESSION_DRIVER=array`.

Verificación estática realizada:

- Sintaxis XML válida.
- Las 8 rutas declaradas existen.
- Único `DB_DATABASE`: `mb_barber_agenda32_test`.
- Sin `DB_USERNAME`, `DB_PASSWORD`, `3306`, `3307`, `mb_barber_testing`, `mb_barber_migration_audit` ni `mb_barber_stage2_integration`.
- No se modifica `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml` ni `config/database.php`.
- No incluye `tests/Feature/Agenda`, `PlatformIsolationTest.php` ni `PlatformOrganizationsTest.php`.
- No ejecutada; requiere autorización nueva.

Incluidas:

| Suite | Feature | Unit | Métodos |
|---|---|---|---:|
| `PlatformS1B` | `PlatformOrganizationCreationTest.php` | — | 12 |
| `PlatformS1C` | `PlatformOrganizationDetailsTest.php` | `PlatformOrganizationDetailsTest.php` | 9 + 3 |
| `PlatformS1D` | `PlatformAdminsTest.php` | `PlatformAdminDirectoryTest.php` | 10 + 3 |
| `PlatformS1E` | `PlatformAuditTest.php` | `PlatformAuditDirectoryTest.php` | 10 + 3 |
| `PlatformS1F` | `PlatformDashboardTest.php` | — | 11 |
| Total | 5 archivos / 52 métodos | 3 archivos / 9 métodos | 61 |

Quedan fuera deliberadamente: `PlatformIsolationTest.php` y `PlatformOrganizationsTest.php` (S0/S1-A aprobados), `PlatformPermissionCatalogTest.php` (catálogo transversal aprobado), `PlatformContextTest.php` y `AuditContextSanitizerTest.php` (S0 aprobado), toda la suite de agenda y todo el frontend.

Totales reales de código Platform tras la corrección de `PlatformAdminsTest`:

- Feature: 7 archivos, 88 métodos.
- Unit: 6 archivos, 15 métodos.
- Total PHPUnit Platform: 13 archivos, 103 métodos.
- No hay atributos PHPUnit (`#[Test]`, `#[DataProvider]`, `#[Group]`) en `tests/`; todos los métodos son `public function test_*`.
- Frontend: 12 archivos `*.test.ts/tsx`, 63 pruebas reales; 7 corresponden a S1-G. No hay Jest, Playwright, Cypress ni E2E configurados.

## 4. Inventario de pruebas por módulo

### 4.1 Archivos solicitados expresamente

| Nombre | Ruta | Métodos reales | Estado |
|---|---|---:|---|
| `PlatformDashboardTest` | `tests/Feature/Platform/PlatformDashboardTest.php` | 11 | Existe; incluido en `phpunit.s1-validation.xml`. |
| `PlatformAdminsTest` | `tests/Feature/Platform/PlatformAdminsTest.php` | 10 | Existe; deficiencia de identidad corregida estáticamente; no ejecutado. |
| `PlatformAuditTest` | `tests/Feature/Platform/PlatformAuditTest.php` | 10 | Existe; incluido en `phpunit.s1-validation.xml`. |
| `PlatformOrganizationCreationTest` | `tests/Feature/Platform/PlatformOrganizationCreationTest.php` | 12 | Existe; incluido en `phpunit.s1-validation.xml`. |
| `PlatformOrganizationDetailsTest` | `tests/Feature/Platform/PlatformOrganizationDetailsTest.php` | 9 | Existe; incluido en `phpunit.s1-validation.xml`. |
| `PlatformOrganizationDetailsTest` (Unit) | `tests/Unit/Platform/PlatformOrganizationDetailsTest.php` | 3 | Existe; mismo nombre corto que el Feature. Usar ruta completa en comandos. |

### 4.2 Feature Platform

| Módulo | Archivo | Métodos | Transacción | Dentro de `PlatformS0S1A` |
|---|---|---:|---|---|
| S0 | `tests/Feature/Platform/PlatformIsolationTest.php` | 26 | `DatabaseTransactions` (`:29`) | Sí |
| S1-A | `tests/Feature/Platform/PlatformOrganizationsTest.php` | 10 | `DatabaseTransactions` (`:23`) | Sí |
| S1-B | `tests/Feature/Platform/PlatformOrganizationCreationTest.php` | 12 | `DatabaseTransactions` (`:24`) | No |
| S1-C | `tests/Feature/Platform/PlatformOrganizationDetailsTest.php` | 9 | `DatabaseTransactions` (`:23`) | No |
| S1-D administradores | `tests/Feature/Platform/PlatformAdminsTest.php` | 10 | `DatabaseTransactions` (`:22`) | No |
| S1-E auditoría | `tests/Feature/Platform/PlatformAuditTest.php` | 10 | `DatabaseTransactions` (`:22`) | No |
| S1-F dashboard | `tests/Feature/Platform/PlatformDashboardTest.php` | 11 | `DatabaseTransactions` (`:22`) | No |

Inventario nominativo preparado fuera de la suite aprobada:

- **S1-B (12):** `test_platform_admin_can_create_organization_with_existing_owner`, `test_duplicate_slug_is_rejected_without_creating_organization`, `test_provided_slug_is_normalized_before_validation`, `test_duplicate_public_id_is_rejected_and_rolled_back`, `test_missing_owner_is_rejected`, `test_owner_linked_to_another_organization_keeps_original_membership`, `test_existing_owner_membership_is_idempotent`, `test_manage_permission_is_required_for_form_and_submission`, `test_tenant_session_cannot_open_or_submit_creation_form`, `test_provisioning_failure_rolls_back_everything`, `test_required_audit_failure_rolls_back_organization_creation`, `test_created_organizations_keep_memberships_isolated`.
- **S1-C (9):** `test_authorized_admin_can_view_existing_organization`, `test_unknown_organization_returns_not_found`, `test_internal_tenant_id_is_not_used_as_detail_identifier`, `test_view_permission_is_required`, `test_tenant_guard_cannot_open_platform_detail`, `test_detail_is_isolated_between_organizations`, `test_missing_owner_is_reported_as_unavailable`, `test_ambiguous_owner_is_reported_as_unavailable`, `test_counts_and_branch_relations_use_only_requested_tenant`.
- **S1-D administradores (10):** `test_authorized_admin_can_view_directory_without_internal_identifiers`, `test_authorized_admin_can_view_detail_with_catalog_permissions`, `test_platform_admin_reference_is_not_derived_from_user_identity`, `test_unknown_admin_returns_not_found`, `test_view_permission_is_required_and_denial_is_logged`, `test_tenant_guard_cannot_open_platform_admin_pages`, `test_pagination_and_stable_order_are_preserved`, `test_invalid_filters_are_ignored_safely`, `test_users_without_platform_admin_profile_are_not_enumerable`, `test_sensitive_information_is_not_exposed`.
- **S1-E auditoría (10):** `test_authorized_admin_can_view_safe_audit_events`, `test_view_permission_is_required_and_denial_is_logged`, `test_tenant_guard_cannot_open_platform_audit`, `test_invalid_filters_are_ignored_safely`, `test_reversed_or_too_wide_date_range_is_discarded`, `test_pagination_is_stable_and_actor_filter_uses_safe_identifiers`, `test_organization_filter_only_accepts_public_ids_of_tenant_events`, `test_tenant_audit_logs_are_not_mixed_into_platform_audit`, `test_sensitive_stored_values_are_never_exposed`, `test_empty_audit_list_is_supported`.
- **S1-F dashboard (11):** `test_authorized_admin_sees_all_executive_metrics`, `test_active_and_inactive_organizations_are_counted_by_is_active`, `test_branch_count_does_not_duplicate_relations`, `test_platform_admin_count_includes_all_real_statuses`, `test_recent_events_are_limited_ordered_and_sanitized`, `test_recent_organizations_are_limited_and_ordered`, `test_empty_platform_renders_safe_zero_values`, `test_dashboard_permission_is_required_and_denial_is_logged`, `test_tenant_guard_cannot_open_platform_dashboard`, `test_dashboard_does_not_bind_or_depend_on_tenant_context`, `test_sensitive_information_is_not_exposed_in_dashboard_props`.

### 4.3 Unit Platform

| Archivo | Métodos | BD | Incluido en `phpunit.s1-validation.xml` |
|---|---:|---|---|
| `tests/Unit/Platform/PlatformPermissionCatalogTest.php` | 2 | No | No; transversal aprobado |
| `tests/Unit/Platform/PlatformOrganizationDetailsTest.php` | 3 | No | Sí; S1-C |
| `tests/Unit/Platform/PlatformContextTest.php` | 2 | No | No; S0 aprobado |
| `tests/Unit/Platform/PlatformAuditDirectoryTest.php` | 3 | No | Sí; S1-E |
| `tests/Unit/Platform/PlatformAdminDirectoryTest.php` | 3 | No | Sí; S1-D |
| `tests/Unit/Platform/AuditContextSanitizerTest.php` | 2 | No | No; S0 aprobado |

Métodos: `test_catalog_contains_only_platform_permissions`, `test_unknown_permission_is_rejected`, `test_single_owner_is_available`, `test_missing_owner_is_not_available`, `test_ambiguous_owner_is_not_available`, `test_context_is_built_without_tenant_fields`, `test_context_is_immutable`, `test_only_allowlisted_details_are_returned`, `test_sensitive_and_free_text_details_are_ignored`, `test_details_are_limited_and_ordered`, `test_reference_is_opaque_stable_and_distinct`, `test_malformed_references_are_rejected_without_lookup`, `test_status_labels_match_real_platform_admin_statuses`, `test_sensitive_keys_are_removed_recursively`, `test_non_scalar_values_are_discarded_and_depth_is_limited`.

### 4.4 Frontend Platform

| Archivo | Pruebas reales | Estado documentado | Cobertura |
|---|---:|---|---|
| `resources/js/tests/PlatformBreadcrumbs.test.tsx` | 2 | Declarado ejecutado; no repetir sin cambio | Enlaces, último item sin link, items sin `href`. |
| `resources/js/tests/PlatformLayout.test.tsx` | 5 | Declarado ejecutado tras corrección de logout; no repetir sin cambio | Skip link, nav por permisos, activo, empty state, drawer, logout `/sistema/salida`. |
| Total S1-G automatizado | 7 | Sin E2E | No cubre páginas Dashboard/Organizations/Admins/Audit ni estados loading/error propios. |

No existen archivos `*.spec.*`, configuración Playwright/Cypress ni navegador instalado/configurado. `@vitest/browser-playwright` aparece sólo como peer opcional en `package-lock.json`, no como dependencia configurada.

### 4.5 Duplicados y desactualizaciones

- Fuera de `PlatformS0S1A`: 52 pruebas Feature de S1-B a S1-F y 15 Unit Platform. De éstas, 61 están en `phpunit.s1-validation.xml` y 6 Unit transversales quedan fuera.
- Fuera de `phpunit.agenda32.xml`: los 103 métodos Platform.
- Duplicados funcionales detectados:
  - Negación por falta de permiso dashboard en `PlatformIsolationTest.php:145` y `PlatformDashboardTest.php:202`.
  - Sesión tenant rechazada en `PlatformIsolationTest.php:117` y `PlatformDashboardTest.php:219`.
  - Contaminación `tenant_context` en `PlatformIsolationTest.php:153,175,209` y `PlatformOrganizationsTest.php:195,223,263`.
  - Rollback por fallo de auditoría en `PlatformIsolationTest.php:336`, `PlatformIsolationTest.php:513` y `PlatformOrganizationCreationTest.php:290`.
- Duplicados aceptables por capas distintas, pero con riesgo de mantenimiento; se recomienda data providers, no eliminación ciega.
- Desactualizaciones documentales que no se corrigen en este documento histórico:
  - `docs/producto/expediente-validacion-integrada-s0-s1-qa.md:13,34,35,55` dice 82 Feature, S0=23 y S1-A=8; el código real tiene 88, 26 y 10.
  - El mismo expediente `:12` dice frontend 62/62, pero `:55` dice 63; el inventario real es 63.
  - Documentos históricos como `revision-arquitectura-super-admin.md`, `matriz-permisos-super-admin.md` y `cierre-tecnico-contradicciones-s0.md` describen un estado anterior sin platform; no deben citarse como estado actual.

### 4.6 Resolución de PlatformAdminsTest

Diagnóstico estático:

| Concepto | Modelo | Evidencia |
|---|---|---|
| Identidad autenticable | `App\Models\User` | `config/auth.php:40-49`: el guard `platform` usa el provider `users`. |
| Perfil administrador platform | `App\Models\PlatformAdmin` | `app/Models/PlatformAdmin.php:21-38`: tabla `platform_admins`, `user_id`, relación `belongsTo(User::class)`. |
| Relación inversa | `User::platformAdmin(): HasOne` | `app/Models/User.php:43-45`. |
| Permisos del perfil | `PlatformAdmin::permissions(): BelongsToMany` | `app/Models/PlatformAdmin.php:51-58`, pivote `platform_admin_permission`, columna `permission`. |
| Reference pública | derivada de `platform_admins.id` | `app/Support/Platform/PlatformAdminDirectory.php:42-49`. |

El helper `createAdmin()` devuelve `[User, PlatformAdmin]`. Antes de la corrección, ocho llamadas destruían el primer elemento (`[$admin]`) y luego usaban esa variable como si fuera `PlatformAdmin`: `$admin->id`, `$admin->user`, `$admin->user_id` y `$admin->created_at`. Eso no comprobaba el contrato real: `actingAs()` necesita el `User`, mientras que la reference, el estado, `created_at` y `user_id` pertenecen al `PlatformAdmin`. Existía riesgo de que una assertion pasara por coincidencia de IDs entre `users.id` y `platform_admins.id`.

Corrección aplicada:

- `[$user, $admin] = $this->createAdmin()` cuando se necesitan ambas entidades; `[$user] = ...` cuando sólo se autentica.
- `actingAs($user, 'platform')` en todos los casos.
- `PlatformAdminDirectory::reference((int) $admin->id)` y fechas/estado del perfil `PlatformAdmin`.
- `actor_user_id` calculado con `$user->getAuthIdentifier()`.
- Helper ampliado con `$platformAdminId` opcional para construir un perfil con ID explícito sin alterar el modelo de datos.
- Nueva prueba `test_platform_admin_reference_is_not_derived_from_user_identity`: crea un perfil con ID `PHP_INT_MAX - 1`, verifica que la reference de `platform_admins.id` abre el detalle y que la reference derivada de `users.id` devuelve 404.
- No se cambia el diseño de identidad, las migraciones, los modelos ni las relaciones. La prueba nueva se ejecuta dentro de `DatabaseTransactions`; no crea administradores persistentes.
- Revisión extendida: `PlatformDashboardTest.php` y `PlatformOrganizationCreationTest.php` tenían la misma ambigüedad en varios callsites. Se ajustaron para autenticar siempre el `User` del helper, derivar `actor_user_id`/`actor_name` de ese `User` y pasar el `PlatformAdmin` del segundo elemento sólo a `auditSuccessCount()`. `PlatformAuditTest.php`, `PlatformOrganizationDetailsTest.php`, `PlatformIsolationTest.php` y `PlatformOrganizationsTest.php` no presentan mezclas demostrables: usan de forma consistente el `User` como actor o destructuran ambas entidades correctamente.

## 5. Matriz de cobertura funcional

| Funcionalidad | Backend | Frontend | Seguridad | Aislamiento | Auditoría | Estado de pruebas |
|---|---|---|---|---|---|---|
| S1-B registro | `PlatformOrganizationController::create/store` (`app/Http/Controllers/Platform/PlatformOrganizationController.php:38-73`), `StorePlatformOrganizationRequest` (`:14-68`), `PlatformOrganizationProvisioner` (`:21-56`), `TenantSlugService` (`:18-81`), `HasPublicId` (`app/Models/Concerns/HasPublicId.php:10-22`) | `resources/js/pages/Platform/Organizations/Create.tsx:9-142` | Permiso `platform.organizations.manage` en ruta (`routes/platform.php:32-42`) y `authorize()`; payload extra ignorado; slug reservado | No bindea `TenantContext`; roles/membresía con scope controlado; sin creación de password/sucursal | `ORGANIZATION_CREATED` con `required: true` (`PlatformOrganizationProvisioner.php:29-46`) | 12 Feature preparadas; **no ejecutadas** |
| S1-C detalle | `PlatformOrganizationDetails` (`app/Support/Platform/PlatformOrganizationDetails.php:14-114`), ruta por `public_id` (`routes/platform.php:36-38`) | `resources/js/pages/Platform/Organizations/Show.tsx:10-256` | 404 para ID interno; recheck de permiso; columnas explícitas; owner único/ambiguo sin elección arbitraria | Sin scope tenant en branches; búsqueda estricta por `public_id` | No escribe auditoría; acceso denegado se audita en middleware | 9 Feature + 3 Unit preparadas; **no ejecutadas** |
| S1-D administradores | `PlatformAdminController` (`app/Http/Controllers/Platform/PlatformAdminController.php:19-35`), `PlatformAdminDirectory` (`:42-193`), `PlatformAdminDetails` (`:12-73`), `PlatformAdminService` (`:17-155`) | `resources/js/pages/Platform/Admins/Index.tsx`, `Show.tsx` | Reference HMAC opaco; `hash_equals`; sin rutas de mutación; recheck de permiso | Guard platform; sin `TenantContext` | Mutaciones de servicio con `required: true`; denegación de lectura auditada | 10 Feature + 3 Unit preparadas; deficiencia de identidad corregida; **no ejecutadas** |
| S1-E auditoría | `PlatformAuditController` (`app/Http/Controllers/Platform/PlatformAuditController.php:15-24`), `PlatformAuditDirectory` (`app/Support/Platform/PlatformAuditDirectory.php:47-260`) | `resources/js/pages/Platform/Audit/Index.tsx:13-410` | Permiso `platform.audit.view`; whitelist; ULID; rango máximo 365 días; DTO con 6 etiquetas seguras | Tabla `platform_audit_logs` separada de `audit_logs` tenant | Consulta de auditoría; denegación auditada | 10 Feature + 3 Unit preparadas; **no ejecutadas** |
| S1-F dashboard | `PlatformDashboardController` (`app/Http/Controllers/Platform/PlatformDashboardController.php:18-27`), `PlatformDashboardMetrics` (`app/Support/Platform/PlatformDashboardMetrics.php:19-160`) | `resources/js/pages/Platform/Dashboard.tsx:33-349` | Permiso `platform.dashboard.view`; selects explícitos; sin contextos/IP/fingerprint | Rechaza `TenantContext`; consultas con `withoutGlobalScope('tenant')` donde corresponde | Eventos recientes saneados; `request_id` reflejado | 11 Feature preparadas; **no ejecutadas** |
| S1-G navegación | `HandlePlatformInertiaRequests` (`app/Http/Middleware/Platform/HandlePlatformInertiaRequests.php:20-47`), logout (`routes/platform.php:56-57`, `PlatformSessionController.php:86-105`) | `platformNavigation.ts:16-70`, `PlatformLayout.tsx:14-253`, `PlatformNav.tsx:13-33`, `PlatformBreadcrumbs.tsx:9-45` | Ocultación por permisos es UX; autoridad real está en middleware y rechecks backend | Guard/cookie platform separado; logout no destruye sesión tenant | `LOGOUT` auditado (`PlatformSessionController.php:91-98`) | 7 frontend declarados ejecutados; verificación visual pendiente |

## 6. Matriz de seguridad transversal

| Control | Evidencia de implementación | Estado de validación |
|---|---|---|
| Guard `platform` frente a tenant | `config/auth.php:40-49`, `PlatformServiceProvider.php:20-38,43-56`, cookie dedicada `config/platform.php:4-17` | Validado en S0 para login/cookie; revalidar por módulo en S1-B..F |
| `PlatformContext` | `app/Support/Platform/PlatformContext.php:15-71`; inmutable, sin campos tenant, HMAC de sesión, UA recortado | 2 Unit aprobadas; riesgo menor por `X-Request-Id` sin whitelist |
| `TenantContext` | Limpieza en login (`PlatformSessionController.php:23`) y rechazo en `PreventTenantContextInPlatform.php:16-37` | Validado en S0/S1-A con formas raíz, planas y anidadas |
| Middleware y prioridades | Grupo en `bootstrap/app.php:39-47`; aliases `:49-58`; prioridades `:60-62` con `RejectContaminatedPlatformSession` antes de `StartPlatformSession` | Validado estáticamente y en S0; no cambiar sin nueva autorización |
| Permisos backend | `routes/platform.php:24-54`, `PlatformPermissionCatalog.php:7-17`, `EnsurePlatformPermission` (`app/Http/Middleware/Platform/EnsurePlatformPermission.php:13-40`), rechecks en servicios | Implementado; pruebas S1-B..F preparadas pero no ejecutadas |
| Protección IDOR | Detalle por `public_id`; reference opaco con `hash_equals`; sin IDs internos en respuestas | Corregido en `PlatformAdminsTest`; ejecución pendiente |
| Acceso directo a rutas | Cadena `platform.auth`, `platform.active`, `platform.no-tenant`, `platform.context`, `platform.permission:*` | Rutas verificadas; ejecución pendiente |
| Saneamiento | `AuditContextSanitizer.php:13-56`, `PlatformAuditDirectory::safeDetails()` (`:200-260`), selects explícitos en dashboard/admin/detalle | Implementado por clave y DTO; riesgo de secretos bajo claves no sensibles |
| Auditoría fail-closed | `PlatformAuditLogger.php:96-105`; `required: true` en login, creación de organización, mutaciones de admin y violaciones de contexto | Validado en S0 y S1-B preparado; ejecución S1-B..F pendiente |
| Separación platform/tenant | `platform_audit_logs` vs `audit_logs`, guard/sesión/cookie separados, `withoutGlobalScope('tenant')` controlado | Validado parcialmente en S0/S1-A; S1-E auditoría preparada |
| Información interna | Sin `id` interno, `email_normalized`, password, token, IP, fingerprint ni contexto crudo en DTOs | Implementado; requiere ejecución de assertions `missing(...)` en S1-D/E/F |

## 7. Dependencias, prerrequisitos y dictamen de 000008

1. Autorización específica y no agotada para usar `mb_barber_agenda32_test` en `127.0.0.1:3311`, contenedor `mb-barber-agenda31-validation`.
2. Verificación previa de base, host, puerto, contenedor y versión MySQL desde Laravel y desde MySQL. Cualquier discrepancia detiene el proceso.
3. Respaldo completo nuevo, fuera del repositorio, con nombre único, SHA-256 y marcadores estructurales. No reutilizar ni sobrescribir el respaldo de S0/S1-A.
4. Decisión arquitectónica resuelta sobre la migración `000008`: conservarla como reparación condicional, detallada abajo.
5. Estado QA requerido antes de empezar: sin administradores platform persistentes, sin asignaciones de permisos, sin sesiones platform, sin auditoría platform y catálogo de 6 permisos. El último estado verificado tras S0/S1-A cumplía esto; debe reverificarse con autorización nueva.
6. Identidad QA: no existe identidad creada ni autorizada en el repositorio. No inventarla.
7. Permisos: catálogo real en `PlatformPermissionCatalog.php:7-17`. El permiso `platform.admins.manage` existe pero no tiene ruta/UI; no debe concederse por defecto.
8. Automatización Feature: los tests crean `User`, `PlatformAdmin`, `permissions()->sync()`, tenants, sesiones y auditoría dentro de `DatabaseTransactions`; requieren autorización para ejecutar escrituras transaccionales, pero no una identidad persistente previa.
9. Verificación visual: sí requiere identidad platform existente y autorizada, con sesión real, permisos reales y navegación autenticada.
10. Frontend: no requiere BD ni navegador para los 7 tests S1-G; la revisión visual sí requiere navegador y sesión.

### 7.1 Dictamen técnico de `2026_11_25_000008_repair_platform_admin_permission_permission_foreign_key.php`

| Aspecto | Conclusión estática |
|---|---|
| FK de `000002` | `database/migrations/2026_11_25_000002_create_platform_permissions_table.php:23` declara `string('permission', 100)->constrained('platform_permissions', 'slug')->cascadeOnUpdate()->cascadeOnDelete()`. |
| Nombre físico esperado | Laravel deriva `platform_admin_permission_permission_foreign` de tabla + columna. El índice de soporte creado por MySQL usa el mismo nombre porque no existe otro índice con `permission` como columna inicial. El único `unique(['platform_admin_id','permission'])` no sirve como índice inicial para la FK por `permission` solo. |
| Formulación original de `000008` | Creaba ciegamente el índice `platform_admin_permission_permission_index` y una FK con el mismo nombre `platform_admin_permission_permission_foreign`, por lo que podía colisionar en instalaciones nuevas. |
| Riesgo resuelto | `000008` ya no emite DDL incondicional: inspecciona `information_schema` antes de crear índice o FK. |
| Diferencia entre instalaciones | La reparación cubre instalaciones donde `000002` no dejó la FK física y también las que ya registraron `000008` como aplicada. Las instalaciones nuevas con FK correcta quedan intactas. |
| Coherencia con QA | El estado físico real de `mb_barber_agenda32_test` sigue sin verificarse en esta fase porque no hay autorización para consultar SQL. La migración falla cerrado ante cualquier estructura contradictoria. |

**Decisión arquitectónica aplicada:** conservar `000008` como reparación condicional y ejecutable. Retirarla habría dejado sin reparar instalaciones donde la FK de `000002` no quedó físicamente presente y donde `000008` ya figura como aplicada; no es una solución completa.

Comportamiento de `up()`:

| Caso | Comportamiento |
|---|---|
| Sin FK estructural sobre `permission` y sin colisión de nombre | Si no existe índice BTREE adecuado con `permission` como primera columna completa, crea `platform_admin_permission_permission_index`; después crea la FK `platform_admin_permission_permission_foreign` con `cascadeOnUpdate()` y `cascadeOnDelete()`. |
| FK correcta ya presente | No modifica nada y termina limpiamente. Exige que la tabla/columna referenciadas sean `platform_permissions.slug` en el mismo esquema, un único constraint y que `UPDATE_RULE`/`DELETE_RULE` sean `CASCADE`, coherente con `000002`. Cualquier otra regla se trata como definición divergente y falla cerrado. |
| FK presente con tabla o columna incorrectas, múltiples FKs sobre la columna, o nombre de constraint existente con otra definición | Lanza `RuntimeException` descriptiva; no intenta borrar ni recrear objetos ajenos. |
| Índice adecuado ya presente | No crea un índice duplicado; comprueba esquema, tabla, primera columna, `BTREE` y ausencia de prefijo parcial. Si el índice con el nombre esperado existe pero no es adecuado, falla cerrado. |

La implementación usa `Schema::getConnection()`, `getDatabaseName()` y consultas a `information_schema.key_column_usage`, `information_schema.table_constraints`, `information_schema.referential_constraints` e `information_schema.statistics`, siguiendo la convención ya presente en `2026_11_21_000004_add_tenant_unique_support_indexes.php`. Exige conexión MySQL y nombre de base no vacío; cualquier otra configuración falla cerrado.

**Rollback:** `down()` queda deliberadamente vacío. No puede determinar de forma segura si la FK/índice fueron creados por `000002` o por `000008`, por lo que no elimina objetos que podrían pertenecer a otra migración. Cualquier reversión requiere inspección física autorizada y una decisión manual; no es automática.

No se ejecutaron migraciones, consultas SQL ni verificaciones de base; no se creó otra migración. La verificación física posterior sigue pendiente de autorización.

## 8. Riesgos detectados y estado de bloqueos

| Prioridad | Riesgo | Evidencia | Estado / acción propuesta |
|---|---|---|---|
| Alta | Migración `000008` con riesgo de FK duplicada | `2026_11_25_000008_...php`; `2026_11_25_000002_...php:23`; `expediente...md:127-137`; §7.1 | **Resuelto estáticamente.** Conservada como reparación condicional; `up()` inspecciona esquema, no duplica índice/FK y falla cerrado ante estructuras contradictorias; `down()` vacío deliberado. Sigue pendiente la verificación física autorizada antes de cualquier `migrate`, rollback o `migrate:status` interpretado como evidencia. |
| Alta | Mezcla de `User` y `PlatformAdmin` en tests Platform además de `PlatformAdminsTest` | `PlatformDashboardTest.php`; `PlatformOrganizationCreationTest.php`; §4.6 | **Resuelto estáticamente.** Callsites ajustados para autenticar `User`, derivar actor desde `User` y pasar `PlatformAdmin` sólo a `auditSuccessCount()`. Sin ejecución; el resto de archivos revisados no muestra mezclas demostrables. |
| Alta | `PlatformAdminsTest` mezclaba `User` y `PlatformAdmin` | `tests/Feature/Platform/PlatformAdminsTest.php`, §4.6 | **Resuelto estáticamente.** Sin ejecución; la nueva prueba distingue ambas identidades. |
| Alta | Suites XML no cubrían S1-B..F | `phpunit.s0s1a.xml:8-11` | **Resuelto estáticamente.** `phpunit.s1-validation.xml` creado y validado; no ejecutado. |
| Alta | Nomenclatura S1-D/S1-E invertida en el prompt anterior | `plan-validacion-integral-s1-b-s1-g.md:20`, `expediente...md:38-39` | **Resuelto documentalmente.** Oficial: S1-D administradores, S1-E auditoría; sin cambios de código. |
| Media | `phpunit.xml` y `composer test` apuntan a `mb_barber_testing:3307`, base prohibida | `phpunit.xml:26-29`; `composer.json:47-50` | Prohibir `composer test` en este plan. |
| Media | No existe identidad QA ni permisos autorizados | `expediente...md:17,185`; `s1-registro-consulta-organizaciones.md:203-205`; `routes/platform.php:32-54` | Pedir aprobación explícita de identidad, sesión y permisos; no crear nada. |
| Media | Filtros inválidos de auditoría se ensanchan en lugar de rechazarse | `PlatformAuditDirectory.php:71-79,262-267` | Aceptar como comportamiento documentado o corregir con autorización; la prueba actual lo refleja. |
| Media | Login exige `platform.dashboard.view`, más estricto que módulos individuales | `PlatformSessionController.php:52,65-67` | La identidad QA debe tener `dashboard.view` aunque sólo se valide auditoría/administradores. |
| Media | Owner se vincula por email sin verificación de consentimiento/estado; mismos usuarios pueden ser owner de varias organizaciones | `StorePlatformOrganizationRequest.php:45-50`; `PlatformOrganizationController.php:53-61`; `TenantProvisioner.php:222-236` | Requiere decisión de producto; el test actual acepta multi-membresía. |
| Baja | `platform.admins.manage` huérfano y mutaciones de admin sin HTTP | `PlatformPermissionCatalog.php:11`; `routes/platform.php:48-54`; `PlatformAdminService.php:66-155` | No conceder ni probar como ruta hasta decisión formal. |
| Baja | `X-Request-Id` controlado por cliente sin whitelist | `PlatformContext.php:31-34`; `PlatformAuditLogger.php:87` | Revisar saneamiento futuro; no bloquea S1-B..G. |
| Baja | Saneamiento por clave, no por valor | `AuditContextSanitizer.php:45-56` | Monitorizar; la lectura pública usa DTO whitelist. |
| Baja | Nav/fallback y breadcrumbs con duplicidad de literales | `PlatformLayout.tsx:27`; `Dashboard.tsx:64`; `platformNavigation.ts:20,27,33,39,67` | Alinear en futura corrección; no cambiar en esta validación. |

## 9. Orden propuesto de ejecución

Secuencial, sin concurrencia y con parada inmediata ante cualquier fallo:

1. Pre-verificación de entorno y autorización vigente.
2. Decisión arquitectónica sobre `000008` ya registrada como reparación condicional (§7.1); verificación física autorizada de migraciones, sin DDL destructivo ni SQL no autorizado.
3. Respaldo nuevo y verificación de hash; conservar el respaldo de S0/S1-A.
4. No repetir S0/S1-A: ya aprobado con evidencia agotada; sólo se reutiliza como prerrequisito documental.
5. S1-B: `phpunit.s1-validation.xml --testsuite PlatformS1B` (12), identidad corregida estáticamente.
6. S1-C: `phpunit.s1-validation.xml --testsuite PlatformS1C` (9 Feature + 3 Unit).
7. S1-D administradores: `phpunit.s1-validation.xml --testsuite PlatformS1D` (10 Feature + 3 Unit), ya corregido estáticamente.
8. S1-E auditoría: `phpunit.s1-validation.xml --testsuite PlatformS1E` (10 Feature + 3 Unit).
9. S1-F dashboard: `phpunit.s1-validation.xml --testsuite PlatformS1F` (11), identidad corregida estáticamente.
10. S1-G frontend: `PlatformBreadcrumbs.test.tsx` y `PlatformLayout.test.tsx` sólo si hay cambio desde la última ejecución; si no, registrar evidencia previa y no repetir.
11. S1-G visual: navegación autenticada con identidad QA existente y autorizada.
12. Cierre: conteos posteriores, hash del respaldo, matriz de evidencias y veredicto.

No repetir la suite Unit completa ni la suite Frontend completa sin cambio que lo justifique.

## 10. Estrategia de respaldo y recuperación

- Respaldo completo de `mb_barber_agenda32_test` fuera del repositorio, en `%USERPROFILE%\Documents\MB Barber Backups\`.
- Nombre único con timestamp; nunca sobrescribir `mb_barber_agenda32_test-s0s1a-revalidacion-20261125-141820-6694.sql`.
- Redirigir stdout y stderr a archivos separados; exigir `.err` vacío y `LASTEXITCODE=0`.
- Registrar SHA-256 y marcadores: `MySQL dump`, `CREATE DATABASE`, `USE mb_barber_agenda32_test`, `Dump completed`.
- Verificar hash antes y después de la validación; cualquier diferencia detiene el proceso.
- Restauración **nunca automática**: sólo con autorización explícita, identificando el respaldo exacto y el motivo.
- No generar respaldos durante esta fase documental.

## 11. Conteos esperados

Antes de iniciar, tras autorización nueva:

| Elemento | Conteo esperado |
|---|---:|
| `platform_admins` | 0 |
| `platform_admin_permission` | 0 |
| `platform_sessions` | 0 |
| `platform_audit_logs` | 0 |
| `platform_permissions` | 6 |
| `platform_permissions` distintos | 6 |
| `tenants` | 0 |
| `branches` | 0 |

Resultados esperados por ejecución autorizada:

| Bloque | Pruebas | FAIL/ERROR/SKIPPED | Assertions |
|---|---:|---|---|
| S1-B | 12 | 0 | Capturar; no estimar |
| S1-C | 9 Feature + 3 Unit | 0 | Capturar; no estimar |
| S1-D administradores | 10 Feature + 3 Unit | 0 | Capturar; no estimar |
| S1-E auditoría | 10 Feature + 3 Unit | 0 | Capturar; no estimar |
| S1-F dashboard | 11 | 0 | Capturar; no estimar |
| Total nueva configuración | 61 | 0 | Capturar |
| Feature nuevas acumuladas con S0/S1-A | 88 | 0 | Capturar |
| S1-G automatizado | 7 | 0 | Capturar; no estimar |

Después de cada bloque y al cierre: mismos conteos de base que antes; cualquier administrador, permiso asignado, sesión, auditoría, tenant o sucursal persistente se considera contaminación y detiene la validación.

## 12. Autorizaciones pendientes y estrategia de identidad QA

### 12.1 Autorizaciones pendientes

1. Uso de `mb_barber_agenda32_test` en `127.0.0.1:3311`, contenedor `mb-barber-agenda31-validation`, con referencia de aprobación y operador.
2. Creación de un respaldo nuevo, sin sobrescribir el existente.
3. Verificación física autorizada posterior a la decisión ya registrada de `000008` como reparación condicional; no ejecutar `migrate`/rollback sin esa aprobación.
4. Ejecución de `phpunit.s1-validation.xml` con transacciones aisladas.
5. Uso de una identidad platform QA existente y previamente aprobada para verificación visual; no crearla en este plan.
6. Asignación o ampliación de permisos a esa identidad, si se requiere; autorización separada.
7. Ejecución de tests frontend y `npm run typecheck` si hay cambios frontend desde la aprobación previa.
8. Verificación visual autenticada con navegador y capturas.
9. Cierre documental de la nomenclatura oficial S1-D/S1-E y su correspondencia con el prompt anterior.

La autorización de S0/S1-A está agotada y no habilita ninguna de estas operaciones.

### 12.2 Identidad QA: requisitos y limitaciones

| Operación | Identidad | Permisos | Datos | Autorización requerida |
|---|---|---|---|---|
| Feature transaccional S1-B..F | `User` y `PlatformAdmin` creados por factories dentro de `DatabaseTransactions` | `permissions()->sync()` en la transacción; no identidad persistente | Todo se revierte; prohibida persistencia final | BD QA, backup, transacciones y ejecución de la nueva configuración |
| Verificación visual autenticada | Identidad platform QA existente, no creada aquí | `platform.dashboard.view` para login; además permiso del módulo que se observe | Sesión real y auditoría real generada por la navegación; no debe quedar contaminación no aprobada | Identidad, sesión, permisos y navegador |
| Crear administrador platform | Ninguna autorizada en este plan | No se asignan permisos | No se crea ningún `platform_admins` persistente | Autorización separada y aprobación de auditoría |
| Asignar/revocar permisos | Ninguna autorizada en este plan | Catálogo real de 6 permisos | No se modifica `platform_admin_permission` | Autorización separada; `platform.admins.manage` no se concede por defecto |

No se presupone que una identidad QA existente esté disponible. El login platform exige `platform.dashboard.view` (`PlatformSessionController.php:52,65-67`), por lo que una identidad con permisos individuales pero sin `dashboard.view` no es suficiente. `platform.admins.manage` está en el catálogo pero no tiene ruta/UI; no debe utilizarse como atajo para preparar QA.

## 13. Criterios de aceptación por módulo

- **S1-B:** 12/12 PASS, `EXIT_CODE=0`; slug normalizado y reservoir/duplicados rechazados; owner existente vinculado sin escapar de privilegios; rollback comprobado ante fallo de aprovisionamiento y ante auditoría `required`; sin usuario, password, sucursal ni permiso persistente.
- **S1-C:** 9/9 PASS más 3/3 Unit; resolución por `public_id`; ID interno devuelve 404; owner ausente/ambiguo no inventa identidad; conteos y branches del tenant solicitado; sin secretos ni campos internos.
- **S1-D administradores:** 10/10 PASS más 3/3 Unit; reference opaco derivado exclusivamente de `platform_admins.id`; la reference derivada de `users.id` no abre detalle; filtros y paginación estables; sin IDs internos, password, `remember_token`, `email_normalized` ni datos sensibles; denegación auditada; sin creación persistente.
- **S1-E auditoría:** 10/10 PASS más 3/3 Unit; permiso `platform.audit.view`; whitelist de filtros y fechas; paginación estable; ULID de organización; DTO saneado; sin mezcla con `audit_logs` tenant; denegación auditada.
- **S1-F dashboard:** 11/11 PASS; métricas sobre consultas reales; estados activo/inactivo por `is_active`; branches sin duplicación; administradores de todos los estados reales; eventos/organizaciones recientes limitados y saneados; estado vacío seguro; sin dependencia de `TenantContext`.
- **S1-G:** 7/7 frontend si se repite; navegación condicionada por permisos, ruta activa, drawer con foco/Escape, logout a `/sistema/salida`; verificación visual sin errores críticos, responsive y tema consistente.

## 14. Criterios de cierre integral

- Todas las autorizaciones pendientes registradas con identificador, operador y fecha.
- Entorno verificado sin discrepancias antes de cualquier ejecución.
- Respaldo nuevo con hash verificado y respaldo anterior intacto.
- Decisión sobre `000008` registrada como reparación condicional conservada, con comportamiento de `up()`/`down()` documentado; estado físico de migraciones confirmado sólo con autorización y sin DDL destructivo no autorizado.
- 61 métodos de `phpunit.s1-validation.xml` ejecutados secuencialmente, sin FAIL/ERROR/SKIPPED.
- La nueva prueba de distinción `User`/`PlatformAdmin` y las correcciones de identidad en `PlatformDashboardTest` y `PlatformOrganizationCreationTest` incluidas en los resultados S1-D y S1-F/S1-B respectivamente.
- S1-G declarado con evidencia previa o repetido sólo si hay cambio; verificación visual completada con identidad autorizada.
- Conteos finales de base idénticos a los iniciales; cero persistencia de admins, permisos, sesiones, auditorías, tenants y sucursales creados por tests.
- Evidencia adjunta por comando: comando exacto, BD/host/puerto/contenedor, salida completa, código de salida, pruebas, assertions, duración y hash del respaldo.
- Veredicto final emitido sólo con evidencia verificable; prohibido declarar aceptación por existencia de código o tests.

## 15. Comandos exactos propuestos, sin ejecutarlos

Pre-verificación documental/autorizada:

```powershell
php artisan about --env=agenda32-test --only=Environment
php artisan migrate:status --env=agenda32-test
```

Respaldo nuevo fuera del repositorio (plantilla; nombre único y sin secretos en evidencia):

```powershell
cmd /c "mysqldump --single-transaction --routines --triggers --hex-blob -h 127.0.0.1 -P 3311 -u <usuario> --password=<secreto> mb_barber_agenda32_test > \"%USERPROFILE%\Documents\MB Barber Backups\mb_barber_agenda32_test-s1b-s1g-<timestamp>.sql\" 2> \"%USERPROFILE%\Documents\MB Barber Backups\mb_barber_agenda32_test-s1b-s1g-<timestamp>.sql.err\""
```

Backend nuevo, secuencial y una sola vez cada suite tras autorización:

```powershell
vendor/bin/phpunit -c phpunit.s1-validation.xml --testsuite PlatformS1B
vendor/bin/phpunit -c phpunit.s1-validation.xml --testsuite PlatformS1C
vendor/bin/phpunit -c phpunit.s1-validation.xml --testsuite PlatformS1D
vendor/bin/phpunit -c phpunit.s1-validation.xml --testsuite PlatformS1E
vendor/bin/phpunit -c phpunit.s1-validation.xml --testsuite PlatformS1F
```

Frontend Platform, sólo si hay cambio desde la aprobación previa:

```powershell
npm test -- resources/js/tests/PlatformBreadcrumbs.test.tsx
npm test -- resources/js/tests/PlatformLayout.test.tsx
npm run typecheck
```

No ejecutar:

```powershell
composer test
vendor/bin/phpunit
vendor/bin/phpunit -c phpunit.xml
vendor/bin/phpunit -c phpunit.agenda32.xml
vendor/bin/phpunit -c phpunit.s0s1a.xml
npm test
php artisan migrate
php artisan db:seed
```

Verificación visual: sin comando automático; requiere sesión QA autorizada, navegador y capturas.

## 16. Corrección estática posterior a la ejecución S1-B/S1-F

Alcance autorizado: inspección, pruebas y documentación únicamente. No se ejecutó PHPUnit, Artisan con escritura, SQL, migraciones ni conexión a base de datos. No se reparó el `AUTO_INCREMENT` actual de `platform_admins`.

### 16.1 Causa raíz de los 419 en S1-B

`ValidatePlatformCsrfToken` extiende `PreventRequestForgery`, fuerza `runningUnitTests()` a `false` y acepta solicitudes cuando `Sec-Fetch-Site: same-origin` está presente (`hasValidOrigin()`). Las pruebas Platform que pasan envían esa cabecera; `PlatformOrganizationCreationTest.php` enviaba las POST sin ella, por lo que no había token ni origen válido y el middleware devolvía `419`.

Corrección: helper `postOrganization()` en `tests/Feature/Platform/PlatformOrganizationCreationTest.php` añade `Sec-Fetch-Site: same-origin` a las POST de `/sistema/organizaciones`. No se desactivó CSRF, no se agregó `withoutMiddleware()`, no se crearon excepciones de ruta y no se cambió `bootstrap/app.php`. Las pruebas siguen comprobando permisos, sesión contaminada, validación, rollback, auditoría obligatoria y aislamiento de memberships.

### 16.2 Causa raíz de los 1452 en S1-D/S1-E/S1-F

`tests/Feature/Platform/PlatformAdminsTest.php` forzaba `PHP_INT_MAX - 1` en `platform_admins.id`. Ese valor elevó el contador autoincremental de QA por encima del rango de PHP; los administradores creados después obtuvieron IDs que Eloquent/PDO reportó como `9223372036854775807`, y `permissions()->sync()` insertó ese valor en `platform_admin_permission.platform_admin_id`, violando la FK hacia `platform_admins.id`.

Corrección: se eliminó el parámetro de ID forzado de `createAdmin()` y el `forceFill(['id' => ...])`. La prueba de distinción crea un `User` adicional sin administrador para desfasar los contadores naturales, verifica `users.id > platform_admins.id` y confirma que la reference opaca abre el administrador pero no el usuario. No se fuerza ningún ID extremo ni se modifica la estructura de tablas, migraciones ni casts.

No se encontraron otros IDs extremos en la suite: las únicas coincidencias con `PHP_INT`/`922337` estaban en el test corregido; los otros `forceFill()` de Platform afectan `created_at` o `is_active`, no identificadores.

### 16.3 Aislamiento y medidas preventivas

`DatabaseTransactions` revierte filas creadas por los tests, pero no revierte contadores `AUTO_INCREMENT` ni garantiza efectos fuera de la conexión transaccional. En esta ejecución no quedaron filas persistentes, sí cambió el contador de `platform_admins`. Medidas propuestas: prohibir IDs forzados altos, crear identidades sólo por factories dentro de transacciones, usar contadores naturales o desfases controlados, verificar contadores antes/después de cada suite y tratar cualquier diferencia estructural no transaccional como evidencia a revisar. El contador actual sigue sin reparar y requiere decisión independiente.

### 16.4 Verificación estática y cierre

Se ejecutaron únicamente `php -l` sobre los archivos PHP modificados y Pint en modo verificación. No se ejecutó PHPUnit ni se conectó a ninguna base. Veredicto de esta fase: `CORRECCIONES ESTÁTICAS PREPARADAS`; queda pendiente una autorización independiente para reejecutar la validación.
