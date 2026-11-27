# Propuesta de resolución D-20 — Retención y eliminación de PII

**Estado:** APROBACIÓN PARCIAL REGISTRADA EL 26/11/2026 — BLOQUE A APROBADO; BLOQUE B PENDIENTE
**Fecha de propuesta:** 26 de noviembre de 2026
**Fecha de aprobación parcial:** 26 de noviembre de 2026
**Objeto:** proponer un marco de retención, exportación, anonimización y eliminación de datos personales sin alterar decisiones ya aprobadas ni autorizar implementación.
**Regla aplicable:** ninguna decisión pendiente se considera aprobada por aparecer en una recomendación; se requiere respuesta expresa del propietario y, cuando corresponda, validación externa.

---

## 1. Definición de la decisión

D-20 responde a tres preguntas abiertas:

- ¿Cuánto tiempo se conservan los datos?
- ¿Qué datos se anonimizan?
- ¿Qué datos se conservan por obligación financiera?

La decisión original afecta a **clientes, auditoría y finanzas** y su recomendación histórica fue: «asesoría legal; conservar finanzas/auditoría y anonimizar PII cuando sea legal».

Esta propuesta no fija plazos numéricos, no declara obligaciones legales específicas y no autoriza borrado automático. Propone un marco de decisión condicionado a validación legal y a la aprobación expresa del propietario.

**Modelo de estados propuesto.** Se distinguen: `activa`, `vencida comercialmente`, `gracia D-12`, `solo lectura post-gracia`, `cancelada`, `suspendida`, `retenida por legal_hold`, `eliminación lógica` y `eliminación definitiva`. La eliminación lógica es un cambio de estado reversible que restringe acceso o visibilidad, pero no suprime datos. La eliminación definitiva es la única que suprime o anonimiza datos y solo puede ejecutarse bajo D-20, con validación legal cuando corresponda y con evidencia. Ningún estado comercial, de suspensión o de eliminación lógica implica eliminación definitiva.

---

## 2. Estado actual y dependencias

| Fuente | Evidencia | Consecuencia para la propuesta |
|---|---|---|
| `docs/fase-0.6/10-decisiones-pendientes-y-riesgos.md:194-200` | D-20 «Retención y eliminación de PII», estado «Abierta». | La decisión sigue pendiente de respuesta expresa. |
| `docs/fase-0.6.1/02-analisis-detallado.md:736-770` | No hay política aprobada; se recomienda conservar finanzas/auditoría, anonimizar PII, bloquear por `legal_hold` y «nunca borrar ledger, pagos, comisiones ni auditoría». | La alternativa recomendada toma ese marco como base, sin convertirlo en aprobación. |
| `docs/fase-0.6.1/04-propuesta-de-resolucion.md:377-391` | P-20 propone «Aprobar el marco, sujeto a revisión legal»; «Plazos exactos validados legalmente». | Los plazos quedan explícitamente pendientes. |
| `docs/fase-0.6.2/01-registro-de-validacion.md:46` | D-20: `PENDIENTE`, «Sin respuesta en esta fase». | No existe aprobación registrada. |
| `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:959-973` | D-20 depende de «validación legal de plazos, anonimización y legal hold»; ninguna decisión pendiente se aprueba por inferencia. | Toda aprobación por inferencia queda excluida. |
| `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md:27-39` | D-10/D-11/D-12 aprobadas; D-12 separa cinco estados y deja retención/eliminación sujeta a D-20. | Vencimiento, gracia y solo lectura no activan borrado. |
| `docs/fase-0.6.2/02-decisiones-aprobadas.md:714-886` | D-18 conserva snapshots, pagos, reembolsos y comisiones; prohíbe activar impuestos sin validación profesional. | D-20 no puede alterar historial financiero ni reabrir D-18. |
| `docs/producto/matriz-permisos-super-admin.md:76-83` | «D-20 para retención, exportación y eliminación»; falta política de auditoría de consultas sensibles. | D-20 no crea permisos platform nuevos. |
| `docs/producto/decisiones-propietario-s0-super-admin.md:450-456` | No habilitar exportación, retención, anonimización ni borrado de logs sin D-20. | Esta propuesta no habilita esas operaciones. |

**Dependencias declaradas históricamente:** D-14, D-15, D-19 y D-12.
**Decisiones relacionadas que no se modifican:** D-10, D-11, D-12, D-18, C-07-S2, C-08-S2 y C-08-S0.
**Decisiones que tampoco se cierran por esta propuesta:** D-20, asociación plan↔organización, C-09, D-13, D-19 y autorización de implementación.

---

## 3. Alcance

**Incluye:**

- Organizaciones/tenants, propietarios, usuarios, barberos y sucursales.
- Datos personales de clientes y datos de contacto operativos.
- Ventas, líneas de venta, pagos, reembolsos, saldos, comisiones y ledger.
- Registros de auditoría, snapshots históricos y evidencia de control de acceso.
- Archivos, documentos, adjuntos, comprobantes, imágenes y cualquier objeto almacenado fuera de la base de datos cuando esté asociado a una organización, una sucursal, una persona o una operación.
- Suspensión, cancelación, vencimiento, gracia, solo lectura, reactivación, eliminación lógica y abandono prolongado, solo como estados que interactúan con retención.
- Solicitudes de exportación, anonimización y eliminación definitiva.
- Respaldos y restauración, únicamente como política documental; nunca como ejecución automática.
- Responsabilidades de propietario del tenant, responsable legal/fiscal, operador autorizado, Super Admin y personal de infraestructura.

**No incluye:**

- Definir plazos legales concretos ni determinar obligaciones fiscales, contables o de privacidad aplicables.
- Activar impuestos, CFDI, fiscalidad o Facturación electrónica; eso corresponde a D-18 y validación profesional.
- Modificar D-10, D-11, D-12, D-18, C-07-S2 ni C-08-S2.
- Autorizar implementación, migraciones, modelos, endpoints, jobs, limpiezas, borrados en cascada ni cambios de configuración.
- Crear o ampliar permisos de Super Admin; cualquier acceso de soporte depende de la decisión vigente que corresponda, incluida D-13 si aplica.
- Autorizar cobros por exceso, prorrateo, cobro automático ni créditos.
- Resolver la asociación plan↔organización ni avanzar a C-09.

---

## 4. Glosario

| Término | Definición operativa propuesta |
|---|---|
| PII | Información que identifica o puede identificar a una persona, directa o indirectamente. |
| Anonimización | Proceso por el que la PII deja de permitir identificación razonable y no puede revertirse con información disponible. |
| Seudonimización | Sustitución de identificadores por seudónimos; no equivale a anonimización y requiere controles adicionales. |
| Retención | Conservación de datos durante un periodo o bajo una condición pendiente de validación legal. |
| Eliminación lógica | Cambio de estado reversible que oculta, desactiva o restringe acceso o visibilidad sin suprimir el dato subyacente. |
| Eliminación definitiva | Supresión o destrucción irreversible de datos autorizada expresamente y compatible con obligaciones de conservación. |
| Archivo/documento externo | Objeto almacenado fuera de la base de datos, como adjunto, comprobante, imagen o documento, asociado a una operación o persona. |
| Exportación | Entrega de una copia legible y verificable de datos dentro de un alcance autorizado. |
| `legal_hold` | Bloqueo de eliminación o anonimización mientras exista una obligación, disputa, investigación o requerimiento aplicable. |
| Datos operativos | Datos necesarios para prestar el servicio: cliente, cita, agenda, usuario, barbero, sucursal y comunicación operativa. |
| Datos financieros | Ventas, líneas, pagos, reembolsos, comisiones, saldos, moneda y snapshots que permiten reconstruir la operación. |
| Auditoría | Registro inmutable o controlado de acciones, actores, fechas, motivos y evidencia. |
| Snapshot | Copia histórica del estado aplicable a una operación, por ejemplo venta, línea, precio, descuento, impuesto y regla. |
| Tenant | Organización aislada lógicamente dentro de la plataforma; se identifica con `tenant_id` en la arquitectura actual. |
| Solo lectura | Estado comercial posterior a la gracia D-12 que conserva consulta y exportación, pero bloquea escrituras operativas. |
| Modo suspendido | Estado administrativo temporal por seguridad o incumplimiento; no implica eliminación. |
| Respaldo | Copia de recuperación ante desastre; su contenido y ciclo de vida quedan sujetos a política futura. |
| Restauración | Recuperación controlada desde un respaldo; nunca automática según el protocolo vigente. |
| Reconciliación posterior a restauración | Revisión obligatoria, antes de exponer datos restaurados, para detectar conflictos con eliminaciones, anonimizaciones, `legal_hold` u obligaciones de conservación. |

---

## 5. Alternativas

| Alternativa | Descripción | Ventaja principal | Riesgo principal | Conclusión |
|---|---|---|---|---|
| A. Conservar todo | No borrar ni anonimizar ningún dato. | Simple; máxima continuidad histórica. | Riesgo de privacidad y exposición indefinida de PII. | Insuficiente. |
| B. Retención + anonimización controlada | Clasificar datos; conservar finanzas/auditoría; anonimizar PII no indispensable; bloquear por `legal_hold`; exportar antes de anonimizar. | Equilibra privacidad, historial y operación. | Requiere validación legal, controles, evidencia y diseño técnico posterior. | **Recomendada, condicionada a legal.** |
| C. Borrado físico general | Eliminar registros del sistema y respaldos por solicitud o inactividad. | Atiende de forma directa una solicitud de borrado. | Rompe historial financiero, auditoría, FKs y trazabilidad; puede incumplir conservación. | Rechazada. |
| D. Solo marketing | Borrar únicamente datos de marketing. | Baja complejidad. | No resuelve PII operativa ni obligaciones de conservación. | Insuficiente. |
| E. Solo lectura indefinida | Mantener datos pero sin operaciones después del vencimiento. | Ya está contemplada por D-12. | No define retención, exportación, anonimización ni eliminación. | No sustituye D-20. |

---

## 6. Ventajas y riesgos

| Dimensión | Ventaja de la recomendación | Riesgo si se decide distinto | Mitigación propuesta |
|---|---|---|---|
| Propietario del tenant | Conserva historial y puede gestionar solicitudes con reglas claras. | Borrado unilateral o confusión entre cancelación y eliminación. | Estados separados; solicitud expresa; avisos. |
| Cliente / titular de datos | Puede solicitar exportación y revisión de eliminación de PII. | Datos retenidos sin justificación o borrado sin garantías. | Clasificación, validación legal y evidencia. |
| Barbero | Conserva historial de servicios, comisiones y auditoría. | Pérdida de comisiones devengadas o liquidadas. | Conservación obligatoria de comisiones y snapshots. |
| Operación | Mantiene continuidad ante vencimiento, downgrade o suspensión. | Paralización por interpretar D-12 como borrado. | D-12 solo cambia acceso, no elimina datos. |
| Finanzas | Conserva ledger, pagos, reembolsos y saldos reconstruibles. | Quiebres de cuadre y pérdida de comprobantes. | No borrar registros financieros ni auditoría. |
| Técnica | Define límites antes de implementar. | Jobs de borrado, borrados en cascada y restauraciones contradictorias. | Prohibir automatización hasta decisión y diseño aprobados. |
| Seguridad | Reduce PII innecesaria mediante anonimización controlada. | Exposición en logs, exportaciones o respaldos. | Acceso mínimo, auditoría, hash de exportación y restore controlado. |
| Cumplimiento | Separa negocio, privacidad y validación profesional. | Inventar plazos, exenciones u obligaciones. | Plazos y fundamento legal pendientes. |
| Soporte | Establece quién puede actuar y bajo qué evidencia. | Acceso global implícito del Super Admin. | Permisos vigentes, D-13 pendiente y auditoría de consultas sensibles. |

---

## 7. Recomendación

Se recomienda adoptar la **Alternativa B mejorada**: retención clasificada, anonimización controlada y conservación financiera/auditorial, con estos requisitos:

1. Conservar finanzas, comisiones, pagos, reembolsos, saldos, ledger, auditoría y snapshots históricos.
2. No borrar automáticamente historial financiero, auditoría, cuentas ni registros operativos por vencimiento, cancelación, downgrade, inactividad o suspensión.
3. Anonimizar únicamente PII no indispensable, previa validación legal, exportación verificable y ausencia de `legal_hold`.
4. Bloquear eliminación o anonimización cuando exista `legal_hold`, disputa, investigación o requerimiento aplicable confirmado.
5. Mantener separados los estados comerciales de D-12 —vencimiento, gracia, solo lectura y reactivación— del estado de retención/eliminación de D-20.
6. No fijar plazos numéricos en esta propuesta; los plazos exactos quedan condicionados a validación legal.
7. Toda exportación, anonimización o eliminación debe quedar documentada con actor, fecha, motivo, alcance, fundamento y evidencia.
8. Diferenciar expresamente eliminación lógica de eliminación definitiva; la primera nunca debe presentarse como supresión de datos.
9. Incluir archivos, documentos y adjuntos en el inventario, la retención, la exportación y la revisión de eliminación, con la misma clasificación que la operación a la que pertenecen.
10. Si una autorización, verificación, exportación o restauración falla, la operación queda en estado pendiente o en espera: no se ejecuta eliminación parcial ni se entregan datos incompletos.
11. Esta recomendación no autoriza implementación, permisos nuevos, migraciones, borrados, jobs ni cambios de configuración.

---

## 8. Matriz de 15 escenarios

| N.º | Escenario | Estado de la organización | Consulta permitida | Operaciones permitidas | Datos a conservar | Datos eliminables o anonimizables | Actor autorizador | Evidencia / auditoría | Riesgos |
|---:|---|---|---|---|---|---|---|---|---|
| 1 | Cancelación voluntaria del propietario | Activa → cancelada por decisión del propietario. | Histórico propio, información financiera interna y exportación pendiente. | Cierre administrativo; sin altas nuevas; sin borrado automático. | Identidad seudonimizada cuando aplique, ventas, pagos, reembolsos, comisiones, auditoría y snapshots. | Preferencias de marketing y PII no indispensable solo tras validación legal y exportación. | Propietario del tenant solicita; revisión legal/operativa autoriza. | Solicitud, motivo, fecha, actor, alcance, revisión legal y registro de exportación. | Confundir cancelación con borrado; pérdida del historial. |
| 2 | Vencimiento comercial | Vencida sin renovación; D-12 aplica. | Inicio de sesión, consulta, información histórica y exportación. | Solo lectura; bloqueo de altas, ediciones y operaciones comerciales. | Todos los datos; el vencimiento no elimina nada. | Ninguno por vencimiento. | Ninguno para eliminación; el sistema solo cambia estado comercial. | Fecha de vencimiento, avisos, cambio de estado e intentos denegados. | Borrado automático; bloqueo indebido de exportación. |
| 3 | Período de gracia D-12 | Vencida, dentro de 7 días configurables. | Acceso completo según plan. | Operación normal con avisos al propietario. | Todos los datos y el historial de gracia. | Ninguno durante la gracia. | Propietario puede renovar o cancelar; nadie autoriza borrado por gracia. | Inicio y fin de gracia, avisos, renovación o ausencia de ella. | Interpretar la gracia como plazo de retención. |
| 4 | Solo lectura post-gracia | Vencida después de la gracia sin renovación. | Login, consulta, histórico y exportación. | Sin altas, ediciones, citas, cambios de agenda ni escrituras operativas; sí acciones técnicas de integridad. | Todos los datos; conservación plena. | Ninguno por solo lectura. | Ninguno; la retención sigue sujeta a D-20. | Transición a solo lectura, bloqueos, intentos denegados y exportaciones. | Equiparar solo lectura con suspensión o eliminación. |
| 5 | Eliminación definitiva solicitada | Solicitud expresa del titular/propietario; bajo validación. | Solo datos necesarios para validar la solicitud y preparar exportación. | Registro de solicitud, validación, exportación y, si procede, anonimización. | Ledger, pagos, reembolsos, comisiones, auditoría, snapshots y prueba de la resolución. | PII directa no sujeta a conservación, datos de contacto y marketing, solo tras validación. | Titular/propietario solicita; responsable legal y responsable de datos autorizan. | Solicitud, identidad verificable, revisión de `legal_hold`, hash de exportación, antes/después y actor. | Borrado prematuro; destrucción de evidencia; solicitud no atendida. |
| 6 | Abandono prolongado | Sin actividad por un umbral aún no definido. | Según estado comercial: gracia, solo lectura o activo; sin presunción de borrado. | Avisos y acciones técnicas mínimas; sin eliminación automática. | Todos los datos hasta que exista regla legal aprobada. | Ninguno por inactividad; solo PII de marketing si una política futura lo autoriza. | Nadie por inactividad; propietario o validación legal si hay solicitud expresa. | Última actividad, avisos enviados, decisiones tomadas y ausencia de borrado. | Inventar plazo de abandono; borrar por falta de uso. |
| 7 | Suspensión administrativa | Suspendida temporalmente por seguridad o incumplimiento. | Mínimo necesario permitido por política de seguridad; sin acceso global implícito. | Bloqueo temporal; sin eliminación; acceso técnico solo si está autorizado. | Datos necesarios para investigación, auditoría y cumplimiento. | Ninguno por suspensión. | Autoridad platform autorizada con motivo y, si aplica, D-13 vigente. | Motivo, actor, fecha, alcance, aprobación, vencimiento de la suspensión y revisiones. | Abuso de acceso; confundir suspensión con borrado. |
| 8 | Reactivación | Vencida, en gracia, en solo lectura o cancelada → activa tras regularizar. | Acceso completo según plan. | Se restablecen altas y ediciones; no se recupera nada que debió conservarse. | Histórico completo, snapshots y auditoría del cambio de estado. | Ninguno por reactivación. | Propietario regulariza; operación sin eliminación. | Cambio de estado, fecha, actor, motivo, plan y vigencia aplicable. | Pérdida de historial; cobro automático no autorizado. |
| 9 | Exportación previa | Cualquier estado, antes de anonimización, eliminación o cese definitivo. | Datos comprendidos en el alcance autorizado de la solicitud. | Generar exportación sin modificar los originales. | Originales hasta verificar entrega; registro de la exportación. | Ninguno hasta confirmar exportación y validación legal. | Propietario o titular solicitante; responsable autorizado entrega. | Solicitud, alcance, formato definido, hash/checksum, fecha, actor y confirmación. | Exposición de PII; exportación incompleta; plazo de descarga no definido. |
| 10 | Pagos, reembolsos y saldos | Operación financiera activa o histórica. | Ventas, pagos, reembolsos y saldos según permisos vigentes. | Solo operaciones financieras permitidas por D-18; reembolsos separados e idempotentes. | Totales, cobro neto, reembolso, saldo, moneda, snapshots, idempotencia y auditoría. | Ningún registro financiero; PII de contacto solo si no es necesaria y existe base legal. | Operador tenant autorizado; reglas financieras fuera de D-20. | Transacción, idempotencia, actor, fecha, estado antes/después y auditoría. | Borrar cobro original; usar `pagado` de forma ambigua; romper cuadre. |
| 11 | Auditorías e históricos | Cualquier estado con necesidad de evidencia. | Registros de auditoría y snapshots para roles autorizados. | Solo lectura o exportación de evidencia; sin edición de historia. | Logs, snapshots de venta y línea, reglas, actor, fecha y motivo. | Ningún registro de auditoría; PII en logs solo si política legal futura lo permite. | Responsable de auditoría o Super Admin con permiso vigente; D-13 si hay soporte. | Consulta auditada, integridad de evidencia y exportación controlada. | Alterar evidencia; PII excesiva en logs; acceso global no autorizado. |
| 12 | Respaldos y restauración | Proceso de respaldo o recuperación ante desastre. | Metadata restringida; datos solo bajo control autorizado. | Creación/verificación de respaldo; restauración manual y nunca automática. | Copias de respaldo según política futura; bitácora de restore. | Ningún dato dentro de un respaldo se elimina por solicitud sin procedimiento legal aprobado. | Responsable de infraestructura autorizado; aprobación legal/operativa para restaurar. | ID del respaldo, fecha, hash, resultado de prueba, actor de restore y aprobación. | Borrado no propagado a copias; restauración que resucita PII; restore automático. |
| 13 | Tareas, citas y recordatorios pendientes | Agenda con citas o tareas sin cerrar. | Agenda y tareas según rol y estado comercial. | Operaciones solo en modo activo; en solo lectura sin altas ni ediciones; notificaciones sujetas a D-19. | Histórico de citas y servicios; datos de contacto mínimos hasta cierre o validación. | Recordatorios o marketing revocables tras validación; nunca citas facturadas. | Propietario, barbero u operador autorizado; proveedor de mensajería según D-19. | Cambios de cita/tarea, actor, fecha, motivo y notificación si aplica. | Eliminar cita que soporta una venta; notificar sin consentimiento. |
| 14 | Multi-usuario y sucursales | Organización con usuarios, barberos y sucursales. | Datos del tenant según rol y alcance; sin acceso global por defecto. | Altas y ediciones conforme a D-10/D-11; sin borrado por límites de plan. | `tenant_id`, relaciones, historial por sucursal/usuario y auditoría. | Accesos individuales si hay solicitud expresa y base legal; nunca por pertenencia a sucursal. | Administrador del tenant; Super Admin solo con autorización vigente. | Actor, rol, tenant, sucursal, acción, aprobación y evidencia. | Fuga cross-tenant; borrado en cascada; permisos globales implícitos. |
| 15 | Obligaciones legales de conservación | `legal_hold` u obligación aplicable confirmada por validación profesional. | Solo personal autorizado y mínimo necesario. | Bloqueo de eliminación/anonimización; conservación; revisión periódica. | Datos objeto de retención, fundamento y auditoría del bloqueo. | Ninguno mientras el bloqueo esté vigente. | Responsable legal/fiscal o autoridad competente; no propietario unilateral. | Fundamento, alcance, inicio, fin, aprobador, notificaciones y levantamiento del bloqueo. | Inventar obligación; bloqueo indefinido sin revisión; borrado indebido. |

**Notas de casos límite.** Estas reglas son mecanismos de espera y validación; no resuelven plazos ni obligaciones legales pendientes.

- **Pago pendiente al solicitar eliminación:** la solicitud queda en espera; no se elimina ni anonimiza dato financiero vinculado; se conserva la operación hasta su cierre conforme a D-18 y se documenta el motivo de la espera.
- **Reembolso en proceso:** no se borra el cobro original ni se altera el reembolso; se mantiene evidencia de idempotencia, estado y actor; la eliminación de PII no financiera solo puede revisarse después de cerrar o documentar la operación.
- **Usuario perteneciente a más de una organización:** la solicitud se resuelve por tenant; no se elimina una identidad global ni se extiende el alcance a otras organizaciones por pertenencia múltiple; la política de identidad compartida queda pendiente.
- **Sucursal con operaciones pendientes:** se conservan citas, ventas, tareas y auditoría de esa sucursal; no se elimina la sucursal ni se aplica borrado en cascada; si hay exceso de límite, aplica D-10/D-11 sin eliminación.
- **Cuenta solicitada mientras se genera una exportación:** no se ejecuta eliminación ni anonimización hasta verificar la exportación; la solicitud se mantiene en espera y debe evitar exportaciones duplicadas mediante identificador de solicitud.
- **Restauración de respaldo anterior a una eliminación:** la restauración no es automática; antes de exponer los datos debe reconciliarse con solicitudes, anonimizaciones y bloqueos vigentes; si hay conflicto, se escala y la restauración queda en espera.
- **Solicitud fraudulenta:** se conserva la solicitud y la evidencia de verificación, no se elimina dato alguno y se escala a responsable de seguridad y legal; el problema de identidad queda pendiente de política aprobada.
- **Solicitud con registros sujetos a conservación justificada:** se deniega la eliminación solo para esos registros, se documenta el fundamento y se evalúa anonimización o limitación de uso únicamente para el resto conforme a validación legal.

---

## 9. Política de retención propuesta

No se definen plazos numéricos en este documento. La política futura debe clasificar los datos por categoría y someter cada plazo a validación legal.

