# 10 - Auditoría forense de cierre (Fase 1.1, M-01..M-08)

- Tipo: auditoría técnica independiente (inspección/análisis documental y de código fuente de migraciones)
- Fecha de auditoría: 2026-11-20
- Alcance de acciones realizadas: lectura de evidencias 01–09, logs `m01-m08-ejecucion.log` y `m01-m08-completion.log`, migraciones y `app/Support/EmailNormalizer.php`; verificación de presencia/metadatos de `C:\Users\desoft\mysql84-recovery-secure\init_reset_20261119_144521.sql`. **No** se ejecutó Artisan/SQL, **no** se realizaron conexiones con escritura a MySQL, **no** se modificó código, migraciones, bases de datos, configuraciones ni documentos existentes (salvo creación de este informe).

## 1. Alcance

- Evaluación forense de la validez y consistencia de las evidencias M-01..M-08, con foco en M-05 y M-06.
- Revisión de: aislamiento/destino declarado, ejecución Laravel/Artisan, comportamiento y rollback de migraciones objetivo (`2026_11_19_000001_tenant_integrity_constraints`, `2026_11_19_000002_normalize_email_columns`), integridad de la cadena de evidencia (documentos vs logs).
- Fuera de alcance: ejecución de nuevas pruebas, modificación/corrección de artefactos, evaluación de D-08/D-15/D-20, inicio de Etapa 2, declaración operativa de cierre por este auditor.

## 2. Fuentes inspeccionadas

### Documentos de evidencia
- `docs/fase-1.1/evidencias-migraciones-laravel/01-identidad-mysql84.md` (1,811 B)
- `02-entorno-temporal.md` (2,617 B)
- `03-privilegios-y-aislamiento.md` (2,483 B)
- `04-configuracion-temporal-laravel.md` (3,780 B)
- `05-ejecucion-artisan.md` (4,234 B)
- `06-validacion-m01-m08.md` (8,494 B)
- `07-rollback.md` (3,621 B)
- `08-incidencias-y-limitaciones.md` (4,432 B)
- `09-veredicto-final.md` (4,790 B)

### Logs originales
- `docs/fase-1.1/evidencias-migraciones-laravel/m01-m08-ejecucion.log` (89,775 B, última escritura 2026-11-20 08:20:16 -06:00) — corrida principal; termina en M-08 sin cierre.
- `docs/fase-1.1/evidencias-migraciones-laravel/m01-m08-completion.log` (20,438 B, última escritura 2026-11-20 08:29:35 -06:00) — terminación controlada de M-08 y limpieza final; contiene `===== SCRIPT_END =====`.

### Migraciones y soporte
- `database/migrations/0001_01_01_000000_create_users_table.php` (`users.email` unique, no nulable)
- `database/migrations/2026_11_18_000002_add_email_normalized_to_users_table.php` (añade `users.email_normalized` nullable+unique, backfill `LOWER(TRIM(email))`)
- `database/migrations/2026_11_18_000003_create_branches_table.php`, `2026_11_18_000004_create_customers_table.php`, `2026_11_18_000005_create_services_table.php`
- `database/migrations/2026_11_19_000001_tenant_integrity_constraints.php`
- `database/migrations/2026_11_19_000002_normalize_email_columns.php`
- `app/Support/EmailNormalizer.php`

### Artefacto de recuperación (solo presencia/metadatos)
- `C:\Users\desoft\mysql84-recovery-secure\init_reset_20261119_144521.sql` (199 B, 2026-11-19 14:45:22) — presente/conservado según inspección de metadatos.

## 3. Hallazgos

