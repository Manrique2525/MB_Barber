# 03 — Privilegios y aislamiento

- **Fecha/hora:** 2026-11-19 16:53:00 -06:00
- **Fase:** 1.1 — Etapa 2/3 (verificación de privilegios y aislamiento)

## Privilegios concedidos (mínimos, verificados)

**`SHOW GRANTS FOR 'mb_barber_migtest'@'127.0.0.1'`:**
- `GRANT USAGE ON *.* TO \mb_barber_migtest\@\127.0.0.1\`
- `GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES ON \mb_barber_migtest_20261119\.* TO \mb_barber_migtest\@\127.0.0.1\`

**Privilegios globales (`information_schema.user_privileges`):** únicamente `USAGE`, `is_grantable=NO`.

**Privilegios de esquema (`information_schema.schema_privileges`):** únicamente sobre `mb_barber_migtest_20261119` (ALTER, CREATE, CREATE TEMPORARY TABLES, DELETE, DROP, INDEX, INSERT, LOCK TABLES, REFERENCES, SELECT, UPDATE), `is_grantable=NO`.

**Privilegios sobre bases protegidas/ajenas verificadas:** 0 filas para `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`.

**No concedidos:** privilegios globales, `GRANT OPTION`, `SUPER`, `SYSTEM_USER`, `FILE`, `CREATE USER`, privilegios administrativos, acceso a `mb_barber`, `mb_barber_testing` o `mb_barber_migration_audit`.

## Pruebas de aislamiento (sesión independiente como `mb_barber_migtest@127.0.0.1`)

| Prueba | Resultado | Evidencia (código/motivo) |
|---|---|---|
| Identidad/conexión: `VERSION()`, `@@port`, `@@server_uuid`, `CURRENT_USER()` | Correcta (8.4.13, 3307, UUID esperado, cuenta temporal) | EC 0 |
| Uso de `mb_barber_migtest_20261119` y operaciones DDL/DML controladas (crear/insertar/seleccionar/eliminar tabla `_probe`) | Permitido dentro del esquema temporal; tabla eliminada (`probe_left=0`) | EC 0 |
| Lectura `mb_barber.migrations` | **Denegada** | ERROR 1142 (SELECT command denied) |
| Lectura `mb_barber_testing.migrations` | **Denegada** | ERROR 1142 (SELECT command denied) |
| Lectura sobre `mb_barber_migration_audit` (objeto inexistente de prueba) | **Denegada** | ERROR 1142 (SELECT command denied) |
| Escritura/creación en base protegida: `CREATE TEMPORARY TABLE mb_barber.__nope` | **Denegada** | ERROR 1044 (Access denied to database 'mb_barber') |

## Conclusión

Los privilegios son mínimos y están acotados exclusivamente a `mb_barber_migtest_20261119`. El aislamiento frente a `mb_barber`, `mb_barber_testing` y `mb_barber_migration_audit` quedó demostrado mediante pruebas no destructivas desde una sesión independiente de la cuenta temporal.