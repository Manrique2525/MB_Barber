# Fase 0.4.7 - Corrección del rollback

## 1. Alcance

Este documento corrige el bloqueo **C-03 original de 0.4.6** (R2 restaura archivos de solo lectura), que el encargo 0.4.7 rotula como C-01. También corrige la precondición de detención del **C-01 original** porque R1 y R2 no pueden mover el runtime con procesos activos.

No se ejecutó ningún rollback real. Las pruebas se hicieron en un staging aislado.

## 2. Defecto original

En 0.4.5, R2 copiaba los 88 destinos no externos con:

```powershell
Copy-Item -LiteralPath $src -Destination $dst -Force
```

y las 3 DLL externas solo si el hash difería. No se limpiaba ni verificaba el atributo `ReadOnly`. El backup 0.4.4 tiene 91/91 archivos en solo lectura y `Copy-Item` conserva ese atributo en el destino. La verificación de hashes podía declarar éxito con `php.json` o `config.json` no escribibles.

## 3. Decisión de atributos

| Grupo | Destino | Atributo requerido |
|---|---|---|
| `runtime` | `C:\Users\desoft\.config\herd\bin\php84` | Sin `ReadOnly` |
| `config` | `C:\Users\desoft\.config\herd\config` | Sin `ReadOnly` |
| `auxiliary` | CA y archivos auxiliares restaurados | Sin `ReadOnly` |
| `external` | DLL en `C:\Program Files\Herd\...` | Se conserva `ReadOnly`; no se otorga escritura |
| Backup | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` | Debe permanecer `ReadOnly`; nunca se modifica |

La limpieza de `ReadOnly` se aplica al destino restaurado, nunca al backup. Las DLL externas no se hacen escribibles: si se copian, se conserva el atributo del backup y se verifica el hash; reescribirlas requiere Administrador y no forma parte de S0-B.

## 4. Primitivas corregidas

```powershell
function Test-IsReadOnly {
    param([string]$Path)
    $item = Get-Item -LiteralPath $Path -Force
    return [bool]($item.Attributes -band [IO.FileAttributes]::ReadOnly)
}

function Set-ReadOnlyState {
    param([string]$Path, [bool]$Enabled)
    $item = Get-Item -LiteralPath $Path -Force
    if ($Enabled) {
        $item.Attributes = $item.Attributes -bor [IO.FileAttributes]::ReadOnly
    } else {
        $item.Attributes = $item.Attributes -band (-bnot [IO.FileAttributes]::ReadOnly)
    }
}

function Restore-VerifiedFile {
    param(
        [string]$Source,
        [string]$Destination,
        [string]$ExpectedHash,
        [switch]$KeepReadOnly
    )

    if (-not (Test-Path -LiteralPath $Source -PathType Leaf)) {
        throw "Falta en respaldo: $Source"
    }
    $sourceHash = (Get-FileHash -Algorithm SHA256 -LiteralPath $Source).Hash
    if ($sourceHash -ne $ExpectedHash) {
        throw "Hash de respaldo distinto: $Source"
    }

    $parent = Split-Path -Parent $Destination
    New-Item -ItemType Directory -Path $parent -Force | Out-Null

    if (Test-Path -LiteralPath $Destination) {
        Set-ReadOnlyState -Path $Destination -Enabled $false
    }

    Copy-Item -LiteralPath $Source -Destination $Destination -Force -ErrorAction Stop

    if (-not $KeepReadOnly) {
        Set-ReadOnlyState -Path $Destination -Enabled $false
    }

    if (-not $KeepReadOnly -and (Test-IsReadOnly $Destination)) {
        throw "Destino restaurado en solo lectura: $Destination"
    }

    $destHash = (Get-FileHash -Algorithm SHA256 -LiteralPath $Destination).Hash
    if ($destHash -ne $ExpectedHash) {
        throw "Hash restaurado distinto: $Destination"
    }
}
```

`Restore-VerifiedFile` comprueba el hash del backup antes de copiar, limpia el destino si ya existía, copia con `-ErrorAction Stop`, limpia `ReadOnly` cuando corresponde, verifica el atributo y vuelve a comprobar el hash. El backup no se toca.

## 5. R2 corregido

La secuencia siguiente sustituye la sección 5.2 de 0.4.5. Debe ejecutarse solo después de que el gate de procesos y puertos esté en PASS. `Move-DirectoryVerified` se define en `FASE-0.4.7-CORRECCION-SUSTITUCION.md`, sección 3, y debe cargarse antes de ejecutar R1 o R2.

```powershell
$ts = Get-Date -Format 'yyyyMMdd-HHmmss'
$failed = "$rollback\php84.failed-full-$ts"

