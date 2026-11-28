# Bloque 10.2: dashboard ejecutivo y reportes generales

## Resultado

Se implementaron un dashboard ejecutivo y un módulo de reportes generales de solo lectura para el personal autorizado de cada tenant. Las métricas derivan exclusivamente de citas, líneas de servicio y clientes reales. No se calculan ventas, ingresos, pagos, comisiones, ticket promedio, utilidad ni márgenes porque el esquema actual no contiene comprobantes contables reales.

Base: `b061597f327f91afe3589e1e6640cffb133f24e3`.

Commit funcional: `cee30f95f47a73d280cef8f2a9ef7dc9a2abc440` (`feat(executive): add executive dashboard and reports`).

Commit de corrección: `a99acec84f472602a22912b6be26e13ee3830fa7` (`fix(executive): correct report filters and resolver imports`).

## Alcance

- Nuevas rutas:
  - `GET /app/{tenantSlug}/ejecutivo`, nombre `app.executive.dashboard`.
  - `GET /app/{tenantSlug}/ejecutivo/reportes`, nombre `app.executive.reports`.
  - `GET /app/{tenantSlug}/ejecutivo/reportes/export`, nombre `app.executive.reports.export`.
- Acceso restringido a usuarios con `audit.view`, `customers.view`, `branches.view`, `barbers.view` y `services.view` en el tenant activo.
- No se crearon roles, permisos, migraciones ni cuentas.
- Owner y Admin pueden consultar el módulo; Staff y Barber no, salvo que se les otorguen explícitamente los permisos existentes de lectura.
- No existe una regla de acceso por sucursal en el sistema actual; el filtro `branch` solo se valida contra el espacio activo.
- Si `TenantContext::mustLimitToOwnBarber()` es verdadero, se fuerza el barbero propio del usuario; si no existe, el conjunto de datos queda vacío.
- Rango máximo de consulta: 365 días.
- Paginación permitida: 15, 25 y 50 filas.
- Exportaciones: CSV y XLSX para reportes individuales; `Libro ejecutivo completo` únicamente XLSX.
- Límite máximo de 5.000 filas por exportación, con error JSON 422 seguro.
- No se exponen IDs internos, hashes, secretos ni datos de otros tenants.
- No se agregaron dependencias; XLSX usa `ZipArchive` y `XMLWriter`, CSV usa `php://output` y `SafeCellValue`.
- No se modificaron `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml` ni `config/database.php`.

## Fuentes y decisiones de datos

- Las citas se leen desde `appointments`, con estados reales: pendiente, confirmada, check-in, en servicio, completada, cancelada y no asistió.
- Los servicios reservados se leen desde `appointment_services`, incluidos los nombres snapshotados por cita.
- Cliente nuevo: alta no fusionada con `customers.created_at` dentro del periodo, interpretado en la zona horaria del tenant.
- Cliente recurrente: cliente no fusionado con al menos dos citas completadas dentro del periodo.
- Clientes con citas completadas: clientes no fusionados con al menos una cita completada dentro del periodo.
- El filtro por servicio selecciona citas que contienen ese servicio; el indicador “Servicios reservados” cuenta todas las líneas snapshotadas de las citas resultantes.
- El periodo anterior tiene la misma duración y es inmediatamente anterior al periodo consultado.
- Para citas se calculan límites por cada `appointments.local_timezone` presente; para altas de clientes se usa la zona horaria del tenant.
- Se respeta F-03: una cita a las `00:30` de `Asia/Tokyo` del primer día del periodo entra; una cita a las `23:30` del último día del periodo anterior queda en el periodo anterior.
- No se usa `appointments.total_price_minor` como importe cobrado: es un precio estimado de catálogo y no un comprobante de pago.

## Métricas declaradas como no disponibles

- Ventas e ingresos por periodo.
- Ticket promedio y comparación comercial.
- Pagos y métodos de pago.
- Comisiones y ledger de comisiones.
- Utilidad, margen o ganancias.

D-21 continúa pendiente: existe la intención de una venta por cita, pero no hay módulo de ventas real. D-04 y D-05 también continúan pendientes. No se activaron canjes, redenciones, anticipos como ventas, cobros automáticos, pasarelas, prorrateos ni facturación fiscal.

## Backend

- `ExecutiveReportDefinitions`: catálogo de siete reportes más el libro completo, estados, formatos, nombres de archivo, límite de exportación y razones de las métricas no disponibles.
- `ExecutiveReportRequest`: saneamiento y validación de fechas, sucursal, barbero, servicio, estado, paginación y reporte; rechaza rangos mayores a 365 días y filtros ajenos al tenant.
- `ExecutiveReportExportRequest`: valida formato y exige Excel para `report=all`.
- `ExecutiveReportExportException`: errores controlados sin exponer detalles internos.
- `ExecutivePeriod`: calcula rango actual, rango anterior, granularidad diaria/semanal/mensual, límites UTC por zona horaria de citas y límites del tenant para altas de clientes.
- `ExecutiveReportQuery`: resuelve IDs públicos, aplica restricción de tenant, scope de barbero propio, filtros combinados y límites temporales sin duplicar citas.
- `ExecutiveDashboardService`: KPIs operativos, comparación contra el periodo anterior, evolución temporal y distribuciones por estado, barbero, sucursal y servicio.
- `ExecutiveReportService`: tablas paginadas y generadores de exportación reutilizando las mismas agregaciones del dashboard.
- `ExecutiveReportExportService`: valida límite antes de generar archivos, construye metadata de filtros, encabezados en español y siete hojas del libro ejecutivo.
- `ExecutiveController`: renderiza páginas Inertia, delega exportaciones y devuelve JSON 422 ante errores controlados.
- `routes/web.php`: registra las tres rutas del módulo.

