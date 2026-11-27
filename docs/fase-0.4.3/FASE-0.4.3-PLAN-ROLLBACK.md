# Fase 0.4.3 — Plan de rollback

- Fecha: 2026-11-11
- Estado: **plan preparado; rollback NO ejecutado ni ensayado.**
- Resultado: **G2 PREPARADO — PENDIENTE DE ENSAYO.**
- Este documento no detiene servicios ni restaura archivos.

## 1. Objetivo

Definir un rollback operable desde el runtime oficial PHP 8.4.27-1 hacia el runtime actual PHP 8.4.23, usando un backup verificado, preservando evidencia y con un RTO ≤ 15 minutos.

El rollback debe devolver el entorno a:

```text
PHP 8.4.23
Brotli 1.2.0
php.json 8.4.23 / 23
Nginx 1.25.2 administrado por Herd
Ruta raíz 404 esperada
Adminer 200 con X-Powered-By: PHP/8.4.23
```

## 2. Precondiciones

- G0 cerrado.
- G1 ejecutado y verificado.
- Backup íntegro y manifiesto disponible.
- Autorización escrita para el rollback o para el ensayo.
- Ventana de mantenimiento.
- Acceso al usuario `desoft` y permisos de administrador si hacen falta.
- Herd cerrado o autorización para cerrarlo.
- No hay actualización de Herd ni de PHP en curso.
- Se conoce el directorio de backup exacto.
- No se ha borrado el runtime fallido.

Sin backup verificado, G2 no puede ejecutarse. El estado actual no cumple esa precondición.

## 3. Disparadores de rollback

Ejecutar rollback si ocurre cualquiera de estos eventos:

| Evento | Umbral |
|---|---|
| PHP no arranca | `php-cgi.exe` no escucha en 9084 |
| Versión incorrecta | `php-cgi -v` no reporta 8.4.27 |
| Brotli incorrecto | `curl_version()` no reporta `brotli/1.2.1` |
| Extensión faltante | Fallan `redis`, `mongodb`, `herd`, `curl`, `openssl` u OPcache |
| Nginx devuelve error | 500, 502 o conexión rechazada |
| Adminer no responde | No devuelve HTTP 200 |
| Cabecera incorrecta | No aparece `X-Powered-By: PHP/8.4.27` |
| CA inválida | HTTPS falla con verificación de certificado |
| Metadata inconsistente | `php.json` no queda en 8.4.27 / 27 |
| Herd revierte archivos | Herd restaura 8.4.23, cambia `php.ini` o borra DLL |
| Logs con errores nuevos | Errores de FastCGI, upstream, arranque o extensiones |
| Hash inesperado | Un archivo crítico no coincide con el paquete aprobado |
| Pérdida de servicio | Herd no inicia o no responde tras el cambio |

Ante un disparador, no continuar “probando”. Declarar rollback, preservar evidencia y ejecutar este plan.

## 4. Estado actual que será reemplazado

| Elemento | Valor actual |
|---|---|
| Runtime | `C:\Users\desoft\.config\herd\bin\php84` |
| PHP | 8.4.23 |
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `php.ini` | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `php.json` | `6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8` |
| Brotli | 1.2.0 |
| Configuración | `C:\Users\desoft\.config\herd\config` |

El rollback debe devolver exactamente estos valores, salvo cambios de fecha/hora en logs.

## 5. Bloqueos y procesos

Los procesos actuales son dinámicos; los PIDs siguientes son solo una foto:

```text
Herd.exe              11368
HerdHelper.exe         5688
php-cgi.exe           16984 (padre)
  php-cgi.exe         17160
  php-cgi.exe         17168
  php-cgi.exe         17188
  php-cgi.exe         17204
nginx.exe             16800 (master)
  nginx.exe           workers
```

Archivos que PHP-CGI mantiene cargados y que pueden impedir el reemplazo:

```text
php-cgi.exe
php8.dll
brotlidec.dll
brotlicommon.dll
libcrypto-3-x64.dll
libssl-3-x64.dll
libsodium.dll
libsqlite3.dll
libssh2.dll
nghttp2.dll
icu*.dll
ext\php_*.dll
```

