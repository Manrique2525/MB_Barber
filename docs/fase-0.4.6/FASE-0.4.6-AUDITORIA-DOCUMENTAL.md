# Fase 0.4.6 - Auditoría documental

- Fecha: 2026-11-13
- Estado: **auditoría de solo lectura; S0-B no ejecutado.**
- Alcance: documentos de 0.4, 0.4.1, 0.4.2, 0.4.3, 0.4.4 y 0.4.5.
- Regla: esta fase no modifica documentos anteriores. Las correcciones se registran aquí.

## 1. Método

Se revisaron los documentos y se contrastaron con el entorno real mediante comprobaciones de solo lectura:

- Lectura de los siete documentos de 0.4.5.
- Lectura de los documentos de alcance, backup, preflight, S0, compatibilidad, CVE, matriz, rollback y pruebas de fases anteriores.
- Importación de `manifest-sha256.csv` y `restore-map.csv`.
- Cálculo de hashes de los 91 destinos del respaldo y de los 75 archivos activos.
- Comparación del runtime activo contra el paquete oficial extraído.
- Lectura de procesos, puertos, API, logs, configuración y versiones.
- Pruebas de comportamiento de `Move-Item` y `Copy-Item` en un directorio temporal, sin tocar el runtime.

No se ejecutó ningún paso de S0-B, rollback, detención de servicios, actualización de Herd ni modificación de archivos activos.

## 2. Resultado general

| Área | Resultado |
|---|---|
| Paquete oficial y hashes | **PASS CON OBSERVACIONES** |
| Backup 0.4.4 | **PASS** |
| Comparación activo/oficial | **PASS** |
| Procedimiento S0-B | **FAIL: C-01, C-02, C-05, C-07, C-08** |
| Decisión de éxito | **FAIL: C-04** |
| Rollback R2 | **FAIL: C-03** |
| Validación posterior | **PASS CON OBSERVACIONES: faltan comprobaciones de cierre** |
| Integración Herd | **PENDING: corresponde a S0-B** |

## 3. Hallazgos

### C-01 - La detención no se verifica antes de mover archivos

- **Ubicación:** 0.4.5, procedimiento S0-B, paso 7.
- **Código observado:** `taskkill.exe /PID ... /T /F`, luego se registra `Remaining` y se sigue al paso 8.
- **Defecto:** no se comprueba el código de salida de `taskkill` ni se aborta si `Remaining` es distinto de 0. El documento declara el criterio de aborto, pero el código no lo aplica.
- **Consecuencia:** si Herd, Nginx o PHP-CGI siguen activos, el paso 8 intenta mover un runtime bloqueado. Windows puede impedir la operación y el procedimiento continúa.
- **Severidad:** Alta.
- **Corrección:** después de la detención:

```powershell
$remaining = @(Get-Process Herd,nginx,php-cgi -ErrorAction SilentlyContinue)
if ($remaining.Count -ne 0) {
    throw "Procesos activos: $($remaining.Count)"
}
```

También debe comprobarse que `taskkill` devolvió un código aceptable y que los puertos 80, 9001 y 9084 están cerrados.

### C-02 - Movimientos sin `-ErrorAction Stop` ni poscondición

- **Ubicación:** 0.4.5, procedimiento S0-B, paso 8; plan de rollback, R1 y R2.
- **Código observado:**

```powershell
Move-Item -LiteralPath $phpRoot -Destination "$rollback\php84.old"
Move-Item -LiteralPath $staging -Destination $phpRoot
```

- **Defecto:** no se usa `-ErrorAction Stop`; no se comprueba que `$phpRoot` haya desaparecido antes de promover `$staging`; no se comprueba que el nuevo `$phpRoot` contenga el runtime oficial.
- **Prueba realizada:** en un directorio temporal, `Move-Item` de un directorio `src` a un destino `dst` que ya existía movió `src` como `dst\src`, en lugar de reemplazar `dst`. El origen desapareció y el destino conservó su contenido anterior.
- **Consecuencia:** si el primer movimiento falla, el runtime viejo sigue en `$phpRoot`; el segundo movimiento puede anidar el staging dentro del runtime viejo. El `php.ini` verificado sigue siendo el viejo, se escribe `php.json` como 8.4.27 y el rollback R1 no tiene `php84.old`.
- **Severidad:** Crítica.
- **Corrección:** usar `-ErrorAction Stop` y verificar cada poscondición:

