# Fase 0.4.1 — Integridad y regeneración de `php.ini`

- Fecha: 2026-11-11
- Estado: **verificación de solo lectura.**
- Resultado: **no se encontró contenido desconocido en `php.ini`.** El archivo es la plantilla oficial `php.ini-development` con ajustes identificables de Herd. Herd lo reescribió durante el arranque, pero no se detectó una alteración maliciosa.
- Este documento no autoriza editar `php.ini` ni ejecutar S0-B.

## 1. Archivo analizado

| Dato | Valor |
|---|---|
| Ruta | `C:\Users\desoft\.config\herd\bin\php84\php.ini` |
| Tamaño | 71.294 bytes |
| SHA-256 | `ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C` |
| `CreationTime` | 2026-07-16 10:41:07 |
| `LastWriteTime` | 2026-11-11 07:35:58 |
| `LastAccessTime` | 2026-11-11 08:02:23 |
| Cargado por PHP web | Sí; `Loaded Configuration File` apunta a esta ruta |

El `LastWriteTime` coincide con el arranque de Herd registrado en `main.log` a las `2026-11-11 07:35:58`. Los binarios y DLL del runtime conservan sus fechas del `2026-07-16`; solo `php.ini` cambió de mtime en ese arranque.

## 2. Plantillas oficiales de comparación

Se extrajeron las plantillas del ZIP oficial `8.4.27-1`:

| Archivo | Tamaño | SHA-256 |
|---|---:|---|
| `php.ini-development` | 70.762 | `0A2EA0A1C9884420A3E355896F3E8091D4A1C8E026444B48C9DADFF33A7E8A4F` |
| `php.ini-production` | 70.898 | `629FAC23DD3A96E2D57462DC75B299B18323C52C86FA3C6C40AFE2DC9D9FD14B` |

El paquete de Herd contiene plantillas idénticas a las oficiales para ambos archivos.

`php.ini` actual **no** coincide con `php.ini-production`; coincide con `php.ini-development` más los ajustes de Herd. La diferencia de tamaño es de 532 bytes sobre la plantilla de desarrollo.

## 3. Diferencias exactas

La comparación con `php.ini-development` muestra únicamente estos grupos de cambios:

| # | Directiva / bloque | Valor actual | Origen |
|---|---|---|---|
| 1 | `variables_order` | `"EGPCS"` | Herd |
| 2 | `auto_prepend_file` | `C:\Program Files\Herd\...\valet\dump-loader.php` | Herd |
| 3 | `extension_dir` | `"ext"` | Herd |
| 4 | Extensiones base | `bz2`, `curl`, `ffi`, `fileinfo`, `gd`, `gmp`, `intl`, `mbstring`, `exif`, `mysqli`, `openssl`, `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`, `pgsql`, `shmop`, `soap`, `sockets`, `sodium`, `sqlite3`, `zip` | Herd |
| 5 | `zend_extension` | `opcache` | Herd |
| 6 | `opcache.enable` | `1` | Herd |
| 7 | `curl.cainfo` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` | Herd |
| 8 | `openssl.cafile` | `C:\Users\desoft\.config\herd\config\php\cacert.pem` | Herd |
| 9 | `[Herd]` Redis | `php_redis-8.4.dll` | Herd |
| 10 | `[Herd]` MongoDB | `php_mongodb-8.4.dll` | Herd |
| 11 | `[Herd]` Herd | `php_herd-8.4.dll` | Herd |

No aparecen `include`, `auto_append_file`, tareas programadas, extensiones externas no documentadas ni rutas fuera de Herd.

### Directivas que provienen de la plantilla de desarrollo

Estas directivas **no** son cambios de Herd; ya están así en `php.ini-development`:

- `display_errors = On`
- `display_startup_errors = On`
- `expose_php = On`
- `error_reporting = E_ALL`
- `zend.exception_ignore_args = Off`
- `zend.exception_string_param_max_len = 15`
- `zend.assertions = 1`
- `mysqlnd.collect_memory_statistics = On`
- `memory_limit = 128M`

Esto implica que el entorno web de Herd muestra errores y expone `X-Powered-By`. Es aceptable para desarrollo local, pero no para producción. No es una alteración de S0-B: es la configuración base de Herd.

## 4. Por qué Herd reescribe `php.ini`

La lógica interna de Herd contiene cadenas y métodos que explican el comportamiento observado:

- `php.ini-development`
- `php.ini-production`
- `copyIfNewer`
- `php-debug.ini`
- `Error backing up php.ini:`
- `Error restoring php.ini:`
- `backupConfigurationIfUpdating`
- `restoreConfigurationIfUpdating`
- `removeUnnecessaryIniFiles`
- `[PHP Version] Error deleting ini files:`

Interpretación:

1. Herd genera `php.ini` a partir de `php.ini-development` y aplica sus ajustes (extensiones, CA, OPcache, `[Herd]`).
2. En actualizaciones de versión puede respaldar y restaurar configuración.
3. Puede eliminar archivos `.ini` innecesarios durante una actualización.
4. El `LastWriteTime` de `php.ini` cambia en cada arranque, aunque los binarios no cambien.

No se localizó un backup de `php.ini` en `.config\herd` ni en `AppData\Roaming\Herd`. Esto es compatible con que el backup se cree solo durante una actualización y se elimine tras restaurar. No se ejecutó una actualización para probarlo.

## 5. Reproducción

Comparar contra la plantilla oficial de desarrollo:

```powershell
$official = 'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-check\php.ini-development'
$current  = 'C:\Users\desoft\.config\herd\bin\php84\php.ini'

