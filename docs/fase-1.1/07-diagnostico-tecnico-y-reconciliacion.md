# 07 — Diagnóstico técnico y reconciliación del estado

- **Fecha de inspección:** 2026-11-19
- **Tipo:** diagnóstico técnico de solo lectura (sin correcciones)
- **Alcance:** reconciliación del estado real tras Fase 1 y Fase 1.1
- **Restricciones aplicadas:** no se modificó código, documentación existente, migraciones, `.env`, dependencias, versiones ni configuración del sistema; no se ejecutaron migraciones, comandos destructivos, commits, push ni despliegues. No se usó SQLite. No se expusieron credenciales, secretos ni valores sensibles.

## 1. Resumen ejecutivo

El repositorio presenta una base Laravel 13 + Inertia/React operativa y coherente con la implementación descrita para Fase 1/1.1: rutas tenant-scoped (`/app/{tenantSlug}`), autenticación, selección explícita de tenant, RBAC, CRUDs de sucursales/clientes/servicios, configuración de tenant y página `/sistema` protegida, además de migraciones e integridad orientadas a aislamiento por tenant.

**Versiones reales verificadas:** Laravel Framework **13.42.0** (declarado/bloqueado/instalado/ejecutado), PHP CLI de ejecución **8.5.12** (herramienta local usada en esta inspección), MySQL **8.4.13** (`mb_barber`, `utf8mb4`/`utf8mb4_unicode_ci`), 18 tablas y 10 migraciones aplicadas sin pendientes. Frontend instalado: React 19.3.1, `@inertiajs/react` 3.11.0, TypeScript 5.9.3, Vite 8.3.8, Tailwind CSS 4.3.5.

La discrepancia reportada “Laravel 12 vs 13” queda resuelta a favor de **Laravel 13.42.0** según evidencia de `composer.json`, `composer.lock`, `vendor`, `artisan --version` y `README`. No se localizó en `docs/fase-0.6*`, `docs/fase-1*` ni `docs/fase-1.1` una declaración vigente del proyecto como Laravel 12; referencias a Laravel 12 existen en documentos de planificación previa (`fase-0.2-etapa-4`, `fase-0.4.8`) como alternativa/comparativa histórica.

Persisten observaciones no bloqueantes y limitaciones de verificación: documentación desactualizada/contradictoria en puntos específicos (`README`, ausencia de `docs/fase-0.2`, `docs/fase-0.6.3`, `docs/fase-0.6.4` solicitados), base de datos sin datos de negocio (limita evidencia sobre datos preexistentes), suite de pruebas no re-ejecutada en esta inspección por la restricción de no ejecutar migraciones/modificar BD de pruebas, build frontend no re-ejecutado para evitar generar artefactos, y repositorio Git sin commits con todo el árbol como no rastreado.

**No se declara Fase 1 cerrada ni Fase 1.1 aprobada.**

## 2. Versiones reales del stack

