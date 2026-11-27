# Cierre técnico de contradicciones — S0 Super Admin / plataforma

- **Fecha:** 25 de noviembre de 2026.
- **Naturaleza:** cierre documental por evidencia técnica. No implementación.
- **Estado:** contradicciones `C-01..C-08` analizadas. Ninguna decisión del propietario queda aprobada por este documento.
- **Antecedentes:**
  - `docs/producto/auditoria-flujos-operativos-mvp.md`
  - `docs/producto/arquitectura-super-admin-saas.md`
  - `docs/producto/matriz-permisos-super-admin.md`
  - `docs/producto/revision-arquitectura-super-admin.md`
  - `docs/producto/especificacion-tecnica-s0-identidad-aislamiento.md`
  - `docs/producto/decisiones-propietario-s0-super-admin.md`
- **Regla crítica:** una contradicción resuelta por evidencia no autoriza código, migraciones, rutas, permisos ni inicio de S0. Las recomendaciones técnicas no sustituyen la aprobación del propietario.
- **Exclusiones:** no se resuelven `P-01..P-10`, `D-08`, `D-15`, `D-20`, Etapa 3.2 ni Etapa 3.3.

## 1. Resumen ejecutivo

| ID | Contradicción | Clasificación | Resultado técnico |
|---|---|---|---|
| C-01 | Guard platform, sesión, cookies, CSRF, logout y contaminación | `RESUELTA POR EVIDENCIA` | Un guard adicional no crea sesión ni cookie aisladas. La contaminación es posible si se reutiliza la sesión `web`. Queda pendiente elegir el mecanismo de aislamiento (`D-01`). |
| C-02 | `/sistema`, slug `platform`, colisiones y consistencia de URLs | `RESUELTA POR EVIDENCIA` | `/sistema` es una página técnica protegida por Owner de tenant. El slug reservado evita colisiones, pero no crea ni protege una ruta platform. Queda pendiente el prefijo (`D-02`). |
| C-03 | Permisos platform frente a permisos tenant | `RESUELTA POR EVIDENCIA` | Los permisos y roles implementados son tenant-level; no hay `platform.*`, bypass global ni `Gate::before`. El catálogo platform propuesto sigue sin aprobarse (`D-03`). |
| C-04 | Soporte y roles futuros fuera de S0 | `DECISIÓN DEL PROPIETARIO` | No existe soporte, impersonación ni sesión temporal. Debe permanecer fuera de S0 hasta `D-13`. |
| C-05 | `BelongsToTenant`, scopes, eventos y contexto residual | `RESUELTA POR EVIDENCIA` | El trait falla cerrado en lecturas, controla cambios de tenant y permite crear sin contexto. No hay observers. S0 no debe usar modelos tenant-aware sin estado platform explícito. |
| C-06 | Prioridad real de middleware en Laravel 13 | `RESUELTA POR EVIDENCIA` | `StartSession` precede a autenticación; `ResolveTenant` se coloca antes de `AuthenticatesRequests`; la prioridad solo reordena middleware declarado, no lo inyecta. |
| C-07 | MFA y recuperación ordinaria/excepcional | `DECISIÓN DEL PROPIETARIO` | No hay MFA, proveedor ni flujo platform. El reset actual solo invalida sesiones con driver `database` y captura errores. `D-04`/`D-05` siguen pendientes. |
| C-08 | Auditoría central y fallo cerrado | `RECOMENDACIÓN TÉCNICA` | El logger actual es tenant-oriented, usa el guard por defecto y falla de forma silenciosa. Se recomienda store platform separado y fallo cerrado selectivo; la matriz operativa requiere `D-07`. |

No hay contradicción clasificada como `BLOQUEADA POR EVIDENCIA AUSENTE`: el estado actual de todas se pudo verificar en código, documentación o comportamiento conocido de Laravel 13. Las decisiones de despliegue, proveedor MFA y política operativa no se inventan; se registran como pendientes.

## 2. Alcance y método

- Lectura de los seis documentos indicados en el encabezado.
- Inspección estática de rutas, configuración, arranque de Laravel, middleware, contexto tenant, sesión, autenticación, recuperación, modelos, migrations, policies, auditoría, frontend y pruebas.
- Contraste de las afirmaciones documentales con código ejecutable y con el vendor de Laravel `v13.42.0` (`composer.lock:1151-1152`; restricción `^13.17` en `composer.json:11`).
- Las pruebas se usaron solo como evidencia documental; no se ejecutó la suite.
- No se crearon ni modificaron código, configuración, migraciones, rutas, permisos, usuarios, tokens ni credenciales.
- No se accedió a bases de datos protegidas, no se instalaron dependencias, no se hicieron commits, push ni deploy.

Convención usada:

- `RESUELTA POR EVIDENCIA`: el código o el framework demuestran cuál es el estado real y cierran la contradicción técnica. No aprueba implementación.
- `RECOMENDACIÓN TÉCNICA`: la evidencia permite recomendar una dirección segura, pero faltan precisiones operativas o de diseño aprobables.
- `DECISIÓN DEL PROPIETARIO`: la resolución depende de política de negocio, riesgo, proveedor o alcance; este documento no decide.
- `BLOQUEADA POR EVIDENCIA AUSENTE`: no sería posible afirmar el estado sin evidencia disponible.

## 3. Evidencia técnica consolidada

