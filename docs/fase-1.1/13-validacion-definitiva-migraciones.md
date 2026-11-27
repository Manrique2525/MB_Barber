# 13 — Validación definitiva de migraciones (Fase 1.1.6)

- **Proyecto:** MB Barber
- **Fecha de ejecución:** 2026-11-19
- **Fase:** 1.1.6 — Desbloqueo administrativo, aprovisionamiento y validación definitiva de migraciones
- **Tipo:** intento de desbloqueo y ejecución controlada; **detenido en Etapa A** por ausencia de autenticación administrativa legítima disponible para este agente
- **Documentación leída íntegramente:** `docs/fase-1.1/07-diagnostico-tecnico-y-reconciliacion.md`, `docs/fase-1.1/08-auditoria-independiente-de-cierre.md`, `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` (matriz M-01..M-08 utilizada), `docs/fase-1.1/10-evidencia-validacion-migraciones.md`, `docs/fase-1.1/11-reconciliacion-mysql-y-preparacion-auditoria.md` (revisado §6; sintaxis/alcance de comandos verificados conceptualmente, **ningún comando administrativo ejecutado**), `docs/fase-1.1/12-aprovisionamiento-base-auditoria.md`. **No se modificaron documentos anteriores.**
- **Restricciones respetadas:** sin ejecución de M-01..M-08 sobre bases protegidas; sin modificaciones a `mb_barber`, `mb_barber_testing`, cuentas `mb_barber_app`/`mb_barber_migrator`/`mb_barber_test`, MySQL 8.0 (3306), servicios, firewall, ACL, PATH, Herd o instalaciones globales; sin recuperación/extracción/adivinación/reutilización de contraseñas; sin lectura de archivos privados de otros perfiles ni historiales para obtener secretos; sin restablecimiento de contraseñas root, cambios de plugins de autenticación, bypass ni desactivación de controles; sin cambios en `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php` u otras configuraciones persistentes; sin migraciones ejecutadas, sin datos sintéticos insertados, sin cambios de código/dependencias, sin commits/push/despliegues, sin SQLite. **No se declaran aprobadas Fase 1 ni Fase 1.1. No se inicia fase de corrección.**

## 1. Resumen ejecutivo

- **Resultado:** Etapa A completada parcialmente (verificación de instancia objetivo) y **bloqueada** en el requisito de autenticación administrativa legítima (A.3). Etapas B–H no ejecutadas. Escenarios M-01..M-08 **no ejecutados**.
- **Veredicto:** **C — BLOQUEADA** (no se consiguió acceso administrativo legítimo disponible para este agente; no se pudo crear el entorno seguro temporal ni demostrar aislamiento; condiciones esenciales para ejecutar F no satisfechas). No se convierte en A, B ni D por explicación documental.
- **Bloqueos:**
  1. No existe, en el contexto ejecutable de este agente, una cuenta administrativa legítimamente disponible para MySQL 8.4.13 en `127.0.0.1:3307` con credenciales introducibles de forma segura e interactiva. El usuario no proporcionó credenciales administrativas en esta fase y no es posible solicitarlas/introducirlas interactivamente con ocultación segura desde este entorno automatizado sin incumplir las restricciones de manejo de secretos.
  2. La cuenta disponible `mb_barber_migrator@127.0.0.1` carece de privilegios administrativos globales (solo `USAGE` global y privilegios sobre `mb_barber.*`), por lo que no puede crear `mb_barber_migration_audit` ni cuentas/grants; no puede verificarse administrativamente la existencia real de `mb_barber_testing`/`mb_barber_migration_audit` con visibilidad suficiente.
  3. Mecanismos legítimos locales investigados sin éxito: `mysql_config_editor print --all` sin secciones/login paths utilizables; ausencia de `.my.cnf` en perfil del usuario actual; no se encontraron credenciales administrativas legítimas utilizables sin recuperación de secretos.
