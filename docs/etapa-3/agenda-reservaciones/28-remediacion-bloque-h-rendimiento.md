# 28. Remediación Bloque H — Rendimiento (R12)

## Estado
- **Fecha**: 2026-11-23
- **Bloque**: H (R12, B3)
- **Veredicto**: **B — Implementado con observaciones** (análisis/medición completados; optimización no implementada por alcance R12 y autorización)
- **Alcance**: medición y documentación de consultas de disponibilidad; sin cambios productivos, sin migraciones/índices/esquema/infra, sin Etapa 3.3.

## R12 exacto (plan 17)
> | R12 | B3: Rendimiento N+1 disponibilidad | RIESGO DE RENDIMIENTO | P3 | `AppointmentAvailabilityService` | Documentar consultas actuales por escenario (1 barber, N barbers); proponer optimización futura batch/preload; no implementar. | Informe técnico con conteo estimado y umbral de riesgo; sin cambio código. | Puede requerir DB::listen en prueba controlada futura. | No para análisis; Sí para índice/esquema/cambio mayor |

## Protocolo 21 / prechecks
- BD verificada antes: `mb_barber_agenda32_test@c9fe26f0bd11:3306`, MySQL 8.4.13, 27 tablas. Conteos negocio 0 (tenants/branches/barbers/services/booking_settings/barber_schedules/barber_time_offs/appointments/audit_logs). `phpunit.agenda32.xml` apunta `127.0.0.1:3311` misma BD.
- Sin PHPUnit concurrente adicional (solo procesos PHP locales preexistentes 16788,25952,31992; no tocados).
- Respaldo pre-Bloque H: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-bloque-h-20261123-161631.sql` — SHA-256 `E06AB20E76180D096413CB90CA6D283FA104977602C135C8FF6ACF3A95D3F78C` — 95358 bytes — 2026-11-23 16:16:33 -06:00 — marcadores `CREATE DATABASE`, `USE`, `Dump completed` presentes.
- BD verificada después: mismos conteos negocio 0; no se modificó esquema.

## Metodología
- Harness: `tests/Feature/Agenda/AgendaStage32BlockHPerformanceTest.php` (solo prueba de medición, no productivo). Usa `DB::listen`, registra SQL, tiempo SQL ms, cantidad/tipos de bindings (sin valores sensibles), duplicados por SQL normalizado. Registra PHP total con `hrtime`.
- Escenarios controlados con `RefreshDatabase` y datos sintéticos temporales en transacción de prueba: disponibilidad `availabilityForBranch` para N=1,5,20 barberos activos, 1 sucursal, 1 servicio, horario lunes 09:00-17:00, sin ausencias/citas, TZ `America/Santo_Domingo`, fecha `2026-11-23`.
- Config resolver: medición fría/caliente en misma instancia scoped (`BookingSettingsResolver`), con `forget()` antes de fría.
- Se corrigió el harness para no acumular listeners entre escenarios (error inicial de medición); se reejecutó y se reportan métricas finales corregidas.
- No se usaron EXPLAIN/Performance Schema en esta corrida; índices revisados por inspección de migraciones. No se modificó código productivo.

## Métricas reales (corregidas)
Fuente: `storage/framework/testing/block-h-metrics.json`, `block-h-cache-metrics.json`.

| Escenario | Barberos | Slots | Consultas | SQL ms | PHP ms | Duplicados (tipos) | Estimación estática `3+3N` | Delta |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| N=1 | 1 | 31 | 6 | 38.31 | 48.722 | 0 | 6 | 0 |
| N=5 | 5 | 155 | 18 | 34.76 | 60.644 | 3 | 18 | 0 |
| N=20 | 20 | 620 | 63 | 127.72 | 249.46 | 3 | 63 | 0 |

### Consultas por escenario
- Comunes: 1 `booking_settings` (tenant+branch/global), 1 `services` activos por IDs, 1 `barbers` activos del tenant.
- Por barbero (N): 1 `barber_schedules` por barbero/branch/día activo, 1 `barber_time_offs` por rango UTC, 1 `appointments` por rango UTC y estados bloqueantes. Total `3 + 3N`.

### Duplicados
- N=1: 0.
- N=5: `barber_schedules` x5, `barber_time_offs` x5, `appointments` x5.
- N=20: mismas 3 consultas x20. Son consultas por barbero con distinto `barber_id` (patrón N+1), no duplicados accidentales del mismo parámetro.

## Cache configuración (scoped)
- Frío: 1 consulta, 2.06 ms SQL, 2.955 ms PHP.
- Caliente misma instancia scoped: 0 consultas, 0 ms SQL, 0.032 ms PHP. Confirma comportamiento esperado de `BookingSettingsResolver`.

## Clasificación
- **PROBLEMA COMPROBADO**: N+1 por barbero en `AppointmentAvailabilityService::availabilityForBarber` (schedules/time_offs/appointments), confirmado por DB::listen; escala lineal `3+3N`.
- **RIESGO POTENCIAL**: crecimiento de tiempo PHP/SQL con N (20 barberos: 63 consultas, 249 ms PHP, 128 ms SQL en entorno local QA). No representa SLA producción; sin medición con carga real/concurrencia.
- **OPTIMIZACIÓN OPCIONAL (futura, requiere autorización)**: batch/preload por `barber_id IN (...)` para schedules/time_offs/appointments, agrupando en memoria por barbero; mantener filtros tenant/branch/estado/rango y semántica TZ/DST. Cualquier índice/migración requiere autorización específica.

## Propuesta futura (NO implementada)
1. Precargar horarios activos de barberos seleccionados en una consulta por branch/día(s) relevantes.
2. Precargar ausencias en rango UTC con `barber_id IN`.
3. Precargar citas bloqueantes en rango UTC con `barber_id IN` y mismos estados.
4. Agrupar colecciones por `barber_id`; conservar cálculo de slots y reglas de negocio.
5. Agregar prueba de conteo consultas con umbral estable (p.ej. <= 6 o <= constante+pequeño delta) y regresión funcional completa.

## Limitaciones
- Mediciones en entorno local Windows/Docker, MySQL 8.4 contenedor, datos sintéticos pequeños; no extrapolar a producción/SLA.
- No se midieron 50 barberos, múltiples sucursales, múltiples servicios complejos, ausencias/citas densas, ni concurrencia.
- No EXPLAIN/ANALYZE ejecutado; evaluación de índices basada en migraciones.
- El harness inicial acumuló listeners DB y produjo conteos inflados; se corrigió y se reejecutó; el JSON final refleja la corrida corregida.

## Evidencia
- `tests/Feature/Agenda/AgendaStage32BlockHPerformanceTest.php` — 2 passed, 9 assertions.
- `storage/framework/testing/block-h-metrics.json`, `storage/framework/testing/block-h-cache-metrics.json` (artefactos locales de medición; contienen SQL y tipos de bindings, sin valores PII).
- BD post-prueba: conteos negocio 0.

## Próximo paso recomendado
Solicitar autorización para Bloque H implementación mínima (batch/preload) o registrar R12 como riesgo aceptado temporal con plan de optimización; luego Bloque I (R13, conciliación documental/cierre). No cerrar Etapa 3.2.
