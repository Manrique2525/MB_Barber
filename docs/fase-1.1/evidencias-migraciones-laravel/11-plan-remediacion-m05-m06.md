# 11 - Plan de remediación técnica M-05 y M-06 (Fase 1.1)

- **Estado del documento:** análisis y diseño técnico (sin implementación).
- **Fecha de elaboración:** 2026-11-20
- **Base forense:** `docs/fase-1.1/evidencias-migraciones-laravel/10-auditoria-forense-cierre.md`
- **Alcance:** definir remediación de las deficiencias detectadas en M-05 y M-06 para obtener un comportamiento predecible, seguro y verificable en MySQL 8.4 (Laravel/Artisan), sujeto a autorización e implementación posterior controlada.
- **Restricciones respetadas en esta actividad:** no se modificó código, migraciones, pruebas, bases de datos, configuraciones ni documentos anteriores; no se ejecutó Artisan ni SQL; no se crearon bases de datos ni usuarios; no se inició Etapa 2. Único artefacto creado: este documento.
- **Declaración:** este plan **no** declara cerrada la Fase 1.1.

## 1. Diagnóstico de M-05

### 1.1 Artefactos y contexto inspeccionado
- Migración objetivo: `database/migrations/2026_11_19_000002_normalize_email_columns.php`.
- Migraciones relacionadas: `0001_01_01_000000_create_users_table.php` (`users.email` string, **NOT NULL**, **único**), `2026_11_18_000002_add_email_normalized_to_users_table.php` (añade `users.email_normalized` nullable **único** y backfill `LOWER(TRIM(email))`), `2026_11_18_000004_create_customers_table.php` (`customers.email` nullable, `customers.email_normalized` nullable con índice no único `['tenant_id','email_normalized']`).
- Normalizador: `app/Support/EmailNormalizer.php` (`normalize`: `mb_strtolower(trim($email), 'UTF-8')`; `normalizeOrNull`: `null` si entrada `null` o vacía tras `trim`, si no `normalize` y `null` si resultado vacío).
- Consumo en aplicación: `app/Models/User.php` (`saving`: `email = trim(email)`, `email_normalized = EmailNormalizer::normalize(email)`), `app/Models/Customer.php` (fillable incluye `email`, `email_normalized`), `app/Http/Requests/Auth/LoginRequest.php` (autentica por `email_normalized`), `app/Support/CustomerDuplicateDetector.php` (compara `email_normalized` normalizado con `normalizeOrNull`), `app/Http/Requests/App/CustomerRequest.php` (valida `email`).
- Evidencia: `06-validacion-m01-m08.md`, `08-incidencias-y-limitaciones.md`, `10-auditoria-forense-cierre.md`, `m01-m08-ejecucion.log`.

### 1.2 Comportamiento actual y deficiencia (causa raíz)
- `000002.up()` realiza una **prevalidación limitada**: detecta duplicados solo sobre valores ya almacenados en `users.email_normalized` (`whereNotNull + groupBy/having count>1`). No evalúa el valor **resultante** de aplicar `EmailNormalizer::normalize(email)` a cada fila.
- A continuación ejecuta backfill por lotes: `users.email_normalized = EmailNormalizer::normalize((string)$user->email)` y `customers.email_normalized = EmailNormalizer::normalizeOrNull($customer->email)`.
- **Defecto:** si dos registros tienen `email` distintos (o `email_normalized` previos no colisionantes) pero sus correos **normalizan al mismo valor**, la colisión no se detecta preventivamente y el proceso falla durante un `UPDATE` por violación del índice único `users.users_email_normalized_unique` (`UniqueConstraintViolationException`/1062), en lugar de abortar de forma controlada con `RuntimeException` antes de mutar datos.
- **Evidencia observada (M-05 intento 2):** seed con `' user@example.com '` y `'user@example.com'` aceptado en `users.email` (distintos por espacios), `email_normalized` previos no colisionantes pero `normalize/LOWER(TRIM)` prospectivo colisionante → 000002 `FAIL 11.52ms` por 1062 en actualización de `id=1`; migración no registrada y sin mutación parcial final observable en los valores verificados. El control fue reactivo (BD), no preventivo (aplicación/migración).
- **Caso literal del plan:** `User@Example.com` vs `user@example.com` no fue reproducible porque `users.email` es único y la collation impidió la coexistencia de variantes solo por mayúsculas (1062 en `users.users_email_unique` al sembrar). La restricción previa de `email` reduce pero no elimina el espacio de colisiones al normalizar (p.ej. espacios, y en general cualquier diferencia que colapse bajo la regla de normalización y que haya pasado a almacenamiento).

