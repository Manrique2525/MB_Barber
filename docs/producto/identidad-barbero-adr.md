# ADR — Identidad `User` ↔ `Barber` y self-service del barbero

- Estado: arquitectura final recomendada con Fases A y B implementadas; pendiente de las decisiones de producto listadas en `identidad-barbero-decisiones-propietario.md`.
- Fecha: 2026-11-26.
- Alcance: diseño, preparación técnica, Fase A backend y Fase B de shared props. No se crearon cuentas, no se vincularon identidades, no se crearon ni asignaron permisos, no se modificó el esquema, no se agregaron rutas ni se cambió la navegación.

## 1. Contexto

El proyecto ya usa el principio **identidad global, autorización local** (`docs/fase-0.6/04-identidad-roles-y-permisos.md:1-23`). La cuenta (`users`) es global; el acceso operativo se resuelve mediante `tenant_memberships`, roles y permisos por tenant.

El perfil operativo de barbero ya existe:

- `barbers.user_id` nullable y FK a `users` (`database/migrations/2026_11_20_000002_create_barbers_table.php:15`).
- `unique(tenant_id, user_id)` (`:24`).
- FK compuesta `(tenant_id, user_id)` → `tenant_memberships(tenant_id, user_id)` con `onDelete('restrict')` (`:28-32`).
- Relaciones `User::barbers()` (`app/Models/User.php:53-56`) y `Barber::user()` (`app/Models/Barber.php:40-43`).
- `public_id` ULID del barbero (`app/Models/Concerns/HasPublicId.php:10-22`).
- Validación de vinculación en `BarberRequest.php:38-51`: el usuario debe existir en `users` y tener membresía activa en el tenant actual; el `user_id` es único por tenant.

La decisión aprobada D-AR-06 define acceso individual del barbero a su agenda, reservaciones, clientes necesarios y horarios, sin privilegios administrativos automáticos (`docs/etapa-3/agenda-reservaciones/10-registro-decisiones-aprobadas.md:22`).

El backend ya implementa parte del alcance propio:

- `TenantContext::ownBarber()` resuelve el perfil propio sólo con sesión autenticada, usuario del contexto igual al autenticado, membresía activa del mismo tenant, vínculo `user_id` del mismo tenant y `barbers.is_active = true`.
- `mustLimitToOwnBarber()` conserva su comportamiento: usa `appointments.view_own` sin `appointments.view`/`appointments.view_all_barbers`.
- `ChecksTenantPermissions::canViewOwnBarberResource()` compara el barbero solicitado con el propio y valida tenant (`app/Policies/Concerns/ChecksTenantPermissions.php:29-39`).
- Disponibilidad, horarios y ausencias ya rechazan barbero ajeno o desvinculado (`app/Http/Controllers/App/AvailabilityController.php:58-100`, `BarberScheduleController.php:66-84`, `BarberTimeOffController.php:70-88`).
- La evidencia transaccional de Fase A vive en `tests/Feature/Integration/P4OwnBarberIdentityIntegrationTest.php`.
- `HandleInertiaRequests::share()` expone `own_barber` únicamente desde `TenantContext::ownBarber()` (`app/Http/Middleware/HandleInertiaRequests.php:21-80`); la prop es null o `{ available, public_id?, display_name }`.

La brecha restante es de navegación: `AppLayout` no muestra espacio self-service (`resources/js/layouts/AppLayout.tsx:161-257`) y no existen rutas `me`.

## 2. Decisión recomendada

**Mantener `barbers.user_id` como vínculo opcional, único por tenant y gobernado por `TenantContext`.** No crear tabla pivote global, no agregar `users.barber_id`, no crear guard `barber` y no aceptar `barber_id` del navegador como prueba de identidad.

La relación es:

