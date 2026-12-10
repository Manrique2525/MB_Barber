# Bloque 10.11: centro de control de citas

## Estado inicial

El bloque se inició sobre la rama `feature/block-10.11-appointment-control-center`, creada desde `a273e0dca8f87c49f7edb4d82505cfae80d45fce`, HEAD final publicado del Bloque 10.10.

No se modificó la rama publicada del Bloque 10.10, no se reescribieron commits y no se realizaron fusiones ni operaciones destructivas. La implementación se publica junto con las correcciones de Etapa 1.1, en commits separados de implementación y documentación, tras la auditoría de publicación.

## Alcance implementado

Se añadió una nueva pantalla operativa de solo lectura para coordinar la jornada desde una sola superficie:

- Citas reales del día con su seguimiento de estados.
- Resumen de citas por estado.
- Pulso operativo: en servicio, check-in, próximas y atrasadas.
- Carga de trabajo por barbero y sucursal.
- Incidencias abiertas y cierres recientes.
- Últimas transiciones de estado.
- Accesos contextuales a Centro de actividad, Atención de citas, Disponibilidad y catálogos autorizados.

La pantalla no crea, modifica ni cancela citas. Tampoco ejecuta transiciones de estado, cobros, comisiones, notificaciones, asignaciones, bloqueos ni reglas nuevas de disponibilidad. Reutiliza las lecturas y permisos ya existentes.

## Ruta

| Método | URI | Nombre |
|---|---|---|
| GET | `app/{tenantSlug}/control-citas` | `app.appointments.control.index` |

La protección de acceso reutiliza las mismas reglas de visibilidad de citas: `appointments.view`, `appointments.view_own` o `appointments.view_all_barbers`.

## Decisiones de diseño

- No se creó una nueva fuente de datos ni se duplicó la lógica de citas, estados, carga o incidencias.
- `AppointmentControlCenterService` actúa como orquestador de lecturas existentes.
- `AppointmentCareService::index()` aporta citas, timeline por cita, acciones y contexto de estado.
- `OperationalActivityService::signals()` aporta resumen de actividad, pulso, carga y timeline global sin calcular items innecesarios.
- `index()` de actividad conserva su payload completo para la pantalla existente.
- La nueva vista ofrece drill-down a las pantallas especializadas en lugar de replicar todos sus formularios y acciones.
- No se agregaron roles, permisos, identidades ni migraciones.
- No se agregaron dependencias.

## Backend

- `AppointmentControlCenterService`:
  - Compone la lectura de atención de citas con las señales de actividad.
  - Mantiene la fecha, sucursal, barbero, estado y horario en las fuentes integradas.
  - Añade `activity_summary`, `live`, `workload`, `incidents` y `timeline` al payload del control.
  - Genera `context_links` con enlaces a las superficies operativas relacionadas.
  - Limita los enlaces de catálogos según permisos existentes.
  - Añade un aviso explícito de que el pulso, la carga y las incidencias respetan los filtros aplicados.
- `AppointmentControlCenterController`:
  - Renderiza `App/AppointmentControl/Index`.
  - Reutiliza `AppointmentCareRequest` para validar filtros y resolver el alcance del usuario.
  - No contiene lógica de negocio adicional.
- `OperationalActivityService`:
  - Extrae `payload(..., bool $withItems)` para evitar calcular items cuando solo se necesitan señales.
  - Añade `signals()` para el control y mantiene `index()` con items para la pantalla de actividad.
  - No cambia las reglas de clasificación, filtros, permisos ni timezone.

## Frontend

- `resources/js/pages/App/AppointmentControl/Index.tsx`:
  - Filtros por fecha local, estado, horario, sucursal, barbero y tamaño de página.
  - Tarjetas de resumen de citas.
  - Panel de pulso operativo con alertas reales.
  - Carga por barbero y sucursal con enlaces existentes.
  - Incidencias abiertas con enlace a la cita.
  - Accesos operativos autorizados.
  - Últimas transiciones de estado.
  - Listado paginado de citas usando la tarjeta compartida de ciclo de vida.
  - Estado no disponible con motivos devueltos por el backend.
- `resources/js/components/app/appointments/AppointmentLifecycleCard.tsx`:
  - Extrae la tarjeta de cita reutilizada por Atención de citas y Control de citas.
  - Conserva el comportamiento existente de acciones habilitadas, acciones no ejecutables y timeline.
- `AppointmentCare/Index.tsx` usa la tarjeta compartida sin cambiar su contrato visible.
- Navegación: se agregó `Control de citas` en el grupo Operación con el icono `control`.
- Tipos: se añadieron `AppointmentControlContextLink`, `AppointmentControlCenterProps` y `AppointmentControlCenterPageProps`.

