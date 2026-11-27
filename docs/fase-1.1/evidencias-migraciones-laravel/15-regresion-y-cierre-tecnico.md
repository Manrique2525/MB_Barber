# 15 - Regresión focalizada y cierre técnico (M-05/M-06)

## 1. Regresión focalizada ejecutada
| Verificación | Comando/alcance | Resultado |
|---|---|---|
| Sintaxis PHP | `php -l` sobre migración objetivo y pruebas nuevas | OK (sin errores) |
| Regresión unitaria de normalización | `php vendor/bin/phpunit tests/Unit/EmailNormalizerTest.php` | **OK** (3 pruebas, 5 aserciones, EC 0) |
| Pruebas focalizadas de migración/remediación | `php vendor/bin/phpunit tests/Feature/EmailNormalizationMigrationRemediationTest.php` (contra `mb_barber_migtest_20261119`, env de proceso) | **OK** (11 pruebas, 160 aserciones, EC 0) tras ajuste de aserciones de prueba para capturar el aborto explícito de `down()`; sin cambios adicionales a la migración |
| Revalidación operativa en MySQL84 | `artisan migrate` (completa), re-ejecución objetivo, `migrate:rollback` objetivo, escenario de colisión sintética (ver `14`) | **OK/controlado** según expectativas M-05/M-06 (EC 0 en caminos correctos, EC 1 controlado en colisión y rollback irreversible) |

## 2. Compatibilidad y componentes revisados
- `app/Support/EmailNormalizer.php`: **sin cambios** (SHA-256 `35B8FA380A22ACD666159C69F5DD6837497DD7D4D313F838E584DEF222F3EFA2`). La migración congela una regla equivalente (`mb_strtolower(trim, UTF-8)` y manejo de nulos/vacíos) para paridad y reproducibilidad histórica sin alterar consumidores (`User`, `Customer`, `CustomerDuplicateDetector`, requests de autenticación/clientes).
- Estructura/constraints relevantes: no se relajaron uniques ni se modificó esquema fuera del flujo esperado de migraciones existentes; el rollback irreversible no ejecuta DDL/DML y preserva datos, estructura e historial de `migrations`.
- No se modificaron `config/*.php`, `.env*`, `phpunit.xml`, dependencias ni otras migraciones.

## 3. Estado final de recursos y seguridad operativa
- `mb_barber_migtest_20261119`: **0 tablas** (limpieza intermedia y final verificadas).
- Bases protegidas (verificación administrativa en MySQL84): `mb_barber` y `mb_barber_testing` con 18 tablas y 10 migraciones cada una; `mb_barber_migration_audit` preservada. Sin afectación a otras bases ni a `MySQL80`/3306.
- Credenciales temporales de `mb_barber_migtest@127.0.0.1` usadas solo en memoria (rotación para ejecución y variables de proceso); no almacenadas en archivos de evidencia ni en código.
- Conservados: `C:\Users\desoft\mysql84-recovery-secure\init_reset_20261119_144521.sql`, `C:\Users\desoft\mysql84-recovery-secure\mysql84_root_credentials_20261119_144521.txt`, `C:\Users\desoft\Downloads\mysql84_root_credentials_20261119_144521.txt`.
- Repositorio: sin commits/push; rama `master` sin HEAD, árbol mayoritariamente no rastreado como al inicio (se agregaron únicamente cambios/código/pruebas/docs de esta remediación).

## 4. Limitaciones, observaciones y riesgos residuales
- **P02 (coexistencia de correos que solo difieren por mayúsculas)**: no reproducible por inserción directa debido a la unicidad/colación previa de `users.email`; el prechequeo y la semántica de normalización cubren el riesgo equivalente (espacios/casos normalizables) y queda documentado en `13`.
- La suite completa del proyecto no fue ejecutada en esta intervención controlada; la regresión realizada es focalizada a M-05/M-06 y a la paridad de `EmailNormalizer`. No se infiere ausencia de regresiones fuera de alcance.
- `down()` es deliberadamente irreversible (alternativa B aprobada): ante necesidad de reversión funcional, la recuperación depende de **backup verificado** o **migración correctiva forward**; esto es comportamiento intencional y documentado, no un fallo.
- Sin evidencia nueva para alterar el estado de decisiones/etapas fuera de alcance (D-08/D-15/D-20, cierre Fase 1/Fase 1.1, inicio Etapa 2).

## 5. Veredicto técnico final (M-05/M-06)
- **M-05: REMEDIADO (técnicamente conforme al alcance aprobado).** Existe detección preventiva exhaustiva, con misma semántica de normalización congelada/paritaria, ejecutada antes de cualquier `UPDATE`; aborta sin PII, sin escrituras parciales, sin fusión/eliminación y sin relajar restricciones; camino sin colisiones e idempotencia verificados.
- **M-06: REMEDIADO bajo alternativa B aprobada (irreversible controlado).** `down()` aborta explícitamente en español antes de cualquier DDL/DML, sin restauración aproximada ni modificación de esquema/datos/historial, con guía de recuperación vía backup verificado o migración correctiva forward.
- **Estado global de esta remediación:** implementación y revalidación completadas en `mb_barber_migtest_20261119` con evidencias `12`–`15`; recursos protegidos intactos y temporal saneado.
- **No se declara Fase 1.1 cerrada. No se inicia Etapa 2.** Cualquier cierre de fase o inferencia sobre D-08/D-15/D-20 requiere evaluación formal fuera de este alcance.
