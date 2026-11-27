# Entrega 2.9 — Accesos y validación autenticada (2.9.5)

## Entorno
- Laravel servido en `127.0.0.1:8010`; Docker `mb-barber-mysql-integration` healthy en `127.0.0.1:3310`; BD `mb_barber_stage2_integration`. Verificado antes de bloques.
- Backup integración conservado: `%TEMP%\opencode\mb_barber_stage2_integration_20261121-135511.sql`. No `migrate:fresh/refresh/reset/db:wipe`, no `RefreshDatabase` contra 3310, no SQL manual para simular migraciones, no modificación de `.env*`, `phpunit.xml`, `config/database.php`, ni servicios globales.
- Pruebas automatizadas: BD testing por defecto phpunit (`mb_barber_testing:3307`), protección `tests/TestCase.php` activa.

## Usuarios validados (sin secretos)
- Owner Alfa (`owner@demo.test`, tenant alfa), Admin Alfa (`admin@demo.test`), Staff Alfa (`staff@demo.test`), Owner Beta (`owner@beta.test`). Credenciales desde `storage/app/local/ACCESOS-LOCALES.md`, no expuestas.

## Matriz módulo/rol (evidencia real)

| Módulo / Acción | Owner Alfa | Admin Alfa | Staff Alfa | Owner Beta |
|---|---|---|---|---|
| Dashboard consultar | Validado (nav 200, captura) | Validado | Validado | Validado (su tenant) |
| Sucursales consultar | Validado | Validado | Validado (nav 200, sin acciones admin en UI) | Validado (su tenant) |
| Sucursales crear | Validado (QA-2.9.5 creada, persistida) | Validado (QA-2.9.5 Admin creada) | Denegado correctamente (403 POST) | Validado en beta (QA-2.9.5 Beta creada) |
| Sucursales editar | Validado (QA-2.9.5 editada, persistida) | Validado (GET edit 200) | No validado por UI; permiso create/update no en Staff | No validado en beta CRUD completo |
| Clientes consultar | Validado | Validado | Validado | Validado |
| Clientes crear/editar | Validado crear/editar (persistido) | Validado GET edit 200 | Validado crear/editar (200, persistencia previa/edición en tenant) | No validado CRUD completo |
| Servicios consultar | Validado | Validado | Validado | Validado |
| Servicios crear/editar | Validado crear/editar (persistido) | Validado GET edit 200 | Denegado correctamente create (403) | No validado CRUD completo |
| Barberos consultar | Validado | Validado | Denegado correctamente (403 nav/fetch) | Validado |
| Barberos crear/editar/toggle | Validado crear/editar/toggle/toggle-back (persistido) | Validado GET edit 200 | Denegado correctamente create (403) | No validado CRUD completo |
| Configuración consultar | Validado | Validado (mensaje sin permiso modificar) | Validado (tenant.view) | Validado |
| Configuración modificar | Validado UI disponible (no se cambió slug real) | Denegado correctamente (403 PUT, esperado por catálogo sin tenant.update) | Denegado correctamente (403 PUT) | No probado |
| Auditoría consultar | Validado | Validado | Denegado correctamente (403 nav/fetch) | Validado |

Leyenda: Validado=ejecutado con evidencia; Denegado correctamente=403/blocked esperado; No validado=pendiente.

## CRUD comprobado (QA-2.9.5, Docker 3310)
- Owner Alfa creó: sucursal `QA-2.9.5 Sucursal Alfa`, cliente `ClienteQA295 Alfa`, servicio `Servicio QA-2.9.5 Alfa`, barbero `BarberoQA295 Alfa`; editó los 4; toggle barbero on/off/on. Persistencia verificada en BD.
- Admin Alfa creó `QA-2.9.5 Sucursal Admin`; settings PUT denegado 403.
- Staff Alfa creó/edito cliente permitido; create branch/service/barber y settings PUT denegados 403.
- Owner Beta creó `QA-2.9.5 Sucursal Beta`. Intento POST con `tenant_id=1` desde beta creó registro en tenant beta (`QA-2.9.5 Cross`, tenant_id=2) — no escaló a alfa; evidencia de que `tenant_id` manipulado no mueve escritura cross-tenant.
- No se borraron datos QA preexistentes.

## Aislamiento / seguridad HTTP
Evidencia: `docs/etapa-2/evidencias/entrega-2.9.5/seguridad-http/result.json`. Estado BD antes/después idéntico para recursos Alfa sensibles (`noUnauthorizedWrites=true`).
- Owner Beta GET cross-tenant dashboard/edits alfa: 403 "No perteneces a este espacio".
- Owner Beta DELETE/PUT cross-tenant branch/service/customer/barber/settings alfa: 403, sin cambios.
- GET numérico `/app/alfa/branches/1/edit` desde beta: 403.
- POST `/app/beta/branches` con `tenant_id=1`: 200 pero registro persistido en tenant beta (id=2), no en alfa.
- Staff: audit GET 403, settings PUT 403, barber DELETE 403, branch POST 403.

## Pruebas automatizadas
- Focalizados phpunit (BD testing 3307 por defecto): `Authentication/Branch/Customer/Service/TenantResolution/TenantSettings/Barber*Audit*` => **59 passed, 350 assertions, 0 failed** (incluye 6 AuditLogTest existentes). Suite completa no ejecutada.
- `npm run typecheck` OK; `npm run build` OK (previos, sin cambio frontend).

## Defectos y correcciones
- No se corrigieron defectos funcionales en esta pasada; se eliminaron artefactos temporales accidentales (`value('name')])`). Hallazgo: script HTTP inicial dio 419 por manejo CSRF propio, no defecto app — se corrigió usando fetch CDP con token de sesión real.
- Carencia: no se agregaron pruebas nuevas de auditoría/RBAC HTTP más allá de existentes; cobertura suficiente para smoke pero no exhaustiva.

## Evidencias
- `docs/etapa-2/evidencias/entrega-2.9.5/owner-alfa|admin-alfa|staff-alfa|owner-beta|seguridad-http|crud/` con `result.json` y capturas PNG.

## Limitaciones / pendientes
- No se validó CRUD completo por cada rol en cada módulo (solo operaciones representativas y permisos clave).
- No se probaron todas las rutas DELETE desde UI; se probaron por HTTP directo cross-tenant/staff.
- No se ejecutó suite completa ni pruebas en 3310 integración. 11 pruebas de `EmailNormalizationMigrationRemediationTest` omitidas en contextos previos por BD temporal requerida (no ejecutadas aquí).
- Validaciones frontend (mensajes de campo en UI) y errores JS exhaustivos: parcialmente observados, no matriz completa por campo.
- Fase 1.1/Etapa 2 no cerradas. D-08/D-15/D-20: `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.