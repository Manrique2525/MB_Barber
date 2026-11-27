# Arquitectura Super Admin SaaS — propuesta para aprobación

- **Fecha:** 25 de noviembre de 2026.
- **Naturaleza:** análisis, arquitectura funcional/técnica y documentación. No implementación.
- **Estado:** propuesta para aprobación. No autoriza código, migraciones, rutas, cambios de permisos ni inicio de Etapa 3.3.
- **Antecedente principal:** `docs/producto/auditoria-flujos-operativos-mvp.md`.
- **Restricción crítica:** el Super Admin es un nivel central de la plataforma, no un Owner/Admin de barbería con permisos ampliados.

## 1. Estado actual

### 1.1 Capacidades existentes relacionadas

| Capacidad | Estado real | Evidencia |
|---|---|---|
| Identidad global de usuario | Existe, pero es la usada por el backoffice tenant | `config/auth.php:18-21`, `:40-45`; `app/Models/User.php:14-19` |
| Login, recuperación y logout | Existe con guard `web` | `routes/web.php:36-59` |
| Login exige membresía activa | Existe; un usuario sin tenant no puede entrar | `app/Http/Controllers/Auth/AuthenticatedSessionController.php:34-52` |
| Selección de tenant | Existe | `routes/web.php:55-58`; `TenantSelectionController.php:18-81` |
| Resolución de tenant por slug | Existe y es fail-closed | `routes/web.php:61-63`; `ResolveTenant.php:24-81` |
| Contexto tenant | Existe, con permisos y membership | `TenantContext.php:20-101` |
| Roles tenant | Owner, Admin, Staff y Barber | `PermissionCatalog.php:48-95`; `TenantProvisioner.php:187-207` |
| Modelo Tenant | Existe como barbería/cliente del SaaS | `app/Models/Tenant.php:13-29`; migración `2026_11_18_000001` |
| Estado activo/inactivo | Existe como `tenants.is_active` | `Tenant.php:13-29` |
| Configuración tenant | Existe: nombre, slug, moneda, zona horaria | `TenantSettingsController.php:18-73` |
| Auditoría tenant | Existe para mutaciones de backoffice y agenda | `AuditLogger.php:17-45`; `AuditLogController.php:16-68` |
| `/sistema` | Existe, pero no es consola platform | `routes/web.php:32-34`; `AppServiceProvider.php:30-39` |
| Slugs reservados | `platform`, `billing`, `support`, `sistema` ya están reservados | `config/tenant.php:12`, `:23`, `:29`, `:32` |
| Componentes TailAdmin | Existen y son reutilizables | `docs/diseno/design-system.md:24-32`, `:47-65` |

### 1.2 Capacidades que no existen

- No hay modelo `PlatformAdmin`, tabla `platform_admins`, guard `platform`, sesión central ni cookie separada.
- No hay rol `super_admin` en el catálogo implementado.
- No hay ruta `/platform`, controladores de plataforma ni middleware de plataforma.
- No hay `PlatformContext` ni autorización central.
- No hay modelo `Organization`; el concepto se discute en documentación de diseño, pero en código solo existe `Tenant`.
- No hay planes, versiones de plan, features, límites, suscripciones, pagos, facturas, renovaciones ni periodos de gracia en base de datos o código.
- No hay permisos `platform.*` en `PermissionCatalog.php:8-45`.
- No hay dashboard central ni métricas globales.
- No hay auditoría de plataforma con actor central.
- No hay acceso de soporte ni impersonación.
- No hay pruebas de Super Admin, planes, suscripciones ni facturación.

### 1.3 Distinción de actores

| Actor | Naturaleza real | No debe confundirse con |
|---|---|---|
| Owner | Rol tenant con todos los permisos del espacio | Super Admin |
| Admin | Rol tenant sin `tenant.update` ni `booking_settings.manage` | Super Admin |
| Staff | Rol tenant operativo limitado | Administrador de plataforma |
| Barber | Rol tenant con alcance propio | Usuario de plataforma |
| Super Admin | Nivel platform propuesto, fuera de memberships | Owner con muchos permisos |

La auditoría previa ya establece que `/sistema` no puede presentarse como consola Super Admin porque su Gate verifica memberships `owner` de tenant (`docs/producto/auditoria-flujos-operativos-mvp.md:112-113`).

### 1.4 Documentación previa relevante

Existe documentación de arquitectura base que propone:

- Panel de plataforma en `/platform/...` con guard y permisos propios (`docs/fase-0.6/02-arquitectura-general.md:23`, `:44`).
- Contexto platform separado y sin acceso operativo accidental a tenants (`docs/fase-0.6/03-multi-tenancy-y-seguridad.md:40-44`).
- `platform_admins` como plano separado (`docs/fase-0.6/04-identidad-roles-y-permisos.md:17`, `:59-69`).
- Entidades `plans`, `plan_versions`, `plan_features`, `plan_change_applications`, `subscriptions`, `subscription_events`, `subscription_plan_changes`, `platform_admins` y `platform_audit_logs` (`docs/fase-0.6/05-modelo-de-dominio.md:22-30`).
- Paquetes SaaS con decisiones D-10, D-11 y D-12 aprobadas el 25/11/2026 como fuente para futuras especificaciones, sin implementación autorizada (`docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`).
- Sin impersonación en MVP (`docs/fase-0.6.2/05-informe-de-cierre.md:287`).