- **Acción requerida:** intervención del administrador legítimo en sesión interactiva segura contra MySQL 8.4.13 (127.0.0.1:3307) para ejecutar el procedimiento preparado (sección 5 y subsecciones) y, tras autorización, continuar aprovisionamiento/aislamiento/validación M-01..M-08.

## 2. Identificación exacta de MySQL

**Conexión de verificación (cuenta `mb_barber_migrator@127.0.0.1`, solo lectura, 127.0.0.1:3307):**

| Consulta/variable | Resultado |
|---|---|
| `VERSION()` / `@@version` | `8.4.13` |
| `@@version_comment` | `MySQL Community Server - GPL` |
| `@@hostname` | `DESOFT` |
| `@@port` | `3307` |
| `CURRENT_USER()` | `mb_barber_migrator@127.0.0.1` |
| `USER()` | `mb_barber_migrator@localhost` |
| Servicio observado (sistema) | `MySQL84` (Running, Automatic); `MySQL80` (Running, Automatic) — **no accedido** |
| Cliente detectado (local) | `mysql.exe` 8.4.13 en instalación local MySQL Server 8.4 (localización verificada) |
| Confirmación de no conexión a 3306/8.0 | Todas las verificaciones se realizaron explícitamente contra `127.0.0.1:3307` y devolvieron 8.4.13 |

**Entorno de ejecución de herramientas (referencia):** PHP CLI 8.5.12, Laravel Framework 13.42.0 (no se ejecutaron migraciones/artisan migrate).

## 3. Método de autenticación utilizado, sin secretos

| Aspecto | Detalle |
|---|---|
| Método usado para verificación | Conexión programática de solo lectura con credenciales de cuenta operativa de migración ya configurada en `.env.migration` (valores **no expuestos**, **no copiados**, **no registrados**). |
| Métodos administrativos legítimos investigados | (1) `mysql_config_editor print --all`: sin secciones/login paths configurados. (2) Búsqueda de archivos de configuración de cliente en perfil actual (`.my.cnf`/`my.cnf`): no encontrados. (3) Verificación de disponibilidad de cliente MySQL 8.4: disponible localmente. |
| Métodos explícitamente no utilizados | Lectura de archivos privados de otros perfiles, consulta de historiales para secretos, extracción/adivinación/reutilización/restablecimiento de contraseñas, modificación de plugins/auth, bypass o desactivación de controles. |
| Autenticación administrativa | **No disponible** para el agente. Requiere que el administrador legítimo proporcione credenciales explícitamente o las introduzca directamente en cliente MySQL interactivo seguro (`mysql -h 127.0.0.1 -P 3307 -u <CUENTA_ADMIN> -p --protocol=tcp`). |

### 3.1 Procedimiento SQL ejecutable por el administrador legítimo (preparado, NO ejecutado)

> Ejecutar **únicamente** desde una sesión administrativa interactiva conectada y verificada a MySQL **8.4.13** en **127.0.0.1:3307**. Introducir credenciales de forma segura (no en scripts/archivos del repo, no en historial). Sustituir `<CUENTA_ADMIN>` y `<CONTRASEÑA_SEGURA_TEMPORAL>` de forma segura (contraseña robusta, no registrada). Revisar cada paso antes de ejecutar.

