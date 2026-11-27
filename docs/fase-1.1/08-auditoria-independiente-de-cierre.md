# 08 — Auditoría independiente de cierre (Fase 1 y Fase 1.1)

- **Proyecto:** MB Barber
- **Fecha de auditoría:** 2026-11-19
- **Tipo:** auditoría independiente de cierre, de solo lectura sobre código/documentación/datos (con ejecuciones de verificación controladas)
- **Documentos de referencia:** `docs/fase-1/`, `docs/fase-1.1/`, `docs/fase-0.6.2/`, `docs/fase-0.6.4/` (ausente), `docs/fase-1.1/07-diagnostico-tecnico-y-reconciliacion.md`
- **Veredicto ejecutivo:** **C — NO APROBADA** (evidencia insuficiente para cierre por escenarios no verificables con base vacía y hallazgos/observaciones pendientes; ver §16)

> **Restricciones observadas:** no se modificó código, migraciones, documentación existente, `.env` ni configuraciones; no se instalaron/actualizaron dependencias; no se ejecutaron migraciones; no se crearon/eliminaron tablas; no se realizaron commits/push/despliegues. MySQL 8.4.13 como único motor (sin SQLite). No se exponen credenciales/secretos.
> **Desviación de proceso registrada:** se ejecutó `npm run build`, que generó/actualizó artefactos en `public/build/` (salida compilada). No se revirtió para evitar operaciones adicionales de modificación/eliminación. Ver §11 y §13.

## 1. Veredicto ejecutivo

La implementación auditada presenta coherencia técnica relevante con Fase 1 y las correcciones de Fase 1.1: stack efectivo en **Laravel 13.42.0** sobre **MySQL 8.4.13**, 18 tablas y 10 migraciones aplicadas, controles de aislamiento tenant en aplicación y restricciones compuestas en BD, y una suite automatizada **67 pruebas / 371 aserciones en verde** sobre MySQL de pruebas, además de Pint, typecheck, format check y route list exitosos.

No se identificaron, por la evidencia disponible, defectos clasificados como bloqueantes en el código/esquema inspeccionado. Sin embargo, la auditoría no puede considerar la evidencia **suficiente para aprobación de cierre** debido a: (1) base de datos operativa vacía, que impide verificar escenarios de compatibilidad/backfill con datos preexistentes y otros casos dependientes de datos reales (clasificados como NO VERIFICABLE); (2) desalineaciones documentales y de mensajes/localización; (3) efectos secundarios no previstos del build ejecutado durante la auditoría; y (4) ausencia de baseline Git y de revalidación independiente previa. Persisten además decisiones pendientes fuera del alcance corregido.

**No se declara Fase 1 cerrada ni Fase 1.1 aprobada. No se inicia Etapa 2.**

## 2. Metodología y alcance

**Método:** inspección estática de código, rutas, middleware, políticas, requests, modelos, migraciones, configuración, frontend y pruebas; contraste con documentación de fases; consultas SQL de solo lectura sobre `mb_barber` (entorno `migration`) vía `php artisan tinker --env=migration`; ejecución de verificaciones automatizadas y de calidad.

**Evidencia utilizada:** archivos del repositorio, `information_schema`/`@@version`/conteos, resultados de comandos, y resultados de la suite de pruebas (ejecución real en esta auditoría). No se aceptó documentación o nombres de pruebas como evidencia única: se contrastaron con implementación/esquema y, cuando aplica, con ejecución.

**Fuera de alcance / no realizado:** modificación de artefactos o datos, migraciones, instalación de dependencias, pruebas de carga/concurrencia real, validación con datos de negocio preexistentes, revisión de infraestructura externa no observable desde el repositorio.

## 3. Stack verificado