### 1.3 Riesgos funcionales y técnicos
- Dependencia de rechazo tardío por índice único: diagnóstico menos controlado, acoplamiento al motor/orden de escritura y posible ambigüedad operativa.
- Mensajería actual de prechequeo (`implode` de valores normalizados) expone correos (PII/sensibles) si se activa.
- Posible divergencia de criterio entre SQL histórico (`LOWER(TRIM)` en 18_000002) y PHP (`mb_strtolower(trim, UTF-8)`); el resultado objetivo de 000002 es el de PHP, por lo que la detección debe alinearse al valor **efectivamente escrito**.
- Acoplamiento de la migración a `App\Support\EmailNormalizer`: si la clase cambia o desaparece, la reproducibilidad de ejecuciones futuras de la migración se ve comprometida (riesgo de mantenibilidad histórica).

## 2. Diagnóstico de M-06

### 2.1 Artefactos y contexto inspeccionado
- `2026_11_19_000002_normalize_email_columns.php` (`up`/`down`).
- `app/Support/EmailNormalizer.php` y columnas/índices: `users.email_normalized` (nullable, **único** global), `customers.email_normalized` (nullable, **índice no único** `(tenant_id,email_normalized)`), `customers.email` nullable, `users.email` NOT NULL único.
- Evidencia: `06-validacion-m01-m08.md`, `07-rollback.md`, `10-auditoria-forense-cierre.md`, `m01-m08-ejecucion.log`, `m01-m08-completion.log`.

### 2.2 Comportamiento actual y deficiencia (causa raíz)
- **`up()` (correcto en objetivo funcional observado):** recalcula `users.email_normalized = normalize(email)` y `customers.email_normalized = normalizeOrNull(email)` por lotes. Mapeos clave: vacío/solo espacios en customers → `null` (`normalizeOrNull`); `users.email` es NOT NULL pero `normalize` de cadena vacía produciría `''` (no `null`).
- **`down()` (no restaurativo/no equivalente):** asigna masivamente `LOWER(TRIM(email))` a ambas tablas, sin validaciones, sin restaurar valores previos al `up` y usando semántica distinta a `normalizeOrNull` para vacíos.
- **Evidencia observada (M-06):**
  - Pre-`up`: `users.email_normalized` en `NULL` para las filas sembradas; post-`up`: `foo@bar.test`, `baz@qux.test`.
  - Post-`down` (EC 0, migración desregistrada): `users.email_normalized` permaneció en `foo@bar.test`, `baz@qux.test` (no restauró `NULL`), evidenciando que `down` recompone desde `email` y **no** revierte al estado almacenado anterior.
  - `customers`: email vacío `''` → `NULL` tras `up` (`normalizeOrNull`) → `''` tras `down` (`LOWER(TRIM(''))`), divergencia semántica documentada.
- **Clasificación forense:** rollback técnicamente ejecutado (código de salida 0, registro revertido) pero **no reversible funcionalmente** al estado previo y **no plenamente seguro** como operación genérica.

### 2.3 Hallazgos específicos de reversibilidad y seguridad
| Aspecto | Diagnóstico |
|---|---|
| Fuente de verdad | `email` se conserva; `email_normalized` es derivado. El valor previo de `email_normalized` (pre-000002) **no se preserva**. |
| Vacío vs `NULL` | `normalizeOrNull` → `null` para vacío/espacios; `LOWER(TRIM(''))` → `''`. Divergencia real en customers. |
| NULL | `LOWER(TRIM(NULL))` y `normalizeOrNull(NULL)` → `NULL` (compatible). |
| Unicidad en restauración | `down` no verifica colisiones; en `users` (índice único) un recomputado masivo podría fallar con 1062 según datos. `customers` no tiene unique sobre `email_normalized` (solo índice). |
| Paridad de regla | `down` usa SQL (`LOWER/TRIM`), `up` usa PHP (`mb_strtolower/trim` UTF-8, `normalizeOrNull`); posible diferencia en casos Unicode extremos/collation. |
| Idempotencia | `down` determinista respecto de `email` actual, pero no idempotente como “inverso” de `up` ni seguro ante colisiones. |
| Modificaciones posteriores a `up` | Si `email`/`email_normalized` cambian tras `up` (modelo, requests, datos), cualquier restauración “al pasado” puede ser inconsistente con el estado vigente; un recomputado desde `email` preserva consistencia derivada pero no historial. |
| Pérdida de información | No se pierde `email`; se pierde la representación previa de `email_normalized` y no hay snapshot, por lo que la restauración histórica exacta no es demostrable con la información actual. |

## 3. Alternativas evaluadas

### 3.1 M-05 — Estrategia de detección preventiva

