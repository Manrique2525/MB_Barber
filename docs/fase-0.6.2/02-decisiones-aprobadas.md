# Fase 0.6.2 — Decisiones aprobadas

## 1. Criterio

Solo se registran aquí las decisiones con aprobación expresa del propietario:

- **D-01:** APROBADA.
- **D-02:** APROBADA CON CONDICIONES.
- **D-07:** APROBADA PREVIAMENTE.
- **D-10:** APROBADA el 25/11/2026 — paquete con D-11 y D-12, registro individual.
- **D-11:** APROBADA el 25/11/2026 — paquete con D-10 y D-12, registro individual.
- **D-12:** APROBADA el 25/11/2026 — paquete con D-10 y D-11, registro individual.
- **D-14:** APROBADA CON CONDICIONES.
- **D-16:** APROBADA CON CONDICIONES.
- **D-18:** APROBADA CON CONDICIONES.
- **D-21:** APROBADA CON CONDICIONES — ALTERNATIVA A.
- **D-22:** APROBADA CON CONDICIONES — ALTERNATIVA C.

D-02, D-14, D-16, D-18, D-21 y D-22 no se marcan como aprobadas sin condiciones. D-02 conserva condiciones técnicas de concurrencia; D-14 conserva dependencias de D-08, D-15 y D-20; D-16 conserva condiciones de estados, historial, capacidad y venta/comisión; D-18 conserva condiciones de estado fiscal, snapshots, cobros/reembolsos y frontera fiscal; D-21 conserva condiciones de estados de venta, imputación, correcciones y conciliación con citas; D-22 conserva dependencias de base, devengo, redondeo, propinas y política de servicios ejecutados sin venta.

**D-22 se registra en este documento** con aprobación expresa y condiciones; no aprueba D-04, D-05 ni D-06.

**D-10, D-11 y D-12 se registran aquí** por aprobación expresa del propietario del 25/11/2026. Los textos íntegros y el alcance de la aprobación conjunta están en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. La aprobación no autoriza implementación, cobros automáticos, montos, moneda, créditos ni prorrateo; no aprueba `C-08-S2`, D-20 ni la asociación plan↔organización por inferencia.

**Registro posterior:** `C-08-S2` fue **APROBADA** el 26/11/2026 por el propietario del producto. Texto aprobado y registro formal en `docs/producto/propuesta-resolucion-c08-s2.md`. El registro del 25/11/2026 se conserva históricamente sin modificación.

---

## D-01 — Identidad del tenant en la URL

**Estado:** APROBADA
**Fecha de registro:** 2026-11-17
**Prioridad:** P0
**Alternativa elegida:** ruta por slug en el MVP, con alias histórico y sesión vinculada al tenant.

### Enunciado definitivo

Se aprueba el uso de rutas por slug en el MVP:

- Panel: `/app/{tenantSlug}`.
- Reservaciones: `/b/{tenantSlug}`.

Decisiones cerradas:

1. `tenant_id` es la identidad interna permanente.
2. `public_id` es el identificador público estable.
3. El slug es editable, no es identidad permanente y no se usa como FK.
4. El slug tiene unicidad global.
5. La unicidad se garantiza en persistencia, además de validarse en aplicación.
6. Existe una lista centralizada de slugs reservados, ampliable sin dispersar reglas por controladores.
7. Se conserva un historial de alias anteriores en una tabla específica.
8. La resolución de URL comprueba slug actual, luego alias histórico, y redirige a la ruta canónica.
9. Un alias anterior no puede asignarse a otro tenant mientras deba conservarse.
10. Se usará HTTP 302 inicialmente para redirecciones temporales.
11. HTTP 301 solo se considerará cuando el cambio sea definitivo y exista una política de conservación de alias; no se aplica automáticamente.
12. La sesión autenticada está vinculada al tenant en el servidor.
13. Cada solicitud protegida revalida usuario, tenant de sesión, tenant de ruta, pertenencia, vigencia del acceso y permisos.
14. La cookie usa `Secure` en HTTPS, `HttpOnly` y `SameSite` conforme al flujo de autenticación.
15. La cookie no sustituye la validación de pertenencia al tenant.
16. Cambiar la URL no puede cambiar silenciosamente el contexto de una sesión autenticada.
17. La sucursal se identifica por `public_id` estable, no por nombre comercial.
18. La sucursal se valida como perteneciente al tenant resuelto.
19. No se implementan dominios personalizados ni subdominios en el MVP.

### Slugs reservados

La lista mínima es:

`app`, `platform`, `api`, `admin`, `www`, `login`, `register`, `auth`, `assets`, `storage`, `support`, `billing`, `system`, `health`, `status`.

La lista debe vivir en un único punto de configuración o servicio de dominio. Debe aplicarse al crear el tenant, al cambiar el slug y al registrar alias. La lista puede ampliarse sin modificar controladores.

### Unicidad global y persistencia

Para garantizar unicidad global entre slug actual y alias, se requiere un **registro central de slugs**. La fuente de verdad no debe ser un `UNIQUE` aislado en `tenants` más otro `UNIQUE` aislado en una tabla de alias, porque eso no impide que el mismo slug exista en ambas tablas.

Diseño conceptual:

- `tenant_slugs`: registro central de slugs actuales e históricos.
- `slug`: único global.
- `tenant_id`: dueño del slug.
- `state`: `current` o `alias`.
- `retired_at`: fecha de retiro del slug actual.
- `tenants.slug` puede mantenerse como campo denormalizado de lectura, pero la unicidad global se garantiza en el registro central.

No se implementa ninguna tabla en esta fase. La decisión arquitectónica queda registrada.

### Resolución de URL

Orden de resolución:

1. Normalizar el slug solicitado.
2. Rechazar slugs reservados.
3. Buscar un slug actual.
4. Si no existe, buscar un alias histórico.
5. Si el alias existe, resolver el tenant y redirigir a la ruta canónica con HTTP 302.
6. Si no existe, responder 404 sin revelar si el tenant existe.
7. Mantener path y query string en la redirección cuando sea seguro.
8. Evitar cadenas de redirección y bucles.

El alias no puede reutilizarse para otro tenant mientras esté retenido. La política de cuánto tiempo se conserva un alias queda para la implementación y su ADR; no se aplica 301 automáticamente.

### Sesión y tenant

La sesión de servidor debe guardar, como mínimo:

- Identidad del usuario.
- Tenant de la sesión.
- Membership utilizada.
- Sucursal activa, si aplica.
- Permisos efectivos o referencia a la fuente de permisos.

En cada solicitud protegida se verifica:

1. Usuario autenticado.
2. Tenant de la sesión.
3. Tenant de la ruta.
4. Pertenencia del usuario al tenant.
5. Vigencia de su acceso.
6. Permisos aplicables.
7. Sucursal perteneciente al tenant.

Si el tenant de la ruta no coincide con el de la sesión, se rechaza el acceso o se fuerza una selección explícita de tenant. Nunca se cambia el contexto de forma silenciosa.

### Sucursales

- La sucursal usa `public_id` estable.
- El tenant sigue siendo el contexto principal.
- La sucursal se valida contra el tenant resuelto.
- El nombre comercial no es identificador.
- No se implementan dominios ni subdominios personalizados.

### Consecuencias arquitectónicas

