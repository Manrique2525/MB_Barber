# 15 - Evidencia de validación reproducible de migraciones M-01 a M-08 (Fase 1.1.8)

- **Proyecto:** MB Barber
- **Workspace:** `C:\Users\desoft\Desktop\Sistemas\MB Barber`
- **Fecha/hora de verificación (gate):** 2026-11-19 13:10:02 -06:00 (hora local observada)
- **Fase:** 1.1.8 - Validación reproducible de migraciones M-01 a M-08
- **Tipo:** gate obligatorio de entrada y preparación de evidencia; **validación M-01..M-08 no ejecutada** por incumplimiento del gate
- **Documentación consultada:** `docs/fase-1.1/09-plan-de-cierre-de-evidencias.md`, `docs/fase-1.1/10-evidencia-validacion-migraciones.md`, `docs/fase-1.1/11-reconciliacion-mysql-y-preparacion-auditoria.md`, `docs/fase-1.1/12-aprovisionamiento-base-auditoria.md`, `docs/fase-1.1/13-validacion-definitiva-migraciones.md`, `docs/fase-1.1/14-paquete-desbloqueo-administrativo.md`, `docs/fase-1.1/paquete-aprovisionamiento/01-verificacion-administrativa.sql`, `02-aprovisionamiento-temporal.sql`, `03-verificacion-final.sql`, `04-instrucciones-administrador.md`
- **Restricciones respetadas:** no se crearon bases/usuarios, no se modificaron grants, no se usaron credenciales administrativas, no se cambió configuración persistente (`.env`, `.env.testing`, `.env.migration`, `phpunit.xml`, `config/database.php`), no se modificó código/migraciones, no se usó SQLite, no se ejecutaron migraciones ni escenarios M-01..M-08, no se ejecutaron comandos destructivos (`migrate:fresh`, `db:wipe`, `DROP DATABASE`, `DROP USER`, revocaciones), no se realizaron commits/push/despliegues, no se almacenaron ni expusieron contraseñas/tokens/secretos. **No se declaran aprobadas Fase 1 ni Fase 1.1.**

## 1. Resumen ejecutivo

- **Veredicto:** **C - BLOQUEADA** (no se superó el gate de entrada y no fue posible ejecutar la validación con seguridad).
- **Motivo principal:** no se proporcionó evidencia verificable de que el propietario hubiera ejecutado el paquete administrativo ni credenciales/acceso seguro para la cuenta temporal `mb_barber_audit@127.0.0.1`; desde la sesión disponible no es posible confirmar existencia/configuración de `mb_barber_migration_audit`, existencia/grants/permisos efectivos/conexión real de `mb_barber_audit`, ni demostrar aislamiento efectivo exigido por la fase.
- **Alcance ejecutado:** verificaciones de solo lectura (Etapa A, parciales según visibilidad/acceso disponible) y elaboración de este informe. Etapas B, C, D, E, F y limpieza operativa no ejecutadas (excepto inventario documental de recursos).
- **Integridad:** `mb_barber` y `mb_barber_testing` **no fueron modificadas** por esta fase.

## 2. Identificación del servidor y esquema

| Elemento | Evidencia observada (solo lectura) | Estado |
|---|---|---|
| Servicio Windows | `MySQL84`, `Status=Running`, `StartType=Automatic` (consulta de servicios del sistema) | Cumple (servicio correspondiente en ejecución) |
| Host de conexión verificado | `127.0.0.1` | Cumple (conexión de verificación explícita a 127.0.0.1) |
| Puerto | `@@port = 3307` | Cumple |
| Versión del servidor | `VERSION() = 8.4.13`, `@@version_comment = MySQL Community Server - GPL` | Cumple (MySQL 8.4.13) |
| Hostname del servidor | `@@hostname = DESOFT` | Observado |
| Sesión de verificación utilizada (solo lectura) | `CURRENT_USER() = mb_barber_migrator@127.0.0.1`, `USER() = mb_barber_migrator@localhost` (cuenta operativa ya disponible; sin credenciales administrativas; valores sensibles no expuestos) | Limitada para gate de cuenta temporal |
| Esquema objetivo de auditoría (`mb_barber_migration_audit`) | No visible en `SHOW DATABASES` ni en `information_schema.schemata` para la sesión disponible | **No confirmado** (existencia/charset/collation no verificables con visibilidad disponible) |
| Cuenta temporal (`mb_barber_audit@127.0.0.1`) | No verificable: acceso a `mysql.user` denegado (1142) desde la sesión disponible; sin credenciales proporcionadas para conexión real | **No confirmado** |
| Esquemas visibles en la sesión de verificación | `information_schema`, `mb_barber`, `performance_schema` (`mb_barber`: `utf8mb4` / `utf8mb4_unicode_ci`) | `mb_barber` intacta y sin cambios observados |

