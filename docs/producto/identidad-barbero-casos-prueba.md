# Casos de prueba de aceptación — identidad y navegación self-service del barbero

Estado: especificación con Fases A y B ejecutadas; Fase C ejecutó sólo preparación visual en Vitest; Fase D ejecutó validación integral dirigida el 26/11/2026 sin cambios funcionales. Las pruebas backend nuevas viven en `tests/Feature/Integration/` con `CreatesTenants` + `DatabaseTransactions` puro, respetando el guard de `tests/TestCase.php:22-72`. No usar `RefreshDatabase`, `DatabaseMigrations`, `DatabaseTruncation`, migraciones ni SQL destructivo.

## 1. Convenciones de fixtures

- `createTenant()`, `createMember()`, `addMember()`, `actingAsTenant()`, `tenantPath()` de `tests/Concerns/CreatesTenants.php:13-68`.
- Roles permitidos por el catálogo: `owner`, `admin`, `staff`, `barber` (`app/Support/PermissionCatalog.php:49-95`).
- Un barbero vinculado se crea con `user_id` de un miembro activo del mismo tenant; un barbero sin cuenta con `user_id = null`.
- Para el tenant B se usa otro tenant con otro member. El esquema ya admite un vínculo por tenant; la prueba debe demostrar que el contexto actual decide cuál se usa.
- Para props Inertia, inspeccionar la respuesta HTTP y el JSON serializado, no sólo el DOM.

## 2. Casos obligatorios

