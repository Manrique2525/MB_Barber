# 05 — Auditoría previa de aprovisionamiento (solo lectura)

- **Proyecto:** MB Barber
- **Fase:** 1.1 — Revisión previa y preparación del aprovisionamiento de auditoría
- **Tipo:** auditoría técnica previa, inspección de solo lectura (sin ejecución de DDL/DCL/DML de cambios, sin migraciones, sin modificación de permisos/bases/código/configuración)
- **Fecha y hora de inspección:** 2026-11-19 15:33:23 -05:00 (sesión de revisión previa; consultas de verificación realizadas durante esta ventana)
- **Alcance:** determinación de preparación para crear/verificar `mb_barber_migration_audit` y `mb_barber_audit@127.0.0.1`, evaluación de privilegios mínimos/aislamiento y preparación de ejecución controlada de M-01 a M-08 en entorno temporal aislado
- **Restricciones cumplidas:** no se ejecutaron `CREATE/DROP/ALTER DATABASE`, `CREATE/ALTER/DROP USER`, `GRANT`, `REVOKE`, `FLUSH PRIVILEGES`, migraciones, scripts SQL de aprovisionamiento, restauraciones, modificaciones de tablas/registros, cambios en `my.ini`, reinicios de servicios ni modificaciones a `mb_barber`/`mb_barber_testing`; no se modificó código, `.env*`, migraciones ni configuración del proyecto; no se expusieron secretos

## 1. Fecha y hora de inspección

- Inicio/ejecución de inspección documental y técnica: **2026-11-19 15:33:23 -05:00** (aprox., sesión actual).
- Evidencias de validación administrativa previa relacionadas (solo referencia, no generadas en esta etapa): `C:\Users\desoft\mysql84-recovery-secure\recovery_validation_result_final.txt` (2026-11-19 15:25:57, UTC en informe: 2026-11-19T21:25:53Z).

## 2. Identificación del entorno

| Elemento | Valor observado (solo lectura) | Evidencia |
|---|---|---|
| Servidor objetivo | MySQL 8.4.13 (`MySQL Community Server - GPL`) | `SELECT VERSION(), @@version_comment` |
| Hostname | `DESOFT` | `@@hostname` |
| Dirección/Puerto | `127.0.0.1` / `3307` | `@@port=3307`, `Get-NetTCPConnection` listener `127.0.0.1:3307` (PID 26280) |
| Socket | `MySQL` | `@@socket` |
| Sesión administrativa usada para inspección | `CURRENT_USER()='root'@'127.0.0.1'`, `USER()='root'@'localhost'` | Consulta de identidad (TCP 127.0.0.1:3307) |
| Charset/Collation servidor | `utf8mb4` / `utf8mb4_unicode_ci` | `@@character_set_server`, `@@collation_server` |
| Motor por defecto | InnoDB | `@@default_storage_engine` |
| Configuración | `C:\ProgramData\MySQL\MySQL Server 8.4\my.ini` | Ruta confirmada documentalmente/operativamente (no modificada) |
| Datadir | `C:\ProgramData\MySQL\MySQL Server 8.4\Data` | Ruta conocida (no modificada) |
| Ejecutable cliente | `C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe` | Ruta confirmada |
| Servicio MySQL84 | **Running** (Automatic) | `Get-Service MySQL84` |
| Servicio MySQL80 | **Running** (Automatic), listener `::3306` (PID 6644) — **intacto/no inspeccionado en contenido** | `Get-Service MySQL80`, `Get-NetTCPConnection` |
| Autenticación root validada (contexto) | `EXIT_CODE=0`, `VERSION()`/`CURRENT_USER()` correctos, bases `mb_barber` y `mb_barber_testing` visibles | `recovery_validation_result_final.txt` (sin secretos) |
| Archivos de credenciales (existencia, sin lectura de contenido) | Descargas: `C:\Users\desoft\Downloads\mysql84_root_credentials_20261119_144521.txt` (398 B); original: `C:\Users\desoft\mysql84-recovery-secure\mysql84_root_credentials_20261119_144521.txt` (398 B); `init_reset_20261119_144521.sql` presente en recovery-secure (199 B) — **no modificados/eliminados** | Inspección de metadatos de archivos |