| Alternativa | Descripción | Ventajas | Riesgos / desventajas | Valoración |
|---|---|---|---|---|
| M5-A. Prechequeo en memoria (PHP) con regla congelada en migración | Calcular, antes de cualquier `UPDATE`, el valor normalizado prospectivo por fila (`normalize`/`normalizeOrNull` equivalentes, lógica replicada/fijada en la migración) y detectar colisiones por agrupación. Abortar con `RuntimeException` listando identificadores (ids y, si aplica, `tenant_id`/`public_id`) y conteos por grupo, sin exponer correos. | Cumple requisito: detecta según regla real aplicada, identifica todos los afectados, aborta antes de mutar, no depende del rechazo por índice único, no fusiona ni relaja restricciones. Reproducible (sin dependencia de clases de app mutables). | Requiere cargar/iterar valores necesarios (chunking + mapa de `valor_normalizado -> ids`); consumo de memoria proporcional a claves únicas en escenarios extremos (mitigable). Debe mantener paridad exacta con la regla canónica. | **Recomendada**. |
| M5-B. Prechequeo usando `App\Support\EmailNormalizer` | Igual que M5-A pero invocando la clase de aplicación. | Paridad inmediata con la app en el momento actual. | Rompe reproducibilidad futura de la migración si la clase cambia/elimina; acoplamiento no deseado en migraciones históricas. | No recomendada como mecanismo principal. |
| M5-C. Prechequeo delegado a servicio compartido de dominio | Extraer lógica a servicio invocado por migración y app. | Reutilización conceptual. | Introduce dependencia de componente que puede evolucionar; mayor impacto y no elimina el riesgo de deriva histórica salvo versionado/duplicación congelada. | No recomendada para la migración; aceptable solo si la migración conserva copia congelada de la regla. |
| M5-D. Confiar en índice único / prechequeo SQL parcial | Mantener o ampliar chequeo SQL (`LOWER(TRIM)`/agrupaciones). | Simple. | No cumple detección preventiva según regla PHP efectiva en todos los casos; depende de BD o es incompleto (caso observado). | **Descartada** (no cumple requisito). |

**Consideraciones transversales M-05:** `users` (unique global en `email_normalized`, `email` NOT NULL) es el dominio crítico de colisión bloqueante; `customers` carece de unique en `email_normalized` (índice no único) por lo que no hay violación de restricción, pero pueden existir duplicados lógicos — el prechequeo debe, como mínimo, garantizar ausencia de colisiones que violen restricciones existentes y, de forma explícita, evaluar/reportar colisiones en `customers` si la regla de negocio las considera conflictivas (recomendado: detectar y reportar; la decisión de abortar por customers debe quedar definida, por defecto abortar si se pretende unicidad lógica futura o mantener consistencia, documentándolo; técnicamente la restricción bloqueante hoy es `users`). La regla debe tratar `null`/vacío conforme a `normalizeOrNull`/`normalize` según tabla.

### 3.2 M-06 — Estrategia de reversibilidad

| Alternativa | Descripción | Pérdida de información | Compatibilidad despliegues existentes | Seguridad ante colisiones | Consistencia índices únicos | NULL/vacío | Fallo parcial | MySQL 8.4 | Migraciones futuras | Complejidad operativa | Valoración |
|---|---|---|---|---|---|---|---|---|---|---|---|
| **A. Preservar original y restaurar** | En `up`, añadir columna(s) de respaldo (p.ej. `email_normalized_pre_000002` nullable) en `users`/`customers`, copiar valor previo de `email_normalized`, luego normalizar. En `down`, restaurar desde respaldo y eliminar columna(s). | Minimiza pérdida respecto al estado inmediato pre-`up` si no hay mutaciones intermedias y si el respaldo se conserva íntegro. No recupera información si el respaldo se corrompe o no refleja intervenciones externas. | Requiere cambio de esquema (DDL) y consideración de entornos ya migrados (necesitaría migración correctiva nueva, no reescritura histórica). En MySQL 8.4 DDL implica commit implícito. | `up`: prechequeo M5-A sigue siendo necesario. `down`: restaurar puede reintroducir valores que colisionen bajo constraints actuales solo si el estado previo era inconsistente (inusual), pero debe verificarse; riesgo principal es inconsistencia con `email` actual si hubo cambios. | Debe respetar unique de `users`; restauración masiva podría fallar si datos cambiaron a estado conflictivo (requiere validación previa). | Puede preservar semántica previa (incl. `NULL`/`''` tal como estaban). | DDL auto-comprometido complica atomicidad total; requiere orden idempotente y manejo de reentradas. | Compatible, con atención a DDL online/locking según tamaño. | Añade columnas temporales/de respaldo a gestionar; futuras migraciones deben conocerlas. | **Alta** (esquema, datos, estados intermedios, coordinación). | **No recomendada** como solución completa por riesgo de inconsistencia ante mutaciones posteriores y complejidad transaccional; viable solo como medida acotada si se exige restauración histórica exacta y se aceptan sus límites. |
| **B. Irreversible explícita y rollback protegido** | `up`: normalización con prechequeo preventivo (M5-A) y transformación determinista. `down`: **no** realiza cambios destructivos ni reconstructivos engañosos; aborta de forma controlada (`RuntimeException`) indicando que la migración no es reversible porque el estado previo no está preservado y que la recuperación requiere estrategia operativa (restauración desde respaldo externo/forward-fix), sin afirmar restauración. | Se reconoce explícitamente: no se restaura estado previo perdido. La fuente `email` permanece intacta. | Para entornos ya ejecutados, requiere nueva migración/remediación versionada (no alterar historial aplicado). `down` fallará si se invoca: impacto en procedimientos de rollback automático. | Elimina riesgo de corrupción/colisión introducida por `down`. | Preserva índices/estado vigente. | No aplica transformación en `down`. | `down` sin escrituras evita fallos parciales de datos. | Totalmente compatible. | Neutral (no añade artefactos). | **Baja** técnicamente, **media** operativa (gestión de rollback). | **Recomendada** por seguridad, honestidad y predictibilidad. |
| **C. Re-sincronización determinista (no restaurativa)** | `down`: recalcula `email_normalized` desde `email` usando la regla canónica (alineada a `normalize`/`normalizeOrNull`, congelada) para dejar estado derivado consistente con la fuente, documentando que **no** restaura valores históricos previos. Opcionalmente con prevalidación de colisiones antes de escribir. | No recupera histórico pre-`up`; mantiene derivado coherente con `email` actual. | Similar a B para entornos ya migrados (requiere remediación nueva). Permite ejecutar `down` sin excepción pero sin “deshacer” semánticamente. | Mejor que estado actual si incluye prechequeo y paridad PHP; aun así un `down` puede fallar si `email` actual genera colisiones (debe abortar antes de mutar). | Requiere respetar unique `users`; posible fallo legítimo si datos vigentes colisionan. | Puede alinearse a `up` (recomendado) evitando divergencia vacío/NULL. | Necesita prechequeo + escritura atómica por tabla/alcance para evitar parciales. | Compatible. | Puede confundir expectativas de “rollback”; debe documentarse como no inverso. | Media. | **Parcialmente aceptable** solo si se prohíbe interpretarlo como restauración y se exige prechequeo; inferior a B en claridad de irreversibilidad, superior al `down` actual en seguridad/consistencia. |

