# Bloque 9.5.1 — Validación transaccional y concurrente del vencimiento de lotes

## Dictamen

**Aprobado para el Bloque 9.5.1.** La ejecución concurrente real del mismo lote produjo un único efecto contable, exactamente un movimiento `lot.expire`, saldo cero y reconciliación consistente.

No se declara terminado el módulo completo de lealtad.

## Arquitectura de concurrencia observada

- `LoyaltyLedgerEngine::expire()` envuelve toda la operación en `DB::transaction`.
- Adquiere bloqueo pesimista sobre la cuenta con `lockAccount()` y sobre el lote con `lockForUpdate()`.
- Construye una clave determinista `expiry:<lot_public_id>:<businessDate>` mediante `LoyaltyLotExpiration::idempotencyKey()`.
- Busca primero un movimiento previo por `tenant_id` + `idempotency_key`; si existe, valida replay con `assertReplay()` y verifica que el lote no haya sido reactivado con `assertNotRevived()`.
- La base tiene restricción única `(tenant_id, idempotency_key)` en `loyalty_ledger_entries`, creada por `database/migrations/2026_11_26_000011_create_loyalty_structure.php`, reforzada por `database/migrations/2026_11_27_000002_add_tenant_id_unique_to_loyalty_ledger_entries.php`.
- `expire()` captura `QueryException` por llave duplicada y, si el movimiento existente coincide con el payload, devuelve el movimiento original sin generar otro.
- Estrategia real: **bloqueo pesimista de cuenta/lote + restricción única de idempotencia**. La transacción por sí sola no se consideró suficiente.
- No fue necesaria una migración nueva.

## Infraestructura desechable y aislamiento

