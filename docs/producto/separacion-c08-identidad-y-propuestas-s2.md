# Separación formal de C-08 y preparación de decisiones S2

## Estado

Documento de nomenclatura, trazabilidad y registro formal de decisiones.

No implementa precios, límites, beneficios, enforcement ni reglas de facturación. No modifica código, migraciones, modelos, base de datos ni el comportamiento de auditoría de S0.

La separación de identificadores fue autorizada por el propietario. `C-07-S2` quedó **APROBADA** el 25 de noviembre de 2026 como modelo conceptual y contrato de versionado de límites. `D-10`, `D-11` y `D-12` fueron **APROBADAS** el 25 de noviembre de 2026 por el propietario del producto como paquete con registro individual. `C-08-S2` fue **APROBADA** el 26/11/2026 por el propietario del producto. El registro formal y los textos íntegros de D-10/D-11/D-12 están en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. El texto aprobado de `C-08-S2` y su registro formal están en `docs/producto/propuesta-resolucion-c08-s2.md`.

## 1. Correspondencia entre las dos C-08 originales

| Identificador histórico | Fuente original | Significado original | Identificador de trabajo | Estado |
|---|---|---|---|---|
| `C-08` comercial | `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:86-94` | «Los cambios de plan no guardan monto, moneda ni regla de prorrateo». Impacto: «si se aprueba prorrateo, no hay soporte para auditar el cobro; si no se aprueba, el campo no es necesario». | `C-08-S2` | **APROBADA el 26/11/2026**. Decisión comercial: monto, moneda, prorrateo, impacto económico y reglas de aplicación de cambios. Texto en `docs/producto/propuesta-resolucion-c08-s2.md`. |
| `C-08` técnico S0 | `docs/producto/cierre-tecnico-contradicciones-s0.md:256-288` | «Auditoría central y fallo cerrado». Clasificación: `RECOMENDACIÓN TÉCNICA`. Contradicción: logger tenant-oriented y best-effort. | `C-08-S0` | Fuente histórica conservada. Su matriz operativa depende de `D-07`. No se modifica en este trabajo. |

Son decisiones independientes. `C-08-S2` no resuelve `C-08-S0`, y `C-08-S0` no autoriza reglas comerciales.

### Correspondencia complementaria de C-07

| Identificador histórico | Fuente original | Identificador de trabajo | Estado |
|---|---|---|---|
| `C-07` comercial | `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-84` | `C-07-S2` | **APROBADA** el 25 de noviembre de 2026. Unidad y enforcement de límites; modelo conceptual y contrato de versionado. |
| `C-07` técnico S0 | `docs/producto/cierre-tecnico-contradicciones-s0.md:232-254` | `C-07-S0` | Fuente histórica conservada. MFA y recuperación ordinaria/excepcional; depende de `D-04` y `D-05`. |

Los `C7`/`C8` de `docs/fase-0.4/**` y los `C-7`/`C-8` de `docs/fase-1.1/**` son homónimos de otros expedientes. Se conservan sin cambio y no se mapean a `C-08-S2` ni a `C-08-S0`.

## 2. Reglas de nomenclatura

1. Los documentos fuente conservan sus identificadores históricos y su texto original.
2. Al citar estas decisiones fuera de su fuente, se usa el identificador calificado: `C-07-S2`, `C-08-S2`, `C-07-S0` o `C-08-S0`.
3. No se renombran silentemente referencias históricas; toda correspondencia queda registrada en este documento.
4. `D-10`, `D-11`, `D-12` y `D-18` conservan sus identificadores. D-10/D-11/D-12 fueron aprobadas posteriormente el 25/11/2026; D-18 conserva su estado y condiciones originales.
5. Esta separación es sólo nomenclatura y alcance. No implica aprobación de alternativas.

## 3. Documentos con ambigüedad detectada