### 3.3 Evaluación comparativa resumida
- **M-05:** M5-A satisface los requisitos obligatorios (detección completa prospectiva, alineada a la regla efectiva, antes de mutar, sin exposición de PII, sin depender del índice único, sin fusionar/relajar). M5-D es insuficiente.
- **M-06:** A no garantiza restauración fiable ante mutaciones posteriores y añade complejidad/DDL; B elimina riesgo de rollback corruptivo y es coherente con la pérdida de información; C mejora seguridad respecto del estado actual pero puede inducir falsa percepción de reversibilidad. Dado que “no debe afirmarse reversibilidad cuando la información original ya se perdió”, **B** es la alternativa alineada.

## 4. Solución recomendada

### 4.1 Recomendación M-05 (detección preventiva obligatoria)
Adoptar **M5-A**: prechequeo preventivo exhaustivo, ejecutado **antes de cualquier operación de escritura** de datos en `up()`.

**Diseño propuesto (a implementar en fase autorizada):**
1. **Congelar la regla de normalización en la migración** (funciones/métodos privados o helper interno del archivo) con paridad funcional exacta respecto de `EmailNormalizer` vigente:
   - `normalize(email) = mb_strtolower(trim((string)email), 'UTF-8')`.
   - `normalizeOrNull(email) = null` si `email` es `null` o `trim((string)email)===''`; si no `normalize`; si resultado `''` entonces `null`.
   - Justificación: reproducibilidad histórica de la migración e independencia de cambios futuros en `app/Support/*`.
2. **Recolectar y evaluar prospectivamente (solo lectura):**
   - `users`: iterar por lotes (`chunkById`/cursor ordenado) leyendo `id`, `email` y calcular `valor_objetivo = normalize(email)`. Construir mapa `valor_objetivo -> [ids]` (y conservar total de filas evaluadas).
   - `customers`: calcular `valor_objetivo = normalizeOrNull(email)`. Construir mapa análogo para detección/reporting (al menos para análisis; ver política de aborto abajo).
   - Considerar también `email_normalized` existente solo como contexto informativo si se requiere, pero la colisión relevante es la del **valor que se escribirá**.
3. **Detección de colisiones:**
   - **Bloqueante obligatorio:** cualquier `valor_objetivo` no nulo en `users` asociado a más de un `id` (viola unique). Incluir también el caso de valor vacío `''` si llegara a producirse (tratarlo como valor comparable, aunque `users.email` NOT NULL y `normalize` normalmente no lo genera desde emails válidos; no asumir).
   - **`customers`:** no existe unique en `email_normalized`; se recomienda detectar grupos colisionantes por `(tenant_id, valor_objetivo)` y/o global según criterio de negocio y **reportarlos**. Propuesta prudente: reportar siempre; abortar si se define como invariante de consistencia de datos (decisión documentable). Mínimo requerido: no introducir violaciones de restricciones existentes.
   - Escenarios cubiertos: iguales, mayúsculas/minúsculas, espacios, vacíos (`null`/`''` → `null` en `normalizeOrNull`), `email_normalized` previamente informado, históricos, y cualquier diferencia que colapse bajo la regla PHP aplicada.
