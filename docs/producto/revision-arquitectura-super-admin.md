# Revisión crítica de arquitectura Super Admin

- **Fecha:** 25 de noviembre de 2026.
- **Naturaleza:** inspección, revisión técnica y documentación. No implementación.
- **Documentos revisados:** `docs/producto/arquitectura-super-admin-saas.md`, `docs/producto/matriz-permisos-super-admin.md`, `docs/producto/auditoria-flujos-operativos-mvp.md`.
- **Estado:** hallazgos y recomendaciones para aprobación. No autoriza código, migraciones, rutas, permisos, cambios de BD ni inicio de Etapa 3.3.
- **Regla aplicada:** ninguna decisión documental previa se acepta automáticamente; toda afirmación crítica se contrastó con código o documentación verificable.

## 1. Veredicto

- La dirección general de separar plataforma, Super Admin y tenants es correcta.
- La arquitectura documentada es útil como intención, pero aún no es una especificación implementable segura: contiene supuestos técnicos no demostrados y varias decisiones abiertas.
- No existe Super Admin, capa platform, guard platform, sesión platform, permisos platform ni auditoría central en el código real.
- No se encontró un P0 de seguridad en producción porque la capa platform no existe; varios hallazgos serían P1 si se implementaran tal como están redactados.
- La recomendación técnica es una identidad global reutilizada con perfil de autorización platform separado, autenticación platform independiente y contexto platform inmutable.
- S0 puede prepararse técnicamente, pero no debe ejecutarse hasta que el propietario apruebe modelo de identidad, aislamiento de sesión, prefijo de rutas y permisos fundacionales.

## 2. Alcance y método

- Lectura completa de los tres documentos de partida.
- Inspección estática de rutas, modelos, migraciones, controladores, middleware, policies, permisos, auditoría, sesión, frontend y pruebas.
- No se ejecutaron pruebas, migraciones, comandos Artisan que modifiquen estado ni consultas a bases de datos protegidas.
- No se modificó código funcional, configuración, BD, Rutas, middleware, policies ni permisos.
- Las pruebas se usaron solo como evidencia documental de cobertura existente.

## 3. Estado técnico verificado

| Tema | Evidencia real |
|---|---|
| Laravel | `laravel/framework` v13.42.0 en `composer.lock:1151-1152`; restricción `^13.17` en `composer.json:11` |
| PHP | Restricción `^8.3` en `composer.json:9`; runtime exacto no verificado en esta revisión |
| Arranque | No hay `app/Http/Kernel.php`; configuración moderna en `bootstrap/app.php:14-50` |
| Guard | Solo guard `web` en `config/auth.php:40-45`; default `web` en `:18-21` |
| Provider | Solo provider Eloquent `users` en `config/auth.php:64-68` |
| Usuario | `User` no tiene flag, relación ni campo platform en `app/Models/User.php:14-16`, `:37-50` |
| Login | Exige membresía activa y tenant activo en `AuthenticatedSessionController.php:34-52` |
| Selección de tenant | Sin membresías activas cierra sesión en `TenantSelectionController.php`, según inspección |
| Resolución tenant | `ResolveTenant.php:24-81` aplica 404/403 fail-closed y exige `tenant_id`/`membership_id` de sesión |
| Contexto | `TenantContext.php:20-128` contiene tenant, membership, user y permisos tenant |
| Roles | `roles.tenant_id` es NOT NULL en `2026_11_18_000001_create_tenancy_and_access_tables.php:35-44` |
| Memberships | Única membership activa por tenant en `:60-70` |
| Permisos | 34 permisos tenant en `PermissionCatalog.php:8-45`; ninguno `platform.*` |
| Gate global | `view-system-status` verifica Owner de cualquier tenant en `AppServiceProvider.php:30-39` |
| Auditoría | `AuditLogger.php:17-45`; `audit_logs.tenant_id` nullable en migración `:13`; sin scope tenant en `AuditLog.php:9-40` |
| Frontend | `AppLayout` depende de `tenant.slug` en `resources/js/layouts/AppLayout.tsx:69-75`, `:160-249`, `:308-324` |
| Props Inertia | `tenant`, `role` y `permissions` se comparten desde `TenantContext` en `HandleInertiaRequests.php:29-50` |
| Pruebas | Existen pruebas sólidas de aislamiento tenant y permisos, pero ninguna de plataforma |

