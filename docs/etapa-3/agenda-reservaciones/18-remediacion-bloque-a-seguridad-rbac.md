# 18 — Remediación Bloque A: Seguridad, RBAC y aislamiento (Etapa 3.2)

## 1. Resumen ejecutivo
- **Bloque**: A — Seguridad y permisos (plan `17-plan-remediacion-etapa-3.2.md`).
- **Fecha**: 2026-11-23.
- **Alcance ejecutado**: solo Bloque A. Sin cambios de esquema, migraciones, dependencias, config protegida, servicios, Git destructivo, ni Etapa 3.3.
- **Resultado**: **BLOQUE A IMPLEMENTADO CON OBSERVACIONES**. Las brechas de evidencia/seguridad del alcance A fueron cubiertas con pruebas; se aplicó una corrección menor de contrato HTTP en FormRequests de update (404 para recurso ajeno/inexistente en contexto tenant) para mantener ocultación consistente. No se encontraron defectos críticos de autorización explotables en el código inspeccionado; sí había falta de cobertura de pruebas y una inconsistencia de contrato 403/404 en updates cross-tenant por ruta.

## 2. Hallazgos originales revisados (Bloque A)
| Hallazgo/objetivo | Clasificación inicial | Veredicto | Evidencia |
|---|---|---|---|
| B2/R1: mutación horarios por `view_own`/barber sin manage no probada | FALTA DE COBERTURA | Confirmado como falta de cobertura; comportamiento real denegaba correctamente | Policies/controllers exigen `manage`; nuevas pruebas POST/PUT/DELETE retornan 403 sin mutación |
| B2/R2: mutación ausencias por `view_own`/barber sin manage no probada | FALTA DE COBERTURA | Confirmado como falta de cobertura; comportamiento real denegaba correctamente | Nuevas pruebas 403 sin mutación |
| Identidad barbero propio / manipulación `barber_public_id` | Riesgo de seguridad a verificar | Sin defecto explotable demostrado; cobertura ampliada | `TenantContext::ownBarber/mustLimitToOwnBarber`, AvailabilityRequest/Controller validan barbero propio; pruebas existentes+nuevas |
| Usuario `view_own` sin barber vinculado | Requisito de denegación segura | Cubierto previamente y reforzado | Availability/schedules/time-offs devuelven 403 |
| Aislamiento tenant/sucursal en recursos 3.2 | Riesgo | Sin bypass demostrado; cobertura ampliada | Pruebas cross-tenant devuelven 404/403 según contrato existente |
| Update schedule/time-off cross-tenant por ruta devolvía 403 vía FormRequest::authorize false | Inconsistencia contrato | Defecto menor de contrato HTTP (no escalamiento) | `UpdateBarberScheduleRequest`/`UpdateBarberTimeOffRequest` usaban `first()`+false; se cambió a `firstOrFail()` para 404 de ocultación |

## 3. Defectos reales encontrados
| ID | Severidad | Defecto | Archivo | Corrección |
|---|---|---|---|---|
| D-A1 | Baja (contrato HTTP) | Update de horario/ausencia con barber/recurso de otro tenant o inexistente en contexto retornaba 403 por `authorize(): false`, exponiendo semántica de autorización en lugar de ocultación 404. | `app/Http/Requests/App/BarberSchedules/UpdateBarberScheduleRequest.php`, `app/Http/Requests/App/BarberTimeOffs/UpdateBarberTimeOffRequest.php` | Usar `firstOrFail()` para barber y recurso antes de `can('update', model)`; recurso ajeno/inexistente en tenant activo => 404. La autorización real se mantiene con Policy. |

No se encontraron defectos críticos/altos de bypass RBAC, escalamiento `view_own`, ni cruce tenant exitoso.

## 4. Correcciones implementadas
1. **UpdateBarberScheduleRequest**: resolución de barber/modelo con `firstOrFail()`; mantiene `can('update', $model)`.
2. **UpdateBarberTimeOffRequest**: mismo ajuste.
3. **Pruebas**: ampliación de `AgendaStage32HttpTest` con 6 pruebas / 36 assertions para matriz mínima Bloque A.

No se modificaron Policies, TenantContext, BelongsToTenant, ResolveTenant, servicios de dominio ni frontend; el comportamiento observado ya cumplía las reglas y se cubrió con evidencia.

## 5. Archivos modificados
- `app/Http/Requests/App/BarberSchedules/UpdateBarberScheduleRequest.php`
- `app/Http/Requests/App/BarberTimeOffs/UpdateBarberTimeOffRequest.php`
- `tests/Feature/Agenda/AgendaStage32HttpTest.php`
- `docs/etapa-3/agenda-reservaciones/18-remediacion-bloque-a-seguridad-rbac.md` (nuevo)

## 6. Pruebas agregadas
| Prueba | Cobertura |
|---|---|
| `test_barber_view_own_cannot_create_update_or_delete_own_schedule` | `view_own` sin `manage` no crea/actualiza/elimina horario propio; 403; BD inalterada |
| `test_barber_view_own_cannot_create_update_or_delete_own_time_off` | Igual para ausencias |
| `test_barber_view_own_cannot_mutate_other_barber_resources` | No muta recursos de otro barbero; 403; BD inalterada |
| `test_view_own_without_linked_barber_cannot_access_own_resources` | Usuario barber sin vínculo: acceso/mutación denegados 403 |
| `test_barber_role_cannot_modify_booking_settings` | Rol barber sin permiso booking settings: GET/PUT 403 |
| `test_cannot_access_other_tenant_schedule_or_time_off_resource` | Recursos de otro tenant inaccesibles; GET/PUT/DELETE 404; datos del tenant B intactos |

