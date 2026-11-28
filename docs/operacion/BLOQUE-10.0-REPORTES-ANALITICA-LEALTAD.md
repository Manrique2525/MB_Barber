# Bloque 10.0: reportes y analítica de lealtad

## Resultado

Se implementó un reporte analítico de solo lectura para el personal autorizado de cada tenant. Los indicadores se derivan del ledger, las cuentas y los lotes existentes; no se activan canjes, ajustes, D-05 ni operaciones comerciales pendientes.

Base: `037a581d321ccb7f09d0ad5257d4cfb64ce4bbdb`.

Commit funcional: `6f21ffc77f01b0f4fa43ffc0b090ad54c8a8010f` (`feat(loyalty): add loyalty analytics report`).

## Alcance

- Nueva ruta `GET /app/{tenantSlug}/loyalty/analytics`, nombre `app.loyalty.analytics`.
- Acceso restringido a usuarios con `audit.view` y `customers.view`, reutilizando `AuditLogPolicy`, `CustomerPolicy` y `TenantContext`.
- La entrada “Analítica de lealtad” exige ambos permisos.
- No se crearon permisos, roles, migraciones ni cuentas.
- No se modificaron `.env`, `.env.testing`, `.env.migration`, `.env.stage2integration`, `phpunit.xml`, `config/database.php` ni protecciones de pruebas.
- No se activaron canjes, redenciones, ajustes manuales, transferencias, promociones, cupones ni D-05.
- `pending_points` se entrega `null` con estado `not_available`; no se simuló saldo pendiente.
- No se exponen tokens, hashes, IDs internos de ledger ni datos de otros tenants.
- No se agregaron dependencias; las gráficas son SVG/CSS puro.

## Backend

- `LoyaltyAnalyticsDefinitions`: catálogo de movimientos del ledger, filtros admitidos, tamaños de página, rango máximo de 365 días y ventana de vencimiento de 30 días.
- `LoyaltyBalance::fromAggregate()`: reconstruye el saldo contable a partir de agregados SQL sin relajar las reglas de no negatividad.
- `LoyaltyAnalyticsRequest`: sanea programa, movimiento, estado, paginación y fechas; rechaza rangos mayores a 365 días y fechas inconsistentes.
- `LoyaltyAnalyticsController`: autoriza el acceso, resuelve el tenant activo y entrega props Inertia.
- `LoyaltyAnalyticsReadService`:
  - Cuentas totales, con actividad y sin actividad en el periodo.
  - Puntos disponibles al cierre del rango, devengados por `sale.earn`, vencidos por `lot.expire`, revertidos por reembolsos/cancelaciones y ajustes.
  - Lotes activos o parcialmente consumidos que vencen en los siguientes 30 días.
  - Series por día, semana o mes según el rango.
  - Distribución por tipo de movimiento y por programa.
  - Comparativa de disponibles, vencidos y pendientes no disponibles.
  - Historial paginado en servidor con identificadores públicos.
  - Estado `available: false` si faltan tablas o si los saldos agregados son inconsistentes.
  - Todas las consultas filtran por `tenant_id` y no escriben en ledger ni lotes.

## Frontend

- `App/LoyaltyAnalytics/Index`: filtros de fecha, programa, movimiento, estado y paginación; KPIs, gráficas, distribución y tabla de movimientos.
- Gráficas propias: `TrendChart`, `DistributionChart` y `PointsComparisonChart`.
- Tipos Inertia agregados en `resources/js/types/index.ts`.
- Entrada “Analítica de lealtad” agregada al grupo “Operación” de `AppLayout`.
- Se mantuvieron los patrones TailAdmin y los componentes existentes de estado vacío y paginación.

## Pruebas nuevas

- `tests/Unit/Loyalty/LoyaltyAnalyticsDefinitionsTest.php`: 3 pruebas, 13 aserciones.
- `tests/Feature/Loyalty/LoyaltyAnalyticsReportTest.php`: 5 pruebas, 120 aserciones.
  - Indicadores reales, gráficas, movimientos y puntos pendientes no disponibles.
  - Autorización, aislamiento por tenant, saneamiento de filtros, paginación y rango máximo.
  - No exposición de secretos, hashes ni IDs internos.
  - Consultas posteriores no mutan ledger ni lotes.
- `resources/js/tests/LoyaltyAnalytics.test.tsx`: 3 pruebas Vitest.

## Entorno MySQL desechable

- Contenedor `mb-barber-mysql-loyalty-analytics-10-0`, volumen `mb_barber_mysql_loyalty_analytics_10_0_data`, base `mb_barber_loyalty_analytics_10_0`, host `127.0.0.1`, puerto `3316` verificado libre, MySQL `8.4.13`.
- Se verificó la configuración efectiva de Laravel antes de migrar: driver `mysql`, host, puerto, base y usuario esperados.
- Respaldo inicial antes de migraciones:

```text
2677F12712ED574FEB7378EA17EF9C9085169C2EB005E7C23A54E8B9AFCBD247
```

- Respaldo final después de las pruebas:

```text
D92A19AFB8136DDCE65844EEB4F5F688EBA21C664FA6ACE53FCCFC7F52A0B8A8
```

- Se verificó la integridad SHA-256 y la legibilidad de ambos respaldos.
- Para la prueba del motor de ledger, que exige tenants semilla, se crearon dos tenants y clientes dentro de la base desechable antes de ejecutarla.
- El contenedor, el volumen y los archivos temporales creados para este bloque fueron eliminados.
- Los contenedores y volúmenes protegidos quedaron intactos; el puerto `3316` quedó libre.

## Validaciones

- PHPUnit Feature del Bloque 10.0: 5/5, 120 aserciones, ejecutado de forma secuencial contra la base desechable autorizada.
- PHPUnit Feature de regresión del panel 9.9: 11/11, 223 aserciones.
- PHPUnit Feature del motor de ledger: 30/30, 88 aserciones.
- PHPUnit Unit: 5/5, 22 aserciones.
- Vitest: 6/6.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1206 módulos transformados.
- Pint en archivos PHP nuevos y modificados: correcto.
- PHP lint en archivos PHP nuevos y modificados: correcto.
- `git diff --check` y `git diff --cached --check`: correctos.
- No se ejecutó la suite completa ni pruebas paralelas.

## Estado funcional

El Bloque 10.0 quedó verificado con commit funcional `6f21ffc77f01b0f4fa43ffc0b090ad54c8a8010f`. No se declara el módulo completo de lealtad terminado: siguen pendientes D-05 y todas las decisiones de canjes, premios e integraciones comerciales.
