# Fase 0.4.9 - Informe ejecutivo

- **Inicio:** 2026-11-13T11:00:24-06:00
- **Cierre:** 2026-11-14T08:32:08-06:00
- **Fase:** 0.4.9 - entorno de desarrollo independiente y compatibilidad del stack
- **Usuario:** `da_innovadores\desoft`
- **Workspace:** `C:\Users\desoft\Desktop\Sistemas\MB Barber`
- **Resultado:** se crean exactamente siete documentos en `docs\fase-0.4.9`.
- **Clasificación final:** **LISTO CON CONDICIONES**.

## 1. Objetivo y alcance

Preparar un runtime PHP independiente, Composer aislado, Node/npm verificado, MySQL evaluado y compatibilidad comprobada con Laravel 13, React, Inertia, TypeScript, Tailwind y Vite, sin ejecutar S0-B ni modificar Herd, PATH, ACL existentes, cuentas, servicios o configuraciones compartidas.

No se inicializó Laravel. No se creó la aplicación MB Barber, no se crearon bases de datos, usuarios MySQL, migraciones ni módulos funcionales.

## 2. Resultado de la fase

| Componente | Resultado | Estado |
|---|---|---|
| PHP independiente | `8.5.12` NTS x64 en `C:\Users\desoft\Tools\PHP\8.5.12` | Verificado |
| Composer | `2.11.2` aislado con `COMPOSER_HOME` y caché propios | Verificado |
| Node.js | `24.16.0` LTS Krypton, mantenimiento desde 2026-10-20 | Verificado, sin actualizar |
| npm | `11.13.0` | Verificado, sin actualizar |
| MySQL | `8.0.46`, servicio activo, TCP 3306 accesible | EOL; no es el objetivo LTS |
| MySQL 8.4 LTS | No instalado | Pendiente |
| PostgreSQL 18.7 | No instalado | Alternativa pendiente |
| Laravel 13 | Resolución de dependencias correcta; sin instalación | Verificado en dry-run |
| Frontend | React 19.3.1, Inertia 3.11.0, Vite 8.3.8, Tailwind 4.3.5 | Build y typecheck correctos |
| Herd | Sin cambios; PHP web 8.4.23 sigue activo | Verificado |

## 3. PHP independiente

- Paquete oficial: `php-8.5.12-1-nts-Win32-vs17-x64.zip`.
- URL: `https://windows.php.net/downloads/releases/php-8.5.12-1-nts-Win32-vs17-x64.zip`.
- Tamaño: `36,310,917` bytes.
- SHA-256 del ZIP: `2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723`.
- SHA-256 del `php.exe` extraído: `5ee83565e8095339936bfead69b50830c85cda422ab18cbdf7a9982f43070e65`.
- Build: `Oct 26 2026 09:51:07`, NTS, Visual C++ 2022 x64.
- Release: `8.5.12`, publicada el `2026-10-21` como actualización de seguridad.
- `php.ini` local cargado; `Scan for additional .ini files in: (none)`.
- No se modificó el PHP de Herd, `C:\php`, PATH ni el `php.ini` de Herd.

## 4. Composer

- Versión: `2.11.2`, liberada el `2026-11-10 10:09:37`.
- SHA-256: `dd158c0afd41d15fac89e1b4e47b5d42911fe316c3687cd5edac98319b25d028`.
- `COMPOSER_HOME`: `C:\Users\desoft\Tools\Composer\home`.
- Caché: `C:\Users\desoft\Tools\Composer\cache`.
- `composer diagnose`: OK en pubkeys, versión, vulnerabilidades, plataforma, Git, HTTP/HTTPS, GitHub y disco.
- Prueba de instalación: `psr/log` instalado y autoload validado.
- `2.11.1` queda excluida. No se usó Composer global `2.10.2` para el runtime nuevo.

## 5. Node, npm y frontend

- Node: `v24.16.0`, LTS Krypton, `win32/x64`, OpenSSL `3.5.6`, V8 `13.6.233.17-node.49`.
- Lanzamiento: `2026-05-21`; mantenimiento LTS desde `2026-10-20`; fin de soporte `2028-04-30`.
- npm: `11.13.0`; registry oficial; sin proxy.
- NVM tiene `26.4.0` instalado, pero no está activo. No se cambió de versión.
- `npm doctor` recomienda Node `26.13.1` y npm `12.2.2`; no se aplicó ninguna actualización.
- El bin global de npm (`C:\Users\desoft\AppData\Roaming\npm`) no está en PATH; no se modificó.

