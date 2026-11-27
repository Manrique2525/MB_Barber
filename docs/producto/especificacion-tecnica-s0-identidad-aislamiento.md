# Especificación técnica S0 — identidad y aislamiento de plataforma

- **Fecha:** 25 de noviembre de 2026.
- **Naturaleza:** especificación documental y registro técnico de implementación.
- **Estado:** implementación técnica preparada en código. No autorizada para aprovisionamiento real, migraciones ni pruebas sobre bases de datos protegidas.
- **Dependencia:** `docs/producto/revision-arquitectura-super-admin.md`.
- **Alcance:** identidad, autenticación, autorización, sesión, contexto y auditoría mínima de la capa platform.
- **No alcance:** organizaciones, planes, suscripciones, facturación, soporte, impersonación, portal cliente ni cambios funcionales en tenants.

## 1. Objetivo de S0

S0 debe demostrar, sin modificar el comportamiento de los tenants, que:

1. Existe una identidad de plataforma distinta de Owner, Admin, Staff y Barber.
2. Esa identidad puede autenticarse de forma independiente.
3. No obtiene permisos tenant por el hecho de ser Super Admin.
4. No puede confundirse con una sesión de barbería.
5. Las rutas platform están protegidas en backend.
6. Las acciones platform quedan auditadas con actor central.
7. Un usuario tenant no puede escalar a plataforma.

S0 no debe crear capacidades de negocio. Su resultado es una base de seguridad verificable.

## 2. Estado real que condiciona S0

| Restricción real | Evidencia |
|---|---|
| Solo existe guard `web` | `config/auth.php:40-45` |
| Provider `users` apunta a `User` | `config/auth.php:64-68` |
| `User` no tiene campo platform | `app/Models/User.php:14-16` |
| Login tenant exige membresía activa | `AuthenticatedSessionController.php:34-52` |
| `ResolveTenant` exige tenant, membresía y sesión vinculada | `ResolveTenant.php:24-81` |
| Roles tienen `tenant_id` obligatorio | `2026_11_18_000001_create_tenancy_and_access_tables.php:35-44` |
| Permisos son 34 y tenant-level | `PermissionCatalog.php:8-45` |
| Gate `view-system-status` es Owner de tenant | `AppServiceProvider.php:30-39` |
| No hay `Gate::before` ni bypass global | Inspección de policies y provider |
| `AuditLogger` usa `Auth::user()` y tenant opcional | `AuditLogger.php:17-45` |
| `audit_logs.tenant_id` es nullable | `2026_11_20_000001_create_audit_logs_table.php:13` |
| Props Inertia tenant se comparten globalmente | `HandleInertiaRequests.php:29-50` |
| Laravel es v13.42.0 | `composer.lock:1151-1152` |
| Arranque moderno sin `Http/Kernel.php` | `bootstrap/app.php:14-50` |

## 3. Identidad recomendada

### 3.1 Modelo

Se recomienda:

- `User` como identidad humana y credencial.
- `platform_admins` como perfil de autorización platform.
- Ningún flag `is_super_admin` en `users`.
- Ninguna membership tenant creada automáticamente.
- Ningún rol platform almacenado en `roles`, porque esa tabla pertenece a tenants.

### 3.2 Campos propuestos para `platform_admins`

| Campo | Propósito | Estado |
|---|---|---|
| `id` | Identificador interno | Propuesto |
| `public_id` | Identificador exposable si se aprueba contrato HTTP | Pendiente de convención |
| `user_id` | FK única a `users` | Propuesto |
| `role` | Rol platform inicial; candidato `super_admin` | Propuesto, no aprobado |
| `status` | `active`, `suspended`, `revoked` | Propuesto |
| `mfa_enrolled_at` | Evidencia de MFA si se aprueba | Pendiente |
| `granted_by_user_id` | Actor que concedió | Propuesto |
| `granted_at` | Fecha de concesión | Propuesto |
| `revoked_by_user_id` | Actor que revocó | Propuesto |
| `revoked_at` | Fecha de revocación | Propuesto |
| `created_at`, `updated_at` | Trazabilidad | Propuesto |

