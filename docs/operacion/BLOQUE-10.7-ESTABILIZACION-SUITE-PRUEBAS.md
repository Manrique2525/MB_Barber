# Bloque 10.7: estabilización de la suite de pruebas

## Estado inicial

Al publicarse el Bloque 10.6, la rama `master` y `origin/master` estaban en `68211ebaa406f0996bc9c6d0e1a4381d739a29ee`, con el commit funcional `b90408b266e783a28c8bcaadf6ac672a4a883b27` y el commit documental `68211ebaa406f0996bc9c6d0e1a4381d739a29ee`.

El diagnóstico del Bloque 10.7 se reprodujo desde `e1ca0e1834114e6ee0f4157aa17df55b415e74f4` para comparar contra la línea base histórica: `700` tests, `632` aprobados, `10` fallos, `38` errores y `20` omitidos. La corrida inicial con los cambios del bloque conservó exactamente los mismos `10` fallos, `38` errores y `20` omitidos, más `22` pruebas nuevas del Bloque 10.6.

Commit funcional de este bloque: `09467a75c195e24a3fed2ad25907d671e48ffa82` (`fix(testing): stabilize block 10.7 suite`).

## Problema operativo

La suite completa no estaba verde. Los `48` fallos/errores de la línea base se distribuían en pruebas dependientes de semilla/datos previos, expectativas desactualizadas y un defecto real de aplicación. No se declaró éxito hasta reproducir la línea base y demostrar que el delta del Bloque 10.6 no introducía fallos nuevos.

## Causas raíz

- `47` casos dependían de datos previos, orden de ejecución, seeds demo, expectativas obsoletas o auxiliares de prueba con contexto de tenant incompleto.
- `1` caso era un defecto real: `App\Models\BarberService` extendía `Model` en lugar de `Pivot`, por lo que la relación `belongsToMany(...)->using(...)` fallaba con `Call to undefined method App\Models\BarberService::fromRawAttributes()`. Los otros `3` errores del mismo archivo eran de fixture: faltaba importar `App\Models\Tenant` y el type hint resolvía a `Tests\Feature\Barbers\Tenant`.

Grupos corregidos:

- `BarberServiceAssignmentTest`: `4`.
- `BranchManagementTest`: `1`.
- `Entrega27TempCheckTest`: `1`.
- `P1OperationsIntegrationTest`: `1`.
- `LoyaltyLedgerEngineTest`: `30`.
- `LoyaltyProgramManagementTest`: `1`.
- `PlatformPlansTest`: `8`.
- `TenantResolutionTest`: `1`.
- `TenantSettingsTest`: `1`.

## Correcciones aplicadas

### Aplicación

- `app/Models/BarberService.php`: ahora extiende `Illuminate\Database\Eloquent\Relations\Pivot` y declara explícitamente `$table = 'barber_services'`.
- `app/Support/TenantProvisioner.php`: captura, limpia y restaura `TenantContext` alrededor de `provision()` para evitar que un contexto activo filtre o contamine la creación de tenants, roles y slugs.

### Infraestructura de pruebas

- `tests/Concerns/CreatesTenants.php`: `addMember()` limpia y restaura `TenantContext` para crear membresías cross-tenant sin filtro activo y sin dejar el contexto alterado.

### Pruebas

- `tests/Feature/Barbers/BarberServiceAssignmentTest.php`: importa `Tenant` y valida el orden real de servicios por nombre con `Barba premium` antes que `Corte premium`.
- `tests/Feature/Entrega27TempCheckTest.php`: usa `CreatesTenants` para crear su propio tenant y owner, en lugar de depender de los tenants demo `alfa`/`owner@demo.test`.
- `tests/Feature/Integration/P1OperationsIntegrationTest.php`: la vista de duplicados ya no espera una redirección obsoleta; valida Inertia `App/Customers/Duplicates` con respuesta 200 y `source.public_id`.
- `tests/Feature/Loyalty/LoyaltyLedgerEngineTest.php`: crea dos tenants y clientes propios en `setUp()`, eliminando dependencia de semilla.
- `tests/Feature/Platform/PlatformPlansTest.php`: corrige payload comercial con `summary`, valida errores de sesión con un helper explícito y agrega los límites necesarios en las fixtures de comparación.
- `tests/Feature/TenantResolutionTest.php`: acepta la relación real de cliente con usuario global y conserva el rechazo de membresía cross-tenant.
- `tests/Feature/TenantSettingsTest.php`: corrige el import de `AssertableInertia`.

No se eliminaron pruebas ni se relajaron aserciones para reducir fallos o skipped. No se modificaron `phpunit.xml`, `.env*` ni `config/database.php`.

## Migración nueva

Archivo: `database/migrations/2026_12_01_000001_make_tenants_timezone_nullable.php`.

