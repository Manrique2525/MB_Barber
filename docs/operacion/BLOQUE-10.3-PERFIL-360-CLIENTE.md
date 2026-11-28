# Bloque 10.3: perfil integral del cliente

## Resultado

Se implementó una ficha integral del cliente con datos operativos reales: identidad canónica, resumen general, visitas, preferencias, historial de servicios, lealtad y cronología. La sección comercial declara explícitamente su no disponibilidad porque el esquema actual no contiene comprobantes de venta, pagos, descuentos ni reembolsos.

Base: `4944884574dc027f3b1d40dbf0f71798dc9f4ed1`.

Commit funcional: `5611a79f4f00454cea867c2a44ac9f12ae3986fa` (`feat(customers): add 360 customer profile`).

## Alcance

- Nueva ruta `GET /app/{tenantSlug}/customers/{customer}`, nombre `app.customers.show`, renderizada en `App/Customers/Profile`.
- Enlace `Perfil` agregado al listado de clientes.
- Acceso basado en la política existente `CustomerPolicy@view`; no se crearon roles, permisos, migraciones ni cuentas.
- Owner y Admin pueden consultar la ficha. Staff y Barber solo si ya cuentan con `customers.view`.
- La sección de lealtad exige además `audit.view` existente. Si no está presente, la ficha se muestra con la sección de lealtad restringida; no se otorga acceso nuevo.
- No existe una regla de acceso por sucursal en el sistema actual: el payload declara `branch_restrictions: 'none_configured'`.
- El filtro opcional `branch` acepta `public_id` y se valida contra el tenant activo.
- Solo se exponen identificadores públicos; no se incluyen IDs internos, hashes, secretos ni tokens.
- La consulta se registra con `AuditLogger` mediante `customer.profile.viewed`, usando `context` con el `public_id` del cliente.
- No se modificaron `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml` ni `config/database.php`.

## Fuentes y decisiones de datos

- Cliente canónico: se respeta `merged_into_customer_id`, de modo que la ficha agrega la identidad fusionada sin perder el cliente visible.
- Visitas y servicios: se derivan de `appointments` y `appointment_services`, incluidos estados reales, fechas, barberos, sucursales y servicios snapshotados.
- Frecuencia y recurrencia: se calculan a partir de citas completadas reales, sin inferir compras.
- Preferencias: barbero, sucursal y servicio favoritos se derivan de la actividad operativa real.
- Fechas: se aplica F-03 con `TenantTimezoneResolver` y `appointments.local_timezone`; los recálculos de antigüedad usan la zona horaria del tenant.
- Lealtad: se reutilizan `CustomerLoyaltyReadService`, `CustomerLoyaltySnapshot` y `CustomerLoyaltyHistoryPresenter`; no se duplica la lógica de puntos, vencimientos ni movimientos.
- Cronología: combina citas, servicios realizados y movimientos de lealtad. En empate de fecha, los servicios aparecen antes que las citas y estos antes que los eventos de lealtad.
- No se usa `appointments.total_price_minor` ni `appointment_services.price_minor_snapshot` como comprobante de cobro: son precios estimados de catálogo.
- Comercial: `available: false`; ventas completadas, importe histórico, ticket promedio, últimas compras, descuentos y reembolsos quedan en `null` con una razón explícita de no disponibilidad.
- D-04 y D-05 continúan pendientes. No se activaron canjes, redenciones, anticipos como ventas, cobros automáticos, pasarelas, prorrateos ni facturación fiscal.

## Backend

- `CustomerProfileService`: resuelve identidad canónica, agrega visitas y preferencias, construye historial paginado, bloque comercial no disponible, bloque de lealtad y cronología paginada.
- `CustomerProfileRequest`: autoriza con `CustomerPolicy`, sanea y valida `branch`, `page`, `services_page`, `events_page` y `loyalty_page` con límites de 1 a 100.
- `CustomerProfileController`: localiza el cliente por `public_id`, autoriza, emite la auditoría y renderiza el perfil.
- `routes/web.php`: registra `app.customers.show` antes de las rutas más específicas existentes.
- Corrección de regresión: `CustomerController@index` ahora captura `$escapedSearch` en los closures de búsqueda.
- Corrección de utilidades de prueba: `CreatesTenants::grantLoyaltyCardManageForTest` busca el permiso global por `slug`, acorde al esquema real sin `tenant_id` en `permissions`.
- Corrección de prueba existente: `CustomerIdentityModuleTest` captura los tokens por referencia usando closures regulares en lugar de arrow functions.

