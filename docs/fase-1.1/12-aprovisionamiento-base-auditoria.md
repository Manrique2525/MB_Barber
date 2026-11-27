# 12 — Aprovisionamiento controlado de base de auditoría (Fase 1.1.5)

- **Proyecto:** MB Barber
- **Fecha de ejecución:** 2026-11-19
- **Fase:** 1.1.5 — Aprovisionamiento controlado de MySQL para auditoría de migraciones
- **Tipo:** intento de aprovisionamiento controlado (operaciones administrativas autorizadas **exclusivamente** sobre recursos temporales definidos), detenido en Etapa A por bloqueo de verificación administrativa
- **Referencias obligatorias:** `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md`, `docs/fase-1.1/10-evidencia-validacion-migraciones.md`, `docs/fase-1.1/11-reconciliacion-mysql-y-preparacion-auditoria.md` (leídos; §6 de `11` revisado y sus comandos verificados conceptualmente para sintaxis/alcance antes de cualquier uso — **ningún comando administrativo propuesto fue ejecutado**)
- **Restricciones respetadas:** conexión de inspección limitada a MySQL `127.0.0.1:3307`; sin modificación de `mb_barber`, `mb_barber_testing`, `mb_barber_app`, `mb_barber_migrator`, `mb_barber_test`, MySQL 8.0 (`MySQL80`, 3306), servicios, firewall, cuentas Windows, ACL, PATH, Herd, PHP/Composer globales; sin cambios en `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php` ni configuraciones persistentes; sin instalación de dependencias; sin migraciones Laravel; sin ejecución de M-01 a M-08; sin inserción de datos sintéticos; sin commits/push/despliegues; sin almacenamiento/impresión de contraseñas, hashes o secretos. **No se declaran aprobadas Fase 1 ni Fase 1.1. No se ejecuta Fase 1.1.6.**

## 1. Resumen ejecutivo

- **Resultado:** **No completado.** Etapa A (verificación administrativa previa) no pudo completarse conforme a los requisitos de la fase porque no se dispuso de una cuenta administrativa legítimamente disponible para este agente en `127.0.0.1:3307`, con credenciales introducibles de forma segura e interactiva en el cliente MySQL. No se realizaron operaciones administrativas ni cambios en el servidor.
- **Veredicto:** **C — BLOQUEADO** (no se pudo completar de forma segura la verificación/aprovisionamiento administrativo requerido).
- **Bloqueos:**
  1. **Cuenta administrativa no disponible en contexto ejecutable y seguro:** la fase exige conexión administrativa a 127.0.0.1:3307 con credenciales introducidas directamente mediante mecanismo seguro e interactivo; el agente no cuenta con credenciales administrativas proporcionadas ni puede obtenerlas interactivamente sin violar las restricciones (no solicitar/guardar contraseñas en archivos, no buscar credenciales de otros usuarios, no intentar cambio de servidor).
  2. **Verificación privilegiada incompleta:** con la única cuenta de conexión operativa disponible (`mb_barber_migrator@127.0.0.1`, privilegios limitados a `mb_barber.*`) no es posible verificar existencia real/estado de `mb_barber_testing` y `mb_barber_migration_audit` con visibilidad suficiente, ni privilegios de la cuenta administrativa, ni privilegios de cuentas existentes relacionadas desde catálogos protegidos (`mysql.user` denegado). La ausencia de visibilidad no se interpreta como inexistencia.
  3. **Consecuencia:** no se ejecutaron Etapas B, C, D ni E (creación de base, cuenta temporal, grants, pruebas de aislamiento, preparación de conexión temporal con credenciales). La base temporal **no fue creada** en esta fase.

## 2. Identificación del servidor

| Elemento | Evidencia observada (inspección de solo lectura, cuenta `mb_barber_migrator@127.0.0.1`) |
|---|---|
| Versión | `VERSION()` / `@@version` = `8.4.13`; `@@version_comment` = `MySQL Community Server - GPL` |
| Host (servidor reportado) | `@@hostname` = `DESOFT` |
| Host de conexión usado | `127.0.0.1` |
| Puerto | `@@port` = `3307` |
| Servicio (observado en sistema) | `MySQL84` en ejecución (`Running`, inicio automático); `MySQL80` también en ejecución (no accedido/modificado) |
| Binarios detectados (solo localización) | Cliente/servidor MySQL 8.4 y 8.0 presentes en instalación local (`...\MySQL Server 8.4\bin\mysql.exe` existente) |
| Identidad de conexión verificada | `CURRENT_USER()` = `mb_barber_migrator@127.0.0.1`; `USER()` = `mb_barber_migrator@localhost` |
| Identidad administrativa requerida (Etapa A) | **No establecida** (sin cuenta administrativa legítimamente disponible para el agente) |

