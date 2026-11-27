# Seguridad multi-tenant y hardening (Etapa 2 / B.1)

## Controles vigentes
- **Resolución de tenant (`ResolveTenant`):** 404 para slug vacío/reservado/inexistente/tenant inactivo; alias/slug no canónico redirige 302 solo en GET/HEAD (métodos no seguros abortan 404); valida autenticación, membresía activa del usuario en el tenant de la URL, coherencia de `tenant_id`/`membership_id` en sesión y carga contexto/permisos.
- **Contexto:** `TenantContext` mantiene tenant, usuario, membresía y permisos; limpia datos al cambiar de tenant.
- **Scope de datos:** `BelongsToTenant` aplica filtro global por `tenant_id` del contexto (falla cerrado sin contexto), impide crear en otro tenant y bloquea mover registros entre tenants.
- **Sesión:** `TenantSession` almacena `tenant_id` y `membership_id`; login/selección regeneran según flujo y logout limpia/invalida.
- **Autorización:** policies con `ChecksTenantPermissions` (permiso + pertenencia al tenant actual); requests/controladores autorizan recursos resueltos por `public_id` dentro del alcance tenant. `AuditLogPolicy` exige `audit.view` y contexto/membresía coherentes; mutaciones de auditoría denegadas.
- **Rate limiting:** login y rutas de recuperación con throttling.

## Módulo barberos (B.1)
- Operaciones CRUD/toggle/show protegidas por `barbers.*` y pertenencia tenant.
- Asociación `user_id` restringida a miembros activos del mismo tenant y única por tenant; no se permite usuario de otro tenant ni duplicados.
- La desactivación afecta solo al perfil `barbers.is_active` (no a la cuenta global ni a otras membresías).
- Consultas por `public_id` dentro del scope tenant (evita lectura/mutación cross-tenant por identificador).

## Auditoría y exposición
- Consulta de auditoría aislada por `tenant_id`, protegida por `audit.view`, con filtros/paginación validados.
- Payload de consulta sin campo `context` sensible; `AuditLogger` sanea recursivamente (profundidad limitada), excluye claves sensibles (password/token/secret/credential/authorization/cookie/session/remember) y valores no escalares, y es fail-safe (`report` sin exponer detalles al cliente).
- Eventos de barberos/settings/CRUD/auth/reset registrados con acción/módulo/resultado y contexto no sensible cuando aplica.

## Riesgos y pendientes
- Auditoría de todas las consultas raw/joins fuera de módulos tocados no realizada; modelos tenant-scoped dependen del uso correcto del scope.
- Verificación runtime de aislamiento, permisos sincronizados en datos existentes y comportamiento con BD real pendiente (Feature tests no ejecutados por restricciones).
- D-08, D-15, D-20: `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.
