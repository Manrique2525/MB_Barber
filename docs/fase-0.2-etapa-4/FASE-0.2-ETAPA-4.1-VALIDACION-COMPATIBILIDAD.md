# FASE 0.2 / ETAPA 4.1 — Validación de compatibilidad y versiones

**Fecha:** 2026-11-10
**Estado:** investigación cerrada; documentación actualizada; pendiente aprobación del arquitecto.
**Alcance:** validar PHP, Laravel, Composer, Node.js, NVM, npm y Herd antes de ejecutar la migración.
**Método:** auditoría local de solo lectura, consulta de fuentes oficiales y análisis de compatibilidad. No se instaló, actualizó, movió ni eliminó nada.

## 1. Conclusión ejecutiva

| Componente | Estado actual | Versión evaluada | Decisión propuesta | Condición |
|---|---|---|---|---|
| PHP CLI | 8.4.23 en Herd de `User`; 8.3.33 en `C:\php` | 8.5.12 | **PHP 8.5.12 compartido** en `C:\Program Files\PHP\8.5` | Validar extensiones y Laravel 12/13 |
| PHP web | 8.4.23 en Herd de `desoft` | 8.4.27 | **Actualizar a 8.4.27 o superior de inmediato** | Requiere autorización; 8.4.23 tiene RCE crítico |
| Laravel | No hay proyecto en el workspace | 13.x | **Laravel 13 si el proyecto es nuevo**; 12 solo si ya existe | Laravel 13 soporta PHP 8.3–8.5 |
| Composer | 2.10.2 | 2.11.1 | **Composer 2.11.1** | Aceptar y monitorear aviso interno de `symfony/filesystem` |
| Node.js | 24.16.0 | 24.22.2 y 26.13.0 | **Node 24.22.2 LTS como base**; 26.13.0 en segunda fase | Herd documenta soporte para 24, no para 26 |
| NVM | 1.1.11 bajo `C:\Users\User`; no gestiona el Node activo | NVM propio de Herd | **Un solo NVM, el de Herd, bajo `desoft`** | Confirmar ruta y permiso de symlink |
| npm | 11.13.0 | 11.19.1 con Node 24.22.2 | Usar el npm que trae Node 24.22.2 | No actualizar npm global por separado |
| Herd | 1.29.0 | 2.1.1 documentado | **Mantener 1.29.0 acotado y actualizar solo con respaldo** | La actualización puede cambiar PHP/rutas/NVM |

**Hallazgo crítico:** PHP 8.4.23 y PHP 8.3.33 están afectados por `CVE-2026-109618` y `CVE-2026-109619` (“php2shell”), dos RCE críticos. Las versiones corregidas son PHP 8.5.12, 8.4.27, 8.3.36 y 8.2.35. No se debe seguir usando 8.4.23 ni 8.3.33. Aunque el Herd web actual escucha en `127.0.0.1:9084`, la actualización es prioritaria.

## 2. PHP

### 2.1 Ciclo de soporte

| Rama | Soporte activo hasta | Seguridad hasta | Evaluación |
|---|---|---|---|
| PHP 8.5 | 2027-12-31 | 2029-12-31 | **Objetivo CLI**; mayor vida útil y soporte Laravel 13 |
| PHP 8.4 | 2026-12-31 | 2028-12-31 | **Objetivo web/fallback**; solo parche 8.4.27+ |
| PHP 8.3 | Terminado | 2027-12-31 | Solo seguridad; no usar como destino |
| PHP 8.2 | Terminado | 2026-12-31 | No usar |

### 2.2 Laravel

| Laravel | PHP soportado | Seguridad hasta | Evaluación |
|---|---|---|---|
| 13 | 8.3–8.5 | 2028-03-17 | **Recomendado para proyecto nuevo** |
| 12 | 8.2–8.5 | 2027-02-24 | Solo si el proyecto ya existe |
| 11 | 8.2–8.4 | 2026-03-12 (EOL) | No usar |

Si el proyecto es nuevo, la combinación objetivo es **Laravel 13 + PHP 8.5.12**. Si el proyecto existente es Laravel 12, PHP 8.5.12 es compatible, pero conviene planificar la actualización a Laravel 13 antes de febrero de 2027.

### 2.3 Divergencia CLI 8.5 / web 8.4

La instalación actual de Herd usa PHP 8.4.23 para web. La CLI compartida propuesta usa PHP 8.5.12. Para evitar que Composer resuelva paquetes que no funcionan en el PHP web:

- Fijar `config.platform.php` en `8.4.27` mientras el PHP web de Herd sea 8.4.27.
- Ejecutar pruebas en ambas versiones: CLI 8.5.12 y web 8.4.27.
- No usar construcciones exclusivas de PHP 8.5 hasta que el PHP web también sea 8.5.
- Cuando Herd web pase a 8.5.12 o superior, subir `config.platform.php` a esa versión.
- No fijar `config.platform.php` en 8.4.23: esa versión es vulnerable y no debe permanecer.

### 2.4 Extensiones y configuración

Extensiones mínimas a validar con el proyecto:

`openssl`, `mbstring`, `fileinfo`, `curl`, `zip`, `intl`, `gd`, `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `sqlite3`, `sodium`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `opcache`, `exif`, `sockets`.

Condicionales: `pdo_mysql`, `mysqli`, `redis`, `mongodb`, `xdebug`, `imagick`.

Notas:

- `PDO_PGSQL` requiere `libpq` 10.0 o superior desde PHP 8.4. Verificar que `libpq.dll` esté disponible y que la prueba de conexión funcione cuando se instale PostgreSQL.
- `phpredis` 6.3.0 incluye soporte para PHP 8.5; validar la DLL de Windows para la versión exacta y arquitectura.
- PHP 8.5 incorpora OPcache en el núcleo: **no** agregar `zend_extension=php_opcache.dll` en `php.ini`; usar `opcache.enable_cli=0`.
- `opcache.jit` de Herd no se replica necesariamente en la CLI compartida; no es un requisito funcional.
- El `php.ini` compartido debe ser de solo lectura para `desoft`; los cambios requieren elevación.
- No reutilizar el CA bundle ni el `php.ini` de `C:\Users\User`.

### 2.5 Remediación crítica inmediata

Antes o durante la Fase 2:

1. Actualizar el PHP web de Herd de 8.4.23 a **8.4.27** como mínimo.
2. Si Herd 1.29.0 no ofrece 8.4.27, actualizar Herd a 2.1.1 con respaldo previo, o instalar el PHP corregido que Herd reconozca.
3. Si no se puede actualizar de inmediato: no exponer Herd/PHP fuera de `127.0.0.1`, mantener `session.upload_progress.enabled=0` y `post_max_size` bajo, y tratar el equipo como expuesto.
4. No volver a 8.4.23 ni usar 8.3.33 como “rollback seguro”.
5. Verificar la versión real del binario web y de la CLI, no solo la de Herd.

## 3. Composer

### 3.1 Avisos de Composer

`2.10.2` está por debajo de los parches `2.10.3` y `2.11.0` y acumula avisos, incluidos:

- `GHSA-rvx4-ffvw-m9q3` (alto): ejecución de comandos vía URL de Perforce; corregido en 2.10.3 y 2.2.30.
- `GHSA-c968-33g3-wh7p`: nombres de paquetes en `installed.json` podían escapar del directorio `vendor`; corregido en 2.11.0.
- `GHSA-fm2w-xgf2-f9fh`: cabeceras HTTP de repositorios podían escribirse en `composer.lock`; corregido en 2.11.0.
- Verificar el listado completo con la base de avisos; no asumir que son solo tres.

### 3.2 Estado de Composer 2.11.1

Composer 2.11.1 es la última versión estable al 2026-11-10 y corrige los avisos propios anteriores, pero **no está limpio**:

- Incluye `symfony/filesystem` 5.4.54.
- Esa versión está afectada por `GHSA-6prc-h956-hxjq`: una ruta con prefijo antes de `://` puede escapar del directorio base; corregido en `symfony/filesystem` 5.4.56.
- `composer diagnose` advierte sobre esta dependencia interna de Composer.
- No hay una versión de Composer que incluya 5.4.56 al momento de esta validación.

**Decisión:** usar Composer 2.11.1 porque elimina los avisos de Composer más graves y es la mejor versión disponible; aceptar el riesgo residual de su dependencia interna, monitorear 2.11.2+ y no ejecutar Composer con privilegios administrativos ni con paquetes de repositorios no confiables.

### 3.3 Alternativas descartadas

- `2.10.2`: no usar; tiene avisos corregidos en 2.10.3/2.11.0.
- `2.2.31`: LTS con soporte crítico solo hasta 2026-12-31; no es destino y no corrige necesariamente los avisos de 2.11.
- Parchear manualmente el PHAR de Composer: no soportado; no hacerlo.

### 3.4 Separación de responsabilidades

- `composer diagnose` revisa Composer y sus dependencias internas.
- `composer audit` revisa las dependencias del proyecto.
- Actualizar Composer no corrige vulnerabilidades de `composer.lock`.
- El lanzador debe invocar PHP 8.5.12 por ruta absoluta.

