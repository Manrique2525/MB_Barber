# Decisión pendiente — asignación de `loyalty_cards.validate`

- **Fecha:** 27 de noviembre de 2026.
- **Naturaleza:** propuesta técnica para revisión. **NO APROBADA.**
- **Alcance:** únicamente preparación documental de RBAC para validación QR de tarjetas virtuales.
- **Regla vigente:** denegar por defecto; ninguna asignación se aplica en este bloque.
- **Limitación de evidencia:** análisis estático del código. No se consultó ni modificó la base de datos.

## 1. Estado actual

### 1.1 Permiso

`loyalty_cards.validate` está registrado en el catálogo tenant:

- Constante: `app/Support/PermissionCatalog.php:9`.
- Descripción: `app/Support/PermissionCatalog.php:28`.
- Explícitamente excluido en `PermissionCatalog::unassigned()` junto con `loyalty_cards.manage`: `app/Support/PermissionCatalog.php:61-64`.

Consecuencia derivada del código:

- `owner()` = todos los permisos salvo `unassigned()` (`PermissionCatalog.php:55-58`).
- `admin()` = `owner()` salvo `tenant.update` y `booking_settings.manage` (`PermissionCatalog.php:67-73`).
- `staff()` y `barber()` son listas explícitas (`PermissionCatalog.php:76-107`).

Por tanto, hoy **ningún rol tenant posee `loyalty_cards.validate`** según el catálogo. El test unitario actual lo afirma para owner, admin, staff y barber en `tests/Unit/Support/PermissionCatalogTest.php:10-25`.

### 1.2 Endpoint, política y middleware

- Ruta: `POST /app/{tenantSlug}/loyalty-card/validate`, nombre `app.loyalty-card.validate` (`routes/web.php:119-124`).
- Middleware: autenticación, tenant, `permission:loyalty_cards.validate` y `throttle:loyalty-card-validation`.
- Middleware de permiso: `app/Http/Middleware/EnsureTenantPermission.php:12-31` exige usuario autenticado, `TenantContext` coherente, membership activa y slug exacto.
- Política: `app/Policies/LoyaltyCardPolicy.php:18-21` exige el mismo slug vía `ChecksTenantPermissions::allows()` (`app/Policies/Concerns/ChecksTenantPermissions.php:12-20`).
- No hay herencia, wildcard ni acceso global: `TenantContext::hasPermission()` comprueba una clave exacta (`app/Support/TenantContext.php:83-86`).
- La interfaz de escaneo se oculta salvo que `permissions.includes('loyalty_cards.validate')` (`resources/js/pages/App/Customers/LoyaltyCard.tsx:20`, `:243`).

### 1.3 Operación de la acción

- La validación es de sólo lectura y no modifica tarjetas, cuentas ni clientes (`app/Http/Controllers/App/LoyaltyCardController.php:65-85`).
- Responde el contrato mínimo `valid`, `customer_name`, `card_status`.
- Registra `loyalty_card.validated` y `loyalty_card.validation_failed`; el token no entra al contexto de auditoría.
- No concede emisión, rotación, saldos, canjes ni beneficios. `loyalty_cards.manage` sigue sin asignar.

### 1.4 Separación platform / tenant

- `super_admin` no es un rol tenant del catálogo implementado; pertenece al carril platform propuesto en `app/Support/Platform/PlatformPermissionCatalog.php` y `docs/producto/matriz-permisos-super-admin.md:63-72`.
- El Gate `view-system-status` verifica membership `owner` de tenant (`app/Providers/AppServiceProvider.php:48-54`); no es un permiso platform ni habilita esta ruta.
- La documentación `docs/producto/tarjeta-virtual-matriz-permisos.md:14,61` quedó desactualizada respecto a la implementación posterior: hoy el permiso existe y está registrado, pero continúa sin concesión. Deberá actualizarse si se autoriza la asignación.

## 2. Mecanismo oficial de asignación

