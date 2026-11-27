# Expediente de decisiones del propietario — S0 Super Admin / plataforma

- **Fecha:** 25 de noviembre de 2026.
- **Naturaleza:** análisis documental, evaluación de alternativas y recomendaciones técnicas. No implementación.
- **Estado general:** todas las decisiones `D-01` a `D-07` quedan **pendientes de aprobación del propietario**.
- **Destinatario:** propietario de MB Barber.
- **Antecedentes revisados:**
  - `docs/producto/auditoria-flujos-operativos-mvp.md`
  - `docs/producto/arquitectura-super-admin-saas.md`
  - `docs/producto/matriz-permisos-super-admin.md`
  - `docs/producto/revision-arquitectura-super-admin.md`
  - `docs/producto/especificacion-tecnica-s0-identidad-aislamiento.md`
- **Contraste adicional:** inspección estática de código actual, solo para verificar compatibilidad y límites reales.
- **Restricción crítica:** este documento no aprueba, concede ni implementa nada. Una recomendación técnica no equivale a una decisión del propietario.

## 1. Propósito y reglas de lectura

Este expediente reúne, en un solo lugar, las decisiones que el propietario debe tomar antes de autorizar S0 de la capa platform. La recomendación de este análisis es ayudar a decidir, no a ejecutar.

S0, tal como se propone, comprende únicamente identidad administrativa platform, autenticación, autorización, separación de sesión/contexto, protección de rutas y auditoría mínima de seguridad.

Quedan fuera de S0: organizaciones, sucursales, planes, versiones de plan, suscripciones, facturación, pagos, soporte, impersonación, portal cliente, cuenta global multi-tenant, lealtad, exportación/retención y cualquier cambio funcional en tenants.

No se modifica ni se resuelve en este documento:

- `P-01` a `P-10`.
- `D-08`, `D-15` y `D-20`.
- `D-10`, `D-11`, `D-12`, `D-13`, `D-17` y `D-19`, que permanecen en su expediente original.
- `C-07`, `C-08` y `C-09`.
- Etapa 3.2, cuya aceptación formal sigue pendiente.
- Etapa 3.3, que continúa no autorizada.

Convención de estado usada en este expediente:

| Estado | Significado |
|---|---|
| `Pendiente` | El propietario no ha aprobado la recomendación ni otra alternativa. |
| `Recomendado, no aprobado` | Evaluación técnica; no habilita implementación. |
| `Pendiente de decisión adicional` | Requiere una precisión posterior antes de implementar S0. |
| `Fuera de alcance` | No debe incorporarse a S0 sin una decisión nueva y separada. |

Cada decisión `D-01` a `D-07` sigue los mismos 11 puntos: problema, alternativas, ventajas/desventajas, riesgos, compatibilidad, recomendación razonada, consecuencias de otra alternativa, contenido de S0 si se aprueba, contenido diferido, criterio verificable y decisión adicional.

## 2. Base técnica verificada antes de recomendar

### 2.1 Hechos positivos del código actual

| Tema | Evidencia | Consecuencia para S0 |
|---|---|---|
| Arranque moderno de Laravel | `bootstrap/app.php:14-50` | S0 debe registrarse mediante configuración de aplicación moderna; no existe `app/Http/Kernel.php`. |
| Guard único `web` | `config/auth.php:40-45` | Hoy no hay guard platform. |
| Provider único `users` | `config/auth.php:64-68` | Es posible reutilizar `User` como credencial, pero no implica perfil platform. |
| Login tenant | `app/Http/Controllers/Auth/AuthenticatedSessionController.php:29-68` | El login actual exige membresía activa y tenant activo; no sirve sin cambios para platform. |
| Rate limiting tenant | `app/Http/Requests/Auth/LoginRequest.php:31-75`, `routes/web.php:38-40` | Existe un patrón de throttling reutilizable como referencia, no como solución platform terminada. |
| Resolución tenant fail-closed | `app/Http/Middleware/ResolveTenant.php:24-81` | Es correcta para tenants; S0 platform no debe ejecutarla. |
| Sesión tenant explícita | `app/support/TenantSession.php:9-38` | Las claves `tenant_context.*` viven en la sesión web actual. |
| Permisos tenant | `app/Support/PermissionCatalog.php:8-45` | Los 34 permisos existentes son tenant-level; ninguno es `platform.*`. |
| Roles tenant | `database/migrations/2026_11_18_000001_create_tenancy_and_access_tables.php:35-44` | `roles.tenant_id` es obligatorio; no puede almacenar un rol platform sin cambio estructural. |
| Gate `view-system-status` | `app/Providers/AppServiceProvider.php:30-39` | Verifica Owner de tenant; no es autorización platform. |
| Props Inertia | `app/Http/Middleware/HandleInertiaRequests.php:20-56` | Comparte `tenant`, `role`, `permissions` y `canViewSystemStatus` en respuestas web; platform necesita contrato separado. |
| Auditoría existente | `app/Support/AuditLogger.php:17-45` | Tiene saneamiento reutilizable, pero captura fallos y continúa. |
| Tabla de auditoría | `database/migrations/2026_11_20_000001_create_audit_logs_table.php:11-27` | `audit_logs` admite `tenant_id` nullable y no está pensada como store platform. |
| Consulta de auditoría | `app/Http/Controllers/App/AuditLogController.php:55-68` | Filtra manualmente por `tenant_id`; no es auditoría central. |
| Slugs reservados | `config/tenant.php:4-38` | `platform`, `billing`, `support` y `sistema` están reservados como slugs tenant. |
| Patrón CLI existente | `app/Console/Commands/CreateTenant.php:17-108` | Existe un comando controlado para aprovisionamiento; S0 podría inspirarse en el patrón, sin ejecutarlo. |
| Versión del framework | `composer.lock:1151-1152` | Laravel `v13.42.0`; la restricción en `composer.json:11` es `^13.17`. |
| PHP | `composer.json:9` | Restricción `^8.3`; runtime exacto no verificado en este expediente. |

### 2.2 Restricciones que condicionan las recomendaciones

