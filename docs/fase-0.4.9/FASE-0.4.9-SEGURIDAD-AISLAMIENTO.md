# Fase 0.4.9 - Seguridad y aislamiento

## 1. Resultado

La instalación quedó aislada en el perfil del usuario. No se modificaron Herd, PATH, ACL preexistentes, cuentas, servicios, firewall ni configuraciones compartidas. La evidencia se capturó antes y después de la fase.

| Elemento | Antes | Después | Igual |
|---|---|---|---|
| PATH de proceso | `9a8b9785...79f25ff` | `9a8b9785...79f25ff` | Sí |
| PATH de máquina | `7651e6d5...52958da2` | `7651e6d5...52958da2` | Sí |
| PATH de usuario | `2c5e26e4...470becdee` | `2c5e26e4...470becdee` | Sí |
| PHP de Herd | `E36A102C...DDEDD84` | `E36A102C...DDEDD84` | Sí |
| `php.ini` de Herd | `F7C0C08B...855C8E83` | `F7C0C08B...855C8E83` | Sí |
| `php.json` de Herd | `6EDFECFA...4360DF8` | `6EDFECFA...4360DF8` | Sí |
| PHP 8.3 `C:\php` | `751667F9...E3A1FDA` | `751667F9...E3A1FDA` | Sí |

## 2. Ubicación elegida

La primera ruta evaluada, `C:\DevTools`, heredaba un permiso `Authenticated Users: Modify`. Eso permitía que cualquier usuario autenticado alterara binarios, scripts o configuración del runtime. No se aceptó esa ruta.

`C:\DevTools` se creó vacío durante la verificación y se eliminó. La evidencia confirma `devToolsExists: false`.

La instalación final está en:

- `C:\Users\desoft\Tools\PHP\8.5.12`
- `C:\Users\desoft\Tools\Composer\2.11.2`
- `C:\Users\desoft\Tools\Composer\home`
- `C:\Users\desoft\Tools\Composer\cache`
- `C:\Users\desoft\Tools\bin`

## 3. ACL efectiva

No se aplicaron cambios de ACL. La herencia del perfil del usuario ya era segura para estos directorios.

| Ruta | Propietario | Permisos |
|---|---|---|
| `C:\Users\desoft\Tools` | `da_innovadores\desoft` | SYSTEM FullControl; Administradores FullControl; desoft FullControl |
| `C:\Users\desoft\Tools\PHP\8.5.12` | `da_innovadores\desoft` | SYSTEM FullControl; Administradores FullControl; desoft FullControl |
| `C:\Users\desoft\Tools\Composer` | `da_innovadores\desoft` | SYSTEM FullControl; Administradores FullControl; desoft FullControl |
| `C:\Users\desoft\Tools\bin` | `da_innovadores\desoft` | SYSTEM FullControl; Administradores FullControl; desoft FullControl |