| Componente | Declarada | Bloqueada | Instalada | Ejecutada / observada | Evidencia |
|---|---|---|---|---|---|
| PHP (CLI auditoría/proyecto) | `^8.3` | — | — | **8.5.12** (CLI) | `php -v` (`C:\Users\desoft\Tools\PHP\8.5.12\php.exe`) |
| Composer | — | — | — | **2.10.2** (ejecutado bajo PHP 8.4.23 según aviso del binario) | `composer --version` |
| Laravel Framework | `^13.17` | **v13.42.0** | **13.42.0** | **13.42.0** | `composer.json/lock`, `Application::VERSION`, `artisan --version` |
| inertiajs/inertia-laravel | `^3.0` | **v3.7.0** | **v3.7.0** | resuelto | `composer.lock` |
| PHPUnit | `^12.5.12` (dev) | **12.5.44** | presente | **12.5.x** (suite ejecutada) | `composer.lock`, resultado test |
| Laravel Pint | `^1.27` (dev) | **v1.32.3** | presente | **pass** | `pint --test` |
| Node.js | — | — | — | **v24.16.0** | `node -v` |
| npm | — | — | — | **11.13.0** | `npm -v` |
| React / React DOM | 19.3.1 | 19.3.1 | **19.3.1** | — | `package.json/lock`, `node_modules` |
| @inertiajs/react | 3.11.0 | 3.11.0 | **3.11.0** | — | idem |
| TypeScript | 5.9.3 | 5.9.3 | **5.9.3** | **OK** (`tsc --noEmit`) | typecheck |
| Vite | 8.3.8 | 8.3.8 | **8.3.8** | build ejecutado (v8.3.8) | `npm run build` |
| Tailwind CSS | 4.3.5 | 4.3.5 | **4.3.5** | — | lock |
| MySQL servidor | 8.4 LTS objetivo | — | — | **8.4.13** | `select @@version`, schema `mb_barber` |
| BD/charset/collation | — | — | — | `mb_barber`, `utf8mb4`, `utf8mb4_unicode_ci` | `information_schema` / variables |
| Tablas / migraciones | — | — | — | **18 tablas**, **10 migraciones** aplicadas, sin pendientes | conteos, `migrations`, `migrate:status` |

**Configuración observada (sin secretos):** `DB_CONNECTION=mysql`, host/puerto 3307, bases `mb_barber` y `mb_barber_testing` según `.env`/`.env.testing`/`phpunit.xml`; `phpunit.xml` fuerza `DB_CONNECTION=mysql` para pruebas. No se muestran usuarios/contraseñas.

## 4. Auditoría B-1 y C-1 a C-14

Leyenda de estado: **CORREGIDO** (implementación y evidencia verificables en alcance actual), **PARCIAL**, **NO CORREGIDO**, **NO VERIFICABLE** (evidencia insuficiente por limitación objetiva).

