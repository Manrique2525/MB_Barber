# 14 — Paquete de desbloqueo administrativo y preparación de validación (Fase 1.1.7)

- **Proyecto:** MB Barber
- **Workspace:** `C:\Users\desoft\Desktop\Sistemas\MB Barber`
- **Fecha de preparación:** 2026-11-19
- **Fase:** 1.1.7 — Desbloqueo definitivo del aprovisionamiento y preparación de validación
- **Tipo:** preparación documental y de artefactos (sin ejecución de aprovisionamiento administrativo, sin creación de recursos MySQL, sin ejecución de migraciones, sin escenarios M-01..M-08)
- **Documentación de referencia utilizada:** `docs/fase-1.1/07`–`13` (en especial `09` matriz M-01..M-08, `11` diagnóstico de permisos/propuesta conceptual, `12`/`13` estado bloqueado) y migraciones críticas en `database/migrations/`
- **Restricciones respetadas:** sin modificar `mb_barber`, `mb_barber_testing`, cuentas operativas existentes, MySQL 8.0/3306, servicios, firewall/ACL, PATH, Herd, instalaciones globales, `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php` u otras configuraciones persistentes; sin cambios de código/dependencias; sin migraciones; sin M-01..M-08; sin commits/push/despliegues; sin SQLite; sin contraseñas en archivos del proyecto, documentación, logs ni repositorio. **No se declaran aprobadas Fase 1 ni Fase 1.1.**

## 1. Resumen ejecutivo y veredicto

- **Veredicto:** **A — PAQUETE PREPARADO**. SQL de verificación/aprovisionamiento/verificación final, instrucciones administrativas, mecanismo de conexión temporal aislada (no persistente) y matriz operativa M-01..M-08 (derivada de `docs/fase-1.1/09`) están listos para revisión y ejecución administrativa autorizada.
- **Alcance completado por OpenCode (Etapa A, B y C de preparación):** generación del paquete en `docs/fase-1.1/paquete-aprovisionamiento/` y de este documento; definición de procedimiento seguro con separación de responsabilidades; especificación de conexión aislada y controles previos; expansión de la matriz M-01..M-08 con consultas de verificación y condiciones de fallo.
- **Pendiente (Etapa B administrativa / Etapa D futura):** ejecución del paquete por propietario/administrador legítimo de MySQL, provisión segura de contraseña de `mb_barber_audit`, evidencia administrativa, verificación de aislamiento en sesión de cuenta temporal y, solo tras autorización y controles satisfechos, ejecución de M-01..M-08 en fase posterior.
- **No realizado:** creación de `mb_barber_migration_audit`, creación de `mb_barber_audit@127.0.0.1`, otorgamiento de privilegios, conexión de prueba con cuenta temporal, ejecución de migraciones o cualquier DDL/DML en MySQL.

## 2. Causa definitiva del bloqueo

1. **Insuficiencia de privilegios de la cuenta disponible:** `mb_barber_migrator@127.0.0.1` posee `USAGE` global y privilegios limitados a `mb_barber.*` (`SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES` sobre el esquema), **sin privilegio global `CREATE`** ni privilegios sobre otros esquemas. El intento de `CREATE DATABASE mb_barber_migration_audit` en 127.0.0.1:3307 (MySQL 8.4.13) falló con **SQLSTATE[42000] / Error 1044** (evidencia en `docs/fase-1.1/10`), coherente con estos grants (`docs/fase-1.1/11`, `12`, `13`).
2. **Ausencia de sesión administrativa legítima utilizable por el agente:** no se dispone de credenciales administrativas interactivas seguras ni de mecanismos locales utilizables sin recuperación de secretos; por tanto, el agente no puede crear el esquema temporal ni la cuenta/grants requeridos.
3. **Indeterminación de visibilidad (no causa de 1044, pero condición de seguridad):** la existencia real de `mb_barber_testing` y de `mb_barber_migration_audit` no es confirmable administrativamente desde la cuenta disponible por visibilidad restringida (`docs/fase-1.1/11`, `13`); el procedimiento corregido exige verificación administrativa previa y detención ante conflicto.

## 3. Corrección arquitectónica del procedimiento

