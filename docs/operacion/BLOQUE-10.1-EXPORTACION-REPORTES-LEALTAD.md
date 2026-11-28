# Bloque 10.1: exportación de reportes de lealtad

## Resultado

Se implementaron exportaciones CSV y XLSX de los reportes analíticos del Bloque 10.0 para el personal autorizado de cada tenant. Los archivos se derivan de las mismas consultas de solo lectura, respetan los filtros vigentes y no activan canjes, ajustes, D-05 ni operaciones comerciales pendientes.

Base: `90eb27e1879927f8deff6a669da6e97ffe819972`.

Commit funcional: `2b941d9c268132778abec42e824879dfd1c8fcfa` (`feat(loyalty): add loyalty analytics exports`).

## Alcance

- Nueva ruta `GET /app/{tenantSlug}/loyalty/analytics/export`, nombre `app.loyalty.analytics.export`.
- Acceso restringido a usuarios con `audit.view` y `customers.view`, reutilizando `AuditLogPolicy`, `CustomerPolicy` y `TenantContext`.
- Reportes exportables: resumen, saldos por cliente, movimientos, vencimientos, actividad por programa y evolución por periodo.
- Reporte completo: solo Excel, con una hoja por reporte.
- CSV: un reporte por archivo; XLSX: reporte individual o libro completo.
- Límite máximo de 5.000 registros por exportación, con error JSON 422 seguro.
- No se crearon permisos, roles, migraciones ni cuentas.
- No se modificaron `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml`, `config/database.php` ni protecciones de pruebas.
- No se activaron canjes, redenciones, ajustes manuales, transferencias, promociones, cupones ni D-05.
- `pending_points` continúa `null` con estado `not_available`; en archivos se muestra “No disponible”.
- No se exponen tokens, hashes, credenciales, claves de idempotencia, IDs internos de ledger ni datos de otros tenants.
- No se agregaron dependencias; XLSX se genera con `ZipArchive` y `XMLWriter`, CSV con `php://output`.

## Backend

- `LoyaltyAnalyticsDefinitions`: catálogo de reportes exportables, formatos permitidos, etiquetas, nombres de archivo y límite `MAX_EXPORT_ROWS = 5000`.
- `LoyaltyAnalyticsExportRequest`: valida `report` y `format`, rechaza valores manipulados y exige Excel para `report=all`.
- `LoyaltyAnalyticsExportException`: errores controlados sin exponer detalles internos.
- `LoyaltyAnalyticsRequest`: helpers `stringQuery()` e `integerQuery()` para saneamiento consistente de filtros compartidos.
- `LoyaltyAnalyticsReadService`:
  - Reutiliza las mismas agregaciones del reporte 10.0 para KPIs, series, programas y vencimientos.
  - Expone `isAvailable()`, `exportSummary()`, `accountBalancesForExport()` y `movementsForExport()`.
  - Conserva `type_label` para la tabla Inertia y expone etiquetas seguras para las exportaciones.
  - Usa `cursor()` para recorrer cuentas y movimientos sin cargar todo en memoria.
  - Verifica coherencia de saldos y disponibilidad de tablas antes de exportar.
- `LoyaltyAnalyticsExportService`:
  - Aplica filtros y límite antes de generar el archivo.
  - Construye las seis hojas del libro completo: `Resumen`, `Saldos por cliente`, `Movimientos`, `Vencimientos`, `Programas` y `Evolución`.
  - Incluye metadata de filtros en cada hoja y encabezados en español.
  - Nombres derivados de whitelist: `mb-barber-lealtad-{reporte}-{desde}-{hasta}.{ext}`.
- `SafeCellValue`: neutraliza fórmulas y caracteres de control.
- `SafeCsvWriter`: UTF-8 con BOM, encabezados sanitizados, `nosniff` y descarga streamed.
- `XlsxWriter`: paquete XLSX mínimo válido, celdas `inlineStr` o numéricas, sin fórmulas, estilos, anchos y nombres de hoja saneados.
- `LoyaltyAnalyticsController`: autoriza, resuelve tenant, delega la exportación y devuelve JSON 422 ante errores controlados.

## Frontend