**Confirmación de instancia objetivo:** la conexión de verificación se realizó exclusivamente a `127.0.0.1:3307` y respondió como MySQL 8.4.13. No se conectó a MySQL 8.0 ni al puerto 3306.

## 3. Estado previo

### 3.1 Existencia y estado de bases relevantes (según visibilidad de `mb_barber_migrator@127.0.0.1`)

| Base de datos | Visible en `SHOW DATABASES` / esquemas accesibles | Tablas (conteo vía `information_schema.tables` observable) | Migraciones (`migrations`) | Estado |
|---|---:|---:|---:|---|
| `mb_barber` | Sí | 18 | 10 | **Confirmada existente y accesible** a esta cuenta; charset `utf8mb4`, collation `utf8mb4_unicode_ci`; sin cambios realizados |
| `mb_barber_testing` | No | 0 observadas / no visibles | No verificable | **Existencia/estado no determinables por falta de permisos de visibilidad** (no se interpreta ausencia como inexistencia) |
| `mb_barber_migration_audit` | No | 0 observadas / no visibles | No aplicable | **Existencia/estado no determinables por falta de permisos de visibilidad** con esta cuenta; creación previa fallida por 1044 documentada en 1.1.3; **no creada ni modificada en 1.1.5** |

### 3.2 Estado de cuentas relacionadas (verificable)

| Cuenta | Información verificable desde `mb_barber_migrator` |
|---|---|
| `mb_barber_migrator@127.0.0.1` | `SHOW GRANTS FOR CURRENT_USER()`: `USAGE` global; `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES` sobre `mb_barber.*`. Sin privilegio global `CREATE` para crear nuevos esquemas. |
| `mb_barber_app`, `mb_barber_test`, `mb_barber_audit` (sugerida), `mb_barber_migration_audit` (cuenta homónima posible) | **No verificable:** consulta a `mysql.user` denegada (error 1142) para esta cuenta; no se inspeccionaron ni modificaron. |
| Cuentas administrativas | **No verificable:** sin acceso administrativo legítimo disponible para el agente. |

### 3.3 Privilegios administrativos

- **Cuenta administrativa conectada:** ninguna (requisito de Etapa A no satisfecho).
- **Suficiencia para operaciones autorizadas (crear base temporal aislada y, si aplica, cuenta temporal con grants mínimos):** no demostrada por falta de sesión administrativa.

### 3.4 Condiciones de parada evaluadas (Etapa A)

| Condición | Evaluación |
|---|---|
| Conexión llega a MySQL 8.0 | No (verificado 8.4.13) |
| Puerto distinto de 3307 | No (3307 verificado) |
| No se puede verificar identidad del servidor | Parcialmente mitigado para instancia: versión/host/puerto verificados con cuenta disponible; **identidad/privilegios administrativos no verificables** |
| No hay permisos suficientes | **Sí, para Etapa A/B/C administrativas** (sin cuenta administrativa legítimamente disponible y utilizable de forma segura/interactiva) |
| `mb_barber_migration_audit` ya existe | **No determinable** con visibilidad suficiente; no se eliminó, no se sobrescribió, no se reutilizó |

**Decisión:** **DETENER** la fase en Etapa A. No se intentó cambiar de servidor ni buscar credenciales de otros usuarios.

## 4. Recursos creados

| Recurso | Resultado | Detalle |
|---|---|---|
| Base temporal `mb_barber_migration_audit` | **No creada** | Bloqueo administrativo; sin DDL ejecutado |
| Charset / Collation de base temporal | No aplicable | — |
| Cuenta temporal de auditoría (`mb_barber_audit` u otra) | **No creada** | No se ejecutó Etapa C |
| Tablas de prueba | **No creadas** | No se ejecutó Etapa D |
| Archivos temporales de conexión/credenciales | **No creados** | No se dispuso de credenciales administrativas/cuenta temporal para preparar conexión segura; se evitó crear artefactos persistentes o con secretos |
| Scripts auxiliares de inspección (directorio temporal del sistema) | Creados y **eliminados** durante la sesión | Usados solo para consultas de lectura y verificación previa; sin secretos; sin residuo verificado |