## 3. Documentos inspeccionados

| Documento | Ruta | Estado | Dependencias/requisitos observados |
|---|---|---|---|
| Verificación administrativa (solo lectura) | `docs/fase-1.1/paquete-aprovisionamiento/01-verificacion-administrativa.sql` | Leído completo (2550 B) | Confirma servidor 8.4.13/3307, existencia real de esquemas/cuentas/privilegios; debe ejecutarse primero; no modifica estado. |
| Aprovisionamiento temporal | `docs/fase-1.1/paquete-aprovisionamiento/02-aprovisionamiento-temporal.sql` | Leído completo (3557 B) | Prechequeos obligatorios: no existir `mb_barber_migration_audit` ni `mb_barber_audit@127.0.0.1`; crea BD `utf8mb4/utf8mb4_unicode_ci`; creación de usuario **manual/segura** (sin contraseña en archivo); GRANT mínimos sobre `mb_barber_migration_audit.*` sin globales/GRANT OPTION; no tocar operativas/cuentas existentes. |
| Verificación final | `docs/fase-1.1/paquete-aprovisionamiento/03-verificacion-final.sql` | Leído completo (3232 B) | Verifica BD vacía, charset/collation, cuenta, grants limitados, ausencia de privilegios sobre `mb_barber`/`mb_barber_testing`, y prueba de aislamiento recomendada en sesión separada `mb_barber_audit`. |
| Instrucciones administrador | `docs/fase-1.1/paquete-aprovisionamiento/04-instrucciones-administrador.md` | Leído completo (7665 B) | Flujo Workbench/cliente `mysql` seguro, verificación 8.4.13/3307, detenerse ante discrepancias/objetos existentes, manejo seguro de contraseña, prueba de aislamiento obligatoria antes de migraciones futuras, evidencias sin secretos. |
| Plan de cierre de evidencias | `docs/fase-1.1/09-plan-de-cierre-evidencias.md` | Leído completo (27698 B) | Matriz M-01..M-08 (datos sintéticos, fallos esperados/caminos felices) en **BD temporal independiente**; no usar `mb_barber`/`mb_barber_testing`; MySQL 8.4.x; rollback/backup/evidencia; Fase 1/1.1 no aprobada; criterios de re-auditoría. |

**Observaciones documentales:** los scripts 01/03 son de solo lectura; 02 contiene acciones DDL/DCL **no ejecutadas** en esta etapa. 04 exige creación de contraseña de forma segura e interactiva (no persistida). 09 define el alcance funcional de validación (M-01..M-08) pero requiere autorización/definición operativa del entorno temporal y mecanismo de ejecución.

## 4. Estado real de las bases

| Esquema | Existe | Charset / Collation | Tablas | Estado observado |
|---|---|---:|---:|---|
| `mb_barber` | Sí | `utf8mb4` / `utf8mb4_unicode_ci` | 18 | Operativa; migraciones registradas: **10** (ids 1–10, batches 1–4). Datos observados (estimación `information_schema.tables`): `users=1`, `tenant_memberships=1`, resto en 0. **No modificada.** |
| `mb_barber_testing` | Sí | `utf8mb4` / `utf8mb4_unicode_ci` | 18 | Pruebas; migraciones registradas: **10** (batch 1). Filas estimadas en 0. **No modificada.** |
| `mb_barber_migration_audit` | **No** | N/D | N/D | No existe (prechequeo esperado para 02). |

**Tablas en `mb_barber` y `mb_barber_testing` (coincidentes):** `branches`, `cache`, `cache_locks`, `customers`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `permission_role`, `permissions`, `roles`, `services`, `sessions`, `tenant_memberships`, `tenant_slugs`, `tenants`, `users` (18, InnoDB, `utf8mb4_unicode_ci`).

