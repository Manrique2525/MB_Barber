# Fase 0.4.5 - Estado inicial

- Fecha: 2026-11-12
- Estado: **verificación de solo lectura completada; S0-B no ejecutado.**
- Base de comparación: Fase 0.4.4 y su respaldo verificado.
- Condición: este documento no autoriza ninguna modificación.

## 1. Objetivo y método

Confirmar, sin modificar el entorno, que el estado actual coincide con la línea base de la Fase 0.4.4 y registrar los datos necesarios para el procedimiento S0-B.

Método aplicado:

- Lectura de configuración, binarios, procesos, puertos, logs y respaldo.
- Cálculo de SHA-256 de los 91 destinos del respaldo.
- Comparación de los 91 destinos contra `manifest-sha256.csv` y `restore-map.csv`.
- Comprobaciones funcionales de solo lectura: versión PHP, SAPI, módulos, cURL, Brotli, OpenSSL, Nginx y Adminer.
- Ninguna escritura en `php84`, `php.ini`, `php.json`, Nginx, servicios, PATH, ACL, firewall o proyectos.

## 2. Línea base

| Elemento | Valor actual |
|---|---|
| PHP web | **8.4.23** |
| SAPI | `cgi-fcgi`, NTS, x64, Visual C++ 2022 |
| Ruta PHP | `C:\Users\desoft\.config\herd\bin\php84` |
| Ejecutable FastCGI | `...\php84\php-cgi.exe -b 127.0.0.1:9084` |
| `php.ini` cargado | `...\php84\php.ini` |
| Herd | **1.29.0** |
| Nginx | **1.25.2**, x86 |
| Composer efectivo | **2.10.2** |
| PHP CLI efectivo en PATH | **8.4.23** desde `C:\Users\User\.config\herd\bin\php84\php.exe` |
| PHP en `C:\php` | 8.3.33, fuera del alcance web |
| Respaldo base | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` |

## 3. Runtime PHP activo

### 3.1 Versión y hashes

| Archivo | SHA-256 actual |
|---|---|
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php.exe` | `E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `php.ini` | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |

`php-cgi.exe -v` devuelve:

```text
PHP 8.4.23 (cgi-fcgi) (built: Jul  1 2026 04:47:16) (NTS Visual C++ 2022 x64)
Zend Engine v4.4.23
Zend OPcache v8.4.23
```

### 3.2 Extensiones y bibliotecas

| Componente | Valor actual | Objetivo oficial |
|---|---|---|
| cURL | 8.21.0 | 8.23.0 |
| Brotli | 1.2.0 | 1.2.1 |
| OpenSSL | 3.0.21 | 3.0.22 |
| `herd` | 1.0.0 | misma DLL externa |
| `redis` | 6.1.0 | misma DLL externa |
| `mongodb` | 1.21.2 | misma DLL externa |
| OPcache | presente | presente |

Módulos clave comprobados: `curl`, `herd`, `mbstring`, `mongodb`, `openssl`, `pdo_mysql`, `redis`, `zip`, `Zend OPcache`.

DLL externas cargadas desde `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin`:

| DLL | SHA-256 actual |
|---|---|
| `phpherd\php_herd-8.4.dll` | `B919AFAC7537DBDF1DBB0F9C290A3B34C2D650E3662FEAE45178E55EB6B4B1BB` |
| `phpredis\php_redis-8.4.dll` | `E571ABBB5AB59B1548484DB771E1515B06A8B9214D1768DC0962A358B02A8DC6` |
| `phpmongodb\php_mongodb-8.4.dll` | `92EEF458F3614139E7A9D697F8B0AF0E5E3191AD6B35691EB43DF19EEFCDDC5` |

### 3.3 `php.ini`

Datos relevantes:

- Ruta cargada: `C:\Users\desoft\.config\herd\bin\php84\php.ini`.
- Tamaño: 71.294 bytes.
- `extension_dir = "ext"`.
- `curl.cainfo` y `openssl.cafile` apuntan a `C:\Users\desoft\.config\herd\config\php\cacert.pem`.
- Carga las tres DLL externas de Herd mediante rutas absolutas.
- `zend_extension=opcache` y `opcache.enable=1`.

La CA de Herd (`cacert.pem`) tiene 192.419 bytes y SHA-256:

```text
EB09DE8CF63229D1FFAA84B6C28A4A8B7801EECD88F8C28C1A0C3DF3A02919E4
```

## 4. Configuración de Herd

`C:\Users\desoft\.config\herd\config\php.json`:

```json
{
	"installed_8.4": "8.4.23",
	"installed_internal_8.4": 23
}
```

`C:\Users\desoft\.config\herd\config\config.json` conserva, entre otros:

| Clave | Valor |
|---|---|
| `apiPort` | 9001 |
| `autoUpdate` | `false` |
| `autoStart` | `true` |
| `basePhpPort` | 9000 |
| `baseDebugAddition` | 100 |
| `activeVersion` | `8.4` |

`C:\Users\desoft\.config\herd\config\valet\config.json`:

```json
{
    "tld": "test",
    "loopback": "127.0.0.1",
    "paths": [
        "C:\\Users\\desoft\\Herd"
    ],
    "share-tool": "expose"
}
```

La API local `http://127.0.0.1:9001/version` devuelve `1.29.0`. `php-version` devuelve `8.4`. `php-versions` informa `installed:true`, `latest:8.4.23`, `updateAvailable:true`.

## 5. Nginx y FastCGI