4. **Reporte y aborto (antes de mutar):**
   - Si hay colisiones bloqueantes: lanzar `RuntimeException` **antes** del primer `UPDATE`.
   - Mensaje sin PII: incluir tabla, cantidad de grupos y filas afectadas, y por grupo identificadores **no sensibles** (p.ej. `users.ids=[1,5]`, tamaño del grupo, y opcionalmente una huella no reversible del valor normalizado como `hash_sha256`/prefijo, nunca el correo ni el valor normalizado en claro). Ejemplo de forma: `"No es posible normalizar: colisiones detectadas en users.email_normalized (grupos=N, registros=M). ids_por_grupo: [[1,5],[8,9]]"`.
   - No realizar fusión/eliminación automática; no relajar restricciones.
5. **Ejecución de escritura (solo si no hay conflictos):**
   - Realizar updates en una estrategia que evite modificaciones parciales observables: preferir transacción de BD para el bloque DML (`DB::transaction`) dado que no hay DDL en `up()`; si se mantienen chunks, asegurar que el fallo revierta todo lo ejecutado dentro de la transacción.
   - Mantener orden y alcance: actualizar `users` y `customers` conforme a la regla congelada. Revalidación defensiva opcional post-cálculo (no sustituye la preventiva).
6. **Paridad MySQL/PHP:** la detección y el valor escrito deben basarse en la misma función PHP congelada sobre `email` origen, eliminando dependencia del comportamiento de `LOWER/TRIM` de MySQL para la decisión de colisión.

### 4.2 Recomendación M-06 (reversibilidad honesta y segura)
Adoptar **B (irreversible explícita con rollback protegido)**, complementada con corrección de consistencia en `up` (vía M5-A) y documentación operativa.

**Diseño propuesto (a implementar en fase autorizada):**
1. **`up()`:** aplicar normalización con prechequeo preventivo y escritura segura (según 4.1). Mantener semántica: `users -> normalize(email)`, `customers -> normalizeOrNull(email)`. No afirmar capacidad de restauración histórica.
2. **`down()`:**
   - **No** intentar reconstruir valores previos ni aplicar transformaciones masivas derivadas (`LOWER(TRIM)`) que puedan ser incorrectas o inseguras.
   - Abortar inmediatamente con `RuntimeException` controlada y explícita, por ejemplo: `"Migración irreversible: 000002 no restaura valores previos de email_normalized (posible pérdida de estado histórico y diferencias NULL/vacío). Revertir requiere restauración desde respaldo verificado o migración correctiva forward; no se ejecutan cambios."`
   - Ejecutarse antes de cualquier escritura; dejar esquema y datos intactos.
3. **Estrategia operativa de reversión (documentada, fuera de `down` automático):** si se requiere retroceso, usar restauración desde backup/replica consistente del entorno correspondiente o una migración correctiva nueva (forward) diseñada y validada con su propio plan; nunca reescribir migraciones ya aplicadas en entornos compartidos.
4. **Justificación frente a A/C:** A no protege ante mutaciones posteriores, es compleja bajo DDL implícito y no asegura consistencia; C mejora el `down` actual pero mantiene ambigüedad de “rollback” y no restaura lo perdido. B es la única que evita afirmar o simular reversibilidad inexistente y elimina riesgo de daño en `down`.

> **Nota:** si, por política operativa, se exige un `down` ejecutable sin excepción, la alternativa aceptable sería **C endurecida** (re-sincronización determinista con prechequeo de colisiones y paridad con `up`, documentando expresamente “no restaura estado histórico”) — esto constituye una **decisión de arquitectura/operación** a confirmar antes de implementación.

### 4.3 Alcance de cambios respecto a historial aplicado
- `000002` ya existe en repositorio y puede estar aplicada en entornos. La remediación **no** debe editar migraciones históricas ya ejecutadas en bases compartidas/productivas; debe materializarse como corrección versionada adecuada al estado de despliegue (p.ej. nueva migración de remediación y/o ajuste condicionado por estado), definido en la fase de implementación autorizada. Este plan define el comportamiento objetivo.

## 5. Archivos que sería necesario modificar posteriormente

> Lista sujeta a ajuste fino en implementación autorizada; no se modifica ninguno en esta actividad.

