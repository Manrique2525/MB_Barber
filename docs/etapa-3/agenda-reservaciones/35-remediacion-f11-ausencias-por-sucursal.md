# 35 — Remediación F-11: ausencias por sucursal

## A. Identificación
- **Fecha**: 24 de noviembre de 2026.
- **Hallazgo**: F-11 — el motor de disponibilidad omitía `branch_id` al consultar `barber_time_offs`, aplicando cada ausencia a todas las sucursales del tenant del barbero.
- **Decisión aplicada**: [D-AR-17](34-decision-alcance-ausencias-por-sucursal.md), aprobada por el propietario el 24 de noviembre de 2026.
- **Tipo**: corrección funcional alineada con decisión de producto aprobada.
- **Documento de diagnóstico previo**: [33](33-remediacion-f11-alcance-ausencias.md).
- **Veredicto**: **RESUELTO CON EVIDENCIA**.

## B. Alcance ejecutado
- Se modificó únicamente la consulta de ausencias en `app/Services/Agenda/AppointmentAvailabilityService.php`.
- Se creó `tests/Feature/Agenda/AgendaStage32F11TimeOffBranchScopeTest.php` con tres pruebas funcionales sobre el motor real de disponibilidad.
- Se formalizó D-AR-17 en doc 34 y se actualizaron docs 10, 11, README y doc 31 en los apartados afectados.
- No se modificaron esquema, migraciones, modelos ajenos, RBAC, controladores/requests, configuración protegida, dependencias ni bases protegidas.
- No se ejecutó corrida final consolidada, no se declaró aceptación formal de Etapa 3.2, no se habilitó Etapa 3.3 y no se realizó commit/push/deploy.

## C. Cambio de código
- `app/Services/Agenda/AppointmentAvailabilityService.php:74`: `timeOffIntervals()` ahora recibe la sucursal consultada.
- `app/Services/Agenda/AppointmentAvailabilityService.php:175`: la firma privada pasa a `timeOffIntervals(Barber $barber, Branch $branch, string $date, string $timezone): array`.
- `app/Services/Agenda/AppointmentAvailabilityService.php:179-187`: la consulta mantiene `tenant_id` y `barber_id`, agrega el closure `(branch_id = sucursal OR branch_id IS NULL)` y conserva los filtros por rango UTC del día.
- Verificación sintáctica:
  - `php -l app/Services/Agenda/AppointmentAvailabilityService.php` → **No syntax errors detected**.
  - `php -l tests/Feature/Agenda/AgendaStage32F11TimeOffBranchScopeTest.php` → **No syntax errors detected**.
- No se introdujo comentario, relación nueva ni lógica fuera del motor de disponibilidad.

