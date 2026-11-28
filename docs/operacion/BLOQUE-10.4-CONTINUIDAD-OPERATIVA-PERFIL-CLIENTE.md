# Bloque 10.4: continuidad operativa desde el perfil del cliente

## Estado inicial

Al iniciar el bloque, la rama `master` estaba en `ea186a71ba69ab9e1f5ae9e748e691dfb0527cb7`, igual que `origin/master`, con working tree limpio. El Bloque 10.3 estaba publicado con los commits funcional `5611a79` y documental `ea186a7`, con 17/17 pruebas Feature, 155/155 Vitest y 97/97 regresiones.

Commit funcional de este bloque: `3fdb5fe34fd885e5cf790079e23ee0355583111c` (`feat(customers): add operational continuity from profile`).

## Problema operativo

El Perfil 360 mostraba información real del cliente, pero obligaba a volver al listado y repetir búsquedas para llegar a las operaciones ya existentes. Además, algunas acciones que parecían convenientes no están implementadas en el sistema, por lo que no debían simularse.

## Funcionalidad implementada

- El perfil ahora incluye un bloque `operations` derivado en backend, sin nuevas consultas innecesarias.
- Se agregó el panel `Continuidad operativa` con diez acciones contextuales:
  - `Editar datos del cliente`: enlace a `app.customers.edit`, habilitado solo con `customers.update`.
  - `Consultar tarjeta de lealtad`: enlace a `app.customers.loyalty-card`, habilitado con `customers.view`.
  - `Revisar duplicados`: enlace de solo lectura a `app.customers.duplicates`; no inicia fusiones.
  - `Abrir historial de servicios`: cambia a la pestaña `Visitas y servicios` dentro del mismo perfil.
  - `Consultar puntos y movimientos`: cambia a la pestaña `Lealtad` solo cuando `audit.view` permite ver lealtad.
  - `Abrir barbero frecuente`: enlace a `app.barbers.show` cuando existe un barbero preferido no empatado y el usuario tiene `barbers.view`.
  - `Abrir sucursal frecuente`: enlace a `app.branches.edit` cuando existe una sucursal preferida no empatada y el usuario tiene `branches.update`.
  - `Gestionar citas`, `Crear cita` y `Consultar ventas`: estados no disponibles con motivo explícito, sin botones ejecutables.
- Las acciones no disponibles se renderizan como estados deshabilitados, nunca como botones o enlaces inactivos.
- El encabezado del perfil se simplificó para evitar duplicar acciones ya presentes en el panel.
- Los enlaces externos usan `preserveScroll` y `preserveState`; el contexto `branch` del perfil se expone en `profile.operations.branch_filter`.
- Las preferencias de barbero y sucursal ahora incluyen `public_id` para construir enlaces reales sin exponer IDs internos.

## Rutas y componentes involucrados

- Rutas reutilizadas, sin crear rutas nuevas:
  - `app.customers.show`
  - `app.customers.edit`
  - `app.customers.duplicates`
  - `app.customers.loyalty-card`
  - `app.barbers.show`
  - `app.branches.edit`
- Backend:
  - `CustomerProfileService`: construye `profile.operations`, calcula los enlaces con `route()` y captura los permisos desde `TenantContext`.
  - `CustomerProfileController`: pasa el `TenantContext` al servicio; mantiene autorización y auditoría previas.
- Frontend:
  - `CustomerOperationsPanel`: panel responsive con agrupación, estados de carga, estados no disponibles y soporte de tema claro/oscuro/sistema mediante las clases existentes.
  - `App/Customers/Profile`: consume el panel y conserva el resto de pestañas del Perfil 360.
  - `resources/js/types/index.ts`: tipos estrictos para `CustomerProfileOperation` y `CustomerProfileOperations`.

## Validaciones de seguridad

- El acceso inicial sigue pasando por `CustomerProfileRequest`, `CustomerPolicy@view`, la verificación de tenant del controlador y la auditoría `customer.profile.viewed`.
- Las acciones se derivan en backend desde el cliente resuelto y el contexto de tenant activo; el frontend no construye identificadores de cliente.
- Las rutas destino conservan su propia autorización; ocultar o deshabilitar acciones no sustituye esas políticas.
- No se exponen IDs internos: las rutas usan `public_id` de cliente, barbero y sucursal.
- El filtro `branch` se valida contra el tenant y se refleja solo como contexto; no se acepta un `branch` ajeno.
- No se expusieron acciones POST, PATCH ni DELETE desde el perfil; por ello no se requirieron confirmaciones de mutación en este bloque.
- No se crearon ni modificaron roles, permisos, usuarios ni identidades.
- No se introdujeron fusiones, emisión/rotación de tarjetas, devengos ni cálculos de puntos.
- Se respetaron D-07, D-14, D-15, D-20 bloque B, D-08 y D-05: no hay tarjeta nueva, identidad global nueva, participación multi-tenant, promociones, cupones, canjes ni reglas comerciales nuevas.

## Pruebas ejecutadas

