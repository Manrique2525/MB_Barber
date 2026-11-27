# Fase 0.4.6 - Compatibilidad con Herd 1.29.0

- Fecha: 2026-11-13
- Estado: **análisis estático y de comportamiento observable; sin modificar Herd ni el runtime.**
- Objetivo: auditar la conclusión de compatibilidad de 0.4.5 y separar lo confirmado, lo inferido y lo pendiente.
- Regla: la prueba aislada con Nginx no demuestra la integración real con Herd.

## 1. Evidencia disponible

| Fuente | Uso | Estado |
|---|---|---|
| `C:\Program Files\Herd\Herd.exe` 1.29.0 | Versión, hash y comportamiento | Confirmado |
| `app.asar` y `out\main\index.jsc` | Rutas, clases, endpoints y mensajes | Parcial: bytecode V8 |
| `C:\Users\desoft\.config\herd\bin\herd.phar` | CLI, rutas y comandos | Confirmado |
| `config\php.json` | Metadatos de versión | Confirmado |
| Procesos y puertos activos | Comando FastCGI y jerarquía | Confirmado |
| Prueba aislada 0.4.4 | Compatibilidad binaria Nginx/PHP | Confirmado fuera de Herd |
| S0-B | Integración real con Herd | **No ejecutado** |

La lógica principal de Herd está compilada como bytecode V8. Las conclusiones sobre prioridad interna, regeneración de configuración y validación de runtime son inferidas, no certificadas.

## 2. Cómo selecciona y arranca Herd PHP

### 2.1 Ruta y metadatos

El CLI confirma la convención:

```php
$phpVersion = "php" . str_replace(['@', '.'], '', $phpVersion);
HERD_HOME_PATH . "/bin/{$phpVersion}/php.exe"
```

Para `8.4`, la ruta es:

```text
C:\Users\desoft\.config\herd\bin\php84
```

`config\php.json` contiene:

```json
{
	"installed_8.4": "8.4.23",
	"installed_internal_8.4": 23
}
```

El objetivo es:

```json
{
	"installed_8.4": "8.4.27",
	"installed_internal_8.4": 27
}
```

**Estado:** ruta y formato confirmados; la prioridad exacta entre detección del binario y metadatos es inferida.

### 2.2 Proceso FastCGI