| Tema | Evidencia |
|---|---|
| Arranque moderno | `bootstrap/app.php:14-50`; no existe `app/Http/Kernel.php`. |
| Guard y provider | Solo `web` en `config/auth.php:40-45`; provider Eloquent `users` en `:64-68`; defaults en `:18-21`. |
| Sesión | Configuración global en `config/session.php:21`, `:35-37`, `:50`, `:89`, `:130-133`, `:146`, `:159`. |
| Sesión por guard en Laravel | `AuthManager::createSessionDriver()` usa `session.store` en `vendor/laravel/framework/src/Illuminate/Auth/AuthManager.php:127-136`; la clave es `login_<guard>_<sha1>` en `SessionGuard.php:892-895`; `updateSession()` escribe la clave y regenera sesión en `:604-609`; `logout()` limpia solo esa clave y el recaller en `:670-735`. |
| CSRF | `_token` es una clave de sesión en `vendor/laravel/framework/src/Illuminate/Session/Store.php:745-758`; la comparación y cookie `XSRF-TOKEN` están en `Foundation/Http/Middleware/PreventRequestForgery.php:168-195`, `:219-252`. |
| Grupo `web` | `vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php:547-555`; la app agrega `HandleInertiaRequests` en `bootstrap/app.php:21-23`. |
| Prioridad | `vendor/laravel/framework/src/Illuminate/Foundation/Http/Kernel.php:103-115`; `prependToPriorityList` en `bootstrap/app.php:30`; resolución en `Configuration/Middleware.php:487-492`, `Configuration/ApplicationBuilder.php:283-286` y `Http/Kernel.php:460-507`. |
| Orden no inyecta | `vendor/laravel/framework/src/Illuminate/Routing/Router.php:824-907` y `Routing/SortedMiddleware.php:33-64`, `:73-110`: solo ordena middleware ya declarado por ruta/grupo. |
| Rutas | `/sistema` en `routes/web.php:32-34`; auth tenant en `:36-59`; backoffice `/app/{tenantSlug}` con `tenant` en `:61-107`. |
| Slugs | Reservados en `config/tenant.php:4-38`; validación y canonicalización en `app/Support/TenantSlugService.php:13-41`, `:44-89`; resolución fail-closed en `app/Http/Middleware/ResolveTenant.php:24-85`. |
| Permisos | 34 permisos tenant en `app/Support/PermissionCatalog.php:8-45`; roles tenant en `:48-95`; `roles.tenant_id` obligatorio en `database/migrations/2026_11_18_000001_create_tenancy_and_access_tables.php:35-44`. |
| Autorización | `TenantContext` en `app/Support/TenantContext.php:9-129`; `EnsureTenantPermission` en `app/Http/Middleware/EnsureTenantPermission.php:12-32`; policies en `app/Policies/**`; `ChecksTenantPermissions` en `app/Policies/Concerns/ChecksTenantPermissions.php:12-47`. |
| Gate técnico | `view-system-status` verifica membership `owner` activa en `app/Providers/AppServiceProvider.php:30-39`. |
| Login tenant | `app/Http/Controllers/Auth/AuthenticatedSessionController.php:20-84`; exige tenant activo en `:34-52`; logout web en `:70-83`. |
| Selección tenant | `app/Http/Controllers/Auth/TenantSelectionController.php:18-82`. |
| Recuperación | `app/Http/Controllers/Auth/NewPasswordController.php:22-90`; invalidación condicional en `:74-89`; broker `users` en `config/auth.php:95-102`. |
| Scope tenant | `app/Models/Concerns/BelongsToTenant.php:14-63`; no hay observers registrados en `app/`. |
| Auditoría | `app/Support/AuditLogger.php:17-94`; `app/Models/AuditLog.php:9-40`; tabla en `database/migrations/2026_11_20_000001_create_audit_logs_table.php:11-27`; consulta manual en `app/Http/Controllers/App/AuditLogController.php:16-68`. |
| Props Inertia | `app/Http/Middleware/HandleInertiaRequests.php:20-56`; contrato en `resources/js/types/index.ts:13-41`; layout tenant en `resources/js/layouts/AppLayout.tsx:69-76`, `:160-244`, `:311-321`. |
| Pruebas tenant | `tests/Feature/AuthenticationTest.php:16-29`, `:46-65`, `:67-79`, `:127-139`; `tests/Feature/TenantResolutionTest.php:23-28`, `:43-64`, `:71-76`, `:94-117`; `tests/Feature/Tenancy/TenantIsolationTest.php:14-75`; `tests/Feature/TechnicalPagesTest.php:14-59`; `tests/Feature/Audit/AuditLoggingTest.php:16-99`; `tests/Feature/Auth/PasswordRecoveryTest.php:20-104`. |
| Cobertura platform | No existen `tests/Feature/Platform` ni `tests/Unit/Platform`; la capa platform está clasificada como `NO IMPLEMENTADO` en `docs/producto/auditoria-flujos-operativos-mvp.md:96`. |

## 4. C-01 — Guard, sesión, cookies, CSRF, logout y contaminación

**Clasificación:** `RESUELTA POR EVIDENCIA`.

**Contradicción.** La documentación proponía “guard platform + sesión/cookie distinta” como si agregar un guard produjera automáticamente una cookie y un almacén de sesión separados.

**Evidencia.**