```powershell
Move-Item -LiteralPath $phpRoot -Destination "$rollback\php84.old" -ErrorAction Stop
if (Test-Path -LiteralPath $phpRoot) { throw 'phpRoot no fue movido' }
Move-Item -LiteralPath $staging -Destination $phpRoot -ErrorAction Stop
if (-not (Test-Path -LiteralPath "$phpRoot\php-cgi.exe")) { throw 'Runtime nuevo incompleto' }
```

La misma disciplina debe aplicarse a R1 y R2, comprobando que el runtime anterior existe antes de mover, que el nuevo destino no existe y que el runtime restaurado contiene los archivos esperados.

### C-03 - R2 restaura archivos de solo lectura

- **Ubicación:** 0.4.5, plan de rollback, R2, sección 5.2.
- **Código observado:** `Copy-Item -LiteralPath $src -Destination $dst -Force` para los 88 destinos no externos; las 3 DLL externas se tratan aparte y solo se copian si su hash difiere. En ambos casos no se limpian atributos.
- **Evidencia:**
  - El backup 0.4.4 tiene los 91 archivos en solo lectura.
  - La restauración en staging de 0.4.4 tiene 91/91 archivos con atributo `ReadOnly`.
  - Una prueba de `Copy-Item` desde un archivo de solo lectura a un destino nuevo produjo un destino `ReadOnly, Archive`.
  - La misma prueba sobre un destino existente también dejó el destino `ReadOnly, Archive`.
  - R2 verifica hashes y `RestoreErrors`, pero no verifica atributos.
- **Consecuencia:** R2 puede restaurar PHP, `php.json`, `config.json` y el resto de configuración como solo lectura. El servicio puede arrancar, pero Herd podría no poder escribir metadatos o configuración; la verificación de hashes declararía éxito sin detectarlo.
- **Severidad:** Crítica.
- **Corrección:** después de cada copia, limpiar `ReadOnly` en el destino restaurado y verificar el atributo:

```powershell
Copy-Item -LiteralPath $src -Destination $dst -Force -ErrorAction Stop
$item = Get-Item -LiteralPath $dst
$item.Attributes = $item.Attributes -band (-bnot [IO.FileAttributes]::ReadOnly)
```

Después de restaurar:

```powershell
$readOnly = @()
foreach ($r in $map) {
    if ($r.Group -eq 'external') { continue }
    $attr = (Get-Item -LiteralPath $r.RestoreTarget).Attributes
    if ($attr -band [IO.FileAttributes]::ReadOnly) { $readOnly += $r.RestoreTarget }
}
"RestoredReadOnly=$($readOnly.Count)"
if ($readOnly.Count -ne 0) { throw 'Destinos restaurados en solo lectura' }
```

El backup debe seguir siendo de solo lectura; lo que se limpia es el destino activo. Para las DLL externas, si se copian, debe decidirse y documentarse si se conserva o se limpia el atributo; no debe quedar implícito.

### C-04 - La decisión final no exige las pruebas que declara

- **Ubicación:** 0.4.5, procedimiento S0-B, paso 12.
- **Defecto:** `Success=True` comprueba versión, hashes del runtime, extensiones, `php.json`, API y una cabecera de Adminer. No comprueba:
  - Estado HTTP 200 de Adminer.
  - Estado HTTP 404 de la raíz sin Host.
  - Ausencia de 502/500 o errores nuevos en `nginx-error.log`.
  - Ausencia de errores nuevos de PHP/FastCGI en `main.log`.
  - Conteo de 1 maestro + 4 hijos de PHP-CGI.
  - Nginx 1.25.2 y hash sin cambios.
  - Puertos esperados y ausencia de puertos nuevos.
  - Hash de `php.ini` después del arranque.
  - Integridad de las DLL externas y de la CA.
  - Backup 91/91 intacto.