| Mecanismo | Función | Efecto sobre esta decisión |
|---|---|---|
| `PermissionSeeder` | `TenantProvisioner::ensurePermissions()` (`database/seeders/PermissionSeeder.php:10-13`) | Sólo asegura filas del catálogo; **no asigna**. Debe permanecer igual. |
| `TenantProvisioner::provision()` | Crea tenant, asegura permisos y sincroniza los cuatro roles con `sync()` (`app/Support/TenantProvisioner.php:33-64`) | Aplica la matriz resultante a tenants nuevos. |
| `TenantProvisioner::roleDefinitions()` | Mapea `owner`, `admin`, `staff`, `barber` a los métodos del catálogo (`TenantProvisioner.php:187-196`) | Es la fuente oficial de la matriz tenant. No requiere cambio si se modifica `unassigned()`. |
| `TenantProvisioner::syncPermissionsForAuthorizedRoles()` | `attach()` idempotente por slug y rol (`TenantProvisioner.php:146-185`) | Es el patrón usado por migraciones/command para tenants existentes. |
| Migraciones de sincronización | `2026_11_20_000003_sync_audit_view_permission.php`, `2026_11_21_000012_sync_agenda_permissions.php` | Patrón previo para rollout controlado a tenants existentes. |
| Comando de sincronización | `app/Console/Commands/SyncAuditViewPermission.php` | Patrón opcional de re-ejecución controlada. |

No existe jerarquía en tiempo de ejecución: un usuario obtiene el permiso únicamente si la membership activa de su rol contiene ese slug exacto.

## 3. Distribución propuesta para revisión

**Estado: PROPUESTA — NO APROBADA.**

| Rol | Validar tarjetas | Evaluación técnica |
|---|---|---|
| Owner | Sí | Coherente. Deriva de `owner()`; no requiere edición directa de la lista de owner. |
| Admin | Sí | Coherente. `admin()` hereda la decisión de `owner()` salvo dos permisos no relacionados. |
| Barber | No | Coherente con el rol de alcance propio/lectura; evita reuse de `customers.view`. |
| Super Admin | No mediante módulo tenant | Coherente con separación platform/tenant y ausencia de `TenantContext`. |

**Salvedad abierta:** la tabla no menciona `staff`. Hoy `staff()` posee permisos operativos amplios sobre clientes y agenda. Su exclusión es una decisión de producto, no un requisito técnico; debe confirmarse explícitamente para evitar interpretar el silencio como autorización tácita o generar workarounds con cuentas compartidas.

## 4. Análisis por rol

### 4.1 Owner

- Es el rol tenant con mayor superficie; ya posee `audit.view` y `customers.*`.
- La validación añade confirmación de identidad/estado de tarjeta, sin secretos ni mutaciones.
- Diferencia frente a Admin: Owner conserva `tenant.update` y `booking_settings.manage`; ninguno afecta esta operación.
- Riesgo incremental bajo en consumo normal, pero impacto alto si la cuenta es comprometida.

### 4.2 Admin

- `admin()` se deriva de `owner()` restando sólo configuración del espacio y reglas de reservación (`PermissionCatalog.php:69-72`).
- No existe una razón técnica en el catálogo para excluir Admin si Owner es autorizado.
- Suele existir más de un Admin por tenant, por lo que la superficie de uso es mayor que en Owner.
- Requiere auditoría y rate limiting ya implementados.

### 4.3 Barber

- `barber()` contiene `customers.view`, pero no permisos de edición de cliente ni tarjeta (`PermissionCatalog.php:97-107`).
- Conceder validación por poseer `customers.view` rompería el principio de permiso dedicado; documentación previa ya lo advierte (`tarjeta-virtual-matriz-permisos.md:55`).
- La operación de mostrador no forma parte del self-service del barbero definido en `docs/producto/identidad-barbero-matriz-permisos.md`.
- Recomendación técnica: mantener **No** salvo decisión expresa contraria.

### 4.4 Staff

- No aparece en la propuesta. Su matriz actual incluye `customers.view/create/update` y permisos de agenda (`PermissionCatalog.php:76-94`).
- Es el candidato operativo natural para mostrador, pero también el de mayor volumen de uso.
- No se ve afectado automáticamente si se modifica `unassigned()`, porque su lista es explícita.
- Requiere respuesta binaria explícita: **Sí** o **No**. Recomendación técnica por defecto: **No**, hasta que el propietario defina quién atiende el mostrador.

### 4.5 Super Admin

- No existe como rol en `roleDefinitions()` ni en `PermissionCatalog` (`TenantProvisioner.php:187-196`).
- No tiene membership tenant por diseño; `EnsureTenantPermission` denegaría aunque existiera una sesión platform válida.
- Los permisos platform son otro catálogo y ninguna ruta tenant debe concederlos (`matriz-permisos-super-admin.md:63-72`).
- Cualquier acceso por soporte o impersonación depende de D-13 y queda fuera de alcance.
- Recomendación técnica: mantener **No mediante módulo tenant**.