1. `config/auth.php:40-45` define un solo guard `web`; agregar un guard no crea por sí solo cookie ni almacén de sesión independiente.
2. `config/session.php:21-146` define una sola configuración global de sesión: driver, tabla, nombre de cookie, path, dominio, `secure`, `http_only` y `same_site`. El nombre de cookie se deriva de `APP_NAME` si no se define `SESSION_COOKIE`.
3. `bootstrap/app.php:25-30` registra los alias `tenant` y `permission` y coloca `ResolveTenant` antes de la prioridad de autenticación cuando ambos middleware están presentes en una ruta. Eso ordena middleware; no inyecta `ResolveTenant` en rutas que no lo declaran. Aun así, el grupo platform debe evitar explícitamente `tenant`, `permission`, `ResolveTenant` y `TenantSession`.
4. `AuthenticatedSessionController.php:43-52` cierra sesión si no hay membresía tenant activa. Un Super Admin sin tenant no puede usar el login actual.
5. `NewPasswordController.php:74-89` solo invalida sesiones cuando el driver es `database`, y captura fallos sin bloquear el restablecimiento. La recuperación platform no puede asumir invalidación universal.
6. `BelongsToTenant.php:29-34` no bloquea la creación de registros tenant-aware cuando no hay `TenantContext`. S0 no debe crear registros tenant-aware.
7. `AuditLogger.php:42-44` captura errores de escritura con `report()` y continúa. Ese comportamiento es inaceptable para mutaciones platform privilegiadas si se decide fallo cerrado.
8. `AuditLog.php:9-40` no define scope tenant automático; `AuditLogController.php:58` filtra manualmente por tenant.
9. No existe modelo, tabla, migración, permiso, rol, guard, ruta, controlador, middleware, política, dashboard, proveedor de MFA, auditoría central ni prueba de Super Admin.
10. `/sistema` existe, pero su Gate depende de una membership `owner` de tenant; no es una consola platform.
11. El slug reservado `platform` evita colisiones de slugs tenant; no protege por sí solo una ruta `/platform`.
12. No hay base autorizada para elegir entre TOTP, SMS, correo, WebAuthn o llaves hardware. Cualquier dependencia MFA requiere aprobación y verificación de compatibilidad.

### 2.3 Hechos que no deben afirmarse

- No debe afirmarse que ya existe Super Admin.
- No debe afirmarse que un guard platform aislada sesiones por sí solo.
- No debe afirmarse que MFA está implementado u obligatorio.
- No debe afirmarse que `view-system-status` es un permiso platform.
- No debe afirmarse que `/sistema` es el panel de plataforma.
- No debe afirmarse que el saneamiento de `AuditLogger` equivale a auditoría platform.
- No debe afirmarse que todos los permisos propuestos están concedidos.
- No debe afirmarse que la capa platform es apta para implementación sin aprobación de las decisiones de este expediente.

## 3. D-01 — Aislamiento de identidad y sesión platform/tenant

1. **Problema.** El sistema tiene una sola credencial global `User`, un solo guard `web`, una sola configuración de sesión y claves tenant en `tenant_context.*`. Si se agrega un guard platform reutilizando la misma cookie, podrían coexistar claves tenant y platform, o un mismo humano podría tener ambos contextos activos en el mismo request. La pregunta del propietario —si basta separar guards y usar cookies/nombres independientes, o si hacen falta subdominios— no está resuelta por el código actual.

2. **Alternativas consideradas.**
   - **A. Mismo guard y misma sesión web, con namespace de claves platform.** Baja complejidad; reutiliza login y sesión, pero depende de que ningún middleware tenant lea o escriba la misma sesión.
   - **B. Guard `platform` con sesión/cookie dedicada dentro del mismo dominio.** Separa autenticación y almacenamiento/sesión mediante middleware platform propio, nombre de cookie distinto y namespace propio. Requiere diseño y prueba; no es automático.
   - **C. Guard `platform` sobre subdominio, por ejemplo `platform.mbbarber...`.** Puede ayudar a separar cookies por dominio, pero depende de DNS, TLS, `SESSION_DOMAIN`, despliegue y política de cookies; no hay evidencia de que el entorno esté preparado.
   - **D. Identidad platform separada, con tabla y proveedor propios.** Aísla credenciales, pero duplica cuentas, reseteos y administración de usuarios.

3. **Ventajas y desventajas.**
   - A es la más compatible, pero la más frágil: una sesión compartida puede mezclar`tenant_context.*` y el default guard del request.
   - B ofrece el mejor equilibrio entre seguridad y reutilización de `User`; su coste es configuración adicional y pruebas cross-contexto.
   - C puede reforzar el aislamiento de cookies, pero introduce dependencias de infraestructura que hoy no están decididas.
   - D reduce confusión de credenciales, pero rompe la reutilización de `User` y aumenta el mantenimiento.

4. **Riesgos.**
   - Confusión de guard por `Auth::user()` y `$request->user()` si no se usa `auth:platform` de forma explícita.
   - Fijación o reutilización de sesión si no se regenera ID y token CSRF al autenticar y al cerrar sesión.
   - Contaminación por `tenant_context.tenant_id` o `tenant_context.membership_id` en una sesión platform.
   - Creencia incorrecta de que agregar un guard basta para separar cookies.
   - Posibilidad de que un humano con memberships y perfil platform active ambos contextos en un mismo navegador o request.

5. **Compatibilidad con arquitectura/código actual.** Es compatible con Laravel 13 usar un guard de sesión adicional y reutilizar el provider `users`, pero el código actual tiene una sola configuración global de sesión (`config/session.php`) y un solo guard (`config/auth.php:40-45`). El login actual exige tenants (`AuthenticatedSessionController.php:34-52`), por lo que hace falta un flujo platform separado. Las rutas platform no deben declarar `tenant`, `permission` ni ejecutar `ResolveTenant`, `TenantSession` o props Inertia tenant.

6. **Recomendación técnica razonada, no aprobada.** Mantener `User` como identidad humana, agregar un perfil `platform_admins` como autorización platform y crear un carril de autenticación platform con guard explícito. Para la sesión, recomendar **cookie/sesión platform dedicada** con namespace propio, regeneración de ID y CSRF, y middleware que garantice ausencia de `tenant_context.*`. No recomendar subdominio en S0 hasta que se apruebe DNS/despliegue; no recomendar tabla de usuarios separada. La alternativa de misma cookie con namespace estricto puede ser provisional, pero no debe presentarse como equivalente a una sesión verdaderamente independiente sin evidencia.

7. **Consecuencias de elegir otra alternativa.**
   - Elegir A aumenta el riesgo de contaminación y hace más difíciles las pruebas de aislamiento.
   - Elegir C puede retrasar S0 por decisiones de infraestructura no tomadas.
   - Elegir D duplica identidad, recuperación y auditoría de cuentas.
   - No elegir ninguna mantiene la capa platform sin base segura y bloquea S0.

