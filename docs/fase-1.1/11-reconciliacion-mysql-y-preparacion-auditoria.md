# 11 — Reconciliación MySQL y preparación controlada de la base de auditoría (Fase 1.1.4)

- **Proyecto:** MB Barber
- **Fecha de diagnóstico:** 2026-11-19
- **Fase:** 1.1.4 — Reconciliación de MySQL y preparación controlada de la base de auditoría
- **Tipo:** diagnóstico y preparación de solo lectura (sin ejecución de M-01 a M-08, sin DDL/DML de cambios, sin creación de recursos)
- **Referencias obligatorias:** `docs/fase-1.1/07-diagnostico-tecnico-y-reconciliacion.md`, `docs/fase-1.1/08-auditoria-independiente-de-cierre.md`, `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md`, `docs/fase-1.1/10-evidencia-validacion-migraciones.md` (leídos íntegramente y contrastados con evidencia actual)
- **Restricciones respetadas:** conexión e inspección exclusivamente sobre MySQL 8.4.13 en `127.0.0.1:3307`; sin creación de bases de datos/usuarios, sin modificación de privilegios, sin migraciones, sin M-01 a M-08, sin inserción/actualización/eliminación de datos, sin cambios de esquema, sin eliminación de bases/tablas, sin modificaciones de código/dependencias/documentos anteriores/configuraciones persistentes/servicios, sin uso de MySQL 8.0, sin SQLite, sin commits/push/despliegues, sin exposición de contraseñas/tokens/secretos. **No se declaran aprobadas Fase 1 ni Fase 1.1. No se inicia Fase 1.1.5.**

## 1. Resumen ejecutivo

- **Veredicto:** **B — DIAGNÓSTICO CON OBSERVACIONES** (la causa operativa del bloqueo 1044 y la brecha de permisos son verificables y se documenta una solución de permisos mínimos; persisten elementos no verificables por privilegios/visibilidad insuficientes de la cuenta disponible, en particular la existencia real de `mb_barber_testing` y la disponibilidad de una cuenta administrativa).
- **Estado del bloqueo:** confirmado y explicado. La cuenta conectada (`mb_barber_migrator@127.0.0.1`, sesión autenticada como `mb_barber_migrator@localhost`) dispone únicamente de `USAGE` global y privilegios limitados al esquema `mb_barber`; carece de privilegio global `CREATE` (y de cualquier privilegio sobre esquemas distintos de `mb_barber`) necesario para ejecutar `CREATE DATABASE mb_barber_migration_audit`. El intento documentado en Fase 1.1.3 devolvió `SQLSTATE[42000]`, error MySQL **1044** (acceso denegado para crear la base), coherente con los privilegios observados.
- **¿Puede prepararse una solución segura?:** **Sí, a nivel de diseño y procedimiento documentado**, sujeta a intervención administrativa autorizada y fuera de esta fase. La solución propuesta consiste en crear exclusivamente la base temporal `mb_barber_migration_audit` (`utf8mb4`/`utf8mb4_unicode_ci`) y, si es necesario, una cuenta temporal con permisos mínimos acotados solo a ese esquema, sin permisos globales innecesarios, sin acceso de escritura a `mb_barber`/`mb_barber_testing` y con revocación/limpieza posterior. **Ningún comando propuesto fue ejecutado.**

## 2. Identificación del entorno

| Elemento | Evidencia observada (solo lectura) |
|---|---|
| Host de conexión | `127.0.0.1` |
| Puerto | `3307` (`@@port`) |
| Versión del servidor | `8.4.13` (`@@version`) |
| Edición/comentario | `MySQL Community Server - GPL` (`@@version_comment`) |
| Hostname del servidor | `DESOFT` (`@@hostname`) |
| Identidad efectiva de privilegios | `CURRENT_USER()` = `mb_barber_migrator@127.0.0.1` |
| Identidad autenticada de sesión | `USER()` = `mb_barber_migrator@localhost` |
| Evidencia de uso de MySQL 8.4.13 | Consultas ejecutadas contra `127.0.0.1:3307` devolvieron `@@version=8.4.13`, `@@port=3307`; inventario visible coherente con instancia del proyecto (`mb_barber` con 18 tablas/10 migraciones). No se accedió a MySQL 8.0 (puerto 3306). |
| Configuración de conexión utilizada para inspección | `.env.migration` (solo nombres de claves: `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_CHARSET`, `DB_COLLATION`); valores sensibles no expuestos ni registrados. |

