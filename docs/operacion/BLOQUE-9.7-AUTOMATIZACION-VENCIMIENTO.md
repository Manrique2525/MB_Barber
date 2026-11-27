# Bloque 9.7: automatización programada del vencimiento de puntos por lote

## Resultado

El Bloque 9.7 quedó implementado y publicado sin modificar la ruta de validación del comando manual `loyalty:expire-lots`. La automatización se ejecuta mediante un comando orquestador separado, registrado en el Scheduler de Laravel y ejecutado diariamente por el runner estándar `php artisan schedule:run`.

El módulo completo de lealtad no se declara terminado: D-05 continúa pendiente y deshabilitado, y no se introdujeron cambios en D-08.

## Alcance implementado

| Requisito | Implementación |
| --- | --- |
| Programación diaria | Registro en `bootstrap/app.php` mediante `withSchedule`. |
| Frecuencia configurable | `config/loyalty.php`. Expresión por defecto `0 0 * * *`. |
| Reutilización del comando manual | El orquestador invoca solo `loyalty:expire-lots {tenant}`. |
| Aislamiento multi-tenant | Enumeración central, filtro `is_active === true`, `TenantContext` por tenant y limpieza posterior. |
| Deduplicación | `public_id` único por ejecución y deduplicación en la fuente de tenants. |
| Idempotencia | Heredada del comando manual mediante `expiry:<public_id>:<businessDate>`. |
| Concurrencia | `withoutOverlapping` con TTL configurable. |
| Bloqueo distribuido | `onOneServer` deshabilitado por defecto y habilitable por configuración. |
| Observabilidad | Evento `loyalty_lots.scheduled_expiry` con resumen global y resultados por tenant. |
| Sin ruta HTTP | El orquestador solo existe como comando de consola. |
| Sin nuevas dependencias | No se agregaron paquetes ni Redis. |
| Sin cambios persistentes | No se ejecutaron migraciones ni pruebas sobre bases protegidas. |

## Arquitectura

### Comando orquestador

`loyalty:expire-lots:scheduled` realiza este flujo:

1. Genera o recibe `run_id` y registra inicio, fin y duración.
2. Valida opcionalmente `--date` con `Y-m-d`.
3. Obtiene los tenants de `LoyaltyExpiryTenantSource`.
4. Omite tenants inactivos, sin `public_id` y duplicados.
5. Aplica `TenantContext::setTenant()` para cada tenant.
6. Invoca `loyalty:expire-lots` mediante `LoyaltyExpiryCommandInvoker`.
7. Interpreta el resumen impreso por el comando manual.
8. Limpia el contexto después de cada tenant y restaura el contexto previo al finalizar.
9. Registra el resumen global y devuelve `SUCCESS` solo cuando no hay fallos.

Opciones:

| Opción | Uso |
| --- | --- |
| `--date=` | Fecha comercial `Y-m-d`; si se omite, cada tenant resuelve la suya. |
| `--dry-run` | Simula sin escrituras ni movimientos. |
| `--run-id=` | Correlaciona logs de una ejecución. |
| `--limit=` | Limita tenants procesados en la ejecución. |

### Scheduler

`App\Console\Scheduling\LoyaltyExpirySchedule::register()` registra una única tarea:

```text
0 0 * * * php artisan loyalty:expire-lots:scheduled
```

La tarea usa:

- `cron` desde `LOYALTY_EXPIRY_CRON`.
- `timezone` desde `LOYALTY_EXPIRY_SCHEDULER_TIMEZONE` o, si está vacío, `config('app.timezone')`.
- `withoutOverlapping` con TTL desde `LOYALTY_EXPIRY_OVERLAP_TTL`.
- `onOneServer` solo cuando `LOYALTY_EXPIRY_ON_ONE_SERVER` está habilitado.

`php artisan schedule:list` verifica la tarea registrada.

### Fuentes e invocador