### 3.1 Aislamiento, destino y ejecución Laravel/Artisan
- **Destino/identidad (01, 04, logs):** MySQL 8.4.13 en `127.0.0.1:3307`, `@@server_uuid=741b35c4-e380-11f1-a2bd-d843ae7bc832`, `@@hostname=DESOFT`, datadir esperado, listener 3307/PID 26280 asociado a servicio `MySQL84` (PID 13508). `MySQL80` en 3306 reportado intacto/fuera de alcance.
- **Entorno temporal (02, 03):** `mb_barber_migtest_20261119` (`utf8mb4`/`utf8mb4_unicode_ci`) y `mb_barber_migtest@127.0.0.1` (`caching_sha2_password`) creados tras prechequeo de ausencia; privilegios mínimos acotados al schema temporal (USAGE global; SELECT,INSERT,UPDATE,DELETE,CREATE,DROP,REFERENCES,INDEX,ALTER,CREATE TEMPORARY TABLES,LOCK TABLES sobre `mb_barber_migtest_20261119.*`; sin `GRANT OPTION`/globales/admin). Pruebas de denegación documentadas: `ERROR 1142` sobre `mb_barber`/`mb_barber_testing`/`mb_barber_migration_audit` y `ERROR 1044` al intentar DDL en `mb_barber`.
- **Conexión Laravel (04, 05, logs):** sin modificación de `.env*`/`config`/`phpunit.xml`; variables de entorno de proceso (`DB_CONNECTION=mysql`, host/puerto/DB/usuario/charset, contraseña no registrada). Verificación efectiva `DB::selectOne('select database() db, @@port p, current_user() cu, @@server_uuid u, version() v')` devolvió destino esperado (`ok=True`, db/puerto/cu/uuid correctos) antes de operaciones relevantes (101 ocurrencias en `m01-m08-ejecucion.log`, 17 en `m01-m08-completion.log`, todas `ok=True` según registros inspeccionados).
- **Ejecución (05, logs):** PHP 8.4.23 (Herd CLI), Laravel 13.42.0. `migrate:status` inicial EC 1 (`Migration table not found`), `migrate --force` EC 0 con 10 migraciones DONE (batch 1), `migrate:status` EC 0 (10 `[1] Ran`), 18 tablas confirmadas; rollback total y por `--path` probados en etapa 4 con EC 0.

### 3.2 Auditoría M-05 (colisiones de email normalizado)

**Comportamiento que debía comprobarse (según 06/08/09 y migración):** que ante correos que colisionan al normalizarse, la migración `000002` bloquee de forma controlada (prevalidación con `RuntimeException` documentada en código) evitando duplicados en `users.email_normalized`/estado inconsistente.

**Datos y restricciones previas:**
- `users.email` es `string` **unique** desde `0001_01_01_000000_create_users_table.php`.
- `users.email_normalized` es nullable **unique** añadido por `2026_11_18_000002_add_email_normalized_to_users_table.php` con backfill `LOWER(TRIM(email))`.
- `EmailNormalizer::normalize` = `mb_strtolower(trim($email),'UTF-8')`; `normalizeOrNull` retorna `null` si entrada null/vacía-tras-trim o normalizado vacío.

**Intento 1 (caso literal):** seed `User@Example.com` / `user@example.com` en `users.email` → `M05_SEED_EC=1`, `ERROR 1062 (23000) ... users.users_email_unique` (`m01-m08-ejecucion.log`, 08:19:18). **No reproducible** el par en tabla por restricción previa de `users.email` (collation/unique impidió variantes case-only del mismo valor).

**Intento 2 (colisión equivalente al normalizar):** seed con `(' user@example.com ',' user@example.com ')` y `('user@example.com','user@example.com')` aceptado (`M05_SEED_ALT_EC=0`), `email_normalized` almacenados distintos (` user@example.com ` vs `user@example.com`) pero `LOWER(TRIM(email))` colisiona (`n=user@example.com, t=2`, `M05_PRE`). Al ejecutar `php artisan migrate --path=2026_11_19_000002_normalize_email_columns.php --force` (08:19:31): `EC=1`, `2026_11_19_000002... 11.52ms FAIL`, `Illuminate\Database\UniqueConstraintViolationException` SQLSTATE[23000]/1062 `Duplicate entry 'user@example.com' for key 'users.users_email_normalized_unique'` en `update users set email_normalized = user@example.com where id = 1`.

**Origen del fallo:** **base de datos** durante el backfill DML, no la prevalidación controlada. `000002.up()` solo verifica duplicados sobre `users.email_normalized` ya almacenado (`groupBy('email_normalized')->having(total>1)`) y no sobre el resultado futuro de `EmailNormalizer::normalize(email)`; por ello no lanzó el `RuntimeException` previsto y procedió a actualizar fila a fila hasta chocar con el índice único.

