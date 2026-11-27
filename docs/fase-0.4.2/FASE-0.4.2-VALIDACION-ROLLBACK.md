# Fase 0.4.2 — Validación del rollback

- Fecha: 2026-11-11
- Estado: **diseño validado en lo posible sin modificar el entorno; backup y ensayo real PENDIENTES.**
- Resultado: **G2 no se cumple.** No existe backup y no se ejecutó el ensayo en seco.
- Este documento no autoriza S0-B.

## 1. Qué se validó

| Aspecto | Resultado |
|---|---|
| Ruta del runtime | `C:\Users\desoft\.config\herd\bin\php84` |
| Tamaño del runtime | 75 archivos, 89.36 MB |
| Destino de backup | `C:\Users\desoft\Backups\Herd\fase-0.4\<timestamp>` |
| ¿El destino existe? | **No**; `C:\Users\desoft\Backups\Herd` no existe |
| ¿Hay runtime anterior renombrado? | **No** |
| ¿El backup está fuera del web root? | Sí, por diseño |
| ¿Nginx bloquea las DLL de PHP? | No; Nginx no carga `php8.dll` ni Brotli |
| ¿PHP-CGI bloquea las DLL? | Sí; hay que detener Herd y todos los `php-cgi.exe` |
| ¿`fastcgi_keep_conn` está activo? | No se encontró; Nginx abre conexión FastCGI por solicitud |
| RTO objetivo | ≤ 15 minutos |

## 2. Línea base del runtime

| Archivo | SHA-256 |
|---|---|
| `php-cgi.exe` | `16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909` |
| `php.exe` | `E36A102C5A7057A5A1832A418868D211EE5E8C2A02C8C23D888A2A089DDEDD84` |
| `php8.dll` | `ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671` |
| `php.ini` | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `brotlidec.dll` | `C78C4F70D5F4D3C0D09B0B8DFC258632250FB739879E79B095BA9BC5895FD5A3` |
| `brotlicommon.dll` | `4C912442C03DEA80DA2D19F80A33A90DD949CE5D52E6D74A079FEFA651D378CA` |
| `php.json` | `6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8` |

Metadata actual:

```json
{
  "installed_8.4": "8.4.23",
  "installed_internal_8.4": 23
}
```

`config.json` mantiene `autoUpdate:false`, `activeVersion:"8.4"`, `apiPort:9001`, `basePhpPort:9000`.

## 3. Procesos que bloquean el runtime

Estado observado durante la investigación:

| Proceso | PID | Relación |
|---|---|---|
| `Herd.exe` | `11368` | Padre de Nginx y PHP-CGI |
| `php-cgi.exe` | `16984` | Padre FastCGI, escucha `127.0.0.1:9084` |
| `php-cgi.exe` | `17160`, `17168`, `17188`, `17204` | Hijos de `16984` |
| `nginx.exe` | `16800` | Master; 16 workers |
| `HerdHelper.exe` | `5688` | Servicio auxiliar |

Los cinco `php-cgi.exe` cargan, desde el runtime activo:

```text
php8.dll
php_curl.dll
libcrypto-3-x64.dll
libssl-3-x64.dll
brotlidec.dll
brotlicommon.dll
```

Conclusión: **no se puede renombrar ni reemplazar `php84` con PHP-CGI activo**. Hay que detener Herd, que a su vez detiene PHP-CGI. Nginx no bloquea las DLL de PHP, pero Herd lo administra y puede reiniciarlo.

Los PIDs cambian; el preflight debe capturarlos de nuevo.

## 4. Backup requerido

El backup debe incluir:

```text
C:\Users\desoft\Backups\Herd\fase-0.4\<timestamp>\
  php84\                         copia completa del runtime
  php.ini                        copia de restauración rápida
  config\php.json
  config\config.json
  config\valet-config.json
  config\nginx.conf
  config\cacert.pem
  manifest-runtime-before.csv
  hashes-config-before.txt
```

Comando previsto, **no ejecutado en esta fase**:

```powershell
$stamp   = Get-Date -Format 'yyyyMMdd-HHmmss'
$root    = 'C:\Users\desoft\Backups\Herd\fase-0.4'
$backup  = Join-Path $root $stamp
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'
$config  = 'C:\Users\desoft\.config\herd\config'

New-Item -ItemType Directory -Path "$backup\config" -Force | Out-Null
robocopy $runtime "$backup\php84" /E /COPY:DAT /DCOPY:DAT /R:1 /W:1
if ($LASTEXITCODE -ge 8) { throw "Backup falló: $LASTEXITCODE" }

Copy-Item -LiteralPath "$runtime\php.ini" -Destination "$backup\php.ini" -Force
Copy-Item -LiteralPath "$config\php.json" -Destination "$backup\config\php.json" -Force
Copy-Item -LiteralPath "$config\config.json" -Destination "$backup\config\config.json" -Force
Copy-Item -LiteralPath "$config\valet\config.json" -Destination "$backup\config\valet-config.json" -Force
Copy-Item -LiteralPath "$config\nginx\nginx.conf" -Destination "$backup\config\nginx.conf" -Force
Copy-Item -LiteralPath "$config\php\cacert.pem" -Destination "$backup\config\cacert.pem" -Force
```

Generar manifiesto:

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

## 5. Ensayo en seco requerido

El ensayo debe hacerse sobre una copia temporal, nunca sobre el runtime activo:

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

Criterios del ensayo:

- El renombrado funciona.
- La restauración conserva los hashes del manifiesto.
- `php.json` se restaura sin corrupción.
- No se toca el CLI efectivo, PATH ni Composer.
- No se inicia Herd contra la carpeta temporal.
- El ensayo se completa dentro del RTO de 15 minutos.

Estado: **PENDIENTE**. No se ejecutó.

## 6. Procedimiento de rollback

### R1 — Declarar el disparador y detener Herd

Cerrar Herd desde la bandeja o usar:

```powershell
& 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat' stop
```

Verificar que no queden procesos:

```powershell
Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe' OR Name='nginx.exe'" |
  Select-Object ProcessId,ParentProcessId,Name,CommandLine
```

Si Herd vuelve a iniciar solo, cerrarlo de nuevo. No continuar con PHP-CGI activo.

### R2 — Apartar el runtime fallido

```powershell
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'
$stamp   = Get-Date -Format 'yyyyMMdd-HHmmss'
$failed  = "$runtime.failed-s0-$stamp"

Rename-Item -LiteralPath $runtime -NewName (Split-Path $failed -Leaf)
```

No borrar `$failed`; se conserva para análisis.

### R3 — Restaurar el runtime anterior

Si existe el runtime apartado antes de S0-B:

```powershell
$old = "$runtime.pre-s0-<timestamp>"
Rename-Item -LiteralPath $old -NewName 'php84'
```

Si no existe, restaurar desde el backup:

```powershell
robocopy "$backup\php84" $runtime /E /COPY:DAT /DCOPY:DAT /R:1 /W:1
if ($LASTEXITCODE -ge 8) { throw "Restauración falló: $LASTEXITCODE" }
```

### R4 — Restaurar metadata

```powershell
Copy-Item -LiteralPath "$backup\config\php.json" `
  -Destination 'C:\Users\desoft\.config\herd\config\php.json' -Force
```

Restaurar `config.json` solo si S0-B lo modificó. El plan actual no lo modifica.

### R5 — Restaurar `php.ini`

```powershell
Copy-Item -LiteralPath "$backup\php.ini" `
  -Destination "$runtime\php.ini" -Force
```

Herd puede regenerar `php.ini` al iniciar. Si ocurre, comparar directivas efectivas contra la línea base; no exigir un hash idéntico si el contenido funcional es equivalente.

### R6 — Iniciar y verificar

```powershell
& 'C:\Program Files\Herd\Herd.exe'
```

Esperar el arranque y verificar:

```powershell
& "$runtime\php-cgi.exe" -v
& "$runtime\php-cgi.exe" -m
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$runtime\php-cgi.exe", `
  "$runtime\php8.dll", `
  "$runtime\brotlidec.dll", `
  "$runtime\brotlicommon.dll"

curl.exe -sS -o NUL -D - --max-time 10 http://127.0.0.1/
curl.exe -sS -o NUL -D - --max-time 10 -H "Host: database.herd.test" http://127.0.0.1/
```

Esperado tras rollback:

- `php-cgi -v` → 8.4.23.
- Hashes iguales a la línea base.
- `redis`, `mongodb`, `herd`, `curl`, `openssl`, OPcache presentes.
- Puerto 80, 9001 y 9084 escuchando.
- `http://127.0.0.1/` → 404 con `X-Powered-By: PHP/8.4.23`.
- `database.herd.test` → 200 con `X-Powered-By: PHP/8.4.23`.
- Sin errores nuevos en `main.log` ni en `nginx-error.log`.
- CLI, PATH y Composer sin cambios.

### R7 — Cerrar el incidente

- Documentar causa, hora, disparador y evidencia.
- Conservar `$failed` y el backup.
- No reintentar S0-B sin nueva autorización.
- Si el rollback falla, escalar y no seguir modificando el runtime.

## 7. Disparadores de rollback

1. `php-cgi.exe` no inicia o el puerto 9084 no escucha.
2. Nginx devuelve 502/500 o la ruta Adminer deja de responder 200.
3. `php-cgi -v` no reporta 8.4.27.
4. Hashes de `php-cgi.exe`, `php8.dll`, `brotlidec.dll` o `brotlicommon.dll` no coinciden con el paquete oficial.
5. Brotli no acredita 1.2.1.
6. Faltan `redis`, `mongodb`, `herd`, `curl`, `openssl` u OPcache.
7. `php.ini` pierde CA, `extension_dir`, extensiones u OPcache.
8. Herd reemplaza el runtime o revierte `php.json` a 8.4.23.
9. Herd no puede leer `php.json`.
10. Cualquier error no explicado en Herd o Nginx.

No intentar corregir un fallo con `herd php:update 8.4`: instala Brotli 1.2.0.

## 8. Riesgos operativos del rollback

| Riesgo | Mitigación |
|---|---|
| Herd reinicia PHP-CGI al detectar el cambio | Detener Herd primero y verificar procesos |
| Herd regenera `php.ini` al iniciar | Comparar directivas efectivas, no solo hash |
| Herd copia binarios/config al iniciar | No ejecutar actualización de Herd durante S0-B |
| El runtime fallido queda bloqueado | Renombrar solo después de detener todos los `php-cgi.exe` |
| `php.json` revierte a 8.4.23 | Restaurar desde backup y tratar como fallo |
| Rollback no probado | Ensayo en seco obligatorio antes de la ventana |

## 9. Conclusión

El rollback está **bien diseñado pero no validado operativamente**. La ruta, el tamaño, los hashes, los bloqueos de proceso y el destino fuera del web root están confirmados. Faltan el backup real, el manifiesto, el ensayo en seco y la medición del RTO.

**G2 sigue PENDING.**
