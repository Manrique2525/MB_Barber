# Fase 0.4.3 — Prueba aislada

- Fecha: 2026-11-11
- Estado: **prueba ejecutada en entorno temporal; runtime activo sin cambios.**
- Resultado: **PASS.**
- Alcance: Nginx 1.25.2 + PHP oficial 8.4.27-1, en puertos temporales.
- No se ejecutó S0-B, no se creó backup y no se modificó Herd.

## 1. Objetivo

Comprobar que el PHP oficial `8.4.27-1` NTS x64 funciona con el mismo binario de Nginx que usa Herd, sin tocar el entorno de producción ni la configuración de Herd.

La prueba debía responder:

1. ¿Nginx 1.25.2 acepta el PHP oficial por FastCGI?
2. ¿El PHP oficial carga las extensiones usadas por la aplicación?
3. ¿cURL usa Brotli 1.2.1?
4. ¿La CA de Herd funciona con el PHP oficial?
5. ¿Hay errores de Nginx o PHP?
6. ¿El entorno activo queda intacto?

## 2. Restricciones respetadas

| Restricción | Cumplimiento |
|---|---|
| No actualizar Herd/PHP | **Sí** |
| No reemplazar DLL del runtime | **Sí** |
| No modificar `php.ini` vivo | **Sí** |
| No modificar Nginx de Herd | **Sí** |
| No detener/reiniciar servicios de Herd | **Sí** |
| No tocar puerto 80 ni 9084 | **Sí** |
| No ejecutar backup/rollback | **Sí** |
| No exponer `phpinfo()` | **Sí** |
| No dejar endpoint público permanente | **Sí** |
| No ejecutar S0-B | **Sí** |

Se iniciaron procesos temporales en los puertos 8081 y 9085. No se detuvo ningún servicio existente.

## 3. Entorno de prueba

| Elemento | Ruta / valor |
|---|---|
| Prefijo | `C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3` |
| Nginx | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe` |
| Versión Nginx | 1.25.2, x86 |
| PHP-CGI | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\php-cgi.exe` |
| PHP CLI | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\php.exe` |
| INI | `...\nginx-0.4.3\conf\php-isolated.ini` |
| Config Nginx | `...\nginx-0.4.3\conf\nginx.conf` |
| FastCGI params | Copia de `C:\Users\desoft\.config\herd\config\nginx\fastcgi_params` |
| Document root | `...\nginx-0.4.3\html` |
| Endpoint | `...\nginx-0.4.3\html\index.php` |
| Puerto Nginx | `127.0.0.1:8081` |
| Puerto PHP-CGI | `127.0.0.1:9085` |
| CA | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |

## 4. Archivos de prueba

### 4.1 `php-isolated.ini`

El INI clona las directivas relevantes del `php.ini` actual:

- `extension_dir` apunta al paquete oficial;
- extensiones base del paquete oficial;
- `php_redis`, `php_mongodb` y `php_herd` desde Herd;
- OPcache;
- `curl.cainfo` y `openssl.cafile` al `cacert.pem` de Herd;
- `date.timezone="America/Mexico_City"`;
- `display_errors=On` y `error_reporting=E_ALL` solo para el entorno temporal.

No se copió ni modificó el `php.ini` vivo.

### 4.2 `index.php`

El endpoint temporal devuelve JSON con:

- versión de PHP;
- SAPI;
- ZTS;
- arquitectura;
- versión de cURL;
- versión de Brotli;
- feature Brotli;
- versión de OpenSSL;
- rutas de CA;
- extensiones cargadas.

No usa `phpinfo()`, no escribe archivos y no conecta a bases de datos.

### 4.3 `nginx.conf`

La configuración temporal:

- escucha solo en `127.0.0.1:8081`;
- usa un prefijo y logs temporales;
- usa `fastcgi_pass 127.0.0.1:9085`;
- incluye una copia de `fastcgi_params` de Herd;
- no modifica la configuración de Herd;
- no usa el puerto 80 ni el 9084.

## 5. Ejecución

### 5.1 Verificación de puertos

Antes de iniciar:

```text
8081: libre
9085: libre
```

### 5.2 Arranque de PHP-CGI

```powershell
Start-Process `
  -FilePath 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\php-cgi.exe' `
  -ArgumentList @('-b','127.0.0.1:9085','-c','...\nginx-0.4.3\conf\php-isolated.ini')
