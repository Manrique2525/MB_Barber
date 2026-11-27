# Estrategia y estado de pruebas (Etapa 2 / B.1)

## Pruebas creadas/actualizadas
- **Unitarias (seguras, sin BD):**
  - `tests/Unit/EmailNormalizerTest.php`, `MoneyTest.php`, `PhoneNormalizerTest.php`, `ExampleTest.php` (preexistentes).
  - `tests/Unit/AuditLoggerSanitizationTest.php` (B.1): saneamiento recursivo de claves sensibles, descarte de valores no escalares y límite de profundidad.
- **Feature (integración MySQL, creadas/no ejecutadas por bloqueo):**
  - Preexistentes relevantes: `tests/Feature/Auth/PasswordRecoveryTest.php`, `tests/Feature/Tenancy/TenantIsolationTest.php`, `tests/Feature/Audit/AuditLoggingTest.php`, `tests/Feature/Dashboard/DashboardStateTest.php` y suite Feature existente del proyecto.
  - Nuevas B.1:
    - `tests/Feature/Barbers/BarberManagementTest.php`: CRUD/toggle/detalle, auditoría de creación/activación/desactivación, prevención de asociación con usuario de otro tenant y duplicados, desactivación de perfil sin afectar cuenta global/membresías.
    - `tests/Feature/Barbers/BarberAuthorizationTest.php`: denegación por permisos (staff sin `barbers.*`) y aislamiento cross-tenant por `public_id` (lectura/mutación/toggle/eliminación no resueltas).
    - `tests/Feature/Audit/AuditAccessTest.php`: consulta con `audit.view`, filtros/paginación, denegación sin permiso, aislamiento entre tenants y validación de rango de fechas.

## Validaciones ejecutadas y resultados
- `php -l` sobre archivos PHP B.1 modificados/creados clave (modelos, policies, requests, controllers, soporte, comando, factory, rutas, migraciones 000001-000003, tests nuevos/concern): **sin errores de sintaxis** (códigos de salida 0).
- `npm run typecheck` (`tsc --noEmit`): **correcto**, código de salida **0**.
- `npm run build` (`vite build`): **correcto**, código de salida **0** (build en ~862 ms).
- `vendor\bin\phpunit --testsuite Unit`: inspección previa confirmó suite Unit sin `RefreshDatabase`/dependencia de BD; **17 pruebas, 53 aserciones, 0 fallos, 0 errores**, código de salida **0** (primera ejecución B.1 tuvo 1 fallo en aserción de nueva prueba de profundidad, corregida y re-ejecutada con éxito).

## Pruebas pendientes/bloqueadas
- **Toda la suite Feature y pruebas Feature B.1 nuevas/existentes:** no ejecutadas. Motivo: `phpunit.xml` apunta a MySQL `127.0.0.1:3307` base `mb_barber_testing` (protegida) y las pruebas usan `RefreshDatabase`/escrituras; no existe entorno MySQL aislado autorizado confirmado. No se usó SQLite.
- **Integración real no verificada:** broker/tokens `email_normalized`, envío SMTP, persistencia/consulta de auditoría, comportamiento de sesiones por driver en BD, aplicación de migraciones y sync de permisos en datos.

## Cobertura y brechas
- Cobertura unitaria reforzada en saneamiento de auditoría; lógica crítica de barberos/auditoría/auth cubierta por pruebas Feature diseñadas pero pendientes de ejecución.
- Casos adicionales recomendados en entorno aislado: concurrencia/duplicados a nivel BD, expiración/throttle reales de reset, N+1 en listados con datos reales, revocación de sesiones según driver, y regresión completa de módulos existentes.