```sql
-- A. Verificación de instancia y privilegios (obligatoria)
SELECT VERSION(), @@version, @@hostname, @@port, CURRENT_USER(), USER();
SHOW GRANTS FOR CURRENT_USER();
-- Confirmar: @@version = 8.4.13 y @@port = 3307. Si no, ABORTAR.

-- B. Inspección de existencia real (con visibilidad administrativa)
SELECT schema_name, default_character_set_name, default_collation_name
FROM information_schema.schemata
WHERE schema_name IN ('mb_barber','mb_barber_testing','mb_barber_migration_audit');

SELECT table_schema, COUNT(*) AS tables_count
FROM information_schema.tables
WHERE table_schema IN ('mb_barber','mb_barber_testing','mb_barber_migration_audit')
GROUP BY table_schema;

-- Si mb_barber_migration_audit YA EXISTE: NO eliminar, NO sobrescribir, NO reutilizar.
-- Inspeccionar propietario/contenido/estado y DETENER para revisión de conflicto.

-- C. Creación exclusiva de base temporal (solo si NO existe y no hay conflicto)
CREATE DATABASE `mb_barber_migration_audit`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- D. Verificación post-creación
SELECT schema_name, default_character_set_name, default_collation_name
FROM information_schema.schemata
WHERE schema_name = 'mb_barber_migration_audit';
SELECT COUNT(*) AS tables_count
FROM information_schema.tables
WHERE table_schema = 'mb_barber_migration_audit';

-- E. Cuenta temporal independiente (si es necesaria; host 127.0.0.1)
-- Establecer contraseña robusta de forma segura (no escribir en archivos/logs/repositorio).
CREATE USER 'mb_barber_audit'@'127.0.0.1'
  IDENTIFIED BY '<CONTRASEÑA_SEGURA_TEMPORAL>';

-- F. Permisos mínimos SOLO sobre el esquema temporal
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES
  ON `mb_barber_migration_audit`.*
  TO 'mb_barber_audit'@'127.0.0.1';

-- G. Verificación de grants (sin exponer secretos)
SHOW GRANTS FOR 'mb_barber_audit'@'127.0.0.1';
```

**Verificaciones de aislamiento posteriores (obligatorias antes de cualquier migración), a ejecutar con `mb_barber_audit@127.0.0.1` en sesión separada contra 127.0.0.1:3307:**
```sql
SELECT VERSION(), @@port, CURRENT_USER(), USER(), DATABASE();
-- Seleccionar/usar mb_barber_migration_audit y confirmar
USE `mb_barber_migration_audit`;
SELECT DATABASE();

-- Prueba controlada dentro del esquema temporal
CREATE TABLE `_audit_isolation_probe` (id INT PRIMARY KEY, note VARCHAR(32));
INSERT INTO `_audit_isolation_probe` (id, note) VALUES (1, 'ok');
SELECT * FROM `_audit_isolation_probe`;
DROP TABLE `_audit_isolation_probe`; -- eliminar únicamente la tabla de prueba creada por esta fase

-- Denegación de escritura en bases protegidas (operación no destructiva que debe fallar por permisos)
-- Ejemplo esperado: error de privilegios, sin modificar datos operativos
CREATE TEMPORARY TABLE `mb_barber`.`__audit_should_not_create` (id INT);
-- (debe ser denegado; si se crea por error, DETENER y escalar sin continuar)
-- Repetir comprobación equivalente para mb_barber_testing si existe

SHOW GRANTS; -- confirmar ausencia de privilegios globales/admin y de acceso a otros esquemas
```

**Limpieza de recursos temporales (solo con autorización expresa posterior, tras evidencia completa y verificación de que fueron creados para esta fase):**
```sql
REVOKE ALL PRIVILEGES, GRANT OPTION ON `mb_barber_migration_audit`.* FROM 'mb_barber_audit'@'127.0.0.1';
DROP USER 'mb_barber_audit'@'127.0.0.1';
DROP DATABASE `mb_barber_migration_audit`;
```

> **Nota:** no modificar `mb_barber_app`, `mb_barber_migrator`, `mb_barber_test`; no conceder `GRANT OPTION`, `SUPER`, `SYSTEM_USER`, `FILE`, `PROCESS`, privilegios globales ni acceso a otros esquemas. Si el aislamiento no puede demostrarse, **detener** sin ejecutar migraciones.

## 4. Estado previo de las bases

| Base | Visibilidad (cuenta `mb_barber_migrator@127.0.0.1`) | Charset/Collation | Tablas (observadas) | Migraciones | Estado previo / observación |
|---|---|---|---:|---:|---|
| `mb_barber` | Visible | `utf8mb4` / `utf8mb4_unicode_ci` | 18 | 10 | Base operativa confirmada; no modificada |
| `mb_barber_testing` | No visible | No determinable | 0 observadas por cuenta limitada | No determinable | **Existencia/estado no determinados administrativamente** (no asumir inexistencia por falta de visibilidad) |
| `mb_barber_migration_audit` | No visible | No determinable | 0 observadas por cuenta limitada | No aplicable | **Existencia no confirmada administrativamente**; no creada por esta fase; conflicto existente debe investigarse por admin antes de crear/reutilizar |