| ID | Escenario | Preparación | Acción | Resultado esperado | Capa |
|---|---|---|---|---|---|
| A-01 | Usuario autenticado sin perfil de barbero | Member `barber` sin `Barber.user_id` | GET `/app/{slug}/mi-disponibilidad` | 403; sin `own_barber`; sin menú “Mi espacio” | HTTP + Inertia |
| A-02 | Barbero vinculado correctamente | Member `barber` activo + `Barber.user_id` + `is_active=true` | GET ruta `me` | 200; `own_barber.public_id` coincide; no expone `user_id`/email | HTTP + Inertia |
| A-03 | Consultar otro barbero del mismo tenant | Dos barberos activos, actor vinculado al primero | GET parámetro/ruta del segundo | 403 o 404; nunca datos del segundo | HTTP |
| A-04 | Consultar barbero de otro tenant | Actor del tenant A; barbero del tenant B | GET con `tenantSlug` B o `public_id` B | 403/404; sin fuga; sesión A no se reutiliza en B | HTTP |
| A-05 | Perfil inactivo | `Barber.is_active=false` con vínculo vigente | GET ruta `me` | `own_barber=null`; 403; menú oculto | HTTP + UI |
| A-06 | Miembro inactivo | `TenantMembership.is_active=false` | GET tenant | `ResolveTenant` 403; sin props de barbero | HTTP |
| A-07 | Usuario desactivado globalmente | No representable: no existe `users.is_active` | N/A | Documentar como no verificable hasta decisión/migración | Diseño |
| A-08 | Sesión anterior a desvinculación | Barbero vinculado, sesión iniciada, luego `user_id=null` | Repetir request con la misma sesión | Sin acceso self-service; `own_barber=null`; 403 | HTTP |
| A-09 | Acceso directo sin autorización | Usuario sin permisos `appointments.view_own` | GET ruta `me` | 403 aunque conozca la URL | HTTP |
| A-10 | Manipulación de parámetros | Enviar `barber_id`, `user_id`, `barber_public_id` en query/body/headers | GET/POST a rutas `me` | Valores ignorados; identidad derivada del contexto | HTTP |
| A-11 | Filtración en shared props | Barbero vinculado con email/teléfono en perfil | Inspeccionar props Inertia | Sólo `public_id` y `display_name`; ausencia de `user_id`, `tenant_id`, email, phone, avatar_path | HTTP |
| A-12 | Owner no alterado | Owner con perfil de barbero vinculado | GET layout | Menú owner intacto; no grupo “Mi espacio” salvo decisión explícita | UI |
| A-13 | Admin no alterado | Admin con `barbers.view` | GET layout | Menú administrativo actual; sin self-service adicional | UI |
| A-14 | Super Admin plataforma | Sesión platform activa | GET tenant `me` | Sin contexto tenant; denegado; sin props tenant | HTTP |
| A-15 | Cambio de identidad | Barbero A vinculado a U1; cambiar a U2 miembro activo | POST edición administrativa | Auditoría `barber.identity.changed`; U1 pierde acceso; U2 lo obtiene | HTTP + BD transaccional |
| A-16 | Vinculación a otro tenant | Usuario miembro activo del tenant B; editor en tenant A | POST vincular | 422; violate validación de membresía activa; sin escritura | HTTP |
| A-17 | Duplicado en mismo tenant | U1 ya vinculado a Barbero 1; intentar Barbero 2 | POST vincular | 422 por `unique(tenant_id,user_id)`; sin escritura | HTTP |
| A-18 | Auditoría de vinculación | Owner vincula U1 | POST | `AuditLog` con `action='barber.identity.linked'`, tenant correcto, actor correcto, sin secreto | BD transaccional |
| A-19 | Auditoría de intento bloqueado | Staff sin `barbers.update` intenta vincular | POST | 403; si se decide auditar, `result='blocked'` | HTTP |
| A-20 | Navegación móvil/escritorio | Barbero vinculado y view_own | Render `AppLayout` en ambos anchos | Ítems “Mi …” visibles, foco y `aria-current` correctos; mismas reglas | Vitest |
| A-21 | Own vs administrativo: perfil ajeno | Barbero con abilities propias aprobadas; otro barbero en mismo tenant | Intentar ver/editar el otro perfil | 403/404; `viewOwn/updateOwn` sólo resuelve `own_barber` | HTTP |
| A-22 | Own vs administrativo: horarios ajenos | Barbero sin `barber_schedules.manage` | Intentar modificar horario de otro | 403; `*.manage` no concedido | HTTP |
| A-23 | Cambio de tenant en la misma sesión | Usuario vinculado en A, sin vínculo en B | Cambiar `{tenantSlug}` de A a B con la misma sesión | `own_barber=null` en B; sin props de A; acceso self-service 403 en B | HTTP + Inertia |
| A-24 | Binding tenant obsoleto | `TenantSession` apuntando a membresía A, ruta tenant B | GET tenant B | Denegar por mismatch; no reutilizar permisos de A | HTTP |
| A-25 | Revocación real pendiente | Sesión previa a desvinculación | Verificar incluso después de recálculo | La denegación ocurre; borrar sesión/tokens sólo si P-08 se aprueba e implementa | Diseño + HTTP |
| A-26 | Super Admin sin privilegios implícitos | Sesión platform activa | GET ruta self-service y nav platform | Sin `own_barber`, sin menú “Mi espacio”, sin suplantación; D-13 bloqueada | HTTP + UI |
| A-27 | Permiso propio no otorgado a admin/owner por defecto | Owner/admin vinculados | GET layout con opción P-10 por defecto | Navegación administrativa intacta; sin grupo “Mi espacio” | UI |
| A-28 | Usuario global desactivado | No representable (`users.is_active` inexistente) | N/A | No verificable; no simular con `is_active` de barbero o membresía | Diseño |

## 3. Pruebas unitarias propuestas

| ID | Objetivo | Expectativa |
|---|---|---|
| U-01 | `TenantContext::ownBarber()` | Null si falta tenant o usuario; null si `barbers.is_active=false`; null si `user_id` distinto. |
| U-02 | `mustLimitToOwnBarber()` | True con `appointments.view_own` y sin `appointments.view`/`view_all_barbers`; false para owner/admin/staff. |
| U-03 | `BarberRequest` rules | `user_id` debe existir en memberships activas del tenant y ser único por tenant. |
| U-04 | Prop builder de `own_barber` | Whitelist exacta; null en estados inválidos. |
| U-05 | Shared props por tenant | Cambiar `TenantContext` a otro tenant deshace cualquier resolución previa. |
| U-06 | Policies `viewOwn/updateOwn` | True sólo para el perfil resuelto por `own_barber`; false para cualquier otro `public_id` del mismo tenant. |
| U-07 | Separación own/administrativa | `barbers.update` sigue denegando a barbero; `*.manage` sigue denegando a barbero. |

