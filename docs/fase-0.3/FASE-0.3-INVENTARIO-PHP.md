# Fase 0.3 — Inventario de PHP y herramientas asociadas

- Fecha de auditoría: 2026-11-10
- Alcance: Windows local de `desoft`, perfiles Herd de `desoft` y `User`, PHP independiente en `C:\php`, Composer y servicios relacionados.
- Método: consultas de solo lectura (`php -v`, `php -i`, `php -m`, archivos, procesos, servicios, puertos, hashes SHA-256).
- Estado: auditoría completada. No se modificó ninguna instalación, ACL, PATH, servicio, proceso ni configuración.

## 1. Resumen ejecutivo

| Elemento | Instalación | Versión | Estado |
|---|---|---:|---|
| `php` efectivo en PATH | `C:\Users\User\.config\herd\bin\php84\php.exe` | 8.4.23 | **Vulnerable** |
| PHP CLI alterno | `C:\php\php.exe` | 8.3.33 | **Vulnerable** |
| PHP web de Herd (`desoft`) | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` | 8.4.23 | **Vulnerable** |
| PHP de Herd (`User`) | `C:\Users\User\.config\herd\bin\php84\php.exe` / `php-cgi.exe` | 8.4.23 | **Vulnerable**, perfil administrativo |
| Composer efectivo | `C:\composer\composer.bat` + `composer.phar` | 2.10.2 | **Desactualizado** |
| Composer de Herd `desoft` | `C:\Users\desoft\.config\herd\bin\composer.phar` | 2.10.1 | **Desactualizado** |
| Composer de Herd `User` | `C:\Users\User\.config\herd\bin\composer.phar` | 2.10.1 | **Desactualizado** |
| Herd instalado | `C:\Program Files\Herd\Herd.exe` | 1.29.0 | Firmado, actualizable |

**Conclusión:** las tres instalaciones de PHP están por debajo de las versiones que corrigen `CVE-2026-109618` y `CVE-2026-109619` (PHP 8.5.12, 8.4.27, 8.3.36, 8.2.35). Además, sus DLL de Brotli son de julio de 2026 y no corresponden a las reconstrucciones `-1` del 2026-10-26 que corrigen `CVE-2026-111497`.

## 2. Instalaciones de PHP

| Ruta | Rol observado | Versión | Build | Compilador | ZTS | `php.ini` |
|---|---|---:|---|---|---|---|
| `C:\php\php.exe` | CLI alterno; segundo en PATH | 8.3.33 | 2026-07-28 18:07:55 | Visual C++ 2019 x64 | No | `C:\php\php.ini` |
| `C:\Users\desoft\.config\herd\bin\php84\php.exe` | CLI de Herd `desoft` | 8.4.23 | 2026-07-01 04:49:00 | Visual C++ 2022 x64 | No | `C:\Users\desoft\.config\herd\bin\php84\php.ini` |
| `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` | Web de Herd `desoft` | 8.4.23 | 2026-07-01 04:49:00 | Visual C++ 2022 x64 | No | Igual al anterior |
| `C:\Users\User\.config\herd\bin\php84\php.exe` | CLI efectivo en PATH | 8.4.23 | 2026-07-01 04:49:00 | Visual C++ 2022 x64 | No | `C:\Users\User\.config\herd\bin\php84\php.ini` |
| `C:\Users\User\.config\herd\bin\php84\php-cgi.exe` | Web potencial del perfil `User` | 8.4.23 | 2026-07-01 04:49:00 | Visual C++ 2022 x64 | No | Igual al anterior |

- Las builds son NTS (No Thread Safe), x64.
- `C:\php` usa API `20230831,NTS,VS16`; Herd 8.4 usa `20240924,NTS,VS17`.
- Las DLL de Brotli de las tres instalaciones tienen fecha de julio de 2026. Los paquetes oficiales `-1` de PHP para Windows se publicaron el 2026-10-26.
- `C:\php` tiene `php8ts.dll` y `php8apache2_4.dll` de una build anterior, pero `php.exe` y `php8.dll` son NTS. No se encontró Apache ni servicio PHP activo.

## 3. Resolución efectiva en PATH

`where php` devuelve, en este orden:

```text
C:\Users\User\.config\herd\bin\php84\php.exe
C:\php\php.exe
```

Por tanto, `php` **no** usa `C:\php`, sino la instalación de Herd del perfil `User`.

`where composer` devuelve:

```text
C:\composer\composer
C:\composer\composer.bat
C:\php\composer.bat
```

`composer --version` confirma:

```text
Composer version 2.10.2 2026-07-01 11:24:45
PHP version 8.4.23 (C:\Users\User\.config\herd\bin\php84\php.exe)
```

Consecuencias:

1. El PHP vulnerable realmente usado por la terminal es 8.4.23, no 8.3.33.
2. Composer se ejecuta con PHP 8.4.23.
3. `C:\Users\User\.config\herd\bin` y `C:\Users\User\.config\herd\bin\nvm` están en el PATH de máquina, por lo que el perfil `User` sigue siendo dependencia operativa.
4. `C:\php` está en el PATH de usuario, pero queda sombreado por la entrada de máquina.

PATH observado:

- Usuario: `C:\php`, WindowsApps, VS Code, dotnet tools, Docker Desktop, Copilot shim.
- Máquina: `C:\Users\User\.config\herd\bin\nvm`, `C:\Program Files\nodejs`, `C:\Users\User\.config\herd\bin\php84`, `C:\composer`, MySQL 8.0, Git, AWS CLI, SQL Server tools, etc.

## 4. Extensiones cargadas

| Extensión | `C:\php` 8.3.33 | Herd 8.4.23 |
|---|---:|---:|
| `bcmath` | Sí | Sí |
| `bz2` | No | Sí |
| `calendar` | Sí | Sí |
| `ctype` | Sí | Sí |
| `curl` | Sí | Sí |
| `date` | Sí | Sí |
| `dom` | Sí | Sí |
| `exif` | Sí | Sí |
| `FFI` | No | Sí |
| `fileinfo` | Sí | Sí |
| `filter` | Sí | Sí |
| `gd` | Sí | Sí |
| `gmp` | No | Sí |
| `hash` | Sí | Sí |
| `herd` | No | Sí, extensión propia de Herd |
| `iconv` | Sí | Sí |
| `intl` | Sí | Sí |
| `json` | Sí | Sí |
| `libxml` | Sí | Sí |
| `mbstring` | Sí | Sí |
| `mongodb` | No | Sí, `php_mongodb-8.4.dll` |
| `mysqli` | No | Sí |
| `mysqlnd` | Sí | Sí |
| `openssl` | Sí | Sí |
| `pcre` | Sí | Sí |
| `PDO` | Sí | Sí |
| `pdo_mysql` | Sí | Sí |
| `pdo_pgsql` | Sí | Sí |
| `pdo_sqlite` | Sí | Sí |
| `pgsql` | Sí | Sí |
| `Phar` | Sí | Sí |
| `random` | Sí | Sí |
| `readline` | Sí | Sí |
| `redis` | No | Sí, `php_redis-8.4.dll` |
| `Reflection` | Sí | Sí |
| `session` | Sí | Sí |
| `shmop` | No | Sí |
| `SimpleXML` | Sí | Sí |
| `soap` | No | Sí |
| `sockets` | Sí | Sí |
| `sodium` | Sí | Sí |
| `SPL` | Sí | Sí |
| `sqlite3` | Sí | Sí |
| `standard` | Sí | Sí |
| `tokenizer` | Sí | Sí |
| `xml` / `xmlreader` / `xmlwriter` | Sí | Sí |
| `Zend OPcache` | **No cargado** | Sí |
| `zip` | Sí | Sí |
| `zlib` | Sí | Sí |

Notas:

- `C:\php\ext\php_opcache.dll` existe, pero `php.ini` no lo carga. `php -m` no muestra OPcache.
- Herd 8.4 carga OPcache como extensión compartida; `opcache.enable=On`, `opcache.enable_cli=Off`.
- Las extensiones `php_herd-8.4.dll`, `php_redis-8.4.dll` y `php_mongodb-8.4.dll` son específicas de la ABI 8.4. No deben copiarse a PHP 8.5.
- En PHP 8.5, OPcache está integrado en el binario y ya no existe `php_opcache.dll`; agregar `zend_extension=opcache` emite advertencia.

## 5. Configuración PHP relevante

| Directiva | `C:\php` | Herd 8.4 |
|---|---|---|
| `display_errors` | `On` | `On` |
| `expose_php` | `On` | `On` |
| `memory_limit` | `128M` | `128M` |
| `max_execution_time` | `30` | `30` |
| `max_input_time` | `60` | `60` |
| `post_max_size` | `8M` | `8M` |
| `upload_max_filesize` | `2M` | `2M` |
| `allow_url_include` | `Off` | `Off` |
| `disable_functions` | vacío | vacío |
| `log_errors` | `On` | `On` |
| `error_reporting` | `E_ALL` | `E_ALL` |
| `session.cookie_httponly` | vacío | vacío |
| `extension_dir` | `C:\php\ext` | `ext` |
| `curl.cainfo` | `C:\php\cacert.pem` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |
| `openssl.cafile` | `C:\php\cacert.pem` | Igual a `curl.cainfo` |
| `openssl.capath` | sin valor | sin valor |

`expose_php=On` y `display_errors=On` son aceptables para desarrollo local, pero no para producción. La respuesta HTTP de Adminer confirma `X-Powered-By: PHP/8.4.23`.

## 6. CA y certificados

| Archivo | Longitud | Última modificación |
|---|---:|---|
| `C:\php\cacert.pem` | 186.446 bytes | 2026-07-23 |
| `C:\Users\desoft\.config\herd\config\php\cacert.pem` | 192.419 bytes | 2026-07-16 |
| `C:\Users\User\.config\herd\config\php\cacert.pem` | 192.419 bytes | 2026-07-04 |

Las tres rutas existen y están referenciadas por `curl.cainfo` y `openssl.cafile`. Herd 2.1.1 actualiza el bundle de CA; Herd 1.29.0 no.

## 7. Procesos y servicios

Procesos PHP activos:

| Proceso | PID | Ruta | Línea de comandos |
|---|---:|---|---|
| `php-cgi.exe` | 16472 | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` | `-b 127.0.0.1:9084` |
| `php-cgi.exe` | 17120 | Igual | Igual |
| `php-cgi.exe` | 17144 | Igual | Igual |
| `php-cgi.exe` | 17164 | Igual | Igual |
| `php-cgi.exe` | 17188 | Igual | Igual |