### 4.6 `loyalty_cards.manage`

- No debe incorporarse a esta decisión. Emisión y rotación son mutaciones; validación es lectura.
- Debe permanecer en `unassigned()` para no ampliar superficie accidentalmente.

## 5. Riesgos de seguridad

| Escenario | Riesgo | Control existente / requerido |
|---|---|---|
| Owner o Admin validan fuera del mostrador | Confirmación de nombre/estado sin contexto operativo | Auditoría de cada validación; política de uso internamente |
| Múltiples Admin comparten credenciales | Pérdida de atribución del actor | MFA/revocación y auditoría por usuario; fuera de este bloque |
| Barber obtiene permiso por reutilizar `customers.view` | Escalamiento de privilegio y exposición innecesaria | Permiso dedicado; prueba negativa explícita |
| Staff queda sin decisión | Workarounds con cuentas de Admin o uso indebido de `customers.update` | Decisión explícita del propietario |
| Super Admin se agrega al catálogo tenant | Ruptura de separación platform/tenant y acceso cross-tenant | No agregar a `roleDefinitions()`; pruebas cross-contexto |
| `loyalty_cards.manage` se quita también de `unassigned()` | Emisión/rotación no autorizada | Test de regresión; diff revisado |
| Abuso por enumeración de tokens | Fuerza bruta o sondeo | Rate limit 30/min por tenant+actor+IP, token opaco, respuesta uniforme |
| Fuga del token en logs o URL | Reutilización del QR | Request lee sólo body; saneamiento de auditoría; pruebas de ausencia |
| Cross-tenant | Validar tarjeta ajena | `ResolveTenant`, policy con `TenantContext`, filtro explícito por tenant |

## 6. Archivos que habría que modificar tras autorización

| Archivo | Cambio propuesto |
|---|---|
| `app/Support/PermissionCatalog.php` | Quitar `PermissionCatalog::LOYALTY_CARDS_VALIDATE` de `unassigned()`, dejando sólo `LOYALTY_CARDS_MANAGE`. Esto concede automáticamente a Owner y Admin; no modifica Staff ni Barber. |
| `app/Support/TenantProvisioner.php` | Agregar método idempotente `syncLoyaltyCardValidationPermission(): array` que llame a `syncPermissionsForAuthorizedRoles([PermissionCatalog::LOYALTY_CARDS_VALIDATE])`. |
| `database/migrations/<timestamp>_sync_loyalty_card_validation_permission.php` | Nueva migración que invoque el método anterior para tenants existentes. Debe ser idempotente. |
| `app/Console/Commands/SyncLoyaltyCardValidationPermission.php` | Opcional: comando de re-ejecución controlada, siguiendo `SyncAuditViewPermission.php`. |
| `tests/Unit/Support/PermissionCatalogTest.php` | Actualizar la aserción actual: validate sí en owner/admin; no en staff/barber; manage no en ninguno. |
| `tests/Feature/Loyalty/LoyaltyCardValidationRoleTest.php` | Nueva prueba RBAC con roles reales provisionados, sin `TenantContext::setPermissions()` manual. |
| `docs/producto/tarjeta-virtual-matriz-permisos.md` | Actualizar matriz y sección de candidatos para reflejar permiso implementado y decisión tomada. |

**No se modificarían:** `LoyaltyCardPolicy`, `EnsureTenantPermission`, `routes/web.php`, `LoyaltyCardController`, `ValidateLoyaltyCardRequest`, la interfaz de escaneo, `PermissionSeeder` ni archivos de configuración de BD.

## 7. Cambios exactos de asignación propuestos

| Rol | Fuente | Cambio exacto | Resultado |
|---|---|---|---|
| owner | `PermissionCatalog::owner()` | `unassigned()` pasa de `[MANAGE, VALIDATE]` a `[MANAGE]` | Recibe `loyalty_cards.validate` |
| admin | `PermissionCatalog::admin()` | Sin cambio directo; hereda de `owner()` salvo `tenant.update` y `booking_settings.manage` | Recibe `loyalty_cards.validate` |
| staff | `PermissionCatalog::staff()` | Sin cambio | No recibe; requiere confirmación explícita |
| barber | `PermissionCatalog::barber()` | Sin cambio | No recibe |
| super_admin | `PlatformPermissionCatalog` / carril platform | Sin cambio | No recibe permiso tenant |

