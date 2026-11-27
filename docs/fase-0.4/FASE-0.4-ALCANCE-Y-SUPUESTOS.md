# Fase 0.4 — Alcance y supuestos de S0

- Fecha: 2026-11-11
- Versión: 1
- Estado: **planificación cerrada; ejecución no autorizada.**
- Resultado: **S0 no es ejecutable por la vía nativa de Herd 1.29.0.** La vía manual con PHP oficial `8.4.27-1` queda condicionada a autorización expresa y a aceptar que Herd no la soporta.
- Este documento no autoriza cambios ni sustituye la compuerta de aprobación.

## 1. Propósito

Definir el alcance exacto, las restricciones y las condiciones de una futura etapa S0 de remediación del PHP web de Herd, después de comprobar que la actualización nativa de Herd no satisface el requisito de Brotli 1.2.1.

La Fase 0.4 solo produce documentación y evidencia de solo lectura. No instala, actualiza, reemplaza, detiene ni reinicia servicios como parte de su ejecución.

## 2. Definición de S0

S0 es la remediación del runtime PHP que Herd utiliza para atender solicitudes web:

- Ruta: `C:\Users\desoft\.config\herd\bin\php84`
- Binario web: `php-cgi.exe`
- Puerto: `127.0.0.1:9084`
- Servidor frontal: Nginx en `127.0.0.1:80`
- Configuración: `C:\Users\desoft\.config\herd\bin\php84\php.ini`

S0 **no** es la etapa de preflight de Fase 0.3. El preflight, el respaldo y el rollback son requisitos internos de S0 y deben completarse antes de tocar el runtime.

## 3. Alcance incluido

1. Verificar el estado del PHP web y de la actualización disponible en Herd.
2. Verificar la versión real de Brotli mediante SBOM y hashes de DLL, no mediante `php -v`.
3. Crear respaldo completo y verificable del runtime web y de su metadata.
4. Sustituir, solo si se autoriza, el runtime web por PHP oficial `8.4.27-1` con Brotli 1.2.1.
5. Preservar `php.ini` y las extensiones externas de Herd.
6. Verificar Nginx/PHP-CGI, extensiones, CA, OPcache y ausencia de errores.
7. Ejecutar rollback si falla cualquier criterio de aceptación.

## 4. Fuera de alcance

- PHP CLI efectivo `C:\Users\User\.config\herd\bin\php84\php.exe`.
- `C:\php\php.exe` y cualquier cambio de PATH de usuario o máquina.
- Composer, `composer.lock` y paquetes del proyecto.
- Node, NVM, npm y herramientas frontend.
- MySQL, puertos 3306/33060, base de datos y datos de aplicación.
- Herd 2.1.1 y cualquier actualización mayor de Herd.
- Firewall, cuentas, ACL, propietarios, contraseñas, registro, servicios de Windows y red.
- `php.ini`: no se edita manualmente. Solo se conserva y se verifica.
- Proyectos, archivos de aplicación, `.env`, secretos y configuración de sitios.
- Pruebas de explotación o de carga.

## 5. Restricciones no negociables

1. No ejecutar `herd php:update 8.4` como mecanismo de S0: instala PHP 8.4.27 con Brotli 1.2.0.
2. No aceptar un paquete por el nombre `-1`; verificar SHA-256, SBOM y hashes de DLL.
3. No aceptar `php -v` como prueba de Brotli 1.2.1.
4. No cambiar el PHP CLI efectivo, PATH ni Composer.
5. No editar `php.ini` a mano.
6. No dejar el runtime web sin respaldo restaurable.
7. No ejecutar sin ventana, autorización y rollback preparado.
8. No borrar el respaldo hasta que la aceptación se firme y transcurra el periodo de observación.

## 6. Rutas y nomenclatura

| Elemento | Ruta / valor |
|---|---|
| Runtime web | `C:\Users\desoft\.config\herd\bin\php84` |
| `php-cgi.exe` actual | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` |
| `php.ini` | `C:\Users\desoft\.config\herd\bin\php84\php.ini` |
| Metadata Herd | `C:\Users\desoft\.config\herd\config\php.json` |
| Config Herd | `C:\Users\desoft\.config\herd\config\config.json` |
| CLI Herd | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat` |
| Backup propuesto | `C:\Users\desoft\Backups\Herd\fase-0.4\<timestamp>` |
| Paquete Herd 8.4 | `https://download.herdphp.com/8.4/php84-win.zip` |
| Paquete oficial 8.4.27-1 | `https://windows.php.net/downloads/releases/php-8.4.27-1-nts-Win32-vs17-x64.zip` |
| SHA-256 oficial 8.4.27-1 | `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` |

