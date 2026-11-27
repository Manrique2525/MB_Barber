# Fase 0.4.1 — Informe ejecutivo

- Fecha: 2026-11-11
- Estado: **investigación cerrada; S0-B no ejecutado; runtime sin cambios.**
- Decisión: **S0-B es APTO CON CONDICIONES, solo para el PHP web.**
- Recomendación sin autorización: **S0-C, diferir y no ejecutar `herd php:update 8.4`.**

## 1. Resumen

Fase 0.4.1 cerró las tres dudas que bloqueaban la decisión sobre S0-B:

1. **`php.ini` no está comprometido.** Es la plantilla oficial `php.ini-development` con ajustes de Herd; Herd la reescribe al iniciar, pero no se encontró contenido desconocido.
2. **CVE-2026-111497 está confirmado.** El PHP web actual usa Brotli 1.2.0, vulnerable. No se encontró una ruta alcanzable en el código servido actualmente, pero el riesgo es latente y PHP2Shell sigue afectando al web 8.4.23.
3. **El PHP oficial `8.4.27-1` es compatible.** Carga el `php.ini` actual, las extensiones Herd, OPcache y Brotli 1.2.1 en staging.

La compatibilidad técnica ya no es la duda principal. El riesgo restante es **operativo**: Herd no soporta el reemplazo, falta la prueba end-to-end con Nginx y el rollback no se ha ensayado en el entorno activo.

## 2. Hallazgos clave

| Hallazgo | Evidencia | Consecuencia |
|---|---|---|
| `php.ini` es la plantilla development + ajustes Herd | Diff contra `php.ini-development` oficial; SHA `ED0F...E81C` | No hay contenido desconocido; no se debe editar |
| Herd reescribe `php.ini` al iniciar | `LastWriteTime 2026-11-11 07:35:58`; binarios sin cambios | Comparar directivas efectivas, no solo hashes |
| El PHP web usa Brotli 1.2.0 | `curl_version()` del runtime actual | Vulnerable a CVE-2026-111497 |
| El paquete Herd 8.4.27 también usa Brotli 1.2.0 | Ejecución real del paquete | S0-A sigue rechazada |
| El oficial 8.4.27-1 usa Brotli 1.2.1 | Ejecución real; SBOM; hashes | Único artefacto web-only verificado |
| El oficial 8.4.27-1 carga el `php.ini` y extensiones Herd | `php-cgi -m` en staging | Compatibilidad alta |
| Adminer/server no usan cURL/Guzzle | Búsqueda de `curl_`, `CURLOPT_`, `GuzzleHttp` | Sin ruta Brotli identificada en el código actual |
| `dump.phar` usa cURL solo contra localhost | Inspección de `dump-loader`/`dump.phar` | Sin descompresión externa identificada |
| CVE-2026-111497 está en CISA KEV | Alta 2026-10-27; PoC público | Prioridad de remediación elevada |
| S0-B no corrige el CLI ni `C:\php` | Alcance web-only | El riesgo global no queda cerrado |

## 3. Decisión

| Opción | Decisión |
|---|---|
| **S0-A** — `herd php:update 8.4` | **Rechazada**: instala Brotli 1.2.0 |
| **S0-B** — reemplazo manual con oficial `8.4.27-1` | **APTO CON CONDICIONES**: web-only, no soportado, requiere G0–G4, rollback y prueba Nginx |
| **S0-C** — no ejecutar y esperar paquete Herd corregido | **Recomendada sin autorización**: mantiene PHP2Shell y Brotli 1.2.0 |

S0-B **no está listo para ejecutar**. La clasificación es condicional, no una autorización.

## 4. Condiciones imprescindibles

1. Autorización escrita y aceptación de que Herd no soporta el reemplazo.
2. Backup verificado y rollback ensayado en seco.
3. Ventana de cambio con responsable y observador.
4. Verificación del ZIP oficial, SBOM y hashes.
5. Preservación del `php.ini` y comparación de directivas efectivas.
6. Actualización atómica de `php.json` a 8.4.27/27; si Herd la revierte, rollback.
7. `autoUpdate: false` y prohibición de `herd php:update 8.4`.
8. Prueba Nginx/PHP-CGI end-to-end con HTTP 200.
9. Validación de conexiones reales a MySQL/Redis/MongoDB.
10. Observación de 7 días y revalidación de hashes tras cada reinicio o actualización de Herd.

