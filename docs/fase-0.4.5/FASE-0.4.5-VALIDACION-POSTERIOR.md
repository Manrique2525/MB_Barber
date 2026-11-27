# Fase 0.4.5 - Validación posterior a S0-B

- Fecha: 2026-11-12
- Estado: **pruebas definidas; no ejecutadas.**
- Objetivo: demostrar que PHP 8.4.27-1 funciona dentro de Herd sin degradar Nginx, extensiones, certificados ni seguridad.
- Regla: cualquier FAIL obliga a rollback; no se acepta éxito parcial.

## 1. Precondiciones

Ejecutar solo después de que el procedimiento S0-B haya completado el arranque controlado.

Debe existir:

- `$evidence` con la evidencia de sustitución.
- `$phpRoot` con el runtime oficial.
- `$phpCfg` con `8.4.27 / 27`.
- Herd 1.29.0 arrancado.
- Adminer disponible.
- Copia `$rollback\php84.old` y `$rollback\php.json` disponibles.

## 2. Variables

```powershell
$phpRoot   = 'C:\Users\desoft\.config\herd\bin\php84'
$phpCfg    = 'C:\Users\desoft\.config\herd\config\php.json'
$backup    = 'C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726'
$evidence  = 'C:\Users\desoft\AppData\Local\Temp\opencode\s0b-<timestamp>\evidence'
$work      = 'C:\Users\desoft\AppData\Local\Temp\opencode\s0b-<timestamp>'
$pkg       = "$work\pkg"
```

## 3. Matriz de validación

| ID | Prueba | Resultado requerido | Evidencia |
|---|---|---|---|
| V1 | Versión PHP web | 8.4.27, `cgi-fcgi`, NTS x64 | `active-php-version.txt` |
| V2 | Hash `php-cgi.exe` | `2ABF2039...6B393` | `hashes-after.txt` |
| V3 | Hash `php.exe` | `69F59F1E...B5991E` | `hashes-after.txt` |
| V4 | Hash `php8.dll` | `D3AB8A38...87661` | `hashes-after.txt` |
| V5 | `php.ini` preservado | hash `ED0FA920...BCE81C` | `hashes-after.txt` |
| V6 | Runtime completo | 0 diferencias contra los 74 archivos funcionales; 75 activos con `php.ini` | `runtime-compare.txt` |
| V7 | Brotli | 1.2.1 | `active-runtime.txt` |
| V8 | cURL | 8.23.0 | `active-runtime.txt` |
| V9 | OpenSSL | 3.0.22 | `active-runtime.txt` |
| V10 | Extensiones Herd | `herd` 1.0.0, `redis` 6.1.0, `mongodb` 1.21.2 | `active-runtime.txt` |
| V11 | OPcache | `Zend OPcache` presente | `active-php-modules.txt` |
| V12 | `php.json` | `8.4.27 / 27` | `php-json-after.txt` |
| V13 | API Herd | 1.29.0 | `herd-version.txt` |
| V14 | FastCGI | 9084 escuchando; 1 maestro + 4 hijos | `processes-after.txt` |
| V15 | Nginx | 1.25.2; sin cambio de config | `nginx-after.txt` |
| V16 | Adminer | HTTP 200, `X-Powered-By: PHP/8.4.27` | `adminer-headers.txt` |
| V17 | Raíz sin Host | HTTP 404, sin 502 | `root-headers.txt` |
| V18 | Dominio local | `database.herd.test` → `127.0.0.1` | `dns-after.txt` |
| V19 | Certificados | CA de Herd intacta; sin certificados nuevos | `ca-after.txt` |
| V20 | Logs | sin errores PHP/Nginx nuevos | `logs-after.txt` |
| V21 | Red | 80/9084 en loopback; 9001 igual que la línea base; sin puertos nuevos | `ports-after.txt` |
| V22 | Endpoints | sin endpoints de diagnóstico permanentes | `config-after.txt` |
| V23 | CLI | `php` del PATH sigue en 8.4.23; Composer 2.10.2 | `cli-after.txt` |
| V24 | Respaldo | 91/91 intacto | `backup-after.txt` |

## 4. Pruebas detalladas

### V1-V5 - Versión y hashes

