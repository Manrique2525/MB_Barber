# Especificación de navegación self-service del barbero

Estado: Fase B de shared props implementada; Fase C ejecutó sólo preparación visual y tipada en `AppLayout`; Fase D validó el conjunto el 26/11/2026 sin habilitar accesos. Navegación funcional, rutas y policies permanecen bloqueadas por P-02/P-12.

## 1. Contrato de shared props

`HandleInertiaRequests::share()` entrega `auth`, `customerAuth`, `tenant`, `role`, `permissions`, `canViewSystemStatus` y `flash` (`app/Http/Middleware/HandleInertiaRequests.php:21-80`). También entrega `own_barber`, calculado exclusivamente desde `TenantContext::ownBarber()`.

Contrato implementado:

```ts
own_barber: null | {
  available: boolean;
  public_id?: string;
  display_name: string;
}
```

`branch_name` se omite: `Barber` no tiene `branch_id` ni relación directa con sucursal; derivarlo desde horarios, ausencias o citas exigiría consultas adicionales y expondría información operativa innecesaria.

Reglas vigentes:

- Se calcula en backend desde `TenantContext::ownBarber()`, que ya valida autenticación, usuario del contexto, tenant, membresía activa, vínculo y `barbers.is_active = true`.
- Nunca se lee de query string, body, headers, sesión escrita por el navegador ni parámetro de ruta.
- Si falta tenant, usuario, membresía activa o perfil activo: `null`.
- No incluye `user_id`, `tenant_id`, email, teléfono, avatar path, roles, permisos ni flags internos.
- `permissions` continúa siendo la fuente de capacidades; `own_barber` sólo responde “quién soy dentro de este tenant” y no autoriza rutas.

Si se desea exponer el modo de alcance, debe derivarse servidor-side con `TenantContext::mustLimitToOwnBarber()` (`app/Support/TenantContext.php:131-136`), no calcularse en el cliente.

## 2. Resolución backend implementada

1. `ResolveTenant` garantiza tenant activo, usuario autenticado, membresía activa y permisos del rol (`app/Http/Middleware/ResolveTenant.php:26-80`).
2. `TenantContext::ownBarber()` consulta `Barber` con `tenant_id = TenantContext::tenantId()`, `user_id = TenantContext::user()->id` e `is_active = true` (`app/Support/TenantContext.php:105-129`).
3. El esquema impide duplicados por tenant mediante `unique(tenant_id,user_id)`; no se creó un resolver adicional.
4. No se modificó `TenantContext` en Fase B; la prop reutiliza el resolver endurecido en Fase A.

## 3. Navegación en `AppLayout`

`AppLayout` filtra items por `permissions`/`anyPermissions` (`resources/js/layouts/AppLayout.tsx:277-290`). La navegación funcional no contempla `own_barber`.

### 3.1. Preparación visual implementada en Fase C

`resources/js/layouts/AppLayout.tsx` incorpora `resolveOwnSpacePreparation(page.props)`, una comprobación **sólo de presentación**. Muestra el rótulo `Mi espacio` con el estado deshabilitado `Próximamente` cuando concurren:

- `auth !== null` y `tenant !== null`.
- `own_barber?.available === true`, calculado en backend por `TenantContext::ownBarber()`.
- `permissions` incluye `appointments.view_own`.
- `role.slug` no es `owner` ni `admin`.
- No existen `appointments.view`, `appointments.view_all_barbers` ni `barbers.view`.

La preparación se oculta con `own_barber: null`, perfil inactivo, invitado, owner/admin, permisos globales o cambio a otro tenant. Se renderiza en sidebar y drawer móvil mediante el mismo `renderSidebar()`, sin duplicar lógica.

No crea `Link`, `href`, ruta, permiso, ability ni capacidad. No usa `aria-current` porque no es navegación. No altera el menú de owner/admin ni el de Super Admin. La comprobación de permisos del cliente es orientativa: la autoridad sigue siendo el backend y `own_barber` nunca se usa como autorización.

Verificación Fase D: `AppLayout.test.tsx` quedó en 10/10. Confirma que `own_barber: null` y `available: false` ocultan la preparación; que owner y admin con perfil vinculado y permisos globales no la ven; que un invitado no la ve; que el drawer móvil usa la misma regla; y que `Próximamente` no es `link` ni `button` (`queryByRole` negativo para ambos). La interfaz no muestra `public_id`, `user_id`, correo, teléfono ni identificadores internos.

El modo propio real debe derivarse servidor-side con `TenantContext::mustLimitToOwnBarber()`; la implementación actual no expone todavía ese flag al cliente.

Propuesta pendiente de aprobación:

| Grupo | Item | Condición de visibilidad |
|---|---|---|
| Mi espacio | Mi perfil | `own_barber !== null` y `mustLimitToOwnBarber() === true` y exista la capacidad aprobada para ver perfil propio. |
| Mi espacio | Mi disponibilidad | Misma condición + `appointments.view_own`. |
| Mi espacio | Mis horarios | Misma condición + `barber_schedules.view`. |
| Mi espacio | Mis ausencias | Misma condición + `barber_time_offs.view`. |

