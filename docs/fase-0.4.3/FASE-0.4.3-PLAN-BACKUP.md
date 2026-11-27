# Fase 0.4.3 — Plan de backup

- Fecha: 2026-11-11
- Estado: **plan preparado; backup NO ejecutado.**
- Resultado: **G1 PREPARADO — PENDIENTE DE EJECUCIÓN.**
- Este documento no crea directorios de backup ni modifica el runtime.

## 1. Objetivo

Definir un backup completo, verificable y restaurable del runtime web, la configuración de Herd/Nginx y las dependencias externas necesarias para volver a PHP 8.4.23 si una eventual S0-B falla.

El backup debe permitir:

1. Restaurar el runtime web sin depender de Herd.
2. Restaurar `php.ini`, metadata y configuración Nginx/FastCGI.
3. Verificar que lo restaurado es idéntico a la línea base.
4. Ejecutar un rollback con RTO ≤ 15 minutos.

## 2. Línea base actual

| Elemento | Valor |
|---|---|
| Runtime | `C:\Users\desoft\.config\herd\bin\php84` |
| PHP | 8.4.23, CGI-FCGI, NTS, x64 |
| Archivos del runtime | 75 |
| Bytes del runtime | 93.702.481 |
| Tamaño lógico | 89,36 MiB |
| Configuración | `C:\Users\desoft\.config\herd\config` |
| Archivos de configuración | 12 |
| Bytes de configuración | 205.776 |
| Tamaño lógico de configuración | 0,2 MiB |
| Espacio libre en C: | 487,12 GB |
| ACL del runtime | SYSTEM, Administradores y `desoft`: FullControl |
| Destino de backup actual | `C:\Users\desoft\Backups` **no existe** |
| Backup previo | **No existe** |

No existen:

```text
C:\Users\desoft\Backups\Herd\fase-0.4
C:\Users\desoft\.config\herd\bin\php84.pre-s0-*
C:\Users\desoft\.config\herd\bin\php84.failed-s0-*
C:\Users\desoft\Backups\Herd\fase-0.4.3\rollback-test
```

## 3. Alcance del backup

### 3.1 Runtime completo

Se debe copiar la carpeta completa:

```text
C:\Users\desoft\.config\herd\bin\php84
```

Incluye, entre otros:

- `php-cgi.exe`
- `php.exe`
- `php-win.exe`
- `php8.dll`
- `php8embed.lib`
- `php8phpdbg.dll`
- `phpdbg.exe`
- `php.ini`
- `brotlidec.dll`
- `brotlicommon.dll`
- `libcrypto-3-x64.dll`
- `libssl-3-x64.dll`
- `libsodium.dll`
- `libsqlite3.dll`
- `libssh2.dll`
- `nghttp2.dll`
- `icudt77.dll`, `icuin77.dll`, `icuio77.dll`, `icuuc77.dll`
- `libpq.dll`, `libsasl.dll`, `libenchant2.dll`
- `glib-2.dll`, `gmodule-2.dll`, `gobject-2.dll`
- `ext\` completo
- `dev\`
- `extras\`
- `lib\`
- `README.md`, `license.txt`, `news.txt`, `snapshot.txt`
- `phar.phar.bat`, `pharcommand.phar`
- `deplister.exe`

No se debe hacer una lista selectiva de DLL. El rollback debe restaurar el árbol completo para evitar dependencias olvidadas.

### 3.2 Configuración de Herd

Se debe copiar la carpeta completa:

```text
C:\Users\desoft\.config\herd\config
```

Incluye:

```text
config.json
integrations.json
migrations.json
php.json
php\cacert.pem
nginx\nginx.conf
nginx\herd.conf
nginx\fastcgi_params
pro\nginx\debug.conf
pro\nginx\adminer.conf
valet\config.json
```

La copia completa evita perder archivos de configuración que Herd pueda regenerar o que no estén identificados en este documento.

### 3.3 Dependencias externas cargadas por PHP

También se deben respaldar, sin modificarlas:

```text
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpredis\php_redis-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpmongodb\php_mongodb-8.4.dll
C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\phpherd\php_herd-8.4.dll
```

Hashes de referencia:

| Archivo | SHA-256 |
|---|---|
| `php_redis-8.4.dll` | `E571ABBB5AB59B1548484DB771E1515B06A8B9214D1768DC0962A358B02A8DC6` |
| `php_mongodb-8.4.dll` | `92EEF458F3614139E7A9D697F8B0AF0E5E3191AD6B35691EB43DF19EE8FCDDC5` |
| `php_herd-8.4.dll` | `B919AFAC7537DBDF1DBB0F9C290A3B34C2D650E3662FEAE45178E55EB6B4B1BB` |

S0-B no las sustituye. Se respaldan para tener una copia de emergencia y para verificar que no cambiaron.

### 3.4 Evidencia de estado

Se deben guardar como evidencia, no como parte restaurable:

- `php-cgi -v`
- `php.exe -v`
- `php -m`
- `curl_version()`
- hashes de archivos críticos
- inventario de archivos
- procesos y PIDs
- puertos 80, 9001 y 9084
- salida HTTP de la ruta raíz y Adminer
- copia del `nginx-error.log` actual
- copia de las últimas líneas de `main.log`

## 4. Destino y nombres

Destino propuesto:

```text
C:\Users\desoft\Backups\Herd\fase-0.4.3\<yyyyMMdd-HHmmss>\
```

Estructura:

```text
<timestamp>\
  runtime-php84\
  config\
  external-deps\
  evidence\
  manifest.sha256
  backup.json
  README.txt
  robocopy-runtime.log
  robocopy-config.log
  robocopy-external-deps.log