- **Uno a uno por tenant**, no uno a uno global.
- Un mismo `User` puede estar vinculado como barbero en varios tenants si tiene membresía activa en cada uno; nunca dos perfiles de barbero para el mismo `User` dentro de un mismo tenant.
- La unicidad ya está garantizada por `unique(tenant_id, user_id)` y por la FK compuesta a `tenant_memberships`.
- La resolución en runtime debe hacerse con tres condiciones obligatorias: sesión autenticada válida, membresía activa en el tenant actual y perfil `barbers.is_active = true` con `user_id` igual al usuario autenticado.

`TenantContext::ownBarber()` ya filtra `is_active` y valida la membresía activa del contexto sin ampliar su visibilidad. La FK compuesta garantiza existencia de membresía, pero no su estado `is_active`; `ResolveTenant` (`app/Http/Middleware/ResolveTenant.php:53-63`) también lo valida en solicitudes HTTP.

### Justificación para el SaaS actual

Esta arquitectura ya cubre el producto vigente: una cuenta global por persona, pertenencia local por barbería, roles/permisos por tenant y perfiles operativos separados por barbería. No requiere esquema nuevo, no debilita `TenantContext` y es compatible con la evidencia de aislamiento de Etapa 2 y 3.2.

### Limitación para barbero multi-barbería

Un mismo `User` puede trabajar en varias barberías porque la unicidad es `(tenant_id, user_id)`. La limitación es operativa, no de esquema: cada tenant mantiene su propio perfil, horarios, servicios y permisos; no existe una vista global del barbero. Si el producto requiere una identidad profesional unificada con datos compartidos entre barberías, se necesitaría una decisión nueva y probablemente cambio de esquema. La recomendación actual es mantener la separación por tenant.

## 3. Alternativas evaluadas

| Alternativa | Resultado | Razón |
|---|---|---|
| `users.barber_id` global | Descartada | Rompe aislamiento: un mismo usuario sólo podría ser barbero en un tenant y crearía una relation global saltando `TenantContext`. |
| Tabla `barber_user_links` global | Descartada | Duplica `barbers.user_id`, añade otra fuente de verdad y necesita migración sin beneficio. |
| Guard/provider `barber` | Descartada | Duplicaría autenticación; el proyecto ya usa un único modelo `User` con guards `web`, `customer` y `platform` (`config/auth.php:41-52`). |
| Permiso `tenant.update` para self-service | Descartada | `tenant.update` es configuración del espacio y owner-only en la práctica; concedería capacidades administrativas indiscriminadas. |
| Enviar `barber_id` desde el cliente | Descartada | IDOR: el navegador no puede probar identidad. Debe derivarse del usuario autenticado y del tenant actual. |
| Ocultar menú como única defensa | Descartada | La UI debe reflejar autorización, pero toda ruta debe revalidar en backend con policies/contexto. |

## 4. Reglas de vinculación

1. Sólo un actor con `barbers.create`/`barbers.update` dentro del tenant actual puede crear o cambiar el vínculo. Hoy owner y admin poseen esos permisos (`app/Support/PermissionCatalog.php:49-61`); el rol barbero no.
2. El usuario candidato debe tener `tenant_memberships.is_active = true` en el mismo tenant (`BarberRequest.php:42-44`).
3. Un barbero nunca puede vincularse a sí mismo ni a otro barbero: el rol barbero no tiene `barbers.update`.
4. La desvinculación es `barbers.user_id = null`; no elimina la cuenta global ni la membresía.
5. No existe `users.is_active` ni `deleted_at` en `User`/`Barber`; “cuenta desactivada” hoy significa membresía inactiva, perfil inactivo o sesión inválida, no un flag global de usuario.
6. Super Admin de plataforma no participa: no tiene contexto tenant y no hay `Gate::before`/bypass global (`app/Providers/AppServiceProvider.php:18,29-47`). La suplantación D-13 sigue pendiente.

## 5. Estados y sesiones