Nginx no carga DLL de PHP. La integración es FastCGI sobre TCP, por lo que Nginx puede detenerse con Herd sin bloquear `php8.dll`.

No se debe intentar sobrescribir DLL con PHP-CGI activo. El resultado esperado sería “archivo en uso” y un rollback incompleto.

## 6. Recursos de restauración

El rollback usa:

```text
<backup>\runtime-php84\
<backup>\config\
<backup>\external-deps\
<backup>\manifest.sha256
<backup>\backup.json
```

Verificar antes de empezar:

1. El backup existe.
2. El manifiesto existe.
3. Los hashes críticos coinciden.
4. El backup fue creado antes del cambio.
5. El backup no está en uso por otro proceso.
6. Hay espacio libre suficiente.

## 7. Secuencia de rollback

### 7.1 Declaración y evidencia

1. Declarar el rollback y detener nuevas pruebas.
2. Registrar hora de inicio.
3. Capturar:

   ```text
   php-cgi -v
   php.exe -v
   php -m
   curl_version()
   hashes de archivos críticos
   procesos y puertos
   HTTP raíz y Adminer
   nginx-error.log
   main.log
   ```

4. Guardar la evidencia en una carpeta `rollback-evidence-<timestamp>`.
5. No borrar logs ni archivos fallidos.

### 7.2 Detención de Herd

1. Cerrar Herd desde su interfaz.
2. Esperar a que termine el árbol de procesos.
3. Verificar que no queden:

   ```text
   Herd.exe
   HerdHelper.exe
   php-cgi.exe
   nginx.exe
   ```

4. Confirmar que 80, 9001 y 9084 no están escuchando.
5. Si quedan procesos, documentar y usar el mecanismo autorizado para terminar el árbol de Herd.
6. No cerrar procesos ajenos a Herd.

### 7.3 Preservación del estado fallido

1. Renombrar el runtime fallido:

   ```text
   C:\Users\desoft\.config\herd\bin\php84
   →
   C:\Users\desoft\.config\herd\bin\php84.failed-s0b-<timestamp>
   ```

2. No eliminarlo.
3. Copiar la configuración actual a:

   ```text
   C:\Users\desoft\.config\herd\config.failed-s0b-<timestamp>
   ```

4. No sobrescribir el backup.
5. Si el renombrado falla, no forzar; investigar bloqueos.

### 7.4 Restauración preparada

1. Copiar el runtime del backup a un directorio temporal en el mismo volumen:

   ```text
   C:\Users\desoft\.config\herd\bin\php84.restore-<timestamp>
   ```

2. Copiar la configuración del backup a:

   ```text
   C:\Users\desoft\.config\herd\config.restore-<timestamp>
   ```

3. Verificar el manifiesto y los hashes críticos sobre las copias restauradas.
4. No mover nada al nombre definitivo hasta que la verificación pase.

### 7.5 Intercambio

1. Mover `php84.restore-<timestamp>` a:

   ```text
   C:\Users\desoft\.config\herd\bin\php84
   ```

2. Restaurar la configuración desde `config.restore-<timestamp>` a:

   ```text
   C:\Users\desoft\.config\herd\config
   ```

3. Restaurar las DLL externas solo si su hash cambió; si no cambiaron, dejarlas intactas.
4. Verificar que `php.ini` y `php.json` restaurados son los de la línea base.
5. No editar `php.ini` manualmente salvo que la restauración haya fallado y exista autorización específica.

### 7.6 Arranque

1. Iniciar Herd.
2. Esperar a que PHP-CGI escuche en `127.0.0.1:9084`.
3. Esperar a que Nginx escuche en `127.0.0.1:80`.
4. No ejecutar actualizaciones.
5. No abrir sitios que puedan modificar configuración.

### 7.7 Verificación

Ejecutar:

```powershell
& 'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe' -v
& 'C:\Users\desoft\.config\herd\bin\php84\php.exe' `
  'C:\Users\desoft\AppData\Local\Temp\opencode\curl_version_check.php'