Matriz validada con build real:

| Paquete | Versión validada |
|---|---|
| Laravel framework | `13.42.0` resuelto en dry-run |
| Inertia Laravel | `3.7.0` |
| React / React DOM | `19.3.1` |
| `@inertiajs/react` | `3.11.0` |
| TypeScript | `5.9.3` |
| Vite | `8.3.8` |
| `laravel-vite-plugin` | `3.2.1` |
| `@vitejs/plugin-react` | `6.3.0` |
| Tailwind CSS / plugin Vite | `4.3.5` |

El build temporal generó `581` módulos, `347.70 kB` de JavaScript y `4.78 kB` de CSS. `tsc --noEmit` terminó sin errores.

## 6. MySQL

- Servidor: `8.0.46` Community Server.
- Servicio: `MySQL80`, Running, inicio automático.
- Puertos: `3306` y `33060` escuchando en PID `6644`.
- TCP `127.0.0.1:3306`: accesible.
- Autenticación de prueba: `ERROR 1045 (28000): Access denied for user 'ODBC'@'localhost'`.
- `my.ini`: `C:\ProgramData\MySQL\MySQL Server 8.0\my.ini`.
- `datadir`: `C:/ProgramData/MySQL/MySQL Server 8.0\Data`.
- MySQL 8.0 alcanzó EOL el `2026-04-21`.
- MySQL 8.4 LTS no está instalado. PostgreSQL 18.7 tampoco.
- No se creó ni modificó ninguna base de datos, usuario, contraseña o registro.

## 7. Compatibilidad con Laravel 13

- Laravel 13 requiere PHP `8.3 - 8.5`; PHP `8.5.12` cumple.
- Laravel 13 fue liberado el `2026-03-17`; bug fixes hasta Q3 2027; seguridad hasta `2028-03-17`.
- El esqueleto oficial usa `laravel/framework ^13.17`, Vite `^8.0`, `laravel-vite-plugin ^3.1`, Tailwind `^4.0`.
- `composer update --dry-run` resolvió `74` paquetes, incluido `laravel/framework v13.42.0`, sin conflictos de plataforma.
- No se instaló Laravel ni se generó `artisan`, `.env`, migraciones o base de datos.

## 8. Aislamiento comprobado

- PATH de proceso, máquina y usuario: mismo hash antes y después.
- PHP y `php.ini` de Herd: hashes idénticos.
- `php.json` de Herd: hash idéntico.
- `C:\php\php.exe`: hash idéntico.
- PHP activo sigue siendo Herd `8.4.23`; Composer activo sigue siendo `2.10.2`.
- Procesos Herd: `Herd=3`, `HerdHelper=1`, `nginx=17`, `php-cgi=5`, igual que al inicio.
- Puertos Herd `80`, `9001`, `9084` y MySQL `3306`, `33060` siguen activos.
- Servicios totales: `301`; `MySQL80` Running; Docker con `0` procesos y motor detenido.
- `C:\DevTools` se creó durante la verificación, quedó vacío y se eliminó. La instalación final está en el perfil del usuario.
- ACL de `C:\Users\desoft\Tools` y subdirectorios: solo SYSTEM, Administradores y `da_innovadores\desoft` con FullControl.
- No se modificaron ACL preexistentes, cuentas, contraseñas, firewall, PATH, servicios ni variables persistentes.

## 9. Pruebas realizadas

- `php -v`, `php --ini`, `php -m`, `php -i`.
- `php --ri` para openssl, curl, pdo_mysql, pdo_sqlite y Zend OPcache.
- Autotest PHP de extensiones, directorios, permisos y escritura temporal.
- Prueba TLS con `file_get_contents` y cURL contra `https://getcomposer.org/versions`.
- `composer --version`, `composer diagnose`, `composer validate`, `composer require` y autoload.
- `composer update --dry-run` con Laravel 13.
- `npm install`, `npm run typecheck`, `npm run build` y `npm ls --depth=0` en un proyecto frontend temporal.
- `mysqladmin`, `mysql` y PDO MySQL con credenciales inválidas para comprobar alcance del servidor sin escribir datos.
- Comparación de hashes, procesos, puertos, servicios y ACL antes/después.

## 10. Hallazgos y condiciones