## 7. Resultados exactos de ejecución
**Conexión BD verificada antes de pruebas**: `{"db":"mb_barber_agenda32_test","port":3306,"host":"c9fe26f0bd11"}`; contenedor `mb-barber-agenda31-validation`, puerto host `127.0.0.1:3311`.

| Comando | Tests | Assertions | Passed | Failed | Errors | Skipped | Duración |
|---|---:|---:|---:|---:|---:|---:|---:|
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32` | 30 | 109 | 30 | 0 | 0 | 0 | 17.653s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --testsuite Feature --filter "Auth|Tenant|Branch|Barber|Service"` | 24 | 86 | 24 | 0 | 0 | 0 | 16.638s |

**Incidencia de ejecución**: una corrida paralela previa contaminó el estado de `mb_barber_agenda32_test` (errores de migraciones/tablas ya existentes). Se restableció únicamente la BD autorizada `mb_barber_agenda32_test` en `127.0.0.1:3311` mediante PDO con credenciales de `.env.agenda32-test` (`DROP DATABASE IF EXISTS` / `CREATE DATABASE`), sin tocar BDs protegidas. Tras reset, las suites pasaron.

## 8. Matriz RBAC validada (alcance Bloque A)
| Capacidad | Owner | Admin con permiso | Admin sin permiso | Staff | Barbero view_own vinculado | Barbero sin vínculo |
|---|---|---|---|---|---|---|
| Ver booking settings | OK (existente) | OK | 403 | 403 | 403 | N/A |
| Modificar booking settings | OK | OK con `booking_settings.manage` | 403 | 403 | 403 | N/A |
| Ver horarios propios | OK por alcance global | Según permiso | Según permiso | Según permiso | OK | 403 |
| Ver horarios ajenos | OK por alcance global | Según permiso global | 403/según política | 403/según política | 403 | 403 |
| Crear/actualizar/eliminar horario | OK con manage | OK con manage | 403 | 403 | 403 | 403 |
| Ver ausencias propias/ajenas | Igual patrón | Igual patrón | Igual patrón | Igual patrón | Propio OK / ajeno 403 | 403 |
| Crear/actualizar/eliminar ausencia | OK con manage | OK con manage | 403 | 403 | 403 | 403 |
| Consultar disponibilidad propia | OK | OK | Según permisos | Según permisos | OK | 403 |
| Consultar disponibilidad ajena | OK global | OK global | 403 sin global | 403 sin global | 403 | 403 |

## 9. Matriz de aislamiento tenant/sucursal
| Caso | Resultado esperado | Evidencia |
|---|---|---|
| Branch otro tenant en booking settings | 404 | `test_tenant_cannot_access_other_tenant_booking_settings_or_branch` |
| Branch otro tenant en availability | 404 | `test_cannot_consume_other_tenant_branch_in_availability` |
| Barber otro tenant en time-off create | 404 | `test_cannot_register_time_off_for_barber_of_other_tenant` |
| Schedule/time-off otro tenant GET/PUT/DELETE por ruta | 404 | `test_cannot_access_other_tenant_schedule_or_time_off_resource` |
| Branch ajeno mismo tenant en schedule/time-off create | 422/errores validación | `test_cannot_manipulate_other_tenant_branch_in_schedule_or_time_off` |
| Manipular `tenant_id` en payload | Ignorado / no cruza tenant | `test_cannot_manipulate_tenant_id_from_frontend` |
| Manipular `barber_public_id` en availability view_own | 403 | `test_barber_view_own_can_only_access_own_availability_schedules_and_time_offs` |
| IDs recursos ajenos en rutas | 404 o 403 según capa; sin mutación | Pruebas nuevas + existentes |

## 10. Riesgos pendientes (fuera de Bloque A o no resueltos)
- B1/R3-R9: cobertura TZ/DST/buffers/multi-servicio/horarios/anticipación/horizonte (Bloques B-E).
- B3/R12: N+1 rendimiento disponibilidad (Bloque H).
- B4/R10: evidencia auditoría completa/saneamiento/duplicados (Bloque G).
- B5/R11: contrato container scoped resolver (Bloque F).
- R13: reconciliación documental/README.
- D-AR-04/07/08/09/14/15: fuera de 3.2.

## 11. Elementos que requieren autorización
- Ejecutar Bloque B y siguientes.
- Cualquier corrección que implique cambio de esquema/migración/índice.
- Cambios de contrato HTTP más amplios si se detectan en bloques posteriores.
- Decisión sobre auditoría de fallos 403/422.

## 12. Conclusión del Bloque A
- **Estado**: **BLOQUE A IMPLEMENTADO CON OBSERVACIONES**.
- **Justificación**: evidencia de RBAC/view_own/mutaciones/aislamiento ampliada y passing; se corrigió inconsistencia menor 403->404 en updates cross-tenant por FormRequest. Quedan observaciones de cobertura/performance/auditoría en otros bloques y la incidencia de reset de BD de prueba autorizada documentada. No se declara Etapa 3.2 cerrada.
