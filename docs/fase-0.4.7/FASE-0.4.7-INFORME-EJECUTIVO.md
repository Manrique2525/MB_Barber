# Fase 0.4.7 - Informe ejecutivo

- **Fecha:** 2026-11-13
- **Alcance:** corrección documental de los bloqueos C-01 a C-04 de la auditoría 0.4.6 y reevaluación para una nueva auditoría independiente.
- **Entorno activo:** no modificado. No se ejecutó S0-B, no se detuvieron servicios, no se sustituyó PHP, no se editó `php.ini`, `php.json`, Nginx, Herd ni el backup.
- **Pruebas:** únicamente en `C:\Users\desoft\AppData\Local\Temp\opencode\fase-0.4.7-tests-20261113-103046`, verificado fuera de las rutas activas de Herd.

## 1. Resultado

Los cuatro bloqueos de la auditoría 0.4.6 quedaron corregidos en el procedimiento y en el motor de decisión, con pruebas aisladas reproducibles. El procedimiento S0-B **no se ejecutó** y sigue sin autorización.

**Clasificación: APTO CON CONDICIONES.**

Esta clasificación no autoriza S0-B. Significa que las correcciones de C-01 a C-04 están documentadas y probadas en aislamiento, pero el procedimiento solo puede presentarse a una nueva auditoría con las condiciones residuales de la sección 5. La nueva auditoría debe verificar esas condiciones antes de cualquier autorización de ejecución.

## 2. Aclaración obligatoria sobre la numeración C-01 a C-04

La numeración del encargo 0.4.7 no coincide con la numeración real de la auditoría 0.4.6. Para no inventar hallazgos ni silenciar bloqueos, se conserva la numeración original y se documenta el mapeo:

| 0.4.6 real | Contenido exacto | Rotulación usada en el encargo 0.4.7 |
|---|---|---|
| C-01 | La detención no verifica procesos antes de mover archivos | No aparece con ese nombre; el encargo usa C-01 para ReadOnly |
| C-02 | Movimientos sin `-ErrorAction Stop` ni poscondición | C-02 |
| C-03 | R2 restaura archivos de solo lectura | C-01 |
| C-04 | La decisión final no exige las pruebas que declara | C-03 |

El C-04 exacto de 0.4.6 es **“La decisión final no exige las pruebas que declara”**. No existe en 0.4.6 un C-04 distinto. El encargo 0.4.7 pide localizar la “cuarta condición” y, a la vez, usa C-03 para el criterio de éxito. Esa cuarta condición distinta, si se busca un bloqueo no repetido, es el C-01 original: la detención no verificada. Por tanto:

1. Se corrige el C-01 original (detención) como precondición de sustitución y rollback.
2. Se corrige el C-02 original (movimientos).
3. Se corrige el C-03 original (ReadOnly), rotulado C-01 en el encargo.
4. Se corrige el C-04 original (decisión de éxito), rotulado C-03 en el encargo; se documenta en `FASE-0.4.7-CORRECCION-C04.md` y se implementa en el motor de validación.

No se creó un quinto hallazgo artificial.

## 3. Correcciones realizadas

| Bloqueo | Corrección | Evidencia aislada | Estado de la corrección |
|---|---|---|---|
| C-01 original: detención no verificada | Espera acotada, comprobación de `taskkill`, `Remaining=0` y puertos 80/9001/9084 cerrados; `throw` si algo queda activo | Gate sintético con 0, 1 y 2 procesos | PASS documental; prueba activa PENDING |
| C-02: `Move-Item` sin control | `Move-DirectoryVerified` con rutas absolutas, destino inexistente, control de anidamiento, misma unidad, `[IO.Directory]::Move` y poscondiciones | 12 casos, incluido el anidamiento real de `Move-Item` | PASS en staging; movimiento activo PENDING |
| C-03 original: R2 ReadOnly | Copia con `-ErrorAction Stop`, limpieza de `ReadOnly` antes y después, verificación de hash, atributo, faltantes y extras; backup permanece ReadOnly | 5 casos, incluido destino existente ReadOnly | PASS en staging; R2 activo PENDING |
| C-04 original: `Success` incompleto | Motor de decisión con validaciones obligatorias y opcionales; `Success` solo si todas las obligatorias están PASS; HTTP, logs, puertos, hashes, procesos, Nginx, `php.ini`, DLL externas, CA y backup son obligatorios | 12 escenarios, incluidos HTTP inesperado, log crítico, puerto inesperado y hash incorrecto | PASS del motor; evidencia runtime PENDING |

