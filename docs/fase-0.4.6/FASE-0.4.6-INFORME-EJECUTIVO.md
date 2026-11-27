# Fase 0.4.6 - Informe ejecutivo

- Fecha: 2026-11-13
- Alcance: auditoría independiente de las fases 0.4 a 0.4.5; decisión sobre la solicitud de autorización S0-B.
- Estado de ejecución: **auditoría de solo lectura; S0-B no ejecutado; ningún archivo activo, configuración, servicio, proceso, ACL, PATH, firewall o proyecto fue modificado.**
- Clasificación: **NO APTO EN EL ESTADO ACTUAL** para solicitar autorización S0-B.

## 1. Resumen ejecutivo

La sustitución de PHP web 8.4.23 por el paquete oficial PHP 8.4.27-1 sigue siendo **técnicamente viable**. El paquete, el respaldo, la comparación de archivos y la prueba aislada son coherentes con lo documentado en 0.4.4 y 0.4.5.

Sin embargo, la auditoría encontró defectos concretos en el procedimiento y en el rollback que impiden clasificar el plan como autorizable en su estado actual:

1. El rollback completo R2 restaura los 88 destinos no externos desde un respaldo de solo lectura, y las 3 DLL externas solo si difieren, sin limpiar el atributo `ReadOnly` en los destinos. La restauración de staging confirma que los archivos restaurados quedan de solo lectura. La verificación de hashes no detecta ese problema y podría declarar un rollback exitoso con `php.json` o `config.json` no escribibles.
2. El procedimiento no detiene la ejecución si el respaldo falla, si quedan procesos activos, si un movimiento de directorio falla o si un hash externo cambia. `Move-Item` sin `-ErrorAction Stop` puede continuar y anidar el runtime nuevo dentro del antiguo, dejando el binario 8.4.23 con metadatos 8.4.27.
3. La decisión final `Success=True` no exige HTTP 200 en Adminer, HTTP 404 en la raíz, ausencia de errores nuevos en logs, conteo correcto de procesos, puertos esperados, versión de Nginx, hash de `php.ini` ni respaldo intacto. Es posible declarar éxito con una respuesta 500/502 o con errores nuevos.
4. La escritura de `php.json` no es atómica, aunque 0.4 y 0.4.2 la exigían expresamente.
5. La integración real con Herd 1.29.0 y el rollback activo siguen sin probarse. Son pruebas que corresponden a S0-B, pero deben quedar como condiciones explícitas.

La viabilidad técnica no está en duda; lo que no está listo es el **procedimiento de ejecución y recuperación**. Por eso la clasificación correcta es `NO APTO` en el estado actual, no `APTO CON CONDICIONES`.

## 2. Estado actual confirmado

| Elemento | Valor |
|---|---|
| Herd | 1.29.0 |
| PHP web | 8.4.23, NTS x64, `cgi-fcgi` |
| Runtime | `C:\Users\desoft\.config\herd\bin\php84` |
| PHP-CGI | 1 maestro + 4 hijos, `127.0.0.1:9084` |
| Nginx | 1.25.2 x86 |
| Adminer | `database.herd.test`, HTTP 200 |
| API Herd | 1.29.0 |
| Sitios de proyecto | ninguno; `C:\Users\desoft\Herd` vacío |
| Backup 0.4.4 | 91/91 archivos, 96.941.967 bytes, solo lectura |
| Activo vs. backup | 91/91 sin diferencias de contenido |
| Paquete oficial | 79 archivos; 74 funcionales; 5 excluidos |
| Runtime activo | 75 archivos; 93.702.481 bytes |
| `php.json` | 8.4.23 / 23 |
| `autoUpdate` | `false` |

Hashes críticos actuales:

```text
php-cgi.exe  16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909
php.exe      E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84
php8.dll     ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671
php.ini      ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C
php.json     6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8
```

Paquete objetivo:

```text
php-8.4.27-1-nts-Win32-vs17-x64.zip
SHA-256 DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7
```

## 3. Respuestas a las 9 preguntas

### 1. ¿Es técnicamente viable S0-B?

**Sí, pero no está listo para autorización con el procedimiento actual.** El binario oficial arranca, carga las extensiones y responde con Brotli 1.2.1 en aislamiento. La viabilidad técnica no compensa los defectos del rollback y de la decisión de éxito.

### 2. ¿Herd 1.29.0 puede utilizar el paquete PHP oficial?

