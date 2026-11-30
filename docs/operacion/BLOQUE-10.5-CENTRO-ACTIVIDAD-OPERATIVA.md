# Bloque 10.5: centro de actividad operativa

## Estado inicial

Al iniciar el bloque, la rama `master` estaba en `e68fbe23a5d54220034eacc8d6d1584783fee173`, igual que `origin/master`, con working tree limpio. El Bloque 10.4 estaba publicado con los commits funcional `3fdb5fe34fd885e5cf790079e23ee0355583111c` y documental `e68fbe23a5d54220034eacc8d6d1584783fee173`, con 11/11 pruebas Feature, 125/125 regresiones, 156/156 Vitest y validaciones estáticas correctas.

Commit funcional de este bloque: `c27610d8395d51a5dc0545b667d406dcedc9e26d` (`feat(activity): add operational activity center`).

## Problema operativo

La agenda, los estados de cita, los servicios por cita y los perfiles de cliente, barbero y sucursal contenían información real, pero no existía una vista única que permitiera recorrer la jornada del día sin inventar eventos ni módulos ausentes. Tampoco existían rutas HTTP para crear o gestionar citas, ni módulos reales de ventas, pagos, descuentos o reembolsos.

## Funcionalidad implementada

- Se agregó la ruta `GET app/{tenantSlug}/actividad`, nombre `app.activity.index`, y la entrada `Centro de actividad` al grupo `Operación` de la navegación.
- La vista consulta exclusivamente citas reales del tenant y sus estados registrados.
- Se clasifican cinco secciones:
  - `Requiere atención`: citas en `checked_in` o `in_service`, y citas `pending`/`confirmed` cuya hora de inicio ya pasó.
  - `Próximas`: citas `pending`/`confirmed` con inicio futuro.
  - `Canceladas`, `Completadas` y `No asistió`: solo cuando existe la marca temporal real correspondiente.
- Los servicios se muestran pendientes únicamente en citas activas; en registros terminales se muestran como servicios registrados.
- Se descartan citas sin marca temporal confiable para estados terminales y eventos de otros días locales.
- El resumen muestra totales reales por sección y el listado se pagina con 15, 25 o 50 registros.
- Los filtros son fecha local, sección, sucursal, barbero, appointment y tamaño de página. Los filtros inválidos producen errores explícitos en lugar de cambiar silenciosamente la consulta.
- La fecha de referencia usa la zona del tenant y cada cita muestra su hora y fecha en `appointments.local_timezone`, según F-03.
- El alcance respeta la triada existente `appointments.view`, `appointments.view_own` y `appointments.view_all_barbers`; un barbero con restricción propia solo ve sus citas.
- Las acciones se derivan en backend y apuntan a rutas reales:
  - `Ver detalle` vuelve al centro con la fecha y el `public_id` de la cita.
  - `Ver cliente` usa `app.customers.show` con `customers.view`.
  - `Ver barbero` usa `app.barbers.show` con `barbers.view` o con la identidad propia del barbero.
  - `Abrir sucursal` usa `app.branches.edit` con `branches.update`.
- Las acciones sin flujo real (`Gestionar cita`, `Crear cita`) se muestran como estados deshabilitados con motivo, nunca como botones ejecutables.
- Se documentan como no disponibles el seguimiento comercial, las modificaciones recientes y los avisos automáticos.

## Rutas y componentes involucrados

- Ruta nueva:
  - `app.activity.index`.
- Backend:
  - `OperationalActivityService`: consulta base por tenant, clasificación, resumen, paginación, zonas horarias, acciones y estados no disponibles.
  - `OperationalActivityRequest`: autorización por permisos de agenda, normalización de ausentes, validación de filtros, tenant y alcance own-barber.
  - `OperationalActivityController`: renderiza `App/Activity/Index` con el `TenantContext` activo.
  - `routes/web.php`: registra la ruta dentro del grupo autenticado del tenant.
- Frontend:
  - `App/Activity/Index`: encabezado, filtros, resumen, avisos, tablas por sección, estados vacíos, acciones y paginación.
  - `AppLayout`: nueva entrada de navegación con la triada de permisos de agenda.
  - `resources/js/types/index.ts`: tipos estrictos del contrato Inertia.
  - `resources/js/tests/OperationalActivity.test.tsx`: cobertura de render, acciones no implementadas, estado vacío, errores, filtros y paginación.
- Pruebas:
  - `tests/Feature/OperationalActivityTest.php`: cobertura de clasificación, exclusiones, secciones, F-03, tenants, sucursal, permisos, own-barber, IDs manipulados, enlaces, acciones no implementadas, vacío/errores, paginación, N+1 y no mutaciones.

## Validaciones de seguridad

- La autorización usa permisos existentes; no se crearon roles ni permisos.
- Toda consulta está restringida por `tenant_id`, incluidos los ID públicos usados como filtros.
- Un ID público ajeno al tenant produce error de validación o una consulta vacía; nunca filtra datos de otro tenant.
- El alcance own-barber restringe la consulta al barbero autenticado y rechaza filtros de otro barbero.
- Las acciones se construyen en backend desde el contexto de tenant; el frontend no arma IDs internos.
- No se exponen IDs internos en rutas: se usan `public_id` de cita, cliente, barbero y sucursal.
- Las rutas destino conservan su propia autorización; deshabilitar una acción no sustituye esas políticas.
- No se agregaron rutas POST, PATCH ni DELETE; las acciones no implementadas no ejecutan nada.
- No se modificaron citas, servicios de cita, ventas, pagos ni lealtad durante la consulta.
- Se respetaron D-05, D-07, D-08, D-15, D-19 y D-20B: no hay ventas, pagos, descuentos, reembolsos, promociones, cupones, canjes, notificaciones ni reglas comerciales nuevas.

