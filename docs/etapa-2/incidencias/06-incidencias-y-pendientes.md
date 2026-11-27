# Incidencias y pendientes (Etapa 2 / B.1)

## Actualización Entrega 2.6 (2026-11-20, Docker MySQL aislado)
- **Resuelto en entorno Docker (127.0.0.1:3310, `mb_barber_stage2_integration`):** migraciones B.1 aplicadas y verificadas; Unit 17/53 y Feature 83/538 en verde (11 pruebas de `EmailNormalizationMigrationRemediationTest` omitidas por salvaguarda de BD temporal `mb_barber_migtest`); `audit.view` idempotente; FK compuesta barberos/membresías (RESTRICT/CASCADE) verificada; validaciones funcionales cubiertas por suites y comprobaciones. Ver `docs/etapa-2/entrega-2.6-entorno-docker-mysql.md`.
- **Corrección:** `tests/Feature/Auth/PasswordRecoveryTest.php::test_forgot_password_request_is_throttled` alineada con throttling real del broker (usuario existente) manteniendo semántica anti-enumeración.
- **Incidencia transitoria previa (resuelta):** errores `1050/1146` por estado intermedio de BD en ejecuciones anteriores; esquema final coherente y ejecuciones limpias en verde. Sin acciones destructivas ni afectación a entornos protegidos.

## Corregido en B.1
- **Backend:** integración de rutas/controladores de barberos y auditoría, resiliencia ante tablas no migradas (`barbers`/`audit_logs`) con estados controlados, registro de auditoría de activación/desactivación de barberos (incluido cambio de estado en edición), saneamiento recursivo del logger (claves sensibles anidadas + límite de profundidad) y endurecimiento de opciones de asociación de usuario.
- **Frontend:** páginas de barberos y auditoría, navegación/tipos/contrato dashboard actualizados, estados vacío/no disponible/carga/procesando, confirmación en activación/desactivación, prevención de envíos duplicados, mensajes/etiquetas en español y correcciones de encoding/mojibake en archivos tocados.
- **Pruebas:** añadidas pruebas Unit/Feature B.1 y validaciones seguras ejecutadas con éxito (`php -l`, `npm run typecheck`, `npm run build`, `vendor\bin\phpunit --testsuite Unit`); suites Feature ejecutadas en Docker (Entrega 2.6).

## Pendientes y bloqueos
- **Entornos protegidos:** `phpunit.xml` apunta a `mb_barber_testing:3307`; migraciones B.1 **no aplicadas** en `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`. No se ejecutaron pruebas de escritura contra bases protegidas.
- **Sincronización de permisos en BD protegidas/existentes fuera de Docker:** `audit.view`/`barbers.*` no sincronizados allí; en Docker integrados.
- **`EmailNormalizationMigrationRemediationTest`:** no ejecutada en Docker por salvaguarda (requiere BD temporal dedicada `mb_barber_migtest` autorizada).
- **Recuperación/sesiones:** revocación completa de sesiones en reset depende del driver (solo eliminación directa en driver `database`); compatibilidad broker/tokens con `email_normalized`, expiración/uso único y entregabilidad SMTP no verificadas en ejecución real.
- **Validación visual manual:** responsive/accesibilidad/consola JS y flujo autenticado/dashboard no verificados en navegador real en este entorno.
- **Fase/decisiones:** Fase 1.1 no cerrada formalmente. D-08, D-15, D-20: `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.

## Restricciones respetadas
- Sin modificaciones en `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit` ni otras bases protegidas; sin migraciones/DDL/DML/pruebas con escritura contra bases protegidas; sin cambios en `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php`; sin commits/push ni comandos Git destructivos; sin instalación de dependencias ni cambios de versiones/servicios globales. MySQL80/3306 y MySQL84/3307 intactos.
