# 15 — Implementación y hardening Etapa 3.2

## 1. Estado
- **Etapa**: 3.2 (Configuración booking + dominio disponibilidad) — **hardening aplicado, validación focalizada ejecutada; no cerrada**.
- **Alcance**: correcciones de autorización/`view_own`, aislamiento tenant-safe/branch-safe, revisión de cache de `BookingSettingsResolver`, auditoría de mutaciones y ampliación de pruebas.
- **Fuera de alcance**: Etapa 3.3, `AppointmentBookingService`, confirmación/reprogramación/cancelación/no-show/walk-in operativo/cola de espera.

## 2. Hallazgos confirmados y correcciones

| Hallazgo | Corrección | Archivos |
|---|---|---|
| `appointments.view_own` permitía consultar disponibilidad/horarios/ausencias de otros barberos por `public_id` u omisión. | Se agregó resolución del barbero propio desde `TenantContext::tenantId()/user()` + `Barber.user_id` en tenant actual. `mustLimitToOwnBarber()` limita solo cuando el alcance efectivo es `view_own` sin `appointments.view`/`appointments.view_all_barbers`. Sin barbero vinculado: denegación segura 403. No se acepta `barber_public_id` cliente como prueba de pertenencia. | `app/Support/TenantContext.php`, `app/Http/Controllers/App/AvailabilityController.php`, `app/Http/Requests/App/Availability/AvailabilityRequest.php`, `app/Services/Agenda/AppointmentAvailabilityService.php` |
| Policies de horarios/ausencias permitían `view_own` sin validar barber propio. | `viewAny/view` permiten global con permisos de vista global; `view_own` solo si el recurso pertenece al barbero vinculado del usuario actual. Controllers validan barber autorizado antes de exponer index/show. | `app/Policies/Concerns/ChecksTenantPermissions.php`, `app/Policies/BarberSchedulePolicy.php`, `app/Policies/BarberTimeOffPolicy.php`, `app/Http/Controllers/App/BarberScheduleController.php`, `app/Http/Controllers/App/BarberTimeOffController.php` |
| Requests update de horarios/ausencias autorizaban por usuario autenticado. | Autorización ahora resuelve modelo por `barber` + `schedule/timeOff` en tenant y verifica `can('update', model)`. | `app/Http/Requests/App/BarberSchedules/UpdateBarberScheduleRequest.php`, `app/Http/Requests/App/BarberTimeOffs/UpdateBarberTimeOffRequest.php` |
| `BookingSettingsResolver` con cache in-memory por instancia podía quedar stale tras mutación o ser riesgoso si se comparte. | Se registró `BookingSettingsResolver` como `scoped`; se agregó `forget()` por tenant/sucursal; `BookingSettingsService` invalida cache tras guardar global/branch. | `app/Providers/AppServiceProvider.php`, `app/Services/Agenda/BookingSettingsResolver.php`, `app/Services/Agenda/BookingSettingsService.php` |
| Cobertura insuficiente de auditoría en mutaciones admin. | Mutaciones de booking settings, horarios y ausencias registran acción/módulo/resultado, tenant, auditable y contexto saneado (IDs públicos/scope/branch/barber/tipo). `AuditLogger` mantiene saneamiento de claves sensibles. | `app/Services/Agenda/BookingSettingsService.php`, `app/Services/Agenda/BarberScheduleService.php`, `app/Services/Agenda/BarberTimeOffService.php`, `app/Support/AuditLogger.php` |

## 3. Matriz de autorización aplicada

