# Bloque 10.10: seguimiento de incidencias operativas

## Estado inicial

El bloque se inició sobre la rama `feature/block-10.10-operational-incidents`, creada desde `ffd48f63fd3e75b8884ff7358874f2511413869b`, el segundo commit local del Bloque 10.9.

La base conserva los cuatro commits locales de los Bloques 10.8 y 10.9, permanece adelante de `origin/master` en `9723cfa` y no se publicó. No se reescribieron, revirtieron ni fusionaron commits.

## Alcance implementado

Se añadió seguimiento ligero de incidencias vinculadas a una cita dentro del Centro de actividad existente. La pantalla sigue siendo `GET app/{tenantSlug}/actividad`, nombre `app.activity.index`, con sus filtros, permisos, paginación y acciones reales.

Nuevas acciones:

- Registrar una incidencia sobre una cita visible.
- Resolver una incidencia abierta con nota opcional.
- Consultar incidencias abiertas e historial reciente desde el Centro de actividad.
- Auditar quién registra y quién resuelve, con fecha UTC y contexto de la cita.

La incidencia no modifica el estado de la cita, no crea historial de estados, no altera servicios, barberos, sucursales, lealtad, comisiones ni movimientos financieros. Tampoco envía notificaciones automáticas ni genera cargos, descuentos o reembolsos.

## Decisiones de diseño

- Se creó una tabla dedicada `appointment_incidents`.
- No se reutilizó `audit_logs` como ciclo de vida de la incidencia; la auditoría sigue siendo trazabilidad técnica separada.
- No se reutilizó `appointment_status_histories`, porque una incidencia no es un estado de cita.
- No se creó un sistema genérico de tickets.
- No se agregaron roles ni permisos nuevos.
- La mutación usa permisos existentes: `appointments.update` o `appointments.manage_status`.
- La consulta usa los permisos existentes de actividad: `appointments.view`, `appointments.view_all_barbers` o `appointments.view_own`.

## Modelo y datos

Tabla `appointment_incidents`:

- `public_id` ULID único de 26 caracteres.
- `tenant_id` con aislamiento y borrado en cascada.
- `appointment_id` vinculado a la cita del mismo tenant mediante FK compuesta.
- `reported_by_user_id` y `resolved_by_user_id` opcionales con `nullOnDelete`.
- `type` entre `delay`, `customer_absent`, `barber_unavailable`, `schedule_conflict`, `service_issue` y `other`.
- `status` entre `open` y `resolved`.
- `description` obligatoria.
- `resolution_note` opcional.
- `resolved_at_utc` opcional.
- `created_at` y `updated_at`.

Índices:

- `tenant_id`, `status`, `created_at`.
- `tenant_id`, `appointment_id`, `created_at`.
- `tenant_id`, `resolved_at_utc`.
- FK compuesta `tenant_id`, `appointment_id` hacia `appointments`, con cascada de actualización y borrado.

El modelo `AppointmentIncident` usa `BelongsToTenant`, `HasPublicId`, constantes de tipo/estado, etiquetas y relaciones `appointment`, `reportedBy` y `resolvedBy`. La factory permite crear incidencias abiertas o resueltas para pruebas.

## Backend

- `AppointmentIncidentService`:
  - Verifica visibilidad de la cita y alcance own-barber antes de registrar o resolver.
  - Registra la incidencia con estado `open` y auditoría `appointment_incident.created`.
  - Resuelve dentro de transacción con bloqueo, estado `resolved`, nota opcional, responsable y fecha UTC.
  - Rechaza un segundo cierre con error de validación.
  - Audita la resolución como `appointment_incident.resolved`.
  - Entrega el bloque `incidents` al Centro de actividad.
  - Aplica una sola consulta con joins para incidencias y evita N+1.
  - Ordena abiertas primero y limita la lectura a 80 incidencias recientes, con historial de hasta 20 cierres.
  - Respeta los filtros de sucursal, barbero y cita; no aplica el filtro de fecha de la jornada.
  - Informa mediante `notice` cuando el usuario solo puede consultar o cuando se alcanza el límite.
- `OperationalActivityService` incorpora `incidents` al payload de actividad sin duplicar la lógica de la pantalla.
- Requests:
  - `StoreAppointmentIncidentRequest`: exige cita, tipo permitido y descripción de 3 a 2000 caracteres; valida cita del tenant y own-barber.
  - `ResolveAppointmentIncidentRequest`: permite nota opcional de hasta 2000 caracteres.
- Controlador:
  - `store` redirige con mensaje de éxito sin tocar la cita.
  - `resolve` redirige con mensaje de éxito y trazabilidad.
  - Ambos responden 403 sin permiso de gestión y 404 ante recursos no visibles.

Rutas:

| Método | URI | Nombre |
|---|---|---|
| POST | `app/{tenantSlug}/actividad/incidencias` | `app.activity.incidents.store` |
| PATCH | `app/{tenantSlug}/actividad/incidencias/{incident}/resolver` | `app.activity.incidents.resolve` |

## Frontend

