# 13 - Pruebas M-05 y M-06 (remediación)

## Entorno de ejecución de pruebas
- PHP 8.4.23 (CLI, Herd) / PHPUnit (vendor/bin/phpunit) / Laravel Framework 13.42.0.
- Pruebas de feature de migración ejecutadas con variables de entorno de proceso apuntando a `mb_barber_migtest_20261119` en `127.0.0.1:3307` (MySQL84, `utf8mb4`/`utf8mb4_unicode_ci`, usuario `mb_barber_migtest@127.0.0.1` con credencial temporal rotada en memoria y no almacenada). Cada prueba limpia el esquema del temporal en `setUp/tearDown` y omite por seguridad si la conexión no apunta a `mb_barber_migtest*`.
- `phpunit.xml` no fue modificado (testing→`mb_barber_testing`); la revalidación/pruebas focalizadas usaron env de proceso.
- Verificación sintáctica: `php -l` OK en migración objetivo y pruebas creadas.

## Resultados ejecutados
| Suite/archivo | Resultado | Pruebas | Aserciones | Observación |
|---|---:|---:|---:|---|
| `tests/Unit/EmailNormalizerTest.php` | OK | 3 | 5 | `php vendor/bin/phpunit tests/Unit/EmailNormalizerTest.php` → EC 0 |
| `tests/Feature/EmailNormalizationMigrationRemediationTest.php` (inicial) | FAIL controlado | 11 (9 OK, 2 errores) | 146 | Fallos por expectativa de manejo de excepción de `Artisan::call` en rollback irreversible; se ajustaron aserciones de prueba (no la migración) para capturar la excepción explícita y revalidar. |
| `tests/Feature/EmailNormalizationMigrationRemediationTest.php` (final) | OK | 11 | 160 | `php vendor/bin/phpunit tests/Feature/EmailNormalizationMigrationRemediationTest.php` → EC 0 |

## Cobertura y trazabilidad (P01–P23)