```powershell
& "$phpRoot\php-cgi.exe" -v |
    Tee-Object -FilePath "$evidence\active-php-version.txt"

$hashes = @{
  'php-cgi.exe' = '2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393'
  'php.exe'     = '69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E'
  'php8.dll'    = 'D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661'
  'php.ini'     = 'ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C'
}

$bad = @()
foreach ($rel in $hashes.Keys) {
    $actual = (Get-FileHash -Algorithm SHA256 -LiteralPath (Join-Path $phpRoot $rel)).Hash
    "$rel|$actual" | Tee-Object -FilePath "$evidence\hashes-after.txt" -Append
    if ($actual -ne $hashes[$rel]) { $bad += $rel }
}
"HashMismatches=$($bad.Count)"
$bad
```

Resultado requerido: `HashMismatches=0` y PHP 8.4.27.

### V6 - Integridad completa del runtime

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
$bad | Tee-Object -FilePath "$evidence\runtime-compare.txt"
```

Resultado requerido: `PkgFunctionalFiles=74`, `ActiveFiles=75`, `RuntimeMismatches=0`. El runtime activo debe contener exactamente los 74 archivos funcionales del ZIP más el `php.ini` preservado; no debe conservar SBOM ni plantillas `php.ini-*`.

### V7-V11 - Runtime, Brotli, cURL, OpenSSL, extensiones y OPcache

Crear el verificador temporal fuera de cualquier raíz web:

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
echo 'cainfo=' . ini_get('curl.cainfo') . PHP_EOL;
echo 'cafile=' . ini_get('openssl.cafile') . PHP_EOL;
echo 'ini=' . php_ini_loaded_file() . PHP_EOL;
foreach (['herd','redis','mongodb'] as $e) {
    echo $e . '=' . (extension_loaded($e) ? (phpversion($e) ?: 'loaded') : 'missing') . PHP_EOL;
}
'@

$utf8NoBom = New-Object System.Text.UTF8Encoding -ArgumentList $false
[System.IO.File]::WriteAllText("$work\verify.php", $verifyPhp, $utf8NoBom)

& "$phpRoot\php-cgi.exe" -q -f "$work\verify.php" |
    Tee-Object -FilePath "$evidence\active-runtime.txt"

& "$phpRoot\php-cgi.exe" -m |
    Tee-Object -FilePath "$evidence\active-php-modules.txt"

& "$phpRoot\php-cgi.exe" -m | Select-String -Pattern 'Zend OPcache' |
    Tee-Object -FilePath "$evidence\opcache.txt"
```

Resultado requerido:

```text
php=8.4.27
sapi=cgi-fcgi
curl=8.23.0
brotli=1.2.1
openssl=3.0.22
cainfo=C:\Users\desoft\.config\herd\config\php\cacert.pem
cafile=C:\Users\desoft\.config\herd\config\php\cacert.pem
ini=C:\Users\desoft\.config\herd\bin\php84\php.ini
herd=1.0.0
redis=6.1.0
mongodb=1.21.2
```

`Zend OPcache` debe aparecer en `active-php-modules.txt`.

### V12 - Metadatos

```powershell
Get-Content -LiteralPath $phpCfg -Raw |
    Tee-Object -FilePath "$evidence\php-json-after.txt"
Get-Content -LiteralPath $phpCfg -Raw | ConvertFrom-Json | Format-List
```

Resultado requerido:

```json
{
	"installed_8.4": "8.4.27",
	"installed_internal_8.4": 27
}
```

### V13 - API de Herd

```powershell
curl.exe -sS --max-time 5 http://127.0.0.1:9001/version |
    Tee-Object -FilePath "$evidence\herd-version.txt"

curl.exe -sS --max-time 5 http://127.0.0.1:9001/php-versions |
    Tee-Object -FilePath "$evidence\php-versions-after.json"
```

Requerido: `version=1.29.0` y PHP 8.4 instalado. Si `php-versions` sigue mostrando 8.4.23, registrar la discrepancia; no ejecutar actualización nativa.

### V14-V15 - Procesos, FastCGI y Nginx

