# Fase 0.4.1 — Evaluación y decisión sobre S0-B

- Fecha: 2026-11-11
- Estado: **S0-B no ejecutado.**
- Decisión: **APTO CON CONDICIONES, únicamente para el PHP web.**
- Condición central: **no ejecutar hasta cumplir G0–G4, ensayar el rollback y validar Nginx/PHP-CGI end-to-end.**

## 1. Decisión

S0-B —reemplazar el runtime web de Herd por el paquete oficial PHP `8.4.27-1`— es **técnicamente viable** y corrige tanto PHP2Shell como Brotli en el PHP web. No es una operación soportada por Herd y no está lista para ejecutarse sin autorización y sin pruebas pendientes.

| Dimensión | Evaluación |
|---|---|
| Compatibilidad técnica | **Alta**; probada en staging con `php.ini` y extensiones Herd |
| Corrección de PHP2Shell en web | **Sí** |
| Corrección de Brotli en web | **Sí**, 1.2.1 real |
| Integridad de `php.ini` | **Aceptable**; plantilla development + ajustes Herd, sin contenido desconocido |
| Soporte de Herd | **No soportado**; excepción expresa necesaria |
| Reversibilidad | **Diseñada, no ensayada** en el entorno activo |
| Prueba Nginx end-to-end | **Pendiente** |
| Cobertura total del riesgo | **Parcial**; CLI, `C:\php` y Composer quedan fuera |
| Decisión | **APTO CON CONDICIONES** |

## 2. Fundamento

1. **El objetivo correcto existe y está verificado.** El ZIP oficial `8.4.27-1` tiene SHA-256 `DBAE...63AB7`, SBOM con Brotli 1.2.1 y hashes de DLL coincidentes.
2. **El paquete nativo de Herd no sirve.** Su PHP 8.4.27 usa Brotli 1.2.0; no cumple el requisito.
3. **La compatibilidad está probada.** El `php-cgi.exe` oficial cargó el `php.ini` actual, las extensiones `redis`, `mongodb`, `herd`, OPcache, CA y todas las extensiones base.
4. **`php.ini` no está comprometido.** Es la plantilla oficial de desarrollo con ajustes de Herd; no se encontraron líneas desconocidas.
5. **La exposición actual a Brotli es latente/baja**, pero PHP2Shell sigue afectando al PHP web 8.4.23. La corrección es prioritaria.
6. **Herd no soporta el reemplazo.** Puede regenerar `php.ini`, leer metadata y ofrecer una actualización nativa con Brotli 1.2.0. Eso exige condiciones operativas estrictas.

## 3. Condiciones obligatorias

### G0 — Autorización

- Aprobación escrita de S0-B.
- Aceptación de que Herd no soporta el reemplazo.
- Autorización de la excepción por el `php.exe` incidental de `C:\Users\desoft\.config\herd\bin\php84`.
- Confirmación de que el CLI efectivo `C:\Users\User\...\php.exe`, PATH y Composer no se tocarán.
- Aceptación de que S0-B **no** corrige el CLI ni `C:\php`.

### G1 — Preflight

- Ejecutar `FASE-0.4-PREFLIGHT.md` y obtener GO.
- Capturar hashes, procesos, puertos, PATH, Composer y `php.ini` justo antes de la ventana.
- Confirmar que no hay actualizaciones, sesiones de Composer ni despliegues en curso.
- Confirmar que Herd no está descargando ni actualizando PHP.

### G2 — Backup y rollback

- Crear el backup de `FASE-0.4-BACKUP-Y-ROLLBACK.md`.
- Verificar el manifiesto de hashes.
- Ensayar el rollback en seco sobre una copia temporal.
- Confirmar RTO ≤ 15 minutos.
- No borrar el backup antes de 7 días después de la aceptación.

### G3 — Paquete oficial