### 3.3 Reglas

- Un `User` puede tener memberships y perfil platform, pero son planos independientes.
- Un perfil platform no implica permisos tenant.
- Una membership tenant no implica perfil platform.
- Solo un perfil activo puede autenticarse en platform.
- Un perfil suspendido o revocado debe denegar acceso inmediato.
- La revocación conserva historial y no elimina auditoría.
- El primer perfil platform debe crearse por mecanismo de aprovisionamiento aprobado, no por una ruta tenant.

## 4. Autenticación y sesión

### 4.1 Flujo recomendado

```text
/ platform/login
  -> guest:platform
  -> credenciales User
  -> verificación de platform_admin activo
  -> regeneración de sesión platform
  -> PlatformContext de solo lectura
  -> auditoría de login
  -> /platform
```

### 4.2 Guard

- Guard propuesto: `platform`, driver `session`, provider `users`.
- El login platform debe usar explícitamente `guest:platform`, no `guest` sin argumentos.
- Las rutas protegidas deben usar explícitamente `auth:platform`.
- Después de autenticar credenciales, debe validarse el perfil platform activo antes de considerar la sesión válida.
- Si no hay perfil activo: logout platform, invalidación de sesión platform y respuesta denegada.

### 4.3 Sesión

Hallazgo crítico: un guard adicional no crea automáticamente una cookie ni un almacén de sesión separado.

Se recomienda una sesión platform aislada mediante uno de estos mecanismos, sujeto a aprobación:

1. **Preferido:** middleware de sesión platform propio, con nombre de cookie, path/domain y almacén diferenciados.
2. **Alternativa mínima:** misma cookie web pero namespace estricto de claves platform, con prohibición de escribir o leer `tenant_context.*` en rutas platform.

Sin uno de estos mecanismos, S0 no cumple el criterio de aislamiento.

### 4.4 Reglas de sesión

- Regenerar ID al iniciar sesión y al cerrar sesión.
- Regenerar token CSRF al autenticar y al cerrar sesión.
- No habilitar “recordarme” platform en S0 salvo aprobación.
- Logout platform cierra solo sesión platform; no cierra sesión tenant.
- Logout tenant no cierra sesión platform.
- Cambio de contraseña debe invalidar sesiones platform de forma explícita.
- La recuperación platform no debe reutilizar ciegamente el flujo tenant actual sin revisar que el driver de sesión permita invalidación.

### 4.5 Recuperación

Estado: decisión pendiente.

Recomendación condicional:

- Reutilizar el hash de contraseña de `User`.
- No crear credenciales platform separadas.
- Si se habilita recuperación en S0, debe existir flujo platform propio o validación explícita de que el flujo tenant no contamina el contexto platform.
- Toda recuperación que afecte a un platform admin debe cerrar su sesión platform y auditarse como evento de seguridad.

## 5. Autorización

### 5.1 Permisos mínimos de S0

| Permiso | Uso | Estado |
|---|---|---|
| `platform.dashboard.view` | Acceder al resumen platform mínimo | Propuesto, requiere aprobación |
| `platform.admins.view` | Consultar perfiles platform | Propuesto, requerido si hay administración |
| `platform.admins.manage` | Alta, suspensión, revocación y cambio de rol | Propuesto, requiere aprobación |

No se incluyen en S0 permisos de organizaciones, planes, suscripciones, auditoría avanzada ni soporte.

### 5.2 Middleware propuesto

| Middleware | Responsabilidad |
|---|---|
| `EnsurePlatformAuthenticated` | Exige guard platform activo |
| `EnsurePlatformAdminActive` | Exige perfil platform activo en cada request |
| `EnsurePlatformContext` | Inicializa `PlatformContext` inmutable y sin tenant |
| `EnsurePlatformPermission` | Verifica permisos `platform.*` |
| `PreventTenantContextInPlatform` | Detecta y rechaza claves tenant en sesión/contexto platform |

Los middleware deben aplicarse por grupo de rutas platform y, para acciones sensibles, también por controlador o Form Request.

### 5.3 PlatformContext

Debe contener como mínimo:

- `user_id`.
- `platform_admin_id`.
- `role` platform efectivo.
- Permisos platform.
- `request_id`.
- IP y user agent.
- Identificador de sesión platform, almacenado solo como hash si se usa para auditoría.

No debe contener:

- `tenant_id`.
- `membership_id`.
- `Tenant` model.
- Permisos tenant.
- Slug de barbería.

Debe ser de solo lectura después de inicializarse.

### 5.4 Policies y gates

- Crear policies platform separadas si existen modelos platform.
- No agregar `before()` a policies existentes.
- No modificar `view-system-status`.
- No usar `PermissionCatalog` ni `TenantContext` para decisiones platform.
- Cada acción platform sensible debe tener verificación backend, aunque el frontend oculte el botón.

## 6. Aislamiento plataforma/tenant

### 6.1 Reglas de contexto

- Las rutas platform no ejecutan `ResolveTenant`, `EnsureTenantPermission` ni `TenantSession`.
- Las rutas tenant no consultan `PlatformContext`.
- Un request no debe tener ambos contextos activos.
- El prefijo platform queda fuera de `/app/{tenantSlug}`.
- `/sistema` permanece como página técnica con Gate de Owner tenant; no se promueve.
- `platform`, `billing`, `support` y `sistema` siguen siendo slugs reservados.

### 6.2 Identificadores

- Un ID de organización, usuario o recurso enviado en ruta, query o body nunca decide autorización por sí mismo.
- S0 no expone gestión de organizaciones; por tanto, no debe aceptar `tenant_id` operativo en rutas platform.
- Si una futura ruta platform necesita una organización, debe resolverse en un servicio central con permiso explícito y auditoría.

### 6.3 Comportamiento ante rutas equivocadas

| Escenario | Resultado esperado |
|---|---|
| Usuario tenant autenticado entra a `/platform` | 403 o redirect a login platform, sin revelar recursos platform |
| Platform admin sin membership entra a `/app/{slug}` | 403 por ausencia de membership; nunca bypass |
| Sesión tenant intenta usar endpoint platform | No autenticado para guard platform |
| Sesión platform intenta usar endpoint tenant | No autenticado para guard web o 403 por ausencia de membership |
| `/app/platform` | 404 por slug reservado |
| `/sistema` con platform admin sin membership | Sin acceso, salvo que tenga membership Owner real |

### 6.4 Backend como frontera

El frontend no decide acceso:

- No debe confiarse en ocultar menús.
- Toda ruta platform debe devolver 403/404 en backend si falta permiso.
- Las props Inertia platform no deben reutilizar `tenant`, `role` ni `permissions` de `HandleInertiaRequests.php:29-50`.
- Debe existir un contrato `PlatformSharedProps` separado.

## 7. Auditoría central

### 7.1 Store

Se recomienda `platform_audit_logs`, separada de `audit_logs`:

- `audit_logs` está diseñada para actor tenant y filtro por `tenant_id` (`AuditLogger.php:26-33`; `AuditLogController.php`, según inspección).
- Platform necesita actor central, no tenant.
- La auditoría actual captura errores de escritura y continúa (`AuditLogger.php:42-44`); para acciones platform privilegiadas se recomienda fallo cerrado.

### 7.2 Campos propuestos

| Campo | Contenido |
|---|---|
| `id` | Identificador interno |
| `action` | Slug estable del evento |
| `module` | Módulo platform |
| `actor_user_id` | Usuario global que actuó |
| `actor_platform_admin_id` | Perfil platform efectivo |
| `actor_role` | Rol platform efectivo |
| `entity_type`, `entity_id` | Recurso afectado, si aplica |
| `result` | `success`, `failure`, `denied`, `blocked` |
| `context` | JSON saneado, sin secretos |
| `before`, `after` | Snapshots mínimos si aplica |
| `request_id` | Correlación de petición |
| `ip`, `user_agent` | Contexto de red |
| `session_fingerprint` | Hash de sesión, nunca identificador sin cifrar |
| `created_at` | UTC |

### 7.3 Eventos obligatorios S0