- **Consecuencia:** una respuesta 500/502 con `X-Powered-By: PHP/8.4.27` puede declarar éxito. Un error de Nginx/FastCGI puede quedar sin detectar. La tabla del paso 11 exige más de lo que el paso 12 verifica.
- **Severidad:** Crítica.
- **Corrección:** incluir en `$ok` comprobaciones explícitas de estado HTTP, logs, procesos, puertos, Nginx, `php.ini`, DLL externas, CA y backup. No usar solo la cabecera `X-Powered-By` como prueba de salud.

### C-05 - `php.json` no se escribe de forma atómica

- **Ubicación:** 0.4.5, procedimiento S0-B, paso 8.
- **Código observado:** `[IO.File]::WriteAllText($phpCfg, $phpJson, $utf8)`.
- **Referencia previa:** 0.4, plan S0, paso 7, exige escritura atómica con archivo temporal y `Move-Item`; 0.4.2 también lo exige.
- **Defecto:** una interrupción durante la escritura puede dejar `php.json` vacío o inválido. El procedimiento no valida el archivo antes de reemplazarlo.
- **Severidad:** Media.
- **Corrección:** escribir en un temporal del mismo directorio, validar JSON y reemplazar:

```powershell
$tmpJson = "$phpCfg.s0b-$ts.tmp"
[IO.File]::WriteAllText($tmpJson, $phpJson, $utf8)
$null = Get-Content -LiteralPath $tmpJson -Raw | ConvertFrom-Json
Move-Item -LiteralPath $tmpJson -Destination $phpCfg -Force -ErrorAction Stop
```

### C-06 - Contradicción sobre el hash de `php.ini`

- **Ubicación:** 0.4.5, validación V5 y rollback; 0.4.2, R5.
- **Defecto:** 0.4.5 exige el hash exacto `ED0FA920...BCE81C`; 0.4.2 indica que, si Herd regenera `php.ini`, se comparen las directivas efectivas y no se exija un hash idéntico si el contenido funcional es equivalente.
- **Consecuencia:** si Herd reescribe comentarios o formato sin cambiar directivas, V5 falla y obliga a rollback aunque el servicio sea equivalente. Si se acepta equivalencia sin un procedimiento, se relaja la integridad.
- **Severidad:** Media.
- **Corrección:** definir un único criterio antes de S0-B. Recomendación: mantener el hash exacto como criterio primario y, solo si Herd regenera el archivo, ejecutar una comparación de directivas efectivas previamente aprobada; documentar el resultado y no declarar PASS automático.

### C-07 - Precondiciones que solo se imprimen, no se aplican

- **Ubicación:** 0.4.5, pasos 2 y 9.
- **Defecto:** el paso 2 imprime `BackupPayloadErrors`, `ActiveVsBackupErrors` y `NotReadOnly`, pero no lanza error. El paso 9 imprime hashes de DLL externas y CA, pero no los compara con valores esperados ni aborta.
- **Consecuencia:** un respaldo incompleto, un activo cambiado o una DLL externa alterada puede pasar a la fase de sustitución si el operador no interpreta manualmente la salida.
- **Severidad:** Alta.
- **Corrección:** convertir cada criterio de aborto en una comprobación ejecutable con `throw`. Verificar también que `restore-map.csv` tenga 91 filas y que sus grupos sean `runtime=75`, `config=12`, `external=3`, `auxiliary=1`.

### C-08 - Cierre forzado de Herd

- **Ubicación:** 0.4.5, paso 7 y rollback R1/R2.
- **Defecto:** se usa `taskkill /F` como primera opción. 0.4 usaba `herd stop`; no se intenta un cierre elegante de la aplicación.
- **Consecuencia:** Herd puede no volcar estado o configuración; no se ha demostrado corrupción, pero es un riesgo evitable en una operación no soportada.
- **Severidad:** Media.
- **Corrección:** intentar cierre desde la interfaz/bandeja o `herd.bat stop` para los servicios, esperar, y usar `taskkill /F` solo como último recurso documentado. Si se usa `/F`, verificar de inmediato que no quedan procesos y que la configuración sigue siendo válida.

