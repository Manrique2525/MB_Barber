# Matriz de permisos y responsabilidades — tarjeta virtual

Estado: matriz documental basada en permisos vigentes. No se crearon, asignaron ni modificaron permisos.

## 1. Permisos vigentes relacionados

| Permiso | Fuente | Uso real |
|---|---|---|
| `customers.view` | `PermissionCatalog.php:19`, `CustomerPolicy.php:18-21` | Consultar ficha y tarjeta de un cliente del tenant. |
| `customers.update` | `PermissionCatalog.php:21`, `CustomerPolicy.php:28-31` | Emitir y rotar tarjeta. |
| `tenant.update` | `PermissionCatalog.php:12`, `LoyaltyProgramPolicy.php:13-41` | Administrar catálogo de programas de lealtad. |
| `audit.view` | `PermissionCatalog.php:14` | Consultar auditoría del espacio; no autoriza tarjeta. |

No existe ningún permiso `loyalty_cards.*`, `loyalty.validate`, `loyalty.redeem`, `loyalty.points.*` ni ability propia para tarjeta. La BD autorizada devolvió únicamente `audit.view`, `customers.create`, `customers.delete`, `customers.update`, `customers.view` y `tenant.update` entre los slugs consultados.

Roles tenant reales: `owner`, `admin`, `staff` y `barber` (`PermissionCatalog.php:49-95`, `TenantProvisioner.php:188-207`). `super_admin` pertenece al carril `platform`, no al tenant. El cliente del portal no es un rol tenant. `customers.update` está incluido en owner, admin y staff; barbero posee `customers.view` pero no `customers.update`.

## 2. Matriz por rol

Leyenda: **Sí** = capacidad implementada con permiso vigente; **No** = denegada; **Pendiente** = requiere decisión; **Bloqueada** = depende de D-08/D-09/D-15/D-20.

| Capacidad | Owner | Admin | Staff | Barber | Cliente portal | Super Admin |
|---|---|---|---|---|---|---|
| Ver tarjeta administrativa | Sí, `customers.view` | Sí | Sí | Sí, `customers.view` amplio | No | No, sin contexto tenant |
| Emitir tarjeta | Sí, `customers.update` | Sí | Sí, `customers.update` | No | No | No |
| Rotar tarjeta | Sí, `customers.update` | Sí | Sí, `customers.update` | No | No | No |
| Ver `token_hint` en portal | No aplica | No aplica | No aplica | No aplica | Sí, perfil propio del tenant | No |
| Ver token/QR guardado | No: no se guarda | No | No | No | No | No |
| Validar QR en mostrador | Pendiente de permiso dedicado | Pendiente | Pendiente | Pendiente | No | No |
| Administrar programas | Sí, `tenant.update` | No | No | No | No | No |
| Ver auditoría de tarjeta | Sí, `audit.view` | Sí | No | No | No | No, carril platform separado |
| Canjear puntos o aplicar beneficio | Bloqueada, D-08/D-09 | Bloqueada | Bloqueada | Bloqueada | Bloqueada | Bloqueada |
| Recuperar token perdido | No existe | No existe | No existe | No existe | No existe | No existe |
| Autogestionar emisión/rotación | No | No | No | No | No | No |

## 3. Resolución por capa

| Capa | Consulta administrativa | Emisión/rotación | Portal cliente | Validación futura |
|---|---|---|---|---|
| Ruta | `GET /app/{tenant}/customers/{customer}/loyalty-card` | `POST`/`PATCH` en la misma ruta | `/mi-cuenta/tiendas/{tenant}` | Sin ruta actual |
| Autenticación | Guard `web` | Guard `web` | Guard `customer` | Guard `web` propuesto |
| Tenant | `ResolveTenant` + `BelongsToTenant` | `ResolveTenant` + `BelongsToTenant` | Filtro explícito `tenant_id` del perfil | `ResolveTenant` propuesto |
| Autorización | `CustomerPolicy::view` | `CustomerPolicy::update` | Perfil propio del usuario autenticado | Permiso dedicado pendiente |
| Identificador | `public_id` del cliente | `public_id` del cliente | perfil derivado del guard | token opaco del QR |
| Auditoría | No hay evento de lectura | `issued`/`rotated` | No hay evento de tarjeta | `validated` propuesto |

## 4. Reglas de no reutilización

1. `customers.view` permite leer ficha y tarjeta, pero no emitir, rotar ni validar beneficios.
2. `customers.update` habilita edición de cliente y tarjeta; no debe interpretarse como permiso para puntos, saldo, canjes ni descuentos.
3. `tenant.update` está reservado a administración de programas; no habilita tarjetas ni operaciones de cliente.
4. `audit.view` sólo consulta evidencia; no habilita secretos ni operaciones.
5. El guard `customer` no posee permisos tenant y no debe invocar policies administrativas.
6. Super Admin no hereda permisos de tenant; D-13 de suplantación sigue fuera de alcance.
7. El permiso de validación propuesto no debe concederse automáticamente a `barber` mediante `customers.view`, porque este permiso hoy es amplio dentro del tenant.

## 5. Candidatos pendientes de decisión

| Candidato | Propósito | Evaluación |
|---|---|---|
| `loyalty_cards.validate` | Resolver QR en mostrador sin editar cliente | **No crear ahora.** Requiere decidir quién lo recibe y cómo se auditan fallos. |
| `loyalty_cards.manage` | Separar emisión/rotación de `customers.update` | **No crear ahora.** Hoy `customers.update` ya cubre la operación y crear permiso ampliaría superficie. |
| `loyalty_cards.view_sensitive` | Ver token completo | **Rechazar por diseño.** El token no debe ser consultable después de emitir/rotar. |
| `loyalty.points.*` / `loyalty.redeem` | Movimientos y canjes | **Bloqueado.** Depende de D-08/D-09 y de normas contables/auditoría. |

## 6. Estado real comprobado

- `LoyaltyCardController::show()` usa `authorize('view', $model)` (`LoyaltyCardController.php:20`).
- `store()` y `rotate()` usan `authorize('update', $model)` (`:32,50`).
- `CustomerPolicy` exige tenant actual y permiso correspondiente (`app/Policies/CustomerPolicy.php:18-31`).
- Staff sí posee `customers.update` (`PermissionCatalog.php:64-81`); owner y admin también. Barbero no (`PermissionCatalog.php:85-95`).
- `LoyaltyProgramPolicy` exige `tenant.update`; admin no lo posee.
- El portal usa `customer.auth` y `customer.account` (`routes/web.php:68-85`, `bootstrap/app.php:55-57`), sin permisos.
- No se crearon ni asignaron permisos en este bloque.

## 7. Conclusión

La autorización actual es suficiente para emitir, consultar y rotar tarjetas por owner, admin y staff, y para mostrar la pista al cliente. No es suficiente para declarar un flujo de validación segura: éste requiere TV-04, TV-08 y TV-09, con decisión explícita de permiso, auditoría y protección contra abuso. Cualquier operación comercial sigue bloqueada por decisiones de producto no resueltas.