No hay `php.exe`, `php-win.exe` ni `phpdbg.exe` en ejecución.

Procesos/herramientas Herd:

- `Herd.exe` 1.29.0, firmado por Beyond Code GmbH; firma válida.
- `HerdHelper.exe` como servicio `HerdHelper`, inicio automático, cuenta `LocalSystem`.
- Nginx de Herd: `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe`, varios workers.

Servicios:

| Servicio | Estado | Inicio | Cuenta | Ruta |
|---|---|---|---|---|
| `HerdHelper` | Running | Auto | LocalSystem | `C:\Program Files\Herd\HerdHelper.exe` |

No se encontró un servicio PHP, Apache ni PHP-FPM independiente.

## 8. Configuración de Herd observada

- `C:\Users\desoft\.config\herd\config\config.json`:
  - `apiPort`: `9001`
  - `autoUpdate`: `false`
  - `autoStart`: `true`
  - `basePhpPort`: `9000`
  - `baseDebugAddition`: `100`
  - `activeVersion`: `8.4`
- `C:\Users\desoft\.config\herd\config\php.json`:
  - `installed_8.4`: `8.4.23`
  - `installed_internal_8.4`: `23`
- No existe `C:\Users\desoft\.config\herd\bin\php85` ni `C:\Users\User\.config\herd\bin\php85`.
- Sitios de Herd: `C:\Users\desoft\Herd` está vacío. No hay sitios de aplicación en Herd.
- TLD de Herd: `test`; loopback `127.0.0.1`.
- Hosts generado: solo `127.0.0.1 database.herd.test`.
- Nginx: `127.0.0.1:80`; PHP-CGI: `127.0.0.1:9084`.
- Herd API: escucha en `::` (todas las interfaces IPv6) en el puerto `9001`.

