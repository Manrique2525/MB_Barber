# 27. Remediación Bloque G — Auditoría de mutaciones (R10)

## Estado
- **Fecha**: 2026-11-23
- **Bloque**: G (R10, B4)
- **Veredicto**: **B — Implementado con observaciones**
- **Alcance**: evidencia/diagnóstico de auditoría en mutaciones 3.2; sin cambios de lógica de dominio, sin Etapa 3.3.

## Hallazgo R10 (plan 17)
- Riesgo: mutaciones de horarios, ausencias y configuración deben generar auditoría completa y saneada; validaciones fallidas no deben crear logs de éxito.
- Decisión abierta en plan: si fallos 403/422 deben auditarse. **No se cambió comportamiento**: `AuditLogger` no se invoca en fallos de validación/autorización por diseño actual; se documenta como decisión pendiente.

## Diagnóstico
- `AuditLogger` registra `tenant_id`, `user_id`, `action`, `module`, `auditable_type/id`, `result`, `context` saneado; captura excepciones con `report()` sin romper mutación.
- `AuditLoggerSanitizationTest` cubre saneamiento recursivo, descarte no escalar/no array y límite de profundidad.
- Mutaciones 3.2 auditadas en servicios:
  - `BookingSettingsService`: `booking_settings.saved` (global/branch), incluye `scope`, `public_id`, `branch_public_id/branch_id` según corresponda.
  - `BarberScheduleService`: `barber_schedule.created|updated|deleted`, incluye `barber_public_id`, `branch_id`, `day_of_week`.
  - `BarberTimeOffService`: `barber_time_off.created|updated|deleted`, incluye `barber_public_id`, `type`.
- Cobertura previa insuficiente para 3.2: no había suite específica de auditoría de agenda; se agregó evidencia.

## Cambios aplicados
- **Código productivo**: sin cambios. La arquitectura existente cumplió R10 en las mutaciones inspeccionadas.
- **Pruebas**: `tests/Feature/Agenda/AgendaStage32BlockGAuditTest.php` (7 pruebas, 41 assertions).
  - Configuración global guarda log con tenant/actor/acción/módulo/resultado/contexto esperado.
  - Create/update/delete de horarios generan logs de éxito.
  - Create/update/delete de ausencias generan logs de éxito.
  - Validación fallida en settings no crea `booking_settings.saved`.
  - Aislamiento de logs por tenant.
  - Rutas audit no exponen update/delete (404) y no existen nombres de ruta update/destroy.
  - Usuario sin `audit.view` recibe 403.

## Evidencia ejecutada (secuencial, misma BD QA)
- BD QA verificada antes/después: `mb_barber_agenda32_test@c9fe26f0bd11:3306`, MySQL 8.4.13, 27 tablas, `audit_logs` presente.
- Respaldo pre-Bloque G: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-bloque-g-20261123-155722.sql`, SHA-256 `F896C91D0755DDADFB592A793F4BA42A757725398E43A8E52C0DCA9F32B2C775`, 95316 bytes, marcadores OK.
- `php artisan test --configuration=phpunit.agenda32.xml tests/Unit/AuditLoggerSanitizationTest.php tests/Feature/Audit/AuditLoggingTest.php tests/Feature/Audit/AuditAccessTest.php` → **10 passed, 64 assertions**.
- `php artisan test --configuration=phpunit.agenda32.xml tests/Feature/Agenda/AgendaStage32BlockGAuditTest.php` → **7 passed, 41 assertions**.
- `php artisan test --configuration=phpunit.agenda32.xml tests/Feature/Agenda/AgendaStage32Test.php` → **8 passed, 19 assertions**.
- `php artisan test --configuration=phpunit.agenda32.xml tests/Feature/Agenda` → **103 passed, 384 assertions**.
- `npm run typecheck` → PASS.
- `npm run build` → PASS.

## Riesgos / pendientes
- Decisión pendiente: auditar fallos 403/422/validación (hoy no). Requiere decisión de arquitectura/seguridad; no implementado.
- `AuditLogController::summary()` no incluye acciones de agenda 3.2 (`booking_settings.saved`, `barber_schedule.*`, `barber_time_off.*`); caen a resumen genérico. Riesgo cosmético/UX de auditoría, no bloquea R10.
- No se ejecutaron suites globales completas fuera de lo requerido; regresión focalizada limitada a auditoría + agenda.
- Bloques H e I pendientes. Etapa 3.2 no cerrada; no Etapa 3.3.
