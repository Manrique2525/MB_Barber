# Fase 0.3 — Plan corregido de remediación de PHP y Composer

- Fecha: 2026-11-10
- Versión: 2 (corregida tras la revisión del usuario)
- Estado: **solo planificación. No ejecutar sin autorización expresa.**
- Objetivo: reemplazar PHP 8.4.23/8.3.33 por paquetes Windows corregidos, actualizar Composer a 2.11.2 y verificar por separado los entornos CLI y web.
- Fuera de alcance: cambios de proyecto, `composer.lock`, base de datos, firewall, cuentas, ACL, Node y servicios ajenos a Herd.

## 1. Condiciones incorporadas

Este plan incorpora las condiciones de la revisión:

1. **PHP:** se evalúan `php-8.5.12-1-nts-Win32-vs17-x64.zip` y `php-8.4.27-1-nts-Win32-vs17-x64.zip`. No se acepta `php -v` como prueba del fix de Brotli; se exige comparar el paquete y las DLL contra el ZIP oficial.
2. **Herd:** no se actualiza a 2.1.1 en esta fase. La actualización queda condicionada a disponibilidad oficial, notas, compatibilidad con Windows, procedimiento soportado, firma, hash, respaldo y autorización.
3. **Composer:** no se instala 2.11.1. Se verificó la disponibilidad oficial de 2.11.2 y su hash; la instalación queda pendiente de autorización.
4. **CLI/web:** se mantienen como dos entornos separados. Actualizar el PHP web no se considera prueba de que el CLI esté corregido, ni viceversa.
5. **Rollback:** cada componente tiene procedimiento y backup propios. El rollback aún no está probado; se añade un ensayo en seco previo y una prueba de restauración en carpeta temporal.
6. **Etapas:** se actualiza primero el PHP que atiende solicitudes web, luego el CLI, después Composer y, solo si es imprescindible, Herd.

## 2. Decisiones

| Componente | Decisión |
|---|---|
| PHP web | 8.5.12 o 8.4.27, paquete `-1`, instalado por Herd o por el mecanismo soportado |
| PHP CLI | 8.5.12 o 8.4.27, paquete `-1`; preferentemente instalación independiente en `C:\Program Files\PHP` |
| Composer | 2.11.2 |
| Herd | Mantener 1.29.0 hasta agotar su catálogo; 2.1.1 solo si el PHP web corregido no se puede instalar de otra forma |
| Node | Sin cambios |
| Base de datos | Sin cambios |

Reglas no negociables:

- No dejar 8.4.23 ni 8.3.33 como versión activa ni como fallback final.
- No aceptar un paquete solo por su nombre `-1`; verificar SHA-256 y DLL.
- No aceptar solo `php -v`; la versión de PHP no identifica la versión de Brotli.
- No instalar Composer 2.11.1.
- No copiar DLL de extensión 8.4 a PHP 8.5.
- No usar `zend_extension=opcache` en PHP 8.5.
- No modificar `composer.lock` ni ejecutar `composer update` en esta ventana.
- No actualizar Herd 2.1.1 sin superar la compuerta de la sección 6.

## 3. Separación CLI/web

