# Fase 0.3 — Validación de compatibilidad PHP, Laravel y Composer

- Fecha de auditoría: 2026-11-10
- Alcance: PHP 8.5.12 / 8.4.27 / 8.3.36, extensiones, Herd, Laravel, Composer y Node.
- Estado: validación documental y de inventario. No se instaló ni actualizó ningún componente.
- Limitación principal: el proyecto MB Barber todavía no contiene código ni `composer.json`; no es posible validar dependencias reales.

## 1. Decisión propuesta

| Componente | Objetivo primario | Alternativa conservadora | Mínimo aceptable |
|---|---|---|---|
| PHP CLI | 8.5.12 NTS x64 | 8.4.27 NTS x64 | 8.3.36 NTS x64 |
| PHP web/Herd | 8.5.12 NTS x64 | 8.4.27 NTS x64 | 8.3.36 NTS x64 |
| Composer | 2.11.2 | 2.11.2 | 2.11.2 |
| Node | 24.22.2 LTS | 24.16.0 actual | 24.x LTS |
| Laravel | 13.x | 12.x | 12.x con soporte |

**Recomendación de Fase 0.3:** CLI y web pueden usar PHP 8.5.12, pero son dos entornos separados. Actualizar `php-cgi.exe` no corrige el `php.exe` de la terminal, y actualizar el CLI no corrige el runtime web. Cada uno requiere verificación propia de versión, DLL de Brotli, extensiones y `php.ini`.

| Entorno | Atiende | Verificación independiente |
|---|---|---|
| Web | Nginx/Adminer | `php-cgi.exe -v`, workers, cabecera HTTP, DLL |
| CLI | Terminal y Composer | `where php`, `php -v`, `php -m`, `php --ini`, DLL |

La decisión previa de Etapa 4.1 (CLI 8.5.12 / web 8.4.27) sigue siendo válida como opción conservadora. Unificar en 8.5.12 reduce divergencias, pero solo se acepta después de validar ambos entornos por separado.

Nunca usar como estado final:

- PHP 8.4.23
- PHP 8.3.33
- Composer 2.10.1/2.10.2/2.11.1
- Cualquier build Windows sin el sufijo `-1` de octubre de 2026

## 2. Soporte de las ramas PHP

| Rama | Versiones corregidas | Soporte | Observación |
|---|---|---|---|
| 8.5 | 8.5.12 | Activa | Recomendada para proyecto nuevo |
| 8.4 | 8.4.27 | Seguridad/bugfix | Alternativa conservadora |
| 8.3 | 8.3.36 | Solo seguridad | Mínimo si hay dependencias incompatibles |
| 8.2 | 8.2.35 | Solo seguridad | No recomendada para proyecto nuevo |
| 8.1 y anteriores | Sin fix | EOL | No usar |

Los paquetes oficiales de Windows con el fix de Brotli son:

```text
php-8.5.12-1-nts-Win32-vs17-x64.zip
php-8.4.27-1-nts-Win32-vs17-x64.zip
php-8.3.36-1-nts-Win32-vs16-x64.zip
```

SHA-256 oficiales:

```text
2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723  php-8.5.12-1-nts-Win32-vs17-x64.zip
dbae154a0a89791f36c3d48e68bae797878333e7d6cb5721e74617de59b63ab7  php-8.4.27-1-nts-Win32-vs17-x64.zip
1a097d52b7a68622cdc723073b61cc70caf79c941218ff65b2d8441dbc6b10d4  php-8.3.36-1-nts-Win32-vs16-x64.zip
```

### 2.1 Verificación de Brotli 1.2.1

El nombre `-1` y `php -v` no son prueba suficiente. Para aceptar un paquete:

