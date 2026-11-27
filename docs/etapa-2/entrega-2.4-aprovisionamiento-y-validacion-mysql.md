# Entrega 2.4 — Aprovisionamiento y validación MySQL (Etapa 2)

- **Fecha y hora (última actualización):** 2026-11-20 15:13:57 -06:00 (Fase A inicial) / 2026-11-20 (actualización Entrega 2.5)
- **Alcance:** Fase A (verificación previa obligatoria, solo lectura), documentación y **Entrega 2.5 (intento de desbloqueo administrativo autónomo)**. No se ejecutaron escrituras en MySQL.
- **Estado global:** **BLOQUEADO** (no se dispone de credencial/sesión administrativa disponible y autorizada en MySQL84 `127.0.0.1:3307` para las operaciones de aprovisionamiento).

## Actualización — Entrega 2.5 (desbloqueo administrativo)

- Se inspeccionaron mecanismos administrativos locales utilizables (procesos/sesiones cliente, cliente 8.4 absoluto, `mysql_config_editor`/login paths, credenciales autorizadas en `.env*`, contexto de servicio/cuenta Windows) sin extraer/mostrar secretos, sin fuerza bruta, sin descifrado, sin inspección de memoria, sin cambios de permisos/servicios/configuración y sin recuperación de root.
- **Resultado:** no existe vía administrativa válida para `CREATE DATABASE`/`CREATE USER`/`GRANT`. `mb_barber_app` y `mb_barber_migrator` tienen privilegios limitados al ámbito de `mb_barber` (cuentas de aplicación/migración, no administrativas de instancia). Sin login paths administrativos; sin sesión `mysql.exe` abierta; usuario Windows sin privilegios de administrador local.
- **Escrituras:** ninguna. **Mecanismo que funcionó:** verificación de identidad MySQL84 (solo lectura). **Detalle completo:** `docs/etapa-2/entrega-2.5-desbloqueo-administrativo.md`.

## 1. Identidad de MySQL84 verificada (solo lectura)

| Elemento | Resultado | Evidencia |
|---|---|---|
| Servicio Windows | `MySQL84` en ejecución (Automatic, `NT AUTHORITY\NetworkService`). `MySQL80` en ejecución (Automatic), no modificado. | Consulta de servicios (solo lectura). |
| Ejecutable MySQL 8.4 (ruta absoluta) | `C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe` (8.4.13). `mysqld.exe`/`mysql_config_editor.exe` 8.4.13 presentes. No se confió en PATH. | Inspección de sistema de archivos/binarios. |
| `my.ini` (MySQL 8.4) | `port=3307`, `basedir=C:/Program Files/MySQL/MySQL Server 8.4/`, `datadir=C:/ProgramData/MySQL/MySQL Server 8.4/Data`, `mysqlx=0`. | `C:\ProgramData\MySQL\MySQL Server 8.4\my.ini` (lectura). |
| `auto.cnf` | `server-uuid=741b35c4-e380-11f1-a2bd-d843ae7bc832`. | `C:\ProgramData\MySQL\MySQL Server 8.4\Data\auto.cnf` (lectura). |
| Identidad en vivo (`SELECT @@version, @@port, @@server_uuid, @@hostname, DATABASE()`) | `version=8.4.13`, `port=3307`, `server_uuid=741b35c4-e380-11f1-a2bd-d843ae7bc832`, `hostname=DESOFT`, `current_database=NULL`. **Coincide exactamente** con lo autorizado. | Conexión a `127.0.0.1:3307` con cliente 8.4 (ruta absoluta), cuenta disponible en entorno (credenciales no expuestas). |

**Regla de seguridad:** la identidad coincide; no se ejecutaron escrituras por falta de privilegios administrativos.

## 2. Base y cuenta autorizadas (estado inspeccionado)

| Objeto autorizado | Estado observado | Nota |
|---|---|---|
| Base `mb_barber_stage2_integration` | **No visible / no creada por esta entrega.** | Sin verificación global privilegiada; no se accedió a bases protegidas. |
| Cuenta `mb_barber_stage2_test@127.0.0.1` | **No creada por esta entrega / no verificable globalmente** sin acceso administrativo a `mysql.user`. | Requiere acceso administrativo para inspeccionar/crear y aplicar privilegios mínimos. |

## 3. Privilegios efectivos

- **Cuenta nueva (`mb_barber_stage2_test@127.0.0.1`):** **NO EJECUTADO / BLOQUEADO** (no creada).
- **Cuentas inspeccionadas (no administrativas):** `mb_barber_app` → `USAGE` + DML sobre `` `mb_barber`.* ``; `mb_barber_migrator` → `USAGE` + DDL/DML limitado sobre `` `mb_barber`.* ``. Insuficientes para `CREATE DATABASE`/`CREATE USER`/`GRANT`.

## 4. Evidencia de aislamiento

- **Estado:** **NO EJECUTADO** (bloqueado antes de Fases B–D).

## 5. Configuración efímera utilizada

