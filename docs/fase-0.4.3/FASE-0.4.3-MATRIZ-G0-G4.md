# Fase 0.4.3 — Matriz G0–G4

- Fecha: 2026-11-11
- Estado: **fase de preparación; S0-B no ejecutado.**
- Clasificación final: **LISTO PARA AUTORIZAR RESPALDO Y PRUEBAS.**
- Condición: **no autoriza el reemplazo del runtime ni S0-B.**
- Regla: G1 y G2 no se consideran PASS hasta ejecutarse y verificarse.

## 1. Compuertas de la fase

| Compuerta | Definición 0.4.3 | Estado | Evidencia | Qué falta |
|---|---|---|---|---|
| **G0 — Integridad y procedencia** | Paquete oficial correcto, hash publicado, SBOM, arquitectura y dependencias | **PASS CON OBSERVACIONES** | ZIP, `sha256sum.txt`, `releases.json`, SBOM, hashes, PE imports, staging y prueba aislada | Nada crítico; ver observaciones |
| **G1 — Respaldo** | Backup completo, manifiesto, verificación y restaurabilidad | **PREPARADO / PENDIENTE** | Plan, inventario, líneas base, destino y criterios definidos; no hay backup | Autorización, ejecución, manifiesto y verificación |
| **G2 — Rollback** | Procedimiento de restauración probado con RTO ≤ 15 min | **PREPARADO / PENDIENTE** | Plan, bloqueos, secuencia, verificación y escenarios definidos; no hay ensayo | Backup real, ensayo controlado y medición de RTO |
| **G3 — Evidencia** | Mantener la línea base y no alterar el entorno | **PASS** | Hashes del runtime sin cambios; pruebas aisladas; logs vacíos | Mantener evidencia y no repetir pruebas innecesarias |
| **G4 — Compatibilidad Nginx** | Nginx 1.25.2 ejecuta PHP oficial 8.4.27-1 por FastCGI | **PASS AISLADO / PENDIENTE HERD** | Prueba aislada HTTP 200 con `X-Powered-By: PHP/8.4.27`; TLS, Brotli y extensiones OK | Validación final con Herd durante S0-B |

## 2. Evidencia que sostiene G0

| Criterio | Estado | Evidencia |
|---|---|---|
| Hash publicado del ZIP | **PASS** | `dbae154a...63ab7` coincide |
| SBOM CycloneDX | **PASS** | `brotli@1.2.1` |
| SBOM SPDX | **PASS** | `brotli@1.2.1` |
| `php-cgi.exe` oficial | **PASS** | `2ABF2039...6B393` |
| `php.exe` oficial | **PASS** | `69F59F1E...5991E` |
| `php8.dll` oficial | **PASS** | `D3AB8A38...87661` |
| `brotlidec.dll` oficial | **PASS** | `3FF24884...D386F` |
| `brotlicommon.dll` oficial | **PASS** | `F9B7155A...5293F` |
| Arquitectura | **PASS** | NTS, x64, Visual C++ 2022, VS17 |
| Dependencias PE | **PASS** | `php-cgi` → `php8`; cURL → Brotli/OpenSSL/libssh2/nghttp2 |
| Extensiones Herd | **PASS con observación** | `redis`, `mongodb`, `herd` cargan; no son oficiales |
| Firma Authenticode | **OBSERVACIÓN** | Oficial y actual `NotSigned` |
| Ejecución staging | **PASS** | PHP 8.4.27, cURL 8.23.0, Brotli 1.2.1, OpenSSL 3.0.22 |
| HTTPS con CA | **PASS** | HTTP 200, `ssl_verify_result=0` |

## 3. Evidencia que sostiene G1

| Criterio | Estado | Nota |
|---|---|---|
| Inventario del runtime | **PASS** | 75 archivos, 93.702.481 bytes |
| Inventario de configuración | **PASS** | 12 archivos, 205.776 bytes |
| Destino definido | **PASS** | `C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>` |
| Regla de no sobrescritura | **PASS** | Destino nuevo y vacío |
| Manifiesto SHA-256 | **DEFINIDO** | Se genera al ejecutar |
| Backup creado | **PENDIENTE** | No existe |
| Backup verificado | **PENDIENTE** | No ejecutado |
| `C:\Users\desoft\Backups` | **AUSENTE** | Debe crearse solo con autorización |

## 4. Evidencia que sostiene G2

| Criterio | Estado | Nota |
|---|---|---|
| Disparadores | **PASS** | Documentados |
| Procesos bloqueantes | **PASS** | PHP-CGI carga `php8.dll`, Brotli y extensiones |
| Secuencia de detención | **PASS** | Herd y árbol de procesos |
| Preservación del fallido | **PASS** | `php84.failed-s0b-<timestamp>` |
| Restauración preparada | **PASS** | Copia temporal y verificación previa al intercambio |
| Verificación posterior | **PASS** | PHP 8.4.23, Brotli 1.2.0, 404/200, `php.json` |
| RTO | **DEFINIDO** | ≤ 15 minutos |
| Ensayo real | **PENDIENTE** | No ejecutado |
| `rollback-test` | **AUSENTE** | No creado |

## 5. Evidencia que sostiene G4