- `DatabaseLoyaltyExpiryTenantSource`: enumera tenants por lotes con `chunkById`, omite `public_id` vacíos y deduplica.
- `ArtisanLoyaltyExpiryCommandInvoker`: llama al comando manual con `Artisan::call` y captura `BufferedOutput`.
- Las interfaces permiten sustituir ambos componentes en pruebas sin base de datos.

## Configuración

| Variable | Default | Descripción |
| --- | --- | --- |
| `LOYALTY_EXPIRY_SCHEDULER_ENABLED` | `true` | Habilita o deshabilita el registro de la tarea. |
| `LOYALTY_EXPIRY_CRON` | `0 0 * * *` | Expresión cron diaria. |
| `LOYALTY_EXPIRY_SCHEDULER_TIMEZONE` | vacío | Zona horaria de la tarea; vacío usa `app.timezone`. |
| `LOYALTY_EXPIRY_OVERLAP_TTL` | `120` | Minutos de expiración del bloqueo anti-solapamiento. |
| `LOYALTY_EXPIRY_ON_ONE_SERVER` | `false` | Activa `onOneServer`; requiere caché compartida. |
| `LOYALTY_EXPIRY_CHUNK_SIZE` | `100` | Tamaño de lote para enumerar tenants. |
| `LOYALTY_EXPIRY_TENANT_LIMIT` | `0` | Límite global; `0` significa sin límite. |
| `LOYALTY_EXPIRY_LOG_CHANNEL` | vacío | Canal de log; vacío usa el canal por defecto. |
| `SCHEDULE_CACHE_STORE` / `SCHEDULE_CACHE_DRIVER` | vacío | Store de caché para mutex del Scheduler. |

No se fijó una zona horaria comercial arbitraria. Tampoco se habilitó el bloqueo distribuido por defecto porque no hay evidencia de un store compartido confirmado.

## Ejecución operativa

El repositorio no instala cron; el servidor debe ejecutar el runner estándar de Laravel, por ejemplo:

