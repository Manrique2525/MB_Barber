# Fase 0.4.9 - PHP independiente

## 1. Resultado

PHP `8.5.12` NTS x64 quedó instalado y verificado en una ruta propia del usuario, sin usar el PHP de Herd y sin agregarlo al PATH.

| Dato | Valor |
|---|---|
| Ruta | `C:\Users\desoft\Tools\PHP\8.5.12` |
| Ejecutable | `C:\Users\desoft\Tools\PHP\8.5.12\php.exe` |
| Configuración | `C:\Users\desoft\Tools\PHP\8.5.12\php.ini` |
| Versión | `PHP 8.5.12 (cli)` |
| Build | `Oct 26 2026 09:51:07` |
| Arquitectura | NTS, Visual C++ 2022, x64 |
| Zend Engine | `4.5.12` |
| OPcache | `Zend OPcache v8.5.12` integrado |
| `php.ini` cargado | `C:\Users\desoft\Tools\PHP\8.5.12\php.ini` |
| Scan dir | `(none)` |
| SHA-256 ZIP | `2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723` |
| SHA-256 `php.exe` | `5ee83565e8095339936bfead69b50830c85cda422ab18cbdf7a9982f43070e65` |
| SHA-256 `php.ini` | `3f7b09c9b3bcd6d6e3545907029743f6144cd560aaf6902d3bc097047e32db91` |

## 2. Origen y verificación

- URL oficial: `https://windows.php.net/downloads/releases/php-8.5.12-1-nts-Win32-vs17-x64.zip`.
- Tamaño del ZIP: `36,310,917` bytes.
- SHA-256 oficial confirmado contra `https://windows.php.net/downloads/releases/sha256sum.txt`.
- La comprobación del ZIP y del binario extraído coincide con el paquete oficial.
- Release `8.5.12` del `2026-10-21`, etiquetada como actualización de seguridad.
- El paquete incluye SBOM en `extras\sbom\php.cdx.json`, `php.openvex.json` y `php.spdx.json`.

## 3. ACL y ubicación

La instalación se movió al perfil del usuario porque `C:\DevTools` heredaba `Authenticated Users: Modify`, lo que permitía a cualquier usuario autenticado alterar los binarios. `C:\DevTools` se creó vacío durante la verificación y se eliminó; no se usó para instalar.

ACL efectiva de `C:\Users\desoft\Tools\PHP\8.5.12`:

| Identidad | Permiso | Origen |
|---|---|---|
| `NT AUTHORITY\SYSTEM` | FullControl | Heredado |
| `BUILTIN\Administradores` | FullControl | Heredado |
| `da_innovadores\desoft` | FullControl | Heredado |

No aparece `Authenticated Users` con escritura. No se modificaron ACL preexistentes ni permisos de `C:\`.

## 4. Configuración local

Se creó un `php.ini` propio. No se modificaron `php.ini-development` ni `php.ini-production` del paquete.

| Directiva | Valor |
|---|---|
| `extension_dir` | `C:\Users\desoft\Tools\PHP\8.5.12\ext` |
| `memory_limit` | `512M` |
| `upload_max_filesize` | `64M` |
| `post_max_size` | `64M` |
| `max_execution_time` | `300` |
| `error_reporting` | `E_ALL` |
| `display_errors` | `On` |
| `log_errors` | `On` |
| `error_log` | `C:\Users\desoft\Tools\PHP\8.5.12\var\log\php_errors.log` |
| `sys_temp_dir` | `C:\Users\desoft\Tools\PHP\8.5.12\var\tmp` |
| `upload_tmp_dir` | `C:\Users\desoft\Tools\PHP\8.5.12\var\tmp` |
| `session.save_path` | `C:\Users\desoft\Tools\PHP\8.5.12\var\session` |
| `date.timezone` | `America/Mexico_City` |
| `intl.default_locale` | `es_MX` |
| `openssl.cafile` | `C:\Users\desoft\Tools\PHP\8.5.12\extras\ssl\cacert.pem` |
| `curl.cainfo` | `C:\Users\desoft\Tools\PHP\8.5.12\extras\ssl\cacert.pem` |
| `expose_php` | `Off` |
| `cgi.fix_pathinfo` | `0` |
| `allow_url_include` | `Off` |
| `phar.readonly` | `On` |
| `opcache.enable` | `1` |
| `opcache.enable_cli` | `0` |
| `register_argc_argv` | `Off` |

`register_argc_argv=Off` elimina la deprecación de PHP 8.5 al derivar `$_SERVER['argv']` desde la query string. En scripts CLI, `$argv` y `$_SERVER['argv']` siguen disponibles; se verificó con un archivo temporal, no con `php -r`.

## 5. Extensiones verificadas

Cargadas y probadas:

| Extensión | Resultado |
|---|---|
| `openssl` | OpenSSL `3.5.9` |
| `curl` | cURL `8.23.0`, SSL OpenSSL `3.5.9` |
| `pdo_mysql` | mysqlnd `8.5.12` |
| `pdo_sqlite` | SQLite `3.53.4` |
| `mbstring` | libmbfl `1.3.2` |
| `fileinfo` | libmagic `5.46` |
| `gd` | GD `2.1.0` compatible, FreeType `2.15.0` |
| `intl` | ICU `77.1` |
| `sodium` | libsodium `1.0.22` |
| `zip` | Zip `1.22.8`, libzip `1.12.1` |
| `Zend OPcache` | Integrado, CLI deshabilitado |

También están disponibles `bcmath`, `calendar`, `ctype`, `dom`, `filter`, `hash`, `iconv`, `json`, `libxml`, `Phar`, `readline`, `Reflection`, `session`, `SimpleXML`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter` y `zlib`.

