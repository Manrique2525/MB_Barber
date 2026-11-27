# Fase 0.6 — Identidad, roles y permisos

## 1. Principios

- Identidad global, autorización local.
- Mínimo privilegio.
- Separación total entre plataforma y tenant.
- Roles configurables con límites.
- Alcance por sucursal cuando el rol lo requiera.
- Validación en backend; la UI solo mejora la experiencia.
- Cambios de acceso auditados.

## 2. Actores

| Actor | Identidad | Contexto | No es |
|---|---|---|---|
| Super Admin | `users` + `platform_admins` | Plataforma | Rol de tenant |
| Propietario | `users` + `tenant_memberships` + rol owner | Tenant | Super Admin |
| Administrador | Membership + rol admin | Tenant | Propietario automático |
| Recepcionista | Membership + rol receptionist | Tenant/sucursal | Administrador |
| Barbero | Membership + rol barber + `barbers` | Tenant/sucursal | Usuario financiero |
| Cliente | `users` + `customers` | Portal del cliente | Rol interno |
| Invitado | `customers` sin `user_id` | Reservación pública | Usuario autenticado |

## 3. Modelo de identidad

### `users`

Identidad global para personal, clientes y Super Admin. Campos principales:

- `id`, `public_id`;
- `name`, `email_normalized` único;
- `password_hash`;
- `phone_e164` opcional;
- `locale`, `timezone`;
- `status` (`active`, `suspended`, `pending`);
- `email_verified_at`, `last_login_at`;
- timestamps.

Un usuario puede tener varias memberships y varios perfiles de cliente en distintos tenants. No se comparte automáticamente información entre esos perfiles.

### `tenant_memberships`

Relación laboral/operativa entre usuario y barbería:

- `tenant_id`, `user_id`;
- `status` (`invited`, `active`, `suspended`, `ended`);
- `default_branch_id` nullable;
- `job_title` opcional;
- `invited_by_user_id`, `joined_at`, `ended_at`;
- único `(tenant_id, user_id)`.

Una membership no concede permisos por sí sola. Los permisos provienen de sus asignaciones de rol.

### `customers`

Perfil del cliente dentro del tenant. Contiene `user_id` nullable. La cuenta es obligatoria para lealtad, pero no para reservar como invitado. El detalle está en el modelo de dominio.

### `platform_admins`

Plano separado para el Super Admin:

- `user_id` único;
- `role` (`super_admin`, `support`, `billing`);
- `status`;
- `mfa_required`;
- `granted_by_user_id`, `granted_at`, `revoked_at`.

No existe una tabla de roles de tenant que pueda crear un `platform_admin`. La asignación se realiza únicamente desde el panel de plataforma o por un proceso operativo autorizado.

## 4. Roles

### Roles del sistema por tenant

Se crean al provisionar el tenant:

| Rol | Propósito | Alcance sugerido |
|---|---|---|
| `owner` | Control total de la barbería | Todas las sucursales |
| `admin` | Operación y administración delegada | Todas o sucursales asignadas |
| `receptionist` | Agenda, clientes y cobros | Sucursal asignada |
| `barber` | Su agenda y sus comisiones | Sucursal asignada |

Los roles del sistema son editables solo en permisos permitidos y no pueden eliminar el rol `owner`. El tenant puede crear roles personalizados si tiene `tenant.roles.manage`.

### Tabla `roles`

- `tenant_id`;
- `key` estable;
- `name`;
- `is_system`;
- `status`;
- `created_by_user_id`.

Único `(tenant_id, key)`. Los roles del sistema se identifican por `key`, no por nombre visible.

### Tabla `permissions`

Catálogo global, no tenant-owned:

- `key` único (`tenant.appointments.create`);
- `module`;
- `action`;
- `description`;
- `risk_level`.

No se crean permisos arbitrarios desde la UI. Un permiso nuevo requiere despliegue y revisión.

### Tabla `role_permissions`

- `tenant_id`, `role_id`, `permission_id`;
- único `(tenant_id, role_id, permission_id)`;
- FK compuesta al rol del tenant.

### Tabla `role_assignments`

- `tenant_id`, `tenant_membership_id`, `role_id`;
- `branch_id` nullable: nulo significa todas las sucursales;
- `assigned_by_user_id`, `assigned_at`;
- único lógico por membership/rol/sucursal.

Para evitar el problema de `NULL` en unicidad, se usa una columna generada `branch_scope_key = COALESCE(branch_id, 0)` y un índice único sobre `(tenant_id, tenant_membership_id, role_id, branch_scope_key)`.

## 5. Permisos propuestos

| Módulo | Permisos |
|---|---|
| Sucursales | `tenant.branches.view`, `tenant.branches.manage` |
| Usuarios | `tenant.users.view`, `tenant.users.manage`, `tenant.roles.manage` |
| Clientes | `tenant.customers.view`, `tenant.customers.manage`, `tenant.customers.export` |
| Catálogo | `tenant.services.view`, `tenant.services.manage` |
| Barberos | `tenant.barbers.view`, `tenant.barbers.manage` |
| Agenda | `tenant.appointments.view`, `.create`, `.update`, `.cancel`, `.manage_all`, `.walk_in` |
| Ventas | `tenant.sales.view`, `.create`, `.discount`, `.void` |
| Pagos | `tenant.payments.view`, `.create`, `.refund` |
| Comisiones | `tenant.commissions.view`, `.view_all`, `.manage`, `.settle` |
| Lealtad | `tenant.loyalty.view`, `.manage`, `.redeem` |
| Promociones | `tenant.promotions.view`, `.manage` |
| Reportes | `tenant.reports.view`, `.export` |
| Configuración | `tenant.settings.manage` |
| Plataforma | `platform.tenants.manage`, `platform.plans.manage`, `platform.subscriptions.manage`, `platform.audit.view`, `platform.support.access` |