## 3. Resultado del gate de entrada (Etapa A)

| # | Requisito | Resultado | Evidencia / observación | Acción administrativa necesaria |
|---|---|---|---|---|
| 1 | Servidor MySQL 8.4.13 | **OK** | `VERSION()=8.4.13` | Ninguna |
| 2 | Host `127.0.0.1` | **OK** | Verificación realizada contra `127.0.0.1:3307` | Ninguna |
| 3 | Puerto `3307` | **OK** | `@@port=3307` | Ninguna |
| 4 | Servicio correspondiente `MySQL84` | **OK** | Servicio `MySQL84` en ejecución (Automatic) | Ninguna |
| 5 | Existencia de `mb_barber_migration_audit` | **NO CUMPLIDO / NO VERIFICABLE** | Esquema no visible en catálogos para la sesión disponible; sin evidencia administrativa de creación | Ejecutar paquete administrativo (`01`→`02`→`03`) y entregar evidencia de que `mb_barber_migration_audit` existe |
| 6 | Charset y collation esperados (`utf8mb4` / `utf8mb4_unicode_ci`) | **NO CUMPLIDO** | No verificable sin esquema confirmado/visible | Confirmar y evidenciar charset/collation del esquema temporal |
| 7 | Existencia de `mb_barber_audit@127.0.0.1` | **NO VERIFICABLE** | `SELECT` sobre `mysql.user` denegado (1142) para la sesión disponible; sin evidencia administrativa | Crear/verificar la cuenta y entregar evidencia (sin secretos) |
| 8 | Grants efectivos de la cuenta `mb_barber_audit` | **NO VERIFICABLE** | Sin acceso a la cuenta temporal ni a sus grants efectivos | Ejecutar `SHOW GRANTS FOR 'mb_barber_audit'@'127.0.0.1'` y verificaciones de `03-verificacion-final.sql` con evidencia |
| 9 | Conexión real con `mb_barber_audit` | **NO CUMPLIDO** | No se proporcionaron credenciales ni mecanismo seguro de conexión para la cuenta temporal | Proveer acceso seguro para prueba de conexión real de `mb_barber_audit` a 127.0.0.1:3307 y evidencia del resultado |
| 10 | Ausencia de permisos de escritura de `mb_barber_audit` sobre `mb_barber`, `mb_barber_testing` y otros esquemas ajenos | **NO VERIFICABLE** | No comprobable sin conexión/grants efectivos de `mb_barber_audit`; verificación de aislamiento en sesión separada no realizada | Demostrar aislamiento efectivo (permisos solo en `mb_barber_migration_audit.*`, denegación de escritura en `mb_barber`/`mb_barber_testing`/otros esquemas) mediante pruebas en sesión de la cuenta temporal |

**Comprobación adicional exigida:** no es posible confirmar que `mb_barber_audit` tenga exclusivamente los privilegios necesarios dentro de `mb_barber_migration_audit`, ni verificar permisos efectivos mediante conexión real de dicha cuenta.

**Decisión de gate:** **FALLIDO**. Se detiene inmediatamente la fase conforme a la condición de parada. No se continúa a la Etapa B.

## 4. Verificación de aislamiento de permisos

- **Cuenta temporal (`mb_barber_audit@127.0.0.1`):** aislamiento **no demostrado** (sin conexión real, sin grants efectivos verificables, sin pruebas de escritura denegada en esquemas protegidos desde esa cuenta).
- **Pruebas auxiliares observadas desde sesión disponible (`mb_barber_migrator@127.0.0.1`, solo referencia de visibilidad/permisos de esa cuenta, no de la cuenta temporal):**
  - `CREATE TEMPORARY TABLE` en `mb_barber`: permitido para `mb_barber_migrator` (no ejecutado efecto persistente; tabla temporal de prueba eliminada). **No equivale** a verificación de la cuenta temporal.
  - `CREATE TEMPORARY TABLE` en `mb_barber_testing`: denegado por privilegios para `mb_barber_migrator` (1044). La existencia real de `mb_barber_testing` sigue sin confirmación administrativa concluyente.
  - Acceso a `mysql.user`: denegado (1142).
- **Conclusión:** no se cumplen las condiciones de aislamiento exigidas para iniciar validaciones destructivas/controladas de migración en el esquema temporal.