- **Fecha y hora de creación de recursos autorizados:** no aplica (ningún recurso MySQL temporal autorizado fue creado).
- **Identificación de recursos creados por esta fase en MySQL:** ninguno.

## 5. Privilegios

### 5.1 Cuenta verificada (`mb_barber_migrator@127.0.0.1`)

`SHOW GRANTS FOR CURRENT_USER()` (sin información sensible):
- `GRANT USAGE ON *.* TO \`mb_barber_migrator\`@'127.0.0.1'`
- `GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES ON \`mb_barber\`.* TO \`mb_barber_migrator\`@'127.0.0.1'`

### 5.2 Cuenta administrativa

- `SHOW GRANTS`: **no obtenido** (sesión administrativa no disponible).

### 5.3 Cuenta temporal de auditoría

- **No creada**; `SHOW GRANTS` no aplicable.

### 5.4 Observación sobre comandos propuestos (doc. 11 §6)

Los comandos de creación/GRANT/revocación documentados en `11` fueron revisados para su intención y alcance (base `mb_barber_migration_audit`, `utf8mb4`/`utf8mb4_unicode_ci`, privilegios mínimos sobre esquema único, sin globales/`GRANT OPTION`, sin modificación de cuentas existentes). **No se copiaron ni ejecutaron** en esta fase, en cumplimiento de la condición de parada y de la restricción de no realizar cambios sin verificación administrativa completa.

## 6. Pruebas de aislamiento

| Prueba | Resultado esperado | Resultado obtenido | Evidencia |
|---|---|---|---|
| Conexión administrativa a `127.0.0.1:3307` (MySQL 8.4.13) con identidad verificada | Sesión administrativa confirmada y autorizada | **No ejecutada** | Bloqueo: cuenta administrativa no disponible/utilizable de forma segura e interactiva |
| Verificación administrativa de existencia real de `mb_barber_migration_audit` / `mb_barber_testing` | Estado determinado sin ambigüedad de visibilidad | **No concluyente** (solo visibilidad de cuenta limitada) | No visibles para `mb_barber_migrator`; `mysql.user` inaccesible |
| Creación de `mb_barber_migration_audit` (`utf8mb4`/`utf8mb4_unicode_ci`) | Esquema creado en 3307/8.4.13 | **No ejecutada** | Etapa B no iniciada |
| Creación de cuenta temporal y `SHOW GRANTS` limitado a `mb_barber_migration_audit.*` | Privilegios mínimos, sin globales/`GRANT OPTION` | **No ejecutada** | Etapa C no iniciada |
| Crear/eliminar tabla de prueba en `mb_barber_migration_audit` | Permitido dentro del esquema temporal | **No ejecutada** | Etapa D no iniciada; base/cuenta no disponibles |
| Denegación de escritura en `mb_barber` / `mb_barber_testing` desde cuenta temporal | Acceso denegado | **No ejecutada** | Cuenta temporal no creada |
| Ausencia de privilegios globales de administración en cuenta temporal | Sin `SUPER`/`GRANT OPTION`/`*.*` | **No ejecutada** | Cuenta temporal no creada |

**Conclusión de aislamiento:** no demostrable (no se aprovisionaron recursos ni cuenta temporal). No se realizaron pruebas contra tablas operativas.

## 7. Estado de las bases protegidas

| Recurso protegido | Estado observado | Confirmación |
|---|---|---|
| `mb_barber` | Existente, accesible a `mb_barber_migrator`, 18 tablas, 10 migraciones, `utf8mb4`/`utf8mb4_unicode_ci` | **Sin cambios realizados** por esta fase (inspección de solo lectura) |
| `mb_barber_testing` | No visible/no determinable con cuenta disponible | **No modificada**; ninguna operación dirigida a esta base |
| `mb_barber_app` / `mb_barber_migrator` / `mb_barber_test` | No modificadas | Sin cambios de cuentas, contraseñas ni privilegios |
| MySQL 8.0 (`MySQL80`, puerto 3306) | Servicio observado en ejecución | **No accedido ni modificado** |
| Servicios/configuración del sistema y herramientas globales | — | Sin cambios en servicios, firewall, cuentas Windows, ACL, PATH, Herd, PHP/Composer globales |

## 8. Conexión futura

