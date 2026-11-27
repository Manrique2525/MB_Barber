# 17 - Reconciliación documental final de Fase 1.1

- **Tipo:** reconciliación documental integral (solo lectura sobre fuentes previas; sin verificación operativa actual de bases de datos, código en ejecución ni infraestructura).
- **Fecha de elaboración:** 2026-11-20 (fecha de la sesión de reconciliación documentada en el contexto de trabajo; no inferida de ejecución técnica).
- **Alcance:** consolidación y contraste de la documentación inspeccionada de Fase 1.1, evidencias `01`–`16` de migraciones Laravel, paquete de aprovisionamiento y referencias documentales localizadas sobre D-08/D-15/D-20.
- **Restricción:** este documento no modifica código, migraciones, pruebas, configuración, documentos `01`–`16`, bases de datos, servicios ni dependencias; no ejecuta migraciones, rollback, DDL/DML ni conexiones de escritura. No declara cerrada la Fase 1.1 ni autoriza el inicio de la Etapa 2.

## A. Resumen ejecutivo

### Qué se validó
- **Correcciones Fase 1.1 (B-1, C-1 a C-14):** implementación y verificación documental/técnica registradas en `docs/fase-1.1/01-plan-de-correcciones.md` a `05-informe-final.md` y contrastadas en diagnósticos/auditorías posteriores (`07`–`10`, `15`, `16` de Fase 1.1).
- **Entorno y ejecución controlada de migraciones M-01 a M-08:** identidad MySQL 8.4.13, entorno/base temporal, privilegios/aislamiento, configuración temporal de Laravel y ejecución real de migraciones/escenarios en `mb_barber_migtest_20261119`, según evidencias `01`–`09` y logs `m01-m08-ejecucion.log` / `m01-m08-completion.log`.
- **Remediación M-05/M-06:** corrección de la migración `2026_11_19_000002_normalize_email_columns.php` (detección preventiva de colisiones y `down()` explícitamente irreversible, alternativa B), pruebas focalizadas, revalidación operativa en MySQL 8.4 y auditoría independiente, según evidencias `11`–`16`.

### Qué se corrigió
- **B-1 y C-1 a C-14:** según `docs/fase-1.1/02-registro-de-hallazgos-y-correcciones.md` y `05-informe-final.md`, con soporte de migraciones/integridad (`03-migraciones-e-integridad.md`) y matriz de pruebas (`04-matriz-de-pruebas.md`). La corrección fue documentada como implementada y verificada, pendiente de revisión/aprobación independiente (no cierre automático).
- **M-05:** se implementó prechequeo preventivo de colisiones prospectivas en `users.email_normalized` antes de cualquier `UPDATE`, con regla de normalización congelada/paritaria, detección de todos los grupos/IDs afectados, aborto sin PII y sin escrituras parciales/fusión/relajación de restricciones (evidencias `12`, `14`, `16`).
- **M-06:** `down()` se redefinió como explícitamente irreversible (alternativa B autorizada), con excepción en español antes de cualquier DDL/DML, sin restauración aproximada y con preservación del historial de migraciones (evidencias `12`, `14`, `16`).

### Qué se auditó
- **Auditoría forense de cierre M-01..M-08:** `10-auditoria-forense-cierre.md` (veredicto global B, condicionado por M-05/M-06).
- **Auditorías y diagnósticos de Fase 1.1 (cierre/aprovisionamiento/validación):** `07`–`09`, `10` (evidencia de validación), `11`–`16` en `docs/fase-1.1/`, documentando bloqueos administrativos de aprovisionamiento/validación reproducible en base de auditoría y estado no verificable en varios intentos posteriores.
- **Auditoría independiente post-remediación M-05/M-06:** `16-auditoria-independiente-m05-m06.md` (M-05: B, M-06: B, general: B, sin hallazgos C).

### Qué queda pendiente
- Aceptación formal de las observaciones de M-05 y M-06 (y de la política de irreversibilidad operativa de `down()`).
- Resolución/aceptación documental de riesgos y limitaciones residuales (memoria O(U)/doble recorrido y ventana TOCTOU en M-05; limitaciones P02/P08; dependencia de evidencia documental para resultados operativos no reejecutados por la auditoría 16; rollback de M-06 no reejecutado por auditoría 16).
- Evidencia/autorización explícita para evaluar D-08, D-15 y D-20 en el marco de cierre de Fase 1.1.
- Revisión y decisión formal del propietario para cualquier eventual cierre de Fase 1.1. No existe autorización para iniciar Etapa 2.

### Estado actual de Fase 1.1
- **Técnico-documental:** remediación M-05/M-06 implementada y revalidada según evidencia documentada; auditoría independiente 16 concluye conformidad con observaciones (B/B, sin C). La matriz M-01..M-08 conserva M-01/M-02/M-03/M-04/M-07/M-08 en A y M-05/M-06 en B.
- **Cierre:** **no cerrado**. Veredicto recomendado en esta reconciliación: técnicamente completada con observaciones, pendiente de aceptación formal (ver sección J).

## B. Inventario documental

> Hash SHA-256 indicado únicamente cuando fue recopilado durante la inspección de solo lectura realizada en esta reconciliación. Para los demás documentos se indica “No recopilado”.

### B.1 Evidencias de migraciones Laravel (`docs/fase-1.1/evidencias-migraciones-laravel/`)

