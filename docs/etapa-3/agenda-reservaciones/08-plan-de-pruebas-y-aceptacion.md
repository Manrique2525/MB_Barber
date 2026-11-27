# 08 — Plan de pruebas y aceptación

## 1. Estrategia
Pruebas para implementación futura en entornos autorizados. PHPUnit en BD testing autorizada (`mb_barber_testing:3307` por defecto); **nunca** `mb_barber_stage2_integration:3310` con RefreshDatabase. Mantener `tests/TestCase.php`.

## 2. Niveles de prueba
- **Unitarias**: TZ/DST, slots 15 min, duraciones reales, buffers D-AR-10, ISO días/horarios, anticipación/horizonte/cancelación/no-show, matriz estados.
- **Feature**: endpoints Inertia/HTTP, FormRequests, Policies, RBAC, errores en español.
- **Integración**: flujo completo reserva->confirmar->check-in->in_service->completed; cancel/no-show.
- **Seguridad multi-tenant**: Alfa/Beta, IDOR, manipulación IDs.
- **Concurrencia**: create/reprogram/cambio barbero/duración, deadlocks, locks inexistentes.
- **RBAC**: Owner/Admin/Staff/Barbero, booking_settings.manage.

## 3. Casos críticos (incluye D-AR-10..16)

| ID | Caso | Esperado |
|---|---|---|
| CP-01 | TZ heredada tenant->sucursal | Usa TZ efectiva correcta. |
| CP-02 | DST hora inexistente | Rechazo claro, sin escritura. |
| CP-03 | DST hora ambigua | Rechazo/desambiguación explícita, sin adivinar. |
| CP-04 | Duración 40/50/75 con slots 15 min | Slots cada 15 min; ocupación real correcta. |
| CP-05 | Multi-servicio mismo barbero | Cita única, snapshots por servicio. |
| CP-06 | Buffers multi-servicio D-AR-10 | Antes primero + después último; sin suma interna; total 80 min en ejemplo normativo. |
| CP-07 | Cambio buffer en servicio | Reservas existentes sin cambio. |
| CP-08 | ISO días 1-7 y TIME local 24h | Lunes=1..Domingo=7; persistencia TIME local. |
| CP-09 | Horario cruza medianoche | Solo si permitido; cálculo UTC correcto. |
| CP-10 | Anticipación mínima 2h | Dentro permitido; fuera rechazado; HTTP directo rechazado. |
| CP-11 | Excepción anticipación Owner/Admin | Solo explícita, autorizada, auditada. |
| CP-12 | Horizonte máximo 60 días | Límite permitido; fuera rechazado; selector/backend consistentes. |
| CP-13 | Cambio horizonte con cita existente fuera | Cita existente no invalidada automáticamente; reprogramación/nueva valida config actual. |
| CP-14 | Cancelación dentro/fuera ventana 2h | Dentro permitida; fuera rechazada salvo excepción. |
| CP-15 | Excepción cancelación Owner/Admin | Requiere permiso, motivo, auditoría; libera ocupación; conserva historial. |
| CP-16 | Cancelación cita iniciada | Flujo normal rechazado; solo excepción administrativa explícita si definida. |
| CP-17 | No-show antes tolerancia 15 min | Rechazado. |
| CP-18 | No-show tras tolerancia | Permitido con `appointments.mark_no_show`. |
| CP-19 | No-show desde in_service/completed | Prohibido. |
| CP-20 | booking_settings Admin con permiso | Permitido. |
| CP-21 | booking_settings Admin sin permiso | 403. |
| CP-22 | booking_settings Staff/Barbero | 403. |
| CP-23 | Doble booking concurrente mismo barbero | Una éxito, otra conflicto. |
| CP-24 | Reprogramación concurrente | Sin doble booking/estado inconsistente. |
| CP-25 | Lock row inexistente | Creación/garantía segura antes de FOR UPDATE; serialización correcta. |
| CP-26 | Deadlock | Máx 3 reintentos controlados; error controlado si falla; sin escritura parcial. |
| CP-27 | Cambio barbero concurrente | Lock/validación correcta; sin solape. |
| CP-28 | Cross-tenant public_id/IDs | Denegado, sin fuga. |
| CP-29 | Liberación ocupación al cancelar | Slot vuelve disponible según reglas. |

## 4. Criterios de aceptación
- 0 solapes incompatibles por barbero en pruebas.
- 0 accesos cross-tenant exitosos.
- Transiciones inválidas rechazadas.
- Snapshots inmutables.
- Defaults D-AR-12..15 aplicados y configurables.
- Excepciones administrativas auditadas.
- RBAC por permisos explícitos.

## 5. Evidencia futura requerida
- Resultados PHPUnit por suite/clase.
- Prueba de carrera reproducible.
- Matriz RBAC y multi-tenant.
- Validación manual autorizada sin secretos.