| Criterio | Estado | Nota |
|---|---|---|
| Nginx 1.25.2 x86 | **PASS** | Mismo binario de Herd |
| FastCGI TCP | **PASS** | `$herd_sock` → `127.0.0.1:9084` |
| Sin `fastcgi_keep_conn` | **PASS** | No hay pool persistente |
| Nginx actual + PHP 8.4.23 | **PASS** | Raíz 404; Adminer 200 |
| Nginx aislado + oficial 8.4.27-1 | **PASS** | HTTP 200; `X-Powered-By: PHP/8.4.27` |
| Extensiones | **PASS** | FFI, redis, mongodb, herd, opcache, etc. |
| cURL/Brotli | **PASS** | 8.23.0 / 1.2.1 |
| CA | **PASS** | HTTPS 200, verificación 0 |
| Logs | **PASS** | Sin errores nuevos |
| Herd real con oficial | **PENDIENTE** | Requiere S0-B |

## 6. Criterios C1–C20

| # | Criterio | Estado | Nota |
|---|---|---|---|
| C1 | ZIP oficial con hash correcto | **PASS** | Hash publicado coincide |
| C2 | SBOM declara Brotli 1.2.1 | **PASS** | CycloneDX y SPDX |
| C3 | `brotlidec.dll` oficial | **PASS en paquete** | Aún no instalado |
| C4 | `brotlicommon.dll` oficial | **PASS en paquete** | Aún no instalado |
| C5 | `php-cgi.exe` oficial | **PASS en paquete** | Aún no instalado |
| C6 | `php8.dll` oficial | **PASS en paquete** | Aún no instalado |
| C7 | `php-cgi -v` = 8.4.27 | **PASS staging/aislado** | Falta runtime activo |
| C8 | `php-cgi` carga el INI | **PASS staging/aislado** | Falta INI vivo |
| C9 | Directivas del `php.ini` | **PASS staging/aislado** | INI clonado |
| C10 | Extensiones Herd/base | **PASS staging/aislado** | Incluye FFI |
| C11 | CA de cURL/OpenSSL | **PASS** | HTTPS verificado |
| C12 | OPcache | **PASS** | Cargado |
| C13 | Nginx/PHP-CGI HTTP 200 | **PASS aislado / PENDING Herd** | Falta S0-B |
| C14 | `updateAvailable:false` | **PENDING** | Hoy `true` |
| C15 | `php.json` 8.4.27/27 | **PENDING** | Hoy 8.4.23/23 |
| C16 | CLI efectivo 8.4.23 | **PASS actual / PENDING post** | No debe cambiar |
| C17 | PATH y Composer | **PASS actual / PENDING post** | No deben cambiar |
| C18 | Logs sin errores nuevos | **PASS base / PENDING post** | Revisar tras S0-B |
| C19 | Backup y manifiesto | **PENDING** | No existen |
| C20 | Rollback ensayado | **PENDING** | No ejecutado |

## 7. Clasificación final

| Pregunta | Respuesta |
|---|---|
| ¿G0 está cerrado? | **Sí, con observaciones** |
| ¿G1 está cerrado? | **No; plan preparado** |
| ¿G2 está cerrado? | **No; plan preparado** |
| ¿G3 se mantiene? | **Sí** |
| ¿G4 está cerrado? | **No; PASS aislado, pendiente Herd** |
| ¿Se puede autorizar S0-B? | **No** |
| ¿Se puede autorizar respaldo y pruebas? | **Sí** |
| ¿Clasificación final? | **LISTO PARA AUTORIZAR RESPALDO Y PRUEBAS** |

La clasificación significa:

1. La documentación de backup, rollback y Nginx está preparada.
2. G0 está demostrado.
3. La prueba aislada de Nginx/PHP oficial pasó.
4. Todavía no hay backup real.
5. Todavía no hay rollback ensayado.
6. Todavía no se probó Herd con el runtime oficial.
7. **No se autoriza reemplazar el runtime.**

## 8. Condiciones para pasar a “LISTO PARA S0-B”

1. Autorización escrita para crear el backup.
2. Ejecutar G1 y verificar manifiesto.
3. Ensayar G2 y medir RTO ≤ 15 minutos.
4. Autorización escrita para S0-B.
5. Ventana, responsable y observador definidos.
6. Repetir la prueba Nginx con el runtime oficial dentro de Herd.
7. Actualizar `php.json` a 8.4.27/27 de forma atómica.
8. Verificar `updateAvailable:false`.
9. Ejecutar C1–C20 en el runtime activo.
10. Confirmar que Herd no revierte archivos.
11. Revisar logs y aceptar o ejecutar rollback.

## 9. Riesgos abiertos

| Riesgo | Nivel | Estado |
|---|---|---|
| PHP2Shell en PHP web 8.4.23 | **Alto** | Abierto; S0-B lo corrige |
| Brotli 1.2.0 en PHP web | **Latente/medio** | Abierto; S0-B lo corrige |
| Sin backup real | **Alto** | G1 pendiente |
| Rollback no ensayado | **Alto** | G2 pendiente |
| Herd con oficial no probado | **Medio-alto** | G4 pendiente final |
| Herd puede regenerar `php.ini` | **Medio** | Mitigación y verificación post |
| Herd puede revertir `php.json` | **Medio** | Verificación C14/C15 |
| Extensiones Herd no oficiales | **Medio** | Carga validada; procedencia externa |
| Binarios sin Authenticode | **Medio** | Hash publicado y SBOM |
| Actualización Herd 2.1.1 | **Medio-alto** | Fuera de alcance; no combinar |
| CLI, `C:\php` y Composer | **Medio** | Fuera de S0-B |

## 10. Decisión

**LISTO PARA AUTORIZAR RESPALDO Y PRUEBAS.** La fase de preparación está completa en su alcance read-only: G0 verificado, G1/G2 documentados, G3 mantenido y G4 validado en aislado.

**NO LISTO PARA S0-B.** No hay backup, no hay rollback ensayado y no se probó Herd con el runtime oficial. La autorización de respaldo y pruebas no equivale a autorización de reemplazo.