## Pruebas ejecutadas

- `tests/Feature/OperationalActivityTest.php`: 15/15, 214 aserciones.
- Suite combinada de regresiones: 140/140, 1710 aserciones.
  - `OperationalActivityTest`, `CustomerProfileOperationsTest`, `CustomerProfile360Test`, `CustomerManagementTest`, `CustomerIdentityModuleTest`, `CommissionRuleManagementTest`, `AgendaStage32Test`, `AgendaStage32HttpTest`, `CustomerLoyaltyReadTest`, `LoyaltyOperationsPanelTest`, `LoyaltyAnalyticsReportTest`, `LoyaltyAnalyticsExportTest` y `ExecutiveReportsTest`.
- `npm test -- --maxWorkers=1`: 161/161, 31 archivos.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1213 módulos transformados.
- Pint y PHP lint en archivos PHP nuevos y modificados: correctos.
- `php artisan route:list --name=app.activity.index`: ruta única `GET|HEAD app/{tenantSlug}/actividad`.
- `git diff --check`: correcto.
- Las pruebas de base se ejecutaron secuencialmente contra el MySQL temporal autorizado.
- No se ejecutó la suite completa ni pruebas en paralelo con base de datos.

## Entorno MySQL desechable

- Contenedor `mb-barber-mysql-activity-ops-10-5`, volumen `mb_barber_mysql_activity_ops_10_5_data`, base `mb_barber_activity_ops_10_5`, imagen MySQL `8.4.13`, host `127.0.0.1`, puerto `3324`, autorizado exclusivamente para este bloque.
- Se verificaron dos veces la ausencia previa del contenedor y del volumen y que el puerto `3324` estuviera libre.
- Se verificaron la identidad del contenedor, el volumen montado en `/var/lib/mysql`, el puerto publicado, la versión `8.4.13` y que la base estuviera nueva y vacía (`tables_count=0`) antes de migrar.
- Se comprobó la configuración efectiva de Laravel con variables de entorno en línea: `mysql`, `127.0.0.1`, `3324`, `mb_barber_activity_ops_10_5`, `root`, sin modificar archivos de configuración.
- Se aplicaron migraciones solamente con `php artisan migrate --force` contra la base desechable.
- Respaldo inicial fuera del repositorio:

```text
3C7AAB6F1E0D785D799DE3C5BF5F875B716A3E35976F5BF32E17F31563BAABA5
```

- Respaldo final fuera del repositorio:

```text
ED9E0D4157FF1FC22A3A3B9B1347586C34D02A3342E9740B160235A15EA4C4B2
```

- Ambos respaldos se generaron con `mysqldump --all-databases --single-transaction --routines --triggers`, se verificó su SHA-256 y se comprobó que fueran legibles.
- El contenedor y el volumen creados para este bloque fueron eliminados. Los únicos diffs observados fueron esos dos recursos.
- Se verificó que los recursos protegidos permanecieran intactos, que `MySQL80` siguiera en ejecución y que el puerto `3324` quedara libre.
- No se modificaron `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml`, `config/database.php` ni instancias protegidas.
- No se ejecutaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`.

## Decisiones respetadas y bloqueos

- No existen rutas HTTP para crear o cambiar citas; las acciones correspondientes permanecen deshabilitadas y explicadas.
- No existen ventas, pagos, descuentos ni reembolsos reales; el centro no simula seguimiento comercial.
- No se agregó historial de modificaciones de campo: el modelo solo registra estado actual y transiciones, por lo que no se clasifican cambios recientes.
- No se activaron notificaciones ni recordatorios automáticos.
- La consulta es de solo lectura; no hay confirmaciones de mutación porque no existen mutaciones.

## Archivos modificados

- `app/Http/Controllers/App/OperationalActivityController.php`
- `app/Http/Requests/App/OperationalActivityRequest.php`
- `app/Services/Operations/OperationalActivityService.php`
- `routes/web.php`
- `resources/js/layouts/AppLayout.tsx`
- `resources/js/pages/App/Activity/Index.tsx`
- `resources/js/tests/OperationalActivity.test.tsx`
- `resources/js/types/index.ts`
- `tests/Feature/OperationalActivityTest.php`
- `docs/operacion/BLOQUE-10.5-CENTRO-ACTIVIDAD-OPERATIVA.md`

## Riesgos y limitaciones pendientes

- Las acciones sobre citas seguirán bloqueadas hasta que existan rutas y decisiones funcionales reales.
- El enlace a sucursal depende de `branches.update` porque no existe ruta `show`; con `branches.view` no se genera un enlace que no pudiera enfocar la sucursal.
- El centro no sustituye pantallas operativas: solo consulta y enlaza recursos existentes.
- No se agregaron dependencias ni datos ficticios.
