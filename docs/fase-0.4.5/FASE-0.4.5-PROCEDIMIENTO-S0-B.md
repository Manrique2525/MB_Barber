# Fase 0.4.5 - Procedimiento S0-B

- Fecha: 2026-11-12
- Estado: **procedimiento documentado; no ejecutado.**
- Objetivo: sustituir PHP web 8.4.23 por PHP oficial 8.4.27-1 conservando Herd 1.29.0.
- Condición: requiere autorización escrita independiente. Este documento no autoriza S0-B.

## 1. Precondiciones de autorización

Antes de ejecutar cualquier comando de este procedimiento debe existir:

1. Autorización escrita y firmada para S0-B.
2. Aceptación de que la sustitución es **no soportada por Herd**.
3. Aceptación de que S0-B es **web-only** y no actualiza el CLI del PATH ni `C:\php`.
4. Ventana de mantenimiento aprobada.
5. Responsable de ejecución y responsable de rollback identificados.
6. Criterio de aborto aceptado: cualquier fallo de hash, arranque, extensión, HTTP o log obliga a rollback.
7. Confirmación de que no se ejecutará `herd php:update 8.4` ni una actualización de Herd durante la ventana.
8. Confirmación de que no hay proyectos ni usuarios dependientes de `database.herd.test` durante la ventana.

Si falta cualquiera de estos elementos: **no iniciar S0-B**.

## 2. Variables de trabajo

Ejecutar en una consola PowerShell elevada solo si una operación concreta lo requiere. El reemplazo del runtime y de `php.json` no requiere elevación.

```powershell
$ts        = Get-Date -Format 'yyyyMMdd-HHmmss'
$phpRoot   = 'C:\Users\desoft\.config\herd\bin\php84'
$phpCfg    = 'C:\Users\desoft\.config\herd\config\php.json'
$backup    = 'C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726'
$zip       = 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-nts-Win32-vs17-x64.zip'
$work      = "C:\Users\desoft\AppData\Local\Temp\opencode\s0b-$ts"
$pkg       = "$work\pkg"
$staging   = "$work\php84-new"
$rollback  = "C:\Users\desoft\Backups\Herd\fase-0.4.5-s0b\$ts"
$evidence  = "$work\evidence"
```

Crear el área de trabajo y evidencia:

```powershell
New-Item -ItemType Directory -Path $work, $evidence, $rollback -Force | Out-Null
Start-Transcript -LiteralPath "$evidence\transcript.txt" -Force
```

## 3. Secuencia exacta

### Paso 1 - Verificación de autorización

- **Comando:** ninguno. Revisar el documento firmado y el checklist de la sección 1.
- **Ruta:** documento de autorización definido por el responsable; no se crea ni se modifica desde este procedimiento.
- **Permisos:** no aplica.
- **Efectos:** ninguno sobre el sistema.
- **Resultado esperado:** autorización vigente, alcance y ventana aprobados.
- **Evidencia:** copia de la autorización en `$evidence\autorizacion.pdf` o equivalente.
- **Criterio de aborto:** falta de autorización o alcance incompleto.

### Paso 2 - Verificación del respaldo

- **Comando:**

```powershell
$manifest = Import-Csv -LiteralPath "$backup\manifest-sha256.csv"
$map      = Import-Csv -LiteralPath "$backup\restore-map.csv"
$mapHash  = @{}
$map | ForEach-Object { $mapHash[$_.BackupRelative] = $_.RestoreTarget }

$errors = @()
foreach ($m in $manifest) {
    $target = $mapHash[$m.RelativePath]
    if (-not $target -or -not (Test-Path -LiteralPath $target)) {
        $errors += "MISSING $($m.RelativePath) -> $target"
        continue
    }
    $h = (Get-FileHash -Algorithm SHA256 -LiteralPath $target).Hash
    if ($h -ne $m.SHA256) { $errors += "HASH $($m.RelativePath)" }
}

$backupErrors = @()
foreach ($m in $manifest) {
    $payload = Join-Path $backup $m.RelativePath
    if (-not (Test-Path -LiteralPath $payload)) {
        $backupErrors += "MISSING $($m.RelativePath)"
        continue
    }
    if ((Get-FileHash -Algorithm SHA256 -LiteralPath $payload).Hash -ne $m.SHA256) {
        $backupErrors += "HASH $($m.RelativePath)"
    }
}

"ManifestRows=$($manifest.Count)"
"MapRows=$($map.Count)"
"BackupPayloadErrors=$($backupErrors.Count)"
"ActiveVsBackupErrors=$($errors.Count)"
$backupErrors
$errors
(Get-FileHash -Algorithm SHA256 -LiteralPath "$backup\manifest-sha256.csv").Hash
```

