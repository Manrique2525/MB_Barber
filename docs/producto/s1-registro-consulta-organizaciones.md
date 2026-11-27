# S1-A — Registro y consulta de organizaciones

## Estado

Implementación preparada y validada estáticamente. No ejecutada contra bases de datos. No aprobada funcionalmente.

El permiso `platform.organizations.view` queda registrado en el catálogo y en una migración idempotente nueva. La migración no fue aplicada. Ningún administrador platform real recibió el permiso.

## Objetivo

Habilitar la primera pantalla funcional de Super Admin para consultar el directorio central de organizaciones o barberías, usando `Tenant` como entidad técnica y sin crear una entidad `Organization` paralela.

La pantalla es de solo lectura. No permite altas, edición, suspensión, reactivación, eliminación, cambio de propietario, administración de sucursales, planes, suscripciones, pagos, facturación, soporte ni impersonación.

## Contrato de datos

La consulta central devuelve únicamente:

- `public_id`: identificador público del tenant.
- `name`: nombre de la organización.
- `slug`: slug actual del tenant.
- `is_active`: estado operativo existente en esquema.
- `created_at`: fecha de alta.
- `branches_count`: total de sucursales calculado con una subconsulta agregada, sin N+1.

No se exponen:

- `id` interno.
- `currency_code`, `currency_scale` ni `timezone`.
- memberships, roles tenant ni permisos RBAC de barbería.
- clientes, citas, barberos, servicios ni auditoría tenant.
- propietario, plan, suscripción, pagos ni facturación.
- estados `pending`, `suspended` ni `archived`, porque no existen en el esquema real y no están aprobados.

## Endpoint

`GET /sistema/organizaciones`

Protección:

- Guard `platform`.
- Sesión y cookie platform dedicadas.
- CSRF platform.
- `platform.active`.
- `platform.no-tenant`.
- `platform.context`.
- `platform.permission:platform.organizations.view`.

La ruta no pertenece al grupo `web`, no usa `StartSession`, `HandleInertiaRequests`, `ResolveTenant` ni `TenantContext`.

Parámetros aceptados:

- `q`: búsqueda por nombre, slug o `public_id`; normalizado y limitado a 120 caracteres; comodines SQL escapados.
- `status`: solo `all`, `active` o `inactive`; se resuelve desde `tenants.is_active`. Valores desconocidos se ignoran y vuelven a `all`.
- `sort`: solo `created_at`, `name`, `status` o `branches_count`.
- `direction`: solo `asc` o `desc`.
- `per_page`: solo `10`, `15`, `25` o `50`.
- `page`: manejado por el paginador de Laravel.

No se acepta `tenant_id`, `id` interno, `permission`, `role` ni `status` comercial.

## Consulta central

`App\Support\Platform\PlatformOrganizationDirectory`:

- Verifica nuevamente el permiso platform antes de consultar.
- Consulta `Tenant` sin global scopes tenant-aware.
- Selecciona columnas explícitas.
- Usa `withCount('branches')`.
- Ordena con columnas whitelistadas y desempata por `public_id`.
- Devuelve paginación de Laravel con query string preservada.

No modifica scopes globales, no usa `withoutGlobalScope` sobre modelos tenant operativos y no escribe en ninguna tabla.

## Interfaz

Componente Inertia `Platform/Organizations/Index`:

- `PlatformLayout` y `Wordmark` oficial.
- Título y descripción de solo lectura.
- Formulario de búsqueda y filtros con `AdvancedSelect`.
- Tabla responsiva con organización, ID público, estado, sucursales y alta.
- Paginación existente.
- Estados de carga, vacío y error.
- Compatible con claro/oscuro mediante tokens del design system.
- Sin botones de mutación.
- La navegación platform muestra “Organizaciones” solo si el permiso está presente.

## Seguridad

- Autorización platform separada del RBAC tenant.
- Aislamiento S0 conservado.
- Sin elevación por parámetros de query.
- Sin IDOR: la lista es global y no resuelve recursos por `id` interno.
- Sin contaminación de `TenantContext`.
- Sin reutilización de sesión tenant.
- Sin exposición de datos operativos.
- Denegaciones auditadas por middleware platform existente.

## Pruebas preparadas

`tests/Feature/Platform/PlatformOrganizationsTest.php`:

