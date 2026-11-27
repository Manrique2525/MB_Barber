# Fase 0.4.5 - Informe ejecutivo

- Fecha: 2026-11-12
- Alcance: planificación de S0-B; sustitución de PHP web 8.4.23 por PHP oficial 8.4.27-1.
- Estado de ejecución: **S0-B no ejecutado. Ningún archivo activo fue modificado.**
- Clasificación: **APTO CON CONDICIONES**.

## 1. Resumen ejecutivo

La sustitución es **técnicamente viable**. La prueba aislada de la Fase 0.4.4 arrancó PHP 8.4.27-1 con `cgi-fcgi`, Brotli 1.2.1, cURL 8.23.0, OpenSSL 3.0.22 y las extensiones `herd`, `redis` y `mongodb`, sin modificar el runtime activo.

Herd 1.29.0 utiliza una ruta y un formato convencionales: `~/.config/herd/bin/php84`, `php-cgi.exe -b 127.0.0.1:9084` y `config/php.json`. No se encontró un mecanismo soportado para registrar un ZIP oficial arbitrario, pero la estructura del paquete oficial es compatible con la que Herd consume.

La operación **no está soportada por el fabricante** y comparte directorio con un mecanismo de actualización nativa que puede sobrescribirla. El respaldo permite recuperar los 91 archivos, pero el rollback activo no se ha probado. Por eso no se clasifica como `APTO PARA SOLICITAR AUTORIZACIÓN S0-B` sin condiciones.

**Decisión:** `APTO CON CONDICIONES`. La fase documental no autoriza S0-B.

## 2. Estado actual confirmado

| Elemento | Estado |
|---|---|
| Herd | 1.29.0 |
| PHP web | 8.4.23, NTS x64, `cgi-fcgi` |
| Runtime | `C:\Users\desoft\.config\herd\bin\php84` |
| PHP-CGI | `php-cgi.exe -b 127.0.0.1:9084` |
| Nginx | 1.25.2 x86 |
| Adminer | `database.herd.test`, HTTP 200 |
| API Herd | 1.29.0 |
| Sitios de proyecto | ninguno; `C:\Users\desoft\Herd` vacío |
| Backup 0.4.4 | 91/91 archivos, solo lectura |
| Estado activo vs. backup | 91/91 sin diferencias |

Hashes críticos actuales:

```text
php-cgi.exe  16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909
php.exe      E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84
php8.dll     ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671
php.ini      ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C
```

Paquete objetivo:

```text
php-8.4.27-1-nts-Win32-vs17-x64.zip
SHA-256 DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7
```

## 3. Respuestas a las 9 preguntas

### 1. ¿Es técnicamente viable S0-B?

**Sí, con condiciones.** La prueba aislada de 0.4.4 demostró que el binario oficial arranca, carga las extensiones y responde con Brotli 1.2.1. La viabilidad técnica no equivale a soporte de Herd.

### 2. ¿Herd 1.29.0 puede utilizar el paquete PHP oficial?

**Sí por compatibilidad de estructura, no por soporte oficial.** Herd consume:

- `bin\php84\php.exe`
- `bin\php84\php-cgi.exe`
- `bin\php84\php.ini`
- `config\php.json`

El paquete oficial respeta esa estructura y fue probado en staging. No se encontró un importador oficial ni una validación de firma/hash del runtime. Una actualización de Herd puede cambiar esta conclusión.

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

No se sustituyen:

- Las tres DLL externas de Herd en `Program Files`.
- `config.json`, Nginx, CA, certificados o proyectos.
- El PHP del PATH (`C:\Users\User\...`) ni `C:\php`.

Sí se actualiza `config\php.json`:

```json
{
	"installed_8.4": "8.4.27",
	"installed_internal_8.4": 27
}
```

La sustitución debe ser del directorio completo, no de archivos aislados. `php.ini` es intocable.

### 4. ¿Qué procesos deben detenerse?

- `Herd.exe` principal y sus procesos hijos.
- `nginx.exe` maestro y workers.
- `php-cgi.exe` maestro y sus cuatro hijos.

No es necesario detener `HerdHelper`; requeriría Administrador y no controla el runtime.

Antes de mover archivos deben quedar **0 procesos** `Herd`, `nginx` y `php-cgi`, y deben cerrarse los puertos 80, 9001 y 9084.

### 5. ¿Qué permisos se necesitan?

- **Usuario estándar:** detener Herd/Nginx/PHP-CGI, mover `php84`, preservar `php.ini`, escribir `php.json` y arrancar Herd.
- **Administrador:** solo si se reescriben las tres DLL externas en `Program Files` o se detiene `HerdHelper`.
- S0-B **no requiere Administrador** porque no modifica las DLL externas.
- No se modifican ACL, firewall, PATH, proyectos ni variables de entorno.

### 6. ¿El respaldo permite recuperar el servicio completo?

**Sí, con una salvedad:** el respaldo 0.4.4 está verificado 91/91 y permite restaurar runtime, configuración, DLL externas y archivo auxiliar. Existe un rollback inmediato R1 con `php84.old` y un rollback completo R2 con los 91 archivos.