**Catálogos visibles para la cuenta (evidencia):** `SHOW DATABASES` e `information_schema.schemata` listan `information_schema`, `mb_barber`, `performance_schema`.

## 3. Matriz de bases de datos

> **Criterio aplicado:** se distingue explícitamente entre **existencia confirmada** (visible/accesible y verificable por catálogo/objetos), **inexistencia confirmada** (no aplica con certeza bajo visibilidad restringida) y **existencia no determinable por falta de permisos de visibilidad**. La ausencia en `SHOW DATABASES`/`information_schema.schemata` no se interpreta como prueba absoluta de inexistencia cuando la cuenta carece de privilegios de visibilidad sobre el esquema.

| Base de datos | Existencia | Tablas | Migraciones | Estado |
|---|---|---|---|---|
| `mb_barber` | **Confirmada existente** (visible en `SHOW DATABASES` e `information_schema.schemata`; accesible) | **18**: `branches`, `cache`, `cache_locks`, `customers`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `permission_role`, `permissions`, `roles`, `services`, `sessions`, `tenant_memberships`, `tenant_slugs`, `tenants`, `users` | **10** filas en `migrations` (batches 1–4), migraciones 0001..0003 y 2026_11_18/19 aplicadas, orden coherente con repositorio | Operativa/visible; charset `utf8mb4`, collation `utf8mb4_unicode_ci`; **no modificada** en esta fase |
| `mb_barber_testing` | **No determinable por falta de permisos de visibilidad** (no aparece en `SHOW DATABASES` ni en `information_schema.schemata` visibles para `mb_barber_migrator@127.0.0.1`; sin privilegios de esquema observados para ella; sin tablas/objetos accesibles observados) | No verificables con la cuenta disponible | No verificables con la cuenta disponible | Estado real indeterminado desde esta cuenta; **ninguna operación realizada** |
| `mb_barber_migration_audit` | **No determinable por falta de permisos de visibilidad** (no visible en catálogos para la cuenta). Señales adicionales no concluyentes: precondición en 1.1.3 no la mostró como visible y el intento de `CREATE DATABASE` falló con **1044** (no con 1007 “database exists”), lo cual es consistente con ausencia o con falta de privilegio, pero 1044 no prueba inexistencia bajo permisos restringidos | No aplicable / no verificables | No aplicable / no verificables | Base temporal objetivo no disponible para uso; **no creada, no modificada, no eliminada** |

## 4. Reconciliación histórica

### 4.1 Hechos contrastados

| Fuente | Afirmación relevante sobre `mb_barber_testing` | Naturaleza |
|---|---|---|
| `docs/fase-1.1/07-diagnostico-tecnico-y-reconciliacion.md` | Registra configuración (`.env.testing`, `phpunit.xml`) apuntando a `mb_barber_testing` en 127.0.0.1:3307 y señala explícitamente: “No se inspeccionó directamente el contenido/estado de la BD `mb_barber_testing`…” y limitación de no re-ejecutar pruebas para no modificar BD de pruebas. | Evidencia de **configuración declarada**, no de existencia/estado real inspeccionado. |
| `docs/fase-1.1/08-auditoria-independiente-de-cierre.md` | Registra configuración observada (bases `mb_barber` y `mb_barber_testing` según `.env`/`.env.testing`/`phpunit.xml`) y ejecución de suite contra entorno de pruebas según `phpunit.xml`; no aporta inspección de catálogo de `mb_barber_testing` como esquema visible/contado en la matriz de BD operativa del informe. | Evidencia de **configuración/uso esperado** en contexto de pruebas, no confirmación de existencia por catálogo en esta cuenta. |
| `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` | Trata a `mb_barber_testing` como base configurada a evitar para pruebas destructivas, salvo autorización/verificación previa. | Medida de **precaución/procedimiento**. |
| `docs/fase-1.1/10-evidencia-validacion-migraciones.md` | Indica “`mb_barber_testing`: **no existe** en este servidor.” en línea base y confirmación posterior. | Conclusión formulada a partir de observación con cuenta de visibilidad limitada (no aparecía en inventario visible/resultado de sondeo bajo `mb_barber_migrator`), **más fuerte que lo demostrable** bajo la regla de visibilidad restringida. |
| Evidencia actual (Fase 1.1.4) | `mb_barber_testing` no es visible en `SHOW DATABASES`/`information_schema.schemata` para `mb_barber_migrator@127.0.0.1`; la cuenta solo tiene privilegios sobre `mb_barber.*`. | **No visible**; existencia **no determinable** por falta de permisos de visibilidad. |