- Middleware de resolución de tenant antes del binding de recursos.
- `TenantContext` con tenant, membership, actor, sucursal activa y permisos.
- Recursos expuestos con `public_id`, no con IDs secuenciales.
- Resolver separado para ruta y para futuro host.
- Pruebas negativas entre Tenant A y Tenant B.
- Registro central de slugs como fuente de verdad de unicidad.
- Redirección 302 inicial; 301 solo con política de conservación aprobada.

### Entidades o relaciones afectadas

- `tenants` (`id`, `public_id`, slug denormalizado opcional).
- `tenant_slugs` (registro central de slug actual y alias; conceptual).
- `tenant_memberships`, sesiones y contexto de sucursal.
- `branches` con `public_id`.
- Rutas, middleware y políticas de acceso.

### Pruebas obligatorias

1. Slug duplicado rechazado por persistencia y aplicación.
2. Slug reservado rechazado al crear y al cambiar.
3. Alias histórico resuelve al tenant y redirige con 302.
4. Alias retirado no puede asignarse a otro tenant.
5. Slug inexistente responde 404 sin filtrar información.
6. Sesión de Tenant A no accede a ruta de Tenant B.
7. Cambiar la URL no cambia el tenant de la sesión.
8. Sucursal de otro tenant no se acepta.
9. El flujo no genera bucles de redirección.
10. El acceso sin membresía vigente se rechaza.

### Estado de aprobación

**APROBADA.** No quedan ambigüedades de producto. Las condiciones anteriores son requisitos de implementación y deberán reflejarse en el ADR cuando se autorice su creación.

---

## D-02 — Holds y reservaciones pendientes

**Estado:** APROBADA CON CONDICIONES
**Fecha de registro:** 2026-11-17
**Prioridad:** P0
**Concepto:** hold sin depósito, con token opaco, expiración lógica y exclusión transaccional.

### Enunciado definitivo

Se aprueba el siguiente modelo:

1. La duración inicial del hold es de 10 minutos.
2. Es configurable por barbería entre 5 y 20 minutos.
3. No hay depósito obligatorio en el MVP.
4. Las reservaciones del personal se confirman inmediatamente.
5. Las reservaciones públicas usan hold temporal.
6. El hold se libera al confirmar, cancelar o expirar.
7. El hold vencido deja de bloquear inmediatamente por su fecha de expiración.
8. La expiración no depende exclusivamente de un job.
9. La confirmación de un hold vencido no está permitida.
10. No se permite extender holds en el MVP.
11. Los walk-ins con barbero asignado usan los mismos controles de disponibilidad y exclusión, sin hold.
12. Las reprogramaciones bloquean intervalos anteriores y nuevos de forma atómica.
13. La exclusión cubre todas las fechas operativas involucradas.
14. La zona horaria utilizada es la de la barbería, no la del servidor.

### Propiedad del hold

- Los holds públicos de invitados tienen un token opaco, aleatorio y robusto.
- Se recomienda un mínimo de 256 bits de entropía generados con CSPRNG.
- Se almacena únicamente el hash del token, nunca el token en texto plano.
- La comparación debe ser en tiempo constante.
- El token no se registra en logs ni en analítica.
- La confirmación exige demostrar posesión del token y verificar vigencia.
- Si el cliente está autenticado, también se comprueba usuario, tenant y contexto.
- El `public_id` o el ID interno de la cita no son mecanismos de autorización.

### Límites antiabuso

Valores iniciales configurables:

- Máximo 2 holds activos por cliente.
- Máximo 2 holds activos por sesión.
- Máximo 10 holds por IP en una ventana de 15 minutos.
- Máximo 20 holds por IP en 24 horas.

Reglas:

- Son valores de producto, no constantes inmutables.
- Distintas personas pueden compartir IP.
- No se bloquean indiscriminadamente redes móviles, oficinas, redes públicas o establecimientos.
- Los contadores expiran.
- Se aplica limitación progresiva y respuestas controladas.
- El propietario puede ajustar los límites después.

### Expiración

- Al vencer, el hold deja de bloquear disponibilidad inmediatamente por `hold_expires_at`.
- Puede cambiar a `expired` mediante actualización perezosa.
- Un job idempotente limpia estados vencidos.
- La confirmación de un hold vencido no está permitida.
- No se depende exclusivamente del job para calcular disponibilidad.

### Respuestas HTTP

- `410 Gone`: el hold expiró o dejó de ser válido por expiración.
- `409 Conflict`: el horario ya no está disponible o existe conflicto de concurrencia.
- `403 Forbidden`: el solicitante no está autorizado a operar sobre el hold.
- `422 Unprocessable Content`: los datos de entrada no cumplen las reglas de validación.

No se expone información sensible sobre otros clientes o reservaciones.

### Capacidad de sucursal

La disponibilidad debe considerar la capacidad de los recursos requeridos por la reservación. No basta con comprobar que el barbero esté libre si el servicio también necesita un recurso limitado de la sucursal.

El modelo actual solo representa capacidad de barbero. Por tanto:

- El MVP solo habilita servicios que consumen tiempo de barbero.
- La capacidad de recursos compartidos queda diferida a una decisión posterior.
- Si un servicio requiere un recurso compartido, no se habilita hasta que exista un modelo aprobado de recursos y su integración en el mecanismo de exclusión.
- No se inventan entidades de recursos en esta fase.

### Reservaciones multidía

- Se calculan las fechas operativas con la zona horaria de la barbería.
- Se bloquean todas las fechas involucradas, en orden ascendente.
- Si el intervalo termina exactamente a medianoche, no se incluye el día siguiente porque el intervalo es semiabierto.
- No se usa la zona horaria del servidor para calcular `business_date`.

### Walk-ins

- Los walk-ins con barbero asignado respetan los mismos controles de disponibilidad y exclusión.
- No requieren hold temporal.
- Se registran como reservaciones confirmadas mediante operación atómica.
- Los walk-ins sin barbero no bloquean agenda ni generan mutex; su nulabilidad y asignación posterior quedan definidas por D-16.

### Reprogramaciones

- Se bloquean los intervalos anteriores y nuevos de manera consistente.
- Se adquieren todos los locks de ambas fechas en orden determinista.
- La operación es atómica: no se libera la reservación anterior si no se asegura el nuevo horario.
- Si el nuevo horario no está disponible, se revierte la transacción y la reservación anterior queda intacta.
- Se contemplan reintentos controlados ante deadlocks.

### Mecanismo de concurrencia definitivo

El mecanismo se documenta en detalle en `04-impacto-arquitectonico.md`. Resumen:

- Mutex de aplicación por `(tenant_id, barber_id, business_date)`.
- Las filas de `barber_day_locks` se crean antes de bloquearlas y no se eliminan.
- Todos los writers que introducen o mueven ocupación siguen el mismo protocolo.
- Se bloquean todas las fechas afectadas en orden determinista.
- Se usa `REPEATABLE READ` por defecto con lecturas locking (`SELECT ... FOR UPDATE`).
- No se requiere cambiar a `READ COMMITTED`; la lectura actual se garantiza con el locking read.
- La consulta de solapamiento se ejecuta dentro de la transacción después de adquirir los locks.
- La confirmación revalida estado, vigencia, propietario y solapamiento.
- Se implementan reintentos acotados ante deadlocks.
- Se añaden pruebas de concurrencia multi-fecha y multi-barbero.

### Condiciones técnicas restantes

