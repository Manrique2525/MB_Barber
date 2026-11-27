# Etapa 3 â€” Agenda y Reservaciones (especificaciÃ³n documental reconciliada)

## Estado
- **Tipo**: diseÃ±o tÃ©cnico documental + implementaciÃ³n 3.1 validada + hardening 3.2 en validaciÃ³n.
- **Fase 1.1 / Etapa 2**: no cerradas. D-08/D-15/D-20: **NO EVALUADA â€” REQUIERE EVIDENCIA/AUTORIZACIÃ“N**.
- **Decisiones D-AR-01 a D-AR-17**: **aprobadas por el propietario del producto el 23 de noviembre de 2026**.
- **Etapa 3.0**: preparaciÃ³n tÃ©cnica documental completada.
- **Etapa 3.1**: implementada y validada en MySQL 8.4.13 temporal (13/14).
- **Etapa 3.2**: remediación A-H ejecutada/reportada; **no cerrada formalmente**. Veredicto técnico reconciliado: **B — implementada y validada con observaciones** ([29](agenda-reservaciones/29-reconciliacion-final-r13-etapa-3.2.md)). Auditoría [16](agenda-reservaciones/16-auditoria-final-etapa-3.2.md), plan [17](agenda-reservaciones/17-plan-remediacion-etapa-3.2.md), protocolo [21](agenda-reservaciones/21-protocolo-operativo-respaldos-y-pruebas.md). Bloques: A [18](agenda-reservaciones/18-remediacion-bloque-a-seguridad-rbac.md), B [22](agenda-reservaciones/22-remediacion-bloque-b-tz-dst.md), C [23](agenda-reservaciones/23-remediacion-bloque-c-servicios-buffers.md), D [24 original ilegible](agenda-reservaciones/24-remediacion-bloque-d-horarios-ausencias-disponibilidad.md) / [24 reconstr.](agenda-reservaciones/24-remediacion-bloque-d-horarios-ausencias-disponibilidad-reconstruccion-documental.md), E [25 original ilegible](agenda-reservaciones/25-remediacion-bloque-e-anticipacion-horizonte.md) / [25 reconstr.](agenda-reservaciones/25-remediacion-bloque-e-anticipacion-horizonte-reconstruccion-documental.md), F [26 original ilegible](agenda-reservaciones/26-remediacion-bloque-f-cache-configuracion.md) / [26 reconstr.](agenda-reservaciones/26-remediacion-bloque-f-cache-configuracion-reconstruccion-documental.md), G [27](agenda-reservaciones/27-remediacion-bloque-g-auditoria-mutaciones.md), H [28](agenda-reservaciones/28-remediacion-bloque-h-rendimiento.md, R12 N+1 comprobado 3+3N, sin optimización). Incidente QA: [19 ausente](agenda-reservaciones/19-auditoria-incidente-base-qa-bloque-a.md) / [19 registro](agenda-reservaciones/19-auditoria-incidente-base-qa-bloque-a-reconstruccion-documental.md); Recuperación evidencias: [30](agenda-reservaciones/30-informe-recuperacion-evidencias.md). Preparación de aceptación formal: [31](agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md). investigación respaldos [20](agenda-reservaciones/20-investigacion-respaldos-externos-qa.md, reconstrucción documental). Pendiente aceptación formal y decisiones/autorizaciones; no iniciar Etapa 3.3.
- **Etapa 3.3+**: **no autorizada/iniciada**.
- **F-11 / D-AR-17**: resuelto con evidencia; ver [34](agenda-reservaciones/34-decision-alcance-ausencias-por-sucursal.md) y [35](agenda-reservaciones/35-remediacion-f11-ausencias-por-sucursal.md). No declara aceptación formal de Etapa 3.2.

## DistinciÃ³n de estado documental
| Ãrea | Estado | Nota |
|---|---|---|
| Decisiones de producto | Aprobadas (D-AR-01..D-AR-17) | Reglas definitivas para diseÃ±o; no implican cÃ³digo implementado. |
| DiseÃ±o tÃ©cnico | Propuesto/reconciliado | Coherente con arquitectura actual inspeccionada; sujeto a validaciÃ³n en implementaciÃ³n. |
| Riesgos tÃ©cnicos | Abiertos | Concurrencia MySQL, DST, migraciones tenant-safe, rendimiento y bypass de rutas requieren pruebas reales. |
| ImplementaciÃ³n | No autorizada | No crear migraciones/modelos/controladores/UI/rutas/cÃ³digo funcional. |


