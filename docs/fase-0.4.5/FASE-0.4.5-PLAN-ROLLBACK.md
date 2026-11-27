# Fase 0.4.5 - Plan de rollback

- Fecha: 2026-11-12
- Estado: **plan documentado; rollback activo no ejecutado.**
- Objetivo: recuperar PHP 8.4.23 y el servicio Herd/Nginx/Adminer si S0-B falla.
- Base: respaldo 0.4.4 verificado y copia inmediata del runtime anterior.
- Condición: este plan no autoriza por sí solo la restauración.

## 1. Estrategia

Se definen dos niveles:

| Nivel | Uso | Fuente | Velocidad |
|---|---|---|---|
| **R1 - Rollback inmediato** | Falla durante o inmediatamente después de S0-B; la copia antigua sigue disponible | `$rollback\php84.old` + `$rollback\php.json` | 5-10 min |
| **R2 - Restauración completa** | R1 no está disponible, el runtime quedó corrupto o se perdió la copia | Respaldo 0.4.4, 91 archivos | 15-20 min |

R1 no requiere Administrador. R2 solo requiere elevación si hay que reescribir las tres DLL externas en `Program Files`; en S0-B esas DLL no se modifican.

## 2. Qué se recupera

El respaldo 0.4.4 contiene 91 archivos:

| Grupo | Archivos | Destino |
|---|---:|---|
| Runtime PHP | 75 | `C:\Users\desoft\.config\herd\bin\php84` |
| Configuración | 12 | `C:\Users\desoft\.config\herd\config` |
| DLL externas | 3 | `C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin` |
| Auxiliar | 1 | `C:\Users\desoft\.config\herd\openssl.cnf` |
| **Total** | **91** | |

Archivos críticos del runtime:

- `php-cgi.exe`
- `php.exe`
- `php8.dll`
- `php.ini`
- `brotlidec.dll`
- `brotlicommon.dll`
- `ext\*.dll`

Configuración crítica:

- `C:\Users\desoft\.config\herd\config\php.json`
- `C:\Users\desoft\.config\herd\config\config.json`
- `C:\Users\desoft\.config\herd\config\valet\config.json`
- `C:\Users\desoft\.config\herd\config\php\cacert.pem`

## 3. Variables de rollback

```powershell
$rollback = 'C:\Users\desoft\Backups\Herd\fase-0.4.5-s0b\<timestamp>'
$phpRoot  = 'C:\Users\desoft\.config\herd\bin\php84'
$phpCfg   = 'C:\Users\desoft\.config\herd\config\php.json'
$backup   = 'C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726'
$evidence = 'C:\Users\desoft\AppData\Local\Temp\opencode\s0b-<timestamp>\evidence'
```

No sobrescribir `$backup`.

## 4. R1 - Rollback inmediato

### 4.1 Cuándo usarlo

- PHP no arranca.
- `php-cgi -v` no devuelve 8.4.27.
- La cabecera HTTP no es `PHP/8.4.27`.
- Falta una extensión.
- Brotli no es 1.2.1.
- Error nuevo en logs.
- `php.json` inválido.
- El runtime quedó incompleto.
- Se detectó una actualización nativa no autorizada.

### 4.2 Secuencia

```powershell
$ts = Get-Date -Format 'yyyyMMdd-HHmmss'

# 1. Detener Herd y sus hijos
$herdMain = Get-CimInstance Win32_Process -Filter "Name='Herd.exe'" |
    Where-Object { $_.CommandLine -notmatch '--type=' } |
    Select-Object -First 1
if ($herdMain) {
    taskkill.exe /PID $herdMain.ProcessId /T /F
}

Start-Sleep -Seconds 5
$remaining = Get-Process Herd,nginx,php-cgi -ErrorAction SilentlyContinue
"Remaining=$($remaining.Count)"
$remaining | Select-Object Id,ProcessName,Path

# 2. Retirar el runtime fallido sin borrar evidencia
if (Test-Path -LiteralPath $phpRoot) {
    Move-Item -LiteralPath $phpRoot -Destination "$rollback\php84.failed-$ts"
}

# 3. Restaurar la copia anterior
Move-Item -LiteralPath "$rollback\php84.old" -Destination $phpRoot

# 4. Restaurar metadatos
Copy-Item -LiteralPath "$rollback\php.json" -Destination $phpCfg -Force

# 5. Verificar que no quedan procesos
Get-Process Herd,nginx,php-cgi -ErrorAction SilentlyContinue

# 6. Arrancar Herd
Start-Process -FilePath 'C:\Program Files\Herd\Herd.exe'
```