| Ruta | Nombre | Propósito | Existencia | Relación con otros documentos | Hash SHA-256 |
|---|---|---|---|---|---|
| `docs/fase-1.1/evidencias-migraciones-laravel/01-identidad-mysql84.md` | 01-identidad-mysql84 | Verificar identidad de instancia MySQL 8.4 autorizada. | Existe | Base de entorno para `02`–`06`, `14`. | `99217B9A31AB16376C53A88A32985B0E71B51C8B0B0A78EAA592957B479BFE59` |
| `docs/fase-1.1/evidencias-migraciones-laravel/02-entorno-temporal.md` | 02-entorno-temporal | Documentar creación/prechequeos de base y cuenta temporales. | Existe | Depende de `01`; sustenta `03`–`06`, `14`. | `D7648CD4A3211528A80997050013D45A48734C221549A7AA135D875CFD6D3A33` |
| `docs/fase-1.1/evidencias-migraciones-laravel/03-privilegios-y-aislamiento.md` | 03-privilegios-y-aislamiento | Verificar privilegios mínimos y aislamiento. | Existe | Complementa `02`; base de seguridad para ejecuciones. | `3C017029AA15B993781462FA1C6CBFF556AEFF5D9A28567148DC6EEA312303F3` |
| `docs/fase-1.1/evidencias-migraciones-laravel/04-configuracion-temporal-laravel.md` | 04-configuracion-temporal-laravel | Demostrar conexión temporal de Laravel por variables de proceso. | Existe | Requisito previo a `05`, `06`, `14`. | `73AD594B421E772CB72B18221E1ED6F407AD7249F49533702F8FD92D11FFE9BA` |
| `docs/fase-1.1/evidencias-migraciones-laravel/05-ejecucion-artisan.md` | 05-ejecucion-artisan | Registrar ejecución inicial de migraciones y rollback preliminar. | Existe | Antecedente técnico de `06`–`09`. | `89A507E5EBD7AF33F495DC8CB7CD10F23E0A7D014A067F48471CE7BF3EC14F0D` |
| `docs/fase-1.1/evidencias-migraciones-laravel/06-validacion-m01-m08.md` | 06-validacion-m01-m08 | Evidenciar resultados de escenarios M-01 a M-08. | Existe | Fuente principal de matriz inicial; relacionada con logs y `07`–`09`. | `63F5C9F857AF01BE74F17F8712136012B793AEA323E4B9C3EFD82BCFF5A23233` |
| `docs/fase-1.1/evidencias-migraciones-laravel/07-rollback.md` | 07-rollback | Documentar rollbacks ejecutados y limpieza en escenarios pertinentes. | Existe | Complementa `06`, `09`; insumo de `10`. | `DE30393F6992399A60D2F01EC2962253AF4BAAD96BAE418470AC9207B6D53183` |
| `docs/fase-1.1/evidencias-migraciones-laravel/08-incidencias-y-limitaciones.md` | 08-incidencias-y-limitaciones | Registrar incidencias, hallazgos técnicos y limitaciones. | Existe | Complementa `06`, `07`; insumo de `09`, `10`. | `0B9711A4EC10CC16F1A3B94171A7CF365229DAB81C1ABFE5DCDDD3386564B2C2` |
| `docs/fase-1.1/evidencias-migraciones-laravel/09-veredicto-final.md` | 09-veredicto-final | Emitir veredicto inicial por escenario M-01..M-08. | Existe | Consolida `01`–`08`; insumo de `10`, `11`. | `31EC953BC9B5FC092C40F447BA6964C420D43D2BBE648ACEA5F63E5735500803` |
| `docs/fase-1.1/evidencias-migraciones-laravel/10-auditoria-forense-cierre.md` | 10-auditoria-forense-cierre | Auditoría forense independiente de evidencias M-01..M-08. | Existe | Analiza `01`–`09` y logs; motiva `11`. | `D96C96C3BE684F23ADDF7C3E42A7C5C0B079DDAFAE4463C7F5CE758E596D9DCB` |
| `docs/fase-1.1/evidencias-migraciones-laravel/11-plan-remediacion-m05-m06.md` | 11-plan-remediacion-m05-m06 | Diseñar remediación de M-05/M-06. | Existe | Derivado de `10`; antecede `12`. | `666D18B4AB313B23928474400371264E516D207DF861F8FB7D85F1997A1CB8B1` |
| `docs/fase-1.1/evidencias-migraciones-laravel/12-remediacion-m05-m06.md` | 12-remediacion-m05-m06 | Documentar implementación de remediación M-05/M-06. | Existe | Implementa lineamientos de `11`; base de `13`–`15`. | `EB7BA9A796A14FE0F6E4BAF1C1243C25ABAAC29269FD18E410555792F070D723` |
| `docs/fase-1.1/evidencias-migraciones-laravel/13-pruebas-m05-m06.md` | 13-pruebas-m05-m06 | Documentar pruebas focalizadas P01–P23. | Existe | Valida cambios de `12`; insumo de `15`, `16`. | `444859455FBE321EF7B048BC437F0B52030A31EDD36A24B538FE0AD9AEF3B558` |
| `docs/fase-1.1/evidencias-migraciones-laravel/14-revalidacion-mysql84.md` | 14-revalidacion-mysql84 | Registrar revalidación operativa en MySQL 8.4 temporal. | Existe | Confirma comportamiento de `12`; insumo de `15`, `16`. | `9732AE69D3F80D273BA865150A5664F3F35A510D1C3C78A967FB4426846CDE90` |
| `docs/fase-1.1/evidencias-migraciones-laravel/15-regresion-y-cierre-tecnico.md` | 15-regresion-y-cierre-tecnico | Sintetizar regresión focalizada y cierre técnico de remediación. | Existe | Consolida `12`–`14`; insumo de `16`, `17`. | `C46C893D6BBBDF5660598B1AD951100842F0E12CA601B202B3DC7B926BB42892` |
| `docs/fase-1.1/evidencias-migraciones-laravel/16-auditoria-independiente-m05-m06.md` | 16-auditoria-independiente-m05-m06 | Auditoría independiente post-remediación M-05/M-06. | Existe | Evalúa `12`–`15` y código/pruebas referenciados; base directa de `17`. | `55DECCC7E488CCAFA61D885A8CF899B5F4301062C38C0E27DE7FB0B3ACF6CC64` |
| `docs/fase-1.1/evidencias-migraciones-laravel/m01-m08-ejecucion.log` | m01-m08-ejecucion.log | Log crudo de ejecución principal M-01..M-08. | Existe | Evidencia de `06`–`10`; corrida principal truncada en M-08 según `08`. | No recopilado |
| `docs/fase-1.1/evidencias-migraciones-laravel/m01-m08-completion.log` | m01-m08-completion.log | Log crudo de terminación controlada de M-08 y limpieza. | Existe | Complementa `06`–`10`. | No recopilado |