`SHOW DATABASES` (cuenta limitada): `information_schema`, `mb_barber`, `performance_schema`.

## 5. Evidencia de creación de la base temporal

- **Base `mb_barber_migration_audit`:** **no creada** en esta fase.
- **Motivo:** Etapa A bloqueada (sin autenticación administrativa legítima disponible/utilizable); Etapa B no ejecutada.
- **Evidencia:** ninguna operación DDL administrativa realizada. Estado posterior (misma cuenta, misma instancia) sin cambio de visibilidad/estado observable respecto a las bases consultadas.
- **Conflicto:** no se detectó creación nueva; al no poder confirmarse administrativamente la no existencia, aplica la regla de parada: **no eliminar, no sobrescribir, no reutilizar** hasta inspección administrativa.

## 6. Cuenta temporal y privilegios

- **Cuenta `mb_barber_audit@127.0.0.1`:** **no creada**.
- **Privilegios concedidos por esta fase:** ninguno.
- **Cuentas existentes (`mb_barber_app`, `mb_barber_migrator`, `mb_barber_test`):** no modificadas (sin cambios de privilegios/contraseñas).
- **`SHOW GRANTS` de cuenta temporal:** no aplicable.

## 7. Pruebas de aislamiento

| Prueba | Resultado esperado | Resultado obtenido | Evidencia |
|---|---|---|---|
| Conexión como `mb_barber_audit` a 127.0.0.1:3307 | Éxito y sesión en instancia correcta | **No ejecutada** | Cuenta/base no aprovisionadas |
| Base seleccionada = `mb_barber_migration_audit` | `DATABASE()` correcto | **No ejecutada** | — |
| Crear/leer/escribir/eliminar tabla de prueba en esquema temporal | Permitido; solo tabla creada por la fase eliminada | **No ejecutada** | — |
| Denegación de escritura en `mb_barber` | Denegada sin modificar tablas operativas | **No ejecutada** | — |
| Denegación de escritura en `mb_barber_testing` (si existe) | Denegada | **No ejecutada** | — |
| Sin privilegios administrativos globales | Confirmado por grants | **No ejecutada** | — |

**Conclusión:** aislamiento **no demostrado** (condición esencial incumplida para Etapa F).

## 8. Matriz M-01 a M-08

> Fuente: `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` (§4.2, §4.3, §6). Matriz preparada para ejecución futura **solo** en `mb_barber_migration_audit` bajo condiciones autorizadas y aislamiento demostrado. **No ejecutada en esta fase.**