| Componente | Declarada | Bloqueada (`lock`) | Instalada (`vendor`/`node_modules`) | Ejecutada / observada | Evidencia |
|---|---|---|---|---|---|
| PHP (runtime proyecto) | `^8.3` (`composer.json`) | plataforma implícita por dependencias | N/A | **8.5.12** (CLI usada) | `php -v` vía `C:\Users\desoft\Tools\PHP\8.5.12\php.exe` |
| Composer | N/A | N/A | N/A | **2.10.2** (se ejecutó bajo PHP 8.4.23 de Herd según aviso) | `composer --version` |
| Laravel Framework | `^13.17` | **v13.42.0** | **13.42.0** | **Laravel Framework 13.42.0** | `composer.json`, `composer.lock`, `Application::VERSION`, `artisan --version`, `InstalledVersions` |
| Inertia Laravel | `^3.0` | **v3.7.0** | **v3.7.0** | paquete resuelto | `composer.lock`, `InstalledVersions` |
| laravel/tinker | `^3.0` | v3.1.0 | presente | — | `composer.lock` |
| PHPUnit | `^12.5.12` (dev) | **12.5.44** | presente | no re-ejecutado | `composer.lock`, `vendor/bin/phpunit` |
| Laravel Pint | `^1.27` (dev) | **v1.32.3** | presente | **pass** (`--test`) | `composer.lock`, `pint --test` |
| Node.js | N/A | N/A | N/A | **v24.16.0** | `node -v` |
| npm | N/A | N/A | N/A | **11.13.0** | `npm -v` |
| React | 19.3.1 | 19.3.1 (`package-lock`) | **19.3.1** | — | `package.json`, `package-lock.json`, `node_modules/react/package.json` |
| React DOM | 19.3.1 | 19.3.1 | **19.3.1** | — | idem |
| `@inertiajs/react` | 3.11.0 | 3.11.0 | **3.11.0** | — | idem |
| TypeScript | 5.9.3 | 5.9.3 | **5.9.3** | **pass** (`tsc --noEmit`) | `package.json`, lock, `typecheck` |
| Vite | 8.3.8 | 8.3.8 | **8.3.8** | no re-ejecutado build | `package.json`, lock |
| Tailwind CSS | 4.3.5 | 4.3.5 | **4.3.5** | — | `package.json`, lock |
| `@tailwindcss/vite` | 4.3.5 | 4.3.5 | 4.3.5 | — | lock |
| `laravel-vite-plugin` | 3.2.1 | 3.2.1 | 3.2.1 | — | lock |
| Prettier | 3.10.1 (dev) | 3.10.1 | 3.10.1 | **pass** (`format:check`) | lock, script |
| MySQL (servidor) | objetivo 8.4 LTS (docs/config) | N/A | N/A | **8.4.13** | `select @@version`, `phpunit.xml`, `.env*` (solo claves/nombres) |

**Notas:** `vendor/` y `node_modules/` existen. Lockfile frontend: `package-lock.json`. No se contrastó ejecución de Composer bajo el mismo binario PHP 8.5.12; la discrepancia de runtime de Composer es un detalle de entorno, no del código versionado.

## 3. Resolución de la discrepancia Laravel 12/13

| Fuente | Afirmación / evidencia | Conclusión |
|---|---|---|
| `composer.json` | `laravel/framework: ^13.17` | Declara Laravel 13 |
| `composer.lock` | `laravel/framework v13.42.0` | Bloquea Laravel 13.42.0 |
| `vendor/laravel/framework/.../Application.php` | `const VERSION = '13.42.0'` | Instalado 13.42.0 |
| `php artisan --version` (PHP 8.5.12) | `Laravel Framework 13.42.0` | Ejecutado 13.42.0 |
| `README.md` | “inicializa Laravel 13…” / stack Laravel 13 | Documentación de arranque alineada a 13 |
| `docs/fase-0.6/01-informe-ejecutivo.md` | “monolito modular Laravel 13” | Arquitectura documentada en 13 |
| `docs/fase-1/00-informe-de-avance.md`, `docs/fase-1.1/*` | No declaran Laravel 12; describen implementación sobre MySQL 8.4.13 y correcciones actuales | Sin declaración vigente de Laravel 12 |
| `docs/fase-0.2-etapa-4/*`, `docs/fase-0.4.8/FASE-0.4.8-STACK-MB-BARBER.md` | Discuten Laravel 12 vs 13; decisión registrada hacia Laravel 13 para proyecto nuevo | Referencias históricas/planificación, no estado actual |

**Determinación:** el estado real del proyecto es **Laravel 13.42.0**. La afirmación “el último reporte describe el proyecto como Laravel 12” **no se encontró** en los documentos inspeccionados de fases 0.6, 0.6.1, 0.6.2, 1 y 1.1 ni en archivos raíz de configuración/lock; si proviene de un reporte externo al repositorio, no puede reconciliarse contra evidencia versionada adicional en esta inspección.

## 4. Estado de la base de datos