- `config/auth.php:40-45` solo define el guard `web`; no hay guard `platform`.
- `config/session.php:21`, `:89`, `:130-133` define un único driver, tabla y nombre de cookie globales.
- `AuthManager.php:127-136` construye todo guard de sesión con el mismo `session.store`.
- `SessionGuard.php:892-895` deriva la clave de autenticación del nombre del guard; por sí solo solo separa esa clave, no la cookie ni el almacén.
- `SessionGuard.php:604-609` regenera la sesión al autenticar; `Store.php:618-623`, `:755-758` regeneran ID y token CSRF.
- `SessionGuard.php:670-735` elimina la clave del guard y el recaller al hacer logout, pero no vacía `tenant_context.*`.
- `AuthenticatedSessionController.php:70-83` limpia explícitamente `TenantContext`, `TenantSession`, la sesión `web` y el token CSRF; el logout actual es tenant/web, no platform.
- `PreventRequestForgery.php:168-195` usa un único token `_token` por sesión.
- Las rutas `guest` y `auth` de `routes/web.php:36-59` no especifican guard; verifican el guard por defecto.

**Conclusión.** La afirmación “guard separado implica sesión separada” es falsa en Laravel 13. Con una sola cookie pueden coexistar claves tenant y platform. Un `auth:platform` explícito cambia el guard por defecto del request, por lo que `Auth::user()` y `$request->user()` pueden pasar a resolver el guard platform si el grupo no está aislado.

**Recomendación técnica, no aprobada.** Mantener `User` como identidad y validar un perfil platform activo. Diseñar un carril platform con guard explícito, middleware propio, ausencia verificable de `tenant_context.*`, regeneración de ID/CSRF y cookies o almacén diferenciado. No usar subdominio hasta verificar DNS, TLS, `SESSION_DOMAIN` y despliegue.

**Riesgos residuales.** Contaminación de contexto; confusión de guard; logout de un carril que no cierra el otro; dependencias de infraestructura no verificadas.

**Decisión pendiente.** `D-01`: mecanismo concreto de sesión y si un mismo humano puede tener simultáneamente perfil platform y memberships tenant.

## 5. C-02 — `/sistema`, slug `platform` y consistencia de URLs

**Clasificación:** `RESUELTA POR EVIDENCIA`.

**Contradicción.** `/sistema` podría interpretarse como consola platform y el slug reservado `platform` podría interpretarse como protección de una ruta central.

**Evidencia.**

- `routes/web.php:32-34` protege `/sistema` con `auth` y `can:view-system-status`.
- `AppServiceProvider.php:30-39` concede ese Gate si existe membership `owner` activa en cualquier tenant.
- `config/tenant.php:4-38` reserva `platform`, `billing`, `support`, `sistema` y otros slugs.
- `TenantSlugService.php:23-41` rechaza slugs reservados y duplicados.
- `ResolveTenant.php:24-43` devuelve 404 para slugs reservados o desconocidos y redirige alias/non-canonical a la URL canónica.
- `TenantSelectionController.php:33-40` expone `public_id`, `name`, `slug` y `role`; la selección valida `tenant_id` contra memberships activas en `:48-70`.
- No existe ruta `/platform` en `routes/web.php:22-107`.

**Conclusión.** `/sistema` no es plataforma: es una página técnica autorizada por un rol tenant. Reservar `platform` solo impide que un tenant use ese slug; no crea ni autoriza `/platform`. `/app/platform` queda rechazado por `ResolveTenant`, pero `/platform` no existe todavía. El slug público es un identificador de enrutamiento; `public_id` es el identificador exposable y el ID numérico es interno. Ninguno debe decidir autorización platform por sí solo.

**Recomendación técnica, no aprobada.** Mantener `/sistema` fuera del carril platform. Crear un grupo platform separado, fuera de `/app/{tenantSlug}`, con guard y permisos propios. `/platform` permanece como prefijo propuesto.

**Riesgos residuales.** Confusión de usuarios; reutilización involuntaria del Gate Owner; dependencia de frontend para ocultar rutas; colisiones si se coloca bajo el prefijo tenant.

**Decisión pendiente.** `D-02`: aprobación formal del prefijo y confirmación de que `/sistema` sigue siendo página técnica tenant.

## 6. C-03 — Permisos platform frente a permisos tenant

**Clasificación:** `RESUELTA POR EVIDENCIA`.

**Contradicción.** La matriz propuesta incluye capacidades platform, mientras el código y el catálogo implementado solo contienen permisos tenant. También existía la duda de si un Owner o una membership podía satisfacer autorización platform.

**Evidencia.**

- `PermissionCatalog.php:8-45` enumera 34 permisos tenant; ninguno empieza con `platform.`.
- `PermissionCatalog.php:48-95` define `owner`, `admin`, `staff` y `barber` como roles tenant derivados.
- `2026_11_18_000001_create_tenancy_and_access_tables.php:35-44` hace obligatorio `roles.tenant_id`; `:53-58` vincula permisos a roles tenant.
- `TenantContext.php:40-48`, `:81-96` almacena y consulta permisos de la membership actual.
- `ChecksTenantPermissions.php:12-47` exige tenant actual, mismo usuario y permiso tenant; las policies usan ese trait o validaciones equivalentes.
- `EnsureTenantPermission.php:12-32` exige usuario autenticado, mismo usuario en contexto, membership y permisos tenant.
- `AppServiceProvider.php:24-40` no registra `Gate::before`; no hay métodos `before()` en policies y no hay bypass global.
- `bootstrap/app.php:25-28` registra el alias `permission`, pero `routes/web.php:22-107` no lo aplica; la autorización real ocurre mediante policies y el Gate `/sistema`.
- `matriz-permisos-super-admin.md:94-108` reclasifica todas las capacidades platform como propuestas, pendientes o no aplicables; ninguna está concedida.