| Archivo | Cambio previsto (diseño) | Motivo |
|---|---|---|
| `database/migrations/2026_11_19_000002_normalize_email_columns.php` o migración(es) correctiva(s) nueva(s) versionada(s) | Incorporar prechequeo preventivo M5-A, escritura segura y `down` irreversible/protegido (o estrategia aprobada); congelar regla de normalización; reporte sin PII. | Resolver M-05 y M-06 conforme a comportamiento objetivo. |
| `app/Support/EmailNormalizer.php` | Sin cambio funcional previsto; verificar/garantizar que siga siendo la referencia canónica de la app. Opcionalmente documentar contrato (no requerido por diseño). | Mantener paridad conceptual; la migración no debe depender de él en runtime. |
| `app/Models/User.php`, `app/Models/Customer.php` | Sin cambios previstos salvo necesidad de alineación detectada (p.ej. normalización consistente en mutaciones); revisar en implementación. | Coherencia entre datos migrados y escrituras futuras. |
| `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Requests/App/CustomerRequest.php`, `app/Support/CustomerDuplicateDetector.php` | Revisión de consistencia; sin cambios previstos por defecto. | Asegurar uso uniforme de la regla normalizada. |
| `database/factories/*` y pruebas (p.ej. `tests/Feature/*`, `tests/Unit/*`) | **Nuevas pruebas** específicas de remediación (y ajustes solo si fueran estrictamente necesarios y autorizados). | Evidenciar detección preventiva, no mutación parcial, semántica NULL/vacío, colisiones y comportamiento de rollback. |
| `docs/fase-1.1/evidencias-migraciones-laravel/*` | **Nuevos** documentos de evidencia de revalidación (p.ej. ejecución controlada de remediación) en actividad posterior; no modificar 01–10 salvo acta adicional explícita. | Trazabilidad y cierre condicionado. |

No se prevén nuevas dependencias ni cambios arquitectónicos estructurales.

## 6. Riesgos y compatibilidad

### 6.1 Riesgos
| Riesgo | Impacto | Mitigación propuesta |
|---|---|---|
| Colisiones reales en datos históricos (users) | Aborto de migración (intencional) | Prechequeo reporta ids afectados para saneamiento manual previo; no muta datos. |
| Falsa expectativa de rollback tras B | Falla operativa si se ejecuta `down` | Mensaje explícito, documentación operativa y actualización de procedimientos. |
| Divergencia PHP/SQL en edge cases Unicode | Inconsistencia teórica | Usar regla PHP congelada única para decidir y escribir; pruebas dirigidas. |
| Consumo de memoria en prechequeo (tablas grandes) | Degradación/riesgo en ejecución | Iteración por chunks y mapa de claves (no retener filas completas); evaluar volumen antes de ejecutar en entornos reales. |
| Entornos con 000002 ya aplicada | No basta editar archivo histórico | Estrategia de remediación versionada/forward compatible con estado desplegado. |
| Mutaciones concurrentes durante migración | Condiciones de carrera | Ejecutar en ventana controlada; transacción DML y, si aplica, bloqueos apropiados según operación autorizada. |
| PII en reportes | Exposición de datos | Prohibir correos en mensajes; usar ids/grupos/huellas no reversibles. |

### 6.2 Compatibilidad e impacto
- **Laravel/Artisan:** compatible con migraciones estándar; `down` irreversible (B) implica que `migrate:rollback` del batch que la contenga fallará por diseño (comportamiento explícito). Requiere gestión operativa.
- **MySQL 8.4:** DML transaccional en InnoDB; DDL con commit implícito si se introdujera (no requerido en B). Índices únicos existentes se respetan; sin relajación.
- **Modelo User/Customer:** sin cambio estructural previsto; coherencia con `email_normalized` derivado de `email` según regla canónica. `User` ya normaliza en `saving`; `Customer` debe mantener consistencia al persistir (verificación en implementación).
- **Validaciones de correo, registro/inicio de sesión:** login ya opera sobre `email_normalized` (consistente). Validaciones de formato (`email:rfc`) permanecen; la normalización de almacenamiento debe ser uniforme.
- **Normalización en servicios, consultas y búsquedas:** `CustomerDuplicateDetector` y consultas por `email_normalized` se benefician de valores consistentes; no se modifican contratos salvo alineación puntual.
- **Restricciones e índices únicos:** se preservan (`users.email` unique, `users.email_normalized` unique, índices de customers). Ninguna relajación.
- **Migraciones posteriores:** deben asumir `email_normalized` coherente con la regla canónica y la política de irreversibilidad/estado definido.
- **Dependencias/cambios arquitectónicos:** ninguno introducido.

## 7. Casos de prueba

> Pruebas propuestas para implementación y revalidación posterior autorizada (no ejecutadas en esta actividad). Deben correr en entorno/base temporal controlada con migraciones reales por Artisan y datos sintéticos.

