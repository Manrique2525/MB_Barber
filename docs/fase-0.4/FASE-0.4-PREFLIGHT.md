# Fase 0.4 — Preflight de S0

- Fecha: 2026-11-11
- Estado: **procedimiento de solo lectura. No ejecutar S0 desde este documento.**
- Objetivo: confirmar que el entorno, el runtime web, el respaldo y el rollback están en condiciones antes de autorizar cualquier cambio.
- Resultado esperado: **GO** solo si todas las comprobaciones obligatorias pasan.

## 1. Reglas del preflight

1. Ejecutar solo consultas de lectura.
2. No detener Herd, Nginx, PHP-CGI ni HerdHelper.
3. No ejecutar `herd php:update`, `herd php:install` ni `herd use`.
4. No editar `php.ini` ni `php.json`.
5. No descargar ni extraer paquetes dentro del runtime.
6. Guardar la evidencia en el directorio de la ventana, no en el runtime.
7. Repetir el preflight inmediatamente antes de la ventana: el estado de Herd es dinámico.

## 2. Línea base observada

| Elemento | Valor observado | Nota |
|---|---|---|
| Herd | 1.29.0 | CLI real en `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat` |
| PHP web | 8.4.23 CGI-FCGI, NTS, Visual C++ 2022 x64 | Compilado 2026-07-01 |
| `php-cgi.exe` | `C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe` | Activo en `127.0.0.1:9084` |
| `php.ini` cargado | `C:\Users\desoft\.config\herd\bin\php84\php.ini` | 71.294 bytes |
| SHA-256 `php.ini` | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` | Baseline; puede cambiar si Herd lo regenera |
| mtime `php.ini` | 2026-11-11 07:35:58 | Coincide con un arranque de Herd; causa exacta no confirmada |
| SHA-256 `php.json` | `6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8` | Contiene `installed_8.4: 8.4.23` |
| SHA-256 `cacert.pem` | `EB09DE8CF63229D1FFAA84B6C28A4A8B7801EECD88F8C28C1A0C3DF3A02919E4` | CA de curl/openssl |
| SHA-256 `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` | Runtime actual |
| SHA-256 `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` | Runtime actual |
| SHA-256 `brotlidec.dll` | `C78C4F70D5F4D3C0D09B0B8DFC258632250FB739879E79B095BA9BC5895FD5A3` | No acredita 1.2.1 |
| SHA-256 `brotlicommon.dll` | `4C912442C03DEA80DA2D19F80A33A90DD949CE5D52E6D74A079FEFA651D378CA` | No acredita 1.2.1 |
| Tamaño del runtime | 93.702.481 bytes (89,4 MB) | ~1 GB libre recomendado para backup |
| Servicio HerdHelper | Running / Automatic | No es el servicio de PHP |
| API Herd | `[::]:9001` | Escucha en todas las interfaces; hallazgo heredado de Fase 0.3 |
| Nginx | `127.0.0.1:80` | Workers variables |
| PHP-CGI | `127.0.0.1:9084` | PID variable |
| VC++ runtime | `vcruntime140.dll`, `vcruntime140_1.dll`, `msvcp140.dll` 14.50.35719.0 | PHP 8.4 ya funciona con esta base |

La línea base de PIDs y puertos cambia con cada reinicio de Herd. Registrar los valores del momento, no confiar en los de esta tabla.

## 3. Comandos de verificación

Definir rutas:

```powershell
$herd    = 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat'
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'
$ini     = Join-Path $runtime 'php.ini'
$stamp   = Get-Date -Format 'yyyyMMdd-HHmmss'
$evidence = "C:\Users\desoft\Backups\Herd\fase-0.4\preflight-$stamp"
New-Item -ItemType Directory -Path $evidence -Force | Out-Null
```

Versión y disponibilidad:

```powershell
& $herd --version
& $herd php:list --json | Tee-Object -FilePath "$evidence\php-list.json"
```

Servicio, procesos y puertos:

```powershell
Get-Service -Name HerdHelper | Select-Object Name,Status,StartType |
  Tee-Object -FilePath "$evidence\herdhelper.txt"

Get-Process -Name Herd,nginx,php-cgi -ErrorAction SilentlyContinue |
  Select-Object Id,ProcessName,Path |
  Tee-Object -FilePath "$evidence\processes.txt"

Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 -ErrorAction SilentlyContinue |
  Select-Object LocalAddress,LocalPort,OwningProcess |
  Tee-Object -FilePath "$evidence\ports.txt"
```

Runtime web:

```powershell
& "$runtime\php-cgi.exe" -v | Tee-Object -FilePath "$evidence\php-cgi-version.txt"
& "$runtime\php-cgi.exe" -m | Tee-Object -FilePath "$evidence\php-cgi-modules.txt"
& "$runtime\php-cgi.exe" -i |
  Select-String -Pattern 'Loaded Configuration File|Configuration File \(php.ini\) Path|BROTLI|brotli|extension_dir|openssl\.cafile|curl\.cainfo' |
  Tee-Object -FilePath "$evidence\php-cgi-ini.txt"