- **No** volver a intentar creación con `mb_barber_migrator`; **no** ampliar sus privilegios; **no** obtener/restablecer credenciales administrativas.
- **Separación de responsabilidades:**
  - **A. Preparación automática y segura (OpenCode, completada):** artefactos SQL/instrucciones, mecanismo de conexión aislada documentado y matriz M-01..M-08 preparada, sin tocar MySQL ni configuraciones persistentes.
  - **B. Aprovisionamiento administrativo (propietario autorizado de MySQL, pendiente):** ejecución única y controlada del paquete en sesión legítima, verificación de instancia/esquemas/cuentas, creación condicional del esquema y la cuenta temporal, introducción segura de contraseña, verificación de grants/aislamiento y entrega de evidencia sin secretos.
- **Controles de seguridad incorporados:** verificación obligatoria de servidor/puerto antes de actuar; prechequeos de no existencia de `mb_barber_migration_audit` y `mb_barber_audit@127.0.0.1` con detención ante conflicto; prohibición de `DROP DATABASE`, `CREATE OR REPLACE` o reutilización; contraseña fuera de archivos/SQL literal; permisos mínimos acotados a `mb_barber_migration_audit.*`, sin globales ni `GRANT OPTION`; sin modificación de cuentas/bases operativas.

## 4. Archivos administrativos generados (Etapa A)

| Archivo | Propósito | Tipo |
|---|---|---|
| `docs/fase-1.1/paquete-aprovisionamiento/01-verificacion-administrativa.sql` | Verificar versión/hostname/puerto/identidad, existencia real de esquemas, existencia de cuentas relacionadas y privilegios relevantes | Solo lectura |
| `docs/fase-1.1/paquete-aprovisionamiento/02-aprovisionamiento-temporal.sql` | Prechequeos, creación condicional de `mb_barber_migration_audit` (`utf8mb4`/`utf8mb4_unicode_ci`) y plantilla/guía de pasos manuales seguros para cuenta y grants (sin contraseña literal) | DDL/DCL controlado, **no ejecutado** |
| `docs/fase-1.1/paquete-aprovisionamiento/03-verificacion-final.sql` | Verificar base (existencia/charset/collation/vacía), cuenta, grants exactos, ausencia de privilegios globales y ausencia de permisos sobre bases operativas; guía de prueba de aislamiento en sesión separada | Solo lectura / verificación |
| `docs/fase-1.1/paquete-aprovisionamiento/04-instrucciones-administrador.md` | Instrucciones en español (Workbench/cliente `mysql`), orden de ejecución, manejo seguro de contraseña, interpretación y criterios de detención | Documentación operativa |
| `docs/fase-1.1/14-paquete-desbloqueo-administrativo.md` | Este documento: causa, corrección, artefactos, comandos, conexión temporal, matriz M-01..M-08, evidencias, riesgos y condiciones de entrada | Documentación de fase |

## 5. Comandos que ejecutará el administrador (resumen ordenado)

> Ejecutar únicamente en sesión administrativa legítima conectada a **MySQL 8.4.13, 127.0.0.1:3307**. Detenerse ante cualquier discrepancia.

1. **Conectar:** `mysql -h 127.0.0.1 -P 3307 -u <CUENTA_ADMIN> -p --protocol=tcp` (o Workbench equivalente) e introducir contraseña de forma interactiva segura.
2. **Verificar e inspeccionar:** ejecutar `01-verificacion-administrativa.sql`; confirmar `VERSION()=8.4.13`, `@@port=3307`; confirmar que `mb_barber_migration_audit` y `mb_barber_audit@127.0.0.1` no existen; registrar estado real de `mb_barber_testing`. Si hay conflicto/discrepancia, **detener**.
3. **Prechequear y crear esquema:** ejecutar pasos 0–2 de `02-aprovisionamiento-temporal.sql` (prechequeos + `CREATE DATABASE \`mb_barber_migration_audit\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` + verificación inmediata), solo si no hay conflictos.
4. **Crear cuenta con contraseña segura (manual):** crear `mb_barber_audit@127.0.0.1` introduciendo contraseña robusta de forma segura/interactiva (nunca en archivo del proyecto/log/mensaje); si la herramienta no lo permite de forma segura, usar mecanismo administrativo seguro aprobado y luego continuar. Verificar existencia de la cuenta.
5. **Otorgar permisos mínimos:** ejecutar `GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES, CREATE TEMPORARY TABLES, LOCK TABLES ON \`mb_barber_migration_audit\`.* TO 'mb_barber_audit'@'127.0.0.1';` y `SHOW GRANTS` inmediato.
6. **Verificar:** ejecutar `03-verificacion-final.sql`; confirmar base vacía, charset/collation, cuenta, grants limitados (solo `USAGE` global), sin acceso a `mb_barber`/`mb_barber_testing` y cuentas operativas sin cambios.
7. **Aislamiento (sesión separada como `mb_barber_audit`):** prueba de operaciones permitidas dentro de `mb_barber_migration_audit` y denegación de escritura en bases operativas (según bloque 10 de `03`).
8. **Entregar evidencia sin secretos** (ver sección 8). No ejecutar migraciones. No eliminar la base temporal.