| Categoría | Regla propuesta | Plazo | Conservación mínima | Observaciones |
|---|---|---|---|---|
| Ventas, líneas, pagos, reembolsos, saldos y comisiones | Conservar para reconstruir la operación; no borrar ni editar historia. | Pendiente de validación legal/contable. | Mientras exista obligación aplicable; sin borrado automático. | D-18 exige snapshots y operaciones separadas, auditables e idempotentes. |
| Ledger y movimientos compensatorios | Conservar; cualquier corrección debe ser un movimiento, no una eliminación. | Pendiente de validación legal/contable. | Historial completo. | No se permite borrar pagos, comisiones ni auditoría. |
| Auditoría de negocio e históricos | Conservar con acceso restringido; no alterar ni eliminar para «limpiar» PII. | Pendiente de política de auditoría y validación legal. | Registro de actor, fecha, motivo y alcance de cada operación. | Incluye auditoría de ventas, cambios de plan, estados y eliminaciones. |
| Seguridad y control de acceso | Conservar evidencia mínima necesaria de autenticación, autorización e incidentes. | Pendiente de política de seguridad y validación legal. | Evidencia necesaria para investigar y conservar integridad. | La política de consultas sensibles sigue pendiente; D-20 no autoriza borrado de logs. |
| PII operativa de clientes | Reducir o anonimizar solo cuando ya no sea necesaria y no exista bloqueo. | Pendiente de validación legal. | Identificadores mínimos necesarios para vincular históricos financieros. | La anonimización no puede romper cuadre ni auditoría. |
| Preferencias y consentimiento de marketing | Conservar evidencia de consentimiento y revocación; dejar de usar datos para marketing tras revocación. | Pendiente de validación legal. | Prueba de consentimiento, revocación y alcance. | D-19 no aprueba proveedor ni coste de SMS/WhatsApp. |
| Credenciales y sesiones | Seguir política de seguridad futura; no regular por D-20 sin validación. | Pendiente. | Evidencia de access control necesaria para seguridad. | No habilitar retención ni borrado de logs sin decisión expresa. |
| Datos de soporte | Acceso mínimo, motivado y auditado. | Pendiente de D-13 y política de soporte. | Evidencia de la intervención. | Super Admin no obtiene permisos nuevos por D-20. |
| Archivos, documentos y adjuntos | Aplicar la misma clasificación que la operación o persona a la que pertenecen; conservar comprobantes vinculados a ventas, pagos o reembolsos. | Pendiente de inventario y validación legal. | Documentos necesarios para reconstruir la operación y evidencia de su eliminación o anonimización. | El almacenamiento fuera de la base de datos no exime de retención, exportación ni auditoría. |
| Respaldos | Definir ciclo de vida y expiración en política futura. | Pendiente. | Copias necesarias para recuperación y cumplimiento. | La restauración nunca es automática. |

---

## 10. Política de exportación propuesta

1. La exportación debe poder solicitarse antes de anonimizar o eliminar datos.
2. El alcance debe quedar limitado a la organización, al titular o a la categoría autorizada; no debe implicar acceso global.
3. El formato, medio y plazo de entrega se definirán en implementación, sujeto a aprobación; esta propuesta no los fija.
4. Toda exportación debe registrar solicitud, actor, fecha, alcance, formato, hash/checksum y confirmación de entrega.
5. La exportación no modifica los datos originales ni cambia el estado comercial de la organización.
6. El vencimiento y el modo solo lectura no pueden bloquear la consulta ni la exportación prevista en D-12.
7. Si existe `legal_hold`, la exportación debe revisarse con el responsable legal antes de entregarse.
8. El alcance debe resolverse exclusivamente dentro del tenant del solicitante; toda exportación debe registrar el tenant, rechazar actores ajenos a esa organización y prohibir agregaciones multi-tenant salvo decisión expresa y permiso vigente.
9. Los archivos, documentos y adjuntos solo se incluyen si están dentro del alcance autorizado; su inclusión debe quedar reflejada en la solicitud y en la evidencia de integridad.
10. La generación de exportaciones debe ser idempotente por identificador de solicitud: un reintento no debe crear entregas duplicadas ni autorizar una eliminación.
11. Si la exportación falla, queda incompleta o no puede verificarse, la operación permanece en espera; no se elimina ni anonimiza dato alguno por esa causa.
12. Esta política no autoriza exportación inmediata ni permisos de Super Admin para exportar.

---

## 11. Cancelación, vencimiento y reactivación

| Situación | Regla propuesta | No se permite |
|---|---|---|
| Cancelación voluntaria | Cambiar estado a cancelada; conservar histórico; preparar exportación si se solicita. | Borrar cuentas, ventas, auditoría ni datos por el solo hecho de cancelar. |
| Vencimiento sin renovación | Aplicar D-12: gracia de 7 días configurables y después solo lectura. | Eliminación, pérdida de datos ni bloqueo de exportación. |
| Downgrade o cambio de plan | Aplicar D-11 y D-10; conservar datos y recursos existentes; congelar crecimiento solo si corresponde. | Borrar recursos existentes ni eliminar datos por exceder límites. |
| Renovación fallida | Avisar, conservar datos, entrar en gracia y después en solo lectura. | Cobro automático ni borrado. |
| Reactivación | Restaurar acceso operativo al regularizar; iniciar periodo nuevo si el anterior cerró. | Recuperar datos borrados indebidamente ni cobrar automáticamente. |
| Abandono prolongado | No dispara eliminación; solo genera avisos y revisión. Si además existe vencimiento, aplica D-12. | Fijar umbral, borrar datos ni tratar inactividad como consentimiento para eliminar. |
| Eliminación lógica | Cambio de estado reversible para ocultar o desactivar acceso de una cuenta o miembro; no suprime registros. | Presentarla como eliminación definitiva, borrar registros por ese cambio o extenderla a otras organizaciones. |
| Retención/eliminación | Es un estado independiente, sujeto a D-20 y a validación legal. | Activarse automáticamente por vencimiento, cancelación, inactividad, suspensión o eliminación lógica. |

---

## 12. Eliminación definitiva y anonimización

La secuencia propuesta para cualquier solicitud de eliminación definitiva es:

1. Registrar solicitud expresa con identificador único, identidad verificable, fecha, actor, motivo y alcance; el identificador evita ejecuciones duplicadas.
2. Verificar si existe `legal_hold`, obligación financiera/auditorial, disputa, investigación o elementos de conservación justificada.
3. Verificar pagos pendientes, reembolsos en curso, exportaciones en generación, tareas abiertas y sucursales con operaciones pendientes; si existe alguna, la solicitud queda en espera sin eliminación parcial.
4. Si procede, ofrecer y ejecutar exportación previa verificable, incluidos archivos y documentos comprendidos en el alcance autorizado.
5. Clasificar datos en financieros/auditoriales, operativos necesarios, PII no indispensable, preferencias de marketing y objetos almacenados fuera de la base de datos.
6. Anonimizar únicamente la PII no indispensable, sin destructurar registros financieros, de citas, de comisiones ni de auditoría.
7. Conservar ledger, pagos, comisiones, reembolsos, saldos, snapshots, comprobantes vinculados y evidencia de la resolución.
8. Registrar antes/después, actor, aprobador, fundamento legal, hash de exportación y resultado de cada verificación.
9. Revisar implicaciones en respaldos sin reescribirlos automáticamente y dejando constancia de la revisión.
10. Aplicar eliminación lógica solo cuando ese sea expresamente el alcance; no presentarla como eliminación definitiva.
11. Cerrar la solicitud con constancia de lo conservado, lo anonimizado, lo eliminado y lo que quedó en espera.
12. Notificar al solicitante conforme a la política que se apruebe.

**Restricciones:**

- No se permite borrado físico general.
- No se permite eliminación en cascada de un tenant con historial financiero.
- No se permite presentar seudonimización como anonimización ni eliminación lógica como eliminación definitiva.
- No se permite eliminar logs de auditoría para «limpiar» datos personales sin base legal y registro.
- No se permite iniciar eliminación mientras una exportación, reembolso, pago u operación vinculada esté en curso.
- No se permite eliminar archivos, documentos o adjuntos sin aplicar el mismo análisis de conservación usado para la base de datos.
- No se permite ejecutar la secuencia por decisión discrecional de Super Admin ni sin aprobación expresa y validación legal cuando corresponda.

---

## 13. Respaldo y restauración

1. El protocolo vigente establece «Restauración nunca automática»; D-20 no lo modifica.
2. Una solicitud de eliminación no debe reescribir respaldos existentes de forma automática.
3. La política futura debe definir retención, expiración y destrucción segura de copias de respaldo.
4. Toda restauración debe verificar si los datos restaurados entrarían en conflicto con una anonimización previa, un `legal_hold` o una obligación de conservación.
5. La restauración debe requerir autorización, motivo, actor, fecha, copia origen, hash y resultado verificado.
6. La restauración no debe reactivar permisos, planes, cobros ni estados comerciales por inferencia.
7. Los respaldos anteriores a una eliminación conservan copias históricas hasta que exista una política de expiración aprobada; mientras existan, no deben restaurarse directamente sin revisión de D-20.
8. Si se restaura un respaldo anterior a una eliminación o anonimización, debe realizarse una reconciliación posterior antes de exponer los datos; si aparece conflicto con una solicitud vigente, `legal_hold` u obligación de conservación, la restauración queda en espera y se escala.
9. Una solicitud de eliminación no autoriza borrar respaldos antiguos de inmediato ni conservarlos indefinidamente sin política; ambos extremos requieren decisión y fundamento.
10. D-20 no autoriza restauraciones ni acceso a respaldos por parte de Super Admin sin la autorización vigente correspondiente.

---

## 14. Permisos y responsabilidades

**Separación de funciones propuesta.** Solicita el propietario del tenant o el titular conforme a la política que se apruebe; autoriza el responsable legal/de datos según el alcance; ejecuta una persona designada y autorizada; supervisa auditoría/compliance. La acumulación de solicitud, autorización y ejecución en una sola persona requiere una salvaguarda adicional pendiente de aprobación.

| Rol | Responsabilidad propuesta | Límite |
|---|---|---|
| Propietario del tenant | Solicitar exportación, cancelación o eliminación de datos de su organización; recibir avisos. | No puede eliminar registros financieros/auditoriales sujetos a conservación ni saltarse `legal_hold`. |
| Titular de datos | Solicitar acceso, exportación, rectificación o eliminación conforme a la política que se apruebe. | Su solicitud no borra automáticamente históricos financieros. |
| Administrador delegado del tenant | Preparar solicitudes y aportar contexto operativo. | No decide plazos legales ni levantamiento de `legal_hold`. |
| Responsable legal/fiscal | Validar plazos, fundamento, obligaciones y bloqueos. | No autoriza implementación técnica por esta propuesta. |
| Responsable de datos / seguridad | Verificar identidad, alcance, clasificación, pertenencia por tenant y evidencia. | No crea permisos globales nuevos. |
| Ejecutor designado | Aplicar únicamente la operación autorizada, con identificador de solicitud y registro de resultado. | No decide alcance, plazos ni fundamento; no ejecuta si faltan autorización o validación. |
| Super Admin / plataforma | Puede intervenir solo según permisos vigentes y, si aplica, D-13. | No elimina, exporta ni anonimiza datos de cualquier tenant por discreción; D-20 no habilita exportación, retención, anonimización ni borrado de logs. |
| Infraestructura | Gestionar respaldo y restauración autorizados. | Restauración nunca automática; sin acceso discrecional a datos de tenant. |
| Auditoría / compliance | Revisar evidencia, integridad y cumplimiento de la política que se apruebe. | No modifica registros de auditoría. |

---

## 15. Controles, auditoría y evidencia

| Control | Evidencia mínima |
|---|---|
| Solicitud expresa | Identificador de solicitud, titular/propietario, fecha, motivo y alcance. |
| Verificación de identidad | Método usado y resultado; sin inventar mecanismos no aprobados. |
| Clasificación de datos | Categorías afectadas, campos o conjuntos en lenguaje funcional y responsable que clasifica. |
| Revisión legal | Fundamento, validador, fecha y conclusión; sin plazos inventados. |
| `legal_hold` | Existencia o ausencia, alcance, fecha de inicio/fin y aprobador. |
| Exportación previa | Alcance, formato, hash/checksum, fecha y confirmación de entrega. |
| Anonimización | Datos antes/después de forma controlada, actor, aprobador y método funcional. |
| Conservación financiera | Listado de registros conservados y razón de conservación. |
| Eliminación | Registros eliminados, método, actor, aprobación y verificación. |
| Respaldos | ID de copia, fecha, hash y política aplicable; sin reescritura automática. |
| Restauración | Autorización, copia origen, actor, fecha, motivo, validación y resultado. |
| Acceso sensible | Actor, rol, tenant, consulta realizada, motivo y fecha. |
| Cambios de estado | Estado anterior, estado nuevo, motivo, actor y fecha. |
| Cierre de solicitud | Constancia final de conservado, anonimizado, eliminado, en espera y notificado. |
| Idempotencia | Identificador único de solicitud, reintentos controlados y ausencia de exportaciones o borrados duplicados. |
| Aislamiento de exportación | Tenant solicitante, actor verificado, alcance aprobado y evidencia de que no se consultaron otros tenants. |
| Objetos fuera de base de datos | Inventario del archivo/documento, propietario, operación vinculada, hash y resultado de conservación o eliminación. |

