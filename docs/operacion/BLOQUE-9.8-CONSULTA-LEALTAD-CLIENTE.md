# Bloque 9.8: consulta de lealtad del cliente

## Resultado

Se implementó la consulta de saldo e historial de puntos para el cliente autenticado dentro del portal multi-tenant, reutilizando el ledger, los lotes y los servicios contables existentes. La consulta es de solo lectura y no activa D-05, canjes ni premios.

Base: `69346b6af598b6ed29541f6740b98283711ba3d9`.

Commit funcional: `173ad6a49f7a2e079db9f80cc1bf68a7e5e6ee33` (`feat(loyalty): add customer points balance and history`).

## Alcance

- Se extendió `customer.shop` con la prop Inertia `loyalty`; no se agregó una ruta nueva.
- El controlador establece `TenantContext` después de resolver el tenant por slug y antes de leer datos de lealtad.
- La identidad se toma de `Auth::guard('customer')` y del tenant activo de la URL.
- No se aceptan `customer_id`, `card_id`, `account_id`, `tenant_id`, `public_id` ni otros identificadores de la query como fuente de autorización.
- No se crearon permisos o roles nuevos.
- No se modificaron el scheduler ni el motor de vencimiento del Bloque 9.7.
- No se modificaron `.env`, `phpunit.xml`, `config/database.php`, `bootstrap/app.php` ni migraciones.

## Backend

- `CustomerLoyaltySnapshot`: DTO seguro con estados `ready`, `no_card`, `no_account`, `program_inactive` y `unavailable`.
- `CustomerLoyaltyHistoryPresenter`: expone fecha, tipo, descripción, puntos a favor, puntos en contra y estado confirmado; no expone `idempotency_key`, metadata técnica, IDs internos ni tokens.
- `CustomerLoyaltyReadService`:
  - Valida que el cliente pertenezca al tenant y que `TenantContext` coincida.
  - Usa `LoyaltyLedgerEngine::reconcile()`, `balance()` y `fifoLots()` como fuentes contables.
  - Pagination del historial de 8 movimientos por página.
  - Devuelve `unavailable` con log `customer_loyalty.read_unavailable` ante datos incoherentes o fallos de lectura.
  - No expone puntos pendientes de D-05.
- `DashboardController::shop()`: agrega la prop `loyalty` y ajusta el aviso de tarjeta única para solo consulta.

## Frontend

- `CustomerLoyalty`: compone resumen e historial.
- `LoyaltyOverview`: muestra saldo disponible, vencimientos, acumulados, ajustes, programa desactivado y estados vacíos/no disponibles.
- `LoyaltyHistory`: tabla, estado vacío y paginación del servidor sobre la ruta actual.
- `Customer/Shop`: nueva sección “Mis puntos”.
- Tipos agregados en `resources/js/types/index.ts`.

## Pruebas nuevas

- `tests/Unit/Loyalty/CustomerLoyaltyHistoryPresenterTest.php`: 2 pruebas, 9 aserciones.
- `tests/Feature/Loyalty/CustomerLoyaltyReadTest.php`: 17 pruebas, 198 aserciones.
  - Saldo, historial, sin tarjeta, sin cuenta, sin movimientos, saldo cero, vencimientos próximos.
  - Intentos de consultar otro `customer_id`, otra tarjeta y otro tenant.
  - Manipulación de parámetros de URL.
  - Programa desactivado, datos incoherentes y paginación.
  - No mutación del ledger y no exposición de tokens, hashes ni IDs internos.
  - Usuario con rol `owner` sigue viendo solo su perfil de cliente.
- `resources/js/tests/CustomerLoyalty.test.tsx`: 5 pruebas Vitest.

## Entorno MySQL desechable

- MySQL `8.4.13` en contenedor nuevo `mb-barber-mysql-loyalty-customer-98`.
- Volumen nuevo `mb-barber-mysql-loyalty-customer-98-data`.
- Base exclusiva `mb_barber_customer_98`, host `127.0.0.1`, puerto `3314` verificado libre antes del uso.
- Configuración temporal, guard y credencial fuera del repositorio; guard verificado antes de cada ejecución PHP.
- No se reutilizaron contenedores ni bases previas.
- No se detectó conexión fuera del entorno autorizado durante las ejecuciones.

Respaldo inicial antes de migraciones:

```text
DB498E9A985190D2F4B629662958483237F5C48C6E63B9B44ACAD21FB88F1201
```

Respaldo final después de las pruebas:

```text
61658A85F93ECE810002D57399711E680EC8EF4509FE46F50F69616ACCD3B059
```

El contenedor, el volumen y la configuración temporal creados para este bloque fueron eliminados. Los contenedores protegidos quedaron intactos.

## Validaciones

- PHPUnit nuevas: 19/19, 207 aserciones.
- Integración lealtad focalizada, secuencial y sin paralelismo: 85 ejecutadas con éxito, 9 omitidas por el propio suite.
  - `LoyaltyLedgerEngineTest` quedó excluido porque depende de tenants sembrados del entorno protegido; no se modificó.
- Vitest: 5/5.
- `npm run typecheck`: correcto.
- Prettier: archivos modificados formateados y `format:check` correcto.
- `npm run build`: correcto, 1200 módulos transformados.
- Pint en archivos PHP modificados: correcto.
- PHP lint en archivos PHP modificados: correcto.
- `git diff --check` y `git diff --cached --check`: correctos.

## Estado funcional

El Bloque 9.8 quedó publicado y verificado con `origin/master` en `173ad6a49f7a2e079db9f80cc1bf68a7e5e6ee33`. No se declara el módulo completo de lealtad terminado: siguen pendientes D-05 y todas las decisiones de canjes, premios e integraciones comerciales.