Todo lo anterior es diseño o decisión documental, no implementación.

## 2. Arquitectura propuesta

### 2.1 Contextos de aplicación

| Contexto | Audiencia | Ruta propuesta | Estado |
|---|---|---|---|
| Sitio público | Visitantes | `/` | Implementado |
| Backoffice tenant | Personal del tenant | `/app/{tenantSlug}/...` | Implementado |
| Plataforma | Super Admin / roles platform | `/platform/...` | Propuesto, pendiente de aprobación |
| Portal cliente | Clientes | `/mi-cuenta/...` | Fuera de alcance de este documento |
| Reservación pública | Clientes/invitados | `/b/{tenantSlug}/...` | Fuera de alcance de este documento |
| Salud técnica | Operación | `/up` | Implementado por framework |

La ruta exacta del panel platform no se fija aquí. `/platform` es la recomendación heredada de `docs/fase-0.6/02-arquitectura-general.md:23` y compatible con el slug reservado en `config/tenant.php:23`.

### 2.2 Capas propuestas

```text
Petición platform
  -> middleware global
  -> guard platform + sesión platform
  -> PlatformContext inmutable
  -> autorización por permisos platform
  -> Form Request / acción de plataforma
  -> transacción o consulta central autorizada
  -> PlatformAuditLogger
  -> respuesta Inertia
  -> PlatformLayout
```

Reglas:

- En plataforma no se resuelve `TenantContext` por defecto.
- Un listado global de organizaciones consulta datos de `tenants`; no consulta modelos operativos tenant-aware sin una acción central explícita.
- El detalle de una organización debe pasar por un servicio de plataforma que valide permiso, alcance y auditoría.
- Ninguna ruta `/app/{tenantSlug}` debe poder conceder, detectar ni inferir identidad platform.
- Ningún permiso platform se agrega al catálogo tenant actual.

### 2.3 Componentes lógicos propuestos

| Capa | Componente propuesto | Responsabilidad |
|---|---|---|
| Identidad | `PlatformAdmin` | Perfil de administración central ligado a `User` |
| Autenticación | Guard `platform` | Sesión separada del guard `web` |
| Contexto | `PlatformContext` | Actor platform, rol, permisos, IP, request id |
| Autorización | Permisos `platform.*` | Decisión denegar por defecto |
| Dominio | Servicios Platform/Organizations/Plans | Operaciones centrales auditables |
| Auditoría | `PlatformAuditLogger` | Eventos centrales con saneamiento existente |
| UI | `PlatformLayout` | Shell separado del backoffice tenant |

## 3. Separación plataforma/tenant

| # | Requisito | Diseño propuesto | Restricción |
|---|---|---|---|
| 1 | Identidad del Super Admin | `users` + perfil `platform_admins` | No usar `is_super_admin` en `users`; no heredar de memberships |
| 2 | Autenticación central | Guard `platform`, sesión/cookie distintas | No reutilizar sesión `web` ni `TenantSession` |
| 3 | Autorización | Permisos platform propios y deny-by-default | No mezclar con `PermissionCatalog` tenant |
| 4 | Acceso a administración | Rutas fuera de `/app/{tenantSlug}` | `/sistema` no se promueve a consola platform |
| 5 | Resolución de tenant | Solo cuando una acción platform lo requiere explícitamente | No aceptar `tenant_id` de body/query/header |
| 6 | Prevención de acceso accidental | `PlatformContext` no contiene tenant por defecto; servicios centrales validan cada acceso | No bypass global de scopes tenant-aware |
| 7 | Auditoría central | Eventos platform con actor central, antes/después, resultado y contexto | Reutilizar saneamiento de `AuditLogger.php:51-94` |
| 8 | Escalamiento de privilegios | Alta/baja de platform admins solo desde plataforma, con MFA y auditoría | Ninguna ruta tenant puede crear `platform_admins` |

### 3.1 Acceso de soporte

- No se implementa ni se diseña como comportamiento automático.
- El Super Admin no se convierte en usuario normal de todas las barberías.
- No se propone impersonación.
- Si en el futuro se aprueba acceso de soporte, debe ser una capacidad independiente con sesión temporal, consentimiento, alcance, expiración, MFA, solo lectura por defecto y auditoría; hoy permanece pendiente en D-13 (`docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:955`).
- El riesgo C-09 ya advierte que habilitar soporte sin control sería crítico (`docs/fase-0.6.1/03-contradicciones-y-riesgos.md:96-104`).

## 4. Identidad Super Admin

### 4.1 Modelo propuesto

`platform_admins`:

- `id`, `public_id`.
- `user_id` único.
- `role`: `super_admin`, `support`, `billing` — propuesto, no aprobado.
- `status`: `active`, `suspended`, `revoked`.
- `mfa_required` y evidencia de MFA.
- `granted_by_user_id`, `granted_at`, `revoked_at`, `revoked_by_user_id`.
- Timestamps.

La base documental es `docs/fase-0.6/04-identidad-roles-y-permisos.md:59-69`.

### 4.2 Reglas de identidad

- Un `User` puede tener memberships tenant y, además, perfil platform; las dos cosas son independientes.
- Tener perfil platform no crea memberships.
- Tener rol Owner en un tenant no crea perfil platform.
- Un platform admin suspendido no puede autenticarse en `/platform`.
- Un platform admin revocado conserva su historial, pero pierde acceso inmediato.
- La alta/baja requiere aprobación, MFA y registro central.

