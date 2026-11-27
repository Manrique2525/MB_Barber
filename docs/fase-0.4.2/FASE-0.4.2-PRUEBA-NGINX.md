# Fase 0.4.2 — Prueba Nginx/PHP-CGI

- Fecha: 2026-11-11
- Estado: **prueba base con PHP 8.4.23 ejecutada; prueba con el runtime oficial 8.4.27-1 PENDIENTE.**
- Resultado base: **Nginx → PHP-CGI funciona con el runtime actual.**
- Este documento no autoriza el reemplazo.

## 1. Objetivo

Demostrar que una solicitud HTTP real atraviesa:

```text
cliente -> Nginx 1.25.2 (127.0.0.1:80) -> FastCGI TCP -> php-cgi 8.4.x (127.0.0.1:9084) -> PHP
```

La prueba debe repetirse con el runtime oficial `8.4.27-1` dentro de la ventana de S0-B.

## 2. Arquitectura observada

| Componente | Dato |
|---|---|
| Nginx | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe` |
| Versión | 1.25.2, compilado para 80x86 (32-bit), OpenSSL 3.0.10 |
| Configuración | `C:\Users\desoft\.config\herd\config\nginx\nginx.conf` |
| Servidor por defecto | `127.0.0.1:80`, `root /`, rewrite a `server.php` |
| FastCGI | `fastcgi_pass $herd_sock` |
| Destino de `$herd_sock` | `127.0.0.1:9084` desde `config\pro\nginx\debug.conf` |
| PHP-CGI | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe -b 127.0.0.1:9084` |
| Adminer | `server_name database.herd.test`, root lógico a `adminer/index.php` |
| `fastcgi_keep_conn` | No se encontró en las configuraciones revisadas |
| Access log | `access_log off` |
| Error log | `C:\Users\desoft\.config\herd\Log\nginx-error.log`, 0 bytes |
| Workers actuales | 16, hijos de Nginx master `16800` |

Nginx es x86 y PHP oficial es x64, pero eso no es un problema de ABI: la integración es FastCGI sobre TCP, no carga de DLL en el mismo proceso.

## 3. Prueba base ejecutada

Se ejecutaron solicitudes GET locales, sin autenticación, sin guardar cookies y sin modificar archivos.

### 3.1 Ruta raíz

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

- El 404 es esperado: no hay un sitio en la ruta raíz.
- `X-Powered-By: PHP/8.4.23` demuestra que Nginx pasó la solicitud a PHP-CGI.
- `Server: nginx/1.25.2` confirma el front-end.

### 3.2 Adminer

```powershell
curl.exe -sS -o NUL -D - --max-time 10 -H "Host: database.herd.test" http://127.0.0.1/
```

Resultado:

```http
HTTP/1.1 200 OK
Server: nginx/1.25.2
Content-Type: text/html; charset=utf-8
Transfer-Encoding: chunked
Connection: keep-alive
Vary: Accept-Encoding
X-Powered-By: PHP/8.4.23
Set-Cookie: adminer_sid=...; path=/; HttpOnly
Set-Cookie: adminer_key=...; path=/; HttpOnly; SameSite=lax
Cache-Control: no-cache
X-Frame-Options: deny
X-Content-Type-Options: nosniff
```

Interpretación:

- HTTP 200 y HTML de Adminer demuestran una ejecución PHP real a través de Nginx.
- Las cookies no se persistieron; no se inició sesión ni se modificó una base de datos.
- `database.herd.test` se resolvió con el encabezado `Host`, sin tocar el archivo `hosts`.

### 3.3 Puertos

```text
127.0.0.1:80    nginx workers
0.0.0.0:9001    Herd API (listening en ::)
127.0.0.1:9084  php-cgi padre 16984
```

## 4. Prueba requerida con el runtime oficial

No se ejecutó porque implicaría reemplazar el runtime activo. Debe hacerse en la ventana de S0-B.

### 4.1 Precondiciones

- G0, G1 y G2 cerradas.
- Runtime oficial `8.4.27-1` verificado por hash.
- Backup verificado y rollback ensayado.
- Herd detenido antes del intercambio.
- Nginx puede permanecer detenido o reiniciarse con Herd; no se debe editar su configuración.

### 4.2 Secuencia

1. Detener Herd y confirmar que no quedan `php-cgi.exe`.
2. Intercambiar el runtime de forma atómica.
3. Iniciar Herd.
4. Esperar a que escuche `127.0.0.1:9084`.
5. Ejecutar:

```powershell
curl.exe -sS -o NUL -D - --max-time 10 http://127.0.0.1/
curl.exe -sS -o NUL -D - --max-time 10 -H "Host: database.herd.test" http://127.0.0.1/
```

6. Confirmar en las cabeceras `X-Powered-By: PHP/8.4.27`.
7. Confirmar que la segunda solicitud devuelve HTTP 200 y HTML de Adminer.
8. Confirmar que la primera devuelve 404, no 502/500.
9. Ejecutar una comprobación PHP real desde el runtime:

```powershell
& 'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe' -v
& 'C:\Users\desoft\.config\herd\bin\php84\php.exe' `
  'C:\Users\desoft\AppData\Local\Temp\opencode\curl_version_check.php'
```

Esperado:

```text
PHP 8.4.27 (cgi-fcgi) ... (NTS Visual C++ 2022 x64)
curl=8.23.0 brotli=brotli/1.2.1 brotli_feature=yes
```

10. Revisar `nginx-error.log` y `main.log`; no debe haber errores nuevos de FastCGI, upstream o arranque.

### 4.3 Criterios de aceptación de la prueba

| Criterio | Esperado |
|---|---|
| Nginx activo | `Server: nginx/1.25.2` |
| PHP activo | `X-Powered-By: PHP/8.4.27` |
| Ruta raíz | 404, no 502/500 |
| Adminer | 200, HTML real |
| Puerto 9084 | Escuchando |
| `php-cgi -v` | 8.4.27 |
| Brotli | 1.2.1 por `curl_version()` |
| Logs | Sin errores nuevos |
| Configuración Nginx | Sin cambios de S0-B |

## 5. Disparadores de aborto y rollback

- Nginx devuelve 502, 500 o conexión rechazada.
- No aparece `X-Powered-By: PHP/8.4.27`.
- Adminer no devuelve 200.
- `php-cgi.exe` no escucha en 9084.
- `php-cgi -v` no reporta 8.4.27.
- `curl_version()` no reporta Brotli 1.2.1.
- Aparecen errores nuevos en Nginx o Herd.
- Herd revierte el runtime o `php.json`.

Ante cualquiera, ejecutar el rollback de `FASE-0.4.2-VALIDACION-ROLLBACK.md`.

## 6. Notas

- El 404 de la ruta raíz es parte del comportamiento normal de Herd sin sitios; no debe confundirse con fallo.
- La prueba Adminer usa PHP real, pero no prueba conexión a MySQL. Eso se valida aparte en C1–C20.
- `fastcgi_keep_conn` no está activo; no hay un pool persistente de Nginx hacia PHP-CGI que pueda quedar obsoleto tras un reinicio. Aun así, Nginx puede devolver 502 durante la ventana muerta.
- La configuración de Nginx se copia/regenera al iniciar Herd. No editar `nginx.conf`, `herd.conf` ni `debug.conf` durante S0-B.

## 7. Conclusión

| Prueba | Estado |
|---|---|
| Nginx + PHP 8.4.23 actual | **PASS** |
| Nginx + PHP oficial 8.4.27-1 | **PENDIENTE** |

La ruta HTTP está demostrada con el runtime actual. **G4 no se cierra** hasta repetirla con el runtime oficial.
