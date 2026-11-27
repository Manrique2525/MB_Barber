# Fase 0.4.7 - Pruebas y evidencias

## 1. Entorno de prueba

- **Sistema:** Windows, PowerShell 5.1.
- **Fecha de ejecución:** 2026-11-13, 10:30-10:41 (hora local).
- **Raíz:** `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.7-tests-20261113-103046`
- **Aislamiento:** `UnderActiveHerd=False`. La raíz no está bajo `C:\Users\desoft\.config\herd`, `C:\Program Files\Herd` ni `C:\Users\desoft\Herd`.
- **Runtime activo:** no modificado. No se ejecutó S0-B, no se detuvieron servicios y no se editaron archivos de Herd.
- **Archivos de prueba:** 129 archivos en total; `c01=59`, `c02=52`, `c03=1`, `probe-restore=2`, más scripts y evidencias en la raíz.

## 2. Reproducción

```powershell
$root = 'C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.7-tests-20261113-103046'

& "$root\Test-C01-ReadOnlyRestore.ps1" -Root $root
& "$root\Test-C02-SafeMove.ps1" -Root $root
& "$root\Test-C03-ValidationEngine.ps1" -Root $root
```

Cada script escribe un `summary.json` en su subdirectorio y un `result.json` por caso. Los scripts no acceden al runtime activo.

## 3. C-01 - Restauración ReadOnly

Script: `Test-C01-ReadOnlyRestore.ps1`

| Caso | Esperado | Obtenido | Detalle |
|---|---|---|---|
| `pass` | PASS | PASS | 5/5 archivos; 5/5 `CopyPreservedReadOnly`; 0 `TargetReadOnlyAfter`; backup 5/5 ReadOnly |
| `missing` | FAIL detectado | FAIL detectado | `MISSING_SOURCE config\php.json`; `TARGET_MISSING`; `SOURCE_READONLY_NOT_PRESERVED` |
| `tampered` | FAIL detectado | FAIL detectado | `SOURCE_HASH runtime\php-cgi.exe`; `TARGET_MISSING` |
| `extra` | FAIL detectado | FAIL detectado | `TARGET_EXTRA extra.txt` |
| `existing-readonly` | PASS | PASS | Destino existente ReadOnly se limpió, se sobrescribió y quedó escribible |

Resumen: `Passed=2`, `Failed=3`. Los 3 fallos son negativos esperados; no son fallos del procedimiento.

Conclusión: `Copy-Item` conserva `ReadOnly` desde el backup; la limpieza explícita del destino funciona; el backup permanece intacto.

Prueba adicional de la primitiva exacta `Restore-VerifiedFile`: `Pass=true`; destino final sin `ReadOnly`; origen ReadOnly preservado; archivo faltante detectado; hash esperado incorrecto detectado.

## 4. C-02 - Movimiento seguro

Script: `Test-C02-SafeMove.ps1`

| Caso | Resultado | Evidencia |
|---|---|---|
| Éxito con destino nuevo | PASS | Origen ausente; destino presente; 3/3 archivos; sin anidamiento |
| Destino directorio existente | Rechazo correcto | `DESTINATION_ALREADY_EXISTS`; origen intacto; marcador sin cambios; sin `destino\origen` |
| Destino archivo existente | Rechazo correcto | `DESTINATION_ALREADY_EXISTS`; origen intacto; destino sigue archivo |
| Padre del destino ausente | Rechazo correcto | `DESTINATION_PARENT_MISSING` |
| Origen ausente | Rechazo correcto | `SOURCE_NOT_DIRECTORY` |
| Rutas relativas | Rechazo correcto | `SOURCE_NOT_ABSOLUTE` |
| Destino dentro del origen | Rechazo correcto | `DESTINATION_INSIDE_SOURCE` |
| Origen igual al destino | Rechazo correcto | `SOURCE_EQUALS_DESTINATION` |
| `Move-Item` a archivo existente | Error documentado | “No se puede crear un archivo que ya existe”; origen intacto |
| `Move-Item` a directorio existente | Defecto reproducido | `NestedSourceCreated=True`; archivos dentro de `destino\origen` |
| `[IO.Directory]::Move` a destino existente | Error correcto | Excepción; origen intacto; sin anidamiento |
| Interrupción simulada | Rechazo correcto | Destino existente impide iniciar; origen y marcador intactos; sin anidamiento |

Resumen: `Passed=12`, `Failed=0`. En los casos `unsafe`, “Success” significa que la prueba se ejecutó y reprodujo el comportamiento esperado; no significa que el procedimiento inseguro sea aceptable.

Gate de procesos: 0 procesos → PASS; 1 proceso → FAIL; 2 procesos → FAIL. No se detuvieron procesos reales.

