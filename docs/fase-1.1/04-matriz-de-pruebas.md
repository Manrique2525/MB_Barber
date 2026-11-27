# Fase 1.1 — Matriz de pruebas

- **Fecha:** 2026-11-19
- **Motor:** MySQL 8.4.13 LTS; sin SQLite.
- **Comando principal:** `& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' artisan test --compact`
- **Resultado:** `{"tool":"phpunit","result":"passed","tests":67,"passed":67,"assertions":371,"duration_ms":10395}`

## 1. Cobertura por archivo

| Archivo | Pruebas | Área cubierta |
|---|---:|---|
| `tests/Feature/AuthenticationTest.php` | 8 | Login, normalización de email, rate limit, selección de tenant, logout y banderas de cookie. |
| `tests/Feature/TechnicalPagesTest.php` | 5 | Home, `/sistema` restringido con estado real, error 404. |
| `tests/Feature/TenantResolutionTest.php` | 10 | Resolución de slug/alias, fail-closed, permisos dashboard, sesión y FKs compuestas. |
| `tests/Feature/TenantSettingsTest.php` | 5 | Slugs reservados, aliases, unicidad y permisos de configuración. |
| `tests/Feature/BranchManagementTest.php` | 6 | CRUD por tenant, unicidad, permisos y update parcial. |
| `tests/Feature/CustomerManagementTest.php` | 10 | Normalización, duplicados permitidos, vínculo de usuario, detección D-14, update parcial y aislamiento. |
| `tests/Feature/ServiceManagementTest.php` | 8 | Precio en unidades menores, escalas 0/3/4, validación, unicidad, update parcial y aislamiento. |
| `tests/Feature/CurrencyTest.php` | 4 | Catálogo ISO 4217, escala canónica y rechazo de moneda inválida. |
| `tests/Unit/MoneyTest.php` | 7 | Conversiones, formatos, escalas, invalid formats y overflow. |
| `tests/Unit/PhoneNormalizerTest.php` | 3 | Normalización E.164. |
| `tests/Unit/ExampleTest.php` | 1 | Sanidad del runner. |
| **Total** | **67** | |

## 2. Matriz hallazgo → prueba

| Hallazgo | Prueba(s) | Resultado |
|---|---|---|
| B-1 | `CustomerManagementTest::test_a_user_from_another_tenant_cannot_be_linked`, `test_a_user_without_an_active_membership_cannot_be_linked`, `TenantResolutionTest::test_composite_foreign_keys_reject_cross_tenant_references` | Pasó |
| C-1 | `TenantSettingsTest::test_every_reserved_slug_is_rejected` | Pasó |
| C-2 | `AuthenticationTest::test_session_cookie_flags_follow_the_https_configuration` | Pasó |
| C-3 | `TechnicalPagesTest::test_guest_cannot_view_the_system_status_page`, `test_owner_can_view_real_system_status_without_sensitive_details`, `test_staff_cannot_view_the_system_status_page` | Pasó |
| C-4 | `ServiceManagementTest::test_prices_use_the_currency_scale_of_each_tenant` | Pasó |
| C-5 | `MoneyTest::test_it_rejects_amounts_that_overflow_the_minor_unit_storage`, `test_it_supports_scales_from_zero_to_four`, `test_it_rejects_unsupported_scales` | Pasó |
| C-6 | `CurrencyTest` (4 pruebas), `ServiceManagementTest::test_prices_use_the_currency_scale_of_each_tenant` | Pasó |
| C-7 | `ServiceManagementTest::test_partial_update_preserves_boolean_flags_that_are_not_sent`, `BranchManagementTest::test_partial_update_preserves_is_active_when_it_is_not_sent` | Pasó |
| C-8 | `CustomerManagementTest::test_partial_update_preserves_the_linked_user` | Pasó |
| C-9 | `CustomerManagementTest::test_duplicate_candidates_are_reported_without_blocking_the_save`, `test_duplicate_detection_does_not_cross_tenants` | Pasó |
| C-10 | `TenantResolutionTest::test_tenant_scoped_queries_fail_closed_without_a_context`, `test_an_existing_record_cannot_be_moved_to_another_tenant` | Pasó |
| C-11 | `TenantResolutionTest::test_staff_without_tenant_view_permission_cannot_open_the_dashboard` | Pasó |
| C-12 | `AuthenticationTest::test_user_with_multiple_tenants_must_select_one`, `TenantResolutionTest::test_a_stale_membership_id_in_session_is_rejected` | Pasó |
| C-13 | `TenantResolutionTest::test_composite_foreign_keys_reject_cross_tenant_references` | Pasó |
| C-14 | `AuthenticationTest::test_login_accepts_uppercase_and_padded_email`, migración `2026_11_19_000002` aplicada | Pasó |
| AD-1 | `ServiceManagementTest::test_partial_update_preserves_boolean_flags_that_are_not_sent`, `BranchManagementTest::test_partial_update_preserves_is_active_when_it_is_not_sent`, `CustomerManagementTest::test_partial_update_preserves_the_linked_user` | Pasó |

## 3. Comandos de verificación final

| Comando | Resultado |
|---|---|
| `& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' artisan test --compact` | 67 passed, 371 assertions. |
| `& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' vendor/bin/pint --test` | `{"tool":"pint","result":"passed"}` |
| `npm run typecheck` | `tsc --noEmit` sin errores. |
| `npm run format:check` | `All matched files use Prettier code style!` |
| `npm run build` | Vite 8.3.8, 617 módulos transformados, build OK. |

## 4. Ajustes de formato aplicados antes de la verificación final

- Pint ajustó:
  - `app/Support/CustomerDuplicateDetector.php`
  - `app/Support/SystemStatus.php`
  - `database/migrations/2026_11_19_000002_normalize_email_columns.php`
- Prettier ajustó:
  - `resources/js/components/forms/CustomerForm.tsx`
  - `resources/js/pages/SystemStatus.tsx`

Después de esos ajustes se repitieron todas las verificaciones y quedaron en verde.