**Equivalencia funcional del escenario alternativo:** demuestra que dos filas cuyos correos normalizan al mismo valor no pueden coexistir con `email_normalized` único (la integridad final queda protegida por la restricción). **No** es equivalente al caso literal de plan (origen de la variación distinto: espacios vs mayúsculas; y el literal fue bloqueado antes por `users.email` unique) ni demuestra el mecanismo de detección preventiva/gestión limpia esperado.

**Estado post-fallo:** migración no registrada (`count=0` en `migrations` para 000002) y valores `email_normalized` finales iguales a los pre-seed (`id1=' user@example.com '`, `id2='user@example.com'`) según `M05_CHECK` (08:19:31) — consistente con reversión transaccional del UPDATE fallido (DML) o ausencia de commit parcial; no se observa mutación parcial persistida.

**Prueba adicional necesaria para A:** (i) escenario reproducible en base temporal donde la colisión de `normalize(email)` sea detectable por prevalidación y 000002 falle con `RuntimeException` controlada **antes** de mutaciones; y/o aceptación formal documentada de que el bloqueo por unique en backfill es criterio suficiente, sustentado con evidencia explícita de atomicidad/ausencia de efectos parciales. Sin ello, la cobertura del requisito es parcial.

### 3.3 Auditoría M-06 (normalización y rollback 000002)

**`up()` (código):** prechequeo de duplicados en `users.email_normalized` almacenado; luego `users.email_normalized = EmailNormalizer::normalize((string)$user->email)` (chunk por id) y `customers.email_normalized = EmailNormalizer::normalizeOrNull($customer->email)` (chunk por id). `normalizeOrNull` mapea `null`/trim-vacío a `null`.

**`down()` (código):** `users.email_normalized = LOWER(TRIM(email))` y `customers.email_normalized = LOWER(TRIM(email))` (actualización masiva, sin prevalidaciones).

**Evidencia de ejecución (06, 07, logs):**
- `up` (M-06, 08:19:44): `M06_RESULT_EC=0`, migración registrada (count=1). Normalización observada correcta: users `foo@bar.test`,`baz@qux.test`; customers `client@mail.test`, `NULL` (email NULL), `NULL` (email vacío `''`) — coherente con `normalizeOrNull`.
- `down` (rollback dirigido, 08:19:46): `M06_ROLLBACK_EC=0`, registro eliminado (count=0). Datos tras rollback: users `foo@bar.test`,`baz@qux.test`; customers `client@mail.test`,`NULL`, `''`.

**Análisis forense de `down()`:**

| Aspecto | Hallazgo |
|---|---|
| Vacíos (`customers.email=''`) | **No equivalente a `up`**: `up` → `NULL` (`normalizeOrNull`), `down` → `''` (`LOWER(TRIM(''))`). Divergencia semántica observada (id3). `users.email` vacío produciría `''` en ambos (normalize no convierte a NULL) — asimetría de política entre tablas. |
| `NULL` | Compatible: `normalizeOrNull(NULL)=NULL` y `LOWER(TRIM(NULL))=NULL`. |
| Duplicados/colisiones | `down` **no valida** unicidad. `users.email_normalized` tiene índice único (18_000002): un UPDATE masivo a `LOWER(TRIM(email))` podría fallar con 1062 si dos `email` colapsan al mismo valor bajo esa expresión. `customers.email_normalized` no es único (solo índice), sin riesgo de fallo por unique pero posible divergencia semántica. |
| Normalización/compatibilidad | `down` usa SQL `LOWER/TRIM` (no `EmailNormalizer`/`mb_strtolower`); puede diferir en casos Unicode/collation respecto de `EmailNormalizer`. Pierde la semántica “vacío→NULL” de customers establecida por `up`. |
| Reversibilidad real vs estado previo | **No restaura el estado de datos pre-`up`**: en M-06 el seed fijó `users.email_normalized=NULL` (pre-up, 08:19:43) y tras `down` quedaron normalizados (`foo@bar.test`,`baz@qux.test`), no `NULL`. `down` recompone valores como `LOWER(TRIM(email))` (similar al backfill de 18_000002), no invierte los valores que existían antes de 000002. |
| Pérdida de información | La columna origen `email` no se modifica; no hay pérdida de datos fuente. Sí hay cambio de representación/estado derivado no equivalente al pre-up (y, para vacío en customers, no equivalente al post-up). |
| Idempotencia/determinismo | `down` es determinista; su seguridad depende de la ausencia de colisiones bajo `LOWER(TRIM(email))` en `users`.

