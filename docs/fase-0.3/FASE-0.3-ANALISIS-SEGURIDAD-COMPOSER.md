# Fase 0.3 — Análisis de seguridad de Composer

- Fecha de auditoría: 2026-11-10
- Alcance: PHAR de Composer en `C:\composer`, `C:\php` y perfiles Herd `desoft` y `User`.
- Método: ejecución de `--version`, inspección de `vendor/composer/installed.json` dentro de los PHAR y contraste con releases/advisories oficiales.
- Estado: auditoría completada. No se ejecutó `self-update`, no se modificó ningún PHAR, `composer.lock` ni `auth.json`.

## 1. Inventario

| Ruta | Versión | SHA-256 | `symfony/filesystem` interno | Uso |
|---|---:|---|---:|---|
| `C:\composer\composer.phar` | 2.10.2 | `5EE7125F8A30A34D246CEFDC0BC85B8A783B28F2AEC968994118512350D28027` | 5.4.45 | `composer` efectivo |
| `C:\php\composer.phar` | 2.10.2 | Igual | 5.4.45 | Duplicado |
| `C:\Users\desoft\.config\herd\bin\composer.phar` | 2.10.1 | `345B9C6A98DA5C30DCBD4B0D99FC8710BF0AE98A3898EEA18F7B2AD9DEC93F06` | 5.4.45 | `herd composer` de `desoft` |
| `C:\Users\User\.config\herd\bin\composer.phar` | 2.10.1 | No calculado | No inspeccionado | Herd del perfil `User`; tratar como afectado |

Comandos efectivos:

```text
composer --version
Composer version 2.10.2 2026-07-01 11:24:45
PHP version 8.4.23 (C:\Users\User\.config\herd\bin\php84\php.exe)
```

`composer.bat` de `C:\composer` ejecuta `php "%~dp0composer.phar" %*`; por tanto, el PHAR 2.10.2 corre bajo el PHP efectivo 8.4.23.

## 2. Última versión y cambio de decisión

Al 2026-11-10, la última estable es **Composer 2.11.2**. Disponibilidad verificada en fuentes oficiales:

- `https://getcomposer.org/download/` muestra “Latest: v2.11.2” y el SHA-256 `dd158c0...`.
- `https://getcomposer.org/changelog/2.11.2` indica “released 2026-11-11”.
- La tabla de descargas oficial muestra 2.11.2 con fecha 2026-11-10.
- GitHub muestra la release 2.11.2 publicada el 10 de noviembre.

La diferencia de fecha entre el changelog y la tabla se explica por zona horaria o por el momento de publicación; no impide considerarla disponible. Antes de instalar hay que verificar el hash y la firma `.asc`.

- SHA-256 del PHAR: `dd158c0afd41d15fac89e1b4e47b5d42911fe316c3687cd5edac98319b25d028`
- Requiere PHP >= 7.2.5.
- Corrige las vulnerabilidades introducidas/presentes en 2.11.1 y actualiza el `symfony/filesystem` incluido.

Esto reemplaza la conclusión previa de Etapa 4.1, que indicaba que no existía una versión fija de Composer. **No se debe instalar 2.11.1**; la versión objetivo es 2.11.2.

## 3. Advisories relevantes

### 3.1 `symfony/filesystem`

| Campo | Detalle |
|---|---|
| Advisory | `GHSA-6prc-h956-hxjq` |
| Paquete | `symfony/filesystem` |
| Afectados | >=5.4.0, <5.4.56; >=6.0, <6.4.50; >=7.0, <7.4.23; >=8.0, <8.1.11 |
| Corregido | 5.4.56, 6.4.50, 7.4.23, 8.1.11 |
| Impacto | `Path` trata cualquier prefijo antes de `://` como raíz; `..` no se resuelve y se puede escapar del directorio base. |
| Versión en Composer 2.10.2 | 5.4.45, afectada |
| Versión en Composer 2.11.1 | 5.4.54, afectada |
| Versión en Composer 2.11.2 | Actualizada a una versión corregida según el release oficial; no se verificó el número exacto localmente |

Riesgo práctico: el PHAR de Composer puede procesar rutas y archivos provenientes de paquetes, `composer.lock` o `vendor/composer/installed.json`. Un proyecto o lock malicioso podría aprovechar la lógica de rutas durante la instalación/extracción.

### 3.2 Vulnerabilidades corregidas en Composer 2.11.2