- permiso requerido;
- usuario no autenticado rechazado y sesión tenant rechazada en la misma prueba;
- administrador platform sin membresía lista organizaciones;
- búsqueda por nombre, slug y `public_id`;
- escape de comodines;
- filtro `is_active` sin estados inventados;
- whitelist de orden, dirección y paginación;
- denegación por contaminación de contexto;
- ausencia de rutas de mutación.

No ejecutadas. No se conectaron a bases protegidas. La aserción de usuario no autenticado se añadió dentro de la prueba de sesión tenant, sin crear una novena prueba.

`tests/Unit/Platform/PlatformPermissionCatalogTest.php` actualizado para incluir el permiso nuevo. Ejecutado sin base de datos: 23 pruebas, 79 aserciones, verde.

## Validaciones estáticas ejecutadas

Ejecutadas después del último cambio en `tests/Feature/Platform/PlatformOrganizationsTest.php`:

- `php -l` en `PlatformPermissionCatalog.php`, `PlatformOrganizationDirectory.php`, `PlatformOrganizationController.php`, `PlatformOrganizationsTest.php`, `PlatformPermissionCatalogTest.php`, la migración nueva y `routes/platform.php`: sin errores de sintaxis.
- `vendor/bin/pint --test` sobre los mismos archivos PHP: `passed`.
- `npm run format:check`: `All matched files use Prettier code style!`.
- `npm run typecheck`: `tsc --noEmit` sin errores.
- `php artisan test --testsuite=Unit`: 23 pruebas, 79 aserciones, `passed`; sin base de datos.
- `php artisan route:list --path=sistema -v`: 6 rutas; `GET|HEAD sistema/organizaciones` con `platform`, `platform.auth`, `platform.active`, `platform.no-tenant`, `platform.context` y `platform.permission:platform.organizations.view`; sin rutas de mutación para organizaciones.

## Inventario QA sin conexión

No se encontró evidencia de un entorno QA S0/S1-A expresamente autorizado ni de una identidad platform QA autorizada. Sí existe un entorno QA-like con evidencia documentada de uso en Etapa 3.2:

| Campo | Valor observado |
|---|---|
| Nombre BD | `mb_barber_agenda32_test` |
| Host | `127.0.0.1` |
| Puerto | `3311` |
| Contenedor/instancia | `mb-barber-agenda31-validation` |
| Versión MySQL | imagen `mysql:8.4.13` |
| Evidencia | `.env.agenda32-test`, `phpunit.agenda32.xml`, `docker ps --format` y `docs/etapa-3/agenda-reservaciones/16-auditoria-final-etapa-3.2.md:16` |
| Entorno documentado | QA Etapa 3.2 |
| Autorización para S0/S1-A | No demostrada |
| Protegida | No declarada en el protocolo, pero requiere autorización explícita para modificarla |

Bases protegidas identificadas desde configuración sin leer credenciales: `mb_barber` (`127.0.0.1:3307`), `mb_barber_testing` (`127.0.0.1:3307`), `mb_barber_stage2_integration` (`127.0.0.1:3310`) y `mb_barber_migration_audit` (protegida por protocolo). No se consultaron ni modificaron. No se abrió conexión MySQL, no se mostraron credenciales y no se modificaron `.env.agenda32-test` ni `phpunit.agenda32.xml`.

## Estado de migración y permiso

- `database/migrations/2026_11_25_000005_add_organizations_view_platform_permission.php` existe, usa `updateOrInsert` y es idempotente; no fue aplicada.
- El catálogo contiene `platform.organizations.view` en `app/Support/Platform/PlatformPermissionCatalog.php`; la unidad correspondiente pasa sin BD.
- El estado real de la tabla `platform_permissions` no fue verificado por falta de QA autorizado; no se afirma que el permiso exista en BD.
- No se crearon administradores reales ni se asignó el permiso a identidad alguna. No se usó SQL manual.
- Mecanismo auditado disponible: `mb:platform:admin:create` con `--force`, `--approval` y `--permission` para perfiles nuevos; `PlatformAdminService::syncPermissions` para perfiles existentes. Ninguno fue ejecutado.

## Verificación visual segura

- Revisión estática de `Platform/Organizations/Index.tsx`, `PlatformLayout.tsx` y tipos: solo lectura, sin botones de mutación, filtros whitelistados, tabla responsiva, estados de carga/vacío/error, claro/oscuro y enlace “Organizaciones” condicionado al permiso.
- No se navegó a `/sistema/acceso` ni a `/sistema/organizaciones`; por tanto no se afirma que la integración backend/frontend esté verificada.