- `platform.login.succeeded`.
- `platform.login.failed`.
- `platform.login.throttled`.
- `platform.logout`.
- `platform.access.denied`.
- `platform.permission.denied`.
- `platform_admin.created`.
- `platform_admin.role_changed`.
- `platform_admin.status_changed`.
- `platform_admin.revoked`.
- `platform_context.violation`.

### 7.4 Reglas

- Reutilizar la lógica de saneamiento de `AuditLogger.php:51-94` extrayéndola a un servicio neutral, sin duplicarla.
- No registrar contraseñas, tokens, secretos, cookies, sesión, autorización ni `remember`.
- No ofrecer edición ni eliminación de logs.
- Para mutaciones platform privilegiadas, si el store de auditoría falla, la mutación debe abortarse.
- La política de retención y exportación permanece pendiente de D-20.

## 8. Componentes y archivos potenciales

### 8.1 Archivos existentes que podrían modificarse en futura implementación

- `composer.json` y `composer.lock`: solo si se aprueba MFA u otra dependencia.
- `config/auth.php`: guard `platform`.
- `config/session.php` o configuración equivalente: aislamiento de sesión.
- `bootstrap/app.php`: alias y grupo platform.
- `routes/web.php`: rutas platform.
- `app/Models/User.php`: relación `platformAdmin()`, sin cambiar credenciales.
- `app/Providers/AppServiceProvider.php`: registro de servicios/policies platform, sin tocar gate tenant.
- `app/Http/Middleware/HandleInertiaRequests.php`: separación de props platform.
- `app/Support/AuditLogger.php`: extracción de saneamiento neutral.
- `resources/js/app.tsx`: resolución de páginas platform.
- `resources/js/types/index.ts`: tipos platform separados.
- Pruebas feature/unit nuevas.

### 8.2 Nuevos archivos potenciales

- `app/Models/PlatformAdmin.php`.
- `app/Support/PlatformContext.php`.
- `app/Support/PlatformPermissionCatalog.php`.
- `app/Support/PlatformAuditLogger.php`.
- `app/Services/Platform/PlatformAccessService.php`.
- `app/Http/Middleware/EnsurePlatformAuthenticated.php`.
- `app/Http/Middleware/EnsurePlatformAdminActive.php`.
- `app/Http/Middleware/EnsurePlatformContext.php`.
- `app/Http/Middleware/EnsurePlatformPermission.php`.
- `app/Http/Middleware/PreventTenantContextInPlatform.php`.
- `app/Http/Controllers/Platform/AuthenticatedSessionController.php`.
- `app/Http/Controllers/Platform/DashboardController.php`.
- `app/Http/Requests/Platform/*`.
- `app/Policies/Platform/*`.
- `resources/js/layouts/PlatformLayout.tsx`.
- `resources/js/pages/Platform/Auth/Login.tsx`.
- `resources/js/pages/Platform/Dashboard.tsx`.
- Pruebas en `tests/Feature/Platform/` y `tests/Unit/Platform/`.

### 8.3 Migraciones potenciales

- `platform_admins`.
- `platform_permissions`.
- Pivote `platform_admin_permission`.
- `platform_audit_logs`.
- Tabla o configuración de sesión platform si se aprueba almacenamiento separado.

No se crean:

- `organizations`.
- `plans`.
- `subscriptions`.
- `payments`.
- `invoices`.
- Tablas de soporte o impersonación.

## 9. Rutas y middleware potenciales

| Ruta | Middleware propuesto | Propósito |
|---|---|---|
| `GET /platform/login` | `guest:platform` | Formulario platform |
| `POST /platform/login` | `guest:platform`, throttle platform | Autenticación platform |
| `POST /platform/logout` | `auth:platform` | Cierre platform |
| `GET /platform` | `auth:platform`, perfil activo, contexto, `platform.dashboard.view` | Resumen mínimo |

Grupo platform propuesto:

```text
web
  -> guest:platform o auth:platform
  -> EnsurePlatformAdminActive
  -> EnsurePlatformContext
  -> PreventTenantContextInPlatform
  -> EnsurePlatformPermission
```

