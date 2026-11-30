# Bloque 10.6: centro de atención y seguimiento de citas

## Estado inicial

Al iniciar el bloque, la rama `master` estaba en `e1ca0e1834114e6ee0f4157aa17df55b415e74f4`, igual que `origin/master`, con working tree limpio. El Bloque 10.5 estaba publicado con los commits funcional `c27610d8395d51a5dc0545b667d406dcedc9e26d` y documental `e68fbe23a5d54220034eacc8d6d1584783fee173`, con 15/15 pruebas Feature, 140/140 regresiones, 161/161 Vitest y validaciones estáticas correctas.

Commit funcional de este bloque: `b90408b266e783a28c8bcaadf6ac672a4a883b27` (`feat(appointments): add appointment care center`).

## Problema operativo

La agenda contenía citas reales, estados, servicios, clientes, barberos y sucursales, pero no existía una vista operativa para revisar qué citas requieren atención, cuáles están próximas y cuáles ya tienen un registro terminal del día. Tampoco existían rutas HTTP reales para confirmar, registrar llegada, iniciar, finalizar, cancelar o marcar no asistencia, ni módulos de ventas, pagos, descuentos o reembolsos.

## Funcionalidad implementada

- Se agregó la ruta `GET app/{tenantSlug}/atencion-citas`, nombre `app.appointments.care.index`, y la entrada `Atención de citas` al grupo `Operación` de la navegación.
- La vista consulta exclusivamente citas reales del tenant y sus marcas temporales registradas.
- Se clasifican las citas en `Requiere atención`, `Próximas`, `En servicio`, `Finalizadas`, `Canceladas` y `No asistió`.
- `Requiere atención` incluye estados en vivo y citas `pending`/`confirmed` cuya hora local ya pasó; `Próximas` incluye citas `pending`/`confirmed` con inicio futuro.
- Los estados terminales solo se clasifican cuando existe la marca temporal real correspondiente; no se infieren eventos ausentes.
- El resumen muestra totales reales por sección y el listado se pagina con 15, 25 o 50 registros.
- Los filtros son fecha local, estado real, franja horaria local, sucursal, barbero, `appointment` y tamaño de página. Los filtros inválidos producen errores explícitos en lugar de cambiar silenciosamente la consulta.
- Las franjas horarias locales son `all`, `morning` 00:00–12:00, `afternoon` 12:00–18:00 y `evening` 18:00–24:00.
- La fecha de referencia usa la zona del tenant y cada cita muestra su hora, fecha y origen de zona en `appointments.local_timezone`, según F-03.
- El alcance respeta la triada existente `appointments.view`, `appointments.view_own` y `appointments.view_all_barbers`; un barbero con restricción propia solo ve sus citas.
- Las acciones se derivan en backend y apuntan a rutas reales:
  - `Ver detalle` vuelve al centro con la fecha y el `public_id` de la cita.
  - `Ver cliente` usa `app.customers.show` con `customers.view`.
  - `Ver Perfil 360` usa la misma ruta real del cliente.
  - `Ver barbero` usa `app.barbers.show` con `barbers.view` o con la identidad propia del barbero.
  - `Abrir sucursal` usa `app.branches.edit` con `branches.update`.
  - `Ver en centro de actividad` usa `app.activity.index` con la fecha local y el `public_id` de la cita.
- El timeline usa únicamente `confirmed_at_utc`, `checked_in_at_utc`, `in_service_at_utc`, `completed_at_utc`, `cancelled_at_utc` y `no_show_at_utc`, convertidos a la zona correspondiente.
- El precio mostrado es estimado de catálogo y lleva aviso explícito de que no constituye venta ni comprobante de pago.
- Las transiciones `confirm`, `check_in`, `start_service`, `complete`, `cancel` y `mark_no_show` se muestran como no ejecutables con motivo:
  - Estado incompatible, permiso insuficiente o ausencia de ruta HTTP real.
  - Ninguna se presenta como botón que pueda mutar la cita.
- Se documentan como no disponibles los cambios de estado, la reprogramación, el seguimiento comercial y los avisos automáticos.

## Rutas y componentes involucrados

- Ruta nueva:
  - `app.appointments.care.index`.