| ID | Objetivo | Estado inicial requerido | Datos sintéticos necesarios (ficticios) | Migración(es)/acción involucrada(s) | Consulta de verificación (orientativa) | Resultado esperado | Condición de fallo | Evidencia a conservar | Estado |
|---|---|---|---|---|---|---|---|---|---|
| M-01 | Validar camino feliz de integridad tenant y FKs compuestas | Esquema aplicado hasta antes de `2026_11_19_000001`, con datos consistentes | Tenants, roles y memberships válidos del mismo tenant; customers con `user_id` NULL o membership activa válida | Ejecutar `2026_11_19_000001_tenant_integrity_constraints` | `SHOW CREATE TABLE`, `information_schema.TABLE_CONSTRAINTS/KEY_COLUMN_USAGE` para FKs/uniques; conteos de integridad = 0 violaciones | Éxito; constraints/FKs compuestas creadas; sin violaciones | Error de migración, constraints ausentes o inconsistencias | Salida `migrate`, `migrate:status`, DDL, consultas | **NO VERIFICABLE** (bloqueado) |
| M-02 | Validar prechequeo de rol cross-tenant en memberships | Igual a M-01 | `tenant_memberships.role_id` apunta a `roles.id` cuyo `tenant_id` difiere del membership | Ejecutar `2026_11_19_000001` | Conteo prechequeo equivalente a migración; estado de esquema antes/después del intento | **Fallo esperado** (prechequeo) antes de alterar esquema; sin estado inconsistente no controlado | Migración pasa indebidamente o deja esquema inconsistente | Error/código salida, mensaje, `migrate:status`, DDL/estado | **NO VERIFICABLE** |
| M-03 | Validar prechequeo de customer con `user_id` sin membership en su tenant (B-1/C-13) | Igual a M-01 | `customers.user_id` no nulo sin fila en `tenant_memberships` para `(tenant_id,user_id)` | Ejecutar `2026_11_19_000001` | Conteo de customers huérfanos respecto a membership; estado esquema | **Fallo esperado** (prechequeo membership faltante) | Pasa indebidamente o inconsistencia | Igual M-02 | **NO VERIFICABLE** |
| M-04 | Validar prechequeo de customer vinculado a membership inactiva (B-1/C-13) | Igual a M-01 | `customers.user_id` vinculado a `tenant_memberships.is_active = 0` | Ejecutar `2026_11_19_000001` | Conteo de vínculos a memberships inactivas; estado esquema | **Fallo esperado** (prechequeo membership inactiva) | Pasa indebidamente o inconsistencia | Igual M-02 | **NO VERIFICABLE** |
| M-05 | Validar detección de colisiones de email tras normalización (C-14) | Estado compatible previo a `2026_11_19_000002` con usuarios sin duplicados post-normalización | Emails que colisionan al normalizar, p.ej. `" User@Example.com "` y `"user@example.com"` (distintas filas) | Ejecutar `2026_11_19_000002_normalize_email_columns` (secuencia aplicable) | Conteo de duplicados por `LOWER(TRIM(email))`/`email_normalized`; estado de columnas/datos | **Fallo esperado** por duplicados detectados en prechequeo; detención segura sin fusión automática | Pasa, fusiona usuarios o pierde datos | Error, datos antes/después, `users`/`customers` | **NO VERIFICABLE** |
| M-06 | Validar backfill/normalización correcta sin colisiones (C-14) | Estado compatible previo a `2026_11_19_000002` | Usuarios/clientes normalizables sin colisión (`Foo@Bar.test`, `  baz@qux.test `, espacios/mayúsculas; customers con `NULL`/vacío según normalizador `normalizeOrNull`) | Ejecutar `2026_11_19_000002` | Comparación `email` vs `email_normalized` esperado; unicidad; conteos; sin nulos inválidos | Éxito; normalización coherente en `users` y `customers`; constraints respetadas; sin pérdida/fusión | Normalización incorrecta, pérdida, colisión no detectada | Datos antes/después, consultas, `migrate:status` | **NO VERIFICABLE** |
| M-07 | Validar defensa en profundidad por constraints/FKs (cross-tenant/unicidades) | Esquema completo migrado en base temporal limpia | Intentos DML de violación: FK compuesta, unicidad tenant-scoped, referencias cross-tenant | DML controlado de verificación (no migración) | `INSERT/UPDATE` que deben fallar; conteos sin cambios indebidos | Rechazo por constraints de BD | Inserción/actualización indebida aceptada | Sentencias, errores SQL, conteos | **NO VERIFICABLE** |
| M-08 | Validar coherencia de tipos/constraints de negocio (D-18/C-4..C-6 a nivel BD) | Esquema completo migrado en base temporal limpia | Datos válidos/inválidos por tenant: `currency_scale`, `price_minor` bigint unsigned, relaciones correctas; casos límite/valores fuera de rango o negativos donde aplique | Inserciones/actualizaciones de verificación | Aceptación/rechazo según tipo/unsigned/FK/unique | Comportamiento acorde a esquema y tipos | Aceptación de valores inválidos o rechazo indebido de válidos | DDL, DML, errores, filas resultantes | **NO VERIFICABLE** |