| Elemento | Valor |
|---|---|
| Ejecutable | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe` |
| SHA-256 | `F0A8678F90E449C72BAED65713D1E52308F6490ACCBA69BD948F28D13965E963` |
| Versión | `nginx/1.25.2` |
| Comando | `nginx.exe -g "daemon off;" -e stderr -c nginx.conf` |
| Configuración | `C:\Users\desoft\.config\herd\config\nginx\nginx.conf` |
| FastCGI | `fastcgi_pass $herd_sock;` |
| Destino actual | `127.0.0.1:9084` |
| Puerto HTTP | `127.0.0.1:80` |
| Puerto API Herd | `9001`, socket en `::` |

`debug.conf` define `$herd_sock` y `$herd_sock_84` hacia `127.0.0.1:9084`. No se observaron certificados de sitio ni proxies configurados.

## 6. Procesos y servicios

Snapshot de la comprobación:

| Componente | Observación |
|---|---|
| Herd principal | PID 11368, `C:\Program Files\Herd\Herd.exe` |
| Herd GPU/red | PIDs 15672 y 10748 |
| PHP-CGI maestro | PID 16984, padre Herd 11368 |
| PHP-CGI hijos | 4 procesos hijos (PIDs 17160, 17168, 17188, 17204) |
| Nginx maestro | PID 16800, padre Herd 11368 |
| Nginx workers | múltiples workers, `worker_processes auto` |
| Servicio `HerdHelper` | Running, Auto, LocalSystem, `C:\Program Files\Herd\HerdHelper.exe` |
| Puertos | 80 y 9084 en loopback; 9001 en `::` |
| `nginx-error.log` | 0 bytes |

Los PIDs son dinámicos y no forman parte del respaldo. Lo relevante es la jerarquía: Herd inicia y controla Nginx y PHP-CGI.

## 7. Sitios y certificados

- `C:\Users\desoft\Herd` está vacío.
- `C:\Users\desoft\.config\herd\config\valet\Nginx` no contiene archivos de proyecto.
- Solo existe la configuración de Adminer: `database.herd.test`.
- `database.herd.test` resuelve a `127.0.0.1`.
- `http://database.herd.test/` devuelve HTTP 200 con `X-Powered-By: PHP/8.4.23`.
- `http://127.0.0.1/` sin Host devuelve HTTP 404, servido por PHP 8.4.23.
- `C:\Users\desoft\.config\herd\config\valet\Certificates` y `Proxies` no contienen certificados ni proxies de proyecto.
- No hay HTTPS de proyecto activo que validar.

## 8. Respaldo

| Dato | Valor |
|---|---|
| Ruta | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` |
| Payload | 91 archivos |
| Tamaño | 96.941.967 bytes |
| Filas en manifiesto | 91 |
| Filas en mapa de restauración | 91 |
| Hash del manifiesto | `D522D60DF57C96DDDE9DCB3BEA09A9E8FF188E580C2DB20428C11504237A8B06` |
| Archivos de payload en solo lectura | 91/91 |
| Destinos activos con hash distinto | **0** |
| Destinos activos faltantes | **0** |

El respaldo incluye el runtime `php84`, `php.ini`, `config.json`, `php.json`, `cacert.pem`, `openssl.cnf`, las tres DLL externas y el resto de configuración inventariada en 0.4.4.

## 9. Comparación con Fase 0.4.4

Resultado: **sin diferencias de contenido en los 91 destinos del respaldo.**

Cambios dinámicos esperados, no equivalentes a deriva:

- PIDs de Herd, PHP-CGI y Nginx.
- Marcas de tiempo y nuevas entradas de logs.
- Contadores internos de la aplicación.
- `updateAvailable:true` en la consulta de PHP, ya documentado en 0.4.4.

No se detectó:

- Cambio de versión de PHP, Herd o Nginx.
- Cambio de hashes de `php-cgi.exe`, `php.exe`, `php8.dll` o `php.ini`.
- Cambio de `php.json` o `config.json`.
- Sitio o certificado nuevo.
- Puerto nuevo de servicio.
- Modificación del respaldo.

## 10. Observaciones

1. El socket de la API de Herd aparece en `::` (9001). Es un binding preexistente; no se modificó. Debe revisarse el alcance real de firewall y red en S0-B.
2. `php.bat` y `php84.bat` de `C:\Users\desoft\.config\herd\bin` apuntan al PHP web; el CLI efectivo del PATH sigue siendo `C:\Users\User` 8.4.23. S0-B es web-only.
3. El endpoint `base-port` respondió con un error interno de Express al intentar usar 9000 como código HTTP. No se usará como prueba de salud; el valor válido está en `config.json`.
4. `main.log` conserva el aviso `Update available for 8.4: true` y el error de `LicenseManager`/`MachineGuid`. No se instaló ninguna actualización.
5. No hay sitios de proyecto, por lo que la validación funcional se limita a Adminer y a la raíz 404.

## 11. Conclusión

El entorno activo coincide con la línea base de 0.4.4. El respaldo es completo, verificable y está protegido. No existe una desviación que obligue a detener el procedimiento.

La Fase 0.4.5 puede continuar con el análisis de compatibilidad y la redacción del procedimiento, sin ejecutar S0-B.

## 12. Evidencia de comandos

Comandos principales utilizados, todos de solo lectura:

```powershell
& 'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe' -v
& 'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe' -m
Get-FileHash -Algorithm SHA256 -LiteralPath '<archivo>'
Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'"
Get-NetTCPConnection -State Listen
curl.exe -sS -D - -o NUL -H "Host: database.herd.test" http://127.0.0.1/
```

La comparación de los 91 destinos se realizó contra `manifest-sha256.csv`, usando `restore-map.csv` para resolver cada ruta activa. Resultado: **91/91 sin diferencias**.