`mustLimitToOwnBarber()` evita alterar la navegación de owner/admin: ellos poseen `appointments.view` y/o `appointments.view_all_barbers` (`PermissionCatalog.php:49-61`), por lo que no entran en modo propio.

Super Admin **no recibe privilegios implícitos**: no tiene `tenant` ni `permissions` de tenant, no entra en modo propio y no ve esta navegación. La suplantación D-13 sigue pendiente y no debe usar `own_barber` como atajo.

Si el propietario decide que un owner o admin vinculado también debe tener acceso self-service, se requiere la decisión P-10; la propuesta por defecto lo mantiene fuera para no alterar su menú.

## 4. Rutas propuestas

Las rutas existentes se mantienen para administración:

- `app.barbers.*` (`routes/web.php:126-129`)
- `app.barbers.services.*` (`:142-145`)
- `app.barbers.schedules.*` (`:151-154`)
- `app.barbers.time-offs.*` (`:156-159`)
- `app.availability.*` (`:161-162`)

Rutas self-service propuestas, sin parámetro de identidad:

| Verbo | Ruta | Nombre | Propósito |
|---|---|---|---|
| GET | `/app/{tenantSlug}/mi-barbero` | `app.me.barber.show` | Perfil propio derivado. |
| GET | `/app/{tenantSlug}/mi-disponibilidad` | `app.me.availability.index` | Disponibilidad propia. |
| GET | `/app/{tenantSlug}/mi-horario` | `app.me.schedules.index` | Horarios propios. |
| GET | `/app/{tenantSlug}/mi-ausencia` | `app.me.time-offs.index` | Ausencias propias. |

Si se reutilizan los controladores de horarios/disponibilidad, deben ofrecer una acción “own” que ignore cualquier parámetro `barber` del cliente y resuelva el perfil desde el contexto. No debe agregarse una ruta con `{barber}` para self-service.

## 5. Autorización en backend

- Grupo `tenant` + `auth` ya existente (`routes/web.php:87-90`).
- Cada acción self-service debe revalidar:
  1. usuario autenticado;
  2. `TenantContext` con mismo usuario;
  3. membresía activa;
  4. permiso correspondiente;
  5. `own_barber` activo y perteneciente al tenant;
  6. coincidencia entre perfil resuelto y cualquier recurso consultado.
- La respuesta debe ser 403 para falta de autorización y 404/403 para recursos ajenos, coherente con el comportamiento actual de horarios y disponibilidad.
- Ocultar el menú no sustituye esta comprobación.

Se propone un mecanismo de autorización propio (`BarberPolicy::viewOwn` o middleware `EnsureOwnBarber`) **sólo como diseño**. No se crea ni modifica ninguno en este bloque. Debe apoyarse en `ChecksTenantPermissions` (`app/Policies/Concerns/ChecksTenantPermissions.php:12-47`), no en una comparación ad-hoc de strings de rol.

## 6. Seguridad de props

- `tests/Feature/Integration/P5OwnBarberSharedPropIntegrationTest.php` comprueba la whitelist exacta y la ausencia de `user_id`, `tenant_id`, correo, teléfono, avatar, permisos y colección de barberos.
- Un usuario sin perfil, con perfil inactivo o con membresía inactiva recibe `own_barber: null`.
- El cambio de tenant resuelve únicamente el perfil del tenant actual; otro tenant con perfil ajeno deniega la página.
- La prop se calcula en una closure por request; el cliente no la cachea ni la usa como autorización.

## 7. Accesibilidad y responsive

- Reutilizar `NavItem`/`NavGroup` existentes, con `aria-current`, drawer móvil y foco ya implementados (`AppLayout.tsx:39-67`, `:126-159`, `:265-477`).
- No duplicar lógica de menú en móvil y escritorio.
- Las etiquetas deben ser “Mi …” para evitar confusión con la administración global.

## 8. Fuera de alcance

Fase C no creó rutas `me`, abilities `viewOwn`, permisos `*_own`, controladores ni policies nuevas; sólo agregó la preparación deshabilitada descrita en §3.1.

- Modificar el menú de owner/admin o Super Admin.
- Implementar edición de perfil propio, horarios propios o citas 3.3.
- Añadir permisos, roles o rutas reales en este bloque.
- Modificar middleware distinto de `HandleInertiaRequests::share()`; no se tocó `ResolveTenant`.

## 9. Validación integral Fase D (26/11/2026)

- P4 y P5 se reejecutaron contra la base autorizada con `DatabaseTransactions` puro: 6/6 y 7/7 respectivamente; conteos y permisos sin cambios.
- No se agregaron rutas `me`, abilities `viewOwn`, permisos `*_own`, controladores ni policies. Inspección de `routes/web.php` y `routes/platform.php`: sin rutas self-service.
- `own_barber.available = true` no habilita navegación: el único elemento «Mi espacio» es un `<div aria-disabled="true">` con texto `Próximamente`, sin `href`, `Link`, `button` ni `aria-current`.
- Owner/admin conservan su menú; Super Admin usa `PlatformLayout` y `PlatformSharedProps`, sin esta prop ni suplantación (D-13 sigue bloqueada).
- P-02 y P-12 permanecen abiertas: no se declara aceptación formal de 3.2 ni self-service funcional.