## 6. Mecanismo de conexión temporal para Laravel (Etapa B, preparado — no ejecutado)

### 6.1 Restricciones y principio

- **No modificar:** `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php`.
- **Conexión:** `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=mb_barber_migration_audit`, `DB_USERNAME=mb_barber_audit`.
- **Credencial:** `DB_PASSWORD` obtenida e introducida de forma segura en tiempo de ejecución, solo en memoria/sesión de proceso; **no** almacenada en Git, documentación, archivos temporales del repo ni scripts versionados.
- **Sin selección accidental de `mb_barber`:** no usar `--env=migration` (apunta a `mb_barber` según `.env.migration`) ni configuraciones que carguen bases operativas/de prueba; validar el esquema destino antes de cualquier migración/rollback.

### 6.2 Procedimiento reproducible propuesto (PowerShell, sesión dedicada)

> Ejecutar solo tras aprovisionamiento administrativo verificado, evidencia de aislamiento y autorización explícita de la fase de ejecución. **No ejecutar ahora.**

1. **Preparación de sesión (sin persistencia):** abrir una nueva sesión de PowerShell en el workspace del proyecto.
2. **Comprobar ausencia de caché de configuración que pueda fijar una conexión incorrecta:** verificar si existe `bootstrap/cache/config.php`. Si existe, **detener** y resolver en sesión controlada autorizada antes de continuar (no asumir limpieza automática en esta preparación).
3. **Definir variables de entorno de proceso (sin contraseña):**
   - `DB_CONNECTION='mysql'`
   - `DB_HOST='127.0.0.1'`
   - `DB_PORT='3307'`
   - `DB_DATABASE='mb_barber_migration_audit'`
   - `DB_USERNAME='mb_barber_audit'`
4. **Solicitar contraseña de forma segura (ejemplo conceptual, sin eco ni persistencia):** usar un mecanismo interactivo seguro (p.ej. `Read-Host` con entrada protegida/convertida a variable de entorno de proceso solo para la sesión) y asegurar que no se escriba en historial de comandos, archivos ni salida en pantalla. Al finalizar, eliminar la variable de entorno `DB_PASSWORD` y limpiar referencias en memoria de la sesión.
5. **Validación obligatoria de destino (pre-flight, antes de CUALQUIER `migrate`/`migrate:rollback`/`migrate:fresh`/`migrate:refresh`):** ejecutar una consulta de verificación en la misma sesión y confirmar:
   - `DATABASE()` = `mb_barber_migration_audit`
   - `@@port` = `3307`
   - `VERSION()` corresponde a `8.4.13`
   - identidad de conexión esperada
   Ejemplo de verificación (no ejecutado): `php artisan tinker --execute="dump(DB::selectOne('select database() as db, @@port as port, version() as ver, current_user() as cu'));"` o consulta equivalente.
   **Si el resultado no coincide exactamente, ABORTAR inmediatamente** (no ejecutar migraciones ni rollback).
6. **Verificación de estado inicial:** confirmar que `mb_barber_migration_audit` está vacía (`information_schema.tables` = 0) antes del primer escenario.
7. **Aislamiento de ejecución:** para cada escenario M-01..M-08, restablecer de forma controlada y autorizada el estado de la base temporal según el punto de corte del escenario, revalidar `DATABASE()` antes de cada comando y registrar evidencia. No ejecutar comandos destructivos si el destino no es `mb_barber_migration_audit`.

