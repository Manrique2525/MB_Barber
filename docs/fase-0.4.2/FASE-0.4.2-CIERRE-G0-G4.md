# Fase 0.4.2 — Cierre de compuertas G0–G4

- Fecha: 2026-11-11
- Estado: **investigación cerrada; S0-B no ejecutado; runtime activo sin cambios.**
- Clasificación: **NO LISTO PARA AUTORIZACIÓN.**
- Motivo: G0, G1, G2 y G4 siguen abiertas. G3 sí queda aprobada con evidencia independiente.
- Este documento no autoriza S0-B.

## 1. Regla de cierre

S0-B no puede autorizarse por partes. La regla es:

> Las cinco compuertas G0–G4 deben estar cerradas con evidencia reproducible. Una compuerta PASS no compensa otra PENDING.

G3 ya está aprobada. Eso demuestra que el paquete oficial es correcto, pero no que la operación sea autorizable.

## 2. Matriz de compuertas

| Compuerta | Estado | Evidencia | Falta para cerrar |
|---|---|---|---|
| **G0 — Autorización** | **PENDING** | No existe aprobación escrita ni aceptación de la excepción | Aprobador, alcance, aceptación de no soporte Herd y excepción del `php.exe` incidental |
| **G1 — Preflight** | **PENDING** | Línea base parcial capturada; no hay GO formal | Ejecutar preflight completo inmediatamente antes de la ventana y firmar GO |
| **G2 — Backup y rollback** | **PENDING / NO CUMPLE** | La ruta `C:\Users\desoft\Backups\Herd\fase-0.4` no existe | Crear backup, manifiesto, verificación y ensayo en seco con RTO ≤ 15 min |
| **G3 — Paquete oficial** | **PASS** | Rehash independiente, SBOM y ejecución en staging | Nada adicional para el paquete |
| **G4 — Ventana y aceptación** | **PENDING** | Prueba Nginx/PHP-CGI actual PASS; prueba con runtime oficial no ejecutada | Ventana, responsable, observador, prueba oficial, `php.json` y C1–C20 |

## 3. G0 — Autorización

Estado: **PENDING**.

No se encontró evidencia de:

- Aprobación escrita de S0-B.
- Aceptación de que Herd no soporta el reemplazo.
- Autorización expresa para el `php.exe` incidental de `C:\Users\desoft\.config\herd\bin\php84`.
- Confirmación de que el CLI efectivo, PATH y Composer no se tocarán.
- Aceptación de que S0-B es web-only y no corrige el CLI ni `C:\php`.

Sin estos elementos no se puede ejecutar S0-B, aunque G3 esté PASS.

## 4. G1 — Preflight

Estado: **PENDING**.

La línea base técnica está disponible, pero no se ejecutó el preflight formal ni se emitió GO. Además, los PIDs de PHP-CGI y Nginx cambian durante la sesión:

- PHP-CGI: padre actual `16984`, hijos actuales `17160`, `17168`, `17188`, `17204`.
- Nginx: master actual `16800`, 16 workers.
- Herd: PID `11368`; HerdHelper `5688`.

Por eso el preflight de la ventana debe capturar procesos, hashes y puertos **inmediatamente antes** de tocar el runtime. No se puede reutilizar una lista de PIDs de horas antes.

## 5. G2 — Backup y rollback

Estado: **PENDING / NO CUMPLE**.

Evidencia:

- `Test-Path C:\Users\desoft\Backups\Herd\fase-0.4` → `False`.
- No existe `php84.pre-s0-*`.
- No existe `php84.failed-s0-*`.
- No existe `manifest-runtime-before.csv`.
- No existe ensayo `rollback-test`.
- El runtime actual tiene 75 archivos y 89.36 MB.

La validación de rollback está en `FASE-0.4.2-VALIDACION-ROLLBACK.md`. No se creó backup porque esta fase es de solo lectura.

## 6. G3 — Paquete oficial

Estado: **PASS**.

Verificación independiente realizada en esta fase:

| Artefacto | Resultado |
|---|---|
| ZIP oficial `php-8.4.27-1-nts-Win32-vs17-x64.zip` | SHA-256 `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |
| `php-cgi.exe` | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |
| SBOM `extras/sbom/php.cdx.json` | `brotli@1.2.1`; cero menciones de `brotli@1.2.0` |
| SBOM SPDX | `brotli@1.2.1` |
| Ejecución staging | PHP 8.4.27; `curl=8.23.0`; `brotli/1.2.1`; extensiones Herd cargan |

El ZIP Herd `php84-win-20261021.zip` sigue con SHA `93BD8A815A52156606FB906D0573437908C61F96E2CC52C03A51E36A41BF5236` y `brotli@1.2.0`. No sirve para el objetivo.

## 7. G4 — Ventana y aceptación

Estado: **PENDING**.

Ya existe una prueba Nginx/PHP-CGI con el runtime **actual**:

- `http://127.0.0.1/` → HTTP 404, `Server: nginx/1.25.2`, `X-Powered-By: PHP/8.4.23`.
- `http://127.0.0.1/` con `Host: database.herd.test` → HTTP 200, Adminer, `X-Powered-By: PHP/8.4.23`.

Eso valida la ruta Nginx → PHP-CGI actual, pero **no** el runtime oficial 8.4.27-1. Sigue pendiente:

- Ventana, responsable y observador.
- Prueba con el runtime oficial en el puerto 9084.
- Actualización atómica de `php.json` a 8.4.27/27.
- Verificación de que Herd no revierte runtime o metadata.
- C1–C20 completos.
- Periodo de observación de 7 días.

## 8. Decisión de cierre

| Pregunta | Respuesta |
|---|---|
| ¿El paquete oficial es correcto? | **Sí**; G3 PASS |
| ¿La operación está autorizada? | **No**; G0 PENDING |
| ¿El rollback está listo? | **No**; G2 PENDING |
| ¿Nginx con el runtime oficial está probado? | **No**; G4 PENDING |
| ¿Se puede ejecutar S0-B ahora? | **No** |
| ¿Clasificación final? | **NO LISTO PARA AUTORIZACIÓN** |

La recomendación sin autorización sigue siendo **S0-C**: no ejecutar S0-A ni S0-B, mantener `autoUpdate:false` y documentar el riesgo residual.

## 9. Condición para cambiar la clasificación

La clasificación solo puede pasar a **LISTO CON CONDICIONES** si se cumplen, en este orden:

1. G0: aprobación escrita y aceptación de alcance.
2. G1: preflight completo con GO.
3. G2: backup verificado y rollback ensayado en seco.
4. G4: ventana asignada y prueba Nginx con el runtime oficial.
5. C1–C20 ejecutados y aceptados.

G3 ya está cumplida y no necesita repetirse, salvo que el ZIP o los binarios cambien.