if (-not (Test-Path -LiteralPath "$backup\restore-map.csv")) {
    throw 'No existe restore-map.csv'
}
if (-not (Test-Path -LiteralPath "$backup\manifest-sha256.csv")) {
    throw 'No existe manifest-sha256.csv'
}

if (Test-Path -LiteralPath $phpRoot) {
    Move-DirectoryVerified -Source $phpRoot -Destination $failed
}
New-Item -ItemType Directory -Path $phpRoot -Force | Out-Null

$map = @(Import-Csv -LiteralPath "$backup\restore-map.csv")
$manifest = @(Import-Csv -LiteralPath "$backup\manifest-sha256.csv")
$errors = @()
$restored = @()

foreach ($r in $map) {
    if ($r.Group -eq 'external') { continue }

    $src = Join-Path $backup $r.BackupRelative
    $dst = $r.RestoreTarget
    $expected = ($manifest | Where-Object { $_.RelativePath -eq $r.BackupRelative }).SHA256

    if (-not $expected) {
        $errors += "MANIFEST_MISSING $($r.BackupRelative)"
        continue
    }

    try {
        Restore-VerifiedFile -Source $src -Destination $dst -ExpectedHash $expected
        $restored += $r.RestoreTarget
    } catch {
        $errors += "RESTORE_FAILED $($r.BackupRelative): $($_.Exception.Message)"
    }
}

$external = @($map | Where-Object { $_.Group -eq 'external' })
foreach ($r in $external) {
    $src = Join-Path $backup $r.BackupRelative
    $dst = $r.RestoreTarget
    $expected = ($manifest | Where-Object { $_.RelativePath -eq $r.BackupRelative }).SHA256
    $srcHash = (Get-FileHash -Algorithm SHA256 -LiteralPath $src).Hash
    $dstHash = if (Test-Path -LiteralPath $dst) {
        (Get-FileHash -Algorithm SHA256 -LiteralPath $dst).Hash
    } else { '' }

    if ($srcHash -ne $expected) {
        $errors += "EXTERNAL_BACKUP_HASH $($r.BackupRelative)"
        continue
    }
    if ($srcHash -eq $dstHash) { continue }

    try {
        Restore-VerifiedFile -Source $src -Destination $dst -ExpectedHash $expected -KeepReadOnly
        $restored += $r.RestoreTarget
    } catch {
        $errors += "EXTERNAL_RESTORE_FAILED $($r.BackupRelative): $($_.Exception.Message)"
    }
}

$readOnly = @()
foreach ($r in $map) {
    if ($r.Group -eq 'external') { continue }
    if (Test-Path -LiteralPath $r.RestoreTarget) {
        if (Test-IsReadOnly $r.RestoreTarget) { $readOnly += $r.RestoreTarget }
    }
}

$backupReadOnly = @(
    Get-ChildItem -LiteralPath $backup -Recurse -File -Force |
        Where-Object { Test-IsReadOnly $_.FullName }
)

$restoreErrors = $errors.Count
$restoredReadOnly = $readOnly.Count
$backupReadOnlyCount = $backupReadOnly.Count

"RestoreErrors=$restoreErrors"
"RestoredReadOnly=$restoredReadOnly"
"BackupReadOnly=$backupReadOnlyCount"

if ($restoreErrors -eq 0) {
    $meta = Get-Content -LiteralPath $phpCfg -Raw | ConvertFrom-Json
    $metaVersion = $meta.PSObject.Properties['installed_8.4'].Value
    $metaInternal = $meta.PSObject.Properties['installed_internal_8.4'].Value
    if ($metaVersion -ne '8.4.23' -or $metaInternal -ne 23) {
        throw "php.json restaurado inesperado: $metaVersion / $metaInternal"
    }
}

if ($restoreErrors -ne 0 -or $restoredReadOnly -ne 0 -or $backupReadOnlyCount -ne 91) {
    throw "Rollback R2 no verificado: RestoreErrors=$restoreErrors RestoredReadOnly=$restoredReadOnly BackupReadOnly=$backupReadOnlyCount"
}
```

El rollback R2 solo se considera correcto si `RestoreErrors=0`, `RestoredReadOnly=0` y `BackupReadOnly=91`. El `BackupReadOnly=91` demuestra que la limpieza no alteró el backup.

## 6. R1 corregido

R1 usa el mismo movimiento verificado y limpia `ReadOnly` en `php.json` después de copiarlo.

```powershell
$ts = Get-Date -Format 'yyyyMMdd-HHmmss'