No se cargó Xdebug, Redis, Imagick, LDAP, SOAP, SNMP, ODBC ni extensiones de PostgreSQL. No son necesarias para el alcance actual.

## 6. Red y certificados

- CA bundle local: `C:\Users\desoft\Tools\PHP\8.5.12\extras\ssl\cacert.pem`.
- Origen: `https://curl.se/ca/cacert.pem`.
- SHA-256: `427c064216761a1e72a8b30f0d954d08cb6e4435a82091fb865afd20c8497285`.
- Verificado contra `https://curl.se/ca/cacert.pem.sha256`.
- 118 certificados `BEGIN CERTIFICATE` y 118 `END CERTIFICATE`.
- `file_get_contents('https://getcomposer.org/versions')`: OK.
- cURL HTTPS: HTTP `200`, sin error.
- `OPENSSL_CONF` se apunta a `extras\ssl\openssl.cnf` solo dentro de los wrappers locales.
- `php --ri openssl` muestra `Openssl default config => C:\Users\desoft\Tools\PHP\8.5.12\extras\ssl\openssl.cnf`.

## 7. OPcache

El build Windows de PHP 8.5.12 incluye Zend OPcache de forma integrada. No existe `php_opcache.dll` separado en `ext`, y `php --ri opcache` no lo reconoce como extensión independiente; `php --ri "Zend OPcache"` sí funciona.

- `opcache.enable=1`.
- `opcache.enable_cli=0`.
- `opcache.validate_timestamps=1`.
- `opcache.revalidate_freq=0`.

## 8. Temporales, logs y sesiones

Se crearon directorios locales:

- `var\tmp`
- `var\log`
- `var\session`

Verificaciones:

- Escritura temporal: OK.
- `log_dir_exists`: true.
- `log_dir_writable`: true.
- `session_dir_exists`: true.
- `session_dir_writable`: true.
- `php_errors.log`: vacío después de la ejecución limpia; no hay errores de arranque ni de extensiones.

Los archivos `sf_proc_*` en `var\tmp` son temporales de Symfony Process generados por Composer; no afectan la instalación.

## 9. Wrappers locales

No se agregó PHP al PATH. Se crearon dos scripts `.ps1`:

- `C:\Users\desoft\Tools\bin\php85.ps1`
- `C:\Users\desoft\Tools\bin\composer85.ps1`

Características:

- Usan ruta absoluta al PHP y a `php.ini`.
- Establecen `PHPRC`, `OPENSSL_CONF`, `COMPOSER_HOME` y `COMPOSER_CACHE_DIR` solo durante la ejecución.
- Restauran las variables al terminar.
- No modifican el entorno persistente.
- Se eliminaron wrappers `.cmd` porque `%*` interpreta `^` y podía alterar restricciones de Composer.

## 10. Pruebas ejecutadas

```powershell
& 'C:\Users\desoft\Tools\bin\php85.ps1' -v
& 'C:\Users\desoft\Tools\bin\php85.ps1' --ini
& 'C:\Users\desoft\Tools\bin\php85.ps1' -m
& 'C:\Users\desoft\Tools\bin\php85.ps1' -i
& 'C:\Users\desoft\Tools\bin\php85.ps1' --ri openssl
& 'C:\Users\desoft\Tools\bin\php85.ps1' --ri curl
& 'C:\Users\desoft\Tools\bin\php85.ps1' --ri pdo_mysql
& 'C:\Users\desoft\Tools\bin\php85.ps1' --ri pdo_sqlite
& 'C:\Users\desoft\Tools\bin\php85.ps1' --ri 'Zend OPcache'
```

Resultados principales:

- `Loaded Configuration File` apunta al `php.ini` local.
- `Scan for additional .ini files in: (none)`.
- No hay advertencias de deprecación al listar módulos.
- `PDO::getAvailableDrivers()` devuelve `mysql` y `sqlite`.
- `temp_write`, `log_dir_writable` y `session_dir_writable` son `true`.

## 11. Evidencia

En `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\evidence`:

- `php-version.txt`
- `php-ini.txt`
- `php-modules.txt`
- `php-info.txt`
- `php-self-test.txt`
- `php-network.txt`
- `php-openssl.txt`
- `php-curl.txt`
- `php-pdo_mysql.txt`
- `php-pdo_sqlite.txt`
- `php-opcache.txt`
- `php-error-log.txt`
- `hashes.json`

## 12. Condiciones

- No se agregó PHP al PATH; usar ruta absoluta o wrappers.
- No se instaló Xdebug; la cobertura de pruebas requerirá una decisión posterior.
- No se habilitaron extensiones para PostgreSQL; si se elige esa base, se debe agregar `pdo_pgsql`.
- No se configuró un servidor web para este PHP; es runtime CLI para Artisan, Composer y pruebas.
- No se inicializó Laravel.