**Conclusión.** No existe permiso platform ejecutable. Ningún permiso tenant, rol tenant, membership ni `view-system-status` puede satisfacer autorización platform en el código actual. No hay evidencia de escalamiento por `Gate::before` ni por policies globales.

**Recomendación técnica, no aprobada.** Crear un catálogo platform separado, verificar cada acción en backend con permisos `platform.*`, conservar deny-by-default y no modificar `PermissionCatalog.php`, roles ni policies tenant. El conjunto mínimo propuesto es `platform.dashboard.view`, `platform.admins.view` y `platform.admins.manage`, sin concesión automática.

**Riesgos residuales.** Creación accidental de permisos platform dentro del modelo tenant; escalamiento si se reutiliza `audit.view` o `view-system-status`; middleware `permission` registrado pero no aplicado en rutas.

**Decisión pendiente.** `D-03`: nombres exactos, alcance y regla de denegación por defecto.

## 7. C-04 — Soporte fuera de S0

**Clasificación:** `DECISIÓN DEL PROPIETARIO`.

**Contradicción.** Documentos de diseño mencionan roles `support` y `billing` y acceso de soporte, mientras S0 declara explícitamente que soporte e impersonación quedan fuera.

**Evidencia.**

- `arquitectura-super-admin-saas.md:132-138` declara que el acceso de soporte no se implementa ni se diseña como comportamiento automático y que `D-13` queda pendiente.
- `matriz-permisos-super-admin.md:48-49` clasifica P-CAP-18 como `PENDIENTE` y P-CAP-19 como `FUERA DE ALCANCE`.
- `matriz-permisos-super-admin.md:55-59` marca los roles `support` y `billing` como propuestos/pendientes, no implementados.
- `arquitectura-super-admin-saas.md:30-42` confirma que no hay acceso de soporte ni impersonación.
- `PermissionCatalog.php:48-95` no contiene roles platform.
- `resources/js/**` no contiene UI de soporte ni acción “entrar como”.

**Conclusión.** No hay contradicción funcional en el código: los roles propuestos no existen y no habilitan acceso. La contradicción restante es de alcance y política futura.

**Recomendación técnica, no aprobada.** Excluir soporte, impersonación y sesiones de asistencia de S0. Si en el futuro se aprueba, debe ser una capacidad independiente con sesión temporal, consentimiento, alcance, expiración, MFA, auditoría, solo lectura por defecto y prohibición de operaciones financieras. Este documento no anticipa diseño ejecutable.

**Riesgos residuales.** Si se habilita sin control, acceso a datos tenant sin trazabilidad suficiente o elevación indirecta.

**Decisión pendiente.** `D-13`: si existe acceso de soporte, en qué términos y con qué límites. No debe abrirse dentro de S0.

## 8. C-05 — `BelongsToTenant`, scopes, eventos y contexto residual

**Clasificación:** `RESUELTA POR EVIDENCIA`.

**Contradicción.** Existía la duda de si los mecanismos tenant-aware podían reutilizarse en platform o si podían desactivarse globalmente sin consecuencias.

**Evidencia.**

- `BelongsToTenant.php:16-27` aplica un global scope que exige `TenantContext` y filtra por `tenant_id`; sin contexto lanza `LogicException`.
- `BelongsToTenant.php:29-45` rellena o valida `tenant_id` al crear, pero retorna sin bloquear si no hay contexto.
- `BelongsToTenant.php:47-63` impide mover un registro a otro tenant.
- No hay observers en `app/` y el comportamiento proviene del trait adjunto a cada modelo.
- `TenantContext.php:20-28` limpia membership y permisos al cambiar de tenant; `:122-128` permite limpieza explícita.
- `AppServiceProvider.php:18-22` registra `TenantContext` como `scoped`: el estado vive por request.
- `ResolveTenant.php:46-81` limpia el contexto al inicio, lo llena solo para el tenant resuelto y exige coincidencia de sesión y membership.
- `TenantSession.php:9-38` usa únicamente `tenant_context.tenant_id` y `tenant_context.membership_id`.
- `tests/Feature/TenantResolutionTest.php:71-76` verifica fallo cerrado sin contexto; `:156-172` impide mover un cliente a otro tenant.

**Conclusión.** El carril tenant es consistente y fail-closed para lecturas, pero no para creaciones sin contexto. Desactivar el scope globalmente sería inseguro y no es necesario para S0. El contexto tenant es por request y no persistente en memoria entre requests; la persistencia relevante son las dos claves de `TenantSession`.

**Recomendación técnica, no aprobada.** S0 no debe crear ni consultar modelos tenant-aware sin un contexto tenant explícito y validado. Las rutas platform no deben ejecutar `ResolveTenant`, `TenantSession` ni usar `TenantContext` para autorizar. Un futuro servicio central que acceda a datos tenant debe resolverse por permiso platform y auditoría, sin desactivar scopes en rutas tenant.

**Riesgos residuales.** Creación tenant-aware sin `tenant_id` por un servicio platform; contexts residuales en la misma sesión web; uso de `withoutGlobalScope` como sustituto de autorización.

**Decisión pendiente.** No hay decisión de propietario adicional. Cualquier excepción a esta regla sería una decisión nueva y separada.

