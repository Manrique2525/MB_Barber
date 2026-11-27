# 33 — F-11: alcance de ausencias por sucursal

Fecha: 2026-11-24
Estado: **BLOQUEADO — REQUIERE DECISIÓN DEL PROPIETARIO**
Alcance: investigación de F-11 en Etapa 3.2. Sin cambios de código, sin migraciones, sin ejecución de pruebas modificadoras y sin conexión a bases de datos.

## Diagnóstico

- Una ausencia se persiste con `tenant_id`, `barber_id` y `branch_id` opcional (`app/Models/BarberTimeOff.php:12-22`; `database/migrations/2026_11_21_000007_create_barber_time_offs_table.php:14-22`).
- `Barber` no tiene `branch_id` ni relación `branches()`; el barbero es una entidad tenant-wide (`app/Models/Barber.php:15-28`).
- La sucursal se respeta para horarios: `AppointmentAvailabilityService::scheduleWindows()` filtra `branch_id` (`app/Services/Agenda/AppointmentAvailabilityService.php:131-137`).
- La sucursal **no se respeta para ausencias**: `timeOffIntervals()` filtra solo `tenant_id` y `barber_id` (`app/Services/Agenda/AppointmentAvailabilityService.php:175-187`).
- En consecuencia, hoy toda ausencia se aplica al barbero en todo el tenant, independientemente de `branch_id`.
- El tenant sí se respeta dos veces: por el scope global `BelongsToTenant` y por `where('tenant_id', $barber->tenant_id)` (`app/Services/Agenda/AppointmentAvailabilityService.php:180`).
- No existe columna `is_global`, ni `barber_id` nullable, ni consulta `whereNull('branch_id')` para ausencias. La representación disponible para “sin sucursal” es `branch_id = NULL`, usada por la factory (`database/factories/BarberTimeOffFactory.php:22`) y por la UI como “Todas / no aplica” (`resources/js/pages/App/TimeOffs/Index.tsx:37`).

## Política de negocio encontrada

- `docs/etapa-3/agenda-reservaciones/03-modelo-datos-y-relaciones.md:82` dice: `Null = alcance general definido por regla`.
- Esa “regla” no aparece en D-AR-01 a D-AR-16 ni en ningún otro documento de Etapa 3.
- `docs/etapa-3/agenda-reservaciones/12-preparacion-tecnica-implementacion.md:204-218` registra `branch_id` como nullable sin regla de alcance.
- `docs/etapa-3/agenda-reservaciones/04-disponibilidad-y-concurrencia.md:9-15` incluye las ausencias como entrada de disponibilidad, pero no define su alcance por sucursal.
- `docs/etapa-3/agenda-reservaciones/10-registro-decisiones-aprobadas.md:17-31` y `11-registro-decisiones-adicionales.md:15-21` no contienen decisión aprobada sobre alcance de ausencias.
- `docs/etapa-3/agenda-reservaciones/18-remediacion-bloque-a-seguridad-rbac.md:79` documenta validación de pertenencia de sucursal, no regla de negocio de alcance.
- `docs/etapa-3/agenda-reservaciones/28-remediacion-bloque-h-rendimiento.md:50` menciona mantener filtros `tenant/branch/estado/rango` en una futura optimización, pero es una recomendación de rendimiento no aprobada como política funcional.
- `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:82` clasifica FR-06 como “por barbero”, sin decidir el caso multi-sucursal.
- `docs/etapa-3/agenda-reservaciones/32-remediacion-f01-persistencia-buffers.md:87` excluye explícitamente ausencias de su alcance.

**Conclusión documental**: la política no es inequívoca. No existe base aprobada para afirmar que el comportamiento actual sea correcto o incorrecto.

## Causa técnica del comportamiento observado

- `AppointmentAvailabilityService::timeOffIntervals()` recibe `$barber`, `$date` y `$timezone`, pero no recibe `$branch`.
- La consulta omite `branch_id` (`app/Services/Agenda/AppointmentAvailabilityService.php:179-184`) y el intervalo resultante se aplica a los slots de la sucursal consultada (`app/Services/Agenda/AppointmentAvailabilityService.php:100`).

Esto explica el riesgo descrito en F-11, pero no permite calificarlo como defecto confirmado sin una decisión de negocio previa.

## Alternativas que requieren decisión del propietario

1. **Alcance por barbero en todo el tenant**: el comportamiento actual sería correcto; solo se documentaría la política y se crearían pruebas de no regresión.
2. **Alcance por sucursal con `branch_id = NULL` como global del barbero**: requeriría filtro mínimo `(branch_id IS NULL OR branch_id = :branchId)` en `timeOffIntervals()`, más pruebas entre sucursales. Es compatible con el esquema actual, pero no con una decisión aprobada existente.
3. **Ausencia siempre por sucursal obligatoria**: requeriría migración para hacer `branch_id` NOT NULL, definir qué ocurre con registros `NULL` y autorizar cambio de esquema.
4. **Ausencia aplicable a todo el tenant, no solo a un barbero**: requeriría cambio de modelo de datos y consulta; el esquema actual no la representa.

No se elige ninguna opción en este documento.

## Archivos modificados

- `docs/etapa-3/agenda-reservaciones/33-remediacion-f11-alcance-ausencias.md` (nuevo).
- `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md` (solo trazabilidad y criterios afectados por F-11).
- No se modificó código, migraciones, policies, requests, controladores, tests, configuración ni el documento 32.

## Casos de prueba diseñados — NO EJECUTADOS

1. Ausencia en sucursal A consultada en sucursal A.
2. Misma ausencia consultada en sucursal B del mismo tenant.
3. Ausencia con `branch_id = NULL` consultada en A y B, si la política elegida la declara global del barbero.
4. Ausencia de tenant A sin efecto sobre disponibilidad de tenant B.
5. Límites exactos de inicio/fin y solapes temporales.
6. Regresión de horarios, descansos, buffers, anticipación mínima y horizonte máximo, sin confirmar ni crear reservaciones.

No se ejecutaron porque estos casos dependen de la decisión de alcance pendiente.

## Comandos ejecutados

- No se ejecutaron PHPUnit, Artisan, migraciones ni SQL.
- No se conectó a ninguna base de datos, incluidas las protegidas.
- No se generó respaldo porque no se ejecutaron pruebas modificadoras.

## Respaldo y base QA

- No aplica. No hubo ejecución modificadora.
- Bases protegidas no contactadas: `mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration`.
- No se creó ni eliminó ninguna base.

## Riesgos residuales

- Si la política aprobada resulta ser por sucursal, el motor actual bloquea incorrectamente disponibilidad en otras sucursales.
- Si la política aprobada resulta ser global del barbero, el motor actual es correcto y solo falta documentación/pruebas.
- No se puede declarar F-11 resuelto sin decisión formal y evidencia de ejecución.

## Veredicto

**BLOQUEADO — REQUIERE DECISIÓN DEL PROPIETARIO**. La documentación aprobada no define de forma inequívoca el alcance de las ausencias. No se modifica código ni se ejecutan pruebas hasta que el propietario elija una de las alternativas anteriores o aporte una decisión formal equivalente.