- **Ruta:** `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726`.
- **Permisos:** lectura; no se modifica el respaldo.
- **Efectos:** ninguno.
- **Resultado esperado:** `ManifestRows=91`, `MapRows=91`, `BackupPayloadErrors=0`, `ActiveVsBackupErrors=0`, hash del manifiesto `D522D60DF57C96DDDE9DCB3BEA09A9E8FF188E580C2DB20428C11504237A8B06`.
- **Evidencia:** salida guardada en `$evidence\backup-check.txt`.
- **Criterio de aborto:** cualquier fila faltante, hash distinto, error de lectura o hash de manifiesto distinto.

Verificar también que el payload del respaldo sigue protegido:

```powershell
$notReadOnly = @()
foreach ($r in $map) {
    $p = Join-Path $backup $r.BackupRelative
    if (-not ((Get-Item -LiteralPath $p).Attributes -band [IO.FileAttributes]::ReadOnly)) {
        $notReadOnly += $r.BackupRelative
    }
}
"NotReadOnly=$($notReadOnly.Count)"
```

Resultado esperado: `NotReadOnly=0`.

### Paso 3 - Identificación de procesos activos

- **Comando:**

```powershell
Get-CimInstance Win32_Process |
    Where-Object { $_.Name -match '^(Herd|HerdHelper|nginx|php-cgi)\.exe$' } |
    Select-Object ProcessId, ParentProcessId, Name, CommandLine |
    Sort-Object Name, ProcessId |
    Format-Table -AutoSize -Wrap |
    Tee-Object -FilePath "$evidence\processes-before.txt"

Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 |
    Select-Object LocalAddress, LocalPort, OwningProcess |
    Tee-Object -FilePath "$evidence\ports-before.txt"
```

- **Ruta:** procesos del sistema.
- **Permisos:** lectura.
- **Efectos:** ninguno.
- **Resultado esperado:** Herd principal, Nginx maestro/workers, PHP-CGI maestro y cuatro hijos; puertos 80, 9001 y 9084.
- **Evidencia:** `processes-before.txt` y `ports-before.txt`.
- **Criterio de aborto:** proceso desconocido usando `php84`, puerto 9084 ocupado por otro proceso o un servicio distinto controlando PHP.

### Paso 4 - Preparación del paquete oficial

- **Comando:**

```powershell
$zipHash = (Get-FileHash -Algorithm SHA256 -LiteralPath $zip).Hash
"ZipHash=$zipHash"

if ($zipHash -ne 'DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7') {
    throw 'Hash del ZIP oficial no coincide'
}

New-Item -ItemType Directory -Path $pkg -Force | Out-Null
Expand-Archive -LiteralPath $zip -DestinationPath $pkg -Force

$expected = @{
    'php-cgi.exe'      = '2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393'
    'php.exe'          = '69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E'
    'php8.dll'         = 'D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661'
    'brotlidec.dll'    = '3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F'
    'brotlicommon.dll' = 'F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F'
    'ext\php_curl.dll' = 'FDC46C9A488143A72BE0AFC775ADBC6E98EC324202F2BBFE2DD384D46283FF8B'
    'ext\php_opcache.dll' = '3DD1ACAC4ED8CACAE318729EA7B19138775F6E058052CD3D1CA6EEE191ED3C41'
}

$bad = @()
foreach ($rel in $expected.Keys) {
    $h = (Get-FileHash -Algorithm SHA256 -LiteralPath (Join-Path $pkg $rel)).Hash
    if ($h -ne $expected[$rel]) { $bad += "$rel $h" }
}
"BadHashes=$($bad.Count)"
$bad
```