| Documento | Referencias | Tratamiento |
|---|---|---|
| `docs/producto/s2-planes-versiones-parcial.md` | `C-07`/`C-08` en decisiones S2 | Corregido: usa `C-07-S2` como decisión registrada y `C-08-S2` con su estado vigente, con fuentes y enlace a este documento. |
| `docs/producto/matriz-permisos-super-admin.md` | `D-10/C-07` en riesgo P-CAP-09 | Corregido: `D-10/C-07-S2`; nota de nomenclatura añadida. |
| `docs/producto/revision-arquitectura-super-admin.md` | `C-07/C-08` en P-CAP-09 | Corregido: distingue `C-07-S2`/`C-08-S2` de `C-08-S0`. |
| `docs/producto/arquitectura-super-admin-saas.md` | `C-07/C-08` en varias secciones | Corregido: identificadores calificados en referencias S2/S3. |
| `docs/fase-0.6.1/01-matriz-decisiones.md` | Matriz original de decisiones | Conservada; nota de nomenclatura añadida sin alterar filas históricas. |
| `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md` | Registro de pendientes | Conservado; nota de nomenclatura añadida sin alterar filas históricas. |
| `docs/producto/decisiones-propietario-s0-super-admin.md` | `C-07`, `C-08`, `C-09` | No modificado: expediente S0 histórico. La correspondencia queda aquí registrada. |
| `docs/producto/cierre-tecnico-contradicciones-s0.md` | `C-08` técnico | No modificado: fuente original de `C-08-S0`; su comportamiento no se cambia. |
| `docs/fase-0.4.*`, `docs/fase-1.1/**` | Homónimos de otros expedientes | No modificados; no pertenecen a este espacio de decisión. |

## 4. Registro formal de aprobación: `C-07-S2` — Unidad y enforcement de límites de planes

| Campo | Registro |
|---|---|
| Identificador | `C-07-S2` |
| Nombre | Unidad y enforcement de límites de planes |
| Estado | **APROBADA** |
| Autoridad de aprobación | Propietario del producto |
| Fecha de aprobación | 25 de noviembre de 2026 |
| Alcance | Modelo conceptual y contrato de versionado de límites |
| Trazabilidad | Fuente original: `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-84`; propuesta P-10: `docs/fase-0.6.1/04-propuesta-de-resolucion.md:196-210` |
| Restricción | No autoriza implementación, cobros, bloqueos, avisos, enforcement operativo ni aplicación de límites |
| Dependencias | `D-10`, `D-11` y `D-12` quedaron aprobadas por separado el 25/11/2026, como paquete con registro individual |

**Resolución aprobada:**

1. Cada límite de un plan tendrá una unidad explícita mediante `limit_unit`.
2. Cada límite tendrá un tipo de enforcement mediante `enforcement`, con los valores conceptuales `hard` o `soft`.
3. `limit_unit` y `enforcement` formarán parte de la versión inmutable del plan. Cada publicación conservará los valores vigentes en esa versión.
4. Las reglas que determinan qué sucede al alcanzar o superar un límite estarán separadas de los datos descriptivos y versionados del plan.
5. Las versiones históricas conservarán sus unidades y tipos de enforcement originales, sin que las modificaciones de versiones posteriores alteren su contenido.
6. Esta aprobación define el modelo conceptual y el contrato de producto. NO autoriza todavía cobros, bloqueos, avisos, enforcement operativo ni aplicación de límites. Estos comportamientos dependerán de D-10 y de las decisiones relacionadas.

**Fuente original conservada** (`docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-84`):

> «Los límites de plan no tienen unidad ni tipo de enforcement». Impacto: «un límite de 5 puede significar sucursales, usuarios o citas; el backend no puede validar de forma determinista». Resolución propuesta: «añadir `limit_unit` y `enforcement` (`hard`/`soft`) al modelo futuro; el MVP puede usar catálogo de features validado en aplicación».

## 5. Registro individual: `D-10` — Límites y excesos

**Estado:** **APROBADA** el 25/11/2026 por el propietario del producto, como parte del paquete D-10/D-11/D-12 con registro individual. Texto íntegro en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. No se autoriza implementación ni cobro por exceso.

**Definición original** (`docs/fase-0.6/10-decisiones-pendientes-y-riesgos.md:105-112`): «¿Qué pasa al exceder sucursales, usuarios, citas o programas? ¿Bloqueo, aviso, cobro o reducción?» Recomendación documentada: «límites duros estructurales y blandos de actividad con aviso, hasta aprobar facturación por uso».

**Alternativa híbrida documentada** (`docs/fase-0.6.1/02-analisis-detallado.md:368-386`, `docs/fase-0.6.1/04-propuesta-de-resolucion.md:198-205`):

| Categoría | Recursos según la fuente | Comportamiento propuesto |
|---|---|---|
| Duros estructurales | Sucursales, usuarios activos, programas. | Aviso al 80 % y bloqueo al 100 %. |
| Blandos operativos | Citas o actividad mensual. | Aviso; sin bloqueo automático por actividad normal. |
| Cobro por exceso | Ninguno en MVP. | Sin facturación automática de excedentes. |

**Implicaciones del aviso al 80 %:**

- Es una señal preventiva, no un bloqueo.
- Requiere definir métrica, periodo y canal de aviso antes de implementar.
- En límites duros, el bloqueo queda reservado al 100 % y debe ser validado en backend.
- En límites blandos, el aviso no detiene la operación.
- Toda validación y aviso deberían registrarse; ninguno genera cobro sin aprobación separada.

