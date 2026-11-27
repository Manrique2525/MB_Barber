# Fase 0.4.3 — Validación Nginx

- Fecha: 2026-11-11
- Estado: **validación read-only del entorno actual y prueba aislada con el runtime oficial.**
- Resultado: **G4 PASS TÉCNICO AISLADO — PENDIENTE INTEGRACIÓN FINAL EN HERD.**
- No se modificó la configuración de Herd ni se reemplazó el runtime.

## 1. Objetivo

Determinar si Nginx 1.25.2 administrado por Herd puede ejecutar el runtime oficial PHP 8.4.27-1 NTS x64 mediante FastCGI, sin depender de la versión actual 8.4.23.

La validación cubre:

1. Arquitectura Nginx/PHP.
2. Configuración FastCGI actual.
3. Ruta HTTP real con el runtime actual.
4. Prueba aislada con el runtime oficial.
5. Extensiones, cURL, CA, Brotli y OPcache.
6. Limitaciones que quedan para S0-B.

## 2. Arquitectura observada

| Componente | Valor |
|---|---|
| Nginx | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe` |
| Versión | 1.25.2 |
| Arquitectura Nginx | 80x86, 32-bit |
| OpenSSL de Nginx | 3.0.10 |
| Configuración principal | `C:\Users\desoft\.config\herd\config\nginx\nginx.conf` |
| Servidor por defecto | `127.0.0.1:80` |
| FastCGI | `fastcgi_pass $herd_sock` |
| Destino de `$herd_sock` | `127.0.0.1:9084` |
| PHP-CGI actual | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe -b 127.0.0.1:9084` |
| Adminer | `database.herd.test` → `adminer/index.php` |
| `fastcgi_keep_conn` | No encontrado |
| Access log | `off` |
| Error log | `C:\Users\desoft\.config\herd\Log\nginx-error.log` |
| Workers actuales | 16, hijos del master Nginx |
| Usuario de Herd | `desoft` |

Nginx es x86 y PHP oficial es x64. Esto no es un problema de ABI porque la integración es FastCGI sobre TCP; Nginx no carga `php8.dll` en su propio proceso.

## 3. Configuración relevante

### 3.1 `herd.conf`

```nginx
server {
    listen 127.0.0.1:80 default_server;
    root /;
    location / {
        rewrite ^ "C:/Program Files/Herd/resources/app.asar.unpacked/resources/valet/server.php" last;
    }
    access_log off;
    error_log 'C:/Users/desoft/.config/herd/Log/nginx-error.log';
    location ~ [^/]\.php(/|$) {
        fastcgi_pass $herd_sock;
        fastcgi_param SCRIPT_FILENAME "C:/Program Files/Herd/resources/app.asar.unpacked/resources/valet/server.php";
        fastcgi_param PATH_INFO $fastcgi_path_info;
        fastcgi_buffer_size 512k;
        fastcgi_buffers 16 512k;
    }
}
```

La ruta raíz usa `server.php` como front controller. El 404 de la raíz es el comportamiento normal cuando no hay un sitio configurado.

### 3.2 `debug.conf`

```nginx
map "$xdebug_present" $herd_sock {
    default "127.0.0.1:9084";
    "~^debug$" "127.0.0.1:9084";
}
```

No hay un pool persistente de Nginx hacia PHP-CGI. La ausencia de `fastcgi_keep_conn` significa que una conexión FastCGI no se conserva entre solicitudes; aun así puede haber un 502 durante la ventana muerta de un reinicio.

### 3.3 `adminer.conf`

```nginx
server {
    listen 127.0.0.1:80;
    server_name database.herd.test;
    root /;
    location / {
        rewrite ^ "C:/Program Files/Herd/resources/app.asar.unpacked/resources/valet/adminer/index.php" last;
    }
    location ~ [^/]\.php(/|$) {
        fastcgi_pass $herd_sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME "C:/Program Files/Herd/resources/app.asar.unpacked/resources/valet/adminer/index.php";
    }
}
```

## 4. Prueba base con PHP 8.4.23

Se ejecutaron solicitudes GET locales, sin autenticación, sin guardar cookies y sin modificar archivos.