| Entorno | Ruta actual | Atiende | Versión actual | Verificación propia |
|---|---|---|---|---|
| Web | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` | Nginx/Adminer en `127.0.0.1:9084` | 8.4.23 | `php-cgi.exe -v`, workers, cabecera HTTP, DLL |
| CLI | `C:\Users\User\.config\herd\bin\php84\php.exe` | Terminal y `composer` | 8.4.23 | `where php`, `php -v`, `php -m`, `php --ini` |
| CLI alterno | `C:\php\php.exe` | PATH de usuario, sombreado | 8.3.33 | Solo si se reactiva; no usar |
| Herd `desoft` CLI | `C:\Users\desoft\.config\herd\bin\php84\php.exe` | Herd de `desoft` | 8.4.23 | No es el `php` efectivo actual |

Actualizar el PHP web solo corrige `php-cgi.exe`. Actualizar el CLI solo corrige `php.exe`. Composer usa el CLI, no el web.

## 4. Verificación del fix de Brotli

El sufijo `-1` es una señal de reconstrucción, no una prueba suficiente. La aceptación requiere:

1. Nombre exacto del ZIP oficial `-1`.
2. SHA-256 igual al publicado por `windows.php.net`.
3. Comparación del contenido del ZIP oficial con la instalación:
   - `brotlidec.dll`
   - `brotlicommon.dll`
   - Si no existen DLL separadas, `php_curl.dll` y el hash del paquete completo.
4. Comparación de `VersionInfo` si el DLL declara versión; el valor esperado es 1.2.1.
5. Confirmación de que la fecha de los DLL es posterior al 2026-10-26.
6. Registro de hashes antes/después.

Comprobaciones que **no** son suficientes por sí solas:

```powershell
php -v
php -m
php -i | Select-String -Pattern 'Brotli'
curl_version()
```

`curl_version()` puede demostrar que cURL tiene soporte Brotli, pero no demuestra que la versión sea 1.2.1. La prueba definitiva es el hash del DLL contra el ZIP oficial.

Procedimiento previsto para la ventana autorizada:

```powershell
$zip = "$env:TEMP\php-8.5.12-1-nts-Win32-vs17-x64.zip"
Get-FileHash -Algorithm SHA256 -LiteralPath $zip
Expand-Archive -LiteralPath $zip -DestinationPath "$env:TEMP\php-8.5.12-1-check"

Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$env:TEMP\php-8.5.12-1-check\brotlidec.dll", `
  "$env:TEMP\php-8.5.12-1-check\brotlicommon.dll"

Get-Item "$env:TEMP\php-8.5.12-1-check\brotlidec.dll" |
  Select-Object FullName,Length,LastWriteTime,@{n='Version';e={$_.VersionInfo.FileVersion}}
```

Después, comparar con los DLL instalados:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath `
  'C:\Users\desoft\.config\herd\bin\php85\brotlidec.dll', `
  'C:\Users\desoft\.config\herd\bin\php85\brotlicommon.dll'
```

Si los hashes coinciden con el ZIP oficial, el paquete instalado es el reconstruido. Si no coinciden, no aceptar la instalación.

## 5. Secuencia de remediación

### Etapa S0 — Preflight, backup y ensayo de rollback

**No ejecutar aún.** Cuando se autorice:

1. Confirmar que no hay procesos críticos, sesiones de Composer ni trabajos de MySQL.
2. Crear backup con fecha:

```powershell
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$dir = "C:\Users\desoft\php-backups\MB-Barber-Fase-0.3-$stamp"
New-Item -ItemType Directory -Path $dir -Force | Out-Null
[Environment]::GetEnvironmentVariable('Path','User') | Set-Content "$dir\PATH-USER.txt"
[Environment]::GetEnvironmentVariable('Path','Machine') | Set-Content "$dir\PATH-MACHINE.txt"
```

3. Respaldar:

```powershell
Copy-Item -LiteralPath 'C:\php' -Destination "$dir\php-8.3.33" -Recurse
Copy-Item -LiteralPath 'C:\Users\desoft\.config\herd\bin\php84' -Destination "$dir\herd-php84-desoft" -Recurse
Copy-Item -LiteralPath 'C:\Users\desoft\.config\herd\config' -Destination "$dir\herd-config-desoft" -Recurse
Copy-Item -LiteralPath 'C:\composer\composer.phar' -Destination "$dir\composer-2.10.2.phar"
Copy-Item -LiteralPath 'C:\php\composer.phar' -Destination "$dir\php-composer-2.10.2.phar"
Copy-Item -LiteralPath 'C:\Users\desoft\.config\herd\bin\composer.phar' -Destination "$dir\herd-composer-2.10.1.phar"
```

4. Registrar hashes y estado:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath `
  'C:\php\php.exe', `
  'C:\Users\desoft\.config\herd\bin\php84\php.exe', `
  'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe', `
  'C:\composer\composer.phar', `
  'C:\Users\desoft\.config\herd\bin\composer.phar' |
  Export-Csv "$dir\hashes-antes.csv" -NoTypeInformation

php -v | Out-File "$dir\php-cli-antes.txt"
& 'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe' -v | Out-File "$dir\php-web-antes.txt"
composer --version | Out-File "$dir\composer-antes.txt"
```