El grupo no incluye `tenant`, `permission`, `ResolveTenant` ni `EnsureTenantPermission`.

## 10. Pruebas requeridas

No se ejecutan en esta fase. Deben diseñarse para entorno aislado.

| ID | Prueba | Resultado esperado |
|---|---|---|
| T-S0-01 | Platform admin activo inicia sesión platform | 200/redirect a `/platform`; sesión platform válida |
| T-S0-02 | Usuario con credenciales válidas pero sin perfil platform intenta login platform | Denegado; no se establece sesión platform |
| T-S0-03 | Platform admin suspendido o revocado intenta login | Denegado y evento de seguridad |
| T-S0-04 | Owner tenant con sesión web entra a `/platform` | 403 o redirect; nunca acceso |
| T-S0-05 | Admin tenant con sesión web entra a `/platform` | 403 o redirect |
| T-S0-06 | Staff tenant con sesión web entra a `/platform` | 403 o redirect |
| T-S0-07 | Barber tenant con sesión web entra a `/platform` | 403 o redirect |
| T-S0-08 | Platform admin sin membership entra a `/app/{slug}` | 403; no bypass |
| T-S0-09 | Sesión tenant intenta usar un endpoint platform | `auth:platform` falla |
| T-S0-10 | Sesión platform intenta usar un endpoint tenant | `auth` web falla o la verificación de membership falla |
| T-S0-11 | Tras login platform, inspeccionar sesión | No existen `tenant_context.tenant_id` ni `tenant_context.membership_id` |
| T-S0-12 | Tras login tenant, inspeccionar sesión | No existen claves de autenticación platform |
| T-S0-13 | Forzar permisos tenant en PlatformContext | No satisfacen ninguna decisión platform |
| T-S0-14 | Ruta platform protegida llamada por HTTP sin UI | 403; no depende de frontend |
| T-S0-15 | Manipular permisos o rol en request | No cambia autorización; origen es servidor |
| T-S0-16 | Cambiar ID en ruta/query/body | No autoriza ni revela recurso; S0 no acepta IDs tenant |
| T-S0-17 | Login platform exitoso | Evento `platform.login.succeeded` con actor platform |
| T-S0-18 | Login platform fallido | Evento `platform.login.failed` sin secreto en contexto |
| T-S0-19 | Acceso denegado | Evento `platform.access.denied` o `permission.denied` |
| T-S0-20 | Alta/revocación/cambio de rol platform | Evento con antes/después saneado |
| T-S0-21 | Simular fallo del store de auditoría | Mutación privilegiada se aborta |
| T-S0-22 | Logout platform | Cierra platform, deja tenant intacto si existiera aprobado |
| T-S0-23 | Logout tenant | No cierra sesión platform |
| T-S0-24 | Regresión tenant | Login, selección, RBAC y auditoría tenant conservan comportamiento |
| T-S0-25 | `/app/platform` | 404 por slug reservado |
| T-S0-26 | `/sistema` con platform admin sin membership Owner | No acceso |
| T-S0-27 | Props Inertia en platform | `tenant`, `role` y `permissions` tenant no aparecen |
| T-S0-28 | Contexto platform | No contiene tenant, membership ni slug |

## 11. Criterios de aceptación y pruebas

| # | Criterio | Prueba correspondiente |
|---|---|---|
| CA-01 | Una identidad platform puede autenticarse de forma independiente | T-S0-01, T-S0-02, T-S0-03 |
| CA-02 | Usuarios tenant no pueden acceder a rutas centrales | T-S0-04 a T-S0-07 |
| CA-03 | Super Admin no obtiene privilegios implícitos en tenants | T-S0-08, T-S0-13 |
| CA-04 | Contexto platform no contamina sesión tenant ni viceversa | T-S0-09 a T-S0-12, T-S0-27, T-S0-28 |
| CA-05 | Rutas centrales protegidas en backend | T-S0-14, T-S0-15 |
| CA-06 | Acciones centrales quedan auditadas | T-S0-17 a T-S0-21 |
| CA-07 | Intentos no autorizados quedan controlados | T-S0-02, T-S0-03, T-S0-04 a T-S0-07, T-S0-18, T-S0-19 |
| CA-08 | No se altera comportamiento de barberías | T-S0-24, T-S0-25, T-S0-26 |
| CA-09 | Identificadores manipulados no amplían autorización | T-S0-16 |
| CA-10 | Cierre de sesión separado | T-S0-22, T-S0-23 |

