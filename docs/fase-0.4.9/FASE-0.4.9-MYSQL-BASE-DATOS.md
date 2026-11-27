# Fase 0.4.9 - MySQL y base de datos

## 1. Resultado

MySQL está instalado y activo, pero la versión encontrada (`8.0.46`) está fuera de soporte. No se actualizó, no se creó ninguna base de datos y no se modificaron usuarios, contraseñas ni configuraciones.

| Dato | Valor |
|---|---|
| Producto | MySQL Community Server |
| Versión | `8.0.46` |
| Servicio | `MySQL80` |
| Estado | Running |
| Inicio | Automático |
| PID | `6644` |
| Puerto MySQL | `3306` |
| Puerto X Protocol | `33060` |
| Configuración | `C:\ProgramData\MySQL\MySQL Server 8.0\my.ini` |
| `datadir` | `C:/ProgramData/MySQL/MySQL Server 8.0\Data` |
| `basedir` | `C:/Program Files/MySQL/MySQL Server 8.0/` |
| TCP | `127.0.0.1:3306` accesible |
| Autenticación válida | No disponible |
| Bases creadas | Ninguna |
| Usuarios creados | Ninguno |

## 2. Estado del servicio

Comprobaciones realizadas:

```powershell
Get-Service -Name 'MySQL*'
Get-CimInstance Win32_Service -Filter "Name='MySQL80'"
Get-NetTCPConnection -State Listen -LocalPort 3306,33060
Test-NetConnection -ComputerName 127.0.0.1 -Port 3306
mysqladmin --protocol=tcp --host=127.0.0.1 --port=3306 ping
```

Resultados:

- `MySQL80` está `Running` y configurado como `Automatic`.
- PID del proceso: `6644`.
- `3306` y `33060` están escuchando.
- `mysqladmin ping` responde `mysqld is alive`.
- La conexión TCP funciona; el servidor está disponible.

## 3. Autenticación

No se dispone de credenciales de desarrollo y no se solicitó ni creó ninguna.

Prueba con credenciales inválidas:

```text
ERROR 1045 (28000): Access denied for user 'ODBC'@'localhost' (using password: YES)
```

La prueba demuestra que el servidor responde y que la autenticación está activa. No se intentó fuerza bruta, no se modificó `root`, no se creó un usuario y no se accedió a datos.

`PDO::getAvailableDrivers()` en PHP `8.5.12` devuelve `mysql` y `sqlite`, por lo que el driver `pdo_mysql` está disponible cuando existan credenciales autorizadas.

## 4. Versión y soporte

- MySQL `8.0.46` es la última versión de la rama `8.0`.
- MySQL `8.0` alcanzó End of Life el `2026-04-21`.
- No se recomienda iniciar un proyecto nuevo sobre `8.0.46`.
- MySQL `8.4 LTS` es la ruta de actualización conservadora; Oracle publicó `8.4.13` el `2026-10-20`.
- MySQL `9.7.4 LTS` también fue publicado en octubre de 2026, pero no se evaluó como salto directo desde 8.0.
- MySQL `8.4 LTS` no está instalado en esta máquina.
- PostgreSQL `18.7` es una alternativa estable, pero tampoco está instalado.
- Laravel 13 es compatible con MySQL 8.0+; la compatibilidad técnica no elimina el riesgo de usar una versión EOL.

## 5. Comparativa para MB Barber

| Opción | Ventaja | Riesgo / costo | Estado |
|---|---|---|---|
| MySQL 8.0.46 actual | Ya está instalado y activo | EOL, sin parches de seguridad, sin credenciales | No recomendado para producción |
| MySQL 8.4 LTS | Ruta conservadora, compatible con Laravel | Requiere instalación/upgrade aislado y autorización | Recomendado |
| MySQL 9.7 LTS | LTS nueva con soporte | Salto mayor desde 8.0; requiere validación más amplia | No evaluado |
| PostgreSQL 18.7 | Versión estable y soportada | Instalación nueva, driver `pdo_pgsql`, adaptación del equipo | Alternativa válida |
| Docker MySQL 8.4 | Aislamiento y reproducibilidad | Motor detenido, consumo de recursos, complejidad adicional | No evaluado como ruta principal |
| SQLite | Simple para desarrollo/pruebas | No representa producción multi-usuario | Solo pruebas |

## 6. Lo que no se hizo

- No se actualizó MySQL.
- No se instaló MySQL 8.4 LTS.
- No se instaló PostgreSQL.
- No se inició Docker ni WSL.
- No se modificó `my.ini`.
- No se reinició el servicio.
- No se modificaron usuarios, contraseñas, privilegios ni bases.
- No se ejecutaron `CREATE DATABASE`, `CREATE USER`, `GRANT`, migraciones ni seeds.
- No se escribió ningún dato.
- No se accedió a información sensible.

## 7. Condiciones para la siguiente fase

1. Autorizar explícitamente la instalación de MySQL 8.4 LTS o PostgreSQL 18.7.
2. Definir si la instalación será local, en Docker o en un servidor separado.
3. Crear una base `mb_barber` y un usuario de desarrollo con permisos mínimos.
4. Guardar credenciales fuera del repositorio y usar `.env` no versionado.
5. Verificar `pdo_mysql` o `pdo_pgsql` según la opción elegida.
6. Ejecutar una prueba de conexión y una migración mínima solo después de crear el proyecto Laravel.

## 8. Evidencia

En `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\evidence`:

- `mysql-info.json`
- `mysql-auth.txt`
- `php-pdo_mysql.txt`
- `isolation-check.json`
- `after-env.json`

## 9. Conclusión

MySQL está disponible para una prueba local, pero no cumple el estándar de una base soportada para un proyecto nuevo. MB Barber queda **LISTO CON CONDICIONES** en el componente de base de datos hasta que se instale y verifique MySQL 8.4 LTS o PostgreSQL 18.7, se creen credenciales de desarrollo y se confirme la conexión desde Laravel.