8. **Qué implementar en S0 si se aprueba.** Guard platform explícito, flujo de login/logout platform, validación de perfil activo en cada request, sesión platform aislada, regeneración de sesión/CSRF, contexto platform sin tenant, middleware anti-contaminación y pruebas cross-contexto. Sin aprobación, no crear guard, rutas ni configuración.

9. **Qué reservar para después.** Subdominio platform, recordarme platform, sesiones de soporte, impersonación, sincronización avanzada entre sesiones y cualquier mecanismo que dependa de infraestructura no aprobada.

10. **Criterio verificable.** Con sesiones tenant y platform activas en el mismo navegador: las cookies o stores son independientes según la alternativa aprobada; el payload platform no contiene `tenant_context.*`; las rutas tenant no satisfacen `auth:platform` y viceversa; un request platform no tiene `TenantContext`; logout de un carril no cierra el otro; el ID de sesión y el token CSRF cambian al autenticar y al cerrar sesión.

11. **¿Requiere decisión adicional?** Sí. El propietario debe aprobar el mecanismo concreto de sesión: cookie/sesión dedicada, namespace estricto sobre la misma cookie o subdominio; también debe decidir si un humano puede tener simultáneamente perfil platform y memberships tenant.

## 4. D-02 — Prefijo de rutas, namespace y protección backend

1. **Problema.** No existe una consola platform. `/sistema` está protegido por un Gate de Owner tenant y no puede promoverse a plataforma. El slug `platform` está reservado, pero eso solo evita que un tenant use ese slug; no crea ni protege `/platform`. La arquitectura propone `/platform`, pero el prefijo no ha sido aprobado formalmente.

2. **Alternativas consideradas.**
   - **A. `/platform/...`** dentro del mismo dominio. Hereda la recomendación documental y el slug reservado.
   - **B. Reutilizar `/sistema`.** Aprovecha una ruta existente, pero hereda el Gate de Owner tenant.
   - **C. Prefijo distinto, por ejemplo `/admin/plataforma`.** Evita expectativas de `/platform`, pero introduce otra convención sin beneficio demostrado.
   - **D. Subdominio platform.** Separa mejor el espacio web, pero depende deDNS/TLS/despliegue y de la decisión D-01.

3. **Ventajas y desventajas.**
   - A es predecible, compatible con el slug reservado y suficientemente separada de `/app/{tenantSlug}`.
   - B es engañosa y crearía un privilegio platform implícito para Owners.
   - C fragmentaría la nomenclatura ya documentada.
   - D refuerza el aislamiento visual y de cookies, pero añade dependencias de infraestructura.

4. **Riesgos.**
   - Colisión entre rutas platform y rutas tenant si se colocan bajo `/app/{tenantSlug}`.
   - Protección solo en frontend, con endpoints HTTP accesibles directamente.
   - Reutilización involuntaria de middleware tenant, policies tenant o props Inertia tenant.
   - Confusión para usuarios si `/sistema` sigue visible como página técnica sin ser plataforma.
   - Suponer que el slug reservado protege la ruta central.

5. **Compatibilidad con arquitectura/código actual.** `routes/web.php:32-34` define `/sistema` con `auth` y `can:view-system-status`; `AppServiceProvider.php:30-39` verifica Owner tenant. `routes/web.php:61-107` agrupa el backoffice bajo `/app/{tenantSlug}` con middleware `tenant`. `config/tenant.php:23` reserva `platform`. No hay ruta `/platform`. Agregar un grupo platform separado es compatible con Laravel y con el enrutamiento actual, siempre que no use el alias `tenant` ni el alias `permission`.

6. **Recomendación técnica razonada, no aprobada.** Aprobar `/platform` como prefijo lógico del carril platform, manteniendo `/sistema` como página técnica tenant/Owner y sin convertirla en consola central. El grupo platform debe quedar fuera de `/app/{tenantSlug}`, usar guard y middleware platform explícitos, y proteger cada acción en backend. El prefijo queda propuesto hasta aprobación formal.

7. **Consecuencias de elegir otra alternativa.**
   - Elegir B mezcla autoridad tenant y plataforma; es la opción de mayor riesgo.
   - Elegir C obligaría a revisar documentación, slugs reservados y referencias futuras sin una ganancia técnica clara.
   - Elegir D condiciona S0 a decisiones de DNS, despliegue y sesión que aún no están tomadas.

8. **Qué implementar en S0 si se aprueba.** Rutas `/platform/login`, `/platform/logout` y `/platform` como mínimo; middleware `guest:platform`, `auth:platform`, perfil activo, contexto platform y permisos platform; respuestas 403/404 seguras; `PlatformLayout` y contrato de props separado; exclusión explícita de `ResolveTenant`, `TenantSession`, `HandleInertiaRequests` con props tenant y policies tenant.

9. **Qué reservar para después.** Rutas de organizaciones, planes, suscripciones, auditoría avanzada, settings, soporte, impersonación y cualquier ruta bajo un subdominio.

10. **Criterio verificable.** Ninguna ruta platform está bajo `/app/{tenantSlug}` ni `/sistema`; una petición HTTP directa sin guard platform devuelve 403/404; una sesión tenant no autoriza `/platform`; un platform admin sin membership no autoriza `/app/{slug}`; las props Inertia platform no contienen `tenant`, `role` ni `permissions` tenant; `/app/platform` devuelve 404 por slug reservado.

11. **¿Requiere decisión adicional?** Sí. El propietario debe aprobar el prefijo final y confirmar que `/sistema` sigue siendo una página técnica de tenant.

## 5. D-03 — Permisos mínimos de S0

1. **Problema.** No hay permisos platform en el código. Los 34 permisos de `PermissionCatalog.php` son tenant-level y el único Gate centralizado relevante verifica Owner tenant. La matriz propuesta lista P-CAP-01 a P-CAP-19, pero S0 no necesita todas esas capacidades y no debe concederlas por comodidad.

2. **Alternativas consideradas.**
   - **A. Solo perfil platform activo, sin permisos granulares.** Simple, pero no permite denegar por función ni auditar decisiones de autorización con precisión.
   - **B. Conjunto mínimo:** `platform.dashboard.view`, `platform.admins.view` y `platform.admins.manage`. Cubre entrar al resumen y administrar admins.
   - **C. Conceder toda la matriz P-CAP-01 a P-CAP-17.** Prematuro: incluye organizaciones, planes, settings y auditoría avanzada.
   - **D. Reutilizar `tenant.*`, `audit.view` o `view-system-status`.** Inválido: son permisos tenant o un Gate de Owner.