## 5. Qué se hizo

- Relectura de los siete documentos de Fase 0.4.
- Verificación de hashes, fechas y contenido de `php.ini`.
- Comparación contra `php.ini-development` y `php.ini-production` oficiales.
- Análisis de imports PE de PHP y Brotli.
- Ejecución de `curl_version()` en el runtime actual, el paquete Herd y el oficial.
- Prueba de staging del oficial `8.4.27-1` con el `php.ini` actual y extensiones Herd.
- Prueba del paquete Herd para confirmar Brotli 1.2.0.
- Revisión de Adminer, `server.php`, `dump-loader.php` y `dump.phar`.
- Investigación de CVE-2026-111497, CVSS, KEV y builds corregidos.
- Creación de los seis documentos de Fase 0.4.1.

## 6. Qué no se hizo

- No se ejecutó S0-A ni S0-B.
- No se reemplazó el runtime ni se modificó `php.ini`, `php.json`, `config.json` o `valet\config.json`.
- No se detuvo ni reinició Herd, Nginx o PHP-CGI.
- No se cambió PATH, Composer, Node, ACL, firewall, cuentas o servicios.
- No se crearon sitios ni se modificaron proyectos.
- No se probó Nginx con el runtime oficial.
- No se probó el rollback en el entorno activo.
- No se hizo soak test ni prueba de conexión real a bases de datos.
- No se ejecutaron pruebas de explotación ni solicitudes externas desde PHP.

## 7. Riesgo residual

| Riesgo | Nivel | Comentario |
|---|---|---|
| PHP2Shell en el PHP web 8.4.23 | **Alto** | Se corrige con S0-B |
| Brotli 1.2.0 en el PHP web | **Latente/medio** | No hay ruta actual identificada; se corrige con S0-B |
| CLI efectivo y Composer en 8.4.23 | **Medio** | Afectados por PHP2Shell (`CVE-2026-109618`/`CVE-2026-109619`) y Brotli 1.2.0; fuera de S0-B |
| `C:\php` 8.3.33 | **Medio** | Fuera de alcance |
| Herd no soporta el reemplazo | **Medio-alto** | Puede regenerar configuración o runtime |
| Falta prueba Nginx end-to-end | **Medio-alto** | Debe resolverse en la ventana |
| Rollback no ensayado | **Alto** | Debe ensayarse antes de autorizar |
| `display_errors=On`/`expose_php=On` | **Bajo-medio** | Configuración de desarrollo; no introducida por S0-B |

## 8. Recomendación

1. **No ejecutar nada todavía.** Mantener S0-C y `autoUpdate: false`.
2. **Si se autoriza S0-B**, hacerlo solo con G0–G4, backup verificado, rollback ensayado y prueba Nginx end-to-end.
3. **No usar `herd php:update 8.4`**: instala Brotli 1.2.0.
4. **No presentar S0-B como remediación total**: el CLI, `C:\php` y Composer siguen afectados.
5. **Reevaluar S0-A** si Herd publica un paquete 8.4.27 con Brotli 1.2.1; sería preferible por soporte nativo.

## 9. Próximos pasos

1. Aprobador decide entre S0-B condicionado y S0-C.
2. Si elige S0-B: ejecutar preflight, backup y ensayo de rollback.
3. Validar Nginx/PHP-CGI con el runtime oficial en una ventana controlada.
4. Actualizar `php.json` y verificar `herd php:list --json`.
5. Ejecutar C1–C20 y firmar aceptación o rollback.
6. Abrir una fase separada para CLI, `C:\php` y Composer.
7. Abrir una fase de hardening para `display_errors`, `expose_php` y `memory_limit`.

## 10. Documentos de la fase

| Documento | Contenido |
|---|---|
| `FASE-0.4.1-ALCANCE-Y-METODO.md` | Alcance, método, preguntas y límites |
| `FASE-0.4.1-PHP-INI-INTEGRIDAD.md` | Integridad y regeneración de `php.ini` |
| `FASE-0.4.1-CVE-2026-111497-Y-EXPOSICION.md` | CVE, rutas y exposición actual |
| `FASE-0.4.1-COMPATIBILIDAD-S0-B.md` | Pruebas de compatibilidad |
| `FASE-0.4.1-EVALUACION-S0-B.md` | Decisión, condiciones y riesgos |
| `FASE-0.4.1-INFORME-EJECUTIVO.md` | Este resumen |
