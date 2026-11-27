# Fase 0.4.7 - Corrección de la sustitución

## 1. Alcance

Este documento corrige el **C-02 original de 0.4.6**: movimientos de directorio sin `-ErrorAction Stop` ni poscondiciones. También incorpora el gate del **C-01 original** (detención no verificada) porque la sustitución no debe comenzar con procesos activos.

No se sustituyó el runtime activo. Las pruebas se hicieron en un staging aislado.

## 2. Defecto original

El paso 8 de 0.4.5 ejecutaba:

```powershell
Move-Item -LiteralPath $phpRoot -Destination "$rollback\php84.old"
Move-Item -LiteralPath $staging -Destination $phpRoot
```

Sin `-ErrorAction Stop`, sin comprobar que `$phpRoot` desapareció y sin comprobar que el nuevo runtime contiene los archivos esperados. La prueba de 0.4.6 confirmó que `Move-Item` de un directorio a un destino existente lo mueve como `destino\origen`, en lugar de reemplazar el destino. El origen desaparece y el destino conserva su contenido anterior.

Consecuencia: si el primer movimiento falla, el runtime viejo sigue en `$phpRoot`; el segundo puede anidar el staging dentro del runtime viejo. Se verifica el `php.ini` viejo, se escribe `php.json` como 8.4.27 y R1 no tiene `php84.old`.

## 3. Regla de movimiento

Para reemplazar directorios se usa `Move-DirectoryVerified`, basada en `[IO.Directory]::Move`. No se usa `Move-Item` para reemplazar un directorio existente.

```powershell
function Test-PathWithin {
    param([string]$Child, [string]$Parent)
    $c = [IO.Path]::GetFullPath($Child).TrimEnd('\') + '\'
    $p = [IO.Path]::GetFullPath($Parent).TrimEnd('\') + '\'
    return $c.StartsWith($p, [StringComparison]::OrdinalIgnoreCase)
}

function Get-DirectorySnapshot {
    param([string]$Path)
    return @(
        Get-ChildItem -LiteralPath $Path -Recurse -File -Force | ForEach-Object {
            [pscustomobject]@{
                RelativePath = $_.FullName.Substring($Path.Length).TrimStart('\')
                SHA256 = (Get-FileHash -Algorithm SHA256 -LiteralPath $_.FullName).Hash
            }
        } | Sort-Object RelativePath
    )
}

function Compare-Snapshot {
    param($Before, $After)
    $b = ($Before | ForEach-Object { "$($_.RelativePath)=$($_.SHA256)" }) -join '|'
    $a = ($After  | ForEach-Object { "$($_.RelativePath)=$($_.SHA256)" }) -join '|'
    return $b -eq $a
}

function Move-DirectoryVerified {
    param(
        [Parameter(Mandatory = $true)][string]$Source,
        [Parameter(Mandatory = $true)][string]$Destination
    )

    if (-not [IO.Path]::IsPathRooted($Source)) { throw 'SOURCE_NOT_ABSOLUTE' }
    if (-not [IO.Path]::IsPathRooted($Destination)) { throw 'DESTINATION_NOT_ABSOLUTE' }
    if (-not (Test-Path -LiteralPath $Source -PathType Container)) { throw 'SOURCE_NOT_DIRECTORY' }

    $src = [IO.Path]::GetFullPath($Source).TrimEnd('\')
    $dst = [IO.Path]::GetFullPath($Destination).TrimEnd('\')

    if ($src -eq $dst) { throw 'SOURCE_EQUALS_DESTINATION' }
    if (Test-Path -LiteralPath $dst) { throw 'DESTINATION_ALREADY_EXISTS' }
    if (Test-PathWithin -Child $dst -Parent $src) { throw 'DESTINATION_INSIDE_SOURCE' }
    if (Test-PathWithin -Child $src -Parent $dst) { throw 'SOURCE_INSIDE_DESTINATION' }

    $parent = Split-Path -Parent $dst
    if (-not (Test-Path -LiteralPath $parent -PathType Container)) {
        throw 'DESTINATION_PARENT_MISSING'
    }
    if ([IO.Path]::GetPathRoot($src) -ne [IO.Path]::GetPathRoot($dst)) {
        throw 'DIFFERENT_VOLUME'
    }

    $before = Get-DirectorySnapshot -Path $src
    [IO.Directory]::Move($src, $dst)

    if (Test-Path -LiteralPath $src) { throw 'SOURCE_STILL_EXISTS_AFTER_MOVE' }
    if (-not (Test-Path -LiteralPath $dst -PathType Container)) {
        throw 'DESTINATION_MISSING_AFTER_MOVE'
    }

    $after = Get-DirectorySnapshot -Path $dst
    if (-not (Compare-Snapshot -Before $before -After $after)) {
        throw 'CONTENT_MISMATCH_AFTER_MOVE'
    }
}
```

La función falla antes de tocar el sistema si el destino existe, si las rutas son relativas, si el destino está dentro del origen, si falta el padre o si las unidades son distintas. Después del movimiento comprueba que el origen desapareció, que el destino existe y que el contenido conserva los mismos hashes.

## 4. Paso 8 corregido

Antes de mover, el staging debe estar en la misma unidad que `$phpRoot`; si no lo está, se copia a un directorio temporal hermano de `$phpRoot`, se verifica y se mueve ese directorio. No se mueve directamente desde otra unidad.