### 4.2 Reconciliación

- **No existe contradicción probada entre “existía” y “no existe”:** `07`/`08` no demostraron existencia por inspección directa de catálogo/objetos con una cuenta con visibilidad suficiente; documentaron configuración y, en su caso, contexto de ejecución de pruebas. `10` interpretó la no visibilidad como inexistencia, lo cual no es concluyente si la cuenta no tiene privilegios para ver el esquema.
- **Discrepancia explicable por evidencia disponible:** (a) diferencia entre **base configurada/referenciada** y **base confirmada existente/visible** para una cuenta concreta; (b) visibilidad en MySQL depende de privilegios, por lo que la misma base puede ser invisible para `mb_barber_migrator` y aun así existir; (c) la configuración del repositorio (`phpunit.xml`, `.env.testing`) sigue apuntando a `mb_barber_testing` en 127.0.0.1:3307, lo que indica intención/configuración, no estado actual verificable.
- **Lo que no puede afirmarse sin evidencia adicional:** que `mb_barber_testing` fue eliminada, renombrada, creada en otra instancia/puerto, o que nunca existió. Tampoco puede confirmarse su existencia actual. **No se inventa una explicación causal.**

**Clasificación de la discrepancia:** reconciliada como **diferencia entre configuración/hallazgos previos y evidencia de visibilidad/privilegios actual**, con estado de existencia de `mb_barber_testing` **no verificable por privilegios insuficientes** desde la cuenta disponible.

## 5. Diagnóstico de permisos

### 5.1 Cuenta utilizada para la inspección y el intento previo

| Aspecto | Evidencia |
|---|---|
| Cuenta configurada para conexión de migración (origen) | `DB_USERNAME` definido en `.env.migration` (valor no expuesto). La identidad efectiva observada corresponde a `mb_barber_migrator`. |
| `CURRENT_USER()` (privilegios efectivos) | `mb_barber_migrator@127.0.0.1` |
| `USER()` (identidad autenticada) | `mb_barber_migrator@localhost` |
| Cuenta que intentó crear la base en 1.1.3 | La configurada en `.env.migration` (misma conexión/cuenta de contexto de migración), evidenciada por el error: `Access denied for user 'mb_barber_migrator'@'127.0.0.1' to database 'mb_barber_migration_audit'` (1044). |

### 5.2 Privilegios efectivos verificables

**`SHOW GRANTS` / `SHOW GRANTS FOR CURRENT_USER()` (resultado observado):**
- `GRANT USAGE ON *.* TO \`mb_barber_migrator\`@'127.0.0.1'`
- `GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES ON \`mb_barber\`.* TO \`mb_barber_migrator\`@'127.0.0.1'`

**`information_schema.USER_PRIVILEGES`:** únicamente `USAGE` (`IS_GRANTABLE=NO`) para `'mb_barber_migrator'@'127.0.0.1'`.

