# 36 — Remediación F-12: zona horaria efectiva en endpoint HTTP

## A. Identificación
- **Fecha**: 24 de noviembre de 2026.
- **Hallazgo F-12**: posible uso incorrecto de la zona horaria efectiva en el endpoint HTTP de disponibilidad.
- **Decisions aplicables**: D-AR-01 (TZ IANA por tenant/sucursal, herencia y UTC) y D-AR-11 (día ISO, horarios locales en TZ efectiva). No se modificaron.
- **Resultado**: no se confirmó defecto funcional en el endpoint JSON de disponibilidad.
- **Veredicto**: **DIAGNÓSTICO DESCARTADO CON EVIDENCIA**.

## B. Contrato HTTP encontrado
- Ruta real: `GET /app/{tenantSlug}/availability/slots`, nombre `app.availability.show`, definida en `routes/web.php:105`.
- Middleware: grupo `app/{tenantSlug}` con middleware `tenant` (`routes/web.php:61-63`); `ResolveTenant` resuelve el tenant por slug, valida membresía activa y vincula el `TenantContext`.
- Controlador: `App\Http\Controllers\App\AvailabilityController::show()` (`app/Http/Controllers/App/AvailabilityController.php:40-50`).
- Request: `App\Http\Requests\App\Availability\AvailabilityRequest`.
  - Parámetros: `branch_public_id` requerido, `barber_public_id` opcional, `date` con `date_format:Y-m-d`, `service_ids` array no vacío de enteros.
  - No existe parámetro de zona horaria ni de desambiguación DST en este endpoint; no se inventó ninguno.
- Autorización: permisos `appointments.view`, `appointments.view_all_barbers` o `appointments.view_own`; `view_own` se limita al barbero vinculado.
- Sucursal: se resuelve con `Branch::query()->where('public_id', ...)->firstOrFail()` bajo el scope tenant; una sucursal ajena produce 404.
- Servicio: `AppointmentAvailabilityService::availabilityForBranch()` resuelve la TZ con `TenantTimezoneResolver::resolve($tenant, $branch)` y devuelve `timezone` en el JSON.
- Contrato de respuesta observado y conservado:
  - `date`, `timezone`, `branch`, `settings`, `service_summary`, `barbers`.
  - Cada slot expone `start_at_utc`, `end_at_utc`, `occupied_start_at_utc`, `occupied_end_at_utc`, `start_local`, `end_local`.
- La vista Inertia `/availability` expone `timezone` como TZ base del tenant y la UI muestra por separado `result.timezone` como TZ efectiva devuelta por el endpoint; no se modificó esa distinción.

## C. Causa raíz
- No se identificó una causa raíz de defecto en el endpoint JSON.
- El controlador pasa la sucursal al servicio, el servicio pasa tenant y sucursal al resolver, y el resolver aplica `branch.timezone ?: tenant.timezone ?: 'UTC'` con validación IANA.
- La aparente ambigüedad se originó en evidencia documental histórica que señalaba falta de pruebas HTTP, no en un comportamiento HTTP incorrecto observable.
- No se aplicó corrección funcional porque habría sido innecesaria y habría excedido el alcance de F-12.

## D. Archivos modificados
- Creado: `tests/Feature/Agenda/AgendaStage32F12TimezoneHttpTest.php`.
- Creado: `docs/etapa-3/agenda-reservaciones/36-remediacion-f12-zona-horaria-http.md`.
- Actualizado: `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md`, solo en apartados afectados por F-12.
- No modificados: controlador, request, rutas, resolver, modelos, migraciones, configuración, F-01, F-11 ni documentos 32, 34 o 35.
- Verificación sintáctica: `php -l tests/Feature/Agenda/AgendaStage32F12TimezoneHttpTest.php` → **No syntax errors detected**.

## E. Pruebas HTTP creadas y resultados
Todas atraviesan `GET /app/{tenantSlug}/availability/slots` con `actingAsTenant()` y middleware real.

| Prueba | Caso | Resultado |
|---|---|---|
| `test_branch_timezone_override_is_used_by_endpoint_and_response` | Sobrescritura NY sobre tenant Mexico City; `timezone`, `start_local` y UTC | PASS |
| `test_endpoint_inherits_tenant_timezone_when_branch_has_no_override` | Herencia Mexico City; 09:00 local = 15:00Z | PASS |
| `test_endpoint_falls_back_to_utc_when_tenant_uses_default_and_branch_has_no_override` | Tenant con default UTC y sucursal sin override; 09:00 local = 09:00Z | PASS |
| `test_endpoint_ignores_server_php_timezone_configuration` | `date_default_timezone_set('Pacific/Kiritimati')` y `app.timezone` alterados; respuesta permanece NY | PASS |
| `test_endpoint_does_not_apply_the_timezone_offset_twice_across_utc_day_boundary` | 23:00 local NY = 04:00Z del día siguiente | PASS |
| `test_endpoint_rejects_branch_from_another_tenant` | Sucursal ajena al tenant de la ruta | PASS — 404 |
| `test_endpoint_rejects_invalid_date_parameter_without_changing_contract` | `date=23-11-2026` | PASS — 422 con error en `date` |
| `test_endpoint_keeps_timezone_isolation_between_tenants` | NY vs Bogotá, mismo instante UTC derivado de zonas distintas | PASS |

