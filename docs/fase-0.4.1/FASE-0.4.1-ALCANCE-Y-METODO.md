# Fase 0.4.1 — Alcance y método de verificación

- Fecha: 2026-11-11
- Estado: **investigación de solo lectura cerrada; S0-B no ejecutado.**
- Resultado: **S0-B es técnicamente viable con condiciones**, pero sigue sin autorización y sin prueba end-to-end.
- Este documento no autoriza cambios ni sustituye las compuertas G0–G4 de Fase 0.4.

## 1. Propósito

Cerrar las dudas que quedaron abiertas en Fase 0.4:

1. Determinar si `php.ini` fue alterado de forma desconocida o si Herd lo regenera.
2. Caracterizar la exposición real a `CVE-2026-111497` en este entorno.
3. Verificar si el PHP oficial `8.4.27-1` es compatible con el `php.ini`, las extensiones Herd y Nginx/PHP-CGI.
4. Reclasificar S0-B con evidencia técnica reproducible.
5. Mantener el runtime, el CLI, PATH, Composer, servicios y proyectos sin cambios.

## 2. Alcance

### Incluido

- Lectura de los siete documentos de `docs\fase-0.4`.
- Inspección de hashes, fechas, contenido y diferencias de `php.ini`.
- Inspección de los paquetes Herd y oficial en `%TEMP%\opencode`.
- Análisis de imports PE de los binarios PHP y de Brotli.
- Ejecución controlada de los paquetes extraídos en `%TEMP%`, sin instalarlos.
- Prueba de compatibilidad del runtime oficial con el `php.ini` actual y las extensiones Herd.
- Revisión de la exposición a Brotli en Adminer, `server.php`, `dump-loader.php` y `dump.phar`.
- Consulta de fuentes públicas sobre `CVE-2026-111497`.

### Excluido

- Reemplazar, renombrar o borrar el runtime `C:\Users\desoft\.config\herd\bin\php84`.
- Editar `php.ini`, `php.json`, `config.json` o `valet\config.json`.
- Detener o reiniciar Herd, Nginx, PHP-CGI o HerdHelper.
- Ejecutar `herd php:update`, `herd php:install` o `herd use`.
- Cambiar PATH, variables de entorno, Composer, Node, ACL, firewall, cuentas o servicios.
- Crear sitios, modificar proyectos, bases de datos o `.env`.
- Ejecutar pruebas de explotación, fuzzing o solicitudes externas desde PHP.
- Probar el rollback sobre el runtime activo.

## 3. Preguntas de investigación

| # | Pregunta | Respuesta |
|---|---|---|
| Q1 | ¿`php.ini` contiene cambios desconocidos? | No. Coincide con la plantilla oficial `php.ini-development` más ajustes identificables de Herd. |
| Q2 | ¿Herd reescribe `php.ini` al iniciar? | Sí, hay evidencia de reescritura en el arranque del 2026-11-11 07:35:58. |
| Q3 | ¿La reescritura introduce contenido malicioso o inseguro? | No se encontró contenido desconocido; sí conserva valores de desarrollo (`display_errors=On`, `expose_php=On`). |
| Q4 | ¿El PHP web actual decodifica Brotli 1.2.0? | Sí. `curl_version()` reporta `brotli/1.2.0`. |
| Q5 | ¿Hay una ruta alcanzable de Brotli en el código servido actualmente? | No se identificó una ruta con entrada de atacante. Adminer y `server.php` no usan cURL/Guzzle; `dump.phar` usa cURL contra localhost y no se identificó una ruta de descompresión de respuestas externas. |
| Q6 | ¿El oficial `8.4.27-1` funciona con el `php.ini` y las extensiones actuales? | Sí, en staging: carga el `php.ini`, las extensiones Herd, OPcache y Brotli 1.2.1. |
| Q7 | ¿S0-B es seguro y reproducible? | Es técnicamente viable, pero sigue condicionado por la falta de soporte de Herd, la ausencia de prueba end-to-end y el rollback no ensayado en el entorno activo. |
| Q8 | ¿S0-B elimina todo el riesgo? | No. Solo corrige el PHP web. El CLI efectivo `C:\Users\User\...\php.exe` sigue en 8.4.23 y queda fuera de alcance. |

## 4. Método