## 12. Compatibilidad y riesgo de reescritura

S0 no debe reescribir:

- Guard `web`.
- Login tenant.
- `TenantSelectionController`.
- `ResolveTenant`.
- `BelongsToTenant`.
- `PermissionCatalog`.
- Policies tenant.
- Gate `view-system-status`.
- CRUD y RBAC de barbería.
- Flujo de auditoría tenant, salvo extraer saneamiento neutral sin cambiar su resultado.

S0 sí debe añadir un carril platform paralelo. Cualquier cambio en el carril tenant debe limitarse a extracciones neutrales y al registro de servicios platform, nunca a ampliación de permisos tenant.

## 13. Riesgos de S0

| Prioridad | Riesgo | Mitigación |
|---|---|---|
| P1 | Guard sin sesión aislada | Elegir mecanismo de sesión platform antes de implementar |
| P1 | Perfil platform concedido sin aprobación | Alta solo por mecanismo aprobado y auditado |
| P1 | Contaminación por `shouldUse` de guard | Grupo platform aislado y pruebas cross-contexto |
| P1 | Auditoría silenciosa | Fail-closed para mutaciones platform |
| P2 | MFA no definido | Mantener fuera de S0 hasta aprobación |
| P2 | Recuperación insegura | Política explícita de reset platform |
| P2 | Props Inertia tenant filtradas | Contrato platform separado |
| P2 | Primer admin creado fuera de auditoría | Aprovisionamiento auditado |
| P3 | Prefijo `/platform` no aprobado | Confirmar antes de crear rutas |

## 14. Decisiones pendientes antes de implementar

- Aprobar modelo `User` + `platform_admins`.
- Aprobar mecanismo de sesión platform aislada.
- Aprobar prefijo de rutas.
- Aprobar permisos mínimos S0.
- Aprobar si la administración de platform admins es HTTP, CLI o mixta.
- Aprobar MFA.
- Aprobar recuperación e invalidación de sesiones.
- Aprobar esquema y fail-closed de `platform_audit_logs`.
- Aprobar si `public_id` y `role` forman parte del contrato inicial.
- No resolver P-01..P-10 ni D-08/D-15/D-20.

## 15. Criterio de cierre de la especificación

S0 estará técnicamente listo para aprobación cuando el propietario acepte las decisiones de esta sección. S0 estará implementado solo cuando todas las pruebas CA-01..CA-10 pasen en entorno aislado y las regresiones tenant permanezcan verdes.

Este documento no declara S0 implementado.

## 16. Seguimiento de implementación técnica

### 16.1 Componentes añadidos

- `platform_admins`: perfil platform de `User`, con `role`, `status`, trazabilidad de concesión y revocación. No incluye `mfa_enrolled_at` ni `public_id`.
- `platform_permissions` y `platform_admin_permission`: catálogo `platform.*` separado de `PermissionCatalog.php`.
- `platform_sessions`: almacenamiento propio para el guard `platform`.
- `platform_audit_logs`: actor central, resultado, entidad, solicitud, IP, agente, huella de sesión, contexto, antes y después.
- Guard `platform` con driver `platform-session`, `Store` propio y cookie `mb_barber_platform_session` con ruta `/sistema`.
- Grupo de middleware `platform`: no ejecuta `web`, `StartSession`, `PreventRequestForgery`, `ResolveTenant` ni `HandleInertiaRequests` tenant.
- CSRF platform: exige `_token` o `X-CSRF-TOKEN`; no escribe cookie `XSRF-TOKEN` global.
- `PlatformContext`: contexto inmutable sin `tenant_id`, `branch_id`, membresía ni permisos tenant.
- Middleware platform de autenticación, invitado, perfil activo, prohibición de contexto tenant, construcción de contexto y permisos.
- Auditoría platform con saneamiento neutral compartido y fail-closed para mutaciones privilegiadas.
- Servicio y comando de aprovisionamiento con auditoría obligatoria, `--force` y referencia `--approval`.
- Recuperación de contraseña: invalida también sesiones platform por `user_id`.
- UI mínima: login platform, panel de sesión/permisos y salida.