## 9. Composer

| Ruta | Versión | SHA-256 | Observación |
|---|---:|---|---|
| `C:\composer\composer.phar` | 2.10.2 | `5EE7125F8A30A34D246CEFDC0BC85B8A783B28F2AEC968994118512350D28027` | Usado por `composer.bat`; `symfony/filesystem` 5.4.45 |
| `C:\php\composer.phar` | 2.10.2 | Igual al anterior | Duplicado |
| `C:\Users\desoft\.config\herd\bin\composer.phar` | 2.10.1 | `345B9C6A98DA5C30DCBD4B0D99FC8710BF0AE98A3898EEA18F7B2AD9DEC93F06` | Herd `desoft`; `symfony/filesystem` 5.4.45 |
| `C:\Users\User\.config\herd\bin\composer.phar` | 2.10.1 | No calculado | Herd `User`; tratar como afectado |

`composer.bat` de `C:\composer` ejecuta `php "%~dp0composer.phar" %*`, por lo que hereda el PHP efectivo del PATH (`C:\Users\User\.config\herd\bin\php84\php.exe`).

Disponibilidad verificada al 2026-11-10: `getcomposer.org/download` ofrece **2.11.2** como última estable, con SHA-256 `dd158c0afd41d15fac89e1b4e47b5d42911fe316c3687cd5edac98319b25d028`. El changelog oficial indica 2026-11-11 y la tabla de descargas 2026-11-10; la diferencia es de fecha/zona horaria. No se instaló ni se verificó localmente el PHAR.