### 4.3 Autenticación

- Formulario de login platform separado del login tenant.
- Guard `platform` con provider de usuarios y sesión independiente.
- Rate limiting propio.
- MFA obligatorio para roles platform; la política exacta queda pendiente de aprobación.
- Logout platform no debe cerrar necesariamente una sesión tenant, y viceversa.
- No debe existir “cambiar a tenant” desde la sesión platform.

## 5. Dashboard central

### 5.1 Widgets propuestos

| Widget | Dato disponible hoy | Cálculo propuesto | Requiere decisión |
|---|---|---|---|
| Total de organizaciones | Sí | `count(tenants)` | Definir si incluye inactivas y eliminadas lógicas futuras |
| Organizaciones activas | Parcial | `count(tenants where is_active=true)` | `is_active` no distingue activa/suspendida/en configuración |
| Organizaciones suspendidas | No | Requiere modelo de estados | Sí |
| Organizaciones en configuración inicial | No | Requiere estado de onboarding o milestone | Sí |
| Distribución por plan | No | Requiere planes y suscripciones | Sí |
| Suscripciones vigentes | No | Requiere `subscriptions` | Sí; D-10/D-11/D-12 aprobadas, implementación no autorizada |
| Crecimiento de organizaciones | Parcial | Agrupar `tenants.created_at` por periodo | Periodo, timezone y fecha de referencia |
| Cambios recientes | Parcial | Consulta filtrable de `audit_logs` | Unificar actores platform y tenant |
| Actividad administrativa | No | Requiere `platform_audit_logs` | Sí |
| Alertas de plataforma | No | Requiere reglas/umbrales | Sí |
| Salud técnica | Parcial | `SystemStatus::payload()` | No reutilizar Gate de Owner como autorización platform |

### 5.2 Filtros y periodos

Filtros propuestos:

- Búsqueda por nombre o slug de organización.
- Estado de organización, una vez definido.
- Rango de fechas de creación.
- Plan, deshabilitado hasta que exista suscripción real.
- Tipo de evento y actor, en actividad/auditoría.

Periodos candidatos: 7 días, 30 días, 90 días y personalizado. No se elige timezone de reporte sin decisión; las métricas que hoy dependen de `created_at` se muestran como `NO DISPONIBLE CON CRITERIO APROBADO` si no hay convención de periodo.

### 5.3 Regla anti-invención

- El dashboard solo muestra datos calculables desde columnas existentes o desde auditoría real.
- Los widgets no disponibles deben renderizarse como "No disponible todavía", no con `0`, `-` ni gráficas vacías interpretables como dato real.
- No se mostrarán ventas, citas, ingresos ni MRR: no existen como métricas de plataforma.

## 6. Administración de organizaciones

### 6.1 Correspondencia conceptual

Se propone tratar `Tenant` como la organización/barbería cliente del SaaS. No se crea aún una entidad `Organization` separada porque no hay evidencia de que la separación sea necesaria. La denominación final queda pendiente de aprobación.

Datos disponibles por organización:

- `name`, `slug`, `currency_code`, `currency_scale`, `timezone`, `is_active`, `created_at`.
- Owner actual mediante `tenant_memberships` + rol `owner`.
- Sucursales y su estado.
- Usuarios/memberships activos.
- Configuración de reservaciones.
- Auditoría tenant.

Datos no disponibles:

- Plan asociado.
- Estado de suscripción.
- Estado suspendido versus inactivo.
- Responsable comercial formal.
- Historial central de plataforma.

### 6.2 Operaciones propuestas

| Operación | Permiso propuesto | Validaciones | Impacto | Auditoría | Riesgo | Criterio de aceptación |
|---|---|---|---|---|---|---|
| Listar | `platform.organizations.view` | Filtros permitidos, paginación | Solo lectura | Consulta opcional según política | Bajo | No expone datos operativos de tenant |
| Buscar | `platform.organizations.view` | Normalización de slug/nombre | Solo lectura | Igual que listar | Bajo | Resultados deterministas y paginados |
| Ver detalle | `platform.organizations.view` | ID público o interno validado | Solo lectura central | Registro de acceso sensible si se aprueba | Medio | No muestra clientes/citas salvo acción explícita |
| Activar | `platform.organizations.manage` | Transición permitida y motivo | Permite login de memberships activas | `organization.activated` | Medio | Usuario platform distinto de owner |
| Suspender | `platform.organizations.manage` + aprobación de estado | Motivo y confirmación | Bloquea acceso tenant por `is_active=false` | `organization.suspended` | Alto | No elimina ni oculta datos |
| Reactivar | `platform.organizations.manage` | Motivo y confirmación | Restaura acceso | `organization.reactivated` | Medio | Reversible y auditada |
| Actualizar datos administrativos | `platform.organizations.manage` | Campos permitidos y slug válido | Cambia nombre/slug/config central | `organization.updated` | Medio | No altera datos operativos del tenant |
| Eliminar organización | No propuesto | Política de retención aprobada | Destrucción o anonimización | Depende de política | Crítico | No se implementa sin política D-20 |

### 6.3 Restricciones

