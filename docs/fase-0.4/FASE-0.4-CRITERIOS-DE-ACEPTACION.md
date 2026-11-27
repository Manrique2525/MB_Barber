# Fase 0.4 — Criterios de aceptación de S0

- Fecha: 2026-11-11
- Estado: **criterios definidos; no evaluados porque S0 no se ejecutó.**
- Objetivo: declarar S0 aceptado solo si el PHP web queda en 8.4.27 con Brotli 1.2.1 y sin cambios fuera de alcance.
- Regla: un solo criterio obligatorio fallido impide la aceptación y activa rollback.

## 1. Principios

1. La aceptación se basa en evidencia reproducible, no en impresiones.
2. `php -v` no acredita Brotli 1.2.1.
3. Los hashes se comparan contra el ZIP oficial `8.4.27-1`.
4. El SBOM debe declarar `brotli@1.2.1`.
5. Las extensiones Herd y el `php.ini` deben seguir funcionando.
6. El CLI efectivo, PATH y Composer no deben cambiar.
7. Si Herd regenera `php.ini`, se comparan directivas efectivas, no solo el hash.

## 2. Criterios obligatorios

| # | Criterio | Evidencia | Resultado |
|---|---|---|---|
| C1 | El ZIP oficial tiene SHA-256 `DBAE154A0A89791F36C3D48E68BAE797878333E7D6CB5721E74617DE59B63AB7` | `Get-FileHash` | |
| C2 | El SBOM oficial declara `brotli@1.2.1` y no `brotli@1.2.0` | `Select-String` en `php.cdx.json` | |
| C3 | `brotlidec.dll` instalado coincide con `3FF248840797380F91573C26F072B1173DE3AC29BC2565C96B73C68C8D9D386F` | `Get-FileHash` | |
| C4 | `brotlicommon.dll` instalado coincide con `F9B7155A0A965FE6E07AA32034329F25ABDFCD420F61ACB2361609794665293F` | `Get-FileHash` | |
| C5 | `php-cgi.exe` instalado coincide con `2ABF2039D2327D8F564CD29735E02F64DFDE8B44645E1EB888F4054D0C96B393` | `Get-FileHash` | |
| C6 | `php8.dll` instalado coincide con `D3AB8A382818C1D937E8D88464BDA8C031AA73179AE092BA8A660F1C8FF87661` | `Get-FileHash` | |
| C7 | `php-cgi -v` reporta PHP 8.4.27, CGI-FCGI, NTS, VC++ 2022 x64 | Salida de `php-cgi.exe -v` | |
| C8 | `php-cgi` carga `C:\Users\desoft\.config\herd\bin\php84\php.ini` | `php-cgi -i` | |
| C9 | `php.ini` conserva CA, `extension_dir`, extensiones y OPcache | Directivas efectivas | |
| C10 | Cargan `redis`, `mongodb`, `herd`, `curl`, `openssl`, `mbstring`, `pdo_mysql`, `zip` y OPcache | `php-cgi -m` | |
| C11 | `openssl.cafile` y `curl.cainfo` apuntan a `C:\Users\desoft\.config\herd\config\php\cacert.pem` | `php-cgi -i` | |
| C12 | OPcache está habilitado para web y deshabilitado para CLI | `opcache.enable=1`, `opcache.enable_cli=0` | |
| C13 | Nginx/PHP-CGI responden HTTP 200 | `Invoke-WebRequest http://localhost` | |
| C14 | `herd php:list --json` muestra 8.4 instalado y global; `updateAvailable` es `false` | Salida JSON | |
| C15 | `php.json` refleja 8.4.27/27 o Herd lo actualizó correctamente | `Get-Content php.json` | |
| C16 | El CLI efectivo sigue en 8.4.23 y `where php` no cambió | `where.exe php`, `php -v` | |
| C17 | PATH de usuario/máquina y Composer no cambiaron | Captura antes/después | |
| C18 | No hay errores nuevos en el log de Herd/Nginx | `main.log`, logs de Nginx | |
| C19 | El backup y el manifiesto siguen disponibles | `manifest-runtime-before.csv` | |
| C20 | El rollback está documentado y fue ensayado en seco | `FASE-0.4-BACKUP-Y-ROLLBACK.md` | |

## 3. Verificación del runtime