1. **Token de hold en el modelo:** definir `appointments.hold_token_hash` o una estructura equivalente antes de implementar. No existe en el diccionario actual.
2. **Capacidad de recursos compartidos:** el MVP solo cubre barbero; cualquier recurso adicional requiere una decisión posterior.
3. **Operación de locks:** asegurar la creación previa de filas y prohibir su borrado; definir el proceso operativo.
4. **Reintentos y deadlocks:** definir límite, backoff, jitter y telemetría.
5. **Pruebas de concurrencia:** ejecutar la batería definida en `04-impacto-arquitectonico.md`.
6. **D-16:** resuelta. La nulabilidad de barbero/bloqueo para walk-ins se rige por las condiciones de D-16 y no modifica el protocolo de D-02.
7. **ADR:** documentar la decisión y sus límites cuando el propietario autorice ADR definitivos.

### Entidades o relaciones afectadas

- `appointments` (`hold_expires_at`, futuro `hold_token_hash`).
- `appointment_items` (`barber_id`, `blocking_start_at`, `blocking_end_at`).
- `barber_day_locks` (`tenant_id`, `barber_id`, `business_date`; único).
- `branches` para zona horaria y capacidad futura.
- Jobs idempotentes de expiración.
- D-16 para la asignación por ítem y los walk-ins sin barbero.

### Pruebas obligatorias

1. Dos solicitudes simultáneas al mismo barbero/horario: una gana, la otra recibe 409.
2. Hold vencido no bloquea; el horario puede reservarse.
3. Confirmar hold vencido falla con 410 aunque el job no haya corrido.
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
16. Cambio de zona horaria de la barbería no altera fechas ya calculadas incorrectamente.

### Estado de aprobación

**APROBADA CON CONDICIONES.** El mecanismo es coherente y no se detectó un fallo fatal. No se marca como aprobada sin condiciones porque faltan las condiciones técnicas anteriores, en especial el campo de token y la definición de capacidad de recursos compartidos.

---

## D-07 — Tarjeta de lealtad única

**Estado:** APROBADA PREVIAMENTE
**Fecha de registro:** 2026-11-17
**Prioridad:** P0
**Alternativa elegida:** tarjeta única por cliente y barbería.

### Enunciado definitivo

Se conserva una tarjeta virtual por cliente y barbería, con múltiples cuentas independientes por programa, QR opaco y ledger inmutable. No requiere nueva aprobación.

### Justificación del propietario

El propietario ordenó mantener la decisión ya aprobada previamente.

### Justificación técnica

- Un solo QR reduce fricción y soporte.
- Las cuentas por programa evitan mezclar saldos y pasivos.
- El ledger inmutable permite auditoría y reversos.
- El token opaco evita exponer identificadores internos.

### Consecuencias en producto

- El cliente usa una sola tarjeta virtual.
- Cada programa conserva su propio saldo y reglas.
- El barbero debe seleccionar el programa al canjear.
- La tarjeta no se comparte entre clientes.

### Consecuencias en arquitectura

- `loyalty_cards` única por `(tenant_id, customer_id)`.
- `loyalty_accounts` por `(card_id, program_id)`.
- `loyalty_ledger_entries` append-only.
- Canjes atómicos e idempotentes.
- QR con token opaco y hash; no ID interno.

### Entidades o relaciones afectadas

- `loyalty_cards`.
- `loyalty_accounts`.
- `loyalty_programs`.
- `loyalty_ledger_entries`.
- `loyalty_redemptions`.

### Módulos afectados

- Lealtad.
- Portal del cliente.
- Canjes en mostrador.
- Reportes de pasivo.

### Dependencias

- D-08: devengo y vencimiento.
- D-15: cuenta de cliente.
- D-20: retención y PII.

### Condiciones externas pendientes

Ninguna para el modelo. Los términos comerciales de lealtad podrían requerir revisión legal si se publican promociones o condiciones de canje.

### Estado de aprobación

**APROBADA PREVIAMENTE.** No se somete a nueva votación.

---

## D-14 — Identidad y duplicados de clientes

**Estado:** APROBADA CON CONDICIONES
**Fecha de registro:** 2026-11-17
**Prioridad:** P0
**Alternativa elegida:** C — sin unicidad de teléfono/email en `customers`; detección y fusión administrativa auditada dentro del tenant.

### Enunciado definitivo

Se aprueba la alternativa C con las condiciones expresas del propietario:

- `users` es la identidad global.
- `customers` es el perfil operativo por tenant.
- El email global es único únicamente en `users`.
- El teléfono y el email de `customers` se normalizan e indexan, nunca son únicos.
- Un usuario puede tener como máximo un perfil por tenant.
- Se detectan candidatos por teléfono normalizado, email normalizado y nombre.
- No se fusiona automáticamente por coincidencia exacta.
- La fusión es administrativa, auditada y exclusivamente dentro del tenant.
- Nunca se fusionan registros `users` globales en D-14.

### Identidad y unicidad

La regla “un perfil por usuario y tenant” se garantiza con una restricción compatible con MySQL y con `customers.user_id` nullable:

- `UNIQUE (tenant_id, user_id)`.
- MySQL permite múltiples `NULL` en un índice único; por tanto, pueden existir varios invitados sin `user_id` en el mismo tenant.
- Para usuarios vinculados, la combinación `(tenant_id, user_id)` es única.
- No se introduce `user_unique_key` para esta regla. Si el diccionario de Fase 0.6 lo conserva, deberá justificarse y no sustituirá la restricción anterior.

Otras reglas:

- `users.email_normalized` sigue siendo único global.
- `customers.email_normalized` y `customers.phone_e164` son índices de búsqueda, no claves.
- No se crea una tabla global de clientes.
- El invitado es un `customers` con `user_id NULL`.
- Toda cita y walk-in requiere un perfil `customers`.

### Detección de duplicados

- Señales: teléfono normalizado, email normalizado y nombre.
- La coincidencia exacta genera candidatos, no una fusión automática.
- La interfaz administrativa muestra los perfiles y sus relaciones antes de ejecutar la operación.
- Se exige permiso administrativo, motivo y confirmación explícita.
- La detección no cruza tenants.
- La detección no usa el teléfono como autorización ni como identidad universal.

### Integridad de la fusión

- La fusión se ejecuta en una transacción atómica.
- La operación es idempotente.
- Si falla cualquier paso, se revierte completa.
- Se bloquean origen y destino con `SELECT ... FOR UPDATE` antes de modificar relaciones.
- El registro origen se conserva como referencia redirigida al destino canónico; no se borra.
- Se impiden ciclos de redirección.
- Se resuelven cadenas de fusiones sucesivas hasta el destino canónico.
- No se permite fusionar entre tenants.
- El destino debe existir, pertenecer al tenant y no estar fusionado en el origen.

### Vinculación de cuentas

- D-14 no fusiona registros `users`.
- Si ambos perfiles tienen cuentas globales diferentes, la fusión se bloquea hasta resolver la identidad mediante D-15.
- Si un perfil tiene cuenta y el otro es invitado, no se asume que sean la misma persona.
- La vinculación de un invitado con una cuenta respeta las verificaciones de D-15.
- La fusión de perfiles no autoriza por sí sola el acceso a la cuenta global.

### Lealtad

