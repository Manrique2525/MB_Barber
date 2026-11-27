# 25 — Remediación Bloque E: Anticipación mínima y horizonte máximo (RECONSTRUCCIÓN DOCUMENTAL)

> **RECONSTRUCCIÓN DOCUMENTAL — NO EVIDENCIA PRIMARIA**
> Creado en Bloque J (2026-11-23) porque el original `25-remediacion-bloque-e-anticipacion-horizonte.md` es ilegible (3 bytes, BOM UTF-8 `EF BB BF`, SHA-256 `F1945CD6C19E56B3C1C78943EF5EC18116907A4CA1EFC40A57D48AB1DB7ADFC5`). No se recuperó el contenido original. Reconstrucción basada en fuentes secundarias verificables; **no sustituye** evidencia primaria.

## 1. Fuentes usadas
- `17-plan-remediacion-etapa-3.2.md` — Bloque E, R8/R9, semántica de límites.
- `README.md` y `09-orden-de-implementacion.md` — estado reportado: “Bloque E implementado con observaciones [25]... 9/24 PASS, 73/260 PASS, 43/170 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`”.
- `29-reconciliacion-final-r13-etapa-3.2.md` — doc 25 ilegible; evidencia primaria no verificable.
- `tests/Feature/Agenda/AgendaStage32BlockEMinNoticeHorizonTest.php` — evidencia Nivel 2 (código existente; no reejecutado en Bloque J).
- D-AR-12/D-AR-13 en docs 10/11/16.

## 2. Alcance original reportado (plan 17)
- **Bloque E — Anticipación mínima y horizonte**. Hallazgos R8, R9.
- **R8/D-AR-12**: min notice 120 min default; configurable; backend definitivo. Pruebas con `Carbon::setTestNow`: antes excluido; límite exacto según semántica; después incluido si libre.
- **R9/D-AR-13**: horizon 60 días default; configurable; backend+selector. Fecha límite incluida; límite+1 sin slots/vacía. Cambio de config aplica.
- **Riesgo**: semántica límite exacto debe confirmarse con regla aprobada.

## 3. Evidencia técnica observable (Nivel 2, no ejecución)
Inspección de `AgendaStage32BlockEMinNoticeHorizonTest.php` (189 líneas, 9 pruebas):
- `test_min_notice_default_excludes_before_limit_and_allows_exact_and_after` — default 120 min, exacto permitido.
- `test_min_notice_custom_config_is_applied` — config custom.
- `test_horizon_default_allows_limit_date_and_rejects_next_day` — límite incluido, siguiente rechazado.
- `test_horizon_custom_config_is_applied`.
- `test_limits_are_isolated_by_tenant`.
- `test_http_availability_respects_min_notice_and_horizon`.
- `test_min_notice_uses_effective_timezone_not_utc_server_assumption`.
- `test_booking_settings_request_rejects_invalid_min_notice_and_horizon`.
- `test_availability_does_not_expose_slots_beyond_horizon_even_if_date_param_requested`.

## 4. Métricas reportadas por fuentes secundarias (NO REEJECUTADAS)
| Métrica | Valor reportado | Fuente | Verificado en Bloque J |
|---|---:|---|---|
| AgendaStage32BlockE | 9 tests / 24 assertions PASS | README/09 | No |
| Suite AgendaStage32 acumulada | 73 tests / 260 assertions PASS | README/09 | No |
| Regresión focalizada | 43 tests / 170 assertions PASS | README/09 | No |
| typecheck/build | PASS | README/09 | No |
| BD QA | `mb_barber_agenda32_test:127.0.0.1:3311` | README/09 | No |

## 5. Observaciones / limitaciones
- No se recuperó el doc original: faltan comandos exactos, timestamps, hallazgos narrativos y cualquier decisión incidental.
- La semántica exacta de límite (`<` vs `<=`) no se revalida aquí; el test observable sugiere exacto permitido para min notice, coherente con D-AR-12 reportada, pero no constituye revalidación formal.
- Métricas reportadas, no reejecutadas.

## 6. Conclusión de reconstrucción
**RECONSTRUIDO PARCIALMENTE (NO PRIMARIO)**. Hay sustento técnico observable en test BlockE y reportes secundarios, pero la evidencia primaria documental original sigue faltante.