## 5. Estado inicial de la base

- **`mb_barber_migration_audit`:** estado inicial **no verificable** (esquema no confirmado/visible). No se inspeccionaron ni modificaron objetos dentro de él.
- **Verificación de base vacía / ausencia de objetos inesperados / ausencia de datos reales:** **no realizada** (prerrequisito: existencia confirmada y conexión aislada con `mb_barber_audit`).
- **`mb_barber`:** visible e intacta en verificaciones previas y de esta sesión (sin DDL/DML ejecutados por esta fase).
- **`mb_barber_testing`:** existencia/estado no determinable desde la sesión disponible; sin modificaciones.

## 6. Metodología reproducible

- **Plan de referencia:** `docs/fase-1.1/09` (matriz M-01..M-08) y `docs/fase-1.1/14` (conexión temporal aislada, validación de destino, controles de pre-flight).
- **Condiciones previstas (no ejecutadas):** conexión explícita a `127.0.0.1:3307`, esquema `mb_barber_migration_audit`, usuario `mb_barber_audit`, MySQL 8.4.13; contraseña solo en memoria de sesión; verificación obligatoria de `DATABASE()/@@port/VERSION()/CURRENT_USER()` antes de cada `migrate`/`migrate:rollback`; escenarios aislados con datos sintéticos y registro antes/después.
- **Estado en esta fase:** metodología **no aplicada** por bloqueo en Etapa A. `bootstrap/cache/config.php` no existe en el workspace (verificado); no se realizaron cambios de configuración.

## 7. Matriz completa M-01 a M-08

| ID | Objetivo (según doc. 09) | Estado | Veredicto | Motivo |
|---|---|---|---|---|
| M-01 | Camino feliz de integridad tenant al introducir restricciones compuestas (`2026_11_19_000001`) | No ejecutado | No ejecutado | Gate A no superado (sin entorno temporal confirmado/aislado) |
| M-02 | Fallo esperado: membership con rol de otro tenant (`2026_11_19_000001`) | No ejecutado | No ejecutado | Gate A no superado |
| M-03 | Fallo esperado: customer con `user_id` sin membership en su tenant (`2026_11_19_000001`) | No ejecutado | No ejecutado | Gate A no superado |
| M-04 | Fallo esperado: customer vinculado a membership inactiva (`2026_11_19_000001`) | No ejecutado | No ejecutado | Gate A no superado |
| M-05 | Fallo esperado: colisiones al normalizar emails de usuarios (`2026_11_19_000002`) | No ejecutado | No ejecutado | Gate A no superado |
| M-06 | Éxito: backfill/normalización correcta de emails sin colisión (`2026_11_19_000002`) | No ejecutado | No ejecutado | Gate A no superado |
| M-07 | Defensa en profundidad: rechazo de violaciones de constraints/FKs compuestas/uniqueness en esquema completo | No ejecutado | No ejecutado | Gate A no superado |
| M-08 | Coherencia de tipos/constraints de negocio a nivel BD (branches/customers/services) | No ejecutado | No ejecutado | Gate A no superado |

**Nota:** ningún escenario no ejecutado se considera aprobado.

## 8. Evidencia de cada escenario

No aplica: no se ejecutaron escenarios M-01..M-08. No se insertaron datos sintéticos, no se ejecutaron migraciones, no se realizaron consultas de verificación por escenario ni se capturó evidencia de resultados esperados/reales.

## 9. Consultas y resultados relevantes

### 9.1 Verificaciones de entorno y gate (solo lectura)

- **Servicio:** `Get-Service MySQL84` → `Running`, `Automatic`.
- **Servidor (127.0.0.1:3307):** `SELECT VERSION(), @@version_comment, @@hostname, @@port, CURRENT_USER(), USER()` → `8.4.13`, `MySQL Community Server - GPL`, `DESOFT`, `3307`, `mb_barber_migrator@127.0.0.1`, `mb_barber_migrator@localhost`.
- **Catálogos visibles:** `SHOW DATABASES` → `information_schema`, `mb_barber`, `performance_schema`.
- **Esquemas relevantes visibles:** `information_schema.schemata` (mb_barber/mb_barber_testing/mb_barber_migration_audit) → solo `mb_barber` (`utf8mb4`, `utf8mb4_unicode_ci`).
- **Grants de sesión verificada:** `USAGE ON *.*` y privilegios de esquema sobre `mb_barber.*` para `mb_barber_migrator@127.0.0.1` (sin privilegios globales administrativos/CREATE global).
- **Intentos de verificación administrativa no concluyentes (por privilegios):** acceso a `mysql.user` → denegado (1142); verificación de existencia de `mb_barber_audit@127.0.0.1` vía `mysql.user` → no posible.
- **Pruebas auxiliares (sesión migrator):** creación de tabla temporal en `mb_barber` permitida (referencia de permisos de migrator); creación de tabla temporal en `mb_barber_testing` denegada (1044).