## 5. C-03 - Motor de validación

Script: `Test-C03-ValidationEngine.ps1`

| Escenario | `Success` | Detalle |
|---|---|---|
| Todo obligatorio PASS | `True` | 4 obligatorias PASS; 1 opcional PASS |
| Obligatorio FAIL | `False` | `V2=FAIL`; `MANDATORY_NOT_PASS` |
| Obligatorio PENDING | `False` | `V2=PENDING`; `MANDATORY_NOT_PASS` |
| Opcional FAIL | `True` | `V3=FAIL` como advertencia; obligatorias PASS |
| HTTP inesperado | `False` | `V1=FAIL` |
| Log con error crítico | `False` | `V2=FAIL` |
| Puerto inesperado | `False` | `V2=FAIL` |
| Hash incorrecto | `False` | `V2=FAIL` |
| Obligatorio NOT_APPLICABLE | `False` | `V2=NOT_APPLICABLE` |
| Sin obligatorias | `False` | `NO_MANDATORY_VALIDATIONS` |
| Estado inválido | `False` | `INVALID_STATUS V1: OK` |
| Opcionales PASS no compensan obligatorio FAIL | `False` | `V1=FAIL` |

Resumen: `SuccessTrue=2`, `SuccessFalse=10`. Los dos `True` son los únicos permitidos por la regla.

## 6. C-04 - Localización exacta

Evidencia: `c04-original-extract.txt`

- Origen: `docs\fase-0.4.6\FASE-0.4.6-AUDITORIA-DOCUMENTAL.md`, líneas 115-131.
- Hash: `7EC3765D2D226E50142816F05616AE956175321FAA65B7F607C8679E3D7126F1`.
- Contenido: C-04 “La decisión final no exige las pruebas que declara”.
- No se creó ni se inventó un C-04 distinto. El mapeo está en `FASE-0.4.7-CORRECCION-C04.md`.

## 7. Hashes de evidencia

| Archivo | SHA-256 |
|---|---|
| `Test-C01-ReadOnlyRestore.ps1` | `A6143E1DA559E9B17B813C9528E06DFF65A403F419EDE16AEA8BE7667BD04E06` |
| `Test-C02-SafeMove.ps1` | `992166545C9896FF96B7B3E29E1BE7F66B74789A5FD8750C3238DF6C23EEB059` |
| `Test-C03-ValidationEngine.ps1` | `7EE7B5E0D0A40B480848B452AC942FE18BF11D87192FB9FF4EEF33F23E0FD2B8` |
| `c01\summary.json` | `1F107A211B3D5CF0BAF0B3381F0F2E7330E28C4399CFA0DC590A5C31BB59A366` |
| `c02\summary.json` | `261DE98E7CA74C039E10E4940F1054354A3A918A64FA7C9C7624C0E5D21ED4DF` |
| `c03\summary.json` | `0B822C3F035FB3FE9EF01873CFF47760D068EB36D178ED0689FE9E5292A76F60` |
| `c04-original-extract.txt` | `7EC3765D2D226E50142816F05616AE956175321FAA65B7F607C8679E3D7126F1` |

## 8. Limitaciones

1. **Permisos denegados:** no se probó un fallo real por ACL porque la fase prohíbe modificar ACL. El procedimiento sí distingue `DESTINATION_PARENT_MISSING`, rutas relativas y errores de `.NET`; la denegación de permisos queda como caso no ejecutado.
2. **Interrupción real:** no se forzó una caída ni un corte de energía. Se probó la precondición que impide iniciar el movimiento sobre un destino existente.
3. **Procesos reales:** no se detuvieron Herd, Nginx ni PHP-CGI. El gate se probó con datos sintéticos.
4. **Runtime activo:** no se restauró ni sustituyó nada. R1/R2 activos y C-04 runtime quedan PENDING.
5. **C-04:** el motor está probado; los valores reales de HTTP, logs, puertos, Nginx, `php.ini`, DLL externas, CA y backup no se generaron.
6. **C-05 a C-08:** fuera de alcance de esta fase; no se modificaron.

## 9. Verificación de no intervención

Comprobación final de solo lectura: 25 procesos activos (`Herd=3`, `nginx=17`, `php-cgi=5`) y puertos 80, 9001 y 9084 en escucha. No se detuvo Herd, Nginx ni PHP-CGI; no se sustituyó el runtime; no se ejecutó S0-B.

## 10. Conclusión de evidencias

Las pruebas aisladas demuestran las correcciones de lógica y de procedimiento para C-01, C-02, C-03 y C-04. No demuestran el estado del runtime activo ni sustituyen la validación real de S0-B.