3. **Ventajas y desventajas.**
   - A reduce configuración, pero imposibilita deny-by-default por capacidad.
   - B es mínimo, auditable y separable de operaciones futuras.
   - C adelanta decisiones comerciales y de estado de organización que no están resueltas.
   - D crea escalamiento indirecto y confunde los planos de autorización.

4. **Riesgos.**
   - Escalamiento de Owner a Super Admin si se reutilizan permisos tenant.
   - Activación accidental de operaciones de negocio no aprobadas.
   - Concesión implícita por membership, rol tenant o autenticación web.
   - Auditoría incompleta si una acción no tiene permiso identificable.
   - Creación de `platform.*` dentro del catálogo tenant por error de implementación.

5. **Compatibilidad con arquitectura/código actual.** La tabla `roles` pertenece a tenants (`2026_11_18_000001...php:35-44`). El catálogo actual no tiene `platform.*` (`PermissionCatalog.php:8-45`). Por tanto, los permisos platform deben vivir en un catálogo/registro separado, no en `PermissionCatalog`, `roles` ni `permission_role` tenant. No hay `Gate::before` ni bypass global actual; esa ausencia debe conservarse.

6. **Recomendación técnica razonada, no aprobada.** Aprobar como conjunto mínimo de S0 solo `platform.dashboard.view`, `platform.admins.view` y `platform.admins.manage`. Registrar eventos platform es parte del núcleo de S0, pero consultar auditoría central avanzada no es un permiso de arranque. Ningún permiso debe concederse automáticamente por ser Owner, tener membership o autenticarse con `web`.

7. **Consecuencias de elegir otra alternativa.**
   - Elegir A deja autorizaciones binarias y difíciles de auditar.
   - Elegir C introduce capacidades no aprobadas y dependencias de D-10/D-11/D-12/D-13.
   - Elegir D es un riesgo crítico de escalamiento y debe descartarse.

8. **Qué implementar en S0 si se aprueba.** Catálogo platform separado, verificación backend por permiso, middleware de permisos platform, denegación por defecto y pruebas positivas/negativas para los tres permisos. No modificar el catálogo tenant ni las policies existentes.

9. **Qué reservar para después.** `platform.organizations.*`, `platform.plans.*`, `platform.subscriptions.*`, `platform.settings.*`, `platform.audit.view`, `platform.support.access`, impersonación y jerarquías de roles platform.

10. **Criterio verificable.** Un platform admin con `platform.dashboard.view` entra al resumen mínimo; sin ese permiso recibe 403; sin `platform.admins.view` no consulta perfiles; sin `platform.admins.manage` no crea, suspende ni revoca; Owner/Admin/Staff/Barber no satisfacen ningún permiso platform; ningún permiso `platform.*` aparece en `PermissionCatalog.php`.

11. **¿Requiere decisión adicional?** Sí. El propietario debe aprobar los tres nombres exactos, su alcance y la regla de denegación por defecto.

## 6. D-04 — MFA obligatorio en S0 o diferido

1. **Problema.** No hay evidencia de MFA, dependencia MFA, flujo de inscripción, verificación, recuperación ni política aprobada. Existe la recomendación documental de exigir MFA a roles platform, pero convertirla en obligación de S0 implicaría decisiones y dependencias nuevas. La pregunta del propietario es si MFA debe ser obligatorio en S0 y cómo inscribir, verificar y recuperar el segundo factor.

2. **Alternativas consideradas.**
   - **A. No incluir MFA en S0.** Mantiene S0 mínimo; deja credenciales platform protegidas solo por contraseña, throttling y auditoría.
   - **B. TOTP con aplicación autenticadora.** Seguridad fuerte y sin SMS; requiere librería compatible, cifrado de secretos, inscripción, códigos de recuperación y prueba operativa.
   - **C. OTP por SMS o correo.** Fácil de usar, pero depende de proveedor/canal y hereda riesgos de SIM swap o compromiso del correo.
   - **D. WebAuthn/llaves hardware.** Mayor seguridad, pero complejidad de dispositivos, registro, compatibilidad y recuperación.

3. **Ventajas y desventajas.**
   - A es compatible con el estado real y evita inventar proveedor, pero es la opción más débil para cuentas privilegiadas.
   - B es el equilibrio razonable si se decide MFA: no depende de telefonía y permite códigos de recuperación.
   - C puede ser aceptable como factor de respaldo, pero no como único segundo factor para Super Admin sin decisión explicita.
   - D es sólida, pero desproporcionada para preparar S0 sin evidencia de dispositivos o política.

4. **Riesgos.**
   - Instalar una dependencia no aprobada o incompatible con PHP 8.3/Laravel 13.
   - Guardar secretos MFA en texto plano o registrarlos en auditoría.
   - Perder el segundo factor sin un proceso seguro de recuperación.
   - Permitir que la recuperación se convierta en una forma de escalamiento.
   - Bloquear S0 por una política MFA que el propietario aún no ha definido.

5. **Compatibilidad con arquitectura/código actual.** `composer.json:8-13` no lista paquetes MFA. `config/auth.php:95-102` tiene un broker `users` con expiración de 60 minutos y throttle de 60 segundos, pero no hay brokers platform. El login actual usa contraseña y `remember` opcional (`LoginRequest.php:24-39`). No existe infraestructura de secretos MFA ni códigos de recuperación.

6. **Recomendación técnica razonada, no aprobada.** No declarar MFA como obligatorio de facto en S0 sin aprobación. Recomendar que, si el propietario decide exigirlo desde S0, se use **TOTP como factor principal**, con inscripción verificada, secretos cifrados, códigos de recuperación de un solo uso almacenados de forma segura, verificación en cada login platform y recuperación excepcional aprobada. No recomendar SMS o correo como único factor. Cualquier dependencia debe aprobarse y verificarse antes de instalarse.

7. **Consecuencias de elegir otra alternativa.**
   - Elegir A reduce fricción inicial, pero aumenta el riesgo de compromiso de cuentas centrales.
   - Elegir C introduce dependencia externa y riesgo de intercambio de SIM o correo comprometido.
   - Elegir D eleva coste operativo y puede bloquear el arranque.
   - Declarar MFA obligatorio sin definir recuperación puede dejar admins legítimos sin acceso.