| ID | Estado | Archivo y método / ubicación | Migración o constraint | Prueba real (ejecutada en suite) | Evidencia | Riesgo residual |
|---|---|---|---|---|---|---|
| B-1 | **CORREGIDO** (en alcance actual) | `app/Http/Requests/App/CustomerRequest.php` (`authorize`, `rules`, validación `user_id` con membresía activa del tenant), `app/Models/Customer.php`, `app/Models/Concerns/BelongsToTenant.php`, `app/Http/Controllers/App/CustomerController.php` | `2026_11_19_000001_tenant_integrity_constraints`: `customers_tenant_id_user_id_membership_foreign` `(tenant_id,user_id)->tenant_memberships(tenant_id,user_id)` ON DELETE RESTRICT; `UNIQUE(customers.tenant_id,user_id)`; prechequeos de datos inválidos/inactivos | `CustomerManagementTest::test_a_user_from_another_tenant_cannot_be_linked`, `test_a_user_without_an_active_membership_cannot_be_linked`, `test_partial_update_preserves_the_linked_user`; `TenantResolutionTest::test_composite_foreign_keys_reject_cross_tenant_references` (DB directa en test) | Validación app + scope tenant + FK compuesta presentes; suite MySQL en verde; BD operativa vacía sin inconsistencias detectadas | Si una membresía activa se desactiva posteriormente, el vínculo existente puede permanecer mientras la fila de membership exista (FK sigue válida); comportamiento deseado depende de regla de negocio futura. No verificable con datos históricos. |
| C-1 | **CORREGIDO** | `config/tenant.php` (`reserved_slugs`), `app/Support/TenantSlugService.php` (`assertAvailable`/`isReserved`), `app/Http/Controllers/App/TenantSettingsController.php` (uso de servicio) | — | `TenantSettingsTest::test_every_reserved_slug_is_rejected` (paramétrico sobre catálogo) | Catálogo ampliado incluye slugs de D-01 observados (`auth,billing,platform,register,status,system`, etc.); rechazo vía flujo de actualización | Lista reservada debe mantenerse alineada a futuras rutas públicas. |
| C-2 | **CORREGIDO** | `config/session.php` (`secure` derivado de `APP_URL` https, `http_only` true, `same_site` lax) | — | `AuthenticationTest::test_session_cookie_flags_follow_the_https_configuration` | Configuración efectiva y aserciones en prueba aprobada | En despliegues detrás de proxy, `APP_URL`/headers deben reflejar HTTPS real. |
| C-3 | **CORREGIDO** | `routes/web.php` (`/sistema` bajo `auth`+`can:view-system-status`), `app/Providers/AppServiceProvider.php` (gate owner activo), `app/Support/SystemStatus.php`, `resources/js/pages/SystemStatus.tsx` | — | `TechnicalPagesTest::test_guest_cannot_view_the_system_status_page`, `test_owner_can_view_real_system_status_without_sensitive_details`, `test_staff_cannot_view_the_system_status_page` | Respuesta restringida, estado calculado en servidor, sin exposición de credenciales/host en payload probado | Visibilidad limitada a owners activos según gate actual; cambio de criterio de acceso requeriría decisión explícita. |
| C-4 | **CORREGIDO** | `app/Http/Requests/App/ServiceRequest.php`, `app/Http/Controllers/App/ServiceController.php`, `app/Support/Money.php`, `resources/js/components/forms/ServiceForm.tsx`, props tenant (`currency_scale`) | `services.price_minor` unsigned bigint | `ServiceManagementTest::test_prices_use_the_currency_scale_of_each_tenant` (escalas 0/3/4) | Validación y formato dinámicos por escala de tenant | Ninguno adicional identificado en alcance. |
| C-5 | **CORREGIDO** | `app/Support/Money.php` (`MAX_MINOR`, regex, comparación de dígitos, escalas 0-4) | — | `MoneyTest` (overflow, escalas 0/3/4, inválidos, escala no soportada) | Conversión entera sin floats; rechazo de overflow y formatos inválidos | Límite acotado por `PHP_INT_MAX`/regex de entrada (diseño actual). |
| C-6 | **CORREGIDO** | `config/currency.php`, `app/Support/Currency.php`, `app/Support/TenantProvisioner.php`, `app/Models/Tenant.php`, `database/factories/TenantFactory.php` | — | `CurrencyTest` (códigos/escalas, rechazo desconocida/mismatch), provisión con validación | Catálogo y validación código/escala aplicados en aprovisionamiento | Catálogo estático; requiere mantenimiento ante cambios normativos. |
| C-7 | **CORREGIDO** | `app/Http/Controllers/App/BranchController.php`, `ServiceController.php`, `CustomerController.php` (uso de `$request->exists(...)` para flags) | — | `BranchManagementTest::test_partial_update_preserves_is_active_when_it_is_not_sent`, `ServiceManagementTest::test_partial_update_preserves_boolean_flags_that_are_not_sent`, `CustomerManagementTest::test_partial_update_preserves_the_linked_user` (cobertura parcial relacionada) | Flags ausentes no se fuerzan | Ninguno adicional identificado. |
| C-8 | **CORREGIDO** | `app/Http/Controllers/App/CustomerController.php` (payload), `resources/js/components/forms/CustomerForm.tsx`, tipos frontend | — | `CustomerManagementTest::test_partial_update_preserves_the_linked_user` | `user_id` expuesto/inicializado y preservado en update parcial | UX de edición de vínculo depende de entrada manual de ID (decisión de diseño actual). |
| C-9 | **CORREGIDO** | `app/Support/CustomerDuplicateDetector.php`, `app/Http/Controllers/App/CustomerController.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/components/forms/CustomerForm.tsx` | — | `CustomerManagementTest::test_duplicate_candidates_are_reported_without_blocking_the_save`, `test_duplicate_detection_does_not_cross_tenants` | Detección intra-tenant por señales normalizadas, no bloqueante, sin fusión | No incluye similitud difusa; sin flujo de fusión (fuera de alcance/pendiente). |
| C-10 | **CORREGIDO** | `app/Models/Concerns/BelongsToTenant.php` (fail-closed sin contexto, asignación/bloqueo en creating/updating) | — | `TenantResolutionTest::test_tenant_scoped_queries_fail_closed_without_a_context`, `test_an_existing_record_cannot_be_moved_to_another_tenant` | Excepciones ante ausencia de contexto o cambio de tenant | Consultas intencionales con `withoutGlobalScope` existen en puntos controlados (ver §5). |
| C-11 | **CORREGIDO** | `app/Http/Controllers/App/DashboardController.php` | — | `TenantResolutionTest::test_staff_without_tenant_view_permission_cannot_open_the_dashboard` | Autorización en servidor (`tenant.view`) | Ninguno adicional identificado. |
| C-12 | **CORREGIDO** | `resources/js/pages/Auth/SelectTenant.tsx`, `app/Http/Controllers/Auth/TenantSelectionController.php`, `app/Http/Middleware/ResolveTenant.php`, `app/Support/TenantSession.php` | — | `AuthenticationTest::test_user_with_multiple_tenants_must_select_one`, `TenantResolutionTest::test_a_stale_membership_id_in_session_is_rejected` | Selección explícita, limpieza/regeneración y validación de `tenant_id`/`membership_id` | Cobertura de concurrencia de sesiones no evaluada. |
| C-13 | **CORREGIDO** | `database/migrations/2026_11_19_000001_tenant_integrity_constraints.php`, `app/Models/TenantMembership.php`/`Role` | `UNIQUE roles(tenant_id,id)`, FK compuesta `tenant_memberships(tenant_id,role_id)->roles(tenant_id,id)`; `customers` compuesta a memberships | `TenantResolutionTest::test_composite_foreign_keys_reject_cross_tenant_references` | Constraints compuestas verificadas en `information_schema` y por prueba con inserciones directas fallidas | Ninguno adicional identificado. |
| C-14 | **CORREGIDO** (estado actual) | `app/Support/EmailNormalizer.php`, `app/Models/User.php`, `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Controllers/App/CustomerController.php`, `app/Console/Commands/CreateTenant.php`, `app/Support/CustomerDuplicateDetector.php` | `2026_11_19_000002_normalize_email_columns` (prechequeo duplicados, backfill chunked), unicidad `users.email_normalized` | `AuthenticationTest::test_login_accepts_uppercase_and_padded_email`; migración aplicada (`DONE`) | Normalización centralizada en puntos clave y columna normalizada actualizada | Backfill/compatibilidad con datos preexistentes diversos **NO VERIFICABLE** en BD vacía (ver §9). |

