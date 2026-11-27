# Fase 0.4.4 - Prueba aislada

- Fecha: 2026-11-12
- Estado: **prueba ejecutada en entorno temporal; runtime activo sin cambios.**
- Resultado: **PASS.**
- Alcance: Nginx 1.25.2 + PHP oficial 8.4.27-1, puertos temporales.
- No se ejecutó S0-B, no se reemplazó el runtime y no se modificó Herd.

## 1. Objetivo

Comprobar que una copia nueva e independiente del PHP oficial 8.4.27-1 funciona con el mismo binario de Nginx que usa Herd, sin tocar el entorno activo.

La prueba debía responder:

1. ¿Nginx 1.25.2 acepta PHP 8.4.27-1 por FastCGI?
2. ¿PHP carga las extensiones usadas por Herd?
3. ¿cURL usa Brotli 1.2.1?
4. ¿La CA de Herd funciona con el PHP oficial?
5. ¿Hay errores de Nginx o PHP?
6. ¿El entorno activo queda intacto?

## 2. Restricciones respetadas

| Restricción | Cumplimiento |
|---|---|
| No actualizar Herd | **Sí** |
| No reemplazar PHP/DLL activos | **Sí** |
| No modificar `php.ini` vivo | **Sí** |
| No modificar Nginx de Herd | **Sí** |
| No detener/reiniciar Herd | **Sí** |
| No tocar puerto 80 ni 9084 | **Sí** |
| No publicar `phpinfo()` | **Sí** |
| No dejar endpoint público permanente | **Sí** |
| No ejecutar S0-B | **Sí** |

## 3. Paquete oficial

| Dato | Valor |
|---|---|
| ZIP | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-nts-Win32-vs17-x64.zip` |
| SHA-256 | `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| Extracción nueva | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-fase044` |
| Archivos extraídos | 79 |
| Bytes extraídos | 96.050.460 |

Hashes de binarios:

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |

## 4. Entorno aislado

| Elemento | Ruta / valor |
|---|---|
| Prefijo | `C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.4-20261112-090726` |
| Nginx | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe` |
| Versión Nginx | 1.25.2 |
| PHP-CGI | `...\php-8.4.27-1-fase044\php-cgi.exe` |
| PHP CLI | `...\php-8.4.27-1-fase044\php.exe` |
| INI | `...\nginx-0.4.4-20261112-090726\conf\php-isolated.ini` |
| Config Nginx | `...\nginx-0.4.4-20261112-090726\conf\nginx.conf` |
| Document root | `...\nginx-0.4.4-20261112-090726\html` |
| Endpoint | `index.php` con JSON, sin `phpinfo()` |
| Puerto HTTP | `127.0.0.1:8082` |
| Puerto FastCGI | `127.0.0.1:9086` |
| CA | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |
| PIDs de la ejecución limpia | PHP-CGI 13364; Nginx 13372 |

El INI aislado cargó:

- Extensiones oficiales: curl, mbstring, openssl, pdo_mysql, mysqli, zip, fileinfo, FFI, gd, intl, exif, bz2, gmp, pdo_pgsql, pdo_sqlite, pgsql, shmop, soap, sockets, sodium, sqlite3.
- Extensiones externas de Herd: redis, mongodb, herd.
- `zend_extension=opcache`.
- CA de Herd en `curl.cainfo` y `openssl.cafile`.
- `HERD_HOME=C:/Users/desoft/.config/herd`.

## 5. Resultado HTTP

Cabecera:

```http
HTTP/1.1 200 OK
Server: nginx/1.25.2
Content-Type: application/json
X-Powered-By: PHP/8.4.27
```

Cuerpo JSON:

| Campo | Valor |
|---|---|
| `php` | `8.4.27` |
| `zts` | `false` |
| `bits` | `64` |
| `sapi` | `cgi-fcgi` |
| `curl` | `8.23.0` |
| `brotli` | `brotli/1.2.1` |
| `brotli_feature` | `true` |
| `openssl` | `OpenSSL 3.0.22 25 Aug 2026` |
| `server_software` | `nginx/1.25.2` |
| `herd_version` | `1.0.0` |
| `redis_version` | `6.1.0` |
| `mongodb_version` | `1.21.2` |
| `opcache_enabled` | `true` |

Extensiones confirmadas:

```text
herd, redis, mongodb, Zend OPcache, curl, openssl, FFI,
intl, gd, pgsql, pdo_pgsql, pdo_mysql, mysqli, sqlite3,
sodium, soap, sockets, zip
```

No se publicó `phpinfo()` ni un endpoint permanente.

## 6. Resultado TLS

Prueba a `https://windows.php.net/` con cURL del PHP oficial:

```json
{
  "errno": 0,
  "error": "",
  "http_code": 200,
  "ssl_verify_result": 0,
  "cainfo": "C:\\Users\\desoft\\.config\\herd\\config\\php\\cacert.pem",
  "cafile": "C:\\Users\\desoft\\.config\\herd\\config\\php\\cacert.pem"
}
```

Resultado: **PASS**.

## 7. Logs

| Log | Resultado |
|---|---|
| `php-run2-err.log` | Vacío |
| `nginx-run2-err.log` | Vacío |
| `error.log` | Solo `notice`/`info` de arranque y cierre |
| Errores PHP | Ninguno |
| `Fatal error`, `Warning`, `Notice` | Ninguno |
| `[error]`, `[crit]`, `[alert]` | Ninguno |

## 8. Cierre

| Verificación | Resultado |
|---|---|
| PHP-CGI de prueba terminó | **Sí** |
| Nginx de prueba terminó | **Sí** |
| Puerto 8082 | Cerrado |
| Puerto 9086 | Cerrado |
| Runtime activo | PHP 8.4.23, sin cambios |
| Configuración activa | Sin cambios |
| Herd | No detenido ni reiniciado |
| S0-B | No ejecutado |

## 9. Observación de ejecución

Un primer arnés de prueba agotó el tiempo del shell después de obtener HTTP 200. Sus procesos de prueba se cerraron y los puertos quedaron libres. La prueba se repitió en limpio y terminó con PASS. No hubo cambios en el entorno activo.

## 10. Evidencia

La evidencia se copió a:

```text
C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726\evidence\isolated-test-0.4.4\
```

Incluye:

- `conf\php-isolated.ini`
- `conf\nginx.conf`
- `conf\fastcgi_params`
- `html\index.php`
- `logs\http-headers-run2.txt`
- `logs\http-body-run2.json`
- `logs\tls-check.json`
- `logs\php-modules.txt`
- `logs\error.log`
- `logs\test-summary.txt`
- `logs\official-package-hashes.txt`
- `run-test.ps1`

## 11. Conclusión

**G4 PASS AISLADO.**

Nginx 1.25.2 ejecutó correctamente PHP oficial 8.4.27-1 por FastCGI, con extensiones Herd, Brotli 1.2.1, OpenSSL 3.0.22, CA válida y sin errores.

La validación dentro de Herd sigue pendiente y corresponde a una S0-B autorizada.
