# Fase 0.6.2 — Impacto arquitectónico

Nota posterior: el 25/11/2026 el propietario aprobó expresamente D-10, D-11 y D-12 como paquete con registro individual; las referencias a 14 decisiones pendientes conservan el estado histórico del cierre del 18/11/2026. El registro formal está en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`.

## 1. D-01 — Impacto de la URL por slug

### Decisiones registradas

- Rutas `/app/{tenantSlug}` y `/b/{tenantSlug}` en el MVP.
- `tenant_id` es la identidad interna permanente.
- `public_id` es un identificador público estable.
- El slug es editable, único globalmente y no se usa como FK.
- La unicidad global se garantiza en persistencia.
- Existe una lista centralizada de slugs reservados.
- Se conserva historial de alias y no se reasignan mientras deban conservarse.
- La resolución usa slug actual, luego alias, y redirige con 302.
- 301 solo se considera con cambio definitivo y política de conservación.
- El middleware resuelve el tenant antes del recurso.
- La sesión autenticada se vincula al tenant en el servidor.
- Se prueban aislamientos entre tenants.
- La sucursal usa `public_id` y se valida contra el tenant.
- Subdominios/dominios quedan fuera del MVP.

### Consecuencias arquitectónicas

1. **Resolución temprana.** El middleware de tenant se ejecuta antes del binding de recursos y de cualquier consulta tenant-aware.
2. **Contexto inmutable.** `TenantContext` incluye tenant, membership, actor, sucursal activa y permisos. Ninguna capa inferior lee `tenant_id` directamente del request.
3. **Identidad dual.** `tenant_id` es la FK interna; `public_id` es la exposición externa; el slug es un alias de URL.
4. **Registro central de slugs.** Para garantizar unicidad global entre slug actual y alias, la fuente de verdad es una tabla `tenant_slugs` o equivalente. Un `UNIQUE` separado en `tenants` y otro en la tabla de alias no impide duplicados entre ambas.
5. **Slug actual y alias.** `tenant_slugs` contiene `slug` único global, `tenant_id`, estado `current`/`alias`, `retired_at` y timestamps. `tenants.slug` puede ser una denormalización de lectura.
6. **Slugs reservados.** La lista centralizada mínima es `app`, `platform`, `api`, `admin`, `www`, `login`, `register`, `auth`, `assets`, `storage`, `support`, `billing`, `system`, `health`, `status`. Se aplica a creación, cambio y alias.
7. **Redirección.** Si el slug es actual, se sirve la ruta. Si es alias, se resuelve el tenant y se redirige a la ruta canónica con 302. Si no existe, 404. Se preservan path y query cuando sea seguro.
8. **Alias retenido.** Un alias no puede asignarse a otro tenant mientras se conserve. La duración de la retención se define en implementación; no se aplica 301 automáticamente.
9. **Sesión vinculada.** La sesión de servidor guarda usuario, tenant, membership, sucursal y permisos. En cada solicitud se revalidan usuario, tenant de sesión, tenant de ruta, pertenencia, vigencia y permisos.
10. **Cambio de URL.** Si el tenant de la ruta no coincide con el de la sesión, se rechaza o se exige selección explícita. No hay cambio silencioso de contexto.
11. **Cookie.** `Secure` en HTTPS, `HttpOnly` y `SameSite` según el flujo. La cookie no sustituye la pertenencia al tenant.
12. **Sucursal.** Se identifica por `public_id`, se valida contra el tenant y no usa el nombre comercial como clave.
13. **Evolución a host.** El resolver separa “resolver por ruta” de “resolver por host” para incorporar dominios sin reescribir controladores.
14. **Aislamiento.** Cada endpoint prueba Tenant A contra Tenant B, incluyendo sesión, slug, recurso y sucursal.

### Entidades y módulos afectados

- `tenants` (`id`, `public_id`, slug denormalizado opcional).
- `tenant_slugs` (registro central de slug actual y alias; conceptual).
- `tenant_memberships`, sesiones y contexto.
- `branches` con `public_id`.
- Rutas, middleware, autenticación, reserva pública, binding y pruebas.

### Ambigüedades

Ninguna pendiente de producto. Quedan requisitos de implementación y la redacción del ADR.

---

## 2. D-02 — Mecanismo de exclusión de holds y reservaciones

> **Estado:** APROBADA CON CONDICIONES. El mecanismo es coherente; no se detectó un fallo fatal. Las condiciones restantes están delimitadas en la sección 2.9.

### 2.1 Objetivo

Impedir que dos holds vigentes o una reservación confirmada y un hold se solapen para el mismo barbero, incluso con solicitudes simultáneas, sin depender exclusivamente de un job de expiración.

### 2.2 Definiciones

- **Intervalo de bloqueo:** `[blocking_start_at, blocking_end_at)` en UTC, incluyendo buffers del servicio.
- **Estados que bloquean:** hold vigente (`pending` con `hold_expires_at > ahora`), `confirmed`, `waiting` con barbero e `in_service`.
- **Estados que no bloquean:** `cancelled`, `expired`, `no_show`, `completed` una vez liberado y `pending` con `hold_expires_at <= ahora`.
- **Fecha de negocio:** `business_date` calculada en la zona horaria de la sucursal.
- **Fechas cubiertas:** todas las fechas de negocio que toca el intervalo. Si termina exactamente a medianoche, no se incluye el día siguiente porque el intervalo es semiabierto.
- **Zona horaria:** la de la barbería/sucursal. No se usa la del servidor.
- **Token de hold:** secreto opaco entregado al cliente; solo se almacena su hash.

### 2.3 Por qué un lock por barbero/día no basta por sí solo

Un lock por `(tenant, barber, business_date)` serializa a los escritores, pero solo es suficiente si se cumplen todas estas condiciones:

1. Todos los writers que introducen o mueven ocupación adquieren el mismo lock.
2. Se bloquean todas las fechas que toca el intervalo, no solo la fecha de inicio.
3. La fila de lock existe o se crea de forma segura antes de bloquear.
4. La consulta de solapamiento es una lectura actual, no una lectura de snapshot vieja.
5. Ningún proceso escribe `appointments`/`appointment_items` por fuera del flujo.
6. Las filas de `barber_day_locks` no se borran.
7. El orden de adquisición es determinista.

Si falta cualquiera de estas condiciones, el lock no garantiza exclusión. Por eso se documenta el protocolo completo.

### 2.4 Mecanismo definitivo

#### A. Transacción y fechas operativas

1. Abrir transacción.
2. Calcular `blocking_start_at` y `blocking_end_at` en UTC.
3. Convertir a la zona horaria de la sucursal para obtener las fechas de negocio.
4. Incluir todas las fechas que toca el intervalo semiabierto.
5. Ordenar las fechas ascendentes; si hay varios barberos, ordenar por `barber_id` y luego por fecha.

#### B. Crear y bloquear el mutex

Para cada `(barber_id, business_date)` en orden determinista:

```sql
INSERT INTO barber_day_locks (tenant_id, barber_id, business_date)
VALUES (:tenant_id, :barber_id, :business_date)
ON DUPLICATE KEY UPDATE id = id;
```

```sql
SELECT id
FROM barber_day_locks
WHERE tenant_id = :tenant_id
  AND barber_id = :barber_id
  AND business_date = :business_date