## 5. Seguridad multi-tenant

| Control | Observación | Evidencia |
|---|---|---|
| Resolución por slug y aliases | `ResolveTenant` normaliza slug, rechaza reservado/desconocido/inactivo (404), redirige alias a canónico (302, solo GET/HEAD) preservando query | `app/Http/Middleware/ResolveTenant.php`, `TenantSlugService`, pruebas de alias/404 |
| Contexto tenant | Contexto fijado en request; fail-closed en modelos tenant-scoped | `TenantContext`, `BelongsToTenant`, prueba sin contexto |
| Sesión asociada a tenant | Binding `tenant_id`/`membership_id`, validación estricta, rechazo de sesión cruzada o membership obsoleta | `TenantSession`, `ResolveTenant`, pruebas C-12/stale membership |
| Memberships activas/inactivas | Acceso denegado sin membership activa; vínculo de cliente exige membership activa del tenant | `ResolveTenant`, `CustomerRequest`, pruebas B-1 |
| Consultas Eloquent y aislamiento CRUD | Modelos con scope global; controladores buscan por `public_id` dentro del scope; policies verifican pertenencia/contexto/permisos | `Branch/Customer/Service` controllers, policies, tests cross-tenant 404/403 |
| Manipulación de IDs | Identificadores públicos (ULID) expuestos en rutas; recursos ajenos no resolubles en contexto del tenant | `HasPublicId`, controllers, tests edit/delete cross-tenant 404 |
| Fail-closed sin contexto | Consultas/updates sensibles lanzan excepción sin contexto o con intento de cambio de tenant | `BelongsToTenant`, pruebas |
| Aislamiento dashboard/sucursales/clientes/servicios | Dashboard con autorización servidor; recursos CRUD protegidos por `auth`+tenant+policies/permisos | Rutas, `DashboardController`, policies, feature tests |
| Usos de `withoutGlobalScope` | Localizados en autenticación/selección de tenant, gate de estado, conteos/provisión interna y soporte de sistema; filtran por usuario/tenant según caso | Búsqueda en `app/` (controladores auth/app, middleware, providers, supports) — sin exposición directa detectada al usuario final |