**Matriz de gobierno por política.**

| Política | Regla concreta | Actor responsable | Condiciones para ejecutarla | Evidencia | Comportamiento ante fallos | Riesgo residual | Requiere aprobación del propietario |
|---|---|---|---|---|---|---|---|
| Retención | Conservar por categoría sin plazos numéricos propios. | Responsable legal/de datos. | Clasificación aprobada y ausencia de conflicto con conservación justificada. | Inventario, categoría, fundamento y validación. | Mantener dato, marcar revisión pendiente; nunca borrar por duda. | Retención excesiva si no se definen plazos. | Sí, junto con validación legal. |
| Exportación | Copia verificable, por tenant y alcance autorizado. | Propietario/titular solicita; responsable autorizado entrega. | Identidad verificada, `legal_hold` revisado, operación no duplicada. | Solicitud, tenant, actor, hash, formato y entrega. | Queda en espera; sin entrega parcial ni borrado posterior. | Exposición por alcance amplio o entrega indebida. | Sí. |
| Cancelación, vencimiento, gracia, solo lectura, abandono y reactivación | Cambiar estado sin eliminar datos; D-12 conserva consulta y exportación. | Operador/aplicación conforme a estados aprobados. | Estado comercial real y avisos correspondientes. | Cambio de estado, avisos, fecha y actor. | Mantener estado anterior seguro; no bloquear acceso de consulta. | Confusión operativa entre estados. | No para D-12 vigente; sí para cualquier cambio. |
| Eliminación lógica | Ocultar o desactivar acceso sin suprimir registros. | Ejecutor designado. | Solicitud o decisión de estado, alcance por tenant y registro. | Estado anterior/nuevo, motivo, actor y fecha. | Revertir a estado seguro; nunca interpretar como borrado. | Usuario inactivo con datos aún retenidos. | Sí, si se adopta como estado formal. |
| Eliminación definitiva y anonimización | Suprimir o anonimizar solo dato no indispensable y sin bloqueo. | Responsable legal/de datos autoriza; ejecutor designado aplica. | Exportación verificada, operaciones vinculadas cerradas o documentadas, `legal_hold` ausente. | Solicitud, aprobación, hash, antes/después y cierre. | Queda en espera; sin eliminación parcial ni reintento duplicado. | PII residual en archivos, logs o respaldos. | Sí y validación legal cuando corresponda. |
| Respaldos y restauración | Restauración manual, nunca automática; reconciliación antes de exponer. | Infraestructura autorizada. | Autorización, copia identificada, verificación y revisión de conflictos. | ID de copia, hash, actor, motivo y resultado. | Suspender restauración y escalar si hay conflicto con eliminación o conservación. | Copias antiguas con PII o resurrección de datos. | Sí para política de ciclo de vida; no para regla vigente de no automatismo. |
| Acceso de Super Admin y soporte | Sin eliminación, exportación ni anonimización discrecional. | Plataforma/soporte con permiso vigente. | Motivo, tenant, alcance, autorización vigente y auditoría. | Actor, permiso, tenant, consulta y resultado. | Denegar acceso y registrar intento. | Abuso de privilegio o consulta sensible. | Sí para cualquier permiso nuevo; D-13 sigue pendiente. |

---

## 16. Criterios de aceptación

- [ ] D-20 continúa como **PENDIENTE DE APROBACIÓN DEL PROPIETARIO** hasta respuesta expresa.
- [ ] No se han fijado plazos numéricos sin validación legal.
- [ ] No se afirma una obligación legal, fiscal o contable específica sin fuente profesional.
- [ ] No se autoriza borrado automático por vencimiento, gracia, solo lectura, cancelación, inactividad, downgrade ni suspensión.
- [ ] Ledger, pagos, comisiones, reembolsos, auditoría y snapshots quedan conservados.
- [ ] La exportación previa queda contemplada antes de anonimizar o eliminar.
- [ ] `legal_hold` bloquea eliminación y anonimización.
- [ ] D-10, D-11, D-12, D-18, C-07-S2 y C-08-S2 no se modifican.
- [ ] D-12 mantiene consulta y exportación en modo solo lectura.
- [ ] No se crean permisos de Super Admin ni acceso global por D-20; Super Admin no elimina datos de un tenant por discreción.
- [ ] Se distingue eliminación lógica de eliminación definitiva y el vencimiento, la suspensión y el abandono no activan esta última.
- [ ] Archivos, documentos y adjuntos están incluidos en inventario, retención, exportación y revisión de eliminación.
- [ ] Toda exportación queda limitada al tenant solicitante, con registro de alcance, hash e idempotencia.
- [ ] Los procesos futuros de exportación, anonimización y eliminación fallan cerrados, sin borrado parcial ni entregas duplicadas.
- [ ] Los respaldos anteriores a una eliminación no se restauran sin reconciliación; una restauración conflictiva queda en espera.
- [ ] La restauración sigue siendo manual y auditada.
- [ ] No se han creado migraciones, modelos, endpoints, jobs, configuraciones ni pruebas técnicas.
- [ ] No se ha ejecutado SQL, Artisan, PHPUnit ni cambio de base de datos.
- [ ] No se han realizado commits, push ni despliegues.
- [ ] La propuesta no cierra D-19, D-13, C-09 ni la asociación plan↔organización.

---

## 17. Decisiones a confirmar

| Decisión pendiente | Responsable de confirmación | Estado | Por qué no se decide aquí |
|---|---|---|---|
| Plazos exactos por categoría de datos | Validación legal y propietario | Pendiente | Requiere fundamento legal aplicable. |
| Base legal para conservación financiera y auditoría | Responsable legal/fiscal | Pendiente | No puede inventarse. |
| Definición operativa de PII para cada proceso | Responsable de datos/legal | Pendiente | Depende de inventario de datos aprobado. |
| Cuándo anonimizar frente a seudonimizar | Responsable de datos/legal | Pendiente | Son conceptos distintos con implicaciones distintas. |
| Criterios y aprobación de `legal_hold` | Responsable legal | Pendiente | Requiere procedimiento y propietario del bloqueo. |
| Quién puede levantar un `legal_hold` | Responsable legal/propietario | Pendiente | No se autoriza unilateralmente. |
| Alcance y formato de exportación | Propietario y responsable técnico | Pendiente | Requiere diseño e implementación aprobados. |
| Verificación de identidad del titular | Responsable de datos/seguridad | Pendiente | Requiere política por aprobar. |
| Política de retención de respaldos | Infraestructura, legal y propietario | Pendiente | El protocolo vigente solo prohíbe restauración automática. |
| Tratamiento de PII dentro de logs | Seguridad, auditoría y legal | Pendiente | Falta política de auditoría de consultas sensibles. |
| Permisos de Super Admin para exportar o eliminar | Propietario y arquitectura | Pendiente | No se autorizan permisos platform por D-20. |
| Acceso de soporte a datos de tenant | Propietario; D-13 si aplica | Pendiente | D-13 sigue pendiente. |
| Umbral de «abandono prolongado» y sus consecuencias | Propietario y legal | Pendiente | No existe plazo definido; hoy solo se prevén avisos y revisión sin borrado. |
| Inventario y política de archivos, documentos y adjuntos | Propietario, legal y responsable técnico | Pendiente | El almacenamiento fuera de la base de datos requiere clasificación y evidencia propias. |
| Ciclo de vida de respaldos antiguos y reconciliación en restauración | Infraestructura, legal y propietario | Pendiente | El protocolo vigente no define expiración ni manejo de copias previas a una eliminación. |
| Procedimiento ante solicitudes fraudulentas | Seguridad, legal y propietario | Pendiente | Requiere política de verificación de identidad y escalado. |
| Identidad de usuarios con pertenencia múltiple | Propietario y arquitectura | Pendiente | Una solicitud por tenant no decide la cuenta global. |
| Idempotencia y comportamiento ante fallos de procesos futuros | Propietario y arquitectura | Pendiente | Requiere diseño técnico autorizado; la propuesta solo fija el principio de fallar cerrado. |
| Proveedor y coste de SMS/WhatsApp | D-19 | Pendiente | D-19 no resuelta. |
| Autorización de implementación | Propietario | Pendiente | Esta propuesta es documental. |

---

## 18. Texto literal propuesto

**Texto propuesto — no aprobado. Estado: PENDIENTE DE APROBACIÓN DEL PROPIETARIO.**

Se propone aprobar un marco de retención y eliminación de datos personales basado en conservación de la integridad histórica, reducción controlada de PII y validación legal previa. Se distinguen la eliminación lógica, que solo cambia estado o visibilidad sin suprimir datos, de la eliminación definitiva, que suprime o anonimiza datos y requiere autorización expresa. Las organizaciones, cuentas, ventas, pagos, reembolsos, saldos, comisiones, ledger, auditoría, snapshots históricos y documentos vinculados se conservan y no se eliminan automáticamente por vencimiento comercial, período de gracia, modo solo lectura, cancelación voluntaria, cambio de plan, inactividad, suspensión administrativa, eliminación lógica o reactivación. La retención o eliminación de datos constituye un estado independiente, sujeto a esta decisión y a la validación legal correspondiente, y no se activa por inferencia desde decisiones comerciales ya aprobadas.

Se propone que la PII operativa pueda anonimizarse únicamente cuando deje de ser necesaria, exista fundamento legal validado, se haya ofrecido una exportación previa verificable y no exista `legal_hold`, obligación de conservación, disputa, investigación o requerimiento aplicable. Toda exportación debe resolverse dentro del tenant del solicitante, registrar solicitante, actor, tenant, fecha, alcance, formato, evidencia de integridad y confirmación de entrega, y no debe duplicarse por reintentos. La anonimización no debe alterar ledger, pagos, comisiones, reembolsos, saldos, citas ni auditoría, y no debe presentarse como tal una simple seudonimización. Si una verificación, exportación o autorización falla, la solicitud queda en espera y no se ejecuta eliminación parcial.

Se propone que `legal_hold` bloquee eliminación y anonimización mientras esté vigente, con registro de fundamento, alcance, aprobador, fecha de inicio y fecha de levantamiento. No se fijan plazos numéricos en esta propuesta; los plazos exactos, las obligaciones aplicables, el tratamiento de PII en registros de auditoría y respaldos, el alcance de exportación, los permisos de Super Admin y el procedimiento de verificación de identidad quedan sujetos a validación legal y a decisión expresa posterior.

Se propone que los respaldos y restauraciones se rijan por el protocolo vigente, que establece que la restauración nunca es automática. Una solicitud de eliminación no reescribe respaldos existentes de forma automática; toda restauración requiere autorización, motivo, actor, fecha, copia de origen, verificación y registro. Si un respaldo es anterior a una eliminación o anonimización, debe reconciliarse antes de exponer los datos; si hay conflicto con una solicitud vigente, `legal_hold` u obligación de conservación, la restauración queda en espera y se escala.

Esta propuesta no autoriza implementación, código, migraciones, modelos, endpoints, jobs, configuración, acceso global, cambio de permisos, borrado físico general, eliminación en cascada, eliminación arbitraria por Super Admin, cobro automático ni modificación de D-10, D-11, D-12, D-18, C-07-S2, C-08-S2, C-08-S0, D-13, D-19, C-09 ni de la asociación plan↔organización.

**Estado final de la propuesta:** PENDIENTE DE APROBACIÓN DEL PROPIETARIO.

---

# Propuesta D-20 — versión 2: decisiones de producto y condiciones legales

**Estado:** PENDIENTE DE APROBACIÓN DEL PROPIETARIO.
**Relación con la versión 1:** esta sección añade decisiones de producto y condiciones operativas. No sustituye ni reescribe la sección 18; el texto histórico y su estado se conservan.
**Límite:** esta versión no aprueba D-20, no fija plazos legales, no crea permisos ni autoriza implementación. D-12 permanece como fuente de verdad para vencimiento, gracia de siete días y modo de solo lectura. No se modifican D-10, D-11, D-18, C-07-S2, C-08-S2 ni C-08-S0.

## 1. Texto propuesto de la decisión

**Texto propuesto v2 — no aprobado.**

Se propone que el propietario apruebe un marco general de ciclo de vida organizacional, conservación de información, exportación, anonimización y eliminación, separando expresamente el estado comercial de la organización del estado de conservación de los datos. La organización puede estar activa, en periodo de gracia, en solo lectura, suspendida administrativamente, cancelada comercialmente, con eliminación lógica solicitada, en proceso de eliminación o con eliminación definitiva completada. El vencimiento, la gracia, el solo lectura, la suspensión, la cancelación, la inactividad y el downgrade no activan por sí solos eliminación definitiva ni anonimización.

