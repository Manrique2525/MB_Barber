# Matriz de permisos y responsabilidades — identidad y self-service del barbero

Estado: propuesta técnica cerrada para aprobación. Fase C registró sólo preparación visual en `AppLayout`; no se crearon, modificaron ni asignaron permisos. Identificadores existentes: `app/Support/PermissionCatalog.php:11-45` y `app/Support/Platform/PlatformPermissionCatalog.php:7-23`. Identificadores `*_own` son **propuestas de decisión**, no catálogo vigente.

## 1. Leyenda y regla de oro

- **Permitido**: ya existe capacidad con permisos vigentes y control backend suficiente.
- **Denegado**: no existe autorización y no debe otorgarse de forma implícita.
- **Condicionado**: requiere contexto tenant, vínculo propio, permiso específico o alcance ya definido.
- **Pendiente de decisión**: requiere aprobación del propietario antes de crear permiso, ability o ruta.

Regla de oro: **identidad propia** y **administración de otros barberos** son autorizaciones distintas. `barbers.view`/`barbers.update` son permisos administrativos de equipo; nunca se entregan al rol `barber` para resolver self-service.

## 2. Matriz completa de roles

| Capacidad | Owner | Admin | Barber | Super Admin | Base / nota |
|---|---|---|---|---|---|
| Consultar su propio perfil de barbero | Permitido, `barbers.view` | Permitido, `barbers.view` | **Pendiente de decisión**: `barbers.view_own` o ability `viewOwn` | Denegado: sin contexto tenant; D-13 pendiente | `BarberPolicy.php:13-35`; no dar `barbers.view` al barbero |
| Editar su propio perfil (nombre, teléfono, avatar) | Permitido, `barbers.update` | Permitido, `barbers.update` | **Pendiente de decisión**: `barbers.update_own` con whitelist estricta | Denegado | `BarberController.php:151-189`; `barbers.update` también edita ajenos |
| Editar su propio `user_id` o `is_active` | Condicionado, sólo flujo administrativo auditado | Condicionado, sólo flujo administrativo auditado | Denegado siempre | Denegado | Nunca exponer estos campos en self-service |
| Consultar servicios propios asignados | Permitido, `services.view` | Permitido, `services.view` | **Pendiente de decisión**: endpoint propio derivado; no `services.view` global | Denegado | `barber_services` es la fuente; `PermissionCatalog.php:23-26,85-95` |
| Consultar sucursales propias asignadas | Permitido, `branches.view` | Permitido, `branches.view` | **Pendiente de decisión**: mismo criterio que servicios | Denegado | `PermissionCatalog.php:15-18,85-95` |
| Consultar horarios propios | Permitido, `barber_schedules.view` | Permitido, `barber_schedules.view` | Condicionado, `barber_schedules.view` + `own_barber` activo | Denegado | `BarberSchedulePolicy.php:14-35`; `ChecksTenantPermissions.php:29-39` |
| Consultar ausencias propias | Permitido, `barber_time_offs.view` | Permitido, `barber_time_offs.view` | Condicionado, `barber_time_offs.view` + `own_barber` activo | Denegado | `BarberTimeOffPolicy.php:14-35` |
| Modificar horarios propios | Permitido, `barber_schedules.manage` | Permitido, `barber_schedules.manage` | **Pendiente de decisión**: no conceder `barber_schedules.manage`; evaluar `manage_own` o denegar | Denegado | `PermissionCatalog.php:40,85-95` |
| Modificar ausencias propias | Permitido, `barber_time_offs.manage` | Permitido, `barber_time_offs.manage` | **Pendiente de decisión**: no conceder `barber_time_offs.manage`; evaluar `manage_own` o denegar | Denegado | `PermissionCatalog.php:42,85-95` |
| Cambiar estados propios permitidos | Permitido, `appointments.manage_status` | Permitido, `appointments.manage_status` | Condicionado, `appointments.manage_status` sobre recursos propios | Denegado | D-AR-06; `PermissionCatalog.php:37,85-95` |
| Consultar clientes operativos | Permitido, `customers.view` | Permitido, `customers.view` | **Pendiente de decisión**: hoy tiene `customers.view` amplio; D-AR-06 exige “clientes necesarios” | Denegado | `PermissionCatalog.php:19-22,85-95`; requiere definir alcance |
| Consultar otros barberos | Permitido, `barbers.view` | Permitido, `barbers.view` | Denegado | Denegado | No otorgar ability propia que resuelva a otros perfiles |
| Gestionar otros barberos | Permitido, `barbers.create/update/delete` | Permitido, `barbers.create/update/delete` | Denegado | Denegado | `BarberPolicy.php:13-35` |
| Crear/vincular identidad | Condicionado, `barbers.create/update` + membresía activa del tenant | Condicionado, `barbers.create/update` + membresía activa del tenant | Denegado | Denegado sin D-13 | `BarberRequest.php:38-51` |
| Desvincular identidad | Condicionado, `barbers.update` + auditoría | Condicionado, `barbers.update` + auditoría | Denegado | Denegado sin D-13 | Proponer `barber.identity.unlinked` |
| Ver auditoría del espacio | Permitido, `audit.view` | Permitido, `audit.view` | Denegado | Denegado en tenant | `AuditLogPolicy.php:14-28` |
| Navegación administrativa de barberos | Permitido | Permitido | Denegado | Denegado | `AppLayout.tsx:178-183` |
| Navegación funcional “Mi espacio” | Condicionado a decisión P-10; por defecto no alterar | Condicionado a decisión P-10; por defecto no alterar | **Bloqueada** por P-02/P-12; requiere `own_barber` activo + modo propio + permiso aprobado | Denegado | `mustLimitToOwnBarber()` excluye owner/admin/staff con permisos globales |
| Preparación visual deshabilitada | No mostrada | No mostrada | Implementada: `Mi espacio / Próximamente`, sin `Link`, ruta ni capacidad | Denegado | `AppLayout.tsx`: presentación únicamente, no autorización |