| # | Caso | Preparación / condición | Acción | Resultado esperado (criterio) |
|---|---|---|---|---|
| P1 | Email con mayúsculas | Usuario/customer con `Email@Dominio.test` | `up` 000002 (remediada) | `email_normalized` = `email@dominio.test`; sin errores. |
| P2 | Email con espacios | `  user@dominio.test  ` (según tabla/campo) | `up` | Normalizado recortado y en minúsculas según regla; `users.email` respeta constraints existentes. |
| P3 | Email vacío | `customers.email = ''` (y equivalente espacios) | `up` | `customers.email_normalized = NULL` (`normalizeOrNull`), coherente con M-06 observado. |
| P4 | Email NULL | `customers.email = NULL` | `up` | `email_normalized = NULL`. |
| P5 | Colisión tras normalizar (usuarios) | Dos users cuyos `email` difieren pero colapsan bajo regla (p.ej. variantes con espacios que coexistan válidamente en `email`, u otro caso compatible con unique de `email`) | `up` | **Aborto preventivo** con `RuntimeException` controlada, reporte por ids sin PII, **cero** `UPDATE` aplicado (estado de `email_normalized`/datos sin cambios parciales). |
| P6 | Registros modificados después de `up` | Aplicar `up`, luego modificar `email` y/o `email_normalized` vía flujo/modelo | `down` (según política aprobada) / verificación | Con **B**: `down` aborta sin alterar datos. (Si se aprobara C: re-sincroniza desde `email` actual; no restaura histórico). Se verifica consistencia derivada vs fuente y ausencia de corrupción. |
| P7 | Rollback con valores originales preservados | Escenario de alternativa A (solo si se aprobara) | `up` luego `down` sin mutaciones intermedias | Restauración exacta del snapshot pre-`up` y eliminación de artefactos temporales; constraints íntegros. |
| P8 | Rollback no seguro para reconstruir estado anterior | Datos con historial no preservado / mutaciones intermedias | `down` | **B**: aborto controlado sin cambios. (C endurecida: aborta si recalcular genera colisión; nunca afirma restauración histórica). |
| P9 | Restricciones únicas durante restauración | Estado que provocaría colisión al revertir/recalcular en `users.email_normalized` | `down` | Ninguna violación silenciosa: operación bloqueada antes de mutar o no ejecutada (según B/C), BD sin estado inconsistente. |
| P10 | Reejecución y consistencia de migraciones | BD en estado previo/post según corresponda | Reejecutar flujo de migración/`migrate:status`/rollback permitido en entorno limpio | Comportamiento idempotente/determinista donde aplique; sin efectos parciales; resultados reproducibles y trazables. |
| P11 | `email_normalized` previamente informado | Filas con valores previos (p.ej. backfill 18_000002 o valores manuales) | `up` | Recalculo correcto al valor canónico objetivo; detección preventiva si el recalculo produce colisión. |
| P12 | NULL y vacío combinados / colisiones con nuevos datos | Mezcla de `NULL`, `''`, espacios y valores nuevos sintéticos | `up` | Tratamiento conforme a `normalize`/`normalizeOrNull`; detección preventiva de colisiones efectivas. |
| P13 | No dependencia del rechazo por índice único | Caso diseñado para colisionar en valor objetivo | `up` | Falla por prechequeo (`RuntimeException`) y no por 1062 diferido de backfill. |

**Criterio transversal:** en toda prueba fallida controladamente no debe haber modificaciones parciales persistidas (verificable por conteos/valores antes-después y estado de `migrations`).

## 8. Plan de implementación

> Secuencia propuesta para ejecución **posterior** a autorización expresa. No ejecutada.

1. **Definición y aprobación:** confirmar política M-06 (recomendada B; alternativa C endurecida solo si se decide explícitamente) y alcance de abortar/reportar colisiones en `customers`.
2. **Diseño detallado del cambio versionado:** determinar si se remedia mediante nueva migración correctiva (preferente para entornos ya migrados) y/o ajuste aplicable a entornos limpios, garantizando compatibilidad con el historial de despliegue.
3. **Implementación controlada (rama/tarea autorizada):**
   - Incorporar regla de normalización congelada y prechequeo preventivo completo (M5-A) con reporte sin PII.
   - Implementar escritura DML segura (transaccional) y `down` según política aprobada.
   - Añadir/ajustar pruebas automatizadas cubriendo P1–P13 según aplique.
4. **Revisión técnica:** verificación de paridad de regla, ausencia de exposición de PII, no relajación de constraints, y comportamiento ante fallo.
5. **Revalidación en base temporal** (sección 9) con evidencia reproducible.
6. **Documentación de resultados:** nuevo documento de evidencia en `docs/fase-1.1/evidencias-migraciones-laravel/` (sin modificar 01–10) y actualización de criterios de cierre.
7. **Decisión de cierre:** acta formal solo si se satisfacen criterios de aceptación; sin iniciar Etapa 2 ni inferir D-08/D-15/D-20.

## 9. Plan de revalidación

> Diseñado para una actividad posterior autorizada. **No ejecutar** en esta fase.