```powershell
Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'" |
    Select-Object ProcessId,ParentProcessId,CommandLine |
    Tee-Object -FilePath "$evidence\processes-after.txt"

Get-Process nginx -ErrorAction SilentlyContinue |
    Select-Object Id,ProcessName,Path |
    Tee-Object -FilePath "$evidence\nginx-processes-after.txt"

& 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe' -v 2>&1 |
    Tee-Object -FilePath "$evidence\nginx-after.txt"

Get-FileHash -Algorithm SHA256 `
    -LiteralPath 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\nginx\nginx.exe' |
    Tee-Object -FilePath "$evidence\nginx-after.txt" -Append
```

Requerido:

- PHP-CGI: 1 maestro + 4 hijos, ruta `...\php84\php-cgi.exe`, puerto 9084.
- Nginx: `nginx/1.25.2`, hash `F0A8678F...65E963`.
- Sin cambios de configuración Nginx.

### V16-V18 - Adminer, raíz y dominio

```powershell
curl.exe -sS -D - -o NUL --max-time 10 `
    -H "Host: database.herd.test" http://127.0.0.1/ |
    Tee-Object -FilePath "$evidence\adminer-headers.txt"

curl.exe -sS -D - -o NUL --max-time 10 http://127.0.0.1/ |
    Tee-Object -FilePath "$evidence\root-headers.txt"

Resolve-DnsName database.herd.test |
    Tee-Object -FilePath "$evidence\dns-after.txt"
```

Requerido:

- Adminer: `HTTP/1.1 200 OK`.
- Adminer: `X-Powered-By: PHP/8.4.27`.
- Raíz sin Host: `HTTP/1.1 404 Not Found`, no 502.
- DNS: `127.0.0.1`.

### V19 - Certificados

```powershell
Get-FileHash -Algorithm SHA256 `
    -LiteralPath 'C:\Users\desoft\.config\herd\config\php\cacert.pem' |
    Tee-Object -FilePath "$evidence\ca-after.txt"

Get-ChildItem -LiteralPath 'C:\Users\desoft\.config\herd\config\valet\Certificates' `
    -Force -Recurse -ErrorAction SilentlyContinue |
    Tee-Object -FilePath "$evidence\ca-after.txt" -Append
```

Requerido:

- CA SHA-256: `EB09DE8CF63229D1FFAA84B6C28A4A8B7801EECD88F8C28C1A0C3DF3A02919E4`.
- Sin certificados de sitio nuevos.
- No se creó ni modificó ningún certificado.

No hay HTTPS de proyecto en la línea base; la validación TLS se limita a la CA y a que las rutas INI sigan correctas.

### V20 - Logs

```powershell
Get-Item -LiteralPath 'C:\Users\desoft\.config\herd\Log\nginx-error.log' |
    Tee-Object -FilePath "$evidence\logs-after.txt"

Get-Content -LiteralPath 'C:\Users\desoft\.config\herd\Log\nginx-error.log' -Tail 50 |
    Tee-Object -FilePath "$evidence\logs-after.txt" -Append

Get-Content -LiteralPath 'C:\Users\desoft\AppData\Roaming\Herd\logs\main.log' -Tail 100 |
    Tee-Object -FilePath "$evidence\logs-after.txt" -Append
```

Requerido:

- Sin errores PHP nuevos.
- Sin 502/500 repetidos.
- Sin errores de carga de `php8.dll`, Brotli, OpenSSL, `herd`, `redis` o `mongodb`.
- El error preexistente de `LicenseManager`/`MachineGuid` no es un fallo de S0-B, pero debe seguir documentado.

### V21 - Exposición de red

```powershell
Get-NetTCPConnection -State Listen |
    Where-Object { $_.LocalPort -in 80,443,9001,9084,8081,8082,9085,9086 } |
    Select-Object LocalAddress,LocalPort,OwningProcess |
    Tee-Object -FilePath "$evidence\ports-after.txt"
```

Requerido:

- 80 y 9084 en loopback.
- 9001 con el mismo binding que la línea base (`::`), sin cambios.
- 8081, 8082, 9085 y 9086 cerrados.
- Ningún puerto nuevo.
- No se modificó firewall.

### V22 - Ausencia de endpoints permanentes