Se propone que la información financiera, el ledger, los pagos, los reembolsos, las comisiones, los snapshots y la auditoría conserven su integridad conforme a las decisiones vigentes. La conservación del registro no implica conservar indefinidamente identificadores personales; cualquier reducción, anonimización o limitación de identificadores queda sujeta a validación legal y a la política aprobada. La anonimización irreversible se distingue de la seudonimización, y esta última no se presenta como anonimización.

Se propone que toda exportación quede limitada al tenant autorizado, con alcance y categorías explícitas, exclusión de datos de otros tenants, tratamiento de archivos y documentos vinculados, evidencia de integridad, protección del archivo generado, confirmación de entrega, caducidad de temporales, idempotencia ante reintentos y fallo cerrado si la generación no puede verificarse. No se fijan aquí formatos, medios, plazos de entrega ni tecnologías como decisiones aprobadas.

Se propone que `legal_hold` sea un bloqueo de conservación con motivo obligatorio, alcance por organización, usuario, archivo o categoría, aprobación legal, auditoría, revisión periódica y escalado ante indisponibilidad del responsable. La existencia de un bloqueo no autoriza la consulta de datos: el acceso requiere una autorización separada, mínima y auditada. Super Admin no crea, levanta ni modifica bloqueos por discreción.

Se propone que las copias de respaldo se inventaríen funcionalmente, que la restauración nunca sea automática y que todo dato restaurado sea reconciliado con eliminaciones, anonimizaciones y bloqueos vigentes antes de exponerse. No se propone reescritura automática de respaldos. Si la reconciliación no es posible, la restauración queda en espera y se escala. Los procesos futuros cumplen idempotencia, fallo cerrado, separación entre autorización y ejecución, control de concurrencia, reanudación segura, ausencia de borrados parciales, aislamiento por tenant, detección de inconsistencias, supervisión y alertas.

Esta propuesta no autoriza implementación, código, migraciones, modelos, endpoints, jobs, colas, cambios de configuración, creación de permisos, acceso a bases de datos, ejecución de SQL, Artisan o PHPUnit, procesos de eliminación, commits, push ni despliegues. Tampoco inicia la asociación plan↔organización ni C-09.

## 2. Políticas de producto

| Política | Regla cerrada en propuesta | No se permite |
|---|---|---|
| Separación de estados | El estado comercial y el estado de conservación se registran por separado. | Derivar eliminación de un estado comercial. |
| D-12 como fuente comercial | Vencimiento → 7 días configurables de gracia → solo lectura sin renovación. | Cambiar el plazo, bloquear consulta o bloquear exportación. |
| No eliminación automática | Cancelación, suspensión, vencimiento, inactividad y downgrade conservan datos. | Borrar, anonimizar o desactivar registros por esos eventos. |
| Reactivación | Desde gracia, solo lectura o cancelada, la reactivación conserva historial. | Reactivar una eliminación definitiva completada como si nada hubiera ocurrido. |
| Solicitudes | Solo se procesan solicitudes con identidad y autoridad verificables dentro del tenant correcto. | Aceptar solicitudes verbales no verificables o ampliar alcance a otra organización. |
| Fail closed | Ante duda, conflicto, fallo o falta de autorización, la operación queda en espera. | Ejecutar eliminación, exportación o restauración parcial. |
| Separación de funciones | Solicitar, autorizar, ejecutar y supervisar son funciones distintas. | Que un Super Admin decida y ejecute por discreción. |
| Conservación | El historial financiero y de auditoría se mantiene íntegro; la PII se minimiza solo con base validada. | Borrar ledger, pagos, reembolsos, comisiones, snapshots ni auditoría. |
| Respaldos | Restauración manual, inventario funcional y reconciliación obligatoria. | Reescribir o eliminar respaldos automáticamente por una solicitud. |
| Procesos futuros | Deben ser verificables, idempotentes y auditables antes de autorizarse. | Implementar jobs, colas o endpoints sin decisión expresa. |

## 3. Matriz de estados

Los estados siguientes son organizacionales. El estado de conservación es independiente y puede ser `sin bloqueo`, `retenido`, `bajo legal_hold`, `eliminación lógica`, `en proceso` o `completada` según corresponda.

| Estado organizacional | Causa | Acceso | Escrituras | Efecto sobre datos | Estado de conservación independiente | Actor que registra | Evidencia |
|---|---|---|---|---|---|---|---|
| Activa | Vigencia vigente y sin bloqueo comercial. | Completo según plan. | Permitidas según permisos vigentes. | Ninguno. | Sin bloqueo o el que legalmente aplique. | Aplicación/operador tenant. | Estado anterior, fecha, actor, vigencia. |
| En periodo de gracia | Vencimiento comercial; D-12. | Completo durante 7 días configurables. | Permitidas con avisos. | Ninguno; no se elimina nada. | Sin bloqueo por gracia. | Aplicación conforme D-12. | Inicio/fin, avisos, actor o sistema. |
| Solo lectura | Fin de gracia sin renovación; D-12. | Login, consulta, histórico y exportación. | Bloqueadas altas, ediciones, citas, agenda y escrituras operativas; solo acciones técnicas de integridad/seguridad. | Ninguno. | Sin bloqueo por solo lectura. | Aplicación conforme D-12. | Transición, bloqueos, intentos denegados, exportaciones. |
| Suspendida administrativamente | Seguridad, incidente o incumplimiento, con motivo. | Mínimo necesario y autorizado. | Bloqueo temporal. | Ninguno; conserva evidencia de investigación. | Puede coexistir con `legal_hold`. | Autoridad autorizada; soporte solo si aplica D-13. | Motivo, actor, fecha, aprobación, alcance, revisión. |
| Cancelada comercialmente | Decisión voluntaria del propietario o baja comercial. | Según política comercial aprobada; conserva consulta si aplica. | Sin altas nuevas; sin borrado. | Ninguno. | Sin bloqueo por cancelación. | Propietario/operador. | Solicitud, motivo, fecha, alcance. |
| Eliminación lógica solicitada | Solicitud registrada, pendiente de validación. | Solo lo necesario para validar y preparar exportación. | Sin eliminación; solo revisión y pausa. | Ningún dato suprimido; solo marca de solicitud. | Solicitada / en espera. | Responsable de datos. | Identificador de solicitud, actor, tenant, motivo, estado. |
| En proceso de eliminación | Autorización, validación y alcance completos. | Restringido al ejecutor y supervisión. | Solo operación autorizada, con control de concurrencia. | Anonimización o supresión solo del alcance permitido. | En proceso. | Ejecutor designado. | Aprobación, hash de exportación, antes/después, bitácora. |
| Eliminación definitiva completada | Operación cerrada y verificada. | Solo evidencia y datos conservados por obligación. | Sin operaciones sobre datos eliminados. | Solo lo autorizado fue eliminado o anonimizado. | Completada, con registro de conservación. | Responsable de datos / auditoría. | Cierre, constancia, notificación, evidencia de conservación. |

**Regla de reactivación:** desde gracia, solo lectura o cancelada, la reactivación restaura acceso sin borrar ni perder historial. Desde eliminación definitiva completada, no hay reactivación de datos eliminados; solo puede haber una nueva operación comercial independiente sobre lo que legalmente se conservó.

## 4. Matriz de responsabilidades

| Rol | Puede solicitar | Puede autorizar | Puede ejecutar | Límites |
|---|---|---|---|---|
| Propietario del tenant | Exportación, eliminación lógica, pausa o revocación antes de ejecución. | Autoriza alcance de su organización, sin saltarse `legal_hold`. | No por defecto; solo si es ejecutor designado. | No elimina registros sujetos a conservación ni decide plazos legales. |
| Titular de datos | Acceso, exportación o eliminación conforme a política futura. | No. | No. | Su identidad y autoridad deben verificarse; no actúa sobre otras personas u organizaciones. |
| Administrador delegado | Prepara solicitudes y aporta contexto. | No decide legal_hold ni alcance sensible. | No por defecto. | No amplía permisos ni consulta otros tenants. |
| Responsable legal/fiscal | Solicita `legal_hold`, valida obligaciones y fundamento. | Aprueba o levanta bloqueos conforme a su política. | No ejecuta borrado. | No fija plazos sin fundamento; no autoriza implementación. |
| Responsable de datos / seguridad | Solicita revisión, clasifica y verifica. | Autoriza alcance técnico-funcional dentro de lo validado. | No por defecto. | No crea permisos globales; verifica pertenencia por tenant. |
| Ejecutor designado | No decide alcance. | No autoriza. | Aplica solo la operación autorizada. | No ejecuta si falta evidencia, validación o aprobación. |
| Super Admin / plataforma | Puede registrar incidente o solicitud de soporte solo con motivo. | No crea ni levanta `legal_hold` por discreción; no autoriza eliminación. | No elimina, exporta ni anonimiza datos de un tenant por decisión propia. | Solo permisos vigentes; D-13 pendiente para soporte; toda acción auditada. |
| Infraestructura | Solicita restauración autorizada. | No decide conservación. | Gestiona copias y restauraciones autorizadas. | Sin acceso discrecional a datos de tenant; restauración nunca automática. |
| Auditoría / compliance | Solicita revisión de evidencia. | No ejecuta operaciones. | Supervisa y alerta. | No modifica registros de auditoría. |
| Proveedor externo | No define política. | No autoriza eliminación ni conservación. | Solo procesa conforme a contrato y decisión vigente. | Requiere inventario y control; transferencias sujetas a validación legal. |

**Indisponibilidad del responsable de `legal_hold`:** el bloqueo permanece. Se escala al suplente designado o, si no existe, al propietario y al responsable legal disponible. No hay levantamiento automático por ausencia, antigüedad ni falta de respuesta.

## 5. Matriz de datos y tratamiento

| Categoría | Tratamiento de producto | No se altera automáticamente | Posible minimización o anonimización | Validación requerida | Riesgo residual |
|---|---|---|---|---|---|
| Ventas, líneas, pagos, reembolsos, saldos y comisiones | Conservar registro íntegro y reconstruible. | Totales, moneda, snapshots, idempotencia, operaciones separadas. | Identificadores personales no indispensables, solo si validado. | Legal/fiscal y D-18. | Exposición de PII en registros financieros. |
| Ledger y movimientos compensatorios | Conservar; corregir con movimientos, nunca borrando. | Historial completo. | Solo datos de identificación indirecta si no afectan cuadre. | Legal/fiscal. | Pérdida de trazabilidad si se simplifica en exceso. |
| Auditoría de negocio | Conservar actor, fecha, motivo y alcance. | Registros de auditoría. | PII dentro de detalles, solo con política aprobada. | Legal y política de auditoría. | Logs con PII excesiva. |
| Seguridad y control de acceso | Conservar evidencia mínima necesaria. | Evidencia de incidentes y accesos sensibles. | Detalles personales no necesarios, sujeto a política futura. | Seguridad y legal. | Bloqueo indefinido o borrado indebido de evidencia. |
| Clientes y contacto operativo | Clasificar por necesidad operativa. | Relaciones necesarias para el histórico financiero/operativo si aplica. | Nombre, correo, teléfono y dirección, si no son indispensables. | Legal y responsable de datos. | Reidentificación por combinación de campos. |
| Citas, agenda y tareas | Conservar historial de la operación. | Citas facturadas y su vínculo con venta. | Datos de contacto y recordatorios, si no son necesarios. | Operación y legal. | Borrar cita que sostiene una venta. |
| Notas de texto libre | Tratar como categoría de alto riesgo por identificadores indirectos. | No se asume anonimización automática. | Revisión, redacción o exclusión del alcance exportable, según política futura. | Responsable de datos y legal. | PII oculta en texto, nombres, apodos o referencias. |
| Archivos, fotos y documentos | Inventariar y clasificar como la operación o persona vinculada. | Comprobantes y documentos sujetos a conservación. | Metadatos e imágenes con PII, solo con revisión. | Legal, seguridad y propietario. | Fotografías, metadatos y adjuntos fuera del control de BD. |
| Preferencias de marketing | Registrar consentimiento y revocación. | Evidencia de consentimiento/revocación. | Preferencias y datos de contacto de marketing. | Legal y D-19 si aplica proveedor. | Seguir usando datos tras revocación. |
| Credenciales y sesiones | Regular por política de seguridad futura. | Evidencia de acceso necesaria. | Registros caducos según política aprobada. | Seguridad; no D-20 por sí sola. | Borrado de logs de seguridad sin base. |
| Respaldos | Ciclo de vida separado. | Copias existentes hasta política aprobada. | No se reescriben automáticamente. | Infraestructura, legal y propietario. | PII en copias antiguas. |