### 6.3 Salvaguardas adicionales

- Ejecutar con `--force` solo cuando sea requerido por el entorno y tras validar destino; la opción no sustituye la validación de esquema.
- No usar `migrate:fresh`/`migrate:refresh` fuera del esquema temporal confirmado; aun dentro, usarlos solo cuando el escenario lo requiera explícitamente y con validación previa.
- No apuntar a `mb_barber` ni `mb_barber_testing`. Cualquier indicio de conexión a otro esquema implica detención inmediata.

## 7. Matriz M-01 a M-08 (Etapa C, preparada)

> Escenarios tomados de `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` (sin inventar escenarios). Detalles de “punto de corte” y secuenciación exacta se confirmarán contra el estado real de migraciones en la base temporal durante la ejecución autorizada. “Consulta de verificación” indica consultas/chequeos representativos a ejecutar en la fase posterior.

| ID | Propósito | Estado inicial (punto de corte) | Datos sintéticos | Migraciones involucradas | Consulta de verificación (ejemplos) | Resultado esperado | Condiciones de fallo | Evidencia a capturar |
|---|---|---|---|---|---|---|---|---|
| M-01 | Validar camino feliz de integridad tenant al introducir restricciones compuestas | Esquema migrado hasta antes de `2026_11_19_000001_tenant_integrity_constraints` (tenancy/tablas base presentes) con datos consistentes | Tenant(s), roles y memberships válidos del mismo tenant; customers con `user_id` NULL o con membership activa válida `(tenant_id,user_id)` existente | `2026_11_19_000001_tenant_integrity_constraints` | `SELECT * FROM migrations;` incluir migración; `SELECT CONSTRAINT_NAME,TABLE_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND CONSTRAINT_NAME IN ('roles_tenant_id_id_unique','tenant_memberships_tenant_id_role_id_foreign','customers_tenant_id_user_id_membership_foreign');` consultas de conteo de inconsistencias (roles cross-tenant/memberships faltantes/inactivas) = 0 | **Éxito:** prechequeos pasan, migración completa, unique/FKs compuestas creadas, sin violaciones de integridad | Error SQL/RuntimeException del prechequeo, migración no registrada, constraints ausentes o datos inconsistentes | Salida de `migrate`/`migrate:status`, DDL constraints, conteos de integridad, esquema destino verificado |
| M-02 | Verificar bloqueo de membership con rol de otro tenant | Igual a M-01 | `tenant_memberships.role_id` referencia `roles.id` cuyo `roles.tenant_id` difiere de `tenant_memberships.tenant_id` | `2026_11_19_000001_tenant_integrity_constraints` (prechequeo `assertValidData`: memberships con rol de otro tenant) | `SELECT COUNT(*) FROM tenant_memberships tm JOIN roles r ON tm.role_id=r.id WHERE tm.tenant_id<>r.tenant_id;` (>0 antes); tras intento, verificar migración no aplicada y esquema previo | **Fallo esperado:** migración aborta con error controlado indicando membresías con rol de otro tenant; no debe quedar esquema inconsistente | Migración pasa indebidamente, constraint creada con datos inválidos, o estado posterior no determinable sin evidencia | Mensaje de error/código de salida, estado de `migrations`, presencia/ausencia de constraints, conteo de inconsistencia |
| M-03 | Verificar bloqueo de customer vinculado sin membership en su tenant | Igual a M-01 | `customers.user_id` no nulo sin fila en `tenant_memberships` para `(customers.tenant_id, customers.user_id)` | `2026_11_19_000001_tenant_integrity_constraints` (prechequeo memberships faltantes) | `SELECT COUNT(*) FROM customers c LEFT JOIN tenant_memberships tm ON c.tenant_id=tm.tenant_id AND c.user_id=tm.user_id WHERE c.user_id IS NOT NULL AND tm.id IS NULL;` (>0) | **Fallo esperado:** migración aborta indicando clientes vinculados sin membership en su tenant | Pasa indebidamente o deja estado inconsistente | Igual a M-02, enfocado en condición de membership faltante |
| M-04 | Verificar bloqueo de customer vinculado a membership inactiva | Igual a M-01 | `customers.user_id` vinculado a `tenant_memberships` con `is_active = false` para mismo tenant/usuario | `2026_11_19_000001_tenant_integrity_constraints` (prechequeo memberships inactivas) | `SELECT COUNT(*) FROM customers c JOIN tenant_memberships tm ON c.tenant_id=tm.tenant_id AND c.user_id=tm.user_id WHERE tm.is_active=0;` (>0) | **Fallo esperado:** migración aborta indicando clientes vinculados a memberships inactivas | Pasa indebidamente o deja estado inconsistente | Igual a M-02, enfocado en membership inactiva |
| M-05 | Verificar detección de colisiones al normalizar emails de usuarios | Esquema compatible previo a `2026_11_19_000002_normalize_email_columns` (incluye `users.email_normalized` poblado/base según `2026_11_18_000002` y datos de usuarios) | Usuarios con emails que colisionan tras normalización (p.ej. `" User@Example.com "` y `"user@example.com"` en filas distintas) sin duplicados previos no deseados fuera del caso | `2026_11_19_000002_normalize_email_columns` (prechequeo duplicados en `users.email_normalized`) | `SELECT email_normalized, COUNT(*) t FROM users WHERE email_normalized IS NOT NULL GROUP BY email_normalized HAVING t>1;` (>0 tras estado preparado, según punto de corte definido); `SELECT email_normalized,id FROM users WHERE email_normalized IS NOT NULL;` | **Fallo esperado:** migración aborta con RuntimeException de correos duplicados; no se aplica normalización parcial inconsistente | Migración pasa con colisión, backfill incompleto/incorrecto o estado inconsistente | Mensaje de error, `migrations`/datos antes-después (si aplica), conteos de duplicados |
| M-06 | Validar backfill/normalización correcta de emails sin colisión | Estado compatible previo a `2026_11_19_000002_normalize_email_columns` | Usuarios/clientes con valores normalizables sin colisión (p.ej. `Foo@Bar.test`, `  baz@qux.test `); customers con `email` NULL/vacío tratados según `EmailNormalizer::normalizeOrNull` | `2026_11_19_000002_normalize_email_columns` (y dependencia de columna/backfill base de `2026_11_18_000002_add_email_normalized_to_users_table`) | `SELECT id,email,email_normalized FROM users;` `SELECT id,email,email_normalized FROM customers;` verificar correspondencia con normalización esperada (`mb_strtolower(trim(...),'UTF-8')` / null para vacío según helper) y ausencia de duplicados en `users.email_normalized` | **Éxito:** migración completa; `users.email_normalized` y `customers.email_normalized` normalizados coherentemente; constraints vigentes respetadas | Normalización incorrecta, nulos inesperados, colisiones no detectadas o error en ejecución | Datos antes/después (sintéticos), consultas de verificación, `migrate:status` |
| M-07 | Verificar defensa en profundidad de constraints tenant/compuestas en esquema completo | Esquema completamente migrado en base temporal (post `2026_11_19_000001` y `2026_11_19_000002` según secuencia completa) | Intentos controlados de DML que violen FKs compuestas o unicidades (cross-tenant/membership inválida) | No es una migración nueva; involucra constraints creadas principalmente por `2026_11_19_000001_tenant_integrity_constraints` y unicidades de tablas base (`branches`, `customers`, `services`, etc.) | `INSERT/UPDATE` de prueba (no destructivos fuera del caso) que deban violar: `tenant_memberships_tenant_id_role_id_foreign`, `customers_tenant_id_user_id_membership_foreign`, unique `(tenant_id,name)` en branches/services, etc.; confirmar rechazo por BD | **Éxito del escenario:** BD rechaza violaciones (errores de integridad/constraint) manteniendo consistencia | BD acepta datos cross-tenant/inválidos o constraints faltantes | Sentencias de prueba, códigos/mensajes de error devueltos, estado de constraints |
| M-08 | Verificar coherencia de tipos/constraints de negocio a nivel BD | Esquema completamente migrado en base temporal | Datos sintéticos válidos e inválidos para servicios/clientes/sucursales con `tenant_id` correcto y casos límite de escala/valores monetarios | Tablas/constraints de `2026_11_18_000003_create_branches_table`, `2026_11_18_000004_create_customers_table`, `2026_11_18_000005_create_services_table`, y esquema final aplicable | Inserciones válidas y pruebas de rechazo según tipos/unsigned (`services.duration_minutes` smallint unsigned, `services.price_minor` bigint unsigned, etc.), unicidades `(tenant_id,name)`, nullabilidad definida; inspección `information_schema.COLUMNS` | **Éxito:** comportamiento acorde a tipos, unsigned, unicidades y FKs definidas; casos inválidos rechazados | Tipos/constraints distintos a lo definido, aceptación de valores fuera de rango/duplicados indebidos | DDL/`information_schema`, resultados de inserciones válidas/inválidas (errores), esquema destino verificado |