8. **Qué implementar en S0 si se aprueba.** Solo la variante aprobada: flujo de inscripción TOTP, verificación de código, estado `mfa_enrolled_at`, secretos protegidos, códigos de recuperación de un solo uso, throttle de intentos, eventos de auditoría y regla clara de recuperación. Si no se aprueba, S0 debe omitir MFA y dejar la decisión pendiente sin afirmar que existe.

9. **Qué reservar para después.** WebAuthn, SMS, proveedores externos, política de reinscripción periódica, MFA para usuarios tenant y sincronización con identity provider corporativo.

10. **Criterio verificable.** Si MFA se aprueba: ningún platform admin activo puede completar login sin segundo factor; un código inválido es rechazado y auditado sin revelar si el factor existe; los códigos de recuperación son de un solo uso; los secretos no aparecen en logs ni props; la pérdida del factor sigue el proceso excepcional aprobado. Si MFA se difiere: no hay afirmación documental ni funcional de que MFA exista.

11. **¿Requiere decisión adicional?** Sí. Requiere aprobar si entra en S0 o se difiere, factor permitido, dependencia, política de inscripción, códigos de recuperación y proceso de pérdida del segundo factor.

## 7. D-05 — Recuperación ordinaria y excepcional

1. **Problema.** El restablecimiento actual pertenece al flujo tenant. Usa el broker `users`, reutiliza `User` y solo invalida sesiones si el driver es `database`; además, captura fallos sin bloquear (`NewPasswordController.php:74-89`). Para platform hay que distinguir dos casos: olvido de contraseña y pérdida/compromiso del segundo factor o del perfil. No se puede reutilizar ciegamente el flujo tenant ni permitir que recuperar una cuenta otorgue platform.

2. **Alternativas consideradas.**
   - **A. Reutilizar el reset tenant actual sin cambios.** Debe rechazarse: no distingue platform, no garantiza invalidación y no audita actor platform.
   - **B. Flujo platform propio sobre la misma credencial `User`.** Reutiliza hash y broker apropiado, pero invalida sesiones platform de forma explícita y audita el evento.
   - **C. Credenciales platform separadas.** Aísla recuperación, pero duplica cuentas y secretos; ya evaluada en D-01.
   - **D. Recuperación manual por administración/platform.** Conveniente para casos excepcionales, pero requiere verificación de identidad y aprobación.

3. **Ventajas y desventajas.**
   - A es mínima, pero insegura para una consola central.
   - B mantiene una sola identidad humana y permite controlar sesiones platform.
   - C duplica superficie de credenciales.
   - D puede resolver pérdida de MFA o compromiso, pero necesita procedimiento y evidencia.

4. **Riesgos.**
   - No invalidar sesiones platform vigentes tras un cambio de contraseña.
   - Reactivar un perfil suspendido/revocado por accidente.
   - Permitir que el correo sea el único control de identidad para una cuenta privilegiada.
   - Registrar tokens o códigos en auditoría.
   - Responder de forma distinta según exista o no la cuenta platform.

5. **Compatibilidad con arquitectura/código actual.** `config/auth.php:95-102` define un broker `users`; `PasswordResetLinkController.php:25-43` usa respuesta uniforme; `NewPasswordController.php:37-55` restablece contraseña y llama a `invalidateUserSessions()`. Esa invalidación solo opera con driver `database` y no cubre de forma demostrable stores platform separados. Por tanto, la recuperación platform necesita política explícita de invalidación.

6. **Recomendación técnica razonada, no aprobada.** Distinguir claramente:
   - **Recuperación ordinaria:** olvido de contraseña de un `User` con perfil platform activo; flujo platform propio o broker dedicado, tokens de un solo uso y caducidad corta, throttle, respuesta uniforme, invalidación explícita de sesiones platform y auditoría.
   - **Recuperación excepcional:** pérdida del segundo factor, cuenta suspendida/revocada o presunto compromiso; verificación de identidad, aprobación registrada, rehabilitación deliberada si procede, revocación de sesiones y notificación/auditoría reforzada.
   No debe aprobarse ninguna recuperación que reactive automáticamente un perfil revocado o conceda platform a quien no lo tenía.

7. **Consecuencias de elegir otra alternativa.**
   - Elegir A deja sesiones tenant o platform vigentes y evidencia incompleta.
   - Elegir C duplica cuentas y aumenta coste de soporte.
   - Permitir recuperación puramente por correo facilita escalamiento si el correo está comprometido.
   - No definir recuperación excepcional puede inmovilizar administradores legítimos tras perder MFA.

8. **Qué implementar en S0 si se aprueba.** Flujo o reglas aprobadas de reset platform, invalidación explícita de todas las sesiones platform del usuario, auditoría de solicitud/éxito/fallo/throttling, respuesta uniforme y procedimiento excepcional documentado. Si MFA se aprueba en D-04, recuperación de código de respaldo y pérdida de factor deben quedar alineadas.

9. **Qué reservar para después.** Recuperación por proveedor externo, soporte guiado en tenant, autoservicio para rehabilitación de perfiles revocados y notificaciones avanzadas.

10. **Criterio verificable.** Tras un reset aprobado, las sesiones platform del usuario dejan de ser válidas; el token es de un solo uso y caduca; los intentos están limitados y auditados; la respuesta no revela existencia de cuenta; una cuenta revocada no recupera acceso por reset; un código de recuperación MFA no puede reutilizarse; ningún secreto aparece en logs.

11. **¿Requiere decisión adicional?** Sí. El propietario debe aprobar el alcance de invalidación, si la recuperación ordinaria es autoservicio o asistida, y quién puede autorizar la recuperación excepcional.

## 8. D-06 — Aprovisionamiento inicial del primer Super Admin

1. **Problema.** No hay platform admin, tabla `platform_admins`, ruta de alta ni mecanismo de invitación. El login tenant actual excluye usuarios sin memberships. Si el primer administrador se crea de forma informal, la auditoría nace incompleta y el sistema podría quedar sin evidencia de quién concedió el privilegio.

2. **Alternativas consideradas.**
   - **A. Comando Artisan controlado y auditado.** Similar en espíritu a `mb:tenant:create` (`CreateTenant.php:17-108`), con validación, transacción y evento `system`/`platform_admin.created`.
   - **B. Seeder o migración con administrador por defecto.** Rápido, pero incorpora credenciales o secretos al despliegue y no refleja aprobación humana.
   - **C. Alta mediante ruta HTTP desde un tenant.** Permitiría que Owner/Admin eleven privilegios; riesgo crítico.
   - **D. Inserción manual en base de datos.** Sin validación ni auditoría confiable.