**Regla central:** conservar un registro no equivale a conservar todos sus identificadores personales. La distinción entre registro e identificador debe resolverse por categoría, con validación legal antes de cualquier cambio.

## 6. Exportación

**Contrato funcional propuesto:**

1. **Tenant autorizado:** la exportación se resuelve solo dentro del tenant del solicitante verificado; se registra `tenant_id` y actor.
2. **Exclusión:** quedan excluidos datos de otros tenants, agregaciones multi-tenant y registros fuera del alcance aprobado.
3. **Alcance:** se declaran categorías, rango funcional, operaciones vinculadas y archivos incluidos.
4. **Adjuntos:** documentos, fotos y comprobantes se listan en un manifiesto funcional con identificador, tenant, operación vinculada y evidencia de integridad.
5. **Integridad:** se genera evidencia verificable del contenido, como manifiesto y hash/checksum; el mecanismo exacto queda para diseño técnico aprobado.
6. **Protección:** el archivo generado queda restringido, cifrado en tránsito y reposo conforme a estándares futuros, sin enlaces públicos ni acceso por Super Admin por defecto.
7. **Entrega:** se exige confirmación de entrega al solicitante autorizado y registro de fecha, actor y alcance.
8. **Caducidad:** los archivos temporales se eliminan de forma segura al cumplir el plazo técnico que se apruebe; este documento no fija plazo numérico.
9. **Idempotencia:** un identificador de solicitud evita exportaciones duplicadas ante reintentos.
10. **Fallo:** si la generación falla, queda incompleta, no puede verificarse o hay duda de tenant, la operación queda en espera: no se entrega ni autoriza eliminación posterior.
11. **`legal_hold`:** si existe bloqueo, la exportación requiere revisión legal antes de entregarse; el bloqueo no convierte automáticamente la exportación en permitida.
12. **Formatos y plazos:** se recomienda un formato legible y documentado, pero no se fija aquí formato, medio ni plazo de entrega como decisión aprobada.

## 7. Anonimización y eliminación

**Definiciones cerradas en propuesta:**

- **Anonimización irreversible:** el dato deja de identificar a la persona con los medios razonablemente disponibles y no puede revertirse.
- **Seudonimización:** sustitución de identificadores por valores alternativos; sigue siendo dato personal si permite reidentificación. No se presenta como anonimización.
- **Eliminación lógica:** cambio de estado o visibilidad; no suprime dato.
- **Eliminación definitiva:** supresión o anonimización irreversible del alcance autorizado; requiere solicitud, autoridad, fundamento, exportación previa cuando corresponda y evidencia.

**Categorías que podrían anonimizarse, sujeto a validación:** PII operativa no indispensable, datos de contacto no necesarios, preferencias de marketing, metadatos de archivos y campos indirectos de notas libres.

**Categorías que no deben alterarse automáticamente:** ledger, pagos, reembolsos, comisiones, totales, snapshots, reglas aplicadas, integridad de citas facturadas, auditoría y evidencia de seguridad.

**Reglas operativas:**

1. La solicitud se registra con identificador único, tenant, actor, motivo, fecha y alcance.
2. Se verifica identidad, autoridad, pertenencia al tenant y ausencia de conflicto con `legal_hold`.
3. Se revisan pagos pendientes, reembolsos en curso, exportaciones activas, tareas abiertas y sucursales con operaciones pendientes; si hay conflicto, queda en espera.
4. Se ofrece exportación previa verificable antes de anonimizar o eliminar.
5. Se clasifican datos estructurados, notas libres, archivos, fotografías y metadatos.
6. Las notas de texto libre no se consideran anonimizadas por reglas de campo; requieren revisión, redacción o exclusión según política futura.
7. Las fotos, documentos y archivos se tratan según su contenido, metadatos y vínculo con la operación; no se asume que quitar el nombre del archivo elimina PII.
8. Se evitan identificadores indirectos mediante revisión de combinaciones como nombre, correo, teléfono, folio, ubicación, fechas exactas y referencias en texto.
9. La validación de efectividad debe demostrar que el alcance declarado fue aplicado y que las relaciones históricas necesarias siguen reconstruibles; el método exacto se define técnicamente.
10. La ejecución mantiene relaciones históricas mediante identificadores no personales o mecanismos validados, sin borrar registros financieros ni de auditoría.
11. Antes de la ejecución irreversible, el solicitante autorizado puede pausar o revocar la solicitud; después, solo se tramita una nueva solicitud de corrección con revisión legal.
12. Una solicitud fraudulenta o disputada se congela, se documenta y se escala a seguridad y legal sin eliminar dato alguno.

## 8. Respaldos y restauración

**Política operativa conceptual:**

1. **Inventario funcional:** se registra cada copia por identificador, ubicación lógica, fecha, alcance de tenant, hash o evidencia equivalente, estado y política aplicable.
2. **Diferencias:** respaldo es copia de recuperación; retención es decisión de conservación; restauración es recuperación controlada. No se confunden.
3. **Copias anteriores a eliminación:** permanecen hasta que exista política de expiración aprobada; una solicitud de eliminación no las reescribe ni las destruye automáticamente.
4. **Registro de pendientes:** la organización debe poder identificar eliminaciones, anonimizaciones y bloqueos vigentes aplicables a cada tenant antes de restaurar.
5. **Reconciliación obligatoria:** antes de exponer datos restaurados se comparan con el registro de solicitudes y bloqueos; solo se expone lo compatible con el estado vigente.
6. **Conflictos:** si los datos restaurados incluyen información que debía estar eliminada o anonimizada, la restauración queda en espera, se preserva evidencia y se escala a responsable de datos/legal.
7. **No automatismo:** no se propone reescritura automática de respaldos ni restauración automática; el protocolo vigente se mantiene.
8. **Copias inmutables o WORM:** se tratan como restricción operativa; no se editan. Su destrucción, conservación y uso en restauración requieren decisión legal/propietario.
9. **Proveedores externos:** se incluyen en el inventario y en la reconciliación; no pueden eliminar, conservar indefinidamente ni restaurar datos por decisión propia.
10. **Evidencia:** se registra autorización, copia origen, hash, actor, fecha, motivo, resultado de reconciliación y datos excluidos o reaplicados.
11. **Imposibilidad de reconciliar:** fallo cerrado; no se expone la información restaurada y se escala.
12. **Transferencias:** cualquier salida de copias fuera de la jurisdicción o proveedor requiere validación legal previa; este documento no decide sobre transferencias internacionales.

## 9. Requisitos de seguridad

| Requisito | Criterio verificable | Estado |
|---|---|---|
| Idempotencia | Una solicitud repetida no genera exportaciones, anonimizaciones ni eliminaciones duplicadas. | Cerrado en propuesta; pendiente de aprobación. |
| Fallo cerrado | Ante error, duda o falta de autorización, la operación queda en espera sin cambios parciales. | Cerrado en propuesta; pendiente de aprobación. |
| Separación de autorización y ejecución | El autorizador y el ejecutor quedan registrados por separado; Super Admin no acumula decisiones discrecionales. | Cerrado en propuesta; pendiente de aprobación. |
| Registro de actor, motivo, fecha y alcance | Toda solicitud, pausa, aprobación, exportación, eliminación, bloqueo y restauración queda trazable. | Cerrado en propuesta; pendiente de aprobación. |
| Control de concurrencia | No coexisten eliminación, exportación, restauración o cambio de estado incompatibles sobre el mismo alcance. | Cerrado en propuesta; pendiente de aprobación. |
| Reanudación segura | Solo se reanuda desde un punto verificable; si no lo está, se reinicia la validación. | Cerrado en propuesta; pendiente de aprobación. |
| Ausencia de borrados parciales | No se confirma éxito hasta verificar todo el alcance; si falla, se mantiene estado seguro. | Cerrado en propuesta; pendiente de aprobación. |
| Aislamiento por tenant | Toda operación registra y valida el tenant; ninguna consulta cruza organizaciones sin decisión expresa. | Cerrado en propuesta; pendiente de aprobación. |
| Detección de inconsistencias | Se comparan estado declarado, evidencia y datos efectivos; las diferencias generan alerta. | Cerrado en propuesta; pendiente de aprobación. |
| Supervisión y alertas | Se alertan solicitudes en espera, fallos, disputas, `legal_hold`, restauraciones conflictivas y accesos sensibles. | Cerrado en propuesta; pendiente de aprobación. |
| Autenticación y autoridad | Se requiere mecanismo aprobado para verificar identidad, pertenencia y rol; si no existe, la solicitud queda en espera. | Requisito futuro; mecanismo no inventado. |
| Diseño técnico | Jobs, colas, modelos, endpoints, formatos y campos se definen en fase técnica posterior. | Diferido; no autorizado aquí. |

## 10. Dependencias legales

Las siguientes cuestiones requieren asesoría legal/fiscal especializada y no se resuelven en esta propuesta:

- Plazos de conservación por categoría de datos.
- Derechos y solicitudes de titulares, incluidos acceso, rectificación, oposición, portabilidad o eliminación cuando apliquen.
- Obligaciones fiscales y contables aplicables a la operación.
- Conservación de registros financieros y documentación de soporte.
- Transferencias internacionales o salida de datos a proveedores fuera de la jurisdicción aplicable.
- Datos procesados por terceros y responsabilidades contractuales.
- Excepciones de conservación, bloqueos y levantamientos.
- Destrucción de respaldos, copias inmutables y temporales.
- Tratamiento de información en litigios, investigaciones o requerimientos de autoridad.
- Verificación de identidad y validez de solicitudes de eliminación.
- Tratamiento de PII en auditoría, logs y notas libres.
- Criterios para considerar una anonimización efectiva conforme al marco aplicable.

Se recomienda revisar el marco mexicano aplicable de protección de datos personales y las obligaciones fiscales/contables correspondientes a la operación, sin citar artículos, fijar plazos ni convertir interpretaciones jurídicas en decisiones aprobadas.

## 11. Riesgos residuales

| Riesgo | Mitigación propuesta | Responsable | Estado |
|---|---|---|---|
| Retención excesiva por falta de plazos | Clasificación por categoría y validación legal antes de cualquier borrado o anonimización. | Legal / propietario. | Pendiente. |
| PII en registros financieros | Separar integridad del registro de identificadores personales; minimizar solo con base validada. | Legal / datos. | Pendiente. |
| PII en notas libres y archivos | Inventario, revisión, redacción o exclusión del alcance; no asumir anonimización automática. | Responsable de datos. | Pendiente. |
| Restauración que reintroduce datos eliminados | Reconciliación obligatoria y fallo cerrado antes de exponer. | Infraestructura / datos. | Mitigado en propuesta; validación futura. |
| Copias WORM o de terceros sin control | Inventario, restricción de restauración y decisión legal/propietario. | Infraestructura / legal. | Pendiente. |
| Solicitud fraudulenta o tenant equivocado | Verificación de identidad, autoridad y tenant; congelación y escalado. | Seguridad / datos. | Mitigado en propuesta; mecanismo futuro. |
| Super Admin con acceso indebido | Prohibición de acción discrecional, permisos vigentes y auditoría; D-13 pendiente. | Plataforma / propietario. | Mitigado en propuesta; permisos futuros. |
| Bloqueo `legal_hold` indefinido | Revisión periódica, suplente y escalado; sin levantamiento automático. | Legal. | Pendiente de política. |
| Borrados parciales o duplicados | Idempotencia, concurrencia, reanudación segura y fallo cerrado. | Arquitectura futura. | Cerrado en propuesta; no implementado. |
| Exportación con alcance amplio | Alcance explícito, tenant, manifiesto, hash, entrega confirmada y temporales caducados. | Responsable de datos. | Mitigado en propuesta; parámetros futuros. |

## 12. Decisiones expresas que el propietario debe resolver

**Matriz de decisiones**