**Prueba de no acceso/modificación entre Tenant A y Tenant B:** cubierta por pruebas automatizadas aprobadas (404/403 en acceso cruzado, rechazo de vínculos/refs cross-tenant, imposibilidad de mover registros). No se realizaron pruebas manuales adicionales destructivas sobre `mb_barber`.

## 6. Autenticación y sesiones

| Aspecto | Estado observado | Evidencia |
|---|---|---|
| Normalización y unicidad global de email | `email_normalized` (trim + lower) centralizado; unicidad en `users.email_normalized` | `EmailNormalizer`, `User`, migraciones, login por `email_normalized` |
| Intentos fallidos y bloqueo | Rate limit (5 intentos), `Lockout`, clave por email normalizado+IP | `LoginRequest`, `AuthenticationTest::test_repeated_failed_logins_are_throttled` |
| Regeneración de sesión | Regeneración tras login/selección; invalidación+token en logout | `AuthenticatedSessionController`, `TenantSelectionController`, tests |
| Cookies | `HttpOnly=true`, `SameSite=lax`, `Secure` según `APP_URL` https | `config/session.php`, prueba C-2 |
| Selección explícita de tenant / sin preselección indebida | UI sin selección inicial; controlador obliga selección válida; usuario sin tenants no accede | `SelectTenant.tsx`, `TenantSelectionController`, `AuthenticatedSessionController`, tests |
| Protección de rutas y autorización por rol/tenant | `auth`, middleware `tenant`, policies, gate `/sistema` owner-only | `routes/web.php`, policies, `AppServiceProvider`, tests |
| Protección owner/privilegios | Actualización de settings y vista de sistema condicionadas a permisos/rol propietario | `TenantPolicy`, gate, `TenantSettingsRequest`, tests |

**Observación:** mensajes de validación de autenticación usan `trans('auth.failed')`/`trans('auth.throttle')` con `locale/en` y sin archivos de idioma de aplicación; pueden mostrarse en inglés según el paquete de idioma disponible. Ver §13.

## 7. Integridad MySQL

