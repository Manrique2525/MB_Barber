# 22 - Remediación Bloque B: TZ/DST

## 1. Alcance
- **Bloque**: B — Zona horaria y DST (plan 17).
- **Autorización**: explícita del usuario para Bloque B, con protocolo obligatorio de respaldos.
- **Fuera de alcance**: Bloques C-I, Etapa 3.3, motor de confirmación, migraciones de esquema, restauración de datos QA, cambios a BD protegidas, cambios a `.env*`/`phpunit.xml`/`config/database.php`.
- **No modificado**: Bloque A (sin dependencia directa que requiera cambio).

## 2. Hallazgos del plan 17 atendidos
| Hallazgo | Estado | Evidencia |
|---|---|---|
| R3 Override TZ sucursal y herencia no probados por HTTP | Cubierto con pruebas HTTP | `AgendaStage32BlockBTzDstTest`: override NY, herencia tenant SD, respuesta `timezone` efectiva |
| R4 DST inexistente/ambigua cobertura HTTP/flujo completo | Cubierto en dominio; HTTP parcial por contrato actual | Dominio: inexistente/ambigua/rechazo/selección explícita. HTTP: time-off local con DST inexistente/ambigua rechazado, sin escritura. No existe endpoint HTTP de disponibilidad/booking que acepte datetime local con desambiguación DST; limitación documentada |
| R7 ISO día 1-7 y cruce medianoche | Cubierto parcialmente | ISO day verificado en disponibilidad (lunes aplica, domingo no). Cruce medianoche: permitido/rechazado por setting y generación post-medianoche con `allow_midnight_crossing=true`. DST en cruce medianoche no ejercitado por prueba específica (limitación) |

## 3. Diagnóstico técnico
- **TenantTimezoneResolver** ya implementaba `resolve()` (branch override -> tenant -> UTC), validación IANA, `toUtc()` con detección de hora inexistente y ambigua con selección explícita `allowAmbiguous+dst`, y `toLocal()`. Comportamiento base correcto en dominio.
- **AppointmentAvailabilityService** usa `timezoneResolver.resolve($tenant,$branch)` y calcula ventanas/intervalos en TZ efectiva; retorna `timezone`. Comportamiento consistente con D-AR-01/D-AR-11.
- **BarberTimeOffService** convierte `start_at_local/end_at_local` a UTC mediante resolver, pero atrapaba implícitamente solo validaciones propias; `InvalidArgumentException` por DST inválido/ambiguo podía escapar como error no controlado de validación. Se corrigió mapeo a `ValidationException` con mensaje claro.
- **Contrato HTTP DST**: `AvailabilityRequest` recibe `date` (Y-m-d) y no datetime local ambiguo; no hay parámetro `dst`. Time-off recibe `start_at_local/end_at_local` y `local_timezone`, sin parámetro de desambiguación. Según D-AR-01, hora ambigua requiere tratamiento explícito; el contrato actual rechaza ambiguas en entrada local de time-off, lo cual es seguro y conservador. No se inventó semántica nueva.

## 4. Comportamiento previo
- Dominio TZ/DST: pruebas existentes en `AgendaStage32Test` cubrían inexistente/ambigua/selección explícita.
- HTTP: no había pruebas de override/herencia TZ en disponibilidad ni de rechazo DST en time-off.
- Time-off con hora local inexistente/ambigua podía propagar `InvalidArgumentException` (500/no validación de formulario) en vez de error de validación controlado.

## 5. Correcciones implementadas
- `BarberTimeOffService::normalize()`: captura `InvalidArgumentException` del resolver/conversión y la convierte en `ValidationException` sobre `start_at_local` con mensaje del resolver (claro y seguro). No cambia semántica aprobada; mejora contrato HTTP.
- Sin cambios de esquema, sin migraciones, sin dependencias nuevas.

## 6. Archivos modificados
- `app/Services/Agenda/BarberTimeOffService.php` — mapeo DST/TZ inválido a validación.
- `tests/Feature/Agenda/AgendaStage32BlockBTzDstTest.php` — nueva suite Bloque B (15 pruebas, 38 assertions).
- `docs/etapa-3/agenda-reservaciones/21-protocolo-operativo-respaldos-y-pruebas.md` — protocolo operativo.
- `docs/etapa-3/agenda-reservaciones/22-remediacion-bloque-b-tz-dst.md` — este documento.
- `docs/etapa-3/README.md` — estado Bloque B/remediación.
- `docs/etapa-3/agenda-reservaciones/09-orden-de-implementacion.md` — estado real.

## 7. Matriz de pruebas
| # | Caso | Tipo | Resultado | Cubre |
|---|---|---|---|---|
| 1 | Tenant TZ válida, branch override NY | Unit | PASS | D-AR-01 override |
| 2 | Branch sin TZ hereda tenant | Unit | PASS | D-AR-01 herencia |
| 3 | Zona IANA inválida rechazada | Unit | PASS | Validación TZ |
| 4 | Local->UTC y UTC->local | Unit | PASS | Conversión |
| 5 | DST inexistente 2026-03-08 02:30 NY | Unit | PASS | D-AR-01 inexistente |
| 6 | DST ambigua sin selección 2026-11-01 01:30 NY | Unit | PASS | D-AR-01 ambigua |
| 7 | DST ambigua con selección explícita dst true/false | Unit | PASS | Desambiguación |
| 8 | Disponibilidad HTTP usa override branch NY, timezone efectiva en respuesta | HTTP/Feature | PASS | R3/D-AR-01 |
| 9 | Disponibilidad HTTP hereda tenant TZ cuando branch null | HTTP/Feature | PASS | R3/D-AR-01 |
| 10 | Disponibilidad respeta ISO day y TZ efectiva | HTTP/Feature | PASS | D-AR-11/R7 parcial |
| 11 | Dos tenants con TZ distintas sin fuga | HTTP/Feature | PASS | Aislamiento |
| 12 | Time-off local DST inexistente rechazado, sin escritura | HTTP/Feature | PASS | R4 seguro |
| 13 | Time-off local DST ambiguo sin selección rechazado, sin escritura | HTTP/Feature | PASS | R4 seguro |
| 14 | Cruce medianoche rechazado si setting false; aceptado si true | HTTP/Feature | PASS | R7/D-AR-11 |
| 15 | Disponibilidad genera slots post-medianoche con setting habilitado | HTTP/Feature | PASS | R7/D-AR-11 |