| Decisión | Propuesta | Responsable | Requiere asesoría legal | Requiere aprobación del propietario | Estado |
|---|---|---|---|---|---|
| **[Decisión de producto]** Estados organizacionales | Adoptar los ocho estados y mantener separado el estado de conservación. | Propietario / arquitectura. | No. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** No eliminación automática | Vencimiento, gracia, solo lectura, suspensión, cancelación, inactividad y downgrade no eliminan. | Propietario. | No. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** D-12 como fuente comercial | Mantener 7 días configurables, acceso completo en gracia y solo lectura posterior. | Propietario. | No. | No para lo ya aprobado; sí para cambios. | Ya aprobada en D-12; no se reabre. |
| **[Decisión de producto]** Solicitantes y autoridad | Propietario/titular solicitan; responsable legal/de datos autoriza; ejecutor designado aplica. | Propietario / datos / legal. | Parcial. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** Verificación de identidad | Requiere mecanismo aprobado; si no existe, solicitud en espera. | Seguridad / datos. | Sí. | Sí. | Requisito cerrado; mecanismo pendiente. |
| **[Decisión de producto]** Usuarios multi-organización | Toda solicitud se resuelve por tenant; no se afecta otra organización ni cuenta global por inferencia. | Propietario / arquitectura. | Parcial. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** Solicitudes fraudulentas o disputadas | Congelar, documentar, escalar y no eliminar. | Seguridad / legal. | Sí. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** Pausa o revocación | Permitida antes de ejecución irreversible; después requiere nueva solicitud. | Propietario / datos. | Parcial. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión operativa]** `legal_hold` | Motivo obligatorio, alcance, aprobación legal, auditoría, revisión, suplente y sin levantamiento automático. | Legal. | Sí. | Sí. | Cerrada como modelo; procedimiento pendiente. |
| **[Decisión de producto]** Consulta bajo `legal_hold` | El bloqueo no autoriza consulta; acceso requiere autorización separada. | Legal / seguridad. | Sí. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** Exportación por tenant | Alcance explícito, exclusión cross-tenant, adjuntos, integridad, entrega y fallo cerrado. | Responsable de datos. | Parcial. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión técnica futura]** Formato, medio y plazo de exportación | No se fijan aquí; se recomienda definirlos en fase técnica. | Arquitectura / propietario. | No. | Sí, antes de implementar. | Diferida. |
| **[Decisión de producto]** Anonimización vs seudonimización | Definiciones cerradas; seudonimización no se presenta como anonimización. | Datos / legal. | Sí. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** Categorías no alterables automáticamente | Finanzas, ledger, pagos, reembolsos, comisiones, snapshots, citas facturadas, auditoría y seguridad. | Propietario / legal. | Sí para identificadores. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión de producto]** Notas y archivos | Tratamiento de alto riesgo, inventario y revisión; sin anonimización automática asumida. | Datos / seguridad. | Sí. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión operativa]** Inventario de respaldos | Registro funcional de copias, ubicación lógica, estado y política. | Infraestructura. | Parcial. | Sí. | Cerrada como principio; detalle pendiente. |
| **[Decisión de producto]** Restauración y reconciliación | Manual, nunca automática; fallo cerrado si hay conflicto. | Infraestructura / datos. | Sí. | Sí. | Cerrada en propuesta v2; pendiente de aprobación. |
| **[Decisión operativa]** Copias WORM y terceros | No reescritura; control mediante inventario, restricción y decisión legal/propietario. | Infraestructura / legal. | Sí. | Sí. | Cerrada como principio; política pendiente. |
| **[Decisión técnica futura]** Jobs, colas, modelos, endpoints y campos | Se definen solo si se autoriza implementación. | Arquitectura. | No. | Sí, antes de implementar. | Diferida; no autorizada. |
| **[Validación legal/fiscal]** Plazos por categoría | No se fijan en esta propuesta; requieren asesoría. | Legal / fiscal. | Sí. | Sí, para aprobar plazos. | Pendiente. |
| **[Validación legal/fiscal]** Derechos de titulares y excepciones | Requieren interpretación del marco aplicable. | Legal. | Sí. | Sí. | Pendiente. |
| **[Validación legal/fiscal]** Fiscalidad, contabilidad y registros financieros | Requieren validación profesional; D-18 no se reabre. | Fiscal / legal. | Sí. | Sí. | Pendiente. |
| **[Validación legal/fiscal]** Transferencias y terceros | Requieren revisión legal y contractual. | Legal / infraestructura. | Sí. | Sí. | Pendiente. |
| **[Validación legal/fiscal]** Destrucción de respaldos y litigios | Requiere fundamento y procedimiento especializado. | Legal / infraestructura. | Sí. | Sí. | Pendiente. |

**Respuestas expresas solicitadas al propietario:**

1. ¿Aprueba el marco general de producto de la versión 2 sin aprobar plazos legales?
2. ¿Confirma los ocho estados organizacionales y la separación del estado de conservación?
3. ¿Confirma que cancelación, suspensión, vencimiento, inactividad y downgrade no activan eliminación?
4. ¿Confirma el modelo de solicitante, autorizador, ejecutor y supervisor?
5. ¿Confirma la prohibición de acción discrecional de Super Admin sobre exportación, eliminación y `legal_hold`?
6. ¿Confirma que `legal_hold` no otorga permiso de consulta?
7. ¿Confirma el contrato funcional de exportación por tenant y fallo cerrado?
8. ¿Confirma la distinción entre anonimización irreversible y seudonimización?
9. ¿Confirma que las notas libres, fotos y documentos requieren tratamiento especial?
10. ¿Confirma que no se reescribirán respaldos automáticamente y que toda restauración será reconciliada?
11. ¿Autoriza solicitar asesoría legal/fiscal para las dependencias listadas?
12. ¿Confirma que cualquier implementación requiere una autorización independiente?

---

**Estado final de la propuesta:** PENDIENTE DE APROBACIÓN DEL PROPIETARIO.

---

# Propuesta D-20 — corrección final: dos máquinas de estados y gobierno de responsabilidades

**Estado:** PENDIENTE DE APROBACIÓN DEL PROPIETARIO.
**Relación con versiones anteriores:** esta corrección no reescribe la sección 18 ni la versión 2. Precisiones: la matriz de estados de la versión 2 queda como antecedente histórico; para efectos de decisión, la fuente actual del modelo de estados es esta corrección.
**Límite:** no aprueba D-20, no fija plazos legales, no crea permisos, no autoriza implementación y no modifica decisiones aprobadas.

## 1. Dos máquinas de estados

### A. Estado comercial y operativo de la organización

Se rige por D-10, D-11 y D-12. Es independiente del estado del proceso de conservación/eliminación.

| Estado comercial | Condición | Acceso | Escrituras | Fuente |
|---|---|---|---|---|
| Activa | Vigencia vigente y sin suspensión. | Completo según plan y permisos vigentes. | Permitidas conforme a permisos vigentes. | D-10, D-11, D-12. |
| En periodo de gracia | Vencimiento comercial sin renovación, dentro de 7 días configurables. | Completo, con avisos. | Permitidas con avisos conforme a D-12. | D-12. |
| Solo lectura | Fin de gracia sin renovación. | Login, consulta, histórico y exportación. | Bloqueadas altas, ediciones, citas, agenda y escrituras operativas; solo acciones técnicas de integridad/seguridad. | D-12. |
| Suspendida administrativamente | Seguridad, incidente o incumplimiento con motivo registrado. | Mínimo necesario y autorizado. | Bloqueo temporal. | Arquitectura platform vigente; soporte sujeto a D-13 si aplica. |
| Cancelada comercialmente | Baja voluntaria o baja comercial del propietario. | Según política comercial aprobada; conserva consulta si aplica. | Sin altas nuevas; sin borrado. | D-10, D-11, D-12. |

**Regla:** ninguno de estos estados activa eliminación, anonimización ni retención especial por sí solo. La reactivación desde gracia, solo lectura o cancelada conserva historial.

### B. Estado del proceso de conservación y eliminación de datos

Es un proceso por solicitud, no un estado comercial. Se conserva por separado para cada organización y solicitud.

| Estado del proceso de datos | ¿Necesario? | Significado | No implica |
|---|---|---|---|
| Sin solicitud de eliminación | Sí | Estado inicial; no existe solicitud vigente. | Ausencia de conservación o de obligaciones. |
| Solicitud recibida | Sí | Solicitud registrada con identificador, tenant, actor, motivo y alcance. | Autorización ni ejecución. |
| En verificación | Sí | Se verifican identidad, autoridad, tenant y datos vinculados. | Que la solicitud sea válida ya. |
| En espera por autorización o condición pendiente | Sí | Falta autorización, hay pago/reembolso/exportación/tarea abierta u otra condición. | Que la condición se resuelva automáticamente. |
| Exportación pendiente o en curso | Sí | Se prepara o genera la exportación previa cuando corresponde. | Que la exportación haya terminado ni que pueda eliminarse. |
| En espera por `legal_hold` | Sí, como estado diferenciado | Existe bloqueo de conservación vigente sobre todo o parte del alcance. | Permiso de consulta ni levantamiento automático. |
| Autorizada para anonimización o eliminación | Sí | Autorización vigente, alcance definido y condiciones resueltas. | Que la ejecución haya empezado. |
| En ejecución | Sí | Operación autorizada en curso con control de concurrencia y supervisión. | Que pueda ampliarse el alcance. |
| Completada | Sí | Operación verificada y cerrada. El resultado puede ser anonimización, supresión o solo conservación documentada. | Que la organización cambie de estado comercial. |
| Fallida y pendiente de revisión | Sí | Fallo, inconsistencia o verificación insatisfactoria; fallo cerrado. | Reanudación automática ni borrado parcial. |
| Revocada o cancelada | Sí | Solicitud retirada o cancelada antes de ejecución irreversible. | Derecho a ejecutar la operación. |

**Corrección clave:** «eliminación definitiva completada» no es un estado comercial ni un estado principal de la máquina de datos. Es un **resultado** posible dentro de `Completada`. La máquina comercial sigue teniendo solo los cinco estados de la sección A.

## 2. Transiciones permitidas

| Desde | Hacia | Condición | Actor responsable | Evidencia |
|---|---|---|---|---|
| Sin solicitud de eliminación | Solicitud recibida | Solicitud con identificador único, tenant, actor, motivo y alcance. | Solicitante; registra el responsable de datos. | Identificador, tenant, actor, fecha, motivo, alcance. |
| Solicitud recibida | En verificación | Verificador asignado y solicitud completa en forma. | Responsable de datos/seguridad. | Asignación y datos de la solicitud. |
| En verificación | En espera por autorización o condición pendiente | Falta autorización o existen pago, reembolso, exportación, tarea o sucursal pendiente. | Verificador. | Motivo de espera y condición registrada. |
| En verificación | En espera por `legal_hold` | Se detecta bloqueo vigente total o parcial. | Verificador; confirma el responsable de `legal_hold`. | Identificador del bloqueo, alcance y fecha. |
| En verificación | Exportación pendiente o en curso | Identidad, autoridad y tenant verificados; sin bloqueo aplicable; exportación previa requerida. | Responsable de datos; ejecutor designado si procede. | Verificación, alcance y solicitud de exportación. |
| Exportación pendiente o en curso | Autorizada para anonimización o eliminación | Exportación verificada, entrega confirmada y autorización vigente. | Responsable de datos/legal según alcance. | Hash/manifiesto, confirmación y autorización. |
| Exportación pendiente o en curso | En espera por autorización o condición pendiente | Exportación fallida, incompleta o no verificable. | Responsable de datos. | Error, resultado parcial y decisión de espera. |
| En espera por autorización o condición pendiente | Autorizada para anonimización o eliminación | Autorización concedida y condiciones resueltas. | Autorizador funcional. | Aprobación, actor, fecha, motivo y alcance. |
| En espera por `legal_hold` | En verificación | Bloqueo levantado por responsable autorizado y documentado. | Responsable de `legal_hold` o suplente. | Fundamento de levantamiento, aprobador y fecha. |
| Cualquier estado previo a ejecución irreversible | Revocada o cancelada | Solicitante autorizado o propietario revoca; o aparece disputa/fraude. | Responsable de datos; escalado a seguridad/legal si aplica. | Solicitud de revocación, actor, fecha y motivo. |
| Autorizada para anonimización o eliminación | En ejecución | Ejecutor designado, alcance inmutable y control de concurrencia activos. | Ejecutor designado. | Orden de ejecución, autorización y control de concurrencia. |
| En ejecución | Completada | Todo el alcance fue aplicado y verificado; sin cambios parciales pendientes. | Ejecutor; valida supervisor/auditoría. | Bitácora, antes/después, hash, cierre y notificación. |
| En ejecución | Fallida y pendiente de revisión | Fallo, inconsistencia o duda sobre tenant/alcance. | Ejecutor; escala supervisor. | Error, datos afectados, evidencia y estado seguro. |
| Fallida y pendiente de revisión | En verificación | Revisión autorizada y nueva validación del alcance. | Responsable de datos/seguridad. | Nueva revisión, actor y resultado. |
| Fallida y pendiente de revisión | Revocada o cancelada | El solicitante autorizado retira la solicitud o se confirma fraude/disputa. | Responsable de datos con escalado. | Revocación o evidencia de disputa. |
| Completada | Sin solicitud de eliminación, solo para una nueva solicitud independiente | La operación anterior quedó cerrada; no se reactiva lo eliminado. | Responsable de datos. | Cierre previo y nueva solicitud con identificador distinto. |