| Dato | Valor confirmado |
|---|---|
| Ejecutable | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` |
| Argumento | `-b 127.0.0.1:9084` |
| SAPI | `cgi-fcgi` |
| Procesos | 1 maestro + 4 hijos |
| Padre | `Herd.exe` principal |
| Puerto base | 9000 |
| Cálculo | `9000 + 84 = 9084` |

**Estado:** confirmado.

### 2.3 `php.ini`

Herd carga el `php.ini` del directorio de la versión:

```text
C:\Users\desoft\.config\herd\bin\php84\php.ini
```

Rutas relevantes:

| Uso | Ruta |
|---|---|
| `php.ini` web | `.config\herd\bin\php84\php.ini` |
| CA de Herd | `.config\herd\config\php\cacert.pem` |
| `openssl.cnf` auxiliar | `.config\herd\openssl.cnf` |
| `openssl.cnf` del runtime | `.config\herd\bin\php84\extras\ssl\openssl.cnf` |

El `php.ini` actual conserva personalizaciones de Herd: CA, rutas absolutas de las DLL externas, `extension_dir = "ext"` y OPcache. No se encontró evidencia de que Herd lo regenere en cada arranque; la evidencia apunta a que lo crea o copia al instalar o actualizar una versión.

**Estado:** ruta confirmada; no regeneración en cada arranque es inferida.

## 3. Extensiones y DLL externas

`php.ini` carga:

- Extensiones internas desde `ext\*.dll`.
- OPcache con `zend_extension=opcache`.
- Tres DLL externas con ruta absoluta:
  - `php_herd-8.4.dll`
  - `php_redis-8.4.dll`
  - `php_mongodb-8.4.dll`

La prueba aislada 0.4.4 cargó `herd` 1.0.0, `redis` 6.1.0 y `mongodb` 1.21.2 con PHP 8.4.27-1. Eso demuestra compatibilidad binaria fuera de Herd; no demuestra que Herd no las recargue, reemplace o invalide.

**Estado:** carga actual confirmada; compatibilidad ABI en aislado validada; integración dentro de Herd pendiente.

## 4. Nginx y FastCGI

`herd.conf` usa:

```nginx
fastcgi_pass $herd_sock;
```

`debug.conf` resuelve `$herd_sock` y `$herd_sock_84` a `127.0.0.1:9084`.

Estado actual:

```text
database.herd.test -> 127.0.0.1:80 -> Nginx 1.25.2 -> 127.0.0.1:9084
```

No hay sitios de proyecto. Solo Adminer y la raíz sin Host.

**Estado:** confirmado.

## 5. Registro, actualización y validación

### 5.1 Mecanismos observados

El bundle y el CLI exponen:

- `install-php/{version}`
- `update-php/{version}`
- `restart-php/{version}`
- `use-php/{version}`
- `php-installed/{version}`
- `php-versions`
- `php-version`

El flujo nativo es:

```text
Herd descarga su paquete -> extrae -> registra metadatos -> reinicia PHP
```

### 5.2 ¿Existe registro de un ZIP oficial arbitrario?

**No se encontró.** No hay una opción documentada del tipo “usar este directorio PHP arbitrario”. S0-B sería una sustitución manual no soportada.

### 5.3 ¿Herd valida firma o hash del runtime?

No se encontró una validación SHA-256 del runtime PHP en el bundle. Las cadenas de firma corresponden a ZIP y otros componentes. Los binarios actuales y oficiales figuran como `NotSigned`.

**Estado:** no se observó validación; no es una garantía de que no exista una validación no visible en el bytecode.

### 5.4 ¿Herd regenera `php.ini`?

No se encontró evidencia de regeneración en cada arranque. El `php.ini` conserva personalizaciones de Herd. La conservación es obligatoria y se valida después de arrancar.

**Estado:** inferido.

## 6. Matriz de compatibilidad

| Área | Resultado | Evidencia | Falta |
|---|---|---|---|
| Ruta `bin\php84` | **COMPATIBLE** | CLI y proceso activo | Nada |
| `php.exe` incidental | **COMPATIBLE** | Ruta confirmada | Nada |
| `php-cgi.exe` FastCGI | **COMPATIBLE** | Prueba aislada 0.4.4 | Integración Herd |
| SAPI `cgi-fcgi` | **COMPATIBLE** | Prueba aislada | Nada |
| NTS x64 / VC17 | **COMPATIBLE** | Paquete oficial | Nada |
| Puerto y comando `-b` | **COMPATIBLE** | Proceso activo | Nada |
| `php.ini` y CA | **COMPATIBLE CON PRESERVACIÓN** | `php.ini` actual | Validar tras arranque |
| Extensiones internas | **COMPATIBLE** | Paquete oficial | Integración Herd |
| DLL externas Herd | **COMPATIBLE EN AISLADO** | Prueba 0.4.4 | Integración Herd |
| Nginx 1.25.2 | **COMPATIBLE EN AISLADO** | Prueba 0.4.4 | Integración Herd |
| Metadatos `php.json` | **REQUIERE ACTUALIZACIÓN** | Formato actual | Validar persistencia |
| Registro de paquete oficial | **NO SOPORTADO** | Sin mecanismo | Aceptar riesgo |
| Detección tras reemplazo | **PENDIENTE** | Requiere S0-B | S0-B |
| Rollback activo | **PENDIENTE** | Solo staging | Rollback activo |
| Actualización nativa futura | **RIESGO** | `php:update` reinstala Herd | Mitigación |
| Authenticode | **OBSERVACIÓN** | `NotSigned` | Aceptación |

## 7. API y metadatos observados

| Endpoint | Respuesta |
|---|---|
| `/version` | `1.29.0` |
| `/php-version` | `8.4` |
| `/php-versions` | 8.4 `installed:true`, `latest:"8.4.23"`, `updateAvailable:true` |

La respuesta de `/php-versions` no es coherente con la versión objetivo 8.4.27. No debe usarse `latest` para decidir. El endpoint de actualización de Herd devuelve 8.4.27 con Brotli 1.2.0, por lo que tampoco sirve para S0-B.

**Consecuencia:** después de S0-B, `updateAvailable` podría seguir en `true` o la UI podría mostrar 8.4.23. Eso no invalida el binario, pero debe documentarse y no “corregirse” con `herd php:update 8.4`.

## 8. Integración real: qué falta

La compatibilidad es **alta e inferida**, pero no certificada. Para cerrar G4 se necesita:

1. Sustituir el runtime bajo autorización.
2. Arrancar Herd y verificar que use el nuevo `php-cgi.exe` desde la ruta esperada.
3. Confirmar FastCGI 9084 y 1 maestro + 4 hijos.
4. Confirmar Adminer 200 y raíz 404.
5. Confirmar Brotli 1.2.1, cURL 8.23.0, OpenSSL 3.0.22 y extensiones.
6. Confirmar que Herd no revierte `php.json` ni regenera `php.ini` de forma incompatible.
7. Repetir tras un reinicio de Herd.
8. Probar el rollback activo R1 y, si se autoriza, R2.

Ninguna de estas pruebas se ejecutó en 0.4.6.

## 9. Conclusión

Herd 1.29.0 **debería** poder ejecutar PHP 8.4.27-1 si se sustituye el directorio completo y se actualizan los metadatos, porque la integración se basa en una ruta, un `php.ini` y un proceso `php-cgi` con puerto fijo.

Pero no es una integración soportada, no hay importador oficial, no hay validación de firma/hash y la detección real no está probada. La conclusión correcta es:

**Compatibilidad técnica alta, integración real PENDING, configuración no soportada.**