## 4. Evidencia previa reutilizable, no repetida

- `tests/Feature/Agenda/AgendaStage32HttpTest.php` ya cubre own-barber, ajeno, desvinculado y manipulación, pero usa `RefreshDatabase` y no debe ejecutarse contra la base protegida (`tests/TestCase.php:22-72`).
- `tests/Feature/Agenda/AgendaStage32BlockDAvailabilityTest.php` cubre tenant/barber-scoped availability con `RefreshDatabase`.
- `tests/Feature/Integration/P3OperationalReadinessIntegrationTest.php` cubre `limitsToOwnBarber` con `DatabaseTransactions`.
- `resources/js/tests/AvailabilityIndex.test.tsx` cubre el placeholder `Solo tu perfil`.
- `resources/js/tests/AppLayout.test.tsx` cubre skip link, drawer móvil y visibilidad de la preparación deshabilitada según prop/permisos; **no** cubre navegación funcional porque no existe.

Las pruebas nuevas no deben duplicar esas aserciones; deben enfocarse en identidad derivada, props, desvinculación y navegación.

## 4.1. Fase A ejecutada

`tests/Feature/Integration/P4OwnBarberIdentityIntegrationTest.php` pasó con 6 pruebas y 28 aserciones contra `mb_barber_stage2_integration`, sin migraciones ni truncamiento.

| Caso | Cobertura real |
|---|---|
| U-01 / A-01 | `ownBarber()` es null sin autenticación, con usuario del contexto distinto del autenticado, sin perfil vinculado o con perfil inactivo. No hay ruta `me`; la verificación es directa sobre el resolver. |
| A-03 / A-10 | `availability/slots` rechaza `barber_public_id` de otro barbero del mismo tenant. |
| A-04 | `availability/slots` rechaza `barber_public_id` perteneciente a otro tenant. |
| A-05 / A-06 | Perfil inactivo y membresía inactiva producen `ownBarber() = null`; no hay verificación de menú ni de shared props. |
| A-23 | El mismo usuario resuelve perfiles distintos al cambiar el tenant del contexto; no se verificó el cambio por sesión HTTP. |

## 4.2. Fase B ejecutada

`tests/Feature/Integration/P5OwnBarberSharedPropIntegrationTest.php` pasó con 7 pruebas y 79 aserciones contra `mb_barber_stage2_integration`, sin migraciones ni truncamiento.

| Caso | Cobertura real |
|---|---|
| A-02 / A-11 | Perfil activo: `own_barber = { available, public_id, display_name }`; whitelist exacta y ausencia de campos prohibidos. |
| A-01 / A-05 / A-06 | Invitado, usuario sin perfil, perfil inactivo y membresía inactiva producen `own_barber: null`. |
| A-04 / A-23 | El mismo usuario resuelve el perfil del tenant actual; el tenant ajeno deniega sin exponer prop. |
| A-10 | La prop no lee identificadores del navegador; se calcula desde `TenantContext::ownBarber()`. |

Quedan sin ejecutar A-07..A-09, A-12..A-22 y A-24..A-28, además de U-02..U-07. No hay cobertura HTTP de Fase C.

## 4.3. Fase C ejecutada — preparación visual, no self-service

`npx vitest run resources/js/tests/AppLayout.test.tsx` pasó con 9 pruebas: 2 preexistentes y 7 nuevas. No se ejecutaron suites completas ni pruebas DB.