**Notas de especificación (derivadas de 09/código, sin escenarios nuevos):**
- M-02..M-05 son **fallos esperados**: el éxito de la prueba es el bloqueo correcto y la ausencia de estado inconsistente no controlado.
- **Rollback/estado tras fallo DDL:** el comportamiento transaccional en MySQL puede variar según la operación; `docs/fase-1.1/09` requiere verificar el estado resultante en la base temporal. Esto se registra como observación obligatoria de evidencia (pendiente de ejecución).
- **Punto de corte exacto:** debe fijarse por escenario en ejecución autorizada usando `php artisan migrate --step`/secuencia controlada hasta la migración previa correspondiente, confirmado por `migrate:status` en la base temporal.
- **Clientes con email vacío/NULL (M-06):** comportamiento esperado según `App\Support\EmailNormalizer::normalizeOrNull` (confirmar en ejecución; no inferir cambios de código).

## 8. Evidencias requeridas (tras ejecución administrativa y, posteriormente, tras M-01..M-08)

### 8.1 Evidencia administrativa (post-aprovisionamiento, sin secretos)
- Salida de `01-verificacion-administrativa.sql` (identidad servidor 8.4.13/3307, esquemas y cuentas detectados, privilegios relevantes).
- Confirmación de que `mb_barber_migration_audit` no existía antes de crear y que `mb_barber_audit@127.0.0.1` no existía antes de crear (o detención documentada si existían).
- Salida de creación/verificación de `mb_barber_migration_audit` (charset `utf8mb4`, collation `utf8mb4_unicode_ci`).
- Salida de `SHOW GRANTS FOR 'mb_barber_audit'@'127.0.0.1'` y verificaciones de `03-verificacion-final.sql`.
- Resultado de prueba de aislamiento en sesión de `mb_barber_audit` (éxito controlado dentro del esquema temporal y denegación de escritura en `mb_barber`/`mb_barber_testing`).
- Confirmación explícita: cuentas `mb_barber_app`, `mb_barber_migrator`, `mb_barber_test` sin cambios; `mb_barber` y `mb_barber_testing` sin modificaciones; sin migraciones ejecutadas; base temporal no eliminada.