**Migraciones registradas (ambas bases, mismo conjunto de 10):**
1. `0001_01_01_000000_create_users_table`
2. `0001_01_01_000001_create_cache_table`
3. `0001_01_01_000002_create_jobs_table`
4. `2026_11_18_000001_create_tenancy_and_access_tables`
5. `2026_11_18_000002_add_email_normalized_to_users_table`
6. `2026_11_18_000003_create_branches_table`
7. `2026_11_18_000004_create_customers_table`
8. `2026_11_18_000005_create_services_table`
9. `2026_11_19_000001_tenant_integrity_constraints`
10. `2026_11_19_000002_normalize_email_columns`

**Consistencia con disco:** existen 10 archivos de migración en `database/migrations/` con nombres alineados al conjunto registrado.

## 5. Estado de las cuentas relevantes

| Cuenta | Host | Existe | Plugin | Bloqueada / Expirada | Observación |
|---|---|---:|---|---|---|
| `mb_barber_audit` | `127.0.0.1` | **No** | N/D | N/D | `SHOW GRANTS` → error 1141 (no existe). Cumple precondición de 02/04. |
| `mb_barber_app` | `127.0.0.1`, `localhost` | Sí | `caching_sha2_password` | N / N | Cuenta operativa, no modificar. |
| `mb_barber_migrator` | `127.0.0.1`, `localhost` | Sí | `caching_sha2_password` | N / N | Cuenta operativa de migración sobre `mb_barber`; no usar para aprovisionamiento (04). |
| `mb_barber_test` | `127.0.0.1`, `localhost` | Sí | `caching_sha2_password` | N / N | Cuenta de pruebas sobre `mb_barber_testing`; no modificar. |
| `root` | `127.0.0.1`, `localhost` | Sí | `caching_sha2_password` | N / N | Administrativa; uso limitado a operaciones autorizadas. |

## 6. Privilegios observados

### 6.1 Resumen por cuenta (efectivos)

| Cuenta@host | Global (`user_privileges`) | Esquema (`schema_privileges` / grants) | `GRANT OPTION` |
|---|---|---|---|
| `mb_barber_app@127.0.0.1|localhost` | `USAGE` | `SELECT, INSERT, UPDATE, DELETE` en `mb_barber.*` | No |
| `mb_barber_migrator@127.0.0.1|localhost` | `USAGE` | `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES` en `mb_barber.*` | No |
| `mb_barber_test@127.0.0.1|localhost` | `USAGE` | `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, REFERENCES, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES` en `mb_barber_testing.*` | No |
| `mb_barber_audit@127.0.0.1` | — | — | — (no existe) |
| `root@127.0.0.1|localhost` | Privilegios administrativos/globales completos (`WITH GRANT OPTION`) | `*.*` | Sí |

### 6.2 Hallazgos relevantes

- No se observaron privilegios de `mb_barber_app`, `mb_barber_migrator` ni `mb_barber_test` fuera de sus esquemas objetivo respectivos (ni sobre `mb_barber_migration_audit`, inexistente).
- `mb_barber_migrator` tiene DDL/DML sobre `mb_barber.*` (operativa) pero **no** sobre `mb_barber_testing` ni sobre otras bases; carece de privilegios administrativos globales (coherente con restricción previa de `CREATE DATABASE`).
- `root` dispone de capacidad para ejecutar el aprovisionamiento planificado (01–03) si se autoriza; su uso debe limitarse estrictamente a las etapas aprobadas.

## 7. Evaluación de `mb_barber_migration_audit`

| Criterio | Estado | Detalle |
|---|---|---|
| Existencia actual | **No existe** | No aparece en `information_schema.schemata`. |
| Precondición de 02/04 | **Cumplida** | Puede crearse solo si se autoriza y se revalida ausencia inmediata antes de ejecutar. |
| Requisitos previstos (documentados) | Definidos | Charset `utf8mb4`, collation `utf8mb4_unicode_ci`; base independiente, vacía antes de migraciones; sin reutilizar recursos existentes. |
| Compatibilidad si existiera | N/A | Si en el momento de ejecución existiera, debe detenerse e inspeccionarse (04). |
| Impacto en operativas | **Ninguno observado** | `mb_barber` y `mb_barber_testing` intactas; creación propuesta es de esquema nuevo y separado. |