3. **Ventajas y desventajas.**
   - A es trazable, reproducible y compatible con operación controlada.
   - B es peligrosa por secretos y falta de evidencia de consentimiento.
   - C rompe la separación plataforma/tenant.
   - D no es verificable.

4. **Riesgos.**
   - Autoaprovisionamiento desde tenant.
   - Creación de más de un primer administrador sin control.
   - Credenciales en logs, historial de comandos o variables de entorno.
   - Alta de un usuario con perfil suspendido/revocado.
   - Concesión sin registro de aprobación, actor, motivo y hora.

5. **Compatibilidad con arquitectura/código actual.** `CreateTenant.php:26-107` muestra un patrón existente de comando con validación, `DB::transaction()` y creación controlada. `User.php:14-50` permite reutilizar una identidad global, pero no tiene relación platform. No hay comandos de plataforma. El aprovisionamiento debe crear solo el perfil platform; no debe crear memberships tenant.

6. **Recomendación técnica razonada, no aprobada.** Para el primer administrador, recomendar un comando Artisan controlado, idempotente y auditado, ejecutado solo por operación autorizada, con aprobación registrada fuera del sistema. El evento inicial debe usar un actor `system` o equivalente explícito con evidencia de la orden/aprobación. No crear credenciales nuevas si ya existe el `User`; no aceptar contraseñas como argumento visible; no permitir que una ruta tenant cree platform admins.

7. **Consecuencias de elegir otra alternativa.**
   - Elegir B o D debilita la cadena de custodia del privilegio.
   - Elegir C permite escalamiento desde tenant.
   - No definir aprovisionamiento bloquea el primer acceso platform.

8. **Qué implementar en S0 si se aprueba.** Comando platform con validación de `User` existente, rol platform aprobado, estado activo, prevención de duplicados, transacción, auditoría `platform_admin.created`, salida segura sin secretos y reglas de revocación/cambio de rol auditadas. Si se aprueba administración HTTP, requiere D-07 y permisos D-03.

9. **Qué reservar para después.** Invitaciones por correo, portal de administración de admins, delegación a otros roles, aprobación dual y sincronización con directorio corporativo.

10. **Criterio verificable.** El comando rechaza usuarios inexistentes, duplicados y perfiles revocados; crea exactamente un perfil activo; no modifica `tenant_memberships`, `roles` ni `permission_role`; escribe evento de auditoría con actor y aprobación; la salida no muestra contraseñas ni tokens; el primer login depende de las decisiones D-04/D-05 aprobadas.

11. **¿Requiere decisión adicional?** Sí. El propietario debe aprobar quién ejecuta el aprovisionamiento, qué rol se concede, qué evidencia de aprobación se exige y si la administración posterior será CLI, HTTP o mixta.

## 9. D-07 — Auditoría central y fallo cerrado

1. **Problema.** La auditoría actual registra actor con `Auth::user()` del guard por defecto, infiere tenant desde `TenantContext` y captura errores sin bloquear la operación (`AuditLogger.php:17-45`). Eso puede ser aceptable para tenant, pero no para altas, revocaciones, cambios de rol, credenciales o accesos platform. El propietario debe decidir qué operaciones se cancelan si no se puede auditar, sin bloquear toda la aplicación de forma indiscriminada.

2. **Alternativas consideradas.**
   - **A. Reutilizar `audit_logs` con comportamiento best-effort.** Baja complejidad; indeterminación del actor platform y pérdida silenciosa de evidencia.
   - **B. Store `platform_audit_logs` separado y fallo cerrado para mutaciones privilegiadas.** Recomendable: actor central explícito, contexto propio y aborto de la mutación si falla la escritura.
   - **C. Store separado pero best-effort.** Mejora el modelo de datos, pero mantiene pérdida de evidencia.
   - **D. Solo log externo/SIEM.** Depende de infraestructura y disponibilidad no verificadas.

3. **Ventajas y desventajas.**
   - A es compatible con el código actual, pero insuficiente para seguridad platform.
   - B incrementa la complejidad y exige transacción/coordinación, pero hace verificable la trazabilidad.
   - C reduce fricción, pero deja la misma brecha crítica.
   - D puede ser complementaria, no sustituto de un store local obligatorio.

4. **Riesgos.**
   - Mutación privilegiada sin evento.
   - Actor platform indistinto del actor tenant.
   - Registro de secretos, tokens o cookies.
   - Pérdida de request id, IP, resultado, antes/después y motivo.
   - Bloqueo indebido de operaciones no privilegiadas o de toda la aplicación por un fallo de auditoría.

5. **Compatibilidad con arquitectura/código actual.** `AuditLogger.php:51-94` contiene saneamiento reutilizable. Sin embargo, `AuditLogger.php:42-44` captura errores; `audit_logs.tenant_id` es nullable (`2026_11_20_000001...php:13`); `AuditLogController.php:58` filtra por tenant; `AuditLog.php:9-40` no aplica scope. Por tanto, reutilizar solo el saneamiento es válido; reutilizar la semántica actual no lo es.

6. **Recomendación técnica razonada, no aprobada.** Crear un store platform separado, con actor platform explícito, request id, resultado, contexto saneado y snapshots mínimos. Aplicar fallo cerrado solo a operaciones privilegiadas: alta/suspensión/revocación/cambio de rol de platform admins, cambio de permisos, MFA, recuperación y cualquier mutación de credenciales. No bloquear por defecto páginas públicas, lecturas tenant ni el cierre de sesión. Para login exitoso: si no se puede auditar, no debe quedar establecida la sesión platform. Para logout: la sesión debe destruirse aunque la auditoría falle, con error reportado. Para accesos denegados: la denegación ya es el estado seguro; el fallo de auditoría se reporta, nunca convierte la denegación en acceso.

7. **Consecuencias de elegir otra alternativa.**
   - Elegir A o C permite mutaciones críticas sin evidencia.
   - Elegir D añade dependencia externa no aprobada.
   - Aplicar fail-closed a toda la aplicación causaría indisponibilidad desproporcionada.
   - No definir eventos obligatorios deja lagunas en login, logout, denegaciones y recuperación.