Comandos y resultados:
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F12TimezoneHttpTest` → **OK, 8 tests, 34 assertions, 8.904 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockBTzDstTest` → **OK, 15 tests, 38 assertions, 8.778 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32HttpTest` → **OK, 22 tests, 90 assertions, 15.148 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockEMinNoticeHorizonTest` → **OK, 9 tests, 24 assertions, 8.546 s**.
- `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32F11TimeOffBranchScopeTest` → **OK, 3 tests, 16 assertions, 6.022 s**.
- `npm run typecheck` → **OK**.

## F. Evidencia de sobrescritura, herencia y UTC
- Sobrescritura: tenant `America/Mexico_City`, sucursal `America/New_York`; respuesta `timezone = America/New_York`, slot `09:00-09:30` local, `14:00Z-14:30Z`.
- Herencia: tenant `America/Mexico_City`, sucursal sin TZ; respuesta `timezone = America/Mexico_City`, slot `09:00` local, `15:00Z`.
- UTC: tenant con default de BD `UTC`, sucursal sin TZ; respuesta `timezone = UTC`, slot `09:00` local, `09:00Z`.
- Servidor: con PHP y `app.timezone` en `Pacific/Kiritimati`, la respuesta conservó `America/New_York` y `14:00Z`.
- Doble desplazamiento: `23:00` local NY produjo `2026-11-24T04:00:00+00:00`, sin desfase adicional.

## G. Evidencia de aislamiento entre tenants
- Sucursal de tenant B enviada en la ruta de tenant A: **404**, sin exponer disponibilidad.
- Tenant A con sucursal NY y tenant B con TZ Bogotá: respuestas `America/New_York` y `America/Bogota`, respectivamente; ambas con `09:00` local equivalente a `14:00Z`, sin filtración de configuración entre tenants.
- `view_own`, permisos y scope tenant permanecen gobernados por el middleware y el controlador existentes.

## H. Respaldo, SHA-256 y entorno QA
- Protocolo aplicado: [21](21-protocolo-operativo-respaldos-y-pruebas.md).
- BD: `mb_barber_agenda32_test`, entorno `testing`, usuario identificador `root`, sin credenciales registradas.
- Host/puerto: `127.0.0.1:3311`; MySQL real `8.4.13`, host interno `c9fe26f0bd11`, puerto interno `3306`.
- Contenedor: `mb-barber-agenda31-validation`, imagen `mysql:8.4.13`, estado `healthy`, mapeo `127.0.0.1:3311->3306/tcp`.
- Bases visibles: `information_schema`, `mb_barber_agenda31_validation`, `mb_barber_agenda32_test`, `mysql`, `performance_schema`, `sys`; ninguna base protegida.
- Tablas: `27`; migraciones: `25`.
- Verificación Laravel: `{"db":"mb_barber_agenda32_test","host":"127.0.0.1","port":"3311","user":"root","version":"8.4.13"}`.
- Respaldo previo: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-f12-20261124-100630.sql`.
- Fecha/hora del archivo: `2026-11-24 10:06:42`.
- Tamaño: `47578` bytes.
- SHA-256: `CC93CC6F3C737B00ADD910ED479AD94FBA305F7376A1C5F0B6364B42D72635C2`.
- Marcadores verificados sin restaurar: `CREATE DATABASE` = sí, `USE mb_barber_agenda32_test` = sí, `Dump completed` = sí.
- No se sobrescribió ningún respaldo; no se crearon ni eliminaron bases; no se ejecutaron `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`.
- No se detectó PHPUnit concurrente antes de la ejecución secuencial.

## I. Riesgos y pendientes
- `tenants.timezone` es NOT NULL con default `UTC`; no existe caso de ausencia real de configuración de tenant. El fallback UTC se verifica con el valor default de BD.
- `branches.timezone` es nullable y validado por `BranchRequest` con regla `timezone:all`. Una corrupción directa de BD con IANA inválido haría que `TenantTimezoneResolver` lanzara `InvalidArgumentException`; no se cambió el código HTTP de error porque no hay decisión autorizada ni evidencia de que el contrato deba cambiar.
- Quedan fuera de F-12, sin cambios: desambiguación DST HTTP, persistencia de snapshots en citas (3.3), corrida final consolidada, aceptación formal y Etapa 3.3.
- No se realizaron commit, push ni deploy.

## J. Dictamen
- **F-12: DIAGNÓSTICO DESCARTADO CON EVIDENCIA.**
- El endpoint HTTP real utiliza la zona horaria efectiva por sucursal, hereda del tenant, usa UTC por default, expone la TZ efectiva en `timezone`, interpreta la fecha local en esa zona y conserva los instantes UTC sin doble desplazamiento. Las pruebas HTTP nuevas y las regresiones focalizadas pasaron sin modificaciones funcionales.