- **Ruta:** ZIP y extracción bajo `$work`.
- **Permisos:** lectura del ZIP, escritura en Temp.
- **Efectos:** ninguno sobre el runtime activo.
- **Resultado esperado:** ZIP correcto y 7/7 hashes críticos correctos.
- **Evidencia:** `$evidence\package-hashes.txt`.
- **Criterio de aborto:** hash del ZIP o de cualquier archivo crítico distinto; ZIP corrupto.

### Paso 5 - Validación previa del staging

- **Comando:**

```powershell
New-Item -ItemType Directory -Path $staging -Force | Out-Null
Copy-Item -Path "$pkg\*" -Destination $staging -Recurse -Force

# El ZIP oficial tiene 79 archivos. Se excluyen 5 no funcionales:
# php.ini-development, php.ini-production y extras\sbom\{php.cdx,php.openvex,php.spdx}.json
Remove-Item -LiteralPath "$staging\php.ini-development" -Force -ErrorAction SilentlyContinue
Remove-Item -LiteralPath "$staging\php.ini-production" -Force -ErrorAction SilentlyContinue
Remove-Item -LiteralPath "$staging\extras\sbom" -Recurse -Force -ErrorAction SilentlyContinue

# Se preserva el php.ini activo, que no viene en el ZIP.
Copy-Item -LiteralPath "$phpRoot\php.ini" -Destination "$staging\php.ini" -Force

$iniHash = (Get-FileHash -Algorithm SHA256 -LiteralPath "$staging\php.ini").Hash
if ($iniHash -ne 'ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C') {
    throw 'php.ini preservado no coincide'
}

$stagedFiles = (Get-ChildItem -LiteralPath $staging -Recurse -File).Count
"StagingFiles=$stagedFiles"
if ($stagedFiles -ne 75) {
    throw "StagingFiles=$stagedFiles; se esperaban 75"
}

& "$staging\php-cgi.exe" -v | Tee-Object -FilePath "$evidence\staging-php-version.txt"
& "$staging\php-cgi.exe" -c "$staging\php.ini" -m |
    Tee-Object -FilePath "$evidence\staging-php-modules.txt"
```

Crear un script temporal de verificación, sin publicarlo en Nginx:

```powershell
$verifyPhp = @'
<?php
$v = curl_version();
$brotli = str_replace('brotli/', '', $v['brotli_version'] ?? 'n/a');
$openssl = str_replace('OpenSSL/', '', $v['ssl_version'] ?? 'n/a');
echo 'php=' . PHP_VERSION . PHP_EOL;
echo 'sapi=' . PHP_SAPI . PHP_EOL;
echo 'curl=' . $v['version'] . PHP_EOL;
echo 'brotli=' . $brotli . PHP_EOL;
echo 'openssl=' . $openssl . PHP_EOL;
foreach (['herd','redis','mongodb'] as $e) {
    echo $e . '=' . (extension_loaded($e) ? (phpversion($e) ?: 'loaded') : 'missing') . PHP_EOL;
}
'@

$utf8NoBom = New-Object System.Text.UTF8Encoding -ArgumentList $false
[System.IO.File]::WriteAllText("$work\verify.php", $verifyPhp, $utf8NoBom)

& "$staging\php-cgi.exe" -c "$staging\php.ini" -q -f "$work\verify.php" |
    Tee-Object -FilePath "$evidence\staging-runtime.txt"
```

- **Ruta:** `$staging` y `$work\verify.php`.
- **Permisos:** escritura en Temp; lectura del runtime activo para copiar `php.ini`.
- **Efectos:** crea una copia aislada de 75 archivos; no arranca un servicio permanente.
- **Resultado esperado:** PHP 8.4.27, `cgi-fcgi`, cURL 8.23.0, Brotli 1.2.1, OpenSSL 3.0.22, `herd`/`redis`/`mongodb` cargados; `StagingFiles=75`.
- **Evidencia:** `staging-php-version.txt`, `staging-php-modules.txt`, `staging-runtime.txt`.
- **Criterio de aborto:** cualquier versión o extensión distinta; `php.ini` alterado; error de carga de DLL; conteo distinto de 75.

### Paso 6 - Ventana de mantenimiento

- **Comando:** registrar inicio y confirmar que no hay usuarios:

```powershell
$startedAt = Get-Date
"MaintenanceStart=$($startedAt.ToString('o'))" |
    Tee-Object -FilePath "$evidence\window.txt"
```

