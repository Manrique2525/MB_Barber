# 34 — Decisión aprobada D-AR-17: alcance de ausencias por sucursal

## Metadatos
- **Módulo**: Agenda y Reservaciones
- **Etapa**: 3 — Remediación de Etapa 3.2
- **Decisión**: D-AR-17
- **Fecha de aprobación**: 24 de noviembre de 2026
- **Aprobado por**: Propietario del producto
- **Estado**: Aprobada; ejecución de F-11 autorizada por instrucción expresa posterior.
- **Documento de ejecución**: [35-remediacion-f11-ausencias-por-sucursal.md](35-remediacion-f11-ausencias-por-sucursal.md) (se crea al finalizar la evidencia).

## Contexto
- F-11 identificó que el motor de disponibilidad consulta `barber_time_offs` filtrando solo `tenant_id` y `barber_id`, omitiendo `branch_id`.
- El esquema permite `barber_time_offs.branch_id` nulo, pero no existía una decisión aprobada que definiera su significado funcional.
- Los documentos 03, 04, 10, 11, 12, 28, 31 y 33 reflejan la ambigüedad o la ausencia de regla; este documento la cierra sin reescribir decisiones anteriores.
- `Barber` es una entidad tenant-wide en el modelo actual: no tiene `branch_id` ni relación de pertenencia a sucursales. D-AR-17 no introduce esa relación.

## Decisión definitiva
1. Ausencia con `barber_time_offs.branch_id` igual al ID de una sucursal: aplica exclusivamente a esa sucursal del mismo tenant para el barbero indicado.
2. Ausencia con `barber_time_offs.branch_id IS NULL`: aplica como ausencia global a todas las sucursales del mismo tenant en las que el barbero tenga disponibilidad consultada.
3. Toda ausencia conserva obligatoriamente el filtro por `tenant_id` y `barber_id`. Ninguna ausencia puede afectar otro tenant ni otro barbero.
4. Ausencias globales y locales pueden coexistir. El motor debe aplicar la unión de intervalos que correspondan a la sucursal consultada, sin duplicar ni perder ninguno.
5. Una ausencia local no debe bloquear la disponibilidad del mismo barbero en otra sucursal del mismo tenant.
6. Una ausencia global debe bloquear la disponibilidad del mismo barbero en todas las sucursales del mismo tenant donde aplique la consulta.
7. No se crea una relación nueva de pertenencia de barberos a sucursales. La resolución de barberos autorizados se mantiene como en la implementación actual: tenant, estado activo y filtro explícito opcional por barbero.

## Regla de consulta autorizada
La consulta de intervalos de ausencia dentro del motor de disponibilidad debe respetar la forma lógica:

```text
tenant_id = tenant actual
AND barber_id = barbero consultado
AND (branch_id = sucursal consultada OR branch_id IS NULL)
AND start_at_utc < fin_del_dia_UTC_efectivo
AND end_at_utc > inicio_del_dia_UTC_efectivo
```

La agrupación `OR` debe expresarse con closure de Eloquent para evitar errores de precedencia. No se permite debilitar los filtros de tenant, barbero o rango temporal.

## Impacto en datos
- No se crea ni modifica migración, esquema, columna ni índice.
- No se actualizan, eliminan ni reclasifican registros existentes de `barber_time_offs`.
- Las filas existentes con `branch_id = NULL` pasan a interpretarse como ausencias globales por esta decisión aprobada. Este cambio semántico debe documentarse en el informe de ejecución.
- Si durante la ejecución aparecen datos incompatibles con la regla, se detiene el trabajo y se informa; no se reescriben datos por iniciativa propia.

## Alcance de implementación autorizado
- Únicamente la consulta de ausencias en `app/Services/Agenda/AppointmentAvailabilityService.php`.
- Pruebas unitarias/funcionales focalizadas que usen el motor real de disponibilidad.
- Documentación: este registro D-AR-17, registro maestro de decisiones, índices/README correspondientes, informe de ejecución F-11 y actualización limitada del doc 31.
- Quedan expresamente fuera de alcance: modelos ajenos, migraciones/esquema, RBAC/roles/permisos, controladores/requests salvo autorización expresa, `BookingSettingsResolver`, buffers, TZ/DST, horarios, anticipación/horizonte, confirmaciones/cancelaciones/reprogramaciones, no-show, walk-in, cola, pagos/comisiones, dependencias y configuración protegida.
- No se declara aceptación formal de Etapa 3.2, no se ejecuta corrida final consolidada, no se habilita Etapa 3.3 y no se realizan commit/push/deploy.

## Pruebas requeridas
1. Ausencia local en sucursal A bloquea A y no bloquea B dentro del mismo tenant.
2. Ausencia global (`branch_id = NULL`) bloquea A y B dentro del mismo tenant.
3. Coexistencia de ausencia local y global: la unión bloquea lo debido sin duplicar ni perder intervalos.
4. Aislamiento de tenant: ausencia local/global del tenant A no afecta al tenant B.
5. Coincidencia exacta con límites temporales de la ausencia, sin bloqueo fuera del rango.
6. Regresión de ausencias existentes, bloque D y suites focales de servicios/buffers bajo protocolo 21.

## Trazabilidad
- Origen: revisión independiente F-11 documentada en [33-remediacion-f11-alcance-ausencias.md](33-remediacion-f11-alcance-ausencias.md).
- Decisión: aprobación del propietario del 24 de noviembre de 2026.
- Registro maestro: [10-registro-decisiones-aprobadas.md](10-registro-decisiones-aprobadas.md).
- Ejecución: [35-remediacion-f11-ausencias-por-sucursal.md](35-remediacion-f11-ausencias-por-sucursal.md).
