# 24 — Remediación Bloque D: Horarios, ausencias y disponibilidad (RECONSTRUCCIÓN DOCUMENTAL)

> **RECONSTRUCCIÓN DOCUMENTAL — NO EVIDENCIA PRIMARIA**
> Este archivo fue creado en Bloque J (2026-11-23) porque el original `24-remediacion-bloque-d-horarios-ausencias-disponibilidad.md` existe en workspace pero es ilegible (3 bytes, BOM UTF-8 `EF BB BF`, SHA-256 `F1945CD6C19E56B3C1C78943EF5EC18116907A4CA1EFC40A57D48AB1DB7ADFC5`). No se recuperó el contenido original. Esta reconstrucción se basa en fuentes secundarias verificables y **no sustituye** el informe original ni logs/comandos ejecutados.

## 1. Fuentes usadas para reconstrucción
- `docs/etapa-3/agenda-reservaciones/17-plan-remediacion-etapa-3.2.md` — Bloque D, R7 parcial, dependencias y criterios.
- `docs/etapa-3/README.md` y `09-orden-de-implementacion.md` — estado reportado: “Bloque D implementado con observaciones [24]... 10/39 PASS, 64/236 PASS, 42/167 PASS, typecheck/build PASS en `mb_barber_agenda32_test:127.0.0.1:3311`”.
- `docs/etapa-3/agenda-reservaciones/29-reconciliacion-final-r13-etapa-3.2.md` — clasifica doc 24 como ilegible; evidencia primaria no verificable desde doc.
- `tests/Feature/Agenda/AgendaStage32BlockDAvailabilityTest.php` — evidencia Nivel 2 (código de prueba existente; no reejecutado en Bloque J).
- `docs/etapa-3/agenda-reservaciones/22-remediacion-bloque-b-tz-dst.md` — contexto R7 parcial ya cubierto en B.

## 2. Alcance original reportado (plan 17)
- **Bloque D — Horarios, ausencias y disponibilidad**. Objetivo: cubrir CP-03/04/08/09/29 equivalentes de 3.2.
- **Hallazgos**: R7 parcial y brechas de disponibilidad. Dependencias: B/C.
- **Pruebas esperadas**: día sin horario = sin slots; descanso/time-off parcial excluye solo rango; time-off completo excluye día; solape horario rechazado; horario cruza medianoche (B); citas bloqueantes excluyen; dos barberos disponibles devuelven slots separados.
- **Criterio**: respuestas HTTP y dominio coherentes.

## 3. Evidencia técnica observable (Nivel 2, no ejecución)
Inspección de `AgendaStage32BlockDAvailabilityTest.php` (308 líneas, 10 métodos de prueba):
- `test_schedule_iso_day_mapping_and_day_off_returns_no_slots` — ISO day y día sin horario.
- `test_multiple_periods_same_day_and_no_schedule_barber` — múltiples periodos, gap, barbero sin horario.
- `test_schedule_overlap_and_invalid_times_rejected` — solape y rango inválido vía `BarberScheduleService`.
- `test_midnight_crossing_disabled_rejected_enabled_generates_slots` — cruce medianoche condicionado por setting.
- `test_time_off_full_partial_multiday_and_other_barber_tenant` — ausencia parcial/completa, otro barbero/tenant no afectado.
- `test_time_off_multiday_and_outside_schedule` — ausencia multi-día.
- `test_time_off_invalid_range_and_cross_tenant_ids_rejected` — rango inválido y branch cross-tenant.
- `test_availability_respects_exact_end_buffer_and_existing_appointment` — buffers, fin exacto, cita bloqueante.
- `test_availability_is_tenant_and_barber_scoped_over_http` — aislamiento HTTP.
- `test_availability_does_not_create_or_block_appointments` — consulta no muta citas.

## 4. Métricas reportadas por fuentes secundarias (NO REEJECUTADAS)
| Métrica | Valor reportado | Fuente | Verificado en Bloque J |
|---|---:|---|---|
| AgendaStage32BlockD | 10 tests / 39 assertions PASS | README/09 | No (solo existencia de test) |
| Suite AgendaStage32 acumulada | 64 tests / 236 assertions PASS | README/09 | No |
| Regresión focalizada | 42 tests / 167 assertions PASS | README/09 | No |
| typecheck/build | PASS | README/09 | No |
| BD QA | `mb_barber_agenda32_test@127.0.0.1:3311` | README/09 | No |

## 5. Observaciones / limitaciones
- El contenido original del doc 24 no fue recuperado; no se conocen redacciones, hallazgos incidentales, ni comandos exactos del bloque original.
- Las métricas anteriores son **reportadas**, no evidencia primaria reproducida en este bloque.
- R7 queda parcialmente cubierto por B y por la existencia del test D; la verificación documental primaria del bloque D sigue incompleta.
- Esta reconstrucción no modifica el veredicto de Etapa 3.2; solo mejora trazabilidad.

## 6. Conclusión de reconstrucción
**RECONSTRUIDO PARCIALMENTE (NO PRIMARIO)**. Existe evidencia técnica observable (test BlockD) y reportes secundarios consistentes, pero falta el informe original legible y la evidencia primaria de ejecución.