**Conclusión:** entorno preparado para **solicitar autorización** de creación/verificación de la base de auditoría, sujeto a re-ejecución de prechequeos 01/02 en el momento autorizado.

## 8. Evaluación de `mb_barber_audit`

| Criterio | Estado | Detalle |
|---|---|---|
| Existencia actual | **No existe** (`mb_barber_audit@127.0.0.1`) | Error 1141 en `SHOW GRANTS`. |
| Diseño previsto (02/04) | Documentado, no aplicado | Creación manual segura con contraseña no persistida; host explícito `127.0.0.1`. |
| Privilegios mínimos propuestos | Definidos y acotados | `SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES, CREATE TEMPORARY TABLES, LOCK TABLES` **solo** sobre `mb_barber_migration_audit.*`; sin privilegios globales, sin `GRANT OPTION`, sin privilegios sobre `mb_barber`/`mb_barber_testing`. |
| Justificación del alcance | Operativa para migraciones/validación en BD aislada | Requiere DDL/DML/índices/FK/temporales/locks para ejecutar y verificar M-01..M-08 dentro del esquema de auditoría; excede DML puro pero se mantiene limitado al esquema temporal. |
| Privilegios que deben permanecer ausentes | Verificables post-creación | `FILE`, `PROCESS`, `SUPER`/administrativos, administración de usuarios, acceso a esquemas operativos/sistema — **no otorgar**. |
| Riesgo si se aplica tal cual | Bajo, condicionado | Depende de: contraseña fuerte y manejo seguro, verificación de grants efectivos y prueba de aislamiento (03/04) antes de migraciones. |

**Conclusión:** diseño de mínimo privilegio **razonable y documentado** para el fin propuesto, pendiente de ejecución autorizada, creación segura de credencial y verificación efectiva.

## 9. Análisis de aislamiento

| Aspecto | Evaluación | Evidencia/condición |
|---|---|---|
| Separación de bases | **Adecuada en diseño** | `mb_barber_migration_audit` será esquema independiente; cuentas operativas sin privilegios sobre él (inexistente) y cuenta audit prevista sin privilegios sobre `mb_barber`/`mb_barber_testing`. |
| `mb_barber` (operativa) | **Protegida si se respeta plan** | 18 tablas/10 migraciones/datos presentes; cuenta audit no debe recibir grants; M-01..M-08 no deben apuntar a esta conexión. |
| `mb_barber_testing` | **Protegida si se respeta plan** | Existe y tiene esquema/migraciones completos; 09 indica no usarla por defecto para pruebas destructivas/experimentales. |
| MySQL80 (3306) | **Aislada** | Servicio/puerto distinto; ninguna acción prevista debe conectarse a 3306. |
| Mecanismo de ejecución M-01..M-08 | **Parcialmente definido** | 09 propone BD temporal dedicada y configuración/conexión efímera sin modificar `.env*` existentes; 04/paquete preparan esquema/cuenta pero **no** definen por sí solos el comando/configuración Laravel exacta y segura para apuntar exclusivamente a `mb_barber_migration_audit`. |
| Datos | **Controlado si sintéticos** | 09 exige datos sintéticos, sin datos reales ni impacto en clientes. |
| Verificación efectiva | **Pendiente (post-aprovisionamiento)** | Prueba de aislamiento en sesión `mb_barber_audit` (03 bloque 10, 04 §5) es obligatoria antes de migraciones futuras. |

## 10. Riesgos detectados

