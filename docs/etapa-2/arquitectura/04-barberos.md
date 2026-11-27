# Módulo de barberos (Etapa 2 / Fase B.1)

## Estado funcional (implementado en código, pendiente de validación de integración con BD)
- Listado paginado de barberos del tenant activo con búsqueda (`q`) por nombre/apellido/correo/teléfono y filtro de estado (`active`/`inactive`).
- Alta, consulta de detalle, edición, activación/desactivación (toggle) y eliminación de perfiles de barbero.
- Asociación opcional a un usuario con membresía activa del mismo tenant, sin duplicar la asociación por tenant.
- Registro de auditoría en acciones `barber.created`, `barber.updated`, `barber.activated`, `barber.deactivated`, `barber.deleted`.
- Resiliencia sin migración aplicada: si la tabla `barbers` no existe/no es accesible, el módulo expone estado no disponible/mensaje claro y no rompe el dashboard (fallback de métrica documentado).

## Endpoints y permisos
Rutas bajo `app/{tenantSlug}` (middleware `tenant`, `auth`):

| Método | Ruta | Acción | Permiso |
|---|---|---|---|
| GET | `/barbers` | Listado | `barbers.view` |
| GET | `/barbers/create` | Formulario alta | `barbers.create` |
| POST | `/barbers` | Crear | `barbers.create` |
| GET | `/barbers/{barber}` | Detalle | `barbers.view` |
| GET | `/barbers/{barber}/edit` | Formulario edición | `barbers.update` |
| PUT/PATCH | `/barbers/{barber}` | Actualizar | `barbers.update` |
| PATCH | `/barbers/{barber}/toggle` | Activar/desactivar | `barbers.update` |
| DELETE | `/barbers/{barber}` | Eliminar | `barbers.delete` |

`{barber}` se resuelve por `public_id` dentro del alcance del tenant.

## Reglas de negocio y aislamiento
- **Aislamiento:** `Barber` usa `BelongsToTenant` (scope global por `tenant_id` de contexto) y consultas por `public_id` acotadas al tenant; acceso/mutación a registros de otro tenant no debe resolverse (404) cuando se manipula el identificador.
- **Asociación de usuario:** `BarberRequest` exige `user_id` existente, miembro activo del tenant actual (`tenant_memberships` activo del mismo `tenant_id`) y único por tenant (`barbers.tenant_id + user_id`, ignorando el registro actual en edición). No se permite asociar usuarios de otro tenant ni duplicar asociaciones.
- **Activación/desactivación:** se gestiona a nivel de perfil `barbers.is_active` (no sobre cuenta global). La desactivación de un perfil de barbero no desactiva la cuenta de usuario ni sus membresías en otros tenants. Las transiciones quedan auditadas (toggle y cambios de estado vía edición).
- **Autorización:** `BarberPolicy` valida pertenencia al tenant actual y permisos `barbers.*`; requests validan existencia del recurso y autorización.
- **Datos:** nombres obligatorios, correo/teléfono/avatar opcionales normalizados (trim/nulos), `is_active` booleano. Avatar: solo campo de ruta (`avatar_path`) previsto en esquema; no se implementó carga/almacenamiento de archivos en esta etapa.

## Componentes
- Backend: `app/Http/Controllers/App/BarberController.php`, `app/Http/Requests/App/BarberRequest.php`, `app/Policies/BarberPolicy.php`, `app/Models/Barber.php`, `database/factories/BarberFactory.php`, migración `database/migrations/2026_11_20_000002_create_barbers_table.php` (pendiente).
- Frontend: `resources/js/pages/App/Barbers/{Index,Create,Edit,Show}.tsx`, `resources/js/components/forms/BarberForm.tsx`, navegación/tipos en `resources/js/layouts/AppLayout.tsx` y `resources/js/types/index.ts`.

## Pendientes/bloqueos
- Migración `barbers` no aplicada en entorno autorizado; validaciones de integración MySQL/Feature con BD pendientes por restricciones.
- Sincronización efectiva de permisos `barbers.*`/roles en tenants existentes depende de provisionamiento/entorno autorizado (catálogo ya definido).
- Validación visual/responsive manual en navegador no ejecutada en este entorno; build/typecheck aprobados.