| ID | Objetivo | Cobertura | Resultado/Evidencia |
|---|---|---|---|
| P01 | Correos distintos sin colisión se normalizan correctamente | `test_p01_correos_diferentes_sin_colision_se_normalizan_correctamente` (feature) | **Pasa**: valores normalizados esperados y migración registrada. |
| P02 | Correos que difieren solo por mayúsculas (caso límite de unicidad) | `test_p02_correos_que_difieren_solo_por_mayusculas_no_pueden_coexistir_por_restricciones_previas` (feature) | **Pasa (limitación estructural documentada)**: la restricción/colación previa de `users.email` impide coexistencia de correos que solo difieren por mayúsculas; el caso literal no es insertable. La semántica preventiva de normalización cubre la colisión prospectiva. |
| P03 | Correos que difieren por espacios provocan colisión preventiva | `test_p03_correos_que_difieren_por_espacios_detectan_colision_preventiva` (feature) + revalidación Artisan `14` | **Pasa**: aborta con mensaje de colisiones prospectivas e IDs `[1,2]` sin PII; sin cambios parciales ni registro de migración. |
| P04 | `customers.email` nulo se conserva como nulo | `test_p04_valores_nulos_en_clientes_se_conservan_como_nulos` (feature) | **Pasa**: `email` y `email_normalized` permanecen `NULL`. |
| P05 | `customers.email` vacío se normaliza a `NULL` | `test_p05_cadenas_vacias_en_clientes_se_normalizan_a_nulo` (feature) | **Pasa**: `email` original `''` preservado, `email_normalized` = `NULL`. |
| P06 | Varios grupos de colisión simultáneos detectados | `test_p06_detecta_varios_grupos_de_colision_simultaneos` (feature) | **Pasa**: reporta `Grupos en colisión: 2` e IDs `[1,2]`, `[3,4]` sin PII; sin escrituras. |
| P07 | Colisiones entre bloques de procesamiento (`chunkById`) | `test_p07_detecta_colisiones_entre_bloques_de_procesamiento` (feature) | **Pasa**: 150 registros, colisión cruzando bloques reportada `[1,150]` sin PII/cambios. |
| P08 | Prechequeo aborta antes de cualquier `UPDATE` | `test_p08_p09_p10_p11_...` (listener de consultas) + revalidación `14` | **Pasa**: 0 sentencias `UPDATE users` observadas; estado idéntico al inicial. |
| P09 | No hay escrituras parciales ante colisión | `test_p03/p06/p07/p08_p09_p10_p11` + revalidación `14` | **Pasa**: instantáneas antes/después iguales; migración no registrada. |
| P10 | Mensaje sin PII (sin correos), con grupos/IDs y contexto | `test_p03/p06/p07/p08_p09_p10_p11` + revalidación `14` | **Pasa**: aserciones verifican ausencia de correos y presencia de grupos/IDs/tabla-columna. |
| P11 | Restricciones únicas permanecen activas/no relajadas | `test_p08_p09_p10_p11_...` (inserción duplicada de `email_normalized` falla tras abortar) + revalidación rollback preserva estructura | **Pasa**: la restricción única de `email_normalized` sigue operativa. |
| P12 | Valor detectado/previsto coincide con el escrito | `test_p12_p13_valor_detectado_coincide_con_el_escrito_y_la_migracion_es_idempotente` | **Pasa**: normalización aplicada en `users/customers` coincide con regla congelada (`trim`+`mb_strtolower`, nulos/vacíos). |
| P13 | Idempotencia segura de la migración objetivo | `test_p12_p13_...` + revalidación `14` (`migrate --path=...` repetido) | **Pasa**: segunda ejecución `Nothing to migrate`, EC 0, sin duplicar registro. |
| P14 | `down()` aborta de forma explícita e irreversible (alternativa B) | `test_p14_p23_...` + revalidación `14` | **Pasa**: excepción/mensaje en español, no DDL/DML mutante, estado/datos/estructura/registro preservados. |
| P15 | Mensaje de `down()` indica recuperación correcta (backup/migración forward) | `test_p14_p23_...` + revalidación `14` | **Pasa**: contiene “copia de seguridad verificada” y “migración correctiva hacia adelante”; indica no usar `migrate:rollback` para restaurar originales. |
| P16 | `down()` no ejecuta cambios antes de abortar | `test_p14_p23_...` (listener de consultas mutantes) + revalidación `14` | **Pasa**: 0 consultas `UPDATE/DELETE/ALTER/DROP/CREATE` observadas. |
| P17 | No restauración aproximada / no `LOWER(TRIM)` destructivo | Revisión de código + `test_p14_p23_...` + revalidación `14` | **Pasa**: `down()` solo lanza excepción; sin lógica de restauración. |
| P18 | Compatibilidad con `EmailNormalizer`/consumidores (no se modifica API) | `tests/Unit/EmailNormalizerTest.php` + `app/Support/EmailNormalizer.php` sin cambios (hash idéntico) | **Pasa**: comportamiento de normalización vigente preservado; migración usa regla congelada equivalente. |
| P19 | No fusión/eliminación automática de registros duplicados | Revisión de código + pruebas de colisión (P03/P06/P07) | **Pasa**: no hay borrados/fusiones; solo detección y aborto. |
| P20 | Sin relajación de uniques/constraints | P11 + revalidación estructural/rollback (P14/P23) | **Pasa**: estructura/índices preservados tras intento de rollback. |
| P21 | Ejecución en base temporal autorizada y aislamiento | Guardia `asegurarBaseTemporal()` en tests + revalidación `14` (identidad UUID/puerto/usuario/schema) | **Pasa**: solo `mb_barber_migtest_20261119` en 3307; protegidas intactas. |
| P22 | Código de salida 0 no implica rollback exitoso si cambia estado | `test_p22_un_codigo_de_salida_cero_no_puede_considerarse_rollback_exitoso_si_el_estado_cambia` + criterio P14/P23 | **Pasa**: el intento aborta explícitamente y el registro de migración permanece. |
| P23 | Rollback no deja falso positivo de éxito/limpieza de historial | `test_p14_p23_...` + revalidación `14` (`migrations` conserva registro objetivo, count=1) | **Pasa**: no aparece “Rolling back migrations: 1” ni “Nothing to rollback” como éxito; historial intacto. |

## Limitaciones de las pruebas automatizadas
- Las pruebas de migración dependen de MySQL8.4/`mb_barber_migtest_20261119` y privilegios disponibles; se omiten por seguridad si la conexión no es la autorizada.
- P02 queda condicionado por la restricción única/colación existente en `users.email` (no permite coexistir correos que solo difieren por mayúsculas), por lo que el prechequeo no puede ejercitarse con ese patrón literal insertado; se valida la semántica equivalente vía P03/P06/P07 y el bloqueo estructural previo.
- No se ejecutó suite completa del proyecto en este paso (ver regresión focalizada y alcance en `15`); no se infiere cobertura fuera de M-05/M-06.
