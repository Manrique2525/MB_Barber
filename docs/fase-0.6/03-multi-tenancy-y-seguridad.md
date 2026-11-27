# Fase 0.6 — Multi-tenancy y seguridad

## 1. Modelo de aislamiento

**Decisión propuesta:** base de datos compartida, tenant lógico por barbería y discriminador `tenant_id` obligatorio en toda tabla operativa.

- `tenants` representa la barbería y es la raíz de aislamiento.
- `branches` representa sucursales dentro del tenant.
- `users` es identidad global; no pertenece a un tenant.
- `tenant_memberships` relaciona usuarios con barberías.
- `customers` es un perfil del tenant; puede enlazar a un usuario global.
- `platform_admins` es un plano separado y no usa roles de tenant.

No se propone una base de datos por tenant ni un esquema por tenant en esta etapa. La razón es costo operativo, migraciones múltiples y complejidad de reportes de plataforma. El aislamiento se refuerza con controles de aplicación y de base de datos.

## 2. Identificadores

- Clave primaria interna: `BIGINT UNSIGNED`.
- Identificador público: `public_id CHAR(26)` ULID, único y no secuencial.
- Exposición externa: siempre `public_id` o token opaco; nunca el ID interno.
- Rutas Laravel: binding por `public_id` dentro del tenant resuelto.
- `tenant_id` no se acepta desde el cliente; lo establece el contexto del servidor.
- La tarjeta de lealtad usa un token aleatorio de alta entropía; se almacena un hash HMAC para búsqueda, no el token en claro.

Los IDs internos pueden aparecer en logs y tablas, pero no en URLs, props Inertia, exportaciones ni APIs públicas.

## 3. Contexto de tenant

### Resolución

1. El guard identifica al actor (`web`, `customer` o `platform`).
2. Para `/app/{tenantSlug}`, se resuelve el tenant y se verifica membership activa.
3. Para `/b/{tenantSlug}`, se resuelve un tenant activo para reservación pública.
4. La sucursal se resuelve desde la ruta o desde una selección validada contra el tenant y el alcance del usuario.
5. Se construye un objeto inmutable `TenantContext` con tenant, membership, actor, sucursal activa y permisos efectivos.
6. Las capas inferiores reciben el contexto; no leen `tenant_id` de la petición.

### Regla de fallo cerrado

Los modelos tenant-aware deben lanzar excepción si se consultan sin contexto. No se permite un modo “sin tenant” implícito en rutas de barbería. Las tareas de plataforma usan un contexto explícito de plataforma y no pueden consultar datos operativos sin una acción autorizada y auditada.

### Super Admin

El panel `/platform` usa un guard y un contexto distintos. No comparte sesión con el panel de barbería. No existe un endpoint de tenant que pueda otorgar `platform_admins`. Cualquier acceso de soporte a datos de un tenant debe ser una capacidad separada, explícita, auditada y, preferentemente, de solo lectura.

## 4. Defensa en profundidad

| Capa | Control | Qué evita |
|---|---|---|
| Identidad | Guard y sesión separados | Confusión entre actor de tenant y plataforma |
| Contexto | Middleware de tenant obligatorio | Consultas sin tenant |
| Autorización | Policies + permisos + sucursal | Acceso a recurso ajeno con permiso válido |
| Consulta | Global scope + filtro explícito | Olvido de `where tenant_id` |
| Integridad | FKs compuestas `(tenant_id, id)` | Relaciones cruzadas entre tenants |
| Exposición | ULID y tokens opacos | Enumeración e IDOR trivial |
| Asincronía | Jobs con `tenant_id` y middleware | Procesamiento sin contexto |
| Caché | Claves con tenant | Colisión de datos |
| Archivos | Disco privado y prefijo por tenant | Acceso directo a archivos |
| Auditoría | Logs inmutables por tenant | Falta de trazabilidad |
| Pruebas | Matriz negativa A/B | Regresiones de aislamiento |