### C-09 - Cobertura funcional limitada

- **Ubicación:** 0.4.5, compatibilidad, validación y riesgos.
- **Defecto:** no hay sitios de proyecto; solo Adminer y la raíz. La integración real con Herd y el rollback activo no se prueban.
- **Consecuencia:** una regresión específica de un proyecto, Rewrite, HTTPS o extensión no se detectaría antes de S0-B.
- **Severidad:** Media (limitación de alcance, no defecto del código).
- **Corrección:** aceptar por escrito la Limitación o crear un proyecto de prueba en una fase separada, sin modificar proyectos existentes.

### C-10 - `php-versions.latest` no es coherente con la versión objetivo

- **Ubicación:** 0.4.5, validación V13; 0.4.2, análisis de actualización.
- **Evidencia:** la API local devuelve para 8.4 `latest:"8.4.23"`, `installed:true`, `updateAvailable:true`. El endpoint de actualización de Herd devuelve 8.4.27 con Brotli 1.2.0.
- **Defecto:** `latest` no debe usarse como fuente de la versión objetivo. La expectativa C14 `updateAvailable:false` de 0.4.2 no se mantiene en 0.4.5; V13 solo pide documentar la discrepancia.
- **Severidad:** Media.
- **Corrección:** declarar explícitamente que el objetivo es el paquete oficial 8.4.27-1, que `php-versions.latest` no se usará para decidir y que `updateAvailable` puede seguir en `true`. Si se exige `false`, debe definirse cómo lograrlo sin ejecutar `php:update`.

## 4. Correcciones de cierre propuestas

Además de C-01 a C-08, la decisión final debe incluir:

```powershell
$adminer = Get-Content -LiteralPath "$evidence\adminer-headers.txt" -Raw
$root    = Get-Content -LiteralPath "$evidence\root-headers.txt" -Raw
$logs    = Get-Content -LiteralPath "$evidence\logs-after.txt" -Raw -ErrorAction SilentlyContinue

$adminerOk = $adminer -match 'HTTP/1\.[01] 200'
$rootOk    = $root    -match 'HTTP/1\.[01] 404'
$logsOk    = -not ($logs -match 'PHP (Fatal|Parse) error|FastCGI sent in stderr|status: 502|status: 500')
$phpCgi    = @(Get-CimInstance Win32_Process -Filter "Name='php-cgi.exe'")
$phpCgiOk  = ($phpCgi.Count -eq 5)
```

La comprobación debe además verificar:

- `RuntimeMismatches=0`.
- `ActiveFiles=75`.
- `php.ini` con hash esperado o directivas equivalentes aprobadas.
- 91/91 backup intacto.
- Sin puertos nuevos.
- Nginx 1.25.2 y hash sin cambios.
- DLL externas y CA con hashes esperados.
- `php.json` con 8.4.27/27.
- `php.json` y `config.json` escribibles después de cualquier rollback.

## 5. Estado de los documentos anteriores

| Documento | Resultado de auditoría |
|---|---|
| 0.4.5, estado inicial | Coherente con la línea base |
| 0.4.5, compatibilidad | Coherente; integración real pendiente |
| 0.4.5, procedimiento | **Requiere correcciones C-01, C-02, C-05, C-07, C-08** |
| 0.4.5, rollback | **Requiere corrección C-03; R1 con C-02** |
| 0.4.5, validación | **Requiere ampliar C-04 y C-06** |
| 0.4.5, riesgos | Coherente; faltan los riesgos de C-02/C-03/C-04 |
| 0.4.5, informe ejecutivo | Actualizar clasificación a `NO APTO` en el estado actual |

## 6. Conclusión

Los datos técnicos de 0.4.5 son correctos: 74 funcionales + `php.ini`, hashes, backup 91/91, paquete 8.4.27-1 y prueba aislada. El problema está en la **ejecución y la recuperación**: movimientos sin control de error, detención no verificada, rollback R2 con archivos de solo lectura y una decisión de éxito incompleta.

**Resultado: NO APTO EN EL ESTADO ACTUAL.** Las correcciones C-01 a C-04 son obligatorias antes de solicitar autorización.