- **Ruta:** no aplica.
- **Permisos:** no aplica.
- **Efectos:** declara el inicio de la interrupción planificada.
- **Resultado esperado:** ventana aprobada y usuarios notificados.
- **Evidencia:** `window.txt`.
- **Criterio de aborto:** usuarios activos, ventana no aprobada o cambio de alcance.

### Paso 7 - Detención controlada

- **Comando:**

```powershell
$herdMain = Get-CimInstance Win32_Process -Filter "Name='Herd.exe'" |
    Where-Object { $_.CommandLine -notmatch '--type=' } |
    Select-Object -First 1

if (-not $herdMain) { throw 'No se encontró el proceso principal de Herd' }

taskkill.exe /PID $herdMain.ProcessId /T /F |
    Tee-Object -FilePath "$evidence\stop-herd.txt"

Start-Sleep -Seconds 5

$remaining = Get-Process Herd,nginx,php-cgi -ErrorAction SilentlyContinue
"Remaining=$($remaining.Count)" |
    Tee-Object -FilePath "$evidence\processes-after-stop.txt"
$remaining | Select-Object Id,ProcessName,Path |
    Tee-Object -FilePath "$evidence\processes-after-stop.txt" -Append

Get-NetTCPConnection -State Listen -LocalPort 80,9084,9001 -ErrorAction SilentlyContinue |
    Select-Object LocalAddress,LocalPort,OwningProcess |
    Tee-Object -FilePath "$evidence\ports-after-stop.txt"
```

- **Ruta:** procesos de Herd, Nginx y PHP-CGI.
- **Permisos:** estándar del usuario propietario. `HerdHelper` no se detiene; no es necesario y requeriría elevación.
- **Efectos:** Adminer y cualquier sitio local dejan de responder; la API 9001 se detiene.
- **Resultado esperado:** 0 procesos `Herd`, `nginx` y `php-cgi`; puertos 80, 9084 y 9001 cerrados.
- **Evidencia:** `stop-herd.txt`, `processes-after-stop.txt`, `ports-after-stop.txt`.
- **Criterio de aborto:** queda un `php-cgi`, `nginx` o `Herd`; un archivo del runtime sigue bloqueado; Herd reaparece solo; no se puede cerrar el proceso.

Si queda un `php-cgi` aislado, no continuar. Diagnosticar el bloqueo; no borrar archivos en caliente.

### Paso 8 - Sustitución controlada del runtime y metadatos

- **Comando:**

```powershell
# Preservar el estado inmediato para rollback rápido
Copy-Item -LiteralPath $phpCfg -Destination "$rollback\php.json" -Force
$beforeJsonHash = (Get-FileHash -Algorithm SHA256 -LiteralPath $phpCfg).Hash
"BeforeJsonHash=$beforeJsonHash" |
    Tee-Object -FilePath "$evidence\php-json-before.txt"

# Mover el runtime actual fuera de bin; no se borra
Move-Item -LiteralPath $phpRoot -Destination "$rollback\php84.old"

# Activar el runtime nuevo
Move-Item -LiteralPath $staging -Destination $phpRoot

# Verificar php.ini preservado en el nuevo runtime
$iniHash = (Get-FileHash -Algorithm SHA256 -LiteralPath "$phpRoot\php.ini").Hash
if ($iniHash -ne 'ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C') {
    throw 'php.ini del nuevo runtime no coincide; ejecutar rollback'
}

# Actualizar metadatos de Herd
$phpJson = @"
{
	"installed_8.4": "8.4.27",
	"installed_internal_8.4": 27
}
"@
$utf8 = New-Object System.Text.UTF8Encoding -ArgumentList $false
[IO.File]::WriteAllText($phpCfg, $phpJson, $utf8)

Get-Content -LiteralPath $phpCfg -Raw |
    Tee-Object -FilePath "$evidence\php-json-after.txt"
Get-Content -LiteralPath $phpCfg -Raw | ConvertFrom-Json | Format-List
```

