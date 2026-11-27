# 02 — Entorno temporal

- **Fecha/hora:** 2026-11-19 16:52:46 -06:00
- **Fase:** 1.1 — Etapa 2 (creación de entorno temporal)

## Prechequeos (antes de crear recursos)

| Verificación | Resultado |
|---|---|
| `mb_barber_migtest_20261119` existente | **No** (ausente en `information_schema.schemata` / `mb_barber%` antes de crear) |
| Cuenta `mb_barber_migtest` (cualquier host relevante) existente | **No** (ausente en `mysql.user` antes de crear) |
| `mb_barber_migration_audit` | Existente (`utf8mb4`/`utf8mb4_unicode_ci`), conservada para auditoría — **no utilizada como destino de migraciones** |
| `mb_barber_audit@127.0.0.1` | Existente, conservada para auditoría — **no reutilizada** |
| Bases protegidas `mb_barber` / `mb_barber_testing` | Existentes (`utf8mb4`/`utf8mb4_unicode_ci`), sin modificaciones |

No se detectaron conflictos ni recursos preexistentes del entorno temporal antes de las escrituras.

## Base temporal creada

| Elemento | Valor |
|---|---|
| Nombre | `mb_barber_migtest_20261119` |
| Motor | MySQL 8.4.13 (instancia MySQL84 verificada) |
| Conexión | TCP 127.0.0.1:3307 |
| Character set | `utf8mb4` |
| Collation | `utf8mb4_unicode_ci` (compatible con el proyecto) |
| Acción | Creada exclusivamente para esta validación (`CREATE DATABASE IF NOT EXISTS` tras prechequeo de ausencia) |

## Cuenta temporal creada

| Elemento | Valor |
|---|---|
| Cuenta | `mb_barber_migtest@127.0.0.1` |
| Plugin de autenticación | `caching_sha2_password` |
| Estado | Activa, no bloqueada, contraseña no expirada |
| Alcance | Exclusivo para `mb_barber_migtest_20261119` |
| Reutilización de cuentas existentes | No (cuentas existentes no modificadas) |

## Manejo de credenciales

- La contraseña de `mb_barber_migtest@127.0.0.1` se generó de forma segura y se manejó únicamente en memoria de proceso para aprovisionamiento/verificación y ejecución de comandos autorizados.
- No se imprimió, no se registró en documentos/logs de evidencia y no se almacenó en archivos del repositorio.
- Durante una verificación intermedia se utilizó un archivo temporal fuera del repositorio para transporte en proceso; fue eliminado y no se conserva. La contraseña fue rotada posteriormente mediante sesión administrativa para verificaciones adicionales, sin registro del valor.

## Estado de otros recursos (sin cambios)

- `mb_barber`: intacta.
- `mb_barber_testing`: intacta.
- `mb_barber_migration_audit` y `mb_barber_audit@127.0.0.1`: intactos, reservados para auditoría.
- Archivos protegidos de configuración/código/migraciones/dependencias/servicios: sin modificaciones.