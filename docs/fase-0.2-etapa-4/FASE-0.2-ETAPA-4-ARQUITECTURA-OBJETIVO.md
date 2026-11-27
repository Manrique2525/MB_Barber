# FASE 0.2 / ETAPA 4 — Arquitectura objetivo

**Actualizado:** 2026-11-10 tras la validación de compatibilidad 4.1.

**Estado:** diseño aprobable, actualizado tras la Etapa 4.1. No se han ejecutado cambios de ACL, PATH, cuentas, instalaciones ni configuraciones.

**Hallazgo crítico:** PHP 8.4.23 de Herd y PHP 8.3.33 de `C:\php` están afectados por `CVE-2026-109618` y `CVE-2026-109619` ("php2shell"). Deben reemplazarse por PHP 8.5.12 y 8.4.27, respectivamente, antes de considerarse seguros.

**Alcance:** definir la arquitectura destino para separar la cuenta diaria `da_innovadores\desoft` de la cuenta administrativa local `DESOFT\User`, eliminar dependencias de herramientas de desarrollo respecto de `C:\Users\User` y conservar Herd, PHP, Composer, Node, NVM y npm operativos.

## 1. Principios de diseño

1. **Mínimo privilegio:** `desoft` es la cuenta diaria y no debe ser administradora. `DESOFT\User` solo se usa para elevación y administración.
2. **Sin dependencias cruzadas de perfil:** ninguna herramienta usada por `desoft` debe leer, ejecutar o escribir desde `C:\Users\User`.
3. **Binarios compartidos, datos por usuario:** PHP, Composer, Node y Herd se instalan en rutas administradas; configuraciones, cachés, credenciales y paquetes globales quedan bajo el perfil de `desoft`.
4. **Rutas explícitas:** los lanzadores deben invocar el PHP seleccionado por ruta absoluta, no depender de la primera entrada de `PATH`.
5. **Cambios reversibles:** se instala en paralelo, se conservan las versiones anteriores y no se elimina nada hasta la aceptación final.
6. **UAC habilitado:** no se desactiva UAC ni se agrega `desoft` a Administradores.
7. **Secretos fuera del alcance:** no se inspeccionan contraseñas, tokens, claves privadas, cookies ni archivos `auth.json`.

## 2. Mapa de rutas objetivo

### 2.1 Rutas administradas por Windows o por administración central

| Ruta | Contenido | Propietario / ACL objetivo | Observaciones |
|---|---|---|---|
| `C:\Program Files\PHP\8.5` | PHP CLI compartido 8.5.12, extensiones, `php.ini`, `cacert.pem` | Administradores/SYSTEM FullControl; Usuarios lectura y ejecución | Actualizaciones y cambios de `php.ini` requieren elevación. |
| `C:\Program Files\PHP\8.4` | PHP CLI de respaldo 8.4.27, si se aprueba | Administradores/SYSTEM FullControl; Usuarios lectura y ejecución | Solo respaldo; no usar 8.4.23. |
| `C:\Program Files\Composer` | `composer.phar` y lanzador `composer.bat` | Administradores/SYSTEM FullControl; Usuarios lectura y ejecución | El lanzador invoca PHP por ruta absoluta. |
| `C:\Program Files\Herd` | Aplicación Herd y `HerdHelper.exe` | Administradores/SYSTEM FullControl; Usuarios lectura y ejecución | Se conserva sin cambios en esta etapa. |
| `C:\Program Files\PostgreSQL\18` | PostgreSQL nativo, si se decide instalar | Administradores/SYSTEM FullControl; Usuarios lectura y ejecución | No instalado hoy. Decisión futura; no forma parte de la migración inmediata. |
| `C:\ProgramData\PostgreSQL\18\data` | Datos de PostgreSQL nativo, si se instala | Cuenta de servicio de PostgreSQL; Administradores/SYSTEM | No crear ni modificar en esta etapa. |

No se propone usar `C:\Program Files` para configuraciones personales, cachés, proyectos ni paquetes globales.

### 2.2 Rutas propias de `desoft`