## 3. Separación own vs administrativo

| Capa | Acceso propio | Administración de otros |
|---|---|---|
| Permisos | `appointments.view_own`, `appointments.manage_status`, `barber_schedules.view`, `barber_time_offs.view`; propuestos: `barbers.view_own`, `barbers.update_own`, opcional `*.manage_own` | `barbers.view/create/update/delete`, `barber_schedules.manage`, `barber_time_offs.manage`, `customers.view`, `audit.view` |
| Resolución de identidad | `TenantContext` + usuario autenticado + `own_barber` activo | Parámetro `public_id` del recurso, siempre bajo tenant scope y policy |
| Policies propuestas | `BarberPolicy::viewOwn/updateOwn`, `BarberSchedulePolicy::viewOwn`, `BarberTimeOffPolicy::viewOwn`; todas validan usuario, tenant y perfil propio | `BarberPolicy::view/update/delete`, `BarberSchedulePolicy::manage`, etc. |
| Fallo esperado | 403 si no hay vínculo/permiso; 404/403 si el recurso no es propio | 403 si falta permiso administrativo; 404 si el recurso no existe en el tenant |
| Super Admin | Nunca implícito; D-13 pendiente | Nunca implícito; D-13 pendiente |

## 4. Permisos dedicados evaluados

| Candidato | Evaluación | Recomendación |
|---|---|---|
| `barbers.view_own` | Necesario si se quiere página de perfil sin conceder lectura del equipo | Evaluar y decidir (P-02). No registrar ahora. |
| `barbers.update_own` | Necesario si se permite editar datos personales; debe limitar campos y prohibir `user_id`/`is_active` | Evaluar y decidir (P-03). No registrar ahora. |
| `barber_schedules.manage_own` | Evita entregar `barber_schedules.manage`, que administra otros perfiles | Evaluar y decidir (P-04). Si se rechaza, modo self-service queda sólo lectura. |
| `barber_time_offs.manage_own` | Misma lógica que horarios | Evaluar y decidir (P-04). |
| `barbers.identity.link/unlink` | Separaría autoridad de vinculación de edición general | Diferible (P-09): reutilizar `barbers.create/update` con auditoría específica. |
| `users.is_active` | No es permiso, es campo inexistente | Sólo si se aprueba P-07 con migración; no asumir. |

## 5. Reglas de no reutilización

- `tenant.update` permanece reservado a configuración del espacio; nunca habilita capacidades personales.
- `barbers.view`/`barbers.update` no se entregan al rol `barber`; habilitarían lectura/edición de todo el equipo.
- `barber_schedules.manage`/`barber_time_offs.manage` no se entregan al rol `barber`; habilitarían administración ajena.
- `customers.view` no se interpreta como “todos los clientes del tenant” para barbero hasta resolver P-05.
- Platform nunca hereda permisos tenant; tenant nunca hereda `platform.*`; no hay bypass global.
- El rol es contexto, no prueba: las decisiones dependen de permisos del `TenantContext`, tenant actual, identidad autenticada y vínculo activo.

## 6. Matriz mínima para primer lanzamiento

Si el propietario elige las opciones por defecto (`P-02 = APROBADO` como ability `viewOwn`, `P-03/P-04 = DIFERIDO`, `P-05 = DIFERIDO`, `P-10 = RECHAZADO`), el primer lanzamiento es:

- `own_barber` seguro en Inertia.
- Navegación “Mi espacio” sólo para barbero con vínculo activo.
- Consulta de perfil propio, horarios, ausencias y disponibilidad.
- Sin edición de perfil, sin gestión de horarios/ausencias y sin directorio ampliado de clientes.
- Owner, Admin y Super Admin conservan su navegación actual.

Cualquier extensión debe resolverse primero en `identidad-barbero-decisiones-propietario.md`.

## 7. Estado real tras Fase C

- La matriz mínima de §6 permanece como escenario hipotético: P-02 y P-12 siguen abiertas, por lo que no se declara primer lanzamiento self-service.
- No se registró `barbers.view_own`, `barbers.update_own`, `*.manage_own` ni ability `viewOwn`.
- No se asignaron permisos al rol `barber`; sigue vigente `appointments.view_own`, `barber_schedules.view` y `barber_time_offs.view` (`PermissionCatalog.php:85-95`).
- No se crearon rutas `me`, controladores own ni policies nuevas.
- `AppLayout` sólo muestra una preparación deshabilitada en modo propio aparente; esa comprobación no habilita capacidades y no sustituye la autorización backend.