1. Verificar el SHA-256 del ZIP contra el oficial.
2. Extraer el ZIP a una carpeta temporal.
3. Comparar por SHA-256 `brotlidec.dll` y `brotlicommon.dll` del ZIP con los instalados.
4. Si no hay DLL separadas, comparar `php_curl.dll` y el hash del paquete completo.
5. Revisar `VersionInfo` si declara versión; el valor esperado es 1.2.1.
6. Confirmar fechas posteriores al 2026-10-26.
7. Registrar hashes antes/después.

`curl_version()` solo demuestra soporte Brotli, no la versión. Las notas de reconstrucción y fuentes secundarias indican 1.2.1 en los paquetes `-1`, pero la verificación local contra el ZIP sigue pendiente.

## 3. Laravel

| Laravel | PHP mínimo/máximo | Soporte de seguridad | Estado |
|---|---|---|---|
| 13 | 8.3–8.5 | Hasta 2028-03-17 | Recomendado |
| 12 | 8.2–8.5 | Hasta 2027-02-24 | Válido |
| 11 | 8.2–8.4 | Terminó 2026-03-12 | No usar |
| 10 y anteriores | — | EOL | No usar |

Conclusión:

- Laravel 13 es compatible con PHP 8.5.12 y 8.4.27.
- Laravel 13 requiere PHP 8.3 como mínimo; por tanto PHP 8.3.36 también es viable si se necesita una rama más conservadora.
- Al crear el proyecto hay que revisar helpers globales y polyfills de compatibilidad; un polyfill para PHP 8.5 puede definir funciones como `array_first()`/`array_last()` y entrar en conflicto con helpers heredados. Es un riesgo de migración, no del entorno actual.
- No hay código Laravel en MB Barber, por lo que no se puede validar `composer.lock`, paquetes, providers, Sail, Octane, Horizon ni integraciones.

## 4. Extensiones

### 4.1 Requeridas por Laravel 13 y Composer

| Extensión | Motivo | `C:\php` 8.3.33 | Herd 8.4.23 | Requerida en 8.5 |
|---|---|---:|---:|---|
| `ctype` | Laravel/Composer | Sí | Sí | Sí |
| `curl` | HTTP/Composer | Sí | Sí | Sí |
| `dom` | Laravel/XML | Sí | Sí | Sí |
| `fileinfo` | Subidas/Composer | Sí | Sí | Sí |
| `filter` | Laravel | Sí | Sí | Sí |
| `hash` | Laravel | Sí | Sí | Sí |
| `mbstring` | Laravel | Sí | Sí | Sí |
| `openssl` | Composer/TLS | Sí | Sí | Sí |
| `pcre` | Laravel | Sí | Sí | Sí |
| `PDO` | Base de datos | Sí | Sí | Sí |
| `session` | Laravel | Sí | Sí | Sí |
| `tokenizer` | Laravel | Sí | Sí | Sí |
| `xml` | Laravel | Sí | Sí | Sí |
| `zip` | Composer | Sí | Sí | Sí |
| `phar` | Composer | Sí | Sí | Sí |

### 4.2 Recomendadas para el stack

| Extensión | Uso | `C:\php` | Herd 8.4 | Acción |
|---|---|---:|---:|---|
| `bcmath` | Cálculos | Sí | Sí | Mantener |
| `exif` | Imágenes | Sí | Sí | Mantener |
| `gd` | Imágenes | Sí | Sí | Mantener |
| `intl` | i18n | Sí | Sí | Mantener |
| `pdo_mysql` | MySQL | Sí | Sí | Mantener |
| `pdo_pgsql` | PostgreSQL | Sí | Sí | Mantener |
| `pgsql` | PostgreSQL | Sí | Sí | Mantener |
| `pdo_sqlite` | SQLite | Sí | Sí | Mantener |
| `sqlite3` | SQLite | Sí | Sí | Mantener |
| `sodium` | Criptografía | Sí | Sí | Mantener |
| `sockets` | Redes | Sí | Sí | Mantener |
| `opcache` | Rendimiento | No cargado | Sí | Activar en CLI/web |
| `fileinfo` | MIME | Sí | Sí | Mantener |