| Ruta | Contenido | ACL objetivo | Observaciones |
|---|---|---|---|
| `C:\Users\desoft\AppData\Roaming\Composer` | `COMPOSER_HOME`: configuración, `auth.json`, paquetes globales | `desoft`, SYSTEM y Administradores | `auth.json` es sensible: respaldar cifrado y no leer. |
| `C:\Users\desoft\AppData\Local\Composer\cache` | Caché de Composer, si se configura explícitamente | `desoft` | Puede usarse la caché predeterminada si se prefiere. |
| `C:\Users\desoft\.config\herd\bin\nvm` | `NVM_HOME`: NVM propio de Herd, versiones de Node y `settings.txt` | `desoft` | Ruta candidata; confirmar la ruta exacta que crea Herd. Un solo NVM. |
| `C:\Users\desoft\.config\herd\bin\nodejs` | `NVM_SYMLINK`: enlace a la versión activa de Node | `desoft` | Ruta candidata fuera de `Program Files`; requiere permiso de symlink o elevación puntual. |
| `C:\Users\desoft\AppData\Roaming\npm` | Prefijo global de npm | `desoft` | Aquí deben quedar `npm`, `npx` y paquetes globales. |
| `C:\Users\desoft\AppData\Local\npm-cache` | Caché de npm | `desoft` | No compartir con `User`. |
| `C:\Users\desoft\.config\herd` | Datos de Herd de `desoft`, PHP web de Herd | `desoft` | Ruta activa del Herd web actual. No modificar en esta etapa. |
| `C:\Users\desoft\AppData\Roaming\Herd` | Datos de la aplicación Herd | `desoft` | Respaldar antes de cualquier cambio de Herd. |
| `C:\Users\desoft\.config\opencode` | Configuración de OpenCode, si se usa | `desoft` | No centralizar credenciales. |
| `C:\Users\desoft\AppData\Local\Docker` | Datos de Docker Desktop, si se usa | `desoft` | Docker es opcional; su motor no está activo. |

### 2.3 Proyectos

| Ruta | Decisión | Justificación |
|---|---|---|
| `C:\Users\desoft\Desktop\Sistemas\MB Barber` | Válida y aceptable como ruta actual | Está bajo `desoft`, no depende de `User` y no requiere mover datos. |
| `C:\dev\mb-barber` | Alternativa recomendada para proyectos nuevos | Ruta corta, sin espacios, fuera de escritorios sincronizados y estable para Laravel/Vite. |

No se moverá ningún proyecto en esta etapa. Si el workspace actual está vacío, la ruta `C:\dev\mb-barber` puede adoptarse al crear el proyecto, con autorización.

### 2.4 Perfil administrativo

| Ruta | Contenido | ACL objetivo |
|---|---|---|
| `C:\Users\User` | Perfil de la cuenta administrativa local | SYSTEM, Administradores y `DESOFT\User` con FullControl; sin ACE de `desoft`; herencia protegida como está hoy. |

`C:\Users\User` no debe contener herramientas de desarrollo usadas por `desoft`. Las herramientas heredadas deben migrarse o archivarse, no copiarse a ciegas.

## 3. Arquitectura por herramienta

### 3.1 PHP CLI

