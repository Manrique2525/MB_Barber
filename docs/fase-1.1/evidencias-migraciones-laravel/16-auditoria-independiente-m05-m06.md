# 16 - Auditoría independiente post-remediación M-05/M-06

## 1. Alcance y restricciones
- Auditoría de **solo lectura** sobre la remediación de M-05/M-06 en database/migrations/2026_11_19_000002_normalize_email_columns.php y evidencias asociadas (12–15).
- No se modificó ningún archivo existente; no se modificó .env*, phpunit.xml ni config/*.php; no se instalaron/actualizaron dependencias; no se modificaron servicios/MySQL/Herd/PHP/Composer/PATH.
- No se ejecutaron migraciones, rollback, DDL, DML, ni pruebas con riesgo de escritura; no se realizaron conexiones de escritura a bases de datos; no se usó SQLite. No se ejecutaron migrate:fresh|refresh|reset|db:wipe ni comandos destructivos de Git.
- No se expusieron contraseñas, tokens, correos reales ni PII. No se crearon commits/push/despliegues.
- **No se declara cerrada Fase 1.1 ni se inicia Etapa 2. No se infiere D-08, D-15 ni D-20.**

## 2. Archivos inspeccionados
- Repositorio/estado: salida de git status --porcelain=v1 -b (rama master, ## No commits yet on master, árbol no rastreado), listado de database/migrations/, 	ests/Unit/, 	ests/Feature/, docs/fase-1.1/evidencias-migraciones-laravel/.
- Código objetivo y referencia:
  - database/migrations/2026_11_19_000002_normalize_email_columns.php (139 líneas, SHA-256 B1BED85F0055476773054657AD83F463AFA5EB928EF66623546F971D0BBC0A88, última modificación registrada 2026-11-20 09:03:43).
  - pp/Support/EmailNormalizer.php (22 líneas, SHA-256 35B8FA380A22ACD666159C69F5DD6837497DD7D4D313F838E584DEF222F3EFA2, sin cambios respecto a referencia inicial declarada).
- Pruebas:
  - 	ests/Unit/EmailNormalizerTest.php (26 líneas, SHA-256 F6607614899E1D9005E7169E8092EFFA5E73AE3F777DAC6E976B3815DDBF5B7F).
  - 	ests/Feature/EmailNormalizationMigrationRemediationTest.php (507 líneas, SHA-256 F7C2FC742BBA7B16366A15BB6824E2B262F8CB51F9C53B5AE4379B79B610EF29).
  - Contexto: 	ests/TestCase.php (base sin RefreshDatabase).
- Evidencias: docs/fase-1.1/evidencias-migraciones-laravel/12-remediacion-m05-m06.md, 13-pruebas-m05-m06.md, 14-revalidacion-mysql84.md, 15-regresion-y-cierre-tecnico.md (y presencia de 01–11, logs).
- Integridad/atribución (observación): el repositorio no tiene commits/HEAD y git status muestra prácticamente todo el árbol como no rastreado (??), incluyendo la migración objetivo, pruebas nuevas y documentos 12–15. No se observan modificaciones rastreadas ajenas; sin embargo, al no existir línea base versionada, no es posible atribuir con certeza absoluta mediante Git qué cambios preexistían frente a esta remediación. La evidencia disponible se basa en hashes/fechas inspeccionados y en la consistencia código↔pruebas↔documentos 12–15.

## 3. Resultado de M-05
**Código inspeccionado:** database/migrations/2026_11_19_000002_normalize_email_columns.php — up() (L8-L41), detectarColisionesProspectivasEnUsuarios() (L53-L114),
ormalizarCorreo() (L120-L123),
ormalizarCorreoONulo() (L129-L138).

| Criterio | Verificación (código) | Resultado |
|---|---|---|
| Prechequeo antes de cualquier UPDATE | up() invoca $this->detectarColisionesProspectivasEnUsuarios() en L12; no hay sentencias de actualización previas. El backfill con update(...) ocurre después, dentro de DB::transaction(...) en L14-L40. | Conforme |
| Cobertura de todos los registros y bloques | Primera pasada: DB::table('users')->select(['id','email'])->orderBy('id')->chunkById(100, ...) (L63-L75) recorre toda la tabla acumulando conteos. Segunda pasada (si hay colisionados): recorre nuevamente toda la tabla por chunkById(100) ordenado por id (L86-L97) para recolectar IDs solo de valores colisionados. No depende de suposiciones de orden entre bloques más allá de la iteración completa por chunkById. | Conforme |
| Valor agrupado = valor escrito | Detección usa
ormalizarCorreo((string) ->email) (L68, L91). Escritura usa
ormalizarCorreo((string) ->email) para users (L23) y
ormalizarCorreoONulo(->email) para customers (L36). Misma regla/ruta para detectar y escribir en users. | Conforme |
| Regla congelada equivalente a EmailNormalizer |
ormalizarCorreo: mb_strtolower(trim(), 'UTF-8') (L122) ≡ App\Support\EmailNormalizer::normalize (L7-L10).
ormalizarCorreoONulo:
ull o vacío-tras-trim →
ull, luego normaliza y ''→
ull (L131-L137) ≡ EmailNormalizer::normalizeOrNull (L12-L21). | Conforme |
| Identificación de todos los grupos | Se marcan todos los valores con conteo > 1 en $valoresColisionados (L71-L73); se construyen grupos para cada valor colisionado y se reporta count() e IDs por grupo (L101-L112). No aborta en el primer hallazgo parcial sin contabilizar el resto. | Conforme |
| Corrección de IDs reportados | Para cada valor colisionado se acumulan (int) ->id de filas cuyo normalizado coincide (L93-L95); IDs ordenados por grupo (sort, L103) y grupos ordenados (ksort, L99). | Conforme |
| Mensaje sin correos/PII | Excepción indica tabla/columna, cantidad de grupos e IDs afectados (L107-L112); no incluye valores de correo ni datos personales. | Conforme |
| Sin escrituras parciales ante colisión | Si hay colisiones se lanza RuntimeException en L107 antes de retornar flujo normal de up(); el bloque de backfill (L14-L40) solo se ejecuta si el prechequeo finaliza sin excepción. | Conforme |
| Sin fusión/eliminación de registros; sin relajar restricciones | No hay DELETE, MERGE, ALTER ni cambios de constraints; solo lecturas en prechequeo y UPDATE de email_normalized en camino exitoso. | Conforme |

**Riesgos/observaciones técnicas (M-05):**
- **Memoria/escalabilidad:** $conteos almacena una entrada por cada valor normalizado único observado en users (cadena normalizada + contador) durante toda la primera pasada (L60-L75); $valoresColisionados/$idsPorValor crecen con los valores en colisión. En tablas grandes con alta cardinalidad de correos el consumo es O(U) en memoria de PHP (además de las cadenas), no una agregación por streaming en SQL. Aceptable para volúmenes moderados, pero es un riesgo de uso de memoria en conjuntos muy grandes.
- **Concurrencia/TOCTOU:** el prechequeo realiza lecturas fuera de la transacción de backfill y no toma bloqueos explícitos; existe ventana entre la verificación (L12) y las escrituras (L14-L40) en la que cambios concurrentes podrían introducir una colisión. La restricción única de BD seguiría impidiendo un estado duplicado persistente (el UPDATE fallaría y la transacción de backfill revertiría sus DML), pero el fallo sería por error de BD y no por el mensaje preventivo controlado. Riesgo inherente al enfoque en entornos con escrituras concurrentes; no resuelto en esta remediación.
- **Alcance del prechequeo:** detecta colisiones prospectivas en users.email_normalized (columna con unique). No calcula colisiones prospectivas en customers (la migración solo normaliza customers).

## 4. Resultado de M-06
**Código inspeccionado:** down() (L43-L51).

| Criterio | Verificación (código) | Resultado |
|---|---|---|
| Excepción explícita antes de DDL/DML | down() contiene únicamente 	hrow new RuntimeException(...) (L45-L50); no ejecuta UPDATE/DELETE/ALTER/DROP/CREATE ni consultas mutantes. | Conforme |
| No modifica datos ni estructura; no elimina registro | Ninguna operación de BD en el método; la eliminación del registro en migrations depende del migrador y solo ocurre en flujo de rollback exitoso (no ejecutado al abortar). | Conforme (por implementación) |
| No restaura valores (LOWER/TRIM) | Ausente toda lógica de restauración aproximada. | Conforme |
| Mensaje en español y guía de recuperación | Mensaje indica irreversibilidad por transformar/normalizar datos, que no se ejecutó cambio de estructura/datos, recuperación mediante **copia de seguridad verificada** o **migración correctiva hacia adelante**, y que no debe usarse migrate:rollback para restaurar originales (desarrollo, pruebas y producción) (L46-L49). | Conforme |
| Compatibilidad/propagación en Laravel 13 | down() lanza \RuntimeException (no capturada internamente). La evidencia operativa documentada en 14-revalidacion-mysql84.md (escenario 3) es consistente con el comportamiento esperado: comando en fallo (EC 1), mensaje de excepción visible y registro de la migración conservado (COUNT(*)=1). No se ejecutó el comando en esta auditoría; la compatibilidad se considera coherente con el flujo estándar del migrador (excepción en down → rollback no exitoso, sin borrado de historial), pero no revalidada en tiempo de ejecución aquí. | Conforme con observación (evidencia documental, no reejecutada) |

## 5. Calidad de las pruebas
**Inspeccionadas:** 	ests/Unit/EmailNormalizerTest.php, 	ests/Feature/EmailNormalizationMigrationRemediationTest.php (+ 	ests/TestCase.php).

- **Alineación con lo afirmado:** las pruebas de feature cubren normalización sin colisión (P01), restricción previa mayúsculas (P02, como limitación estructural), colisión por espacios/simple y múltiple (P03,P06), cruce de bloques (P07, 150 filas), nulos/vacíos en clientes (P04,P05), aborto sin UPDATE users+sin PII+restricción activa (P08-P11), paridad detectado/escrito e idempotencia (P12-P13), rollback irreversible preservando estructura/datos/historial y sin mutaciones (P14,P23) y criterio de no-éxito (P22). Pruebas unitarias validan EmailNormalizer::normalize/normalizeOrNull.
- **Listeners y aserciones:**
  - P08-P11 (L205-L209): listener cuenta sentencias que inician con update \users\` durante migrarObjetivo(); adecuado para verificar ausencia de actualizaciones de users en el camino de aborto (el prechequeo solo lee). No observa explícitamente UPDATE customers u otras mutaciones, aunque el flujo aborta antes del backfill.
  - P14/P23 (L284-L294): listener captura update/delete/alter/drop/create (cualquier tabla) tras migrar el objetivo y durante el intento de rollback; combinado con instantáneas de estructura/datos/migrations ofrece verificación robusta de no-mutación.
- **Instantáneas/estado:** comparaciones ssertSame de instantáneas antes/después en colisiones (P03,P06,P07,P08-P11) y en rollback (estructura, users, customers, presencia en migrations); verificación de migrations ausente/presente según caso. Esto supera la mera comprobación de texto de excepción en los escenarios clave.
- **Seguridad de destino:** segurarBaseTemporal() (L359-L367) omite la prueba si env('DB_DATABASE') es vacío, difiere de la BD real de conexión o no contiene mb_barber_migtest; limpiarEsquema()/	earDown operan solo si la BD real contiene mb_barber_migtest (L369-L389, L42-L44). migrarHastaAntesDeObjetivo/migrarObjetivo ejecutan Artisan::call('migrate', ['--path'=>...]) y, por tanto, escriben en la BD configurada: la protección efectiva depende de que el entorno apunte al temporal autorizado (como se documenta en 13/14). No hay referencia explícita a mb_barber/mb_barber_testing en las pruebas.
- **Determinismo:** datos sintéticos controlados, IDs fijos, limpieza de esquema por prueba; dependen de MySQL8.4/privilegios del temporal (declarado).
- **P02 (precisión):** la prueba inserta en users un segundo correo que difiere solo por mayúsculas y espera fallo por restricción/colación previa, contando 1 fila; **no invoca la migración objetivo ni el prechequeo**. Demuestra la imposibilidad estructural de coexistencia (unicidad/colación de users.email), no la detección por el algoritmo de M-05 para ese patrón literal. La documentación (13/15) lo declara como limitación estructural y remite a P03/P06/P07 para la semántica equivalente; la prueba es consistente con esa delimitación, pero su nombre/alcance debe leerse junto a dicha limitación.

## 6. Integridad de evidencias
| Documento | Afirmaciones verificables (código/pruebas/estado inspeccionado) | Afirmaciones no verificables o solo documentales en esta auditoría | Observaciones |
|---|---|---|---|
| 12-remediacion-m05-m06.md | Cambios descritos en migración (prechequeo, regla congelada, down irreversible), hashes finales/ausencia de cambio en EmailNormalizer, archivos creados, mensajes y comportamiento declarados. | Ejecución real en temporal, rotación en memoria de credenciales, estado 0-tablas final y preservación de bases protegidas (no re-ejecutado). | Consistente con el código inspeccionado. |
| 13-pruebas-m05-m06.md | Existencia y contenido de pruebas P01–P23, guardas de seguridad, cobertura declarada y limitación P02. | Resultados de ejecución (conteos/pases/EC) no reejecutados en esta auditoría (restricción de solo lectura). | Trazabilidad mayormente alineada; P02 correctamente matizado. |
| 14-revalidacion-mysql84.md | Procedimiento descrito compatible con diseño (idempotencia, rollback abortivo, colisión sin parciales/registro). | Identidad de instancia/UUID, salidas de Artisan, EC, conteos de tablas/migraciones y saneamiento a 0 tablas: no comprobados directamente. | Evidencia operativa plausible y coherente con el código, pero dependiente del registro documental. |
| 15-regresion-y-cierre-tecnico.md | Compatibilidad por no-cambio de EmailNormalizer y alcance de pruebas/regresión descrito. | Resultados de php -l, PHPUnit y revalidación; estado final de recursos/bases protegidas y no almacenamiento de credenciales: no revalidados. | Resume hallazgos previos; hereda su carácter documental. |

- **Contradicciones:** no se identificaron contradicciones directas entre código, pruebas y documentos 12–15.
- **Riesgos no documentados o parcialmente documentados:** consumo de memoria O(U) por acumulación de todos los normalizados en PHP y ventana TOCTOU concurrencia prechequeo↔backfill no se detallan explícitamente en 12–15 (se documentan escalabilidad/seguridad de forma general, pero no estos matices). La restricción de no reejecución impide confirmar empíricamente los resultados reportados.

## 7. Riesgos residuales
- **Concurrencia (TOCTOU):** entre prechequeo y backfill pueden ocurrir escrituras concurrentes; la BD evita duplicados finales por unique, pero el fallo puede degradar a error de BD/transaccional en lugar de aborto preventivo controlado.
- **Escalabilidad/memoria:** acumulación en memoria de todos los valores normalizados de users en la primera pasada; potencial presión de memoria en tablas de alta cardinalidad.
- **P02 no ejercitado contra prechequeo:** el caso literal mayúsculas queda cubierto por restricción/colación previa, no por una ejecución comprobada del detector para coexistencia de ese patrón.
- **Verificabilidad operacional:** resultados de pruebas/revalidación y estado de mb_barber_migtest_20261119/bases protegidas provienen de evidencias 13–15 no reejecutadas en esta auditoría de solo lectura.
- **Atribución en Git:** ausencia de commits/HEAD y árbol totalmente no rastreado impiden delimitación histórica estricta vía control de versiones.

## 8. Hallazgos clasificados
- **A (Conforme):** up() ejecuta prechequeo antes de cualquier UPDATE (2026_11_19_000002_normalize_email_columns.php:12,14-40).
- **A:** Detección recorre todos los registros de users por chunkById(100) ordenado por id y detecta colisiones cruzando bloques mediante acumulación global; segunda pasada identifica IDs de todos los grupos colisionados (:58-97,99-105).
- **A:** Paridad valor agrupado/escrito y regla congelada equivalente a EmailNormalizer (:23,36,68,91,120-138; pp/Support/EmailNormalizer.php:7-21).
- **A:** Se reportan todos los grupos e IDs, sin correos/PII, sin escrituras parciales, sin fusión/eliminación y sin relajación de restricciones (:71-73,101-113).
- **A:** down() lanza excepción explícita en español antes de cualquier DDL/DML, sin restauración aproximada y con guía de recuperación backup verificado/migración correctiva forward (:43-51).
- **A:** Pruebas de feature incluyen instantáneas antes/después, verificación de migrations, y listener de mutaciones en rollback (P14/P23) (	ests/Feature/EmailNormalizationMigrationRemediationTest.php:284-316,479-505).
- **B (Conforme con observaciones):** Consumo de memoria O(U) al acumular todos los normalizados y doble recorrido en caso de colisiones; riesgo de escalabilidad en tablas grandes (:60-75,86-97).
- **B:** Ventana TOCTOU entre prechequeo y backfill sin bloqueo explícito; la unique constraint mitiga duplicados persistentes pero no garantiza aborto preventivo controlado bajo concurrencia (:12,14-40).
- **B:** Prueba P02 no ejercita el prechequeo de la migración (valida bloqueo por unicidad/colación previa) y P08 cuenta solo update \users\`; la cobertura real debe interpretarse con las limitaciones documentadas (	ests/Feature/...:65-79,195-209,205-209; 13-pruebas-m05-m06.md).
- **B:** Resultados operativos de 13–15 (ejecución de pruebas, revalidación MySQL84, estados finales y preservación de bases) no son reejecutables/verificables directamente en esta auditoría de solo lectura.
- **B:** Atribución en repositorio no concluyente por ausencia de commits/HEAD y estado totalmente no rastreado (inspección de git status).
- **C (Bloqueante):** Ninguno.

## 9. Veredicto individual
- **M-05: B — Conforme con observaciones.** La implementación cumple los criterios funcionales auditables en código (prechequeo previo a UPDATE, cobertura completa y cross-chunk por acumulación, paridad detectado/escrito con regla congelada equivalente, reporte de todos los grupos/IDs sin PII, sin escrituras parciales ni relajación/fusión/eliminación). Persisten observaciones de escalabilidad de memoria (O(U)) y riesgo TOCTOU bajo concurrencia.
- **M-06: B — Conforme con observaciones.** down() es explícitamente irreversible y aborta antes de cualquier DDL/DML, sin restauración ni modificación de estado, con mensaje en español y guía de recuperación adecuada. La no eliminación del registro de migración y el fallo controlado del comando se sustentan en evidencia documental coherente con el comportamiento esperado del migrador, no reejecutada en esta auditoría.

## 10. Veredicto general de la remediación
- **Veredicto general: B — Conforme con observaciones.** La remediación M-05/M-06 es técnicamente consistente y sustancialmente conforme con los criterios aprobados según inspección de código, pruebas y coherencia de evidencias 12–15. No se identificaron hallazgos bloqueantes (C). Se mantienen riesgos/limitaciones a aceptar y documentar (memoria O(U), TOCTOU en concurrencia, alcance/interpretación de P02 y P08, y dependencia de evidencia operativa no reejecutada en auditoría de solo lectura).
- **Nota:** esta auditoría no autoriza el cierre de Fase 1.1 ni el inicio de Etapa 2.