### 4.1 Ruta raíz

```powershell
curl.exe -sS -o NUL -D - --max-time 10 http://127.0.0.1/
```

Resultado:

```http
HTTP/1.1 404 Not Found
Server: nginx/1.25.2
Content-Type: text/html; charset=UTF-8
Transfer-Encoding: chunked
Connection: keep-alive
Vary: Accept-Encoding
X-Powered-By: PHP/8.4.23
```

Interpretación:

- 404 es esperado sin sitios.
- `Server: nginx/1.25.2` confirma el front-end.
- `X-Powered-By: PHP/8.4.23` demuestra que Nginx pasó la solicitud a PHP-CGI.

### 4.2 Adminer

```powershell
curl.exe -sS -o NUL -D - --max-time 10 -H "Host: database.herd.test" http://127.0.0.1/
```

Resultado:

```http
HTTP/1.1 200 OK
Server: nginx/1.25.2
Content-Type: text/html; charset=utf-8
X-Powered-By: PHP/8.4.23
Set-Cookie: adminer_sid=...; path=/; HttpOnly
Set-Cookie: adminer_key=...; path=/; HttpOnly; SameSite=lax
```

Interpretación:

- 200 y HTML de Adminer demuestran ejecución PHP real.
- Las cookies no se persistieron.
- No se inició sesión ni se modificó una base de datos.
- `database.herd.test` se resolvió con el encabezado `Host`, sin tocar `hosts`.

### 4.3 Logs y puertos

```text
127.0.0.1:80    Nginx
0.0.0.0:9001    Herd API (listening en ::)
127.0.0.1:9084  php-cgi padre
```

`nginx-error.log` estaba vacío después de la prueba base.

## 5. Prueba aislada con PHP oficial 8.4.27-1

### 5.1 Objetivo

Validar el mismo Nginx 1.25.2 contra `php-cgi.exe` oficial 8.4.27-1 sin tocar:

- procesos de Herd;
- puerto 80;
- puerto 9084;
- `php.ini` vivo;
- configuración Nginx de Herd;
- runtime `php84`.

### 5.2 Montaje

| Elemento | Valor |
|---|---|
| Nginx | El mismo binario de Herd, 1.25.2 x86 |
| Prefijo temporal | `C:\Users\desoft\AppData\Local\Temp\opencode\nginx-0.4.3` |
| Puerto Nginx | `127.0.0.1:8081` |
| PHP-CGI oficial | `C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-full\php-cgi.exe` |
| Puerto PHP-CGI | `127.0.0.1:9085` |
| Configuración FastCGI | Copia de `fastcgi_params` de Herd |
| Document root | `...\nginx-0.4.3\html` |
| Endpoint | `index.php` temporal, no público |
| INI | `php-isolated.ini`, clonado del runtime actual |

El INI aislado usa:

- `extension_dir` del paquete oficial;
- las mismas extensiones del `php.ini` actual;
- `php_redis`, `php_mongodb`, `php_herd` desde Herd;
- OPcache;
- `curl.cainfo` y `openssl.cafile` apuntando al `cacert.pem` de Herd.

No se modificó el `php.ini` vivo.

### 5.3 Resultado HTTP

```http
HTTP/1.1 200 OK
Server: nginx/1.25.2
Content-Type: application/json
Transfer-Encoding: chunked
Connection: keep-alive
X-Powered-By: PHP/8.4.27
```