## Frontend

- `App/Customers/Profile`: pestañas `Información`, `Visitas y servicios`, `Compras`, `Lealtad` y `Cronología`.
- Tarjetas de resumen, tablas paginadas, estados vacíos, avisos de no disponibilidad y aviso de lealtad restringida.
- `App/Customers/Index`: enlace `Perfil` condicionado a `canView`.
- Tipos Inertia agregados en `resources/js/types/index.ts`.

## Pruebas nuevas

- `tests/Feature/CustomerProfile360Test.php`: 17 pruebas, 287 aserciones.
  - Datos generales y canónicos.
  - Visitas, frecuencia, recurrencia y última/next appointment.
  - Preferencias derivadas de servicios, barberos y sucursales.
  - Historial de servicios paginado.
  - Comercial explícitamente no disponible.
  - Lealtad visible solo con `audit.view` y oculta para Staff/Barber sin ese permiso.
  - Cronología combinada y ordenada.
  - Aislamiento por tenant y validación de sucursal ajena.
  - Auditoría de consulta sin exponer IDs internos.
  - Paginación y límites de validación.
- `resources/js/tests/CustomerProfile.test.tsx`: 1 prueba Vitest.

## Entorno MySQL desechable

- Contenedor `mb-barber-mysql-profile-10-3`, volumen `mb_barber_mysql_profile_10_3_data`, base `mb_barber_profile_10_3`, imagen MySQL `8.4.13`, host `127.0.0.1`, puerto `3322` verificado libre antes de crear el contenedor.
- Se verificaron la ausencia previa del contenedor y del volumen propuestos, la identidad del contenedor, el volumen montado en `/var/lib/mysql`, el puerto publicado, la versión del servidor y que la base estuviera nueva y vacía antes de migrar.
- Se comprobó la configuración efectiva de Laravel con variables de entorno en línea: driver `mysql`, host `127.0.0.1`, puerto `3322`, base `mb_barber_profile_10_3` y usuario `root`.
- Se aplicaron migraciones solamente con `php artisan migrate --force` contra la base desechable. No se usaron comandos destructivos ni SQL manual para simular migraciones.
- Respaldo inicial fuera del repositorio:

```text
EC6E4B827F127B06642E9233060AA4AF5107EC1AC772C8299F5635A39866D98C
```

- Respaldo final fuera del repositorio:

```text
339C9028FDC705FFF8F27AF7DB2EB5862F06BFB1C6BAC03348C7521210743C9F
```

- Ambos respaldos se generaron fuera del repositorio, se verificó su SHA-256 y se comprobó que fueran legibles. El respaldo final usó `mysqldump --single-transaction --quick --set-gtid-purged=OFF --databases mb_barber_profile_10_3`.
- El contenedor y el volumen creados para este bloque fueron eliminados.
- Se verificó que los contenedores y volúmenes protegidos permanecieran intactos y que el puerto `3322` quedara libre.

## Validaciones

- PHPUnit Feature del Bloque 10.3: 17/17, 287 aserciones, ejecutado de forma secuencial contra la base desechable autorizada.
- Vitest: 155/155, 30 archivos, ejecutado con `--maxWorkers=1`.
- Regresiones Feature de clientes, citas, lealtad y ejecutivo:
  - `CustomerManagementTest`, `CustomerIdentityModuleTest`, `CommissionRuleManagementTest`, `AgendaStage32Test`, `AgendaStage32HttpTest`, `CustomerLoyaltyReadTest`, `LoyaltyOperationsPanelTest`, `LoyaltyAnalyticsReportTest`, `LoyaltyAnalyticsExportTest` y `ExecutiveReportsTest`: 97/97, 1049 aserciones.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1211 módulos transformados.
- Pint: correcto.
- PHP lint en archivos PHP nuevos y modificados: correcto.
- `php artisan route:list --path=customers`: ruta `app.customers.show` presente y resuelta por `CustomerProfileController@show`.
- `git diff --check` y `git diff --cached --check`: correctos.
- No se ejecutó la suite completa ni pruebas en paralelo.

## Estado funcional

El Bloque 10.3 quedó implementado y validado con el commit funcional `5611a79f4f00454cea867c2a44ac9f12ae3986fa`. No se declara que existan ventas, pagos, comisiones, descuentos ni reembolsos reales: esas capacidades siguen pendientes de decisiones funcionales y estructuras contables.
