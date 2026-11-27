# Fase 1 - Informe de avance por módulo

- **Fecha:** 2026-11-19
- **Estado:** Implementación funcional completada; pendiente de revisión. No se declara cierre formal de fase.
- **Tipo:** Informe de avance técnico por módulo.
- **Restricción:** No se han realizado commits ni despliegues.

## 1. Resumen ejecutivo

La Fase 1 quedó implementada en backend y frontend para revisión:

- Aislamiento multi-tenant por `tenantSlug` en URL, `tenant_id` interno y `public_id` estable.
- Login global con normalización de email, bloqueo por intentos y selección explícita de tenant.
- Roles y permisos por tenant con `owner`, `admin` y `staff` en el catálogo inicial.
- CRUDs de sucursales, clientes y servicios bajo `/app/{tenantSlug}`.
- Páginas React de autenticación, selección de tenant, dashboard, settings y CRUDs.
- Pruebas automatizadas contra MySQL 8.4.13 real, sin SQLite.
- Verificación final en verde: 41/41 pruebas, 173 aserciones, typecheck, formato, build y Pint.

## 2. Decisiones aplicadas

| Decisión | Aplicación observada |
|---|---|
| D-01 | URL `/app/{tenantSlug}`, slug editable y único, alias con redirección HTTP 302, sesión vinculada al tenant y revalidación del acceso. |
| D-14 | `users` global con `email_normalized` único; `customers` por tenant, email/teléfono normalizados e indexados, vínculo opcional `user_id`, sin fusión automática. |
| D-18 | Precio entero en unidades menores, moneda por tenant, `tax_included` por defecto, sin impuestos activos ni importes `FLOAT`/`DOUBLE`. |

No se implementaron D-15, D-17, D-20 ni D-13.

## 3. Avance por módulo

| Módulo | Estado | Detalle |
|---|---|---|
| Infraestructura y persistencia | Completo para revisión | MySQL 8.4.13 en `127.0.0.1:3307`, bases `mb_barber` y `mb_barber_testing`, cuentas separadas, `.env`, `.env.testing`, `.env.migration`, `phpunit.xml` y política en `docs/fase-0.7/00-politica-de-persistencia.md`. |
| Migraciones | Completo para revisión | `create_tenancy_and_access_tables`, `add_email_normalized_to_users_table`, `create_branches_table`, `create_customers_table` y `create_services_table` aplicadas en `mb_barber`. |
| Multi-tenancy | Completo para revisión | `TenantContext`, `TenantSession`, `TenantSlugService`, `TenantProvisioner`, `ResolveTenant`, middleware `tenant`, 404 para slug desconocido, 302 para alias canónico y sesión ligada al tenant activo. |
| Acceso y RBAC | Completo para revisión | Login con `email_normalized`, bloqueo por 5 intentos, `PermissionCatalog`, `TenantProvisioner`, `EnsureTenantPermission`, `TenantPolicy`, `BranchPolicy`, `CustomerPolicy` y `ServicePolicy`. |
| Selección de tenant | Completo para revisión | Usuarios con varias memberships pasan por `/select-tenant`; `TenantSelectionController` envía `id`, `public_id`, nombre y rol. |
| Sucursales | Completo para revisión | CRUD con `BranchController`, `BranchRequest`, `BranchPolicy`, `Branch`, `where('public_id', ...)`, validación de unicidad por tenant y páginas `Index/Create/Edit`. |
| Clientes | Completo para revisión | CRUD con `CustomerController`, `CustomerRequest`, `CustomerPolicy`, `Customer`, `PhoneNormalizer`, email/teléfono normalizados, vínculo opcional de usuario y páginas `Index/Create/Edit`. |
| Servicios | Completo para revisión | CRUD con `ServiceController`, `ServiceRequest`, `ServicePolicy`, `Service`, `Money`, `price_minor`, `currency`, `duration_minutes`, `tax_included` y páginas `Index/Create/Edit`. |
| Configuración del tenant | Completo para revisión | Edición de nombre y slug desde `TenantSettingsController`; historial de aliases conservado. |
| Frontend | Completo para revisión | `AppLayout`, `AuthLayout`, `FlashMessages`, `PageHeader`, `StatusBadge`, `DeleteButton`, `FormField`, `Pagination`, formularios reutilizables y páginas de login, selección de tenant, dashboard, settings y CRUDs. |
| Pruebas | Completo para revisión | 41 pruebas: auth, resolución de tenant, settings, sucursales, clientes, servicios, páginas técnicas, `Money` y `PhoneNormalizer`. |

## 4. Correcciones relevantes durante la implementación

- Se corrigió el orden de middleware: `ResolveTenant` se antepone a `AuthenticatesRequests::class` en `bootstrap/app.php`. El intento con `Authenticate::class` no funcionó porque la lista de prioridad de Laravel usa contratos.
- Se corrigió el 404 de tenant desconocido: antes respondía `302` a `/login`; ahora `ResolveTenant` se ejecuta antes de la autenticación.
- Se corrigieron todos los redirects del panel para incluir `tenantSlug` mediante `$this->tenantRoute(...)`.
- Se corrigió `TenantSelectionController` para enviar `tenants[].id` como integer y satisfacer la validación de `tenant_id`.
- Se corrigió el error de Tailwind `Cannot apply unknown utility class 'btn'` inlineando las utilidades en `resources/css/app.css`.
- Se corrigió la sincronización de permisos en `TenantProvisioner::provisionRoles()` para que los roles creados reciban permisos reales del catálogo.

## 5. Verificación final

| Comando | Resultado |
|---|---|
| `php artisan test --compact` | `{"tool":"phpunit","result":"passed","tests":41,"passed":41,"assertions":173,"duration_ms":5114}` |
| PHP lint en 58 archivos | OK |
| `npm run typecheck` | OK |
| `npm run format:check` | `All matched files use Prettier code style!` |
| `npm run build` | Vite 8.3.8 build OK |
| `php vendor/bin/pint --test` | `{"tool":"pint","result":"passed"}` |

Pint corrigió previamente:

- `app\Console\Commands\CreateTenant.php`: `ordered_imports`.
- `tests\Feature\CustomerManagementTest.php`: `fully_qualified_strict_types` y `ordered_imports`.

## 6. Fuera de alcance y trabajo pendiente

- No se creó tenant demo; cuando se autorice, usar `php artisan mb:tenant:create`.
- No se implementaron agenda, reservaciones, holds, walk-ins, ventas, pagos, comisiones, lealtad, promociones, suscripciones, prorrateos, portal cliente, notificaciones ni impersonación.
- No se activaron impuestos, folios fiscales ni snapshots de precios; quedan para módulos de venta.
- No se fusionaron usuarios con clientes; la fusión depende de decisiones pendientes.
- La Fase 1 queda a la espera de revisión funcional antes de cerrarse formalmente o continuar con el siguiente módulo.

## 7. Referencias

- `docs/fase-0.6.2/02-decisiones-aprobadas.md`
- `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md`
- `docs/fase-0.6.2/05-informe-de-cierre.md`
- `docs/fase-0.7/00-politica-de-persistencia.md`
- `routes/web.php`
- `bootstrap/app.php`