- No se modifican ni eliminan movimientos históricos del ledger.
- La tarjeta superviviente conserva la trazabilidad de las tarjetas involucradas.
- La consolidación se realiza mediante movimientos auditables y compensatorios.
- Las reglas exactas de consolidación de saldos se difieren a D-08.
- No se inventan ni cierran ahora las reglas de consolidación.
- Se impide la duplicación de puntos y canjes durante la operación.
- La restricción de una tarjeta por cliente/tenant de D-07 se mantiene.

### Consentimientos y privacidad

- No se heredan automáticamente consentimientos de marketing.
- Se preserva el historial de consentimientos.
- Ante contradicciones, se aplica el estado más restrictivo.
- No se almacenan snapshots innecesarios de PII en la auditoría.
- Se mantiene compatibilidad con D-20 para retención y anonimización.

### Relaciones históricas

- Se reasocian al cliente canónico las relaciones operativas que realmente dependan de él.
- Se incluyen citas, ventas, cupones, notas y demás relaciones aplicables.
- No se alteran importes, impuestos, comisiones ni hechos históricos.
- Las estadísticas derivadas se recalculan; no se asume que todas deban actualizarse directamente.
- Las relaciones financieras y de lealtad conservan trazabilidad y no se borran.

### Trazabilidad

Se registra:

- origen;
- destino;
- tenant;
- actor;
- fecha;
- motivo;
- resultado.

La reversión no es un borrado ni una restauración silenciosa. Es una operación compensatoria, auditada y sujeta a las mismas reglas de integridad.

### Alcance de la aprobación

Se aprueban las reglas de identidad, unicidad, detección y límites de la fusión. Quedan sujetos a otras decisiones:

- algoritmo detallado de consolidación de lealtad: D-08;
- vinculación de cuentas globales: D-15;
- retención y anonimización: D-20.

### Consecuencias en el modelo de datos

- `users` global con email normalizado único.
- `customers` por tenant con `user_id` nullable.
- `UNIQUE (tenant_id, user_id)` para perfiles vinculados; múltiples invitados con `NULL`.
- `phone_e164` y `email_normalized` indexados, no únicos.
- Referencia de redirección del origen al destino canónico.
- Registro de auditoría de fusión sin PII innecesaria.
- Sin tabla global de clientes.

### Consecuencias en reglas de negocio

- Un teléfono puede pertenecer a varios clientes.
- Un email de cliente puede repetirse entre perfiles.
- Un usuario global puede tener un solo perfil por tenant.
- La fusión es una operación administrativa, atómica, idempotente y auditada.
- La fusión no mezcla tenants ni cuentas globales.
- La lealtad se consolida solo cuando D-08 lo permita.
- Los consentimientos no se heredan automáticamente.

### Módulos afectados

- Clientes y administración.
- Reserva pública e invitados.
- Walk-ins y agenda.
- Ventas y comisiones.
- Lealtad y cupones.
- Notificaciones.
- Reportes y estadísticas.
- Soporte, auditoría y privacidad.

### Dependencias

- **D-01:** aislamiento por tenant y contexto de cliente.
- **D-02:** holds y citas necesitan cliente o invitado; el teléfono no autoriza.
- **D-07:** tarjeta única por cliente/tenant; la fusión no puede duplicar tarjetas ni puntos.
- **D-08:** reglas de consolidación de lealtad.
- **D-15:** vinculación de cuentas globales.
- **D-16:** resuelta para la representación de walk-ins; D-14 mantiene el requisito de cliente mínimo.
- **D-20:** retención, consentimiento y anonimización.

### Condiciones externas pendientes

D-08, D-15 y D-20 deben cerrarse antes de implementar la consolidación de lealtad, la vinculación de cuentas y la retención/anonimización.

### Estado de aprobación

**APROBADA CON CONDICIONES.** La dirección de identidad y fusión está aprobada; los algoritmos dependientes de D-08, D-15 y D-20 no se inventan en esta fase.

---

## D-16 — Walk-ins unificados y asignación por servicio

**Estado:** APROBADA CON CONDICIONES
**Fecha de registro:** 2026-11-17
**Prioridad:** P0
**Alternativa elegida:** B — barbero por `appointment_item`, sin `appointments.barber_id`, con walk-ins sin barbero asignado.

### Enunciado definitivo

Se aprueba la asignación de barberos por servicio:

- Cada `appointment_item` representa un servicio dentro de una cita.
- La asignación de barbero corresponde al servicio, no a la cita completa.
- Una misma cita puede tener varios servicios asignados a diferentes barberos.
- No se incorpora `appointments.barber_id`.
- `appointment_items.barber_id` puede ser `NULL` cuando todavía no exista asignación y el estado operativo lo permita.
- No se usan barberos ficticios ni valores artificiales para evitar la nulabilidad.
- En el MVP, cada `appointment_item` tiene como máximo un barbero asignado.

La aprobación cubre el modelo de asignación por servicio, la ausencia de `appointments.barber_id`, la nulabilidad justificada y el tratamiento de walk-ins sin barbero. D-21 y D-22 están aprobadas con condiciones por separado; esta decisión no las modifica.

### Validación según el tipo de servicio

- Los servicios que requieren barbero deben tener una asignación válida antes de confirmar una reserva con horario.
- Los servicios que no requieren barbero no reciben asignaciones artificiales.
- El backend valida que el barbero esté activo, pertenezca al tenant, trabaje en la sucursal aplicable y sea compatible con el servicio.
- Una cita confirmada no puede quedar en un estado incompatible con las necesidades de asignación de sus servicios.
- La validación de frontend no sustituye la validación de backend ni las restricciones de persistencia.

### Walk-ins sin barbero

- Todos los walk-ins siguen representados por `appointments` con `origin = walk_in`.
- Se permite registrar un walk-in sin barbero asignado.
- Puede permanecer en espera y recibir asignación posteriormente.
- Un walk-in sin asignación no bloquea los horarios de todos los barberos ni genera mutex artificiales.
- La espera no equivale a una reserva de tiempo de un barbero.
- Al asignar posteriormente un barbero se valida disponibilidad y se ejecuta la operación de forma atómica.
- La capacidad de la sucursal debe controlarse independientemente de la disponibilidad individual de cada barbero.
- No toda cita registrada sin barbero debe convertirse automáticamente en una reserva de agenda.

### Estados operativos

Se distinguen los estados de la cita y los estados de cada servicio. Los estados conceptuales contemplados son:

- **Cita:** registrada o pendiente de confirmación, en espera, confirmada, en atención, finalizada, cancelada, no-show o abandonada.
- **Ítem:** asignación pendiente, asignado, en atención, finalizado o cancelado.

Reglas:

- No se crean estados redundantes.
- No se permiten transiciones inválidas.
- Una cita confirmada con servicios que requieren barbero no puede tener ítems sin asignación.
- Un walk-in puede estar en espera con ítems pendientes de asignación.
- `no_show` aplica a citas con horario; el abandono de la cola de un walk-in se distingue solo si aporta significado operativo y no duplica un estado existente.
- Si la cola requiere una entidad independiente, debe justificarse; no se asume por defecto.

El enum exacto y la máquina de estados se definirán en implementación, respetando estas distinciones y el historial append-only.

### Compatibilidad con D-02