- Backend:
  - `AppointmentDayScope`: lógica compartida de tenant, zonas horarias, límites del día, ventanas y filtros; extraída del centro de actividad y reutilizada por el centro de atención.
  - `OperationalActivityService`: refactorizado para delegar en `AppointmentDayScope` sin cambiar su contrato.
  - `AppointmentCareService`: consulta, clasificación, resumen, paginación, zonas horarias, timeline, acciones y estados no disponibles.
  - `AppointmentCareRequest`: autorización por permisos de agenda, normalización de ausentes, validación de filtros, tenant y alcance own-barber.
  - `AppointmentCareController`: renderiza `App/AppointmentCare/Index` con el `TenantContext` activo.
  - `routes/web.php`: registra la ruta dentro del grupo autenticado del tenant.
- Frontend:
  - `App/AppointmentCare/Index`: encabezado, filtros, resumen, avisos, lista de citas, timeline, acciones y paginación.
  - `AppLayout`: nueva entrada de navegación con la triada de permisos de agenda.
  - `resources/js/types/index.ts`: tipos estrictos del contrato Inertia.
  - `resources/js/tests/AppointmentCare.test.tsx`: cobertura de render, acciones no ejecutables, filtros, estado vacío, errores y enlaces reales.
- Pruebas:
  - `tests/Feature/AppointmentCareTest.php`: cobertura de clasificación, exclusiones, filtros, F-03, tenants, IDs manipulados, own-barber, permisos, transiciones bloqueadas, no mutaciones, enlaces, vacío y paginación.

## Validaciones de seguridad

- La autorización usa permisos existentes; no se crearon roles ni permisos.
- Toda consulta está restringida por `tenant_id`, incluidos los ID públicos usados como filtros.
- Un ID público ajeno al tenant produce error de validación o una consulta vacía; nunca filtra datos de otro tenant.
- El alcance own-barber restringe la consulta al barbero autenticado y rechaza filtros de sucursal no autorizados.
- Las acciones se construyen en backend desde el contexto de tenant; el frontend no arma IDs internos.
- No se exponen IDs internos en rutas: se usan `public_id` de cita, cliente, barbero y sucursal.
- Las rutas destino conservan su propia autorización; deshabilitar una acción no sustituye esas políticas.
- No se agregaron rutas POST, PATCH ni DELETE; las acciones no implementadas no ejecutan nada.
- No se modificaron citas, servicios de cita, historial de estados, ventas, pagos ni lealtad durante la consulta.
- Se respetaron D-05, D-07, D-08, D-15, D-19 y D-20B: no hay ventas, pagos, descuentos, reembolsos, promociones, cupones, canjes ni notificaciones nuevas.
- Se respetó el estado de implementación real de D-AR-01 a D-AR-16: no existen rutas HTTP para ejecutar las transiciones y, por instrucción del bloque, no se inventaron. D-AR-17, correspondiente a F-11, permaneció ejecutada sin cambios.

## Pruebas ejecutadas

- `tests/Feature/AppointmentCareTest.php`: 22/22, 212 aserciones.
- `tests/Feature/OperationalActivityTest.php`: 15/15, 214 aserciones tras el refactor de `AppointmentDayScope`.
- Suite completa con los cambios: 722 pruebas, 654 aprobadas, 10 fallos, 38 errores, 20 omitidas.
- Suite completa del commit base `e1ca0e1`: 700 pruebas, 632 aprobadas, los mismos 10 fallos, los mismos 38 errores y las mismas 20 omitidas.
- El delta de este bloque fue +22 pruebas aprobadas y cero fallos o errores nuevos. Los fallos restantes son preexistentes, dependientes de orden/semilla, y no se declaran como verde.
- `npm test`: 166/166, 32 archivos. Una ejecución concurrent con `npm run build` produjo un fallo de foco en `PlatformLayout.test.tsx`; al repetir la suite sin concurrencia pasó 166/166.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1214 módulos transformados.
- Pint y PHP lint en archivos PHP nuevos y modificados: correctos.
- `php artisan route:list --name=app.appointments.care.index`: ruta única `GET|HEAD app/{tenantSlug}/atencion-citas`.
- `git diff --check`: correcto.
- Las pruebas de base se ejecutaron secuencialmente contra el MySQL temporal autorizado.
- No se ejecutaron pruebas de base en paralelo.

## Entorno MySQL desechable

