# Bloque 9.6 — Operación controlada de vencimiento de lotes

## Dictamen

**Bloque 9.6 completado.** Se entregó el comando Artisan `loyalty:expire-lots`, con alias `mb:loyalty:expire-lots`, para vencer lotes de un tenant explícito, con simulación `--dry-run`, auditoría existente, conteos operativos y delegación exclusiva en el motor validado en 9.5/9.5.1.

No se declara terminado el módulo completo de lealtad.

## Alcance implementado

- Comando: `loyalty:expire-lots <tenant> [--date=Y-m-d] [--dry-run]`.
- El argumento `tenant` es obligatorio y corresponde al identificador público del tenant.
- No existe modo “todos los tenants” ni procesamiento implícito de otros tenants.
- Se valida existencia del tenant y que `is_active === true`.
- La fecha comercial por defecto es la fecha actual en la zona horaria del tenant; `--date` permite controlar la fecha con validación `Y-m-d`.
- Sin `--date`, el valor se deriva de la zona horaria del tenant, no del servidor de base de datos.
- El comando no procesa lotes vigentes: la selección considera estados `available`/`partially_consumed`, `remaining_points > 0`, `expires_at <= fin del día comercial en la zona del tenant`.
- La decisión final de vencimiento se delega a `LoyaltyLotExpiration::expirablePoints()`.
- La mutación se delega a `LoyaltyLedgerEngine::expire()` mediante `LoyaltyLotExpiryProcessor`/`LoyaltyLedgerExpiryProcessor`.
- No se reimplementó lógica contable, de idempotencia ni de reconciliación.
- La repetición detecta la clave `expiry:<lot_public_id>:<businessDate>` y cuenta el lote como omitido sin generar otro movimiento.
- Se consulta `LoyaltyLedgerEngine::reconcile()` para las cuentas afectadas; una reconciliación inconsistente produce fallo.
- No se agregaron Scheduler, Cron, Jobs recurrentes, correos ni notificaciones.
- No se modificó `D05PendingPointsCalculator`; sigue lanzando `LoyaltyPointsRoundingPendingException::pending()` si se invoca.
- No se requirió migración ni cambio de esquema.

## Simulación `--dry-run`

- No llama a `expire()` ni a `reconcile()`.
- No escribe en tablas ni genera movimientos de ledger.
- No registra auditoría, porque `AuditLogger` persiste en `audit_logs`.
- Usa las mismas reglas de lectura, selección e idempotencia que la ejecución real.
- Informa `Vencidos simulados`, `Omitidos`, `Errores` y `Resultado: simulacion`.
- No simula ejecución mediante transacción revertida.

## Auditoría y observabilidad

- La ejecución real registra una única entrada resumen vía `AuditLogger::log()` con acción `loyalty_lots.expire`, módulo `loyalty`, resultado `success`/`partial_error`.
- Contexto persistido: origen `consola`, identificador público del tenant, fecha comercial, timestamp ISO, revisados, vencidos, omitidos, errores, reconciliación y resultado operativo.
- No se inventa actor administrativo; no se fija `user_id` desde consola.
- El contexto pasa por `AuditContextSanitizer`.
- La salida incluye fecha/hora de ejecución y contadores: revisados, vencidos, omitidos, errores, reconciliación y resultado.
- Los mensajes de error incluyen clase y texto acotado, con redacción de correos, tokens/secretos, hashes largos y números extensos.
- No se imprimen identificadores internos de lotes, cuentas ni movimientos.

## Códigos de salida

- `SUCCESS` (`0`): operación correcta o simulación sin errores.
- `FAILURE` (`1`): tenant ausente/inexistente/inactivo, fecha inválida, errores por lote, error de selección o reconciliación inconsistente.
- Los errores por lote se acumulan y se informan; no se ocultan ni se detiene prematuramente el resto de lotes.

## Archivos

### Nuevos

- `app/Console/Commands/ExpireLoyaltyLots.php`
- `app/Support/Loyalty/LoyaltyLotExpiryProcessor.php`
- `app/Services/Loyalty/LoyaltyLedgerExpiryProcessor.php`
- `tests/Unit/Loyalty/ExpireLoyaltyLotsCommandTest.php`
- `docs/operacion/BLOQUE-9.6-OPERACION-CONTROLADA-VENCIMIENTO.md`

### Modificados

- `app/Providers/AppServiceProvider.php`: enlaces `PointsCalculator -> D05PendingPointsCalculator` y `LoyaltyLotExpiryProcessor -> LoyaltyLedgerExpiryProcessor`.

No se modificaron `.env`, configuración PHPUnit, migraciones ni bases de datos.

## Pruebas

- `php artisan test tests/Unit/Loyalty/ExpireLoyaltyLotsCommandTest.php`: `11/11`, `48 assertions`.
- `php artisan test tests/Unit/Loyalty`: `63/63`, `191 assertions`.
- `php -l` sobre los cinco archivos PHP nuevos/modificados: `5/5` sin errores de sintaxis.
- `vendor/bin/pint --test` sobre los cinco archivos PHP nuevos/modificados: aprobado tras formateo focalizado del test.
- `php artisan help loyalty:expire-lots`: comando y alias registrados, argumento obligatorio y opciones `--date`, `--dry-run`.
- `git diff --check`: exit `0`.

Escenarios cubiertos por las pruebas del comando:

1. Rechazo por falta de identificador público de tenant.
2. Rechazo por tenant inexistente.
3. Rechazo por tenant inactivo.
4. Procesamiento exclusivo del tenant solicitado.
5. Ejecución correcta con auditoría y reconciliación consistente.
6. Repetición sin segundo vencimiento.
7. `--dry-run` sin escrituras, movimientos ni auditoría.
8. Errores técnicos visibles con salida fallida.
9. Fallo por reconciliación inconsistente.
10. Redacción de secretos y ausencia de identificadores internos en la salida.
11. Códigos de salida según resultado operativo.

No se ejecutó la suite completa ni pruebas en paralelo. No se usó MySQL real; la autorización de 9.5.1 no se extendió a este bloque. No se usaron `RefreshDatabase`, `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`.

## Estado Git

- No se inicializó el repositorio.
- No se hicieron `add`, commits ni push.
- No se usaron `git reset`, `git clean`, `git checkout` ni `git restore`.
- No se alteraron los archivos previamente tocados por Pint fuera de los cinco archivos listados.
- El repositorio permanece sin historial local y sin remoto con referencias publicadas.

## Conclusión

El Bloque 9.6 satisface los criterios de aceptación: el vencimiento es controlado por tenant explícito, la simulación es solo lectura, el motor contable validado es la única vía de mutación, la repetición no duplica efectos, la operación es observable y las fallas son trazables sin exponer secretos.