No se ejecutaron consultas DML/DDL de escenarios ni verificaciones sobre `mb_barber_migration_audit` por no estar confirmado/accesible con la cuenta requerida.

## 10. Resultados de pruebas automatizadas

- **No ejecutadas.** Motivos: gate A no superado, ausencia de conexión aislada verificada a `mb_barber_migration_audit` con `mb_barber_audit`, y falta de garantía de que el entorno de pruebas apunte exclusivamente al esquema temporal sin alterar configuraciones persistentes. No se intentó ejecución contra `mb_barber` ni `mb_barber_testing`.

## 11. Incidencias y limitaciones

| Incidencia / limitación | Impacto | Estado |
|---|---|---|
| Sin evidencia verificable de ejecución del paquete administrativo por el propietario | No se puede asumir existencia/configuración del entorno temporal ni de la cuenta de auditoría | Bloqueante (gate) |
| `mb_barber_migration_audit` no visible/existencia no confirmable desde sesión disponible | No se puede verificar requisito 5/6 ni estado inicial vacío | Bloqueante |
| `mb_barber_audit@127.0.0.1` no verificable (mysql.user inaccesible) y sin conexión real | No se pueden verificar requisitos 7/8/9/10 ni aislamiento efectivo | Bloqueante |
| Visibilidad restringida de la cuenta disponible | Existencia real de `mb_barber_testing` y de `mb_barber_migration_audit` no determinable administrativamente | Limitación de evidencia |
| Escenarios M-01..M-08, Etapas B-F operativas y pruebas automatizadas no ejecutados | Sin evidencia de comportamiento de migraciones con datos preexistentes | Bloqueante para aprobación |

## 12. Estado final de la base temporal

- **`mb_barber_migration_audit`:** estado final **desconocido/no verificable** desde esta sesión (existencia no confirmada). No se realizaron cambios por parte de esta fase.
- **Objetos/registros creados por esta fase:** ninguno (no se ejecutaron migraciones ni inserciones).

## 13. Recursos temporales conservados

- **Esquema `mb_barber_migration_audit`:** si existe, se conserva (no inspeccionado, no modificado, no eliminado).
- **Cuenta `mb_barber_audit@127.0.0.1`:** si existe, se conserva (no modificada, sin revocación de privilegios, no eliminada).
- **Artefactos de documentación creados en esta fase:** `docs/fase-1.1/15-evidencia-validacion-migraciones.md`.
- **Archivos temporales de verificación del sistema:** scripts de sondeo en directorio temporal eliminados tras su uso; no se detectaron residuos.
- **Inventario candidato a limpieza futura (fuera de autorización actual, solo tras auditoría independiente y autorización expresa):** base `mb_barber_migration_audit` y cuenta `mb_barber_audit@127.0.0.1` si fueron creadas exclusivamente para esta auditoría. **No ejecutar `DROP DATABASE`, `DROP USER` ni `REVOKE`.**

## 14. Conclusiones y riesgos pendientes

- El gate obligatorio de entrada **no fue superado**: faltan confirmación/verificación del aprovisionamiento administrativo (esquema temporal y cuenta con permisos/aislamiento demostrados) y acceso seguro para conexión real con `mb_barber_audit`.
- Persisten como **no verificables** los escenarios M-01..M-08 (datos preexistentes, prechequeos, backfill/normalización, rollback, constraints/FKs compuestas, tipos e integridad tenant) hasta que se ejecute la validación en `mb_barber_migration_audit` con evidencia reproducible.
- **Riesgo controlado en esta fase:** no se realizaron cambios en bases, cuentas, configuraciones ni código. **Riesgo pendiente:** ejecutar validaciones sin aislamiento demostrado podría afectar entornos protegidos; debe evitarse hasta cumplir todas las condiciones de entrada.

---

**Veredicto final:** **C - BLOQUEADA**. No se superó el gate de entrada; la validación M-01..M-08 no fue ejecutada. Evidencia entregada para auditoría independiente posterior. No se declaran aprobadas Fase 1 ni Fase 1.1.