**Cobertura requerida explícita (a ejecutar cuando se autorice):** datos preexistentes, nulos, correos con mayúsculas/minúsculas y espacios, colisiones post-normalización, relaciones usuarios/memberships, clientes vinculados a usuarios, restricciones de integridad, claves foráneas compuestas, backfill, rollback, ausencia de pérdida de datos y ausencia de asociaciones automáticas incorrectas. Cualquier aspecto no definido con suficiente detalle en `09` debe registrarse como carencia antes de improvisar (ninguno ejecutado en esta fase).

## 9. Datos sintéticos utilizados

- **Utilizados:** ninguno (no se creó base temporal ni se insertaron datos).
- **Previstos:** datasets ficticios y desechables por escenario conforme a matriz anterior y `09` §4.3 (tenants, roles, memberships, users, customers, branches/services según punto de corte), sin datos reales ni información sensible.

## 10. Migraciones ejecutadas

- **Ejecutadas en esta fase:** ninguna.
- **Esperadas por escenario (según plan):** M-01..M-04 → `2026_11_19_000001_tenant_integrity_constraints`; M-05..M-06 → `2026_11_19_000002_normalize_email_columns` (en secuencia aplicable al punto de corte); M-07..M-08 → estado de esquema completo migrado (todas las migraciones hasta HEAD) para verificaciones DML. Ninguna aplicada por bloqueo.

## 11. Consultas SQL de verificación

### 11.1 Ejecutadas en esta fase (solo lectura, 127.0.0.1:3307)

```sql
SELECT VERSION() AS version_fn, @@version AS version, @@version_comment AS version_comment,
       @@hostname AS hostname, @@port AS port, CURRENT_USER() AS current_user_fn, USER() AS user_fn;
SHOW DATABASES;
SELECT schema_name, default_character_set_name, default_collation_name
FROM information_schema.schemata WHERE schema_name IN ('mb_barber','mb_barber_testing','mb_barber_migration_audit');
SELECT table_schema, COUNT(*) AS c FROM information_schema.tables
WHERE table_schema IN ('mb_barber','mb_barber_testing','mb_barber_migration_audit') GROUP BY table_schema;
SELECT COUNT(*) FROM `mb_barber`.`migrations`;
SHOW GRANTS FOR CURRENT_USER();
```

**Resultados clave:** MySQL 8.4.13, 3307, `DESOFT`, `mb_barber_migrator@127.0.0.1`; `mb_barber` visible (`utf8mb4`/`utf8mb4_unicode_ci`, 18 tablas, 10 migraciones); `mb_barber_testing` y `mb_barber_migration_audit` no visibles para esta cuenta; privilegios limitados a `mb_barber.*`.

### 11.2 Previstas para M-01..M-08 (no ejecutadas)

- `migrate:status`, inspección de `information_schema.TABLE_CONSTRAINTS`, `KEY_COLUMN_USAGE`, `COLUMNS`, `STATISTICS`.
- Conteos de integridad (roles/memberships cross-tenant, customers sin membership válida, memberships inactivas).
- Validación de normalización: comparación `email`/`email_normalized`, duplicados por valor normalizado, nulos/vacíos.
- DML de prueba (INSERT/UPDATE) para confirmar rechazos por FK/unique/unsigned.
- Consultas de estado pre/post intento para escenarios de fallo esperado y rollback (cuando corresponda).

## 12. Resultados reales