- **Entorno:** base temporal independiente `mb_barber_migtest_20261119` en MySQL 8.4 (127.0.0.1:3307, instancia autorizada), con función separada de la base de auditoría.
- **Estado inicial:** esquema limpio (sin tablas residuales), verificación de identidad de instancia (`@@version`, `@@port`, `@@server_uuid`, `database()`), y confirmación de permisos mínimos del usuario de prueba.
- **Ejecución:** migraciones reales mediante `php artisan migrate`/`--path`/`migrate:status`/`migrate:rollback` según escenarios, con registro de comandos, marcas de tiempo y códigos de salida.
- **Datos:** exclusivamente sintéticos, cubriendo P1–P13 (válidos e inválidos), incluyendo colisiones prospectivas y casos límite (`NULL`, vacío, espacios, mayúsculas).
- **Pruebas:** flujos válidos, fallos controlados (prechequeo M-05), verificación de `down` según política, y reejecución/consistencia.
- **Verificación de integridad:** conteo y contenido esperado de tablas afectadas, estado de `migrations`, unicidad/índices, ausencia de modificaciones parciales tras abortos, y confirmación de no impacto en bases protegidas (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`).
- **Limpieza final:** dejar la base temporal en estado limpio (o documentar estado final) y rotar credenciales temporales usadas.
- **Evidencias reproducibles:** log de consola, consultas de verificación (resultados), y documento nuevo en `docs/fase-1.1/evidencias-migraciones-laravel/` con referencias cruzadas; preservar `init_reset_20261119_144521.sql`.

## 10. Criterios de aceptación para cerrar M-05 y M-06

### 10.1 Criterios M-05
- [ ] El `up` detecta **preventivamente** todas las colisiones del valor normalizado objetivo (regla canónica congelada) en `users.email_normalized` antes de cualquier `UPDATE`.
- [ ] Ante colisión, aborta con `RuntimeException` controlada, **sin** depender del rechazo por índice único y **sin** modificar datos (ausencia de parciales demostrada).
- [ ] El reporte identifica registros involucrados (ids/grupos/conteos, huella no sensible opcional) **sin** exponer correos ni PII innecesaria.
- [ ] No se fusionan/eliminan registros automáticamente ni se relajan restricciones únicas.
- [ ] Cobertura demostrada para: igualdad, mayúsculas/minúsculas, espacios, `NULL`, vacío, `email_normalized` previo, colisiones históricas/nuevas y paridad PHP definida (P1–P5, P11–P13).
- [ ] Evidencia reproducible en `mb_barber_migtest_20261119` con migraciones reales y resultado trazable.

### 10.2 Criterios M-06
- [ ] `up` produce normalización correcta y consistente (incl. semántica `NULL`/vacío según `normalize`/`normalizeOrNull`).
- [ ] La estrategia de reversibilidad aprobada está implementada y documentada: **no se afirma restauración histórica** cuando la información original no se preserva.
- [ ] **Si B (recomendada):** `down` es protegido/no destructivo, aborta explícitamente sin alterar datos ni índices.
- [ ] **Si C endurecida (alternativa aprobada):** `down` es determinista, alineado a la regla canónica, con prechequeo de colisiones, sin afirmación de restauración histórica y sin divergencia vacío/`NULL` respecto de `up`.
- [ ] Manejo verificado de mayúsculas, espacios, vacío, `NULL`, colisiones, registros modificados post-`up` y reejecución/consistencia (P1–P4, P6, P8–P10 según política).
- [ ] Evidencia reproducible en `mb_barber_migtest_20261119` con verificación de integridad y limpieza final.

### 10.3 Criterio de cierre de fase (condicionado)
- M-05 y M-06 en veredicto **A** (o aceptado formalmente según acta) con evidencias nuevas, sin regresiones en M-01–M-04, M-07–M-08, y sin impacto en bases protegidas. La Fase 1.1 solo podrá declararse cerrada mediante decisión formal posterior.

## Veredicto del plan

**REQUIERE DECISIÓN DE ARQUITECTURA**

**Fundamento:** M-05 cuenta con una solución técnica clara y autorizable (M5-A). M-06 presenta un trade-off que exige decisión explícita: (a) **B — irreversible con `down` protegido** (recomendada por seguridad y honestidad ante pérdida de estado histórico), que implica ajustar procedimientos de rollback, versus (b) **C endurecida — re-sincronización determinista no restaurativa**, que permite un `down` ejecutable pero no inverso y requiere aceptación formal de su semántica, versus (c) **A — preservación/restauración**, de alta complejidad y garantías limitadas ante mutaciones posteriores. La selección de política de reversibilidad y su aceptación operativa deben definirse antes de autorizar implementación y revalidación. Bloqueos técnicos absolutos no identificados; el riesgo se gestiona con la decisión y validación correspondientes. Fase 1.1 no cerrada; se requiere autorización expresa para la siguiente actividad.