| Estado | Se resuelve recalculando `own_barber` por petición | Requiere invalidación real de sesión/token |
|---|---|---|
| Barbero vinculado, activo y membresía activa | Sí: prop derivada y acceso permitido | No |
| Barbero sin cuenta (`user_id = null`) | Sí: prop `null`, menú oculto, backend 403 | No |
| `barbers.is_active = false` | Sí: resolver con `is_active=true` produce `null` y 403 | No, salvo decisión P-08 |
| Membresía `is_active = false` | Sí: `ResolveTenant` aborta 403 y no carga permisos | No, salvo decisión P-08 |
| Identidad desvinculada | Sí: la sesión anterior vuelve a resolverse sin perfil y pierde acceso | No para denegar; sí para limpieza inmediata si se aprueba P-08 |
| Sesión iniciada antes de un cambio de tenant | Sí: el tenant se resuelve por ruta y el binding de `TenantSession` debe coincidir | No si el cambio es controlado; sí si se detecta binding obsoleto |
| Usuario global desactivado | No: no existe `users.is_active` ni estado equivalente | No representable; requiere P-07 y esquema/tokens |

La revocación real —cerrar sesiones, borrar `TenantSession`, invalidar tokens o recordings— no existe hoy como mecanismo de self-service. `ResolveTenant` recarga membresía/permisos por request (`ResolveTenant.php:53-80`) y `TenantSession` guarda `tenant_id`/`membership_id` (`TenantSession.php:9-33`), pero no invalida sesiones por cambio de perfil. Cualquier invalidación debe decidirse en P-08 antes de diseñarse; no se implementa ni se inventa en este bloque.

## 6. Auditoría

Usar el mecanismo existente `AuditLogger::log()` (`app\Support\AuditLogger.php:15-43`), con `tenant_id`, actor `user_id`, `module='barbers'` y `auditable` = `Barber`. Proponer acciones nuevas —no implementadas—:

- `barber.identity.linked`
- `barber.identity.unlinked`
- `barber.identity.changed`

Contexto permitido: `public_id` del barbero, identificador interno del usuario actor, `result`, motivo/actor solicitante y marcadores de cambio (`from_bound`/`to_bound`), sin correos, teléfonos ni tokens. La auditoría actual de `barber.updated` no registra cambios de `user_id` (`BarberController.php:170-173`), por lo que debe complementarse al implementar.

## 7. Consecuencias

Positivas:

- Aprovecha esquema y validaciones ya aprobadas; no requiere migración.
- Aislamiento local reforzado por FK compuesta, global scope `BelongsToTenant` y `TenantContext`.
- Compatible con D-AR-06 y con la evidencia de 3.2.
- `own_barber` puede derivarse sin exponer `user_id`, `tenant_id`, email ni permisos nuevos.

Riesgos/Deuda:

- `ownBarber()` depende de que el contexto sea poblado por `ResolveTenant`; el middleware no se modificó.
- No existe flag global de usuario desactivado.
- No existen `barbers.view_own`/`barbers.update_own` ni `*.manage_own`; las capacidades personales de lectura/edición requieren decisión y no se registran aquí.
- `customers.view` en rol barbero es amplio dentro del tenant; D-AR-06 exige “clientes necesarios”, no todo el directorio.
- La navegación actual no distingue own-scope de administración.

## 8. Cumplimiento de las preguntas de diseño

1. Relación: perfil `Barber` pertenece opcionalmente a un `User`, por tenant.
2. Unicidad: uno a uno por tenant vía `unique(tenant_id,user_id)`; no global.
3. Otro tenant: imposible por validación de membresía activa, global scope y FK compuesta.
4. Sin cuenta / desactivado / desvinculado: sin self-service; denegación backend; sesión no confiable como prueba.
5. Quién vincula: owner/admin con `barbers.create`/`barbers.update`; nunca el barbero ni Super Admin sin decisión D-13.
6. Perfiles ajenos: resolución desde `TenantContext` + policies; ningún parámetro del navegador define identidad.
7. Auditoría: eventos `barber.identity.*` propuestos vía `AuditLogger`.
8. Sesiones: revalidación obligatoria; invalidación opcional pendiente de aprobación.