## Bloqueos reales

- Falta autorización explícita para usar `mb_barber_agenda32_test` como QA S0/S1-A y para modificar su esquema/datos.
- Falta una identidad platform QA autorizada y su aprobación de propietario.
- No hay respaldo previo verificado conforme a `docs/etapa-3/agenda-reservaciones/21-protocolo-operativo-respaldos-y-pruebas.md`.
- Las 8 pruebas Feature S1-A siguen pendientes de ejecución; las 23 pruebas Feature S0 también siguen pendientes.
- No se ejecutaron migraciones, seeders, `RefreshDatabase`, PHPUnit Feature ni comandos de aprovisionamiento.

## S1-B implementado, pendiente de validación

- Implementación mínima desacoplada:alta de organización con `Tenant`, vinculación de propietario usuario existente con rol `owner`, slug normalizado y auditado, sin crear `Organization`, contraseña, sucursal, plan, suscripción ni estado comercial nuevo.
- Endpoint protegido: `GET /sistema/organizaciones/crear` y `POST /sistema/organizaciones` con `platform.permission:platform.organizations.manage`.
- El permiso `platform.organizations.manage` se añadió al catálogo y a la migración idempotente nueva `2026_11_25_000006_add_organizations_manage_platform_permission.php`. No fue aplicada ni asignada a identidad real.
- Autorización backend duplicada en middleware platform y `StorePlatformOrganizationRequest`; no se aceptan `tenant_id`, `owner_id`, roles ni permisos del cliente.
- `PlatformOrganizationProvisioner` reutiliza `TenantProvisioner` dentro de una transacción, respeta unicidad de slug y `public_id`, y registra auditoría `required`. Cualquier fallo revierte tenant, roles, slug, membresía y auditoría.
- Frontend: `Platform/Organizations/Create` con `PlatformLayout`, `FormField`, validación en español, estados de carga/error, navegación al directorio y botón condicionado al permiso en el índice.
- Pruebas preparadas en `tests/Feature/Platform/PlatformOrganizationCreationTest.php` con `DatabaseTransactions`: creación, slug duplicado, `public_id` duplicado, propietario inexistente, propietario en otra organización, membresía idempotente, permiso faltante, sesión tenant, rollback por fallo de aprovisionamiento, rollback por auditoría fallida y aislamiento. No ejecutadas contra BD.
- Sigue requiriendo aprobación funcional de S0 y S1-A, autorización QA, permiso real auditado y evidencia visual con datos de prueba.
- Las decisiones `D-01..D-07`, `D-08`, `D-15`, `D-20`, `P-01..P-10`, nomenclatura definitiva, modelo de estados y cualquier mutación o plan comercial siguen sujetas a aprobación del propietario.

## Preparación de validación funcional S0/S1-A

**Estado actual.** S1-A está implementado y validado estáticamente; Unit está en verde. No hay conexión a BD, migraciones aplicadas, Feature tests ejecutadas ni verificación visual en esta tarea. Esta sección es un plan operativo: no concede autorización.

**Recursos identificados.**
- BD candidata: `mb_barber_agenda32_test`, host `127.0.0.1`, puerto `3311`, contenedor `mb-barber-agenda31-validation`, motor MySQL `8.4.13`. Identificada por configuración, `docker ps` y documentación de Etapa 3.2; no conectada.
- Migraciones objetivo: `2026_11_25_000001_create_platform_admins_table.php`, `000002_create_platform_permissions_table.php`, `000003_create_platform_sessions_table.php`, `000004_create_platform_audit_logs_table.php` y `000005_add_organizations_view_platform_permission.php`. Solo se aplicarían las que estén pendientes.
- Pruebas: `tests/Feature/Platform/PlatformIsolationTest.php` (23) y `tests/Feature/Platform/PlatformOrganizationsTest.php` (8).

**Estrategia de pruebas no destructiva.**
- `RefreshDatabase` quedó descartado: en MySQL no in-memory ejecuta `migrate:fresh` desde `Illuminate\Foundation\Testing\RefreshDatabase.php:121`.
- Las dos suites usan ahora `Illuminate\Foundation\Testing\DatabaseTransactions`; el esquema debe existir previamente por migración autorizada, sin DDL dentro de las pruebas.
- La conexión de `platform.session.store` es la predeterminada (`config/platform.php` con `connection => null`), por lo que queda cubierta por la transacción por defecto.
- Identificadores de tenants, slugs, correos y sesión son únicos por token; los asserts de auditoría usan incremento de conteo o filtros por actor, sin depender de tablas vacías.
- `TenantProvisioner` y `PlatformAdminService` usan transacciones anidadas; Laravel las gestiona con savepoints en MySQL y se revierten al finalizar cada prueba.