### Por qué no basta un Global Scope

Un global scope puede ser desactivado con `withoutGlobalScopes`, no cubre `DB::table`, no protege jobs que deserializan datos y no impide relaciones cruzadas. Se usará como una capa, no como la única.

## 5. Amenazas y controles

### 5.1 IDOR

**Escenario:** un usuario cambia `/app/tenant-a/citas/{publicIdDeTenantB}`.

**Controles:**
- binding por `public_id`;
- consulta con `tenant_id` del contexto;
- policy sobre la cita y la sucursal;
- si no pertenece, respuesta 404 sin revelar existencia;
- prueba negativa con dos tenants.

### 5.2 Identificadores manipulados

**Escenario:** el frontend envía `tenant_id` o `branch_id` de otra barbería.

**Controles:**
- el backend ignora cualquier tenant enviado;
- branch se valida contra tenant y membership;
- Form Request no acepta `tenant_id`;
- FKs compuestas fallan si se intenta una relación cruzada.

### 5.3 Consulta sin filtro

**Escenario:** un reporte usa `DB::table('sales')` sin tenant.

**Controles:**
- revisión de código para `DB::table` y SQL crudo;
- query objects obligatorios para reportes;
- tests de aislamiento sobre reportes y exportaciones;
- logging de consultas sin contexto en desarrollo;
- checklist de revisión.

### 5.4 Relaciones entre tenants

**Escenario:** una cita del tenant A referencia un servicio del tenant B.

**Controles:**
- cada tabla tenant-owned tiene `UNIQUE (tenant_id, id)`;
- FKs compuestas `(tenant_id, service_id)` hacia `(tenant_id, id)`;
- validación de pertenencia en la acción;
- pruebas de integridad referencial.

### 5.5 Jobs sin contexto

**Escenario:** un job de recordatorio se ejecuta con el tenant equivocado.

**Controles:**
- payload incluye `tenant_id`;
- middleware `TenantAware` reconstruye contexto;
- el job verifica que la entidad pertenece al tenant;
- falla cerrado si el tenant está suspendido o falta;
- idempotency key por job lógico.

### 5.6 Caché compartida

**Escenario:** la clave `services:active` devuelve servicios del último tenant.

**Controles:**
- claves `tenant:{tenant_id}:...`;
- prohibición de caché global para datos operativos;
- invalidación por tenant;
- TTL corto en datos sensibles;
- pruebas con dos tenants y mismas claves lógicas.

### 5.7 Archivos

**Escenario:** una URL de comprobante de Tenant A se comparte con un usuario de Tenant B.

**Controles:**
- disco privado;
- ruta `tenants/{tenant_public_id}/...`;
- descarga mediante controlador con policy;
- URLs firmadas de corta duración;
- validación de MIME y tamaño;
- antivirus cuando se habilite carga de archivos;
- nunca URL pública directa.

### 5.8 APIs

**Escenario:** token de un tenant consulta endpoint de otro.

**Controles:**
- tenant en la ruta o resuelto por token;
- abilities/permisos por acción;
- rate limit por tenant y actor;
- sin `tenant_id` en body;
- respuestas 404 para recursos no visibles.

### 5.9 Procesos programados

**Escenario:** un comando recorre tenants y deja el contexto del anterior.

**Controles:**
- iterar tenants y ejecutar `TenantContext::run($tenant, fn () => ...)`;
- limpiar contexto en `finally`;
- aislar errores por tenant;
- logs con tenant y comando;
- no usar `withoutGlobalScopes` como atajo.

### 5.10 Reportes y exportaciones

**Escenario:** un CSV incluye ventas de otra barbería.

**Controles:**
- query object con tenant obligatorio;
- exportación generada bajo contexto;
- nombre de archivo opaco;
- descarga firmada y auditada;
- pruebas con datos de dos tenants;
- límites de filas y rate limit.

### 5.11 Notificaciones