## 9. Documentación relacionada

Este ADR no reemplaza:
- `docs/etapa-2/arquitectura/04-barberos.md`
- `docs/etapa-2/seguridad/02-seguridad-multi-tenant.md`
- `docs/etapa-3/agenda-reservaciones/07-seguridad-y-permisos.md`
- `docs/etapa-3/agenda-reservaciones/18-remediacion-bloque-a-seguridad-rbac.md`
- `docs/producto/auditoria-flujos-operativos-mvp.md`

Los documentos `identidad-barbero-*.md` de este directorio desarrollan las áreas que aún no tenían una especificación dedicada.

## 10. Plan de implementación secuencial (Fases A-B ejecutadas; C-E no ejecutadas)

| Fase | Alcance | Archivos probables | Pruebas | Dependencias |
|---|---|---|---|---|
| A — Identidad y autorización backend | Resolver `own_barber` con tenant+usuario+perfil activo; separar abilities propias de administración; reforzar policies existentes | `app/Support/TenantContext.php`, `app/Policies/Concerns/ChecksTenantPermissions.php`, `app/Policies/BarberPolicy.php`, `app/Policies/BarberSchedulePolicy.php`, `app/Policies/BarberTimeOffPolicy.php`; si se decide, un resolver nuevo claramente marcado como nuevo | U-01..U-07, A-01..A-05, A-09, A-10; `DatabaseTransactions` | P-12, P-02; P-10 para Fase C |
| B — Shared props seguras | Echar `own_barber` con whitelist mínima desde backend; tipar prop; recalcular por request | `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/types/index.ts`; nuevo test de props propuesto | A-02, A-11, A-23, U-04, U-05 | Fase A |
| C — Navegación self-service | Grupo “Mi espacio” sólo para modo propio; no alterar owner/admin/Super Admin; crear sólo las rutas `me` ya propuestas en el documento de navegación si se aprueban | `resources/js/layouts/AppLayout.tsx`, `resources/js/tests/AppLayout.test.tsx`, `routes/web.php` y controladores existentes de disponibilidad/horarios/ausencias | A-12..A-14, A-20, A-26, A-27 | Fases A-B; P-10; P-12 |
| D — Pruebas de aislamiento y autorización | Completar matriz A/U con fixtures transaccionales; sin duplicar evidencia de 3.2 | Nuevo archivo propuesto en `tests/Feature/Integration/`; tests Vitest existentes/nuevos | A-01..A-28 y U-01..U-07, según aplique; guard de `tests/TestCase.php` | Fases A-C; ninguna migración |
| E — Alta y vinculación segura | Sólo tras aprobación: invitación/creación de cuenta, vinculación administrativa, auditoría `barber.identity.*` y política de revocación P-08 | `app/Http/Requests/App/BarberRequest.php`, `app/Http/Controllers/App/BarberController.php`, `app/Support/AuditLogger.php`, `resources/js/pages/App/Barbers/Create.tsx`, `Edit.tsx`, `resources/js/components/forms/BarberForm.tsx` | A-15..A-19, A-24, A-25 | P-06 y P-08; sin Fase E sin esas decisiones |

Ejecución real de Fases A-B: se endureció `TenantContext::ownBarber()`, se agregó la prop `own_barber` con whitelist mínima en `share()` y se tipó en `SharedProps`; la evidencia usa `DatabaseTransactions` puro. `branch_name` no se expone porque `Barber` no tiene relación directa con sucursal y derivarla exigiría consultas adicionales. No se separaron abilities propias/administrativas, no se crearon rutas `me` y no se tocó la navegación; esas acciones siguen sujetas a P-02 y P-12.

La implementación futura debe aprovechar RBAC propio, `TenantContext`, policies y componentes actuales; evitar cambio de esquema salvo P-07; no iniciar 3.3, QR, tokens, puntos, promociones, pagos ni comisiones.