### B.2 Documentación de Fase 1.1 (`docs/fase-1.1/`)

| Ruta | Nombre | Propósito | Existencia | Relación con otros documentos | Hash SHA-256 |
|---|---|---|---|---|---|
| `docs/fase-1.1/01-plan-de-correcciones.md` | 01-plan-de-correcciones | Plan de correcciones B-1/C-1..C-14. | Existe | Documento original de Fase 1.1; antecede `02`–`05`. | No recopilado |
| `docs/fase-1.1/02-registro-de-hallazgos-y-correcciones.md` | 02-registro-de-hallazgos-y-correcciones | Registro de hallazgos y correcciones aplicadas. | Existe | Detalla `01`; insumo de `05`, `07`, `08`. | No recopilado |
| `docs/fase-1.1/03-migraciones-e-integridad.md` | 03-migraciones-e-integridad | Describir migraciones de integridad/normalización de Fase 1.1. | Existe | Soporte técnico de `02`, `04`, `05`. | No recopilado |
| `docs/fase-1.1/04-matriz-de-pruebas.md` | 04-matriz-de-pruebas | Matriz de pruebas de correcciones Fase 1.1. | Existe | Evidencia de verificación de `01`–`03`, `05`. | No recopilado |
| `docs/fase-1.1/05-informe-final.md` | 05-informe-final | Informe final de correcciones Fase 1.1 (pendiente revisión independiente). | Existe | Cierra documentalmente la corrección inicial; insumo de `07`, `08`. | No recopilado |
| `docs/fase-1.1/07-diagnostico-tecnico-y-reconciliacion.md` | 07-diagnostico-tecnico-y-reconciliacion | Diagnóstico y reconciliación de estado real tras Fase 1/1.1. | Existe | Documento posterior de reconciliación; antecede `08`, `09`. | No recopilado |
| `docs/fase-1.1/08-auditoria-independiente-de-cierre.md` | 08-auditoria-independiente-de-cierre | Auditoría independiente de cierre (veredicto C). | Existe | Auditoría posterior; identifica limitaciones que motivan `09` en adelante. | No recopilado |
| `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md` | 09-plan-de-cierre-de-evidencias | Plan para cerrar brechas de evidencia (incl. M-01..M-08). | Existe | Plan posterior; marco de `10`–`16` y evidencias de migraciones. | No recopilado |
| `docs/fase-1.1/10-evidencia-validacion-migraciones.md` | 10-evidencia-validacion-migraciones | Evidencia de intento de validación (Fase 1.1.3), bloqueado. | Existe | Evidencia posterior de ejecución/bloqueo; relacionada con `11`–`14`. | No recopilado |
| `docs/fase-1.1/11-reconciliacion-mysql-y-preparacion-auditoria.md` | 11-reconciliacion-mysql-y-preparacion-auditoria | Diagnóstico de permisos/bloqueo y propuesta preparada. | Existe | Documento posterior; antecede `12`–`14`. | No recopilado |
| `docs/fase-1.1/12-aprovisionamiento-base-auditoria.md` | 12-aprovisionamiento-base-auditoria | Intento de aprovisionamiento controlado, bloqueado. | Existe | Evidencia posterior; relacionada con paquete y `13`–`16`. | No recopilado |
| `docs/fase-1.1/13-validacion-definitiva-migraciones.md` | 13-validacion-definitiva-migraciones | Intento de validación definitiva M-01..M-08, bloqueado. | Existe | Evidencia posterior; contrasta con ejecución real lograda en `evidencias-migraciones-laravel/06`–`09`. | No recopilado |
| `docs/fase-1.1/14-paquete-desbloqueo-administrativo.md` | 14-paquete-desbloqueo-administrativo | Paquete de desbloqueo/preparación administrativa (preparado). | Existe | Documento posterior; asociado a `paquete-aprovisionamiento/`. | No recopilado |
| `docs/fase-1.1/15-evidencia-validacion-migraciones.md` | 15-evidencia-validacion-migraciones | Gate de entrada de validación reproducible, bloqueado. | Existe | Evidencia posterior; complementa `13`, `16`. | No recopilado |
| `docs/fase-1.1/16-cierre-validacion-migraciones.md` | 16-cierre-validacion-migraciones | Intento de cierre de validación autorizado, bloqueado. | Existe | Evidencia posterior; documenta estado no ejecutado de M-01..M-08 en ese intento. | No recopilado |

### B.3 Paquete de aprovisionamiento (`docs/fase-1.1/paquete-aprovisionamiento/`)