```powershell
$expectedOld = @{
    'php-cgi.exe' = '16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909'
    'php.exe'     = 'E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84'
    'php8.dll'    = 'ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671'
    'php.ini'     = 'ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C'
}

$expectedNew = @{
    'php-cgi.exe'   = '2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393'
    'php.exe'       = '69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E'
    'php8.dll'      = 'D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661'
    'php.ini'       = 'ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C'
    'brotlidec.dll' = '3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F'
}

if (Test-Path -LiteralPath "$rollback\php84.old") {
    throw 'php84.old ya existe; revisar intento previo antes de mover'
}
if ([IO.Path]::GetPathRoot($staging) -ne [IO.Path]::GetPathRoot($phpRoot)) {
    throw 'El staging no esta en la misma unidad que phpRoot'
}

Move-DirectoryVerified -Source $phpRoot -Destination "$rollback\php84.old"

if (Test-Path -LiteralPath $phpRoot) { throw 'phpRoot no fue movido' }
if (-not (Test-Path -LiteralPath "$rollback\php84.old\php-cgi.exe")) {
    throw 'php84.old incompleto'
}
foreach ($rel in $expectedOld.Keys) {
    $h = (Get-FileHash -Algorithm SHA256 -LiteralPath (Join-Path "$rollback\php84.old" $rel)).Hash
    if ($h -ne $expectedOld[$rel]) { throw "Runtime anterior alterado: $rel" }
}

Move-DirectoryVerified -Source $staging -Destination $phpRoot

if (-not (Test-Path -LiteralPath "$phpRoot\php-cgi.exe")) {
    throw 'Runtime nuevo incompleto'
}
foreach ($rel in $expectedNew.Keys) {
    $h = (Get-FileHash -Algorithm SHA256 -LiteralPath (Join-Path $phpRoot $rel)).Hash
    if ($h -ne $expectedNew[$rel]) { throw "Runtime nuevo alterado: $rel" }
}

$newCount = (Get-ChildItem -LiteralPath $phpRoot -Recurse -File -Force).Count
if ($newCount -ne 75) { throw "Runtime nuevo con $newCount archivos; se esperaban 75" }
```

Si el segundo movimiento falla, no se escribe `php.json` como 8.4.27. Se ejecuta R1 para devolver `php84.old` a `$phpRoot`; si R1 no está disponible, se usa R2.

## 5. Gate de procesos

Antes de `Move-DirectoryVerified`, el procedimiento debe probar que no quedan procesos ni puertos. Se usa el gate corregido de `FASE-0.4.7-CORRECCION-ROLLBACK.md`, sección 7. Resumen:

```powershell
$remaining = @()
for ($i = 0; $i -lt 10; $i++) {
    $remaining = @(Get-Process Herd,nginx,php-cgi -ErrorAction SilentlyContinue)
    if ($remaining.Count -eq 0) { break }
    Start-Sleep -Seconds 1
}
if ($remaining.Count -ne 0) { throw "Procesos activos: $($remaining.Count)" }

$ports = @(Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 -ErrorAction SilentlyContinue)
if ($ports.Count -ne 0) { throw "Puertos activos: $($ports.Count)" }
```

La prueba aislada del gate usó listas sintéticas: 0 procesos devuelve PASS; 1 o 2 procesos devuelve FAIL. No se detuvieron procesos reales.

## 6. Pruebas de movimiento

Prueba: `Test-C02-SafeMove.ps1`. Todos los escenarios se ejecutaron en el staging aislado.

| Caso | Resultado obtenido |
|---|---|
| Éxito con destino nuevo | Origen ausente, destino presente, 3/3 archivos, sin anidamiento |
| Destino directorio existente | Rechazado con `DESTINATION_ALREADY_EXISTS`; origen intacto; marcador del destino sin cambios; sin `destino\origen` |
| Destino archivo existente | Rechazado con `DESTINATION_ALREADY_EXISTS`; origen intacto; destino sigue siendo archivo |
| Padre del destino ausente | Rechazado con `DESTINATION_PARENT_MISSING`; origen intacto |
| Origen ausente | Rechazado con `SOURCE_NOT_DIRECTORY` |
| Rutas relativas | Rechazado con `SOURCE_NOT_ABSOLUTE` |
| Destino dentro del origen | Rechazado con `DESTINATION_INSIDE_SOURCE` |
| Origen igual al destino | Rechazado con `SOURCE_EQUALS_DESTINATION` |
| `Move-Item` a archivo existente | Error “No se puede crear un archivo que ya existe”; origen intacto |
| `Move-Item` a directorio existente | **Crea `destino\origen`**; confirma el defecto C-02 |
| `[IO.Directory]::Move` a destino existente | Error; origen intacto; sin anidamiento |
| Interrupción simulada | El destino existente impide iniciar el movimiento; origen y marcador intactos; sin anidamiento |

La interrupción real no se forzó. La simulación prueba la precondición que impide iniciar un movimiento sobre un destino existente; no sustituye una prueba de caída del sistema.

Permisos denegados: no se ejecutó una prueba de ACL porque la fase prohíbe modificar permisos. `Move-DirectoryVerified` no captura la excepción como éxito: `[IO.Directory]::Move` lanza y el procedimiento aborta antes de escribir metadatos. La prueba real de acceso denegado queda PENDING.

## 7. Estado

- **C-02:** corregido en documentación y probado en staging. PASS de la corrección; sustitución activa PENDING.
- **C-01 original:** gate corregido y probado con datos sintéticos. Detención activa PENDING.
- **C-05 (`php.json` no atómico):** no se modifica en esta fase; sigue como observación para la nueva auditoría.
- **Runtime activo:** no modificado.