**`information_schema.SCHEMA_PRIVILEGES`:** privilegios limitados al esquema `mb_barber` (`IS_GRANTABLE=NO`): `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `DROP`, `REFERENCES`, `INDEX`, `ALTER`, `CREATE TEMPORARY TABLES`, `LOCK TABLES`.

**`information_schema.TABLE_PRIVILEGES`:** sin filas visibles.

**Interpretación:** privilegios **no globales** de administración; acceso efectivo de nivel esquema **solo para `mb_barber`**. No se observan privilegios globales `CREATE`, `CREATE USER`, `GRANT OPTION`, ni privilegios sobre `mb_barber_testing` o `mb_barber_migration_audit`.

### 5.3 Error 1044 (evidencia y causa)

| Elemento | Detalle |
|---|---|
| Operación que falló (1.1.3) | `CREATE DATABASE \`mb_barber_migration_audit\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` |
| Resultado | `SQLSTATE[42000]: Syntax error or access violation: 1044 Access denied for user 'mb_barber_migrator'@'127.0.0.1' to database 'mb_barber_migration_audit'` |
| Precondición verificada (1.1.3 y 1.1.4) | Nombre objetivo no visible como esquema accesible para la cuenta al momento de la comprobación; 1044 (no 1007) |
| Causa verificada | La cuenta carece del privilegio requerido para crear un nuevo esquema/base de datos. En MySQL, `CREATE DATABASE` requiere el privilegio **`CREATE` global** (o un nivel de privilegio administrativo equivalente aplicable). La cuenta solo tiene `CREATE` dentro de `mb_barber.*`, insuficiente para crear `mb_barber_migration_audit`. |
| Privilegio específico faltante (mínimo para la operación fallida) | **`CREATE` (global)** para poder ejecutar `CREATE DATABASE` sobre un esquema nuevo/no autorizado; alternativamente, que un administrador cree la base y otorgue privilegios mínimos sobre `mb_barber_migration_audit.*` a una cuenta de trabajo. |

### 5.4 Disponibilidad de cuenta administrativa y limitaciones de inspección

- **Cuenta administrativa disponible para operación limitada:** **no verificable** con los privilegios actuales. No es posible consultar `mysql.user`, `mysql.db`, cuentas/roles del sistema ni privilegios de otros usuarios; no se dispone de evidencia de credenciales o acceso administrativo alterno.
- **Intentos no realizados (por restricción):** no se intentó adivinar contraseñas, elevar privilegios, acceder a cuentas ajenas ni consultar/modificar perfiles de otros usuarios del sistema.
- **Limitaciones:** la visibilidad de esquemas y metadatos está acotada a los privilegios de `mb_barber_migrator@127.0.0.1`; no puede confirmarse la inexistencia absoluta de bases no visibles ni enumerarse cuentas administrativas existentes.

## 6. Propuesta de permisos mínimos

> **Advertencia:** los comandos siguientes son **propuestas documentales NO ejecutadas** en esta fase. Requieren **intervención administrativa autorizada** en MySQL 8.4.13 (`127.0.0.1:3307`), revisión previa, ventana controlada y manejo seguro de credenciales. **No usar `GRANT ALL ON *.*`, `GRANT ALL PRIVILEGES ON *.*` ni permisos globales equivalentes. No modificar `mb_barber_app`, `mb_barber_migrator` ni `mb_barber_test`.**

### 6.1 Principios de diseño