**Es compatible por estructura e inferencia, no por soporte del fabricante.** Herd consume `bin\php84`, `php-cgi.exe -b 127.0.0.1:9084` y `config\php.json`. No se encontró un importador oficial de ZIP ni validación SHA/Authenticode del runtime. La integración real sigue **PENDING**.

### 3. ¿Qué archivos exactos deben sustituirse?

Se sustituyen **74 archivos funcionales** del ZIP oficial y se conserva el `php.ini` actual:

- Binarios y DLL de la raíz del runtime.
- `ext\*.dll`.
- `extras\ssl\legacy.dll`.
- `extras\ssl\openssl.cnf`.

Resultado: **75 archivos activos** = 74 del paquete + `php.ini` preservado.

No se instalan:

- `php.ini-development`
- `php.ini-production`
- `extras\sbom\php.cdx.json`
- `extras\sbom\php.openvex.json`
- `extras\sbom\php.spdx.json`

No se sustituyen las tres DLL externas de Herd, Nginx, la CA, `config.json`, proyectos ni el PHP del PATH.

### 4. ¿Qué procesos deben detenerse?

- `Herd.exe` principal y sus procesos hijos.
- `nginx.exe` maestro y workers.
- `php-cgi.exe` maestro y sus cuatro hijos.

Antes de mover archivos deben quedar **0 procesos** `Herd`, `nginx` y `php-cgi`, y deben cerrarse los puertos 80, 9001 y 9084. `HerdHelper` no es necesario para el runtime y requeriría Administrador.

### 5. ¿Qué permisos se necesitan?

- **Usuario estándar:** detener Herd/Nginx/PHP-CGI, mover `php84`, preservar `php.ini`, escribir `php.json` y arrancar Herd.
- **Administrador:** solo si se reescriben las tres DLL externas en `Program Files` o se detiene `HerdHelper`.
- S0-B **no requiere Administrador** porque no modifica las DLL externas.
- No se modifican ACL, firewall, PATH, proyectos ni variables de entorno.

### 6. ¿El respaldo permite recuperar el servicio completo?

**El respaldo es correcto, pero el rollback completo R2 tiene un defecto bloqueante.** El backup 0.4.4 está verificado 91/91 y es restaurable en staging. R1 conserva el runtime anterior mediante movimiento y no presenta el defecto de solo lectura. R2 copia los 88 destinos no externos desde archivos de solo lectura, y las 3 DLL externas solo si difieren, sin limpiar el atributo en los destinos; puede dejar `php.json` y `config.json` no escribibles, y aun así pasar la verificación de hashes. El rollback activo no se ha ejecutado.

### 7. ¿Qué riesgos residuales existen?

- Herd puede sobrescribir el runtime con una actualización nativa.
- La interfaz puede seguir ofreciendo PHP 8.4.23/27; aceptar la actualización reinstala Brotli 1.2.0.
- Una actualización de Herd 2.x puede cambiar rutas, metadatos o regenerar configuración.
- `php.json` puede ser reescrito; la escritura actual no es atómica.
- La configuración sigue sin soporte del fabricante.
- No hay sitios de proyecto; la validación se limita a Adminer y la raíz.
- El rollback activo no está probado.
- Los binarios oficiales no tienen Authenticode.
- La API 9001 escucha en `::`; es preexistente y queda fuera de alcance.
- El PHP del PATH sigue siendo 8.4.23; S0-B es web-only.
- `autoUpdate:false` no impide el aviso nativo de actualización de PHP.

### 8. ¿Cuál es la duración estimada de la interrupción?

- Interrupción esperada: **5-10 min**.
- RTO estimado: **10-15 min**.
- Rollback R1: **5-10 min**.
- Rollback R2: **15-20 min**.
- Ventana recomendada: **30 min**.

No hay una medición real de S0-B ni de un rollback activo; las estimaciones deben validarse en la ventana autorizada.

### 9. ¿Qué pruebas demostrarán que la remediación fue exitosa?

Como mínimo, V1-V24 de 0.4.5, más las comprobaciones de cierre que faltan en el paso 12:

- PHP web 8.4.27, `cgi-fcgi`, NTS x64.
- Hashes de `php-cgi.exe`, `php.exe`, `php8.dll` y `php.ini`.
- Runtime exacto: 74 archivos funcionales + `php.ini`; 0 diferencias.
- Brotli 1.2.1.
- cURL 8.23.0 y OpenSSL 3.0.22.
- `herd`, `redis`, `mongodb` y OPcache cargados.
- `php.json` en 8.4.27/27.
- API Herd 1.29.0.
- PHP-CGI en 9084, 1 maestro + 4 hijos.
- Nginx 1.25.2 y hash sin cambios.
- Adminer **HTTP 200** con `X-Powered-By: PHP/8.4.27`.
- Raíz sin Host **HTTP 404**, sin 502.
- `database.herd.test` resuelve a 127.0.0.1.
- CA intacta y sin certificados nuevos.
- Logs sin errores nuevos de PHP, FastCGI o Nginx.
- Sin puertos nuevos; 80/9084 en loopback; 9001 igual que la línea base.
- Sin endpoints de diagnóstico permanentes.
- Backup 91/91 intacto.
- `php.json` y `config.json` escribibles después de cualquier rollback.

Cualquier FAIL obliga a rollback; no se declara éxito parcial.

## 4. Defectos bloqueantes y condiciones

| ID | Defecto | Severidad | Corrección exigida |
|---|---|---|---|
| C-01 | Detención con `taskkill /F` sin verificar que `Remaining=0` antes de mover archivos | Alta | Verificar y abortar si queda cualquier proceso; usar cierre elegante como primera opción |
| C-02 | `Move-Item` sin `-ErrorAction Stop` ni poscondición; puede anidar el runtime nuevo dentro del antiguo | Crítica | `-ErrorAction Stop`, comprobar que `$phpRoot` desapareció y que el nuevo runtime contiene los hashes oficiales |
| C-03 | R2 restaura archivos de solo lectura y la verificación no detecta atributos | Crítica | Limpiar `ReadOnly` en los destinos restaurados y verificar `RestoredReadOnly=0` |
| C-04 | `Success=True` no exige HTTP 200/404, logs limpios, procesos, puertos, Nginx, hash de `php.ini` ni backup | Crítica | Ampliar la decisión final con todas las comprobaciones obligatorias |
| C-05 | `php.json` se escribe directamente, no de forma atómica | Media | Escribir en temporal en el mismo directorio, validar JSON y reemplazar con `Move-Item` |
| C-06 | Se exige hash exacto de `php.ini` aunque 0.4.2 acepta directivas equivalentes | Media | Decidir un único criterio y documentarlo; preferir comparación de directivas efectivas si Herd regenera el archivo |
| C-07 | Las verificaciones de respaldo, atributos y DLL externas no abortan el procedimiento | Alta | Añadir `throw` ante cualquier error, fila faltante, hash distinto o `NotReadOnly` distinto de 0 |
| C-08 | El cierre forzado de Herd puede dejar estado sin volcar | Media | Intentar cierre elegante y usar `/F` solo como último recurso documentado |

## 5. Clasificación

**NO APTO EN EL ESTADO ACTUAL.**

La fase 0.4.5 no debe presentarse como autorización ejecutable hasta corregir C-01 a C-04, y preferiblemente C-05 a C-08. Una vez corregidas y verificadas esas condiciones, la clasificación podría pasar a **APTO CON CONDICIONES**, manteniendo como pendientes el rollback activo y la integración real con Herd.

## 6. Qué autoriza este informe

Este informe **no autoriza**:

- Ejecutar S0-B.
- Reemplazar PHP o DLL.
- Detener o reiniciar servicios.
- Modificar `php.ini`, `php.json`, Nginx o proyectos.
- Ejecutar rollback.
- Actualizar Herd.
- Cambiar PATH, ACL o firewall.

Solo documenta la auditoría, los defectos, las correcciones y la decisión de no autorización en el estado actual.

## 7. Documentación de la fase

1. `FASE-0.4.6-INFORME-EJECUTIVO.md`
2. `FASE-0.4.6-AUDITORIA-DOCUMENTAL.md`
3. `FASE-0.4.6-MAPA-ARCHIVOS.md`
4. `FASE-0.4.6-COMPATIBILIDAD-HERD.md`
5. `FASE-0.4.6-RESPALDO-ROLLBACK.md`
6. `FASE-0.4.6-VALIDACIONES-RIESGOS.md`
7. `FASE-0.4.6-MATRIZ-APROBACION.md`

## 8. Conclusión

La sustitución es viable y el paquete oficial es el correcto. El problema no es el binario: es la **seguridad del procedimiento y la recuperación**. Un rollback que restaura archivos de solo lectura y una decisión de éxito que no comprueba HTTP ni logs no son aceptables para una operación no soportada.

**Clasificación final: NO APTO EN EL ESTADO ACTUAL.**
