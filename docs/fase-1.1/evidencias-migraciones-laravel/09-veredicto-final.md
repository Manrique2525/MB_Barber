# 09 - Veredicto final (M-01..M-08, ejecución controlada)

- Fecha: 2026-11-20
- Alcance: validación controlada M-01..M-08 por ejecución real de migraciones Laravel (Artisan) sobre `mb_barber_migtest_20261119` en MySQL 8.4.13 `127.0.0.1:3307` (`DESOFT`, `@@server_uuid=741b35c4-e380-11f1-a2bd-d843ae7bc832`), con datos sintéticos y verificación de destino antes de operaciones relevantes.
- Fuentes: `01-identidad-mysql84.md`–`05-ejecucion-artisan.md`, `06-validacion-m01-m08.md`, `07-rollback.md`, `08-incidencias-y-limitaciones.md`, `m01-m08-ejecucion.log`, `m01-m08-completion.log`.

## Veredictos por escenario

| ID | Escenario | Veredicto | Fundamento resumido |
|---|---|---|---|
| M-01 | Flujo íntegro válido (10 migraciones + datos consistentes) | **A – Superado** | `000001` aplicó (EC 0), constraints/FK compuesta creadas, registro en `migrations`, conteos de inconsistencia en 0. Rollback de 000001 verificado (EC 0, constraints/registro removidos). |
| M-02 | Roles/membresías cruzadas entre tenants | **A – Superado** | `000001` bloqueó con `RuntimeException` esperado (1 membership con rol de otro tenant), EC 1, no registrada, sin constraints objetivo. |
| M-03 | Customer con usuario sin membership en tenant | **A – Superado** | `000001` bloqueó con `RuntimeException` esperado, EC 1, no registrada. |
| M-04 | Customer con membership inactiva | **A – Superado** | `000001` bloqueó con `RuntimeException` esperado, EC 1, no registrada. |
| M-05 | Colisiones de email normalizado | **B – Parcial/condicionado** | Caso literal del plan no reproducible por `users.email` unique previo; escenario equivalente de colisión al normalizar fue bloqueado por `UniqueConstraintViolationException` (1062, unique `email_normalized`) y 000002 no quedó registrada, pero la prevalidación de 000002 no detectó/gestionó esa colisión (no lanzó `RuntimeException` preventiva) y el comportamiento difiere de una gestión limpia documentada. Evidencia de bloqueo existe, con limitaciones. |
| M-06 | Normalización correcta sin colisiones | **A – Superado** | `000002` aplicó (EC 0) y normalizó `users`/`customers` correctamente (incl. vacío→`NULL`). Rollback EC 0 con registro revertido; se observó diferencia semántica de `down()` para vacío (`''` vs `NULL`) documentada como hallazgo, sin afectar el objetivo de normalización del `up`. |
| M-07 | Claves compuestas, FKs e integridad | **A – Superado** | Inserciones inconsistentes rechazadas por BD: FK compuesta membership↔rol cross-tenant (1452), FK customer↔membership faltante (1452), unique `branches(tenant_id,name)` (1062); solo datos válidos persistieron. |
| M-08 | Catálogos base válidos e inválidos | **A – Superado** | Acepta service/branch válidos; rechaza `price_minor` negativo (1264, unsigned), duplicado `services(tenant_id,name)` y duplicado `branches(tenant_id,name)` (1062). Tipos/defaults/keys inspeccionados coherentes. Completado en corrida de terminación controlada tras aborto por timeout. |

## Resumen final
- **Conteo**: A = 7, B = 1, C = 0, D = 0 (de 8 escenarios obligatorios).
- **Rollback (Etapa 6)**: ejecutado y verificado donde pertinente (`000001` tras M-01, `000002` tras M-06) con `EC=0` y revertidos de registro/constraints comprobados; casos fallidos no requirieron rollback por no aplicar la migración. Limpieza final del schema temporal a 0 tablas verificada.
- **Destino/aislamiento**: todas las operaciones de migración/prueba sobre `mb_barber_migtest_20261119` con cuenta mínima `mb_barber_migtest@127.0.0.1` y verificación de destino repetida. `mb_barber`, `mb_barber_testing` y `mb_barber_migration_audit` verificados sin cambios en conteos de tablas/migraciones y con schemas presentes (ver evidencias 03, 05, logs de cierre).
- **Restricciones respetadas**: sin modificación de `.env*`/`phpunit.xml`/`config`/migraciones/código/dependencias; sin `migrate:fresh|refresh|reset|db:wipe`; sin tocar MySQL80/3306, servicios, PATH, Herd, PHP/Composer globales; credenciales no expuestas/almacenadas en evidencia; `init_reset_20261119_144521.sql` conservado.

## Estado de cierre
- **No se declara Fase 1 ni Fase 1.1 cerrada/aprobada.** Existe 1 validación obligatoria con veredicto **B (M-05)** por reproducibilidad/gestión no plenamente demostrada según criterio, y hallazgos/incidencias documentados (rollback `down()` de 000002 para vacío, aborto por timeout recuperado, discrepancia histórica 05/06/07 no explicada).
- **No se inicia Etapa 2.** **No se infiere D-08, D-15 ni D-20.**
- Para un eventual cierre formal de M-05 se requiere decisión/tarea específica (p.ej. ajustar prechequeo o definir criterio aceptado y/o caso reproducible compatible con constraints existentes) fuera del alcance autorizado de esta ejecución.