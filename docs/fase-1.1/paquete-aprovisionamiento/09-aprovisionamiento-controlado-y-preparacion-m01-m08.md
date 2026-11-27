# 09 — Aprovisionamiento controlado y preparación de validación M-01 a M-08 (Fase 1.1)

- **Proyecto:** MB Barber
- **Workspace:** `C:\Users\desoft\Desktop\Sistemas\MB Barber`
- **Fase:** 1.1 — Aprovisionamiento controlado y preparación de validación M-01 a M-08
- **Tipo:** ejecución controlada de etapas autorizadas de aprovisionamiento/verificación + análisis/preparación documental; **sin ejecución de migraciones M-01..M-08**
- **Fecha/hora de elaboración:** 2026-11-19 16:39:56 -06:00
- **Documentación de referencia (solo lectura):** `docs/fase-1.1/08-estabilizacion-identidad-mysql84.md`, `09-plan-de-cierre-de-evidencias.md`, `10-evidencia-validacion-migraciones.md`, `13-validacion-definitiva-migraciones.md`, `14-paquete-desbloqueo-administrativo.md`, `15-evidencia-validacion-migraciones.md`, `16-cierre-validacion-migraciones.md`, paquete `paquete-aprovisionamiento/01`-`04`; migraciones `database/migrations/*` (10 archivos); `app/Support/EmailNormalizer.php`.
- **Restricciones respetadas:** sin modificar `mb_barber`, `mb_barber_testing`, MySQL80/3306, configuraciones persistentes (`.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/*`), código, migraciones existentes, dependencias, servicios Windows, PATH, Herd, PHP/Composer globales, cuentas o privilegios existentes; sin commits/push/despliegues; sin SQLite; sin `git checkout/restore/reset/clean`; sin exponer/almacenar/transmitir secretos en repositorio, informes o terminal. **No se declara Fase 1 ni Fase 1.1 cerrada/aprobada. No se inicia Etapa 2. No se infieren D-08, D-15 ni D-20.**

## 1. Resumen ejecutivo

- **Etapa 1 (revalidación):** completada. Identidad y estado de MySQL84 coinciden con el informe 08 (misma instancia/UUID/PID/datadir/puerto), MySQL84 y MySQL80 en ejecución, bases protegidas presentes, `mb_barber_migration_audit` y `mb_barber_audit` ausentes antes del aprovisionamiento. Sin conflictos detectados.
- **Etapa 2 (aprovisionamiento de auditoría):** completada dentro del alcance autorizado. Se creó exclusivamente `mb_barber_migration_audit` (`utf8mb4`/`utf8mb4_unicode_ci`) y exclusivamente `mb_barber_audit@127.0.0.1` con privilegios mínimos sobre `mb_barber_migration_audit.*` (sin globales, sin `GRANT OPTION`). La contraseña de la cuenta temporal se generó y utilizó solo en memoria de proceso para verificación; **no se registró ni almacenó**.
- **Etapa 3 (verificación de privilegios y aislamiento):** completada. Conexiones administrativas e independientes como `mb_barber_audit` confirmaron identidad, acceso/operaciones permitidas en el esquema de auditoría, denegación de acceso a `mb_barber` y `mb_barber_testing` (consultas/escritura probadas), ausencia de privilegios globales y de `GRANT OPTION` en el alcance verificado.
- **Etapa 4 (determinación del destino de M-01..M-08):** análisis documental y técnico completado; **matriz M-01..M-08 preparada**. No se identifica de forma expresa e inequívoca un destino autorizado para ejecutar migraciones Laravel: `09` propone una base temporal de aplicación independiente (ej. `mb_barber_migtest_<fecha>_<id>`, no creada) mientras otros documentos preparatorios mencionan `mb_barber_migration_audit` como entorno objetivo condicionado. **No se ejecutaron M-01..M-08** (detención conforme a instrucciones: destino no expresamente identificado/autorizado sin ambigüedad). Se presenta plan exacto para aprobación.
- **M-01..M-08:** no ejecutados. **Rollback de validación:** no aplicable.