- **Ruta:** `C:\Program Files\PHP\8.5\php.exe`.
- **Versión objetivo:** PHP **8.5.12** o el último parche 8.5.x verificado al ejecutar. Es la rama con mayor vida útil y la recomendada para Laravel 13.
- **PHP web:** Herd debe usar **8.4.27 o superior**. No se acepta 8.4.23 por los RCE críticos `CVE-2026-109618` y `CVE-2026-109619`.
- **Por qué no 8.4 como CLI principal:** 8.4 entra en fin de soporte activo el 2026-12-31. 8.4.27 se conserva como respaldo y como PHP web mientras Herd no use 8.5.
- **Por qué no 8.3:** `C:\php` contiene PHP 8.3.33, afectado por php2shell y en rama de solo seguridad. Se conserva aislado para inventario; no debe usarse ni exponerse, y nunca es destino ni rollback operativo.
- **Extensiones mínimas:** `openssl`, `mbstring`, `fileinfo`, `curl`, `zip`, `intl`, `gd`, `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `sqlite3`, `sodium`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `opcache`, `exif`, `sockets`.
- **Extensiones condicionales:** `pdo_mysql`, `mysqli`, `redis`, `mongodb`, `xdebug`, `imagick`, según el proyecto. `pcntl` no aplica en Windows.
- **Configuración:** `php.ini` compartido y de solo lectura para `desoft`; `extension_dir` absoluto; `date.timezone=UTC`; `memory_limit=512M` para CLI y Composer; `max_execution_time=0`; `display_errors=On` solo en desarrollo local; `log_errors=On`; `allow_url_include=Off`; `phar.readonly=1`; `phar.require_hash=1`; `opcache.enable_cli=0`.
- **OPcache:** PHP 8.5 lo incorpora en el núcleo; no agregar `zend_extension=php_opcache.dll` ni duplicar la extensión.
- **Extensiones especiales:** `PDO_PGSQL` requiere `libpq` 10.0+; `phpredis` 6.3.0 declara soporte para PHP 8.5. Validar DLL, arquitectura y `php -m` antes de aceptar.
- **Certificados:** `curl.cainfo` y `openssl.cafile` apuntan a un `cacert.pem` administrado junto a PHP. No se reutiliza el CA bundle de `C:\Users\User`.
- **Concurrencia con Herd:** Herd web conserva su propio PHP y su propio `php.ini`. No se configura Herd para usar el PHP compartido.
- **Divergencia CLI/web:** si Herd web queda en 8.4.27 y la CLI en 8.5.12, fijar `config.platform.php=8.4.27` en los proyectos y probar en ambas versiones. No usar características exclusivas de 8.5 hasta que el PHP web también sea 8.5.

#### Comparación de opciones PHP

| Opción | Ventajas | Desventajas | Decisión |
|---|---|---|---|
| PHP 8.5.12 independiente en `Program Files` | Ruta estable, administrada, sin dependencia de perfiles; mayor soporte; Laravel 13 | Requiere instalación elevada y mantenimiento de `php.ini`/extensiones | **Recomendada para CLI** |
| PHP 8.4.27 independiente en `Program Files` | Respaldo estable; compatible con Herd | Fin de soporte activo próximo; segunda instalación | **Respaldo** |
| PHP 8.4.27 de Herd en `C:\Users\desoft` | Web ya funciona; parche de seguridad | Es una instalación de Herd, no una CLI estable; puede cambiar al actualizar | **Solo web** |
| PHP 8.4.23 de Herd | Ya instalado | Vulnerable a php2shell; no aceptable | **Retirar del uso** |
| PHP 8.3.33 de `C:\php` | Ruta conocida | Vulnerable a php2shell; rama de solo seguridad | **No usar** |

### 3.2 Composer

- **Ruta:** `C:\Program Files\Composer\composer.phar` y `C:\Program Files\Composer\composer.bat`.
- **Lanzador:** debe ejecutar `"C:\Program Files\PHP\8.5\php.exe" "%~dp0composer.phar" %*`. Esto elimina la dependencia del `php` que resuelva `PATH`.
- **Versión objetivo:** **Composer 2.11.1**, la última estable al 2026-11-10. Corrige los avisos de Composer de 2.10.2 y anteriores.
- **Riesgo residual conocido:** 2.11.1 incluye `symfony/filesystem` 5.4.54, afectado por `GHSA-6prc-h956-hxjq` (escape de ruta) y corregido en 5.4.56. No hay una versión de Composer que incluya la corrección; `composer diagnose` lo advierte. Se acepta el riesgo residual y se monitorea 2.11.2+.
- **Estado actual:** `2.10.2` está por debajo de los parches 2.10.3/2.11.0 y acumula avisos, incluidos `GHSA-rvx4-ffvw-m9q3` (Perforce), `GHSA-c968-33g3-wh7p` y `GHSA-fm2w-xgf2-f9fh`. No es aceptable como versión final.
- **Procedimiento de actualización:** verificar la última versión 2.x y sus avisos; descargar el PHAR oficial; validar hash/firma; instalar en `Program Files` con elevación; conservar una copia de 2.10.2 para rollback; probar `composer diagnose`, un proyecto de prueba y `composer audit`.
- **Compatibilidad:** Composer 2.11.1 requiere PHP 7.2.5+ y funciona con PHP 8.5.12. Validar el `composer.lock` y el `config.platform.php` de cada proyecto. No se actualizan dependencias de proyecto en esta etapa.
- **Configuración y caché:** `COMPOSER_HOME=C:\Users\desoft\AppData\Roaming\Composer`; caché en `C:\Users\desoft\AppData\Local\Composer\cache` o en la predeterminada de Composer.
- **Paquetes globales:** bajo `COMPOSER_HOME\vendor\bin`; el `PATH` de `desoft` debe incluirlo solo si se usan herramientas globales.
- **Seguridad:** actualizar Composer no corrige vulnerabilidades de paquetes fijados en `composer.lock`. Cada proyecto debe auditarse con `composer audit` y actualizar dependencias de forma controlada.
- **Alternativa LTS:** `2.2.31` no es destino; su soporte crítico termina el 2026-12-31 y no incorpora los parches de 2.11. Solo se consideraría como puente temporal.
- **Separación de diagnósticos:** `composer diagnose` revisa Composer y sus dependencias internas; `composer audit` revisa el proyecto. Una advertencia de `diagnose` no debe ocultarse, pero tampoco confundirse con una vulnerabilidad del proyecto.

### 3.3 Node.js, NVM y npm

- **Modelo recomendado:** un solo NVM, el que instala y reconoce **Herd**, bajo `desoft`. No instalar un segundo `nvm-windows`.
- **`NVM_HOME`:** ruta que Herd cree bajo `C:\Users\desoft\.config\herd\bin\nvm`; confirmar la ruta exacta en la ejecución.
- **`NVM_SYMLINK`:** ruta escribible por `desoft`, fuera de `C:\Program Files`; candidata `C:\Users\desoft\.config\herd\bin\nodejs`.
- **Versiones de Node:** **Node 24.22.2 LTS** como base. Node 26.13.0 LTS se evalúa después; Herd documenta soporte para 24/22/20/18/16, no para 26.
- **`npm` global:** `C:\Users\desoft\AppData\Roaming\npm`; `npm-cache` en `C:\Users\desoft\AppData\Local\npm-cache`.
- **PATH de usuario:** debe incluir `NVM_SYMLINK` y el prefijo global de npm; no debe incluir rutas de `C:\Users\User`.
- **Enlaces simbólicos:** NVM en Windows usa un enlace para `NVM_SYMLINK`. Antes de ejecutar se debe verificar si `desoft` tiene `SeCreateSymbolicLinkPrivilege` o si el Modo desarrollador está habilitado. Si no, se elige una de estas opciones:
  1. habilitar Modo desarrollador con autorización administrativa;
  2. crear el enlace una vez con elevación y mantener NVM bajo `desoft`;
  3. usar Node 24 fijo en una ruta administrada, sin NVM para el uso diario.
- **Problema actual:** NVM 1.1.11 está bajo `C:\Users\User`; `settings.txt` apunta a una ruta corta distinta; `nvm list` solo muestra 26.4.0; el Node activo es 24.16.0 en `C:\Program Files\nodejs`, que no es un symlink de NVM. No es una base confiable.
- **NVM v2:** nvm-windows 2.x tiene modo shim sin administrador, pero Herd no puede usar NVM existentes y se produciría un conflicto de `NVM_HOME`, `NVM_SYMLINK` y `nvm`. No adoptar mientras Herd gestione Node.
- **Compatibilidad:** Node 24 LTS es la opción conservadora para Laravel/Vite y Herd. Node 26 puede probarse solo después de validar Herd, Vite y módulos nativos.

### 3.4 Herd

- **Aplicación:** `C:\Program Files\Herd\Herd.exe`, instalación compartida administrada. Versión instalada: **1.29.0**. Documentación actual: 2.1.1.
- **Servicio:** `C:\Program Files\Herd\HerdHelper.exe`, LocalSystem, sin firma verificada. Se conserva y se monitorea; no se modifica en esta etapa.
- **Datos web:** `C:\Users\desoft\.config\herd` y `C:\Users\desoft\AppData\Roaming\Herd`.
- **PHP web:** actualmente 8.4.23, afectado por php2shell. Debe pasar a **8.4.27+**; si Herd 1.29.0 no lo permite, evaluar la actualización controlada a Herd 2.1.1.
- **Uso:** Herd queda para sitios web y PHP-CGI. No se usa su PHP para Composer ni para CLI. `herd php` y `herd composer` usan el PHP de Herd; `php` y `composer` usan el PHP compartido.
- **NVM:** Herd requiere su propio NVM y no reutiliza instalaciones existentes. El NVM de Herd es el único gestor de Node.
- **Actualizaciones:** controladas y con respaldo previo; una actualización de Herd puede cambiar la ruta o versión de PHP, NVM y Node. No habilitar autoactualización.

### 3.5 Docker y PostgreSQL

- **Docker Desktop:** opcional; instalado bajo `desoft` y sin motor activo. No es dependencia crítica del plan. Si se activa, sus datos y volúmenes deben quedar bajo `desoft`.
- **PostgreSQL:** no instalado. Si se adopta nativo, va a `C:\Program Files\PostgreSQL\18` y `C:\ProgramData\PostgreSQL\18\data`; si se usa contenedor, los volúmenes quedan bajo Docker. La decisión es posterior y no bloquea PHP/Composer/NVM.

## 4. Matriz de decisión

| Decisión | Opción elegida | Justificación | Alternativa descartada |
|---|---|---|---|
| Identidad diaria | `desoft` no administrador | Menor privilegio y separación de tareas | Usar `User` a diario |
| Cuenta administrativa | `DESOFT\User` aislada | Conserva elevación separada | Eliminarla de inmediato |
| PHP CLI | 8.5.12 compartido en `Program Files\PHP\8.5` | Ruta estable, no escribible por `desoft`, sin dependencia de `User`, mayor soporte | Mantener Herd de `User` o PHP 8.4.23 vulnerable |
| PHP web | Herd con 8.4.27+ | Corrige php2shell y mantiene compatibilidad con Laravel 13 | Seguir en 8.4.23 |
| Composer | 2.11.1 compartido con PHP explícito | Corrige avisos propios; riesgo interno documentado | Dejar 2.10.2 o `composer.bat` dependiente del PATH |
| Node/NVM | NVM único de Herd bajo `desoft`; Node 24.22.2 | Evita doble gestor, `User` y administrador diario | NVM independiente o `nvm-windows` 2.x en paralelo |
| npm global | `%APPDATA%\npm` de `desoft` | Aísla paquetes y evita permisos administrativos | npm global en Program Files |
| Herd | Se conserva en `desoft` | No hay razón para migrarlo y está funcionando | Mover Herd a `User` |
| Perfil `C:\Users\User` | Sin acceso de `desoft` | Elimina la frontera de escritura innecesaria | Mantener FullControl |
| UAC | Habilitado | Control de elevación | Deshabilitarlo |

## 5. Dependencias que aún requieren investigación

1. **Tareas `SoftLanding`:** tienen principal `User` y acciones no legibles sin elevación. Determinar si son necesarias, qué ejecutan y si dependen del perfil.
2. **Software instalado bajo `C:\Users\User`:** Kiro, VS Code, paquetes npm globales, OpenCode, configuraciones de Herd y datos de aplicaciones. Inventariar antes de archivar o deshabilitar.
3. **Contenido sensible del perfil `User`:** no se inspecciona. El respaldo debe ser cifrado y de acceso restringido.
4. **Derechos de inicio de sesión de `User`:** no se probaron. La verificación de que el perfil sigue funcionando debe hacerla el propietario de la cuenta, no este equipo.
5. **Fortaleza de la contraseña de `User`:** no se verificó. Debe revisarse por el administrador autorizado, sin exponerla.
6. **Legitimidad de `HerdHelper.exe`:** no firmado; se debe contrastar hash y origen con Beyond Code antes de confiar plenamente.
7. **Política de actualización de Herd:** decidir si se mantiene la actualización automática o se pasa a actualización controlada.
8. **Requisitos reales del proyecto:** versión de Laravel, PHP exacto, PostgreSQL, Redis, extensiones y Node. Aún no hay proyecto en el workspace.
9. **Permiso de enlaces simbólicos de NVM:** verificar `SeCreateSymbolicLinkPrivilege` y Modo desarrollador.
10. **Paquetes vulnerables del proyecto:** la actualización de Composer no sustituye la auditoría de `composer.lock`.
11. **Remediación php2shell:** confirmar que Herd web puede usar 8.4.27+ y que la CLI usará 8.5.12; ninguna instalación debe quedar en 8.4.23 o 8.3.33.
12. **Composer 2.11.1:** aceptar formalmente el riesgo residual de `symfony/filesystem` 5.4.54 y monitorear 2.11.2+.
13. **Ruta del NVM de Herd:** confirmar la ruta exacta bajo `desoft` y si el symlink puede crearse sin elevación diaria.
14. **Node 26:** no adoptar hasta que Herd lo documente o el proyecto lo exija; Node 24.22.2 es la base.

## 6. Fuera de alcance

- Modificar ACL, propietarios, cuentas, contraseñas, grupos, PATH, variables, servicios, tareas o registro.
- Instalar, actualizar o desinstalar PHP, Composer, Node, NVM, Herd, Docker o PostgreSQL.
- Leer secretos o ejecutar pruebas de autenticación, escritura o escalada.
- Eliminar, mover o renombrar archivos.
- Iniciar la ejecución de la migración.

La ejecución requiere autorización expresa del arquitecto y el cumplimiento de los documentos de plan, riesgos, rollback y criterios de aceptación de esta etapa.