Consultas de solo lectura ejecutadas contra la conexión del entorno `migration` (base `mb_barber`) y contraste con configuración:

| Aspecto | Resultado observado |
|---|---|
| Servidor / versión | MySQL **8.4.13** (`@@version`) |
| Base conectada (consulta) | **`mb_barber`** (`database()`) |
| Charset BD | `utf8mb4` |
| Collation BD | `utf8mb4_unicode_ci` |
| Número real de tablas | **18** (`information_schema.tables`, schema actual) |
| Conexión configurada (sin secretos) | `.env`: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=mb_barber` (usuario/credenciales no mostradas); `.env.testing`: `DB_DATABASE=mb_barber_testing`, `DB_PORT=3307`; `phpunit.xml`: testing mysql en 3307/`mb_barber_testing` |
| Columnas FLOAT/DOUBLE | **0** encontradas |
| FK / constraints / índices | Presentes y coherentes con diseño tenant-scoped (ver §5 y evidencia de `information_schema`) |
| Integridad asociada a B-1/C-13 (datos actuales) | `invalid_customer_memberships=0`, `invalid_role_tenants=0` (consulta agregada; tablas vacías) |

**Tablas (18):** `branches`, `cache`, `cache_locks`, `customers`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `permission_role`, `permissions`, `roles`, `services`, `sessions`, `tenant_memberships`, `tenant_slugs`, `tenants`, `users` (todas `utf8mb4_unicode_ci`).

**Relaciones/constraints clave verificadas:**
- `customers.tenant_id -> tenants.id`; `customers(tenant_id,user_id) -> tenant_memberships(tenant_id,user_id)` (compuesta, C-13/B-1); `UNIQUE(tenant_id,user_id)`.
- `tenant_memberships.tenant_id -> tenants.id`; `tenant_memberships.user_id -> users.id`; `tenant_memberships(tenant_id,role_id) -> roles(tenant_id,id)` (compuesta).
- `roles.tenant_id -> tenants.id`; `UNIQUE(tenant_id,id)` soporte de FK compuesta.
- `branches/services -> tenants`; uniques por tenant (`name`) y `public_id` donde aplica.
- `tenant_slugs -> tenants`, `slug` único.
- `users.email` y `users.email_normalized` únicos; `customers.email_normalized` y `phone_e164` indexados por tenant.

**Datos:** `tenants/users/customers/services/branches/tenant_memberships = 0`. Esto confirma esquema y restricciones en estado vacío, pero **no** permite validar comportamiento de migraciones/prechequeos contra datos preexistentes reales ni casos históricos de inconsistencia.

**Alineación MySQL 8.4.13:** confirmada por versión del servidor consultado. No se inspeccionó directamente el contenido/estado de la BD `mb_barber_testing` más allá de la configuración declarada.

## 5. Estado de migraciones

| Elemento | Estado |
|---|---|
| Archivos en `database/migrations/` | 10 |
| Migraciones aplicadas (`mb_barber`) | 10/10, sin pendientes (`migrate:status --env=migration`) |
| Historial | Batches 1–4: tablas base Laravel, tenancy/access, `email_normalized` users, branches, customers, services, `tenant_integrity_constraints` (batch 3), `normalize_email_columns` (batch 4) |
| Nuevas de Fase 1.1 presentes | `2026_11_19_000001_tenant_integrity_constraints.php`, `2026_11_19_000002_normalize_email_columns.php` (ambas `Ran`) |

**Listado:** `0001_01_01_000000_create_users_table`, `0001_01_01_000001_create_cache_table`, `0001_01_01_000002_create_jobs_table`, `2026_11_18_000001_create_tenancy_and_access_tables`, `2026_11_18_000002_add_email_normalized_to_users_table`, `2026_11_18_000003_create_branches_table`, `2026_11_18_000004_create_customers_table`, `2026_11_18_000005_create_services_table`, `2026_11_19_000001_tenant_integrity_constraints`, `2026_11_19_000002_normalize_email_columns`.

No se detectaron migraciones pendientes. No se ejecutaron migraciones durante esta inspección.

## 6. Estado de módulos

| Módulo / capacidad | Evidencia localizada | Estado observado |
|---|---|---|
| Autenticación (login/logout, normalización email, rate limit, selección condicional) | `routes/web.php`, `AuthenticatedSessionController`, `LoginRequest`, `EmailNormalizer`, `User`, `tests/Feature/AuthenticationTest.php` | Implementado (código y pruebas presentes) |
| Selección de tenant explícita | `TenantSelectionController`, `Auth/SelectTenant.tsx` (`tenantId` inicia `null`), `TenantSession`, `ResolveTenant` | Implementado |
| Middleware / aislamiento tenant | `ResolveTenant` (slug/alias 302, 404, 403, sesión y membership validados), `BelongsToTenant` (fail-closed, bloquea cambio `tenant_id`), `TenantContext`, prioridad middleware en `bootstrap/app.php` | Implementado |
| Roles y permisos | `PermissionCatalog`, `TenantProvisioner`, `EnsureTenantPermission`, policies (`Branch/Customer/Service/Tenant`), gate `view-system-status` (owner activo) | Implementado |
| Dashboard | `DashboardController` con `tenant.view`, `App/Dashboard.tsx`, conteos tenant-scoped | Implementado |
| Sucursales (CRUD) | `BranchController/Request/Policy/Model/Factory`, rutas resource, páginas `App/Branches/*` | Implementado |
| Clientes (CRUD, normalización, detección duplicados sin fusión) | `CustomerController/Request/Policy/Model`, `CustomerDuplicateDetector`, `PhoneNormalizer`, `CustomerForm.tsx`, páginas `App/Customers/*` | Implementado |
| Servicios (CRUD, precio en minor units, escala por tenant) | `ServiceController/Request/Policy/Model`, `Money`, `Currency`, `ServiceForm.tsx`, páginas `App/Services/*` | Implementado |
| Configuración del tenant (nombre/slug, alias) | `TenantSettingsController`, `TenantSettingsRequest`, `TenantSlugService`/`TenantSlug`, ruta `/app/{tenantSlug}/settings` | Implementado (controlador/rutas/modelo presentes) |
| Página `/sistema` | `routes/web.php` (`auth` + `can:view-system-status`), `SystemStatus`, `pages/SystemStatus.tsx` (estado real, sin credenciales/host expuestos) | Implementado y restringido |
| Página inicio | `routes/web.php`, `pages/Welcome.tsx` | Implementada |

**Desalineaciones observadas:** `README.md` describe la etapa como inicialización base y afirma que la conexión real a MySQL queda pendiente, lo cual no refleja el estado actual (migraciones aplicadas y conexión operativa verificada en `mb_barber`). No se identificaron, por inspección estática, módulos de negocio fuera de alcance (agenda, citas, ventas, pagos, comisiones, lealtad, notificaciones, portal cliente) implementados en código productivo.

## 7. Matriz B-1 y C-1 a C-14

Criterio aplicado: contraste entre corrección documentada (Fase 1.1), localización en código/migración, pruebas relacionadas y evidencia disponible en esta inspección. **No se re-ejecutó la suite de pruebas**; por tanto, la columna “Prueba relacionada” distingue existencia/registro documental de ejecución revalidada aquí.

| ID | Corrección documentada (Fase 1.1) | Localizada en código/migración | Prueba relacionada | Evidencia disponible (esta inspección) | Estado |
|---|---|---|---|---|---|
| B-1 | Sí (`02`, `05`) | Sí: `CustomerRequest` (membership activa mismo tenant, unique), FK compuesta `customers(tenant_id,user_id)->tenant_memberships(tenant_id,user_id)` en migración 000001, scope tenant en modelo | `CustomerManagementTest` (usuario ajeno/inactivo, etc.), `TenantResolutionTest` (FK compuesta) — documentadas como pasadas; no re-ejecutadas | Reglas y constraints presentes; BD sin violaciones actuales (vacía) | **VERIFICADO** (implementación/DB) |
| C-1 | Sí | Sí: `config/tenant.php` incluye slugs reservados completos; validación en flujo de settings/slug service | `TenantSettingsTest::test_every_reserved_slug_is_rejected` | Catálogo en config alineado a lista ampliada | **VERIFICADO** |
| C-2 | Sí | Sí: `config/session.php` `secure` derivado de `APP_URL` https, `http_only` true, `same_site` lax | `AuthenticationTest::test_session_cookie_flags_follow_the_https_configuration` | Configuración observable | **VERIFICADO** |
| C-3 | Sí | Sí: ruta `/sistema` con `auth`+`can:view-system-status`, gate owner activo en `AppServiceProvider`, `SystemStatus` calcula estado real sin credenciales/host, UI correspondiente | `TechnicalPagesTest` (guest/owner/staff) | Ruta/middleware/gate/payload revisados | **VERIFICADO** |
| C-4 | Sí | Sí: `ServiceRequest` escala por tenant, `Money`/`ServiceController`/`ServiceForm` y props `currency_scale` | `ServiceManagementTest::test_prices_use_the_currency_scale_of_each_tenant` | Lógica de escala presente | **VERIFICADO** |
| C-5 | Sí | Sí: `Money::MAX_MINOR`, validación escala 0–4, control overflow/formatos | `MoneyTest` (overflow, escalas, inválidos) | Implementación revisada | **VERIFICADO** |
| C-6 | Sí | Sí: `config/currency.php`, `Currency::assertValid`, validación en aprovisionamiento; defaults coherentes en modelo/factory/provisioner | `CurrencyTest`, `ServiceManagementTest` escalas | Catálogo y validaciones presentes | **VERIFICADO** |
| C-7 | Sí | Sí: `BranchController`/`ServiceController`/`CustomerController` aplican flags solo si `exists` en update | Pruebas de update parcial en Branch/Service/Customer tests | Patrón `if ($request->exists(...))` presente | **VERIFICADO** |
| C-8 | Sí | Sí: payload expone `user_id`, `CustomerForm.tsx` inicializa/gestiona `user_id` | `CustomerManagementTest::test_partial_update_preserves_the_linked_user` | Campo presente en UI y payload | **VERIFICADO** |
| C-9 | Sí | Sí: `CustomerDuplicateDetector`, flash `duplicate_candidates`, aviso en formulario, búsqueda intra-tenant, sin fusión/bloqueo | `CustomerManagementTest` (reporta sin bloquear, no cruza tenants) | Flujo implementado | **VERIFICADO** |
| C-10 | Sí | Sí: `BelongsToTenant` lanza sin contexto y bloquea cambio de `tenant_id` en updating | `TenantResolutionTest` (fail-closed, no mover tenant) | Trait revisado | **VERIFICADO** |
| C-11 | Sí | Sí: `DashboardController` `abort_unless($context->hasPermission('tenant.view'), 403)` | `TenantResolutionTest::test_staff_without_tenant_view_permission_cannot_open_the_dashboard` | Autorización servidor presente | **VERIFICADO** |
| C-12 | Sí | Sí: `SelectTenant` sin preselección, `TenantSelectionController` limpia/regenera/vincula, `ResolveTenant` valida `tenant_id` y `membership_id` de sesión | `AuthenticationTest`, `TenantResolutionTest::test_a_stale_membership_id_in_session_is_rejected` | Flujo y checks presentes | **VERIFICADO** |
| C-13 | Sí | Sí: migración 000001 `UNIQUE roles(tenant_id,id)`, FKs compuestas en `tenant_memberships` y `customers` | `TenantResolutionTest::test_composite_foreign_keys_reject_cross_tenant_references` | Constraints confirmadas en `information_schema` | **VERIFICADO** |
| C-14 | Sí | Sí: `EmailNormalizer` compartido (User, LoginRequest, controllers/comandos/detector según docs/código), migración 000002 de normalización con prechequeo | `AuthenticationTest::test_login_accepts_uppercase_and_padded_email`, migración aplicada | Normalizador y uso/migración presentes | **VERIFICADO** |

**Nota:** “VERIFICADO” indica evidencia directa de implementación/esquema en repositorio y BD consultada; no equivale a aprobación independiente ni a re-ejecución de pruebas en esta sesión.

## 8. Resultados de calidad

| Verificación | Comando / método | Resultado | Notas |
|---|---|---|---|
| PHP lint | `php -l` sobre 89 archivos PHP en `app,database,routes,config,tests` (PHP 8.5.12) | **OK** (`PHP_LINT=OK`) | Sin errores de sintaxis |
| Rutas Laravel | `php artisan route:list --except-vendor` | **OK** (28 rutas) | Incluye home, login/select-tenant/logout, `/sistema`, dashboard y resources tenant-scoped |
| Tests (MySQL 8.4.13) | `php artisan test` | **No ejecutado** | `RefreshDatabase`/migraciones pueden modificar esquema/datos de BD de pruebas; prohibido por alcance de diagnóstico |
| Pint (verificación) | `vendor/bin/pint --test` | **PASS** | `{"tool":"pint","result":"passed"}` |
| TypeScript typecheck | `npm run typecheck` (`tsc --noEmit`) | **OK** | Sin errores reportados |
| Format check | `npm run format:check` | **OK** | Prettier: todos los archivos coinciden |
| Build | `npm run build` | **No ejecutado** | Generaría/modificaría artefactos (p.ej. `public/build`); evitado para cumplir restricción de no modificar proyecto |

No se encontraron comandos de lint PHP dedicados en scripts; se usó `php -l` por archivo (lectura/ejecución de chequeo sin modificar fuentes).

## 9. Estado Git

| Aspecto | Observado |
|---|---|
| Rama actual | `master` |
| Historial | Sin commits (`fatal: your current branch 'master' does not have any commits yet`) |
| Cambios sin commit / staged | Ninguno rastreado en índice (no hay commits base); `git diff` y `git diff --cached` vacíos |
| Archivos rastreados modificados/eliminados | No aplica (sin baseline) |
| Archivos nuevos/no rastreados | **Sí (extenso):** `git status --short` reporta ~276 entradas `??` cubriendo prácticamente el árbol de trabajo (código, configs, docs, locks, `vendor`/`node_modules` aparecen en workspace; estado exacto sujeto a ignores/config local) |

**Implicación:** no existe línea base versionada en esta rama para comparar diffs históricos; la conciliación se basa en estado actual del workspace.

## 10. Contradicciones documentales

| Documento / área | Hallazgo | Tipo |
|---|---|---|
| `README.md` | Indica inicialización base y que la conexión real a MySQL 8.4 LTS queda pendiente; el entorno inspeccionado tiene BD MySQL 8.4.13 conectada (`mb_barber`) y 10 migraciones aplicadas. | Desactualizado / contradictorio con estado actual |
| `docs/fase-0.2/` (solicitado) | Directorio no existe en el repositorio. | Ausencia documental solicitada |
| `docs/fase-0.6.3/`, `docs/fase-0.6.4/` (solicitados) | No existen. | Ausencia documental solicitada |
| Reporte externo citado (“Laravel 12”) | No hallado como afirmación vigente en docs fase 0.6–1.1; evidencia técnica indica Laravel 13.42.0. | Discrepancia externa no confirmada en repo |
| `docs/fase-1/00-informe-de-avance.md` vs `docs/fase-1.1/*` | Diferentes conteos de pruebas/resultados (41 vs 67) reflejan evolución por correcciones; no es contradicción si se lee cronológicamente. | Evolución (requiere lectura temporal) |
| Estado “18 tablas / B-1 y C-1–C-14 corregidos / 1.1 pendiente revisión” | Coherente con esquema, código y documentación Fase 1.1; la corrección no equivale a aprobación. | Consistente con la advertencia de no cierre |

## 11. Limitaciones de la verificación

1. **Pruebas automatizadas no re-ejecutadas:** evitado para no ejecutar migraciones ni modificar la BD de pruebas (`mb_barber_testing`) bajo `RefreshDatabase`.
2. **BD vacía:** `mb_barber` sin registros impide validar prechequeos de migraciones y comportamiento con datos preexistentes; solo se verifica esquema/constraints y conteos nulos.
3. **BD de testing no inspeccionada directamente:** se verificó configuración, no su contenido/tablas en tiempo real.
4. **Build frontend no ejecutado:** no se regeneraron artefactos; no se confirmó en esta pasada la existencia/actualidad de `public/build/manifest.json`.
5. **Composer bajo otro PHP:** la versión reportada por Composer se ejecutó con PHP 8.4.23 (Herd), distinta del PHP 8.5.12 usado para artisan/lint.
6. **Sin historial Git:** imposibilita diff contra commits previos o validación de “cambios desde fase anterior”.
7. **Documentación solicitada ausente:** no se pudo reconciliar contenido de `fase-0.2`, `fase-0.6.3`, `fase-0.6.4`.

## 12. Riesgos pendientes

- **Aprobación pendiente:** Fase 1.1 requiere revisión independiente; no hay cierre formal de Fase 1.
- **Evidencia dinámica incompleta:** sin re-ejecución de tests/build en esta inspección, la confianza operativa depende de ejecuciones previas documentadas y de revisión externa.
- **Datos reales ausentes:** riesgos de migración/integridad con datos históricos permanecen no ejercitados.
- **Documentación desalineada:** `README` y ausencia de carpetas de fase solicitadas pueden inducir interpretaciones erróneas del estado.
- **Repositorio sin commits:** dificulta trazabilidad, auditoría de cambios y control de baseline.
- **Hallazgos adicionales documentados (AD-1) y riesgos residuales de Fase 1.1:** permanecen sujetos a la revisión/alcance descritos en `docs/fase-1.1` (p.ej. detección de duplicados no difusa, dependencias de decisiones pendientes D-08/D-15/D-20, fusión administrativa fuera de alcance).

## 13. Recomendación del siguiente paso

1. **Revisión independiente de Fase 1.1:** validar matriz B-1/C-1..C-14 con ejecución controlada de la suite sobre MySQL 8.4.13 (BD de pruebas dedicada y autorizada), revisión de migraciones y de cambios de seguridad/aislamiento.
2. **Reconciliación documental (solo cuando se autorice):** actualizar `README` y registrar/explicar ausencias o ubicaciones reales de documentación de fases solicitadas, sin alterar evidencia histórica.
3. **Establecer baseline Git (cuando se autorice):** consolidar estado revisado en commits para trazabilidad, manteniendo separación entre correcciones y cambios documentales.
4. **No iniciar Etapa 2** ni declarar cierres hasta completar revisión y autorización explícita.

## 14. Veredicto

**B — ESTADO CONSISTENTE CON OBSERVACIONES**

**Justificación:** las versiones efectivas (Laravel 13.42.0, PHP 8.5.12 CLI inspeccionado, MySQL 8.4.13, frontend instalado), el esquema/migraciones (18 tablas, 10 aplicadas, sin pendientes, sin float/double, constraints tenant relevantes presentes) y los módulos/correcciones B-1 y C-1..C-14 son coherentes entre sí en la evidencia inspeccionada. Existen observaciones no bloqueantes pero relevantes: discrepancia reportada “Laravel 12” no sustentada en el estado real del repo (resuelta como 13), documentación desactualizada/ausente en puntos solicitados, BD sin datos, pruebas/build no re-ejecutados por restricciones de seguridad del diagnóstico y ausencia de baseline Git. No se identificaron contradicciones de código/BD que invaliden la consistencia técnica central, pero la verificación no es exhaustiva en ejecución dinámica.