if (-not (Test-Path -LiteralPath "$rollback\php84.old")) {
    throw 'R1 no disponible: php84.old no existe; usar R2'
}

if (Test-Path -LiteralPath $phpRoot) {
    Move-DirectoryVerified -Source $phpRoot -Destination "$rollback\php84.failed-$ts"
}

Move-DirectoryVerified -Source "$rollback\php84.old" -Destination $phpRoot

$expectedOld = @{
    'php-cgi.exe' = '16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909'
    'php.exe'     = 'E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84'
    'php8.dll'    = 'ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671'
    'php.ini'     = 'ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C'
}
foreach ($rel in $expectedOld.Keys) {
    $h = (Get-FileHash -Algorithm SHA256 -LiteralPath (Join-Path $phpRoot $rel)).Hash
    if ($h -ne $expectedOld[$rel]) { throw "Runtime R1 alterado: $rel" }
}

$jsonHash = (Get-FileHash -Algorithm SHA256 -LiteralPath "$rollback\php.json").Hash
if ($jsonHash -ne '6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8') {
    throw 'php.json de rollback con hash inesperado'
}

Restore-VerifiedFile -Source "$rollback\php.json" -Destination $phpCfg -ExpectedHash $jsonHash

if (Test-IsReadOnly $phpCfg) { throw 'php.json restaurado en solo lectura' }
if (-not (Test-Path -LiteralPath "$phpRoot\php-cgi.exe")) { throw 'Runtime R1 incompleto' }
if (-not (Test-Path -LiteralPath "$phpRoot\php.ini")) { throw 'php.ini R1 ausente' }
```

No se arranca Herd hasta que las verificaciones de R1 terminen en PASS. Si R1 falla, no se reintenta en caliente: se documenta y se pasa a R2.

## 7. Gate de detención

R1 y R2 deben ejecutar este gate antes de mover archivos. Corrige el C-01 original.

```powershell
$herdMain = Get-CimInstance Win32_Process -Filter "Name='Herd.exe'" |
    Where-Object { $_.CommandLine -notmatch '--type=' } |
    Select-Object -First 1

if ($herdMain) {
    & taskkill.exe /PID $herdMain.ProcessId /T /F 2>&1 |
        Tee-Object -FilePath "$evidence\rollback-stop.txt"
    $taskkillExit = $LASTEXITCODE
    if ($taskkillExit -notin @(0, 128)) {
        throw "taskkill devolvio $taskkillExit"
    }
}

$remaining = @()
for ($i = 0; $i -lt 10; $i++) {
    $remaining = @(Get-Process Herd,nginx,php-cgi -ErrorAction SilentlyContinue)
    if ($remaining.Count -eq 0) { break }
    Start-Sleep -Seconds 1
}

if ($remaining.Count -ne 0) {
    throw "Procesos activos: $($remaining.Count)"
}

$ports = @(Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 -ErrorAction SilentlyContinue)
if ($ports.Count -ne 0) {
    throw "Puertos activos: $($ports.Count)"
}
```

El código `128` de `taskkill` se acepta solo si después se comprueba que no quedan procesos ni puertos. Un `taskkill` con acceso denegado o con procesos remanentes debe abortar.

## 8. Evidencia aislada

Prueba: `Test-C01-ReadOnlyRestore.ps1`.

| Caso | Resultado esperado | Resultado obtenido |
|---|---|---|
| `pass` | Éxito; 5/5 restaurados; destino sin ReadOnly; backup ReadOnly | PASS |
| `missing` | Fallo por archivo faltante | FAIL detectado: `MISSING_SOURCE`, `TARGET_MISSING` |
| `tampered` | Fallo por hash de origen distinto | FAIL detectado: `SOURCE_HASH` |
| `extra` | Fallo por archivo extra en destino | FAIL detectado: `TARGET_EXTRA` |
| `existing-readonly` | Éxito sobre destino existente ReadOnly; destino final escribible | PASS |

En todos los casos PASS:

- `CopyPreservedReadOnly` mostró que `Copy-Item` conserva `ReadOnly` desde el backup.
- La limpieza posterior dejó `TargetReadOnlyAfter` vacío.
- `SourceReadOnlyBefore` y `SourceReadOnlyAfter` coincidieron: el backup no se modificó.

## 9. Estado

- **C-03 original / C-01 del encargo:** corregido en documentación y probado en staging. PASS de la corrección; R2 activo PENDING.
- **C-01 original (detención):** corregido en documentación; gate probado con datos sintéticos. Detención activa PENDING.
- **R1/R2 activos:** no ejecutados. PENDING para S0-B.
- **Backup:** no modificado.