### 4.3 Verificación R1

```powershell
& "$phpRoot\php-cgi.exe" -v
& "$phpRoot\php-cgi.exe" -m
Get-Content -LiteralPath $phpCfg -Raw

Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 |
    Select-Object LocalAddress,LocalPort,OwningProcess

curl.exe -sS -D - -o NUL --max-time 10 `
    -H "Host: database.herd.test" http://127.0.0.1/

curl.exe -sS --max-time 5 http://127.0.0.1:9001/version
```

Criterios:

| Criterio | Requerido |
|---|---|
| PHP | 8.4.23, `cgi-fcgi`, NTS x64 |
| `php-cgi.exe` hash | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php8.dll` hash | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `php.ini` hash | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `php.json` | `8.4.23 / 23` |
| Adminer | HTTP 200, `X-Powered-By: PHP/8.4.23` |
| API Herd | 1.29.0 |
| Puerto 9084 | escuchando |
| Errores nuevos | ninguno |

Si R1 falla, no reintentar en caliente. Pasar a R2.

## 5. R2 - Restauración completa desde 0.4.4

### 5.1 Cuándo usarlo

- `$rollback\php84.old` no existe o está dañado.
- El runtime nuevo y el anterior quedaron incompatibles.
- Se requiere restaurar los 91 archivos.
- R1 no recupera el servicio.

### 5.2 Secuencia

```powershell
$ts = Get-Date -Format 'yyyyMMdd-HHmmss'

# 1. Detener Herd y sus hijos
$herdMain = Get-CimInstance Win32_Process -Filter "Name='Herd.exe'" |
    Where-Object { $_.CommandLine -notmatch '--type=' } |
    Select-Object -First 1
if ($herdMain) {
    taskkill.exe /PID $herdMain.ProcessId /T /F
}
Start-Sleep -Seconds 5

# 2. Retirar el runtime actual sin borrar evidencia
if (Test-Path -LiteralPath $phpRoot) {
    Move-Item -LiteralPath $phpRoot -Destination "$rollback\php84.failed-full-$ts"
}
New-Item -ItemType Directory -Path $phpRoot -Force | Out-Null

# 3. Restaurar runtime y configuración desde el mapa
$map = Import-Csv -LiteralPath "$backup\restore-map.csv"

foreach ($r in $map) {
    if ($r.Group -eq 'external') { continue }  # se tratan en 5.3

    $src = Join-Path $backup $r.BackupRelative
    $dst = $r.RestoreTarget

    if (-not (Test-Path -LiteralPath $src)) {
        throw "Falta en respaldo: $($r.BackupRelative)"
    }

    New-Item -ItemType Directory -Path (Split-Path -Parent $dst) -Force | Out-Null
    Copy-Item -LiteralPath $src -Destination $dst -Force
}

# 4. Restaurar DLL externas solo si su hash difiere;
#    esto requiere consola elevada.
$external = $map | Where-Object { $_.Group -eq 'external' }
foreach ($r in $external) {
    $src = Join-Path $backup $r.BackupRelative
    $dst = $r.RestoreTarget
    $srcHash = (Get-FileHash -Algorithm SHA256 -LiteralPath $src).Hash
    $dstHash = if (Test-Path -LiteralPath $dst) {
        (Get-FileHash -Algorithm SHA256 -LiteralPath $dst).Hash
    } else { '' }

    if ($srcHash -ne $dstHash) {
        Copy-Item -LiteralPath $src -Destination $dst -Force
    }
}

# 5. Verificar los 91 destinos
$errors = @()
foreach ($r in $map) {
    $dst = $r.RestoreTarget
    $expected = (Import-Csv -LiteralPath "$backup\manifest-sha256.csv" |
        Where-Object { $_.RelativePath -eq $r.BackupRelative }).SHA256

    if (-not (Test-Path -LiteralPath $dst)) {
        $errors += "MISSING $($r.BackupRelative)"
        continue
    }

    $actual = (Get-FileHash -Algorithm SHA256 -LiteralPath $dst).Hash
    if ($actual -ne $expected) {
        $errors += "HASH $($r.BackupRelative)"
    }
}
"RestoreErrors=$($errors.Count)"
$errors

# 6. Arrancar Herd
Start-Process -FilePath 'C:\Program Files\Herd\Herd.exe'
```

### 5.3 DLL externas y permisos

Las tres DLL externas están en:

```text
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\php_herd-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\php_redis-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\php_mongodb-8.4.dll
```

`BUILTIN\Usuarios` solo tiene lectura/ejecución. Reescribirlas requiere **Administrador**. En S0-B no se modifican; si sus hashes siguen siendo:

```text
php_herd-8.4.dll    B919AFAC7537DBDF1DBB0F9C290A3B34C2D650E3662FEAE45178E55EB6B4B1BB
php_redis-8.4.dll   E571ABBB5AB59B1548484DB771E1515B06A8B9214D1768DC0962A358B02A8DC6
php_mongodb-8.4.dll 92EEF458F3614139E7A9D697F8B0AF0E5E3191AD6B35691EB43DF19EEFCDDC5
```

no es necesario reescribirlas. Si se reescriben, hacerlo con autorización administrativa y verificar de nuevo.

### 5.4 Verificación R2

```powershell
& "$phpRoot\php-cgi.exe" -v
& "$phpRoot\php-cgi.exe" -m
Get-Content -LiteralPath $phpCfg -Raw

curl.exe -sS -D - -o NUL --max-time 10 `
    -H "Host: database.herd.test" http://127.0.0.1/
curl.exe -sS --max-time 5 http://127.0.0.1:9001/version
```

Criterios: PHP 8.4.23, `X-Powered-By: PHP/8.4.23`, API 1.29.0, Adminer 200, 91/91 hashes, `php.json` 8.4.23/23, sin errores nuevos.

## 6. Rollback tras un éxito aparente

Si S0-B pareció exitoso pero después falla, o si una actualización nativa de Herd sobrescribe el runtime:

1. Detener Herd.
2. Verificar si existe `$rollback\php84.old`.
3. Si existe, aplicar R1.
4. Si no existe, aplicar R2.
5. No ejecutar `herd php:update 8.4` ni actualizar Herd durante la recuperación.
6. Documentar el evento y la causa.

Si el fallo se debe a una actualización de la aplicación Herd, el rollback del runtime no revierte la aplicación. Ese escenario requiere una decisión separada.

## 7. Orden de restauración

1. Detener Herd, PHP-CGI y Nginx.
2. Confirmar que no hay procesos con DLL del runtime cargadas.
3. Retirar el runtime fallido, sin borrarlo.
4. Restaurar primero `php84` y `php.ini`.
5. Restaurar `php.json`.
6. Restaurar el resto de configuración si se usa R2.
7. Confirmar hashes.
8. Arrancar Herd.
9. Validar PHP, API, Nginx y Adminer.
10. Cerrar la ventana y conservar evidencia.

Nunca restaurar archivos mientras `php-cgi` está activo.

## 8. Permisos y elevación

| Acción | Permiso |
|---|---|
| Detener Herd/Nginx/PHP-CGI | Usuario propietario |
| Restaurar `php84` y `php.ini` | Usuario propietario |
| Restaurar `php.json` y configuración | Usuario propietario |
| Restaurar `openssl.cnf` auxiliar | Usuario propietario |
| Restaurar DLL externas en `Program Files` | **Administrador** |
| Detener/iniciar `HerdHelper` | **Administrador**; no necesario |
| Arrancar Herd | Usuario estándar |

## 9. RTO y RPO

| Métrica | Estimación |
|---|---|
| RTO R1 | 5-10 min |
| RTO R2 | 15-20 min |
| RPO de archivos | 0; el respaldo es previo y verificado |
| Pérdida de datos de aplicación | No aplica; no hay datos de proyecto en el runtime |
| Ventana recomendada | 30 min |

No hay un RTO medido en un rollback activo. La estimación debe validarse en una ventana autorizada.

## 10. Criterios de aborto del rollback

- No se puede detener Herd o quedan procesos con DLL cargadas.
- El respaldo no está disponible o no coincide.
- El runtime anterior no existe y R2 no puede completarse.
- Los hashes restaurados no coinciden.
- PHP 8.4.23 no arranca.
- Adminer no responde.
- Aparece un error nuevo no explicado.

En cualquiera de estos casos: detener la ventana, no reintentar a ciegas, conservar evidencia y escalar.

## 11. Evidencia mínima del rollback

- `processes-before-rollback.txt`
- `processes-after-stop.txt`
- `rollback-source.txt` con ruta usada (R1 o R2)
- `hashes-restored.txt`
- `php-version-after-rollback.txt`
- `adminer-headers-after-rollback.txt`
- `herd-version-after-rollback.txt`
- `errors-after-rollback.txt`
- duración real

## 12. Estado de este documento

**Rollback activo no ejecutado.** La restauración en staging de 0.4.4 sí fue verificada: 91/91 archivos y hashes. Este documento define cómo se ejecutaría el rollback real bajo una autorización independiente.
