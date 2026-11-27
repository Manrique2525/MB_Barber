# 26 — Remediación Bloque F: Caché/configuración (RECONSTRUCCIÓN DOCUMENTAL)

> **RECONSTRUCCIÓN DOCUMENTAL — NO EVIDENCIA PRIMARIA**
> Creado en Bloque J (2026-11-23) porque el original `26-remediacion-bloque-f-cache-configuracion.md` es ilegible (3 bytes, BOM UTF-8 `EF BB BF`, SHA-256 `F1945CD6C19E56B3C1C78943EF5EC18116907A4CA1EFC40A57D48AB1DB7ADFC5`). No se recuperó contenido original. Reconstrucción basada en fuentes secundarias verificables; **no sustituye** evidencia primaria.

## 1. Fuentes usadas
- `17-plan-remediacion-etapa-3.2.md` — Bloque F, R11, B5.
- `README.md` y `09-orden-de-implementacion.md` — estado reportado: “Bloque F implementado con observaciones [26]... 9/27 PASS, 82/287 PASS, 48/188 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`”.
- `29-reconciliacion-final-r13-etapa-3.2.md` — doc 26 ilegible.
- `tests/Feature/Agenda/AgendaStage32BlockFCacheConfigurationTest.php` — evidencia Nivel 2.
- `15-implementacion-etapa-3.2.md`, `16-auditoria-final-etapa-3.2.md` — contexto de `BookingSettingsResolver` scoped + `forget()`.

## 2. Alcance original reportado (plan 17)
- **Bloque F — Caché y configuración**. Hallazgo R11/B5.
- **Objetivo**: cerrar contrato container scoped de `BookingSettingsResolver`.
- **Pruebas esperadas**: resolver scoped misma instancia; mutación global invalida; mutación branch invalida branch y no corrompe global; tenant A/B aislados; no cambiar a singleton.
- **Riesgos**: bajo.

## 3. Evidencia técnica observable (Nivel 2, no ejecución)
Inspección de `AgendaStage32BlockFCacheConfigurationTest.php` (191 líneas, 9 pruebas):
- `test_resolver_is_scoped_in_container_and_forget_refreshes_value`.
- `test_tenant_isolation_no_cross_tenant_cache_leak`.
- `test_branch_override_precedence_and_inheritance`.
- `test_global_mutation_invalidates_cached_resolution`.
- `test_branch_mutation_invalidates_only_branch_scope`.
- `test_branch_override_removal_restores_inheritance`.
- `test_invalidation_is_isolated_between_tenants`.
- `test_availability_reflects_updated_settings_after_mutation`.
- `test_fresh_container_scope_gets_fresh_resolver_instance`.

## 4. Métricas reportadas por fuentes secundarias (NO REEJECUTADAS)
| Métrica | Valor reportado | Fuente | Verificado en Bloque J |
|---|---:|---|---|
| AgendaStage32BlockF | 9 tests / 27 assertions PASS | README/09 | No |
| Suite AgendaStage32 acumulada | 82 tests / 287 assertions PASS | README/09 | No |
| Regresión focalizada | 48 tests / 188 assertions PASS | README/09 | No |
| typecheck/build | PASS | README/09 | No |
| BD QA | `mb_barber_agenda32_test:127.0.0.1:3311` | README/09 | No |

## 5. Observaciones / limitaciones
- No se recuperó el informe original: faltan narrativa, comandos exactos y timestamps primarios.
- La prueba `fresh_container_scope_gets_fresh_resolver_instance` sugiere verificación de comportamiento scoped; no se reejecuta aquí.
- Cache distribuida/TTL/invalidación cross-process fuera de alcance 3.2.

## 6. Conclusión de reconstrucción
**RECONSTRUIDO PARCIALMENTE (NO PRIMARIO)**. Existe sustento técnico observable y métricas reportadas consistentes, pero la evidencia primaria documental original falta.