### 16.2 Prefijo y decisiones pendientes

- Las rutas platform quedaron bajo `/sistema`, según instrucción del propietario, sin desplazar la ruta técnica tenant `GET /sistema`.
- Las rutas son `GET/POST /sistema/acceso`, `GET /sistema/panel` y `POST /sistema/salida`.
- `platform` permanece como identificador interno, no como slug de tenant.
- No se creó ningún administrador platform real.
- No se ejecutó el comando de aprovisionamiento.
- No se aprobaron MFA, `public_id`, recuperación platform propia, administración HTTP de admins ni `D-01..D-07` adicionales.
- El rol `super_admin` solo está permitido técnicamente por el servicio y el comando; su uso operativo sigue supeditado a la decisión del propietario.

### 16.3 Integración del logo oficial

- Archivo original `public/logo_mb_barber.jpg`: JPG válido de `1408x768`, proporción `1.8333`, `300 dpi`, `24 bpp`, fondo oscuro `#1D2025`, `402741` bytes y SHA-256 `0DAD2398B42A77F4C8B5CF5B12C9C5ACC8C20DF2329878784539A8280DD88116`.
- Ubicación definitiva única: `public/images/brand/mb-barber-logo.jpg`. Se copió, se verificó hash y dimensiones, y solo después se eliminó el original; no quedó duplicado.
- `resources/js/components/ui/Wordmark.tsx` renderiza el logo oficial sin texto adicional, con `object-contain`, proporción nativa y placa `#1D2025` acorde al fondo del JPG. No se aplicaron filtros ni recortes.
- El componente se usa en `SiteHeader.tsx`, `SiteFooter.tsx`, `AuthLayout.tsx`, `PlatformLayout.tsx` y `AppLayout.tsx`. En el sidebar tenant colapsado se usa la misma imagen en tamaño reducido, sin otra versión del logo.
- `resources/views/app.blade.php` declara `link rel="icon" href="/favicon.ico" sizes="any"` y `og:site_name=MB Barber`. `config/app.php` usa `MB Barber` como nombre por defecto.
- `public/favicon.ico` se generó desde el logo oficial en tamaños `16`, `32`, `48` y `64`, con escala proporcional y fondo `#1D2025`; se validó como ICO de `64x64`. El archivo previo estaba vacío.

### 16.4 Evidencia visual

- Capturas CDP en `C:\Users\desoft\AppData\Local\Temp\opencode\captures`: combinaciones de claro/oscuro, escritorio/tablet/móvil para landing y login de clientes.
- Todas las imágenes del logo cargaron con `naturalWidth=1408`, `naturalHeight=768`, `objectFit=contain` y proporción renderizada `1.8335`–`1.8337`.
- No se detectaron imágenes rotas, rutas incorrectas, deformaciones ni overflow horizontal en las combinaciones capturadas.
- Incidencia corregida: el encabezado público generaba overflow horizontal en tablet (`1020px` contra `753px` de viewport). Se ajustaron los breakpoints de navegación y acciones a `lg` en `resources/js/components/layout/SiteHeader.tsx`; la medición posterior quedó en `753px` contra `753px`.
- No se capturó visualmente el panel tenant ni el login/panel Super Admin: requieren sesión autenticada y, en el caso platform, tablas migradas en QA. Su integración se revisó estáticamente.

### 16.5 Verificación S0 ejecutada