## 4. Node.js, NVM y npm

### 4.1 Ciclo de soporte

| Versión | Estado | EOL | npm incluido | Evaluación |
|---|---|---|---|---|
| Node 24.22.2 | LTS “Krypton” | Abril 2028 | 11.19.1 | **Base recomendada** |
| Node 26.13.0 | LTS “Lithium” | Abril 2029 | 11.20.0 | Evaluar después; Herd no lo documenta |
| Node 24.16.0 | LTS anterior | Abril 2028 | 11.13.0 | Actualizar dentro de 24.x |

Node 26 tiene mayor vida útil, pero Herd documenta soporte para Node 24/22/20/18/16 y no para 26. Para no introducir una incompatibilidad con Herd, la implementación inicial usa **Node 24.22.2**. Node 26.13.0 queda como actualización posterior, con prueba de Herd, Vite y módulos nativos.

### 4.2 Problemas del NVM actual

- NVM 1.1.11 está bajo `C:\Users\User\.config\herd\bin\nvm`.
- `NVM_HOME` apunta a esa ruta, pero `settings.txt` usa `C:\Users\User\CONFIG~2\herd\bin\nvm`.
- `nvm list` solo muestra Node 26.4.0.
- El Node activo es 24.16.0 en `C:\Program Files\nodejs`, que no es un symlink de NVM.
- `NVM_SYMLINK=C:\Program Files\nodejs` requiere permisos administrativos y no está gestionando el Node activo.

Conclusión: el NVM actual no es una base confiable y depende del perfil administrativo.

### 4.3 Opciones evaluadas

| Opción | Ventajas | Desventajas | Decisión |
|---|---|---|---|
| NVM propio de Herd bajo `desoft` | Un solo gestor; alineado con Herd; sin `User`; permite Node 24 | Requiere que Herd lo instale bajo `desoft` y permiso de symlink | **Recomendada** |
| NVM por usuario independiente (`nvm-windows`) | Control total; v2 no exige administrador | Herd no puede usar NVM existentes; conflicto de `NVM_HOME`/`NVM_SYMLINK`; dos gestores | No adoptar mientras Herd gestione Node |
| Node 24 fijo sin NVM | Simple; sin symlink; sin conflicto | No permite cambiar versión; Herd puede seguir usando su NVM | Fallback si el symlink no es viable |

### 4.4 Configuración propuesta

- Un solo NVM: el que instala Herd para `desoft`.
- `NVM_HOME`: ruta que Herd cree bajo `C:\Users\desoft\.config\herd\bin\nvm` (confirmar en la ejecución).
- `NVM_SYMLINK`: ruta escribible por `desoft`, fuera de `C:\Program Files`; candidata `C:\Users\desoft\.config\herd\bin\nodejs`.
- Node: 24.22.2 LTS.
- npm global: `C:\Users\desoft\AppData\Roaming\npm`.
- Caché npm: `C:\Users\desoft\AppData\Local\npm-cache`.
- PATH de usuario: symlink de Node y prefijo global de npm; sin rutas de `User`.
- No instalar `nvm-windows` 2.x en paralelo: aunque su modo shim evita administrador, Herd no puede usar NVM existentes y se produciría un conflicto de variables y del comando `nvm`.

### 4.5 Symlink y elevación

- Verificar `SeCreateSymbolicLinkPrivilege` y Modo desarrollador para `desoft`.
- Si el symlink requiere elevación: habilitar Modo desarrollador una vez con autorización, o crear el enlace una vez con elevación.
- Si ninguna opción es aceptable: usar Node 24 fijo bajo una ruta administrada y dejar que Herd use su propio NVM solo para sitios.
- No usar `C:\Program Files\nodejs` como `NVM_SYMLINK` de usuario.

## 5. Herd

- **Instalado:** 1.29.0, firmado. **Documentado actual:** 2.1.1.
- El Herd web de `desoft` usa PHP 8.4.23, que debe actualizarse a 8.4.27+ por php2shell.
- La documentación actual de Herd usa PHP 8.5 por defecto; no se debe asumir que 1.29.0 se comporta igual.
- Herd requiere su propio NVM y no reutiliza instalaciones existentes.
- Herd queda para web y PHP-CGI. `herd php` y `herd composer` usan el PHP de Herd; `php` y `composer` usan el PHP compartido. Documentar esta separación para evitar diagnósticos falsos.
- No actualizar Herd de forma automática. Antes de 1.29.0 → 2.1.1: respaldar configuración, sitios, certificados y bases; validar PHP web, Node, nvm y rutas.
- `HerdHelper.exe` sigue sin firma verificada; no se modifica en esta etapa.