- Las reservas con barbero asignado respetan el protocolo de mutex de D-02.
- Las asignaciones posteriores y reasignaciones validan los intervalos involucrados.
- Los bloqueos de varios barberos se adquieren en orden determinista.
- Los cambios de asignación son transaccionales.
- Se mantiene la protección frente a solapamientos y concurrencia.
- Los walk-ins sin barbero no generan bloqueos de agenda.
- D-16 no modifica retroactivamente D-02; solo documenta las adaptaciones necesarias para la asignación por servicio.

### Asignación y ejecución

Se distinguen al menos:

- barbero inicialmente asignado;
- barbero actualmente asignado;
- barbero que realmente ejecutó el servicio.

Se conserva el historial de reasignaciones cuando sea necesario para auditoría y atribución. Una reasignación no puede sobrescribir silenciosamente la información histórica de quién ejecutó un servicio.

### Ventas y comisiones

- Se mantiene la comisión por `appointment_item`.
- La comisión se atribuye conforme a las reglas aprobadas y al barbero que corresponda según la ejecución efectiva.
- Se conservan snapshots de reglas, porcentajes, importes y resultados económicos.
- Los cambios de asignación no modifican comisiones ya devengadas o liquidadas.
- Se mantiene compatibilidad con una venta por cita y pagos parciales.
- No se mezcla el barbero asignado con el barbero que ejecutó el servicio.

La base y el redondeo de la comisión siguen sujetos a D-04 y D-05. La fuente formal de la comisión está aprobada con condiciones en D-22. La venta única por cita ya está aprobada con condiciones en D-21. D-18 fija moneda, precisión, tratamiento del impuesto y snapshots; no aprueba la base de comisión.

### Integridad y restricciones

Se deben impedir en backend y, cuando sea posible, en persistencia:

- asignaciones a barberos de otro tenant;
- asignaciones incompatibles con la sucursal;
- asignaciones a barberos inactivos;
- servicios incompatibles con el barbero;
- duplicidad de asignaciones activas cuando no estén permitidas;
- estados de cita e ítem contradictorios.

No se asume que las validaciones de frontend garanticen integridad.

### Capacidad y recursos compartidos

- La disponibilidad de barberos y la capacidad de sucursal son conceptos separados.
- No se asume que el número de barberos equivale a la capacidad total de atención.
- No se implementan recursos compartidos avanzados en el MVP sin una necesidad demostrada.
- Los límites del MVP deben documentarse para permitir evolución futura sin invalidar el modelo aprobado.
- El modelo concreto de capacidad de sucursal queda pendiente de implementación y no se inventa en esta fase.
- Si un servicio no requiere barbero y depende de una capacidad de sucursal no modelada, no se habilita en el MVP.

### Consecuencias en el modelo de datos

- `appointments` no incorpora `barber_id`.
- `appointment_items.barber_id` es nullable solo cuando el estado lo permite.
- `appointment_items.blocking_start_at` y `blocking_end_at` son nullable para ítems sin asignación que no bloquean agenda.
- Se requiere historial de asignaciones o un mecanismo equivalente para auditoría.
- Se requiere distinguir barbero asignado y barbero ejecutor en la información de venta/comisión.
- La capacidad de sucursal y la cola requieren definición de implementación; no se crean tablas en esta fase.

### Dependencias

- **D-01:** aislamiento por tenant y validación de sucursal.
- **D-02:** exclusión y concurrencia para asignaciones con barbero.
- **D-04 y D-05:** base y redondeo de comisiones.
- **D-14:** cliente mínimo del walk-in.
- **D-18:** moneda, precisión, impuesto y snapshots monetarios.
- **D-21:** una venta por cita en el MVP; aprobada con condiciones.
- **D-22:** fuente formal de la comisión; aprobada con condiciones.

### Condiciones restantes

1. Definir el enum y la máquina de estados de cita e ítem, sin transiciones inválidas.
2. Definir el historial de asignaciones y la distinción asignado/ejecutor.
3. Definir el modelo mínimo de capacidad de sucursal o mantener fuera del MVP las operaciones que lo requieran.
4. Resolver si un mismo servicio puede requerir varios barberos; el modelo aprobado cubre un barbero por ítem y varios ítems por cita.
5. Implementar las condiciones de D-22 para la fuente de comisión; D-21 ya está aprobada con condiciones.
6. Definir las pruebas de asignación, reasignación, ejecución, aislamiento y concurrencia.
7. Documentar las adaptaciones de D-02 en el ADR cuando se autorice.

### Estado de aprobación

**APROBADA CON CONDICIONES.** El modelo de asignación por servicio y los walk-ins sin barbero están aprobados. Los detalles dependientes de las condiciones de D-21, de D-22, de la capacidad de sucursal y de la implementación de estados e historial permanecen pendientes.

---

## D-18 — Moneda, importes, impuestos y precisión monetaria

**Estado:** APROBADA CON CONDICIONES
**Fecha de registro:** 2026-11-17
**Prioridad:** P0
**Alternativa elegida:** B — caja comercial fiscalmente preparada, sin fiscalidad activa ni facturación electrónica en el MVP.

### Enunciado definitivo

Se aprueba:

- Una moneda por tenant en el MVP.
- MXN como moneda inicial recomendada, sin hardcodearla en el modelo.
- Código ISO 4217.
- Importes en unidades menores enteras.
- Tasas en puntos base o escala equivalente versionada.
- Prohibición de `FLOAT` y `DOUBLE` para dinero, descuentos, tasas y comisiones.
- Moneda congelada por venta, pago, reembolso y comisión.
- Sin conversión FX ni multi-moneda en MVP.
- Precio de catálogo con impuestos incluidos por defecto, configurable por servicio.
- Impuestos desactivados hasta validación profesional.
- Snapshots históricos por venta y línea.
- Pagos, anticipos, pagos parciales y reembolsos como operaciones separadas, auditables e idempotentes.
- Reglas deterministas de redondeo.
- La venta única por cita fue aprobada en D-21 con condiciones; D-18 no la aprueba.

La aprobación comprende la arquitectura monetaria, moneda única por tenant, precisión, redondeo comercial, snapshots, pagos y reembolsos. No reabre D-16 ni las decisiones de comisión.

### Estado fiscal e impuesto cero

No se representa la ausencia de configuración fiscal únicamente con `tax_rate_bps = 0`. Se distinguen conceptualmente:

- impuestos desactivados o no configurados;
- tasa de impuesto explícitamente igual a cero;
- clasificaciones o tratamientos fiscales especiales que requieran validación profesional.

Reglas:

- Una tasa cero no se interpreta automáticamente como exención.
- El snapshot de cada línea conserva el estado de configuración fiscal y los datos aplicables al momento de la venta.
- El nombre exacto de los campos se define en implementación; la distinción es obligatoria.
- No se activan impuestos ni facturación fiscal sin validación de un contador o asesor fiscal mexicano.

### Moneda y precisión

- Una moneda por tenant; MXN inicial recomendada.
- ISO 4217, sin asumir que todas las monedas tienen dos decimales.
- Unidades menores enteras y tasas en puntos base.
- Cálculos intermedios con aritmética entera o racional; redondeo solo en límites definidos.
- Importes negativos no corrigen una venta; pagos, reembolsos y ajustes son registros separados.
- La moneda es inmutable después de la primera operación financiera.

### Precios e impuestos