- `App/LoyaltyAnalytics/Index`: tarjeta “Exportar reporte” con selectores de reporte y formato.
- Los reportes disponibles se filtran según el formato; `Todos los reportes` solo aparece para Excel.
- La descarga usa `fetch` con credenciales same-origin, conserva los filtros actuales y crea un blob temporal.
- Se muestran estados de generación y errores seguros devueltos por el servidor.
- Tipos Inertia agregados en `resources/js/types/index.ts`.

## Pruebas nuevas

- `tests/Unit/Loyalty/LoyaltyAnalyticsExportDefinitionsTest.php`: 2 pruebas.
- `tests/Unit/Loyalty/SafeCellValueTest.php`: 2 pruebas.
- `tests/Unit/Loyalty/SafeCsvWriterTest.php`: 1 prueba.
- `tests/Unit/Loyalty/XlsxWriterTest.php`: 1 prueba.
- Unit combinado: 11 pruebas, 60 aserciones.
- `tests/Feature/Loyalty/LoyaltyAnalyticsExportTest.php`: 9 pruebas, 132 aserciones.
  - Totales CSV/XLSX iguales al reporte 10.0.
  - Cada reporte y libro completo válido.
  - Filtros individuales y combinados.
  - Aislamiento por tenant y autorización.
  - Parámetros manipulados y path traversal.
  - Fórmulas, secretos e IDs internos no expuestos.
  - Límite máximo de 5.000 registros.
  - Reportes vacíos y programas desactivados.
  - No mutación de ledger, lotes ni cuentas.
- `resources/js/tests/LoyaltyAnalytics.test.tsx`: 5 pruebas Vitest, incluidas descarga y error seguro.

## Entorno MySQL desechable

- Contenedor `mb-barber-mysql-loyalty-export-10-1`, volumen `mb_barber_mysql_loyalty_export_10_1_data`, base `mb_barber_loyalty_export_10_1`, host `127.0.0.1`, puerto `3317` verificado libre, MySQL `8.4.13`.
- Se verificaron identidad del contenedor, volumen, puerto, host y base antes de ejecutar migraciones.
- Se verificó la configuración efectiva de Laravel antes de migrar: driver `mysql`, host, puerto, base y usuario esperados.
- Respaldo inicial antes de migraciones:

```text
A71462A1F91778466A7320259A83F86D27E9B4FBE27830CFE02E111CA9D7C345
```

- Respaldo final después de las pruebas:

```text
A2EC6588544E3B5B5E0B1BCDD03D85235F4907B8EDCDF36E868B0832E54D98FD
```

- Se verificó la integridad SHA-256 y la legibilidad de ambos respaldos.
- Para la prueba del motor de ledger, que exige tenants y clientes semilla, se crearon dos tenants con un cliente cada uno dentro de la base desechable antes de ejecutarla.
- El entorno se recreó una sola vez, con los mismos recursos autorizados, para repetir la validación tras corregir una regresión detectada en revisión.
- El contenedor, el volumen y los archivos temporales creados para este bloque fueron eliminados.
- Los contenedores y volúmenes protegidos quedaron intactos; el puerto `3317` quedó libre.

## Validaciones

- PHPUnit Feature del Bloque 10.1: 9/9, 132 aserciones, ejecutado de forma secuencial contra la base desechable autorizada.
- PHPUnit Feature del reporte 10.0: 5/5, 120 aserciones.
- PHPUnit Feature del panel 9.9: 11/11, 223 aserciones.
- PHPUnit Feature del motor de ledger: 30/30, 88 aserciones.
- PHPUnit Unit: 11/11, 60 aserciones.
- Vitest: 8/8 entre `LoyaltyAnalytics.test.tsx` y `LoyaltyOperations.test.tsx`.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1206 módulos transformados.
- Pint en archivos PHP nuevos y modificados: correcto.
- PHP lint en archivos PHP nuevos y modificados: correcto.
- `php artisan route:list --name=app.loyalty.analytics`: rutas `app.loyalty.analytics` y `app.loyalty.analytics.export`.
- `git diff --check` y `git diff --cached --check`: correctos.
- No se ejecutó la suite completa ni pruebas paralelas.

## Estado funcional

El Bloque 10.1 quedó verificado con commit funcional `2b941d9c268132778abec42e824879dfd1c8fcfa`. No se declara el módulo completo de lealtad terminado: siguen pendientes D-05 y todas las decisiones de canjes, premios e integraciones comerciales.