## 4. Revisión crítica de los documentos

### 4.1 Coherencia arquitectura ↔ matriz

Hallazgo P2. La arquitectura y la matriz coinciden en el principio de deny-by-default y en no mezclar permisos platform con tenant. Sin embargo:

- La matriz propone `super_admin` con P-CAP-01 a P-CAP-17, pero S0 solo nombra `platform.dashboard.view` y `platform.admins.manage` como permisos fundacionales (`arquitectura...md:473`, `:614`). Falta definir el conjunto mínimo real de S0.
- P-CAP-16 y P-CAP-17 son necesarios para administrar platform admins, pero la arquitectura S0 incluye `manage` sin incluir explícitamente `view`; eso deja una capacidad incompleta.
- La matriz marca P-CAP-15 “Consultar auditoría central” como propuesto, pero la arquitectura S0 solo dice “evento de auditoría”. Consultar auditoría y registrar auditoría son capacidades distintas.
- La matriz no distingue suficientemente permisos de arranque platform de permisos de operación futura.

Corrección recomendada: dividir la matriz en ` Fundamentos S0`, `Operación posterior` y `Pendiente/No aplicable`, sin concedir nada automáticamente.

### 4.2 Consistencia con multi-tenancy existente

Hallazgo P1. El sistema existente es consistentemente tenant-bound:

- `BelongsToTenant` falla cerrado para lecturas sin contexto (`BelongsToTenant.php:16-27`).
- `ResolveTenant` exige membresía activa y coincidencia exacta de sesión (`ResolveTenant.php:53-77`).
- `TenantSession::bind()` solo entiende memberships (`TenantSession.php:13-18`).
- `PermissionCatalog` y las policies son tenant-level (`PermissionCatalog.php:8-45`).

Una consola platform no puede reutilizar ese flujo. Pero tampoco debe desactivar esos mecanismos globalmente. El acceso platform a información de una organización debe hacerse mediante servicios centrales explícitos que no modifiquen el contexto tenant del request ni alteren los scopes de los controladores tenant.

Hallazgo adicional P2: en `BelongsToTenant::creating()`, si no hay contexto, el hook retorna sin bloquear (`BelongsToTenant.php:29-34`). Esto no es un problema en los flujos tenant actuales, pero sí lo sería si un servicio platform creara registros tenant-aware sin tenant explícito. S0 no debe crear registros tenant-aware.

### 4.3 Compatibilidad con Laravel 13

Hallazgo P1. La documentación propone “guard platform + sesión/cookie distinta” como si fuera una consecuencia automática de agregar un guard (`arquitectura...md:89`, `:124`, `:168`). En Laravel, un guard de sesión no crea por sí solo una cookie ni un almacén de sesión independientes; la sesión la inicia el middleware `web`, y el nombre de cookie se deriva de configuración global (`config/session.php`, según inspección).

Consecuencia: agregar `platform` a `config/auth.php` puede separar la clave de autenticación, pero no garantiza aislamiento real de cookie, ni evita que `tenant_context.*` permanezca en la misma sesión.

Además, `auth:platform` cambia el guard por defecto del request. Eso afecta a `Auth::user()`, `$request->user()` y a cualquier middleware que asuma el guard tenant. Por eso las rutas platform deben ser un grupo separado que nunca ejecute `ResolveTenant`, `HandleInertiaRequests` con props tenant ni policies tenant.

Corrección recomendada: tratar “sesión platform aislada” como una decisión arquitectónica explícita y verificable. No basta con decir “guard independiente”.

### 4.4 Separación entre identidad de plataforma e identidad de tenant

Hallazgo P2. La arquitectura propone que un `User` pueda tener memberships tenant y perfil platform (`arquitectura...md:158`). Es admisible como modelo de datos, pero incompleto como política de sesión.