- Verificar SHA-256 del ZIP oficial.
- Verificar SBOM `brotli@1.2.1`.
- Verificar hashes de `php-cgi.exe`, `php.exe`, `php8.dll`, `brotlidec.dll` y `brotlicommon.dll`.
- Verificar que el runtime nuevo no arrastra `php.ini-development` ni `php.ini-production`.
- Preservar el `php.ini` actual.

### G4 — Ventana y aceptación

- Ventana de cambio, responsable y observador asignados.
- Intercambio atómico; nunca dejar el runtime a medio reemplazar.
- Actualizar `php.json` a 8.4.27/27 de forma atómica.
- Iniciar Herd y verificar que no revierte el runtime ni la metadata.
- Ejecutar C1–C20 de `FASE-0.4-CRITERIOS-DE-ACEPTACION.md`.
- Validar Nginx/PHP-CGI con HTTP 200 y una solicitud PHP real.
- Observación de 7 días.

## 4. Condiciones específicas descubiertas en Fase 0.4.1

| # | Condición | Motivo |
|---|---|---|
| E1 | Comparar directivas efectivas de `php.ini`, no solo el hash | Herd reescribe el archivo al iniciar |
| E2 | Actualizar `php.json` a 8.4.27/27 | Evitar `updateAvailable: true` y una actualización nativa con Brotli 1.2.0 |
| E3 | Si Herd rechaza o revierte `php.json`, tratar como fallo C14/C15 | No “corregir” con `herd php:update` |
| E4 | Mantener `autoUpdate: false` | Evitar que Herd restaure 8.4.23/Brotli 1.2.0 |
| E5 | Verificar `brotli/1.2.1` por ejecución, no solo por `php -v` | `php -v` no distingue `8.4.27` de `8.4.27-1` |
| E6 | No cambiar `display_errors`, `expose_php`, `memory_limit` durante S0-B | Son valores de la plantilla development; cambiarlos excede el alcance |
| E7 | Repetir la validación de hashes tras cada reinicio o actualización de Herd | Herd puede reemplazar binarios o regenerar configuración |
| E8 | No ejecutar `herd php:update 8.4` | Instala Brotli 1.2.0 |
| E9 | No copiar solo `php_curl.dll` | PHP2Shell requiere actualizar `php-cgi.exe`/`php8.dll`; el runtime es atómico |
| E10 | Validar una conexión real a MySQL/Redis/MongoDB antes de la aceptación final | La carga de extensiones no prueba conectividad |
| E11 | Documentar que el CLI sigue vulnerable | S0-B es web-only; el riesgo global no queda cerrado |
| E12 | No usar el runtime oficial para el CLI efectivo | Cambiaría el alcance y podría romper Composer |

## 5. Estado de los criterios de aceptación

| Criterio | Estado al 2026-11-11 | Nota |
|---|---|---|
| C1 ZIP oficial | **PASS** | Hash verificado |
| C2 SBOM 1.2.1 | **PASS** | `brotli@1.2.1` |
| C3 `brotlidec.dll` | **PASS en paquete** | Instalado aún no |
| C4 `brotlicommon.dll` | **PASS en paquete** | Instalado aún no |
| C5 `php-cgi.exe` | **PASS en paquete** | Instalado aún no |
| C6 `php8.dll` | **PASS en paquete** | Instalado aún no |
| C7 `php-cgi -v` | **PASS en staging** | 8.4.27 CGI-FCGI NTS VC++ 2022 x64 |
| C8 `php.ini` cargado | **PASS en staging** | Cargó el `php.ini` actual |
| C9 directivas de `php.ini` | **PASS en staging** | CA, extensiones, OPcache |
| C10 extensiones | **PASS en staging** | Incluye Herd |
| C11 CA | **PASS en staging** | `cacert.pem` |
| C12 OPcache | **PASS en staging** | `enable=1`, `enable_cli=0` |
| C13 HTTP 200 | **PENDIENTE** | No se probó Nginx con el runtime oficial |
| C14 `updateAvailable: false` | **PENDIENTE** | Hoy es `true`; requiere `php.json` 8.4.27/27 |
| C15 `php.json` 8.4.27/27 | **PENDIENTE** | Hoy es 8.4.23/23 |
| C16 CLI efectivo 8.4.23 | **PASS actual** | Debe revalidarse después |
| C17 PATH/Composer | **PASS actual** | Debe revalidarse después |
| C18 logs sin errores | **PASS actual; pendiente post-cambio** | Revisar tras el arranque |
| C19 backup/manifiesto | **PENDIENTE** | No se ha creado |
| C20 rollback ensayado | **PENDIENTE** | No se ha ensayado |

