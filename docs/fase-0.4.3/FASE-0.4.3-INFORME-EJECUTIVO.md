# Fase 0.4.3 — Informe ejecutivo

- Fecha: 2026-11-11
- Estado: **fase de preparación cerrada; S0-B no ejecutado; runtime activo sin cambios.**
- Clasificación final: **LISTO PARA AUTORIZAR RESPALDO Y PRUEBAS.**
- Condición: **no autoriza el reemplazo del runtime ni S0-B.**

## 1. Resumen

La Fase 0.4.3 preparó y validó técnicamente tres frentes:

1. **Integridad y procedencia del paquete oficial PHP 8.4.27-1.**
2. **Plan de backup y rollback del runtime PHP 8.4.23.**
3. **Compatibilidad Nginx 1.25.2 con el PHP oficial por FastCGI.**

Resultado:

- **G0 PASS CON OBSERVACIONES.** El ZIP oficial coincide con el hash publicado, el SBOM declara Brotli 1.2.1 y los binarios críticos son los esperados.
- **G1 PREPARADO / PENDIENTE.** El plan de backup está definido, pero no hay backup.
- **G2 PREPARADO / PENDIENTE.** El plan de rollback está definido, pero no se ensayó.
- **G3 PASS.** El runtime activo sigue en PHP 8.4.23 y no fue alterado.
- **G4 PASS AISLADO / PENDIENTE HERD.** Nginx 1.25.2 ejecutó el PHP oficial en un entorno temporal con HTTP 200; falta la validación dentro de Herd.

La fase no autoriza S0-B. Autoriza el siguiente paso: crear el backup y ensayar el rollback bajo una autorización independiente.

## 2. Hallazgos clave

| Hallazgo | Evidencia | Consecuencia |
|---|---|---|
| El ZIP oficial es correcto | SHA `DBAE...63AB7` coincide con `sha256sum.txt` y `releases.json` | G0 PASS |
| El SBOM declara Brotli 1.2.1 | CycloneDX y SPDX; cero 1.2.0 | Corrige CVE-2026-111497 |
| El binario es NTS x64 VS17 | PHP 8.4.27, API `20240924`, Zend `420240924` | Compatible con el runtime actual |
| Las dependencias PE son coherentes | `php_curl` → Brotli/OpenSSL/libssh2/nghttp2 | Sin DLL inesperadas |
| Nginx aislado ejecutó el oficial | HTTP 200, `X-Powered-By: PHP/8.4.27` | G4 aislado PASS |
| Brotli y cURL funcionan | cURL 8.23.0, Brotli 1.2.1 | Requisito de seguridad cubierto |
| La CA de Herd funciona | HTTPS 200, `ssl_verify_result=0` | Sin cambio de certificados |
| Las extensiones Herd cargan | FFI, redis, mongodb, herd, opcache | Compatibilidad funcional |
| No hay backup | `C:\Users\desoft\Backups` no existe | G1 pendiente |
| No hay rollback ensayado | Sin `rollback-test` | G2 pendiente |
| No se probó Herd con el oficial | Prueba aislada, no S0-B | G4 final pendiente |
| Los binarios no tienen Authenticode | Oficial y actual `NotSigned` | Observación de procedencia |

## 3. Lo que se hizo

- Revisión de la documentación de las fases 0.4, 0.4.1 y 0.4.2.
- Rehash local del ZIP oficial y contraste con dos fuentes publicadas.
- Verificación del SBOM CycloneDX/SPDX y de la versión de Brotli.
- Verificación de hashes de `php-cgi.exe`, `php.exe`, `php8.dll`, `brotlidec.dll` y `brotlicommon.dll`.
- Inspección de dependencias PE de los binarios oficiales y de las extensiones `curl` y `openssl`.
- Comparación con el runtime actual 8.4.23.
- Verificación de la firma Authenticode de los binarios oficiales y actuales.
- Ejecución del PHP oficial en staging con extensiones Herd.
- Prueba HTTP aislada Nginx 1.25.2 → PHP-CGI 8.4.27-1.
- Prueba de cURL, Brotli 1.2.1, OpenSSL 3.0.22 y CA de Herd.
- Verificación de que `php.ini`, `php.json`, Nginx y el runtime activo no cambiaron.
- Creación de los siete documentos de la fase.
- Actualización de la matriz G0–G4 y de los criterios C1–C20.

## 4. Lo que no se hizo

- No se ejecutó S0-A.
- No se ejecutó S0-B.
- No se reemplazó el runtime.
- No se modificó `php.ini`, `php.json`, `config.json`, `valet\config.json` ni Nginx.
- No se detuvo ni reinició Herd, Nginx o PHP-CGI.
- No se creó backup.
- No se ejecutó rollback.
- No se ensayó el rollback.
- No se creó `C:\Users\desoft\Backups`.
- No se actualizó Herd ni PHP.
- No se descargó la aplicación Herd.
- No se probó Herd con el runtime oficial.
- No se actualizó `php.json` a 8.4.27/27.
- No se ejecutaron C1–C20 en el runtime activo.
- No se probaron conexiones reales a MySQL, Redis o MongoDB.
- No se cambiaron PATH, Composer, Node, ACL, firewall, cuentas o servicios.
- No se crearon sitios ni se modificaron proyectos.
- No se expuso `phpinfo()` ni se dejó un endpoint público permanente.