No aparece `Authenticated Users` con escritura. No se ejecutaron `icacls /grant`, `Set-Acl`, `takeown` ni cambios sobre `C:\`, `C:\Users` o `C:\Users\desoft`.

## 4. Aislamiento de runtime

| Recurso | Estado final |
|---|---|
| PHP activo | `C:\Users\User\.config\herd\bin\php84\php.exe` |
| Versión PHP activa | `PHP 8.4.23` |
| Composer activo | `C:\composer\composer.bat` |
| Versión Composer activa | `2.10.2` |
| PHP nuevo | `C:\Users\desoft\Tools\PHP\8.5.12\php.exe` |
| Composer nuevo | `C:\Users\desoft\Tools\Composer\2.11.2\composer.phar` |
| PATH nuevo | No modificado |
| `PHPRC` persistente | No modificado |
| `OPENSSL_CONF` persistente | No modificado |
| `COMPOSER_HOME` persistente | No modificado |

`PHPRC`, `OPENSSL_CONF`, `COMPOSER_HOME` y `COMPOSER_CACHE_DIR` solo se establecen dentro de los wrappers `.ps1` y se restauran al terminar.

## 5. Procesos y servicios

| Proceso | Antes | Después |
|---|---|---|
| `Herd` | 3 | 3 |
| `HerdHelper` | 1 | 1 |
| `nginx` | 17 | 17 |
| `php-cgi` | 5 | 5 |
| Servicios totales | 301 | 301 |
| `MySQL80` | Running | Running |
| Docker | Motor detenido | Motor detenido |
| Procesos Docker | 0 | 0 |

Puertos observados sin cambios:

- `80` - Herd/Nginx
- `9001` - Herd
- `9084` - Herd
- `3306` - MySQL
- `33060` - MySQL X Protocol

No se inició, detuvo o reinició Herd, Nginx, PHP-CGI, MySQL o Docker.

## 6. Workspace

`C:\Users\desoft\Desktop\Sistemas\MB Barber` contiene únicamente:

```text
docs
```

No hay:

- `artisan`
- `composer.json`
- `composer.lock`
- `package.json`
- `package-lock.json`
- `vite.config.*`
- `.env`
- `vendor`
- `node_modules`
- `database/migrations`

`laravelArtifacts` está vacío. Los proyectos temporales de Composer, Laravel dry-run y frontend están fuera del workspace, en `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9`.

## 7. Restricciones respetadas

- No se ejecutó S0-B.
- No se modificó Herd, su PHP, `php.ini`, `php.json`, Nginx, FastCGI ni sus servicios.
- No se modificó el PATH global.
- No se modificaron ACL de directorios preexistentes.
- No se modificaron cuentas, contraseñas, firewall ni configuraciones compartidas.
- No se modificó MySQL, su servicio o su configuración.
- No se instaló PostgreSQL, Docker ni WSL2.
- No se instalaron ni actualizaron paquetes globales de Node/npm.
- No se modificó NVM, npm, Git ni Composer global.
- No se inicializó Laravel.
- No se crearon bases de datos, usuarios, migraciones, módulos ni funcionalidades.
- No se ejecutaron comandos destructivos sobre datos del usuario.
- No se solicitó elevación administrativa.
- No se modificó la política de ejecución de PowerShell.

## 8. Archivos creados

Solo dentro del perfil del usuario, en `C:\Users\desoft\Tools`:

- Runtime PHP `8.5.12`.
- `php.ini` local.
- CA bundle local.
- Wrappers `php85.ps1` y `composer85.ps1`.
- Composer `2.11.2`.
- `COMPOSER_HOME` y caché locales.
- Directorios `var\tmp`, `var\log`, `var\session`.
- Evidencia y proyectos temporales en `%TEMP%\opencode\fase-0.4.9`.

No se creó nada en `C:\Program Files`, `C:\ProgramData`, `C:\php`, `C:\composer` ni en el perfil de Herd.

## 9. Evidencia

En `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\evidence`:

- `baseline-env.json`
- `after-env.json`
- `isolation-check.json`
- `acl.json`
- `hashes.json`
- `mysql-info.json`
- `node-process.json`
- `php-error-log.txt`

`isolation-check.json` fue capturado el `2026-11-14T08:32:08.9335772-06:00`.

## 10. Riesgos residuales

1. El perfil del usuario es escribible por `desoft` por diseño; la protección depende de la cuenta y del ACL del perfil.
2. Los wrappers `.ps1` deben invocarse con PowerShell; no se crearon alias globales.
3. Composer descarga paquetes desde Internet; la cadena de confianza depende de HTTPS, pubkeys y hashes.
4. Los proyectos temporales permanecen en `%TEMP%` hasta que se limpien; no afectan el workspace.
5. La base de datos sigue sin credenciales de desarrollo y con MySQL 8.0 EOL.
6. Node 24 está en mantenimiento LTS; no es LTS activo.

## 11. Conclusión

El aislamiento se mantuvo. No hay evidencia de cambios en Herd, PATH, procesos, puertos, servicios, ACL preexistentes o workspace. La instalación nueva requiere invocación explícita por ruta o wrapper y no altera el entorno existente.