| Caso | Cobertura real |
|---|---|
| A-01 / A-05 | `own_barber: null` o `available: false` oculta la preparación “Mi espacio”. |
| A-12 / A-13 / A-27 | Rol `admin` con perfil vinculado y permisos globales no ve la preparación; el menú administrativo no cambia. |
| A-14 / A-26 | No se agregó navegación platform ni suplantación; Super Admin sigue fuera de alcance. |
| A-20 | La misma preparación deshabilitada aparece en sidebar y drawer móvil; se conserva foco y cierre del drawer. |
| A-09 / A-21 / A-22 | No hay enlaces ni rutas propias: `queryByRole('link', /Mi espacio|Próximamente/)` es negativo. No se evaluó autorización HTTP porque no hay rutas `me`. |
| A-08 / A-23 / A-24 / A-25 | No verificadas en Fase C; requieren las decisiones/rutas pendientes. |

El bloqueo de P-02 y P-12 impide marcar A-02, A-03, A-04, A-10, A-11, A-15..A-19, U-02..U-07 como ejecutados. Todo lo implementado en Fase C es presentación: no concede acceso.

## 4.4. Fase D ejecutada — validación integral (26/11/2026)

Alcance: reutilización dirigida de P4, P5 y `AppLayout`; no se repitieron suites completas. No se crearon usuarios, vínculos, permisos, rutas ni capacidades. No se ejecutaron migraciones, seeders, SQL destructivo ni pruebas en paralelo.

### Infraestructura y respaldo

| Campo | Evidencia |
|---|---|
| Contenedor | `mb-barber-mysql-integration`, `Up 6 days (healthy)` al inicio. |
| Conexión Laravel | `php artisan db:show --json`: MySQL 8.4.13, `127.0.0.1:3310`, BD `mb_barber_stage2_integration`, usuario `mb_barber_stage2_test`. |
| Conexión MySQL | Cliente 8.4.13; consultas `COUNT(*)` ejecutadas por stdin dentro del contenedor. |
| Respaldo nuevo | `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_stage2_integration-fase-d-20261126-165949.sql`, 87.932 bytes, SHA-256 `FF353C7446B7B1E75970580D0FEC1D09E72F72F5EA5648C8D563825E51EB30D5`. |
| Verificación | Encabezado `-- MySQL dump 10.13`, `Server version 8.4.13` y tail `-- Dump completed on 2026-11-26 22:59:49`; archivo local legible. |
| Desviación operativa | El primer `mysqldump` con `--events` falló por falta de privilegios `PROCESS`/`EVENT`. Se regeneró con `--single-transaction --no-tablespaces --routines --triggers --skip-events`. Eventos quedan fuera de cobertura; no se restauró ni importó nada. |

Guard de `tests/TestCase.php:22-72` respetado: P4 y P5 declaran sólo `DatabaseTransactions`. No se usó `RefreshDatabase`.

### Resultados exactos

| Comando | Resultado |
|---|---|
| `php artisan test tests/Feature/Integration/P4OwnBarberIdentityIntegrationTest.php --colors=never` | `passed`, 6/6 pruebas, 28 aserciones, 4108 ms. |
| `php artisan test tests/Feature/Integration/P5OwnBarberSharedPropIntegrationTest.php --colors=never` | `passed`, 7/7 pruebas, 79 aserciones, 2999 ms. |
| `npx vitest run resources/js/tests/AppLayout.test.tsx` | 1 archivo, 10/10 pruebas, 1,60 s. |
| `npx prettier --check resources/js/tests/AppLayout.test.tsx` | PASS. |

Conteos antes y después idénticos: `users=4`, `tenants=2`, `tenant_memberships=4`, `services=3`, `barbers=4`, `customers=5`, `plans=0`, `audit_logs=77`, `platform_audit_logs=0`, `loyalty_cards=0`, `loyalty_programs=1`, `roles=8`, `permissions=34`, `permission_role=168`.

Slugs de permisos relacionados tras las pruebas: `appointments.view_own`, `barbers.create`, `barbers.delete`, `barbers.update`, `barbers.view`. No aparecen `barbers.view_own`, `barbers.update_own` ni `*.manage_own`. No hay rutas `me` en `routes/web.php` ni `routes/platform.php`.