Rollout a tenants existentes, sólo tras autorización:

1. Modificar catálogo.
2. Ejecutar la migración de sincronización idempotente.
3. Verificar que `permission_role` contenga el slug únicamente para roles `owner` y `admin` de cada tenant.
4. Verificar que `loyalty_cards.manage` siga sin filas de asignación.

## 8. Pruebas necesarias después de autorización

### 8.1 Unitarias, sin BD

- `PermissionCatalog::all()` conserva ambos permisos de tarjeta.
- `owner()` y `admin()` contienen `loyalty_cards.validate`.
- `staff()` y `barber()` no lo contienen.
- `loyalty_cards.manage` no está en ningún rol.
- Doble ejecución de `syncLoyaltyCardValidationPermission()` no duplica asignaciones.

### 8.2 Feature con roles reales, sólo en entorno permitido

- Owner con membership activa: `POST .../loyalty-card/validate` devuelve 200 y contrato válido.
- Admin con membership activa: mismo resultado.
- Staff: 403.
- Barber: 403.
- Usuario sin membership: 403 o 401 según capa, nunca 200.
- Identidad platform / Super Admin sin contexto tenant: no puede ejecutar la ruta tenant.
- Token de otro tenant: respuesta inválida uniforme.
- Token antes de rotación: inválido; token nuevo: válido.
- Cliente inactivo: inválido sin PII.
- 30 intentos permitidos; 31.º devuelve 429.
- Auditoría: eventos `validated`/`validation_failed` con actor correcto y sin token, hash, hint ni QR.
- Sin mutaciones de tarjetas, clientes ni cuentas.

### 8.3 Frontend

- La sección «Escanear tarjeta» aparece con el permiso y permanece oculta sin él.
- `customers.view`, `customers.update` y `tenant.update` no la habilitan.
- No se envía token en URL, query ni historial.

### 8.4 Comandos de validación sugeridos

Sólo después de la autorización y en entorno que respete `tests/TestCase.php`:

- `php artisan test --testsuite=Unit --stop-on-failure`
- `php artisan test --filter=LoyaltyCardValidationRoleTest`
- `php artisan test --filter=LoyaltyCardValidationTest`
- `php artisan route:list --name=loyalty-card -v`
- `vendor/bin/pint --test <archivos modificados>`
- `npm test`, `npm run typecheck`, `npm run format:check`

No ejecutar contra `mb_barber_testing`, MySQL80, puerto 3311 ni bases protegidas; no usar `RefreshDatabase` donde el guard lo prohíba.

## 9. Recomendación técnica

La propuesta Owner = Sí, Admin = Sí, Barber = No y Super Admin = No es **técnicamente coherente** con el catálogo, la derivación de roles, la política de tarjetas, el middleware de permisos y la separación platform/tenant.

No debe darse por aprobada porque falta una decisión explícita sobre Staff y porque el propietario no ha autorizado la concesión. Recomendación condicional:

1. Confirmar Owner y Admin como roles autorizados.
2. Confirmar Barber como no autorizado.
3. Confirmar Super Admin como no autorizado vía módulo tenant.
4. Decir explícitamente **Sí o No** para Staff.
5. Confirmar que `loyalty_cards.manage` permanece sin asignar.
6. Sólo entonces autorizar el cambio de catálogo y la migración idempotente.

No se requiere cambiar policies, middleware, endpoint ni interfaz para conceder el permiso.

## 10. Decisión pendiente del propietario

| ID | Decisión | Estado |
|---|---|---|
| D-LV-01 | Owner recibe `loyalty_cards.validate` | Pendiente |
| D-LV-02 | Admin recibe `loyalty_cards.validate` | Pendiente |
| D-LV-03 | Barber no lo recibe | Pendiente |
| D-LV-04 | Staff: ¿Sí o No? | Pendiente, salvedad abierta |
| D-LV-05 | Super Admin no lo recibe mediante módulo tenant | Pendiente |
| D-LV-06 | `loyalty_cards.manage` continúa sin asignar | Pendiente |
| D-LV-07 | Autorizar implementación y migración a tenants existentes | Pendiente |

Hasta que estas decisiones se registren, el sistema debe permanecer exactamente como está: permiso registrado pero no concedido.