```

Reglas:

1. El directorio `<timestamp>` debe ser nuevo y estar vacío.
2. Si ya existe, abortar; no reutilizar ni sobrescribir.
3. No usar `/MIR` ni operaciones que borren contenido del destino.
4. No mezclar el backup con el runtime activo.
5. Mantener el backup fuera de `C:\Users\desoft\.config\herd`.
6. Restringir el acceso al backup al usuario `desoft` y administradores.
7. No publicar el backup en repositorios, nubes públicas ni adjuntos.

## 5. Precondiciones

Antes de crear el backup:

- G0 cerrado con el paquete oficial verificado.
- Autorización escrita para detener Herd y crear el backup.
- Ventana de mantenimiento aprobada.
- `autoUpdate:false` confirmado.
- Sin actualización de Herd en curso.
- Sin actualización de PHP en curso.
- Sin backup previo en el destino.
- Espacio libre suficiente; la línea base usa aproximadamente 90 MiB más configuración y evidencia.
- Usuario con permisos de lectura sobre el runtime y escritura sobre el destino.
- Procedimiento de rollback revisado y disponible.

## 6. Secuencia de ejecución

### 6.1 Captura previa

1. Registrar fecha, operador y referencia de autorización.
2. Ejecutar `Get-FileHash` de los archivos críticos.
3. Inventariar archivos, tamaños y rutas relativas.
4. Capturar procesos y puertos.
5. Confirmar que no existe backup en el destino.

### 6.2 Detención controlada

1. Cerrar Herd desde su interfaz; no editar Nginx ni `php.ini`.
2. Confirmar que no quedan:

   ```text
   Herd.exe
   HerdHelper.exe
   php-cgi.exe
   nginx.exe
   ```

3. Si quedan procesos, no continuar a ciegas. Documentar y usar el mecanismo autorizado para detener el árbol de Herd.
4. Confirmar que los puertos 80, 9001 y 9084 ya no están escuchando.
5. Si Herd no se puede detener, abortar el backup y restaurar el estado operativo.

### 6.3 Copia del runtime

Ejemplo de referencia; no ejecutado en esta fase:

```powershell
robocopy `
  'C:\Users\desoft\.config\herd\bin\php84' `
  'C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>\runtime-php84' `
  /E /COPY:DAT /DCOPY:DAT /R:2 /W:2 /NP `
  /LOG:'C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>\robocopy-runtime.log'
```

Criterios:

- `/E` para incluir subdirectorios vacíos.
- `/COPY:DAT` para datos, atributos y timestamps.
- `/DCOPY:DAT` para timestamps de directorios.
- `/R:2 /W:2` para no quedar bloqueado en reintentos.
- `/NP` para log limpio.
- Código de salida de `robocopy` menor que 8.
- No usar `/MIR`, `/PURGE` ni `/MOV`.

### 6.4 Copia de configuración

```powershell
robocopy `
  'C:\Users\desoft\.config\herd\config' `
  'C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>\config' `
  /E /COPY:DAT /DCOPY:DAT /R:2 /W:2 /NP `
  /LOG:'C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>\robocopy-config.log'
