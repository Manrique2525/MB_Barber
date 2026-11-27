# Registro formal de aprobación y propuestas revisadas — D-10, D-11 y D-12

## Estado del documento

Revisión consolidada del 25/11/2026 del archivo `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. Esta revisión añade el registro formal de aprobación y conserva las propuestas revisadas y las fuentes históricas como trazabilidad.

**Estado oficial:** `D-10`, `D-11` y `D-12` están **APROBADAS** desde el 25/11/2026. Estado histórico de esa aprobación: `C-08-S2` continuaba **PENDIENTE**. Registro posterior: `C-08-S2` fue **APROBADA** el 26/11/2026 por el propietario del producto; texto y registro formal en `docs/producto/propuesta-resolucion-c08-s2.md`.

Este trabajo es documental. No implementa funcionalidades, no crea ni modifica migraciones, no modifica modelos, servicios, controladores, rutas, frontend, permisos, identidades, configuración ni `.env`; no conecta a base de datos y no ejecuta SQL, Artisan ni PHPUnit.

`C-07-S2` permanece **APROBADA** desde el 25/11/2026 como modelo conceptual y contrato de versionado de límites: `limit_unit` y `enforcement` (`hard`/`soft`) forman parte de la versión inmutable del plan. Esa aprobación no autoriza enforcement operativo, avisos, bloqueos ni cobros; las reglas de comportamiento quedan definidas en D-10, sin que ello autorice implementación.

---

## 0. Registro formal de aprobación

| Decisión | Nombre | Estado | Autoridad de aprobación | Fecha | Modalidad |
|---|---|---|---|---|---|
| D-10 | Política de límites | **APROBADA** | Propietario del producto | 25/11/2026 | Aprobación conjunta del paquete D-10/D-11/D-12, con registro individual |
| D-11 | Cambios de plan | **APROBADA** | Propietario del producto | 25/11/2026 | Aprobación conjunta del paquete D-10/D-11/D-12, con registro individual |
| D-12 | Vigencia y renovación | **APROBADA** | Propietario del producto | 25/11/2026 | Aprobación conjunta del paquete D-10/D-11/D-12, con registro individual |

Las tres decisiones se aprobaron como paquete por su dependencia circular documentada. La aprobación fija reglas comerciales y de producto y puede utilizarse como fuente para futuras especificaciones técnicas. No autoriza implementación, cobros automáticos ni cargos por excedentes; no aprueba montos, moneda, créditos ni prorrateo; no aprueba `C-08-S2`, D-20 ni la asociación plan↔organización por inferencia; no modifica D-18, `C-07-S2`, `C-07-S0` ni `C-08-S0`.

### 0.1 Texto aprobado — D-10 — Política de límites

Se aprueba la política híbrida con congelación de crecimiento. Los límites hard son sucursales, usuarios activos y programas de lealtad: al 80 % se emite aviso preventivo; al 100 % se impiden nuevas altas del recurso correspondiente; los recursos existentes continúan operando; no se eliminan datos ni se desactivan recursos automáticamente. Si una organización supera un límite hard por downgrade o por una modificación de plan, se conservan todos sus recursos existentes y se congela exclusivamente el crecimiento del recurso hard excedido. Los límites soft son citas mensuales y actividad mensual: al 80 % y al 100 % se emiten avisos y reportes de consumo, se permite continuar operando aunque se supere el 100 %, no se bloquean nuevas operaciones, no se congela crecimiento y no se generan cargos automáticos. La regla de congelación de crecimiento se aplica exclusivamente a los límites hard. Super Admin dispone de uso, unidad, tipo, versión, umbrales, avisos, excepciones y auditoría; toda excepción es temporal, motivada y auditada. El propietario recibe avisos y acciones claras sin cargo automático. Esta aprobación define reglas de negocio y no autoriza implementación, cobros por exceso ni C-08-S2.

### 0.2 Texto aprobado — D-11 — Cambios de plan

Se aprueba que los cambios de plan sean programados al siguiente periodo por defecto, sin prorrateo ni crédito automático. Los downgrades no son retroactivos; se conservan datos y recursos existentes y, si el uso queda por encima de los límites del plan inferior, se aplica D-10 con congelación exclusiva del recurso hard excedido. El upgrade inmediato sólo puede ejecutarse como excepción manual y requiere consentimiento explícito y verificable del propietario de la barbería, motivo, actor, fecha, versión anterior, versión nueva y auditoría; antes de confirmar debe existir una vista previa del impacto. El upgrade inmediato no implica autorización para cobro automático. Las funcionalidades retiradas dejan de permitir nuevas altas sin borrar datos históricos. Los planes y versiones descontinuadas no se editan ni eliminan; se bloquean nuevas asignaciones y las organizaciones existentes conservan su versión inmutable. Toda acción de Super Admin requiere vista previa, confirmación, motivo, actor, fecha, versión anterior, versión nueva y auditoría, sin impersonación. Montos, moneda, créditos, prorrateo y mecanismo de cobro permanecen fuera de esta decisión y sujetos a C-08-S2 y D-18.

### 0.3 Texto aprobado — D-12 — Vigencia y renovación

Se aprueba un ciclo de vigencia con inicio en la fecha efectiva de la asignación y fin según el intervalo contractual. La renovación es manual o confirmada por defecto; no se autoriza cobro automático. Si vence sin renovación, se aplican 7 días de gracia configurables con acceso completo y avisos al propietario. Después de los siete días de gracia, la organización entra en modo solo lectura: se bloquean altas y modificaciones operativas, nuevas citas y cambios de agenda, nuevas operaciones comerciales, escrituras y procesos de negocio que alteren datos operativos. Se mantienen disponibles inicio de sesión y autenticación, seguridad y recuperación de cuenta, consulta de información, exportación de datos, acceso a información histórica y funciones técnicas necesarias para conservar la integridad y seguridad de la plataforma. El vencimiento comercial no provoca pérdida de datos, eliminación de cuentas ni bloqueo de exportación. La reactivación restaura el acceso al regularizar; si el periodo anterior cerró, inicia uno nuevo sin cobro automático. Una renovación fallida conserva datos, avisa, entra en gracia y posteriormente en modo solo lectura. Los cambios de plan durante un periodo activo se rigen por D-11. Se distinguen cinco estados: vencimiento comercial, periodo de gracia, modo solo lectura, reactivación y retención o eliminación de datos. Esta última queda sujeta a D-20 y no se autoriza automáticamente.

### 0.4 Texto de aprobación conjunta registrado

Se aprueba el paquete formado por D-10, D-11 y D-12 en los términos literales de sus tres textos individuales. La aprobación se concede el 25/11/2026 por el propietario del producto, conserva el registro individual de cada decisión y se fundamenta en la dependencia circular documentada. No autoriza implementación, cobros automáticos, cargos por excedentes, montos, moneda, créditos ni prorrateo; no aprueba C-08-S2, D-20 ni la asociación plan↔organización por inferencia; no modifica D-18 ni sus condiciones, C-07-S2, C-07-S0 ni C-08-S0.

---

## 1. Revisión cruzada realizada

| Fuente | Hecho verificado | Uso en esta revisión |
|---|---|---|
| `docs/fase-0.6/10-decisiones-pendientes-y-riesgos.md:105-129` | D-10, D-11 y D-12 nacen como decisiones abiertas. D-10 recomienda duros estructurales y blandos de actividad; D-12 recomienda no borrar datos sin retención aprobada. | Conserva el alcance original y evita convertir recomendaciones en aprobaciones. |
| `docs/fase-0.6.1/01-matriz-decisiones.md:32-34`, `:64-66` | D-10, D-11 y D-12 forman paquete por dependencias; no se aprueban en bloque por inferencia. | Las tres fueron aprobadas expresamente como paquete el 25/11/2026, con registro individual. |
| `docs/fase-0.6.1/02-analisis-detallado.md:358-467` | D-10 = híbrido; D-11 = cambio a siguiente periodo con excepción manual; D-12 = 7 días de gracia y solo lectura sin borrado. | Base de las reglas definitivas propuestas. |
| `docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-94` | `C-07-S2` = unidad/enforcement; `C-08-S2` = monto, moneda y prorrateo. | No se mezclan comportamiento límite con dinero. |
| `docs/fase-0.6.1/04-propuesta-de-resolucion.md:196-245` | P-10, P-11 y P-12 son propuestas, no decisiones aprobadas. | Se conserva su inspiración sin alterar su significado. |
| `docs/fase-0.6.2/01-registro-de-validacion.md:44` | D-18 está **APROBADA CON CONDICIONES**: moneda única por tenant, ISO 4217, unidades menores enteras, tasas en bps, impuesto configurable con tasa 0 en MVP, snapshots y sin fiscalidad activa. Depende, entre otras, de D-11. | D-18 se usa como contexto monetario, nunca como autorización de prorrateo, cobro ni crédito. |
| `docs/fase-0.6.2/01-registro-de-validacion.md:46` | D-20 está **PENDIENTE**: retención y eliminación de PII. | D-12 prohíbe borrado automático; cualquier retención o eliminación queda sujeta a D-20. |
| `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:959`, `:961`, `:994`, `:1042` | D-20 pendiente; `C-07-S2` aprobada como contrato; `C-08-S2` pendiente en la fecha histórica y aprobada el 26/11/2026; en la fecha histórica D-10/D-11/D-12 no estaban aprobados por inferencia. | Se conservan estados oficiales y límites de autoridad; la aprobación expresa del 25/11/2026 se registra en la sección 0 y la de `C-08-S2` en su propuesta. |
| `docs/producto/separacion-c08-identidad-y-propuestas-s2.md:9-27`, `:51-130` | `C-07-S2` aprobada; `C-08-S2` aprobada el 26/11/2026; `C-07-S0` = MFA/recuperación; `C-08-S0` = auditoría técnica. | Se evita mezclar decisiones comerciales S2 con expedientes técnicos S0. |
| `docs/producto/s2-planes-versiones-parcial.md:22-43` | S2 parcial no implementa precios, moneda, periodos, límites, beneficios ni enforcement. | Las reglas propuestas no se presentan como implementadas. |

No se encontró una contradicción histórica nueva que obligue a reabrir fuentes. Se documentan tres ambigüedades/residuos en la sección 8; ninguna se resuelve unilateralmente.

---

## 2. D-10 — Reglas definitivas propuestas

### 2.1 Principio rector

La política es híbrida: los límites `hard` controlan crecimiento estructural y los límites `soft` controlan actividad sin impedir la operación. **La regla de congelación de crecimiento se aplica exclusivamente a límites `hard`. Ningún límite `soft` congela crecimiento, bloquea operaciones ni genera cargos automáticos.**

### 2.2 Matriz hard/soft

| Límite | Tipo | Aviso al 80 % | Conducta al 100 % | Por encima del límite | Congelación | Datos y recursos | Cobro |
|---|---|---|---|---|---|---|---|
| Sucursales | `hard` | Aviso al propietario y visibilidad para Super Admin. | Impedir nuevas altas de sucursales. | Las sucursales existentes continúan operando. | Exclusivamente el crecimiento de sucursales. | No se eliminan ni desactivan. | Ninguno. |
| Usuarios activos | `hard` | Aviso; sugerir liberar cupos o cambiar plan. | Impedir nuevas activaciones/usuarios del recurso. | Los usuarios activos conservan acceso y operación. | Exclusivamente el crecimiento de usuarios activos. | No se eliminan cuentas ni se retira acceso a los activos. | Ninguno. |
| Programas de lealtad | `hard` | Aviso. | Impedir crear nuevos programas de lealtad. | Los programas vigentes continúan y conservan historial. | Exclusivamente el crecimiento de programas de lealtad. | No se eliminan programas ni datos históricos. | Ninguno. |
| Citas mensuales | `soft` | Aviso informativo. | Aviso y reporte de consumo; sin bloqueo. | La agenda sigue operativa y se puede seguir agendando. | **No aplica.** | No se cancelan citas ni se alteran datos por exceso. | Ninguno. |
| Actividad mensual | `soft` | Aviso informativo. | Aviso y reporte de consumo; sin bloqueo. | La operación continúa aunque se supere el 100 %. | **No aplica.** | No se suspende ni se eliminan datos por exceso. | Ninguno. |

### 2.3 Reglas de enforcement

- Si una organización supera un límite `hard` por downgrade o por una modificación de plan, conserva **todos** sus recursos existentes y se congela **exclusivamente** el crecimiento del recurso `hard` excedido.
- La congelación de un recurso `hard` no impide consultar, editar operativamente, exportar ni utilizar los recursos ya creados.
- Un usuario activo cuenta mientras tenga acceso habilitado; las bajas liberan cupo.
- El conteo y la decisión de bloqueo/congelación se evalúan en backend; la interfaz sólo informa.
- Los límites `soft` producen avisos y reportes, nunca bloqueos, congelación ni cargos.
- Super Admin dispone de uso, unidad, tipo, versión, umbrales, avisos y excepciones. Toda excepción es temporal, motivada, con fecha de fin y auditada.
- El propietario recibe avisos, consecuencias y acciones posibles: liberar recursos, reducir voluntariamente, exportar o cambiar plan. Nunca recibe un cargo por exceso bajo esta decisión.

### 2.4 Estado

`APROBADA` el 25/11/2026 por el propietario del producto. No autoriza implementación ni cobro por exceso.

---

## 3. D-11 — Reglas definitivas propuestas

### 3.1 Principio rector

Los cambios de plan son programados por defecto, sin prorrateo ni crédito automático. El upgrade inmediato es una excepción manual plenamente registrada y no implica autorización de cobro.

### 3.2 Matriz de cambios de plan

| Situación | Vigencia | Datos y recursos existentes | Efecto sobre límites | Dinero | Requisitos |
|---|---|---|---|---|---|
| Upgrade programado | Siguiente periodo por defecto. | Se conservan todos. | Nueva versión aplica desde su fecha efectiva. | Sin prorrateo ni crédito automático. | Vista previa, confirmación, motivo y auditoría. |
| Downgrade programado | Al siguiente periodo; nunca retroactivo. | Se conservan todos. | Si hay exceso, se aplica D-10: congelación exclusiva del recurso `hard` excedido. | Sin prorrateo ni crédito automático. | Vista previa de uso vs nuevos límites y funciones afectadas. |
| Upgrade inmediato | Sólo excepción manual. | Se conservan todos. | Nueva versión aplica desde la fecha de la excepción. | No autoriza cobro automático. | Consentimiento explícito y verificable del propietario de la barbería; motivo; actor; fecha; versión anterior; versión nueva; vista previa de impacto antes de confirmar; auditoría. |
| Exceso tras downgrade o modificación de plan | Efectivo según D-11. | Ninguna eliminación ni desactivación automática. | Congelar exclusivamente el crecimiento del recurso `hard` excedido; los `soft` siguen operando. | Sin cargo automático. | Comunicación al propietario con opciones de reducción voluntaria o cambio de plan. |
| Funcionalidades retiradas | Desde la fecha efectiva del cambio. | Datos históricos consultables y exportables. | No se permiten nuevas altas de esa función. | Sin cargo automático. | Aviso previo y ruta de salida. |
| Plan o versión descontinuada | No se aplica retroactivamente. | Organizaciones vigentes conservan su versión inmutable. | Se bloquean nuevas asignaciones del plan descontinuado. | Sin cargo automático. | No editar ni eliminar versiones publicadas; fecha de descontinuación y ruta de migración. |
| Cambio a mitad de periodo | Programado al siguiente periodo; excepción inmediata sólo manual. | Se conservan todos. | No se reinicia la vigencia por un cambio programado. | Sin cobro automático. | Registro del cambio y auditoría. |

### 3.3 Reglas complementarias

- Toda acción de Super Admin requiere vista previa del impacto antes de confirmar, confirmación explícita, motivo, actor, fecha, versión anterior, versión nueva y auditoría; sin impersonación.
- No se puede ejecutar un cambio que deje la barbería sin sucursal activa, sin usuario con acceso o sin capacidad de agendar citas, salvo decisión expresa del propietario.
- Montos, moneda, créditos, prorrateo y mecanismo de cobro quedan fuera de D-11 y sujetos a `C-08-S2` y D-18. D-11 fija únicamente vigencia y efectos operativos.

### 3.4 Estado

`APROBADA` el 25/11/2026 por el propietario del producto. No inicia `C-08-S2`.

---

## 4. D-12 — Reglas definitivas propuestas

### 4.1 Ciclo de vigencia y estados comerciales

| Estado comercial | Entrada | Permite | Bloquea | Salida | Datos |
|---|---|---|---|---|---|
| 1. Vencimiento comercial | Fin del intervalo contractual sin renovación confirmada. | Consulta de la asignación y avisos. | Renovación automática con cobro. | Transición al periodo de gracia. | Sin eliminación ni cambio destructivo. |
| 2. Periodo de gracia | 7 días configurables desde el vencimiento. | Inicio de sesión, autenticación, seguridad, recuperación, consulta, exportación, información histórica y operación normal. | Cobro automático. | Reactivación al regularizar o transición a solo lectura al agotarse. | Sin eliminación. |
| 3. Modo solo lectura | Agotamiento de los 7 días de gracia sin regularización. | Inicio de sesión y autenticación; seguridad y recuperación de cuenta; consulta de información; exportación de datos; acceso a información histórica; funciones técnicas necesarias para conservar integridad y seguridad. | Altas y modificaciones operativas; nuevas citas y cambios de agenda; nuevas operaciones comerciales; escrituras y procesos de negocio que alteren datos operativos. | Reactivación al regularizar. | Ninguna pérdida, eliminación de cuentas ni bloqueo de exportación. |
| 4. Reactivación | Regularización o nueva asignación vigente. | Acceso completo; si el periodo anterior cerró, inicia uno nuevo. | Cobro automático. | Estado activo. | Se conserva el historial. |
| 5. Retención y eliminación | Sólo política futura aprobada en D-20. | Retención, anonimización o eliminación según D-20. | Cualquier borrado automático por vencimiento comercial. | Según D-20. | D-12 no autoriza eliminación. |

### 4.2 Reglas de vigencia y renovación

- El periodo inicia en la fecha efectiva de la asignación y termina según el intervalo contractual de esa asignación.
- La duración se define al crear la asignación; el catálogo S2 actual no la define.
- La renovación es manual o confirmada por defecto; en ningún caso autoriza cobro automático.
- El vencimiento comercial no provoca pérdida de datos, eliminación de cuentas ni bloqueo de exportación.
- Cada organización tiene su propio estado comercial; el vencimiento de una no afecta a otras ni al guard platform.
- Un cambio de plan durante un periodo activo se rige por D-11 y no reinicia la vigencia por sí solo.
- Una renovación fallida conserva datos, mantiene avisos, entra en gracia y después pasa a solo lectura.
- La retención, anonimización y eliminación quedan sujetas a D-20, que sigue pendiente.

### 4.3 Estado

`APROBADA` el 25/11/2026 por el propietario del producto. No introduce pasarela de pago ni cobro automático.

---

## 5. Escenarios evaluados

| # | Estado inicial | Evento | Comportamiento recomendado | Riesgo | Decisión del propietario |
|---|---|---|---|---|---|
| 1 | Límite `hard` de sucursales. | Alcanza 80 %. | Aviso al propietario y visibilidad en Super Admin; sin bloqueo. | Aviso ignorado. | No; regla D-10. |
| 2 | Límite `hard` de usuarios activos al 99 %. | Llega al 100 %. | Impedir nuevas activaciones; los usuarios activos siguen trabajando. | Necesidad urgente de personal. | Sí, si se solicita excepción temporal. |
| 3 | Límite `soft` de citas mensuales. | Supera el 100 %. | Aviso y reporte; se puede seguir agendando; sin congelación ni cargo. | Consumo no monetizado. | Sí, si se quiere evaluar cobro por uso después. |
| 4 | Plan superior vigente. | Solicita plan inferior. | Programado al final del periodo; vista previa y confirmación. | Usuario espera aplicación. | No, salvo decisión expresa. |
| 5 | Organización con más sucursales que el plan nuevo. | Downgrade efectivo. | Conservar sucursales; congelar exclusivamente crecimiento de sucursales; ofrecer reducir o cambiar plan. | Plan inferior temporalmente excedido. | Sí, si se acepta plan de reducción o excepción. |
| 6 | Periodo activo. | Upgrade urgente a mitad de periodo. | Sólo excepción manual con consentimiento verificable, motivo, actor, fecha, versiones, vista previa y auditoría; sin cobro automático. | Abuso de excepciones. | Sí, caso por caso. |
| 7 | Asignación vencida sin renovación. | Consulta del propietario en gracia. | Acceso completo, avisos y sin cobro automático. | Olvido de renovación. | Sí, para renovar. |
| 8 | Gracia agotada. | Intento de crear cita. | Bloquear alta/cambio de agenda; permitir consulta y exportación. | Operación detenida. | Sí, para reactivar. |
| 9 | Plan publicado con suscriptores. | Super Admin intenta modificarlo. | No se edita versión publicada; se crea/publica nueva versión; efecto en existentes no automático. | Aplicación retroactiva indebida. | Sí, para alcance de publicación. |
| 10 | Plan descontinuado con organizaciones activas. | Solicitud de descontinuación. | Bloquear nuevas asignaciones; vigentes conservan su versión inmutable. | Planes huérfanos sin ruta. | Sí, para fecha y ruta de migración. |

---

## 6. Escenarios de prueba futuros

No ejecutados. Sirven como criterios de aceptación futuros si el propietario aprueba las decisiones y se autoriza implementación.

| ID | Precondición | Acción futura | Resultado esperado | Decisiones |
|---|---|---|---|---|
| T-10-01 | Límite `hard` al 79 %. | Crear un recurso. | Se crea y aparece aviso preventivo al cruzar 80 %. | D-10 |
| T-10-02 | Límite `hard` al 100 %. | Intentar nueva alta del mismo recurso. | Alta impedida en backend; recursos existentes siguen operando. | D-10 |
| T-10-03 | Exceso `hard` por downgrade. | Aplicar cambio de plan. | Conservar todos los recursos; congelar exclusivamente el recurso `hard` excedido; sin borrado. | D-10, D-11 |
| T-10-04 | Exceso `soft` al 100 %. | Seguir operando. | Operación permitida; aviso y reporte; sin congelación ni cargo. | D-10 |
| T-10-05 | Exceso `soft` en actividad mensual. | Generar nueva actividad. | Continúa la operación; no se bloquea ni se factura. | D-10 |
| T-10-06 | Excepción temporal `hard`. | Crear excepción sin motivo o sin fecha de fin. | Rechazo; la excepción válida exige motivo, vigencia, actor y auditoría. | D-10 |
| T-11-01 | Upgrade programado. | Confirmar cambio. | Fecha efectiva al siguiente periodo; sin cobro ni crédito. | D-11, D-12 |
| T-11-02 | Upgrade inmediato propuesto. | Confirmar sin consentimiento verificable del propietario. | Rechazo. | D-11 |
| T-11-03 | Upgrade inmediato válido. | Revisar vista previa y confirmar. | Registro con motivo, actor, fecha, versión anterior, versión nueva, consentimiento y auditoría; sin cobro automático. | D-11 |
| T-11-04 | Downgrade con exceso `hard`. | Aplicar cambio. | No retroactivo; recursos conservados; congelación exclusiva del recurso `hard`. | D-10, D-11 |
| T-11-05 | Plan descontinuado. | Intentar nueva asignación y consultar suscripción vigente. | Nueva asignación bloqueada; suscripción vigente conserva versión inmutable. | D-11 |
| T-12-01 | Asignación con fecha efectiva e intervalo. | Llegar al fin del intervalo. | Vencimiento comercial registrado; sin borrado ni cargo automático. | D-12 |
| T-12-02 | Vencimiento sin renovación. | Día 1 a 7 de gracia. | Acceso completo y avisos al propietario. | D-12 |
| T-12-03 | Gracia agotada. | Intentar alta operativa, cita, cambio de agenda u operación comercial. | Todas bloqueadas. | D-12 |
| T-12-04 | Modo solo lectura. | Autenticarse, consultar y exportar. | Permitido; historial disponible; sin pérdida de datos. | D-12 |
| T-12-05 | Modo solo lectura. | Ejecutar job/proceso que altere datos operativos. | Bloqueado. | D-12 |
| T-12-06 | Regularización desde solo lectura. | Reactivar organización. | Acceso completo restaurado; sin cobro automático. | D-12 |
| T-12-07 | Organización vencida junto a otra activa. | Revisar ambas. | Sólo la vencida cambia de estado comercial. | D-12 |

---

## 7. Dependencias documentadas

| Elemento | Estado | Relación con D-10/D-11/D-12 |
|---|---|---|
| `C-07-S2` | APROBADA como contrato conceptual. | Aporta `limit_unit` y `enforcement` inmutables por versión; no autoriza enforcement operativo. |
| D-10 | APROBADA el 25/11/2026. | Define comportamiento de límites; aprobada como parte del paquete con D-11 y D-12. |
| D-11 | APROBADA el 25/11/2026. | Define cuándo cambian plan/versión/límites; depende de D-10, D-12 y D-18; D-18 también depende de D-11. |
| D-12 | APROBADA el 25/11/2026. | Define vigencia, gracia y solo lectura; depende de D-10, D-11, D-18 y D-20. |
| D-18 | APROBADA CON CONDICIONES. | Alcance: moneda única, ISO 4217, unidades menores enteras, tasas en bps, impuesto configurable con tasa 0 en MVP, snapshots y sin fiscalidad activa. No autoriza prorrateo, cobro ni crédito. |
| D-20 | PENDIENTE. | Retención, anonimización y eliminación de PII; obligatoria antes de producción con datos reales. |
| `C-08-S2` | **APROBADA el 26/11/2026**. | Monto, moneda, créditos, prorrateo y mecanismo de cobro de cambios de plan. Texto aprobado y registro formal en `docs/producto/propuesta-resolucion-c08-s2.md`; no implementada. |
| Asociación plan↔organización | PENDIENTE. | Las reglas asumen una capa de asignación con fecha efectiva e intervalo; no se aprueba su modelo aquí. |
| `C-07-S0` | Fuente técnica S0 conservada. | MFA y recuperación ordinaria/excepcional; no se mezcla con límites S2. |
| `C-08-S0` | Fuente técnica S0 conservada. | Auditoría platform y fallo cerrado; no autoriza reglas comerciales. |

---

## 8. Riesgos residuales y ambigüedades documentadas

1. **Actividad mensual sin métrica cerrada.** El significado exacto de «actividad mensual» no quedó definido en las fuentes. Recomendación: definirlo en la especificación de implementación posterior; no asimilarlo automáticamente a citas sin decisión expresa. No resuelto unilateralmente.
2. **«Renovación manual o confirmada por defecto».** La expresión histórica no fija canal, prueba de confirmación ni relación con cobro. Recomendación: mantener registro verificable de la confirmación y dejar mecanismo de cobro, montos y moneda para `C-08-S2`/D-18. No resuelto unilateralmente.
3. **D-11 denominado «Prorrateo y cambios de plan».** El nombre original incluye prorrateo, pero las fuentes no autorizan prorrateo ni crédito automático. Recomendación: tratar D-11 como decisión operativa de vigencia y dejar el dinero a `C-08-S2`/D-18. No se cambia el nombre histórico.
4. Dimensionamiento incorrecto de límites `hard`: puede impedir una apertura o una alta urgente; se mitiga con excepción temporal, motivada y auditada.
5. Exceso tras downgrade: puede parecer incumplimiento del plan; se mitiga con vista previa y comunicación de congelación exclusiva del recurso `hard`.
6. Abuso de upgrade inmediato: se mitiga con consentimiento verificable, motivo, actor, fecha, versiones, vista previa y auditoría.
7. Olvido de renovación: se mitiga con avisos y 7 días de gracia; no se autoriza cobro automático.
8. Solo lectura prolongada: detiene operación comercial pero conserva consulta y exportación; es consecuencia esperada de D-12.
9. Planes descontinuados sin ruta: requiere fecha y ruta de migración antes de bloquear nuevas asignaciones.
10. Retención sin D-20: los datos se conservan; no se anonimizan ni eliminan automáticamente.
11. Deriva hacia `C-08-S2`: prohibida; ninguna regla de D-10/D-11/D-12 fija montos, moneda, prorrateo ni cobro.

---

## 9. Textos propuestos revisados conservados para trazabilidad

### 9.1 D-10

> **D-10 — Política de límites.** Se aprueba la política híbrida con congelación de crecimiento. Los límites `hard` son sucursales, usuarios activos y programas de lealtad: al 80 % se emite aviso preventivo; al 100 % se impiden nuevas altas del recurso correspondiente; los recursos existentes continúan operando; no se eliminan datos ni se desactivan recursos automáticamente. Si una organización supera un límite `hard` por downgrade o por una modificación de plan, se conservan todos sus recursos existentes y se congela exclusivamente el crecimiento del recurso `hard` excedido. Los límites `soft` son citas mensuales y actividad mensual: al 80 % y al 100 % se emiten avisos y reportes de consumo, se permite continuar operando aunque se supere el 100 %, no se bloquean nuevas operaciones, no se congela crecimiento y no se generan cargos automáticos. La regla de congelación de crecimiento se aplica exclusivamente a los límites `hard`. Super Admin dispone de uso, unidad, tipo, versión, umbrales, avisos, excepciones y auditoría; toda excepción es temporal, motivada y auditada. El propietario recibe avisos y acciones claras sin cargo automático. Esta aprobación define reglas de negocio y no autoriza implementación, cobros por exceso ni `C-08-S2`.

### 9.2 D-11

> **D-11 — Cambios de plan.** Se aprueba que los cambios de plan sean programados al siguiente periodo por defecto, sin prorrateo ni crédito automático. Los downgrades no son retroactivos; se conservan datos y recursos existentes y, si el uso queda por encima de los límites del plan inferior, se aplica D-10 con congelación exclusiva del recurso `hard` excedido. El upgrade inmediato sólo puede ejecutarse como excepción manual y requiere consentimiento explícito y verificable del propietario de la barbería, motivo, actor, fecha, versión anterior, versión nueva y auditoría; antes de confirmar debe existir una vista previa del impacto. El upgrade inmediato no implica autorización para cobro automático. Las funcionalidades retiradas dejan de permitir nuevas altas sin borrar datos históricos. Los planes y versiones descontinuadas no se editan ni eliminan; se bloquean nuevas asignaciones y las organizaciones existentes conservan su versión inmutable. Toda acción de Super Admin requiere vista previa, confirmación, motivo, actor, fecha, versión anterior, versión nueva y auditoría, sin impersonación. Montos, moneda, créditos, prorrateo y mecanismo de cobro permanecen fuera de esta decisión y sujetos a `C-08-S2` y D-18.

### 9.3 D-12

> **D-12 — Vigencia y renovación.** Se aprueba un ciclo de vigencia con inicio en la fecha efectiva de la asignación y fin según el intervalo contractual. La renovación es manual o confirmada por defecto; no se autoriza cobro automático. Si vence sin renovación, se aplican 7 días de gracia configurables con acceso completo y avisos al propietario. Después de los siete días de gracia, la organización entra en modo solo lectura: se bloquean altas y modificaciones operativas, nuevas citas y cambios de agenda, nuevas operaciones comerciales, escrituras y procesos de negocio que alteren datos operativos. Se mantienen disponibles inicio de sesión y autenticación, seguridad y recuperación de cuenta, consulta de información, exportación de datos, acceso a información histórica y funciones técnicas necesarias para conservar la integridad y seguridad de la plataforma. El vencimiento comercial no provoca pérdida de datos, eliminación de cuentas ni bloqueo de exportación. La reactivación restaura el acceso al regularizar; si el periodo anterior cerró, inicia uno nuevo sin cobro automático. Una renovación fallida conserva datos, avisa, entra en gracia y posteriormente en modo solo lectura. Los cambios de plan durante un periodo activo se rigen por D-11. Se distinguen cinco estados: vencimiento comercial, periodo de gracia, modo solo lectura, reactivación y retención o eliminación de datos. Esta última queda sujeta a D-20 y no se autoriza automáticamente.

---

## 10. Texto propuesto de aprobación conjunta conservado para trazabilidad

> **Paquete D-10/D-11/D-12 — Aprobación conjunta.** Se aprueba el paquete formado por D-10, D-11 y D-12 en los términos literales de sus tres textos individuales de aprobación. Las tres decisiones se aprueban como conjunto por su dependencia circular documentada, sin aprobar por inferencia ninguna otra decisión, sin modificar el estado de `C-08-S2`, sin iniciar trabajos de prorrateo, cobro, monto, moneda ni crédito, sin autorizar implementación y sin alterar D-18, D-20, `C-07-S0` ni `C-08-S0`. La aprobación se limita a fijar reglas de producto para posteriores especificaciones técnicas, que requerirán autorización separada.

---

## 11. Trazabilidad, archivos y verificaciones

- Modificado en esta revisión: `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`.
- Creado en revisión anterior: el mismo archivo; su contenido operativo queda consolidado aquí.
- Fuentes históricas: conservadas sin cambio.
- Índices y matrices de seguimiento: actualizados donde correspondía para reflejar la aprobación formal del 25/11/2026.
- Verificado: D-10, D-11 y D-12 están `APROBADAS`; `C-08-S2` está `APROBADA` desde el 26/11/2026 por aprobación separada; `C-07-S2` sigue `APROBADA` como contrato conceptual; D-18 conserva su estado `APROBADA CON CONDICIONES`; D-20 conserva su estado `PENDIENTE`.
- Verificado: no se modificó código, migraciones, modelos, servicios, controladores, rutas, frontend, permisos, identidades, configuración ni `.env`.
- Verificado: no se ejecutaron SQL, Artisan, PHPUnit ni pruebas; no hubo conexión a base de datos, commits, push ni despliegues.