## Seguridad

- Aislamiento tenant/sucursal/barbero heredado de los servicios existentes.
- Sin exposición de IDs internos.
- Sin mutaciones ni rutas de escritura nuevas.
- Enlaces de catálogos condicionados por permisos existentes.
- Sin cambios en transiciones de cita ni en reglas de disponibilidad.
- Sin roles, permisos ni migraciones nuevas.
- Sin modificaciones a `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml` o `config/database.php`.

## Rendimiento

- Se evita el cálculo de items de actividad cuando solo se consumen señales.
- La vista usa las consultas paginadas y acotadas de atención de citas.
- La carga y las incidencias reutilizan los límites ya definidos por actividad.
- No se añadieron consultas por fila en frontend ni nuevas dependencias.
- El payload integra lecturas ya existentes; no se creó una caché ni un proceso en segundo plano.

## Pruebas y validaciones

Ejecutadas:

- `php -l` sobre los PHP nuevos y modificados: correcto.
- `vendor/bin/pint --test` sobre el proyecto: correcto.
- `npm run format:check`: correcto.
- `npm run typecheck`: correcto.
- `npx vitest run resources/js/tests/AppointmentControlCenter.test.tsx resources/js/tests/AppointmentCare.test.tsx`: `8/8` aprobadas.
- `npm test`: `172/173` aprobadas. La única falla es la preexistente de `resources/js/tests/DatePicker.test.tsx` (`selecciona un rango y sincroniza los inputs ocultos`), dependiente de la fecha actual; el archivo no fue modificado por este bloque.
- `npm run build`: compilación de producción correcta.
- `php artisan route:list --path=control-citas`: ruta `app/{tenantSlug}/control-citas` (`app.appointments.control.index`) registrada.
- `git diff --check`: correcto.

Validación de integración (solo lectura):

- Docker y el contenedor `mb-barber-mysql-integration` operativos; MySQL 8.4 en `127.0.0.1:3310` con base activa `mb_barber_stage2_integration`.
- El servidor en `127.0.0.1:8000` se ejecuta con variables efímeras hacia esa base; no se modificó `.env`.
- Login HTTP real correcto para `owner@demo.test`, `admin@demo.test`, `staff@demo.test` (tenant `alfa`) y `owner@beta.test` (tenant `beta`).
- `/app/{tenantSlug}/control-citas` responde `200` con componente `App/AppointmentControl/Index` y props reales.
- Acceso cruzado entre `alfa` y `beta` denegado con `403`.

No ejecutadas:

- `tests/Feature/AppointmentControlCenterTest.php` y el resto de Feature tests con escritura. `phpunit.xml` apunta a la base protegida `mb_barber_testing` (`127.0.0.1:3307`) con `RefreshDatabase`; no existe una base de pruebas aislada autorizada para este bloque. Escribir sobre `mb_barber_testing`, `mb_barber`, `mb_barber_stage2_integration` o las demás bases protegidas está prohibido.

Las pruebas backend escritas cubren:

- Composición de citas, pulso, carga, incidencias y accesos.
- Filtros de sucursal y barbero aplicados a todas las fuentes integradas.
- Ausencia de incidencias ajenas al filtro.
- Enlaces contextuales con los filtros vigentes.
- Alcance `own_barber` para usuarios barberos.

## Archivos creados

- `app/Services/Operations/AppointmentControlCenterService.php`
- `app/Http/Controllers/App/AppointmentControlCenterController.php`
- `resources/js/pages/App/AppointmentControl/Index.tsx`
- `resources/js/components/app/appointments/AppointmentLifecycleCard.tsx`
- `resources/js/tests/AppointmentControlCenter.test.tsx`
- `tests/Feature/AppointmentControlCenterTest.php`
- `docs/operacion/BLOQUE-10.11-CENTRO-CONTROL-CITAS.md`

## Archivos modificados

- `app/Services/Operations/OperationalActivityService.php`
- `routes/web.php`
- `resources/js/pages/App/AppointmentCare/Index.tsx`
- `resources/js/components/app/NavIcon.tsx`
- `resources/js/layouts/AppLayout.tsx`
- `resources/js/types/index.ts`

## Riesgos y pendientes

- La validación Feature con MySQL queda pendiente de infraestructura temporal autorizada.
- La vista es de solo lectura; las acciones de estado siguen en las superficies existentes y mantienen sus propias reglas.
- Los enlaces de catálogos dependen de los permisos del usuario y pueden no aparecer para todos los roles.
- El bloque se publica junto con las correcciones de Etapa 1.1; queda pendiente la validación Feature en una base aislada autorizada.