- No se diseña eliminación de organización ni borrado en cascada.
- Suspender no debe borrar datos.
- El detalle no debe convertirse en acceso encubierto al backoffice del tenant.
- La edición de slug debe respetar slugs reservados y aliases existentes.

## 7. Planes SaaS

### 7.1 Estado real

No existe ninguna tabla, modelo, ruta ni servicio de planes. La UI pública solo dice "Planes comerciales disponibles próximamente" y no muestra precios ni límites (`Welcome.tsx:403-414`).

### 7.2 Estructura funcional propuesta

| Elemento | Campos funcionales propuestos | Estado |
|---|---|---|
| Plan | `public_id`, `key`, `name`, `description`, `status` | Documentado, no implementado |
| Versión de plan | `version`, `price_minor`, `currency`, `billing_interval`, `trial_days`, `published_at` | Documentado, no implementado |
| Beneficio/límite | `feature_key`, `enabled`, `limit_value`, `limit_unit`, `enforcement`, `config_json` | `C-07-S2` APROBADA como contrato; sin campos implementados en S2 parcial |
| Funcionalidades habilitadas | Catálogo de features por versión | Documentado, no implementado |
| Historial | Versiones inmutables y eventos de cambio | Documentado; ver sección 8 |

La documentación base está en `docs/fase-0.6/05-modelo-de-dominio.md:22-25` y `docs/fase-0.6/08-diccionario-de-datos.md:39-45`.

### 7.3 Límites

Ejemplos mencionados, no decisiones:

- Número máximo de sucursales.
- Número máximo de barberos.
- Número máximo de usuarios.
- Funcionalidades disponibles.
- Capacidades de lealtad.

Estos ejemplos no son límites definitivos. D-10 quedó **APROBADA** el 25/11/2026 con reglas de límites `hard`/`soft` y congelación exclusiva de crecimiento `hard` (`docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`). `C-07-S2` quedó APROBADA como contrato: `limit_unit` y `enforcement` (`hard`/`soft`) formarán parte de la versión inmutable del plan, sin autorizar validación operativa ni implementación (`docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-84`).

## 8. Versionado de planes

### 8.1 Regla documental existente

El versionado con historial está marcado como aprobado en `docs/fase-0.6/07-reglas-de-negocio.md:417`, pero no está implementado. El documento también advierte que las reglas pendientes no se implementan por conveniencia técnica (`:474-475`).

### 8.2 Modelo propuesto

- `plans` es el contenedor estable.
- `plan_versions` es inmutable después de publicarse.
- Una suscripción apunta a una versión concreta.
- Un cambio de beneficio, límite o precio crea una nueva versión.
- `plan_change_applications` registra el alcance elegido.
- `subscription_plan_changes` registra el efecto por suscripción.

### 8.3 Alcance de cambios

| Alcance | Significado documentado | Condición |
|---|---|---|
| Inmediato | Aplica a suscripciones existentes en fecha indicada | El propietario debe autorizar cada cambio |
| Nuevas contrataciones y renovaciones | Las actuales conservan su versión hasta renovar | El propietario debe autorizar cada cambio |
| Sin afectación a existentes | Solo nuevas suscripciones | Debe quedar explícito en la aplicación del cambio |

No se aplica ninguna de estas opciones automáticamente. La elección es una decisión comercial pendiente de cada publicación.

## 9. Suscripciones y facturación

### 9.1 Distinguir conceptos

| Concepto | Estado real |
|---|---|
| Plan | Solo documentado |
| Suscripción | Solo documentada |
| Pago | No existe; solo hay propuesta de `payments` en documentos de impacto |
| Factura | No implementada; reglas fiscales no aprobadas |
| Renovación | Solo documentada como `current_period_end` |
| Periodo de gracia | Solo documentado como `grace_ends_at`; D-12 aprobada, sin implementación |
| Cancelación | Solo documentada; no hay flujo operativo |
| Suspensión | No implementada para SaaS; D-12 aprobada, sin implementación |

### 9.2 Infraestructura existente

- No hay migraciones de `subscriptions`, `payments`, `invoices`, `refunds`.
- No hay proveedor de pagos en `composer.json`, `package.json` ni configuración.
- No hay reglas fiscales ni de facturación mexicana aprobadas.
- No hay tests de suscripción, renovación, gracia, prorrateo ni idempotencia financiera.

### 9.3 Especificación condicional

D-10, D-11 y D-12 están **APROBADAS** desde el 25/11/2026 y son fuente para futuras especificaciones técnicas. Esa aprobación no autoriza implementación, cobros automáticos ni prorrateo.

Solo puede avanzarse cuando:

1. Exista autorización expresa de implementación de las reglas aprobadas.
2. Se defina si el plan se asocia a `Tenant` directamente o a una nueva entidad `Organization`.
3. Se apruebe la política de facturación fiscal o se confirme que queda fuera del MVP.
4. `C-08-S2` está aprobada desde el 26/11/2026 como regla comercial de montos, moneda, créditos y prorrateo, sin implementación autorizada.
5. Se respete D-18 y se mantenga D-20 como dependencia pendiente para retención y eliminación.

Hasta entonces, el módulo de suscripciones debe permanecer como sección informativa o estado vacío, sin Actions que modifiquen datos.

## 10. Permisos y seguridad central

### 10.1 Clasificación