**Clasificación:** rollback **técnicamente ejecutado** (EC 0, migración desregistrada). **No demostrada reversibilidad funcional plena/segura de datos**: (a) no restaura estado previo, (b) divergencia para vacío en customers, (c) riesgo potencial de fallo por unique en `users` bajo ciertos datos. Para el conjunto M-06 probado no hubo fallo ni colisión, pero la seguridad funcional general no queda garantizada por la evidencia.

### 3.4 Consistencia entre logs y documentos

- **Log truncado vs ejecución completa:** `m01-m08-ejecucion.log` termina en 08:20:16 tras `M08_TEST INVALID_duplicate_service_name_same_tenant EC=1` y un `DEST_VERIFY ok=True`; no contiene `VALID_branch`, `INVALID_duplicate_branch_name_same_tenant`, `M08_COLS`, limpieza final ni `SCRIPT_END`. `06`/`08`/`09` lo declaran explícitamente como abortado/incompleto y no como ejecución completa — **consistente**.
- **M-08 en segundo log:** `m01-m08-completion.log` registra corrida completa de M-08 (migraciones a 10, seed, 5 pruebas: VALID_service EC=0, INVALID negative price EC=1, INVALID dup service EC=1, VALID_branch EC=0, INVALID dup branch EC=1; `M08_COLS_EC=0`, `M08_COUNTS` sv=1,br=1), limpieza final y `SCRIPT_END` — **consistente** con lo declarado.
- **Pruebas vs resultados:** M-01 (000001 EC 0, constraints presentes, conteos 0, rollback EC 0 con constraints/registro en 0), M-02/M-03/M-04 (EC 1 con `RuntimeException` específicos y sin registro de 000001), M-05 (dos intentos y fallo por unique en backfill), M-06 (up EC 0, normalización correcta, rollback EC 0 con valores documentados), M-07 (tres rechazos 1452/1452/1062 y conteos tm=1,cu=0,br=1) y M-08 (rechazos 1264/1062/1062, conteos finales válidos) coinciden entre `06` y marcas/resultados de logs inspeccionados.
- **Conteos y estado final:** cierre en `m01-m08-completion.log` reporta `FINAL_MIGTEST` tablas=0, `PROTECTED` `mb_barber`=18, `mb_barber_testing`=18 con 10 migraciones cada una, y schemas `mb_barber*` presentes (`utf8mb4/utf8mb4_unicode_ci`). Alineado con `06`–`09`.
- **Escrituras en protegidas:** no evidenciadas; operaciones de prueba sobre `mb_barber_migtest_20261119` con cuenta de mínimos privilegios y verificaciones de destino repetidas; inspecciones finales vía cuenta administrativa de solo lectura según scripts/logs. Aislamiento demostrado en `03`.
- **Rollbacks documentados:** corresponden a migraciones efectivamente aplicadas/registradas en sus escenarios (000001 post M-01, 000002 post M-06). M-02–M-05 no registraron la migración objetivo → rollback no aplicable, correctamente documentado.

### 3.5 Otros hallazgos
- `08` registra errores intermitentes de logging `Add-Content` ("No se puede leer la secuencia") en script inicial sin afectar trazabilidad de resultados clave.
- Discrepancia histórica 05/06/07 sobre `mb_barber_migration_audit`/`mb_barber_audit` permanece no explicada (fuera de alcance).
- `mb_barber_migration_audit` preservada y no usada como destino; `init_reset_20261119_144521.sql` conservado.

## 4. Evidencias concretas (referencias)