## Documentos
1. [01 — Análisis de arquitectura actual](agenda-reservaciones/01-analisis-arquitectura-actual.md)
2. [02 — Alcance y reglas de negocio](agenda-reservaciones/02-alcance-y-reglas-de-negocio.md)
3. [03 — Modelo de datos y relaciones](agenda-reservaciones/03-modelo-datos-y-relaciones.md)
4. [04 — Disponibilidad y concurrencia](agenda-reservaciones/04-disponibilidad-y-concurrencia.md)
5. [05 — Arquitectura backend](agenda-reservaciones/05-arquitectura-backend.md)
6. [06 — Arquitectura frontend](agenda-reservaciones/06-arquitectura-frontend.md)
7. [07 — Seguridad y permisos](agenda-reservaciones/07-seguridad-y-permisos.md)
8. [08 — Plan de pruebas y aceptación](agenda-reservaciones/08-plan-de-pruebas-y-aceptacion.md)
9. [09 — Orden de implementación](agenda-reservaciones/09-orden-de-implementacion.md)
10. [10 — Registro de decisiones aprobadas D-AR-01..16](agenda-reservaciones/10-registro-decisiones-aprobadas.md)
11. [11 — Registro de decisiones adicionales D-AR-10..16](agenda-reservaciones/11-registro-decisiones-adicionales.md)
12. [12 — Preparación técnica de implementación (Etapa 3.0)](agenda-reservaciones/12-preparacion-tecnica-implementacion.md)
13. [13 — Implementación Etapa 3.1](agenda-reservaciones/13-implementacion-etapa-3.1.md)
14. [14 — Validación MySQL Etapa 3.1](agenda-reservaciones/14-validacion-mysql-etapa-3.1.md)
15. [15 — Implementación Etapa 3.2](agenda-reservaciones/15-implementacion-etapa-3.2.md)
16. [16 — Auditoría final Etapa 3.2](agenda-reservaciones/16-auditoria-final-etapa-3.2.md)
17. [17 — Plan de remediación Etapa 3.2](agenda-reservaciones/17-plan-remediacion-etapa-3.2.md)
18. [18 — Remediación Bloque A: seguridad/RBAC](agenda-reservaciones/18-remediacion-bloque-a-seguridad-rbac.md)
19. [19 — Auditoría incidente base QA Bloque A](agenda-reservaciones/19-auditoria-incidente-base-qa-bloque-a.md) *(ausente; ver [19 registro de ausencia](agenda-reservaciones/19-auditoria-incidente-base-qa-bloque-a-reconstruccion-documental.md))*
20. [20 — Investigación respaldos externos QA](agenda-reservaciones/20-investigacion-respaldos-externos-qa.md) *(reconstrucción documental)*
21. [21 — Protocolo operativo respaldos y pruebas](agenda-reservaciones/21-protocolo-operativo-respaldos-y-pruebas.md)
22. [22 — Remediación Bloque B: TZ/DST](agenda-reservaciones/22-remediacion-bloque-b-tz-dst.md)
23. [23 — Remediación Bloque C: servicios/buffers](agenda-reservaciones/23-remediacion-bloque-c-servicios-buffers.md)
24. [24 — Remediación Bloque D: horarios/ausencias/disponibilidad](agenda-reservaciones/24-remediacion-bloque-d-horarios-ausencias-disponibilidad.md) *(original ilegible; ver [24 reconstrucción documental](agenda-reservaciones/24-remediacion-bloque-d-horarios-ausencias-disponibilidad-reconstruccion-documental.md))*
25. [25 — Remediación Bloque E: anticipación/horizonte](agenda-reservaciones/25-remediacion-bloque-e-anticipacion-horizonte.md) *(original ilegible; ver [25 reconstrucción documental](agenda-reservaciones/25-remediacion-bloque-e-anticipacion-horizonte-reconstruccion-documental.md))*
26. [26 — Remediación Bloque F: caché/configuración](agenda-reservaciones/26-remediacion-bloque-f-cache-configuracion.md) *(original ilegible; ver [26 reconstrucción documental](agenda-reservaciones/26-remediacion-bloque-f-cache-configuracion-reconstruccion-documental.md))*
27. [27 — Remediación Bloque G: auditoría mutaciones](agenda-reservaciones/27-remediacion-bloque-g-auditoria-mutaciones.md)
28. [28 — Remediación Bloque H: rendimiento](agenda-reservaciones/28-remediacion-bloque-h-rendimiento.md)
29. [29 — Reconciliación final R13 Etapa 3.2](agenda-reservaciones/29-reconciliacion-final-r13-etapa-3.2.md)
30. [30 — Informe recuperación evidencias Bloque J](agenda-reservaciones/30-informe-recuperacion-evidencias.md)
31. [31 — Preparación de aceptación formal Etapa 3.2](agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md)
32. [32 — Remediación F-01: persistencia de buffers de servicios](agenda-reservaciones/32-remediacion-f01-persistencia-buffers.md)
33. [33 — F-11: alcance de ausencias por sucursal](agenda-reservaciones/33-remediacion-f11-alcance-ausencias.md)
34. [34 — Decisión D-AR-17: alcance de ausencias por sucursal](agenda-reservaciones/34-decision-alcance-ausencias-por-sucursal.md)
35. [35 — Remediación F-11: ausencias por sucursal](agenda-reservaciones/35-remediacion-f11-ausencias-por-sucursal.md)
## Resumen de decisiones aprobadas
- **D-AR-01**: TZ IANA tenant/sucursal heredable; persistencia UTC; TZ efectiva en operaciÃƒÂ³n; DST/horas inexistentes/ambiguas.
- **D-AR-02**: slot presentaciÃƒÂ³n default 15 min; duraciÃƒÂ³n real no mÃƒÂºltiplo de 15.
- **D-AR-03**: mÃƒÂºltiples servicios por reservaciÃƒÂ³n; snapshots duraciÃƒÂ³n/precio; MVP mismo barbero.
- **D-AR-04**: sin solapamientos incompatibles por barbero; protecciÃƒÂ³n transaccional MySQL; sin bypass administrativo silencioso.
- **D-AR-05**: buffers antes/despuÃƒÂ©s por servicio; congelados en snapshot.
- **D-AR-06**: cuenta individual barbero; alcance propio; sin privilegios admin automÃƒÂ¡ticos.
- **D-AR-07**: origen `panel_admin|staff|cliente|walk_in`; actor/contexto registrado; origen != actor.
- **D-AR-08**: mÃƒÂ¡quina estados `pending->confirmed->checked_in->in_service->completed`, alternativos `cancelled|no_show`.
- **D-AR-09**: walk-in sobre nÃƒÂºcleo comÃƒÂºn; cola futura; sin citas artificiales pasadas.
- **D-AR-10**: buffers multi-servicio = antes del primero + despuÃƒÂ©s del ÃƒÂºltimo; sin suma interna.
- **D-AR-11**: dÃƒÂ­as ISO 8601 Lun=1..Dom=7; horarios laborales `TIME` 24h local; TZ efectiva; no UTC en horario base.
- **D-AR-12**: anticipaciÃƒÂ³n mÃƒÂ­nima default 2h; configurable; backend definitivo.
- **D-AR-13**: horizonte mÃƒÂ¡ximo default 60 dÃƒÂ­as; configurable; backend+selector; citas existentes no se invalidan por cambio config.
- **D-AR-14**: cancelaciÃƒÂ³n hasta 2h antes default; configurable; excepciÃƒÂ³n Owner/Admin auditada; libera ocupaciÃƒÂ³n; conserva historial.
- **D-AR-15**: tolerancia no-show 15 min default; configurable; no automÃƒÂ¡tico; nunca desde `in_service`/`completed`.
- **D-AR-16**: Owner controla booking_settings; Admin solo con `booking_settings.manage`; Staff/Barbero no.
- **D-AR-17**: `branch_id` con ID aplica solo a esa sucursal; `NULL` aplica como global dentro del tenant; local y global coexisten; sin relación nueva barbero-sucursal.