- **Ruta:** `C:\Users\desoft\.config\herd\bin\php84` y `C:\Users\desoft\.config\herd\config\php.json`.
- **Permisos:** estándar; el usuario tiene FullControl sobre ambos. No requiere Administrador.
- **Efectos:** el runtime activo pasa a 8.4.27; el anterior queda en `$rollback\php84.old`; `php.json` declara 8.4.27/27.
- **Resultado esperado:** `phpRoot` contiene el paquete oficial y el `php.ini` original; `php.json` es JSON válido.
- **Evidencia:** `php.json.before`, hash anterior, hash de `php.ini`, árbol del nuevo runtime.
- **Criterio de aborto:** fallo de movimiento, `php.ini` distinto, JSON inválido. En ese caso, ejecutar el rollback inmediato de la sección 5 antes de continuar.

Verificar que no quedó ningún binario 8.4.23 en el runtime activo:

```powershell
(Get-FileHash -Algorithm SHA256 -LiteralPath "$phpRoot\php-cgi.exe").Hash
(Get-FileHash -Algorithm SHA256 -LiteralPath "$phpRoot\php8.dll").Hash
(Get-FileHash -Algorithm SHA256 -LiteralPath "$phpRoot\php.exe").Hash
```

Esperado:

```text
php-cgi.exe 2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393
php8.dll    D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661
php.exe     69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E
```

### Paso 9 - Extensiones y certificados

- **Comando:**

```powershell
$paths = @(
  'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\php_herd-8.4.dll',
  'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\php_redis-8.4.dll',
  'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\php_mongodb-8.4.dll',
  'C:\Users\desoft\.config\herd\config\php\cacert.pem',
  'C:\Users\desoft\.config\herd\openssl.cnf'
)
foreach ($p in $paths) {
    if (-not (Test-Path -LiteralPath $p)) { throw "Falta $p" }
    "$p|$((Get-FileHash -Algorithm SHA256 -LiteralPath $p).Hash)" |
        Tee-Object -FilePath "$evidence\external-deps-after.txt" -Append
}
```

- **Ruta:** DLL externas, CA y `openssl.cnf` auxiliar.
- **Permisos:** lectura. No se modifican archivos en `Program Files`.
- **Efectos:** ninguno.
- **Resultado esperado:** los 5 archivos existen y conservan sus hashes; no se requiere elevación.
- **Evidencia:** `external-deps-after.txt`.
- **Criterio de aborto:** falta un archivo o cambió un hash no previsto.

No se crean certificados nuevos. No hay certificados de proyecto en el estado actual.

### Paso 10 - Inicio controlado

- **Comando:**

```powershell
Start-Process -FilePath 'C:\Program Files\Herd\Herd.exe'
"StartedAt=$((Get-Date).ToString('o'))" |
    Tee-Object -FilePath "$evidence\start-herd.txt"

$deadline = (Get-Date).AddSeconds(90)
do {
    Start-Sleep -Seconds 2
    $raw = curl.exe -sS --max-time 2 http://127.0.0.1:9001/version 2>$null
    $api = if ($raw) { "$raw".Trim() } else { '' }
    $phpPort = Get-NetTCPConnection -State Listen -LocalPort 9084 -ErrorAction SilentlyContinue
} until (($api -eq '1.29.0' -and $phpPort) -or (Get-Date) -gt $deadline)

"Api=$api" | Tee-Object -FilePath "$evidence\start-herd.txt" -Append
"PhpPort=$([bool]$phpPort)" | Tee-Object -FilePath "$evidence\start-herd.txt" -Append
Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'" |
    Select-Object ProcessId,ParentProcessId,CommandLine |
    Tee-Object -FilePath "$evidence\processes-after.txt"
Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 |
    Select-Object LocalAddress,LocalPort,OwningProcess |
    Tee-Object -FilePath "$evidence\ports-after.txt"
```

Si Herd arranca pero no inicia PHP, comprobar la API y ejecutar el arranque de servicios dentro de la ventana:

```powershell
if (-not $phpPort) {
    & 'C:\Users\desoft\.config\herd\bin\herd.bat' start
}
```

