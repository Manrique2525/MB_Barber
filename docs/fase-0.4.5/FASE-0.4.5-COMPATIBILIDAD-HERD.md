# Fase 0.4.5 - Compatibilidad real con Herd 1.29.0

- Fecha: 2026-11-12
- Estado: **análisis estático y de comportamiento observable; sin modificar Herd ni el runtime.**
- Objetivo: determinar si Herd 1.29.0 puede ejecutar el paquete oficial PHP 8.4.27-1 en lugar del runtime 8.4.23 actual.
- Regla: una prueba aislada con Nginx no demuestra por sí sola la integración con Herd.

## 1. Evidencia utilizada

| Fuente | Uso |
|---|---|
| `C:\Program Files\Herd\Herd.exe` 1.29.0 | Versión y hash de la aplicación |
| `C:\Program Files\Herd\resources\app.asar` | Bundle Electron; lógica principal en `out\main\index.jsc` |
| `...\out\main\index.jsc` | Strings de clases, rutas, endpoints y mensajes |
| `C:\Users\desoft\.config\herd\bin\herd.phar` | Código PHP del CLI de Herd |
| `C:\Users\desoft\.config\herd\config\php.json` | Metadatos de versión instalada |
| Procesos y puertos activos | Comportamiento real de arranque |
| Prueba aislada 0.4.4 | Compatibilidad binaria Nginx/PHP |

La lógica principal de la aplicación está compilada como bytecode V8 (`.jsc`), no como JavaScript fuente. Por eso se combinaron strings del bundle, código del CLI y comportamiento observable. Las conclusiones se marcan como confirmadas, inferidas o pendientes.

## 2. Cómo selecciona Herd la versión PHP

### 2.1 Ruta y normalización

El CLI de Herd confirma esta lógica:

```php
$phpVersion = "php".str_replace(['@', '.'], '', $phpVersion); // php@8.1 -> php81
if ($this->files->exists(HERD_HOME_PATH."/bin/{$phpVersion}/php.exe")) {
    return HERD_HOME_PATH."/bin/{$phpVersion}/php.exe";
}
```

Para `8.4`, la ruta esperada es:

```text
C:\Users\desoft\.config\herd\bin\php84\php.exe
```

Herd no instala PHP en `C:\php` para el servicio web. `C:\php` y el CLI del PATH están fuera del alcance de S0-B.

### 2.2 Metadatos

`C:\Users\desoft\.config\herd\config\php.json` contiene:

```json
{
	"installed_8.4": "8.4.23",
	"installed_internal_8.4": 23
}
```

El bundle contiene las propiedades `PhpVersionStore`, `PHPVersion`, `phpVersionConfigPath`, `phpConfigPath`, `phpDebugVersionConfigPath`, `installedPHPVersions`, `detectPHPBinary`, `ensurePhpIsConfigured`, `installPHP` y `usePHP`.

Interpretación:

- `php.json` es el almacén de la versión instalada por ciclo.
- `installed_8.4` guarda la versión completa mostrada.
- `installed_internal_8.4` guarda el número interno usado para comparar actualizaciones.
- La ruta del ejecutable se resuelve por convención `bin\php<cycle>`.
- Herd puede detectar el binario (`detectPHPBinary`), pero también conserva metadatos propios.

**Estado:** ruta y metadatos confirmados; la prioridad exacta entre detección y metadatos es inferida.

### 2.3 Versión activa

`config.json` contiene `"activeVersion": "8.4"`. La API local responde:

```text
GET http://127.0.0.1:9001/php-version -> 8.4
```

El proceso activo confirma la selección:

```text
C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe -b 127.0.0.1:9084
```

**Estado:** confirmado.

## 3. Cómo arranca Herd PHP-CGI

### 3.1 Comando y puerto