```

### 6.5 Copia de dependencias externas

Copiar las tres DLL a `external-deps\` y conservar su ruta de origen en `backup.json`.

### 6.6 Evidencia

Copiar o generar:

```text
evidence\php-cgi-v.txt
evidence\php-v.txt
evidence\php-m.txt
evidence\curl-version.json
evidence\hashes-before.txt
evidence\ports-before.txt
evidence\http-root-before.txt
evidence\http-adminer-before.txt
evidence\nginx-error-before.log
evidence\main-log-tail-before.txt
```

No incluir cookies de Adminer en la evidencia.

### 6.7 Manifiesto

Generar `manifest.sha256` con rutas relativas y SHA-256 de todos los archivos copiados:

```powershell
Get-ChildItem `
  'C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>' `
  -Recurse -File |
  Where-Object { $_.Name -ne 'manifest.sha256' } |
  Get-FileHash -Algorithm SHA256 |
  ForEach-Object {
    $rel = $_.Path.Substring('C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>\'.Length)
    "$($_.Hash)  $rel"
  } |
  Set-Content -Encoding ASCII `
    'C:\Users\desoft\Backups\Herd\fase-0.4.3\<timestamp>\manifest.sha256'
```

### 6.8 `backup.json`

Debe incluir:

```json
{
  "phase": "0.4.3",
  "created_utc": "2026-11-11T00:00:00Z",
  "authorization_ref": "<referencia>",
  "operator": "<usuario>",
  "source_runtime": "C:\\Users\\desoft\\.config\\herd\\bin\\php84",
  "source_config": "C:\\Users\\desoft\\.config\\herd\\config",
  "php_version": "8.4.23",
  "runtime_files": 75,
  "runtime_bytes": 93702481,
  "config_files": 12,
  "config_bytes": 205776,
  "external_deps": [
    "php_redis-8.4.dll",
    "php_mongodb-8.4.dll",
    "php_herd-8.4.dll"
  ],
  "critical_hashes": {
    "php-cgi.exe": "16999D2EA17E47ABEF47C2EAFCFB5F7ACC47DCCDD68DFDF390417C93DA826909",
    "php8.dll": "ED94A24E7A09D34D9D25CCE864863A8AD9A43C5F6909B8D56627D8AC0F038671",
    "php.ini": "ED0FA920ABE276C26730C5CDFE4B1C8DC09FA5325870EF043EF86A490CBCE81C",
    "php.json": "6EDFECFAFB784AF181920CB6CD26C50EBFB0ED894770CE2EB4F97D75A4360DF8"
  }
}
```

### 6.9 Verificación

1. Contar archivos y bytes del runtime copiado.
2. Comparar con 75 archivos y 93.702.481 bytes.
3. Verificar los hashes críticos contra la línea base.
4. Verificar el manifiesto completo.
5. Verificar que `php.ini` y `php.json` están presentes.
6. Verificar que las tres DLL externas están presentes.
7. Verificar que no hay archivos truncados o de tamaño cero inesperado.
8. Guardar el resultado en `evidence\verification.txt`.

### 6.10 Cierre del backup

1. Si la verificación falla, no continuar a S0-B; corregir y repetir desde un destino nuevo.
2. Si la verificación pasa, marcar G1 como PASS operativo.
3. Reiniciar Herd solo si la ventana aún no va a sustituir el runtime.
4. Verificar que el runtime activo sigue siendo 8.4.23.
5. Confirmar que los puertos 80 y 9084 volvieron a escuchar.
6. Repetir la prueba HTTP base.
7. Registrar el resultado.

## 7. Criterios de aceptación de G1

| Criterio | Esperado |
|---|---|
| Backup en destino nuevo | **Sí** |
| Sin sobrescritura | **Sí** |
| Runtime completo | 75 archivos, 93.702.481 bytes |
| Configuración completa | 12 archivos, 205.776 bytes |
| DLL externas | 3 presentes |
| Manifiesto SHA-256 | Generado y verificado |
| Hashes críticos | Coinciden con la línea base |
| ZIP opcional | Hash verificado |
| Herd detenido durante copia | **Sí** |
| Runtime activo tras backup | 8.4.23 |
| Evidencia HTTP | 404 raíz / 200 Adminer |
| Logs | Sin errores nuevos |
| RTO estimado de restore | ≤ 15 minutos |

## 8. Manejo de fallos

| Fallo | Acción |
|---|---|
| Destino ya existe | Abortar; no sobrescribir |
| Poco espacio | Abortar; liberar espacio y repetir |
| Herd no se detiene | Abortar; no copiar archivos bloqueados |
| `robocopy` devuelve ≥ 8 | Revisar log; no aceptar el backup |
| Conteo o tamaño no coincide | Rechazar el backup |
| Hash crítico no coincide | Rechazar el backup |
| DLL externa ausente | Rechazar el backup |
| Herd no reinicia | No continuar; restaurar estado operativo |
| Logs con errores nuevos | Investigar antes de aceptar G1 |

## 9. RPO y RTO

| Métrica | Valor |
|---|---|
| RPO | 0 para el estado capturado; el backup es una foto en el momento de la detención |
| Tiempo objetivo de creación | ≤ 10 minutos |
| RTO de rollback | ≤ 15 minutos |
| RTO de verificación posterior | ≤ 5 minutos |
| Ventana total recomendada | 45–60 minutos |

## 10. Estado de la compuerta

| Pregunta | Respuesta |
|---|---|
| ¿El plan está definido? | **Sí** |
| ¿El backup existe? | **No** |
| ¿Se ejecutó `robocopy`? | **No** |
| ¿Se creó `C:\Users\desoft\Backups`? | **No** |
| ¿G1 está cerrado? | **No; PREPARADO / PENDIENTE** |

G1 no se puede declarar PASS hasta que exista un backup verificado con manifiesto y evidencia. La autorización para ejecutarlo es independiente de este documento.