8. **Qué implementar en S0 si se aprueba.** Store `platform_audit_logs`; saneamiento extraído sin cambiar el logger tenant; eventos obligatorios `platform.login.succeeded`, `platform.login.failed`, `platform.login.throttled`, `platform.logout`, `platform.access.denied`, `platform.permission.denied`, `platform_admin.created`, `platform_admin.role_changed`, `platform_admin.status_changed`, `platform_admin.revoked`, `platform_context.violation`, más eventos de credenciales/MFA/recuperación si D-04/D-05 se aprueban. Regla de aborto por operación y notificación del fallo.

9. **Qué reservar para después.** Consulta avanzada, filtros ricos, exportación, dashboard de actividad, retención, anonimización, `legal_hold` y correlación con audit_logs tenant. Esos temas dependen de S4 y/o D-20.

10. **Criterio verificable.** Cada evento obligatorio contiene actor platform correcto, acción, resultado, request id, IP y contexto saneado; login fallido no registra contraseña ni token; simular fallo del store aborta alta/revocación/cambio de rol; el logout destruye sesión aunque falle el log; una negación nunca se convierte en acceso; no hay edición/eliminación de logs desde UI.

11. **¿Requiere decisión adicional?** Sí. El propietario debe aprobar la lista exacta de eventos, qué operaciones se abortan, política de alertas y que retención/exportación queda fuera de S0.

## 10. Análisis transversal de dependencias

| Decisión | Depende de | Afecta a | Observación |
|---|---|---|---|
| D-01 | Modelo `User` + perfil platform; configuración de sesión | D-02, D-04, D-05, D-06, D-07 | Sin carril de sesión definido, las demás decisiones no son verificables. |
| D-02 | D-01 | D-03, D-07 | El prefijo define dónde se aplican guard, middleware y permisos. |
| D-03 | D-01, D-02 | D-06, D-07 | Define qué puede hacer un admin antes de conceder el primer perfil. |
| D-04 | D-01, D-05, D-06 | D-05, D-07 | Si MFA entra en S0, recuperación e inscripción deben decidirse antes de crear cuentas operativas. |
| D-05 | D-01, D-04 | D-06, D-07 | La recuperación afecta sesiones, credenciales y auditoría. |
| D-06 | D-01, D-03, D-07 | D-04, D-05 | El primer admin debe nacer con permiso, sesión y auditoría definidos. |
| D-07 | D-01 | Todas | Es transversal; la auditoría mínima debe acordarse antes de cualquier mutación platform. |

### Orden recomendado de aprobación

1. **D-01:** aislamiento de identidad/sesión. Es la base de seguridad.
2. **D-03:** permisos mínimos de S0. Define el contenido del carril platform.
3. **D-02:** prefijo y protección de rutas. Define dónde se aplica el carril.
4. **D-07:** auditoría central y reglas de fallo cerrado. Debe estar acordada antes de conceder privilegios.
5. **D-05:** recuperación e invalidación de sesiones.
6. **D-06:** aprovisionamiento del primer administrador.
7. **D-04:** MFA; puede aprobarse para S0 o diferirse, pero no debe declararse existente sin implementación.

### Orden de implementación condicionada, si el propietario autoriza S0

1. Catálogo platform, modelo/perfil y migraciones aprobadas.
2. Sesión/cookie platform, guard y middleware de contexto.
3. Store de auditoría y servicios de registro/fallo cerrado.
4. Login/logout platform y protección de rutas.
5. Permisos mínimos y dashboard vacío seguro.
6. Aprovisionamiento controlado.
7. Recuperación y, solo si se aprobó, MFA.
8. Pruebas en entorno aislado y verificación de regresión tenant.

## 11. Matriz de pendientes antes de autorizar S0

| ID | Tema pendiente | Bloqueo principal | Consecuencia si no se decide | Estado |
|---|---|---|---|---|
| D-01 | Sesión/cookie/namespace/subdominio platform | No hay configuración de sesión platform ni evidencia de despliegue | No se puede afirmar aislamiento | `Pendiente` |
| D-02 | Prefijo `/platform` y grupo de rutas | `/sistema` no es platform; slug reservado no protege rutas | Riesgo de confusión y bypass | `Pendiente` |
| D-03 | Permisos mínimos S0 | No hay catálogo platform; catálogo actual es tenant | No hay autorización deny-by-default | `Pendiente` |
| D-04 | MFA en S0 o diferido | No hay proveedor, política ni recuperación | No puede afirmarse MFA obligatorio | `Pendiente` |
| D-05 | Recuperación ordinaria/excepcional | Reset actual no garantiza invalidación platform | Sesiones o privilegios pueden persistir | `Pendiente` |
| D-06 | Aprovisionamiento inicial | No hay primer admin ni ruta de alta | Cadena de custodia incompleta | `Pendiente` |
| D-07 | Auditoría y fail-closed | Auditoría actual captura errores y es tenant-oriented | Mutaciones críticas sin evidencia | `Pendiente` |

Decisiones que este expediente **no** abre ni cierra: `P-01..P-10`, `D-08`, `D-15`, `D-20`, `D-10`, `D-11`, `D-12`, `D-13`, `D-17`, `D-19`, `C-07`, `C-08`, `C-09`, Etapa 3.2 y Etapa 3.3.

## 12. Criterios verificables consolidados

Estos criterios son para futura verificación en entorno aislado. Este expediente no los ejecuta.

| Ámbito | Criterio |
|---|---|
| Identidad | Un platform admin se identifica por `User` + perfil platform activo; nunca por membership, rol tenant ni `view-system-status`. |
| Sesión | No existen `tenant_context.*` en sesión platform; no existen claves platform en sesión tenant; logout es independiente salvo cambio de contraseña/recuperación aprobada. |
| Contexto | Un request no tiene simultáneamente `TenantContext` y `PlatformContext`. |
| Rutas | `/platform` queda fuera de `/app/{tenantSlug}` y de `/sistema`; las rutas protegidas fallan en backend sin UI. |
| Permisos | Los tres permisos mínimos son platform, no tenant; denegación por defecto; sin `Gate::before` ni bypass global. |
| Cross-contexto | Owner/Admin/Staff/Barber no entran a platform; platform admin sin membership no entra a tenant. |
| Auditoría | Eventos platform con actor central, request id, IP, resultado y contexto saneado; secretos nunca registrados. |
| Fail-closed | Fallo de auditoría aborta mutaciones privilegiadas; no bloquea toda la aplicación ni impide destruir la sesión en logout. |
| Aprovisionamiento | Primer admin creado por mecanismo aprobado, con evidencia y sin secretos en logs. |
| Recuperación | Tokens de un solo uso, caducidad, throttle, invalidación de sesiones y no reactivación de perfiles revocados. |
| MFA | Solo si se aprueba: inscripción verificada, segundo factor obligatorio, códigos de recuperación seguros y sin secretos en logs. |
| Regresión tenant | Login, selección de tenant, RBAC, auditoría tenant y páginas existentes conservan su comportamiento. |