- `php -l`: archivos PHP modificados sin errores de sintaxis.
- `vendor/bin/pint --test config/app.php tests/Feature/Platform/PlatformIsolationTest.php`: aprobado.
- `php artisan test --testsuite=Unit`: 23 pruebas, 77 aserciones, todas verdes.
- `npm run format:check`: aprobado.
- `npm run typecheck`: aprobado.
- `php artisan route:list --path=sistema -v`: verifica que las rutas platform usan el grupo `platform` y no el grupo `web`.
- `php artisan test --list-tests tests/Feature/Platform/PlatformIsolationTest.php`: lista 23 pruebas preparadas; esta operación no ejecuta las pruebas ni modifica BD.
- Revisión estática de migraciones: integridad referencial, unicidad de administrador, claves foráneas con `cascadeOnDelete`/`nullOnDelete`, índices de auditoría, reversibilidad por orden inverso y ausencia de alteraciones destructivas sobre esquema existente.

### 16.6 Pruebas S0 pendientes y estado real

- `tests/Feature/Platform/PlatformIsolationTest.php` contiene 23 pruebas preparadas: 17 originales y 6 regresiones añadidas para membership tenant, autoasignación por parámetros, logout aislado, desactivación de sesión activa, revocación de permiso y fail-closed en login exitoso.
- La prueba de contaminación de contexto también afirma ahora el evento `platform.context.violation`.
- Ninguna prueba Feature S0 fue ejecutada. Estar listas no significa estar aprobadas.
- No se aplicaron migraciones ni se creó un administrador platform real.
- La verificación funcional queda bloqueada hasta disponer de QA S0 autorizado conforme a `docs/etapa-3/agenda-reservaciones/21-protocolo-operativo-respaldos-y-pruebas.md`.

### 16.7 Incidencias y riesgos residuales

- Durante la primera verificación visual se intentó cargar `/sistema/acceso` sin QA autorizado. El entorno intentó consultar `platform_sessions` en `mb_barber` y respondió 500; se detuvo de inmediato, se cerraron los procesos locales y no se reintentó. No se aplicaron migraciones, escrituras, DDL ni creación de usuarios.
- No se puede afirmar aislamiento funcional completo hasta ejecutar las 23 pruebas Feature en BD autorizada.
- No hay política aprobada de sesiones concurrentes o simultáneas; un administrador revocado queda bloqueado en el siguiente request por `platform.active`/`platform.context`, pero no se invalidan proactivamente todas sus sesiones.
- Persisten las decisiones `D-01..D-07`, `D-08`, `D-15`, `D-20` y `P-01..P-10`.
- S0 no se declara aprobado.

### 16.8 Propuesta de transición a S1, no implementada

- Objetivo funcional: gestionar organizaciones o barberías desde Super Admin sin alterar automáticamente tenants existentes ni catálogos tenant.
- Módulos propuestos: listado y detalle de organizaciones, alta controlada, cambios de estado, auditoría de plataforma y relación opcional con planes/versiones comerciales.
- Acciones sobre barberías: consultar, crear bajo aprobación, suspender, reactivar y auditar cada mutación. No se proponen bajas destructivas ni cambios automáticos de datos tenant.
- Estados propuestos: `pending`, `active`, `suspended`, `archived`. Las reglas de transición quedan sujetas a decisión del propietario.
- Planes y suscripciones: solo relación de lectura/versiones si se aprueba; no se inventan precios, renovaciones ni reglas comerciales.
- Permisos necesarios: dependencia de `platform.dashboard.view` más permisos platform nuevos propuestos para organizaciones; deben aprobarse antes de implementarse y nunca heredarse del RBAC tenant.
- Riesgos multi-tenant: contaminación de `TenantContext`, reutilización de sesión tenant, elevación por IDs, provisions incompletas y exposición de datos entre organizaciones.
- Dependencias de S0: guard y cookie platform aislados, `PlatformContext`, middleware anti-tenant, auditoría fail-closed, aprobación de QA S0 y aprovisionamiento controlado del primer administrador platform.
- Criterios de aceptación propuestos: deny-by-default, mutaciones auditadas, sin acceso tenant con credenciales platform, sin acceso platform con permisos tenant, mutaciones HTTP protegidas y regresiones tenant en verde.
- Primer bloque recomendado: contrato de datos y permisos de organizaciones, listado/lectura sola con datos mínimos y pruebas de aislamiento; sin mutaciones hasta aprobación.