### 4.3 Opcionales

| Extensión | Uso | Estado actual | Acción |
|---|---|---|---|
| `redis` | Cache/colas | Solo Herd 8.4 | Instalar versión 8.5-compatible si el proyecto la usa |
| `mongodb` | MongoDB | Solo Herd 8.4 | Instalar versión 8.5-compatible si el proyecto la usa |
| `xdebug` | Depuración | No cargada | No instalar en producción; opcional en desarrollo |
| `imagick` | Imágenes | No cargada | Solo si el proyecto lo exige |
| `mysqli` | MySQL legacy | Solo Herd 8.4 | No necesario con PDO |
| `soap` | SOAP | Solo Herd 8.4 | Solo si el proyecto lo exige |
| `ffi` | FFI | Solo Herd 8.4 | No usar en producción |

### 4.4 OPcache en PHP 8.5

Desde PHP 8.5, OPcache está integrado en el binario y siempre se carga. Ya no se produce `php_opcache.dll`. Por tanto:

- No agregar `zend_extension=opcache` ni `zend_extension=php_opcache.dll` en PHP 8.5.
- Sí se pueden usar `opcache.enable`, `opcache.enable_cli`, `opcache.memory_consumption`, `opcache.jit`, etc.
- En Herd 8.4 actual, OPcache se carga como extensión compartida y `opcache.enable_cli=Off`.
- Para CLI de desarrollo/pruebas se puede activar `opcache.enable_cli=1`; no es obligatorio para el fix de seguridad.

## 5. Herd y ABI de extensiones

- Herd 1.29.0 soporta PHP 8.5 desde la versión 1.24.0.
- Herd instala cada PHP en `%USERPROFILE%\.config\herd\bin\phpXX`, con su propio `php.ini` y sus DLL.
- Las extensiones actuales `php_herd-8.4.dll`, `php_redis-8.4.dll` y `php_mongodb-8.4.dll` son para la ABI 8.4.
- **No copiar** esas DLL a `php85`. Herd debe instalar las versiones 8.5 correspondientes; si no las ofrece, no se debe forzar la carga.
- Herd 2.1.1 existe en el changelog oficial (2026-11-06) y en la descarga oficial de Windows. La documentación oficial describe la actualización desde la bandeja o la configuración y `herd php:update` para PHP.
- No se actualiza Herd 2.1.1 sin verificar disponibilidad, notas, compatibilidad con Windows, procedimiento soportado, firma, hash, backup y autorización.
- Si Herd 1.29.0 no ofrece 8.5.12/8.4.27 con Brotli corregido, primero se evalúa la compuerta de Herd 2.1.1; si no se supera, no se actualiza y se documenta el bloqueo.
- Herd 2.1.1 actualiza el bundle de CA y el Composer incluido.
- Herd 1.29.0 tiene `autoUpdate=false`; la actualización debe ser manual y autorizada.

## 6. Composer

- Composer 2.11.2 es la última estable al 2026-11-10. `getcomposer.org/download` la muestra como “Latest” con SHA-256 `dd158c0...`.
- El changelog oficial indica 2026-11-11 y la tabla de descargas 2026-11-10; la diferencia es de fecha/zona horaria. Disponibilidad oficial confirmada.
- Requiere PHP >= 7.2.5; funciona con 8.5.12 y 8.4.27.
- Corrige las vulnerabilidades de Composer 2.11.1 y actualiza el `symfony/filesystem` incluido.
- No se debe usar 2.11.1: su `symfony/filesystem` 5.4.54 está afectado por `GHSA-6prc-h956-hxjq`.
- El proyecto puede seguir usando sus propias dependencias de `symfony/filesystem`; la actualización del PHAR no actualiza el `composer.lock` del proyecto.
- No instalar hasta verificar hash y firma `.asc` y hasta que el PHP CLI esté corregido.

## 7. Node y frontend