| Tema | Evidencia |
|---|---|
| Destino/UUID/puerto/cuenta | `01` tabla identidad; `04`/`05` y logs: `DEST_VERIFY ... ok=True {"db":"mb_barber_migtest_20261119","p":3307,"cu":"mb_barber_migtest@127.0.0.1","u":"741b35c4-e380-11f1-a2bd-d843ae7bc832",...}` |
| Aislamiento/denegaciones | `03`: 1142 en `mb_barber*`, 1044 `CREATE TEMPORARY TABLE mb_barber.__nope` |
| M-01 OK + rollback | `m01-m08-ejecucion.log` 08:18:29 `M01_RESULT_EC=0`, constraints+conteos 0; 08:18:30 `M01_ROLLBACK_EC=0`, checks en 0 |
| M-02/M-03/M-04 bloqueos | log 08:18:42/54/06: EC=1, `RuntimeException` (rol cruzado, sin membership, membership inactiva), migración no registrada |
| M-05 literal no reproducible | log 08:19:18: `M05_SEED_EC=1`, 1062 `users.users_email_unique` |
| M-05 colisión en backfill | log 08:19:31: 000002 `FAIL 11.52ms`, `UniqueConstraintViolationException` 1062 `users.users_email_normalized_unique` en update id=1; `M05_CHECK` migración count=0, email_normalized sin cambio parcial |
| M-06 normalización | log 08:19:44: `M06_RESULT_EC=0`, `foo@bar.test`/`baz@qux.test`/`client@mail.test`/`NULL`/`NULL` |
| M-06 rollback y divergencia | log 08:19:46: `M06_ROLLBACK_EC=0`, count=0; customers id3 pasa de `NULL` (post-up) a `''` (post-down); users pasan de `NULL` (pre-up) a normalizados (post-down) |
| M-07 rechazos integridad | log 08:19:59–08:20:00: 1452 FK membership-rol cross-tenant, 1452 FK customer-membership faltante, 1062 unique branches; conteos tm=1,cu=0,br=1 |
| M-08 completo (completion) | `m01-m08-completion.log` 08:29:30–08:29:33: 5 pruebas con EC esperados, `M08_COLS_EC=0`, `M08_COUNTS` sv=1,br=1 |
| Truncamiento y cierre | `m01-m08-ejecucion.log` fin en 08:20:16 (sin SCRIPT_END); `m01-m08-completion.log` `SCRIPT_END` 08:29:35, `FINAL_MIGTEST_EC=0` (0 tablas), `PROTECTED_EC=0` |
| Código 000002 down | `2026_11_19_000002_normalize_email_columns.php`: `down()` asigna `LOWER(TRIM(email))` a users/customers sin validación ni restauración de estado previo |

## 5. Riesgos

- **M-05 (medio):** el bloqueo depende de excepción de BD en ruta de backfill y no de prevalidación preventiva; caso literal no reproducible en esquema actual. Riesgo de diagnóstico/gestión menos controlada en datos reales con colisiones equivalentes; integridad de datos finales protegida por unique según evidencia, pero comportamiento operativo no plenamente demostrado.
- **M-06 rollback (medio, condicionado a uso):** `down()` de 000002 no es funcionalmente reversible al estado previo ni equivalente a `up` para vacíos en customers, y puede fallar por unique en `users` si `LOWER(TRIM(email))` colisiona. Riesgo bajo en el dataset probado; relevante si se pretende confiar en rollback como mecanismo seguro ante datos heterogéneos.
- **Proceso (bajo, mitigado):** aborto por timeout dejó corrida incompleta inicialmente; mitigado con ejecución de terminación documentada y evidencia trazable.
- **Histórico (bajo, no explicado):** discrepancia 05/06/07 de auditoría previa sin causa demostrada.

## 6. Recomendaciones

1. **M-05:** para optar a A, definir/ejecutar (en entorno temporal autorizado) una prueba que demuestre detección preventiva de colisiones de `normalize(email)` con fallo controlado (`RuntimeException`) y/o documentar aceptación formal del bloqueo por unique con prueba explícita de atomicidad; registrar el criterio adoptado.
2. **M-06:** revisar `down()` de 000002 para alinear semántica con `up`/`EmailNormalizer` (p.ej. vacío→NULL en customers donde corresponda), considerar restauración fiel o estrategia segura documentada, y evaluar protección ante colisiones de unique en `users` durante reversión. Validar en entorno temporal antes de depender de rollback en escenarios reales.
3. Mantener la trazabilidad actual (logs + verificación de destino + comprobación de protegidas) como requisito para cualquier re-ejecución o cierre.
4. No inferir cierre de Fase 1/1.1, ni D-08/D-15/D-20, ni iniciar Etapa 2 sobre la base de esta evidencia sin resolver/aceptar formalmente las condiciones de M-05 y el hallazgo de M-06.