- `tests/Feature/CustomerProfileOperationsTest.php`: 11/11, 160 aserciones.
  - Acciones según permisos de Owner y Barber.
  - Enlaces al cliente y al tenant correctos.
  - Enlaces a barbero y sucursal reales.
  - Aislamiento entre tenants.
  - Contexto por sucursal.
  - Identificadores manipulados.
  - Cliente inexistente y sin permiso.
  - Acciones no disponibles.
  - Ausencia de mutaciones accidentales.
  - Regresión del Perfil 360.
  - Regresión de citas, comercio y lealtad.
- Suite combinada de regresiones:
  - `CustomerProfileOperationsTest`, `CustomerProfile360Test`, `CustomerManagementTest`, `CustomerIdentityModuleTest`, `CommissionRuleManagementTest`, `AgendaStage32Test`, `AgendaStage32HttpTest`, `CustomerLoyaltyReadTest`, `LoyaltyOperationsPanelTest`, `LoyaltyAnalyticsReportTest`, `LoyaltyAnalyticsExportTest` y `ExecutiveReportsTest`: 125/125, 1496 aserciones.
- Vitest: 156/156, 30 archivos, ejecutado con `--maxWorkers=1`.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1212 módulos transformados.
- Pint y PHP lint en archivos PHP nuevos y modificados: correctos.
- Verificación de rutas: no existen rutas `appointments`, `citas`, `ventas` ni `sales`; por eso esas acciones se muestran como no disponibles.
- `git diff --check` y `git diff --cached --check`: correctos.
- No se ejecutó la suite completa ni pruebas en paralelo con base de datos.

## Entorno MySQL desechable

- Contenedor `mb-barber-mysql-profile-ops-10-4`, volumen `mb_barber_mysql_profile_ops_10_4_data`, base `mb_barber_profile_ops_10_4`, imagen MySQL `8.4.13`, host `127.0.0.1`, puerto `3323`, autorizado exclusivamente para este bloque.
- Se verificaron dos veces la ausencia previa del contenedor y del volumen y que el puerto `3323` estuviera libre.
- Se verificaron la identidad del contenedor, el volumen montado en `/var/lib/mysql`, el puerto publicado, la versión del servidor y que la base estuviera nueva y vacía (`tables_count=0`) antes de migrar.
- Se comprobó la configuración efectiva de Laravel con variables de entorno en línea: `mysql`, `127.0.0.1`, `3323`, `mb_barber_profile_ops_10_4`, `root`, sin modificar archivos de configuración.
- Se aplicaron migraciones solamente con `php artisan migrate --force` contra la base desechable.
- Respaldo inicial fuera del repositorio:

```text
1BE2C6ECA15DA4B9A8831C332B18CAF8851221ED8E356952A9B033808E1789B1
```

- Respaldo final fuera del repositorio:

```text
D1D207AC8906B4198DBB49AA7623FD9D2B9FBEEAD1601EBDEEE27BA31EE07A1E
```

- Ambos respaldos se generaron con `mysqldump --all-databases --single-transaction --routines --triggers`, se verificó su SHA-256 y se comprobó que fueran legibles.
- El contenedor y el volumen creados para este bloque fueron eliminados. Los únicos diffs observados fueron esos dos recursos.
- Se verificó que los recursos protegidos permanecieran intactos y que el puerto `3323` quedara libre.

## Decisiones respetadas y bloqueos

- No había rutas HTTP de citas: no se inventaron `index`, `create`, `show`, `update` ni formularios de reservación. Las acciones quedaron documentadas como no disponibles.
- No existen módulos reales de ventas, pagos, descuentos ni reembolsos: `Consultar ventas` no ejecuta nada y lo explica.
- El recurso de sucursales no expone `show`; solo se ofrece `edit` cuando existe `branches.update`. Con `branches.view` no se genera un enlace que no pudiera enfocar la sucursal.
- La emisión y rotación de tarjetas siguen en la página existente y requieren `loyalty_cards.manage`; desde este perfil solo se abre la consulta.
- No se activaron D-08 ni D-05.

## Archivos modificados

- `app/Http/Controllers/App/CustomerProfileController.php`
- `app/Services/Customers/CustomerProfileService.php`
- `resources/js/components/app/CustomerOperationsPanel.tsx`
- `resources/js/pages/App/Customers/Profile.tsx`
- `resources/js/tests/CustomerProfile.test.tsx`
- `resources/js/types/index.ts`
- `tests/Feature/CustomerProfileOperationsTest.php`
- `docs/operacion/BLOQUE-10.4-CONTINUIDAD-OPERATIVA-PERFIL-CLIENTE.md`

## Riesgos y limitaciones pendientes

- La continuidad a citas y ventas seguirá bloqueada hasta que existan rutas y decisiones funcionales reales.
- El enlace a sucursal depende de `branches.update` porque no hay ruta `show`; si el usuario solo puede ver sucursales, se muestra el motivo.
- El panel no sustituye las pantallas operativas: solo enlaza a ellas o cambia pestañas dentro del perfil.
- No se agregaron dependencias ni datos ficticios.
