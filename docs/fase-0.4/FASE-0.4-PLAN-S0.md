# Fase 0.4 — Plan S0 de remediación del PHP web

- Fecha: 2026-11-11
- Estado: **NO EJECUTAR TODAVÍA.**
- Resultado: S0-A (Herd nativo) está rechazado. S0-B (reemplazo manual con PHP oficial `8.4.27-1`) es la única vía web-only verificada, pero no está soportada por Herd y requiere autorización expresa.
- Alcance: exclusivamente `C:\Users\desoft\.config\herd\bin\php84`.

## 1. Decisión de partida

| Opción | Mecanismo | Brotli | Estado |
|---|---|---|---|
| S0-A | `herd php:update 8.4` | 1.2.0 | Rechazada |
| S0-B | Reemplazo manual con oficial `8.4.27-1` | 1.2.1 | Condicionada a G0–G4 |
| S0-C | No ejecutar y esperar paquete Herd corregido | N/A | Recomendada sin autorización |

La evidencia completa está en `FASE-0.4-VERSION-OBJETIVO-Y-BROTLI.md`.

## 2. Por qué no se puede actualizar solo `php-cgi.exe`

`php-cgi.exe` y `php.exe` comparten `php8.dll`. Si se reemplaza `php8.dll` sin reemplazar `php.exe`, el CLI no efectivo de `php84` queda con un binario incompatible. Si se reemplaza `php-cgi.exe` sin `php8.dll`, el web no arranca. El runtime debe tratarse como una unidad atómica.

Esto no cambia el CLI efectivo `C:\Users\User\.config\herd\bin\php84\php.exe`, pero sí reemplaza el `php.exe` incidental de `C:\Users\desoft\.config\herd\bin\php84`. Esa es la excepción de alcance que debe aprobarse en G0.

## 3. Precondiciones

1. G0: aprobación escrita de S0-B y de la excepción por el `php.exe` incidental.
2. G1: preflight GO según `FASE-0.4-PREFLIGHT.md`.
3. G2: backup verificado y rollback preparado según `FASE-0.4-BACKUP-Y-ROLLBACK.md`.
4. G3: paquete oficial verificado según `FASE-0.4-VERSION-OBJETIVO-Y-BROTLI.md`.
5. G4: ventana de cambio, responsable y observador asignados.
6. Confirmación de que no hay trabajos críticos, sesiones de Composer ni despliegues en curso.
7. Confirmación de que Herd no está actualizando PHP ni descargando paquetes.

## 4. Secuencia S0-B

### Paso 0 — Autorización y ventana

Registrar:

- Aprobador y responsable técnico.
- Inicio y fin de ventana.
- Ruta de backup.
- Hash del paquete oficial.
- Criterio de rollback.
- Confirmación de que el CLI efectivo, PATH y Composer no se tocarán.

Sin este registro, detener.

### Paso 1 — Preflight y línea base

Ejecutar el preflight completo. Guardar evidencia en:

```text
C:\Users\desoft\Backups\Herd\fase-0.4\preflight-<timestamp>
```

Registrar hashes de `php84`, `php.ini`, `php.json` y `config.json`. Repetir la captura justo antes de detener Herd; el estado cambia con cada arranque.

### Paso 2 — Detener Herd y verificar procesos

Secuencia:

1. Ejecutar `& $herd stop`.
2. Cerrar Herd desde la bandeja del sistema.
3. Verificar que no queden procesos que usen el runtime.
4. No detener HerdHelper salvo que sea necesario; solo gestiona hosts.

Comandos de referencia:

```powershell
$herd = 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat'
& $herd stop

Get-Process -Name Herd,nginx,php-cgi -ErrorAction SilentlyContinue |
  Select-Object Id,ProcessName,Path

Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 -ErrorAction SilentlyContinue |
  Select-Object LocalAddress,LocalPort,OwningProcess
```

Criterio: no debe haber `php-cgi.exe` ni `nginx.exe` usando el runtime, y el puerto 9084 debe estar libre. Si Herd vuelve a iniciar solo, cerrar la aplicación y repetir.

No usar `Stop-Process` sobre servicios del sistema. Si Herd no cierra, documentar y abortar.

### Paso 3 — Backup

Ejecutar el procedimiento de `FASE-0.4-BACKUP-Y-ROLLBACK.md`.

Como mínimo:

```powershell
$stamp  = Get-Date -Format 'yyyyMMdd-HHmmss'
$backup = "C:\Users\desoft\Backups\Herd\fase-0.4\$stamp"
New-Item -ItemType Directory -Path $backup -Force | Out-Null

robocopy 'C:\Users\desoft\.config\herd\bin\php84' "$backup\php84" `
  /E /COPY:DAT /DCOPY:DAT /R:1 /W:1

