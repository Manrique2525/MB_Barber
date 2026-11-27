# Fase 0.4.4 - Matriz G0-G4

- Fecha: 2026-11-12
- Estado: **fase ejecutada; S0-B no ejecutado.**
- Clasificación final: **LISTO CON OBSERVACIONES.**
- Condición: **no autoriza el reemplazo del runtime ni S0-B.**
- Regla: G2 no se considera rollback activo probado; solo dry-run.

## 1. Compuertas

| Compuerta | Definición 0.4.4 | Estado | Evidencia | Falta |
|---|---|---|---|---|
| **G0 - Integridad y procedencia** | Paquete oficial correcto, hash, arquitectura y dependencias | **PASS CON OBSERVACIONES** | ZIP oficial, SHA-256, SBOM, hashes, PE imports, prueba aislada | Binarios `NotSigned`; observación de procedencia |
| **G1 - Respaldo** | Backup completo, manifiesto, verificación y restaurabilidad | **PASS** | 91 archivos, 91/91 hashes, staging 91/91, solo lectura | Nada crítico |
| **G2 - Rollback** | Procedimiento documentado, dry-run y restauración en staging | **PASS DRY-RUN** | `restore-map.csv`, staging verificado, bloqueos documentados | Rollback activo no ejecutado ni probado |
| **G3 - Evidencia e integridad** | No alterar el entorno y conservar línea base | **PASS** | Activo vs backup 0; hashes Herd/CLI/Nginx; logs; puertos | Mantener evidencia |
| **G4 - Compatibilidad Nginx** | Nginx 1.25.2 ejecuta PHP 8.4.27-1 por FastCGI | **PASS AISLADO / PENDIENTE HERD** | HTTP 200, `X-Powered-By: PHP/8.4.27`, TLS, Brotli, extensiones | Validación final en Herd durante S0-B |

## 2. Evidencia de G0