| Dato | Valor confirmado |
|---|---|
| Ejecutable | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` |
| Argumento | `-b 127.0.0.1:9084` |
| SAPI | `cgi-fcgi` |
| Puerto base | 9000 |
| Ciclo PHP | 84 |
| Cálculo | `9000 + 84 = 9084` |

El puerto se deriva de `basePhpPort` y del ciclo. `debug.conf` mantiene `$herd_sock` y `$herd_sock_84` en `127.0.0.1:9084`; no hay un socket Unix en Windows.

### 3.2 Procesos

Snapshot confirmado:

- Un proceso maestro `php-cgi` (PID 16984), hijo de `Herd.exe` (PID 11368).
- Cuatro procesos hijos de PHP-CGI.
- El conjunto usa el mismo comando y puerto.

El bundle contiene `PHP_FCGI_CHILDREN` y `PHP_INI_SCAN_DIR`. En una ejecución manual de `php-cgi` esas variables no aparecen en el proceso, por lo que no se debe afirmar que Herd las exporte siempre. Lo confirmado es el número de procesos y el comando de arranque.

**Estado:** comando y jerarquía confirmados; variables de entorno internas no confirmadas.

### 3.3 Configuración INI

Herd carga el `php.ini` del directorio de la versión:

```text
C:\Users\desoft\.config\herd\bin\php84\php.ini
```

El CLI confirma además estas rutas:

| Uso | Ruta |
|---|---|
| `php.ini` web | `.config\herd\bin\php84\php.ini` |
| INI de depuración | `.config\herd\config\php\84\debug\debug.ini` |
| CA de Herd | `.config\herd\config\php\cacert.pem` |
| `openssl.cnf` auxiliar | `.config\herd\openssl.cnf` |
| `openssl.cnf` del runtime | `.config\herd\bin\php84\extras\ssl\openssl.cnf` |

En el estado actual no existe `config\php\84\debug\debug.ini` ni una sesión Xdebug activa. `debug.conf` apunta al mismo puerto 9084.

**Estado:** ruta `php.ini` confirmada; la ruta de debug está confirmada por el CLI y no se usa actualmente.

## 4. Cómo carga Herd las extensiones

`php.ini` carga:

- Extensiones internas del runtime (`ext\php_*.dll`).
- OPcache mediante `zend_extension=opcache`.
- Tres DLL externas con ruta absoluta:
  - `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\php_herd-8.4.dll`
  - `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\php_redis-8.4.dll`
  - `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\php_mongodb-8.4.dll`

Las DLL externas no están dentro de `bin\php84` y no deben copiarse ni reemplazarse en S0-B. Pertenecen a Herd y están compiladas para PHP 8.4 NTS x64.

La prueba aislada 0.4.4 cargó correctamente `herd` 1.0.0, `redis` 6.1.0 y `mongodb` 1.21.2 con PHP 8.4.27-1. Eso demuestra compatibilidad binaria fuera de Herd; no demuestra que Herd no las recargue o regenere.

**Estado:** carga actual confirmada; compatibilidad ABI con el oficial validada en aislado.

## 5. Cómo configura Herd Nginx/FastCGI

`C:\Users\desoft\.config\herd\config\nginx\herd.conf` usa:

```nginx
fastcgi_pass $herd_sock;
```

`debug.conf` resuelve:

```nginx
$herd_sock     -> 127.0.0.1:9084
$herd_sock_84  -> 127.0.0.1:9084
```

No hay sitios de proyecto. Solo existe Adminer:

```text
database.herd.test -> 127.0.0.1:80 -> Nginx -> 127.0.0.1:9084
```

La raíz sin Host devuelve 404 y Adminer devuelve 200, ambos con `X-Powered-By: PHP/8.4.23`.

**Estado:** confirmado.

## 6. Registro, actualización y reemplazo

### 6.1 Mecanismos observados

El bundle y el CLI exponen:

- `install-php/{version}`
- `update-php/{version}`
- `restart-php/{version}`
- `use-php/{version}`
- `php-installed/{version}`
- `php-versions`
- `php-version`

El CLI implementa `updatePHP()` y `installPHP()` contra la API de la aplicación. La aplicación descarga el paquete que Herd distribuye y lo instala en `bin\php<cycle>`.

### 6.2 ¿Existe registro de un paquete oficial arbitrario?

No se encontró un mecanismo soportado para registrar un ZIP oficial externo. El flujo nativo es:

```text
Herd descarga su propio paquete -> extrae -> registra metadatos -> reinicia PHP
```

No hay una opción documentada del tipo “usar este directorio PHP arbitrario”. Por tanto, S0-B sería una sustitución manual no soportada por Herd.

### 6.3 ¿Herd valida firma o hash del runtime?

Se buscaron cadenas y rutas relacionadas con `sha`, `checksum`, `signature`, `integrity`, `verify`, `authenticode`, `manifest` y `hash`.

Resultado:

- No se encontró una validación SHA-256 del runtime PHP en el bundle.
- Las cadenas de firma/`signature` corresponden a ZIP y a otros componentes.
- No se puede concluir que Herd valide Authenticode del runtime; los binarios actuales y oficiales figuran como `NotSigned`.

**Estado:** no se observó validación de hash/firma del runtime; no es una garantía de que no exista una validación no visible en el bytecode.

### 6.4 Qué ocurre al reemplazar el runtime

Escenarios:

| Escenario | Efecto esperado | Estado |
|---|---|---|
| Reemplazo en caliente con PHP-CGI activo | Archivos bloqueados; fallo parcial o inconsistente | **NO PERMITIDO** |
| Reemplazo con Herd detenido y `php.json` actualizado | Herd arranca con el nuevo `php-cgi.exe`; metadatos coherentes | **INFERIDO, A VALIDAR EN S0-B** |
| Reemplazo con Herd detenido y `php.json` sin actualizar | Binario nuevo, UI/metadatos podrían seguir mostrando 8.4.23 y ofrecer actualización | **INFERIDO, EVITABLE** |
| `herd php:update 8.4` después de S0-B | Herd reinstala su paquete y sobrescribe el oficial; vuelve Brotli 1.2.0 | **RIESGO CONFIRMADO** |
| Actualización de Herd a 2.x | Puede cambiar rutas, metadatos o regenerar configuración | **RIESGO SEPARADO** |

### 6.5 ¿Herd regenera `php.ini`?

No se encontró evidencia de que Herd regenere `php.ini` en cada arranque. La evidencia apunta a que lo crea o copia durante la instalación/actualización de la versión. El `php.ini` actual conserva personalizaciones de Herd (CA y DLL externas), lo que sugiere que no se sobrescribe en cada inicio.

**Estado:** inferido. La conservación de `php.ini` es obligatoria en el procedimiento y se valida después de arrancar.

## 7. Matriz de compatibilidad

| Área | Resultado | Evidencia |
|---|---|---|
| Ruta esperada `bin\php84` | **COMPATIBLE** | CLI y proceso activo |
| `php.exe` para CLI incidental | **COMPATIBLE** | Ruta confirmada |
| `php-cgi.exe` FastCGI | **COMPATIBLE** | Prueba aislada 0.4.4 |
| SAPI `cgi-fcgi` | **COMPATIBLE** | Prueba aislada |
| NTS x64 / VC17 | **COMPATIBLE** | Paquete oficial |
| Puerto y comando `-b` | **COMPATIBLE** | Proceso activo y prueba aislada |
| `php.ini` y CA | **COMPATIBLE CON PRESERVACIÓN** | `php.ini` actual y CA |
| Extensiones internas | **COMPATIBLE** | Paquete oficial |
| DLL externas Herd | **COMPATIBLE** | Prueba aislada |
| Nginx 1.25.2 | **COMPATIBLE** | Prueba aislada |
| Metadatos `php.json` | **REQUIERE ACTUALIZACIÓN** | Formato actual |
| Registro de paquete oficial | **NO SOPORTADO** | Sin mecanismo encontrado |
| Detección tras reemplazo | **PENDIENTE** | Requiere S0-B |
| Rollback activo | **PENDIENTE** | Solo staging 0.4.4 |
| Actualización nativa futura | **RIESGO** | Reinstala paquete Herd |
| Authenticode | **OBSERVACIÓN** | `NotSigned` |

## 8. Comparación del runtime actual con el oficial

Comparación de `C:\Users\desoft\.config\herd\bin\php84` contra el paquete oficial extraído:

| Dato | Valor |
|---|---|
| Archivos activos | 75 |
| Archivos oficiales | 79 |
| Archivos comunes | 74 |
| Hashes idénticos | 4 |
| Hashes diferentes | 70 |
| Solo en activo | `php.ini` |
| Solo en oficial | 3 SBOM, `php.ini-development`, `php.ini-production` |

Esto confirma que no basta con cambiar `php-cgi.exe`, `php.exe` y `php8.dll`: las dependencias y extensiones también cambian. El reemplazo debe ser del conjunto completo, preservando únicamente `php.ini`.

## 9. Conclusión de compatibilidad

**Herd 1.29.0 debería poder ejecutar el paquete oficial 8.4.27-1 si se sustituye el directorio completo y se actualizan los metadatos, porque la integración se basa en una ruta convencional, un `php.ini` y un proceso `php-cgi` con puerto fijo.**

Pero no es una integración soportada:

- No existe un mecanismo oficial para registrar el ZIP oficial.
- La detección tras el reemplazo no está probada dentro de Herd.
- Herd puede sobrescribir el runtime con una actualización nativa.
- La actualización de la aplicación Herd es un riesgo separado.
- El rollback activo no está probado.

La compatibilidad técnica es **alta y verificable en S0-B**, pero la clasificación correcta es **APTO CON CONDICIONES**, no compatibilidad certificada por el fabricante.