git diff --no-index --unified=3 -- $official $current
```

Comparar hashes:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath `
  $current, `
  $official, `
  'C:\Users\desoft\AppData\Local\Temp\opencode\php-8.4.27-1-check\php.ini-production'
```

Comprobar directivas efectivas:

```powershell
& 'C:\Users\desoft\.config\herd\bin\php84\php-cgi.exe' -i |
  Select-String -Pattern `
    'Loaded Configuration File|extension_dir|openssl\.cafile|curl\.cainfo|opcache\.enable|expose_php|display_errors|memory_limit'
```

## 6. Conclusión de integridad

- **No hay evidencia de contenido desconocido o malicioso en `php.ini`.**
- **Herd reescribe el archivo** y su contenido es reproducible desde la plantilla oficial de desarrollo.
- **No hay personalizaciones manuales actuales** más allá de los ajustes de Herd.
- **No se puede garantizar** que Herd preserve ediciones manuales futuras; si se necesitan, deben respaldarse y verificarse por directivas.
- **S0-B no necesita editar `php.ini`.** Debe conservarlo y comprobar que las directivas efectivas siguen presentes después del reemplazo.

## 7. Consecuencias para S0-B

1. Copiar `php.ini` actual al runtime nuevo es correcto, pero no suficiente: Herd puede regenerarlo al iniciar.
2. La aceptación debe comparar directivas efectivas, no solo el hash.
3. Si Herd regenera el archivo, debe hacerlo con el mismo contenido funcional; si cambia valores, es un disparador de rollback.
4. No se debe aprovechar S0-B para cambiar `display_errors`, `expose_php` o `memory_limit`; eso requiere una fase separada.
5. Cualquier backup debe incluir `php.ini` y su hash, aunque se espere que Herd lo regenere.

## 8. Riesgo residual

| Riesgo | Nivel | Nota |
|---|---|---|
| Herd regenera `php.ini` y pierde una edición manual futura | Medio | No hay ediciones manuales actuales; documentar cualquier edición futura |
| `display_errors=On` y `expose_php=On` en el entorno web | Medio | Configuración de desarrollo; no introducida por S0-B |
| Backups de `php.ini` no localizados | Bajo | Pueden crearse solo durante una actualización; no se ejecutó ninguna |
| Contenido de Herd no auditable al 100% | Bajo-medio | Se verificó el resultado, no todo el código de Herd |