- Precio de catálogo con impuesto incluido por defecto, configurable por servicio.
- Tasa o clasificación fiscal por concepto; no una tasa global obligatoria.
- `tax_included`, tasa, clasificación y estado fiscal se congelan en la línea.
- Impuesto en 0 en MVP significa “no activado”, no “exento”.
- Descuentos antes de impuesto o sobre precio final según `tax_included`.
- Propinas separadas del precio, impuestos y comisiones.

### Redondeo

- Mitad hacia arriba para impuestos, descuentos y comisiones, aplicada una sola vez en el límite definido.
- Impuesto calculado por línea; impuesto de venta = suma de impuestos de línea.
- Total de venta = suma de totales de línea.
- Descuentos globales distribuidos por mayor resto.
- Desempate por clave estable e inmutable de línea, no por orden visual ni posición temporal.
- Sin redondeo repetido entre pasos intermedios.
- Cualquier ajuste de efectivo o total se registra explícitamente como `rounding_adjustment_minor`; no se oculta.

### Ejemplo corregido

> Ejemplo con tasa ilustrativa del 10%. No es una tasa fiscal real ni una recomendación tributaria.

Dos servicios:

- Servicio A: bruto 250.00; descuento 25.00; total 225.00.
- Servicio B: bruto 180.00; descuento 0.00; total 180.00.
- Bruto de venta: 250.00 + 180.00 = 430.00.
- Descuento de venta: 25.00.
- Total de venta: 430.00 − 25.00 = 405.00.
- Suma de líneas: 225.00 + 180.00 = 405.00.

Desglose con impuesto incluido:

| Línea | Total | Base | Impuesto |
|---|---:|---:|---:|
| Servicio A | 225.00 | 204.55 | 20.45 |
| Servicio B | 180.00 | 163.64 | 16.36 |
| **Venta** | **405.00** | **368.19** | **36.81** |

`368.19 + 36.81 = 405.00`. Todos los ejemplos deben cuadrar y permitir reconstruir la operación.

### Cobros, reembolsos y saldos

Se separan conceptualmente:

- total de venta;
- total cobrado históricamente;
- total reembolsado;
- cobro neto;
- saldo pendiente.

Reglas:

- No se usa `pagado` de forma ambigua. Si se conserva `paid_minor`, debe definirse como cobro neto o dividirse en campos inequívocos.
- Un reembolso no elimina ni modifica el cobro original.
- El reembolso es una operación independiente, idempotente y auditable.
- No puede exceder el importe efectivamente cobrado ni el importe reembolsable de la línea.
- El reembolso de un servicio conserva su descuento e impuesto originales.
- Pagos y reembolsos usan transacción, bloqueo de la venta e idempotencia.

### Snapshots históricos

Se conserva, según corresponda, por venta y línea:

- moneda y precisión;
- precio original;
- descuentos;
- base gravable;
- estado y clasificación fiscal;
- tasa aplicada;
- indicador de impuesto incluido;
- impuesto calculado;
- total;
- versión de reglas de redondeo.

Los cambios futuros de catálogo, configuración fiscal o moneda no alteran operaciones históricas.

### Cambio de moneda

- La moneda es inmutable después de la primera operación financiera.
- Un cambio futuro requiere migración administrativa controlada, con fecha de corte.
- Las operaciones históricas conservan su moneda original; no se convierten automáticamente.
- Se contemplan citas futuras, anticipos, saldos abiertos y comisiones pendientes.
- No se mezclan monedas dentro de una misma venta.
- Los reportes se segmentan por moneda.

### Comisiones

D-18 no aprueba la base definitiva ni el redondeo de comisiones. D-04 y D-05 siguen pendientes; D-22 ya está aprobada con condiciones para el ledger de comisión.

La arquitectura debe permitir:

- snapshots de base, tasa, regla, moneda y resultado;
- ajustes compensatorios por reembolsos;
- separación entre barbero asignado y ejecutor;
- conservación de comisiones devengadas o liquidadas;
- no asumir que la comisión se calcula sobre el total cobrado.

### Propinas

- Las propinas se mantienen separadas del precio, impuestos y comisiones.
- Su activación y tratamiento quedan sujetos a D-06.
- D-18 no adelanta ni aprueba D-06.

### Frontera fiscal

- No se activan impuestos ni facturación fiscal sin validación de un contador o asesor fiscal mexicano.
- El registro comercial de una venta, el registro de pagos y el cálculo de impuestos no se presentan como cumplimiento de obligaciones fiscales ni como emisión de CFDI.
- CFDI, cancelaciones, sustituciones, retenciones y datos fiscales quedan fuera del MVP.
- No se inventan tasas, exenciones ni obligaciones.

### Consecuencias en el modelo de datos

- `tenants` con moneda y precisión configurables; MXN inicial.
- `sales` con moneda, totales, impuestos, cobros, reembolsos y snapshot de reglas.
- `sale_items` con precio original, descuento, base, estado fiscal, tasa, `tax_included`, impuesto y total.
- `payments` y `refunds` como registros separados, idempotentes y auditables.
- `commission_entries` con base, tasa, regla, moneda y resultado.
- Estados fiscales distintos de la tasa; no se usa solo `tax_rate_bps = 0`.
- No se crean tablas ni migraciones en esta fase.

### Integridad

- `suma(total_línea) = total_venta`.
- `suma(descuento_línea) = descuento_venta`.
- `suma(impuesto_línea) = impuesto_venta`.
- `cobro_neto = suma(cobros) − suma(reembolsos)`.
- `saldo = total_venta − cobro_neto`.
- `reembolsado ≤ cobrado`.
- `reembolsado_línea ≤ total_línea`.
- Moneda consistente entre venta, líneas, pagos, reembolsos y comisiones.
- Pagos y reembolsos no modifican la venta original.

### Dependencias

- **D-04:** base de comisión.
- **D-05:** redondeo de comisiones y puntos.
- **D-06:** propinas.
- **D-11:** cambios de plan y prorrateos.
- **D-17:** precios por sucursal.
- **D-20:** datos fiscales, privacidad y retención.
- **D-21:** una venta por cita; aprobada con condiciones.
- **D-22:** fuente formal de la comisión; aprobada con condiciones.

### Condiciones restantes

1. Definir los campos y estados de configuración fiscal distintos de la tasa.
2. Definir los campos inequívocos de cobro histórico, reembolso, cobro neto y saldo.
3. Implementar snapshots por venta y línea.
4. Implementar distribución por mayor resto con clave estable e inmutable.
5. Definir la migración controlada de moneda y el tratamiento de saldos y comisiones pendientes.
6. Mantener D-04, D-05 y D-06 pendientes; D-21 y D-22 ya están aprobadas con condiciones.
7. Validar profesionalmente cualquier activación fiscal.
8. Definir pruebas de precisión, redondeo, pagos, reembolsos, snapshots y cambio de moneda.

### Estado de aprobación

**APROBADA CON CONDICIONES.** La arquitectura monetaria y los snapshots están aprobados. La venta única por cita ya está aprobada con condiciones en D-21. D-22 ya aprueba el ledger de comisión con condiciones. La activación fiscal, la base y el redondeo de comisiones y las propinas dependen de validación profesional y de D-04, D-05 y D-06.

---

## D-21 — Una venta por cita en el MVP

**Estado:** APROBADA CON CONDICIONES
**Fecha de registro:** 2026-11-17
**Prioridad:** P0
**Alternativa elegida:** A — una cita genera como máximo una venta.