| ID | Riesgo | Severidad | Mitigación requerida |
|---|---|---|---|
| R-01 | Ejecución de aprovisionamiento/migraciones contra BD/puerto incorrecto | Alta | Revalidar `VERSION()/@@port` y prechequeos 01/02 inmediatamente antes de cada paso; usar conexión/configuración efímera y explícita a `mb_barber_migration_audit` en 3307. |
| R-02 | Exposición o persistencia insegura de contraseña de `mb_barber_audit` | Alta | Creación manual/interactiva (Workbench/campo seguro o `mysql` interactivo) sin registrar en repo/historial/archivos; no transmitir por chat; método temporal seguro para uso en proceso si se automatiza ejecución. |
| R-03 | Otorgamiento accidental de privilegios excesivos | Alta | Ejecutar exactamente los GRANT de 02; verificar con 03 (solo `USAGE` global, solo `mb_barber_migration_audit.*`, sin `GRANT OPTION`, 0 filas en `mb_barber`/`mb_barber_testing`). |
| R-04 | Uso accidental de `mb_barber`, `mb_barber_testing` o MySQL80 durante M-01..M-08 | Alta | Aislar conexión/credenciales; no modificar `.env*` persistentes sin autorización; prohibir ejecución fuera de BD aprobada. |
| R-05 | Ausencia de procedimiento operativo explícito de backup/snapshot y rollback para la BD temporal | Media | Definir antes de M-01..M-08: creación/recreación limpia por escenario, exportación/evidencia si aplica, y criterio de descarte/recreación/eliminación autorizada de `mb_barber_migration_audit`. |
| R-06 | `init_reset_20261119_144521.sql` permanece en `recovery-secure` (riesgo residual de higiene/seguridad operativa) | Media | **No eliminar en esta etapa** (prohibido por alcance). Gestionar su eliminación segura en etapa posterior autorizada tras confirmar que no se requiere. |
| R-07 | Falta de baseline Git / árbol no rastreado | Media | Limita trazabilidad de cambios futuros; establecer baseline/versionado en acción autorizada separada. |
| R-08 | Validación M-01..M-08 aún no ejecutada (datos preexistentes/prechequeos/backfill/rollback no verificables) | Alta (para cierre) | Ejecutar solo tras autorización, en entorno aislado, con evidencia completa por escenario. |
| R-09 | Desalineación entre “BD temporal” de 09 y uso de `mb_barber_migration_audit` como destino | Media | Aclarar formalmente: `mb_barber_migration_audit` actuará como base de auditoría/temporal aislada controlada (recreable/limpiable según autorización) y no como base operativa. |

## 11. Dependencias pendientes

- Autorización explícita para ejecutar aprovisionamiento (02) y verificaciones asociadas (03), y para ejecutar validaciones M-01..M-08.
- Definición del método seguro de introducción/uso de la contraseña de `mb_barber_audit@127.0.0.1` (sin persistencia en repo/logs/chat).
- Definición autorizada del mecanismo de ejecución aislado (p.ej. variables de entorno efímeras/conexión temporal o archivo de opciones no persistido/no versionado) que apunte **solo** a `mb_barber_migration_audit` en MySQL84/3307.
- Plan operativo aprobado de backup/rollback/recreación por escenario y retención/eliminación de la BD de auditoría.
- Confirmación de que `mb_barber_testing` no se usará (o autorización/condiciones específicas si se decidiera lo contrario).
- Resolución futura (fuera de esta etapa) de higiene de `init_reset` y, cuando corresponda, decisiones pendientes D-08/D-15/D-20 (sin inferir).

## 12. Plan técnico propuesto

> **No ejecutado.** Todas las operaciones siguientes requieren autorización explícita.