**Autorizaciones pendientes.**
- Autorización explícita del propietario para usar `mb_barber_agenda32_test` como QA S0/S1-A, generar respaldo, ejecutar migraciones, crear/asignar identidad QA, ejecutar Feature tests con `DatabaseTransactions` y verificar visualmente la ruta.
- Referencia de aprobación y operador para la auditoría. No se solicitan credenciales ni se reutilizan administradores reales.
- Modificaciones previstas: filas de `migrations`, tablas/registros platform, sesión QA, auditoría, usuario QA y datos temporales creados por factories; todos los datos de prueba se revierten por transacción.
- Exclusiones: bases protegidas (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration`), cuentas reales, SQL manual, `migrate:fresh|refresh|reset`, `db:wipe`, `RefreshDatabase`, restauración automática, borrado final, mutaciones S1-A y S1-B.

**Identidad QA requerida.**
- Crear usuario exclusivo de pruebas en `users` y perfil platform con `mb:platform:admin:create --force --email=<correo QA> --role=super_admin --permission=platform.dashboard.view --permission=platform.organizations.view --approval=<referencia-real> [--actor=<id-operador>]`; para un perfil QA ya existente, usar `PlatformAdminService::syncPermissions`.
- El comando se registra automáticamente desde `app/Console/Commands` por `Application::configure()` (`Application.php:249-253`, `ApplicationBuilder.php:305-319`). `--force` solo confirma la ejecución, `--approval` exige texto no vacío pero no verifica su autenticidad; por eso la referencia real del propietario sigue siendo requisito pendiente. El comando no valida entorno ni distingue usuarios reales de QA.
- Guard `platform` con driver `platform-session` y provider `users`; sesión dedicada en `platform_sessions`. El login exige perfil platform activo y `platform.dashboard.view`; por eso ese permiso también es mínimo necesario junto con `platform.organizations.view`.
- La recuperación usa el broker `users`; no existe broker platform dedicado. Toda creación/cambio debe quedar registrado por `PlatformAuditLogger`. Ningún mecanismo fue ejecutado.

**Procedimiento de respaldo corregido, no ejecutado.**
- La redirección se hace con `cmd /c`, no con `>` de PowerShell 5.1, para evitar codificación UTF-16 del SQL.
- `MYSQL_PWD` se expande dentro del contenedor; la contraseña no se escribe en la línea de comando ni se imprime.
- Salida y errores se capturan por separado; si `LASTEXITCODE` es distinto de cero o el `.err` no está vacío, se detiene.
- Se verifica nombre único, archivo no vacío, SHA-256, legibilidad UTF-8 y marcadores estructurales sin restaurar.

**Comandos exactos ordenados, no ejecutados.**

1. Confirmar autorización y entorno. La autorización es una comprobación manual del propietario: BD `mb_barber_agenda32_test`, host `127.0.0.1`, puerto `3311`, contenedor `mb-barber-agenda31-validation`, referencia de aprobación y operador. Comando de solo lectura:
```powershell
php artisan about --env=agenda32-test --only=Environment
```

2. Respaldar y verificar:
```powershell
$backupDir = Join-Path $env:USERPROFILE 'Documents\MB Barber Backups'
if (-not (Test-Path -LiteralPath $backupDir)) { New-Item -ItemType Directory -Path $backupDir | Out-Null }
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backupPath = Join-Path $backupDir "mb_barber_agenda32_test-s0s1a-$stamp.sql"
$errorPath = "$backupPath.err"
if ((Test-Path -LiteralPath $backupPath) -or (Test-Path -LiteralPath $errorPath)) { throw 'El nombre de respaldo ya existe; no sobrescribir.' }
$dumpCmd = @'
docker exec mb-barber-agenda31-validation sh -c "MYSQL_PWD=\"$MYSQL_ROOT_PASSWORD\" mysqldump --single-transaction --routines --triggers --events --databases mb_barber_agenda32_test"
'@
cmd /c "$dumpCmd > `"$backupPath`" 2> `"$errorPath`""
if ($LASTEXITCODE -ne 0) { throw "mysqldump falló con código $LASTEXITCODE; revisar $errorPath" }
if ((Test-Path -LiteralPath $errorPath) -and ((Get-Item -LiteralPath $errorPath).Length -gt 0)) { throw "mysqldump escribió errores en $errorPath" }
if (-not (Test-Path -LiteralPath $backupPath)) { throw 'No se generó el archivo de respaldo.' }
$item = Get-Item -LiteralPath $backupPath
if ($item.Length -le 0) { throw 'El respaldo está vacío.' }
$hash = (Get-FileHash -LiteralPath $backupPath -Algorithm SHA256).Hash
$head = Get-Content -LiteralPath $backupPath -Encoding UTF8 -TotalCount 20
$tail = Get-Content -LiteralPath $backupPath -Encoding UTF8 -Tail 20
if (-not (($head -match 'MySQL dump') -and ($head -match 'CREATE DATABASE') -and ($head -match 'USE `mb_barber_agenda32_test`'))) { throw 'Marcadores de encabezado del dump no verificados.' }
if (-not ($tail -match 'Dump completed')) { throw 'Marcador final del dump no verificado.' }
```

3. Consultar estado de migraciones:
```powershell
php artisan migrate:status --env=agenda32-test
```

4. Aplicar solo las migraciones pendientes confirmadas, en este orden; omitir las ya aplicadas:
```powershell
php artisan migrate --env=agenda32-test --path=database/migrations/2026_11_25_000001_create_platform_admins_table.php
php artisan migrate --env=agenda32-test --path=database/migrations/2026_11_25_000002_create_platform_permissions_table.php
php artisan migrate --env=agenda32-test --path=database/migrations/2026_11_25_000003_create_platform_sessions_table.php
php artisan migrate --env=agenda32-test --path=database/migrations/2026_11_25_000004_create_platform_audit_logs_table.php
php artisan migrate --env=agenda32-test --path=database/migrations/2026_11_25_000005_add_organizations_view_platform_permission.php
```

5. Crear la identidad QA aprobada, con usuario QA ya existente; sustituir ambos placeholders por valores reales autorizados:
```powershell
php artisan mb:platform:admin:create --env=agenda32-test --force --email="<correo-usuario-QA-existente>" --role=super_admin --permission=platform.dashboard.view --permission=platform.organizations.view --approval="<referencia-real-de-aprobacion>" --actor="<id-operador-autorizado>"
```

6. Ejecutar S0, secuencialmente:
```powershell
vendor/bin/phpunit -c phpunit.s0s1a.xml --filter PlatformIsolationTest
```

7. Ejecutar S1-A, secuencialmente:
```powershell
vendor/bin/phpunit -c phpunit.s0s1a.xml --filter PlatformOrganizationsTest
```

8. Verificación visual manual con la sesión QA: login en `/sistema/acceso`, navegación a `/sistema/organizaciones`, revisión en escritorio, tablet y móvil, claro y oscuro, sin errores críticos de consola/renderizado y sin acciones de mutación. Documentar resultados, hash del respaldo y veredicto. No restaurar ni eliminar datos al terminar.

**Criterios de aceptación.**
- Feature tests de S0 y S1-A en verde; guard/sesión platform correctos; rechazo de usuario no autenticado y sin permiso; sin contaminación de contexto tenant.
- Directorio limitado a columnas, búsqueda, filtros, orden y paginación permitidos; integración Inertia correcta; sin errores críticos de consola/renderizado; sin rutas de mutación.
- No declarar aislamiento completo basándose solo en unit tests o revisión estática.

**Bloqueos.** Sin autorización del propietario, sin backup verificado, sin identidad QA creada y sin ejecución Feature/visual, S0 y S1-A continúan pendientes de validación funcional.

## Pendiente

- Obtener autorización explícita de QA S0/S1-A, referencia real de aprobación, operador y una identidad platform QA aprobada.
- Verificar inventario real, generar respaldo completo con SHA-256 y validar integridad antes de cualquier prueba/migración.
- Aplicar la migración del permiso en el entorno autorizado.
- Conceder `platform.organizations.view` mediante `PlatformAdminService`, auditado.
- Ejecutar Feature tests de S0 y S1-A en entorno autorizado, sin concurrencia.
- Verificar visualmente login y panel platform con permiso real en escritorio, tablet y móvil, claro y oscuro.
- Obtener aprobación del propietario para nomenclatura definitiva y modelo de estados antes de evaluar S1-B.