FOR UPDATE;
```

No se hace un `SELECT ... IN (...)` desordenado como única defensa. El `INSERT` previo asegura que la fila exista; el `SELECT ... FOR UPDATE` la bloquea en el orden acordado.

#### C. Lectura actual de solapamiento

Dentro de la misma transacción, después de adquirir los locks:

```sql
SELECT 1
FROM appointment_items ai
JOIN appointments a
  ON a.tenant_id = ai.tenant_id
 AND a.id = ai.appointment_id
WHERE ai.tenant_id = :tenant_id
  AND ai.barber_id = :barber_id
  AND a.status IN ('pending', 'confirmed', 'waiting', 'in_service')
  AND (a.hold_expires_at IS NULL OR a.hold_expires_at > UTC_TIMESTAMP(6))
  AND ai.blocking_start_at < :new_end
  AND ai.blocking_end_at > :new_start
  AND (:exclude_appointment_id IS NULL OR a.id <> :exclude_appointment_id)
FOR UPDATE;
```

Si devuelve una fila, se rechaza con `409 Conflict`. Si no, se inserta o confirma.

#### D. Decisión de aislamiento

**Mecanismo definitivo:** `REPEATABLE READ` —el aislamiento por defecto de InnoDB— con lecturas locking (`SELECT ... FOR UPDATE`).

Justificación:

- En `REPEATABLE READ`, una lectura normal usa un snapshot consistente y podría no ver una escritura confirmada después de esperar un lock.
- Una lectura locking es una **lectura actual**: ve la última versión confirmada y adquiere locks.
- La consulta de solapamiento usa `FOR UPDATE`; por tanto, no se requiere cambiar a `READ COMMITTED`.
- `READ COMMITTED` puede reducir gap locks y ser una optimización futura, pero no es obligatorio.
- Si se adopta `READ COMMITTED`, debe aprobarse y probarse; no forma parte de esta decisión.

Los gap locks de `REPEATABLE READ` pueden ser más amplios, pero el mutex por barbero/día y el orden determinista los hacen aceptables. Se requiere índice adecuado para `appointment_items` (`tenant_id`, `barber_id`, `blocking_start_at`, `blocking_end_at`).

#### E. Confirmación de un hold

1. Abrir transacción.
2. Bloquear las fechas del hold.
3. Bloquear la cita con `SELECT ... FOR UPDATE`.
4. Verificar tenant, estado `pending`, `hold_expires_at > UTC_TIMESTAMP(6)` y propietario.
5. Verificar que el hold no fue reemplazado o cancelado.
6. Revalidar solapamiento excluyendo la propia cita.
7. Cambiar a `confirmed` y limpiar `hold_expires_at`.
8. Confirmar la transacción.

Si el hold venció, se rechaza con `410 Gone` y se marca como expirado de forma idempotente.

#### F. Liberación y expiración sin depender solo del job

- **Expiración lógica:** cualquier lectura, creación o confirmación considera no bloqueante un hold con `hold_expires_at <= UTC_TIMESTAMP(6)`.
- **Expiración física:** un job idempotente actualiza holds vencidos a `expired`; no es la única defensa.
- **Liberación:** `UPDATE ... WHERE id = :id AND status = 'pending'`; si afecta 0 filas, es no-op idempotente.
- **Confirmación:** nunca confirma un hold vencido, aunque el job no haya corrido.
- **Disponibilidad de lectura:** puede usar snapshot y ser aproximada; el writer revalida y devuelve `409` si el slot ya no está libre.

#### G. Propietario del hold

- Invitados: token opaco de al menos 256 bits, generado con CSPRNG.
- Se guarda solo el hash; nunca el token en claro.
- Comparación en tiempo constante.
- El token no se escribe en logs.
- Usuarios autenticados: además se valida sesión, tenant y usuario.
- El `public_id` o el ID interno de la cita no autorizan por sí solos.

#### H. Antiabuso

Valores iniciales configurables:

- 2 holds activos por cliente.
- 2 holds activos por sesión.
- 10 holds por IP en 15 minutos.
- 20 holds por IP en 24 horas.

Reglas:

- No son constantes inmutables.
- Distintas personas pueden compartir IP.
- No se bloquean redes completas de forma indiscriminada.
- Los contadores expiran.
- Se aplica limitación progresiva y respuestas controladas.
- El propietario puede ajustar los límites.

#### I. Reprogramación atómica

1. Calcular fechas antiguas y nuevas.
2. Unir y ordenar todas las fechas.
3. Bloquear el conjunto completo en orden determinista.
4. Revalidar el nuevo horario.
5. Actualizar la cita y sus ítems.
6. Confirmar la transacción.
7. Si el nuevo horario no está disponible, revertir: la reservación anterior queda intacta.

No se libera la reservación anterior antes de asegurar la nueva.

#### J. Walk-ins

- Con barbero asignado: mismos controles de disponibilidad y exclusión.
- Sin hold temporal: se registran como confirmados mediante operación atómica.
- Sin barbero ni bloqueo: no reservan tiempo de barbero ni bloquean disponibilidad.
- La nulabilidad de barbero/bloqueo se rige por D-16: permitida solo con estado válido y sin mutex artificial.

#### K. Capacidad de sucursal

- El modelo actual solo representa capacidad de barbero.
- El MVP solo habilita servicios que consumen tiempo de barbero.
- Si el servicio requiere un recurso compartido, no se habilita hasta que exista un modelo aprobado de recursos y su integración en la exclusión.
- No se inventan entidades de recursos en esta fase.

#### L. Reintentos y deadlocks

- Reintentar solo ante deadlock de InnoDB (`1213`), no ante cualquier error.
- Máximo 3 intentos.
- Backoff exponencial corto con jitter.
- Ante lock wait timeout (`1205`), devolver conflicto o error retryable controlado.
- Registrar telemetría de deadlocks y conflictos.
- No reintentar indefinidamente ni duplicar la operación.

### 2.5 Idempotencia

- Crear hold: `idempotency_key` por tenant/scope.
- Confirmar: `idempotency_key` + transición condicional.
- Cancelar/expirar: actualización condicional; repetir no genera efecto nuevo.
- Reintentos del job: no duplican estados ni movimientos.

### 2.6 Pruebas obligatorias

1. Dos solicitudes simultáneas al mismo barbero/horario: una gana, la otra recibe conflicto.
2. Hold vencido no bloquea; el mismo horario puede reservarse.
3. Confirmar hold vencido falla aunque el job no haya corrido.
4. Confirmar hold vigente funciona una sola vez.
5. Confirmar después de que otro ocupó el slot falla.
6. Cancelar libera el horario.
7. Expirar dos veces es idempotente.
8. Servicio que cruza medianoche bloquea ambas fechas.
9. Reprogramación bloquea fecha vieja y nueva en orden consistente.
10. Reprogramación fallida deja intacta la reservación anterior.
11. Walk-in con barbero respeta la exclusión.
12. Token de otro hold o de otro tenant no confirma.
13. Token en texto plano no se almacena ni se registra.
14. Lock multi-barbero no produce deadlock por orden inconsistente.
15. Límites antiabuso por cliente, sesión e IP se aplican y expiran.
16. Zona horaria de la barbería se usa para calcular fechas operativas.
17. `410`, `409`, `403` y `422` se devuelven en los casos definidos.
18. Lecturas de disponibilidad no bloqueantes no se usan para confirmar el write.

### 2.7 Limitaciones

- El lock es un **mutex de aplicación**, no una restricción de rango de MySQL.
- MySQL no tiene exclusion constraints por rango; no se promete una unique que impida solapamientos.
- El mecanismo falla si algún writer no respeta los locks.
- Si se elimina una fila de `barber_day_locks`, se rompe la garantía.
- Si se usa una lectura no locking en `REPEATABLE READ`, se puede leer un snapshot viejo.
- La capacidad de recursos compartidos no está cubierta por el modelo actual.
- Si el rendimiento exige otra estrategia, se evaluará una tabla de slots precalculados; no se adopta en el MVP.

### 2.8 Contradicciones detectadas

- `07` recomendaba hold solo si había depósito/confirmación; el propietario ahora aprueba hold sin depósito. La nueva condición prevalece; el documento anterior no se modifica.
- `08` no declara nulabilidad de `appointment_items.barber_id` y bloqueo; D-16 la resolvió con condiciones y sin mutex artificial para walk-ins sin barbero.
- `07` y `08` no describen el mecanismo completo de exclusión; esta fase lo documenta.
- La recomendación anterior de 301 por 90 días queda modificada por la decisión de usar 302 inicialmente.

### 2.9 Condiciones técnicas restantes

1. Definir el campo o estructura para `hold_token_hash`.
2. Definir el alcance de capacidad de recursos compartidos o mantenerlos fuera del MVP.
3. Asegurar la creación previa y la no eliminación de `barber_day_locks`.
4. Definir política de reintentos, backoff, jitter y telemetría.
5. Ejecutar las pruebas de concurrencia.
6. D-16 resuelta: nulabilidad y walk-ins sin barbero definidos; no se altera el protocolo de D-02.
7. Redactar el ADR definitivo cuando se autorice.

---

## 3. D-07 — Impacto de la tarjeta única

### Decisiones registradas

- Una tarjeta por cliente y barbería.
- Varias cuentas independientes por programa.
- QR opaco.
- Ledger inmutable.
- Canjes atómicos e idempotentes.

### Consecuencias

- `loyalty_cards` única por `(tenant_id, customer_id)`.
- `loyalty_accounts` por `(card_id, program_id)`.
- `loyalty_ledger_entries` append-only; saldo reconstruible.
- El canje requiere bloqueo de cuenta y validación de saldo.
- El QR no expone `card_id` interno.
- La expiración y los reversos siguen pendientes en D-08.

### Módulos afectados

Lealtad, portal del cliente, canjes, reportes de pasivo y notificaciones.

### Riesgos

- Mezclar saldos entre programas.
- Canje doble por concurrencia.
- Token reutilizado o filtrado.
- Reabrir una decisión ya aprobada.

---

## 4. D-14 — Impacto de identidad y duplicados

### Decisiones registradas

- `users` es la identidad global.
- `customers` es el perfil operativo por tenant.
- El email global es único únicamente en `users`.
- Email y teléfono de `customers` se normalizan e indexan, nunca son únicos.
- Un usuario tiene como máximo un perfil por tenant.
- Los invitados son `customers` con `user_id NULL`.
- La detección de duplicados usa teléfono, email y nombre como señales.
- La fusión es administrativa, auditada, atómica e idempotente.
- La fusión ocurre únicamente dentro del tenant.
- D-14 no fusiona registros `users` globales.

### Restricción de unicidad

La regla “un perfil por usuario y tenant” se garantiza con:

```text
UNIQUE (tenant_id, user_id)
```

Con `user_id` nullable, MySQL permite múltiples `NULL` en el índice. Esto permite varios invitados por tenant y sigue impidiendo dos perfiles para el mismo usuario.

No se adopta `user_unique_key` para esta regla. El diccionario de Fase 0.6 lo menciona, pero no es necesario para la restricción. Si se conserva, debe justificarse su comportamiento y no puede sustituir a `UNIQUE (tenant_id, user_id)`.

### Detección de duplicados

- Candidatos por teléfono normalizado, email normalizado y nombre.
- La coincidencia exacta no fusiona automáticamente.
- La vista administrativa muestra perfiles, citas, ventas, lealtad y consentimientos antes de confirmar.
- Se exige permiso administrativo, motivo y confirmación explícita.
- La búsqueda de candidatos se limita al tenant.

### Fusión atómica

1. Validar permiso, tenant, motivo e idempotency key.
2. Bloquear origen y destino con `SELECT ... FOR UPDATE`, en orden determinista por ID.
3. Verificar que ambos existen, pertenecen al tenant y no están fusionados de forma incompatible.
4. Verificar que el origen no es el destino y que no se crea un ciclo.
5. Resolver el destino canónico si ya existe una cadena de fusiones.
6. Reasociar relaciones operativas.
7. Marcar el origen como fusionado y apuntarlo al destino canónico.
8. Registrar auditoría.
9. Confirmar la transacción.

Si falla cualquier paso, se revierte todo. Repetir la misma operación con la misma clave no duplica efectos.

### Resolución canónica

- Toda lectura o escritura que reciba un cliente debe resolver si está fusionado.
- El origen conserva una referencia al destino; no se borra.
- Las cadenas de fusiones se resuelven hasta el destino final.
- Se rechazan ciclos y referencias a clientes de otro tenant.
- Los writers que crean citas, ventas, cupones o consentimientos deben usar el cliente canónico; si no, la fusión podría quedar incompleta.

### Cuentas globales

- Si ambos perfiles tienen `user_id` distintos, la fusión se bloquea hasta D-15.
- Si uno tiene cuenta y el otro es invitado, no se asume identidad común.
- La vinculación de un invitado con una cuenta requiere verificaciones de D-15.
- D-14 no modifica `users` ni fusiona cuentas globales.

### Lealtad

- No se editan ni eliminan movimientos históricos del ledger.
- La tarjeta superviviente conserva trazabilidad de las tarjetas involucradas.
- La consolidación se hace con movimientos auditables y compensatorios.
- Las reglas de saldo y consolidación dependen de D-08.
- La operación debe impedir duplicar puntos y canjes.
- La unicidad de D-07 se mantiene.

### Consentimientos y privacidad

- No se heredan automáticamente consentimientos de marketing.
- Se conserva el historial.
- Ante contradicciones se aplica el estado más restrictivo.
- No se guardan snapshots innecesarios de PII en la auditoría.
- La retención y anonimización dependen de D-20.

### Relaciones y estadísticas

- Se reasocian citas, ventas, cupones, notas, consentimientos y demás relaciones que dependan del cliente.
- No se alteran importes, impuestos, comisiones ni hechos históricos.
- `customer_stats` es una proyección recalculable; no se asume que todas sus cifras deban actualizarse directamente.
- Los reportes no deben duplicar al cliente origen y destino.

### Auditoría

Se registra:

- origen y destino;
- tenant;
- actor;
- fecha;
- motivo;
- resultado;
- referencia de idempotencia.

La reversión es una operación compensatoria auditada, no un borrado ni una restauración silenciosa.

### Módulos afectados

Clientes, administración, reserva pública, walk-ins, agenda, ventas, comisiones, lealtad, cupones, notificaciones, reportes, soporte y privacidad.

### Riesgos

- Fusionar dos personas distintas por compartir teléfono o email.
- Perder o duplicar puntos durante la fusión.
- Dejar relaciones apuntando al cliente origen.
- Crear ciclos de redirección.
- Mezclar tenants o cuentas globales.
- Heredar consentimientos indebidamente.
- Exponer PII en la auditoría.
- Bloquear la fusión por cuentas globales distintas sin resolver D-15.

### Dependencias

- **D-01:** aislamiento por tenant.
- **D-02:** holds y citas con cliente o invitado; el teléfono no autoriza.
- **D-07:** tarjeta única y ledger inmutable.
- **D-08:** consolidación de lealtad.
- **D-15:** vinculación de cuentas.
- **D-16:** resuelta para la representación de walk-ins; D-14 mantiene el cliente mínimo.
- **D-20:** retención y anonimización.

### Condiciones restantes

- D-08 debe definir la consolidación de saldos.
- D-15 debe definir la vinculación de cuentas.
- D-20 debe definir retención y anonimización.
- La implementación debe justificar cualquier uso de `user_unique_key`.
- La fusión y la resolución canónica requieren pruebas de concurrencia, ciclos, cadenas, lealtad, consentimientos y aislamiento.

---

## 5. D-16 — Impacto de walk-ins y asignación por servicio

> **Estado:** APROBADA CON CONDICIONES. El modelo de asignación por servicio está aprobado; estados exactos, historial, capacidad y venta/comisión mantienen condiciones delimitadas.

### Decisiones registradas

- `appointment_item` es la unidad de asignación de barbero.
- No se incorpora `appointments.barber_id`.
- `appointment_items.barber_id` es nullable solo cuando el estado lo permite.
- Un walk-in puede registrarse sin barbero y esperar asignación.
- Un walk-in sin barbero no bloquea agenda ni genera mutex.
- La espera no equivale a una reserva de tiempo de barbero.
- La asignación posterior es atómica y valida disponibilidad.
- La capacidad de sucursal se controla separada de la disponibilidad de barberos.
- Se distingue barbero asignado, barbero actual y barbero ejecutor.
- Las comisiones se mantienen por ítem, con snapshots y respeto a lo ya devengado.
- D-16 no modifica retroactivamente D-02.

### Modelo y validación

1. **Unidad de asignación.** Cada cita tiene uno o más ítems; cada ítem representa un servicio y tiene como máximo un barbero en el MVP.
2. **Cita programada.** Los servicios que requieren barbero deben tener asignación válida antes de confirmar. Una cita confirmada no puede tener ítems incompatibles sin asignar.
3. **Compatibilidad.** El barbero debe estar activo, pertenecer al tenant, operar en la sucursal aplicable y tener el servicio habilitado.
4. **Servicios sin barbero.** No se rellenan con barberos ficticios. Si el servicio no requiere barbero, su operación y capacidad deben definirse sin inventar asignaciones.
5. **Nulabilidad.** `barber_id`, `blocking_start_at` y `blocking_end_at` pueden ser `NULL` solo si el estado del ítem lo permite y el ítem no bloquea agenda.

### Walk-ins

- Se mantienen como `appointments` con `origin = walk_in`.
- Entran en espera con `queue_entered_at` y sin horario planificado.
- Pueden tener ítems sin barbero y estado de asignación pendiente.
- No se crea un mutex por barbero ni se bloquean todos los horarios mientras esperan.
- Al asignar un barbero se valida disponibilidad, se adquieren locks en orden determinista y se actualiza el ítem de forma atómica.
- La capacidad de la sucursal debe controlarse aparte; no se deriva automáticamente del número de barberos.
- No toda cita sin barbero se transforma en reserva de agenda.

### Estados y transiciones

Se distinguen estados de cita y de ítem:

- **Cita:** registrada o pendiente de confirmación, en espera, confirmada, en atención, finalizada, cancelada, no-show o abandonada.
- **Ítem:** asignación pendiente, asignado, en atención, finalizado o cancelado.

Reglas:

- No se crean estados redundantes.
- No se permiten transiciones inválidas.
- Una cita confirmada con servicios que requieren barbero no puede tener ítems sin asignación.
- El abandono de un walk-in se distingue de `no_show` solo si aporta significado operativo; si no, se usa un estado existente con motivo.
- El enum exacto y la máquina de estados se definen en implementación.

### Compatibilidad con D-02

- Asignaciones y reasignaciones con barbero usan el mismo mutex por barbero/día y las mismas lecturas locking.
- Se bloquean todos los intervalos afectados en orden determinista.
- Los cambios son transaccionales: no se libera una asignación anterior antes de asegurar la nueva.
- Los walk-ins sin barbero no generan locks de agenda.
- La adaptación es aditiva; D-02 no se reescribe.

### Historial y ejecución

- `barber_id` representa la asignación vigente del ítem.
- Se requiere historial de asignaciones para conservar asignaciones anteriores.
- Se requiere distinguir al barbero que ejecutó el servicio del asignado.
- La venta y la comisión deben conservar snapshots del ejecutor y de las reglas aplicadas.
- Una reasignación no puede borrar ni sobrescribir silenciosamente la atribución histórica.

### Ventas y comisiones

- La comisión se calcula por `appointment_item`.
- Se atribuye al barbero que ejecutó el servicio, conforme a las reglas aprobadas.
- Se conservan snapshots de reglas, porcentajes, importes y resultados.
- Cambios de asignación no alteran comisiones devengadas o liquidadas.
- Se mantiene compatibilidad con una venta por cita y pagos parciales.
- La base y el redondeo siguen pendientes en D-04 y D-05; D-22 ya está aprobada con condiciones para el ledger de comisión. D-21 ya está aprobada con condiciones y D-18 fija moneda, impuesto y snapshots.

### Integridad

Se debe impedir:

- barberos de otro tenant;
- barberos incompatibles con la sucursal;
- barberos inactivos;
- servicios incompatibles;
- duplicidad de asignaciones activas no permitidas;
- estados de cita e ítem contradictorios.

Las validaciones críticas van en backend y, cuando sea posible, en persistencia. El frontend no garantiza integridad.

### Capacidad de sucursal

- La disponibilidad de barberos y la capacidad de sucursal son dimensiones distintas.
- El número de barberos no equivale necesariamente a la capacidad total.
- No se implementan recursos compartidos avanzados en el MVP sin una necesidad demostrada.
- El modelo mínimo de capacidad queda pendiente; las operaciones que lo requieran no se habilitan hasta definirlo.
- Un servicio sin barbero que dependa de capacidad de sucursal no modelada no se habilita en el MVP.

### Consecuencias en el modelo de datos

- `appointments` sin `barber_id`.
- `appointment_items.barber_id` nullable según estado.
- `blocking_start_at` y `blocking_end_at` nullable para ítems sin asignación que no bloquean.
- Historial de asignaciones o estructura equivalente.
- Distinción asignado/ejecutor en venta/comisión.
- Estados de cita e ítem compatibles con espera y asignación pendiente.
- Capacidad de sucursal pendiente de modelo.
- No se crean tablas ni migraciones en esta fase.

### Riesgos

- Confirmar una cita con ítems sin barbero.
- Bloquear agenda con walk-ins que solo esperan.
- Perder la atribución del barbero ejecutor tras una reasignación.
- Atribuir comisiones al barbero asignado en vez del ejecutor.
- Duplicar asignaciones o cruzar tenants.
- Inventar capacidad de sucursal o recursos compartidos sin modelo.
- Convertir la cola en una reserva implícita de tiempo.

### Dependencias y condiciones restantes

- **D-02:** protocolo de exclusión para asignaciones con barbero.
- **D-04 y D-05:** base y redondeo de comisiones.
- **D-14:** cliente mínimo del walk-in.
- **D-18:** moneda, impuesto, precisión y snapshots.
- **D-21:** una venta por cita.
- **D-22:** fuente formal de la comisión; aprobada con condiciones.
- Definir enum y máquina de estados.
- Definir historial de asignaciones y ejecutor.
- Definir capacidad mínima de sucursal.
- Resolver si un mismo servicio requiere varios barberos; el modelo cubre un barbero por ítem.
- Definir pruebas de asignación, reasignación, ejecución, aislamiento y concurrencia.
- Documentar adaptaciones de D-02 en el ADR cuando se autorice.

---

## 6. D-18 — Impacto monetario, impuestos y snapshots

> **Estado:** APROBADA CON CONDICIONES. La arquitectura monetaria está aprobada; activación fiscal, comisiones, propinas y venta única siguen condicionadas.

### Decisiones registradas

- Una moneda por tenant; MXN inicial recomendada.
- ISO 4217, sin asumir dos decimales para todas las monedas.
- Importes enteros en unidades menores; tasas en puntos base.
- Sin `FLOAT` ni `DOUBLE` para dinero, descuentos, tasas o comisiones.
- Moneda congelada por venta, pago, reembolso y comisión.
- Sin multi-moneda ni conversión FX en MVP.
- Precio de catálogo con impuesto incluido por defecto, configurable por servicio.
- Impuesto configurable por concepto; tasa 0 en MVP hasta validación.
- Snapshots por venta y línea.
- Pagos, anticipos y reembolsos separados, auditables e idempotentes.
- Redondeo determinista.
- D-18 no aprueba D-21.

### Estado fiscal

No se usa `tax_rate_bps = 0` como único indicador. Se distingue conceptualmente:

- impuesto desactivado o no configurado;
- tasa cero explícita;
- clasificación o tratamiento fiscal especial.

Reglas:

- Tasa cero no equivale automáticamente a exención.
- El snapshot conserva estado fiscal, clasificación, tasa, `tax_included`, base e impuesto.
- El nombre exacto de campos queda para implementación.
- Cualquier activación fiscal requiere validación de contador o asesor fiscal mexicano.

### Modelo conceptual

| Elemento | Impacto |
|---|---|
| `tenants` | Moneda ISO 4217 y precisión; MXN inicial. |
| `services` / precios | Precio de catálogo, `tax_included`, tasa o clasificación fiscal. |
| `sales` | Moneda, total, descuento, base, impuesto, cobros, reembolsos y versión de redondeo. |
| `sale_items` | Precio original, cantidad, descuento, base, estado fiscal, tasa, impuesto y total. |
| `payments` | Cobros separados, método, estado, referencia externa e idempotencia. |
| `refunds` | Reembolsos separados, venta, pago o línea afectada, motivo e idempotencia. |
| `commission_entries` | Base, tasa, regla, moneda, resultado y estado de liquidación. |

No se crean tablas ni migraciones en esta fase.

### Precisión y redondeo

- Impuesto excluido: `base = bruto - descuento`; `impuesto = round_half_up(base × tasa_bps / 10000)`.
- Impuesto incluido: `total = bruto - descuento`; `base = round_half_up(total × 10000 / (10000 + tasa_bps))`; `impuesto = total - base`.
- Impuesto de venta = suma de impuestos de línea.
- Total de venta = suma de totales de línea.
- Descuento global por mayor resto, con desempate por clave estable e inmutable de línea.
- Sin redondeos intermedios repetidos.
- Ajuste de efectivo o total explícito en `rounding_adjustment_minor`.

### Ejemplo corregido

> Ejemplo con tasa ilustrativa del 10%, no fiscal.

- Servicio A: 250.00 − 25.00 = 225.00.
- Servicio B: 180.00 − 0.00 = 180.00.
- Bruto: 250.00 + 180.00 = 430.00.
- Descuento: 25.00.
- Total: 430.00 − 25.00 = 405.00.
- Suma de líneas: 225.00 + 180.00 = 405.00.
- Base: 204.55 + 163.64 = 368.19.
- Impuesto: 20.45 + 16.36 = 36.81.
- Total reconstruido: 368.19 + 36.81 = 405.00.

### Cobros y reembolsos

- Se separan total de venta, cobrado histórico, reembolsado, cobro neto y saldo pendiente.
- `pagado` no se usa de forma ambigua.
- Un reembolso no modifica ni elimina el cobro original.
- Reembolsos idempotentes, auditables y limitados por lo cobrado y lo reembolsable por línea.
- El reembolso conserva descuento e impuesto originales.
- Pagos y reembolsos usan transacción, bloqueo de la venta e idempotencia.

### Snapshots

Se conserva por venta y línea:

- moneda y precisión;
- precio original;
- descuentos;
- base gravable;
- estado y clasificación fiscal;
- tasa aplicada;
- indicador de impuesto incluido;
- impuesto;
- total;
- versión de reglas de redondeo.

Los cambios de catálogo, configuración fiscal o moneda no alteran la historia.

### Cambio de moneda

- Inmutable después de la primera operación financiera.
- Cambio futuro solo por migración administrativa controlada con fecha de corte.
- Historia conserva moneda original; sin conversión automática.
- Se contemplan citas futuras, anticipos, saldos abiertos y comisiones pendientes.
- No se mezclan monedas en una misma venta.
- Reportes segmentados por moneda.

### Frontera fiscal

- No se activan impuestos ni facturación fiscal sin validación profesional.
- Una venta, un pago o un impuesto calculado no equivalen a cumplimiento fiscal ni a CFDI.
- CFDI, cancelaciones, sustituciones, retenciones y datos fiscales quedan fuera del MVP.
- No se inventan tasas, exenciones ni obligaciones.

### Riesgos

- Uso de punto flotante y redondeos inconsistentes.
- Impuesto global único aplicado a conceptos distintos.
- Mezcla de monedas en una venta o reporte.
- Reembolsos que editen la venta original.
- Comisión calculada sobre total cobrado en vez de la base aprobada.
- Presentar el sistema como fiscalmente cumplidor.
- Cambio de moneda sin control histórico.
- Snapshots incompletos que impidan auditoría.

### Dependencias y condiciones restantes

- **D-04 y D-05:** base y redondeo de comisiones.
- **D-06:** propinas.
- **D-11:** cambios de plan y prorrateos.
- **D-17:** precios por sucursal.
- **D-20:** datos fiscales, privacidad y retención.
- **D-21:** una venta por cita; D-18 no la aprueba.
- **D-22:** fuente formal de la comisión; aprobada con condiciones.
- Definir estados fiscales distintos de la tasa.
- Definir campos inequívocos de cobro, reembolso, cobro neto y saldo.
- Implementar snapshots, distribución por mayor resto y migración de moneda.
- Definir pruebas de precisión, redondeo, pagos, reembolsos y snapshots.
- Validar cualquier activación fiscal con un profesional.

---

## 7. D-21 — Impacto de la cardinalidad cita-venta

> **Estado:** APROBADA CON CONDICIONES — ALTERNATIVA A.

### Decisiones aprobadas

- Una cita puede generar como máximo una venta.
- La venta puede tener varias líneas de servicio.
- Pagos, anticipos y reembolsos son operaciones separadas de la venta.
- Las ventas directas sin cita se permiten con `appointment_id` nulo.
- La restricción aprobada es `UNIQUE (tenant_id, appointment_id)`.
- Cada `appointment_item_id` puede originar como máximo una línea de venta.
- D-22 se aprobó por separado con condiciones; D-21 no resuelve D-03, D-04, D-05, D-06, D-17 o D-18.

### Alternativas e impacto

| Alternativa | Impacto arquitectónico | Valoración |
|---|---|---|
| A. Una venta por cita | `sales.appointment_id` nullable y único; varias líneas; pagos/reembolsos separados; ventas directas sin cita. | Aprobada para el MVP; reduce duplicidad y conciliación. |
| B. Varias ventas por cita | Se elimina la unicidad; se necesita propósito de venta, unicidad por ítem y agrupación para reportes. | No hay necesidad validada; aumenta riesgo de doble cobro y comisión. |
| C. Enlace flexible | Tabla de enlace cita-venta; relación N:M; reglas para líneas, sucursal, cliente y moneda. | Flexibilidad futura con complejidad e invariantes adicionales; no para MVP. |

### Modelo aprobado

- `sales.appointment_id`: nullable, inmutable y con `UNIQUE (tenant_id, appointment_id)`.
- `sales`: conserva `branch_id`, `customer_id`, moneda, totales, cobros, reembolsos y snapshots.
- `sale_items`: una o varias líneas por venta; `appointment_item_id` nullable; unicidad por ítem cuando no sea nulo.
- Cada línea debe corresponder a un ítem de la cita de su venta; se requiere FK compuesta, columna de apoyo o validación transaccional equivalente.
- `payments`: varios pagos por venta; idempotencia propia; no son ventas.
- `payment_refunds`: contra pago y venta; totales o parciales; asignación a línea cuando D-18 la exija.
- `sale_adjustments`: correcciones posteriores sin editar la venta original.
- `commission_entries`: contexto de venta y vínculo al `appointment_item`; la fuente formal está aprobada con condiciones en D-22.
- No se crean tablas ni migraciones en esta fase.

### Ciclo de vida aprobado

- **Abierta:** admite líneas, pagos, anticipos y reembolsos; los ajustes de línea son trazables antes del cierre.
- **Cerrada:** los servicios están finalizados o cancelados y los totales quedan congelados; solo se admiten pagos, reembolsos y ajustes compensatorios.
- **Cancelada o anulada:** la venta queda inválida como operación activa, pero permanece en el historial; se resuelve con reembolsos o compensaciones.

Transiciones: abierta → cerrada al conciliar ítems y totales; abierta → cancelada antes del cierre; cerrada → cancelada solo por anulación auditada. No se reabre una venta cancelada ni se crea otra para la misma cita. Los nombres exactos del enum se definen en implementación.

### Integridad y restricciones

- La cita, la venta, la sucursal y el cliente deben pertenecer al mismo tenant; se requieren claves compuestas o validación transaccional equivalente.
- `appointment_id` no se reasigna silenciosamente.
- Un `appointment_item` no puede facturarse dos veces.
- Una venta debe tener al menos una línea antes de considerarse completa.
- Una venta cancelada no se borra; sus pagos y reembolsos se conservan.
- Los pagos no se aplican a ventas de otra cita, sucursal o tenant.
- Los reembolsos no exceden lo cobrado ni lo reembolsable por línea.
- No se usa `paid_minor` de forma ambigua; D-18 mantiene sus condiciones.

### Flujo e idempotencia

1. La venta se crea de forma idempotente en el primer evento financiero o al iniciar/finalizar la ejecución, nunca por un hold.
2. Se bloquea la cita y se intenta crear o recuperar la venta en una transacción.
3. `UNIQUE (tenant_id, appointment_id)` es la última defensa contra duplicados.
4. Si la inserción choca con la restricción, se relee la venta existente; no se crea otra.
5. La misma clave de idempotencia con distinto payload devuelve conflicto.
6. Los pagos y reembolsos usan sus propias claves y bloqueos, conforme a D-18.
7. La anulación de cita y el cierre de venta se coordinan para no dejar saldos huérfanos.

### Comportamiento por escenario

| Escenario | Comportamiento con A |
|---|---|
| Tres servicios, un cobro | Una venta, tres líneas, un pago. |
| Tres servicios, dos barberos | Una venta, tres líneas, ejecutor por línea; no se divide la venta. |
| Anticipo y liquidación | Una venta, dos pagos, saldo derivado. |
| Pago parcial y cancelación de un servicio | Ajuste de línea y total; reembolso o saldo; sin segunda venta. |
| Reembolso parcial con comisión | Ajuste compensatorio; no se borra ni recalcula la comisión original. |
| Cita cancelada con anticipo | Venta conservada; líneas canceladas; reembolso o penalización según D-03. |
| Walk-in sin barbero y asignación posterior | Venta y línea existentes; ejecutor se conserva al ejecutar; sin nueva venta. |
| Finalización duplicada | Idempotencia, bloqueo y restricción única devuelven una sola venta. |
| Corrección posterior | Ajuste o línea correctiva; sin edición destructiva ni segunda venta. |

### Riesgos y límites

- Crear una venta por servicio, barbero o intento de finalización.
- Duplicar un ítem si falta unicidad por `appointment_item_id`.
- Aplicar pagos a la venta equivocada.
- Reembolsar sin asignar la línea afectada.
- Alterar comisiones históricas por un reembolso.
- Enlazar venta y cita de tenants distintos.
- Convertir un hold o un walk-in en venta antes de una operación financiera.
- `UNIQUE (tenant_id, appointment_id)` impide una segunda venta incluso si la primera se canceló; la corrección debe ser compensatoria.
- Fuera del MVP: varias ventas por cita, split billing, venta multi-cita, división de un ítem en varias líneas, reemisión completa, facturación fiscal y ventas por sucursal dentro de una misma cita.

### Condiciones aprobadas y pendientes

**Aprobadas:**

1. Cardinalidad 0..1 cita-venta.
2. `appointment_id` nullable e inmutable y `UNIQUE (tenant_id, appointment_id)`.
3. Varias líneas por venta y pagos/reembolsos separados.
4. Ventas independientes sin cita con `appointment_id` nulo.
5. Unicidad por `appointment_item_id` cuando exista.
6. Idempotencia, bloqueo y creación transaccional.
7. Prohibición de cruces entre tenants y de ventas o líneas duplicadas.
8. Conservación histórica y correcciones compensatorias.
9. Prohibición de una segunda venta para una cita con venta anulada o cancelada.
10. Fuera del MVP: varias ventas por cita, split billing, venta multi-cita, división de un ítem en varias líneas y reemisión mediante segunda venta.

**Pendientes de implementación o de otras decisiones:**

- Enum y máquina exacta de estados.
- Restricción exacta que garantiza que una línea pertenece a la cita de su venta.
- Imputación de anticipos y pagos por línea conforme a D-18.
- Reembolsos posteriores al cierre y corrección sin reemisión.
- Base y redondeo: D-04 y D-05. Fuente de comisión: D-22, aprobada con condiciones.
- Propinas: D-06.
- Cancelación, no-show y penalizaciones: D-03.

---

## 8. D-22 — Impacto del ledger de comisiones

> **Estado:** APROBADA CON CONDICIONES — ALTERNATIVA C. El ledger independiente queda aprobado; D-04, D-05 y D-06 siguen pendientes.

### Problema arquitectónico

La comisión no puede depender de una única entidad operativa. El ítem de cita conserva la ejecución y el ejecutor; la línea de venta conserva el contexto financiero; los pagos y reembolsos conservan la caja; la regla conserva la configuración. La comisión necesita un registro propio que congele la obligación y permita conciliar esas fuentes sin recálculos retroactivos.

### Alternativas e impacto

| Alternativa | Impacto | Valoración |
|---|---|---|
| A. Por ítem ejecutado | La comisión se calcula desde `appointment_items`; la venta solo aporta contexto. Requiere derivar descuentos, impuestos, cobros y reembolsos. | Buena para atribución, insuficiente como única fuente financiera. |
| B. Por línea de venta | La comisión se calcula desde `sale_items`; se alinea con caja pero pierde ejecuciones no vendidas y puede distorsionar cortesías. | No recomendada como fuente principal. |
| C. Ledger independiente | `commission_entries` conserva referencias al ítem, línea, venta, ejecutor, regla y snapshots; los ajustes y liquidaciones son capas separadas. | Aprobada para el MVP; mayor integridad y conciliación, con más validaciones. |
| D. Por pago individual | Cada pago genera una comisión proporcional. | Solo viable si D-04 elige base de caja; no crea una segunda comisión por ítem. |

### Modelo de impacto

- `commission_entries` pasa a ser la fuente de verdad de la comisión, no una proyección de la venta.
- Debe conservar `appointment_item_id` obligatorio, `barber_id` del ejecutor y `sale_id`/`sale_item_id` opcionales.
- Debe conservar moneda, base, tasa o importe fijo, importe resultante, estado, precisión, versión de redondeo y snapshots de regla, base y política.
- Debe conservar `calculated_at` y `earned_at`; la liquidación es otra fecha y otro registro.
- `commission_adjustments` registra correcciones, reversos y ajustes por reembolsos sin editar la entrada, con motivo, importe, moneda, fecha, autor y trazabilidad.
- `commission_settlements` conserva tenant, barbero beneficiario, fecha, moneda, importe, estado, autor y auditoría; `commission_settlement_items` conserva el detalle y la referencia a la comisión o ajuste original.
- `commission_settlements` y `commission_settlement_items` separan la nómina/liquidación de la comisión y son inmutables después de aprobarse o pagarse.
- Si D-04 elige base de caja, se requiere un registro append-only de devengo por pago; no se crea una segunda comisión por el mismo ítem.
- La comisión base del MVP es una por `appointment_item` ejecutado y ejecutor; la unicidad debe impedir duplicados por reintentos.
- La línea de venta, cuando exista, debe ser la única línea de ese ítem conforme a D-21 y debe pertenecer a la misma cita y tenant.
- No se crea comisión automática para una venta directa sin `appointment_item` verificable. La venta sigue siendo válida por D-21; la política de comisión para venta directa queda pendiente de decisión posterior.
- `commission_rules` no se edita después de usarse; el snapshot conserva la regla, prioridad, vigencia y tipo.
- La liquidación parcial exige permitir varias partidas por entrada; el `UNIQUE` por entrada en `commission_settlement_items` del modelo preliminar no debe copiarse sin revisar esa decisión.
- Los pagos del cliente no son liquidaciones al barbero; una comisión calculada no es automáticamente devengada ni liquidada.
- No se crean tablas ni migraciones en esta fase.

### Integridad, idempotencia y concurrencia

1. Validar que el ítem exista, esté ejecutado y tenga ejecutor confirmado.
2. Validar tenant, sucursal, cita, venta, línea y moneda en una sola transacción.
3. Bloquear el ítem o la entrada al calcular para evitar dos inserciones simultáneas.
4. Usar `UNIQUE (tenant_id, appointment_item_id)` como última defensa de la comisión base.
5. Usar claves de idempotencia para cálculo, ajuste y liquidación.
6. Si una solicitud repite el cálculo, devolver la entrada existente; si el payload difiere, devolver conflicto.
7. Impedir que una entrada o ajuste se incluya dos veces en la misma liquidación.
8. Impedir que la suma liquidada supere el importe devengado neto de ajustes.
9. No permitir `DELETE` ni `UPDATE` destructivo de importes, snapshots o referencias históricas.
10. Auditar actor, fecha, motivo, origen y aprobación de cada ajuste.
11. No permitir referencias cruzadas entre tenants o barberías.
12. Mantener snapshots inmutables y correcciones compensatorias; probar concurrencia, duplicidad, reembolsos y liquidaciones parciales.

### Reembolsos y liquidación

- Un reembolso no genera automáticamente una reversión de comisión; la política permanece sujeta a D-04. Si D-04 determina un ajuste, se vincula al reembolso y a la línea afectada sin recalcular la comisión original.
- Un reembolso posterior a la liquidación, cuando D-04 determine ajuste, se registra como movimiento independiente para la siguiente liquidación o saldo a favor; no borra lo pagado.
- La comisión puede quedar calculada pero no devengada; no debe liquidarse hasta que D-04 defina el hecho de devengo.
- La liquidación puede ser completa o parcial; si es parcial, debe existir saldo trazable y no duplicado. No se puede liquidar más saldo del disponible.
- El cierre de periodo congela las entradas incluidas; los ajustes posteriores se liquidan en el siguiente periodo.
- Una cancelación antes de ejecutar no genera comisión; una corrección posterior se resuelve con ajuste.

### Riesgos y límites

- Duplicar comisiones por reintentos, ejecución repetida o falta de unicidad.
- Atribuir al barbero asignado en vez del ejecutor.
- Recalcular comisiones históricas por una regla o una venta modificada.
- Crear comisiones por servicios que no se ejecutaron.
- Pagar comisiones antes del devengo.
- Incluir una entrada en dos liquidaciones o liquidar más de lo devengado.
- Cruzar tenant, sucursal o moneda.
- Convertir la venta directa sin cita en una comisión inferida sin ejecución verificable.
- Añadir eventos de devengo sin una regla clara de idempotencia.

### Condiciones de implementación

1. Implementar la Alternativa C con `commission_entries` como registro principal e histórico.
2. Mantener `commission_entries` como ledger de la comisión y la liquidación como registro separado.
3. Exigir referencia al ítem ejecutado y ejecutor; aceptar venta y línea de venta opcionales, del mismo tenant y correspondientes al ítem.
4. Definir snapshots inmutables de regla, base, moneda, precisión, descuentos, impuesto, redondeo y política.
5. Definir con D-04 base, momento de devengo, prioridad y política de reembolsos; con D-05 el redondeo; con D-06 las propinas.
6. Mantener pendiente la política de venta directa sin `appointment_item` y de servicio ejecutado sin venta; no generar comisión automática en el MVP.
7. Permitir liquidación parcial o completa, impedir sobreliquidación y conservar ajustes posteriores como movimientos independientes.
8. Definir idempotencia, concurrencia, aislamiento por tenant, auditoría y pruebas de reembolsos, duplicidad y liquidaciones parciales.
9. Documentar D-22 en ADR solo cuando el propietario lo autorice.

## 9. Cruces con la arquitectura existente

| Elemento | Impacto |
|---|---|
| `03` multi-tenancy | D-01 refuerza resolución temprana, sesión vinculada y registro central de slugs; D-14 refuerza el aislamiento de clientes. |
| `04` identidad | La sesión debe vincularse al tenant; D-14 separa `users` global de `customers` por tenant. |
| `05` dominio | `barber_day_locks`, `appointments`, `appointment_items` y `hold_expires_at` son suficientes; D-16 fija `barber_id` por ítem y nulabilidad para walk-ins; D-18 fija moneda, precisión y snapshots; D-21 aprueba una venta por cita; D-22 aprueba el ledger de comisión y la separación de liquidaciones; faltan `hold_token_hash`, historial de asignaciones, capacidad de sucursal y resolución canónica de clientes. |
| `06` ER | D-14 mantiene `users` 1:N `customers`; D-16 mantiene `appointments` 1:N `appointment_items` sin `appointments.barber_id`; D-18 separa ventas, pagos y reembolsos; D-21 aprueba `sales` 1:0..1 `appointments`; D-22 aprueba conectar `commission_entries` con ítem ejecutado, línea de venta y liquidación; no se requiere tabla global de clientes. |
| `07` reglas | D-02 sustituye la recomendación de hold con depósito por hold sin depósito; D-14 añade detección y fusión de clientes; D-16 separa espera de reserva y asignación por servicio; D-18 fija precio con impuesto incluido, redondeo y snapshots; D-21 aprueba que una cita no genere dos ventas; D-22 aprueba que la comisión se origine por ítem ejecutado y se concilie con la línea vendida. |
| `08` diccionario | `barber_day_locks` existe; faltan token de hold, reglas multi-día, historial de asignaciones, capacidad de sucursal y decisión sobre `user_unique_key`. D-16 permite nulabilidad de barbero/bloqueo con estado válido; D-18 exige estados fiscales y campos inequívocos de cobro/reembolso; D-21 aprueba unicidad de venta por cita; D-22 aprueba `sale_item_id`, snapshots, estado y ajustes en comisiones. |
| `09` pruebas | Se añaden pruebas de concurrencia, expiración, aislamiento, timezone, duplicados, fusión, asignación por ítem, reasignación, walk-ins sin barbero, precisión monetaria, redondeo, pagos, reembolsos, finalización idempotente, venta única por cita y comisiones por ítem con ajustes. |
| `D-14` | Introduce detección y fusión administrativa; no introduce unicidad de teléfono/email de cliente. |
| `D-16` | Introduce asignación por ítem, walk-ins sin barbero, distinción asignado/ejecutor y separación entre agenda y cola. |
| `D-18` | Introduce moneda única por tenant, importes enteros, impuesto preparado sin fiscalidad activa, snapshots y operaciones de pago/reembolso separadas. |
| `D-21` | Aprueba una venta por cita, líneas múltiples, ventas directas sin cita y unicidad `(tenant_id, appointment_id)`, con estados y condiciones delimitadas. |
| `D-22` | Aprueba con condiciones un ledger independiente de comisión con referencias al ítem ejecutado y a la línea de venta, snapshots, ajustes y liquidación separada. |

## 10. Conclusión

D-01 está aprobada y es compatible con la arquitectura. D-02 está aprobada con condiciones: el mecanismo de exclusión es coherente, usa `REPEATABLE READ` con locking reads y no requiere `READ COMMITTED`. D-07 se mantiene aprobada previamente. D-14 está aprobada con condiciones: identidad y fusión dentro del tenant, con dependencias en D-08, D-15 y D-20. D-16 está aprobada con condiciones: asignación por `appointment_item`, sin `appointments.barber_id` y walk-ins sin barbero que no bloquean agenda; sus estados exactos, historial, capacidad y venta/comisión quedan condicionados. D-18 está aprobada con condiciones: moneda única, precisión entera, impuesto preparado con tasa 0 en MVP y snapshots; la activación fiscal y la base de comisión siguen pendientes. D-21 está aprobada con condiciones: una venta por cita, líneas múltiples, pagos/reembolsos separados y unicidad de venta por cita; la máquina exacta de estados y la imputación siguen pendientes. D-22 está aprobada con condiciones: se adopta un ledger independiente de comisión con referencias al ítem ejecutado y a la línea de venta, snapshots inmutables, ajustes compensatorios y liquidaciones separadas; su base, devengo y redondeo dependen de D-04, D-05 y D-06, que mantienen sus propias decisiones.

No se generaron ADR definitivos porque el propietario lo prohibió en esta fase. No se modificó código, esquema, migraciones ni base de datos.

## 11. Cierre condicionado y transición

La Fase 0.6.4 registra el cierre condicionado de la arquitectura base. Este cierre no cambia las decisiones aprobadas, no incorpora las 14 decisiones pendientes y no declara implementada ninguna condición técnica.

El impacto arquitectónico se mantiene:

- la arquitectura base es suficiente para una implementación incremental;
- cada módulo requiere un gate de entrada;
- las decisiones pendientes bloquean únicamente sus módulos afectados, salvo riesgo transversal;
- D-20 es obligatoria antes de producción con datos reales;
- las condiciones de D-02, D-14, D-16, D-18, D-21 y D-22 se convierten en criterios técnicos, pruebas y gates;
- no se autoriza el inicio de la Fase 0.7 ni de ningún módulo.

El plan de transición y la metodología de gates están en `05-informe-de-cierre.md`.