Respuesta del endpoint:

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
| `curl.cainfo` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |
| `openssl.cafile` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` |
| `ffi` | Cargado |
| `redis` | Cargado |
| `mongodb` | Cargado |
| `herd` | Cargado |
| `Zend OPcache` | Cargado |

### 5.4 Prueba TLS

Se ejecutó una petición HTTPS con el PHP oficial y el `cacert.pem` de Herd:

```text
URL efectiva: https://www.php.net/downloads.php?os=windows
HTTP: 200
errno: 0
ssl_verify_result: 0
```

Esto demuestra que cURL y OpenSSL del paquete oficial funcionan con la CA existente.

### 5.5 Logs y limpieza

- `nginx-err.log`: vacío.
- `php-err.log`: vacío.
- Después de terminar la prueba, los puertos 8081 y 9085 quedaron cerrados.
- No se detuvo ni reinició Herd.
- No se tocó el runtime activo.
- El endpoint temporal no es público y no debe promoverse a producción.

## 6. Interpretación técnica

| Pregunta | Resultado |
|---|---|
| ¿Nginx x86 puede hablar con PHP x64? | **Sí; FastCGI TCP** |
| ¿Nginx carga DLL de PHP? | **No** |
| ¿Hay problema de ABI por arquitectura? | **No** |
| ¿Funciona `fastcgi_pass` con el oficial? | **Sí** |
| ¿Funciona el oficial con extensiones Herd? | **Sí** |
| ¿Funciona cURL con Brotli 1.2.1? | **Sí** |
| ¿Funciona la CA de Herd? | **Sí** |
| ¿Hay errores de Nginx/PHP en la prueba? | **No** |
| ¿Se validó la configuración Herd real? | **No; pendiente S0-B** |

La prueba aislada demuestra compatibilidad binaria y de protocolo. No demuestra que Herd, al arrancar, no regenere `php.ini`, no cambie `php.json` o no reinicie PHP durante el reemplazo. Eso solo se puede validar en S0-B.

## 7. Diferencia entre prueba aislada y S0-B

| Aspecto | Prueba aislada | S0-B |
|---|---|---|
| Nginx | Mismo binario, prefijo temporal | Herd, puerto 80 |
| PHP | Oficial 8.4.27-1 | Oficial 8.4.27-1 en `php84` |
| INI | Clonado | `php.ini` vivo, posiblemente regenerado |
| Extensiones | Oficiales + Herd | Las mismas |
| Adminer | No ejecutado | Debe devolver 200 |
| Metadata | No modificada | `php.json` debe quedar 8.4.27/27 |
| Herd | No involucrado | Involucrado |
| Riesgo | Aislado | Operativo |

## 8. Pendientes para cerrar G4 en S0-B

1. Detener Herd y confirmar que no quedan `php-cgi.exe`.
2. Intercambiar el runtime de forma atómica.
3. Iniciar Herd.
4. Confirmar 9084 y 80 escuchando.
5. Repetir la prueba de ruta raíz: 404, no 502/500.
6. Repetir Adminer: 200.
7. Confirmar `X-Powered-By: PHP/8.4.27`.
8. Ejecutar `php-cgi -v` y `curl_version()` desde el runtime instalado.
9. Verificar extensiones, CA y Brotli.
10. Verificar `php.json` 8.4.27/27 y `updateAvailable:false`.
11. Revisar `nginx-error.log` y `main.log`.
12. Confirmar que Herd no revirtió archivos.

## 9. Disparadores de aborto

- Nginx devuelve 502, 500 o conexión rechazada.
- No aparece `X-Powered-By: PHP/8.4.27`.
- Adminer no devuelve 200.
- `php-cgi.exe` no escucha en 9084.
- `php-cgi -v` no reporta 8.4.27.
- Brotli no reporta 1.2.1.
- Falla una extensión obligatoria.
- Falla la verificación de CA.
- `php.json` no queda en 8.4.27/27.
- Herd regenera o revierte archivos.
- Logs muestran errores nuevos.

Ante cualquiera, ejecutar el plan de rollback.

## 10. Decisión

| Pregunta | Respuesta |
|---|---|
| ¿Nginx actual funciona con 8.4.23? | **Sí** |
| ¿Nginx 1.25.2 funciona con el oficial 8.4.27-1 en aislado? | **Sí** |
| ¿Se probó la configuración Herd real con el oficial? | **No** |
| ¿Se cerró G4 por completo? | **No; PASS aislado, pendiente Herd** |
| ¿Se modificó Nginx? | **No** |
| ¿Se reemplazó PHP? | **No** |

**G4: PASS TÉCNICO AISLADO.** La compatibilidad Nginx/PHP oficial está demostrada fuera de producción. La validación final en Herd queda para S0-B y no se puede declarar sin ejecutar el reemplazo.