- Contenedor: `mb-barber-mysql-loyalty-d08-951`.
- ID contenedor: `da219469a3774770a7706a9460221cd386c825071299c5e24f80d9bf60c6022b`.
- Imagen: `mysql:8.4.13`.
- Versión MySQL verificada: `8.4.13`.
- Volumen: `mb_barber_mysql_loyalty_d08_951_data`.
- Base: `mb_barber_loyalty_d08_951`.
- Host: `127.0.0.1`.
- Puerto anfitrión: `3316`; comprobado libre antes de crear el contenedor.
- Enlaces verificados: `0.0.0.0:3316` y `[::]:3316`.
- Puerto interno del contenedor: `3306`.
- La base tenía `0` tablas antes de migrar.
- Guard externo: `guard_951.php` aceptó únicamente `DB_HOST=127.0.0.1`, `DB_PORT=3316`, `DB_DATABASE=mb_barber_loyalty_d08_951`, `DB_USERNAME=root`, versión `8.4.13` y base `mb_barber_loyalty_d08_951`; rechazó identidad distinta.
- Configuración PHPUnit temporal fuera del repositorio: `phpunit.951.xml`.
- Archivo de entorno temporal fuera del repositorio: `loyalty-9.5.1.env`.
- Verificación de guard: `Laravel Framework 13.42.0`.
- No se modificaron archivos `.env` del repositorio.
- No se usaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe` sobre bases persistentes.
- Migraciones normales ejecutadas secuencialmente: exit `0`, sin fallos parciales.
- Estado final previo a limpieza: `43` tablas y `44` migraciones aplicadas.

## Backups

- Inicial: `backup-inicial-951.sql`, `3284` bytes, SHA-256 `C0C2C4037F4D00DA86636B8BF3A9489C623BE474C2738DAA70B5A7728114DBC2`, legible.
- Pre-Feature: `backup-pre-feature-951.sql`, `396476` bytes, SHA-256 `A3507F7B37BFE2BAA245E6B8EFA2CB95B6532C6A0A86422324C0717DAADF2D72`, legible.
- Final: `backup-final-951.sql`, `187010` bytes, SHA-256 `600F07314ED447A2BA8695505B3B0640C2A432CCF99D30703B04670F83EF98EC`, legible.
- Ubicación: `C:\Users\desoft\AppData\Local\Temp\opencode\mb-barber-951-evidence`.
- No se eliminó ni sobrescribió ningún respaldo anterior.

## Pruebas de integración

Resultado agregado: `10/10` verificaciones en `integration-951.json`, `all_passed=true`.

1. Lote vencido generó exactamente un movimiento `lot.expire`, `delta_points=-200`, movimiento `01M8FDBFE7KXCQZNXNHB33297M`, reconciliación `consistent=true`.
2. Segunda ejecución devolvió el mismo movimiento `01M8FDBFE7KXCQZNXNHB33297M`; conteo de `lot.expire=1`.
3. Lote vigente evaluado en fecha de expiración no se modificó: `1` movimiento `sale.earn`, `200` puntos disponibles, estado `available`.
4. Lote parcialmente consumido tenía `150` puntos remanentes; venció exactamente `-150`; reconciliación `consistent=true`.
5. Lote agotado/revertido no generó vencimiento; conteos antes y después idénticos.
6. Programa con vigencia `0` produjo `expires_at=null` y ningún movimiento de vencimiento.
7. Dos lotes con vencimientos distintos se procesaron individualmente: lote temprano `expired`, lote tardío `available`; ambas reconciliaciones `consistent=true`.
8. La reconciliación permaneció consistente tras cada mutación válida.
9. Ejecución fallida por lote manipulado lanzó `InvalidArgumentException: El lote tiene puntos incoherentes.`; conteos ledger/lotes antes y después idénticos, lote objetivo siguió `available`, sin movimientos parciales.
10. Lote de otro tenant fue rechazado con `LoyaltyIntegrityException: La operación no pertenece al tenant activo.`; conteos del tenant B idénticos antes y después.

## Concurrencia real — mismo lote

- Lote: `01M8FDBG5VWF8F2CJSVP8QJ0ZM`, tenant `1`, cuenta `32`, fecha comercial `2027-02-01`.
- Dos procesos PHP independientes, iniciados simultáneamente mediante dos wrappers separados.

| Proceso | PID | `connection_id` MySQL | Inicio `expire` | Fin | Resultado | Exit |
|---|---:|---:|---|---|---|---:|
| `same-a` | `32236` | `46` | `1795813775.031229` | `1795813775.076834` | movimiento `01M8FDF5P7CB7HBTVA5SEG8EZY`, `-200` | `0` |
| `same-b` | `9532` | `47` | `1795813775.041681` | `1795813775.084398` | movimiento `01M8FDF5P7CB7HBTVA5SEG8EZY`, `-200` | `0` |

- Conexiones MySQL distintas: `46` y `47`.
- `connection_id` se mantuvo igual antes y después en cada proceso.
- El host MySQL fue `da219469a377`, base `mb_barber_loyalty_d08_951`, puerto interno `3306`.
- No hubo excepciones en ningún proceso.
- Ambos procesos devolvieron el mismo `entry_public_id`.
- Conteo de vencimientos económicos para el lote: `1`.

Conteos antes:

- Movimientos: `1` (`sale.earn: 1`).
- `delta_points_total`: `200`.
- Lotes: `1`, `available: 1`, `remaining_points: 200`.
- Reconciliación: `credited_points=200`, `debited_points=0`, `ledger_available_points=200`, `lot_available_points=200`, `consistent=true`.

Conteos después:

- Movimientos: `2` (`sale.earn: 1`, `lot.expire: 1`).
- `delta_points_total`: `0`.
- Lotes: `1`, `expired: 1`, `remaining_points: 0`.
- Reconciliación: `credited_points=200`, `debited_points=200`, `ledger_available_points=0`, `lot_original_points=200`, `lot_reduced_points=200`, `lot_available_points=0`, `consistent=true`.

**Conclusión:** criterio de aceptación cumplido. Un mismo lote ejecutado concurrentemente por dos conexiones produjo un único efecto contable.

## Concurrencia real — dos lotes distintos del mismo tenant

- Cuenta `33`, tenant `1`, fecha comercial `2027-02-01`.
- Lotes: `01M8FDBG6Y8EVN3FEW1DCQTWBP` y `01M8FDBG7M7VNXD95DC83QCP7W`.

| Proceso | PID | `connection_id` | `expire_ms` | Movimiento | Exit |
|---|---:|---:|---:|---|---:|
| `distinct-a` | `1872` | `55` | `55.952` | `01M8FDG87PB3VQ97M72X69PRFS`, `-200` | `0` |
| `distinct-b` | `26276` | `54` | `97.201` | `01M8FDG895ATJ2H9FBRB6A12BZ`, `-200` | `0` |

- Antes: `2` movimientos `sale.earn`, `400` puntos, `2` lotes `available`, `400` remanentes, reconciliación `consistent=true`.
- Después: `4` movimientos (`sale.earn: 2`, `lot.expire: 2`), `delta_points_total=0`, `2` lotes `expired`, `0` remanentes, reconciliación `consistent=true`.
- No se generaron vencimientos duplicados ni inconsistencias.
- Se observó serialización conservadora por el bloqueo de cuenta: el proceso B tardó `97.201 ms` frente a `55.952 ms` del proceso A y finalizó después. No se declaró defecto de corrección porque no hubo duplicados, pérdida de efectos ni reconciliación inconsistente; cambiar la estrategia de bloqueo sería una optimización funcional fuera de alcance.

## Validaciones finales secuenciales

- PHPUnit unitario de lealtad: `52 tests`, `52 passed`, `143 assertions`, `429 ms`, exit `0`.
- PHPUnit Feature focalizado:
  - Primer intento: falló por datos de lealtad creados por los arneses de integración previos; `47 tests`, `8 passed`, `30 errors`, `9 skipped`, `60 assertions`, exit `2`. Causa exacta: `1062 Duplicate entry '1-1' for key 'loyalty_cards.loyalty_cards_tenant_customer_unique'` en `tests/Feature/Loyalty/LoyaltyLedgerEngineTest.php:614`.
  - Se conservó `backup-pre-feature-951.sql`, se eliminaron únicamente filas de `loyalty_point_lots`, `loyalty_ledger_entries`, `loyalty_accounts`, `loyalty_cards` y `loyalty_programs` en la base desechable y se repitió la prueba.
  - Segundo intento: `47 tests`, `38 passed`, `148 assertions`, `9 skipped`, `6559 ms`, exit `0`.
- Concurrencia real: ejecutada antes de las validaciones PHPUnit; evidencia en `same-*.out`, `distinct-*.out` y `counts-*.json`.
- PHP lint: 5/5 archivos sin errores de sintaxis.
- Pint focalizado: `{"tool":"pint","result":"passed"}`, exit `0`.
- `git diff --check`: exit `0`, sin salida.
- No se ejecutó la suite completa ni pruebas paralelas.

## Defectos encontrados y correcciones

- No se encontraron defectos de producto reproducibles en vencimiento, idempotencia, aislamiento, transaccionalidad ni reconciliación.
- No se modificaron reglas de negocio, migraciones ni código de aplicación.
- No se requirió corrección de `LoyaltyLotExpiration.php` ni `LoyaltyLedgerEngine.php`.
- El fallo inicial de Feature fue un problema de orden/estado del arnés desechable, no del motor; se documentó, se conservó evidencia y se corrigió limpiando solo la base desechable autorizada.
- No se modificó `app/Support/Loyalty/D05PendingPointsCalculator.php`; continúa lanzando `LoyaltyPointsRoundingPendingException::pending()`.

## Archivos modificados

- `docs/operacion/BLOQUE-9.5.1-VALIDACION-CONCURRENTE-VENCIMIENTO.md`: informe agregado.
- No se modificaron otros archivos del repositorio.
- Arneses, guard, configuración PHPUnit, respaldos y registros quedaron fuera del repositorio, bajo `C:\Users\desoft\AppData\Local\Temp\opencode`.

## Limpieza

- Respaldo final generado y verificado antes de eliminar recursos.
- Conteos finales registrados: `43` tablas, `44` migraciones, `2` tenants, `2` customers, `0` programas, tarjetas, cuentas, movimientos y lotes de lealtad.
- Contenedor eliminado: `mb-barber-mysql-loyalty-d08-951`, exit `0`.
- Volumen eliminado: `mb_barber_mysql_loyalty_d08_951_data`, exit `0`.
- Contenedor y volumen desechables ausentes después de la limpieza.
- Puerto `3316` libre después de la limpieza.
- No se eliminaron ni sobrescribieron respaldos anteriores.
- No se tocó ninguna base persistente ni entorno protegido.

## Restricciones y Git

- D-05 continúa bloqueando devengos reales.
- No se activaron canjes, redenciones, promociones, cupones ni notificaciones.
- No se realizó retención o eliminación de información de producción.
- No se cambiaron permisos ni roles.
- No se ejecutaron `git init`, staging, commit ni push.
- Repositorio sin historial local: `git rev-parse --verify HEAD` → `fatal: Needed a single revision`.
- Remoto vacío: `git remote -v` sin salida; `git ls-remote` sin referencias.
- Estado Git: `37` líneas de estado con `git status --porcelain --untracked-files=normal`, `0` staged, `0` modified.
