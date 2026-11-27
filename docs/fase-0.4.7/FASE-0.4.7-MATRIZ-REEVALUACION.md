# Fase 0.4.7 - Matriz de reevaluación

## 1. Decisión

**Clasificación: APTO CON CONDICIONES.**

No autoriza S0-B. El procedimiento puede presentarse a una nueva auditoría independiente, pero con condiciones residuales explícitas. Las correcciones C-01 a C-04 están documentadas y probadas en aislamiento; la evidencia del runtime activo, el rollback activo y C-05 a C-08 siguen pendientes.

## 2. Mapeo de bloqueos

| 0.4.6 | Encargo 0.4.7 | Corrección | Evidencia | Estado |
|---|---|---|---|---|
| C-01 detención | C-04 “cuarta condición” (si se busca un bloqueo no repetido) | Gate de procesos/puertos | Gate sintético 0/1/2 | PASS documental; activo PENDING |
| C-02 movimiento | C-02 | `Move-DirectoryVerified` | 12 escenarios | PASS staging; activo PENDING |
| C-03 ReadOnly | C-01 | R2 con limpieza y verificación de atributos | 5 casos | PASS staging; activo PENDING |
| C-04 Success | C-03 | Motor de validación obligatoria | 12 escenarios | PASS motor; runtime PENDING |

No se inventó un C-04 adicional. El C-04 exacto es “La decisión final no exige las pruebas que declara”; el detalle está en `FASE-0.4.7-CORRECCION-C04.md`.

## 3. Matriz de bloqueos

| Bloqueo | Defecto original | Corrección aplicada | Prueba | Resultado | Residual |
|---|---|---|---|---|---|
| C-01 detención | `taskkill` sin verificar procesos ni puertos | Espera, `taskkill`, `Remaining=0`, puertos cerrados, `throw` | Gate sintético | PASS | Detención real PENDING |
| C-02 movimiento | `Move-Item` sin Stop ni poscondición; anidamiento | `[IO.Directory]::Move` con precondiciones y poscondiciones | 12 casos | PASS | Sustitución activa PENDING |
| C-03 ReadOnly | R2 restaura ReadOnly y no lo verifica | Limpieza antes/después, hash, atributo, faltantes/extras, backup intacto | 5 casos | PASS | R2 activo PENDING |
| C-04 Success | `Success=True` omite HTTP, logs, procesos, puertos, Nginx, `php.ini`, DLL, CA y backup | Motor con obligatorias; opcionales no compensan; fail closed | 12 escenarios | PASS motor | Evidencia runtime PENDING |

## 4. Reevaluación G0-G4

| Puerta | Criterio | Estado 0.4.6 | Estado 0.4.7 | Observación |
|---|---|---|---|---|
| G0 - Precondiciones y respaldo | Entorno, backup 91/91, paquete y líneas base verificados | PASS CON OBSERVACIONES | PASS CON OBSERVACIONES | Herd 1.29.0, `autoUpdate:false`, backup 91/91; Herd no auditable por `.jsc` |
| G1 - Paquete y staging | ZIP, hashes, 74 funcionales + `php.ini`, staging aislado | PASS | PASS | Sin cambios en esta fase |
| G2 - Rollback y recuperación | R1/R2 viables, atributos y poscondiciones correctos | FAIL | CONDICIONAL | R2 ReadOnly corregido y probado en staging; R1/R2 activos PENDING |
| G3 - Evidencia y decisión | Criterios completos, verificables, sin falsos positivos | FAIL | CONDICIONAL | Motor C-04 corregido y probado; evidencia runtime PENDING |
| G4 - Integración real | Herd, UI/API, sitios, rollback activo y cierre | PENDING | PENDING | No se ejecutó S0-B; no hay sitios de proyecto reales |

## 5. Condiciones para la nueva auditoría

1. **C-04 runtime:** obtener y evaluar V1-V24 reales durante S0-B. No aceptar el motor aislado como evidencia de salud del runtime.
2. **Detención real:** verificar el gate de procesos y puertos en el entorno activo antes de mover archivos. La prueba sintética no sustituye la detención real.
3. **R1/R2 activos:** probar el rollback en una ventana controlada. El staging ReadOnly no sustituye la restauración activa.
4. **C-05 a C-08:** revisar `php.json` atómico, contradicción hash/directivas de `php.ini`, precondiciones que no abortan y cierre forzado. No se corrigieron en 0.4.7.
5. **Compatibilidad Herd:** mantener como inferida la compatibilidad por `.jsc`/CLI y por el staging; no presentarla como soporte certificado.
6. **Actualización nativa:** mantener `autoUpdate:false`; no ejecutar `php:update 8.4`; no actualizar Herd antes de S0-B.
7. **Sitios reales:** la ausencia de sitios de proyecto limita la validación end-to-end; documentarla en la nueva auditoría.
8. **Autorización:** ninguna de estas condiciones autoriza S0-B por sí sola. Se requiere una nueva decisión independiente.

## 6. Criterios de cierre de la nueva auditoría

La nueva auditoría solo debería aprobar S0-B si:

- Revisa y acepta las correcciones C-01 a C-04 y sus evidencias aisladas.
- Exige la evidencia runtime de C-04 durante la ejecución.
- Exige el gate de procesos/puertos antes de cualquier movimiento.
- Exige R1/R2 activos o un dry-run equivalente aprobado.
- Resuelve o acepta formalmente C-05 a C-08.
- Confirma que no se ejecutó ninguna actualización nativa.
- Define ventana, rollback, responsable y criterio de aborto.

## 7. Evidencia de referencia

| Documento | Contenido |
|---|---|
| `FASE-0.4.7-CORRECCION-ROLLBACK.md` | R2 ReadOnly, R1, gate de detención |
| `FASE-0.4.7-CORRECCION-SUSTITUCION.md` | Movimiento seguro y paso 8 |
| `FASE-0.4.7-MOTOR-VALIDACION.md` | Motor y matriz V1-V24 |
| `FASE-0.4.7-CORRECCION-C04.md` | C-04 exacto y mapeo |
| `FASE-0.4.7-PRUEBAS-EVIDENCIAS.md` | Pruebas, hashes y límites |

## 8. Conclusión

Los cuatro bloqueos originales están corregidos y probados en aislamiento. El procedimiento ya no contiene los defectos que motivaron el `NO APTO` de 0.4.6. Sin embargo, la evidencia runtime, el rollback activo y C-05 a C-08 impiden declararlo listo para ejecución. Por eso la clasificación es **APTO CON CONDICIONES**, no una autorización de S0-B.