- Crear **exclusivamente** `mb_barber_migration_audit`.
- Charset/collation: `utf8mb4` / `utf8mb4_unicode_ci`.
- Cuenta temporal exclusiva para auditoría (si es necesaria) con acceso **solo** a `mb_barber_migration_audit.*`; sin permisos globales innecesarios, sin `GRANT OPTION`, sin acceso de escritura a `mb_barber` ni `mb_barber_testing`.
- Privilegios suficientes para migraciones/verificaciones M-01 a M-08 (DDL/DML/control transaccional y de tablas típico de Laravel/MySQL en esquema dedicado): `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `DROP`, `ALTER`, `INDEX`, `REFERENCES`, `CREATE TEMPORARY TABLES`, `LOCK TABLES`. `TRIGGER`, `CREATE VIEW`, `EVENT`, `ROUTINE` u otros privilegios globales/especiales **no se proponen** salvo necesidad demostrada en ejecución controlada.
- Credenciales: usar marcadores seguros (`<CONTRASEÑA_SEGURA_TEMPORAL>`); no inventar ni registrar contraseñas reales.
- Conexión futura de ejecución: explícita y aislada a 127.0.0.1:3307, base `mb_barber_migration_audit`, sin modificar `.env*`, `phpunit.xml` ni configuraciones persistentes.

### 6.2 Comandos SQL propuestos (documentación; NO ejecutar)

**A. Verificaciones previas (administrador, solo lectura) — identificar cuenta/host administrativo real antes de actuar:**
```sql
-- Ejecutar con cuenta administrativa autorizada (sesión interactiva segura)
SELECT @@version, @@port, @@hostname, CURRENT_USER(), USER();
SELECT schema_name FROM information_schema.schemata WHERE schema_name IN ('mb_barber','mb_barber_testing','mb_barber_migration_audit');
-- Confirmar que mb_barber_migration_audit no existe o que su creación está autorizada explícitamente
```

**B. Crear la base temporal (administrador autorizado):**
```sql
CREATE DATABASE `mb_barber_migration_audit`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

**C. Crear cuenta temporal exclusiva para auditoría (administrador autorizado, si corresponde):**
```sql
-- Ajustar el host ('127.0.0.1' recomendado para conexión TCP explícita) según política de acceso controlado.
-- Reemplazar el marcador por una contraseña fuerte generada y gestionada de forma segura fuera del repositorio.
CREATE USER 'mb_barber_migration_audit'@'127.0.0.1'
  IDENTIFIED BY '<CONTRASEÑA_SEGURA_TEMPORAL>';
```

**D. Conceder permisos mínimos limitados al esquema temporal (administrador autorizado):**
```sql
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES,
      CREATE TEMPORARY TABLES, LOCK TABLES
  ON `mb_barber_migration_audit`.*
  TO 'mb_barber_migration_audit'@'127.0.0.1';
```

**E. Verificar privilegios (administrador y/o cuenta temporal en prueba de conexión controlada):**
```sql
SHOW GRANTS FOR 'mb_barber_migration_audit'@'127.0.0.1';
SHOW DATABASES; -- desde la cuenta temporal: debe limitarse a lo permitido por privilegios/visibilidad
SELECT schema_name, default_character_set_name, default_collation_name
FROM information_schema.schemata
WHERE schema_name = 'mb_barber_migration_audit';
```

**F. Revocación y limpieza posterior (administrador autorizado, cuando corresponda y tras cierre de evidencia):**
```sql
-- 1) Revocar privilegios del esquema temporal (si la cuenta temporal fue creada)
REVOKE ALL PRIVILEGES, GRANT OPTION ON `mb_barber_migration_audit`.* FROM 'mb_barber_migration_audit'@'127.0.0.1';

-- 2) Eliminar la cuenta temporal (solo si fue creada para esta auditoría)
DROP USER 'mb_barber_migration_audit'@'127.0.0.1';

-- 3) Eliminar exclusivamente la base temporal de auditoría (solo tras verificar que no se requiere evidencia pendiente)
DROP DATABASE `mb_barber_migration_audit`;
```

### 6.3 Notas operativas de seguridad (para ejecución futura autorizada)

- Ejecutar cada bloque solo tras confirmar `@@version=8.4.13` y `@@port=3307` en la sesión administrativa.
- No otorgar privilegios sobre `mb_barber`, `mb_barber_testing`, `mysql`, `information_schema`, `performance_schema`, `sys` ni comodines globales.
- No modificar cuentas existentes (`mb_barber_app`, `mb_barber_migrator`, `mb_barber_test`).
- Si la política requiere evitar creación de cuentas nuevas, alternativa autorizada: que administración cree la base y otorgue temporalmente los privilegios mínimos anteriores **únicamente** sobre `mb_barber_migration_audit.*` a una cuenta de auditoría ya aprobada (distinta de las operativas existentes si es posible), con revocación explícita al finalizar; cualquier cambio de privilegios sobre cuentas existentes queda fuera de esta fase y requeriría autorización específica.
- Registrar en acta (sin secretos) quién ejecutó, cuándo, y evidencias de `SHOW GRANTS`/catálogo antes y después.