- **Ninguna.** Sin variables de proceso con secretos, sin archivos temporales de PHPUnit, sin cambios en `.env*`, `phpunit.xml`, `config/database.php`.

## 6. Migraciones

| Migración | Estado | Resultado |
|---|---|---|
| `2026_11_20_000001_create_audit_logs_table.php` | **NO EJECUTADA** | Pendiente de entorno aislado autorizado. |
| `2026_11_20_000002_create_barbers_table.php` | **NO EJECUTADA** | Pendiente (FK compuesta `barbers` → `tenant_memberships(tenant_id,user_id)`). |
| `2026_11_20_000003_sync_audit_view_permission.php` | **NO EJECUTADA** | Pendiente (idempotente, vía mecanismo previsto). |

- No se ejecutó `php artisan migrate` ni comandos destructivos.

## 7. Tablas, índices y claves foráneas verificados

- **Estado:** **NO EJECUTADO** (sin base aislada provisionada). Verificación real pendiente en MySQL 8.4.13.

## 8. Resultado de suites y pruebas

| Suite / grupo | Estado | Detalle |
|---|---|---|
| `tests/Unit` | **NO EJECUTADO** en entregas 2.4/2.5 | Referencia previa: 17 pruebas, 53 aserciones en verde. |
| Feature (autenticación/recuperación, multi-tenancy, tenant, autorización/módulos, auditoría, dashboard, otros con BD) | **NO EJECUTADO / BLOQUEADO** | Requiere base aislada autorizada, configuración efímera segura y secreto no expuesto para `mb_barber_stage2_test`. |

- **Conteo:** 0 pasadas, 0 fallidas, 0 ejecutadas en estas entregas.

## 9. Defectos encontrados y correcciones realizadas

- **Defectos nuevos:** ninguno identificado.
- **Correcciones realizadas:** ninguna en código, migraciones o configuración.

## 10. Riesgos residuales

- Entorno MySQL aislado no provisionado; migraciones B.1, FK compuesta, persistencia, `audit.view`, aislamiento y suites Feature sin validación real.
- Al provisionar: verificar estado previo de base/cuenta, `SHOW GRANTS` mínimos/exclusivos (sin globales/GRANT OPTION/acceso a bases protegidas), y gestionar contraseña de forma segura.
- `phpunit.xml` apunta a `mb_barber_testing` (usar config efímera externa y verificación de conexión UUID/puerto/BD).

## 11. Estado de entornos protegidos

- **`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`:** **no accedidas ni modificadas**.
- **MySQL80 / puerto 3306 / servicios Windows / PATH / Herd / PHP / Composer globales:** **no modificados**.
- **Archivos del proyecto:** `.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php` y migraciones históricas **sin cambios**.

## 12. Próximo paso recomendado (mínima intervención del propietario)

1. Abrir sesión administrativa interactiva local en MySQL84 (`127.0.0.1:3307`, UUID verificado) con `C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe -h 127.0.0.1 -P 3307 -u <admin> -p` (sin exponer contraseña).
2. Confirmar identidad (`SELECT @@version, @@port, @@server_uuid, @@hostname;`) y ejecutar manualmente solo el aprovisionamiento autorizado (base `mb_barber_stage2_integration`, usuario `mb_barber_stage2_test@127.0.0.1`, privilegios mínimos exclusivos, `SHOW GRANTS`) si no hay conflictos.
3. Compartir evidencia no sensible (identidad, estado base/cuenta, `SHOW GRANTS`) y proveer mecanismo seguro efímero para `DB_PASSWORD` de la cuenta nueva (no en repo/historial/chat) para continuar con aislamiento, migraciones y pruebas. Ver `docs/etapa-2/entrega-2.5-desbloqueo-administrativo.md`.

**No se solicita ni debe compartirse ninguna contraseña.** Fase 1.1 y Etapa 2 no cerradas.

## 13. Estado por fase

| Fase | Estado | Observación |
|---|---|---|
| A. Verificación previa | **APROBADO CON OBSERVACIONES** | Identidad confirmada. Sin vía administrativa para escrituras. |
| B. Creación base y cuenta | **BLOQUEADO** | Requiere acceso administrativo. |
| C. Privilegios mínimos | **BLOQUEADO** | Requiere acceso administrativo. |
| D. Validación de aislamiento | **NO EJECUTADO** | Depende de B–C. |
| E. Preparación Laravel/PHPUnit efímera | **NO EJECUTADO** | Depende de B–D y secreto efímero seguro. |
| F. Revisión previa de migraciones | **APROBADO CON OBSERVACIONES** | Ejecución real pendiente. |
| G. Ejecución de migraciones reales | **NO EJECUTADO** | Depende de B–F. |
| H. Pruebas automatizadas | **NO EJECUTADO** | Depende de G. |
| I. Validaciones funcionales adicionales | **NO EJECUTADO** | Depende de G–H. |
| J. Evidencias y documentación | **APROBADO CON OBSERVACIONES** | Informes 2.4/2.5 actualizados. |
| K. Conservación del entorno | **NO EJECUTADO** | Sin entorno creado que conservar. |
