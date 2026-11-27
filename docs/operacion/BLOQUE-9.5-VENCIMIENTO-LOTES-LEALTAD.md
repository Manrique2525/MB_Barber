# Bloque 9.5 — Vencimiento individual de lotes de lealtad (D-08)

## Dictamen

**Parcialmente completado.** La regla pura de vencimiento por lote quedó corregida y verificada sin base de datos: fecha individual, límite calendario, remanente, vigencia 0, aislamiento de tenant, clave idempotente, configuración histórica y reconciliación. No se demostró el comportamiento transaccional/concurrente real en MySQL porque este bloque no autoriza infraestructura de base ni extiende la autorización del Bloque 9.4.

## 1. Estado previo de la expiración

- `LoyaltyLedgerEngine::expire()` ya trabajaba por lote, usaba `lockForUpdate()`, clave `expiry:<public_id>:<businessDate>`, snapshot histórico del lote, movimiento compensatorio `lot.expire`, actualización a `STATUS_EXPIRED` y reconciliación posterior.
- `LoyaltyLedgerEntry` ya era append-only y `LoyaltyBalanceReconciliation` ya detectaba desajustes entre ledger, lotes y saldo.
- El cálculo de 12 meses calendario y fin de día estaba dentro del motor, sin prueba unitaria aislada.
- La comparación usada permitía vencer el mismo día de expiración, aunque `expires_at` se genera a las `23:59:59` de la zona de negocio.

## 2. Brechas detectadas

- Vencimiento anticipado el día de expiración.
- Falta de una función pura para verificar vencimiento por lote sin base de datos.
- Falta de verificación unitaria de tenant, reactivación de lote vencido y configuración histórica.
- No existe autorización para repetir Feature ni concurrencia real en este bloque.

## 3. Archivos modificados

- `app/Support/Loyalty/LoyaltyLotExpiration.php`: nueva clase pura con fecha calendaria, remanente vencible, clave idempotente, defensa de tenant y defensa contra reactivación.
- `app/Services/Loyalty/LoyaltyLedgerEngine.php`: usa la clase pura, elimina el método duplicado de expiración y corrige el límite para que el vencimiento ocurra sólo después de la fecha local de expiración.
- `tests/Unit/Loyalty/LoyaltyLotExpirationTest.php`: 12 pruebas unitarias sin base de datos.
- `tests/Unit/Loyalty/LoyaltyReconciliationTest.php`: prueba de lote vencido con remanente como inconsistencia.
- `docs/operacion/BLOQUE-9.5-VENCIMIENTO-LOTES-LEALTAD.md`: este informe.

No se crearon migraciones ni se modificaron `.env`, PHPUnit, bases, permisos ni módulos ajenos.

## 4. Comportamiento implementado

- Cada lote conserva y usa su propia `expires_at`.
- La vigencia se calcula por meses calendario, con fin de día en la zona del snapshot y 0 significa sin vencimiento.
- Sólo vencen lotes `available` o `partially_consumed` con remanente positivo y fecha local superada.
- El remanente parcial es el único importe vencible.
- La clave idempotente es determinista por lote y fecha comercial.
- Un lote vencido reactivado con remanente se rechaza.
- Un lote de otro tenant se rechaza antes de cualquier cálculo.
- El cambio posterior de configuración del programa no recalcula la vigencia ya guardada en el lote.
- El movimiento compensatorio, el bloqueo transaccional, la reconciliación y el historial append-only existentes se conservan.

## 5. Pruebas ejecutadas

- `php -l` en los cuatro archivos PHP modificados: 4/4 sin errores de sintaxis.
- `vendor/bin/pint --test` focalizado: `passed`.
- Unitarias afectadas: `22 tests`, `22 passed`, `55 assertions`, `passed`.
- Suite unitaria `tests/Unit/Loyalty`: `52 tests`, `52 passed`, `143 assertions`, `passed`.
- `git diff --check`: exit `0`.
- No se ejecutó `LoyaltyLedgerEngineTest`: requiere base de datos y este bloque no autoriza una nueva infraestructura aislada.
- No se ejecutaron `RefreshDatabase`, `migrate:fresh`, `migrate:refresh`, `db:wipe`, pruebas paralelas ni TypeScript.

## 6. Escenarios no probados

- Creación real del movimiento `lot.expire`, unicidad real de la clave y doble ejecución contra MySQL.
- Dos ejecuciones concurrentes reales contra dos conexiones independientes.
- Rechazo cross-tenant a nivel de consulta SQL y de transacción, aunque sí se verificó en la regla pura.
- Append-only runtime y ausencia de notificaciones en la suite Feature.
- Reconciliación posterior a un vencimiento real en base; sí se verificó la aritmética de reconciliación en unitarias.

## 7. Confirmaciones

- D-05 continúa bloqueando devengos reales; `D05PendingPointsCalculator` y su excepción no se modificaron.
- No se implementaron canjes, redenciones, descuentos, promociones, cupones ni notificaciones.
- No se tocaron bases protegidas ni configuraciones protegidas.
- No se activó participación multi-tenant, retención, eliminación ni cambios de permisos.
- No se inicializó Git; no hay staging, commits ni publicación. No se usaron `git add .`, reset, clean, checkout, restore ni force push.
- No se declara terminado el módulo completo de lealtad.
