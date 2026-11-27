# Fase 0.4 — Backup y rollback de S0

- Fecha: 2026-11-11
- Estado: **procedimiento no ejecutado.**
- Objetivo: garantizar que el runtime web pueda restaurarse exactamente si S0-B falla o si Herd vuelve a modificar el entorno.
- Alcance: `C:\Users\desoft\.config\herd\bin\php84` y la metadata mínima de Herd.

## 1. Principios

1. El backup se crea **antes** de tocar el runtime.
2. El backup se verifica por hashes, no solo por existencia.
3. El backup vive fuera del web root y fuera de `php84`.
4. El runtime anterior se conserva renombrado; no se borra.
5. El rollback se ensaya en seco antes de la ventana.
6. `php.ini` se respalda aparte y se compara por directivas, no solo por hash.
7. El CLI efectivo, PATH y Composer no forman parte de este backup.

## 2. Alcance del backup

| Elemento | Ruta | Motivo |
|---|---|---|
| Runtime web | `C:\Users\desoft\.config\herd\bin\php84` | Binarios, DLL, extensiones y `php.ini` |
| `php.ini` | `...\php84\php.ini` | Copia de restauración rápida |
| Metadata PHP | `C:\Users\desoft\.config\herd\config\php.json` | Versión instalada |
| Config Herd | `C:\Users\desoft\.config\herd\config\config.json` | Versión activa, puertos y auto-update |
| Config Valet | `C:\Users\desoft\.config\herd\config\valet\config.json` | Paths, TLD y loopback |
| Config Nginx | `C:\Users\desoft\.config\herd\config\nginx\nginx.conf` | Referencia; S0 no lo cambia |
| CA pública | `C:\Users\desoft\.config\herd\config\php\cacert.pem` | Referencia de configuración |

No respaldar claves privadas, certificados TLS, `.env`, secretos ni bases de datos en este procedimiento.

## 3. Destino

```text
C:\Users\desoft\Backups\Herd\fase-0.4\<timestamp>
```

El destino debe estar fuera de:

- `C:\Users\desoft\Herd`
- `C:\Users\desoft\.config\herd\bin`
- Cualquier ruta servida por Nginx.

## 4. Creación del backup

```powershell
$stamp  = Get-Date -Format 'yyyyMMdd-HHmmss'
$root   = 'C:\Users\desoft\Backups\Herd\fase-0.4'
$backup = Join-Path $root $stamp
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'
$config  = 'C:\Users\desoft\.config\herd\config'

New-Item -ItemType Directory -Path $backup -Force | Out-Null
New-Item -ItemType Directory -Path "$backup\config" -Force | Out-Null

robocopy $runtime "$backup\php84" /E /COPY:DAT /DCOPY:DAT /R:1 /W:1
if ($LASTEXITCODE -ge 8) { throw "Backup del runtime falló: $LASTEXITCODE" }

Copy-Item -LiteralPath "$runtime\php.ini" -Destination "$backup\php.ini" -Force
Copy-Item -LiteralPath "$config\php.json" -Destination "$backup\config\php.json" -Force
Copy-Item -LiteralPath "$config\config.json" -Destination "$backup\config\config.json" -Force
Copy-Item -LiteralPath "$config\valet\config.json" -Destination "$backup\config\valet-config.json" -Force
Copy-Item -LiteralPath "$config\nginx\nginx.conf" -Destination "$backup\config\nginx.conf" -Force
Copy-Item -LiteralPath "$config\php\cacert.pem" -Destination "$backup\config\cacert.pem" -Force
```

`robocopy` devuelve 0–7 en éxito. Un código 8 o superior es error y obliga a detener.

## 5. Manifiesto de hashes

Generar un manifiesto del runtime original:

```powershell
$manifest = Get-ChildItem -LiteralPath $runtime -Recurse -File -Force |
  ForEach-Object {
    [pscustomobject]@{
      Relative = $_.FullName.Substring($runtime.Length + 1)
      Length   = $_.Length
      SHA256   = (Get-FileHash -Algorithm SHA256 -LiteralPath $_.FullName).Hash
    }
  }

$manifest | Export-Csv -LiteralPath "$backup\manifest-runtime-before.csv" `
  -NoTypeInformation -Encoding UTF8
```

Hashear la metadata:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$backup\config\php.json", `
  "$backup\config\config.json", `
  "$backup\config\valet-config.json", `
  "$backup\config\nginx.conf", `
  "$backup\config\cacert.pem", `
  "$backup\php.ini" |
  Format-List | Out-File -FilePath "$backup\hashes-config-before.txt" -Encoding utf8
```

## 6. Verificación del backup

1. Confirmar que `$backup\php84\php-cgi.exe`, `php8.dll`, `brotlidec.dll`, `brotlicommon.dll` y `php.ini` existen.
2. Comparar el número de archivos del runtime con el backup.
3. Comparar hashes del backup contra `manifest-runtime-before.csv`.
4. Verificar que el ZIP oficial, si se descargó, tiene el SHA-256 esperado.
5. Verificar que el backup no está dentro de una ruta servida por Nginx.

Comprobación de integridad:

```powershell
$backupFiles = Get-ChildItem -LiteralPath "$backup\php84" -Recurse -File -Force |
  ForEach-Object {
    [pscustomobject]@{
      Relative = $_.FullName.Substring("$backup\php84".Length + 1)
      Length   = $_.Length
      SHA256   = (Get-FileHash -Algorithm SHA256 -LiteralPath $_.FullName).Hash
    }
  }