### 8.2 Evidencia de ejecución futura M-01..M-08 (solo si se autoriza)
- Verificación de destino previa a cada comando (`database/port/version/current_user`).
- Para cada escenario: punto de corte, datos sintéticos aplicados (descripción/SQL no sensible), comando ejecutado, código de salida, salida relevante, consultas de verificación, estado de `migrations`, y clasificación (éxito, fallo esperado correcto, fallo inesperado).
- Evidencia de estado post-fallo en M-02..M-05 (consistencia del esquema/datos).
- Conclusión por escenario y limitaciones observadas.

## 9. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación | Estado |
|---|---|---|---|
| Ejecución en servidor/puerto incorrecto | Afectación a entorno no objetivo (incl. MySQL 8.0/3306) | Verificación obligatoria `VERSION()/@@port` en 01/03 y pre-flight Laravel; conexión explícita a 127.0.0.1:3307; detención ante discrepancia | Mitigado en procedimiento |
| Esquema/cuenta ya existente | Sobrescritura o conflicto de privilegios | Prechequeos y criterio de detención/inspección; prohibición de DROP/reutilización | Mitigado en procedimiento |
| Selección accidental de `mb_barber`/`mb_barber_testing` | Corrupción de datos operativos/pruebas | No modificar envs persistentes, no usar `--env=migration`, validación de `DATABASE()` antes de cada comando, base temporal vacía y aislada | Mitigado en diseño; depende de ejecución disciplinada |
| Permisos excesivos de cuenta temporal | Exposición o cambios fuera de alcance | Grants mínimos solo sobre `mb_barber_migration_audit.*`, sin globales/`GRANT OPTION`, verificación de aislamiento | Mitigado en SQL/instrucciones |
| Exposición de contraseña | Compromiso de acceso | Introducción interactiva segura, no almacenamiento en repo/docs/logs, limpieza de variables de sesión | Mitigado en procedimiento |
| Caché de configuración Laravel apunta a BD incorrecta | Migración en destino equivocado | Verificación de `bootstrap/cache/config.php` y validación de destino obligatoria | Mitigado en procedimiento |
| Comportamiento DDL/rollback no transaccional en fallos | Estado intermedio tras fallo | Registrar y verificar estado post-fallo en base temporal (M-02..M-05) | Riesgo conocido, controlado por evidencia |
| `mb_barber_testing`/`mb_barber_migration_audit` existencia real indeterminada sin admin | Decisión incorrecta sin inspección privilegiada | Paso 2/3 administrativo obligatorio antes de crear; detención ante existencia | Abierto hasta ejecución administrativa |
| Falta de autorización para ejecutar migraciones | Ejecución prematura | Declaración explícita: preparación ≠ autorización; Etapa D condicionada | Controlado |