## 7. Veredicto

**Veredicto técnico global (independiente): B — Cierre técnicamente posible con observaciones documentadas, condicionado a aceptación formal de hallazgos M-05/M-06.**

No se emite A por evidencia/comportamiento no plenamente demostrados en M-05 y reversibilidad funcional no garantizada de 000002 (`down`). No se emite C/D global por no existir evidencia de corrupción, por estar las bases protegidas y el aislamiento demostrados, y por haberse documentado trazablemente el bloqueo de M-05 y la recuperación de M-08; el riesgo identificado es acotado y documentado.

### 7.1 Veredicto por componente

| Componente | Veredicto | Justificación resumida |
|---|---|---|
| M-01 (flujo íntegro válido) | **A** | 000001 aplicado (EC 0), constraints/conteos correctos, rollback EC 0 verificado. |
| M-02 (rol/membership cross-tenant) | **A** | Bloqueo preventivo `RuntimeException` esperado (EC 1), sin registro/efectos. |
| M-03 (customer sin membership) | **A** | Bloqueo preventivo esperado (EC 1), sin registro/efectos. |
| M-04 (membership inactiva) | **A** | Bloqueo preventivo esperado (EC 1), sin registro/efectos. |
| M-05 (colisiones email normalizado) | **B** | Colisión equivalente bloqueada por unique en BD y sin registro/efecto parcial observable, pero caso literal no reproducible y fallo no gestionado por prevalidación prevista; cumplimiento parcial del criterio. |
| M-06 (normalización sin colisiones) | **B** | `up` correcto (EC 0, datos normalizados). Rollback técnicamente ejecutado (EC 0, desregistrado) pero con reversibilidad funcional/data-state no equivalente (`down` no restaura pre-up, divergencia vacío/NULL en customers, riesgo potencial de colisión en `down`). |
| M-07 (FKs compuestas/únicos) | **A** | Rechazos 1452/1452/1062 y persistencia solo de datos válidos. |
| M-08 (catálogos branches/services) | **A** | Válidos aceptados, inválidos rechazados (1264/1062), esquema/contadores coherentes; completado con evidencia en `m01-m08-completion.log`. |
| Seguridad del aislamiento | **A** | Privilegios mínimos, denegaciones 1142/1044 y destino verificado repetidamente; protegidas sin cambios evidenciados. |
| Ejecución Laravel/Artisan | **A** | Ejecución real demostrada (EC/resultados/`migrate:status`), configuración temporal por proceso, destino correcto. |
| Rollback | **B** | 000001 revertido correctamente; 000002 revertido en registro/ejecución pero no plenamente seguro/equivalente a nivel de datos. |
| Integridad de evidencias | **A** | Logs y documentos consistentes; truncamiento disclosed y recuperado; pruebas y conteos trazables. |

## 8. Condiciones pendientes para el cierre

1. **Resolución/aceptación formal de M-05:** obtener evidencia de prevalidación controlada para colisiones de `normalize(email)` o aceptar explícitamente (con sustento) el bloqueo por restricción única en backfill como criterio suficiente, cerrando la brecha de reproducibilidad del caso literal/equivalencia.
2. **Tratamiento del hallazgo M-06 (`down` de 000002):** decisión técnica documentada (aceptar riesgo con alcance definido, o corregir/revalidar en entorno temporal) sobre la no equivalencia funcional y riesgos de reversión de datos.
3. **Confirmación de cierre:** emitir acta/decisión de cierre de Fase 1.1 solo tras cumplir/aceptar (1) y (2), manteniendo fuera de alcance Etapa 2 y sin inferir D-08/D-15/D-20.
4. **Trazabilidad:** conservar evidencias 01–10 y logs originales; cualquier acción correctiva o revalidación debe realizarse en entorno temporal autorizado y con nuevo registro de evidencia.