### Enunciado definitivo

Se aprueba una venta por cita en el MVP:

- una cita puede tener cero o una venta;
- una venta asociada a una cita pertenece exclusivamente a esa cita;
- una venta puede contener varias líneas;
- una venta puede tener múltiples pagos, anticipos y reembolsos;
- se permiten ventas independientes sin cita con `appointment_id = NULL`;
- los walk-ins registrados como citas conservan su relación con la cita correspondiente.

La venta es la unidad de cobro; el pago es una operación separada. Varios pagos, varios barberos o varios servicios no justifican varias ventas.

D-21 no reabre D-16 ni D-18. D-22 se aprobó por separado con condiciones; D-21 no resuelve D-03, D-04, D-05 o D-06.

### Restricciones de unicidad

- `UNIQUE (tenant_id, appointment_id)` en `sales`.
- La restricción permite múltiples ventas independientes con `appointment_id = NULL`, conforme al comportamiento de MySQL.
- Cada `appointment_item_id` puede originar como máximo una línea de venta en el MVP.
- La unicidad de línea se implementa con una restricción apropiada, por ejemplo `UNIQUE (tenant_id, appointment_item_id)` cuando el valor no sea nulo.
- No se permite una segunda venta para una cita cuya venta anterior haya sido anulada o cancelada.
- No se divide un mismo ítem de cita en varias líneas de venta.

**Límites documentados:**

- La unicidad de venta también impide una reemisión mediante una segunda venta.
- La corrección se realiza con ajustes, reembolsos u operaciones compensatorias auditables.
- La unicidad de línea impide duplicar la facturación del mismo ítem, pero no sustituye la idempotencia de pagos ni la validación de totales.
- La restricción única no demuestra por sí sola la consistencia de tenant, sucursal o cliente.

### Integridad financiera e histórica

- No se permite duplicidad de ventas por solicitudes repetidas.
- La creación y finalización de la venta son idempotentes y transaccionales.
- Se bloquea la cita durante la creación o recuperación de la venta.
- La restricción única es la última defensa; si hay conflicto, se recupera la venta existente.
- No se permiten asociaciones entre tenants diferentes.
- Cada línea debe corresponder a un `appointment_item` de la cita de su venta.
- No se borran ni sobrescriben ventas, líneas, pagos o reembolsos históricos.
- Las correcciones se registran mediante operaciones compensatorias auditables.
- Una venta cancelada o anulada permanece en el historial y no se reemplaza por otra.

### Anticipos y ciclo de vida

Un anticipo se registra como pago de una venta identificable. No se espera a que todos los servicios hayan sido ejecutados y no se crea una segunda venta. La venta puede crearse en el primer evento financiero o al iniciar/finalizar la ejecución, nunca por un hold ni por una reserva todavía sin operación financiera.

Estados conceptuales de la venta:

- **Abierta:** existe la venta, puede recibir pagos, anticipos y reembolsos, y sus líneas pueden ajustarse con trazabilidad antes del cierre.
- **Cerrada:** los servicios están finalizados o cancelados y los totales quedan congelados; solo se admiten pagos, reembolsos y ajustes compensatorios.
- **Cancelada o anulada:** la venta queda inválida como operación activa, pero permanece en el historial; los importes se resuelven con reembolsos o compensaciones.

Transiciones:

- No se crea venta por un hold.
- La venta se crea como abierta en el primer evento financiero o al iniciar/finalizar la ejecución.
- Abierta → cerrada cuando los ítems están finalizados o cancelados y los totales están conciliados.
- Abierta → cancelada cuando se anula la venta completa antes del cierre.
- Cerrada → cancelada solo mediante una anulación auditada; no se reabre ni se reemite con otra venta.
- Una cancelación de línea no equivale a cancelar la venta completa.
- Una venta cancelada no se reabre ni se sustituye por una segunda venta.

Los nombres exactos del enum y los detalles de la máquina de estados se definirán en implementación, respetando estas transiciones.

### Comisiones

- Se mantiene la relación de comisiones con los ítems.
- La atribución corresponde al ejecutor conforme a D-16.
- D-21 no resuelve ni modifica D-04, D-05 ni D-22.
- D-22 ya define el ledger de comisión con condiciones; la base y el devengo dependen de D-04 y el redondeo de D-05.
- Un anticipo o un pago no crea por sí solo una comisión devengada.
- Los reembolsos no borran la comisión original; cualquier ajuste se rige por D-04 y D-22.

### Restricciones de datos

- `sales.appointment_id` nullable, inmutable y con `UNIQUE (tenant_id, appointment_id)`.
- `sales` conserva moneda, totales, cobros, reembolsos y snapshots conforme a D-18.
- `sale_items` puede tener varias líneas por venta; `appointment_item_id` nullable y único cuando no sea nulo.
- La línea debe pertenecer a la cita de la venta; se requiere FK compuesta, columna de apoyo o validación transaccional equivalente.
- `payments` y `payment_refunds` se relacionan con la venta; no son ventas.
- `sale_adjustments` registra correcciones sin editar la venta original.
- `commission_entries` mantiene contexto de venta y vínculo al ítem; la fuente formal sigue en D-22.
- Las claves foráneas deben incluir `tenant_id` o una validación equivalente para impedir cruces entre tenants.
- No se eliminan ventas, líneas, pagos, reembolsos ni ajustes.
- No se crean tablas ni migraciones en esta fase.

### Fuera del MVP

- Varias ventas por cita.
- Split billing.
- Una venta que agrupe varias citas.
- División de un mismo ítem de cita en múltiples líneas de venta.
- Reemisión mediante una segunda venta para la misma cita.
- Ventas separadas por sucursal dentro de una misma cita.
- Facturación fiscal o CFDI.

Estas capacidades requieren una decisión arquitectónica posterior.

### Dependencias

- **D-02:** el hold no crea venta.
- **D-03:** cancelación, no-show y penalizaciones siguen pendientes.
- **D-04 y D-05:** base y redondeo de comisiones.
- **D-06:** propinas.
- **D-14:** cliente y walk-ins.
- **D-16:** ítems, ejecutor y asignación.
- **D-17:** snapshot de precio por sucursal.
- **D-18:** moneda, pagos, reembolsos, saldos y snapshots.
- **D-22:** fuente formal de la comisión.

### Condiciones restantes

1. Definir el enum y la máquina de estados de la venta.
2. Definir la restricción exacta que garantiza que una línea pertenece a la cita de su venta.
3. Definir la imputación de anticipos y pagos por línea conforme a D-18.
4. Definir el tratamiento de reembolsos posteriores al cierre.
5. Definir la corrección de una venta sin reemisión.
6. Mantener D-03, D-04, D-05 y D-06 pendientes; D-22 ya está aprobada con condiciones.
7. Definir pruebas de idempotencia, concurrencia, tenant, sucursal, línea y cancelación.
8. Documentar D-21 en el ADR cuando el propietario lo autorice.

### Estado de aprobación

**APROBADA CON CONDICIONES — ALTERNATIVA A.** La cardinalidad, la unicidad, la integridad histórica, el manejo de anticipos y el alcance del MVP están aprobados. La máquina exacta de estados, la imputación por línea y las correcciones dependen de implementación. La comisión se rige por D-22 y por las decisiones pendientes D-04, D-05 y D-06.

---