- `up()`: cambia `tenants.timezone` a `string(64) nullable` con default `UTC`.
- `down()`: actualiza explícitamente los `NULL` a `UTC` y restaura `nullable(false)` con default `UTC`.

Revisión de compatibilidad:

- Filas existentes: no se reescriben en `up()`; conservan su zona horaria previa.
- Filas nuevas: si omiten `timezone`, reciben `UTC` por default; si escriben explícitamente `null`, se conserva como ausencia.
- Pérdida de información: `up()` no pierde datos. `down()` es coercitivo por necesidad estructural: el esquema anterior no podía representar `NULL`, por lo que la ausencia explícita se convierte en `UTC`.
- F-03: la resolución efectiva `branch -> tenant -> UTC` no se modificó. La UI de sucursales continúa mostrando `unavailable` cuando no hay zona propia ni del tenant, sin convertir esa ausencia en una zona válida inventada.
- Fallback UTC arbitrario: la migración no introduce una escritura automática de `UTC` en filas existentes ni altera `TenantTimezoneResolver`. El default `UTC` ya existía desde `2026_11_21_000001_add_timezone_to_tenants_table.php`.
- Verificación en base temporal: `IS_NULLABLE=YES`, `COLUMN_DEFAULT=UTC`, migración registrada en batch `1` y `45` migraciones aplicadas antes del cleanup.
- Sintaxis: `php -l` correcto.
- No se ejecutó esta migración contra bases protegidas.

## Revisión de las 20 pruebas omitidas

Las mismas `20` pruebas están omitidas en la línea base, en la corrida inicial y en la corrida final; no aparecieron skipped nuevos.

### `tests/Feature/EmailNormalizationMigrationRemediationTest.php` (11)

1. `test_p01_correos_diferentes_sin_colision_se_normalizan_correctamente`
2. `test_p02_correos_que_difieren_solo_por_mayusculas_no_pueden_coexistir_por_restricciones_previas`
3. `test_p03_correos_que_difieren_por_espacios_detectan_colision_preventiva`
4. `test_p04_valores_nulos_en_clientes_se_conservan_como_nulos`
5. `test_p05_cadenas_vacias_en_clientes_se_normalizan_a_nulo`
6. `test_p06_detecta_varios_grupos_de_colision_simultaneos`
7. `test_p07_detecta_colisiones_entre_bloques_de_procesamiento`
8. `test_p08_p09_p10_p11_el_prechequeo_aborta_sin_updates_sin_pii_y_respeta_restricciones`
9. `test_p12_p13_valor_detectado_coincide_con_el_escrito_y_la_migracion_es_idempotente`
10. `test_p14_p23_rollback_es_irreversible_controlado_y_preserva_estado`
11. `test_p22_un_codigo_de_salida_cero_no_puede_considerarse_rollback_exitoso_si_el_estado_cambia`

Motivo: `asegurarBaseTemporal()` exige que `DB_DATABASE` contenga `mb_barber_migtest`; la suite usa `mb_barber_testing`. Omisión intencional fail-closed para no ejecutar DDL destructivo sobre una base no autorizada.

### `tests/Feature/Loyalty/LoyaltyCardQrFlowTest.php` (2)

1. `test_http_issued_token_is_validated_and_rotation_invalidates_previous_token`
2. `test_validation_returns_503_with_uniform_body_when_card_table_is_unavailable`

Motivo: `ownerMembership()` omite si no existe membresía owner activa en la base de prueba.

### `tests/Feature/Loyalty/LoyaltyCardValidationRoleTest.php` (7)

1. `test_owner_and_admin_roles_can_validate_with_real_assignments`
2. `test_other_tenant_owner_can_validate_only_own_tenant_token`
3. `test_staff_role_with_customer_view_cannot_validate`
4. `test_barber_role_cannot_validate`
5. `test_validation_permission_does_not_grant_issue_or_rotate`
6. `test_platform_identity_without_tenant_membership_is_forbidden`
7. `test_unauthenticated_request_is_unauthorized`

Motivo: `membershipForRole()` / `roleBySlug()` omiten si no hay membresías o roles reales en la base de prueba.

### Intento de ejecución segura

Se intentó crear una base temporal aislada en el MySQL local `127.0.0.1:3307` con el usuario de aplicación, sin modificar `.env`, `phpunit.xml` ni bases existentes. El servidor devolvió `1044 Access denied ... to database 'mb_barber_migtest_review_*'`; por tanto no se creó ninguna base, no se ejecutaron migraciones adicionales y no se usaron credenciales administrativas. Estas `20` pruebas permanecen omitidas y su cobertura pendiente queda documentada.

## Validaciones ejecutadas

