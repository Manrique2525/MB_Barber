# Fase 0.4.6 - Matriz de aprobación

- Fecha: 2026-11-13
- Estado: **auditoría cerrada; S0-B no ejecutado.**
- Decisión: **NO APTO EN EL ESTADO ACTUAL.**
- Alcance de la decisión: solicitud de autorización S0-B, no ejecución.

## 1. Compuertas G0-G4

| Compuerta | Definición | Estado | Evidencia | Falta |
|---|---|---|---|---|
| **G0 - Integridad y procedencia** | Paquete oficial correcto, hash, arquitectura y dependencias | **PASS CON OBSERVACIONES** | ZIP, SHA-256, SBOM, hashes, comparación 79/74/75 | Binarios `NotSigned`; aceptación de procedencia |
| **G1 - Respaldo e integridad** | Backup completo, manifiesto, mapa y restauración en staging | **PASS** | 91/91, 96.941.967 bytes, manifiesto, staging, solo lectura | Nada crítico |
| **G2 - Rollback y recuperación** | R1/R2 viables, sin defectos, con atributos y verificación correctos | **FAIL** | R2 restaura solo lectura; staging 91/91 `ReadOnly`; R1/R2 no probados en activo | C-02, C-03, C-08; rollback activo |
| **G3 - Evidencia y decisión** | Criterios de éxito completos, verificables y sin falsos positivos | **FAIL** | Paso 12 omite HTTP 200/404, logs, procesos, puertos, Nginx, `php.ini`, backup | C-04, C-07 |
| **G4 - Integración Herd** | Herd 1.29.0 ejecuta el runtime oficial de forma real | **PENDING** | Solo prueba aislada; integración real no ejecutada | S0-B |

## 2. Decisión

| Dimensión | Resultado |
|---|---|
| Viabilidad técnica | **Alta** |
| Paquete oficial | **Correcto** |
| Respaldo | **Correcto** |
| Procedimiento | **No seguro en el texto actual** |
| Rollback completo | **No seguro en el texto actual** |
| Integración Herd | **No probada** |
| Clasificación | **NO APTO** |

La clasificación `NO APTO` no significa que el paquete sea incorrecto. Significa que **no se debe solicitar autorización para ejecutar S0-B con el procedimiento y el rollback actuales**.

## 3. Motivos bloqueantes

1. **C-01:** la detención no verifica `Remaining=0` antes de mover archivos.
2. **C-02:** los movimientos no usan `-ErrorAction Stop` ni poscondiciones; pueden anidar el runtime nuevo dentro del antiguo.
3. **C-03:** R2 restaura los 88 destinos no externos, y las DLL externas si difieren, como solo lectura; la verificación de hashes no lo detecta.
4. **C-04:** la decisión final no exige HTTP 200/404, logs limpios, procesos, puertos, Nginx, `php.ini`, DLL externas, CA ni backup.

Sin corregir estos cuatro puntos, no hay autorización posible.

## 4. Condiciones para pasar a APTO CON CONDICIONES

Se puede reevaluar a `APTO CON CONDICIONES` para **solicitar** autorización si se cumplen todas:

### 4.1 Correcciones técnicas

1. **C-01:** `throw` si queda cualquier proceso `Herd`, `nginx` o `php-cgi`; verificar `taskkill` y puertos cerrados.
2. **C-02:** `Move-Item -ErrorAction Stop`; comprobar que `$phpRoot` desapareció; comprobar que el nuevo runtime contiene los hashes oficiales; aplicar lo mismo a R1/R2.
3. **C-03:** limpiar `ReadOnly` en los destinos restaurados; verificar `RestoredReadOnly=0`; comprobar que `php.json` y `config.json` son escribibles; no limpiar el backup.
4. **C-04:** decisión final con HTTP 200 de Adminer, HTTP 404 de raíz, logs sin 500/502/errores PHP/FastCGI, 1 maestro + 4 hijos, Nginx 1.25.2, puertos esperados, `php.ini` correcto, DLL externas/CA y backup 91/91.
5. **C-05:** `php.json` atómico con temporal, validación JSON y `Move-Item`.
6. **C-06:** un solo criterio para `php.ini`; documentar si se exige hash o equivalencia de directivas.
7. **C-07:** precondiciones de backup, `restore-map`, atributos y DLL externas con `throw`.
8. **C-08:** cierre elegante antes de `taskkill /F`.

### 4.2 Condiciones de alcance

9. Autorización escrita y aceptación de que la sustitución **no está soportada**.
10. Ventana de 30 min y responsables de ejecución/rollback identificados.
11. Aceptación de que no hay sitios de proyecto; cobertura limitada a Adminer/raíz.
12. Aceptación de que G4 y el rollback activo se validan durante S0-B.
13. Prohibición de `herd php:update 8.4` y de actualizar Herd durante la ventana.
14. Copia inmediata `php84.old` y rollback R1/R2 disponibles.
15. Criterio de aborto aceptado: cualquier FAIL obliga a rollback.

## 5. Lo que no cambia la decisión

Estas observaciones no bloquean por sí solas, pero deben aceptarse:

- Binarios `NotSigned`.
- `autoUpdate:false` no impide el aviso de PHP.
- `php-versions.latest` puede seguir en 8.4.23.
- `updateAvailable` puede seguir en `true`.
- El CLI del PATH sigue en 8.4.23.
- La API 9001 escucha en `::`.
- El error de licencia de Herd es preexistente.
- No hay soporte del fabricante.

## 6. Reevaluación

La reevaluación debe ser una fase nueva o un anexo auditado de 0.4.6. No se debe editar 0.4.5 y declarar que está corregido sin evidencia. La reevaluación debe incluir:

1. Diff documental de las correcciones.
2. Prueba de `Move-Item` en fallo y en éxito.
3. Prueba de R2 en staging con `RestoredReadOnly=0`.
4. Prueba de la decisión final con un FAIL simulado de HTTP y de logs.
5. Verificación de que el backup sigue 91/91 y de solo lectura.
6. Confirmación de que no se ejecutó S0-B durante la auditoría.

Si las correcciones pasan, la clasificación puede ser:

```text
G0 PASS CON OBSERVACIONES
G1 PASS
G2 PASS DRY-RUN / PENDING ACTIVO
G3 PASS
G4 PENDING
Clasificación: APTO CON CONDICIONES
```

## 7. Aprobación

| Rol | Nombre | Decisión | Fecha |
|---|---|---|---|
| Auditor técnico | | | |
| Responsable de ejecución | | | |
| Responsable de rollback | | | |
| Aprobador del cambio | | | |

La aprobación de esta matriz no autoriza S0-B. Solo documenta que la fase 0.4.6 no aprueba el estado actual y define las condiciones para volver a evaluar.

## 8. Conclusión

**NO APTO EN EL ESTADO ACTUAL.**

El paquete y el respaldo son correctos, pero el procedimiento y el rollback no son seguros. Las correcciones C-01 a C-04 son obligatorias; C-05 a C-08 son necesarias para una aprobación con condiciones. La integración real con Herd y el rollback activo quedan para S0-B.