## 10. Condiciones de entrada para la siguiente fase (habilitación de M-01..M-08)

La ejecución de M-01..M-08 en `mb_barber_migration_audit` **solo** queda habilitada cuando se cumplan todas:

1. **Autorización explícita** para la fase de ejecución de validación de migraciones.
2. **Paquete administrativo ejecutado** por administrador legítimo con evidencia completa (sección 8.1), sin discrepancias.
3. **Servidor verificado:** MySQL 8.4.13 en 127.0.0.1:3307.
4. **Esquema temporal verificado:** `mb_barber_migration_audit` existe, `utf8mb4`/`utf8mb4_unicode_ci`, inicialmente vacío y destinado exclusivamente a esta auditoría.
5. **Cuenta temporal verificada:** `mb_barber_audit@127.0.0.1` con grants mínimos solo sobre `mb_barber_migration_audit.*`, sin privilegios globales/`GRANT OPTION`, y **aislamiento demostrado** (escritura denegada en `mb_barber` y `mb_barber_testing`).
6. **Conexión Laravel aislada verificada** (proceso temporal, sin cambios persistentes) con `DATABASE()=mb_barber_migration_audit` antes del primer comando.
7. **Protecciones confirmadas:** `mb_barber`, `mb_barber_testing`, cuentas operativas, MySQL 8.0/3306 y configuraciones persistentes sin modificaciones.
8. **Plan de registro y limpieza** acordado (la base temporal no se elimina automáticamente; revocación/eliminación de recursos temporales solo con autorización posterior y tras evidencia).

## 11. Declaración de integridad

- **Artefactos creados en esta fase:** `docs/fase-1.1/paquete-aprovisionamiento/01-verificacion-administrativa.sql`, `02-aprovisionamiento-temporal.sql`, `03-verificacion-final.sql`, `04-instrucciones-administrador.md`, y `docs/fase-1.1/14-paquete-desbloqueo-administrativo.md`.
- **No modificados:** documentos `docs/fase-1.1/01`–`13` y demás documentación previa, código fuente, migraciones, dependencias, `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/*`, servicios o instalaciones.
- **No ejecutado:** DDL/DCL/DML en MySQL, aprovisionamiento, creación de cuentas/bases, migraciones Laravel, escenarios M-01..M-08, pruebas automatizadas, commits/push/despliegues.
- **Secretos:** no se generaron, almacenaron ni expusieron contraseñas o credenciales administrativas en el repositorio o documentación.

**Cierre de fase:** preparación completada y detenida para ejecución administrativa única autorizada y revisión de evidencia antes de cualquier validación de migraciones.