- Línea base `e1ca0e1`: `700` tests, `632` aprobados, `10` fallos, `38` errores, `20` omitidos.
- Corrida inicial con cambios: `722` tests, `654` aprobados, `10` fallos, `38` errores, `20` omitidos.
- Corrida final: `722` tests, `702` aprobados, `0` fallos, `0` errores, `20` omitidos, `6226` aserciones.
- Grupos afectados: `113` tests, `113` aprobados, `871` aserciones.
- No se repitió la suite completa durante la revisión final; se utilizó el JUnit final verificado.
- Pint: correcto en todos los archivos PHP modificados y en la migración nueva.
- `php -l` de la migración nueva: correcto.
- `git diff --check`: limpio.
- No se ejecutaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe` sobre bases protegidas.
- No se usaron SQLite, seeders sobre bases protegidas ni conexiones a producción.

Evidencia JUnit final:

```text
C:\Users\desoft\AppData\Local\Temp\opencode\mb10_7_final_junit.xml
SHA-256: FA355A03D2AEBD9A9500AD85D4F75B4E197711544AB6547B725BF8A4218FBA09
tests=722 assertions=6226 failures=0 errors=0 skipped=20
```

## Entorno MySQL desechable y respaldos

El entorno temporal usado para la validación del bloque fue:

- Contenedor: `mb-barber-mysql-stability-10-7`.
- Volumen: `mb_barber_mysql_stability_10_7_data`.
- Base: temporal autorizada para este bloque.
- Host/puerto: `127.0.0.1:3326`.
- Estado final: contenedor y volumen eliminados, password file eliminado, puerto `3326` sin listener.

Respaldos:

```text
Inicial: C:\Users\desoft\AppData\Local\Temp\opencode\mb10_7_mysql_initial.sql
Final:   C:\Users\desoft\AppData\Local\Temp\opencode\mb10_7_mysql_final.sql
SHA-256 final: AF2AC990B57CE01876BF3B23A5D126EC815D44030F3CA3E23A0F242136F81E6D
```

## Recursos protegidos

No se iniciaron, recrearon, modificaron ni eliminaron recursos protegidos. Tras el reinicio previo del motor Docker se verificó:

- `mb-barber-mysql-loyalty-d08-943`: `Exited (255)`, puerto publicado `3313`.
- `mb-barber-mysql-loyalty-d08-94`: `Exited (255)`, puerto publicado `3312`.
- `mb-barber-agenda31-validation`: `Exited (255)`, puerto publicado `3311`.
- `mb-barber-mysql-integration`: `Up (healthy)`, puerto `3310`.
- `MySQL80`: Running.

El estado `Exited` de los tres contenedores se observó después del reinicio del motor Docker; este bloque no los inició ni alteró.

## Publicación Git

- Repositorio: `https://github.com/Manrique2525/MB_Barber.git`.
- Rama: `master`.
- Base remota verificada antes del push: `68211ebaa406f0996bc9c6d0e1a4381d739a29ee`.
- Commit funcional: `09467a75c195e24a3fed2ad25907d671e48ffa82`.
- Commit documental: el presente cambio.

Archivos incluidos en el commit funcional:

- `app/Models/BarberService.php`
- `app/Support/TenantProvisioner.php`
- `database/migrations/2026_12_01_000001_make_tenants_timezone_nullable.php`
- `tests/Concerns/CreatesTenants.php`
- `tests/Feature/Barbers/BarberServiceAssignmentTest.php`
- `tests/Feature/Entrega27TempCheckTest.php`
- `tests/Feature/Integration/P1OperationsIntegrationTest.php`
- `tests/Feature/Loyalty/LoyaltyLedgerEngineTest.php`
- `tests/Feature/Platform/PlatformPlansTest.php`
- `tests/Feature/TenantResolutionTest.php`
- `tests/Feature/TenantSettingsTest.php`

Archivo incluido en el commit documental:

- `docs/operacion/BLOQUE-10.7-ESTABILIZACION-SUITE-PRUEBAS.md`

Excluidos: respaldos, JUnit locales, credenciales, `.env*`, logs, temporales, `vendor`, `node_modules`, artefactos generados y cualquier archivo ajeno al bloque.

## Riesgos y limitaciones

- Las `20` pruebas omitidas no se ejecutaron en una base temporal por ausencia de privilegio `CREATE DATABASE` con el usuario de aplicación; no se declara cobertura ejecutada para esos casos.
- El rollback de la migración nueva es posible pero coercitivo: convierte `NULL` en `UTC` porque el esquema anterior no permitía ausencia.
- La suite final quedó verde, pero con `20` omisiones preexistentes que requieren un entorno temporal autorizado para ejecutarse.
- No se activaron decisiones pendientes, rutas nuevas, ventas, pagos, notificaciones ni funcionalidades fuera del alcance de estabilización.
- No se agregaron dependencias.