Si el mismo usuario inicia sesión tenant y platform en el mismo navegador y misma cookie, pueden coexistir claves de ambos contextos. El documento dice que la sesión platform no debe autorizar `/app`, pero no define cómo se garantiza eso en backend.

Corrección recomendada:

- El perfil platform no crea memberships.
- La sesión platform no incluye `tenant_context.*`.
- La sesión tenant no incluye estado platform.
- Un mismo request no debe tener simultáneamente `TenantContext` y `PlatformContext` activos.
- Si se aprueba que un humano tenga ambos roles, los contextos deben ser mutuamente excluyentes por request y sesión.

### 4.5 Ausencia de privilegios implícitos

Hallazgo P1. No hay `Gate::before`, no hay `before()` en policies y no hay bypass global (`AppServiceProvider.php:24-40`; inspección de policies). Eso es positivo.

Pero el gate `view-system-status` concede acceso a cualquier Owner activo de cualquier tenant (`AppServiceProvider.php:30-39`). Si `/sistema` se interpreta como consola central, se crearía un privilegio platform implícito. El documento ya lo prohíbe (`arquitectura...md:54`, `:126`), pero debe reforzarse con una regla verificable: ningún permiso tenant puede satisfacer una autorización platform, ni siquiera indirectamente.

### 4.6 Consistencia de auditoría

Hallazgo P1. La documentación propone eventos platform obligatorios y reutilización del saneamiento de `AuditLogger` (`arquitectura...md:374-403`). El saneamiento existente es reutilizable (`AuditLogger.php:51-94`), pero el resto del mecanismo no:

- `AuditLogger` registró actor con `Auth::user()` del guard por defecto (`AuditLogger.php:27`).
- El tenant se infiere de `TenantContext` o de un argumento opcional sin validación cruzada (`AuditLogger.php:21`, `:26`).
- Los fallos se capturan y solo se reportan; la operación continúa (`AuditLogger.php:42-44`).
- No hay request id, IP, user agent, antes/después ni actor platform.
- `audit_logs` no tiene scope automático y la UI filtra manualmente por `tenant_id` (`AuditLog.php:9-40`; `AuditLogController.php`, según inspección).
- `tenant_id` es nullable (`2026_11_20_000001_create_audit_logs_table.php:13`).

Corrección recomendada: platform debe usar un store de auditoría central separado con actor platform explícito, no reutilizar `audit_logs` tenant. Para acciones privilegiadas, un fallo de auditoría debe bloquear la operación; reutilizar solo la función de saneamiento, no la semántica silenciosa actual.

### 4.7 Dependencias entre incrementos S0-S5

Hallazgo P2. El orden general es razonable, pero hay dependencias mal especificadas:

- La auditoría central deja de ser “S5” y pasa a ser núcleo de S0; solo el análisis avanzado debe quedar en S4.
- Suscripciones no pueden implementarse antes de planes versionados; las decisiones D-10, D-11 y D-12 están aprobadas desde el 25/11/2026, pero no autorizan implementación por sí solas.
- Organizaciones no pueden gestionar estados suspendido/en configuración hasta que se defina el modelo de estados; hoy solo existe `is_active` (`Tenant.php:19-29`).
- Soporte e impersonación no deben entrar en S0-S4; D-13 sigue pendiente.
- S0 depende de una decisión de sesión que hoy no está tomada.

### 4.8 Decisiones con fundamento técnico insuficiente