## 10. Hashes de referencia

```text
C:\php\php.exe
751667F9DB41F5FE68355955384EC624B30AD3436A0F0256320C31125E3A1FDA

C:\php\php8.dll
52849A5CE3D7630E1BF805E2FFE85B0AB8BEBB53FD836D94D7D3E74869FE0029

C:\php\brotlidec.dll
0BAD9A53141114E30F37386733040D1C45DDDE1CA6C5DE7F5FEEEB0063B9CC4F

C:\php\brotlicommon.dll
4D906959E4D11F9CA48E22E50277226F70E7C61842B80159C8DDF27C7AB1661E

C:\Users\desoft\.config\herd\bin\php84\php.exe
E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84

C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe
16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909

C:\Users\desoft\.config\herd\bin\php84\php8.dll
ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671

C:\Users\desoft\.config\herd\bin\php84\brotlidec.dll
C78C4F70D5F4D3C0D09B0B8DFC258632250FB739879E79B095BA9BC5895FD5A3

C:\Users\desoft\.config\herd\bin\php84\brotlicommon.dll
4C912442C03DEA80DA2D19F80A33A90DD949CE5D52E6D74A079FEFA651D378CA

C:\Users\User\.config\herd\bin\php84\php.exe
E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84

C:\Users\User\.config\herd\bin\php84\php-cgi.exe
16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909

C:\Users\User\.config\herd\bin\php84\php8.dll
ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671

C:\composer\composer.phar
5EE7125F8A30A34D246CEFDC0BC85B8A783B28F2AEC968994118512350D28027

C:\php\composer.phar
5EE7125F8A30A34D246CEFDC0BC85B8A783B28F2AEC968994118512350D28027

C:\Users\desoft\.config\herd\bin\composer.phar
345B9C6A98DA5C30DCBD4B0D99FC8710BF0AE98A3898EEA18F7B2AD9DEC93F06
```

## 11. Limitaciones de la evidencia

- No se descargaron paquetes oficiales ni se compararon hashes de archivos individuales contra los ZIP de `windows.php.net`.
- La versión `-1` de los paquetes Windows se identificó por el índice oficial de releases y por las fechas de las DLL de Brotli; no se ejecutó una validación de firma ni un SBOM local.
- Las notas de reconstrucción y fuentes secundarias indican Brotli 1.2.1 en los paquetes `-1`, pero la verificación local contra el ZIP oficial queda pendiente. `php -v` no es prueba suficiente.
- No se inspeccionó el `symfony/filesystem` interno de Composer 2.11.2 ni de los PHAR 2.10.1 de Herd `User`.
- No se abrió `auth.json`, tokens, cookies ni credenciales.
- No se ejecutaron pruebas de explotación ni conexiones desde otros equipos.
