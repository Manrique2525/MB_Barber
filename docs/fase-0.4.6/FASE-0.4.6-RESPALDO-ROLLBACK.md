# Fase 0.4.6 - Respaldo y rollback

- Fecha: 2026-11-13
- Estado: **verificación de solo lectura; rollback activo no ejecutado.**
- Objetivo: auditar si el respaldo 0.4.4 y los planes R1/R2 permiten recuperar el servicio completo.
- Resultado: **respaldo PASS; R2 FAIL por atributos de solo lectura; G2 FAIL.**

## 1. Respaldo 0.4.4

| Dato | Valor |
|---|---|
| Ruta | `C:\Users\desoft\Backups\Herd\fase-0.4.4\20261112-090726` |
| Archivos | 91 |
| Bytes | 96.941.967 |
| Filas del manifiesto | 91 |
| Filas del mapa | 91 |
| Hash del manifiesto | `D522D60DF57C96DDDE9DCB3BEA09A9E8FF188E580C2DB20428C11504237A8B06` |
| Payload de solo lectura | 91/91 |
| Errores de payload | 0 |
| Destinos activos con hash distinto | 0 |
| Destinos activos faltantes | 0 |

Grupos:

| Grupo | Archivos |
|---|---:|
| `runtime` | 75 |
| `config` | 12 |
| `external` | 3 |
| `auxiliary` | 1 |
| **Total** | **91** |

Cabeceras verificadas:

```text
manifest-sha256.csv: RelativePath,Length,LastWriteTimeUtc,SHA256
restore-map.csv:    BackupRelative,RestoreTarget,Group
```

El respaldo incluye `php.ini`, `php.json`, `config.json`, `valet\config.json`, Nginx, CA, DLL externas y `openssl.cnf` auxiliar. Su contenido coincide con la línea base.

## 2. Estado del rollback

| Nivel | Fuente | Estado |
|---|---|---|
| R1 - inmediato | `$rollback\php84.old` + `$rollback\php.json` | **Documentado; no probado activo; requiere C-01/C-02** |
| R2 - completo | Backup 0.4.4, 91 archivos | **FAIL por atributos de solo lectura; no probado activo** |

### 2.1 R1 - Rollback inmediato

R1 mueve el runtime fallido a `$rollback\php84.failed-<ts>` y restaura el runtime anterior con `Move-Item`. Como el runtime anterior estaba activo y no era de solo lectura, R1 **no** tiene el defecto de atributos de R2.

R1 sigue teniendo problemas:

- No usa `-ErrorAction Stop` ni verifica que el runtime fallido se haya movido.
- No verifica que `$rollback\php84.old` exista y sea íntegro antes de mover.
- No espera a que la API y el puerto 9084 estén listos antes de ejecutar las pruebas.
- Depende de que `$rollback\php84.old` exista; si el paso 8 falló antes de crear esa copia, R1 no está disponible.
- Usa `taskkill /F` sin verificar que no queden procesos.

R1 es la vía más segura, pero no está probada en activo.

### 2.2 R2 - Restauración completa: defecto bloqueante

R2 recorre los 88 destinos no externos del mapa y copia cada archivo con:

```powershell
Copy-Item -LiteralPath $src -Destination $dst -Force
```

El origen es el backup 0.4.4, que tiene los 91 archivos en solo lectura. `Copy-Item` conserva el atributo. La evidencia es:

- La restauración en staging de 0.4.4 tiene **91/91 archivos con `ReadOnly`**.
- Una prueba controlada desde un archivo de solo lectura a un destino nuevo produjo `ReadOnly, Archive`.
- La misma prueba sobre un destino existente también produjo `ReadOnly, Archive`.

R2 no limpia el atributo y su verificación solo compara hashes:

```text
RestoreErrors=0
```

Por tanto, R2 puede restaurar:

- `php-cgi.exe`, `php.exe`, `php8.dll` y las DLL del runtime como solo lectura.
- `php.ini` como solo lectura.
- `php.json`, `config.json`, `valet\config.json` y Nginx como solo lectura.
- `openssl.cnf` auxiliar como solo lectura.