| Decisión documentada | Problema | Corrección |
|---|---|---|
| Guard platform con cookies separadas | Un guard no crea cookie/sesión separada por sí solo | Definir middleware/sesión platform o subdominio; aprobar antes de S0 |
| MFA obligatorio | No hay proveedor, flujo, política de recuperación ni decisión aprobada | Mantener como pendiente; no bloquear S0 hasta aprobar política |
| Roles `support` y `billing` | No hay matriz de capacidades aprobada ni reglas de concesión | Mantener pendientes; S0 solo identidad base si se aprueba |
| `platform_admins.public_id` | Útil para exposición, pero no hay convención platform aprobada | Pendiente de convención; no inventar contrato HTTP |
| `platform_audit_logs` separada | Dirección correcta, pero faltan campos de actor platform/request id | Especificar esquema en S0; retención queda D-20 |
| Dashboard con métricas globales | Parcialmente calculable; mezcla datos existentes con decisiones comerciales | Separar “real disponible” de “no disponible” |
| Nomenclatura Organización vs Tenant | No hay evidencia de entidad separada | Usar `Tenant` como organización hasta decisión formal |

### 4.9 Requisitos contradictorios o incompletos

1. “No mezclar sesiones” versus guard único `web` en código: la solución propuesta no está definida.
2. “Super Admin autenticado de forma independiente” versus login actual que cierra sesión sin tenant: debe existir flujo platform propio.
3. “No modificar permisos existentes” versus S0 que incluye `platform.admins.manage`: son permisos nuevos, no modificación del catálogo tenant; debe declararse así.
4. “Auditoría central desde S0” versus S4 “auditoría avanzada”: debe distinguirse núcleo obligatorio de consulta avanzada.
5. “Acceso explícito a organización” versus “no bypass global scopes”: debe definirse un servicio central con permiso y auditoría, no `withoutGlobalScope` global.
6. “Sin soporte” pero roles `support` en propuesta: debe quedar claro que `support` no es rol activo en S0.
7. “Ruta `/platform` propuesta, pendiente de aprobación” pero roadmap la trata como etapa 0: no puede ejecutarse sin aprobación del prefijo.

### 4.10 Riesgos no contemplados o poco desarrollados

| ID | Riesgo | Evidencia |
|---|---|---|
| NR-01 | Guard separado no garantiza sesión separada | `config/auth.php:40-45`; `bootstrap/app.php:20-30` |
| NR-02 | `auth`/`guest` revisan solo guard por defecto | `routes/web.php:36`, `:55`, `:64`; inspección de middleware Laravel |
| NR-03 | `auth:platform` cambia `shouldUse()` y puede contaminar `Auth::user()` | Inspección de middleware `Authenticate`; `AuditLogger.php:27` |
| NR-04 | Reset de contraseña no invalida sesiones con driver `file`/`array` | `NewPasswordController.php:76-85`, según inspección; configuración de sesión actual |
| NR-05 | `auth.session` no está activo | `bootstrap/app.php:20-31`; configuración Laravel 13 verificada |
| NR-06 | `AuditLogger` falla silenciosamente | `AuditLogger.php:42-44` |
| NR-07 | `AuditLog` no tiene scope tenant y su consulta es manual | `AuditLog.php:9-40`; `AuditLogController.php`, según inspección |
| NR-08 | `BelongsToTenant::creating()` no bloquea creación sin contexto | `BelongsToTenant.php:29-34` |
| NR-09 | `handleInertiaRequests` comparte props tenant en todas las respuestas web | `HandleInertiaRequests.php:29-50` |
| NR-10 | Slug reservado `platform` no protege ruta `/platform` | `config/tenant.php:23`; `ResolveTenant.php:24-28` |
| NR-11 | Alias `permission` registrado pero no aplicado | `bootstrap/app.php:25-28`; inspección de rutas |
| NR-12 | Frontend no es frontera de seguridad | `AppLayout.tsx:231-244`; autorización real en policies |
| NR-13 | `SystemStatus` usa Gate de Owner tenant | `AppServiceProvider.php:30-39`; `routes/web.php:32-34` |
| NR-14 | El repositorio actual no tiene evidencia de MFA ni proveedor de MFA | `composer.json:8-13`; inspección de paquetes |

## 5. Alternativas de identidad Super Admin

### 5.1 Alternativas evaluadas