**No se puede declarar S0-B aceptado todavía.** C13–C15 y C19–C20 están pendientes por diseño.

## 6. Riesgos y mitigaciones

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| Herd no inicia con el runtime nuevo | Media | Alto | Backup, rollback, prueba de staging, ventana |
| Herd regenera `php.ini` con valores distintos | Media | Medio | Comparar directivas; rollback si cambia un valor |
| Herd revierte `php.json` a 8.4.23 | Media | Medio | Actualización atómica; verificar post-arranque; rollback si falla |
| Herd ofrece actualización con Brotli 1.2.0 | Alta | Alto | `autoUpdate: false`; no ejecutar `php:update`; revalidar |
| Nginx/PHP-CGI falla end-to-end | Baja-media | Alto | Probar en ventana; HTTP 200; rollback |
| Faltan extensiones o CA | Baja | Alto | Ya probado en staging; revalidar `php-cgi -m` |
| Rollback no funciona | Baja | Crítico | Ensayo en seco obligatorio antes de la ventana |
| CLI/Composer quedan vulnerables | Alta | Medio | Fase separada; documentar |
| `display_errors=On`/`expose_php=On` | Alta | Bajo-medio | Es configuración de desarrollo; tratar en fase aparte |
| Herd sobrescribe el runtime en una actualización | Media | Alto | Revalidar hashes tras cada actualización; considerar S0-B revertido |

## 7. Opciones

| Opción | Descripción | Evaluación |
|---|---|---|
| S0-A | `herd php:update 8.4` | **Rechazada**: instala Brotli 1.2.0 |
| S0-B | Reemplazo manual con oficial `8.4.27-1` | **APTO CON CONDICIONES**; web-only, no soportado |
| S0-C | No ejecutar y esperar paquete Herd corregido | **Recomendada sin autorización**; mantiene PHP2Shell y Brotli 1.2.0 |

## 8. Recomendación

1. **Sin autorización expresa, mantener S0-C.** No ejecutar S0-A ni S0-B.
2. **Si el riesgo de PHP2Shell/Brotli exige acción**, autorizar S0-B solo con G0–G4, rollback ensayado y validación Nginx end-to-end.
3. **No presentar S0-B como solución total.** El CLI, `C:\php` y Composer siguen en versiones afectadas.
4. **Mantener `autoUpdate: false`.** No ejecutar `herd php:update 8.4`.
5. **Reevaluar cuando Herd publique un paquete con Brotli 1.2.1.** Si eso ocurre, S0-A podría volver a evaluarse y sería preferible por soporte nativo.

## 9. Criterio de reversión de la decisión

La clasificación **APTO CON CONDICIONES** debe revisarse a **NO APTO** si ocurre cualquiera de estos casos:

- El backup o el rollback no se pueden verificar.
- Nginx/PHP-CGI no responde 200 con el runtime oficial.
- Herd no inicia o no lee `php.json`.
- Herd restaura 8.4.23 o Brotli 1.2.0.
- Faltan extensiones, CA u OPcache.
- Aparece cualquier error no explicado en Herd/Nginx.
- Se descubre que el CLI efectivo, PATH o Composer cambian.