## 8. Resultados
| Comando | Fecha/hora | BD | Host:Puerto | Exit | Tests | Pass | Fail | Errors | Skip | Assertions | Duración |
|---|---|---|---|---|---:|---:|---:|---:|---:|---:|---:|
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockBTzDstTest` (inicial) | 2026-11-23 14:58:43 -06:00 | mb_barber_agenda32_test | 127.0.0.1:3311 | 1 | 15 | 14 | 1 | 0 | 0 | 37 | 11.682s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32BlockBTzDstTest` (corregido) | 2026-11-23 14:59:36 -06:00 | mb_barber_agenda32_test | 127.0.0.1:3311 | 0 | 15 | 15 | 0 | 0 | 0 | 38 | 15.271s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --filter AgendaStage32` | 2026-11-23 15:01:28 -06:00 | mb_barber_agenda32_test | 127.0.0.1:3311 | 0 | 45 | 45 | 0 | 0 | 0 | 147 | 21.439s |
| `php vendor/bin/phpunit -c phpunit.agenda32.xml --testsuite Feature --filter "Auth|Tenant|Branch|Barber|Service"` | 2026-11-23 15:01:56 -06:00 | mb_barber_agenda32_test | 127.0.0.1:3311 | 0 | 29 | 29 | 0 | 0 | 0 | 102 | 20.188s |
| `npm run typecheck` | 2026-11-23 (sesión) | N/A | N/A | 0 | - | - | - | - | - | - | - |
| `npm run build` | 2026-11-23 (sesión) | N/A | N/A | 0 | - | - | - | - | - | - | 1.06s |

**Incidente de ejecución**: la corrida combinada `--filter AgendaStage32` (que incluye HTTP/Feature con `RefreshDatabase`) contaminó el esquema y una ejecución intermedia produjo 33 errores por tablas faltantes/duplicadas. Se verificó conexión efectiva; la BD conservó 27 tablas/25 migraciones/conteos 0 tras recuperación del estado por ejecución de prueba. Se reejecutó la suite filtrada completa y regresión focalizada con PASS. Causa probable: interferencia de ejecución paralela previa/proceso externo sobre misma BD de QA; no se ejecutó DROP/CREATE.

## 9. Evidencia de respaldo previo
- **Archivo**: `C:\Users\desoft\Documents\MB Barber Backups\mb_barber_agenda32_test-pre-bloque-b-20261123-145256.sql`
- **Fecha/hora**: 2026-11-23 14:52:56 -06:00
- **BD**: `mb_barber_agenda32_test` | **Host:Puerto**: 127.0.0.1:3311 | **Contenedor**: `mb-barber-agenda31-validation` | **MySQL**: 8.4.13 | **Usuario**: root (credenciales no expuestas)
- **Tamaño**: 95308 bytes
- **SHA-256**: `3ED2A80C45AB083A243CE2A4CD9680739AD253A716DD5DEB7464E2B469E0964B`
- **Verificación**: existe, legible, contiene marcadores `CREATE DATABASE`/`Dump completed`; integridad estructural básica verificada sin restaurar.
- **Ubicación**: fuera del repositorio; no agregado a Git.

## 10. Base de datos utilizada
- `mb_barber_agenda32_test @ 127.0.0.1:3311`, contenedor `mb-barber-agenda31-validation`, MySQL 8.4.13.
- Estado final verificado: 27 tablas, 25 migraciones, conteos negocio 0, permisos 34.

## 11. Riesgos residuales
- **R4 parcial**: no hay contrato HTTP para datetime local ambiguo con selección `dst` en disponibilidad/booking/time-off; el sistema rechaza ambiguas en time-off local (seguro). Si se requiere aceptación explícita, necesita decisión de producto/contrato.
- **Cruce medianoche + DST**: no hay prueba específica de horario que cruza medianoche durante transición DST.
- **R7/R8/R9**: min notice/horizon/ISO edge cases HTTP no cubiertos completamente aquí (pertenecen a Bloques D/E o pendientes).
- **Ejecución PHPUnit en BD compartida**: riesgo de contaminación por concurrencia/procesos; se evidenció incidente intermedio. Reforzar aislamiento de ejecución.

## 12. Hallazgos pendientes
- R4 contrato HTTP desambiguación DST (decisión requerida si se quiere soportar).
- R5-R13 según plan 17.
- Bloque A sigue con observaciones, no aprobado.

## 13. Veredicto del Bloque B
**B. Implementado con observaciones.**

Se demostró override/herencia TZ, conversión UTC/local, rechazo DST inexistente/ambiguo, selección explícita ambigua en dominio, aislamiento por tenant, ISO day básico y cruce medianoche condicionado por setting. Falta contrato/prueba HTTP para desambiguación DST explícita en entradas locales donde aplique y casos DST+cruce medianoche. No se declara Etapa 3.2 aprobada.