- **Ruta:** `C:\Program Files\Herd\Herd.exe` y runtime `php84`.
- **Permisos:** estándar.
- **Efectos:** Herd, Nginx y PHP-CGI vuelven a arrancar; Adminer vuelve a estar disponible.
- **Resultado esperado:** API 1.29.0, puerto 9084 escuchando, PHP-CGI con el nuevo binario, puerto 80 activo.
- **Evidencia:** `start-herd.txt`, procesos y puertos posteriores.
- **Criterio de aborto:** API no responde, 9084 no escucha, PHP-CGI no arranca o arranca desde una ruta distinta.

### Paso 11 - Pruebas funcionales

- **Comando:**

```powershell
& "$phpRoot\php-cgi.exe" -v |
    Tee-Object -FilePath "$evidence\active-php-version.txt"
& "$phpRoot\php-cgi.exe" -m |
    Tee-Object -FilePath "$evidence\active-php-modules.txt"
& "$phpRoot\php-cgi.exe" -q -f "$work\verify.php" |
    Tee-Object -FilePath "$evidence\active-runtime.txt"

curl.exe -sS -D - -o NUL --max-time 10 `
    -H "Host: database.herd.test" http://127.0.0.1/ |
    Tee-Object -FilePath "$evidence\adminer-headers.txt"

curl.exe -sS -D - -o NUL --max-time 10 http://127.0.0.1/ |
    Tee-Object -FilePath "$evidence\root-headers.txt"

curl.exe -sS --max-time 5 http://127.0.0.1:9001/version |
    Tee-Object -FilePath "$evidence\herd-version.txt"
```

Criterios mínimos:

| Prueba | Resultado requerido |
|---|---|
| `php-cgi -v` | PHP 8.4.27, `cgi-fcgi`, NTS x64 |
| `curl_version()` | 8.23.0 |
| Brotli | 1.2.1 |
| OpenSSL | 3.0.22 |
| `herd` | 1.0.0 |
| `redis` | 6.1.0 |
| `mongodb` | 1.21.2 |
| `database.herd.test` | HTTP 200 |
| Cabecera Adminer | `X-Powered-By: PHP/8.4.27` |
| Raíz sin Host | HTTP 404, sin error 502 |
| API Herd | 1.29.0 |
| PHP-CGI | 1 proceso maestro + 4 hijos |
| Puertos de prueba 8081/8082/9085/9086 | cerrados |
| `nginx-error.log` | sin errores nuevos |

- **Ruta:** runtime, Adminer, API y logs.
- **Permisos:** lectura; las pruebas HTTP son locales.
- **Efectos:** tráfico local de prueba; no se modifican sitios.
- **Resultado esperado:** todas las filas PASS.
- **Evidencia:** todos los archivos de evidencia del paso 11 y `logs-after.txt`.
- **Criterio de aborto:** cualquier FAIL, error 502, cabecera 8.4.23, extensión faltante, Brotli 1.2.0, hash incorrecto o error nuevo en logs.

Validación de integridad del runtime contra el paquete:

```powershell
$excludedNames = @('php.ini-development','php.ini-production')
$pkgFiles = @(
    Get-ChildItem -LiteralPath $pkg -Recurse -File |
        Where-Object {
            $_.Name -notin $excludedNames -and
            $_.FullName -notmatch '\\extras\\sbom\\'
        }
)
"PkgFunctionalFiles=$($pkgFiles.Count)"