curl.exe -sS -o NUL -D - --max-time 10 http://127.0.0.1/
curl.exe -sS -o NUL -D - --max-time 10 -H "Host: database.herd.test" http://127.0.0.1/
```

Esperado:

```text
PHP 8.4.23 (cgi-fcgi) ... NTS ... x64
curl=8.21.0 brotli=brotli/1.2.0 brotli_feature=yes
HTTP 404 en la ruta raíz
HTTP 200 en Adminer
X-Powered-By: PHP/8.4.23
```

Además:

| Comprobación | Esperado |
|---|---|
| `php-cgi.exe` hash | `16999D2E...826909` |
| `php8.dll` hash | `ED94A24E...038671` |
| `php.ini` hash | `ED0FA920...BCE81C` |
| `php.json` hash | `6EDFECFA...4360DF8` |
| `php.json` contenido | `8.4.23` / `23` |
| Brotli | `1.2.0` |
| Puerto 9084 | Escuchando |
| Puerto 80 | Escuchando |
| Nginx | `nginx/1.25.2` |
| Adminer | 200 |
| Logs | Sin errores nuevos |
| Configuración | Sin cambios posteriores de S0-B |

### 7.8 Cierre

1. Registrar hora de finalización.
2. Calcular RTO real.
3. Guardar evidencia de rollback.
4. Mantener `php84.failed-s0b-<timestamp>` para análisis.
5. No borrar el backup.
6. Declarar G2 PASS solo si la verificación completa pasa.
7. Si falla, no repetir a ciegas; restaurar desde el backup inmutable o escalar.

## 8. Criterios de aceptación de G2

| Criterio | Esperado |
|---|---|
| Se preservó el runtime fallido | **Sí** |
| Se preservó la configuración fallida | **Sí** |
| Se restauró el runtime completo | **Sí** |
| Se restauró la configuración | **Sí** |
| `php-cgi -v` | 8.4.23 |
| Brotli | 1.2.0 |
| `php.json` | 8.4.23 / 23 |
| Nginx | 1.25.2 |
| Ruta raíz | 404 |
| Adminer | 200 |
| Logs | Sin errores nuevos |
| Hashes | Coinciden con línea base |
| RTO | ≤ 15 minutos |
| Evidencia | Guardada |

## 9. Escenarios de fallo

| Escenario | Acción |
|---|---|
| Archivo bloqueado | Verificar que no queden `php-cgi`; no forzar copia |
| Herd no se detiene | Documentar; usar cierre autorizado del árbol |
| Restauración con hash incorrecto | Rechazar; repetir desde backup |
| Herd regenera `php.ini` | Comparar con backup; restaurar de nuevo con Herd detenido |
| Herd revierte `php.json` | Detener Herd; restaurar metadata; verificar |
| Nginx 502 persistente | Verificar 9084, procesos y logs; reiniciar Herd una vez |
| Faltan extensiones | Verificar DLL externas y `php.ini` |
| Fallo de CA | Verificar `cacert.pem` restaurado |
| Disco lleno | Abortar; liberar espacio; no dejar estado parcial |
| Rollback no funciona | Restaurar desde copia inmutable y escalar; no continuar S0-B |

## 10. RTO y RPO

| Métrica | Valor |
|---|---|
| RPO | 0 para el estado respaldado |
| RTO objetivo | ≤ 15 minutos |
| Tiempo de detección | ≤ 5 minutos |
| Tiempo de restauración | ≤ 8 minutos |
| Tiempo de verificación | ≤ 5 minutos |
| Ventana de rollback | ≤ 30 minutos |

## 11. Estado de la compuerta

| Pregunta | Respuesta |
|---|---|
| ¿El procedimiento está definido? | **Sí** |
| ¿Existe backup? | **No** |
| ¿Se ensayó el rollback? | **No** |
| ¿Se creó `rollback-test`? | **No** |
| ¿G2 está cerrado? | **No; PREPARADO / PENDIENTE DE ENSAYO** |

G2 no se puede declarar PASS hasta ejecutar un ensayo controlado con backup verificado y medir el RTO. El ensayo requiere autorización independiente.
