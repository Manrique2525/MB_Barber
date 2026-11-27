# Fase 0.4.2 — Informe ejecutivo

- Fecha: 2026-11-11
- Estado: **investigación cerrada; S0-B no ejecutado; runtime activo sin cambios.**
- Clasificación final: **NO LISTO PARA AUTORIZACIÓN.**
- Recomendación sin autorización: **S0-C**, no ejecutar S0-A ni S0-B.

## 1. Resumen

Fase 0.4.2 revisó las compuertas G0–G4 con evidencia nueva, sin confiar solo en los informes de 0.4.1. El resultado es claro:

- El paquete oficial PHP `8.4.27-1` está **verificado y es correcto**: G3 PASS.
- El rollback **no está listo**: no existe backup, manifiesto ni ensayo en seco. G2 PENDING.
- La autorización **no existe**: G0 PENDING.
- El preflight formal **no se ejecutó**: G1 PENDING.
- La prueba Nginx con el runtime oficial **no se ejecutó**: G4 PENDING.

Por tanto, S0-B sigue siendo técnicamente viable, pero **no está autorizado ni operativamente listo**.

## 2. Hallazgos clave

| Hallazgo | Evidencia | Consecuencia |
|---|---|---|
| El ZIP oficial es correcto | SHA `DBAE...63AB7`; SBOM `brotli@1.2.1`; DLLs coincidentes | G3 PASS |
| El paquete Herd 8.4.27 sigue con Brotli 1.2.0 | SHA `93BD...5236`; SBOM `brotli@1.2.0` | S0-A sigue rechazada |
| El oficial 8.4.27-1 ejecuta Brotli 1.2.1 | `curl=8.23.0 brotli/1.2.1` en staging | Único artefacto válido para S0-B |
| No hay backup | `C:\Users\desoft\Backups\Herd` no existe | G2 no se cumple |
| No hay rollback ensayado | Sin `rollback-test`, sin manifiesto | G2 no se cumple |
| El runtime actual tiene 75 archivos / 89.36 MB | Medición read-only | Base para backup |
| PHP-CGI sigue bloqueando el runtime | Padre `16984` + 4 hijos con `php8.dll`, Brotli | Hay que detener Herd antes de reemplazar |
| Nginx no bloquea PHP | Nginx no carga DLL de PHP | El reemplazo es posible con Nginx detenido o activo |
| Nginx usa FastCGI TCP | `fastcgi_pass $herd_sock` → `127.0.0.1:9084` | Nginx x86 puede hablar con PHP x64 |
| No hay `fastcgi_keep_conn` | Búsqueda en configuración | No hay pool FastCGI persistente que invalidar |
| La ruta Nginx actual funciona | 404 con `X-Powered-By: PHP/8.4.23`; Adminer 200 | Base validada; falta runtime oficial |
| `updateAvailable:true` es PHP 8.4.27 de Herd | API `herdphp.com/api/php-update/8.4/win/23` | No resuelve Brotli; no usar |
| Herd ofrece actualización de app a 2.1.1 | API `windows/update?version=1.29.0` | Cambio mayor separado; no combinar |
| El auto-update sigue desactivado | `config.json: autoUpdate:false` | Mitigación correcta |

## 3. Lo que se hizo

- Relectura de los documentos de Fase 0.4 y 0.4.1.
- Rehash independiente del ZIP oficial y del ZIP Herd.
- Verificación del SBOM CycloneDX/SPDX dentro del ZIP oficial.
- Verificación de hashes de `php-cgi.exe`, `php.exe`, `php8.dll`, Brotli y comparación con Herd.
- Ejecución del PHP oficial en staging con el `php.ini` actual y extensiones Herd.
- Verificación de `curl_version()`: oficial 1.2.1; actual/Herd 1.2.0.
- Captura de procesos, módulos cargados, puertos y hashes del runtime activo.
- Prueba HTTP local Nginx → PHP-CGI con 8.4.23:
  - ruta raíz: 404 esperado con `X-Powered-By`;
  - Adminer: 200 con HTML real.
- Revisión de configuración Nginx/FastCGI y ausencia de `fastcgi_keep_conn`.
- Consulta read-only de los endpoints de actualización de PHP y de la app Herd.
- Verificación de que no existe backup ni rollback.
- Creación de los seis documentos de Fase 0.4.2.