| Tipo | Permisos | Estado |
|---|---|---|
| Existentes | `tenant.*`, `team.view`, `audit.view`, `branches.*`, `customers.*`, `services.*`, `barbers.*`, `appointments.*`, `barber_schedules.*`, `barber_time_offs.*`, `booking_settings.*` | Implementados, todos de nivel tenant |
| Existentes pero no platform | Gate `view-system-status` | Owner de tenant; no es permiso platform |
| Propuestos | `platform.dashboard.view`, `platform.organizations.view`, `platform.organizations.manage`, `platform.plans.view`, `platform.plans.manage`, `platform.plan_versions.publish`, `platform.subscriptions.view`, `platform.subscriptions.manage`, `platform.settings.view`, `platform.settings.manage`, `platform.audit.view`, `platform.admins.view`, `platform.admins.manage` | No aprobados, no implementados |
| Pendientes | `platform.support.access`, cualquier permiso de impersonación | No se habilita; D-13 pendiente |

La matriz detallada está en `docs/producto/matriz-permisos-super-admin.md`.

### 10.2 Amenazas y controles

| Amenaza | Control propuesto |
|---|---|
| Confusión de roles platform/tenant | Guard, sesión y contexto separados |
| Owner que se eleva a Super Admin | No hay ruta tenant que cree `platform_admins` |
| Acceso involuntario a datos de barbería | Sin `TenantContext` en plataforma; acceso explícito y auditado |
| Bypass de global scopes | Servicios platform con consultas centrales controladas; prohibido desactivar scopes globales en rutas tenant |
| Escalamiento por permisos heredados | Deny-by-default; permisos platform no se mezclan con catálogo tenant |
| Robo de sesión platform | Cookie separada, MFA, rotación y logout central |
| Cambio retroactivo de plan sin evidencia | Versión inmutable y registro de alcance |
| Eliminación de organización | No se ofrece acción; requiere política D-20 |
| Auditoría incompleta | Eventos platform obligatorios para toda mutación |
| Registro de secretos | Reutilizar saneamiento de `AuditLogger.php:83-94` |
| CSRF en acciones críticas | Protección CSRF y confirmación explícita |
| Acceso de soporte sin control | Fuera de alcance; D-13 pendiente |

## 11. Auditoría central

### 11.1 Eventos propuestos

- `platform_admin.created`, `platform_admin.role_changed`, `platform_admin.revoked`.
- `organization.viewed` si se decide que el acceso a detalle sensible requiere traza.
- `organization.activated`, `organization.suspended`, `organization.reactivated`, `organization.updated`.
- `plan.created`, `plan.version_created`, `plan.price_changed`, `plan.limits_changed`, `plan.features_changed`, `plan.published`.
- `subscription.created`, `subscription.status_changed`, `subscription.plan_changed`, `subscription.cancelled`.
- `platform_settings.updated`.
- `platform_audit.exported` si se habilita exportación.

### 11.2 Estructura de evento

| Campo | Contenido |
|---|---|
| Actor | `user_id`, `platform_admin_id`, rol platform efectivo |
| Acción | Slug estable del evento |
| Recurso | `entity_type`, `entity_id`, organización relacionada si aplica |
| Fecha | `created_at` UTC y request id |
| Contexto | Filtros, motivo, alcance, IP y user agent |
| Resultado | `success`, `denied`, `validation_failed`, `error` |
| Antes/después | snapshots mínimos y saneados |
| Sensibles excluidos | Contraseñas, tokens, secretos, credenciales, autorización, cookies, sesión, remember me |

### 11.3 Reutilización

- Reutilizar las convenciones de `AuditLogger`: acción, módulo, resultado, contexto saneado y captura controlada.
- No mezclar eventos platform en `audit_logs` de tenant salvo que se defina una correlación explícita.
- Proponer `platform_audit_logs` por la naturaleza no tenant del actor y por el estado actual de `AuditLogController`, que filtra por tenant.
- No duplicar una segunda lógica de saneamiento: extraer/reutilizar la existente cuando se implemente.
- No ofrecer edición o eliminación de logs desde UI.

## 12. Navegación y experiencia visual

### 12.1 Jerarquía propuesta

```text
Plataforma MB Barber
├── Resumen
├── Organizaciones
│   ├── Listado
│   └── Detalle
├── Planes
│   ├── Listado
│   ├── Detalle
│   └── Versiones
├── Suscripciones
├── Actividad y auditoría
└── Configuración de plataforma
```

### 12.2 Shell

- Crear conceptualmente `PlatformLayout`, separado de `AppLayout`.
- `AppLayout` está acoplado a `tenant.slug` y al backoffice (`AppLayout.tsx:69-76`, `:308-324`); no debe adaptarse para simular plataforma.
- Reutilizar tokens TailAdmin, tema claro/oscuro, breadcrumbs, drawer accesible, skip link y `ThemeSelect`.
- Mostrar identificador visual “Plataforma MB Barber” y nunca un tenant activo.
- No incluir acceso de soporte ni botón “entrar como”。

### 12.3 Patrones reutilizables

