# Bloque 10.8: centro de actividad operativa en tiempo real

## Estado inicial

Al iniciar este bloque, la rama `master` estaba en `9723cfa33986167c4ff94f89e556031c622f979e`, igual que `origin/master`, con working tree limpio. El Bloque 10.7 estaba publicado y la suite final documentada tenía `722` pruebas, `702` aprobadas, `0` fallos, `0` errores, `20` omitidas y `6226` aserciones.

Docker no estaba disponible al iniciar el bloque. El comando de verificación de contenedores falló al conectar con `npipe:////./pipe/dockerDesktopLinuxEngine`, por lo que no se creó ni modificó infraestructura.

## Alcance implementado

Se extendió el centro de actividad existente del Bloque 10.5 en lugar de crear otra pantalla duplicada. La ruta se mantiene como `GET app/{tenantSlug}/actividad`, nombre `app.activity.index`.

Nuevas capacidades:

- Pulso operativo del día con citas en servicio, clientes con check-in, citas que inician en los próximos 30 minutos y citas atrasadas.
- Alertas reales derivadas de esos conteos, sin notificaciones ni automatizaciones nuevas.
- Línea de tiempo de los últimos cambios de estado usando `appointment_status_histories`, con fecha, hora, zona horaria, cita, sucursal, barbero, cliente y motivo cuando existe.
- Actualización automática parcial cada 30 segundos mediante Inertia, sin recargar toda la página ni perder scroll, filtros o estado del formulario.
- Botones para actualizar inmediatamente y para pausar o reactivar la actualización automática.
- La actualización automática se pausa mientras hay una solicitud en curso y no se ejecuta con la pestaña oculta.

Se conservaron las secciones existentes de citas: requieren atención, próximas, completadas, canceladas y no asistió. También se conservaron filtros, paginación, solicitud explícita de citas, acciones reales y enlaces a recursos existentes.

## Fuentes de datos y límites

- Citas y estados: `appointments`.
- Servicios realizados o pendientes: `appointment_services`.
- Transiciones reales: `appointment_status_histories`.
- Sucursales, barberos y clientes: relaciones existentes de la cita.
- No existen modelos ni rutas reales de ventas, pagos, órdenes, descuentos o reembolsos; por eso no se muestran ventas ni estados comerciales inventados.
- No se añadieron eventos ficticios, datos demo ni registros de actividad sintéticos.
- No se modificaron citas, ventas, pagos, comisiones, lealtad ni historial de estados.

## Backend

- `OperationalActivityService`:
  - Agrega `live.refresh_interval_seconds = 30`.
  - Agrega `live.in_service`, `checked_in`, `starting_soon`, `overdue` y `alerts`.
  - Calcula el pulso con una sola consulta agregada sobre citas activas, respetando fecha, tenant, sucursal y alcance del usuario.
  - Agrega `timeline` con las últimas `12` transiciones de estado de citas visibles para la selección actual.
  - Reutiliza `AppointmentDayScope` para límites de fecha, zonas horarias, filtros y alcance own-barber.
  - Mantiene el resumen y el listado paginado existentes.
- No se agregaron rutas, controladores, requests, permisos, roles, migraciones ni dependencias.
- No se generaron índices nuevos: no hubo evidencia de un problema de rendimiento que los justificara.

## Frontend

- `resources/js/pages/App/Activity/Index.tsx`:
  - Nuevo bloque `Pulso de la jornada`.
  - Nuevas métricas operativas y alertas.
  - Nuevo bloque `Últimos cambios de estado`.
  - Actualización automática parcial con `only: ['activity']`.
  - Actualización manual y control de pausa.
  - Se mantienen filtros, tabla, paginación, estados vacíos, errores y acciones existentes.
- `resources/js/types/index.ts`: nuevos tipos estrictos para el pulso, alertas y línea de tiempo.
- No se agregaron dependencias de frontend.

## Seguridad

- La consulta mantiene aislamiento por `tenant_id` y reutiliza los permisos actuales de agenda.
- La línea de tiempo se limita a los `appointment_id` visibles después de aplicar fecha, sucursal, barbero y alcance own-barber.
- No se exponen IDs internos; se usan `public_id`.
- Los enlaces se construyen en backend y apuntan a rutas existentes.
- No se agregaron mutaciones HTTP ni acciones de escritura.
- No se activaron devengos, puntos, promociones, cupones, cobros, descuentos ni notificaciones de vencimiento.
- Se respetaron F-03 y las decisiones D-05, D-08, D-09, D-15, D-19 y D-20 B.

## Rendimiento

- El pulso usa una consulta agregada en lugar de una consulta por métrica.
- La línea de tiempo usa una consulta con joins y una subconsulta de citas visibles, sin cargar relaciones adicionales por fila.
- El listado conserva eager loading de sucursal, barbero, cliente y servicios.
- La prueba existente de N+1 mantiene su límite de consultas de citas.

## Pruebas y validaciones

Ejecutadas:

- `php -l` sobre `OperationalActivityService.php` y `OperationalActivityTest.php`: correcto.
- `vendor/bin/pint` sobre los PHP modificados: correcto.
- `npm run typecheck`: correcto.
- `npx prettier --check` sobre los archivos modificados: correcto.
- `npx vitest run resources/js/tests/OperationalActivity.test.tsx`: `6/6` aprobadas.
- `npm run format:check`: correcto.
- `npm run build`: correcto.
- `git diff --check`: correcto.
- Suite Vitest completa: `166` aprobadas y `1` fallo preexistente y ajeno a este bloque en `DatePicker.test.tsx`, dependiente del mes actual; no se modificó ese componente ni su prueba.

No ejecutadas:

- `tests/Feature/OperationalActivityTest.php` contra MySQL: Docker no estaba disponible y no se autorizó una base temporal nueva para este bloque.
- Se intentó una validación no destructiva con SQLite en memoria; fue descartada porque las migraciones existentes requieren operaciones de claves foráneas no soportadas por SQLite. No se usó MySQL, no se modificó configuración y no se tocaron bases protegidas.

## Fallo preexistente ajeno: DatePicker

La suite Vitest completa conserva un fallo en `resources/js/tests/DatePicker.test.tsx`, en el caso `selecciona un rango y sincroniza los inputs ocultos`. El rango inicia vacío, el calendario abre el mes actual del entorno y la prueba intenta seleccionar días de noviembre de 2026 sin navegar al mes de la fixture. Por eso depende de la fecha real de ejecución y falla cuando el mes actual no es noviembre de 2026.

Este fallo es anterior al Bloque 10.8, no pertenece al centro de actividad y no se modificó ni el componente `DatePicker` ni su prueba.

## Archivos modificados

- `app/Services/Operations/OperationalActivityService.php`
- `resources/js/pages/App/Activity/Index.tsx`
- `resources/js/types/index.ts`
- `resources/js/tests/OperationalActivity.test.tsx`
- `tests/Feature/OperationalActivityTest.php`
- `docs/operacion/BLOQUE-10.8-CENTRO-ACTIVIDAD-TIEMPO-REAL.md`

## Riesgos y pendientes

- La validación Feature con MySQL queda pendiente hasta disponer de Docker o de una base temporal autorizada.
- El bloque no se declara publicado hasta ejecutar las pruebas de base requeridas y confirmar los resultados.
- El fallo de `DatePicker.test.tsx` es preexistente y está relacionado con el mes actual del entorno, no con el centro de actividad.
- No hay módulo comercial real; la limitación sigue visible en la interfaz.
