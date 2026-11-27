# Entrega 2.5 — Desbloqueo administrativo MySQL84 (Etapa 2)

- **Fecha y hora:** 2026-11-20 (ejecución de inspección en entorno local)
- **Alcance:** Fases A–B de inspección/determinación de vía administrativa autorizada; sin escrituras en MySQL.
- **Estado global:** **BLOQUEADO** (no existe credencial/sesión administrativa disponible y autorizada utilizable en MySQL84 `127.0.0.1:3307`).

## 1. Mecanismos administrativos inspeccionados (solo lectura, mecanismos oficiales)

| Mecanismo | Hallazgo | Resultado |
|---|---|---|
| Procesos/sesiones MySQL cliente | No hay procesos `mysql.exe` en ejecución. Sin conexiones TCP establecidas a/desde el puerto `3307`. Instancias `mysqld` del sistema presentes (servicios en ejecución). | **No reutilizable** (sin sesión administrativa abierta). |
| Ejecutable MySQL 8.4 (ruta absoluta) | `C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe` (8.4.13), `mysqld.exe`, `mysql_config_editor.exe` presentes. PATH resuelve a MySQL 8.0 (no utilizado). Cliente admite `-p/--password` sin valor (prompt interactivo). | **Disponible** (cliente apto para sesión interactiva segura si el propietario la abre). |
| Configuración/identidad MySQL84 | Servicio `MySQL84` (Running, Auto, `NT AUTHORITY\NetworkService`, `--defaults-file="C:\ProgramData\MySQL\MySQL Server 8.4\my.ini"`). `my.ini`: `port=3307`, datadir 8.4. `auto.cnf`: UUID `741b35c4-e380-11f1-a2bd-d843ae7bc832`. Identidad en vivo verificada (ver §3). | **Instancia correcta confirmada**. |
| `mysql_config_editor` / `%APPDATA%\MySQL\.mylogin.cnf` | `mysql_config_editor print --all` → sin login paths registrados (salida vacía, exit 0). Archivo `.mylogin.cnf` existe en `%APPDATA%\MySQL\` (presencia verificada; **contenido no leído ni extraído**). Archivos `.my.cnf`/`.mylogin.cnf` en perfil de usuario no presentes. | **No viable** (sin login path administrativo utilizable). |
| Credenciales autorizadas ya disponibles en entorno (`.env*`, solo uso oficial de conexión) | `.env`: `mb_barber_app@127.0.0.1` → `SHOW GRANTS`: `USAGE` + `SELECT, INSERT, UPDATE, DELETE` sobre `` `mb_barber`.* `` únicamente. `.env.migration`: `mb_barber_migrator@127.0.0.1` → `SHOW GRANTS`: `USAGE` + `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES` sobre `` `mb_barber`.* `` únicamente. `.env.testing`: cuenta asociada a `mb_barber_testing` (base protegida). | **No administrativas** para crear base/usuario/GRANT fuera de bases existentes (y `mb_barber` es protegida/no modificable). |
| Cuenta Windows/permisos/servicios | Usuario `da_innovadores\desoft`, no administrador local. No se modificaron permisos, servicios, PATH, Herd, PHP/Composer ni configuraciones. | **Sin vía de escalamiento permitida**. |

**No realizados (prohibidos/no autorizados):** fuerza bruta, descifrado/lectura de secretos, inspección de memoria de procesos, cambios de permisos de Windows, `--skip-grant-tables`, `--init-file`, recuperación de root, arranque de instancias alternativas, restablecimiento/cambio de contraseñas, uso de cuentas de aplicación como administrativas.

## 2. Mecanismo que realmente funcionó

- **Verificación de identidad MySQL84:** conexión oficial con cliente 8.4 (ruta absoluta) a `127.0.0.1:3307` usando credenciales de aplicación disponibles en entorno (no administrativas) permitió ejecutar `SELECT @@version, @@port, @@server_uuid, @@hostname, DATABASE();` con coincidencia exacta. **No permite** operaciones de aprovisionamiento.
- **Aprovisionamiento (`CREATE DATABASE`, `CREATE USER`, `GRANT`):** **ningún mecanismo funcionó** por ausencia de privilegios administrativos.

## 3. Identidad MySQL84 verificada

| Campo | Valor observado | Esperado | Coincide |
|---|---|---|---|
| `@@version` | 8.4.13 | 8.4.13 | Sí |
| `@@port` | 3307 | 3307 | Sí |
| `@@server_uuid` | 741b35c4-e380-11f1-a2bd-d843ae7bc832 | 741b35c4-e380-11f1-a2bd-d843ae7bc832 | Sí |
| `@@hostname` | DESOFT | DESOFT | Sí |

- Base/usuario objetivo no creados por esta entrega (ver §4–5).

## 4. Base de datos autorizada

- **`mb_barber_stage2_integration`:** **NO CREADA / BLOQUEADA**. No visible en inspección previa; no se ejecutó `CREATE DATABASE`. Requiere sesión/cuenta administrativa válida en la instancia verificada.

## 5. Usuario autorizado

- **`mb_barber_stage2_test@127.0.0.1`:** **NO CREADO / BLOQUEADA**. No verificable globalmente sin privilegios administrativos; no se ejecutó `CREATE USER` ni se generó/estableció contraseña.

## 6. Privilegios efectivos

- **Cuenta nueva:** no aplicable (no creada). Privilegios requeridos (autorizados, pendientes de aplicar cuando sea posible): `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, CREATE TEMPORARY TABLES` exclusivamente sobre `` `mb_barber_stage2_integration`.* ``, sin `GRANT OPTION`, sin privilegios globales y sin acceso a otras bases (incluidas las protegidas).
- **Cuentas existentes inspeccionadas:** limitadas al ámbito de `mb_barber` (app/migrator) y sin capacidad administrativa de instancia.

## 7. Resultado del aislamiento

- **NO EJECUTADO** (depende de creación de base/cuenta y validación con la cuenta nueva). No se accedió a `mb_barber`, `mb_barber_testing` ni `mb_barber_migration_audit`; MySQL80/3306 no modificado.

## 8. Conexión Laravel

- **NO CONFIGURADA/EJECUTADA** en esta entrega. No se definieron secretos en procesos, no se crearon archivos temporales externos, no se modificaron `.env*`, `phpunit.xml` ni `config/database.php`.

## 9. Migraciones y pruebas

- **Migraciones (`000001` audit_logs, `000002` barbers, `000003` sync `audit.view`):** **NO EJECUTADAS**.
- **Suites (Unit y Feature de auth/recuperación, multi-tenancy, tenant, RBAC/permisos, barberos, sucursales, clientes, servicios, auditoría, dashboard y otras con BD):** **NO EJECUTADAS** (bloqueadas por falta de entorno provisionado y mecanismo seguro de credencial efímera para la cuenta nueva).

## 10. Archivos modificados

- `docs/etapa-2/entrega-2.5-desbloqueo-administrativo.md` (creado, documentación del desbloqueo/bloqueo).
- `docs/etapa-2/entrega-2.4-aprovisionamiento-y-validacion-mysql.md` (actualizado para reflejar intento 2.5).

## 11. Riesgos pendientes

- Sin aprovisionamiento no es posible validar migraciones reales, FK compuesta `barbers` → `tenant_memberships(tenant_id,user_id)`, permisos `audit.view`, aislamiento multi-tenant ni suites Feature sobre MySQL 8.4.13.
- Al crear la cuenta nueva (cuando exista vía administrativa), debe verificarse `SHOW GRANTS` y ausencia de privilegios globales/heredados no autorizados; no eliminar/recrear objetos existentes automáticamente ante conflicto.
- Entrega de contraseña de `mb_barber_stage2_test` a Laravel/PHPUnit debe resolverse de forma efímera y segura (sin repo, sin historial, sin impresión) antes de ejecutar integraciones.

## 12. Siguiente entrega técnica (mínima intervención del propietario)

1. **Abrir una sesión administrativa interactiva local** (propietario, con cuenta administrativa autorizada ya existente en MySQL84) usando el cliente absoluto, sin exponer contraseña en argumentos:
   - `& "C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe" -h 127.0.0.1 -P 3307 -u <CUENTA_ADMIN_AUTORIZADA> -p` (contraseña solo en prompt interactivo).
2. **Verificar identidad** (compartir solo resultados no sensibles): `SELECT @@version, @@port, @@server_uuid, @@hostname;` (debe coincidir exactamente).
3. **Ejecutar manualmente las operaciones SQL autorizadas** (solo si identidad coincide y tras comprobar que base/usuario no existan o sean compatibles; sin eliminar/recrear automáticamente): crear `mb_barber_stage2_integration` (utf8mb4/utf8mb4_unicode_ci), crear `mb_barber_stage2_test@127.0.0.1` con contraseña fuerte generada localmente (no compartida), otorgar privilegios mínimos exclusivos sobre `mb_barber_stage2_integration.*`, `FLUSH PRIVILEGES`, y `SHOW GRANTS FOR 'mb_barber_stage2_test'@'127.0.0.1'`.
4. **Confirmar a OpenCode** únicamente evidencia no sensible: identidad OK, base/cuenta creadas o estado compatible y `SHOW GRANTS` de la cuenta nueva.
5. **Resolver de forma segura el paso del secreto** para procesos efímeros de Laravel/PHPUnit (variable de entorno de proceso controlada por el propietario, no persistida ni visible) para continuar con validación de aislamiento, migraciones y pruebas autorizadas.

**No se solicita ni debe compartirse ninguna contraseña.** Fase 1.1 y Etapa 2 no cerradas.
