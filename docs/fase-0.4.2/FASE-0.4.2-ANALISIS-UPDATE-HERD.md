# Fase 0.4.2 — Análisis de `updateAvailable` y del actualizador de Herd

- Fecha: 2026-11-11
- Estado: **investigación read-only; no se descargó ni instaló ninguna actualización.**
- Resultado: **`updateAvailable:true` corresponde a PHP 8.4.27 empaquetado por Herd, con Brotli 1.2.0. No sirve para S0-B.**
- Herd también ofrece una actualización de aplicación a **2.1.1**; es un cambio mayor separado y no debe combinarse con S0-B.

## 1. Dos actualizaciones distintas

| Actualización | Fuente | Oferta actual | ¿Resuelve S0-B? |
|---|---|---|---|
| PHP 8.4 de Herd | `herdphp.com/api/php-update/...` | 8.4.27, internal 27 | **No**; Brotli 1.2.0 |
| Aplicación Herd | `herdphp.com/api/windows/update...` | 2.1.1 | **No demostrado**; cambio mayor |

`updateAvailable` en `herd php:list --json` pertenece a **PHP**, no a la aplicación Herd.

## 2. Estado local

`php.json`:

```json
{
  "installed_8.4": "8.4.23",
  "installed_internal_8.4": 23
}
```

`herd php:list --json` reporta PHP 8.4 instalado y global, con `updateAvailable:true`.

El runtime web sigue en:

```text
C:\Users\desoft\.config\herd\bin\php84
PHP 8.4.23 (cgi-fcgi) NTS x64
Brotli 1.2.0
```

## 3. Catálogo PHP

### 3.1 Consulta efectiva

Se consultó el endpoint con GET read-only:

```text
https://herdphp.com/api/php-update/8.4/win/23
```

Respuesta:

```json
{"version":"8.4.27","internalVersion":27,"updateAvailable":true}
```

La caché local de Herd contiene la misma familia de URL:

```text
https://herdphp.com/api/php-update/8.4/win/23
https://herdphp.com/api/php-update/8.4/win/0
```

### 3.2 Espejo `latest`

La consulta equivalente contra el espejo devolvió un resultado anómalo:

```text
https://latest.herdphp.com/api/php-update/8.4/win/23
{"version":"8.4.0 RC1","internalVersion":1,"updateAvailable":true}
```

No usar ese resultado para decidir. La URL observada en la caché y la que responde con la versión coherente es `herdphp.com`. El espejo `latest` no debe tratarse como fuente fiable para esta versión.

### 3.3 Descarga

El patrón de descarga es:

```text
https://download.herdphp.com/8.4/php84-win.zip
```

El artefacto local correspondiente tiene:

```text
SHA-256 93BD8A815A52156606FB906D0573437908C61F96E2CC52C03A51E36A41BF5236
PHP 8.4.27
Brotli 1.2.0
```

Conclusión: la actualización nativa de PHP de Herd **no corrige CVE-2026-111497** y no sustituye al oficial `8.4.27-1`.

## 4. Qué modifica la actualización nativa de PHP

La aplicación Herd expone la acción mediante el endpoint local:

```text
http://127.0.0.1:9001/update-php/8.4
```

La CLI la invoca desde `updatePHP()`; no se ejecutó.

La evidencia de código y logs indica que el flujo nativo:

1. Descarga el ZIP de PHP de Herd.
2. Detiene/inicia el servicio PHP-CGI.
3. Respalda `php.ini` antes de actualizar y lo restaura si es necesario.
4. Elimina archivos `.ini` sobrantes.
5. Actualiza la metadata de versión instalada (`php.json`).
6. Puede eliminar el binario PHP anterior y archivos auxiliares.
7. No se encontró evidencia de que reescriba `nginx.conf` como parte de la actualización de PHP.

No se puede afirmar que la actualización sea inocua para Nginx o los servicios: Herd administra el arranque y reinicio de servicios, y la aplicación copia configuración/binarios al iniciar. El punto seguro es:

> No usar `herd php:update 8.4` durante S0-B. Instala Brotli 1.2.0 y modifica el runtime y la metadata fuera de nuestro control.

## 5. Actualización de la aplicación Herd

### 5.1 Oferta

```text
https://herdphp.com/api/windows/update?version=1.29.0
```

Respuesta resumida:

```json
{
  "latest_version": "2.1.1",
  "update_available": true
}
```

La aplicación actual es 1.29.0. La oferta es un salto mayor a 2.1.1.

### 5.2 Cambios relevantes del changelog

El changelog de 2.0/2.1 incluye, entre otros:

- Rediseño de la aplicación y Herd Studio.
- Nuevos ajustes de servidores de desarrollo por sitio.
- Cambios en el puerto del servidor Herd.
- Soporte para PHP 8.6 beta.
- Actualización de Composer, Laravel Installer, Expose y `cacert.pem`.
- Correcciones en `herd php:update`, `herd php:install`, PHP aislado y servicios.
- Corrección de certificados y CA.
- Cambios en el manejo de procesos y servicios.

No se encontró una declaración de que 2.1.1 instale PHP 8.4.27 con Brotli 1.2.1. Tampoco se descargó la aplicación para inspeccionarla.

### 5.3 Qué puede tocar

| Área | Efecto probable |
|---|---|
| Aplicación Herd | Se reemplaza y reinicia |
| `~/.config/herd/bin` | Herd copia binarios actualizados al iniciar |
| Configuración Nginx | Herd copia/regenera plantillas al iniciar |
| `cacert.pem` | Puede actualizarse |
| Composer / Laravel Installer | Puede actualizarse |
| PHP 8.4 instalado | No está demostrado que lo reemplace; no asumirlo |
| Servicios | Herd puede reiniciar Nginx/PHP y servicios auxiliares |

La propia línea base puede quedar inválida después de actualizar Herd. Por eso:

> La actualización de Herd es un cambio separado. No debe ejecutarse antes, durante ni inmediatamente después de S0-B.

## 6. Relación con S0-B

| Escenario | Efecto sobre S0-B |
|---|---|
| `herd php:update 8.4` | **Rechazado**; instala Brotli 1.2.0 y puede revertir el runtime |
| Actualizar Herd a 2.1.1 antes de S0-B | **No recomendado**; cambia la línea base y puede regenerar Nginx/config |
| Actualizar Herd después de S0-B | **Separado**; requiere nueva validación de hashes, PHP y Nginx |
| Mantener `autoUpdate:false` | **Recomendado**; evita cambios no controlados |

## 7. `updateAvailable:false` después de S0-B

Para que `herd php:list` deje de ofrecer actualización, `php.json` debe reflejar:

```json
{
  "installed_8.4": "8.4.27",
  "installed_internal_8.4": 27
}
```

Eso no instala nada; solo corrige la metadata. Debe hacerse de forma atómica en la ventana y verificarse tras el arranque de Herd. Si Herd la revierte a 8.4.23/23, se considera fallo C14/C15 y se activa rollback.

No usar `herd php:update` para conseguir ese estado.

## 8. Conclusión

1. `updateAvailable:true` significa: Herd ofrece PHP **8.4.27** con **Brotli 1.2.0**.
2. La actualización nativa de PHP no cumple el requisito de seguridad de S0-B.
3. La actualización de Herd a 2.1.1 es independiente, mayor y potencialmente invasiva para la línea base.
4. No ejecutar ninguna de las dos durante S0-B.
5. Mantener `autoUpdate:false` y no usar `herd php:update 8.4`.