```text
* * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

Comandos útiles:

```bash
php artisan schedule:list
php artisan loyalty:expire-lots:scheduled --dry-run --run-id=smoke-97
php artisan loyalty:expire-lots:scheduled --date=2027-02-01
```

El comando manual original permanece disponible para ejecuciones puntuales:

```bash
php artisan loyalty:expire-lots tenant-public-id --date=2027-02-01
php artisan loyalty:expire-lots tenant-public-id --dry-run
```

## Concurrencia e idempotencia

- `withoutOverlapping` evita ejecuciones solapadas del orquestador y libera el bloqueo por TTL.
- La fuente deduplica `public_id`; el orquestador vuelve a deduplicar por `public_id` normalizado.
- El comando manual ya aplica idempotencia por fecha comercial y tenant, por lo que una segunda ejecución con la misma fecha omite lo ya vencido.
- `onOneServer` es opcional. Si se activa sin caché compartida, varios servidores pueden ejecutar la tarea; por eso el default es `false`.

## Observabilidad

El orquestador registra `loyalty_lots.scheduled_expiry` con:

- `run_id`, `origen`, `estado`, `inicio`, `fin`, `duracion_ms`.
- `simulacion`, `fecha_comercial`.
- `tenants_evaluados`, `tenants_procesados`, `tenants_fallidos`.
- `lotes_vencidos`, `lotes_omitidos`, `errores`.
- `resultados` por tenant y `fallos` con motivo.

Los mensajes de excepción se normalizan y redactan antes de registrarse. No se registran secretos ni datos personales innecesarios. La auditoría persistente sigue siendo responsabilidad del comando manual mediante `AuditLogger`; el orquestador no la duplica.

## Archivos del bloque

Creados:

- `app/Console/Commands/ExpireLoyaltyLotsScheduled.php`
- `app/Console/Scheduling/LoyaltyExpirySchedule.php`
- `app/Support/Loyalty/ArtisanLoyaltyExpiryCommandInvoker.php`
- `app/Support/Loyalty/DatabaseLoyaltyExpiryTenantSource.php`
- `app/Support/Loyalty/LoyaltyExpiryCommandInvoker.php`
- `app/Support/Loyalty/LoyaltyExpiryTenantSource.php`
- `config/loyalty.php`
- `tests/Unit/Loyalty/ExpireLoyaltyLotsScheduledCommandTest.php`
- `tests/Unit/Loyalty/LoyaltyExpiryScheduleTest.php`

Modificados:

- `app/Providers/AppServiceProvider.php`
- `bootstrap/app.php`
- `config/cache.php`

## Pruebas y validaciones

| Validación | Resultado |
| --- | --- |
| Pruebas nuevas del orquestador y Scheduler | `11/11`, `266` aserciones |
| Pruebas focalizadas previas de expiración, reconciliación y comando manual | `33/33`, `103` aserciones |
| Ejecución conjunta final de pruebas focalizadas | `44/44`, `369` aserciones |
| `php -l` sobre 12 archivos PHP modificados o nuevos | Sin errores de sintaxis |
| Pint focalizado | Correcto |
| `git diff --check` | Correcto, salida vacía |
| `php artisan schedule:list` | Muestra `0 0 * * * php artisan loyalty:expire-lots:scheduled` |
| `php artisan list --raw` | Muestra `loyalty:expire-lots` y `loyalty:expire-lots:scheduled` |
| Suite completa | No ejecutada, según restricción |
| Pruebas paralelas | No ejecutadas |
| Migraciones sobre bases persistentes | No ejecutadas |
| Bases protegidas | No utilizadas |
| Typecheck TypeScript | No aplicable; no se modificaron archivos TypeScript |

Las pruebas nuevas cubren procesamiento tenant por tenant, omisión de inactivos, deduplicación, error aislado, resumen global, ejecución repetida con la misma fecha, limpieza y restauración de `TenantContext`, frecuencia configurable, bloqueo anti-solapamiento, bloqueo distribuido config-driven, deshabilitación de la tarea y ausencia de ruta HTTP.

## Seguridad y confidencialidad

- No se agregaron secretos, credenciales, claves ni datos personales reales.
- No se imprimieron valores sensibles en consola.
- No se modificaron `.env`, XML de pruebas alternativas, SQL ni configuraciones de base de datos.
- No se agregaron dependencias.
- No se habilitaron paneles administrativos ni rutas HTTP nuevas.

## Publicación en GitHub

| Concepto | Valor |
| --- | --- |
| Repositorio | `https://github.com/Manrique2525/MB_Barber.git` |
| Rama | `master` |
| Commit documental del informe de publicación inicial | `36a0595` |
| Commit funcional del Bloque 9.7 | `8dd4cf4` |
| Hash publicado y verificado | `8dd4cf47d9c60f54d80d16de5f20fca725674cf0` |
| Push | Normal: `git push origin master` |
| Force push | No |
| Reescritura de historial | No |
| Hash local vs remoto | Iguales |
| Staging | Explícito, archivo por archivo |
| `git add .` / `git add -A` | No usados |

El informe de la publicación inicial se incorporó en un commit documental separado. El commit funcional se publicó antes de generar este informe. Este documento se publica posteriormente como documentación adicional, fuera del commit funcional.

## Pendientes y límites documentados

- D-05 continúa pendiente y deshabilitado.
- El módulo completo de lealtad no se declara terminado.
- No se agregó D-08 ni se cambió D-08 existente.
- La automatización requiere que el entorno de producción ejecute `php artisan schedule:run`.
- La exclusión distribuida solo debe habilitarse con un store de caché compartido y verificado.
- No se ejecutó la suite completa ni pruebas paralelas por restricción explícita.
- No se usaron bases de datos desechables ni protegidas en este bloque.