## 7. Supuestos

| Supuesto | Estado | Consecuencia si es falso |
|---|---|---|
| Herd 1.29.0 es la versión instalada | Confirmado | Cambia el procedimiento y la disponibilidad |
| El PHP web es 8.4.23 | Confirmado | Cambia la línea base y el rollback |
| La actualización nativa de Herd instala 8.4.27 | Confirmado | No aplica |
| Esa actualización incluye Brotli 1.2.0, no 1.2.1 | Confirmado por SBOM | S0 nativo no cumple |
| PHP oficial `8.4.27-1` incluye Brotli 1.2.1 | Confirmado por SBOM y hashes | Si fuera falso, S0-B no cumpliría |
| Las extensiones Herd 8.4 siguen siendo compatibles | Probable; verificar en preflight | Rollback obligatorio |
| Herd puede regenerar `php.ini` al iniciar | Observado; riesgo abierto | La aceptación debe comparar directivas, no solo hash |
| El rollback es posible sin tocar el CLI efectivo | Probable; no probado | No ejecutar S0-B |
| No hay sesiones ni trabajos críticos en la ventana | A verificar | Posponer |

## 8. Resultado de viabilidad

### S0-A — Actualización nativa de Herd

**No-go.** `herd php:update 8.4` instalaría PHP 8.4.27 compilado el 2026-10-20, con Brotli 1.2.0. No cumple el requisito de Brotli 1.2.1.

### S0-B — Reemplazo manual del runtime web con PHP oficial `8.4.27-1`

**Condicionado.** Es la única vía conocida para mantener el alcance web y obtener Brotli 1.2.1, pero:

- No está soportada por Herd.
- Reemplaza el runtime atómico completo, incluido el `php.exe` no efectivo de esa carpeta.
- Requiere preservar `php.ini`, extensiones externas y metadata.
- Requiere aceptación expresa de la excepción de alcance.
- No debe ejecutarse sin preflight, backup y rollback.

### S0-C — Diferir

**Recomendado mientras no haya autorización.** Consiste en no ejecutar S0, mantener el entorno auditado y esperar un paquete de Herd con Brotli 1.2.1 o una decisión sobre Herd 2.x fuera de este alcance.

## 9. Compuertas de autorización

| Compuerta | Requisito | Evidencia |
|---|---|---|
| G0 | Aprobación escrita de S0-B y de la excepción de alcance | Correo o registro de decisión |
| G1 | Preflight completo sin bloqueos | `FASE-0.4-PREFLIGHT.md` |
| G2 | Backup verificado y rollback preparado | `FASE-0.4-BACKUP-Y-ROLLBACK.md` |
| G3 | Paquete oficial verificado por hash, SBOM y DLL | `FASE-0.4-VERSION-OBJETIVO-Y-BROTLI.md` |
| G4 | Ventana de cambio y responsable presentes | Registro de ventana |
| G5 | Aceptación o rollback ejecutado y documentado | `FASE-0.4-CRITERIOS-DE-ACEPTACION.md` |

Sin G0–G4 no se toca el runtime. Sin G5 no se cierra S0.

## 10. Criterio de parada

Detener y no continuar si ocurre cualquiera de estos casos:

- El paquete oficial no coincide con el SHA-256 esperado.
- El SBOM no declara Brotli 1.2.1.
- Los hashes de `brotlidec.dll` o `brotlicommon.dll` no coinciden.
- Herd no está detenido o vuelve a iniciar durante el reemplazo.
- El backup no se puede verificar.
- `php.ini` pierde directivas o extensiones.
- Nginx devuelve 5xx o PHP-CGI no inicia.
- Se requiere tocar el CLI efectivo, PATH o Composer.
- Cualquier síntoma de corrupción o pérdida de configuración.

Ante parada: ejecutar rollback y documentar el incidente.
