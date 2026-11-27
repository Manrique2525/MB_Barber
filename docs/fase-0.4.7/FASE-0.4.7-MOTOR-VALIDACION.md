# Fase 0.4.7 - Motor de validación

## 1. Objetivo

Sustituir la decisión parcial del paso 12 de 0.4.5 por un motor que no declare éxito si falta una validación obligatoria. El motor implementa la corrección del **C-04 original de 0.4.6**: la decisión final no exigía las pruebas que declaraba.

## 2. Regla de decisión

Estados permitidos: `PASS`, `FAIL`, `PENDING`, `NOT_APPLICABLE`.

- Una validación es **obligatoria** cuando `Critical=True`.
- Una validación es **opcional** cuando `Critical=False`.
- `Success=True` solo si existe al menos una validación obligatoria y **todas** las obligatorias están `PASS`.
- Cualquier obligatoria en `FAIL`, `PENDING` o `NOT_APPLICABLE` produce `Success=False`.
- Una opcional en `FAIL`, `PENDING` o `NOT_APPLICABLE` no bloquea, pero se registra como advertencia.
- Una opcional en `PASS` no compensa una obligatoria fallida.
- Un estado desconocido o la ausencia de obligatorias producen `Success=False`.
- La decisión es cerrada por defecto: si falta evidencia, no es PASS.

## 3. Código del evaluador

```powershell
$allowedStatuses = @('PASS','FAIL','PENDING','NOT_APPLICABLE')

function New-Validation {
    param(
        [string]$Id,
        [string]$Category,
        [bool]$Critical,
        [string]$Status,
        [string]$Evidence
    )
    [pscustomobject]@{
        Id = $Id
        Category = $Category
        Critical = $Critical
        Status = $Status
        Evidence = $Evidence
    }
}

function Get-ValidationDecision {
    param([object[]]$Validations)

    $items = @($Validations)
    $structuralErrors = @()

    foreach ($v in $items) {
        if ($v.Status -notin $allowedStatuses) {
            $structuralErrors += "INVALID_STATUS $($v.Id): $($v.Status)"
        }
    }

    $mandatory = @($items | Where-Object { $_.Critical })
    $optional  = @($items | Where-Object { -not $_.Critical })

    $mandatoryFailures = @($mandatory | Where-Object { $_.Status -ne 'PASS' })
    $optionalWarnings  = @($optional  | Where-Object { $_.Status -ne 'PASS' })

    if ($mandatory.Count -eq 0) {
        $structuralErrors += 'NO_MANDATORY_VALIDATIONS'
    }
    if ($mandatoryFailures.Count -gt 0) {
        $structuralErrors += 'MANDATORY_NOT_PASS'
    }

    $success = (
        $structuralErrors.Count -eq 0 -and
        $mandatoryFailures.Count -eq 0 -and
        $mandatory.Count -gt 0
    )

    [pscustomobject]@{
        Success = $success
        MandatoryCount = $mandatory.Count
        MandatoryFailures = @($mandatoryFailures | ForEach-Object { "$($_.Id)=$($_.Status)" })
        OptionalWarnings = @($optionalWarnings | ForEach-Object { "$($_.Id)=$($_.Status)" })
        Errors = @($structuralErrors)
        Results = @($items)
    }
}
```

La decisión final se escribe así:

```powershell
$decision = Get-ValidationDecision -Validations $validations
"Success=$($decision.Success)"
"MandatoryFailures=$($decision.MandatoryFailures -join ',')"
"OptionalWarnings=$($decision.OptionalWarnings -join ',')"
$decision | ConvertTo-Json -Depth 8 |
    Tee-Object -FilePath "$evidence\final-decision.json"
```

## 4. Matriz obligatoria

La matriz conserva V1-V24 de 0.4.5 y las clasifica. Las obligatorias no pueden quedar fuera de `Success`.