| Alternativa | Descripción | Seguridad | Complejidad | Compatibilidad Laravel | Mantenimiento | Sesiones | Recuperación | Auditoría | Escalamiento | Compatibilidad actual |
|---|---|---|---|---|---|---|---|---|---|---|
| A. Tabla `platform_users` separada | Credenciales y modelo propios | Alta si se aísla bien, pero duplica identidad | Alta | Posible con guard propio | Baja: dos cuentas, dos resets | Requiere sesión propia | Requiere broker propio | Clara si se diseña | Bajo | Baja: rompe reutilización de `User` |
| B. `User` + perfil `platform_admins` + guard platform | Misma persona, autorización central separada | Alta si se valida perfil activo y se aísla sesión | Media | Alta: guard de sesión nativo | Media | Requiere diseño explícito de sesión | Puede reutilizar password; requiere política de invalidación | Clara con actor platform | Bajo si no hay bypass | Alta: reutiliza `User` y broker |
| C. Flag global `is_super_admin` en `users` | Columna booleana o rol global simple | Baja | Baja | Alta | Media | Difícil de separar | Igual que usuario tenant | Actor indistinto | Alto | Alta, pero insegura |
| D. Provider platform custom que solo devuelve admins activos | Filtra identidad en capa de autenticación | Alta | Alta | Media-alta | Baja | Similar a B | Requiere diseño propio | Clara | Bajo | Media: más código que B |

### 5.2 Alternativa recomendada

**Recomendación: alternativa B, condicionada a aislamiento de sesión explícito.**

- `User` sigue siendo la identidad humana y la fuente de credenciales.
- Un perfil `platform_admins` separado indica que esa identidad tiene autorización platform activa.
- El perfil platform no crea memberships ni permisos tenant.
- La autenticación platform debe ocurrir en un flujo propio y solo debe establecerse si el perfil platform está activo.
- La autorización platform debe consultar permisos platform propios, nunca `PermissionCatalog` ni memberships.
- La sesión platform debe estar aislada del estado tenant. Agregar solo un guard no cumple este requisito.
- Revocar el perfil debe cerrar la sesión platform inmediatamente en la siguiente petición.

### 5.3 Cómo debe entenderse el Super Admin

- **Identificación:** `User` + registro activo en `platform_admins`.
- **Autenticación:** formulario platform, guard platform, validación de perfil activo después de credenciales.
- **Autorización:** permisos `platform.*` propios, denegar por defecto.
- **Sesión:** contexto platform sin `tenant_context.*`, con middleware propio y aislamiento demostrable.
- **Revocación:** estado `revoked`/`suspended`, verificación en cada request y auditoría.
- **Auditoría:** actor platform explícito en store central separado.
- **Confusión:** nunca Owner, nunca membership, nunca `view-system-status`, nunca `/app/{tenantSlug}`.

## 6. Matriz de autorización revisada

Clasificación: `EXISTENTE Y VERIFICADO`, `PROPUESTO`, `PENDIENTE`, `NO APLICABLE`.