## 9. C-06 — Prioridad real de middleware en Laravel 13

**Clasificación:** `RESUELTA POR EVIDENCIA`.

**Contradicción.** La documentación necesitaba saber si la sesión, la autenticación platform, la autorización platform, la resolución tenant, la autenticación tenant y la autorización tenant podían ordenarse de forma fiable mediante prioridad de middleware, y si esa prioridad agregaba middleware a rutas no declaradas.

**Evidencia.**

- `Configuration/Middleware.php:547-555` define el grupo `web`: `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `ShareErrorsFromSession`, `PreventRequestForgery`, `SubstituteBindings` y condicionalmente `auth.session`.
- `bootstrap/app.php:21-23` agrega `HandleInertiaRequests`.
- `bootstrap/app.php:20-31` no activa `authenticatedSessions`; por tanto `auth.session` no está en el grupo `web`.
- `Http/Kernel.php:103-115` define la prioridad: `HandlePrecognitiveRequests`, `EncryptCookies`, `AddQueuedCookies`, `StartSession`, `ShareErrorsFromSession`, `AuthenticatesRequests`, `ThrottleRequests`, `ThrottleRequestsWithRedis`, `AuthenticatesSessions`, `SubstituteBindings`, `Authorize`.
- `bootstrap/app.php:30` ejecuta `prependToPriorityList(AuthenticatesRequests::class, ResolveTenant::class)`.
- `Configuration/Middleware.php:487-492` registra la relación; `Configuration/ApplicationBuilder.php:283-286` la convierte en `addToMiddlewarePriorityBefore`; `Http/Kernel.php:460-507` inserta `ResolveTenant` antes de `AuthenticatesRequests`.
- `Middleware.php:863-879` resuelve `auth` a `Authenticate`, `auth.session` a `AuthenticateSession` y `can` a `Authorize`.
- `Authenticate.php:11` implementa `AuthenticatesRequests`; `SortedMiddleware.php:73-110` reconoce interfaces, clases padre y parámetros.
- `Router.php:824-907` obtiene, resuelve, filtra y ordena el middleware de la ruta; `SortedMiddleware.php:33-64` solo reordena y deduplica.

**Conclusión.** El orden efectivo relevante es:

1. `StartSession`.
2. `ResolveTenant`, solo si la ruta declara `tenant`.
3. `AuthenticatesRequests`, cuando la ruta declara `auth`, `auth:platform` o equivalente.
4. Throttling y sustitución de bindings.
5. `Authorize`, cuando la ruta declara `can`.

La prioridad no inyecta middleware: `tenant` solo entra por `routes/web.php:61-64`. Las rutas `/select-tenant` y `/logout` declaran `auth`, pero no `tenant` (`routes/web.php:55-59`). Para platform, el orden propuesto debe ser sesión platform, autenticación platform, perfil activo, contexto platform, autorización platform; ninguno de esos componentes existe hoy.

**Recomendación técnica, no aprobada.** Declarar explícitamente los middleware platform en cada grupo de rutas. No depender de la prioridad para "añadir" protección. Excluir `tenant`, `permission`, `ResolveTenant`, `EnsureTenantPermission` y props Inertia tenant del grupo platform.

**Riesgos residuales.** Una ruta platform que declare solo `web` queda sin autenticación platform; una ruta tenant que herede `auth:platform` puede interpretar al usuario equivocado; una ruta sin `can`/policy puede quedar protegida solo por frontend.

**Decisión pendiente.** No hay decisión de propietario adicional sobre el orden; sí sobre el grupo de rutas y el prefijo (`D-02`).

## 10. C-07 — MFA y recuperación ordinaria/excepcional

**Clasificación:** `DECISIÓN DEL PROPIETARIO`.

**Contradicción.** La documentación recomendaba MFA obligatorio para platform y describía recuperación, pero no existe proveedor, flujo ni política aprobada. Además, el reset actual no garantiza invalidación universal de sesiones.

**Evidencia.**

- `composer.json:8-13` no declara paquete MFA; no hay código de inscripción, verificación, secretos ni códigos de recuperación.
- `LoginRequest.php:24-49` autentica correo normalizado y contraseña; `remember` es opcional.
- `config/auth.php:95-102` solo define el broker `users`, con expiración de 60 minutos y throttle de 60 segundos.
- `NewPasswordController.php:37-55` restablece contraseña y llama a `invalidateUserSessions()`.
- `NewPasswordController.php:74-89` retorna inmediatamente si el driver no es `database`, y captura errores sin bloquear el reset.
- `tests/Feature/Auth/PasswordRecoveryTest.php:20-64`, `:93-104` cubre pantallas, respuesta uniforme, throttling, token inválido y reset; la comprobación de invalidación en `:88-90` es tautológica y no constituye evidencia de ese comportamiento.
- `decisiones-propietario-s0-super-admin.md:216-299` documenta Alternativas, recomendaciones condicionales y criterios, pero marca `D-04` y `D-05` como pendientes.

**Conclusión.** MFA no existe y no puede afirmarse como obligatorio. La recuperación actual pertenece al flujo tenant y no cubre de forma demostrable un carril platform con cookie, store o broker propio. La distinción entre olvido de contraseña y pérdida/compromiso del segundo factor o del perfil platform no está decidida.

**Recomendación técnica, no aprobada.** No incluir MFA “de facto”. Si se aprueba, usar TOTP como factor principal con secretos cifrados, inscripción verificada, códigos de recuperación de un solo uso, throttle y auditoría; no SMS/correo como único factor. Distinguir recuperación ordinaria de excepcional, con verificación de identidad para pérdida de factor, compromiso o perfil revocado. Ninguna recuperación debe reactivar automáticamente un perfil revocado.

**Riesgos residuales.** Cuentas privilegiadas protegidas solo por contraseña si MFA se difiere; bloqueo de admins legítimos si MFA se exige sin recuperación; escalamiento mediante correo comprometido; sesiones platform vigentes tras un cambio de credenciales.

**Decisiones pendientes.** `D-04`: inclusión o diferimiento de MFA, factor dependencia e inscripción. `D-05`: alcance de invalidación y procedimiento ordinario/excepcional.

## 11. C-08 — Auditoría central y fallo cerrado

**Clasificación:** `RECOMENDACIÓN TÉCNICA`.

**Contradicción.** La documentación proponía reutilizar `AuditLogger` y exigir auditoría central con fallo cerrado, mientras el logger actual tiene semántica best-effort, depende del guard por defecto y deduce el tenant del contexto.

**Evidencia.**

- `AuditLogger.php:17-45` toma `Auth::user()` del guard por defecto, infiere `tenant_id` de `TenantContext` o argumento opcional, crea `AuditLog` y captura cualquier `Throwable` con `report()`.
- `AuditLogger.php:51-94` sanea claves sensibles y limita profundidad; esa lógica es reutilizable.
- `2026_11_20_000001_create_audit_logs_table.php:11-27` permite `tenant_id` nullable y no incluye actor platform, request id, IP, user agent ni snapshots.
- `AuditLog.php:9-40` no define global scope tenant.
- `AuditLogController.php:16-68` filtra manualmente por `tenant_id` y depende de la política `viewAny`.
- `tests/Feature/Audit/AuditLoggingTest.php:16-99` verifica eventos tenant y aislamiento por tenant.
- `tests/Unit/AuditLoggerSanitizationTest.php:11-83` verifica saneamiento, profundidad y claves sensibles.
- No hay store platform, eventos `platform.*` ni pruebas de fallo de auditoría.

**Conclusión.** Puede reutilizarse el saneamiento, pero no la semántica: hoy una mutación continúa aunque falla el registro. `audit_logs` es una tabla tenant con `tenant_id` nullable, no una auditoría central. El código no puede garantizar por sí solo persistencia transaccional, entrega a SIEM ni alertas; esas son decisiones y condiciones operativas adicionales.

**Recomendación técnica, no aprobada.** Crear un store platform separado, con actor platform explícito, request id, IP, resultado y contexto saneado. Aplicar fallo cerrado de forma selectiva a mutaciones platform privilegiadas. No bloquear páginas públicas, lecturas tenant ni el cierre de sesión por un fallo de auditoría.

### Matriz de comportamiento ante fallo de auditoría

| Operación | Comportamiento recomendado si se aprueba S0 | Justificación |
|---|---|---|
| Login platform exitoso | No establecer la sesión si no se pudo registrar el evento. | Evita sesión privilegiada sin evidencia. |
| Login platform fallido o throttled | Mantener la denegación; reportar el fallo del logger. | El estado seguro ya es denegación; el fallo del log no debe convertirla en acceso. |
| Logout platform | Destruir la sesión aunque falle el log; reportar el error. | Prioriza revocar acceso sobre conservar evidencia. |
| Acceso o permiso denegado | Mantener 403/404; reportar fallo del logger. | Nunca debe revertirse una denegación. |
| Alta, suspensión, revocación o cambio de rol de platform admin | Abortar la mutación si falla el evento. | Es una mutación privilegiada e irreversible en la práctica. |
| Cambio de permisos platform, MFA o credenciales platform | Abortar la mutación si falla el evento. | La trazabilidad es parte del control de seguridad. |
| Recuperación platform aprobada | Abortar o revertir el cambio si no se puede auditar. | Evita cambio de credencial sin evidencia. |
| Lectura platform sensible | Registrar antes de responder; el bloqueo por fallo de auditoría queda sujeto a decisión operativa. | No todas las lecturas son mutaciones; requiere `D-07`. |
| Auditoría tenant existente | Conservar comportamiento best-effort actual. | S0 no debe cambiar el carril tenant. |
| Páginas públicas, salud y home | Sin requisito de auditoría ni bloqueo. | No son acciones privilegiadas. |

**Garantías que técnicamente pueden exigirse.** Transacción local o patrón equivalente para no confirmar mutación sin evento; contexto saneado; ausencia de secretos; inmutabilidad desde UI; pruebas de fallo simulado; correlación por request id.

**Garantías que no pueden afirmarse sin evidencia/decisión.** Entrega a un SIEM externo; retención y anonimización; exportación; correlación con `audit_logs` tenant; disponibilidad de un store externo.

**Riesgos residuales.** Mutación platform sin evidencia; actor indistinto entre guard `web` y platform; pérdida de request id, IP, antes/después y motivo; bloqueo indiscriminado si fallo cerrado se aplica a toda la aplicación.

**Decisión pendiente.** `D-07`: lista exacta de eventos, operaciones que abortan, política de alertas y exclusión de retención/exportación de S0.

## 12. Riesgos residuales agregados

| ID | Riesgo | Condición | Mitigación o decisión requerida |
|---|---|---|---|
| R-01 | Sesión platform contaminada por `tenant_context.*` | Reutilización de la cookie/sesión `web` | `D-01`; middleware anti-contaminación y pruebas cross-contexto. |
| R-02 | Confusión de guard por defecto | `auth:platform` cambia `Auth::user()` | Grupo platform aislado; sin policies ni props tenant. |
| R-03 | Owner promovido a plataforma por reutilización de gate o permiso | Reutilización de `view-system-status` o permisos tenant | `D-03`; catálogo platform separado y sin `Gate::before`. |
| R-04 | Creación tenant-aware sin tenant | Servicio platform que use modelos con `BelongsToTenant` sin contexto | `C-05`; S0 no crea esos registros. |
| R-05 | Protección solo en frontend | Rutas platform sin middleware/policy backend | `D-02`; pruebas HTTP directas. |
| R-06 | Soporte habilitado por inferencia de roles propuestos | Uso de `support` sin `D-13` | Exclusión explícita de S0. |
| R-07 | Cuenta platform sin MFA o sin recuperación segura | `D-04`/`D-05` no aprobadas | No afirmar MFA; definir política antes de cuentas operativas. |
| R-08 | Mutación privilegiada sin auditoría | Reutilización completa de `AuditLogger` | `D-07`; store platform y fallo cerrado selectivo. |
| R-09 | Sesión vigente tras cambio de contraseña | Driver de sesión no `database` o error no bloqueante | `D-05`; invalidación explícita del carril platform. |
| R-10 | Infraestructura inexistente interpretada como lista | Subdominio, DNS, proveedor MFA o SIEM | Verificar en entorno aislado antes de cualquier implementación. |

## 13. Dependencias entre decisiones

| Decisión | Depende de | Afecta a | Observación |
|---|---|---|---|
| `D-01` aislamiento de sesión | Modelo `User` + perfil platform; configuración de sesión | `D-02`, `D-04`, `D-05`, `D-06`, `D-07` | Base de seguridad; sin carril definido no hay prueba cross-contexto válida. |
| `D-02` prefijo y rutas | `D-01` | `D-03`, `D-07` | Define dónde se aplican guard, middleware y permisos. |
| `D-03` permisos mínimos | `D-01`, `D-02` | `D-06`, `D-07` | Define qué puede hacer un admin antes de conceder el primer perfil. |
| `D-04` MFA | `D-01`, `D-05`, `D-06` | `D-05`, `D-07` | Puede aprobarse para S0 o diferirse; no debe declararse existente. |
| `D-05` recuperación | `D-01`, `D-04` | `D-06`, `D-07` | Afecta credenciales, sesiones y evidencia. |
| `D-06` aprovisionamiento inicial | `D-01`, `D-03`, `D-07` | `D-04`, `D-05` | El primer perfil debe nacer con permiso, sesión y auditoría definidos. |
| `D-07` auditoría/fallo cerrado | `D-01` | Todas | Debe acordarse antes de conceder privilegios platform. |
| `D-13` soporte | Ninguna dentro de S0 | Fuera de S0 | No debe abrirse como excepción encubierta. |

Orden técnico recomendado de aprobación: `D-01`, `D-03`, `D-02`, `D-07`, `D-05`, `D-06`, `D-04`. `D-13` permanece fuera.

## 14. Decisiones que siguen requiriendo autorización

| ID | Decisión abierta | Estado |
|---|---|---|
| D-01 | Mecanismo de sesión platform y convivencia de perfiles platform/memberships | `Pendiente` |
| D-02 | Prefijo final de rutas y confirmación de `/sistema` como página técnica | `Pendiente` |
| D-03 | Los tres permisos platform mínimos y su alcance | `Pendiente` |
| D-04 | MFA en S0 o diferido; factor y dependencia | `Pendiente` |
| D-05 | Recuperación ordinaria/excepcional e invalidación de sesiones | `Pendiente` |
| D-06 | Aprovisionamiento del primer platform admin | `Pendiente` |
| D-07 | Store platform, eventos obligatorios y reglas de fallo cerrado | `Pendiente` |
| D-13 | Acceso de soporte futuro | `Pendiente`, fuera de S0 |

También permanecen sin resolución `P-01..P-10`, `D-08`, `D-15`, `D-20`, `D-10`, `D-11`, `D-12`, `D-17`, `D-19` y la aceptación formal de Etapa 3.2. Etapa 3.3 sigue no autorizada.

## 15. Criterios técnicos para comenzar S0

S0 solo podrá comenzar después de aprobación expresa de `D-01..D-07` y de que el entorno aislado pueda verificar:

1. `User` + perfil platform activo; sin flag global ni memberships automáticas.
2. Guard platform explícito y carril de sesión con ausencia demostrable de `tenant_context.*`.
3. Regeneración de ID y token CSRF al autenticar y al cerrar sesión.
4. Grupo platform fuera de `/app/{tenantSlug}` y de `/sistema`, sin `tenant`, `permission`, `ResolveTenant` ni props Inertia tenant.
5. Permisos platform separados, deny-by-default y verificación backend por acción.
6. Owner, Admin, Staff y Barber no satisfacen autorización platform; platform admin sin membership no entra a tenant.
7. Store platform con actor correcto, request id, IP, resultado y contexto saneado.
8. Matriz de fallo cerrado aplicada solo a operaciones aprobadas; logout y denegaciones nunca se revierten por un error de auditoría.
9. Primer administrador creado por mecanismo controlado, con evidencia y sin secretos en logs.
10. Recuperación con invalidación del carril platform; MFA solo si se aprobó y con recuperación definida.
11. Regresión tenant: login, selección, RBAC, resolver, auditoría tenant y páginas existentes conservan su comportamiento.
12. Pruebas positivas, negativas y cross-contexto en `tests/Feature/Platform` y `tests/Unit/Platform`, además de regresión tenant.
13. Ninguna dependencia nueva, migración, ruta ni cambio de configuración se ejecuta antes de la aprobación.

El cumplimiento de estos criterios es una condición previa, no una autorización de implementación.

## 16. Archivos inspeccionados

### Documentación

- `docs/producto/auditoria-flujos-operativos-mvp.md`
- `docs/producto/arquitectura-super-admin-saas.md`
- `docs/producto/matriz-permisos-super-admin.md`
- `docs/producto/revision-arquitectura-super-admin.md`
- `docs/producto/especificacion-tecnica-s0-identidad-aislamiento.md`
- `docs/producto/decisiones-propietario-s0-super-admin.md`
- `docs/fase-0.6.1/03-contradicciones-y-riesgos.md`

### Configuración, arranque y rutas

- `composer.json`, `composer.lock`
- `bootstrap/app.php`
- `routes/web.php`
- `config/auth.php`, `config/session.php`, `config/tenant.php`

### Aplicación

- `app/Models/User.php`, `app/Models/AuditLog.php`, `app/Models/Concerns/BelongsToTenant.php`
- `app/Support/PermissionCatalog.php`, `TenantContext.php`, `TenantSession.php`, `TenantSlugService.php`, `AuditLogger.php`
- `app/Providers/AppServiceProvider.php`
- `app/Http/Middleware/ResolveTenant.php`, `HandleInertiaRequests.php`, `EnsureTenantPermission.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `NewPasswordController.php`, `TenantSelectionController.php`, `app/Http/Requests/Auth/LoginRequest.php`
- `app/Http/Controllers/App/AuditLogController.php`
- `app/Policies/**`, `app/Policies/Concerns/ChecksTenantPermissions.php`
- `database/migrations/2026_11_18_000001_create_tenancy_and_access_tables.php`, `database/migrations/2026_11_20_000001_create_audit_logs_table.php`