- Contenedor `mb-barber-mysql-appointment-care-10-6`, volumen `mb_barber_mysql_appointment_care_10_6_data`, base `mb_barber_appointment_care_10_6`, imagen MySQL `8.4.13`, host `127.0.0.1`, puerto `3325`, autorizado exclusivamente para este bloque.
- Se verificaron la ausencia previa del contenedor y del volumen y que el puerto `3325` estuviera libre.
- Se verificaron la identidad del contenedor, el volumen montado en `/var/lib/mysql`, el puerto publicado, la versión `8.4.13` y que la base estuviera nueva y vacía (`tables_count=0`) antes de migrar.
- Se comprobó la configuración efectiva de Laravel con variables de entorno en línea: `mysql`, `127.0.0.1`, `3325`, `mb_barber_appointment_care_10_6`, `root`, sin modificar archivos de configuración.
- Se aplicaron migraciones solamente con `php artisan migrate --force` contra la base desechable.
- Respaldo inicial fuera del repositorio:

```text
60EAB602DAE7F8641BBA6F6AE180B0617552268B35C3C37D8EEF00EEF3EEE6CD
```

- Respaldo final fuera del repositorio:

```text
9471006CEC49D0B46C68E3F9DF6CD9CC759D49236A4646D6E66D88EBC7DDF112
```

- Ambos respaldos se generaron con `mysqldump --all-databases --single-transaction --routines --triggers`, se verificó su SHA-256 y se comprobó que contuvieran `CREATE DATABASE` para `mb_barber_appointment_care_10_6`.
- El contenedor y el volumen creados para este bloque fueron eliminados. El password file temporal también fue eliminado.
- Se verificó que los recursos protegidos permanecieran intactos:
  - `mb-barber-mysql-loyalty-d08-943`: `mysql:8.4.13`, running, puerto `3313`.
  - `mb-barber-mysql-loyalty-d08-94`: `mysql:8.4.13`, running, puerto `3312`.
  - `mb-barber-agenda31-validation`: `mysql:8.4.13`, running, puerto `3311`.
  - `mb-barber-mysql-integration`: `mysql:8.4.13`, running, puerto `3310`.
  - `MySQL80`: Running.
- Se verificó que el puerto `3325` quedara libre y que no quedaran contenedor, volumen ni password file de este bloque.
- No se modificaron `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml`, `config/database.php` ni instancias protegidas.
- No se ejecutaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`.

## Decisiones respetadas y bloqueos

- No existen rutas HTTP para ejecutar cambios de estado; todas las transiciones permanecen deshabilitadas y explicadas.
- La secuencia real de D-AR-08 se refleja solo como motivos de estado, nunca como operaciones ejecutables.
- No existe flujo HTTP de reprogramación ni decisión aprobada que permita automatizarlo.
- No existen ventas, pagos, descuentos ni reembolsos reales; el centro no simula seguimiento comercial.
- No se agregó historial de modificaciones de campo: el modelo solo registra estado actual y transiciones.
- No se activaron notificaciones ni recordatorios automáticos.
- La consulta es de solo lectura; no hay confirmaciones de mutación porque no existen mutaciones.

## Archivos modificados

- `app/Http/Controllers/App/AppointmentCareController.php`
- `app/Http/Requests/App/AppointmentCareRequest.php`
- `app/Services/Operations/AppointmentCareService.php`
- `app/Services/Operations/AppointmentDayScope.php`
- `app/Services/Operations/OperationalActivityService.php`
- `routes/web.php`
- `resources/js/layouts/AppLayout.tsx`
- `resources/js/pages/App/AppointmentCare/Index.tsx`
- `resources/js/tests/AppointmentCare.test.tsx`
- `resources/js/types/index.ts`
- `tests/Feature/AppointmentCareTest.php`
- `docs/operacion/BLOQUE-10.6-CENTRO-ATENCION-CITAS.md`

## Riesgos y limitaciones pendientes

- Las acciones sobre citas seguirán bloqueadas hasta que existan rutas y decisiones funcionales reales.
- El enlace a sucursal depende de `branches.update` porque no existe ruta `show`; con `branches.view` no se genera un enlace que no pudiera enfocar la sucursal.
- El centro no sustituye pantallas operativas: solo consulta y enlaza recursos existentes.
- La suite completa no está verde por fallos preexistentes de orden/semilla ajenos a este bloque.
- No se agregaron dependencias ni datos ficticios.