Los permisos `platform.*` no son asignables a roles de tenant. El catálogo puede separarse en dos tablas o en un campo `plane`; se recomienda un campo `plane` (`tenant`/`platform`) con validación.

## 6. Matriz de roles

| Capacidad | Owner | Admin | Recepcionista | Barbero | Cliente |
|---|---:|---:|---:|---:|---:|
| Ver agenda global | Sí | Sí | Sucursal | No | No |
| Ver su propia agenda | Sí | Sí | Sí | Sí | No |
| Crear cita | Sí | Sí | Sí | No | Sí, según política |
| Cancelar cita ajena | Sí | Sí | Sucursal | No | No |
| Cancelar su cita | Sí | Sí | Sí | No | Sí, según política |
| Walk-in | Sí | Sí | Sí | No | No |
| Ver ventas | Sí | Sí | Sucursal | No | No |
| Cobrar | Sí | Sí | Sucursal | No | No |
| Devolver | Sí | Configurable | No | No | No |
| Ver comisiones propias | Sí | Sí | No | Sí | No |
| Ver comisiones de todos | Sí | Configurable | No | No | No |
| Liquidar comisiones | Sí | Configurable | No | No | No |
| Administrar usuarios | Sí | Configurable | No | No | No |
| Administrar roles | Sí | No por defecto | No | No | No |
| Administrar lealtad | Sí | Configurable | No | No | No |
| Canjear lealtad | Sí | Sí | Sí | Configurable | No |
| Administrar promociones | Sí | Configurable | No | No | No |
| Ver reportes | Sí | Sí | Sucursal | No | No |
| Exportar clientes | Sí | Configurable | No | No | No |
| Ver suscripción | Sí | No | No | No | No |

La matriz es una recomendación inicial, no una política comercial aprobada. Los permisos exactos requieren validación del propietario.

## 7. Alcance por sucursal

La autorización efectiva combina:

```text
permiso del rol
  + membership activa
  + tenant del contexto
  + branch_id dentro del alcance
  + estado del recurso
```

Reglas:

- `branch_id = null` en asignación significa todas las sucursales.
- Si el recurso tiene sucursal, el usuario debe tener alcance sobre esa sucursal.
- Si el usuario tiene varias asignaciones, la unión de permisos aplica solo dentro de las sucursales permitidas.
- El propietario no puede quedar limitado por una asignación de sucursal.
- Un usuario con alcance de sucursal no puede consultar reportes globales del tenant.
- El cambio de sucursal activa se valida en cada petición; no se confía en la sesión.

## 8. Prevención de elevación de privilegios

1. El tenant no puede crear roles con permisos `platform.*`.
2. El tenant no puede asignar `platform_admins`.
3. Un usuario no puede editar su propia membership para ampliar alcance.
4. Un administrador no puede quitar el último propietario.
5. Un administrador no puede asignar un rol con permisos que él no posee, salvo que el propietario lo autorice.
6. Los roles del sistema no pueden desactivarse si son necesarios para la operación.
7. La asignación de roles se audita con actor, antes y después.
8. La UI oculta opciones, pero las policies son la frontera real.
9. El Super Admin requiere MFA y sesión separada.
10. Las pruebas negativas incluyen intentos de autoasignación y de acceso cruzado.

## 9. Sesiones y autenticación

- Contraseñas con `password_hash` de Laravel; nunca texto plano ni cifrado reversible.
- Sesiones regeneradas al iniciar sesión.
- Cookies `HttpOnly`, `Secure` en producción, `SameSite=Lax` o más estricto.
- CSRF obligatorio en formularios Inertia.
- Rate limiting en login, reservación pública, canje y recuperación.
- Bloqueo temporal tras intentos fallidos; no bloqueo permanente automático sin política.
- MFA para Super Admin; recomendable para propietarios.
- Registro de eventos de autenticación sin almacenar secretos.
- Logout invalida sesión y, cuando aplique, tokens.
- No se implementará autenticación en esta fase.

## 10. Portal del cliente

- El cliente autenticado solo accede a sus propios `customers` y citas.
- Un usuario con perfiles en varios tenants no ve automáticamente los datos de todos; debe seleccionar contexto y cada perfil se autoriza por separado.
- El cliente no puede consultar comisiones, ventas internas, notas privadas ni datos de otros clientes.
- La cuenta es obligatoria para lealtad, no para reservar como invitado.
- La eliminación de cuenta no debe borrar registros financieros o de auditoría; se anonimiza según la política de retención.

## 11. Auditoría de acceso

Se auditan:

- creación, modificación, suspensión y eliminación de memberships;
- creación y modificación de roles;
- asignación y revocación de roles;
- cambios de alcance de sucursal;
- ascensos y revocaciones de plataforma;
- inicios de sesión fallidos reiterados;
- acceso de soporte a datos de tenant;
- cambios de configuración de seguridad.

La auditoría debe ser append-only y no contener contraseñas, tokens ni PII innecesaria.

## 12. Decisiones pendientes

- Si se permiten roles personalizados en el MVP o solo roles del sistema.
- Si un administrador puede otorgar permisos que no posee.
- Si el propietario puede transferir la propiedad.
- Si el Super Admin puede impersonar tenants.
- Si el cliente puede tener varias cuentas o identidades.
- Si se exige MFA a propietarios.
- Si el login es por email, teléfono o ambos.
- Si se admite SSO empresarial en planes altos.

Las alternativas están en `10-decisiones-pendientes-y-riesgos.md`.
