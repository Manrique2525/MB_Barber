# Bloque 9.9: panel operativo de lealtad

## Resultado

Se implementó el panel operativo de lealtad de solo lectura para el personal autorizado de cada tenant. La información se obtiene del ledger, las cuentas y los lotes existentes; la interfaz no registra movimientos, no activa D-05 y no expone puntos pendientes.

Base: `dbd22df492079258506f9e9b9d5d30be0ba95e72`.

Commit funcional: `8a491d2774fdf355e698a7434223cce6bfcbb5ac` (`feat(loyalty): add operational loyalty panel`).

## Alcance

- Nueva ruta `GET /app/{tenantSlug}/loyalty/operations`, nombre `app.loyalty.operations`.
- Nueva ruta `GET /app/{tenantSlug}/loyalty/accounts/{account}`, nombre `app.loyalty.operations.account`.
- Acceso restringido a usuarios con `audit.view` y `customers.view`, reutilizando `AuditLogPolicy`, `CustomerPolicy` y `TenantContext`.
- El menú “Lealtad” exige ambos permisos.
- No se crearon permisos, roles, migraciones ni cuentas.
- No se modificaron `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php` ni `bootstrap/app.php`.
- No se activaron canjes, premios, compras de puntos, transferencias, promociones, cupones ni D-05.
- No se exponen `pendingPoints`, tokens, hashes, IDs internos de ledger ni datos de otros tenants.

## Backend

- `LoyaltyOperationsIndexRequest`: sanea búsqueda, programa, estado y tamaño de página; rechaza valores fuera del catálogo.
- `LoyaltyOperationsAccountRequest`: sanea tipo de movimiento, estado de lote, rango de fechas y tamaño de página.
- `LoyaltyOperationsController`: resuelve el tenant por slug, fija `TenantContext`, valida la cuenta contra el tenant y entrega props Inertia.
- `LoyaltyOperationsReadService`:
  - Resumen global del tenant: tarjetas, cuentas, programas, saldo disponible, vencimientos y estados anómalos.
  - Listado con búsqueda por nombre, correo o identificador público, filtro por programa y estado, orden alfabético y paginación del servidor.
  - Detalle con estado de cuenta, consistencia, saldo, historial y lotes.
  - Paginación independiente para historial (`page`) y lotes (`lots_page`).
  - Filtros de movimiento, estado de lote y fechas sobre el ledger.
  - Estados `active`, `inactive`, `no_account` y `unavailable`; nunca inventa saldos ni fechas.
  - Si faltan tablas de lealtad, devuelve estado `available: false` sin lanzar error.
- `LoyaltyPointLotPresenter`: normaliza estados de vencimiento `upcoming`, `due`, `expired`, `closed` y `no_expiry` sin exponer IDs técnicos.

## Frontend

- `App/LoyaltyOperations/Index`: resumen, filtros, tabla de cuentas, estados vacíos/no disponibles y paginación del servidor.
- `App/LoyaltyOperations/Show`: detalle de cuenta, resumen contable, lotes e historial con paginación independiente.
- Tipos Inertia agregados en `resources/js/types/index.ts`.
- Entrada “Lealtad” agregada al grupo “Operación” de `AppLayout`.
- Componentes siguen el patrón TailAdmin existente; no se agregaron dependencias.

## Pruebas nuevas

- `tests/Unit/Loyalty/LoyaltyPointLotPresenterTest.php`: 2 pruebas, 9 aserciones.
- `tests/Feature/Loyalty/LoyaltyOperationsPanelTest.php`: 11 pruebas, 223 aserciones.
  - Autorización, aislamiento por tenant, búsqueda, filtros, paginación y estados reales.
  - Detalle del ledger, lotes próximos a vencer y vencidos.
  - Cuentas sin tarjeta, sin cuenta, sin movimientos y programa desactivado.
  - Consultas posteriores no mutan ledger ni lotes.
  - No exposición de secretos, hashes, IDs internos ni puntos pendientes.
- `resources/js/tests/LoyaltyOperations.test.tsx`: 3 pruebas Vitest.

## Entornos MySQL desechables

Primer entorno, usado para diagnosticar fallos y descartado:

- Contenedor `mb-barber-mysql-loyalty-ops-99`, volumen `mb_barber_mysql_loyalty_ops_99_data`, base `mb_barber_loyalty_ops_99`, puerto `3315`, MySQL `8.4.13`.
- Respaldo inicial: `3C3AFD5F7E04EE86DA25CC44DC59858B45BDD5CBA82035F16AFA5FEEA4CF7749`.
- Respaldo final: `0D398F9A1331739BA47643FC41197D3F026BF2D1403307880A2D87DDE84CEB4D`.
- No se publicó desde este entorno porque Feature falló; los recursos creados fueron eliminados.

Entorno final, usado para la verificación publicada:

- Contenedor `mb-barber-mysql-loyalty-ops-99b`, volumen `mb_barber_mysql_loyalty_ops_99b_data`, base `mb_barber_loyalty_ops_99b`, host `127.0.0.1`, puerto `3315` verificado libre, MySQL `8.4.13`.
- Se verificó la configuración efectiva de Laravel antes de migrar: driver `mysql`, host, puerto, base y usuario esperados.
- Respaldo inicial antes de migraciones:

```text
B69814CA95A239C0CE487F306F282A9C7DD947F9061B4EC571E6C1131E710BE6
```

- Respaldo final después de las pruebas:

```text
F5DA1B5FB4B99B1A1673CD406E9C675176E71DC868CD89922B535F4B1CF615AC
```

- Se verificó la integridad SHA-256 de ambos respaldos.
- El contenedor, el volumen y los archivos temporales creados para este bloque fueron eliminados.
- Los contenedores y volúmenes protegidos quedaron intactos; el puerto `3315` quedó libre.

## Validaciones

- PHPUnit Feature: 11/11, 223 aserciones, ejecutado de forma secuencial contra la base desechable autorizada.
- PHPUnit Unit: 2/2, 9 aserciones.
- Vitest: 3/3.
- `npm run typecheck`: correcto.
- `npm run format:check`: correcto.
- `npm run build`: correcto, 1202 módulos transformados.
- Pint en archivos PHP nuevos y modificados: correcto.
- PHP lint en archivos PHP nuevos y modificados: correcto.
- `git diff --check` y `git diff --cached --check`: correctos.
- No se ejecutó la suite completa ni pruebas paralelas.

## Estado funcional

El Bloque 9.9 quedó verificado con commit funcional `8a491d2774fdf355e698a7434223cce6bfcbb5ac`. No se declara el módulo completo de lealtad terminado: siguen pendientes D-05 y todas las decisiones de canjes, premios e integraciones comerciales.