$bad = @()
foreach ($f in $pkgFiles) {
    $rel = $f.FullName.Substring($pkg.Length).TrimStart('\')
    $dst = Join-Path $phpRoot $rel
    if (-not (Test-Path -LiteralPath $dst)) {
        $bad += "MISSING $rel"
    } elseif ((Get-FileHash -Algorithm SHA256 -LiteralPath $f.FullName).Hash -ne
              (Get-FileHash -Algorithm SHA256 -LiteralPath $dst).Hash) {
        $bad += "HASH $rel"
    }
}

$activeCount = (Get-ChildItem -LiteralPath $phpRoot -Recurse -File).Count
"ActiveFiles=$activeCount"
"RuntimeMismatches=$($bad.Count)"
$bad
```

Resultado requerido: `PkgFunctionalFiles=74`, `ActiveFiles=75` y `RuntimeMismatches=0`. Los 75 archivos activos deben ser exactamente los 74 funcionales del paquete más el `php.ini` preservado.

### Paso 12 - Decisión de éxito o rollback

- **Comando:**

```powershell
$meta = Get-Content -LiteralPath $phpCfg -Raw | ConvertFrom-Json
$metaVersion = $meta.PSObject.Properties['installed_8.4'].Value
$metaInternal = $meta.PSObject.Properties['installed_internal_8.4'].Value
$rt = Get-Content -LiteralPath "$evidence\active-runtime.txt" -Raw
$mods = Get-Content -LiteralPath "$evidence\active-php-modules.txt" -Raw

$ok = ("$api".Trim() -eq '1.29.0') -and
      ($metaVersion -eq '8.4.27') -and
      ($metaInternal -eq 27) -and
      ((Get-Content -LiteralPath "$evidence\active-php-version.txt" -Raw) -match 'PHP 8\.4\.27') -and
      ($rt -match 'php=8\.4\.27') -and
      ($rt -match 'sapi=cgi-fcgi') -and
      ($rt -match 'curl=8\.23\.0') -and
      ($rt -match 'brotli=1\.2\.1') -and
      ($rt -match 'openssl=3\.0\.22') -and
      ($rt -match 'herd=1\.0\.0') -and
      ($rt -match 'redis=6\.1\.0') -and
      ($rt -match 'mongodb=1\.21\.2') -and
      ($mods -match 'Zend OPcache') -and
      ($activeCount -eq 75) -and
      ($bad.Count -eq 0) -and
      ((Get-Content -LiteralPath "$evidence\adminer-headers.txt" -Raw) -match 'X-Powered-By: PHP/8\.4\.27')

"Success=$ok" | Tee-Object -FilePath "$evidence\final-decision.txt"
```

- **Ruta:** evidencias de `$evidence`.
- **Permisos:** lectura.
- **Efectos:** ninguno.
- **Resultado esperado:** `Success=True` y todos los criterios de la tabla del paso 11 en PASS.
- **Evidencia:** `final-decision.txt`.
- **Criterio de aborto:** `Success=False` o cualquier criterio no verificado. Ejecutar rollback inmediato.

Si el éxito técnico es correcto pero `php-versions` o la UI no reflejan 8.4.27:

1. No ejecutar `herd php:update 8.4`.
2. No actualizar Herd.
3. Documentar la discrepancia.
4. Mantener `autoUpdate:false`.
5. Evaluar si la discrepancia afecta al siguiente arranque antes de cerrar S0-B.

## 4. Cierre exitoso

Solo si el paso 12 es PASS:

```powershell
$finishedAt = Get-Date
"MaintenanceEnd=$($finishedAt.ToString('o'))" |
    Tee-Object -FilePath "$evidence\window.txt" -Append
"DurationMinutes=$([math]::Round(($finishedAt - $startedAt).TotalMinutes,2))" |
    Tee-Object -FilePath "$evidence\window.txt" -Append

Copy-Item -LiteralPath 'C:\Users\desoft\.config\herd\Log\nginx-error.log' `
    -Destination "$evidence\nginx-error-after.log" -Force
Copy-Item -LiteralPath 'C:\Users\desoft\AppData\Roaming\Herd\logs\main.log' `
    -Destination "$evidence\herd-main-after.log" -Force
Stop-Transcript
```

Cierre documental mínimo:

- Hash de `php-cgi.exe`, `php.exe`, `php8.dll` y `brotlidec.dll`.
- Versión y módulos de PHP.
- Brotli, cURL y OpenSSL.
- `php.json` final.
- Procesos y puertos.
- Respuesta de Adminer y raíz.
- Logs sin errores nuevos.
- Duración real.
- Confirmación de que no se ejecutó ninguna actualización nativa.

## 5. Rollback inmediato durante S0-B

Se activa si falla el paso 8 o posterior, o si el servicio no se recupera después del arranque. Si falla el paso 7 antes de mover archivos, no ejecutar R1: resolver los procesos o abortar sin tocar el runtime. El detalle completo está en `FASE-0.4.5-PLAN-ROLLBACK.md`.

R1 requiere que `$rollback\php84.old` exista. Si no existe, usar R2 del plan de rollback.

```powershell
$ts = Get-Date -Format 'yyyyMMdd-HHmmss'

if (-not (Test-Path -LiteralPath "$rollback\php84.old")) {
    throw 'R1 no disponible: php84.old no existe; usar R2'
}

# 1. Detener Herd y sus hijos si están activos
$herdMain = Get-CimInstance Win32_Process -Filter "Name='Herd.exe'" |
    Where-Object { $_.CommandLine -notmatch '--type=' } |
    Select-Object -First 1
if ($herdMain) { taskkill.exe /PID $herdMain.ProcessId /T /F }
Start-Sleep -Seconds 5

$remaining = Get-Process Herd,nginx,php-cgi -ErrorAction SilentlyContinue
"Remaining=$($remaining.Count)" |
    Tee-Object -FilePath "$evidence\rollback-after-stop.txt"

# 2. Retirar el runtime fallido sin borrar la evidencia
if (Test-Path -LiteralPath $phpRoot) {
    Move-Item -LiteralPath $phpRoot -Destination "$rollback\php84.failed-$ts"
}

# 3. Restaurar el runtime anterior preservado
Move-Item -LiteralPath "$rollback\php84.old" -Destination $phpRoot

# 4. Restaurar php.json
Copy-Item -LiteralPath "$rollback\php.json" -Destination $phpCfg -Force

# 5. Arrancar Herd
Start-Process -FilePath 'C:\Program Files\Herd\Herd.exe'
Start-Sleep -Seconds 10
```

Después del rollback:

```powershell
& "$phpRoot\php-cgi.exe" -v |
    Tee-Object -FilePath "$evidence\rollback-php-version.txt"

curl.exe -sS -D - -o NUL -H "Host: database.herd.test" http://127.0.0.1/ |
    Tee-Object -FilePath "$evidence\rollback-adminer-headers.txt"

curl.exe -sS --max-time 5 http://127.0.0.1:9001/version |
    Tee-Object -FilePath "$evidence\rollback-herd-version.txt"
```

Resultado requerido: PHP 8.4.23, `X-Powered-By: PHP/8.4.23`, API 1.29.0, Adminer HTTP 200.

Si el rollback inmediato falla, usar el respaldo 0.4.4 completo según el plan de rollback. No intentar arreglos en caliente ni una segunda sustitución sin nueva autorización.

## 6. Permisos y elevación

| Operación | Permiso requerido |
|---|---|
| Leer respaldo y manifiesto | Usuario estándar |
| Escribir en `%TEMP%` | Usuario estándar |
| Reemplazar `bin\php84` | FullControl del usuario sobre `.config\herd`; no Administrador |
| Editar `config\php.json` | FullControl del usuario; no Administrador |
| Detener Herd/Nginx/PHP-CGI | Usuario propietario; no Administrador |
| Leer DLL externas y CA | Usuario estándar |
| Restaurar DLL externas en `Program Files` | **Administrador**, solo si se modificaron; S0-B no las modifica |
| Detener/iniciar `HerdHelper` | **Administrador**, no necesario para S0-B |

Si aparece una solicitud de elevación no prevista, abortar y revisar el paso.

## 7. Duración estimada

| Fase | Duración estimada |
|---|---|
| Verificaciones previas | 5-10 min |
| Detención | 1-2 min |
| Sustitución y metadatos | 1-3 min |
| Arranque | 1-3 min |
| Pruebas funcionales | 5-10 min |
| Cierre documental | 3-5 min |
| **Interrupción de servicio esperada** | **5-10 min** |
| **Ventana recomendada** | **30 min** |
| **RTO estimado con rollback inmediato** | **10-15 min** |

Las estimaciones no son medidas reales. El RTO solo se podrá validar con un rollback activo autorizado.

## 8. Prohibiciones expresas

Durante S0-B no se permite:

- Actualizar Herd.
- Ejecutar `herd php:update 8.4`.
- Modificar DLL externas de Herd.
- Modificar `php.ini` salvo preservarlo.
- Modificar Nginx.
- Modificar PATH, ACL o firewall.
- Modificar proyectos.
- Dejar endpoints de diagnóstico permanentes.
- Declarar éxito con una prueba fallida.
- Omitir el rollback ante un fallo de hash, arranque, extensión, HTTP o log.

## 9. Estado de este documento

Este procedimiento es un plan. **No se ejecutó ningún paso de sustitución, detención, inicio, rollback ni S0-B durante la Fase 0.4.5.**
