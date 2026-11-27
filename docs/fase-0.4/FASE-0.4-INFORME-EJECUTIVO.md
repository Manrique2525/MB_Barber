# Fase 0.4 — Informe ejecutivo

- Fecha: 2026-11-11
- Estado: **Fase 0.4 documental cerrada. S0 no ejecutado.**
- Resultado: **S0-A (actualización nativa de Herd) es NO-GO.** S0-B (reemplazo manual con PHP oficial `8.4.27-1`) queda condicionado a autorización expresa. Sin autorización, la recomendación es S0-C: diferir.

## 1. Resumen

Se verificó que Herd 1.29.0 ofrece PHP 8.4.27, pero el paquete que descarga contiene **Brotli 1.2.0**, no 1.2.1. Por tanto, la actualización soportada de Herd no cumple el requisito de seguridad de S0.

El PHP oficial Windows `8.4.27-1`, publicado el 2026-10-26, sí contiene Brotli 1.2.1 y coincide con el hash oficial. Es la única vía web-only verificada para cumplir el requisito, pero implica reemplazar el runtime completo de Herd y no está soportada por Herd.

No se instaló, actualizó ni reemplazó ningún componente. No se modificaron `php.ini`, PATH, Composer, servicios, firewall ni proyectos.

## 2. Hallazgos

| # | Hallazgo | Impacto |
|---|---|---|
| 1 | El PHP web actual es 8.4.23 | Sigue afectado por PHP2Shell y Brotli |
| 2 | Herd 1.29.0 ofrece 8.4.27 | Corrige PHP2Shell, pero no Brotli 1.2.1 |
| 3 | El paquete de Herd declara Brotli 1.2.0 | S0-A no cumple |
| 4 | El oficial `8.4.27-1` declara Brotli 1.2.1 | Único candidato verificado |
| 5 | El runtime es atómico: `php-cgi.exe` y `php.exe` comparten `php8.dll` | No se puede reemplazar solo el web |
| 6 | `php.ini` cambió de mtime al arrancar Herd | Herd puede gestionar/regenerar el archivo; aceptar por directivas |
| 7 | El CLI efectivo está en `C:\Users\User`, no en `C:\Users\desoft` | S0-B no debe tocar el CLI efectivo |
| 8 | Herd API 9001 escucha en todas las interfaces | Riesgo heredado, fuera de S0 |
| 9 | No hay rollback probado en el entorno activo | No ejecutar sin ensayo en seco |
| 10 | Herd tiene `autoUpdate: false` | Reduce el riesgo de actualización automática, pero no sustituye la verificación |

## 3. Evidencia clave

| Artefacto | Versión | Brotli | SHA-256 / referencia |
|---|---|---|---|
| Runtime web actual | 8.4.23 | No acreditado 1.2.1 | `php-cgi.exe` `1699...826909` |
| Paquete Herd 8.4 | 8.4.27 | **1.2.0** | ZIP `93BD...F5236` |
| Oficial Windows 8.4.27-1 | 8.4.27 | **1.2.1** | ZIP `DBAE...63AB7` |
| `brotlidec.dll` oficial | 1.2.1 | Sí | `3FF2...D386F` |
| `brotlicommon.dll` oficial | 1.2.1 | Sí | `F9B7...293F` |

La evidencia completa y los hashes por archivo están en `FASE-0.4-VERSION-OBJETIVO-Y-BROTLI.md`.

## 4. Riesgo actual

| Área | Riesgo | Comentario |
|---|---|---|
| PHP web | Alto | 8.4.23 con PHP2Shell y Brotli sin fix |
| Brotli | Medio-alto | Requiere cURL con descompresión automática |
| Herd nativo | No aceptable para S0 | Instala 8.4.27 con Brotli 1.2.0 |
| Reemplazo manual | Alto operativo | No soportado por Herd; requiere backup y rollback |
| `php.ini` | Medio | Herd puede regenerarlo al iniciar |
| Deriva de Herd | Medio | Una actualización futura puede sobrescribir S0-B |
| CLI/PATH/Composer | Fuera de alcance | No se tocan en S0 |