| Necesidad | Componente existente |
|---|---|
| Tarjetas y métricas | `Card`, `StatCard`, `PageHeader` |
| Tablas y paginación | patrón `.table-wrap`, `Pagination` |
| Búsqueda/filtros | patrón de `App/Audit/Index.tsx` |
| Selección avanzada | `AdvancedSelect` |
| Rangos de fecha | `DatePicker` |
| Formularios | `FormField` + `useForm` |
| Estados | `StatusBadge`, `EmptyState`, `FlashMessages` |
| Confirmación | `services/alerts.ts`, `DeleteButton` patrón de confirmación |
| Accesibilidad | skip link, drawer modal, foco y ARIA ya documentados |

### 12.4 Estados

- Vacío: “Todavía no hay organizaciones”, “Los planes no han sido aprobados”.
- Carga: `aria-busy`, mensaje “Cargando…”.
- Error: mensaje seguro sin stack traces.
- Sin permiso: 403 con texto de plataforma, sin revelar existencia de recursos.
- Acciones críticas: confirmación con motivo obligatorio y resumen de impacto.
- Datos no disponibles: etiqueta explícita, nunca cero inventado.

## 13. Dependencias y fases

### 13.1 Evaluación del orden propuesto

El orden S0-S5 es útil, pero requiere dos ajustes:

1. La auditoría central no puede esperar al final: el núcleo debe nacer con S0.
2. Las suscripciones dependen de planes y de las reglas D-10, D-11 y D-12, ya aprobadas; no pueden diseñarse como operación sin autorización de implementación y sin la asociación plan↔organización.
3. El acceso de soporte no entra en el roadmap implementable; D-13 sigue pendiente.

### 13.2 S0 — Fundamentos de plataforma

1. **Objetivo:** identidad, sesión, contexto y auditoría central, sin datos comerciales.
2. **Alcance:** guard platform, perfil platform admin, PlatformContext, permisos base, evento de auditoría.
3. **Modelos:** `platform_admins`, `platform_audit_logs`.
4. **Rutas:** `/platform/login`, `/platform/logout`, `/platform`; prefijo pendiente de aprobación.
5. **Controladores:** auth platform y dashboard mínimo.
6. **Servicios:** `PlatformAccessService`, `PlatformAuditLogger`.
7. **Permisos:** `platform.dashboard.view`, `platform.admins.manage`.
8. **Frontend:** `PlatformLayout`, login platform, resumen vacío seguro.
9. **Riesgos:** confusión de sesiones, escalamiento, auditoría incompleta.
10. **Pruebas:** login platform, rechazo sin perfil, aislamiento de sesión, no acceso a `/app`, eventos de auditoría.
11. **Criterios:** ningún owner tenant obtiene acceso platform; ninguna ruta tenant otorga platform admin; auditoría registra altas/bajas.
12. **Dependencias:** aprobación del modelo platform y del prefijo de rutas.

### 13.3 S1 — Organizaciones y dashboard mínimo

1. **Objetivo:** consultar y operar estados administrativos de organizaciones con datos reales.
2. **Alcance:** listado, búsqueda, detalle, activar/suspender/reactivar si se aprueba el estado.
3. **Modelos:** `tenants`, `tenant_memberships`, `branches`, `audit_logs`.
4. **Rutas:** `/platform/organizations`, `/platform/organizations/{organization}`.
5. **Controladores:** `PlatformOrganizationController`.
6. **Servicios:** `OrganizationDirectoryService`, `OrganizationStateService`.
7. **Permisos:** `platform.organizations.view`, `platform.organizations.manage`.
8. **Frontend:** tabla, filtros, detalle, badges, confirmación de estado.
9. **Riesgos:** acceso encubierto a datos tenant; suspensión sin política.
10. **Pruebas:** filtros, paginación, detalle sin datos operativos, transiciones y auditoría.
11. **Criterios:** suspensión no borra datos; impacto en login queda documentado; no hay eliminación.
12. **Dependencias:** S0 y aprobación de estados de organización.

### 13.4 S2 — Planes y versiones

1. **Objetivo:** administrar catálogo comercial sin afectar automáticamente organizaciones existentes.
2. **Alcance:** planes, versiones inmutables, features y registro de alcance.
3. **Modelos:** `plans`, `plan_versions`, `plan_features`, `plan_change_applications`.
4. **Rutas:** `/platform/plans`, `/platform/plans/{plan}`, `/platform/plans/{plan}/versions`.
5. **Controladores:** `PlatformPlanController`, `PlatformPlanVersionController`.
6. **Servicios:** `PlanVersioningService`, `PlanChangeScopeService`.
7. **Permisos:** `platform.plans.view`, `platform.plans.manage`, `platform.plan_versions.publish`.
8. **Frontend:** tabla de planes, detalle, historial de versiones, formularios con campos aún permitidos.
9. **Riesgos:** cambio retroactivo, límites sin unidad, precios sin moneda/regla.
10. **Pruebas:** inmutabilidad de versión publicada, auditoría, campos requeridos, alcance explícito.
11. **Criterios:** ninguna versión publicada se sobrescribe; todo cambio registra alcance; `C-07-S2` APROBADA como contrato y D-10 APROBADA como regla, sin enforcement operativo ni implementación autorizada.
12. **Dependencias:** S0, reglas D-10/D-11/D-12 ya aprobadas y `C-08-S2` aprobada el 26/11/2026 como regla comercial, sin implementación autorizada; `C-07-S2` ya está resuelta como contrato; `C-08-S0` pertenece al expediente técnico de auditoría.

### 13.5 S3 — Suscripciones y políticas comerciales