| Escenario / bloque | Resultado real |
|---|---|
| Etapa A (verificación servidor objetivo) | **PASS** (instancia confirmada: MySQL 8.4.13, 127.0.0.1:3307, no 3306/8.0) |
| Etapa A (autenticación administrativa legítima disponible) | **FAIL/BLOQUEADO** (no disponible para el agente; sin credenciales proporcionadas ni mecanismo seguro utilizable) |
| Etapa B (inspección administrativa y creación de `mb_barber_migration_audit`) | **NO EJECUTADA** |
| Etapa C (cuenta `mb_barber_audit` y grants mínimos) | **NO EJECUTADA** |
| Etapa D (aislamiento) | **NO EJECUTADA** |
| Etapa E (preparación operativa con entorno listo) | **PARCIAL** (matriz construida desde `09`; entorno temporal no disponible) |
| Etapa F (M-01..M-08) | **NO EJECUTADA** |
| M-01 | **NO VERIFICABLE** |
| M-02 | **NO VERIFICABLE** |
| M-03 | **NO VERIFICABLE** |
| M-04 | **NO VERIFICABLE** |
| M-05 | **NO VERIFICABLE** |
| M-06 | **NO VERIFICABLE** |
| M-07 | **NO VERIFICABLE** |
| M-08 | **NO VERIFICABLE** |
| Etapa G (reconciliación con evidencia completa) | **NO COMPLETABLE** (sin resultados de escenarios) |
| Etapa H (limpieza de recursos creados por la fase) | **No aplica** (no se crearon base/cuenta/tabla de prueba) |

## 13. Fallos y limitaciones

| ID | Tipo | Descripción | Evidencia | Impacto |
|---|---|---|---|---|
| L-01 | Bloqueante | Ausencia de autenticación administrativa legítima disponible/utilizable para crear entorno temporal seguro en 127.0.0.1:3307 | Investigación de mecanismos legítimos (sin login paths utilizables, sin `.my.cnf` en perfil actual), ausencia de credenciales admin proporcionadas, restricciones de seguridad | Impide Etapas B–D y autorización efectiva de F |
| L-02 | Bloqueante derivado | `mb_barber_migration_audit` no creada; aislamiento no demostrado | Sin DDL/admin ejecutado; sin cuenta temporal | Impide ejecutar M-01..M-08 con seguridad |
| L-03 | Limitación de visibilidad | Existencia/estado real de `mb_barber_testing` y `mb_barber_migration_audit` no confirmables con cuenta limitada | No visibles en `SHOW DATABASES`/`schemata`; `mysql.user` inaccesible | Requiere inspección administrativa antes de crear/reutilizar recursos |
| L-04 | Limitación de alcance | M-01..M-08, verificaciones especiales (normalización/colisiones/nulos/espacios/mayúsculas, memberships/tenants/clientes, FKs compuestas, backfill, rollback) no ejecutadas | Sección 12 | Comportamiento con datos preexistentes permanece **NO VERIFICABLE** |

No se identificaron defectos de migración/código por ejecución (no se ejecutaron migraciones ni se modificó el repositorio).

## 14. Verificación de rollback

- **Ejecutada:** no.
- **Motivo:** no se aprovisionó base temporal ni se ejecutaron migraciones/escenarios.
- **Requisito futuro:** documentar comportamiento de rollback en `mb_barber_migration_audit` cuando se ejecute la validación autorizada, especialmente en escenarios de fallo esperado y tras migraciones con DDL/backfill, registrando estado pre/post y límites transaccionales de MySQL según corresponda.

## 15. Estado de las bases protegidas

| Recurso | Estado observado (post-intento) | Conclusión |
|---|---|---|
| `mb_barber` | Visible, `utf8mb4`/`utf8mb4_unicode_ci`, 18 tablas, 10 migraciones | **Intacta / sin cambios observados** |
| `mb_barber_testing` | No visible/no modificada por esta fase | **Sin cambios realizados** (estado real no determinable por visibilidad limitada) |
| `MySQL80` (3306) | Servicio en ejecución, no accedido | **No accedido ni modificado** |
| `mb_barber_app` / `mb_barber_migrator` / `mb_barber_test` | No modificadas | **Sin cambios** |

No se realizaron operaciones de escritura, DDL, migración ni eliminación sobre recursos protegidos.

## 16. Evidencia de integridad