```

Resultado:

```text
127.0.0.1:9085 escuchando
```

### 5.3 Arranque de Nginx

```powershell
Start-Process `
  -FilePath 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe' `
  -ArgumentList @('-p','...\nginx-0.4.3\','-c','...\nginx-0.4.3\conf\nginx.conf')
```

Resultado:

```text
127.0.0.1:8081 escuchando
```

### 5.4 Solicitud HTTP

```powershell
curl.exe -sS -D - --max-time 10 http://127.0.0.1:8081/
```

## 6. Resultado HTTP

```http
HTTP/1.1 200 OK
Server: nginx/1.25.2
Date: Wed, 11 Nov 2026 14:30:53 GMT
Content-Type: application/json
Transfer-Encoding: chunked
Connection: keep-alive
X-Powered-By: PHP/8.4.27
```

Respuesta:

| Campo | Valor |
|---|---|
| `php` | `8.4.27` |
| `sapi` | `cgi-fcgi` |
| `zts` | `false` |
| `bits` | `64` |
| `curl` | `8.23.0` |
| `brotli` | `brotli/1.2.1` |
| `brotli_feature` | `true` |
| `openssl` | `OpenSSL 3.0.22` |
| `curl_cainfo` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |
| `openssl_cafile` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |

Extensiones confirmadas:

```text
FFI
redis
mongodb
herd
Zend OPcache
curl
openssl
mbstring
pdo_mysql
mysqli
zip
fileinfo
gd
intl
exif
bz2
gmp
pdo_pgsql
pdo_sqlite
pgsql
shmop
soap
sockets
sodium
sqlite3
```

## 7. Prueba TLS

Se ejecutó el PHP oficial con el INI aislado:

```powershell
& 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\php.exe' `
  -c '...\nginx-0.4.3\conf\php-isolated.ini' `
  'C:\Users\desoft\AppData\Local\Temp\opencode\tls_check.php'
```

Resultado:

```json
{
  "errno": 0,
  "error": "",
  "http_code": 200,
  "url": "https://www.php.net/downloads.php?os=windows",
  "ssl_verify_result": 0,
  "cainfo": "C:\\Users\\desoft\\.config\\herd\\config\\php\\cacert.pem",
  "cafile": "C:\\Users\\desoft\\.config\\herd\\config\\php\\cacert.pem"
}
```

Interpretación:

- La CA de Herd es aceptada por el PHP oficial.
- La verificación TLS no se desactiva.
- cURL oficial funciona contra un sitio HTTPS.

## 8. Logs

| Log | Resultado |
|---|---|
| `...\logs\nginx-err.log` | Vacío |
| `...\logs\php-err.log` | Vacío |
| `...\logs\nginx-err2.log` | Vacío |
| `...\logs\php-err2.log` | Vacío |

No se observaron errores de FastCGI, upstream, extensiones ni arranque.

## 9. Limpieza

Después de la prueba:

```text
8081: cerrado
9085: cerrado
```

No quedaron procesos de prueba escuchando.

No se detuvo ni reinició Herd. El entorno activo siguió funcionando.

## 10. Verificación del entorno activo posterior

Después de la prueba aislada:

```http
GET http://127.0.0.1/
HTTP/1.1 404 Not Found
Server: nginx/1.25.2
X-Powered-By: PHP/8.4.23
```

```http
GET http://127.0.0.1/ con Host: database.herd.test
HTTP/1.1 200 OK
Server: nginx/1.25.2
X-Powered-By: PHP/8.4.23
```

Hashes del runtime activo:

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `php.ini` | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `php.json` | `6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8` |

No hubo cambios en el runtime activo.

## 11. Evidencia generada

```text
C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3\conf\nginx.conf
C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3\conf\php-isolated.ini
C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3\html\index.php
C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3\logs\headers2.txt
C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3\logs\body2.json
C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3\logs\nginx-err2.log
C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3\logs\php-err2.log
C:\Users\desoft\AppData\Local\Temp\opencode\tls_check.php
```

El contenido temporal no contiene credenciales ni datos de la aplicación. No es un endpoint de producción.

## 12. Limitaciones

1. No es la configuración viva de Herd, es una copia temporal.
2. No se probó Adminer dentro del entorno aislado.
3. No se probaron conexiones reales a MySQL, Redis o MongoDB.
4. No se probó la regeneración de `php.ini` por Herd.
5. No se probó `php.json` 8.4.27/27.
6. No se probó el reinicio de Herd con el runtime nuevo.
7. No se probó el reemplazo atómico del directorio `php84`.
8. No se probó el rollback.

Estas limitaciones pertenecen a S0-B y a G2, no a la prueba aislada.

## 13. Decisión

| Pregunta | Respuesta |
|---|---|
| ¿Nginx 1.25.2 ejecutó PHP oficial 8.4.27-1? | **Sí** |
| ¿Carga las extensiones requeridas? | **Sí** |
| ¿Brotli es 1.2.1? | **Sí** |
| ¿La CA funciona? | **Sí** |
| ¿Hubo errores de Nginx/PHP? | **No** |
| ¿Se modificó Herd? | **No** |
| ¿Se modificó el runtime activo? | **No** |
| ¿Se puede cerrar G4? | **Parcialmente; PASS aislado, pendiente Herd** |

**Prueba aislada: PASS.** Es evidencia técnica fuerte de compatibilidad, pero no sustituye la validación final en Herd durante S0-B.