## 4. Lo que no se hizo

- No se ejecutó S0-A ni S0-B.
- No se reemplazó el runtime.
- No se modificó `php.ini`, `php.json`, `config.json`, `valet\config.json` ni Nginx.
- No se detuvo ni reinició Herd, Nginx o PHP-CGI.
- No se creó backup ni se ejecutó rollback.
- No se actualizó Herd ni PHP.
- No se descargó la aplicación Herd.
- No se probó Nginx con el runtime oficial.
- No se actualizó `php.json` a 8.4.27/27.
- No se ejecutaron C1–C20 en el runtime activo.
- No se probaron conexiones reales a MySQL/Redis/MongoDB.
- No se cambiaron PATH, Composer, Node, ACL, firewall, cuentas o servicios.
- No se crearon sitios ni se modificaron proyectos.

## 5. Decisión

| Opción | Decisión |
|---|---|
| **S0-A** — `herd php:update 8.4` | **Rechazada**; Brotli 1.2.0 |
| **S0-B** — reemplazo manual con oficial `8.4.27-1` | **NO LISTO PARA AUTORIZACIÓN**; G0/G1/G2/G4 abiertas |
| **S0-C** — no ejecutar y esperar paquete Herd corregido | **Recomendada sin autorización** |

S0-B no pasa a “listo” por tener G3 PASS. La seguridad del paquete no sustituye la autorización, el backup, el rollback ni la prueba oficial.

## 6. Riesgo residual

| Riesgo | Nivel | Comentario |
|---|---|---|
| PHP2Shell en PHP web 8.4.23 | **Alto** | Se corrige con S0-B |
| Brotli 1.2.0 en PHP web | **Latente/medio** | Se corrige con S0-B |
| Rollback no ensayado | **Alto** | Bloquea autorización |
| Nginx con oficial no probado | **Medio-alto** | Bloquea autorización |
| CLI, `C:\php` y Composer vulnerables | **Medio** | Fuera de S0-B |
| Herd puede regenerar `php.ini` o metadata | **Medio** | Mitigación y verificación post-cambio |
| Actualización Herd 2.1.1 | **Medio-alto** | Separada; no combinar |

## 7. Próximos pasos

1. Mantener S0-C y `autoUpdate:false`.
2. No ejecutar `herd php:update 8.4` ni actualizar Herd durante S0-B.
3. Si el aprobador elige S0-B:
   - cerrar G0 con aprobación escrita;
   - ejecutar G1 y firmar GO;
   - crear G2, manifiesto y ensayo de rollback;
   - asignar ventana y observador;
   - ejecutar S0-B y repetir la prueba Nginx con 8.4.27-1;
   - actualizar `php.json` a 8.4.27/27;
   - ejecutar C1–C20 y firmar aceptación o rollback.
4. Si no hay autorización, mantener S0-C y documentar el riesgo aceptado.
5. Abrir una fase separada para CLI, `C:\php` y Composer.
6. Si se actualiza Herd a 2.1.1, hacerlo en una ventana separada y revalidar hashes, PHP, Nginx y configuración.

## 8. Documentos de la fase

| Documento | Contenido |
|---|---|
| `FASE-0.4.2-CIERRE-G0-G4.md` | Estado de las cinco compuertas |
| `FASE-0.4.2-VALIDACION-ROLLBACK.md` | Backup, bloqueos, procedimiento y RTO |
| `FASE-0.4.2-PRUEBA-NGINX.md` | Prueba base y plan con runtime oficial |
| `FASE-0.4.2-ANALISIS-UPDATE-HERD.md` | `updateAvailable`, catálogo y actualización de app |
| `FASE-0.4.2-MATRIZ-AUTORIZACION.md` | Matriz G0–G4 y C1–C20 |
| `FASE-0.4.2-INFORME-EJECUTIVO.md` | Este resumen |

## 9. Conclusión

**NO LISTO PARA AUTORIZACIÓN.** El paquete oficial está aprobado; la operación no. No ejecutar S0-B hasta cerrar G0, G1, G2 y G4.