## 2. Etapa 1 — Revalidación (solo lectura, antes de escrituras)

### 2.1 Identidad del servidor y sesión

| Campo | Valor observado |
|---|---|
| `VERSION()` | 8.4.13 |
| `@@hostname` | DESOFT |
| `@@port` | 3307 |
| `@@server_uuid` | 741b35c4-e380-11f1-a2bd-d843ae7bc832 |
| `@@server_id` | 2 |
| `@@datadir` | `C:\ProgramData\MySQL\MySQL Server 8.4\Data\` |
| `CURRENT_USER()` (sesión admin de verificación) | root@127.0.0.1 |
| `USER()` | root@localhost |
| `NOW()` / `UTC_TIMESTAMP()` (muestra) | 2026-11-19 22:23:03 / 2026-11-19 22:23:03 (UTC, sesión de identidad) |

**Comparación con informe 08:** misma instancia (UUID, server_id, hostname, puerto, datadir) y mismo proceso de escucha observado; **sin cambios de identidad**.

### 2.2 Servicios y proceso/PID

| Elemento | Estado observado |
|---|---|
| Servicio `MySQL84` | Running, StartType Automatic, ProcessId servicio 13508, `--defaults-file="C:\ProgramData\MySQL\MySQL Server 8.4\my.ini" MySQL84` |
| Servicio `MySQL80` | Running, StartType Automatic, ProcessId servicio 5760, `--defaults-file="C:\ProgramData\MySQL\MySQL Server 8.0\my.ini" MySQL80` (intacto) |
| Listener 3307 | `127.0.0.1:3307` OwningProcess **26280** (mysqld.exe, ParentProcessId 13508, creación 19/11/2026 03:21:42 p. m.) |
| Listener 3306 | `::3306` OwningProcess 6644 (instancia MySQL80, intacta) |

**Conclusión:** el PID que escucha en 3307 pertenece a MySQL84 (hijo del servicio MySQL84).

### 2.3 Estado de bases y cuentas (pre-aprovisionamiento)

| Objeto | Resultado |
|---|---|
| `mb_barber` | Existe, `utf8mb4` / `utf8mb4_unicode_ci` (visible en `information_schema.schemata` y `SHOW DATABASES LIKE 'mb_barber%'`) |
| `mb_barber_testing` | Existe, `utf8mb4` / `utf8mb4_unicode_ci` |
| `mb_barber_migration_audit` | **Ausente** (0 filas en `information_schema.schemata`/`SHOW DATABASES LIKE 'mb_barber%'`) |
| `mb_barber_audit` (todos los hosts) | **Ausente** (`mysql.user` count 0; `SHOW GRANTS` para `127.0.0.1`/`localhost` devolvió inexistencia, consistente con ausencia en `mysql.user`) |
| Directorio datadir `mb_barber_migration_audit` | No existía antes de la creación |

**Conflictos:** ninguno. No se detectaron objetos preexistentes a sobrescribir/eliminar.

## 3. Etapa 2 — Aprovisionamiento de auditoría (controlado)

### 3.1 Base `mb_barber_migration_audit`

- **Prechequeo:** ausencia confirmada (`SCHEMA_NAME='mb_barber_migration_audit'` inexistente). Condición de conflicto no cumplida.
- **Acción:** `CREATE DATABASE IF NOT EXISTS \mb_barber_migration_audit\ CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` (ejecutada una sola vez, tras prechequeo sin filas; objeto previamente ausente).
- **Verificación inmediata:** esquema presente con `utf8mb4` / `utf8mb4_unicode_ci`.
- **Verificación filesystem (solo lectura):** directorio `C:\ProgramData\MySQL\MySQL Server 8.4\Data\mb_barber_migration_audit` existente (creado por el servidor).
- **Resultado:** **Aprovisionada correctamente (exclusivamente esta base).**

### 3.2 Cuenta `mb_barber_audit@127.0.0.1`

- **Prechequeo:** `mb_barber_audit@127.0.0.1` y `mb_barber_audit` en cualquier host ausentes.
- **Acción:** creación exclusiva de `mb_barber_audit@127.0.0.1` (autenticación `caching_sha2_password`, cuenta desbloqueada/no expirada) y concesión de privilegios mínimos **solo** sobre `mb_barber_migration_audit.*`.
- **Privilegios concedidos (nivel esquema):** `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES` sobre `mb_barber_migration_audit.*`.
- **Restricciones cumplidas:** sin privilegios globales (solo `USAGE`), sin `GRANT OPTION` (`is_grantable = NO`), sin `CREATE USER`, sin privilegios administrativos (`FILE/PROCESS/SUPER` u otros), sin acceso a `mb_barber`, `mb_barber_testing` ni otros esquemas.
- **Credenciales:** contraseña robusta generada y mantenida únicamente en memoria del proceso de verificación; no escrita en archivos del repositorio, documentación, logs ni salida mostrada. **No se modificaron usuarios preexistentes.**
- **Resultado:** **Aprovisionada correctamente (exclusivamente esta cuenta).**

## 4. Etapa 3 — Verificación de privilegios y aislamiento

### 4.1 Verificación administrativa

| Verificación | Resultado |
|---|---|
| `SHOW GRANTS FOR 'mb_barber_audit'@'127.0.0.1'` | `GRANT USAGE ON *.*` y `GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES ON \mb_barber_migration_audit\.*` |
| `information_schema.user_privileges` | Únicamente `USAGE`, `is_grantable=NO` |
| `information_schema.schema_privileges` | Únicamente `mb_barber_migration_audit` con los privilegios listados, `is_grantable=NO` |
| Privilegios sobre `mb_barber` / `mb_barber_testing` | 0 filas |
| Estado cuenta | `account_locked=N`, `password_expired=N` |

### 4.2 Verificación como `mb_barber_audit@127.0.0.1` (conexión independiente)

| Prueba | Resultado / código |
|---|---|
| Identidad: `VERSION()`, `@@port`, `CURRENT_USER()`, `USER()`, `DATABASE()` | 8.4.13, 3307, `mb_barber_audit@127.0.0.1`, `mb_barber_audit@localhost`, `NULL` (inicial) — EC 0 |
| `USE mb_barber_migration_audit` + `DATABASE()` | Esquema correcto — EC 0 |
| Operaciones autorizadas en esquema de auditoría: `CREATE TABLE _audit_isolation_probe`, `INSERT`, `SELECT`, `DROP TABLE` | Exitosas — EC 0 (tabla de prueba creada y eliminada; sin residuos, `COUNT` de probe = 0) |
| `SHOW GRANTS` (sesión audit) | Coincide con privilegios mínimos esperados — EC 0 |
| Lectura `mb_barber.migrations` | **Denegada** (ERROR 1142, SELECT command denied) — operación no destructiva |
| Lectura `mb_barber_testing.migrations` | **Denegada** (ERROR 1142) — operación no destructiva |
| Escritura en base protegida: `CREATE TEMPORARY TABLE mb_barber.__audit_should_not_create` | **Denegada** (ERROR 1142) — operación no destructiva |

**Conclusión:** privilegios mínimos y aislamiento demostrados para las operaciones verificadas. No se utilizaron operaciones destructivas sobre bases protegidas.

## 5. Etapa 4 — Determinación del destino correcto de M-01 a M-08

### 5.1 Inspección documental y técnica (síntesis)

| Fuente | Determinación relevante |
|---|---|
| `09-plan-de-cierre-de-evidencias.md` (§4.3, §5.2, §6) | Define M-01..M-08 a ejecutar en una **base temporal limpia e independiente** por escenario (reset controlado), con datos sintéticos y sin usar `mb_barber`/`mb_barber_testing`. Propone como ejemplo `mb_barber_migtest_<fecha>_<id>` (desechable) y establece que la creación/retiro de BD/usuario requiere autorización explícita; indica que la validación aplica migraciones Laravel/prechequeos/backfill (`php artisan migrate`) sobre el destino temporal. **No define expresamente `mb_barber_migration_audit` como destino de ejecución de M-01..M-08.** |
| `14-paquete-desbloqueo-administrativo.md` (§7, §10) | Prepara ejecución condicionada de M-01..M-08 **en `mb_barber_migration_audit`** (con aislamiento y controles), pero como documento de preparación/bloqueo previo sujeto a autorización y evidencia. |
| `10/13/15/16` | Documentan bloqueos previos por ausencia de entorno/aprovisionamiento o credenciales; `mb_barber_migration_audit` aparece como esquema de auditoría/entorno seguro previsto, sin ejecución demostrada de M-01..M-08. |
| Migraciones (10) y `EmailNormalizer` | M-01..M-04 dependen de puntos de corte alrededor de `2026_11_19_000001_tenant_integrity_constraints` (prechequeos y FKs compuestas sobre tablas de tenancy/customers). M-05..M-06 de `2026_11_19_000002_normalize_email_columns` (y estado previo de `email_normalized`). M-07..M-08 requieren **esquema completo migrado** y verificaciones DML/constraints/tipos. Todas son migraciones de aplicación Laravel que crean/alteran tablas en la base de conexión configurada. |

### 5.2 Matriz M-01 a M-08 (preparada, no ejecutada)

| ID | Migración/acción bajo prueba | Operación y tablas afectadas | Dependencias / punto de corte | Datos previos necesarios (sintéticos) | Riesgos | Validación esperada | Rollback/estado esperado | Evidencia requerida |
|---|---|---|---|---|---|---|---|---|
| M-01 | `2026_11_19_000001_tenant_integrity_constraints` | Prechequeos; unique `roles(tenant_id,id)`; FK compuesta `tenant_memberships(tenant_id,role_id)->roles`; reemplazo FK `customers.user_id` por compuesta `(tenant_id,user_id)->tenant_memberships` | Esquema hasta antes de 000001, datos consistentes | Tenants/roles/memberships válidos del mismo tenant; customers con `user_id` NULL o membership activa válida | Aplicación en destino incorrecto; estado inconsistente si se interrumpe | Éxito, constraints/uniques creados, integridad sin violaciones | Rollback revierte FKs/unique según `down()` (en BD temporal) | `migrate`/`migrate:status`, DDL `information_schema`, consultas de integridad, destino verificado |
| M-02 | `2026_11_19_000001` (prechequeo) | Conteo memberships con rol de otro tenant | Igual a M-01 | Membership cuyo `role.tenant_id` difiere | Fallo DDL/transaccionalidad parcial según motor/operación | **Fallo esperado** controlado con mensaje de prechequeo; sin esquema inconsistente no controlado | Verificar estado previo/post-intento (no asumir reversión automática perfecta) | Error/código salida, mensaje, `migrate:status`, estado de constraints/datos |
| M-03 | `2026_11_19_000001` (prechequeo) | Conteo customers con `user_id` sin membership en su tenant | Igual a M-01 | `customers.user_id` no nulo sin `tenant_memberships` correspondiente | Idem M-02 | **Fallo esperado** (membership faltante) | Idem M-02 | Idem M-02 |
| M-04 | `2026_11_19_000001` (prechequeo) | Conteo customers vinculados a membership inactiva | Igual a M-01 | Membership con `is_active=false` vinculada a customer | Idem M-02 | **Fallo esperado** (membership inactiva) | Idem M-02 | Idem M-02 |
| M-05 | `2026_11_19_000002_normalize_email_columns` (prechequeo) | Detección duplicados en `users.email_normalized`; backfill `users`/`customers` si pasa | Estado compatible previo a 000002 (tras `2026_11_18_000002` según plan) | Usuarios con emails que colisionan al normalizar (espacios/mayúsculas) | Falsa colisión si datos no preparados; exposición accidental de datos reales (prohibida) | **Fallo esperado** por duplicados; sin fusión/pérdida | Verificar que no hay backfill parcial inconsistente | Mensaje/error, conteos antes/después, `migrate:status` |
| M-06 | `2026_11_19_000002_normalize_email_columns` (éxito) | Backfill `users.email_normalized` y `customers.email_normalized` con `EmailNormalizer` | Estado compatible previo a 000002 sin colisiones | Emails normalizables con espacios/mayúsculas; customers con NULL/vacío según normalizador | Normalización incorrecta o pérdida | Éxito; valores normalizados coherentes; sin colisiones; constraints respetadas | `down()` restaura `LOWER(TRIM(email))` (en BD temporal) si se prueba rollback | Datos antes/después, consultas de equivalencia, `migrate:status` |
| M-07 | DML de verificación (no migración) sobre esquema completo | Rechazo por FKs compuestas/únicas tenant-scoped en tablas migradas | Esquema completo migrado (todas las migraciones) | Intentos controlados de violación (cross-tenant, membership inválida, unicidades) | Pruebas mal dirigidas podrían afectar destino equivocado | Rechazo por constraints de BD; estado consistente | N/A (DML de prueba controlado) | Sentencias, errores SQL, `information_schema` constraints |
| M-08 | Inserciones/consultas de verificación (no migración) sobre esquema completo | Coherencia tipos/unsigned/únicos/FKs en `branches`, `customers`, `services` y afines | Esquema completo migrado | Datos válidos/inválidos por tenant (límites, `price_minor` unsigned bigint, `currency_scale`, etc.) | Cobertura incompleta de casos borde | Aceptación de válidos y rechazo de inválidos acorde al esquema | N/A | DDL/`information_schema.COLUMNS`, DML y errores/resultados |

### 5.3 Distinción obligatoria y determinación del destino

- **No se asume** que `mb_barber_migration_audit` sea el destino adecuado para ejecutar migraciones Laravel.
- **Determinación documental:** `09` **no** lo define expresamente como destino de validación de M-01..M-08; lo plantea como base temporal independiente genérica (ejemplo `mb_barber_migtest_*`) no creada. `14` sí lo contempla como destino condicionado, pero no constituye la identificación expresa inequívoca solicitada por la autorización actual.
- **Determinación técnica:** `mb_barber_migration_audit` es actualmente una **base vacía, aislada** (`utf8mb4/utf8mb4_unicode_ci`), distinta de `mb_barber`/`mb_barber_testing`, y `mb_barber_audit@127.0.0.1` posee privilegios DDL/DML mínimos suficientes dentro de ella para ejecutar operaciones de esquema/datos de prueba (sujeto a verificación por escenario y resets controlados). Por tanto, **es técnicamente candidata viable** como destino temporal de validación, pero su uso para M-01..M-08 requiere **autorización expresa** (porque implica poblarla con esquema/datos de aplicación y ejecutar migraciones Laravel dirigidas a ella) y confirmación de que se acepta como “destino temporal aislado expresamente identificado y autorizado”.
- **Base temporal de aplicación independiente alternativa (si no se autoriza usar `mb_barber_migration_audit`):** requeriría crear una base adicional dedicada, por ejemplo `mb_barber_migtest_20261119_m01m08` (o nombre aprobado), `utf8mb4`/`utf8mb4_unicode_ci`, con cuenta/grants mínimos acotados a ese esquema y mecanismo de limpieza posterior. **No creada** (prohibido sin autorización expresa).
- **Conclusión de Etapa 4:** destino seguro para M-01..M-08 **no demostrado como expresamente autorizado** en este momento. **Se detiene antes de ejecutar migraciones.**

## 6. Condiciones para ejecutar M-01 a M-08 (verificación previa requerida)

| Condición (según instrucción) | Estado |
|---|---|
| Destino identificado y autorizado | **Pendiente de autorización expresa** (ver opciones en sección 7) |
| Independiente de `mb_barber` y `mb_barber_testing` | Cumplible si se usa esquema temporal dedicado/aislado (`mb_barber_migration_audit` o base adicional autorizada) |
| Exclusivamente datos sintéticos | Pendiente de ejecución (diseño previsto) |
| Backup o mecanismo de recuperación definido | Pendiente: definir reset por escenario (recrear esquema/vaciar objetos en destino temporal autorizado) y punto de restauración; no aplicar sobre bases protegidas |
| Usuario de ejecución con privilegios estrictamente necesarios | `mb_barber_audit` verificado para `mb_barber_migration_audit.*`; si se autoriza otra base, requiere grants mínimos equivalentes |
| Laravel conecta exclusivamente a `127.0.0.1:3307` y al esquema autorizado | Pendiente de demostración en ejecución: usar solo variables de entorno de proceso (sin cambiar archivos persistentes) y validar `DATABASE()/@@port/VERSION()/CURRENT_USER()` antes de cada comando |
| Imposibilidad de que operaciones se dirijan a otra base | Pendiente de evidencia (pre-flight obligatorio por comando/escenario) |
| Procedimiento de rollback documentado | Parcialmente definido en matriz; pendiente de ejecución controlada y registro (considerar comportamiento DDL/rollback en MySQL) |

**Decisión:** no se procede a Etapa 5 (ejecución M-01..M-08).

## 7. Plan exacto para aprobación (ejecución futura de M-01..M-08)

> **Requiere autorización explícita antes de ejecutar.** No se realizarán cambios de código, migraciones ni configuraciones persistentes.

### Opción A — Usar `mb_barber_migration_audit` como destino temporal de validación (si se autoriza expresamente)
1. Confirmar autorización explícita para usar `mb_barber_migration_audit` (ya existente, vacío, aislado) como esquema de ejecución de M-01..M-08.
2. Revalidar identidad (UUID/PID/datadir/puerto) y estado vacío/esperado del esquema inmediatamente antes de iniciar.
3. Ejecutar cada escenario M-01..M-08 con **conexión Laravel por variables de entorno de proceso** (sin modificar `.env*`/`phpunit.xml`/`config`): `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=mb_barber_migration_audit`, `DB_USERNAME=mb_barber_audit` y credencial provista de forma segura solo en memoria de sesión/proceso.
4. **Pre-flight obligatorio antes de cada `migrate`/`migrate:rollback`/DML de verificación:** validar `DATABASE()='mb_barber_migration_audit'`, `@@port=3307`, `VERSION()` 8.4.13 y usuario esperado; abortar ante desviación.
5. Reset controlado por escenario (p.ej. limpiar objetos dentro del esquema autorizado) garantizando independencia; registrar estado inicial/final, consultas y errores.
6. Usar solo datos sintéticos; detener y conservar evidencia ante fallo inesperado.
7. Documentar rollback/comportamiento post-fallo observado; no modificar migraciones originales.

### Opción B — Crear base temporal de aplicación independiente adicional (si se autoriza expresamente)
1. Autorizar creación de base dedicada (nombre propuesto: `mb_barber_migtest_20261119_m01m08` o nombre aprobado), `utf8mb4`/`utf8mb4_unicode_ci`.
2. Autorizar grants mínimos para `mb_barber_audit@127.0.0.1` (o cuenta temporal adicional específica) **solo** sobre esa base, con verificación de aislamiento equivalente.
3. Ejecutar pasos 2–7 de la Opción A apuntando al nuevo esquema; planificar retención/eliminación autorizada posterior.

### Operaciones fuera de alcance (requieren autorización adicional)
- Crear cualquier otra base no autorizada expresamente, modificar configuraciones persistentes, alterar código/migraciones, tocar cuentas/bases protegidas o realizar acciones no listadas.

## 8. Evidencias registradas (esta etapa)

| Elemento | Evidencia (sin secretos) |
|---|---|
| Fecha/hora | 2026-11-19 16:39:56 -06:00 (y marcas de servidor/consultas indicadas) |
| Servidor/UUID/instancia | MySQL 8.4.13, DESOFT, 3307, UUID `741b35c4-e380-11f1-a2bd-d843ae7bc832`, server_id 2, datadir 8.4, PID 3307=26280 (MySQL84) |
| Objetos creados | `mb_barber_migration_audit` (`utf8mb4`/`utf8mb4_unicode_ci`); `mb_barber_audit@127.0.0.1` (plugin `caching_sha2_password`, activa) |
| Grants verificados | USAGE global; privilegios de esquema mínimos solo en `mb_barber_migration_audit.*`; sin `GRANT OPTION`; sin privilegios en `mb_barber`/`mb_barber_testing` |
| Aislamiento | Operaciones CRUD/DDL de prueba en esquema de auditoría exitosas y limpiadas; lecturas/escritura probada en bases protegidas denegadas (1142) |
| Integridad bases protegidas | `mb_barber` y `mb_barber_testing` presentes e **sin modificaciones** por esta intervención |
| Configuración/código | Sin cambios en archivos persistentes, migraciones, dependencias ni servicios |
| Artefactos temporales externos | Archivos temporales de credenciales de sesión en `%TEMP%\opencode` (`my84*`) eliminados al finalizar las verificaciones |
| Secretos | No incluidos; credencial de `mb_barber_audit` no almacenada; credenciales root preexistentes no expuestas |

## 9. Veredictos por etapa

| Etapa | Veredicto | Justificación |
|---|---|---|
| Aprovisionamiento de base | **A — Completado y verificado** | `mb_barber_migration_audit` creada exclusivamente (prechequeo de ausencia), charset/collation correctos, verificada por catálogo y datadir. |
| Aprovisionamiento de cuenta | **A — Completado y verificado** | `mb_barber_audit@127.0.0.1` creada exclusivamente con autenticación válida; sin modificación de cuentas existentes. |
| Verificación de privilegios | **A — Completado en alcance verificado** | Grants mínimos limitados al esquema de auditoría; sin globales/`GRANT OPTION`/privilegios administrativos constatados. |
| Aislamiento | **A — Demostrado (alcance probado)** | Acceso funcional en esquema propio y denegaciones efectivas sobre `mb_barber`/`mb_barber_testing` en pruebas no destructivas. |
| M-01 a M-08 | **C — No ejecutado (bloqueado por autorización/identificación expresa de destino)** | Destino de ejecución Laravel no expresamente autorizado sin ambigüedad; condiciones previas de ejecución no completadas. |
| Rollback | **N/A — No ejecutado** | No se ejecutaron escenarios/migraciones de validación. |
| Integridad | **A — Bases protegidas sin cambios** | `mb_barber`/`mb_barber_testing` intactas; MySQL80 intacto. Integridad de resultados M-01..M-08 pendiente de ejecución. |
| Evidencias | **B — Parcial (apta para revisión de aprovisionamiento/aislamiento)** | Evidencia completa de etapas 1–3 y preparación de etapa 4; sin evidencia de ejecución M-01..M-08. |

**Veredicto global:** no emitido/aprobado (etapas críticas de validación M-01..M-08 y rollback pendientes).

## 10. Detención y autorización requerida

- Se detiene la ejecución antes de M-01..M-08 conforme a las instrucciones: **no se crea base adicional sin autorización expresa**, **no se modifican configuraciones persistentes** y **no se asume** el destino de migraciones Laravel.
- **Pendientes de autorización explícita:** (1) identificación expresa del destino temporal de M-01..M-08 (Opción A o B u otra aprobada), (2) ejecución de M-01..M-08 con mecanismo de conexión aislada por proceso y verificación previa por comando, (3) gestión segura/confirmada de eliminación de `C:\Users\desoft\mysql84-recovery-secure\init_reset_20261119_144521.sql` (no realizada).
- **Recursos a conservar hasta decisión:** `mb_barber_migration_audit` y `mb_barber_audit@127.0.0.1` (creados en esta etapa), y credenciales root en ubicación segura preexistente según indicaciones previas. No se eliminan sin autorización.

**No se inicia Etapa 2 (del plan general posterior). No se declara Fase 1.1 cerrada.** Se entrega el resultado para revisión y se espera autorización explícita.