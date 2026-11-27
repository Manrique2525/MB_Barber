# 32 — Remediación F-01: persistencia HTTP de buffers en servicios

Fecha: 2026-11-24
Alcance: exclusivamente F-01, identificado en la revisión independiente previa a la corrida final de aceptación de Etapa 3.2. Sin avance a Etapa 3.3.

## Resumen ejecutivo

- Hallazgo: los campos `buffer_before_minutes` y `buffer_after_minutes` se validaban y enviaban desde HTTP, pero no se persistían por asignación masiva.
- Causa raíz: `app/Models/Service.php` no incluía ambos campos en `#[Fillable(...)]`.
- Corrección aplicada: agregar solo esos dos campos al `fillable` de `Service`.
- Evidencia: 7 pruebas HTTP nuevas con 49 aserciones, más regresión focalizada de buffers y administración de servicios.
- Veredicto: **RESUELTO CON EVIDENCIA**.
- La corrida final consolidada de aceptación sigue pendiente y no fue ejecutada en esta remediación.

## Verificación previa de BD y respaldo

- BD autorizada: `mb_barber_agenda32_test`.
- Contenedor: `mb-barber-agenda31-validation`.
- Mapeo verificado: `127.0.0.1:3311->3306/tcp`.
- Versión MySQL: `8.4.13`.
- Host interno observado: `c9fe26f0bd11`, puerto `3306`.
- Bases visibles en el contenedor: `information_schema`, `mb_barber_agenda31_validation`, `mb_barber_agenda32_test`, `mysql`, `performance_schema`, `sys`.
- Ninguna base protegida (`mb_barber`, `mb_barber_testing`, `mb_barber_migration_audit`, `mb_barber_stage2_integration`) apareció en ese contenedor.
- Credenciales omitidas deliberadamente de este documento.

### Respaldo previo

- Archivo: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-f01-20261124-085921.sql`.
- SHA-256: `F1AF086F4373749B6D497D26E9C18D4F53B0C53FC840671E6DBF5C0F86E1235B`.
- Tamaño: `46276` bytes.
- Timestamp: `2026-11-24 08:59:22`.
- Legibilidad e integridad verificadas sin restaurar: encabezado `MySQL dump 10.13`, `Database: mb_barber_agenda32_test`, `Server version 8.4.13`, `CREATE TABLE services` y columnas `buffer_before_minutes`/`buffer_after_minutes` presentes.
- Respaldos anteriores conservados; no se sobrescribió ninguno.

## Causa raíz confirmada

- `app/Http/Requests/App/ServiceRequest.php:45-47`: ambos buffers se validan con `sometimes|integer|min:0|max:480`.
- `app/Http/Controllers/App/ServiceController.php:53,100`: ambos valores llegan a `Service::query()->create($data)` y `->update($data)`.
- `database/migrations/2026_11_21_000003_add_buffers_to_services_table.php:12-13`: las columnas existen como `unsignedSmallInteger` con default `0`.
- `app/Models/Service.php:12-20`: `#[Fillable(...)]` no incluía los campos, por lo que Laravel los descartaba antes de insertar/actualizar.
- No fue necesaria ninguna migración nueva.

## Cambios aplicados

- `app/Models/Service.php`: se agregaron `buffer_before_minutes` y `buffer_after_minutes` a `#[Fillable(...)]`, conservando el orden lógico junto a `duration_minutes`.
- `tests/Feature/Agenda/AgendaStage32F01ServiceBuffersHttpTest.php` (nuevo): 7 pruebas HTTP reales, sin factories para la persistencia bajo prueba.
  - creación con buffers no nulos;
  - actualización con buffers no nulos;
  - actualización a cero explícito;
  - rechazo de creación con valores fuera de rango;
  - rechazo de actualización inválida sin cambios parciales;
  - intento cross-tenant sobre servicio ajeno;
  - actualización de buffers sin alterar duración, precio ni flags booleanos.

## Pruebas ejecutadas

| Comando | Resultado | Duración |
|---|---|---:|
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F01ServiceBuffersHttpTest --testdox` | OK — 7 tests, 49 assertions | 10.351 s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockCServicesBuffersTest --testdox` | OK — 9 tests, 50 assertions | 8.966 s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml tests/Feature/ServiceManagementTest.php --testdox` | OK — 8 tests, 75 assertions | 9.001 s |

PHPUnit: `12.5.44`; PHP: `8.4.23`; configuración efectiva: `phpunit.agenda32.xml`.

### Desviaciones corregidas antes de la corrida final

- Primera ejecución de la prueba nueva: 404 por pasar rutas con barra inicial a `tenantPath()`; se corrigió a rutas relativas `services` y `services/{public_id}`.
- Segunda ejecución: dos aserciones esperaban `12500` para precio `125.50`; el valor correcto en minor units es `12550`. Se corrigió la expectativa.
- No se modificaron contratos HTTP, validaciones, policies ni la lógica de precios para ocultar estas desviaciones.

## Estado final de BD QA

- Tablas: `27`.
- Migraciones: `25`.
- Conteos de negocio: `tenants`, `users`, `branches`, `barbers`, `services`, `customers`, `appointments`, `appointment_services`, `appointment_status_histories`, `booking_settings`, `barber_schedules`, `barber_time_offs` = `0`.
- No se restauró el respaldo automáticamente.
- No se ejecutaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe` sobre bases persistentes.

## Concurrencia

- No se observaron procesos PHPUnit concurrentes.
- Existían procesos PHP de servidores locales de desarrollo; no fueron tocados.

## Riesgos y límites

- No se ejecutó la corrida final consolidada de Etapa 3.2; este documento no declara aceptación formal.
- No se modificaron disponibilidad, TZ/DST, `BookingSettings`, horarios, ausencias, RBAC/policies, auditoría 403/422, N+1/R12, frontend, dependencias ni configuración protegida.
- No se inició Etapa 3.3.
- No se hicieron commits, push ni deploy.

## Veredicto

**RESUELTO CON EVIDENCIA**. F-01 quedó corregido en código y cubierto por pruebas HTTP ejecutadas en BD QA autorizada, con respaldo verificado y regresión focalizada sin fallos.