**Resolución aprobada:** la alternativa híbrida P-10, con las reglas literalmente registradas en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. Tuvo como prerrequisito conceptual aprobado `C-07-S2` y se aprobó junto con `D-11` y `D-12`.

## 6. Propuesta individual: `C-08-S2` — Prorrateo

**Estado:** **APROBADA** el 26/11/2026 por el propietario del producto. La propuesta detallada y el texto aprobado están en `docs/producto/propuesta-resolucion-c08-s2.md`. Esta aprobación no autoriza implementación.

**Definición original** (`docs/fase-0.6.1/03-contradicciones-y-riesgos.md:86-94`): «Los cambios de plan no guardan monto, moneda ni regla de prorrateo». Resolución propuesta: «mantener D-11 como “sin prorrateo en MVP”; si se aprueba después, agregar monto/moneda/regla en una migración aditiva».

**Alternativas comerciales conservadas** (`docs/fase-0.6.1/01-matriz-decisiones.md:33`, `docs/fase-0.6.1/04-propuesta-de-resolucion.md:214-227`):

| Alternativa | Ventaja | Desventaja / impacto técnico |
|---|---|---|
| Sin prorrateo en MVP | Simple; cambios al siguiente periodo; sin movimientos de dinero no auditados. | Menos flexibilidad para cambios inmediatos. |
| Prorrateo completo | Carga proporcional al periodo consumido. | Requiere monto, moneda, regla, redondeo, factura y auditoría. |
| Crédito proporcional | Mejor experiencia en downgrades. | Requiere ledger de créditos, vencimiento y conciliación. |

**Dependencias:**

- `D-11`: define cuándo es efectivo el cambio de plan.
- `D-12`: define gracia, suspensión y conservación de datos.
- `D-18`: define moneda, unidades menores e impuestos; condiciona montos y redondeo.
- `D-10`: define qué límites cambian con el plan.

**Recomendación inicial:** sin prorrateo en MVP; cambios al siguiente periodo; excepción inmediata sólo manual, con factura y auditoría; sin crédito automático. D-11 quedó aprobada en esos términos; `C-08-S2` fue aprobada el 26/11/2026 por aprobación expresa separada. La propuesta ampliada de moneda, fiscalidad, pagos y créditos está en `docs/producto/propuesta-resolucion-c08-s2.md`, con el texto aprobado conservado íntegramente.

## 7. Orden recomendado de aprobación

1. `C-07-S2`: **APROBADA** como contrato conceptual; sin enforcement operativo hasta `D-10`.
2. `D-10`, `D-11` y `D-12`: **APROBADAS** el 25/11/2026 como paquete por dependencia circular documentada, con registro individual; sin implementación autorizada.
3. `C-08-S2`: aprobada el 26/11/2026 por aprobación separada; la aprobación de D-10/D-11/D-12 no la inició y sigue sin implementación autorizada.
4. `C-08-S0`: expediente técnico separado, sujeto a `D-07`; no condiciona las reglas comerciales S2.

## 8. Verificación de este trabajo

- No se modificó código, migraciones, modelos, requests, controladores ni frontend.
- No se ejecutaron PHPUnit, Artisan, SQL ni consultas a bases de datos.
- No se conectó a ninguna base de datos.
- No se modificó el comportamiento de auditoría de S0 ni la identidad `C-07-S0` (MFA).
- No se hicieron commits, push ni despliegues.

## 9. Registro formal posterior de aprobación: D-10, D-11 y D-12

| Decisión | Nombre | Estado | Autoridad | Fecha | Modalidad |
|---|---|---|---|---|---|
| D-10 | Política de límites | **APROBADA** | Propietario del producto | 25/11/2026 | Paquete D-10/D-11/D-12 con registro individual |
| D-11 | Cambios de plan | **APROBADA** | Propietario del producto | 25/11/2026 | Paquete D-10/D-11/D-12 con registro individual |
| D-12 | Vigencia y renovación | **APROBADA** | Propietario del producto | 25/11/2026 | Paquete D-10/D-11/D-12 con registro individual |

Los textos literales aprobados y el texto de aprobación conjunta están registrados en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. La aprobación del 25/11/2026 no autoriza implementación, cobros automáticos, montos, moneda, créditos ni prorrateo; no aprobó `C-08-S2`, D-20 ni la asociación plan↔organización por inferencia; no modifica D-18, `C-07-S2`, `C-07-S0` ni `C-08-S0`. Registro posterior: `C-08-S2` fue aprobada por separado el 26/11/2026 en `docs/producto/propuesta-resolucion-c08-s2.md`.