```

No guardar la salida completa de `php-cgi -i` si contiene variables de entorno o secretos. Guardar solo las líneas necesarias.

Hashes:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$runtime\php-cgi.exe", `
  "$runtime\php8.dll", `
  "$runtime\brotlidec.dll", `
  "$runtime\brotlicommon.dll", `
  $ini, `
  'C:\Users\desoft\.config\herd\config\php.json' |
  Tee-Object -FilePath "$evidence\hashes.txt"
```

Directivas de `php.ini` que deben preservarse:

```powershell
Select-String -LiteralPath $ini -Pattern `
  '^(extension_dir|extension\s*=|zend_extension|openssl\.cafile|curl\.cainfo|opcache\.enable|opcache\.enable_cli|expose_php|display_errors|memory_limit|cgi\.fix_pathinfo)\s*=?' |
  Tee-Object -FilePath "$evidence\php-ini-directives.txt"
```

Metadata de Herd:

```powershell
Get-Content -LiteralPath 'C:\Users\desoft\.config\herd\config\php.json' |
  Tee-Object -FilePath "$evidence\php.json.txt"
Get-Content -LiteralPath 'C:\Users\desoft\.config\herd\config\config.json' |
  Tee-Object -FilePath "$evidence\config.json.txt"
```

Capacidad y runtime de Visual C++:

```powershell
Get-PSDrive -Name C | Select-Object Used,Free |
  Tee-Object -FilePath "$evidence\disk.txt"
Get-Item -LiteralPath `
  'C:\Windows\System32\vcruntime140.dll', `
  'C:\Windows\System32\vcruntime140_1.dll', `
  'C:\Windows\System32\msvcp140.dll' |
  Select-Object Name,Length,@{n='FileVersion';e={$_.VersionInfo.FileVersion}} |
  Tee-Object -FilePath "$evidence\vcruntime.txt"
```

Estado de actualización:

```powershell
& $herd php:list --json
```

Resultado esperado antes de S0: `8.4` instalado, global y con `updateAvailable: true`. Ese `true` confirma que Herd ofrece 8.4.27, pero no que ese paquete tenga Brotli 1.2.1.

## 4. Comprobaciones obligatorias

| # | Comprobación | Criterio GO |
|---|---|---|
| P1 | Herd es 1.29.0 | Coincide |
| P2 | PHP web es 8.4.23 | Coincide con la línea base |
| P3 | `php-cgi.exe` carga el `php.ini` de `php84` | Ruta exacta |
| P4 | `php.ini` conserva CA, extensiones y OPcache | Directivas presentes |
| P5 | Extensiones `redis`, `mongodb`, `herd` cargan | Presentes en `-m` |
| P6 | SHA-256 del runtime guardados | Archivo de evidencia generado |
| P7 | `php.json` respaldado | Hash y copia |
| P8 | HerdHelper Running/Automatic | Sin cambios |
| P9 | Nginx en loopback:80 y PHP en loopback:9084 | Sin exposiciones nuevas |
| P10 | Espacio libre suficiente | ≥ 1 GB |
| P11 | VC++ runtime presente | Tres DLL y versión |
| P12 | Paquete oficial verificado | SHA, SBOM y DLL de Brotli 1.2.1 |
| P13 | Backup de `php84` verificable | Manifiesto y restauración en temporal |
| P14 | Rollback documentado y responsable asignado | `FASE-0.4-BACKUP-Y-ROLLBACK.md` |
| P15 | Autorización G0 y ventana G4 | Registro escrito |

## 5. Observaciones de riesgo

1. **`php.ini` es dinámico.** Su mtime cambió a las 07:35:58, coincidiendo con el arranque de Herd. No se confirmó si Herd reescribe el contenido; la aceptación debe comparar directivas efectivas, no solo el hash.
2. **La actualización nativa no sirve.** `updateAvailable: true` no significa que el paquete tenga Brotli 1.2.1. La evidencia está en `FASE-0.4-VERSION-OBJETIVO-Y-BROTLI.md`.
3. **El runtime es atómico.** No se puede reemplazar solo `php-cgi.exe`: comparte `php8.dll` con `php.exe`. Cualquier reemplazo afecta el `php.exe` no efectivo de `php84`.
4. **Herd puede reiniciar servicios.** Cerrar la aplicación y verificar procesos antes de renombrar el runtime.
5. **Backup fuera del web root.** No guardar respaldos en `C:\Users\desoft\Herd` ni en una ruta servida por Nginx.

## 6. Resultado del preflight

Marcar una sola opción:

- [ ] **GO:** todas las comprobaciones P1–P15 pasan.
- [ ] **NO-GO:** falta autorización, backup, paquete verificado o rollback.
- [ ] **DETENER:** se detectó un cambio inesperado en el runtime o en `php.ini`.

Firmas:

| Rol | Nombre | Fecha | Resultado |
|---|---|---|---|
| Responsable técnico | | | |
| Aprobador | | | |
| Observador | | | |
