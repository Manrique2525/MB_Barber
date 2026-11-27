# Fase 0.4.7 - Corrección de C-04

## 1. Localización exacta

El C-04 de la auditoría 0.4.6 está en:

`docs\fase-0.4.6\FASE-0.4.6-AUDITORIA-DOCUMENTAL.md`, líneas 115-131.

Título exacto:

> C-04 - La decisión final no exige las pruebas que declara

Defecto exacto:

> `Success=True` comprueba versión, hashes del runtime, extensiones, `php.json`, API y una cabecera de Adminer. No comprueba: estado HTTP 200 de Adminer; estado HTTP 404 de la raíz sin Host; ausencia de 502/500 o errores nuevos en `nginx-error.log`; ausencia de errores nuevos de PHP/FastCGI en `main.log`; conteo de 1 maestro + 4 hijos de PHP-CGI; Nginx 1.25.2 y hash sin cambios; puertos esperados y ausencia de puertos nuevos; hash de `php.ini` después del arranque; integridad de las DLL externas y de la CA; backup 91/91 intacto.

Consecuencia exacta: una respuesta 500/502 con `X-Powered-By: PHP/8.4.27` puede declarar éxito; un error de Nginx/FastCGI puede quedar sin detectar; la tabla del paso 11 exige más de lo que el paso 12 verifica.

Evidencia de extracción:

- Archivo: `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.7-tests-20261113-103046\c04-original-extract.txt`
- SHA-256: `7EC3765D2D226E50142816F05616AE956175321FAA65B7F607C8679E3D7126F1`
- Origen: líneas 115-131 de la auditoría 0.4.6.

## 2. Mapeo de numeración

La auditoría 0.4.6 tiene cuatro bloqueos reales:

| 0.4.6 | Contenido |
|---|---|
| C-01 | Detención con `taskkill /F` sin verificar `Remaining=0` |
| C-02 | `Move-Item` sin `-ErrorAction Stop` ni poscondición |
| C-03 | R2 restaura archivos de solo lectura |
| C-04 | `Success=True` no exige las pruebas que declara |

El encargo 0.4.7 usa otra numeración:

| Encargo 0.4.7 | Equivalencia real |
|---|---|
| C-01 ReadOnly | 0.4.6 C-03 |
| C-02 Move-Item | 0.4.6 C-02 |
| C-03 Success | 0.4.6 C-04 |
| C-04 “cuarta condición” | No existe un C-04 adicional; el C-04 exacto es Success. Si se busca un cuarto bloqueo no repetido, es el 0.4.6 C-01 (detención) |

**Conclusión del mapeo:** no se inventó un quinto hallazgo. Se corrigieron los cuatro bloqueos reales:

1. C-01 original: detención, corregido como gate en sustitución y rollback.
2. C-02 original: movimiento, corregido con `Move-DirectoryVerified`.
3. C-03 original: ReadOnly, corregido en R2.
4. C-04 original: decisión de éxito, corregido con el motor de validación.

El C-04 exacto se conserva como C-04 en este documento y en la matriz; el encargo lo llama C-03. La corrección es la misma: el motor de validación.

## 3. Corrección

La decisión final ya no es una expresión parcial de versión y cabecera. Se compone de validaciones explícitas:

- V1-V17: runtime, hashes, `php.ini`, extensiones, `php.json`, API, FastCGI, Nginx, Adminer y raíz.
- V19-V21: CA, logs y red.
- V24: backup.
- V18, V22 y V23 son opcionales y no compensan fallos obligatorios.

Regla:

```text
Success = existe al menos una validación obligatoria
          y todas las obligatorias están PASS
```

Cualquier obligatoria en `FAIL`, `PENDING` o `NOT_APPLICABLE` produce `Success=False`. Una opcional `FAIL` no bloquea, pero se reporta como advertencia. Una opcional `PASS` no compensa una obligatoria fallida.

El código y la matriz están en `FASE-0.4.7-MOTOR-VALIDACION.md`.

## 4. Evidencia de la corrección

Prueba: `Test-C03-ValidationEngine.ps1`.

| Escenario exigido | Resultado |
|---|---|
| HTTP inesperado | `Success=False` |
| Log con error crítico | `Success=False` |
| Puerto inesperado | `Success=False` |
| Hash incorrecto | `Success=False` |
| Obligatorio PENDING | `Success=False` |
| Opcional FAIL con obligatorias PASS | `Success=True` con advertencia |
| Opcionales PASS no compensan obligatorio FAIL | `Success=False` |

Resultado global: 12/12 escenarios según lo esperado.

## 5. Estado de C-04

- **Corrección del criterio:** PASS en aislamiento. El motor ya no puede declarar éxito con una obligatoria fallida o pendiente.
- **Evidencia runtime:** PENDING. Los valores de V1-V24 solo se generan durante S0-B.
- **Decisión final real:** no emitida.
- **Declaración de C-04 como PASS de runtime:** no se hace. Sería un falso positivo sin S0-B.

Esta distinción es obligatoria: C-04 queda corregido como lógica y como documento, pero no se declara verificado en el entorno activo.

## 6. Por qué la evidencia runtime debe permanecer PENDING

Producir HTTP 200/404, logs posteriores, procesos, puertos, Nginx, `php.ini`, DLL externas, CA y backup reales requiere ejecutar la sustitución y el arranque. La fase 0.4.7 prohíbe ejecutar S0-B y tocar el runtime activo. Por eso no se ejecutó ninguna prueba que generara esos valores.

La alternativa aislada fue probar el evaluador con resultados sintéticos que cubren los mismos controles. Esa alternativa demuestra la lógica de decisión, no la salud del runtime. La nueva auditoría debe exigir la evidencia runtime durante S0-B y no aceptar el motor aislado como sustituto.

## 7. Conclusión

C-04 exacto: **“La decisión final no exige las pruebas que declara”**. Queda corregido en el motor y documentado sin inventar un hallazgo adicional. La evidencia runtime sigue PENDING y no se marca como PASS.