- Node actual: 24.16.0, npm 11.13.0.
- NVM actual: 1.1.11 bajo `C:\Users\User\.config\herd\bin\nvm`.
- `NVM_SYMLINK=C:\Program Files\nodejs`, que no es un symlink de NVM.
- Herd exige su propio NVM; no reutiliza instalaciones externas.
- Objetivo: Node 24.22.2 LTS, npm 11.19.1.
- Herd 1.30.0 añade soporte explícito de Node.js 24 LTS. Si Herd 1.29.0 no ofrece 24.22.2, actualizar Herd o mantener 24.16.0 hasta la fase de Node.
- Node no forma parte del fix PHP2Shell y no debe actualizarse en la misma ventana sin necesidad.

## 8. Bases de datos y servicios

| Servicio | Estado | Compatibilidad |
|---|---|---|
| MySQL 8.0.46 | Instalado, puerto 3306 | Compatible con Laravel 13 y `pdo_mysql` |
| PostgreSQL | No instalado | `pdo_pgsql`/`pgsql` disponibles; `libpq` incluido |
| Redis | No instalado | Extensión `phpredis` disponible en Herd 8.4; validar 8.5 |
| SQLite | Disponible | `pdo_sqlite` y `sqlite3` presentes |
| Docker | Detenido | No usar para esta remediación |

`pdo_pgsql` requiere `libpq` 10.0 o superior desde PHP 8.4. Las DLL de Herd incluyen `libpq.dll`; validar la versión si se usa PostgreSQL.

## 9. Riesgos de compatibilidad

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| Extensión de Herd 8.4 copiada a 8.5 | Media si se hace manual | Alta | Instalar PHP 8.5 desde Herd; no copiar DLL |
| `php_redis`/`php_mongodb` sin build 8.5 | Media | Media | Validar versiones compatibles antes de usar |
| OPcache duplicado en 8.5 | Media | Baja | Quitar `zend_extension=opcache` |
| Diferencias CLI 8.5 vs web 8.4 | Media | Media | Verificar ambos por separado; unificar solo tras validar cada uno |
| Laravel 13 con helpers globales y polyfill 8.5 | Baja | Media | Revisar `array_first`/`array_last` al crear el proyecto |
| Dependencias del proyecto aún desconocidas | Alta | Alta | Crear `composer.json` y ejecutar `composer check-platform-reqs` |
| Node/NVM bajo perfil `User` | Alta | Media | Mover NVM a `desoft` o actualizar Herd antes de retirar `User` |
| MySQL expuesto en 3306 | Media | Alto | Revisar binding/firewall en fase separada |

## 10. Checklist de validación

Antes de declarar compatible:

```text
[ ] PHP CLI: php -v muestra 8.5.12 o 8.4.27
[ ] PHP web: php-cgi -v muestra 8.5.12 o 8.4.27
[ ] DLL de Brotli del CLI coinciden con el ZIP oficial -1
[ ] DLL de Brotli del web coinciden con el ZIP oficial -1
[ ] php -m contiene las extensiones requeridas
[ ] composer --version muestra 2.11.2
[ ] composer diagnose no reporta advisories de Composer
[ ] Herd sirve Adminer con la versión nueva
[ ] Adminer responde sin X-Powered-By: PHP/8.4.23
[ ] Laravel 13 responde en CLI y web
[ ] Las pruebas del proyecto pasan
[ ] Redis/PostgreSQL funcionan si el proyecto los usa
[ ] No queda ninguna instalación 8.4.23/8.3.33 en uso
```

## 11. Conclusión

PHP 8.5.12 es compatible con el stack objetivo y es la opción recomendada para un proyecto nuevo. PHP 8.4.27 es la alternativa conservadora si aparece una dependencia incompatible. En ambos casos, el requisito no negociable es reemplazar 8.4.23/8.3.33 por un paquete Windows `-1` y actualizar Composer a 2.11.2.