| Advisory / cambio | Impacto | Corregido en |
|---|---|---|
| `GHSA-jhfp-4ppm-crmm` | Ejecución arbitraria de comandos mediante `prevent_url_access_callable` cargado desde `composer.lock` / `installed.json` | 2.11.2 |
| `GHSA-w6hj-6587-3jh5` | Archivos ZIP maliciosos pueden escribir fuera del directorio del paquete mediante entradas symlink cuando se usa `ZipArchive` | 2.11.2 |
| `GHSA-x82q-x274-r6pq` | Credenciales HTTP inline de repositorios enviadas a mirrors de dist en otros hosts | 2.11.2 |
| Redirecciones | `Authorization` y `Cookie` de opciones de request se reenviaban a otro origen | 2.11.2 |
| `auth.json` / `COMPOSER_AUTH` | Configuración no-auth leída desde `auth.json` del proyecto y `COMPOSER_AUTH`; `home` leído desde `composer.json` | 2.11.2 |
| `prevent_ip_access_callable` | IPs bloqueadas se rechazaban después de enviar la petición y no se detenían descargas en vuelo | 2.11.2 |

### 3.3 Advisories adicionales de 2.10.2

Etapa 4.1 identificó que 2.10.2 también está por debajo de parches asociados a:

- `GHSA-rvx4-ffvw-m9q3` (Perforce)
- `GHSA-c968-33g3-wh7p`
- `GHSA-fm2w-xgf2-f9fh`

No se repiten aquí sus detalles técnicos porque la remediación es la misma: reemplazar 2.10.2 por 2.11.2.

## 4. Evaluación de riesgo

| Hallazgo | Probabilidad | Impacto | Riesgo |
|---|---|---|---|
| Composer 2.10.2 con `symfony/filesystem` 5.4.45 | Media si se instalan paquetes/locks no confiables | Alto | Alto |
| Composer 2.10.1 en Herd `desoft`/`User` | Media | Alto | Alto |
| Composer 2.11.1 con `symfony/filesystem` 5.4.54 | Media | Alto | Alto |
| Composer 2.11.2 | Baja | — | Aceptable |
| PHAR ejecutado con PHP 8.4.23 vulnerable | Alta | Crítico | Crítico (por PHP, no por Composer) |
| `auth.json`/tokens expuestos | No evaluado; no se leyeron | Alto | Revisar aparte |

El riesgo de Composer no es solo la ejecución del PHAR: también incluye la cadena de suministro. Un `composer.lock` o `installed.json` manipulado puede influir en el comportamiento del propio Composer. Por eso no basta con actualizar las dependencias del proyecto; hay que actualizar la herramienta.

## 5. Recomendaciones

1. Reemplazar los cuatro PHAR por Composer 2.11.2.
2. Verificar el SHA-256 `dd158c0...` y, cuando sea posible, la firma `.asc`.
3. Mantener una sola copia canónica para evitar divergencias:
   - `C:\composer\composer.phar` como instalación global.
   - Herd debe usar el Composer que instala/actualiza Herd; si no se actualiza con Herd, reemplazar su PHAR de forma controlada.
4. No ejecutar `composer self-update` ni `composer update` durante la fase de auditoría.
5. No modificar `composer.lock` del proyecto como parte del fix de herramientas.
6. Ejecutar en el proyecto, cuando exista:

```text
composer validate
composer audit
composer check-platform-reqs
composer diagnose
```

7. Revisar `auth.json` solo para confirmar permisos/ubicación, sin imprimir credenciales.
8. No ejecutar Composer 2.10.x/2.11.1 sobre locks o paquetes no confiables.
9. Si Herd 1.29.0 no actualiza su Composer a 2.11.2, actualizar Herd a 2.1.1 o reemplazar el PHAR de Herd con backup y verificación de hash.

## 6. Validación posterior

```text
composer --version
# Debe mostrar 2.11.2

composer diagnose
# No debe reportar advisories del propio Composer

php -r "echo PHP_VERSION;"
# Debe mostrar 8.5.12 o 8.4.27

composer show symfony/filesystem
# En el proyecto, debe estar en una versión corregida si se usa
```

Para comprobar el PHAR sin depender de la salida de `--version`:

```powershell
php --% -r "$p='phar://C:/composer/composer.phar/vendor/composer/installed.json'; $j=json_decode(file_get_contents($p),true); foreach($j['packages'] as $x){ if($x['name']==='symfony/filesystem'){ echo $x['name'].' '.$x['version'].PHP_EOL; } }"
```

`--%` evita que PowerShell expanda las variables `$p`, `$j` y `$x`.

## 7. Riesgo residual

- El PHAR 2.11.2 sigue siendo una herramienta que descarga y ejecuta código de terceros; la actualización no elimina el riesgo de cadena de suministro.
- Las dependencias del proyecto MB Barber aún no existen; habrá que auditarlas cuando se cree `composer.json`/`composer.lock`.
- Si se conserva el perfil `User` con Composer 2.10.1, el riesgo permanece. Debe actualizarse o retirarse.
- La corrección de Composer no corrige PHP 8.4.23/8.3.33; son remediaciones independientes y ambas obligatorias.