## Modelo de configuraciÃƒÂ³n definitivo propuesto
| ConfiguraciÃƒÂ³n | UbicaciÃƒÂ³n | Default | Scope |
|---|---|---:|---|
| timezone | tenants / branches override | definido por tenant | tenant/branch |
| slot_interval_minutes | booking_settings | 15 | tenant/branch |
| min_booking_notice_minutes | booking_settings | 120 | tenant/branch |
| max_booking_horizon_days | booking_settings | 60 | tenant/branch |
| cancellation_window_minutes | booking_settings | 120 | tenant/branch |
| no_show_tolerance_minutes | booking_settings | 15 | tenant/branch |
| allow_public_booking | booking_settings | false | tenant/branch |
| default_assignment_mode | booking_settings | manual | tenant/branch |
| allow_midnight_crossing | booking_settings | false (MVP recomendado) | tenant/branch |
| duration_minutes / buffers | services | por servicio, buffers 0 | servicio |
| snapshots | appointments / appointment_services / histories | N/A | reservaciÃƒÂ³n |

## Riesgos tÃƒÂ©cnicos abiertos
- SerializaciÃƒÂ³n por barbero debe probarse con concurrencia real; no asumir garantÃƒÂ­a absoluta si existe ruta de bypass.
- Filas `barber_booking_locks` deben existir/crearse de forma segura antes de `FOR UPDATE`; `SELECT ... FOR UPDATE` sobre fila inexistente no serializa.
- FKs compuestas tenant-safe pueden requerir `unique(tenant_id,id)` en tablas existentes: migraciÃƒÂ³n segura futura.
- DST/horas inexistentes/ambiguas y cruces de medianoche requieren pruebas especÃƒÂ­ficas.
- Cambios de configuraciÃƒÂ³n no deben alterar snapshots existentes.

## Secuencia recomendada
1. AutorizaciÃƒÂ³n expresa de implementaciÃƒÂ³n.
2. Cierre tÃƒÂ©cnico menor (cruce medianoche MVP, orden locks mÃƒÂºltiples, polÃƒÂ­tica excepciones admin).
3. Migraciones seguras y catÃƒÂ¡logo permisos futuro.
4. Dominio disponibilidad/TZ/buffers.
5. Booking transaccional centralizado + pruebas de carrera.
6. Estados/historial/RBAC.
7. UI Agenda MVP.
8. Horarios/ausencias/configuraciÃƒÂ³n.
9. Endurecimiento y evidencia.
10. Walk-in/cola futura.

## Restricciones respetadas
No se modificÃƒÂ³ cÃƒÂ³digo funcional, migraciones, BD, `.env`, `phpunit.xml`, configuraciones protegidas, dependencias, infraestructura, ni se realizaron commits/push/despliegues.