La salvedad es que **el rollback activo no se ha ejecutado**. La restauración en staging sí fue verificada; la recuperación real no. R1 se estima en 5-10 min y R2 en 15-20 min.

### 7. ¿Qué riesgos residuales existen?

- Herd puede sobrescribir el runtime con una actualización nativa.
- La interfaz puede seguir ofreciendo actualizar PHP; aceptar reinstala Brotli 1.2.0.
- Una actualización de Herd 2.x puede cambiar rutas o metadatos.
- `php.json` puede ser reescrito.
- La configuración sigue sin soporte del fabricante.
- No hay sitios de proyecto; la validación se limita a Adminer y la raíz.
- El rollback activo no está probado.
- Los binarios oficiales no tienen Authenticode.
- La API 9001 escucha en `::`; es preexistente y queda fuera de alcance.
- El PHP del PATH sigue siendo 8.4.23; S0-B es web-only.

### 8. ¿Cuál es la duración estimada de la interrupción?

- Interrupción esperada: **5-10 min**.
- RTO estimado: **10-15 min**.
- Rollback R1: **5-10 min**.
- Rollback R2: **15-20 min**.
- Ventana recomendada: **30 min**.

No hay una medición real de S0-B; la estimación debe validarse en la ventana autorizada.

### 9. ¿Qué pruebas demostrarán que la remediación fue exitosa?

Como mínimo, V1-V24 del documento de validación:

- PHP web 8.4.27, `cgi-fcgi`, NTS x64.
- Hashes de `php-cgi.exe`, `php.exe`, `php8.dll` y `php.ini`.
- Runtime exacto: 74 archivos funcionales + `php.ini`; 0 diferencias.
- Brotli 1.2.1.
- cURL 8.23.0 y OpenSSL 3.0.22.
- `herd`, `redis`, `mongodb` y OPcache cargados.
- `php.json` en 8.4.27/27.
- API Herd 1.29.0.
- PHP-CGI en 9084; Nginx 1.25.2.
- Adminer HTTP 200 con `X-Powered-By: PHP/8.4.27`.
- Raíz sin Host HTTP 404, sin 502.
- `database.herd.test` resuelve a 127.0.0.1.
- CA intacta y sin certificados nuevos.
- Logs sin errores nuevos.
- Sin puertos nuevos; 80/9084 en loopback; 9001 igual que la línea base.
- Sin endpoints de diagnóstico permanentes.
- Backup 91/91 intacto.

Cualquier FAIL obliga a rollback.

## 4. Condiciones de la clasificación

La clasificación `APTO CON CONDICIONES` es válida solo si se cumplen:

1. Autorización escrita y aceptación explícita de que la sustitución **no está soportada**.
2. Ventana de 30 min y responsables de ejecución/rollback identificados.
3. Backup 91/91 verificado y copia inmediata `php84.old`.
4. Reemplazo completo de los 74 archivos funcionales; `php.ini` preservado.
5. Actualización de `php.json` a 8.4.27/27.
6. Prohibición de `herd php:update 8.4` y de actualizar Herd durante S0-B.
7. Cero procesos `Herd`, `nginx` y `php-cgi` antes de mover archivos.
8. Pruebas V1-V24 con evidencia.
9. Rollback R1/R2 disponible y criterios de aborto aceptados.
10. No modificar PATH, ACL, firewall, proyectos ni DLL externas.
11. Monitoreo posterior y prohibición de aceptar el aviso de actualización de PHP.
12. Si falla un criterio obligatorio: rollback y no declarar éxito.

Sin estas condiciones, la clasificación debe ser **NO APTO**.

## 5. Qué autoriza este informe

Este informe **no autoriza**:

- Ejecutar S0-B.
- Reemplazar PHP o DLL.
- Detener o reiniciar servicios.
- Modificar `php.ini`, `php.json`, Nginx o proyectos.
- Ejecutar rollback.
- Actualizar Herd.
- Cambiar PATH, ACL o firewall.

Solo documenta la viabilidad, el procedimiento, el rollback, la validación y los riesgos para solicitar una autorización separada.

## 6. Documentación de la fase

1. `FASE-0.4.5-ESTADO-INICIAL.md`
2. `FASE-0.4.5-COMPATIBILIDAD-HERD.md`
3. `FASE-0.4.5-PROCEDIMIENTO-S0-B.md`
4. `FASE-0.4.5-PLAN-ROLLBACK.md`
5. `FASE-0.4.5-VALIDACION-POSTERIOR.md`
6. `FASE-0.4.5-MATRIZ-DE-RIESGOS.md`
7. `FASE-0.4.5-INFORME-EJECUTIVO.md`

## 7. Conclusión

**Clasificación final: APTO CON CONDICIONES.**

La sustitución es viable y el plan es ejecutable, pero no es una operación soportada ni de bajo riesgo. Antes de S0-B debe aceptarse por escrito el riesgo de actualización de Herd, la ausencia de rollback activo probado y la cobertura limitada de pruebas. La documentación no sustituye la autorización.