## 7. Matriz de riesgos

| Riesgo | Impacto | Mitigación | Estado |
|---|---|---|---|
| Ejecución de DDL/admin en instancia o base incorrecta | Alteración de `mb_barber`, `mb_barber_testing` u otros esquemas | Uso exclusivo de 127.0.0.1:3307, verificación previa de `@@version/@@port/DATABASE()` y nombre exacto `mb_barber_migration_audit`; revisión humana antes de ejecutar comandos propuestos | Controlado en diseño; pendiente de ejecución autorizada |
| Permisos excesivos en cuenta temporal | Exposición o modificación fuera de alcance | GRANT acotado a `mb_barber_migration_audit.*`, sin globales, sin `GRANT OPTION`, sin acceso a otras BD; revocación/eliminación al cierre | Controlado en propuesta |
| Reutilización o modificación de cuentas operativas existentes | Riesgo operativo/seguridad en entornos existentes | Prohibición explícita de modificar `mb_barber_app`, `mb_barber_migrator`, `mb_barber_test`; preferir cuenta temporal dedicada | Controlado en propuesta |
| Exposición de credenciales | Compromiso de acceso | Marcadores `<CONTRASEÑA_SEGURA_TEMPORAL>`, no registrar secretos en docs/logs/repositorio, gestión segura fuera de git | Controlado en propuesta |
| Visibilidad insuficiente para confirmar `mb_barber_testing` / `mb_barber_migration_audit` | Decisiones basadas en estado indeterminado | Clasificación explícita de indeterminación, verificación con cuenta administrativa autorizada antes de crear/eliminar recursos en Fase 1.1.5 | **Observación abierta** |
| Cuenta administrativa no disponible o no autorizada | Bloqueo para crear base/otorgar permisos mínimos | Escalamiento para intervención administrativa limitada y documentada; no intentar bypass | **Bloqueo externo potencial** |
| Afectación a MySQL 8.0 (3306), servicios o configuración persistente | Incidencia fuera del entorno objetivo | No conectar/modificar puerto 3306 ni servicios/configuración global; aislar conexión por proceso/variables temporales | Controlado en diseño |
| Falsos supuestos sobre inexistencia por falta de visibilidad | Creación/eliminación inadecuada o conclusiones erróneas | Verificación administrativa previa de existencia en `information_schema.schemata` con privilegios suficientes antes de cualquier acción | Controlado en procedimiento propuesto |

## 8. Condiciones para Fase 1.1.5

Para poder crear la base temporal y ejecutar M-01 a M-08 de forma segura (sin realizarlo en esta fase), deben cumplirse como mínimo:

1. **Autorización explícita** para intervención administrativa en MySQL 8.4.13 (127.0.0.1:3307) y para la ejecución posterior de Fase 1.1.5/M-01..M-08.
2. **Verificación administrativa previa** (con cuenta con visibilidad suficiente) de la existencia real de `mb_barber_migration_audit` y de `mb_barber_testing`, registrando resultado sin suposiciones por visibilidad limitada.
3. **Disponibilidad de cuenta administrativa autorizada** (o mecanismo aprobado) para: crear `mb_barber_migration_audit` con `utf8mb4`/`utf8mb4_unicode_ci` y, si aplica, crear cuenta temporal/otorgar permisos mínimos solo sobre `mb_barber_migration_audit.*`.
4. **Ejecución documentada y controlada** de los comandos propuestos de creación/GRANT (ajustados si la verificación administrativa lo requiere), con evidencia de `SHOW GRANTS` y de parámetros de la base creada, sin modificar cuentas operativas existentes.
5. **Mecanismo de conexión aislada y no persistente** preparado para apuntar exclusivamente a `mb_barber_migration_audit` (variables de entorno de proceso o archivo temporal externo al repositorio), sin cambios en `.env`, `.env.migration`, `.env.testing`, `phpunit.xml` ni `config/*`.
6. **Verificaciones de seguridad previas a cada corrida:** `SELECT @@version, @@port, @@hostname, DATABASE();` y confirmación de que el objetivo es `mb_barber_migration_audit`.
7. **Plan de ejecución y evidencia** conforme a `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` (escenarios M-01..M-08, datos sintéticos, registro de fallos esperados/caminos felices, consultas de verificación).
8. **Plan de limpieza y revocación** aprobado para eliminar únicamente recursos temporales creados para la auditoría y revocar/eliminar la cuenta temporal si fue creada, tras verificar evidencia completa.
9. **Protección de bases operativas:** confirmación explícita de no uso de `mb_barber`, `mb_barber_testing` ni MySQL 8.0/3306 durante la ejecución.

## 9. Declaración de integridad

### 9.1 Recursos inspeccionados (solo lectura)

- **Documentación leída:** `docs/fase-1.1/07-diagnostico-tecnico-y-reconciliacion.md`, `docs/fase-1.1/08-auditoria-independiente-de-cierre.md`, `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md`, `docs/fase-1.1/10-evidencia-validacion-migraciones.md` (completos).
- **Configuración consultada (valores sensibles no expuestos):** `.env.migration` (nombres de claves `APP_*`/`DB_*`), `phpunit.xml` (entradas `DB_*`), `.env.testing` (nombres de claves `DB_*`).
- **Servidor MySQL (127.0.0.1:3307):** `@@version`, `@@version_comment`, `@@hostname`, `@@port`, `CURRENT_USER()`, `USER()`, `SHOW DATABASES`, `information_schema.schemata`, `SHOW GRANTS`, `SHOW GRANTS FOR CURRENT_USER()`, `information_schema.USER_PRIVILEGES`, `information_schema.SCHEMA_PRIVILEGES`, `information_schema.TABLE_PRIVILEGES`.
- **Esquema `mb_barber` (lectura):** listado de tablas vía `information_schema.tables` y lectura de `mb_barber.migrations` (`COUNT`, filas id/migration/batch).
- **Comprobaciones de visibilidad/objetos:** consultas sobre `information_schema.tables` para `mb_barber`, `mb_barber_testing` y `mb_barber_migration_audit`; verificación de presencia en catálogos visibles.

### 9.2 Confirmación de operaciones no realizadas

Se confirma que **no se realizaron** las siguientes operaciones:

- Creación de bases de datos, usuarios MySQL o modificación de privilegios.
- Ejecución de migraciones o de escenarios M-01 a M-08.
- Inserción, actualización o eliminación de datos.
- Modificación o eliminación de esquemas, bases o tablas.
- Modificación de código, dependencias, documentos anteriores (`07`–`10`), `.env`, `.env.testing`, `.env.migration`, `phpunit.xml` o cualquier configuración persistente.
- Modificación de servicios MySQL o acceso/modificación a MySQL 8.0.
- Uso de SQLite.
- Commits, push o despliegues.

Los scripts temporales de inspección creados en directorio temporal del sistema durante esta fase fueron eliminados tras su uso; no se detectaron recursos temporales residuales creados por esta fase en el servidor MySQL.

---
**Veredicto final:** **B — DIAGNÓSTICO CON OBSERVACIONES**. Causas del error 1044 verificadas y solución de permisos mínimos preparada (comandos documentados, no ejecutados); existencia/estado de `mb_barber_testing` y de `mb_barber_migration_audit` y disponibilidad de cuenta administrativa permanecen no verificables o no confirmables con los privilegios disponibles. No se declaran aprobadas Fase 1 ni Fase 1.1. No se inicia Fase 1.1.5 ni se ejecutan M-01 a M-08. **Detenido para revisión y autorización expresa.**