1. **Objetivo:** asociar organizaciones a una versión de plan vigente, solo con reglas aprobadas.
2. **Alcance:** alta, consulta, cambio de plan, suspensión/gracia si se aprueba.
3. **Modelos:** `subscriptions`, `subscription_events`, `subscription_plan_changes`.
4. **Rutas:** `/platform/subscriptions`.
5. **Controladores:** `PlatformSubscriptionController`.
6. **Servicios:** `SubscriptionService`, `SubscriptionStateService`.
7. **Permisos:** `platform.subscriptions.view`, `platform.subscriptions.manage`.
8. **Frontend:** listado, detalle, línea de tiempo, acciones condicionadas.
9. **Riesgos:** prorrateo, doble suscripción, cobros no aprobados, borrado por impago.
10. **Pruebas:** suscripción vigente única, transiciones, cambio de plan, conservación de datos.
11. **Criterios:** sin proveedor de pago; sin facturación fiscal; sin regla automática no aprobada.
12. **Dependencias:** S2, reglas D-10/D-11/D-12 aprobadas, decisión pendiente de asociación plan↔organización y autorización expresa de implementación.

### 13.6 S4 — Operación de plataforma y auditoría avanzada

1. **Objetivo:** consulta central de actividad, configuración y mantenimiento seguro.
2. **Alcance:** filtros avanzados de auditoría, settings platform, exportación solo si se aprueba.
3. **Modelos:** `platform_audit_logs`, configuración central futura.
4. **Rutas:** `/platform/activity`, `/platform/settings`.
5. **Controladores:** `PlatformAuditController`, `PlatformSettingsController`.
6. **Servicios:** `PlatformAuditQueryService`, `PlatformSettingsService`.
7. **Permisos:** `platform.audit.view`, `platform.settings.view`, `platform.settings.manage`.
8. **Frontend:** tabla de actividad, filtros por actor/acción/recurso/fecha, formularios de settings.
9. **Riesgos:** exposición de contexto sensible, exports, cambios globales.
10. **Pruebas:** filtros, paginación, saneamiento, permisos y auditoría de consultas sensibles.
11. **Criterios:** no edición de logs; secretos nunca registrados; cambios globales requieren confirmación.
12. **Dependencias:** S0-S3 y aprobación de políticas de retención/exportación.

### 13.7 Fuera del roadmap actual

- Impersonación o acceso de soporte: D-13 pendiente.
- Portal cliente: D-15 pendiente.
- Lealtad operativa: D-08 pendiente.
- Facturación fiscal y proveedor de pagos: sin decisión.
- Cierre de Etapa 3.2 o Etapa 3.3: no autorizado.

## 14. Riesgos

| Prioridad | Riesgo | Mitigación propuesta |
|---|---|---|
| P0 | Ninguno confirmado en esta preparación documental | No hay cambio implementado |
| P1 | Confusión entre Super Admin y Owner | Guard/sesión/contexto separados y deny-by-default |
| P1 | Escalamiento desde tenant a plataforma | Prohibición estructural de otorgar platform admin desde tenant |
| P1 | Acceso involuntario a datos de barbería | Servicios platform explícitos y auditoría de acceso sensible |
| P1 | Cambios de plan retroactivos no autorizados | Versiones inmutables y alcance elegido por el propietario |
| P1 | Facturación o impuestos inventados | Fuera de alcance hasta decisión comercial/legal |
| P2 | Límites sin unidad ni enforcement | `C-07-S2` APROBADA como contrato; D-10 APROBADA como regla; validación requiere autorización de implementación |
| P2 | Contradicción entre docs aprobadas y código inexistente | Este documento distingue diseño de implementación |
| P2 | Dashboard con métricas no calculables | Estados “No disponible” y criterios explícitos |
| P2 | Duplicación de auditoría | Reutilizar saneamiento y convenciones de `AuditLogger` |
| P3 | UI pública anticipa planes | Texto ya dice “próximamente”; no promover hasta aprobación |

## 15. Decisiones pendientes

No se resuelven aquí:

- `D-08`, `D-15`, `D-20`: lealtad, cuenta multi-tenant, retención/PII (`docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:26-28`).
- `P-01` a `P-10`: expediente de Etapa 3.2 (`docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:260-273`).
- Registro de decisiones aprobadas el 25/11/2026: `D-10` límites de planes, `D-11` cambios de plan y `D-12` vigencia/renovación. Textos íntegros en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`; no autorizan implementación.
- `D-13`: soporte e impersonación (`:955`).
- `D-17`: precios por sucursal (`:957`).
- `D-19` y `D-20`: notificaciones y retención/PII (`:958-959`).
- `C-07-S2` **APROBADA**: unidad/enforcement de límites como contrato de versionado (`docs/fase-0.6.1/03-contradicciones-y-riesgos.md:76-84`); `C-08-S2` **APROBADA** el 26/11/2026 como regla comercial (`docs/producto/propuesta-resolucion-c08-s2.md`); C-09 sigue pendiente (`docs/fase-0.6.1/03-contradicciones-y-riesgos.md:86-104`). `C-08-S0` es la contradicción técnica de auditoría platform, no un bloqueo comercial.
- Prefijo final del panel platform y nomenclatura Organización vs Tenant.
- Roles platform definitivos, política MFA y cualquier permiso de soporte.
- Proveedor de pagos y alcance fiscal.

La separación formal entre `C-08-S2` (comercial) y `C-08-S0` (auditoría platform), y la aprobación de `C-07-S2`, están registradas en `docs/producto/separacion-c08-identidad-y-propuestas-s2.md`. La aprobación de `C-07-S2` no autoriza implementación ni enforcement operativo.

## 16. Roadmap

| Paso | Entregable | Gate |
|---|---|---|
| 0 | Aprobación de este documento y de la matriz de permisos | Propietario |
| 1 | Resolución de decisiones que bloquean plataforma | D-10/D-11/D-12 aprobadas; D-13 sigue pendiente según módulo |
| 2 | S0 identidad y aislamiento | Gate de seguridad platform |
| 3 | S1 organizaciones y dashboard mínimo | Estados de organización aprobados |
| 4 | S2 planes y versiones | `C-07-S2` APROBADA como contrato; D-10 APROBADA como regla; `C-08-S2` APROBADA el 26/11/2026 como regla comercial; enforcement requiere autorización |
| 5 | S3 suscripciones | D-11/D-12 aprobadas como reglas; faltan asociación plan↔organización y autorización de implementación |
| 6 | S4 auditoría avanzada y settings | Política de retención/exportación |
| 7 | Evaluación separada de soporte, portal, lealtad y facturación | D-13/D-15/D-08/D-20 y decisiones fiscales |

La Fase 0.6.2 ya advierte que su plan de transición no autoriza iniciar módulos (`docs/fase-0.6.2/05-informe-de-cierre.md:291-306`).

## 17. Criterios de aceptación

### Generales

- Ningún archivo de código, migración, permiso, middleware, UI o configuración se modifica en esta fase.
- El Super Admin no hereda memberships ni permisos tenant.
- Ninguna ruta tenant puede crear, elevar o detectar platform admins.
- La sesión platform es independiente de la sesión tenant.
- No existe impersonación ni acceso de soporte.
- Toda mutación platform futura tiene evento de auditoría.
- Las métricas no disponibles se muestran como no disponibles, no como cero.
- Los permisos propuestos permanecen propuestos hasta aprobación expresa.
- No se resuelven P-01..P-10 ni D-08/D-15/D-20.

### Por incremento

| Incremento | Criterio mínimo de aceptación |
|---|---|
| S0 | Owner tenant autenticado no entra a `/platform`; platform admin sin permiso no entra a organizaciones; altas/bajas auditan |
| S1 | Detalle de organización no expone datos operativos; suspensión conserva datos; no hay botón de eliminación |
| S2 | Versión publicada es inmutable; alcance del cambio queda registrado; campos incompletos bloquean publicación |
| S3 | Máximo una suscripción vigente; transiciones aprobadas; sin cobro, prorrateo ni factura no autorizados |
| S4 | Logs no editables; secretos saneados; filtros no revelan recursos no autorizados |

### Verificación futura

Cuando se autorice implementación, cada incremento debe cubrir pruebas automatizadas en entorno aislado, verificación de permisos negativos, pruebas cross-contexto, auditoría de mutaciones y QA visual con el design system existente. Esta preparación no ejecuta pruebas ni afirma cobertura.

## Apéndice — correcciones de revisión crítica, 25 de noviembre de 2026

Este apéndice preserva el contenido anterior y registra correcciones justificadas después de contrastar el documento con el código real. No cambia decisiones del propietario ni autoriza implementación. Detalle completo en `docs/producto/revision-arquitectura-super-admin.md` y `docs/producto/especificacion-tecnica-s0-identidad-aislamiento.md`.

1. **A-01 — Sesión platform:** agregar un guard `platform` no crea automáticamente cookie ni almacén de sesión separado. El aislamiento debe diseñarse explícitamente mediante middleware/sesión platform propio o mecanismo equivalente verificado.
2. **A-02 — Guard por defecto:** `auth:platform` cambia el guard por defecto del request. Las rutas platform no deben ejecutar `ResolveTenant`, `TenantSession`, `HandleInertiaRequests` con props tenant ni policies tenant.
3. **A-03 — MFA y recuperación:** MFA obligatorio y recuperación platform no están fundados en el código actual. Permanecen pendientes de aprobación; no se asume proveedor ni flujo.
4. **A-04 — Auditoría central:** reutilizar el saneamiento de `AuditLogger` es válido, pero no su semántica silenciosa. Para acciones platform privilegiadas se recomienda store separado, actor platform explícito y fallo cerrado si la auditoría falla.
5. **A-05 — Contexto tenant:** `BelongsToTenant::creating()` no bloquea la creación de registros tenant-aware cuando no hay contexto. S0 no debe crear registros tenant-aware; futuros servicios platform deben requerir `tenant_id` explícito y validado.
6. **A-06 — S0 y auditoría:** la auditoría central básica pertenece a S0; solo la consulta avanzada, filtros y exportación pertenecen a S4. Deben distinguirse registrar y consultar eventos.
7. **A-07 — Permisos fundacionales:** el conjunto mínimo de permisos platform de S0 queda propuesto, no concedido: `platform.dashboard.view`, `platform.admins.view` y `platform.admins.manage`, sujetos a aprobación.
8. **A-08 — Prefijo:** `/platform` continúa siendo recomendación, no decisión ejecutable, hasta aprobación formal del prefijo de rutas.