**Escenario:** un recordatorio se envía al cliente de otro tenant.

**Controles:**
- job con tenant y entidad;
- verificación de pertenencia;
- plantilla del tenant;
- preferencias y consentimiento del tenant correcto;
- registro de entrega con tenant.

### 5.12 Super Admin

**Escenario:** un administrador de barbería intenta asignarse un rol de plataforma.

**Controles:**
- `platform_admins` fuera del RBAC de tenant;
- endpoint de asignación solo en `/platform`;
- MFA obligatorio;
- auditoría;
- ningún permiso `platform.*` asignable desde roles de tenant;
- pruebas de elevación.

## 6. Límites del aislamiento

No se debe afirmar aislamiento absoluto. Los límites son:

- un error de código puede omitir el filtro;
- SQL crudo puede evadir scopes;
- credenciales de base de datos comprometidas pueden leer todo;
- una mala política de archivos puede exponer objetos;
- una exportación mal construida puede mezclar filas;
- un job mal diseñado puede usar un tenant incorrecto;
- el Super Admin con acceso de soporte puede ver datos por diseño.

La mitigación es defensa en profundidad, revisión, pruebas negativas, mínimo privilegio, auditoría y separación de deberes. La base de datos no implementa row-level security como en PostgreSQL; la integridad se refuerza con FKs compuestas y controles de aplicación.

## 7. Matriz de pruebas negativas

| Caso | Actor | Acción | Resultado esperado |
|---|---|---|---|
| T1 | Usuario Tenant A | Consulta cita de Tenant B por ULID | 404/403 sin datos |
| T2 | Usuario Tenant A | Envía `tenant_id` de Tenant B | Ignorado o rechazado |
| T3 | Usuario Tenant A | Usa servicio de Tenant B en cita | Rechazo de validación/FK |
| T4 | Usuario Tenant A | Descarga archivo de Tenant B | 404/403 |
| T5 | Job con tenant B | Procesa cita de Tenant A | Falla cerrada |
| T6 | Caché con misma clave lógica | Consulta A y B | Datos distintos |
| T7 | Reporte Tenant A | Exporta ventas | Solo filas de A |
| T8 | Admin Tenant A | Intenta crear platform admin | Rechazo |
| T9 | Barbero | Consulta comisiones de otro barbero | Rechazo o vista agregada autorizada |
| T10 | Cliente | Consulta cita de otro cliente | 404/403 |
| T11 | Usuario sin membership | Accede a `/app/tenant-a` | Rechazo |
| T12 | Usuario suspendido | Accede a la app | Rechazo |
| T13 | Super Admin sin soporte | Accede a operación de tenant | Rechazo |
| T14 | Exportación manipulada | Cambia filtro de branch | Solo sucursales autorizadas |
| T15 | Job duplicado | Reintenta pago/canje | Una sola aplicación |

## 8. Controles operativos

- Base de datos con usuario de aplicación de mínimo privilegio; sin `DROP` ni administración.
- Migraciones revisadas por el responsable de base de datos.
- Copias de seguridad cifradas y restauración probada.
- Secretos fuera del repositorio.
- Rotación de credenciales.
- Revisión de logs sin PII.
- Alertas de accesos denegados anómalos.
- Auditoría de cambios de roles, planes y configuraciones.
- Revisión periódica de memberships y accesos.

## 9. Criterio de aceptación de aislamiento

Se considerará aceptable cuando:

1. todas las tablas operativas tengan `tenant_id`;
2. las relaciones críticas usen FKs compuestas;
3. las rutas operativas siempre resuelvan tenant en servidor;
4. existan policies para recursos sensibles;
5. las pruebas T1–T15 pasen en MySQL real;
6. reportes, archivos, jobs y caché tengan pruebas de dos tenants;
7. no exista un endpoint tenant que otorgue privilegios de plataforma;
8. los límites y el modo de soporte estén documentados y aprobados.