## 6. Matriz de decisiones

| Decisión | Elegida | Alternativa descartada | Motivo |
|---|---|---|---|
| PHP CLI | 8.5.12 en `C:\Program Files\PHP\8.5` | 8.4.x | Mayor soporte y Laravel 13; 8.4.23 inseguro |
| PHP web | 8.4.27+ en Herd | 8.4.23 actual | RCE crítico corregido |
| Laravel | 13.x para proyecto nuevo | 12.x / 11.x | Soporte y PHP 8.5 |
| Composer | 2.11.1 con riesgo residual monitoreado | 2.10.2 / 2.2.31 | Mejor parche disponible; LTS no es destino |
| Node | 24.22.2 LTS | 26.13.0 | Herd no documenta 26 |
| NVM | NVM de Herd bajo `desoft` | NVM independiente / v2 | Evitar doble gestor |
| Fallback Node | Node 24 fijo | NVM con elevación diaria | Evitar privilegios innecesarios |
| Herd | 1.29.0 pinneado; actualización controlada | Autoactualización | Evitar cambios de PHP/rutas |

## 7. Pendientes y condiciones de aprobación

1. Confirmar versión de Laravel y extensiones reales del proyecto.
2. Confirmar que Herd 1.29.0 puede actualizar su PHP web a 8.4.27; si no, aprobar actualización a Herd 2.1.1.
3. Confirmar la ruta exacta que Herd usa para NVM y si puede quedar bajo `desoft`.
4. Confirmar permiso de symlink de `desoft` o aprobar el fallback de Node fijo.
5. Verificar que no exista un segundo NVM activo en PATH/variables.
6. Aceptar formalmente el riesgo residual de Composer 2.11.1 (`symfony/filesystem` 5.4.54) y monitorear 2.11.2+.
7. Confirmar que el proyecto no requiere Node 26 ni PHP 8.3.
8. Aprobar la ventana de actualización crítica de PHP web.

## 8. Fuentes

- PHP: `https://www.php.net/supported-versions.php`
- PHP 8.5: `https://www.php.net/releases/8.5/en.php`
- PHP 8.5 migration: `https://www.php.net/manual/en/migration85.php`
- PHP PDO_PGSQL: `https://www.php.net/manual/en/ref.pdo-pgsql.php`
- PHP security release: `https://www.php.net/archive/2026.php#2026-10-21`
- PHP Foundation php2shell: `https://thephp.foundation/blog/2026/10/21/todays-php-security-release-and-how-were-strengthening-php-security/`
- CISA php2shell: `https://www.cisa.gov/news-events/alerts/2026/10/21/critical-vulnerabilities-php-require-immediate-patching`
- Laravel 13: `https://laravel.com/framework/docs/13.x/releases`
- Laravel 12: `https://laravel.com/framework/docs/12.x/releases`
- Node releases: `https://nodejs.org/en/about/previous-releases`
- Node 26.13.0: `https://nodejs.org/en/blog/release/v26.13.0`
- Node 24.22.2: `https://nodejs.org/en/blog/release/v24.22.2`
- NVM for Windows: `https://github.com/coreybutler/nvm-windows`
- NVM v2: `https://docs.nvm-windows.com/features/newv2/`
- Herd PHP: `https://herd.laravel.com/docs/windows/technology/php-versions`
- Herd Node: `https://herd.laravel.com/docs/windows/technology/node-versions`
- Composer 2.11.0: `https://getcomposer.org/changelog/2.11.0`
- Composer 2.11.1: `https://getcomposer.org/changelog/2.11.1`
- Composer downloads: `https://getcomposer.org/download/`
- Composer Perforce advisory: `https://github.com/composer/composer/security/advisories/GHSA-rvx4-ffvw-m9q3`
- Composer internal advisory issue: `https://github.com/composer/composer/issues/13241`
- Symfony Filesystem advisory: `https://symfony.com/blog/ghsa-6prc-h956-hxjq-filesystem-path-treats-any-prefix-before-as-a-root-letting-paths-escape-their-base-directory`
- Symfony 5.4 support: `https://symfony.com/releases/5.4`

## 9. Declaración de no ejecución

Este documento es de validación y planificación. No se ejecutaron cambios de ACL, propietarios, cuentas, contraseñas, grupos, PATH, variables, instalaciones, archivos, Herd, tareas, servicios ni registro.
