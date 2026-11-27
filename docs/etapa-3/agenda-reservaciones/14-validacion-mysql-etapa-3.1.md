# 14 — Validación MySQL 8.4 aislado — Etapa 3.1

## Resultado
**PARCIAL / EXITOSO CON CORRECCIONES**. Se creó un entorno MySQL 8.4.13 nuevo y aislado, se ejecutaron M1-M12 con correcciones demostradas en código, la segunda ejecución quedó limpia, y las pruebas Agenda/RBAC/regresión seleccionadas pasaron en la BD aislada. No se tocó ninguna base protegida ni archivos de configuración protegidos. Persisten riesgos de diseño/compatibilidad documentados abajo.

## 1. Entorno Docker creado
- Contenedor: `mb-barber-agenda31-validation`
- Imagen: `mysql:8.4.13`
- Puerto local: `127.0.0.1:3311` (3311 libre antes de crear)
- Red Docker nueva: `mb-barber-agenda31-validation-net`
- Volumen nuevo: `mb_barber_agenda31_validation_data`
- Base: `mb_barber_agenda31_validation`
- Usuario app: `mb_agenda31_app` (sin contraseña en este documento)
- Privilegios app: `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES` sobre `mb_barber_agenda31_validation.*`; sin GRANT OPTION/globales.
- Charset/collation: `utf8mb4` / `utf8mb4_unicode_ci`.
- Healthcheck: `mysqladmin ping`, contenedor quedó `healthy`.

## 2. Inspección de seguridad previa
- Contenedores inspeccionados: existía `mb-barber-mysql-integration` en `127.0.0.1:3310` (no reutilizado).
- Volúmenes/redes inspeccionados: no existían nombre/volumen/red de validación; no se reutilizó ningún volumen existente.
- Bases protegidas confirmadas fuera de alcance: `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration`. No se tocaron.
- `tests/TestCase.php` conserva guard que bloquea `mb_barber_stage2_integration:3310`; no se modificó. Las pruebas se ejecutaron con variables de entorno de proceso apuntando a 3311/`mb_barber_agenda31_validation`.
- No se modificó `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php`.

## 3. Conexión efectiva verificada
Con wrapper temporal PowerShell en `%TEMP%/opencode` (sin secretos impresos) se verificó antes de migrar:
- `database.default=mysql`
- `host=127.0.0.1`
- `port=3311`
- `database=mb_barber_agenda31_validation`
- `username=mb_agenda31_app`
- `DB::connection()->getDatabaseName()=mb_barber_agenda31_validation`

## 4. Revisión previa y hallazgos M1-M12
| Migración | Hallazgo | Corrección / estado |
|---|---|---|
| M4 | Incluía `tenants` en unique `(tenant_id,id)`; `tenants` no tiene `tenant_id`. Falló con `1072 Key column 'tenant_id' doesn't exist`. | Corregida para excluir `tenants`; mantener branches/customers/services/barbers. Idempotencia por `information_schema.statistics`. |
| M5 | `branch_id` nullable + FK simple + FK compuesta tenant-safe + `scope_key` generado STORED causó `1215 Cannot add foreign key constraint` en MySQL 8.4.13. Pruebas A/B mostraron que FK compuesta simple pasa, pero con `scope_key` STORED/generated+unique falla; con VIRTUAL pasa. | Cambiado `scope_key` a `virtualAs('COALESCE(branch_id,0)')` y `branch_id` a `unsignedBigInteger nullable` conservando FK compuesta tenant-safe. Unicidad `(tenant_id,scope_key)` validada por prueba. |
| M9 | FKs compuestas con `customer_id` nullable y `ON DELETE SET NULL` fallaron: `1830 Column 'tenant_id' cannot be NOT NULL... SET NULL`. También columnas creadas con `foreignId()->constrained()` generaban FKs simples redundantes. | `branch_id/barber_id/customer_id` como unsigned; FK compuesta tenant-safe con `restrictOnDelete` para branch/barber/customer (integridad tenant-safe prioritaria; borrado lógico/operativo debe manejarse en app). |
| M10 | Mismo problema 1830 con `service_id` nullable + SET NULL en FK compuesta. | `service_id` nullable unsigned con FK compuesta `restrictOnDelete`. |
| M12 | Ejecutó sync idempotente RBAC Agenda/Barbero en BD vacía; OK. | Sin cambio. |

## 5. Ejecución de migraciones
- Primera ejecución: fallos reales en M4, M5, M9, M10; se detuvo en cada fallo, se conservó evidencia, se corrigió código, se limpió solo la tabla parcial creada en la BD exclusiva cuando quedó a medio crear, y se reintentó de forma controlada. Para regresión contaminada por `RefreshDatabase` se recreó únicamente la BD exclusiva `mb_barber_agenda31_validation` y se ejecutaron migraciones nuevamente.
- Ejecución final completa: M1-M12 en estado **Ran** (batches 1-5 según secuencia).
- Segunda ejecución: `php artisan migrate --force` => **Nothing to migrate**.