$before = Import-Csv -LiteralPath "$backup\manifest-runtime-before.csv"
Compare-Object $before $backupFiles -Property Relative,SHA256
```

Sin diferencias = backup íntegro.

## 7. Ensayo en seco del rollback

Se ejecuta en una copia temporal, nunca sobre el runtime activo:

```powershell
$test = 'C:\Users\desoft\AppData\Local\Temp\opencode\rollback-test'
New-Item -ItemType Directory -Path $test -Force | Out-Null

Copy-Item -LiteralPath "$backup\php84" -Destination "$test\php84" -Recurse -Force
Copy-Item -LiteralPath "$backup\config\php.json" -Destination "$test\php.json" -Force

Rename-Item -LiteralPath "$test\php84" -NewName 'php84.pre-s0-test'
Copy-Item -LiteralPath "$backup\php84" -Destination "$test\php84" -Recurse -Force

Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$test\php84\php-cgi.exe", `
  "$test\php84\php8.dll", `
  "$test\php.json"
```

El ensayo debe demostrar que:

- La copia del runtime se puede renombrar y restaurar.
- Los hashes restaurados coinciden con el manifiesto.
- `php.json` se puede restaurar sin corromperse.
- No se necesita tocar el CLI efectivo, PATH ni Composer.

No iniciar Herd contra la carpeta temporal. No cambiar `php.json` real durante el ensayo.

## 8. Disparadores de rollback

Ejecutar rollback si ocurre cualquiera de estos casos:

1. `php-cgi.exe` no inicia o el puerto 9084 no escucha.
2. Nginx devuelve 502/500 o la página por defecto falla.
3. `php-cgi -v` no reporta 8.4.27.
4. Los hashes de `php-cgi.exe`, `php8.dll`, `brotlidec.dll` o `brotlicommon.dll` no coinciden con el paquete oficial.
5. El SBOM o la verificación de Brotli no acredita 1.2.1.
6. Faltan `redis`, `mongodb`, `herd`, `curl`, `openssl` u OPcache.
7. `php.ini` pierde CA, `extension_dir`, extensiones u OPcache.
8. Herd reemplaza el runtime o vuelve a ofrecer una actualización con Brotli 1.2.0.
9. Herd no puede leer `php.json` o lo revierte a 8.4.23.
10. Cualquier error no explicado en el log de Herd o Nginx.
11. Duda razonable sobre la integridad del runtime.

Ante un disparador, no intentar “arreglar” con `herd php:update`.

## 9. Procedimiento de rollback

### Paso R1 — Detener Herd

```powershell
$herd = 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat'
& $herd stop
```

Cerrar Herd desde la bandeja. Verificar que no haya `php-cgi.exe` ni `nginx.exe` usando el runtime. Si Herd vuelve a iniciar, cerrarlo de nuevo antes de continuar.

### Paso R2 — Apartar el runtime fallido

```powershell
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'
$stamp   = Get-Date -Format 'yyyyMMdd-HHmmss'
$failed  = "$runtime.failed-s0-$stamp"

Rename-Item -LiteralPath $runtime -NewName (Split-Path $failed -Leaf)
```

No borrar `$failed`: se conserva para análisis.

### Paso R3 — Restaurar el runtime anterior

```powershell
$backup = 'C:\Users\desoft\Backups\Herd\fase-0.4\<timestamp>'
$old    = "$runtime.pre-s0-<timestamp>"

Rename-Item -LiteralPath $old -NewName 'php84'
```

Si no existe `$old`, restaurar desde `$backup\php84`:

```powershell
robocopy "$backup\php84" $runtime /E /COPY:DAT /DCOPY:DAT /R:1 /W:1
if ($LASTEXITCODE -ge 8) { throw "Restauración falló: $LASTEXITCODE" }
```

### Paso R4 — Restaurar metadata

```powershell
Copy-Item -LiteralPath "$backup\config\php.json" `
  -Destination 'C:\Users\desoft\.config\herd\config\php.json' -Force
```

Restaurar `config.json` solo si S0 lo modificó. En S0-B no se modifica.

### Paso R5 — Restaurar `php.ini`

```powershell
Copy-Item -LiteralPath "$backup\php.ini" `
  -Destination "$runtime\php.ini" -Force
```

Herd puede regenerar `php.ini` al iniciar. Si lo hace, comparar las directivas efectivas contra `FASE-0.4-PREFLIGHT.md`; no exigir un hash idéntico si el contenido funcional coincide.

### Paso R6 — Iniciar y verificar

1. Abrir Herd.
2. Verificar `php-cgi -v` → 8.4.23.
3. Verificar hashes actuales contra la línea base.
4. Verificar `redis`, `mongodb`, `herd`, `curl`, `openssl`, OPcache.
5. Verificar puertos 80/9001/9084 y HTTP 200.
6. Revisar `main.log` y el log de Nginx.
7. Confirmar que el CLI efectivo, PATH y Composer no cambiaron.

### Paso R7 — Cerrar el incidente

- Documentar causa, hora, disparador y evidencia.
- Conservar `$failed` y el backup.
- No reintentar S0-B sin nueva autorización.
- Si el rollback también falla, escalar y no seguir modificando el runtime.

## 10. Objetivos de recuperación

| Métrica | Objetivo |
|---|---|
| RTO del runtime web | ≤ 15 minutos desde el disparador |
| RPO | Estado del runtime al momento del backup; no hay datos de aplicación |
| Verificación post-rollback | Hashes, extensiones, puertos y HTTP 200 |
| Retención del backup | ≥ 7 días después de la aceptación |

## 11. Evidencia mínima

- `manifest-runtime-before.csv`
- `hashes-config-before.txt`
- Copia de `php.ini`, `php.json`, `config.json`
- Salida de `php-cgi -v` y `php-cgi -m` antes/después
- Hashes antes/después
- Log de Herd y Nginx de la ventana
- Registro de rollback, si aplica
- Firma de aceptación o de incidente