## 4. Pruebas aisladas

El detalle completo está en `FASE-0.4.7-PRUEBAS-EVIDENCIAS.md`.

- **C-01 ReadOnly:** 5/5 casos ejecutados; 2 PASS esperados y 3 FAIL esperados detectados correctamente. El caso PASS restauró 5/5 archivos, limpió 5/5 atributos `ReadOnly` del destino y conservó 5/5 atributos del backup. El caso de destino ReadOnly existente también terminó con destino escribible.
- **C-02 movimiento:** 12/12 escenarios ejecutados según lo esperado. El movimiento seguro dejó el origen ausente, el destino presente, 3/3 archivos y sin anidamiento. `Move-Item` sobre un destino existente creó `destino\origen`; `[IO.Directory]::Move` y el procedimiento seguro rechazaron el destino existente.
- **C-03 motor:** 12/12 escenarios. `Success=True` solo en “todo PASS” y “opcional FAIL con obligatorias PASS”. Fueron `False` los casos de fallo crítico, PENDING crítico, HTTP inesperado, log crítico, puerto inesperado, hash incorrecto, crítico no aplicable, ausencia de obligatorias y estado inválido.
- **C-04:** el texto exacto se extrajo de 0.4.6 y se conserva como evidencia. Su corrección se valida mediante el mismo motor de C-03; no se declaró PASS de runtime.

## 5. Condiciones y pendientes para la nueva auditoría

Estos puntos no se presentan como PASS:

1. **C-04 runtime:** los valores reales de HTTP, logs, procesos, puertos, Nginx, `php.ini`, DLL externas, CA y backup solo pueden obtenerse durante S0-B. El motor está probado en aislamiento; la evidencia runtime queda PENDING.
2. **C-01 original activo:** no se detuvieron procesos reales por la restricción de la fase. El gate está probado con datos sintéticos; la detención real queda PENDING.
3. **R2 activo:** la restauración ReadOnly está corregida y probada en staging, pero no se ejecutó sobre el runtime activo. R2 activo queda PENDING.
4. **C-05 a C-08:** no forman parte de las cuatro correcciones de esta fase y no se modificaron. Deben revisarse en la nueva auditoría antes de autorizar S0-B.
5. **Integración con Herd:** no hay sitios de proyecto reales y parte de Herd es bytecode `.jsc`; la compatibilidad sigue siendo inferida, no certificada.
6. **Rollback tras éxito aparente y actualización nativa:** siguen siendo escenarios de la nueva auditoría; no se probaron en activo.

## 6. Estado de los documentos

- `FASE-0.4.7-CORRECCION-ROLLBACK.md`: C-03 original (ReadOnly) y precondición de detención.
- `FASE-0.4.7-CORRECCION-SUSTITUCION.md`: C-02 original y C-01 original como gate de procesos.
- `FASE-0.4.7-MOTOR-VALIDACION.md`: motor y matriz de validaciones obligatorias.
- `FASE-0.4.7-CORRECCION-C04.md`: localización exacta de C-04, mapeo y corrección.
- `FASE-0.4.7-PRUEBAS-EVIDENCIAS.md`: comandos, resultados, hashes y limitaciones.
- `FASE-0.4.7-MATRIZ-REEVALUACION.md`: reevaluación G0-G4 y decisión final.

## 7. Conclusión

La fase 0.4.7 corrige los cuatro bloqueos originales y aporta evidencia aislada suficiente para una nueva auditoría con condiciones. No se ejecutó S0-B ni se alteró el entorno activo. La nueva auditoría debe validar las condiciones residuales y decidir si autoriza o no la ejecución.