## 5. Prueba aislada

| Elemento | Resultado |
|---|---|
| Nginx | 1.25.2 x86, mismo binario de Herd |
| PHP | Oficial 8.4.27-1, NTS x64 |
| Puerto Nginx | `127.0.0.1:8081` |
| Puerto PHP | `127.0.0.1:9085` |
| HTTP | **200** |
| Cabecera PHP | `X-Powered-By: PHP/8.4.27` |
| cURL | 8.23.0 |
| Brotli | 1.2.1 |
| OpenSSL | 3.0.22 |
| CA | Verificada |
| Extensiones | FFI, redis, mongodb, herd, opcache, etc. |
| Logs | Vacíos |
| Puertos tras prueba | Cerrados |
| Runtime activo | Sin cambios |

La prueba usó un INI clonado y una configuración Nginx temporal. No sustituye la validación final dentro de Herd.

## 6. Estado del entorno

| Elemento | Estado |
|---|---|
| Runtime web | PHP 8.4.23 |
| Brotli | 1.2.0 |
| `php.json` | 8.4.23 / 23 |
| `updateAvailable` | `true` |
| `autoUpdate` | `false` |
| Nginx | 1.25.2 x86 |
| Herd | 1.29.0 |
| Actualización Herd ofrecida | 2.1.1, no aplicada |
| Backup | No existe |
| Rollback | No ensayado |
| S0-B | No ejecutado |

## 7. Decisión

| Opción | Decisión |
|---|---|
| **S0-A — `herd php:update 8.4`** | **Rechazada**; instala Brotli 1.2.0 |
| **S0-B — reemplazo manual con oficial 8.4.27-1** | **No autorizada**; G1/G2 pendientes y G4 final pendiente |
| **S0-C — no ejecutar** | **Vigente** mientras no haya autorización |
| **Backup y pruebas** | **Listo para autorizar** |

La clasificación **LISTO PARA AUTORIZAR RESPALDO Y PRUEBAS** no significa “listo para S0-B”. Significa que la fase de preparación terminó y que el siguiente paso puede ser autorizado de forma separada.

## 8. Riesgo residual

| Riesgo | Nivel | Comentario |
|---|---|---|
| PHP2Shell en PHP web 8.4.23 | **Alto** | Se corrige con S0-B |
| Brotli 1.2.0 en PHP web | **Latente/medio** | Se corrige con S0-B |
| Sin backup real | **Alto** | G1 pendiente |
| Rollback no ensayado | **Alto** | G2 pendiente |
| Herd con oficial no probado | **Medio-alto** | G4 final pendiente |
| Herd puede regenerar `php.ini` | **Medio** | Verificación post-cambio |
| Herd puede revertir `php.json` | **Medio** | C14/C15 |
| Extensiones Herd no oficiales | **Medio** | Carga validada; procedencia externa |
| Binarios sin Authenticode | **Medio** | Hash y SBOM oficiales |
| Actualización Herd 2.1.1 | **Medio-alto** | Separada; no combinar |
| CLI, `C:\php` y Composer | **Medio** | Fuera de S0-B |

## 9. Próximos pasos

1. Mantener S0-C y `autoUpdate:false`.
2. No ejecutar `herd php:update 8.4`.
3. No actualizar Herd a 2.1.1 durante esta ventana.
4. Solicitar autorización escrita para crear el backup.
5. Ejecutar G1 con manifiesto y verificación.
6. Ensayar G2 con un backup real y medir RTO ≤ 15 minutos.
7. Solicitar autorización separada para S0-B.
8. En S0-B, repetir Nginx/Adminer con el runtime oficial.
9. Actualizar `php.json` a 8.4.27/27 y verificar `updateAvailable:false`.
10. Ejecutar C1–C20, revisar logs y aceptar o hacer rollback.

## 10. Documentos de la fase

| Documento | Contenido |
|---|---|
| `FASE-0.4.3-INTEGRIDAD-PAQUETE.md` | G0: procedencia, hashes, SBOM, PE y firma |
| `FASE-0.4.3-PLAN-BACKUP.md` | G1: alcance, destino, manifiesto, verificación y RTO |
| `FASE-0.4.3-PLAN-ROLLBACK.md` | G2: disparadores, bloqueos, restauración y verificación |
| `FASE-0.4.3-VALIDACION-NGINX.md` | G4: arquitectura, configuración y resultados |
| `FASE-0.4.3-PRUEBA-AISLADA.md` | Evidencia detallada de la prueba aislada |
| `FASE-0.4.3-MATRIZ-G0-G4.md` | Matriz de compuertas, C1–C20 y decisión |
| `FASE-0.4.3-INFORME-EJECUTIVO.md` | Este resumen |

## 11. Conclusión

El paquete oficial está verificado y el PHP oficial funcionó con Nginx en un entorno aislado. La operación sigue sin estar lista para producción porque no hay backup, no hay rollback ensayado y no se probó Herd con el runtime oficial.

**Clasificación final: LISTO PARA AUTORIZAR RESPALDO Y PRUEBAS.**

**No ejecutar S0-B hasta cerrar G1, G2 y la validación final de G4.**