## D-22 — Fuente de la comisión

**Estado:** APROBADA CON CONDICIONES — ALTERNATIVA C
**Fecha de registro:** 2026-11-18
**Prioridad:** P0
**Alternativa elegida:** C — ledger independiente de comisiones.

### Enunciado definitivo

Se aprueba `commission_entries` como registro principal e histórico de las comisiones. La comisión no dependerá exclusivamente de la cita, de la venta ni de los pagos.

Cada registro conserva, según corresponda:

- tenant;
- ítem de cita ejecutado;
- barbero ejecutor;
- venta asociada, cuando exista;
- línea de venta asociada, cuando exista;
- regla de comisión aplicada;
- snapshot de la regla;
- base de cálculo;
- tasa o cantidad aplicada;
- moneda;
- resultado monetario;
- versión de precisión y redondeo;
- fechas relevantes;
- estado y trazabilidad.

### Relación con la ejecución

- `appointment_item_id` es obligatorio para una comisión base en el MVP.
- `barber_id` identifica al ejecutor real.
- El barbero inicialmente asignado no sustituye automáticamente al ejecutor.
- Una reasignación posterior no modifica una comisión histórica.
- No se generan comisiones por servicios no ejecutados.
- Se mantiene compatibilidad con D-16.

### Duplicados e idempotencia

- Una comisión base como máximo por ítem ejecutado en el MVP.
- Se implementa una restricción de unicidad apropiada, equivalente a `UNIQUE (tenant_id, appointment_item_id)`, si el modelo definitivo confirma esa cardinalidad.
- Los ajustes no crean una segunda comisión base.
- Las solicitudes repetidas no duplican comisiones ni liquidaciones.
- Las operaciones son transaccionales y seguras ante concurrencia.

### Relación financiera

- `sale_id` y `sale_item_id` son referencias opcionales.
- Cuando existan, deben pertenecer al mismo tenant.
- La línea de venta debe corresponder al ítem de cita relacionado.
- No se asume que una comisión se genera necesariamente al cobrar.
- No se asume que una comisión se liquida cuando se genera.
- No se confunden pagos del cliente con liquidaciones al barbero.
- Las ventas directas sin ítem de cita no generan comisiones automáticas en el MVP, salvo decisión posterior expresa.

### Ajustes y reembolsos

`commission_adjustments` registra correcciones, reversiones, ajustes por reembolsos, diferencias por errores y otros movimientos compensatorios autorizados.

Cada ajuste referencia su comisión original y conserva motivo, importe, moneda, fecha, autor y trazabilidad. No se elimina ni sobrescribe la comisión original.

Un reembolso no genera automáticamente una reversión de comisión: esa política permanece sujeta a D-04. Cuando D-04 determine que corresponde un ajuste, este se registra como movimiento compensatorio independiente.

### Liquidaciones

Se mantienen entidades separadas:

- `commission_settlements`;
- `commission_settlement_items`.

Se permiten liquidaciones parciales y completas. Cada liquidación conserva:

- barbero beneficiario;
- tenant;
- fecha;
- moneda;
- importe liquidado;
- detalle de las comisiones afectadas;
- referencia a los registros originales;
- autor y auditoría;
- estado y trazabilidad.

Se impide liquidar más saldo del disponible. Los registros históricos de liquidación no se eliminan ni se sobrescriben destructivamente. Los ajustes posteriores a una liquidación se conservan como movimientos independientes y se reflejan en el saldo correspondiente.

### Casos que siguen pendientes

No se resuelven por inferencia:

- **D-04:** base de cálculo, momento de devengo, prioridad y política ante reembolsos.
- **D-05:** precisión y redondeo.
- **D-06:** tratamiento de propinas.

La política para servicios ejecutados sin venta queda expresamente pendiente. La arquitectura representa el registro operativo y financiero sin imponer una política económica no aprobada. Si D-04 determina una base de caja, se evalúan eventos de devengo append-only vinculados a la comisión existente; no se crea una segunda comisión base por el mismo ítem.

### Integridad y seguridad

- Todas las relaciones respetan el aislamiento por tenant.
- Se validan las referencias entre comisión, barbero, cita, venta y línea de venta.
- No se permiten referencias cruzadas entre barberías.
- Los snapshots originales son inmutables.
- Las correcciones son compensatorias.
- Se mantiene auditoría e idempotencia.
- Se definen pruebas de concurrencia, duplicidad, reembolsos, liquidaciones parciales y ajustes posteriores.

### Modelo conceptual

| Entidad | Función |
|---|---|
| `commission_entries` | Registro principal e histórico de la comisión, con referencias operativas y financieras y snapshots. |
| `commission_adjustments` | Correcciones y movimientos compensatorios sin editar la entrada original. |
| `commission_accrual_events` | Devengo append-only por pago, solo si D-04 elige base de caja. |
| `commission_settlements` | Cabecera de liquidación al barbero, separada de la comisión. |
| `commission_settlement_items` | Detalle de las comisiones y ajustes incluidos en cada liquidación. |

No se crean tablas ni migraciones en esta fase. El modelo es conceptual y no autoriza implementación.

### Dependencias

- **D-04:** base, devengo, prioridad y política de reembolsos.
- **D-05:** precisión y redondeo.
- **D-06:** propinas.
- **D-16:** ejecución, asignación y ejecutor; no se reabre.
- **D-18:** moneda, precisión, impuestos y snapshots; no se reabre.
- **D-21:** venta y línea; no se reabre.

### Condiciones restantes

1. Definir con D-04 la base, el momento de devengo, la prioridad y la política de reembolsos.
2. Definir con D-05 la precisión, el redondeo y su versión.
3. Definir con D-06 el tratamiento de propinas.
4. Resolver la política de servicios ejecutados sin venta.
5. Confirmar la cardinalidad definitiva y la restricción única de la comisión base.
6. Definir las restricciones exactas de liquidación parcial y saldo disponible.
7. Definir idempotencia, concurrencia, auditoría y pruebas.
8. Documentar D-22 en ADR solo cuando el propietario lo autorice.

### Estado de aprobación

**APROBADA CON CONDICIONES — ALTERNATIVA C.** El ledger independiente, la atribución al ejecutor, las referencias financieras opcionales, los snapshots, los ajustes compensatorios y la separación de liquidaciones están aprobados. D-04, D-05 y D-06 mantienen sus propias decisiones; D-16, D-18 y D-21 no se reabren.

---

## 5. Lo que no se registra como aprobado

- D-03 a D-06, D-08 a D-13, D-15, D-17, D-19 y D-20 no tienen respuesta expresa en esta fase.
- D-02, D-14, D-16, D-18 y D-21 mantienen condiciones delimitadas; D-22 se registró arriba con aprobación condicionada.
- No se crean ADR definitivos todavía.
- D-07 podrá llevar ADR cuando se cierre el paquete documental o el propietario lo solicite.

---

## 6. Nota de cierre condicionado

La Fase 0.6.4 registra un cierre condicionado de la arquitectura base. Este documento no cambia las decisiones aprobadas ni sus condiciones, y no incorpora las 14 decisiones pendientes.

D-04, D-05 y D-06 no se aprueban por aparecer como dependencias de D-22. Las condiciones de D-02, D-14, D-16, D-18, D-21 y D-22 siguen siendo gates de implementación hasta que exista evidencia verificable.
