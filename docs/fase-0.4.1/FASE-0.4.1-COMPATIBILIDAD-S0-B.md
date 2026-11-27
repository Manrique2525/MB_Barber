# Fase 0.4.1 — Compatibilidad técnica de S0-B

- Fecha: 2026-11-11
- Estado: **pruebas en staging; runtime activo sin cambios.**
- Resultado: **el PHP oficial `8.4.27-1` es compatible con el `php.ini` actual, las extensiones Herd y OPcache.** La prueba no sustituye una validación end-to-end con Nginx/PHP-CGI ni un rollback real.
- Este documento no autoriza el reemplazo.

## 1. Objetivo

Comprobar, sin tocar el runtime activo, si el paquete oficial `8.4.27-1` puede sustituir al runtime web de Herd manteniendo:

1. Las directivas efectivas de `php.ini`.
2. Las extensiones base de PHP.
3. Las extensiones externas de Herd (`redis`, `mongodb`, `herd`).
4. OPcache.
5. La CA de cURL/OpenSSL.
6. La versión corregida de Brotli.

## 2. Artefactos verificados

| Artefacto | Versión | SHA-256 / referencia |
|---|---|---|
| ZIP oficial | 8.4.27-1 NTS VS17 x64 | `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| `php-cgi.exe` oficial | 8.4.27 | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` oficial | 8.4.27 | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` oficial | 8.4.27 | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` oficial | 1.2.1 | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` oficial | 1.2.1 | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |
| `ext\php_curl.dll` oficial | 8.4.27 | `FDC46C9A488143A72BE0AFC775ADBC6E98EC324202F2BBFE2DD384D46283FF8B` |
| ZIP Herd | 8.4.27 | `93BD8A815A52156606FB906D0573437908C61F96E2CC52C03A51E36A41BF5236` |

El SBOM oficial declara `brotli@1.2.1`; el SBOM de Herd declara `brotli@1.2.0`.

## 3. Versión real ejecutada

### PHP oficial

```text
PHP 8.4.27 (cgi-fcgi) (built: Oct 26 2026 09:50:21)
(NTS Visual C++ 2022 x64)
Zend Engine v4.4.27
```

### Paquete Herd

```text
PHP 8.4.27 (cgi-fcgi) (built: Oct 20 2026 04:19:45)
(NTS Visual C++ 2022 x64)
Zend Engine v4.4.27
```

Ambos reportan PHP 8.4.27; la diferencia está en la fecha de build y en Brotli.

## 4. Brotli y cURL reales

| Runtime | cURL | Brotli | OpenSSL |
|---|---|---|---|
| Web actual 8.4.23 | 8.21.0 | **1.2.0** | 3.0.21 |
| Herd 8.4.27 | 8.23.0 | **1.2.0** | 3.0.22 |
| Oficial 8.4.27-1 | 8.23.0 | **1.2.1** | 3.0.22 |

Comprobación ejecutada:

```powershell
& 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\php-cgi.exe' `
  -c 'C:\Users\desoft\.config\herd\bin\php84\php.ini' `
  -d 'extension_dir=C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\ext' `
  -q -f 'C:\Users\desoft\AppData\Local\Temp\opencode\curl_version_check.php'
```

Resultado:

```text
8.4.27 NTS
curl=8.23.0 brotli=brotli/1.2.1 brotli_feature=yes
```

## 5. Imports PE

Se analizaron los imports de los binarios con un lector PE en Node.js:

| Archivo | Imports relevantes |
|---|---|
| `php-cgi.exe` | `php8.dll`, `WS2_32.dll`, `KERNEL32.dll`, `VCRUNTIME140.dll`, CRT |
| `php.exe` | `php8.dll`, `WS2_32.dll`, `SHELL32.dll`, `KERNEL32.dll`, `VCRUNTIME140.dll`, CRT |
| `php8.dll` | `IPHLPAPI`, `WS2_32`, `CRYPT32`, `KERNEL32`, `ole32`, `ADVAPI32`, `DNSAPI`, `bcrypt`, `VCRUNTIME140`, CRT |
| `php_curl.dll` | `php8.dll`, `libcrypto-3-x64.dll`, `libssl-3-x64.dll`, `libssh2.dll`, `nghttp2.dll`, **`brotlidec.dll`** |
| `brotlidec.dll` | `brotlicommon.dll`, `VCRUNTIME140.dll` |
| `brotlicommon.dll` | `VCRUNTIME140.dll`, `KERNEL32.dll` |

Los imports de `php-cgi.exe`, `php.exe`, `php8.dll`, `php_curl.dll`, `brotlidec.dll` y `brotlicommon.dll` son equivalentes entre el runtime actual, el paquete Herd y el oficial. No hay dependencias nuevas ni DLLs faltantes.

Conclusión: Brotli se enlaza **solo** a través de `php_curl.dll`; `php8.dll` no importa Brotli directamente. Para corregir Brotli bastaría reemplazar `php_curl.dll` + DLL de Brotli, pero PHP2Shell exige actualizar `php-cgi.exe`/`php8.dll`. Por eso S0-B usa el runtime completo.

## 6. Prueba con extensiones Herd

Se creó un `php.ini` temporal en `%TEMP%` que carga:

- Extensiones oficiales: `curl`, `mbstring`, `openssl`, `pdo_mysql`, `mysqli`, `zip`, `fileinfo`, `gd`, `intl`, `exif`, `bz2`, `gmp`, `pdo_pgsql`, `pdo_sqlite`, `pgsql`, `shmop`, `soap`, `sockets`, `sodium`, `sqlite3`.
- Extensiones Herd:
  - `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\php_redis-8.4.dll`
  - `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\php_mongodb-8.4.dll`
  - `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\php_herd-8.4.dll`
- OPcache mediante `zend_extension=opcache`.

Resultado de `php-cgi -m`:

```text
bcmath, bz2, calendar, cgi-fcgi, Core, ctype, curl, date, dom, exif,
fileinfo, filter, gd, gmp, hash, herd, iconv, intl, json, libxml,
mbstring, mongodb, mysqli, mysqlnd, openssl, pcre, PDO, pdo_mysql,
pdo_pgsql, pdo_sqlite, pgsql, Phar, random, readline, redis, Reflection,
session, shmop, SimpleXML, soap, sockets, sodium, SPL, sqlite3, standard,
tokenizer, xml, xmlreader, xmlwriter, Zend OPcache, zip, zlib
```

Todos los módulos cargaron sin errores de arranque. `php_herd` también cargó.

## 7. Prueba con el `php.ini` actual

Se ejecutó el `php-cgi.exe` oficial con el `php.ini` real del runtime y `extension_dir` oficial:

```powershell
& 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\php-cgi.exe' `
  -c 'C:\Users\desoft\.config\herd\bin\php84\php.ini' `
  -d 'extension_dir=C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\ext' `
  -q -m