```powershell
$runtime = 'C:\Users\desoft\.config\herd\bin\php84'

& "$runtime\php-cgi.exe" -v
& "$runtime\php-cgi.exe" -m
& "$runtime\php-cgi.exe" -i |
  Select-String -Pattern `
    'Loaded Configuration File|Configuration File \(php.ini\) Path|BROTLI|brotli|extension_dir|openssl\.cafile|curl\.cainfo|opcache\.enable|expose_php|display_errors|memory_limit'
```

Comprobaciones esperadas:

- `PHP 8.4.27 (cgi-fcgi) ... (NTS Visual C++ 2022 x64)`.
- `Loaded Configuration File` = ruta de `php84\php.ini`.
- `BROTLI` presente bajo zlib, sin usarlo como única prueba.
- Extensiones Herd presentes.
- CA y OPcache con los valores de la línea base.

## 4. Verificación de Brotli

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath `
  "$runtime\php-cgi.exe", `
  "$runtime\php8.dll", `
  "$runtime\brotlidec.dll", `
  "$runtime\brotlicommon.dll"

Select-String -LiteralPath `
  'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-check\php.cdx.json' `
  -Pattern 'brotli@1\.2\.[01]'
```

Debe aparecer `brotli@1.2.1` y ningún `brotli@1.2.0` en el SBOM del paquete oficial. Los hashes deben coincidir con la tabla de C3–C6.

## 5. Verificación de `php.ini`

Comparar contra la línea base de `FASE-0.4-PREFLIGHT.md`:

```powershell
$ini = 'C:\Users\desoft\.config\herd\bin\php84\php.ini'

Select-String -LiteralPath $ini -Pattern `
  '^(extension_dir|extension\s*=|zend_extension|openssl\.cafile|curl\.cainfo|opcache\.enable|opcache\.enable_cli|expose_php|display_errors|memory_limit)\s*=?'
```

Criterios:

- `extension_dir = "ext"`.
- Extensiones base y Herd presentes.
- `openssl.cafile` y `curl.cainfo` con la ruta de `cacert.pem`.
- `opcache.enable=1`.
- `opcache.enable_cli=0`.
- `expose_php=On`, `display_errors=On`, `memory_limit=128M` sin cambios.
- Si Herd regeneró el archivo, las directivas efectivas deben ser equivalentes; un cambio de comentarios o espacios no invalida por sí solo, pero un cambio de valor sí.

## 6. Verificación de Herd y HTTP

```powershell
$herd = 'C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\herd.bat'

& $herd php:list --json
Get-Content -LiteralPath 'C:\Users\desoft\.config\herd\config\php.json'
Get-Content -LiteralPath 'C:\Users\desoft\AppData\Roaming\Herd\logs\main.log' -Tail 100

(Invoke-WebRequest -Uri 'http://localhost' -UseBasicParsing -TimeoutSec 10).StatusCode
```

Esperado:

- 8.4 instalado y global.
- `updateAvailable: false`. Si es `true`, no ejecutar `php:update`; investigar metadata y considerar rollback.
- `php.json` con 8.4.27/27, salvo que Herd lo haya corregido por su cuenta con el mismo valor.
- HTTP 200.
- Sin errores de arranque de PHP-CGI ni de Nginx.

## 7. Verificación de alcance

```powershell
where.exe php
php -v
& 'C:\Users\User\.config\herd\bin\php84\php.exe' -v
& 'C:\composer\composer.bat' --version
```

Esperado:

- `where php` conserva el orden y las rutas previas.
- El CLI efectivo sigue en 8.4.23.
- Composer sigue en 2.10.2 y no se actualizó.
- PATH de usuario/máquina sin cambios.

Si cualquiera de estos cambió, S0-B falló por violación de alcance.

## 8. Fallos que obligan a rollback

- C1–C6 falla.
- `php-cgi` no inicia.
- Faltan extensiones o CA.
- `php.ini` pierde directivas.
- HTTP no responde 200.
- Herd no lee `php.json`.
- Herd reemplaza el runtime o reinstala Brotli 1.2.0.
- El CLI efectivo, PATH o Composer cambian.
- Cualquier error no explicado.

## 9. Aceptación

Marcar una opción:

- [ ] **ACEPTADO:** C1–C20 cumplen; evidencia adjunta.
- [ ] **ACEPTADO CON OBSERVACIONES:** solo fallos menores documentados que no afectan seguridad ni alcance.
- [ ] **RECHAZADO:** fallo obligatorio; rollback ejecutado.

| Rol | Nombre | Fecha | Firma / registro |
|---|---|---|---|
| Responsable técnico | | | |
| Aprobador | | | |
| Observador | | | |

Periodo de observación posterior: 7 días. No borrar el backup antes de que termine.