| ID | Capacidad | Clasificación revisada | Observación |
|---|---|---|---|
| P-CAP-01 | Consultar dashboard central | `PROPUESTO` | Requiere permiso fundacional si se aprueba S0 |
| P-CAP-02 | Consultar organizaciones | `PROPUESTO` | No equivale a `tenant.view`; pertenece a S1 |
| P-CAP-03 | Administrar organizaciones | `PROPUESTO` | Depende de modelo de estados aprobado |
| P-CAP-04 | Activar organización | `PROPUESTO` | Debe definirse transición y efecto real sobre `is_active` |
| P-CAP-05 | Suspender organización | `PROPUESTO` | Sin política de estados no es operable |
| P-CAP-06 | Reactivar organización | `PROPUESTO` | Igual que activar |
| P-CAP-07 | Eliminar organización | `NO APLICABLE` | Fuera de alcance; D-20 pendiente |
| P-CAP-08 | Consultar planes | `IMPLEMENTADO PARCIAL` | S2; catálogo/historial sin datos comerciales |
| P-CAP-09 | Administrar planes | `IMPLEMENTADO PARCIAL` | S2; sin enforcement; `C-07-S2` APROBADA como contrato conceptual; D-10/D-11/D-12 APROBADAS como reglas el 25/11/2026; `C-08-S2` APROBADA el 26/11/2026 como regla comercial; sin implementación autorizada; `C-08-S0` es expediente técnico separado |
| P-CAP-10 | Publicar versión de plan | `IMPLEMENTADO PARCIAL` | S2; versión inmutable con alcance explícito y sin efecto automático |
| P-CAP-11 | Consultar suscripciones | `PENDIENTE` | Reglas D-10/D-11/D-12 aprobadas; faltan autorización de implementación y asociación plan↔organización |
| P-CAP-12 | Administrar suscripciones | `PENDIENTE` | Igual; sin cobro automático |
| P-CAP-13 | Consultar configuración platform | `PROPUESTO` | Puede diferirse a S4 |
| P-CAP-14 | Administrar configuración platform | `PROPUESTO` | Puede diferirse a S4 |
| P-CAP-15 | Consultar auditoría central | `PROPUESTO` | Distinto de registrar eventos; S4 para consulta avanzada |
| P-CAP-16 | Administrar admins platform | `PROPUESTO` | Candidato a fundacional S0, requiere aprobación explícita |
| P-CAP-17 | Consultar admins platform | `PROPUESTO` | Necesario para que `manage` sea operable |
| P-CAP-18 | Acceso de soporte | `PENDIENTE` | D-13; no se habilita |
| P-CAP-19 | Impersonación | `NO APLICABLE` | Prohibida |

### 6.1 Permisos existentes y verificados

- 34 permisos tenant en `PermissionCatalog.php:8-45`.
- Roles owner/admin/staff/barber derivados en `:48-95`.
- Ninguno es platform.
- Gate `view-system-status` es existente y verificado, pero no es permiso platform (`AppServiceProvider.php:30-39`).

### 6.2 Permisos centrales de plataforma

Todos los `platform.*` son propuestos o pendientes. Ninguno existe ni debe concederse automáticamente.

### 6.3 Permisos internos de barbería

Permanecen intactos. No se agregará `Gate::before`, no se ampliará Owner y no se modificarán policies tenant para que un Super Admin “vea todo”.

### 6.4 Capacidades de soporte

P-CAP-18 y P-CAP-19 quedan pendientes/prohibidas. No se diseña sesión de soporte, consentimiento ni impersonación en S0.

### 6.5 Capacidades de auditoría

- Registrar eventos platform: núcleo propuesto de S0.
- Consultar auditoría central: propuesto, con operación avanzada en S4.
- Exportar auditoría: pendiente de política D-20.
- `audit.view` existente: solo auditoría tenant.

## 7. Análisis de amenazas