Reportes disponibles:

- `Resumen operativo`.
- `Evolución diaria de citas`.
- `Servicios más reservados`.
- `Actividad por barbero`.
- `Actividad por sucursal`.
- `Clientes nuevos y recurrentes`.
- `Detalle de citas`.
- `Libro ejecutivo completo` solo para XLSX.

## Frontend

- `App/Executive/Dashboard`: KPIs, comparación, gráfica de evolución, distribuciones y aviso de métricas no disponibles.
- `App/Executive/Reports`: selector de reporte, filtros compartidos, tabla paginada, descarga CSV/XLSX y estados de error seguros.
- `ExecutiveFiltersForm`: rango de fechas, sucursal, barbero, servicio, estado y tamaño de página.
- `ExecutiveTrendChart`: evolución operativa sin importes.
- Tipos Inertia agregados en `resources/js/types/index.ts`.
- `AppLayout`: entradas “Dashboard ejecutivo” y “Reportes generales” bajo “Operación”, visibles solo con los permisos de lectura requeridos.

## Pruebas nuevas

- `tests/Unit/Executive/ExecutiveDefinitionsTest.php`: 3 pruebas, 13 aserciones.
- `tests/Feature/Executive/ExecutiveDashboardTest.php`: 6 pruebas.
- `tests/Feature/Executive/ExecutiveReportsTest.php`: 6 pruebas.
- `tests/Feature/Executive/ExecutiveReportExportTest.php`: 4 pruebas.
- Feature del Bloque 10.2: 15 pruebas, 233 aserciones.
  - Indicadores derivados de citas, servicios y clientes reales.
  - Exclusión explícita de métricas comerciales.
  - Autorización de Owner/Admin y rechazo de Staff/Barber sin permisos.
  - Aislamiento por tenant.
  - Scope de barbero propio.
  - Filtros individuales y combinados.
  - Límites por zona horaria y periodo anterior.
  - Clasificación de clientes nuevos, recurrentes y fusionados.
  - Paginación y ausencia de doble conteo de citas.
  - Exportaciones CSV/XLSX equivalentes a la tabla mostrada.
  - Neutralización de fórmulas y caracteres de control.
  - Validación de fechas, filtros ajenos y formato del libro completo.
- `resources/js/tests/ExecutiveDashboard.test.tsx` y `resources/js/tests/ExecutiveReports.test.tsx`: 7 pruebas Vitest.
- Durante la validación se detectaron y corrigieron tres defectos: imports incorrectos de `TenantTimezoneResolver`, cálculo firmado de diferencia de días que permitía rangos largos invertidos y configuración de `sort_order` en líneas de servicio de las fixtures.

## Entorno MySQL desechable

- Contenedor `mb-barber-mysql-reports-10-2`, volumen `mb_barber_mysql_reports_10_2_data`, base `mb_barber_reports_10_2`, imagen MySQL `8.4.13`, host `127.0.0.1`, puerto `3321` verificado libre antes de crear el contenedor.
- Se verificaron la ausencia previa del contenedor y del volumen propuestos, la identidad del contenedor, el volumen montado, el puerto, el host, la versión del servidor y que la base estaba nueva y vacía antes de migrar.
- Se comprobó la configuración efectiva de Laravel con variables de entorno en línea: driver `mysql`, host `127.0.0.1`, puerto `3321`, base `mb_barber_reports_10_2` y usuario `root`.
- Se aplicaron migraciones solamente con `php artisan migrate --force` contra la base desechable. No se usaron comandos destructivos ni SQL manual para simular migraciones.
- Respaldo inicial fuera del repositorio:

```text
97F569173822CDB7C3DC81B5CE0DDF0A53A8DB4119AF4BEF5972E677757F8759
```

- Respaldo final fuera del repositorio:

```text
6DCB5B9002D9415012A0A5ABF9E5B58FA0049EBFBA8D1C4DC2FC4B1AEF90E5C6
```

- Ambos respaldos se generaron con `mysqldump --all-databases --single-transaction --routines --triggers`, se verificó su SHA-256 y se comprobó que fueran legibles.
- El contenedor, el volumen y los archivos temporales creados para este bloque fueron eliminados.
- Se verificó que los contenedores y volúmenes protegidos permanecieran intactos y que el puerto `3321` quedara libre.

## Validaciones

- PHPUnit Feature del Bloque 10.2: 15/15, 233 aserciones, ejecutado de forma secuencial contra la base desechable autorizada.
- PHPUnit Unit del Bloque 10.2: 3/3, 13 aserciones.
- Regresiones Feature:
  - `LoyaltyAnalyticsExportTest`, `LoyaltyAnalyticsReportTest` y `LoyaltyOperationsPanelTest`: 25/25, 475 aserciones.
- Vitest: 7/7 entre `ExecutiveDashboard.test.tsx` y `ExecutiveReports.test.tsx`.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1210 módulos transformados.
- Pint en archivos PHP nuevos y modificados: correcto.
- PHP lint en archivos PHP nuevos y modificados: correcto.
- `php artisan route:list --path=ejecutivo`: rutas `app.executive.dashboard`, `app.executive.reports` y `app.executive.reports.export`.
- `git diff --check` y `git diff --cached --check`: correctos.
- No se ejecutó la suite completa ni pruebas en paralelo.

## Estado funcional

El Bloque 10.2 quedó verificado con los commits funcional `cee30f95f47a73d280cef8f2a9ef7dc9a2abc440` y de corrección `a99acec84f472602a22912b6be26e13ee3830fa7`. No se declara que existan ventas, pagos ni comisiones reales: esas capacidades siguen pendientes de decisiones funcionales y estructuras contables.