### Frontend y pruebas

- `resources/js/app.tsx`, `resources/js/types/index.ts`, `resources/js/layouts/AppLayout.tsx`, `resources/js/pages/Auth/**`
- `tests/Feature/AuthenticationTest.php`, `TenantResolutionTest.php`, `TenantSettingsTest.php`, `TechnicalPagesTest.php`
- `tests/Feature/Tenancy/TenantIsolationTest.php`
- `tests/Feature/Barbers/BarberAuthorizationTest.php`
- `tests/Feature/Audit/AuditLoggingTest.php`, `AuditAccessTest.php`
- `tests/Feature/Agenda/AgendaStage32HttpTest.php`, `AgendaRbacTest.php`
- `tests/Feature/Auth/PasswordRecoveryTest.php`
- `tests/Unit/AuditLoggerSanitizationTest.php`
- `tests/Concerns/CreatesTenants.php`

### Vendor Laravel 13

- `vendor/laravel/framework/src/Illuminate/Auth/AuthManager.php`
- `vendor/laravel/framework/src/Illuminate/Auth/SessionGuard.php`
- `vendor/laravel/framework/src/Illuminate/Auth/Middleware/Authenticate.php`
- `vendor/laravel/framework/src/Illuminate/Session/Store.php`
- `vendor/laravel/framework/src/Illuminate/Foundation/Http/Kernel.php`
- `vendor/laravel/framework/src/Illuminate/Foundation/Http/Middleware/PreventRequestForgery.php`
- `vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php`
- `vendor/laravel/framework/src/Illuminate/Foundation/Configuration/ApplicationBuilder.php`
- `vendor/laravel/framework/src/Illuminate/Routing/Router.php`
- `vendor/laravel/framework/src/Illuminate/Routing/SortedMiddleware.php`