| Etapa | Objetivo | Operaciones previstas (NO EJECUTADAS) | Cuenta ejecutora | BD destino | Riesgos | Validaciones previas | Rollback | Evidencia esperada |
|---|---|---|---|---|---|---|---|---|
| 1. Preparar base independiente de auditoría | Crear/verificar `mb_barber_migration_audit` aislada | Re-ejecutar 01 (lectura); confirmar ausencia de conflictos; ejecutar 02 PASO 1–2 (`CREATE DATABASE ... utf8mb4/utf8mb4_unicode_ci`); verificación inmediata | Administrativa (p.ej. `root@127.0.0.1` en 3307) | `mb_barber_migration_audit` (nueva) | R-01,R-03,R-09 | `VERSION()=8.4.13`, `@@port=3307`, BD/cuenta inexistentes, `mb_barber`/`mb_barber_testing` identificadas | Si no existe uso posterior: eliminación autorizada de la BD de auditoría; ante discrepancia, detener sin continuar | Salidas 01/02 (sin secretos), esquema creado con charset/collation correctos |
| 2. Preparar usuario de auditoría con privilegios mínimos | Crear/verificar `mb_barber_audit@127.0.0.1` | 02 PASO 3 manual seguro (`CREATE USER` con contraseña introducida de forma segura); 02 PASO 4 (`GRANT` mínimos sobre esquema de auditoría); `SHOW GRANTS` | Administrativa para creación/GRANT; usuario `mb_barber_audit` para pruebas posteriores | `mb_barber_migration_audit.*` (privilegios), `mysql` (metadatos, lectura) | R-02,R-03 | Cuenta inexistente, contraseña robusta no persistida, host `127.0.0.1` | `DROP USER 'mb_barber_audit'@'127.0.0.1'` autorizado si se revierte (no ejecutado ahora) | Existencia de cuenta, grants exactos, confirmación de no GRANT OPTION/globales |
| 3. Verificar aislamiento y permisos efectivos | Confirmar límites reales de acceso | Ejecutar 03 (lectura) y prueba de aislamiento en sesión separada como `mb_barber_audit` (crear/usar/eliminar objeto en `mb_barber_migration_audit`; intento de acceso/escritura a `mb_barber` y `mb_barber_testing` debe ser denegado) | Administrativa (03) y `mb_barber_audit@127.0.0.1` (prueba) | `mb_barber_migration_audit` (permitido), `mb_barber`/`mb_barber_testing` (denegación esperada) | R-01,R-03,R-04 | Etapas 1–2 completadas y verificadas | No aplica (solo verificación); limpiar objetos de prueba dentro de auditoría | Resultados 03, evidencia de éxito interno y denegación externa, `SHOW GRANTS` |
| 4. Preparar entorno temporal de pruebas | Aislar ejecución de M-01..M-08 | Definir conexión efímera/segura exclusiva a `mb_barber_migration_audit`; confirmar no uso de MySQL80/`mb_barber`/`mb_barber_testing`; preparar datos sintéticos y mecanismo de recreación limpia por escenario | Operador autorizado con `mb_barber_audit` (ejecución) / admin (soporte si requerido) | `mb_barber_migration_audit` únicamente | R-01,R-04,R-05,R-08 | Etapa 3 aprobada; configuración sin secretos persistidos; paridad MySQL 8.4.13 | Recrear/limpiar esquema de auditoría entre escenarios; descartar cambios solo dentro de auditoría | Registro de configuración (redactada), inventario de escenarios/datos sintéticos |
| 5. Ejecutar M-01..M-08 en entorno temporal (solo tras autorización) | Validar migraciones, prechequeos, backfill y fallos esperados | Ejecutar escenarios M-01..M-08 de 09 con puntos de corte y datos sintéticos; registrar salidas/códigos/estado | `mb_barber_audit@127.0.0.1` (o cuenta mínima autorizada equivalente sobre auditoría) | `mb_barber_migration_audit` | R-01,R-04,R-05,R-08 | Etapa 4 lista; BD auditoría en estado conocido | Restaurar a estado limpio recreando esquema de auditoría; no tocar operativas | Evidencia por escenario (éxito/fallo esperado, consultas de integridad) |
| 6. Validar rollback, integridad y aislamiento | Confirmar comportamiento seguro y consistente | Verificar estado tras fallos esperados, constraints/FKs, normalización, y (si se autoriza) rollback informativo en BD temporal; revalidar no impacto en `mb_barber`/`mb_barber_testing` | `mb_barber_audit` y/o admin (lectura comparativa) | `mb_barber_migration_audit`; lectura de metadatos operativas | R-05,R-08 | Etapa 5 completada | Mantener/recrear auditoría según autorización; sin acciones sobre operativas | Matriz de resultados M-01..M-08, consultas de verificación, estado comparativo operativas |
| 7. Documentar evidencias y emitir veredicto de cierre (auditoría independiente) | Cerrar con sustento | Consolidar evidencias sin secretos, actualizar informes de fase 1.1 y someter a re-auditoría independiente | Responsable/auditor autorizado | N/A (documentación/evidencia) | R-07,R-08 | Etapas 1–6 con evidencia suficiente | N/A | Paquete de evidencia, informe de re-auditoría y veredicto fundamentado (no automático) |