- **Objetivo autorizado (Fase 1.1.6, sujeta a autorización):** `127.0.0.1:3307`, base `mb_barber_migration_audit`, usuario `mb_barber_audit@127.0.0.1` (si se crea según Etapa C aprobada), con privilegios mínimos limitados a `mb_barber_migration_audit.*`.
- **Estado actual:** conexión temporal **no preparada** en esta fase porque no se completó el aprovisionamiento administrativo ni se dispuso de credenciales para configurar y verificar de forma segura una sesión aislada.
- **Método requerido (sin modificar configuraciones persistentes):** en la fase autorizada correspondiente, ejecutar procesos con variables de entorno de proceso o con un archivo de entorno/conexión temporal **fuera del repositorio**, de permisos restrictivos, no versionado, sin impresión de credenciales en logs y con eliminación controlada al finalizar su uso. **Prohibido** modificar `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php`, variables globales del sistema, PATH, Herd o configuración global de PHP/Composer.
- **Verificación previa obligatoria a cada ejecución futura:** `SELECT @@version, @@port, @@hostname, DATABASE(), CURRENT_USER(), USER();` confirmando `8.4.13`, `3307` y `mb_barber_migration_audit`.

## 9. Recursos pendientes

| Recurso | Acción pendiente | Condición |
|---|---|---|
| Base `mb_barber_migration_audit` | Crear (si se confirma inexistencia/conflicto resuelto con cuenta administrativa) y mantener para Fase 1.1.6 | Tras autorización expresa y verificación administrativa en 127.0.0.1:3307 |
| Cuenta temporal `mb_barber_audit` (si necesaria) | Crear con permisos mínimos y verificar aislamiento; revocar/eliminar al terminar la auditoría temporal | Tras autorización expresa; nunca modificar cuentas existentes |
| Mecanismo de conexión temporal no persistente | Preparar fuera del repositorio para Fase 1.1.6 | Cuando existan base/cuenta y credenciales gestionadas de forma segura |
| Eliminación de recursos temporales de auditoría | Eliminar **únicamente** base/cuenta temporales creadas para esta auditoría al concluir la validación y evidencia | Requiere verificación de propiedad/alcance y autorización correspondiente; **no eliminar en esta fase** |

## 10. Declaración de integridad

### 10.1 Operaciones realizadas

- Lectura de documentos obligatorios `09`, `10`, `11` (incluida revisión de §6 de `11`).
- Localización de binarios/servicios MySQL instalados y verificación de estado de servicios `MySQL84`/`MySQL80` (solo lectura).
- Inspección de solo lectura contra `127.0.0.1:3307` (MySQL 8.4.13) con cuenta `mb_barber_migrator@127.0.0.1`: `VERSION()`, `@@version`, `@@hostname`, `@@port`, `CURRENT_USER()`, `USER()`, `SHOW DATABASES`, consultas a `information_schema.schemata`/`information_schema.tables`, lectura de `mb_barber.migrations` (conteo), `SHOW GRANTS FOR CURRENT_USER()`, intento de lectura de `mysql.user` para cuentas relacionadas (denegado, registrado como limitación).
- Creación y posterior eliminación de scripts auxiliares temporales de inspección en directorio temporal del sistema (sin secretos).
- Creación del presente documento de entrega.

### 10.2 Operaciones expresamente no realizadas

- Creación, modificación o eliminación de bases de datos, esquemas, tablas o datos (incluida `mb_barber_migration_audit`).
- Creación, modificación o eliminación de usuarios/cuentas MySQL o de privilegios/grants.
- Conexión administrativa autenticada, ejecución de DDL/DML administrativo, migraciones Laravel, escenarios M-01 a M-08 o inserción de datos sintéticos.
- Modificación de `mb_barber`, `mb_barber_testing`, cuentas `mb_barber_app`/`mb_barber_migrator`/`mb_barber_test`, MySQL 8.0/3306, servicios, firewall, cuentas Windows, ACL, PATH, Herd, PHP/Composer globales.
- Modificación de `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php` u otras configuraciones persistentes.
- Instalación de dependencias, commits, push o despliegues.
- Almacenamiento o exposición de contraseñas, hashes o secretos.

---
**Veredicto final:** **C — BLOQUEADO**. No se pudo completar de forma segura el aprovisionamiento por falta de verificación/ejecución administrativa autorizada y utilizable en esta fase. No se declaran aprobadas Fase 1 ni Fase 1.1. No se ejecuta Fase 1.1.6. No se ejecutan migraciones ni M-01 a M-08. **Detenido para revisión y autorización expresa.**