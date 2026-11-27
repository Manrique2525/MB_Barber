# Matriz de amenazas y controles — identidad del barbero y self-service

Estado: matriz de seguridad con Fases A y B aplicadas; Fase C agregó preparación visual deshabilitada y Fase D validó identidad, props, aislamiento y navegación el 26/11/2026 sin cambios funcionales. No se tocaron roles, permisos, rutas, policies, esquema, guards ni middleware distinto de `HandleInertiaRequests::share()` en Fase B.

## 1. Activos

| Activo | Descripción |
|---|---|
| Identidad `User` | Cuenta global de autenticación. |
| Membresía `TenantMembership` | Autorización local, rol y estado activo. |
| Perfil `Barber` | Perfil operativo tenant-scoped con `user_id` opcional. |
| `TenantContext` | Fuente runtime de tenant, usuario, membresía y permisos. |
| Shared props Inertia | Superficie de exposición controlada al navegador. |
| Auditoría `AuditLog` | Trazabilidad de altas, cambios y desvinculaciones. |
| Sesiones `web`/`platform` | Estado de autenticación separado por dominio. |

## 2. Matriz

| ID | Amenaza | Vector | Control actual | Control propuesto | Riesgo residual |
|---|---|---|---|---|---|
| T-01 | IDOR entre barberos del mismo tenant | Enviar otro `public_id` en URL/API | `ownBarber()` estricto + `BelongsToTenant` + controles existentes de horarios/disponibilidad | Rutas `me` sin parámetro de identidad; resolver siempre desde contexto | Bajo |
| T-02 | Salto de tenant | Cambiar `{tenantSlug}` o `barber_id` | `ResolveTenant`, `BelongsToTenant`, FK compuesta `(tenant_id,user_id)` y `ownBarber()` con tenant/user/membresía actuales | `own_barber` null si tenant/user no coinciden; denegar 403 | Bajo |
| T-03 | Falsificación de identidad en shared props | Cliente envía `barber_id`/`user_id` | `own_barber` se deriva sólo de `TenantContext::ownBarber()`; whitelist verificada | Ninguna adicional; no usar la prop como autorización | Bajo |
| T-04 | Escalada por `tenant.update` | Conceder permiso de configuración para self-service | `tenant.update` existe y owner lo posee; no se usa para horarios | No reutilizar; decisiones separadas en matriz de permisos | Medio si se decide mal |
| T-05 | Exposición de datos sensibles en Inertia | Compartir modelo `Barber`/`User` completo | `own_barber` expone sólo `available`, `public_id?` y `display_name`; evidence en `P5OwnBarberSharedPropIntegrationTest.php` | Mantener whitelist al tipar/consumir en Fase C | Bajo |
| T-06 | Sesión obsoleta tras desvinculación o cambio de tenant | Mantener sesión previa con permisos cacheados | `ResolveTenant` recarga membresía/permisos cada request; `TenantSession` guarda binding | Recalcular `own_barber` siempre basta para denegar; invalidar binding/cerrar sesión/tokens requiere P-08 | Medio: hoy no hay invalidación explícita |
| T-07 | Perfil inactivo con acceso self-service | `barbers.is_active=false` pero sesión activa | `ownBarber()` exige `is_active=true`; negar 403 sin tocar sesión | Ninguna adicional para backend | Bajo |
| T-08 | Usuario sin estado global | Esperar “usuario desactivado” que no existe | No hay `users.is_active`, no soft deletes | No inventar; P-07 decidiría esquema y política de revocación | Alto si se asume comportamiento inexistente |
| T-09 | Auto-vinculación | Barbero edita su propio `user_id` | Rol barbero no tiene `barbers.update` | Nunca exponer campo `user_id` en UI self-service | Bajo |
| T-10 | Vinculación a usuario sin membresía activa | Seleccionar usuario global cualquiera | `BarberRequest.php:42-44` exige membresía activa del tenant | Lista de candidatos sólo desde memberships activas | Bajo |
| T-11 | Duplicado de vínculo en tenant | Asignar un usuario a dos barberos | `unique(tenant_id,user_id)` y validación `Rule::unique` | Mantener; auditar intentos bloqueados | Bajo |
| T-12 | Auditoría insuficiente | Cambiar `user_id` sin rastro específico | `barber.updated` no registra ese cambio | Eventos `barber.identity.*` con sanitización `AuditLogger` | Medio hasta implementar |
| T-13 | Manipulación de parámetros en listados | Forzar `barber_public_id` para ver ajenos | Requests, controllers y `ownBarber()` estricto; evidencia HTTP en `P4OwnBarberIdentityIntegrationTest.php` | Nuevas rutas `me` sin parámetros de identidad | Bajo |
| T-14 | Confusión de dominio platform/tenant | Usar permisos platform para eludir tenant | Middleware separado; no `Gate::before` | Prohibir reutilización; D-13 sigue pendiente | Bajo/Médio según D-13 |
| T-15 | Suplantación por Super Admin | Acceder como barbero sin contexto ni privilegios implícitos | No hay D-13 implementada; `PreventTenantContextInPlatform`; sin `Gate::before` | No derivar `own_barber` de platform; no implementar impersonación sin decisión | Medio, decisión pendiente |
| T-16 | Fuga por caché/sessionStorage | Persistir `own_barber` entre tenants | Closure por request; cambio de tenant probado en `P5OwnBarberSharedPropIntegrationTest.php` | No cachear en cliente durante Fase C | Bajo |
| T-17 | Negación correcta pero opaca | 403 sin mensaje auditable | Ya hay evidencia de 403 en 3.2, con deuda de auditoría de intentos fallidos | Registrar `result='blocked'` sin datos sensibles | Medio |
| T-18 | Confusión own vs administrativo | Dar `barbers.update` o `*.manage` al barbero para habilitar self-service | Rol barbero no posee esos permisos | Permisos/abilities `*_own`; policies validan usuario, tenant y perfil propio; nunca editar ajenos | Alto si se conceden permisos globales |