1. **Relectura de Fase 0.4.** Se usaron los siete documentos como línea base y criterios de aceptación.
2. **Verificación de integridad.** Se comparó `php.ini` contra `php.ini-development` y `php.ini-production` del ZIP oficial, con `git diff --no-index`.
3. **Verificación de fechas.** Se compararon `CreationTime`, `LastWriteTime` y hashes del runtime, además del log de Herd.
4. **Análisis PE.** Se escribió un lector de imports PE en Node.js para listar dependencias de `php-cgi.exe`, `php.exe`, `php8.dll`, `php_curl.dll`, `brotlidec.dll` y `brotlicommon.dll`.
5. **Prueba de staging.** Se extrajo el ZIP oficial completo en `%TEMP%\opencode\php-8.4.27-1-full` y se ejecutó su `php-cgi.exe` con el `php.ini` actual y `extension_dir` oficial. No se instaló ni se copió al runtime.
6. **Prueba del paquete Herd.** Se extrajo `php84-win-20261021.zip` y se ejecutó su `php-cgi.exe` para confirmar la versión real de Brotli.
7. **Revisión de exposición.** Se inspeccionaron Adminer, `server.php`, `dump-loader.php` y `dump.phar` en busca de cURL, Guzzle, `CURLOPT_ENCODING` y descompresión.
8. **Investigación pública.** Se consultaron el blog de Tenable, el aviso de GitHub, Ubuntu CVE y la nota de CISA KEV sobre `CVE-2026-111497`.

## 5. Entorno observado

| Elemento | Valor |
|---|---|
| Herd | 1.29.0 |
| PHP web | 8.4.23 CGI-FCGI, NTS, VC++ 2022 x64 |
| Ruta web | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` |
| PHP-CGI | `127.0.0.1:9084` |
| Nginx | `127.0.0.1:80` |
| CLI efectivo | `C:\Users\User\.config\herd\bin\php84\php.exe` 8.4.23 |
| Composer | `C:\composer\composer.bat` 2.10.2 |
| `php.ini` | `...\php84\php.ini`, 71.294 bytes, SHA-256 `ED0F...E81C` |
| `php.json` | `installed_8.4: 8.4.23`, `installed_internal_8.4: 23` |
| `autoUpdate` | `false` |
| Sitios en `C:\Users\desoft\Herd` | Ninguno; directorio vacío |
| Código PHP del proyecto | Ninguno; solo `docs` |

## 6. Evidencia principal

- El `php.ini` actual es la plantilla oficial `php.ini-development` (SHA-256 `0A2EA0...7E8A4F`) más ajustes de Herd. No se encontraron líneas desconocidas.
- Herd reescribió `php.ini` a las `2026-11-11 07:35:58`; los binarios y DLL conservan sus fechas del `2026-07-16`.
- El runtime 8.4.23 reporta `curl 8.21.0`, `brotli/1.2.0`, `OpenSSL/3.0.21`.
- El paquete de Herd 8.4.27 reporta `curl 8.23.0`, `brotli/1.2.0`, `OpenSSL/3.0.22`.
- El oficial `8.4.27-1` reporta `curl 8.23.0`, `brotli/1.2.1`, `OpenSSL/3.0.22`.
- El oficial `8.4.27-1` cargó, en staging, `redis`, `mongodb`, `herd`, `curl`, `openssl`, `mbstring`, `pdo_mysql`, `zip` y OPcache con el `php.ini` actual.
- `CVE-2026-111497` está en CISA KEV desde el 2026-10-27 y tiene PoC público; afecta a Brotli 1.0.3–1.2.0 y se corrige en 1.2.1.
- No se identificó una ruta actual de descompresión Brotli controlada por un atacante en el código servido, pero el riesgo es latente porque `curl` está cargado y cualquier aplicación futura podría habilitar `CURLOPT_ENCODING`.

## 7. Limitaciones

- No se ejecutó S0-B ni se reemplazó el runtime.
- No se probó Nginx + PHP-CGI con el runtime oficial en el puerto 9084.
- No se probó el rollback en el entorno activo.
- No se probó una conexión real a MySQL, Redis o MongoDB desde el runtime oficial.
- No se probó un soak test ni una ventana de observación.
- No se puede demostrar que Herd preserve ediciones manuales futuras de `php.ini`; solo se verificó el contenido actual.
- No se auditó el código de Herd más allá de las cadenas y la lógica observable.
- No se analizó la explotabilidad práctica de PHP2Shell en este entorno.

## 8. Resultado

**S0-B queda clasificado como APTO CON CONDICIONES.** La compatibilidad técnica está demostrada en staging, pero la ejecución sigue prohibida hasta cumplir G0–G4, ensayar el rollback y aceptar que Herd no soporta el reemplazo.

La recomendación sin autorización sigue siendo **S0-C: diferir**, manteniendo `autoUpdate: false` y sin ejecutar `herd php:update 8.4`.

## 9. Entregables de Fase 0.4.1

| Documento | Contenido |
|---|---|
| `FASE-0.4.1-ALCANCE-Y-METODO.md` | Este documento |
| `FASE-0.4.1-PHP-INI-INTEGRIDAD.md` | Integridad y regeneración de `php.ini` |
| `FASE-0.4.1-CVE-2026-111497-Y-EXPOSICION.md` | CVE, rutas de ataque y exposición actual |
| `FASE-0.4.1-COMPATIBILIDAD-S0-B.md` | Pruebas de compatibilidad del runtime oficial |
| `FASE-0.4.1-EVALUACION-S0-B.md` | Decisión, condiciones y riesgos |
| `FASE-0.4.1-INFORME-EJECUTIVO.md` | Resumen y recomendación |