## 13. Exclusiones explícitas de S0

- No crear organizations, planes, suscripciones, pagos ni facturas.
- No crear soporte, impersonación ni sesiones temporales de asistencia.
- No modificar `PermissionCatalog.php`, roles tenant ni policies tenant para dar acceso “global”.
- No promover `/sistema` a consola platform.
- No usar slugs reservados como mecanismo de autorización.
- No habilitar exportación, retención, anonimización ni borrado de logs; eso depende de D-20.
- No resolver DST, R12, 403/422 ni aceptación de Etapa 3.2; eso pertenece a P-01..P-10.
- No autorizar Etapa 3.3 ni cambios operativos en citas.

## 14. Riesgos residuales tras aprobación condicional

| Riesgo | Condición | Mitigación o decisión requerida |
|---|---|---|
| Sesión compartida | Si se elige mismo cookie con namespace | Pruebas estrictas de ausencia de `tenant_context.*`; considerar cookie dedicada. |
| Subdominio no preparado | Si se elige D-01 alternativa C | Decisiones de DNS/TLS/despliegue antes de implementar. |
| MFA inexistente | Si se difiere D-04 | No afirmar que existe; compensar con throttling, auditoría y recuperación estricta. |
| Recuperación débil | Si se reutiliza flujo tenant | Definir invalidación platform explícita y verificación de identidad. |
| Escalamiento desde tenant | Si se permite alta HTTP sin control | Prohibir rutas tenant; exigir permiso platform y auditoría. |
| Auditoría silenciosa | Si se reutiliza `AuditLogger` completo | Store platform y fail-closed para mutaciones privilegiadas. |
| Prematuridad comercial | Si se conceden permisos de planes/suscripciones | Mantenerlos fuera de S0 hasta D-10/D-11/D-12. |
| Confusión de nombres | Si se usa “Organización” sin decisión | Mantener `Tenant` como término técnico hasta decisión formal. |

## 15. Registro de lo revisado y lo no ejecutado

### Revisado

- Los cinco documentos indicados en el encabezado, completos.
- Código actual de autenticación, guard, sesión, throttling, restablecimiento, middleware tenant, contexto tenant, catálogo de permisos, gate `/sistema`, auditoría, slugs reservados, comandos disponibles, arranque Laravel, dependencias declaradas y versión bloqueada del framework.
- Documentación previa de dependencias relevantes citada por esos documentos.

### No ejecutado

- No se creó ni modificó código PHP, React, TypeScript, CSS ni configuración.
- No se editaron `config/auth.php`, `config/session.php`, `bootstrap/app.php`, `routes/web.php`, policies, middleware, modelos ni migraciones.
- No se crearon migraciones, tablas, usuarios, contraseñas, tokens ni credenciales.
- No se conectó a bases de datos protegidas ni se ejecutaron consultas.
- No se instalaron dependencias ni se configuró MFA.
- No se ejecutaron pruebas que modifiquen estado ni suite completa sobre configuración protegida.
- No se hicieron commits, push ni deploy.
- No se cerró Etapa 3.2 ni se autorizó Etapa 3.3.
- No se resolvieron `P-01..P-10`, `D-08`, `D-15`, `D-20` ni otras decisiones pendientes.

## 16. Contradicciones o puntos sin resolver que se reportan al propietario

1. **Guard platform versus sesión separada.** La documentación previa habla de “guard platform + sesión/cookie distinta” como si fuera automático. El código tiene una sola configuración global de sesión. No se resuelve porque depende de la aprobación D-01 y de compatibilidad de despliegue.
2. **MFA recomendado versus MFA inexistente.** La documentación propone MFA obligatorio, pero no hay proveedor, dependencia, flujo ni política. No se resuelve porque D-04 requiere decisión del propietario.
3. **Auditoría reutilizable versus auditoría platform.** `AuditLogger` tiene saneamiento útil, pero captura fallos y es tenant-oriented. No se resuelve porque D-07 debe aprobar store separado y reglas de fallo cerrado.
4. **`/sistema` versus consola central.** `/sistema` usa Gate de Owner tenant. No puede promoverse sin mezclar autorización tenant y platform; queda como página técnica hasta D-02.
5. **Slug reservado versus protección de ruta.** `platform` está reservado como slug tenant, pero no protege `/platform`. La diferencia debe aprobarse con D-02.
6. **No modificar permisos versus crear permisos platform.** Los `platform.*` son nuevos y separados; no son una ampliación del catálogo tenant. La distinción queda sujeta a D-03.
7. **Sin soporte versus roles `support`/`billing` propuestos.** Esos roles no están activos ni implementados; quedan pendientes y fuera de S0.
8. **Recuperación actual versus recuperación platform.** El reset actual solo invalida sesiones con driver `database` y captura fallos. No se resuelve porque D-05 requiere política de invalidación.
9. **`BelongsToTenant::creating()` sin contexto.** No bloquea creación tenant-aware. S0 debe evitar esos registros; la corrección estructural queda fuera de este expediente.
10. **Prioridad de middleware.** `prependToPriorityList` ordena middleware presentes, no inyecta `ResolveTenant` en rutas platform; aun así, el grupo platform debe excluirlo explícitamente. La configuración concreta queda sujeta a implementación aprobada de D-01/D-02.

## 17. Tabla final de decisiones

| Decisión | Recomendación técnica | Estado | Requiere aprobación |
|---|---|---|---|
| D-01 | `User` + perfil platform; guard y sesión/cookie platform dedicada; contexto sin tenant | Pendiente | Sí |
| D-02 | Prefijo `/platform`, grupo separado, `/sistema` no promovido | Pendiente | Sí |
| D-03 | Permisos mínimos: `platform.dashboard.view`, `platform.admins.view`, `platform.admins.manage` | Pendiente | Sí |
| D-04 | MFA no declarado existente; si se aprueba, TOTP con recuperación segura | Pendiente | Sí |
| D-05 | Recuperación ordinaria platform + recuperación excepcional con verificación | Pendiente | Sí |
| D-06 | Aprovisionamiento inicial por comando controlado y auditado | Pendiente | Sí |
| D-07 | Store platform separado y fail-closed para mutaciones privilegiadas | Pendiente | Sí |