- Instancia correcta y exclusiva verificada: `@@version=8.4.13`, `@@port=3307`, `@@hostname=DESOFT`.
- No conexión a MySQL 8.0/3306.
- Sin creación de base temporal, cuenta temporal, tablas de prueba ni datos sintéticos.
- Sin modificación de código, migraciones, dependencias, configuraciones persistentes ni documentos anteriores.
- Sin commits/push/despliegues.
- Sin exposición de credenciales/secretos.
- Reconciliación B-1/C-1..C-14 frente a resultados M-01..M-08: **no realizable** por ausencia de ejecución; hallazgos previos permanecen con limitación “datos preexistentes NO VERIFICABLE” hasta completar validación autorizada.

## 17. Propuesta de limpieza

- **Durante esta fase:** no aplica eliminación de recursos MySQL temporales (ninguno creado). Scripts auxiliares temporales de inspección en directorio temporal del sistema fueron eliminados.
- **Conservación:** no existe `mb_barber_migration_audit` creada por esta fase que deba conservarse; una vez creada en fase autorizada, debe conservarse mientras haya evidencia pendiente de revisión.
- **Limpieza futura (requiere autorización expresa posterior, tras evidencia verificada):**
  1. Confirmar que `mb_barber_migration_audit` y `mb_barber_audit@127.0.0.1` fueron creados exclusivamente para esta auditoría y no son requeridos.
  2. Revocar privilegios y eliminar cuenta temporal.
  3. Eliminar exclusivamente `mb_barber_migration_audit`.
  4. Eliminar archivos temporales de conexión externos al repositorio (si se hubieran creado) y confirmar ausencia de secretos.
- **Nunca eliminar:** recursos no creados por la fase de auditoría, bases protegidas ni cuentas existentes.

## 18. Recomendación de cierre de Fase 1.1

- **Recomendación:** **No cerrar Fase 1.1**. La validación definitiva con datos preexistentes (M-01..M-08) no se completó por bloqueo administrativo (veredicto **C — BLOQUEADA**).
- **Pasos para desbloqueo (autorizados por intervención administrativa legítima):**
  1. Ejecutar el procedimiento preparado en §3.1 en sesión administrativa segura contra 127.0.0.1:3307, verificando instancia, existencia/conflicto de bases, creando (solo si procede) `mb_barber_migration_audit` (`utf8mb4`/`utf8mb4_unicode_ci`) y cuenta temporal con permisos mínimos, y demostrando aislamiento (Etapas A–D).
  2. Preparar conexión temporal no persistente y ejecutar M-01..M-08 exclusivamente en `mb_barber_migration_audit` conforme a `09`, registrando estado inicial/final, datos sintéticos, SQL, migraciones, resultados (PASS/FAIL/NO VERIFICABLE), rollback y estado de bases protegidas (Etapas E–G).
  3. Solo con evidencia reproducible completa y revisión independiente, reevaluar cierre. Escenarios no verificables, fallos o limitaciones impiden conclusión de aprobación.
- **No se declaran aprobadas Fase 1 ni Fase 1.1.**

---
**Cierre obligatorio (resumen):**
1. **Operaciones realizadas:** lectura de docs 07–12, verificación de MySQL 8.4.13 en 127.0.0.1:3307, inspección legítima de mecanismos de autenticación, consultas de solo lectura sobre estado visible y grants de `mb_barber_migrator`, construcción de matriz M-01..M-08 y procedimiento administrativo, creación de este informe.
2. **Bases/cuentas creadas:** ninguna.
3. **Privilegios concedidos:** ninguno.
4. **Resultados M-01..M-08:** M-01 a M-08 = **NO VERIFICABLE** (no ejecutados).
5. **Bases originales:** `mb_barber` intacta (18 tablas, 10 migraciones) sin cambios observados; `mb_barber_testing`/`MySQL80` no modificados; cuentas existentes sin cambios.
6. **Defectos encontrados:** ninguno demostrado por ejecución (validación no realizada); bloqueo administrativo y limitaciones de visibilidad documentados.
7. **Documentos creados:** `docs/fase-1.1/13-validacion-definitiva-migraciones.md`.
8. **Veredicto:** **C — BLOQUEADA**.

**Detenido para revisión del informe y autorización expresa de la siguiente etapa.**