## 5. Recomendación

1. **No ejecutar S0-A.** No cumple Brotli 1.2.1.
2. **No ejecutar S0-B sin G0–G4.** Es un reemplazo no soportado por Herd y cambia el `php.exe` incidental de `php84`.
3. Si el requisito Brotli 1.2.1 es obligatorio y se acepta la excepción de alcance, autorizar S0-B con ventana, backup verificado, rollback ensayado y aceptación por hashes.
4. Si no se acepta el riesgo del reemplazo manual, mantener S0-C: diferir hasta que Herd publique un paquete con Brotli 1.2.1 o se autorice evaluar Herd 2.x fuera de este alcance.
5. Mantener `autoUpdate: false` y no ejecutar `herd php:update 8.4` después de S0-B.

## 6. Decisión requerida

| Opción | Descripción | Recomendación |
|---|---|---|
| A | Ejecutar S0-A con Herd nativo y aceptar Brotli 1.2.0 | No recomendada; incumple el requisito |
| B | Autorizar S0-B con oficial `8.4.27-1` | Solo con aceptación expresa y rollback |
| C | Diferir S0 y esperar un paquete Herd corregido | Recomendada si no se autoriza B |

La decisión debe registrar:

- Aprobador.
- Opción elegida.
- Aceptación o rechazo de la excepción por el `php.exe` incidental.
- Ventana.
- Responsable de rollback.

## 7. Lo que no se hizo

- No se actualizó PHP, Herd, Composer ni Node.
- No se ejecutó `herd php:update` ni `herd php:install`.
- No se reemplazó el runtime web.
- No se editó `php.ini` manualmente.
- No se modificaron PATH, variables, ACL, propietarios, cuentas, contraseñas, registro, servicios ni firewall.
- No se modificaron proyectos, `composer.lock`, `.env` ni bases de datos.
- No se ejecutaron pruebas de explotación.
- No se probó el rollback en el entorno activo.
- No se leyó ni copió ningún secreto.

Durante la inspección, Herd se reinició por causa no atribuida a una acción de remediación (log 2026-11-11 07:35:58) y el mtime de `php.ini` cambió. No se confirmó reescritura de contenido; la configuración efectiva conserva CA, extensiones y OPcache. Esto refuerza la necesidad de verificar directivas, no solo hashes.

Se descargaron paquetes a `C:\Users\desoft\AppData\Local\Temp\opencode` solo para inspección. No se instalaron.

## 8. Próximos pasos

1. Revisar y aprobar o rechazar la opción B.
2. Si se aprueba B: ejecutar preflight, backup, ensayo de rollback y verificación del paquete oficial.
3. Si se rechaza B: mantener S0-C y definir fecha de reevaluación del catálogo de Herd.
4. En cualquier caso: no ejecutar `herd php:update 8.4` como sustituto de S0.
5. Revisar el hallazgo de la API Herd 9001 en una fase separada.

## 9. Entregables de Fase 0.4

| Documento | Contenido |
|---|---|
| `FASE-0.4-ALCANCE-Y-SUPUESTOS.md` | Alcance, restricciones, supuestos y compuertas |
| `FASE-0.4-PREFLIGHT.md` | Verificaciones de solo lectura y línea base |
| `FASE-0.4-VERSION-OBJETIVO-Y-BROTLI.md` | Evidencia de versiones, SBOM y hashes |
| `FASE-0.4-PLAN-S0.md` | Procedimiento S0-B y prohibiciones |
| `FASE-0.4-BACKUP-Y-ROLLBACK.md` | Backup, manifiesto, ensayo y restauración |
| `FASE-0.4-CRITERIOS-DE-ACEPTACION.md` | Criterios C1–C20 y firma |
| `FASE-0.4-INFORME-EJECUTIVO.md` | Este resumen |