| Criterio | Estado | Evidencia |
|---|---|---|
| ZIP oficial | **PASS** | `php-8.4.27-1-nts-Win32-vs17-x64.zip` |
| SHA-256 del ZIP | **PASS** | `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| `php-cgi.exe` oficial | **PASS** | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` oficial | **PASS** | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` oficial | **PASS** | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| Arquitectura | **PASS** | NTS, x64, Visual C++ 2022, VS17 |
| Brotli oficial | **PASS** | 1.2.1 |
| SBOM | **PASS** | CycloneDX/SPDX con 1.2.1 |
| Authenticode | **OBSERVACIÓN** | Oficial y actual `NotSigned` |

## 3. Evidencia de G1

| Criterio | Estado | Evidencia |
|---|---|---|
| Destino nuevo | **PASS** | `...\fase-0.4.4\20261112-090726` |
| Sin sobrescritura | **PASS** | Carpeta no existía |
| Runtime | **PASS** | 75 archivos, 93.702.481 bytes |
| Configuración | **PASS** | 12 archivos, 205.776 bytes |
| DLL externas | **PASS** | 3 archivos |
| Auxiliar | **PASS** | `openssl.cnf` |
| Total | **PASS** | 91 archivos, 96.941.967 bytes |
| Manifiesto | **PASS** | 91 filas |
| Hashes | **PASS** | 91/91 |
| Fechas | **PASS** | 91/91 |
| Solo lectura | **PASS** | 91/91 |
| Errores | **PASS** | 0 |
| Staging | **PASS** | 91/91 restaurados y verificados |

## 4. Evidencia de G2

| Criterio | Estado | Nota |
|---|---|---|
| Mapa de destinos | **PASS** | 91 filas |
| Dry-run documental | **PASS** | Orden y comandos documentados |
| Restauración en staging | **PASS** | 91/91 hashes |
| Bloqueos identificados | **PASS** | Binarios cargados en 5 `php-cgi` |
| Reemplazo en caliente | **NO INTENTADO** | Requiere detener Herd |
| Rollback activo | **NO EJECUTADO** | Fuera de alcance |
| RTO medido | **NO** | Solo se puede medir en un rollback activo |

## 5. Evidencia de G3

| Criterio | Estado | Evidencia |
|---|---|---|
| PHP activo | **PASS** | 8.4.23, CGI/FastCGI, NTS x64 |
| `php.ini` | **PASS** | Ruta cargada correcta |
| `php.json` | **PASS** | 8.4.23 / 23 |
| `config.json` | **PASS** | `autoUpdate=False`, `activeVersion=8.4` |
| Herd | **PASS** | 1.29.0, hash sin cambios |
| CLI | **PASS** | 8.4.23 |
| Composer | **PASS** | 2.10.2 |
| Nginx | **PASS** | 1.25.2, hash sin cambios |
| Activo vs backup | **PASS** | 0 diferencias |
| Puertos de prueba | **PASS** | 8082/9086 cerrados |
| Puertos activos | **PASS** | 80/9001/9084 activos |
| Sitios/proyectos | **PASS** | Sin cambios |
| Logs Nginx | **PASS** | 0 bytes |
| Servicios | **PASS** | No se detuvieron ni reiniciaron |

## 6. Evidencia de G4

| Criterio | Estado | Evidencia |
|---|---|---|
| Nginx 1.25.2 + PHP 8.4.27-1 | **PASS** | HTTP 200 |
| FastCGI | **PASS** | `cgi-fcgi` |
| Cabecera | **PASS** | `X-Powered-By: PHP/8.4.27` |
| NTS x64 | **PASS** | `zts=false`, `bits=64` |
| cURL | **PASS** | 8.23.0 |
| Brotli | **PASS** | `brotli/1.2.1` |
| OpenSSL | **PASS** | 3.0.22 |
| CA de Herd | **PASS** | `ssl_verify_result=0` |
| Extensiones Herd | **PASS** | herd, redis, mongodb, opcache |
| Errores | **PASS** | Sin errores |
| Integración Herd | **PENDIENTE** | Corresponde a S0-B |

## 7. Criterios de cierre

| Criterio | Estado |
|---|---|
| C1. Backup nuevo, sin sobrescritura | **PASS** |
| C2. Manifiesto completo | **PASS** |
| C3. 91/91 hashes | **PASS** |
| C4. Fechas y tamaños | **PASS** |
| C5. Estructura preservada | **PASS** |
| C6. DLL externas incluidas | **PASS** |
| C7. CA incluida | **PASS** |
| C8. Backup protegido | **PASS** |
| C9. Restauración en staging | **PASS** |
| C10. Rollback documentado | **PASS** |
| C11. Rollback activo no ejecutado | **PASS** |
| C12. Prueba aislada independiente | **PASS** |
| C13. HTTP/FastCGI | **PASS** |
| C14. TLS/CA | **PASS** |
| C15. Brotli 1.2.1 | **PASS** |
| C16. Extensiones Herd | **PASS** |
| C17. Sin errores de prueba | **PASS** |
| C18. Puertos de prueba cerrados | **PASS** |
| C19. Activo sin cambios | **PASS** |
| C20. S0-B no ejecutado | **PASS** |

## 8. Pendientes antes de S0-B

1. Autorización escrita para detener Herd.
2. Autorización para reemplazar el runtime activo.
3. Ventana de mantenimiento.
4. Snapshot pre-rollback independiente.
5. Validación final dentro de Herd.
6. Prueba de rollback activo si se autoriza.
7. Medición de RTO.
8. Criterios de aborto y responsables.

## 9. Clasificación final

**LISTO CON OBSERVACIONES.**

La fase está lista para **solicitar** una autorización S0-B independiente. No está autorizada para ejecutar S0-B ni para sustituir el runtime.

Observaciones principales:

- Rollback activo no probado.
- Binarios cargados; el reemplazo requiere detener Herd.
- Binarios `NotSigned`.
- Aviso de actualización de PHP disponible, no instalado.
- Integración Herd pendiente.
- Primer arnés de prueba agotó tiempo; la repetición limpia pasó.