5. Probar el rollback en seco, sin tocar el entorno activo:
   - Restaurar una muestra de `php.ini` a una carpeta temporal y comparar hashes.
   - Ejecutar el PHAR respaldado desde una ruta temporal: `php "$dir\composer-2.10.2.phar" --version`.
   - Ejecutar el `php.exe` respaldado con `-v` desde su ruta de backup.
   - Verificar que las cadenas de PATH guardadas son válidas, sin aplicarlas.
6. No continuar si el backup, la restauración de muestra o el PHAR respaldado fallan.

### Etapa S1 — PHP web (prioridad)

**Primero se corrige el runtime que atiende solicitudes.**

1. Comprobar el catálogo actual de Herd 1.29.0:

```text
herd php:list
```

2. Si Herd 1.29.0 ofrece 8.5.12 o 8.4.27 con paquete reconstruido:
   - Instalar/actualizar la rama elegida:
     ```text
     herd php:install 8.5
     herd php:update 8.5
     herd use 8.5
     herd restart
     ```
     o, para 8.4:
     ```text
     herd php:update 8.4
     herd use 8.4
     herd restart
     ```
   - Verificar la ruta nueva y las DLL de Brotli contra el ZIP oficial.
   - No confiar en `php -v` ni en la fecha del archivo.

3. Si Herd 1.29.0 solo ofrece paquetes antiguos o DLL no coincidentes:
   - **No aceptar** la instalación.
   - Pasar a la compuerta de Herd 2.1.1 de la sección 6.
   - Si la compuerta no se supera, no actualizar Herd y mantener el PHP web sin cambios; documentar el bloqueo.

4. Verificar el web de forma independiente:

```powershell
& 'C:\Users\desoft\.config\herd\bin\php85\php-cgi.exe' -v
Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'" |
  Select-Object ProcessId,ExecutablePath,CommandLine
(Invoke-WebRequest -Uri 'http://database.herd.test/' -Method Head -UseBasicParsing).Headers
```

5. Criterio de éxito de S1:
   - `php-cgi.exe` apunta a la ruta nueva.
   - Reporta 8.5.12 o 8.4.27.
   - Los DLL de Brotli coinciden con el ZIP oficial `-1`.
   - Los workers usan la ruta nueva.
   - Adminer responde sin `X-Powered-By: PHP/8.4.23`.

### Etapa S2 — PHP CLI

**El CLI se corrige aparte; el éxito de S1 no lo cubre.**

Opción preferida: instalación independiente en `C:\Program Files\PHP\8.5.12` o `8.4.27`, para no depender de Herd ni del perfil `User`.

1. Descargar el ZIP oficial:

```text
https://windows.php.net/downloads/releases/php-8.5.12-1-nts-Win32-vs17-x64.zip
```

o:

```text
https://windows.php.net/downloads/releases/php-8.4.27-1-nts-Win32-vs17-x64.zip
```

2. Verificar SHA-256 contra el archivo oficial:

```text
2a36a2edcb7a5b9252f638fd5e4cf84d7f6e066092654220dc0b63e5cf4e9723  php-8.5.12-1-nts-Win32-vs17-x64.zip
dbae154a0a89791f36c3d48e68bae797878333e7d6cb5721e74617de59b63ab7  php-8.4.27-1-nts-Win32-vs17-x64.zip
```

3. Extraer en una carpeta nueva. No sobrescribir `C:\php`.
4. Verificar Brotli según la sección 4.
5. Crear `php.ini` a partir de `php.ini-production`, ajustando:
   - `extension_dir`
   - `curl.cainfo`
   - `openssl.cafile`
   - extensiones requeridas
   - OPcache sin `zend_extension` en 8.5
6. Verificar:

```powershell
& 'C:\Program Files\PHP\8.5.12\php.exe' -v
& 'C:\Program Files\PHP\8.5.12\php.exe' -m
& 'C:\Program Files\PHP\8.5.12\php.exe' --ini
```

7. Añadir la ruta nueva al PATH de usuario, antes de `C:\php` y de las rutas de `C:\Users\User`.
8. Abrir una terminal nueva y verificar:

```powershell
where.exe php
php -v
```

9. Solo después de validar, retirar del PATH las entradas antiguas y renombrar/retirar `C:\php` con autorización. No borrar el backup.

Alternativa: usar el `php85` de Herd como CLI. En ese caso, el PATH debe apuntar a `C:\Users\desoft\.config\herd\bin\php85` y se debe verificar igualmente el paquete y las DLL. No usar el CLI de Herd como sustituto de la verificación web.

Criterio de éxito de S2:
- `where php` resuelve primero a la nueva ruta.
- `php -v` reporta 8.5.12 o 8.4.27.
- Las DLL de Brotli coinciden con el ZIP oficial.
- `php -m` contiene las extensiones requeridas.
- Ninguna ruta de `C:\Users\User` queda activa en PATH.

### Etapa S3 — Composer 2.11.2

1. Descargar el PHAR oficial a una carpeta temporal:

```text
https://getcomposer.org/download/2.11.2/composer.phar
```

2. Verificar SHA-256:

```text
dd158c0afd41d15fac89e1b4e47b5d42911fe316c3687cd5edac98319b25d028
```

3. Verificar la firma `.asc` con la clave oficial de Composer.
4. Confirmar que el PHP CLI ya está corregido antes de reemplazar el PHAR.
5. Reemplazar con backup:
   - `C:\composer\composer.phar`
   - `C:\php\composer.phar` (o retirar el duplicado)
   - `C:\Users\desoft\.config\herd\bin\composer.phar`
   - `C:\Users\User\.config\herd\bin\composer.phar` (o retirar el perfil)
6. Verificar la versión interna de `symfony/filesystem`:

```powershell
php --% -r "$p='phar://C:/composer/composer.phar/vendor/composer/installed.json'; $j=json_decode(file_get_contents($p),true); foreach($j['packages'] as $x){ if($x['name']==='symfony/filesystem'){ echo $x['name'].' '.$x['version'].PHP_EOL; } }"
```

`--%` evita que PowerShell expanda las variables `$p`, `$j` y `$x`.

7. Verificar:

```powershell
composer --version
composer diagnose
```

8. No ejecutar `composer self-update` ni `composer update` en el proyecto.

Criterio de éxito de S3:
- `composer --version` reporta 2.11.2.
- El `symfony/filesystem` interno está en una versión corregida.
- `composer diagnose` no reporta advisories del propio Composer.
- `composer.lock` del proyecto no cambió.

### Etapa S4 — Herd 2.1.1, solo si es imprescindible

Solo si S1 no puede completarse con Herd 1.29.0 y se supera la compuerta de la sección 6.

### Etapa S5 — Validación final

```powershell
php -v
php -m
php --ini
where.exe php
composer --version
composer diagnose
Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'" |
  Select-Object ProcessId,ExecutablePath,CommandLine
(Invoke-WebRequest -Uri 'http://database.herd.test/' -Method Head -UseBasicParsing).Headers
```

Criterios:

```text
[ ] PHP web corregido y verificado por DLL, no solo por php -v
[ ] PHP CLI corregido y verificado por DLL, no solo por php -v
[ ] Ambos entornos apuntan a rutas distintas o a la misma build corregida, según decisión
[ ] Ningún worker usa php84 8.4.23
[ ] Ninguna terminal nueva resuelve php a C:\Users\User
[ ] Composer 2.11.2 con symfony/filesystem corregido
[ ] Adminer responde y no revela 8.4.23
[ ] Rollback probado en carpeta temporal
[ ] composer.lock sin cambios
```

## 6. Compuerta para Herd 2.1.1

No actualizar Herd hasta completar esta lista:

```text
[ ] Disponibilidad oficial confirmada
[ ] Notas de versión revisadas
[ ] Requisitos de Windows revisados
[ ] Procedimiento soportado de actualización identificado
[ ] Instalador oficial descargado
[ ] Firma Authenticode válida de Beyond Code GmbH
[ ] SHA-256 registrado
[ ] Backup de C:\Users\desoft\.config\herd y del PHP actual
[ ] Rollback de Herd ensayado
[ ] Autorización expresa del usuario
```

Estado verificado al 2026-11-10:

- Herd 2.1.1 aparece en el changelog oficial con fecha 2026-11-06.
- La página oficial de descarga de Windows ofrece el instalador más reciente.
- La documentación oficial de actualización describe la actualización desde la bandeja del sistema o la configuración, y `herd php:update` para PHP.
- Los requisitos oficiales indican Windows 10 o superior y privilegios de administrador para el instalador.
- No se verificó la firma ni el hash del instalador 2.1.1 en este equipo.
- No se probó la actualización en este equipo.
- No se autoriza la actualización todavía.

Procedimiento soportado previsto:

1. Cerrar Herd desde la bandeja.
2. Usar la actualización oficial desde la bandeja o ejecutar el instalador firmado; no usar winget para esta operación.
3. Verificar firma y hash antes de ejecutar.
4. Abrir Herd y revisar `Settings → PHP`.
5. Instalar/actualizar PHP y verificar DLL contra el ZIP oficial.
6. `herd restart`.
7. Validar Adminer, workers, puertos y configuración.

## 7. Composer: disponibilidad verificada

Al 2026-11-10:

- `https://getcomposer.org/download/` muestra **Latest: v2.11.2** y el hash `dd158c0...`.
- `https://getcomposer.org/changelog/2.11.2` indica “released 2026-11-11”.
- La tabla de descargas muestra 2.11.2 con fecha 2026-11-10.
- GitHub muestra la release 2.11.2 publicada el 10 de noviembre.
- La diferencia de fecha se explica por zona horaria o por el momento de publicación del changelog; la disponibilidad oficial está confirmada.

No usar 2.11.1: su `symfony/filesystem` 5.4.54 está afectado por `GHSA-6prc-h956-hxjq`.

## 8. Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| `php -v` correcto pero Brotli vulnerable | Comparar DLL con ZIP oficial; no aceptar solo la versión |
| Herd 1.29 no ofrece paquetes `-1` | Evaluar compuerta 2.1.1; si falla, no actualizar y documentar |
| Actualizar Herd rompe el entorno | Backup, firma, hash, rollback ensayado y autorización |
| Extensión 8.4 incompatible con 8.5 | Instalar build 8.5; no copiar DLL |
| OPcache duplicado | Quitar `zend_extension=opcache` en 8.5 |
| CLI y web divergen | Verificación separada y criterios propios |
| PATH deja `php` en `C:\Users\User` | Verificar `where php`; limpiar PATH con backup |
| Composer 2.11.2 no disponible o firma inválida | No instalar; mantener 2.10.2 solo con uso restringido |
| Rollback no probado | Ensayo en seco y restauración en carpeta temporal antes de tocar el entorno |
| Pérdida de configuración | Backup de `php.ini`, Herd config, CA y PHAR |

## 9. Qué no hacer

- No ejecutar ninguna etapa de este plan sin autorización expresa.
- No aceptar `php -v` como prueba del fix de Brotli.
- No instalar PHP 8.4.27/8.5.12 sin el sufijo `-1` y sin verificar hash.
- No copiar DLL 8.4 a 8.5.
- No agregar `zend_extension=opcache` en PHP 8.5.
- No instalar Composer 2.11.1.
- No ejecutar `composer self-update` ni `composer update` en esta ventana.
- No actualizar Herd 2.1.1 sin superar la compuerta.
- No modificar firewall, MySQL, cuentas ni ACL.
- No ejecutar pruebas de explotación.

## 10. Rollback

Ver `FASE-0.3-PLAN-ROLLBACK.md`. El rollback debe ensayarse antes de la ventana y no puede dejar 8.4.23/8.3.33 como estado final.
