# Fase 0.4.2 — Matriz de autorización

- Fecha: 2026-11-11
- Estado: **S0-B no ejecutado.**
- Clasificación final: **NO LISTO PARA AUTORIZACIÓN.**
- Regla: un solo requisito obligatorio abierto impide autorizar.

## 1. Matriz de compuertas

| Compuerta | Estado | Evidencia nueva | Qué falta |
|---|---|---|---|
| **G0 — Autorización** | **PENDING** | No hay aprobación escrita | Aprobador, alcance, aceptación de no soporte Herd y excepción del `php.exe` incidental |
| **G1 — Preflight** | **PENDING** | Línea base técnica capturada; no hay GO formal | Preflight completo y firma GO inmediatamente antes de la ventana |
| **G2 — Backup y rollback** | **PENDING** | Ruta de backup ausente; rollback diseñado y no ensayado | Backup, manifiesto, verificación y ensayo en seco con RTO ≤ 15 min |
| **G3 — Paquete oficial** | **PASS** | Rehash, SBOM y DLLs verificados de forma independiente | Nada |
| **G4 — Ventana y aceptación** | **PENDING** | Nginx/PHP-CGI actual PASS; runtime oficial no probado | Ventana, responsable, observador, prueba oficial, `php.json` y C1–C20 |

## 2. Evidencia que sostiene G3 PASS

| Criterio | Estado | Evidencia |
|---|---|---|
| ZIP oficial | **PASS** | SHA-256 `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| SBOM CycloneDX | **PASS** | `extras/sbom/php.cdx.json`: `brotli@1.2.1`; 0 menciones de `brotli@1.2.0` |
| SBOM SPDX | **PASS** | `brotli@1.2.1` |
| `php-cgi.exe` | **PASS en paquete** | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` | **PASS en paquete** | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` | **PASS en paquete** | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` | **PASS en paquete** | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` | **PASS en paquete** | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |
| Ejecución staging | **PASS** | PHP 8.4.27, `curl=8.23.0`, `brotli/1.2.1`, extensiones Herd cargan |

## 3. Criterios C1–C20

| # | Criterio | Estado | Nota |
|---|---|---|---|
| C1 | ZIP oficial con hash correcto | **PASS** | Rehash independiente |
| C2 | SBOM declara Brotli 1.2.1 | **PASS** | CycloneDX y SPDX |
| C3 | `brotlidec.dll` oficial | **PASS en paquete** | Instalado aún no |
| C4 | `brotlicommon.dll` oficial | **PASS en paquete** | Instalado aún no |
| C5 | `php-cgi.exe` oficial | **PASS en paquete** | Instalado aún no |
| C6 | `php8.dll` oficial | **PASS en paquete** | Instalado aún no |
| C7 | `php-cgi -v` = 8.4.27 | **PASS en staging** | Falta runtime activo |
| C8 | `php-cgi` carga `php84\php.ini` | **PASS en staging** | Falta runtime activo |
| C9 | Directivas de `php.ini` | **PASS en staging** | CA, extensiones, OPcache |
| C10 | Extensiones Herd/base | **PASS en staging** | `redis`, `mongodb`, `herd`, etc. |
| C11 | CA de cURL/OpenSSL | **PASS en staging** | `cacert.pem` |
| C12 | OPcache | **PASS en staging** | `enable=1`, `enable_cli=0` |
| C13 | Nginx/PHP-CGI HTTP 200 | **PASS base actual / PENDING oficial** | Hoy 8.4.23; falta 8.4.27 |
| C14 | `updateAvailable:false` | **PENDING** | Hoy `true` |
| C15 | `php.json` 8.4.27/27 | **PENDING** | Hoy 8.4.23/23 |
| C16 | CLI efectivo 8.4.23 | **PASS actual / PENDING post** | No debe cambiar |
| C17 | PATH y Composer | **PASS actual / PENDING post** | No deben cambiar |
| C18 | Logs sin errores nuevos | **PASS base / PENDING post** | Nginx vacío; revisar tras cambio |
| C19 | Backup y manifiesto | **PENDING** | No existen |
| C20 | Rollback ensayado | **PENDING** | No ejecutado |

## 4. Prueba Nginx

| Prueba | Estado | Evidencia |
|---|---|---|
| Nginx + PHP 8.4.23, ruta raíz | **PASS** | HTTP 404, `Server: nginx/1.25.2`, `X-Powered-By: PHP/8.4.23` |
| Nginx + PHP 8.4.23, Adminer | **PASS** | HTTP 200, HTML de Adminer, `X-Powered-By: PHP/8.4.23` |
| Nginx + PHP 8.4.27-1, ruta raíz | **PENDING** | No ejecutada |
| Nginx + PHP 8.4.27-1, Adminer | **PENDING** | No ejecutada |

El 404 de la ruta raíz es normal sin sitios. No es un fallo.

## 5. Riesgos abiertos

| Riesgo | Nivel | Estado |
|---|---|---|
| PHP2Shell en PHP web 8.4.23 | **Alto** | Abierto; S0-B lo corrige |
| Brotli 1.2.0 en PHP web | **Latente/medio** | Abierto; S0-B lo corrige |
| Herd no soporta el reemplazo | **Medio-alto** | Abierto; excepción G0 |
| Rollback no ensayado | **Alto** | Abierto; G2 |
| Nginx con runtime oficial no probado | **Medio-alto** | Abierto; G4 |
| Herd puede regenerar `php.ini` | **Medio** | Mitigación documentada |
| Herd puede ofrecer actualización con Brotli 1.2.0 | **Alto** | Mitigado con `autoUpdate:false`; no ejecutar `php:update` |
| Actualización de Herd a 2.1.1 | **Medio-alto** | Fuera de alcance; no combinar |
| CLI, `C:\php` y Composer vulnerables | **Medio** | Fuera de S0-B |

## 6. Decisión

| Pregunta | Respuesta |
|---|---|
| ¿G3 está cerrada? | **Sí** |
| ¿G0 está cerrada? | **No** |
| ¿G1 está cerrada? | **No** |
| ¿G2 está cerrada? | **No** |
| ¿G4 está cerrada? | **No** |
| ¿Se puede autorizar S0-B? | **No** |
| ¿Clasificación final? | **NO LISTO PARA AUTORIZACIÓN** |
| ¿Recomendación sin autorización? | **S0-C**; no ejecutar S0-A ni S0-B |

## 7. Condiciones para pasar a LISTO CON CONDICIONES

1. **G0:** aprobación escrita, alcance web-only, aceptación de no soporte Herd y excepción del `php.exe` incidental.
2. **G1:** preflight completo con GO firmado.
3. **G2:** backup verificado, manifiesto y ensayo de rollback en seco con RTO ≤ 15 minutos.
4. **G4:** ventana, responsable, observador, prueba Nginx con runtime oficial y C1–C20.
5. **C14/C15:** `php.json` actualizado a 8.4.27/27 y no revertido por Herd.
6. **C16/C17:** CLI, PATH y Composer sin cambios.
7. **C18:** logs sin errores nuevos.

## 8. Firma

| Rol | Nombre | Fecha | Decisión |
|---|---|---|---|
| Responsable técnico | | | |
| Aprobador | | | |
| Observador | | | |

- [ ] **AUTORIZADO CON CONDICIONES**
- [ ] **NO AUTORIZADO** — mantener S0-C
- [ ] **RECHAZADO** — no ejecutar S0-B