## 17. Limitaciones y no ejecución

- No se verificó el runtime exacto, el valor efectivo de variables de entorno ni el estado de despliegue.
- No se validaron DNS, TLS, `SESSION_DOMAIN`, subdominios ni infraestructura de cookies.
- No se conectó a bases de datos protegidas ni se ejecutaron migraciones o consultas.
- No se ejecutaron pruebas automatizadas; las pruebas citadas se usaron solo como evidencia de cobertura existente.
- No se verificó disponibilidad de un proveedor MFA ni de un store/SIEM externo.
- No se crearon usuarios, contraseñas, tokens, sesiones ni credenciales.
- No se modificó código, configuración, BD, rutas, middleware, policies ni permisos.
- No se hicieron commits, push ni deploy.
- No se cerró Etapa 3.2 ni se autorizó Etapa 3.3.
- No se resolvieron decisiones reservadas al propietario.
- `rg` no está disponible en PowerShell; se usó la herramienta de búsqueda del entorno y `Select-String` cuando fue necesario.

## 18. Cierre

- `C-01`, `C-02`, `C-03`, `C-05` y `C-06` quedan cerrados por evidencia técnica.
- `C-04` y `C-07` requieren decisión del propietario.
- `C-08` queda cerrado como recomendación técnica; su matriz operativa requiere `D-07`.
- Este documento no modifica el expediente `docs/producto/decisiones-propietario-s0-super-admin.md`, no concede permisos y no autoriza S0.