| Ruta | Nombre | Propósito | Existencia | Relación con otros documentos | Hash SHA-256 |
|---|---|---|---|---|---|
| `docs/fase-1.1/paquete-aprovisionamiento/01-verificacion-administrativa.sql` | 01-verificacion-administrativa.sql | SQL de verificación administrativa previa. | Existe | Artefacto preparado; asociado a `docs/fase-1.1/14`. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/02-aprovisionamiento-temporal.sql` | 02-aprovisionamiento-temporal.sql | SQL/plantilla de aprovisionamiento temporal. | Existe | Asociado a `14`, `12`. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/03-verificacion-final.sql` | 03-verificacion-final.sql | SQL de verificación final. | Existe | Asociado a `14`. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/04-instrucciones-administrador.md` | 04-instrucciones-administrador.md | Instrucciones administrativas en español. | Existe | Asociado a `14`. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/05-auditoria-previa-aprovisionamiento.md` | 05-auditoria-previa-aprovisionamiento.md | Auditoría previa al aprovisionamiento. | Existe | Artefacto de soporte del paquete. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/06-creacion-base-auditoria.md` | 06-creacion-base-auditoria.md | Guía/registro de creación de base de auditoría. | Existe | Artefacto de soporte del paquete. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/07-investigacion-objetos-preexistentes.md` | 07-investigacion-objetos-preexistentes.md | Investigación de objetos preexistentes. | Existe | Artefacto de soporte del paquete. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/08-estabilizacion-identidad-mysql84.md` | 08-estabilizacion-identidad-mysql84.md | Estabilización de identidad MySQL84. | Existe | Artefacto de soporte del paquete. | No recopilado |
| `docs/fase-1.1/paquete-aprovisionamiento/09-aprovisionamiento-controlado-y-preparacion-m01-m08.md` | 09-aprovisionamiento-controlado-y-preparacion-m01-m08.md | Preparación controlada para M-01..M-08. | Existe | Artefacto de soporte del paquete. | No recopilado |

### B.4 Distinción de tipos documentales
- **Documentos originales de corrección Fase 1.1:** `docs/fase-1.1/01`–`05`.
- **Documentos posteriores de diagnóstico, auditoría, planificación y seguimiento de cierre/aprovisionamiento:** `docs/fase-1.1/07`–`16` y `paquete-aprovisionamiento/*`.
- **Evidencias de ejecución/validación de migraciones Laravel (cadena M-01..M-08 y remediación):** `evidencias-migraciones-laravel/01`–`09`, logs, `12`–`15`.
- **Auditorías de la cadena de migraciones:** `evidencias-migraciones-laravel/10` (forense) y `16` (independiente post-remediación).
- **Documento presente de reconciliación:** `evidencias-migraciones-laravel/17` (este documento).

## C. Línea de tiempo

> Fechas tomadas de las evidencias inspeccionadas; cuando no consta fecha explícita se indica.

1. **Correcciones B-1/C-1..C-14 (Fase 1.1, corrección inicial).**
   - `docs/fase-1.1/01-plan-de-correcciones.md`, `02-registro-de-hallazgos-y-correcciones.md`, `03-migraciones-e-integridad.md`, `04-matriz-de-pruebas.md`, `05-informe-final.md`: fechados **2026-11-19** según su contenido.
2. **Validación M-01 a M-08 (ejecución controlada).**
   - Evidencias `01`–`05`: **2026-11-19 16:52:31 – 16:57:31 -06:00** (según `01`–`05`).
   - Ejecución/validación `06`: **2026-11-20 08:18:16 -06:00 a 08:29:35 -06:00** (según `06` y logs).
   - `07`, `08`, `09`: **2026-11-20** según contenido/encabezados.
3. **Auditoría forense.**
   - `10-auditoria-forense-cierre.md`: **2026-11-20** (fecha de auditoría indicada en el documento).
4. **Plan de remediación M-05/M-06.**
   - `11-plan-remediacion-m05-m06.md`: **2026-11-20** (fecha de elaboración indicada).
5. **Implementación de remediaciones.**
   - `12-remediacion-m05-m06.md`: fecha explícita no indicada en el documento; corresponde a la fase de remediación posterior a `11` y anterior a `13`–`15` según la secuencia documental (modificación registrada: 2026-11-20 según inventario).
6. **Pruebas focalizadas.**
   - `13-pruebas-m05-m06.md`: fecha explícita no indicada; documenta ejecución posterior a `12` (modificación registrada: 2026-11-20 según inventario).
7. **Revalidación MySQL84.**
   - `14-revalidacion-mysql84.md`: fecha explícita no indicada; documenta revalidación controlada posterior a `13` (modificación registrada: 2026-11-20 según inventario).
8. **Auditoría independiente.**
   - `16-auditoria-independiente-m05-m06.md`: fecha explícita no indicada en encabezado; auditoría post-remediación sobre `12`–`15` (modificación registrada: 2026-11-20 según inventario).
9. **Reconciliación documental.**
   - `17-reconciliacion-documental-final-fase-1.1.md`: **2026-11-20** (elaboración de esta reconciliación, según contexto de trabajo).

**Hitos posteriores de seguimiento/bloqueo (documentación Fase 1.1, fuera de la cadena `01`–`16` de evidencias-migraciones-laravel):** `docs/fase-1.1/07`–`09` (2026-11-19), `10`–`16` en `docs/fase-1.1/` (fechas 2026-11-19 según encabezados) registran intentos de cierre/aprovisionamiento/validación reproducible con bloqueos o evidencia insuficiente; no sustituyen ni invalidan por sí mismos la ejecución y remediación documentadas en `evidencias-migraciones-laravel/01`–`16`, pero evidencian pendientes administrativos/de evidencia independiente adicional.

## D. Matriz definitiva M-01 a M-08

| ID | Objetivo | Resultado inicial | Incidencias | Correcciones | Pruebas | Evidencias | Veredicto final | Riesgos residuales | Acción pendiente |
|---|---|---|---|---|---|---|---|---|---|
| M-01 | Flujo íntegro válido (migraciones objetivo + datos consistentes). | Aprobado: `000001` aplicada (EC 0), constraints/FK compuesta creadas, sin inconsistencias; rollback de `000001` verificado (evidencias `06`, `07`). | Ninguna bloqueante reportada en el escenario. | No requeridas para el objetivo del escenario. | Ejecución del escenario y rollback dirigido según `06`, `07`; soporte de entorno `01`–`05`. | `01`–`07`, `09`, `10`, logs `m01-m08-ejecucion.log`. | **A — Superado** | Sin riesgos residuales específicos del escenario en la evidencia. | Ninguna; mantener trazabilidad ante revalidaciones futuras. |
| M-02 | Detectar/bloquear roles o membresías cruzadas entre tenants. | Aprobado: `000001` bloqueó con `RuntimeException` esperado (EC 1), sin registro ni efectos objetivo (evidencia `06`). | Ninguna; comportamiento esperado. | No requeridas. | Ejecución del escenario según `06`. | `06`, `08`, `09`, `10`, log de ejecución. | **A — Superado** | Sin riesgos residuales específicos. | Ninguna. |
| M-03 | Detectar/bloquear cliente vinculado a usuario sin membership en tenant. | Aprobado: `000001` bloqueó con `RuntimeException` esperado (EC 1), sin registro (evidencia `06`). | Ninguna; comportamiento esperado. | No requeridas. | Ejecución del escenario según `06`. | `06`, `08`, `09`, `10`, log de ejecución. | **A — Superado** | Sin riesgos residuales específicos. | Ninguna. |
| M-04 | Detectar/bloquear cliente vinculado a membership inactiva. | Aprobado: `000001` bloqueó con `RuntimeException` esperado (EC 1), sin registro (evidencia `06`). | Ninguna; comportamiento esperado. | No requeridas. | Ejecución del escenario según `06`. | `06`, `08`, `09`, `10`, log de ejecución. | **A — Superado** | Sin riesgos residuales específicos. | Ninguna. |
| M-05 | Detectar/gestionar colisiones de email normalizado de forma controlada. | **B (parcial/condicionado)** inicial: caso literal no reproducible por unique/collation previa de `users.email`; escenario equivalente bloqueado por violación de unique en backfill (1062) sin prevalidación preventiva de `000002` y sin `RuntimeException` controlada (evidencias `06`, `08`–`10`). | Prechequeo insuficiente para colisiones emergentes del valor normalizado; fallo reactivo por BD; caso literal no ejercitable por restricción previa. | Remediación en `000002`: prechequeo preventivo exhaustivo en `users.email_normalized` antes de cualquier `UPDATE`, regla congelada/paritaria, reporte de todos los grupos/IDs sin PII, aborto sin parciales, sin fusión/eliminación ni relajación de uniques (evidencia `12`). | Pruebas focalizadas P01–P13 y relacionadas según `13` (OK en `mb_barber_migtest_20261119`, según evidencia); revalidación `14` (colisión sintética abortada sin parciales/registro, camino correcto OK). Auditoría `16` validó por inspección (sin reejecución). | `06`, `08`–`16`, logs; `12`–`15`. | **B — Conforme con observaciones** (no se eleva a A sin evidencia/aceptación adicional). | Memoria O(U) por acumulación de normalizados y doble recorrido ante colisiones; ventana TOCTOU prechequeo↔backfill bajo concurrencia (la unique de BD mitiga duplicados persistentes pero no garantiza aborto preventivo controlado); P02 no ejercita prechequeo por restricción estructural de `users.email`; P08 limita listener a `update \`users\``. | Aceptación formal de observaciones y criterio de suficiencia; considerar mitigaciones de concurrencia/escalabilidad si aplica a operación futura (fuera de esta reconciliación). |
| M-06 | Normalización correcta sin colisiones y comportamiento de reversión/rollback de `000002`. | **A funcional de `up` / B condicionado por rollback** en evaluación inicial: `up` correcto en M-06; `down()` previo no restaurativo/no equivalente y con riesgos (evidencias `06`–`10`). | `down()` ejecutaba lógica no restaurativa (`LOWER(TRIM)`), con divergencia semántica y riesgos de seguridad funcional. | Alternativa B autorizada: `down()` explícitamente irreversible, excepción en español antes de cualquier DDL/DML, sin restauración aproximada, preservación de datos/estructura/historial; guía de recuperación por backup verificado o migración correctiva forward (evidencia `12`). | Pruebas P14, P15, P16, P17, P22, P23 y asociadas según `13` (OK, según evidencia); revalidación `14` (rollback EC 1 controlado, registro conservado). Auditoría `16` verificó por inspección (no reejecutó rollback). | `06`–`10`, `12`–`16`, logs. | **B — Conforme con observaciones** (por política irreversible y dependencia de verificación operativa documental). | Operación de reversión funcional depende de backup verificado o migración correctiva forward (decisión operativa); la auditoría 16 no reejecutó el rollback (compatibilidad sustentada en evidencia documental coherente). | Aceptación formal de la irreversibilidad operativa y de la evidencia disponible; definir procedimiento operativo de contingencia cuando corresponda. |
| M-07 | Verificar claves compuestas, FKs e integridad (rechazo de inconsistencias). | Aprobado: rechazos por FK compuesta (1452), FK customer-membership faltante (1452) y unique de branches (1062); solo datos válidos persistieron (evidencia `06`). | Segundo INSERT duplicado en branches ejecutado en misma sentencia tras inserción válida (observación documentada en `08`), sin impacto en el objetivo. | No requeridas. | Ejecución del escenario según `06` (y contexto de `m01-m08-completion.log` para M-08/estado final). | `06`, `08`, `09`, `10`, logs. | **A — Superado** | Sin riesgos residuales específicos. | Ninguna. |
| M-08 | Catálogos base (branches/services) válidos e inválidos. | Aprobado: válidos aceptados; inválidos rechazados (1264 unsigned, 1062 únicos); esquema/contadores coherentes. Completado en corrida de terminación tras aborto por timeout de la corrida inicial (evidencias `06`, `08`). | Ejecución inicial truncada por timeout de herramienta (recuperada y completada con evidencia en `m01-m08-completion.log`). | Recuperación controlada documentada (sin cambios fuera de alcance). | Ejecución de terminación controlada según `06`, `08`, `m01-m08-completion.log`. | `06`, `08`, `09`, `10`, `m01-m08-completion.log`. | **A — Superado** | Riesgo de proceso mitigado por trazabilidad; no altera el resultado técnico del escenario. | Ninguna. |

## E. Reconciliación M-05

| Aspecto | Estado según evidencia | Referencia |
|---|---|---|
| Detección preventiva de colisiones prospectivas | Implementada en `000002` antes de cualquier `UPDATE`, calculando el valor normalizado objetivo de `users.email_normalized`. | `12`, `14`, `16` |
| Prechequeo antes de `UPDATE` | `up()` invoca la detección preventiva y solo ejecuta backfill si no hay colisiones (backfill en transacción). | `12`, `16` |
| Cobertura entre bloques | Recorrido completo por `chunkById(100)` con acumulación global de conteos; segunda pasada acotada a valores colisionados para identificar IDs/grupos. | `12`, `13` (P07), `16` |
| Regla de normalización congelada | `normalizarCorreo`: `mb_strtolower(trim(...), 'UTF-8')`; `normalizarCorreoONulo`: nulo/vacío-tras-trim → nulo, luego normalización (equivalente a `EmailNormalizer`). | `12`, `16` |
| Paridad entre detección y escritura | La misma regla/ruta se usa para agrupar/detectar y para escribir en `users`; `customers` usa `normalizarCorreoONulo` coherente en backfill. | `12`, `13` (P12), `16` |
| Ausencia de PII en mensajes | Mensajes de aborto reportan tabla, columna, cantidad de grupos e IDs por grupo, sin correos. | `12`, `13` (P03/P06/P07/P10), `14`, `16` |
| Ausencia de escrituras parciales | Aborto antes del backfill; pruebas/revalidación documentan estado sin cambios parciales y migración no registrada ante colisión. | `12`, `13` (P08/P09), `14`, `16` |
| Restricciones únicas preservadas | No se relajan uniques/constraints; restricción de `email_normalized` sigue operativa según pruebas/revalidación. | `12`, `13` (P11/P20), `14`, `16` |
| Pruebas y revalidación | Pruebas focalizadas y unitarias aprobadas según `13`; revalidación MySQL84 (camino correcto, idempotencia, colisión sintética) según `14`. | `13`, `14`, `15` |
| Observación: memoria O(U) y doble recorrido | Acumulación de normalizados únicos en memoria y doble recorrido ante colisiones; riesgo de escalabilidad en alta cardinalidad. | `16` (hallazgo B) |
| Observación: ventana TOCTOU | Ventana entre prechequeo y backfill sin bloqueo explícito bajo concurrencia; la unique de BD mitiga duplicados persistentes pero no garantiza aborto preventivo controlado. | `16` (hallazgo B) |
| Limitación P02 y cobertura real de P08 | P02: caso literal de coexistencia por mayúsculas no ejercita el prechequeo por restricción/colación previa de `users.email` (limitación estructural documentada); cobertura equivalente vía P03/P06/P07. P08: listener limita observación a `update \`users\`` (interpretación junto con instantáneas/flujo). | `13`, `15`, `16` |

**Veredicto M-05:** **B — Conforme con observaciones** (sin hallazgos C según auditoría 16; conforme a lo solicitado).

## F. Reconciliación M-06

| Aspecto | Estado según evidencia | Referencia |
|---|---|---|
| Alternativa autorizada | **Alternativa B** (irreversible explícita), adoptada en la remediación según `12` y alineada con la recomendación de `11`. | `11`, `12` |
| `down()` explícitamente irreversible | `down()` lanza `RuntimeException` controlada sin ejecutar cambios. | `12`, `14`, `16` |
| Excepción anterior a DDL/DML | No hay sentencias de actualización/DDL en `down()`; aborta antes de cualquier modificación. | `12`, `13` (P16), `14`, `16` |
| Ausencia de restauración aproximada | Se eliminó la lógica previa no restaurativa (`LOWER(TRIM)`); no se intenta restauración de valores originales. | `12`, `13` (P17), `16` |
| Preservación del historial | Intento de rollback documentado como EC 1 controlado con registro de migración conservado (sin falso positivo de éxito). | `13` (P22/P23), `14`, `16` |
| Pruebas y evidencia Artisan | Pruebas focalizadas aprobadas según `13`; revalidación `14` registra rollback irreversible controlado en español y verificación posterior de historial. | `13`, `14`, `15` |
| Dependencia de recuperación | Recuperación funcional requiere **copia de seguridad verificada** o **migración correctiva hacia adelante** (según mensaje/política documentada). | `12`, `13` (P15), `14`, `15`, `16` |
| Limitación de auditoría independiente | Auditoría 16 no reejecutó el rollback; la compatibilidad/efecto se sustenta en inspección de código y evidencia documental coherente (`13`, `14`). | `16` (resultado M-06, integridad de evidencias) |

**Veredicto M-06:** **B — Conforme con observaciones** (sin hallazgos C según auditoría 16; conforme a lo solicitado).

## G. Seguridad e integridad de entornos

> Información consolidada según evidencia de ejecución documentada; no representa verificación operativa actual realizada en esta reconciliación.

| Elemento | Evidencia documentada |
|---|---|
| Identidad MySQL 8.4 | MySQL **8.4.13** (Community Server - GPL), `@@hostname=DESOFT`, verificado en `01`, `04`, `05`, `14`. |
| UUID | `@@server_uuid = 741b35c4-e380-11f1-a2bd-d843ae7bc832` (según `01`, `04`, `05`, `14`). |
| Puerto | `3307` (`@@port=3307`) en instancia objetivo (según `01`, `04`, `05`, `14`). |
| Separación de MySQL 8.0 | `MySQL80` en puerto `3306` reportado intacto/fuera de alcance en evidencias (`01`, `12`, `14`, `15`). |
| Base temporal | `mb_barber_migtest_20261119` (`utf8mb4`/`utf8mb4_unicode_ci`) creada para validación/revalidación; **saneada a 0 tablas** al finalizar según `06` (cierre/limpieza), `14` y `15`. |
| Base de auditoría | `mb_barber_migration_audit` preservada y no utilizada como destino de migraciones según `02`, `08`, `12`, `14`, `15`. |
| Bases operativas protegidas | `mb_barber` y `mb_barber_testing` reportadas intactas en verificaciones documentadas (p. ej. conteos/tablas/migraciones coherentes en `05`, `06`, `14`, `15`). |
| Cuenta temporal y privilegios | `mb_barber_migtest@127.0.0.1` con privilegios mínimos acotados a `mb_barber_migtest_20261119.*` (USAGE global); aislamiento demostrado por denegaciones 1142/1044 según `03`, con uso exclusivo documentado en `04`, `05`, `06`, `12`–`15`. |
| Limpieza de base temporal | Limpiezas intermedia y final documentadas (`DROP TABLE IF EXISTS` dentro del esquema temporal con `FOREIGN_KEY_CHECKS` en sesión), estado final 0 tablas según `06`, `14`. |
| Conservación de archivos sensibles | Se documenta la conservación de `C:\Users\desoft\mysql84-recovery-secure\init_reset_20261119_144521.sql`, `C:\Users\desoft\mysql84-recovery-secure\mysql84_root_credentials_20261119_144521.txt` y `C:\Users\desoft\Downloads\mysql84_root_credentials_20261119_144521.txt` (`12`, `14`, `15`). No se incluyen contraseñas, tokens ni secretos en esta reconciliación. |

## H. Decisiones D-08, D-15 y D-20

| Decisión | Evidencia localizada | Estado documental | Aprobación explícita | Requiere intervención del propietario | Estado en Fase 1.1 |
|---|---|---|---|---|---|
| D-08 | Referencias localizadas en documentación de fases previas y menciones en Fase 1/1.1 inspeccionada: `docs/fase-0.6.1/01-matriz-decisiones.md`, `docs/fase-0.6.1/02-analisis-detallado.md`, `docs/fase-0.6.1/03-contradicciones-y-riesgos.md`, `docs/fase-0.6.1/04-propuesta-de-resolucion.md`, `docs/fase-0.6.1/05-plan-de-implementacion.md`; referencias a decisiones pendientes/fuera de alcance en `docs/fase-1/00-informe-de-avance.md`, `docs/fase-1.1/01-plan-de-correcciones.md`, `docs/fase-1.1/02-registro-de-hallazgos-y-correcciones.md`, `docs/fase-1.1/05-informe-final.md`, `docs/fase-1.1/08-auditoria-independiente-de-cierre.md` (§15), `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md`, `docs/fase-1.1/15-regresion-y-cierre-tecnico.md`, `docs/fase-1.1/16-auditoria-independiente-m05-m06.md`. | En la documentación inspeccionada aparece como pendiente/fuera de alcance para Fase 1/1.1; no se localizó resolución o cierre dentro del alcance reconciliado. No se infiere significado ni estado distinto al documentado. | No localizada en la evidencia inspeccionada de Fase 1.1. | Sí. | `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN` |
| D-15 | Misma base de localización documental que D-08 en `docs/fase-0.6.1/*` y referencias de fuera de alcance/no resuelta en `docs/fase-1/00-informe-de-avance.md`, `docs/fase-1.1/01`, `02`, `05`, `08` (§15), `09`, `15`, `16`. | En la documentación inspeccionada aparece como pendiente/fuera de alcance para Fase 1/1.1; no se localizó resolución o cierre dentro del alcance reconciliado. No se infiere significado ni estado. | No localizada en la evidencia inspeccionada de Fase 1.1. | Sí. | `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN` |
| D-20 | Misma base de localización documental que D-08 en `docs/fase-0.6.1/*` y referencias de fuera de alcance/no resuelta en `docs/fase-1/00-informe-de-avance.md`, `docs/fase-1.1/01`, `02`, `05`, `08` (§15), `09`, `15`, `16`. | En la documentación inspeccionada aparece como pendiente/fuera de alcance para Fase 1/1.1; no se localizó resolución o cierre dentro del alcance reconciliado. No se infiere significado ni estado. | No localizada en la evidencia inspeccionada de Fase 1.1. | Sí. | `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN` |

## I. Riesgos y pendientes

| # | Descripción | Clasificación | Permite continuar / bloqueante | Referencia |
|---|---|---|---|---|
| 1 | M-05: consumo de memoria O(U) por acumulación de normalizados y doble recorrido ante colisiones (escalabilidad en alta cardinalidad). | Riesgo residual (técnico) | Permite continuar con aceptación formal del riesgo/alcance documentado; no identificado como bloqueante (C) por auditoría 16. | `16`, `12`, `13` |
| 2 | M-05: ventana TOCTOU entre prechequeo y backfill bajo concurrencia; la unique de BD mitiga duplicados persistentes pero el fallo puede no ser el aborto preventivo controlado. | Riesgo residual (técnico) | Permite continuar con aceptación formal y controles operativos; no bloqueante según evidencia disponible. | `16`, `12` |
| 3 | M-05: P02 no ejercita el prechequeo por restricción/colación previa de `users.email`; cobertura equivalente demostrada por otros casos (P03/P06/P07). | Riesgo residual (técnico/documental de cobertura) | Permite continuar; limita la demostración del caso literal. | `13`, `15`, `16` |
| 4 | M-05: P08 limita la observación del listener a `update \`users\`` (verificación complementada por instantáneas/flujo). | Riesgo residual (técnico/documental de prueba) | Permite continuar. | `16`, `13` |
| 5 | M-06: reversión funcional no automática; recuperación depende de backup verificado o migración correctiva forward (política irreversible alternativa B). | Riesgo residual / decisión operativa | Permite continuar **solo** si la política se acepta formalmente; bloquea cualquier expectativa de rollback restaurativo automático. | `12`–`16` |
| 6 | M-06: auditoría independiente 16 no reejecutó el rollback; compatibilidad sustentada en inspección y evidencia documental (`13`, `14`). | Documental (verificabilidad operativa) | Permite continuar con aceptación de evidencia documental; pendiente de reejecución independiente si se requiere mayor certeza. | `16` |
| 7 | Resultados operativos de `13`–`15` no reejecutados por auditoría 16 (restricción de solo lectura). | Documental | Permite continuar con las limitaciones declaradas; no constituye hallazgo C. | `16` |
| 8 | Atribución histórica en Git no concluyente (sin HEAD/commits, árbol mayoritariamente no rastreado según evidencias). | Documental / trazabilidad | Permite continuar; limita atribución por control de versiones. | `12`, `16` |
| 9 | D-08, D-15, D-20 sin evidencia suficiente para evaluación en Fase 1.1. | Decisión / Autorización | **Pendiente que impide el cierre formal** mientras no se cuente con evidencia/aprobación explícita y alcance definido por el propietario. | Sección H, `08` §15, `15`, `16` |
| 10 | Aceptación formal de observaciones M-05/M-06 y veredicto de Fase 1.1 por el propietario. | Autorización / Decisión | **Pendiente que impide el cierre formal** de Fase 1.1. | `10`, `15`, `16` |
| 11 | Discrepancia histórica 05/06/07 sobre `mb_barber_migration_audit`/`mb_barber_audit` no explicada (según `08`–`10` de evidencias-migraciones-laravel). | Riesgo residual (histórico) | Permite continuar; no resuelta en el alcance documentado. | `08` (evidencias), `10` |
| 12 | Documentos `docs/fase-1.1/10`–`16` registran intentos posteriores de validación/aprovisionamiento/cierre bloqueados o no concluyentes; deben leerse como contexto de seguimiento, sin confundirlos con la cadena ejecutada `evidencias-migraciones-laravel/01`–`16`. | Documental | Permite continuar con interpretación correcta de la evidencia; requiere claridad al auditar cierre global. | `docs/fase-1.1/10`–`16`, `13` (evidencias-migraciones-laravel) |

**Distinción de criticidad:** los pendientes 1–4, 6–8 y 11 se consideran riesgos/observaciones o limitaciones documentales que, según la evidencia disponible, permiten continuar bajo aceptación formal y control de alcance. Los pendientes 5 (en cuanto a expectativa operativa de reversión), 9 y 10 constituyen condiciones/pendientes que impiden declarar cierre formal de Fase 1.1 sin decisión y aceptación explícita del propietario.

## J. Veredicto de Fase 1.1

**Veredicto recomendado (técnico, para revisión del propietario): B — TÉCNICAMENTE COMPLETADA CON OBSERVACIONES, PERO PENDIENTE DE ACEPTACIÓN FORMAL.**

**Justificación con evidencia:**
- La cadena de correcciones B-1/C-1..C-14 y la validación/remediación M-01..M-08 cuentan con evidencia documental y de ejecución/auditoría (`docs/fase-1.1/01`–`05`, `evidencias-migraciones-laravel/01`–`16`), con matriz final M-01/M-02/M-03/M-04/M-07/M-08 en **A** y M-05/M-06 en **B** (`09`, `15`, `16`).
- La auditoría independiente post-remediación (`16`) concluye **M-05: B, M-06: B, general: B, sin hallazgos C**, reconociendo conformidad con observaciones y riesgos/limitaciones acotados.
- No se dispone de evidencia suficiente para evaluar D-08/D-15/D-20 en Fase 1.1 (sección H) y persisten pendientes de aceptación formal/operativa (sección I), por lo que no corresponde un veredicto A de cierre formal ni se declara cerrada la fase.

**Declaración:** esta recomendación no cierra la Fase 1.1, no aprueba el inicio de la Etapa 2 y no autoriza nuevas modificaciones. La decisión final corresponde al propietario del proyecto.
