# Bloque 10.9: carga operativa por barbero y sucursal

## Estado inicial

El bloque se inició sobre la rama `feature/block-10.9-operational-efficiency`, creada desde `60bcd5b521530bf6932d41dc9cfecdc8eb4a4ec9`. Esa base contiene los dos commits locales del Bloque 10.8 y está dos commits adelante de `origin/master` en `9723cfa`, sin publicar.

El working tree estaba limpio al crear la rama. No se reescribieron, revirtieron ni publicaron los commits del Bloque 10.8.

## Alcance implementado

Se amplió el Centro de actividad existente en lugar de crear otra pantalla o duplicar el dashboard. La ruta se mantiene como `GET app/{tenantSlug}/actividad`, nombre `app.activity.index`, con los mismos filtros, permisos, paginación y acciones reales.

Nueva sección `Carga operativa del día`:

- Agrupación por barbero.
- Agrupación por sucursal.
- Citas visibles del día.
- Citas activas.
- Citas que requieren atención.
- Minutos reservados, excluyendo citas canceladas y no asistidas.
- Enlace contextual al Centro de actividad filtrado por barbero o sucursal, solo cuando el usuario tiene el permiso correspondiente.

No se crearon métricas comerciales, ventas, ingresos, comisiones, metas ni estados nuevos.

## Fuentes de datos y límites

- Citas y estados: `appointments`.
- Duración reservada: `appointments.total_duration_minutes`.
- Sucursal y barbero: relaciones existentes de la cita.
- Fecha, zona horaria, estados activos y atención: `AppointmentDayScope`.
- El agrupamiento usa exactamente las citas visibles después de aplicar fecha, tenant, sucursal, barbero y alcance own-barber.
- No se agregaron datos demo, eventos simulados ni registros sintéticos.
- No se modifican citas, historial de estados, servicios, lealtad, comisiones ni configuración.

## Backend

- `OperationalActivityService`:
  - Agrega `workload.by_barber` y `workload.by_branch`.
  - Calcula cada agrupación con una sola consulta agregada.
  - Reutiliza `AppointmentDayScope::applySection('all')` para conservar la ventana real del día.
  - Usa `COUNT(*)` para citas visibles, los estados activos existentes para `active_count`, la misma definición de atención del centro para `attention_count` y `total_duration_minutes` para `booked_minutes`.
  - Construye los enlaces con `public_id` y solo cuando `barbers.view` o `branches.view` están disponibles.
  - Respeta el alcance own-barber y el aislamiento por `tenant_id`.
- No se agregaron rutas, controladores, requests, permisos, roles, migraciones, índices ni dependencias.

## Frontend

- `resources/js/pages/App/Activity/Index.tsx`:
  - Nuevo bloque `Carga operativa del día`.
  - Dos listas accesibles: `Por barbero` y `Por sucursal`.
  - Métricas numéricas con formato local.
  - Aviso visible cuando una fila requiere atención.
  - Enlaces `Ver actividad` solo cuando el backend entrega un `href` autorizado.
  - Estado vacío explícito cuando no hay carga para la selección.
- `resources/js/types/index.ts`: tipos estrictos `OperationalActivityWorkloadRow` y `OperationalActivityWorkload`.
- No se agregaron dependencias de frontend.

## Seguridad

- La consulta mantiene aislamiento por tenant.
- El alcance own-barber se aplica antes de agrupar.
- Los filtros manipulados siguen pasando por la validación existente.
- No se exponen IDs internos; se usan `public_id`.
- Los enlaces se generan en backend y apuntan a la ruta existente de actividad.
- No se agregaron mutaciones HTTP ni acciones de escritura.
- No se agregaron permisos nuevos ni se alteraron roles.
- Se respetaron F-03 y las decisiones D-05, D-08, D-09, D-15, D-19 y D-20 B.

## Rendimiento

- La carga operativa agrega dos consultas agregadas, una por dimensión.
- No se cargan relaciones por fila ni se ejecutan consultas por barbero o sucursal.
- La prueba N+1 existente conserva su límite de consultas de citas; el diseño añade dos consultas al conteo previo.
- No se añadieron índices porque no se dispuso de evidencia de degradación ni de una ejecución Feature contra MySQL para medirla.

## Pruebas y validaciones

Ejecutadas:

- `php -l` sobre `OperationalActivityService.php` y `OperationalActivityTest.php`: correcto.
- `vendor/bin/pint` sobre los PHP modificados: correcto.
- `npm run typecheck`: correcto.
- `npx prettier --check` sobre los archivos modificados: correcto.
- `npx vitest run resources/js/tests/OperationalActivity.test.tsx`: `7/7` aprobadas.
- `npm run build`: correcto.
- `git diff --check`: correcto.

No ejecutadas:

- `tests/Feature/OperationalActivityTest.php` contra MySQL. Las pruebas usan `RefreshDatabase`, que implica migración destructiva sobre la base de pruebas, y el bloque prohíbe `migrate:fresh`, `migrate:refresh`, `migrate:reset` y `db:wipe` sin autorización explícita de una base temporal.

No se modificaron `.env`, `.env.testing`, `phpunit.xml` ni `config/database.php`.

## Archivos modificados

- `app/Services/Operations/OperationalActivityService.php`
- `resources/js/pages/App/Activity/Index.tsx`
- `resources/js/types/index.ts`
- `resources/js/tests/OperationalActivity.test.tsx`
- `tests/Feature/OperationalActivityTest.php`
- `docs/operacion/BLOQUE-10.9-MEJORA-SEGUIMIENTO-OPERATIVO.md`

## Riesgos y pendientes

- La validación Feature con MySQL queda pendiente hasta disponer de una base temporal autorizada.
- El bloque no se declara publicado ni fusionado; los commits permanecen locales y no se hará push.
- La carga operativa cuenta citas canceladas y no asistidas dentro de `appointment_count`, pero las excluye de `booked_minutes`; la interfaz muestra ambas dimensiones por separado para evitar interpretaciones comerciales.
- No hay módulo comercial real; la sección sigue limitada a operación de citas.