- `resources/js/pages/App/Activity/Index.tsx`:
  - Tarjeta `Incidencias operativas` después de la carga operativa.
  - Contador de abiertas y cierres recientes.
  - Composer para registrar una incidencia sobre la cita seleccionada.
  - Acción `Registrar incidencia` en las filas de citas visibles.
  - Listas accesibles de abiertas e historial reciente.
  - Resolución con nota opcional y estado de envío.
  - Acciones ocultas cuando el usuario no tiene permisos de gestión.
  - Aviso explícito de que la fecha de jornada no filtra incidencias.
- `resources/js/types/index.ts`: tipos estrictos `OperationalActivityIncidentMoment`, `OperationalActivityIncidentOption`, `OperationalActivityIncidentAppointment`, `OperationalActivityIncident` y `OperationalActivityIncidents`.
- No se agregaron dependencias.

## Seguridad

- Aislamiento por tenant en modelo, consultas y FK compuesta.
- Validación de cita mediante `public_id` y pertenencia al tenant.
- Alcance own-barber aplicado tanto en la consulta como en las mutaciones.
- Rechazo de IDs manipulados o recursos ajenos.
- Sin exposición de IDs internos.
- Auditoría de creación y resolución con actor y fecha.
- Sin permisos nuevos ni cambios de roles.
- Sin mutación del estado de la cita.
- Sin acciones financieras ni de lealtad.

## Rendimiento

- Las incidencias se cargan con una consulta adicional al payload de actividad.
- Se seleccionan solo columnas necesarias y se usan joins para barbero, sucursal, cliente y usuarios.
- El presupuesto de consultas de citas del Centro de actividad se mantiene en el límite existente.
- El límite de 80 incidencias y el historial de 20 cierres evitan crecimiento ilimitado del payload.
- No se añadieron dependencias ni índices fuera de los definidos en la migración nueva.

## Pruebas y validaciones

Ejecutadas:

- `php -l` sobre los PHP nuevos y modificados: correcto.
- `vendor/bin/pint --test` sobre los archivos PHP del bloque: correcto.
- `npm run typecheck`: correcto.
- `npx prettier --check` sobre los archivos JS/TS modificados: correcto.
- `npx vitest run resources/js/tests/OperationalActivity.test.tsx`: `9/9` aprobadas.
- `npm test`: `169/170` aprobadas. La única falla es `resources/js/tests/DatePicker.test.tsx`, por una expectativa dependiente de la fecha actual; el archivo no fue modificado por este bloque.
- `npm run build`: correcto.
- `php artisan route:list --name=app.activity`: las tres rutas están registradas.
- `git diff --check`: correcto.

No ejecutadas:

- `tests/Feature/AppointmentIncidentTest.php` contra MySQL. El daemon de Docker no estaba disponible (`npipe:////./pipe/dockerDesktopLinuxEngine`) y no se inició ni reinició. La autorización de MySQL temporal del Bloque 10.10 no se pudo utilizar y no se extendió a otros bloques. Las pruebas usan `RefreshDatabase`, por lo que requieren una base temporal autorizada y no SQLite.

Las pruebas backend escritas cubren:

- Registro de incidencia y conservación del estado de la cita.
- Resolución con responsable, fecha y nota, sin doble cierre.
- Aislamiento own-barber para registrar y resolver.
- Ausencia de permiso de gestión con permisos de consulta.
- Filtros de sucursal, barbero y cita, y ausencia de filtro por fecha.
- Validación de cita, tipo y descripción contra IDs manipulados.
- Auditoría de creación y resolución.
- Respuesta del Centro de actividad con abiertas e historial.

No se modificaron `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml` ni `config/database.php`.

## Archivos creados

- `app/Models/AppointmentIncident.php`
- `app/Services/Operations/AppointmentIncidentService.php`
- `app/Http/Controllers/App/AppointmentIncidentController.php`
- `app/Http/Requests/App/StoreAppointmentIncidentRequest.php`
- `app/Http/Requests/App/ResolveAppointmentIncidentRequest.php`
- `database/migrations/2026_12_02_000001_create_appointment_incidents_table.php`
- `database/factories/AppointmentIncidentFactory.php`
- `tests/Feature/AppointmentIncidentTest.php`
- `docs/operacion/BLOQUE-10.10-SEGUIMIENTO-INCIDENCIAS-OPERATIVAS.md`

## Archivos modificados

- `app/Services/Operations/OperationalActivityService.php`
- `routes/web.php`
- `resources/js/pages/App/Activity/Index.tsx`
- `resources/js/types/index.ts`
- `resources/js/tests/OperationalActivity.test.tsx`

## Riesgos y pendientes

- La validación Feature con MySQL queda pendiente hasta que Docker esté disponible y se use la infraestructura temporal autorizada del Bloque 10.10.
- La publicación se realiza con commits funcional y documental separados y push normal, sin modificar los commits de los Bloques 10.8 y 10.9 ni fusionar ramas.
- Las incidencias no tienen edición ni eliminación; resolver es una operación terminal.
- No hay reapertura de incidencias en este bloque.
- Las incidencias no se notifican automáticamente ni alimentan otras pantallas fuera del Centro de actividad.
- Si se superan 80 incidencias recientes, la interfaz muestra el aviso de límite y el usuario debe acotar con los filtros disponibles.
- La migración debe ejecutarse únicamente en el entorno autorizado correspondiente.