## D. Inventario QA y respaldo previo
- Protocolo aplicado: [21](21-protocolo-operativo-respaldos-y-pruebas.md).
- Contenedor: `mb-barber-agenda31-validation`, imagen `mysql:8.4.13`, estado `healthy`, mapeo `127.0.0.1:3311->3306/tcp`.
- MySQL real: `8.4.13`, host interno `c9fe26f0bd11`, puerto interno `3306`.
- BD: `mb_barber_agenda32_test`; entorno `testing`; usuario identificador `root`; credenciales no registradas.
- Verificación MySQL:
  - `SELECT VERSION(), @@hostname, @@port;` → `8.4.13`, `c9fe26f0bd11`, `3306`.
  - `SHOW DATABASES;` → `information_schema`, `mb_barber_agenda31_validation`, `mb_barber_agenda32_test`, `mysql`, `performance_schema`, `sys`.
  - Ninguna base protegida (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration`) apareció en la instancia usada.
  - Tablas: `27`; migraciones: `25`.
- Verificación desde Laravel:
  - Resultado: `{"db":"mb_barber_agenda32_test","host":"127.0.0.1","port":"3311","user":"root","version":"8.4.13"}`.
- Respaldo nuevo previo a pruebas:
  - Ruta: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-f11-20261124-095326.sql`.
  - Fecha/hora del archivo: `2026-11-24 09:53:41`.
  - Tamaño: `47496` bytes.
  - SHA-256: `972325F771A122A6F6807206E7E382B6564AF0F6BEDFB09ABA17B671B6BE28BA`.
  - Marcadores verificados sin restaurar: `CREATE DATABASE` = sí, `USE mb_barber_agenda32_test` = sí, `Dump completed` = sí.
  - No se sobrescribió ningún respaldo anterior; el respaldo queda fuera del repositorio.
- Verificación de concurrencia: no se detectó proceso PHPUnit activo antes de iniciar la ejecución secuencial.

## E. Pruebas ejecutadas
Todas las corridas fueron secuenciales, con `phpunit.agenda32.xml` contra `mb_barber_agenda32_test @ 127.0.0.1:3311`.

| Comando | Resultado | Tests | Assertions | Duración |
|---|---|---:|---:|---:|
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F11TimeOffBranchScopeTest` | OK | 3 | 16 | 6.662 s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockDAvailabilityTest` | OK | 10 | 39 | 9.272 s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F01ServiceBuffersHttpTest` | OK | 7 | 49 | 7.236 s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32Test` | OK | 8 | 19 | 6.215 s |

### Cobertura nueva F-11
- `test_local_time_off_blocks_only_its_branch_within_same_tenant`: ausencia local en A bloquea A (`09:00`, `09:15`, `09:30`) y deja B intacta (`09:00` a `10:30`).
- `test_global_time_off_blocks_all_branches_but_not_other_tenant`: ausencia global bloquea A y B en el mismo tenant (`09:00`, `09:15`, `09:30`, `10:30`) y no afecta al tenant B.
- `test_local_and_global_time_offs_coexist_with_exact_temporal_boundaries`: local y global coexisten; A queda con `09:00`, `09:15`, `09:30`; B con `09:00`, `09:15`, `09:30`, `10:30`; se verifica ausencia de duplicados y límites exactos (`09:45` bloqueado, `10:30` disponible en B).
- Las pruebas usan el motor real `AppointmentAvailabilityService::availabilityForBranch()` con horarios por sucursal, servicio de 30 min, intervalo de 15 min, TZ `America/Santo_Domingo` y fecha lunes `2026-11-23`.

## F. Impacto en datos
- No se ejecutaron migraciones de esquema, seeders destructivos ni comandos de reset/wipe sobre la BD persistente.
- No se actualizaron, eliminaron ni reclasificaron filas de `barber_time_offs`.
- Las pruebas usaron `RefreshDatabase` sobre la BD QA autorizada y con respaldo previo verificado; al finalizar, la BD conserva únicamente el estado de la última prueba ejecutada.
- Las filas existentes con `branch_id = NULL` pasan a interpretarse como ausencias globales por D-AR-17. Este es un cambio semántico de lectura, no una mutación de datos.
- No se detectaron datos incompatibles durante la ejecución. Si aparecieran en una corrida futura, la regla es detenerse e informar, no reescribir registros.

## G. Restricciones verificadas
- No se tocaron bases protegidas ni archivos protegidos (`.env*`, `phpunit.xml`, `config/database.php`).
- No se modificaron modelos, migraciones, RBAC, controladores/requests, `BookingSettingsResolver`, buffers, TZ/DST, horarios, anticipación/horizonte, estados de cita, no-show, walk-in, cola, pagos/comisiones, dependencias ni infraestructura.
- No se declaró cierre de Etapa 3.2, no se ejecutó la corrida final consolidada ni se autorizó Etapa 3.3.
- No se realizó commit, push ni deploy.

## H. Dictamen
- **F-11: RESUELTO CON EVIDENCIA.**
- La consulta de ausencias ahora respeta sucursal local, ausencia global, tenant, barbero y rango temporal; la evidencia ejecutada cubre los casos requeridos por D-AR-17 y las regresiones focalizadas pasaron sin errores.
- La decisión sigue siendo técnica y documental: no equivale a aceptación formal de Etapa 3.2 ni habilita por sí sola la corrida final o la Etapa 3.3.
