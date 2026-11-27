# Fase 0.4.9 - Composer

## 1. Resultado

Composer `2.11.2` quedó instalado de forma aislada y ejecutándose con PHP `8.5.12`, sin usar el Composer global `2.10.2` ni el PHP de Herd.

| Dato | Valor |
|---|---|
| Versión | `2.11.2` |
| Fecha de release | `2026-11-10 10:09:37` |
| Ruta | `C:\Users\desoft\Tools\Composer\2.11.2\composer.phar` |
| `COMPOSER_HOME` | `C:\Users\desoft\Tools\Composer\home` |
| Caché | `C:\Users\desoft\Tools\Composer\cache` |
| PHP | `8.5.12` |
| SHA-256 | `dd158c0afd41d15fac89e1b4e47b5d42911fe316c3687cd5edac98319b25d028` |
| Wrapper | `C:\Users\desoft\Tools\bin\composer85.ps1` |

## 2. Origen y verificación

- Descarga: `https://getcomposer.org/download/2.11.2/composer.phar`.
- SHA oficial: `https://getcomposer.org/download/2.11.2/composer.phar.sha256sum`.
- El SHA del archivo descargado coincide exactamente con el oficial.
- `composer --version` confirma `Composer version 2.11.2 2026-11-10 10:09:37`.
- `composer --version` confirma que el PHP usado es `C:\Users\desoft\Tools\PHP\8.5.12\php.exe`.
- `2.11.1` queda excluida por la restricción de la fase.
- Composer LTS `2.2.32` no se usó; su soporte crítico termina el `2026-12-31`.

## 3. Aislamiento

Se definieron rutas propias:

- `COMPOSER_HOME=C:\Users\desoft\Tools\Composer\home`
- `COMPOSER_CACHE_DIR=C:\Users\desoft\Tools\Composer\cache`

No se copió `auth.json`, `config.json` ni credenciales del Composer global. Solo se copiaron las claves públicas de verificación:

- `keys.tags.pub`
- `keys.dev.pub`

Origen: `C:\Users\desoft\AppData\Roaming\Composer`. Los archivos de origen no se modificaron.

Hashes locales:

| Archivo | SHA-256 |
|---|---|
| `keys.tags.pub` | `a0532abb92d4a1fedf269c4e0ad08d6a2a49f958e9806ff479e24d405a59ce3e` |
| `keys.dev.pub` | `ecc0e2e370ed3b76d21b50a96bf80095a60aa2a763c3bbdee28f3a07b6ff55b3` |

## 4. Diagnóstico

`composer diagnose` terminó correctamente:

```text
Checking pubkeys: OK
Tags Public Key Fingerprint: 57815BA2 7E54DC31 7ECC7CC5 573090D0 87719BA6 8F3BB723 4E5D42D0 84A14642
Dev Public Key Fingerprint: 4AC45767 E5EC2265 2F0C1167 CBBB8A2B 0C708369 153E328C AD90147D AFE50952
Checking Composer version: OK
Composer version: 2.11.2
Checking Composer and its dependencies for vulnerabilities: OK
PHP version: 8.5.12
PHP binary path: C:\Users\desoft\Tools\PHP\8.5.12\php.exe
OpenSSL version: OpenSSL 3.5.9 29 Sep 2026
curl version: 8.23.0 ... ssl OpenSSL/3.5.9
zip: extension present, unzip not available, 7-Zip present (7z)
Checking platform settings: OK
Checking git settings: OK git version 2.52.0
Checking http connectivity to packagist: OK
Checking https connectivity to packagist: OK
Checking github.com rate limit: OK
Checking disk free space: OK
```

Notas:

- `unzip` no está instalado; Composer usa `ZipArchive` y 7-Zip. La instalación de prueba funcionó.
- `svn` no está instalado; no es necesario para este stack.
- La conectividad HTTPS a Packagist tuvo un timeout transitorio en una ejecución y luego quedó OK.
- Composer escribe parte de su progreso en stderr; PowerShell puede mostrarlo como `NativeCommandError`. No implica fallo si el comando y el código de salida son correctos.
- No se usó `self-update` ni se modificó el Composer global.

## 5. Prueba de instalación y autoload

Se creó un proyecto temporal en `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\composer-smoke` y se ejecutó:

```powershell
composer require 'psr/log:^3.0' --no-interaction --no-progress
```

Resultado:

- `psr/log` `3.0.2` instalado.
- `composer.lock` generado.
- `vendor/autoload.php` generado.
- `Psr\Log\NullLogger` cargado correctamente.
- `composer validate` válido con advertencia de licencia ausente en el proyecto temporal.
- `composer check-platform-reqs` confirmó PHP `8.5.12` como success para ese proyecto.

También se detectó y corrigió un problema del wrapper `.cmd`: `%*` interpretaba `^` y convertía `^3.0` en `3.0`. Por eso los wrappers oficiales son `.ps1`; los `.cmd` se eliminaron.

## 6. Compatibilidad con Laravel 13

Se creó un proyecto temporal en `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\laravel-smoke` con:

```json
{
  "require": {
    "php": "^8.3",
    "laravel/framework": "^13.0"
  }
}
```

Se ejecutó:

```powershell
composer update --dry-run --no-interaction --no-progress
```

Resultado:

- `74` paquetes resueltos.
- `laravel/framework v13.42.0`.
- `symfony/* v8.1.*`.
- `guzzlehttp/guzzle v8.5.0`.
- Sin conflictos de plataforma con PHP `8.5.12`.
- No se instaló nada en el workspace.
- No se escribió `composer.lock` por ser `--dry-run`.

`composer check-platform-reqs` no se pudo usar en ese proyecto temporal porque no había lockfile/vendor instalado; no es un fallo de compatibilidad. La resolución dry-run sí validó la plataforma.

## 7. Wrapper oficial

`C:\Users\desoft\Tools\bin\composer85.ps1`:

- Establece `PHPRC` y `OPENSSL_CONF` locales.
- Establece `COMPOSER_HOME` y `COMPOSER_CACHE_DIR` locales.
- Ejecuta el PHAR con el PHP independiente.
- Restaura las variables al terminar.
- No modifica PATH ni variables persistentes.

Uso:

```powershell
& 'C:\Users\desoft\Tools\bin\composer85.ps1' --version
& 'C:\Users\desoft\Tools\bin\composer85.ps1' diagnose
& 'C:\Users\desoft\Tools\bin\composer85.ps1' install
```

## 8. Pruebas ejecutadas

```powershell
& 'C:\Users\desoft\Tools\bin\composer85.ps1' --version
& 'C:\Users\desoft\Tools\bin\composer85.ps1' about
& 'C:\Users\desoft\Tools\bin\composer85.ps1' diagnose
& 'C:\Users\desoft\Tools\bin\composer85.ps1' validate --no-check-publish
& 'C:\Users\desoft\Tools\bin\composer85.ps1' require 'psr/log:^3.0'
& 'C:\Users\desoft\Tools\bin\composer85.ps1' update --dry-run
```

## 9. Evidencia

En `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.9\evidence`:

- `composer-version.txt`
- `composer-about.txt`
- `composer-diagnose.txt`
- `composer-autoload.txt`
- `laravel13-dry-run.txt`
- `hashes.json`
- `isolation-check.json`

## 10. Condiciones

- Composer debe invocarse con el wrapper `.ps1` o con la ruta absoluta al PHP independiente.
- No se agregó Composer al PATH.
- No se configuró autenticación de Packagist ni GitHub; no hay credenciales involucradas.
- No se instaló Laravel ni dependencias del proyecto MB Barber.
- El `auth.json` global no se copió al entorno aislado.