## 2.1. Evidencia de Fases A y B

`tests/Feature/Integration/P4OwnBarberIdentityIntegrationTest.php` cubre, con `DatabaseTransactions` puro: usuario no autenticado, usuario autenticado distinto del contexto, ausencia de membresía, membresía inactiva, perfil no vinculado, perfil inactivo, perfil de otro tenant, cambio de tenant con el mismo usuario y rechazo de `barber_public_id` ajeno.

`tests/Feature/Integration/P5OwnBarberSharedPropIntegrationTest.php` cubre la prop global: invitado, usuario sin perfil, perfil propio activo, perfil inactivo, membresía inactiva, cambio de tenant con dos perfiles, whitelist exacta, ausencia de datos sensibles y denegación en otro tenant. No cubre rutas `me`, navegación ni auditoría.

## 2.2. Evidencia de Fase D (26/11/2026)

Reejecución dirigida sobre `mb_barber_stage2_integration:3310` con `DatabaseTransactions` puro y respaldo nuevo verificado (`...fase-d-20261126-165949.sql`, SHA-256 `FF353C7446B7B1E75970580D0FEC1D09E72F72F5EA5648C8D563825E51EB30D5`). P4: 6/6, 28 aserciones. P5: 7/7, 79 aserciones. `AppLayout.test.tsx`: 10/10. No se repitieron suites completas.

| Amenaza | Resultado Fase D |
|---|---|
| T-01 IDOR entre barberos | **Ejecutado**: P4 rechaza `barber_public_id` de otro barbero del mismo tenant con 403. Sin ruta `me`. |
| T-02 Salto de tenant | **Ejecutado**: P5 deniega 403 el tenant ajeno; P4 rechaza barbero de otro tenant. |
| T-03 Falsificación de shared props | **Ejecutado**: P5 verifica whitelist exacta; `share()` deriva la prop sólo de `TenantContext::ownBarber()`. |
| T-05 Exposición de datos sensibles | **Ejecutado**: P5 confirma ausencia de `user_id`, `tenant_id`, email, teléfono, avatar y colección de barberos; la UI no renderiza `public_id`. |
| T-06 Sesión obsoleta | **Cubierto indirectamente**: recálculo por petición con vínculo/perfil inválido; no se desvinculó identidad persistente. Revocación real sigue pendiente de P-08. |
| T-07 Perfil inactivo | **Ejecutado**: P4/P5 producen `null` con `is_active=false`. |
| T-08 Usuario global inactivo | **Pendiente por limitación del modelo**: no existe `users.is_active`; P-07 abierta. |
| T-13 Manipulación de parámetros | **Ejecutado**: P4 demuestra 403 para identificadores inyectados; no se leen en `share()` ni `ownBarber()`. |
| T-15 Suplantación Super Admin | **Cubierto indirectamente**: plataforma y tenant usan layouts/middleware separados; sin D-13. No se ejecutó prueba HTTP platform. |
| T-16 Caché entre tenants | **Ejecutado**: P5 confirma que el prop sigue el tenant actual; la closure se calcula por request. |
| T-18 Confusión own/administrativo | **Ejecutado en BD y UI**: no existen slugs `barbers.view_own`, `barbers.update_own` ni `*.manage_own`; AppLayout oculta la preparación para owner/admin. |

Conteos y permisos antes/después idénticos: 4 usuarios, 2 tenants, 4 barberos, 34 permisos, 168 relaciones permiso-rol. No se agregaron `users`, vínculos ni capacidades.

## 3. Controles que deben permanecer intactos

- Guard de base de datos en `tests/TestCase.php:22-72`.
- `BelongsToTenant` global scope (`app/Models/Concerns/BelongsToTenant.php:14-63`).
- `ResolveTenant` y `TenantSession` (`ResolveTenant.php:26-80`, `TenantSession.php:9-33`).
- Políticas existentes de barberos, horarios, ausencias y disponibilidad.
- `AuditLogger` + `AuditContextSanitizer`.
- Separación platform/tenant (`bootstrap/app.php:42-68`).

## 4. Riesgos que no se mitigan sólo con código

- Falta de una política de alta de cuentas: quién crea la identidad `User` y cómo se entrega la credencial.
- Falta de decisión sobre desactivación global de usuarios.
- Falta de decisión sobre alcance real de “clientes necesarios” del barbero.
- Falta de decisión sobre edición de datos personales y autogestión de horarios.
- Falta de aceptación formal de 3.2 antes de reutilizar sus contratos para navegación.

## 5. Conclusión

La arquitectura recomendada reduce el riesgo principal —IDOR/salto de tenant— al eliminar identificadores del cliente y derivar la identidad del `TenantContext`. Los riesgos restantes son de producto y autorización, no de esquema: deben resolverse en `identidad-barbero-decisiones-propietario.md` antes de implementar nuevas capacidades.