**Transiciones prohibidas:** comercial → eliminación; suspensión → borrado; cancelación → borrado; inactividad → borrado; `legal_hold` → consulta automática; `En ejecución` → ampliación de alcance; `Fallida` → reanudación automática.

## 3. Gobierno de `legal_hold`

No se inventa departamento ni estructura jurídica. Se proponen **roles funcionales futuros**, sujetos a aprobación del propietario.

| Aspecto | Regla propuesta |
|---|---|
| Quién puede solicitarlo | Responsable legal/fiscal designado, responsable de datos/seguridad, auditoría/compliance o propietario del tenant. Una autoridad externa se canaliza mediante el responsable legal/fiscal designado. Super Admin solo puede registrar un incidente con motivo, sin crear el bloqueo. |
| Quién puede aprobarlo | Responsable legal/fiscal designado o suplente previamente designado. La aprobación exige motivo, alcance y fundamento; sin ella no se activa. |
| Quién puede ejecutarlo | Ejecutor designado, por instrucción aprobada. Infraestructura aplica lo correspondiente a copias/restauración cuando esté en el alcance. El aprobador no ejecuta por sí solo. |
| Quién puede levantarlo | El mismo responsable legal/fiscal o suplente, con fundamento documentado. El propietario es informado. No hay levantamiento automático por antigüedad, ausencia o falta de respuesta. |
| Evidencia exigida | Identificador del bloqueo, motivo, fundamento, tenant, usuario, archivo o categoría afectada, fecha de inicio, aprobador, ejecutor, sistemas y respaldos en alcance, fecha de revisión y fecha/fundamento de levantamiento. |
| Revisión periódica | Debe realizarse en el intervalo que el propietario apruebe; este documento no fija plazo. Si vence sin revisión, el bloqueo permanece y se escala. |
| Responsable indisponible | El bloqueo permanece. Se aplica el suplente designado; si no hay suplente, escala al propietario y a un responsable legal/fiscal alterno autorizado. Super Admin no asume la facultad por defecto. |
| No concesión de acceso | `legal_hold` solo conserva; no otorga lectura, exportación ni consulta. Toda consulta requiere autorización separada, mínima necesaria, tenant-scoped y auditada. |
| Conflicto con solicitudes | Ante bloqueo sobre todo o parte del alcance, la solicitud de exportación, anonimización o eliminación pasa a espera; nunca se ejecuta parcialmente por duda. |

## 4. Separación de responsabilidades

| Función | Rol funcional propuesto | No puede hacer | Evidencia |
|---|---|---|---|
| Solicitante | Propietario del tenant o titular conforme a política aprobada. | Aprobar ni ejecutar la operación que solicita. | Solicitud con identificador, tenant, actor, motivo y alcance. |
| Verificador de identidad y autoridad | Responsable de datos/seguridad. | Cambiar alcance, autorizar ni ejecutar. | Verificación de identidad, pertenencia, rol y tenant. |
| Autorizador | Responsable legal/fiscal o responsable de datos según la materia. | Ejecutar ni ampliar alcance. | Aprobación con actor, fecha, motivo, fundamento y alcance. |
| Ejecutor | Persona designada y autorizada para aplicar la operación. | Aprobar, decidir alcance ni ejecutar sin autorización vigente. | Orden de ejecución, bitácora, antes/después y resultado. |
| Supervisor | Auditoría/compliance. | Modificar datos ni convertirse en ejecutor por defecto. | Revisión, alertas, hallazgos y cierre. |

**Regla de independencia:** una misma persona no debe aprobar y ejecutar una anonimización o eliminación irreversible sin un control independiente. En organizaciones pequeñas donde una persona ocupe varias funciones, se requiere aprobación expresa del propietario y una salvaguarda independiente; el riesgo residual es concentración de autoridad, error no detectado o coacción. Super Admin solo actúa si tiene un permiso vigente y una autorización específica; D-13 sigue pendiente para soporte.

## 5. Matriz de decisiones del propietario

| ID | Decisión concreta | Recomendación | Riesgo de no decidir | Dependencia legal o técnica | Respuesta requerida del propietario |
|---|---|---|---|---|---|
| P-01 | Adoptar dos máquinas de estados separadas. | Aprobar el modelo comercial de cinco estados y el modelo de proceso de datos de once estados. | Confusión entre vencimiento y eliminación. | Ninguna para el modelo; técnica para registro futuro. | Sí / No / Condicionado. |
| P-02 | Confirmar que ningún estado comercial activa eliminación. | Aprobar la prohibición para vencimiento, gracia, solo lectura, suspensión, cancelación, inactividad y downgrade. | Borrado inducido por eventos comerciales. | D-10, D-11, D-12. | Sí / No. |
| P-03 | Mantener D-12 como fuente comercial. | No reabrir D-12; cualquier cambio requiere decisión independiente. | Contradicción con plazos y modo solo lectura vigentes. | Decisión ya aprobada. | Confirmar / Solicitar cambio expreso. |
| P-04 | Aprobar la separación de funciones. | Solicitante, verificador, autorizador, ejecutor y supervisor distintos; control independiente si se concentran. | Aprobación y ejecución por la misma persona. | Permisos futuros; D-13 si hay soporte. | Sí / No / Condicionado. |
| P-05 | Aprobar el modelo de `legal_hold`. | Bloqueo de conservación, no acceso; aprobación y levantamiento por rol legal/fiscal designado. | Bloqueos arbitrarios o levantamientos sin evidencia. | Validación legal; definición futura de suplente. | Sí / No / Condicionado. |
| P-06 | Aprobar el contrato funcional de exportación. | Tenant-scoped, alcance explícito, integridad, entrega, caducidad, idempotencia y fallo cerrado. | Fuga cross-tenant o exportación incompleta. | Formato, medio y plazo técnico pendientes. | Sí / No. |
| P-07 | Aprobar anonimización irreversible vs seudonimización. | Distinción obligatoria; seudonimización no se presenta como anonimización. | Falsa sensación de eliminación. | Validación legal de efectividad. | Sí / No. |
| P-08 | Aprobar tratamiento especial de notas libres, fotos y documentos. | Inventario, revisión y exclusión o redacción; sin anonimización automática asumida. | PII oculta en texto, metadatos e imágenes. | Política futura de datos y archivos. | Sí / No. |
| P-09 | Aprobar política conceptual de respaldos y restauración. | Sin reescritura automática; restauración manual y reconciliación obligatoria. | Reintroducción de datos eliminados. | Protocolo vigente; expiración y WORM pendientes. | Sí / No. |
| P-10 | Aprobar requisitos de seguridad para procesos futuros. | Idempotencia, fallo cerrado, concurrencia, reanudación segura, aislamiento y alertas. | Borrados parciales, duplicados o acceso indebido. | Diseño técnico posterior. | Sí / No. |
| L-01 | Autorizar asesoría legal/fiscal. | Solicitar validación de plazos, derechos, fiscalidad, terceros, transferencias, litigios y destrucción de respaldos. | Aprobación implícita de plazos inexistentes. | Asesoría especializada. | Autoriza / No autoriza. |
| T-01 | Condicionar toda implementación a autorización independiente. | No autorizar jobs, colas, modelos, endpoints, formatos ni permisos por esta aprobación. | Ejecución técnica sin decisión expresa. | Diseño técnico y permisos futuros. | Confirma / No confirma. |

## 6. Texto de aprobación

### A. Texto que el propietario podría aprobar ahora como marco general de producto

**Texto A — aprobado el 26/11/2026 como marco general de producto; no autoriza implementación.**

Se propone que el propietario apruebe el marco general de producto D-20 compuesto por dos máquinas de estados independientes: una comercial y operativa con los estados activa, en periodo de gracia, solo lectura, suspendida administrativamente y cancelada comercialmente; y otra del proceso de conservación y eliminación de datos con los estados sin solicitud, solicitud recibida, en verificación, en espera por autorización o condición pendiente, exportación pendiente o en curso, en espera por `legal_hold`, autorizada, en ejecución, completada, fallida y pendiente de revisión, y revocada o cancelada. La eliminación definitiva es un resultado posible de `completada`, no un estado comercial.

Se propone que vencimiento, gracia, solo lectura, suspensión, cancelación, inactividad y downgrade no activen eliminación o anonimización por sí solos. D-12 permanece como fuente de verdad comercial. Las funciones de solicitar, verificar identidad y autoridad, autorizar, ejecutar y supervisar se mantienen separadas; una persona no aprueba y ejecuta por sí sola una operación irreversible sin control independiente. Super Admin no elimina, exporta ni anonimiza datos de una organización por decisión discrecional.

Se propone que `legal_hold` sea un bloqueo de conservación con motivo, alcance, aprobación, evidencia, revisión y levantamiento documentados; no otorga acceso a datos. La exportación queda limitada al tenant autorizado, con alcance explícito, integridad verificable, idempotencia y fallo cerrado. La anonimización irreversible se distingue de la seudonimización; notas libres, fotos y documentos requieren tratamiento especial. Los respaldos no se reescriben automáticamente y toda restauración requiere reconciliación previa antes de exponer datos.

La aprobación de este marco no autoriza implementación, código, migraciones, modelos, endpoints, jobs, colas, configuración, permisos, acceso a bases de datos, ejecución de SQL, Artisan o PHPUnit, procesos de eliminación, commits, push ni despliegues.

### B. Condiciones legales, fiscales y técnicas que permanecen pendientes

**Texto B — no aprobado por la aprobación del marco A.**

Quedan pendientes de asesoría legal/fiscal especializada: plazos de conservación por categoría, derechos y solicitudes de titulares, obligaciones fiscales y contables, conservación de registros financieros, transferencias internacionales, datos procesados por terceros, excepciones de conservación, destrucción de respaldos incluidas copias inmutables o WORM, y tratamiento de información en litigios o investigaciones.

Quedan pendientes de decisión técnica futura, sujeta a autorización independiente: formatos, medios y plazos de entrega de exportación; mecanismos de verificación de identidad y autoridad; nombres de campos, modelos, jobs, colas, endpoints, permisos y controles de concurrencia; procedimientos de reconciliación automatizada; y cualquier otro componente de implementación.

La aprobación del marco A no aprueba los plazos, las obligaciones ni las soluciones técnicas de este bloque B. D-20 permanece parcialmente aprobada: el bloque A está aprobado y el bloque B sigue pendiente de respuesta expresa y, cuando corresponda, validación externa.

## 7. Nota de coherencia

Esta corrección no modifica D-10, D-11, D-12, D-18, C-07-S2, C-08-S2, C-07-S0 ni C-08-S0. Conserva el aislamiento por tenant, la prohibición de acceso global por defecto, la limitación de Super Admin y la regla de que la restauración nunca es automática. No inicia la asociación plan↔organización ni C-09.

---

**Estado final de la propuesta:** APROBACIÓN PARCIAL REGISTRADA EL 26/11/2026. Bloque A aprobado; bloque B pendiente; D-20 no queda completamente aprobada.

---

## 8. Registro de aprobación parcial

**Fecha:** 26/11/2026.
**Registro:** aprobación expresa del bloque A del marco general de producto D-20. No se inventan nombres, firmas ni datos de identidad.

**Alcance aprobado:** separación entre estado comercial/operativo y estado del proceso de datos mediante dos máquinas de estados independientes; transiciones y responsabilidades diferenciadas; gobierno de `legal_hold` sin autorización de acceso; separación de solicitante, verificador, autorizador, ejecutor y supervisor; protección contra eliminación discrecional por Super Admin; exportaciones aisladas por organizaciones, íntegras, idempotentes y fail-closed; distinción entre anonimización irreversible y seudonimización; tratamiento diferenciado de documentos, fotografías, notas y archivos; protección de respaldos y reconciliación antes de exponer datos restaurados.

**Alcance no aprobado:** bloque B. Permanecen condicionados plazos de conservación, obligaciones legales, excepciones, transferencias, terceros, respaldos y criterios legales de anonimización. No se fijan plazos ni se convierten recomendaciones en obligaciones aprobadas.

**Límite:** la aprobación parcial no autoriza código, migraciones, bases de datos, permisos, importes, impuestos, cobros, pasarelas, prorrateos, créditos automáticos, enforcement operativo ni implementación de retención, exportación, anonimización o eliminación.