## 13. Procedimiento de rollback

| Alcance | Procedimiento propuesto (no ejecutado) | Condición |
|---|---|---|
| Antes de cualquier cambio | Re-ejecutar 01 y confirmar prechequeos; si hay discrepancia, **detenerse** sin cambios. | Obligatorio |
| Fallo en Etapa 1 (creación BD) | No continuar a Etapa 2; si la BD quedó creada y se autoriza revertir, eliminar **solo** `mb_barber_migration_audit` tras confirmar que no contiene datos/evidencia requerida. | Requiere autorización explícita para DROP |
| Fallo en Etapa 2 (cuenta/grants) | No ejecutar migraciones; corregir grants solo mediante acciones autorizadas o revocar/eliminar **solo** `mb_barber_audit@127.0.0.1` si se decide revertir. No modificar cuentas operativas. | Autorización explícita |
| Fallo/ejecución en Etapas 4–6 (migraciones en auditoría) | Tratar `mb_barber_migration_audit` como desechable/recreable: limpiar/recrear esquema de auditoría entre escenarios o al finalizar; **no** ejecutar rollback contra `mb_barber`/`mb_barber_testing`. Documentar estado observado tras fallos DDL (no asumir transaccionalidad perfecta). | Autorización para recrear/limpiar/eliminar BD auditoría |
| Error parcial de aislamiento | Detener inmediatamente, preservar evidencia (sin secretos), no continuar con migraciones, escalar para inspección. | Obligatorio (04 §6) |
| Recuperación de servicio | No reiniciar MySQL80; cualquier acción sobre MySQL84 solo si es necesaria y autorizada, preservando integridad de `mb_barber`/`mb_barber_testing`. | Fuera de aprovisionamiento rutinario |
| Evidencias | Conservar informes y salidas redactadas; no eliminar archivos de recuperación/credenciales en esta etapa. | Obligatorio |

## 14. Evidencias disponibles

- Documentación inspeccionada completa: 01–04 del paquete y `docs/fase-1.1/09-plan-de-cierre-evidencias.md`.
- Estado de instancia MySQL84: 8.4.13, `DESOFT`, puerto 3307, `utf8mb4/utf8mb4_unicode_ci`, InnoDB, servicios MySQL80/MySQL84 en ejecución (3306/3307 escuchando).
- Estado de esquemas: `mb_barber` (18 tablas, 10 migraciones), `mb_barber_testing` (18 tablas, 10 migraciones), ausencia de `mb_barber_migration_audit`.
- Estado de cuentas/privilegios: cuentas operativas y root inspeccionadas; ausencia de `mb_barber_audit@127.0.0.1`; grants de `mb_barber_migrator` limitados a `mb_barber.*` sin privilegios globales administrativos de creación de BD.
- Validación previa de acceso administrativo TCP root (sin secretos): `recovery_validation_result_final.txt` (`TCP_AUTH_VALIDATED=True`, `root@127.0.0.1`, 3307, bases `mb_barber`/`mb_barber_testing` visibles).
- Existencia verificada de archivos de credenciales/recuperación (metadatos) y de 10 migraciones en `database/migrations/` alineadas con registros.
- Contexto Git de solo lectura: rama `master` sin commits, árbol no rastreado (limitación de trazabilidad).

## 15. Evidencias faltantes