```

Resultado: todas las extensiones anteriores más `FFI`, `Zend OPcache` y las extensiones Herd. No hubo errores.

También se verificó con `php-cgi -i`:

| Directiva | Resultado |
|---|---|
| `Loaded Configuration File` | `C:\Users\desoft\.config\herd\bin\php84\php.ini` |
| `auto_prepend_file` | `C:\Program Files\Herd\...\valet\dump-loader.php` |
| `extension_dir` | `...\php-8.4.27-1-full\ext` (override de prueba) |
| `curl.cainfo` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |
| `openssl.cafile` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |
| `opcache.enable` | `On` |
| `opcache.enable_cli` | `Off` |
| `BROTLI` | `Yes` |

En el runtime final, `extension_dir` será `"ext"` dentro de `php84`, no la ruta temporal.

## 8. Prueba del paquete Herd

Se ejecutó `php-cgi.exe` del paquete Herd con su propio `ext`:

```text
8.4.27 NTS
curl=8.23.0 brotli=brotli/1.2.0 brotli_feature=yes
```

Esto confirma que la actualización nativa de Herd no cumple el requisito de Brotli 1.2.1.

## 9. Resultado de compatibilidad

| Área | Resultado | Evidencia |
|---|---|---|
| Versión PHP web | Compatible | 8.4.27 CGI-FCGI NTS VC++ 2022 x64 |
| Arquitectura | Compatible | x64, NTS, VS17/VC++ 2022 |
| `php.ini` actual | Compatible | Carga sin errores y conserva directivas |
| Extensiones base | Compatible | `curl`, `mbstring`, `openssl`, `pdo_mysql`, `zip`, etc. |
| Extensiones Herd | Compatible | `redis`, `mongodb`, `herd` cargan |
| OPcache | Compatible | `Opcode Caching Up and Running` |
| CA | Compatible | `curl.cainfo` y `openssl.cafile` correctos |
| Brotli | Corregido | `brotli/1.2.1` real |
| cURL/OpenSSL | Actualizados | `8.23.0` / `3.0.22` |
| Nginx/FastCGI | **No probado** | No se inició el runtime oficial en el puerto 9084 |
| Rollback | **No probado** | No se ejecutó S0-B |

## 10. Limitaciones

1. No se probó el runtime oficial como servicio FastCGI real de Nginx.
2. No se probó una solicitud HTTP servida por Nginx con el runtime nuevo.
3. No se probó una conexión real a MySQL, Redis o MongoDB.
4. No se probó `php_herd` más allá de que carga.
5. No se probó un soak test ni concurrencia.
6. No se probó el reemplazo atómico ni el rollback.
7. No se probó si Herd sobrescribe el runtime después del reemplazo.
8. No se probó si Herd acepta `php.json` con 8.4.27/27.

## 11. Conclusión

La compatibilidad técnica es **alta** y está respaldada por ejecución real del paquete oficial con la configuración actual. El riesgo restante es **operativo**, no de ABI ni de extensiones:

- Herd no soporta el reemplazo.
- Falta prueba end-to-end con Nginx.
- Falta ensayo de rollback.
- Herd puede regenerar `php.ini` o detectar una actualización pendiente.

Por eso S0-B no se declara “listo para ejecutar”, sino **técnicamente viable con condiciones**.