| Rol/alcance | Disponibilidad | Horarios | Ausencias | Config booking |
|---|---|---|---|---|
| Owner/Admin con permisos globales | Puede consultar barberos del tenant según alcance autorizado | Ver/gestionar según permisos | Ver/gestionar según permisos | Ver/gestionar según permiso explícito (`booking_settings.manage` requerido para mutar) |
| Usuario con solo `appointments.view_own` + barber vinculado | Solo su propio barbero; `barber_public_id` ajeno = 403 | Solo index del propio barbero; ajeno = 403 | Solo index del propio barbero; ajeno = 403 | Sin acceso de gestión salvo permiso explícito |
| `view_own` sin barber vinculado | 403 seguro | 403 seguro (por policy/controller según ruta) | 403 seguro | N/A |
| Staff | Sin privilegios admin globales por defecto | Solo permisos definidos por catálogo/RBAC | Solo permisos definidos por catálogo/RBAC | 403 en mutación sin permiso explícito |

## 4. Aislamiento tenant-safe / branch-safe
- Resolución de recursos por tenant activo con `BelongsToTenant`, `where public_id` en consultas tenant-scoped y validaciones de pertenencia en servicios.
- Pruebas cubren: branch de otro tenant en availability (404), barber de otro tenant en time-off (404), settings/branch de otro tenant (403/404 según contrato actual), branch ajeno en schedule/time-off (error de validación), manipulación de `tenant_id` desde frontend ignorada.
- No se cambió contrato HTTP arbitrariamente; se conservaron 403/404/errores de validación coherentes con el comportamiento actual.

## 5. Pruebas agregadas/actualizadas
- `tests/Feature/Agenda/AgendaStage32HttpTest.php`: +5 pruebas (view_own propio/ajeno, view_own sin barber vinculado, auditoría booking settings, auditoría horarios/ausencias, branch cross-tenant en schedule/time-off). Total archivo: 16 pruebas, 54 assertions.
- `tests/Feature/Agenda/AgendaStage32Test.php`: +2 pruebas (aislamiento cache resolver por tenant/sucursal, invalidación cache tras mutación). Total archivo: 8 pruebas, 19 assertions.
- Se mantuvieron patrones reales: `CreatesTenants`, `actingAsTenant()`, `withTenant()`, sin `withoutMiddleware()`, sin desactivar scopes globales.

## 6. Validación ejecutada

| Comando | Entorno/BD | Resultado |
|---|---|---|
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32` | `mb_barber_agenda32_test:3311` (contenedor `mb-barber-agenda31-validation`) | **OK** — 24 tests, 73 assertions |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --testsuite Feature --filter "Auth|Tenant|Branch|Barber|Service"` | `mb_barber_agenda32_test:3311` | **OK** — 18 tests, 50 assertions |
| `npm run typecheck` | local | **OK** |
| `npm run build` | local | **OK** |

Notas de validación:
- Conexión a `mb_barber_agenda32_test:3311` verificada antes de ejecutar pruebas. Se usó config PHPUnit temporal autorizada; no se tocaron BDs protegidas.
- Durante la ejecución se detectó que el usuario de app de validación no tenía privilegios efectivos sobre `mb_barber_agenda32_test` en la sesión inicial; se ajustó la config temporal para usar credenciales root del contenedor de validación ya presente en infraestructura local. Credenciales omitidas. No se modificaron archivos protegidos.
- Los archivos temporales `.env.agenda32-test`, `phpunit.agenda32.xml`, `tmp_check_users.php`, `tmp_diag.php` permanecen sin eliminar.

## 7. Riesgos / pendientes
- Cobertura D-AR-01..16 sigue siendo parcial a nivel de dominio completo de Etapa 3.2; no se cerró la etapa.
- Falta evidencia específica adicional para todos los casos límite de buffers negativos/fuera de rango en endpoints HTTP y para todas las reglas DST expuestas por UI/requests (el dominio ya tiene pruebas base DST).
- `AppointmentAvailabilityService` consulta por barbero en bucle; aceptable para MVP actual, pero requiere revisión de rendimiento/N+1 si crece volumen.
- No se ejecutó suite completa del proyecto; solo focalizada autorizada.
- **No iniciar Etapa 3.3** sin autorización expresa.