```powershell
Get-ChildItem -LiteralPath 'C:\Users\desoft\.config\herd\config\valet\Nginx' `
    -Force -Recurse -ErrorAction SilentlyContinue |
    Tee-Object -FilePath "$evidence\config-after.txt"

Get-ChildItem -LiteralPath 'C:\Users\desoft\.config\herd\config\pro\nginx' `
    -Force |
    Tee-Object -FilePath "$evidence\config-after.txt" -Append
```

Requerido:

- `config\valet\Nginx` sigue sin archivos de proyecto.
- `config\pro\nginx` solo contiene `adminer.conf` y `debug.conf`.
- No se agregaron endpoints de diagnóstico.
- `$work\verify.php` está en Temp y no es accesible por Nginx.

### V23 - CLI incidental

```powershell
where.exe php | Tee-Object -FilePath "$evidence\cli-after.txt"
php -v | Tee-Object -FilePath "$evidence\cli-after.txt" -Append
& 'C:\composer\composer.bat' --version 2>&1 |
    Tee-Object -FilePath "$evidence\cli-after.txt" -Append
```

Requerido:

- `where php` sigue apuntando a `C:\Users\User\.config\herd\bin\php84\php.exe`.
- `php -v` sigue siendo 8.4.23.
- Composer sigue siendo 2.10.2.
- Si se invoca `C:\Users\desoft\.config\herd\bin\php.bat`, ese comando incidental usará 8.4.27; no es el CLI del PATH.

### V24 - Respaldo intacto

```powershell
$manifest = Import-Csv -LiteralPath "$backup\manifest-sha256.csv"
$errors = @()

foreach ($m in $manifest) {
    $payload = Join-Path $backup $m.RelativePath
    if (-not (Test-Path -LiteralPath $payload)) {
        $errors += "MISSING $($m.RelativePath)"
        continue
    }
    if ((Get-FileHash -Algorithm SHA256 -LiteralPath $payload).Hash -ne $m.SHA256) {
        $errors += "HASH $($m.RelativePath)"
    }
}
"BackupPayloadFiles=$($manifest.Count)"
"BackupPayloadErrors=$($errors.Count)"
$errors
(Get-FileHash -Algorithm SHA256 -LiteralPath "$backup\manifest-sha256.csv").Hash
```

Requerido: `BackupPayloadFiles=91`, `BackupPayloadErrors=0` y manifiesto `D522D60D...7A8B06`.

## 5. Informe de resultados

Crear un resumen con:

| Campo | Valor |
|---|---|
| Fecha y hora | |
| Runtime | PHP 8.4.27-1 |
| SAPI | `cgi-fcgi` |
| Brotli | 1.2.1 |
| cURL | 8.23.0 |
| OpenSSL | 3.0.22 |
| Extensiones | herd, redis, mongodb, OPcache |
| Adminer | 200 / PHP 8.4.27 |
| Raíz | 404 |
| API | 1.29.0 |
| Logs | sin errores nuevos |
| Red | sin puertos nuevos |
| Respaldo | 91/91 |
| Resultado | PASS / FAIL |
| Duración | |

## 6. Criterio de éxito

S0-B se considera exitoso solo si:

1. V1-V24 son PASS, salvo V19 HTTPS, que es N/A si no hay sitio HTTPS.
2. PHP web responde 8.4.27.
3. Brotli responde 1.2.1.
4. Las tres DLL externas cargan.
5. Adminer responde 200.
6. No hay errores nuevos.
7. No hay puertos nuevos.
8. `php.json` es coherente.
9. El respaldo sigue intacto.
10. El rollback inmediato sigue disponible.

Si falla cualquier criterio obligatorio: ejecutar rollback y no declarar éxito.

## 7. Observaciones posteriores

Aunque todas las pruebas pasen:

- No ejecutar `herd php:update 8.4`.
- No actualizar Herd.
- Mantener `autoUpdate:false`.
- Vigilar el aviso de actualización de PHP.
- Repetir la validación después de cualquier actualización de Herd.
- Si Herd sobrescribe el runtime, considerar S0-B revertido.

La validación posterior demuestra el estado en el momento de la prueba; no garantiza que una actualización futura de Herd respete la sustitución.