Copy-Item -LiteralPath 'C:\Users\desoft\.config\herd\config\php.json' `
  -Destination "$backup\php.json" -Force
Copy-Item -LiteralPath 'C:\Users\desoft\.config\herd\config\config.json' `
  -Destination "$backup\config.json" -Force
```

Verificar que `robocopy` devuelva un código menor que 8 y que el manifiesto de hashes se haya generado. No continuar si el backup está incompleto.

### Paso 4 — Descargar y verificar el paquete oficial

```powershell
$zip   = "$backup\php-8.4.27-1-nts-Win32-vs17-x64.zip"
$stage = "$backup\stage-8.4.27-1"

Invoke-WebRequest `
  -Uri 'https://windows.php.net/downloads/releases/php-8.4.27-1-nts-Win32-vs17-x64.zip' `
  -OutFile $zip -UseBasicParsing

Get-FileHash -Algorithm SHA256 -LiteralPath $zip
```

Debe devolver:

```text
DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7
```

Extraer en staging:

```powershell
New-Item -ItemType Directory -Path $stage -Force | Out-Null
Expand-Archive -LiteralPath $zip -DestinationPath $stage -Force
```

Verificar SBOM y hashes:

```powershell
Select-String -LiteralPath "$stage\extras\sbom\php.cdx.json" `
  -Pattern 'brotli@1\.2\.1'

Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$stage\php-cgi.exe", `
  "$stage\php.exe", `
  "$stage\php8.dll", `
  "$stage\brotlidec.dll", `
  "$stage\brotlicommon.dll"
```

Resultados esperados:

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` |
| `php.exe` | `69F59F1E561C24C5204800AD8ECC1585D79DFA03D07A644D66F4241C86B5991E` |
| `php8.dll` | `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` |
| `brotlidec.dll` | `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` |
| `brotlicommon.dll` | `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` |

No continuar si falta `brotli@1.2.1`, si aparece `brotli@1.2.0` o si un hash no coincide.

### Paso 5 — Preparar el runtime nuevo

Objetivo: crear un runtime limpio con los binarios oficiales, sin arrastrar los templates `php.ini-*` del paquete nuevo.

```powershell
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'
$new     = "$backup\php84-new"

New-Item -ItemType Directory -Path $new -Force | Out-Null
robocopy $stage $new /E /COPY:DAT /DCOPY:DAT /R:1 /W:1

# No instalar los templates del paquete oficial:
Remove-Item -LiteralPath "$new\php.ini-development" -ErrorAction SilentlyContinue
Remove-Item -LiteralPath "$new\php.ini-production"  -ErrorAction SilentlyContinue

# Preservar el php.ini actual:
Copy-Item -LiteralPath "$backup\php84\php.ini" -Destination "$new\php.ini" -Force
```

Si el runtime actual contiene archivos personalizados que no existen en el paquete oficial, copiarlos al nuevo runtime **solo** si no son binarios PHP, DLL de Brotli, `php8.dll`, `php-cgi.exe` ni `php.exe`. Documentar cada archivo copiado.

Verificar el nuevo runtime antes del intercambio:

```powershell
& "$new\php-cgi.exe" -v
Get-FileHash -Algorithm SHA256 -LiteralPath "$new\php-cgi.exe", "$new\brotlidec.dll"
```

`php-cgi -v` debe reportar `PHP 8.4.27`. El hash de `brotlidec.dll` debe ser el oficial.

### Paso 6 — Intercambio atómico

Renombrar el runtime actual y promover el nuevo:

```powershell
$old = "$runtime.pre-s0-$stamp"

Rename-Item -LiteralPath $runtime -NewName (Split-Path $old -Leaf)
Rename-Item -LiteralPath $new -NewName 'php84'
```

Comprobar:

```powershell
Test-Path -LiteralPath $runtime
Test-Path -LiteralPath $old
Get-ChildItem -LiteralPath $runtime -Force | Select-Object Name,Length
```

Criterio: `$runtime` existe, `$old` conserva el runtime anterior y el nuevo contiene `php-cgi.exe`, `php8.dll`, `brotlidec.dll` y `php.ini`.

No borrar `$old` en este paso.

### Paso 7 — Actualizar metadata de Herd

Respaldar y actualizar `php.json` de forma atómica. Valor objetivo:

```json
{
	"installed_8.4": "8.4.27",
	"installed_internal_8.4": 27
}
```

Procedimiento:

```powershell
$phpJson = 'C:\Users\desoft\.config\herd\config\php.json'
$tmpJson = "$phpJson.s0-$stamp.tmp"