| ID | Validación | Criterio | Evidencia | Tipo |
|---|---|---|---|---|
| V1 | Versión PHP web | 8.4.27, `cgi-fcgi`, NTS x64 | `active-php-version.txt` | Obligatoria |
| V2 | Hash `php-cgi.exe` | `2ABF2039...6B393` | `hashes-after.txt` | Obligatoria |
| V3 | Hash `php.exe` | `69F59F1E...B5991E` | `hashes-after.txt` | Obligatoria |
| V4 | Hash `php8.dll` | `D3AB8A38...87661` | `hashes-after.txt` | Obligatoria |
| V5 | `php.ini` preservado | `ED0FA920...BCE81C` | `hashes-after.txt` | Obligatoria |
| V6 | Runtime completo | 74 funcionales + `php.ini`; 75 activos | `runtime-tree-after.txt` | Obligatoria |
| V7 | Brotli | 1.2.1 | `active-runtime.txt` | Obligatoria |
| V8 | cURL | 8.23.0 | `active-runtime.txt` | Obligatoria |
| V9 | OpenSSL | 3.0.22 | `active-runtime.txt` | Obligatoria |
| V10 | Extensiones Herd | `herd` 1.0.0, `redis` 6.1.0, `mongodb` 1.21.2 | `active-runtime.txt` | Obligatoria |
| V11 | OPcache | `Zend OPcache` presente | `active-php-modules.txt` | Obligatoria |
| V12 | `php.json` | `8.4.27 / 27` | `php-json-after.txt` | Obligatoria |
| V13 | API Herd | 1.29.0 | `herd-version.txt` | Obligatoria |
| V14 | FastCGI | 9084 escuchando; 1 maestro + 4 hijos | `processes-after.txt` | Obligatoria |
| V15 | Nginx | 1.25.2; hash/config sin cambios | `nginx-after.txt` | Obligatoria |
| V16 | Adminer | HTTP 200; `X-Powered-By: PHP/8.4.27` | `adminer-headers.txt` | Obligatoria |
| V17 | Raíz sin Host | HTTP 404; sin 502 | `root-headers.txt` | Obligatoria |
| V18 | Dominio local | `database.herd.test` resuelve a `127.0.0.1` | `dns-after.txt` | Opcional |
| V19 | Certificados | CA de Herd intacta; sin certificados nuevos | `ca-after.txt` | Obligatoria |
| V20 | Logs | sin errores PHP/Nginx nuevos | `logs-after.txt` | Obligatoria |
| V21 | Red | 80/9084 en loopback; 9001 igual a la línea base; sin puertos nuevos | `ports-after.txt` | Obligatoria |
| V22 | Endpoints | sin endpoints de diagnóstico permanentes | `config-after.txt` | Opcional |
| V23 | CLI | `php` del PATH sigue en 8.4.23; Composer 2.10.2 | `cli-after.txt` | Opcional |
| V24 | Respaldo | 91/91 intacto | `backup-after.txt` | Obligatoria |

## 5. Comprobaciones que no pueden omitirse

Estas comprobaciones son obligatorias aunque la cabecera `X-Powered-By` sea correcta:

1. HTTP 200 de Adminer.
2. HTTP 404 de la raíz sin Host.
3. Ausencia de 500/502 y de errores nuevos en `nginx-error.log`.
4. Ausencia de errores nuevos de PHP/FastCGI en `main.log`.
5. 1 proceso PHP-CGI maestro y 4 hijos.
6. Nginx 1.25.2 y hash de configuración sin cambios.
7. Puertos 80, 9001 y 9084 esperados; ausencia de puertos nuevos.
8. Hash de `php.ini` después del arranque.
9. Hashes de las 3 DLL externas y de la CA.
10. Backup 91/91 intacto.

Si cualquiera de estas comprobaciones no se ejecutó, su estado es `PENDING`, no `PASS`.

## 6. Pruebas del evaluador

Prueba: `Test-C03-ValidationEngine.ps1`. Resultado: 12/12 escenarios según lo esperado.

| Escenario | Resultado esperado | Resultado |
|---|---|---|
| Todo obligatorio PASS | `Success=True` | PASS |
| Obligatorio FAIL | `Success=False` | PASS de la prueba |
| Obligatorio PENDING | `Success=False` | PASS de la prueba |
| Opcional FAIL con obligatorias PASS | `Success=True` y advertencia | PASS |
| HTTP inesperado | `Success=False` | PASS de la prueba |
| Log con error crítico | `Success=False` | PASS de la prueba |
| Puerto inesperado | `Success=False` | PASS de la prueba |
| Hash incorrecto | `Success=False` | PASS de la prueba |
| Obligatorio NOT_APPLICABLE | `Success=False` | PASS de la prueba |
| Sin obligatorias | `Success=False` | PASS de la prueba |
| Estado inválido | `Success=False` | PASS de la prueba |
| Opcionales PASS no compensan obligatorio FAIL | `Success=False` | PASS de la prueba |

## 7. Límite de esta corrección

El motor está probado con resultados sintéticos. Los valores reales de V1-V24 no se generaron porque S0-B no se ejecutó. Por tanto:

- **Corrección del motor:** PASS en aislamiento.
- **Evidencia runtime de C-04:** PENDING hasta S0-B.
- **Decisión final real:** no emitida.

No se declara `Success=True` de runtime en esta fase.