| # | Escenario | Amenaza | Impacto | Control preventivo | Control de detección | Prueba necesaria |
|---|---|---|---|---|---|---|
| T-01 | Owner intenta acceder al panel central | Elevación por rol tenant | Acceso indebido a plataforma | Guard platform, perfil activo y middleware platform; gate owner rechazado | 403 auditado como `platform.access.denied` | Owner autenticado en tenant recibe 403 en `/platform` |
| T-02 | Admin consulta organizaciones ajenas | Uso de `tenant.view` como si fuera global | Fuga de directorio | Permisos `platform.*` separados; sin `permission_role` platform en tenant | Evento denegado con actor tenant | Admin con sesión tenant no entra a `/platform/organizations` |
| T-03 | Barber manipula `tenant_id` o slug | IDOR / cambio de contexto | Datos de otra barbería | `ResolveTenant`, FK compuestas, scopes tenant, validación de sesión | 403/404 y evento de denegación si se aprueba P-03 | Parámetros cross-tenant devuelven 404/403 y no mutan |
| T-04 | Super Admin navega en contexto tenant | Confusión de dominio | Privilegio platform usado en tenant | Sin memberships automáticas; sin Gate::before; PlatformContext inmutable | Test de ausencia de permisos tenant | Platform admin sin membership recibe 403 en `/app/{slug}` |
| T-05 | Sesión platform conserva contexto tenant | Contaminación de sesión | Acceso cruzado o filtros ocultos | Sesión platform sin `tenant_context.*`; request no ejecuta `ResolveTenant` | Inspección de payload de sesión y props Inertia | Tras login platform, claves tenant ausentes y `tenant=null` |
| T-06 | Ruta central protegida solo en frontend | Bypass por HTTP directo | Acceso total | Middleware/guard/policy en backend para cada ruta | Pruebas HTTP sin UI | Requests directos sin permiso devuelven 403 |
| T-07 | Controlador omite autorización | Missing function level access control | Mutación indebida | Form Requests y policies platform obligatorias; servicios centrales | Auditoría de mutación con actor y permiso | Prueba negativa por acción y rol platform |
| T-08 | ID de organización manipulado | IDOR central | Datos de otra organización | ID resuelto por servicio platform y validado contra lista permitida; nunca confiar en body/query | Evento `platform.organization.access_denied` | Cambiar ID en ruta/query/body no accede ni muta |
| T-09 | Guard platform cambia guard por defecto | Contaminación de `Auth::user()` | Usuario tenant interpretado como platform o viceversa | Grupo platform aislado; sin middleware tenant; `PlatformContext` propio | Test cross-contexto de `auth` y `$request->user()` | Las sesiones tenant y platform no satisfacen simultáneamente ambas condiciones |
| T-10 | Fallo al escribir auditoría | Pérdida de evidencia | No trazabilidad | Fail-closed para acciones platform privilegiadas | Alerta de error de auditoría | Simular fallo de store y bloquear mutación |

## 8. Diseño técnico S0 resumido

La especificación completa está en `docs/producto/especificacion-tecnica-s0-identidad-aislamiento.md`.

### 8.1 Identidad

- Reutilizar `User` como credencial.
- Perfil platform separado con estado activo/suspendido/revocado.
- Sin memberships automáticas ni flag global.
- Alta/baja solo desde plataforma, con aprobación y auditoría.

### 8.2 Autenticación

- Flujo platform separado.
- Guard platform a quién se le valida perfil activo.
- Sesión platform aislada; el guard por sí solo no basta.
- Recuperación y MFA quedan sujetas a aprobación; no se asume implementación.

### 8.3 Autorización

- Permisos `platform.*` propios.
- Middleware platform para autenticación, contexto y permisos.
- Policies platform separadas; sin `before()` global.
- Cada controlador/acción valida permiso en backend.

### 8.4 Aislamiento

- Sin `ResolveTenant`, `TenantSession` ni `TenantContext` en rutas platform.
- Sin IDs de tenant en query/body/header para decidir autorización.
- Props Inertia platform separadas de `tenant`, `role` y `permissions` tenant.
- Rutas tenant y platform mutuamente excluyentes.

### 8.5 Auditoría

- Store platform separado.
- Eventos de login/logout, denegaciones, altas/bajas y cambios de privilegios.
- Actor platform, request id, IP, resultado y snapshot saneado.
- Sin edición/eliminación desde UI.

## 9. Dependencias y compatibilidad

### 9.1 Archivos que podrían necesitar modificación en futura implementación

No se modificarán en esta tarea:

- `composer.json` / `composer.lock`: solo si se aprueba una dependencia MFA.
- `config/auth.php`: guard platform.
- `config/session.php` o configuración equivalente: aislamiento de sesión/cookie.
- `bootstrap/app.php`: middleware y prioridades platform.
- `routes/web.php`: rutas platform.
- `app/Models/User.php`: relación con perfil platform, si se aprueba.
- `app/Providers/AppServiceProvider.php`: registro de policies platform, sin tocar gate tenant.
- `app/Http/Middleware/HandleInertiaRequests.php`: separación de props platform.
- `app/Support/AuditLogger.php`: extracción/reutilización de saneamiento, sin cambiar tenant logger.
- `resources/js/app.tsx`, `types/index.ts`: resolución de páginas y contrato platform.
- Pruebas Feature/Unit nuevas.

### 9.2 Nuevos archivos potenciales