Defectos funcionales encontrados: 0. Correcciones en producción: 0. Único cambio de prueba: `AppLayout.test.tsx` añadió aserción de ausencia de botón y caso `owner` vinculado; el comportamiento de `AppLayout.tsx` no cambió.

### Matriz de escenarios Fase D

| # | Escenario | Clasificación | Evidencia |
|---|---|---|---|
| 1 | Invitado | **Ejecutado** | P5: `/` comparte `own_barber: null`; AppLayout: `auth: null` oculta la preparación. |
| 2 | Autenticado sin membresía | **Ejecutado** | P4: contexto con membresía `null` produce `ownBarber() = null`. |
| 3 | Membresía inactiva | **Ejecutado** | P4 y P5: membresía desactivada produce `null` en resolver y prop. |
| 4 | Sin perfil de barbero | **Ejecutado** | P4: vínculo ausente produce `null`; P5: owner sin perfil comparte `null`. |
| 5 | Barbero activo vinculado | **Ejecutado** | P4 resuelve el perfil correcto y restringe disponibilidad; P5 verifica whitelist exacta. |
| 6 | Barbero inactivo | **Ejecutado** | P4 y P5: `is_active=false` produce `null`. |
| 7 | Perfiles en distintos tenants | **Ejecutado** | P4: perfil ajeno no se resuelve; cambio de contexto selecciona el perfil del tenant actual. |
| 8 | Cambio de tenant | **Ejecutado** | P4 y P5: mismo usuario, perfiles distintos, prop y resolver siguen el tenant actual. |
| 9 | Consultar otro barbero | **Ejecutado** | P4: `barber_public_id` de otro barbero del mismo tenant devuelve 403; P5 excluye ese `public_id` de la prop. |
| 10 | Acceder a otro tenant | **Ejecutado** | P5: tenant ajeno devuelve 403 sin exponer prop; P4: barbero ajeno también se rechaza. |
| 11 | Usuario Owner | **Ejecutado en UI** | AppLayout con `role.slug='owner'` y permisos globales oculta la preparación; P5 cubre owner sin perfil. |
| 12 | Usuario Admin | **Ejecutado en UI** | AppLayout con `role.slug='admin'` y permisos globales oculta la preparación. |
| 13 | Super Admin | **Cubierto indirectamente** | Plataforma usa `PlatformLayout`/`platform` middleware y `PlatformSharedProps`; no hay `own_barber`, ruta `me` ni suplantación. No se ejecutó prueba HTTP platform en este bloque. D-13/P-11 siguen bloqueadas. |
| 14 | Parámetros manipulados | **Ejecutado** | P4: `barber_public_id` ajeno ignorado/403; inspección estática confirma que `share()` y `ownBarber()` no leen query/body/headers. |
| 15 | Sesión previa a desvinculación | **Cubierto indirectamente** | P4/P5 demuestran recálculo por petición con usuario autenticado y vínculo/perfil ausente o inactivo; no se desvinculó identidad persistente. Invalidación real de sesión/tokens queda bloqueada por P-08. |

Estado global de usuario: **pendiente por limitación del modelo**; no existe `users.is_active` y no se simuló con `barbers.is_active` ni con membresía. P-07 sigue abierta.

P-02 y P-12 continúan abiertas: la navegación `Mi espacio / Próximamente` sigue deshabilitada y no se declara self-service funcional.

## 5. Criterios de aceptación

- Todas las rutas self-service derivan identidad del backend; ninguna acepta `barber_id` como prueba.
- `own_barber` es null en los seis estados inválidos definidos.
- Ninguna respuesta incluye datos sensibles en props.
- Owner, admin y Super Admin conservan su navegación actual.
- Las transiciones de vínculo se auditan y la sesión previa no conserva privilegios.
- La suite corre con `DatabaseTransactions` puro en `mb_barber_stage2_integration`, sin migraciones ni truncamiento.