1. **MySQL 8.0.46 está EOL.** No debe ser la base de datos de un proyecto nuevo. Se requiere MySQL 8.4 LTS o PostgreSQL 18.7 en una fase autorizada.
2. **No hay credenciales MySQL de desarrollo.** No se pudo verificar la base, usuarios ni privilegios. No se creó nada.
3. **Node 24.16.0 es LTS de mantenimiento.** Sigue soportado hasta 2028-04-30, pero Node 26 LTS ya está disponible. No se actualizó por restricción de fase.
4. **TypeScript 7.0.2 es la última versión, pero se validó 5.9.3.** No se debe cambiar a TS 7 sin una prueba específica.
5. **El bin global de npm no está en PATH.** No afecta builds locales; se debe usar `npx` o scripts del proyecto.
6. **`unzip` no está disponible.** Composer funciona con `ZipArchive` y 7-Zip; no es bloqueante.
7. **La instalación queda fuera de Herd.** El runtime nuevo se invoca por ruta absoluta o mediante los wrappers `.ps1`.
8. **No se inicializó Laravel.** La creación del proyecto requiere autorización específica y un directorio limpio.

## 11. Informe final de 13 puntos

1. **Fecha y hora:** inicio `2026-11-13T11:00:24-06:00`; cierre `2026-11-14T08:32:08-06:00`.
2. **Usuario y alcance:** `da_innovadores\desoft`, sin admin; solo entorno, sin aplicación Laravel.
3. **Estado inicial:** PHP Herd 8.4.23, Composer 2.10.2, Node 24.16.0, npm 11.13.0, MySQL 8.0.46, workspace solo con `docs`.
4. **Acciones:** verificación, descarga oficial, hash, extracción, `php.ini` local, Composer aislado, wrappers, pruebas, matriz de compatibilidad y documentación.
5. **PHP:** `8.5.12` NTS x64 en `C:\Users\desoft\Tools\PHP\8.5.12`, con SHA de ZIP y binario verificados.
6. **Composer:** `2.11.2` con SHA verificado, pubkeys, `COMPOSER_HOME` y caché locales; diagnose OK.
7. **Node/npm:** `24.16.0` / `11.13.0`; LTS de mantenimiento; sin actualización; `npm doctor` con recomendaciones no aplicadas.
8. **MySQL:** `8.0.46` activo y accesible por TCP, pero EOL; sin credenciales; 8.4 LTS no instalado.
9. **Laravel 13:** dry-run con `13.42.0` y 74 paquetes resuelto; sin inicializar el proyecto.
10. **Frontend:** React 19.3.1, Inertia 3.11.0, Vite 8.3.8, Tailwind 4.3.5, TypeScript 5.9.3; build y typecheck OK.
11. **Pruebas:** PHP, TLS, Composer, Laravel dry-run, npm build, MySQL y PDO; todas documentadas.
12. **Aislamiento:** PATH, Herd, PHP 8.3, procesos, puertos, servicios y ACL preexistentes sin cambios.
13. **Clasificación:** `LISTO CON CONDICIONES`; no `LISTO PARA INICIALIZAR MB BARBER` hasta resolver base de datos y autorizar la creación del proyecto.

## 12. Confirmaciones explícitas

- No se ejecutó S0-B.
- No se modificó Herd, su PHP, `php.ini`, `php.json`, Nginx, FastCGI ni sus servicios.
- No se modificó el PATH global.
- No se modificaron ACL de directorios preexistentes.
- No se modificaron cuentas, contraseñas, firewall ni configuraciones compartidas.
- No se actualizó MySQL.
- No se instaló PostgreSQL, Docker ni WSL2.
- No se modificó la configuración global de Node, NVM, npm o Git.
- No se inicializó Laravel.
- No se crearon bases de datos, usuarios MySQL, migraciones, módulos ni funcionalidades de MB Barber.
- No se ejecutaron comandos destructivos sobre datos del usuario.
- Se crearon exactamente siete documentos en `docs\fase-0.4.9`.

## 13. Siguiente paso recomendado

1. Decidir la base de datos: MySQL 8.4 LTS instalado de forma aislada o PostgreSQL 18.7.
2. Crear la base y el usuario de desarrollo con permisos mínimos en una fase autorizada.
3. Autorizar la creación del proyecto Laravel 13 en una subcarpeta limpia del workspace.
4. Fijar las versiones del frontend en `package.json` y lockfile, manteniendo TypeScript 5.9.3 hasta validar TS 7.
5. Usar exclusivamente `C:\Users\desoft\Tools\bin\php85.ps1` y `composer85.ps1` para el runtime nuevo.

## 14. Evidencia

La evidencia detallada está en `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\evidence`, fuera del workspace y de `docs`. Incluye hashes, salidas de PHP, Composer, Node, MySQL, aislamiento y build frontend.