- Modelo `PlatformAdmin`.
- Servicios `PlatformContext`, `PlatformAccessService`, `PlatformAuditLogger`.
- Middleware platform: autenticación, contexto, permisos, anti-contaminación.
- Controladores platform de auth y dashboard.
- Form Requests platform.
- Policies platform.
- Layout y páginas platform.
- Pruebas platform.

### 9.3 Migraciones potenciales

- `platform_admins`.
- `platform_permissions` o catálogo separado de permisos platform, si se aprueba.
- Pivote `platform_admin_platform_permission` o equivalente, si se aprueba.
- `platform_audit_logs`.
- Posibles tablas de sesión o clave de sesión platform si se requiere aislamiento storage-level.
- No se crea `organizations` ni entidades de planes/suscripciones en S0.

### 9.4 Rutas potenciales

- `/platform/login`, `/platform/logout`, `/platform`, sujetas a aprobación de prefijo.
- Sin rutas `/app/{tenantSlug}` nuevas.
- Sin `/sistema` como plataforma.

### 9.5 Pruebas necesarias

- Positivas para platform admin.
- Negativas para Owner, Admin, Staff y Barber.
- Cross-contexto tenant/platform.
- Separación de sesiones.
- Manipulación de identificadores.
- Protección backend sin UI.
- Auditoría de accesos, denegaciones y cambios de privilegios.
- Sanitización de contexto.
- Rechazo sin perfil platform activo.
- No acceso a tenants sin membership.

## 10. Hallazgos P0-P3

| Prioridad | Hallazgo | Estado |
|---|---|---|
| P0 | Ninguno confirmado en producción; la capa platform no existe | Informativo |
| P1 | Guard platform no implica sesión/cookie aislada | Corrección documental pendiente de aprobación |
| P1 | Login actual excluye identidades sin tenant | Bloquea reutilización directa del flujo |
| P1 | Roles y memberships son tenant-level; no almacenan platform | Requiere modelo separado aprobado |
| P1 | `view-system-status` es Owner tenant y no platform | No debe promoverse |
| P1 | Auditoría actual no sirve como auditoría platform sin cambios | Requiere store central y fail-closed |
| P1 | `auth:platform` puede cambiar guard por defecto del request | Requiere grupo platform aislado |
| P2 | MFA y política de sesión no fundados | Pendiente de aprobación |
| P2 | Props Inertia tenant podrían filtrarse a platform | Requiere contrato separado |
| P2 | `BelongsToTenant::creating()` no bloquea creación sin contexto | S0 no debe crear registros tenant-aware |
| P2 | Reset no invalida sesiones con driver `file`/`array` | Revisar política de recuperación platform |
| P2 | Matriz no distingue permisos fundacionales de posteriores | Corrección recomendada |
| P3 | Slugs reservados pueden confundirse con protección platform | Aclarar documentalmente |
| P3 | Alias `permission` registrado y no usado | No usar como control platform |

## 11. Decisiones que requieren aprobación

- Modelo B de identidad: `User` + perfil `platform_admins`.
- Aislamiento de sesión platform: cookie/session dedicada, namespace o subdominio.
- Prefijo final de rutas platform.
- Permisos mínimos de S0.
- Política de MFA.
- Política de recuperación e invalidación de sesiones.
- Estado de cuentas platform: activo/suspendido/revocado.
- Esquema de actor platform para auditoría.
- Regla fail-closed para fallos de auditoría.
- Nomenclatura Tenant vs Organización.
- Retención/PII (D-20) para auditoría platform.
- No resolución de P-01..P-10, D-08, D-15 ni cualquier otra decisión pendiente del propietario.

## 12. Limitaciones

- No se ejecutaron pruebas ni se verificó runtime en vivo.
- No se conectó a bases de datos.
- No se probó explotabilidad de ningún escenario.
- Algunas líneas de controladores y configuración se citan según inspección estática indirecta; las afirmaciones críticas se contrastaron con lectura directa.
- Este documento no declara S0 implementado; solo lo prepara técnicamente.
- No cierra Etapa 3.2 ni autoriza Etapa 3.3.