El servicio puede arrancar porque PHP solo necesita leer, pero Herd puede necesitar escribir `php.json` o `config.json`. La verificación de hashes no detecta el problema y declararía un rollback exitoso.

**Severidad:** Crítica.

**Corrección obligatoria:** después de cada copia, limpiar `ReadOnly` en el destino y verificar el atributo:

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
    if ($attr -band [IO.FileAttributes]::ReadOnly) {
        $readOnly += $r.RestoreTarget
    }
}
"RestoredReadOnly=$($readOnly.Count)"
if ($readOnly.Count -ne 0) { throw 'Destinos restaurados en solo lectura' }
```

El backup debe seguir en solo lectura. Lo que se limpia es el destino activo. Para las DLL externas, si se copian, debe decidirse y documentarse si se conserva o se limpia el atributo; no debe quedar implícito.

## 3. Verificación que falta en R2

Además de atributos, R2 debe verificar:

| Comprobación | Estado actual |
|---|---|
| 91/91 hashes | Presente |
| 91/91 archivos existen | Presente |
| `RestoredReadOnly=0` | **Ausente** |
| `php.json` escribible | **Ausente** |
| `config.json` escribible | **Ausente** |
| `php.ini` escribible o decisión explícita | **Ausente** |
| Runtime con 75 archivos | **Ausente** |
| Procesos detenidos antes de copiar | **Parcial** |
| API/9084 listos antes de probar | **Ausente** |
| Adminer 200 / raíz 404 | **Parcial** |
| Hash del backup sin cambios | **Parcial** |

`Copy-Item` y `Move-Item` deben usar `-ErrorAction Stop`; un fallo de movimiento no puede continuar silenciosamente. En R2, `$phpRoot` se mueve a `php84.failed-full-<ts>` y luego se crea de nuevo; si el movimiento falla, el `New-Item -Force` no vacía el directorio y la copia puede mezclar archivos.

## 4. Bloqueos y permisos

- Restaurar runtime, `php.ini`, `php.json` y configuración requiere usuario propietario, no Administrador.
- Restaurar las tres DLL externas en `Program Files` requiere **Administrador** solo si su hash cambió.
- S0-B no modifica las DLL externas; R2 no debería necesitar elevación en el escenario normal.
- `HerdHelper` requiere Administrador para detenerse y no es necesario para el runtime.
- No restaurar archivos mientras `php-cgi` esté activo.

## 5. RTO y RPO

| Métrica | Estimación |
|---|---|
| RTO R1 | 5-10 min |
| RTO R2 | 15-20 min |
| RPO de archivos | 0; backup previo verificado |
| Pérdida de datos de aplicación | No aplica; no hay datos de proyecto en el runtime |
| Ventana recomendada | 30 min |

No hay un RTO medido en un rollback activo. Las estimaciones no están validadas.

## 6. Criterios de éxito del rollback

No declarar rollback exitoso solo con `RestoreErrors=0`. Como mínimo:

1. 91/91 hashes correctos.
2. `RestoredReadOnly=0` en runtime, configuración y auxiliar.
3. PHP 8.4.23, `cgi-fcgi`, NTS x64.
4. `php.ini` con hash de línea base o directivas equivalentes aprobadas.
5. `php.json` en 8.4.23/23.
6. `config.json` válido y escribible.
7. API Herd 1.29.0.
8. PHP-CGI en 9084, 1 maestro + 4 hijos.
9. Adminer HTTP 200 con `X-Powered-By: PHP/8.4.23`.
10. Raíz HTTP 404, sin 502.
11. Logs sin errores nuevos.
12. Backup 91/91 intacto.
13. Sin puertos nuevos.
14. DLL externas y CA con hashes esperados.

## 7. Conclusión

El respaldo es completo y verificable. R1 es viable en teoría y no tiene el defecto de atributos, pero no está probado en activo y necesita control de errores. R2, que es la red de seguridad final, **no es aceptable en su estado actual** porque restaura archivos de solo lectura y su verificación no lo detecta.

**G2: FAIL.** R2 debe corregirse y verificarse antes de cualquier autorización. El rollback activo sigue PENDING.