| Elemento | Resultado |
|---|---|
| Motor, versión, BD, charset/collation | MySQL 8.4.13, `mb_barber`, `utf8mb4`/`utf8mb4_unicode_ci` |
| Tablas | 18 (incluye tablas de framework y dominio tenant-scoped) |
| FLOAT/DOUBLE | Ninguna columna detectada en `information_schema` |
| Tipos monetarios/escala | `services.price_minor` bigint unsigned; `tenants.currency_scale` tinyint unsigned |
| Claves foráneas relevantes | `customers->tenants`, `customers(tenant_id,user_id)->tenant_memberships(tenant_id,user_id)`, `tenant_memberships->tenants/users` y `(tenant_id,role_id)->roles(tenant_id,id)`, `branches/services/roles/tenant_slugs->tenants`, pivote `permission_role` |
| Unicidad/índices | `tenants.slug/public_id`, `users.email/email_normalized`, `customers(tenant_id,user_id)` y índices por email/phone/nombre, `branches/services(tenant_id,name)`, `roles` uniques por tenant, `tenant_slugs.slug`, etc. |
| Integridad B-1/C-13 (datos actuales) | Sin violaciones detectables en consultas agregadas; conteos de dominio en 0 |

## 8. Dinero

| Aspecto | Observación | Evidencia |
|---|---|---|
| `Money::toMinor()` / `decimal()` / `format()` | Validación de escala (0-4), regex estricta, protección de overflow (`PHP_INT_MAX`), sin aritmética flotante para almacenamiento | `app/Support/Money.php`, `MoneyTest` |
| Escala por moneda/tenant | Escala provista por tenant y aplicada en validación/controlador/UI | `ServiceRequest`, `ServiceController`, `ServiceForm`, pruebas de escalas 0/3/4 |
| Validación ISO 4217 (catálogo) | Catálogo código→escala y validación de consistencia; rechazo de desconocidos/mismatch | `config/currency.php`, `Currency`, `CurrencyTest` |
| Valores extremos y desbordamiento | Rechazo probado | `MoneyTest::test_it_rejects_amounts_that_overflow_the_minor_unit_storage` |
| Columnas MySQL | Enteros adecuados (`price_minor` unsigned bigint), sin FLOAT/DOUBLE | esquema/migraciones |
| Defaults create/update | Controlados en controllers/requests (flags condicionales), defaults de modelo coherentes con dominio | controllers, models, tests C-7 |
| Moneda/escala con importes existentes | Configuración de tenant expone moneda/escala como solo lectura; actualización de settings limitada a nombre/slug | `TenantSettingsController/Request`, `Settings.tsx` — **inmutabilidad práctica en interfaz/controlador actual** |

No se introdujeron conversiones de divisas ni reglas fiscales.

## 9. Migraciones

| Aspecto | Observación |
|---|---|
| Inventario y orden | 10 archivos, 10 aplicadas en orden registrado (batches 1–4), sin pendientes |
| Compatibilidad/estructura | Crean tablas base, tenancy/RBAC, columnas normalizadas, CRUD de negocio e integridad compuesta; coherentes con esquema resultante |
| FKs, uniques, índices, tipos | Presentes y alineados a aislamiento y reglas auditadas (ver §7) |
| Backfill/normalización email | `000002` (users) y `2026_11_19_000002` (users/customers) con lógica de normalización; migración 2026 incluye prechequeo de duplicados y chunking. **NO VERIFICABLE** con datos preexistentes reales (BD vacía) |
| Prechequeos integridad (2026_11_19_000001) | Abortan ante roles/membresías/clientes inválidos antes de alterar esquema. **NO VERIFICABLE** contra casos reales preexistentes (BD vacía) |
| Reversibilidad/limitaciones | Métodos `down()` definidos; reversión puede no restaurar estado semántico original tras normalizaciones/datos transformados y depende del estado de datos/constraints en el momento del rollback. No ejecutado (prohibido) |

## 10. Funcionalidad

| Módulo | Resultado de auditoría |
|---|---|
| Autenticación | Login/logout, normalización email, rate limit, regeneración y flujo de tenants implementados y probados |
| Selección de tenant | Explícita, validada, sin preselección UI; binding de sesión correcto |
| Dashboard | Conteos tenant-scoped y autorización servidor `tenant.view` |
| Sucursales | CRUD, unicidad por tenant, aislamiento cross-tenant, flags parciales preservados |
| Clientes | CRUD, normalización email/teléfono, vínculo opcional a usuario del mismo tenant con membership activa, detección de duplicados no bloqueante intra-tenant, búsqueda/paginación, preservación de datos en updates parciales |
| Servicios | CRUD, precio en unidades menores con escala/moneda por tenant, validaciones, preservación de flags, aislamiento |
| Configuración del tenant | Edición de nombre/slug, historial/aliases, restricciones de slug y permisos |
| Página `/sistema` | Acceso restringido, estado real sin exposición de credenciales/host según pruebas |