## 6. Inspección real del esquema (evidencia)
- `booking_settings.scope_key`: `bigint unsigned GENERATED ALWAYS AS (coalesce(\`branch_id\`,0)) VIRTUAL`, unique `booking_settings_tenant_scope_unique (tenant_id,scope_key)`, FK compuesta `booking_settings_tenant_branch_fk (tenant_id,branch_id)->branches(tenant_id,id) ON DELETE CASCADE ON UPDATE CASCADE`.
- `barber_booking_locks`: unique `(tenant_id,barber_id)`, FK compuesta a `barbers(tenant_id,id)`.
- `appointments`: unique `(tenant_id,id)`, FKs compuestas tenant-safe a branches/barbers/customers con `RESTRICT ON DELETE, CASCADE ON UPDATE`; índices occupancy/branch/status/customer.
- `appointment_services`: snapshots de nombre/duración/precio/buffers/tax/sort; FKs compuestas a appointments (cascade) y services (restrict).
- `appointment_status_histories`: `created_at datetime(6) default CURRENT_TIMESTAMP(6)`, sin `updated_at`, FK compuesta a appointments.

## 7. Validación tenant-safe
- Probada por `AgendaSchemaTest`: FK cross-tenant rechazada para appointment references. Inspección de esquema confirma FKs compuestas en tablas Agenda clave.
- No se usaron escrituras manuales fuera de la BD exclusiva.

## 8. Booking settings
- Probado por `AgendaSchemaTest`: scope_key impide duplicado global por tenant y duplicado por sucursal. Schema confirma unique tenant+scope_key y default `allow_midnight_crossing=0`.
- Compatibilidad MySQL 8.4.13: se validó que STORED generated + FK compuesta nullable causaba 1215; VIRTUAL funciona.

## 9. Pruebas RBAC
- `AgendaSchemaTest`: **8 passed, 23 assertions**.
- `AgendaRbacTest`: **6 passed, 33 assertions**.
- Verifica catálogo 14 permisos, rol barber provisionado, sync idempotente, no membership inesperada, admin sin `booking_settings.manage`.

## 10. Pruebas de regresión seleccionadas
Ejecutadas en BD aislada limpia con env de proceso 3311:
- `AuthenticationTest|TenantResolutionTest|BranchManagementTest|CustomerManagementTest|ServiceManagementTest|TenantSettingsTest`: **47 passed, 288 assertions**.
- `BarberAuthorizationTest|BarberManagementTest|AuditAccessTest|AuditLoggingTest|AuditLoggerSanitizationTest`: **16 passed, 128 assertions**.
- Incidencia operativa: una corrida previa de regresión con `RefreshDatabase` contaminó la BD aislada (tablas parciales/migrations inconsistentes). Se resolvió recreando solo la BD exclusiva y re-migrando; se reejecutó regresión con éxito. No se usaron comandos destructivos prohibidos.

## 11. Validación de snapshots
- `AgendaSchemaTest` demuestra que cambiar servicio original no altera snapshots en `appointment_services` (nombre, duración, precio, buffers).
- No se implementó `AppointmentBookingService`.

## 12. Calidad y comandos (sin secretos)
- `php -l` ejecutado sobre archivos PHP/migraciones tocados: OK.
- Migraciones: `php artisan migrate --force` (dos veces final: segunda `Nothing to migrate`).
- PHPUnit: AgendaSchemaTest, AgendaRbacTest, regresión seleccionada (comandos con `--filter` sobre BD aislada).
- Inspección esquema: `SHOW CREATE TABLE` para booking_settings, barber_booking_locks, appointments, appointment_services, appointment_status_histories.

## 13. Errores y correcciones
1. `TenantProvisioner::provisionRoles()` faltaba (error al correr AgendaSchemaTest). Corregido agregando método privado que provisiona roles por `roleDefinitions()` y sincroniza permisos.
2. M4 incluía `tenants` sin `tenant_id`. Corregido.
3. M5 FK compuesta + `scope_key` STORED incompatible en MySQL 8.4.13 en este patrón. Corregido a VIRTUAL.
4. M9/M10 FK compuesta con `SET NULL` sobre columna tenant NOT NULL imposible (1830). Corregido a `RESTRICT` en referencias compuestas nullable.
5. Regresión inicial contaminó BD por `RefreshDatabase`. Recuperado recreando BD exclusiva y re-migrando.

## 14. Limitaciones
- No se ejecutó suite completa de PHPUnit.
- No se probó motor de reservaciones/concurrencia real de citas (fuera de 3.1).
- El cambio de `SET NULL` a `RESTRICT` en FKs compuestas tenant-safe implica que borrado físico de customer/service referenciado por citas requiere estrategia de negocio (soft delete/anonimización/desvinculación controlada en capa superior) — documentado como decisión de integridad 3.1.
- `scope_key` quedó VIRTUAL (no STORED) por compatibilidad MySQL 8.4.13 observada; mantiene unicidad y semántica.
- Prueba smoke tinker ad-hoc por shell tuvo problema de quoting de PowerShell; la cobertura equivalente quedó respaldada por pruebas PHPUnit y esquema.

## 15. Resultado final
**Aceptación técnica 3.1: PARCIAL CON EVIDENCIA FAVORABLE**. La base aislada fue creada y usada correctamente; M1-M12 ejecutan y son estables en segunda corrida; esquema/FKs/unique/scope_key/RBAC/snapshots y regresión seleccionada pasaron. No se declara aprobación total por limitaciones de suite completa y por ajustes de integridad aplicados durante validación.

## 16. Conservación
- Contenedor `mb-barber-agenda31-validation` y volumen `mb_barber_agenda31_validation_data` **conservados**. No se ejecutó limpieza automática.