- Creación y verificación efectiva de `mb_barber_migration_audit` (charset/collation, vacía).
- Creación y verificación efectiva de `mb_barber_audit@127.0.0.1` y sus grants reales.
- Prueba de aislamiento ejecutada en sesión `mb_barber_audit` (éxito interno y denegación sobre operativas).
- Ejecución y resultados de M-01..M-08 con datos sintéticos (caminos felices, fallos esperados, prechequeos, backfill, integridad, rollback/comportamiento en fallo).
- Evidencia de que `mb_barber` y `mb_barber_testing` permanecen inalteradas tras el aprovisionamiento/validación (post-ejecución).
- Definición documentada y evidenciada del mecanismo de conexión aislada/efímera usado para M-01..M-08.
- Procedimiento de backup/rollback específico aplicado a la BD de auditoría y registro de retención/eliminación.
- Manejo/retirada autorizada de `init_reset_20261119_144521.sql` (higiene post-recuperación) y confirmación de guardado seguro de credenciales por parte del responsable.
- Baseline de trazabilidad versionada y resolución de observaciones documentales previas (A-01/A-02/A-04/A-05 de auditorías anteriores) si se exigen para cierre.

## 16. Criterios de aceptación

Para considerar aceptable el **aprovisionamiento** (Etapas 1–3), deberá evidenciarse:
- [ ] Servidor confirmado MySQL 8.4.13, `127.0.0.1:3307` (MySQL84) antes de cada acción.
- [ ] `mb_barber_migration_audit` creada con `utf8mb4` / `utf8mb4_unicode_ci`, inicialmente sin tablas de aplicación.
- [ ] `mb_barber_audit@127.0.0.1` creada con contraseña segura no persistida.
- [ ] Grants de `mb_barber_audit`: solo privilegios mínimos sobre `mb_barber_migration_audit.*`; global solo `USAGE`; sin `GRANT OPTION`; sin privilegios sobre `mb_barber`/`mb_barber_testing`.
- [ ] Prueba de aislamiento superada: operaciones permitidas en `mb_barber_migration_audit` y denegadas en `mb_barber`/`mb_barber_testing`.
- [ ] `mb_barber`, `mb_barber_testing`, MySQL80 y cuentas operativas sin cambios.

Para considerar aceptable la **preparación/ejecución de validación M-01..M-08** (Etapas 4–6, solo autorizadas):
- [ ] Ejecución exclusivamente en `mb_barber_migration_audit` (MySQL84/3307) con configuración aislada y sin secretos expuestos.
- [ ] M-01..M-08 ejecutados con datos sintéticos: caminos felices y fallos esperados confirmados según 09.
- [ ] Integridad/backfill/constraints y comportamiento ante fallo documentados.
- [ ] Sin impacto en `mb_barber`, `mb_barber_testing` ni MySQL80.
- [ ] Evidencias completas, reproducibles y redactadas.

**Condición de cierre de Fase 1/1.1:** no se declara en este documento; requiere re-auditoría independiente con evidencia suficiente.

## 17. Conclusión y resumen ejecutivo

**Conclusión: B — PREPARADA CON OBSERVACIONES**

- No se identifican bloqueos técnicos conocidos en el estado actual para **solicitar autorización** de aprovisionamiento de `mb_barber_migration_audit` y `mb_barber_audit@127.0.0.1`: ambos recursos no existen, el servidor es el correcto (8.4.13/3307), `mb_barber`/`mb_barber_testing` están íntegras y las cuentas operativas no presentan privilegios conflictivos observados.
- Existen observaciones que deben resolverse/definirse antes o durante la ejecución autorizada: manejo seguro de la contraseña del usuario de auditoría, mecanismo explícito de conexión aislada para M-01..M-08, procedimiento de backup/rollback/recreación de la BD de auditoría, ejecución y evidencia de la prueba de aislamiento y de M-01..M-08, y gestión posterior autorizada de `init_reset_20261119_144521.sql`.
- No se realizaron operaciones de escritura, migraciones, cambios de permisos ni modificaciones de bases; el entorno operativo permanece sin alteraciones por esta auditoría.

**Autorización adicional requerida:** sí. Se requiere autorización explícita para (1) ejecutar `01`–`03`/`02` (creación de BD y cuenta/privilegios) con revalidación de prechequeos, (2) definir y usar el método seguro de credencial/conexión aislada, y (3) ejecutar M-01..M-08 y acciones de recreación/retención/eliminación de la BD de auditoría. Sin dicha autorización, esta etapa se detiene en revisión del informe.

---
*Fin del informe. No se ejecutaron operaciones de aprovisionamiento, migraciones ni cambios de permisos.*