**Mensajes/UX:** mayormente en español; excepción observable en mensajes de auth basados en traducciones del framework con locale por defecto `en` y sin recursos `lang/` en la app (ver §13).

## 11. Resultados de pruebas y calidad

| Verificación | Comando exacto | Resultado | Detalle |
|---|---|---|---|
| Pint (verificación) | `& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' vendor/bin/pint --test` | **PASS** (exit 0) | `{"tool":"pint","result":"passed"}` |
| TypeScript typecheck | `npm run typecheck` | **OK** (exit 0) | `tsc --noEmit` sin errores |
| Format check | `npm run format:check` | **OK** (exit 0) | Prettier: “All matched files use Prettier code style!” |
| Route list | `& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' artisan route:list --except-vendor` | **OK** (exit 0) | 28 rutas listadas |
| PHP lint | `php -l` sobre 89 archivos `.php` en `app,database,routes,config,tests` (PowerShell, PHP 8.5.12) | **OK** | `PHP_LINT_FILES=89`, `PHP_LINT=OK` (ejecución previa en sesión; sin modificación de archivos) |
| Suite completa (MySQL 8.4.13) | `& 'C:\Users\desoft\Tools\PHP\8.5.12\php.exe' artisan test` | **PASS** (exit 0) | **67 pruebas, 371 aserciones, 8671 ms**; entorno de pruebas según `phpunit.xml` (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=mb_barber_testing`); 0 errores, 0 fallos, 0 omitidas reportadas |
| Build frontend | `npm run build` | **OK** (exit 0) | Vite 8.3.8, 617 módulos, build en ~671 ms; **generó/actualizó artefactos en `public/build/`** (desviación de proceso, ver §1/§13) |

No se utilizó SQLite. No se ejecutaron migraciones manuales.

## 12. Documentación

| Documento/área | Observación | Propuesta de corrección documental (no aplicada) |
|---|---|---|
| `README.md` | Describe inicialización base y sugiere conexión MySQL pendiente; no refleja estado actual (Laravel 13.42.0 operativo, MySQL 8.4.13, módulos implementados) | Actualizar stack/estado real, pasos de entorno (sin secretos), referencia a `/sistema` protegido y a fases 1/1.1 como implementadas pendientes de aprobación |
| `docs/fase-0.6.4/` | Carpeta solicitada inexistente | Añadir carpeta/documento esperado o registrar explícitamente su ausencia/sustitución en un índice de fases |
| `docs/fase-1.1/07-diagnostico-tecnico-y-reconciliacion.md` | Correcto como diagnóstico previo; parte de sus “pendientes de reejecución” (tests/build) fueron ejecutados en esta auditoría con resultados en verde | Complementar con referencia cruzada a `08-auditoria-independiente-de-cierre.md` (nuevo documento de cierre) |
| `docs/fase-1/00-informe-de-avance.md`, `docs/fase-1.1/*` | Conteos de pruebas evolucionan (41→67) coherente con correcciones; algunas afirmaciones históricas deben leerse en contexto temporal | Añadir nota de vigencia/fecha de referencia en informes finales si se considera necesario |
| Localización | `config/app.php` locale `en`, sin `lang/` de app; mensajes auth por `trans()` pueden no estar en español | Documentar idioma efectivo o incorporar/registrar traducciones cuando se autorice |

## 13. Hallazgos nuevos

| ID | Severidad | Hallazgo | Evidencia | Recomendación |
|---|---|---|---|---|
| A-01 | **MEDIO** | Desalineación documental: `README.md` no refleja el estado funcional/infra actual del proyecto | Comparación `README.md` vs código, rutas, BD y verificaciones | Actualizar README en tarea autorizada de documentación |
| A-02 | **MEDIO** | Carpeta de referencia `docs/fase-0.6.4/` ausente respecto a lo solicitado en auditorías | Inspección de `docs/` | Aclarar ubicación/contenido o registrar ausencia formalmente |
| A-03 | **MEDIO** | Evidencia insuficiente para escenarios dependientes de datos preexistentes (backfill/prechequeos de migraciones, compatibilidad histórica) por BD operativa vacía | Conteos en 0 en `mb_barber`; limitación explícita del entorno | Validar en copia controlada con datos representativos antes de cierre definitivo |
| A-04 | **BAJO** | Mensajes de error de autenticación pueden mostrarse en inglés por uso de `trans('auth.*')` con locale `en` y ausencia de recursos `lang/` propios | `LoginRequest`, `config/app.php`, ausencia de `lang/` en app | Homologar mensajes de auth a español o proveer traducciones cuando se autorice |
| A-05 | **BAJO** | Ejecución de `npm run build` durante la auditoría modificó artefactos en `public/build/` | Resultado de build y archivos generados | Evitar builds en auditorías de solo lectura o ejecutarlos en entorno aislado; revisar cambios de artefactos según política del repositorio |
| A-06 | **BAJO** | Repositorio sin commits en `master` (árbol ampliamente no rastreado) dificulta trazabilidad y baseline de auditoría | `git status`, `git log` | Establecer baseline versionado cuando se autorice |

No se registraron hallazgos nuevos **BLOQUEANTE** o **ALTO** con evidencia concluyente en el código/esquema inspeccionado.

## 14. Riesgos residuales

- Aprobación/cierre formal pendiente de revisión independiente del propietario.
- Re-ejecución de pruebas/build en entornos/pipelines controlados puede diferir si cambian dependencias, datos o configuración.
- Comportamiento con datos históricos, concurrencia, y operaciones de rollback no ejercitados.
- Evolución futura de slugs reservados, catálogo de monedas o criterios de acceso a `/sistema` puede requerir ajustes.
- Detección de duplicados limitada a señales normalizadas exactas (sin fusión ni similitud difusa).

## 15. Decisiones pendientes (relevantes al alcance)

Según documentación de referencia y entregables de Fase 1.1: **D-08** (consolidación de lealtad), **D-15** (vinculación de cuentas multi-tenant), **D-20** (retención/anonimización), y aspectos dependientes en Fase 0.6.2 (p.ej. fusión administrativa auditada de clientes, políticas adicionales de datos/soporte) permanecen pendientes o fuera de alcance de esta implementación. No se infirieron resoluciones.

## 16. Recomendación final

**Recomendación:** **NO APROBAR** el cierre formal en este momento. Aunque la evidencia técnica del estado actual (código, esquema, controles clave y suite completa en verde sobre MySQL 8.4.13 de pruebas) es favorable, existen condiciones no satisfechas para un cierre con evidencia suficiente: validación de migraciones/backfill ante datos preexistentes, regularización documental/localización, y control de efectos colaterales de verificación (build). Se sugiere: (1) ejecutar validación controlada de migraciones y flujos críticos sobre una copia anonimizada/representativa; (2) corregir desalineaciones documentales y de mensajes cuando se autorice; (3) repetir auditoría de cierre tras disponer de evidencia completa.

**Veredictos considerados:** A no aplica por evidencia insuficiente/condiciones pendientes; B no aplica dado que subsisten limitaciones de verificabilidad material para cierre (NO VERIFICABLE en escenarios relevantes) y observaciones medias; **C — NO APROBADA** es el veredicto consistente con el criterio de “evidencia insuficiente” declarado.

---
*Fin del informe. Auditoría detenida sin correcciones, sin inicio de Etapa 2 y sin cierre formal de Fase 1/Fase 1.1.*