@'
{
	"installed_8.4": "8.4.27",
	"installed_internal_8.4": 27
}
'@ | Set-Content -LiteralPath $tmpJson -Encoding ASCII

Move-Item -LiteralPath $tmpJson -Destination $phpJson -Force
```

No cambiar `config.json` ni `valet/config.json` en S0.

Si Herd rechaza el JSON o lo revierte al iniciar, documentar y evaluar rollback. No ejecutar `herd php:update` para "corregir" la metadata.

### Paso 8 — Iniciar Herd y verificar arranque

1. Abrir Herd desde el menú Inicio.
2. Esperar a que la API 9001 y PHP-CGI 9084 estén activos.
3. Verificar el log `C:\Users\desoft\AppData\Roaming\Herd\logs\main.log`.
4. No ejecutar `herd php:update`.

```powershell
Get-Process -Name Herd,nginx,php-cgi -ErrorAction SilentlyContinue |
  Select-Object Id,ProcessName,Path
Get-NetTCPConnection -State Listen -LocalPort 80,9001,9084 -ErrorAction SilentlyContinue |
  Select-Object LocalAddress,LocalPort,OwningProcess
Get-Content -LiteralPath 'C:\Users\desoft\AppData\Roaming\Herd\logs\main.log' -Tail 100
```

Si PHP-CGI no inicia, ir a rollback.

### Paso 9 — Verificación funcional

Ejecutar los criterios de `FASE-0.4-CRITERIOS-DE-ACEPTACION.md`. Como mínimo:

```powershell
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'

& "$runtime\php-cgi.exe" -v
& "$runtime\php-cgi.exe" -m
& "$runtime\php-cgi.exe" -i |
  Select-String -Pattern 'Loaded Configuration File|BROTLI|brotli|openssl\.cafile|curl\.cainfo'

Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$runtime\php-cgi.exe", `
  "$runtime\php8.dll", `
  "$runtime\brotlidec.dll", `
  "$runtime\brotlicommon.dll", `
  "$runtime\php.ini"

Get-Content -LiteralPath 'C:\Users\desoft\.config\herd\config\php.json'
& 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat' php:list --json
```

Comprobar además:

```powershell
(Invoke-WebRequest -Uri 'http://localhost' -UseBasicParsing -TimeoutSec 10).StatusCode
```

Resultado esperado: 200. Si no hay un sitio de aplicación, usar la página por defecto de Herd; no crear archivos de prueba en el proyecto.

### Paso 10 — Cierre o rollback

- Si todos los criterios pasan: firmar aceptación, mantener el backup y observar 7 días.
- Si falla cualquier criterio: ejecutar rollback inmediato según `FASE-0.4-BACKUP-Y-ROLLBACK.md`.
- No eliminar `$old` hasta que la aceptación esté firmada y el periodo de observación termine.

## 5. Prohibiciones durante S0

1. No ejecutar `herd php:update 8.4` ni `herd php:install 8.4`.
2. No ejecutar `herd use` si 8.4 ya es global.
3. No cambiar el PHP CLI efectivo, PATH ni Composer.
4. No editar `php.ini` manualmente.
5. No copiar DLL de extensiones 8.5 a 8.4.
6. No mezclar `php8.dll` nuevo con `php-cgi.exe` viejo.
7. No dejar el runtime a medio reemplazar.
8. No iniciar Herd antes de completar el intercambio.
9. No borrar el backup antes de la aceptación.
10. No actualizar Herd 2.x dentro de S0.

## 6. Postcondiciones

Al cerrar S0-B:

- PHP web reporta 8.4.27 y las DLL coinciden con el paquete oficial `-1`.
- Brotli 1.2.1 está acreditado por SBOM y hashes.
- `php.ini` conserva las directivas efectivas y las extensiones Herd.
- El CLI efectivo, PATH y Composer no cambiaron.
- `php.json` refleja 8.4.27/27 o Herd lo actualizó correctamente.
- Nginx/PHP-CGI sirven 200.
- Backup y manifiesto están disponibles.
- El rollback fue probado en seco antes de la ventana y está documentado.

## 7. Deriva posterior

Herd puede reiniciar, regenerar `php.ini` o volver a ofrecer una actualización. Después de S0-B:

1. Mantener `autoUpdate: false` en la configuración de Herd y no ejecutar `php:update`.
2. Revisar `herd php:list --json` tras cada actualización de Herd.
3. Si Herd ofrece 8.4.27, no ejecutar `php:update`: ese paquete tiene Brotli 1.2.0.
4. Revalidar hashes de Brotli después de cualquier reinicio o actualización de Herd.
5. Si Herd reemplaza el runtime, considerar S0-B revertido y repetir la evaluación.
