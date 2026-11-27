# Decisiones — identidad del barbero, permisos y self-service

Estado: expediente abierto. Este documento **no aprueba** nada; consolida decisiones técnicas ya cerradas y decisiones de producto pendientes. Conserva trazabilidad de D-AR-06 y de las decisiones técnicas T-01..T-08 de la versión anterior.

## 1. Decisiones técnicas ya cerradas (no volver a marcar pendientes)

| ID | Decisión técnica | Fundamento |
|---|---|---|
| T-01 | Mantener `barbers.user_id` como vínculo; no crear pivote global ni `users.barber_id` | `database/migrations/2026_11_20_000002_create_barbers_table.php:15,24,28-32` |
| T-02 | Unicidad uno a uno **por tenant**, no global | `unique(tenant_id,user_id)` en la misma migración; identidad global/autorización local |
| T-03 | Resolver self-service desde `Auth::user()` + `TenantContext`, nunca desde parámetros del navegador | `ResolveTenant.php:49-80`; `TenantContext.php:103-120` |
| T-04 | Toda ruta revalida autorización en backend aunque el menú esté oculto | `BarberPolicy`, `BarberSchedulePolicy`, `BarberTimeOffPolicy` |
| T-05 | No reutilizar `tenant.update` para capacidades personales | `PermissionCatalog.php:12,49-61` |
| T-06 | No mezclar platform RBAC con tenant RBAC; sin bypass implícito | `PlatformPermissionCatalog.php`; `bootstrap/app.php:42-68`; sin `Gate::before` |
| T-07 | Usar `AuditLogger` para eventos de vinculación | `app/Support/AuditLogger.php:15-43` |
| T-08 | No ejecutar migraciones ni tocar bases en este bloque | Restricción del bloque y guard `tests/TestCase.php:22-72` |
| D-AR-06 | Cada barbero con cuenta individual; acceso propio a agenda, reservaciones, clientes necesarios y horarios; sin privilegios admin automáticos | `docs/etapa-3/agenda-reservaciones/10-registro-decisiones-aprobadas.md:22` |

## 2. Tabla consolidada P-01..P-12

Estado: `Cerrado` = no requiere nueva aprobación; `Abierta` = requiere pronunciamiento. **Las opciones recomendadas no están registradas como aprobadas.**

| ID | Pregunta concreta | Estado / opción por defecto recomendada | Consecuencia de aprobar | Consecuencia de rechazar o diferir | ¿Esquema? | ¿Nuevo permiso? | Bloqueante | Riesgo de no decidir |
|---|---|---|---|---|---|---|---|---|
| P-01 | ¿Un usuario puede ser barbero en varios tenants? | **Cerrado por T-01/T-02**: sí, uno por tenant; no global | Confirma arquitectura actual; sin migración | Contradecir implicaría migración y pérdida de flexibilidad | No | No | No | Nulo si se respeta T-02 |
| P-02 | ¿El barbero puede consultar su propio perfil? | Abierta. Default: **APROBADO como ability `viewOwn`**, no permiso global | Fase A/C puede incluir “Mi perfil” sin dar `barbers.view` | Primer lanzamiento queda sin perfil propio; navegación se limita a horarios/disponibilidad | No | No si es ability; sí si se elige `barbers.view_own` | **Sí, Fase A/C** | Se concede `barbers.view` por error y expone todo el equipo |
| P-03 | ¿El barbero puede editar nombre, teléfono o avatar propios? | Abierta. Default: **DIFERIDO / denegado** | Requiere `updateOwn` con whitelist estricta | Self-service queda sólo lectura; menor riesgo | No | Sí, `barbers.update_own`, si se aprueba | No | Se reutiliza `barbers.update` y permite editar ajenos |
| P-04 | ¿El barbero puede gestionar horarios y ausencias propias? | Abierta. Default: **DIFERIDO / lectura sola** | Requiere `manage_own` o decisión equivalente | Mantiene `*.manage` exclusivo de owner/admin | No | Sí, `barber_schedules.manage_own`/`barber_time_offs.manage_own`, si se aprueba | No | Se entregan permisos globales y se pierde control de cobertura |
| P-05 | ¿“Clientes necesarios” son todos los clientes o sólo los relacionados con sus citas? | Abierta. Default: **DIFERIDO**, restringir cuando exista 3.3 | Define alcance de privacidad del barbero | Con `customers.view` actual, el barbero ve el directorio completo del tenant | No | No | No para Fase A-C; sí para acceso a clientes | Fuga de datos operativos no deseada |
| P-06 | ¿Quién crea la cuenta `User` del barbero? | Abierta. Default: **owner/admin invita desde el tenant** | Define flujo Fase E y entrega segura de credencial | Fase E no puede implementarse | No | No | **Sí, sólo Fase E** | Se improvisa registro y se rompe trazabilidad |
| P-07 | ¿Se requiere estado global `users.is_active`? | Abierta. Default: **NO crear**; “desactivado” = membresía/perfil/sesión | Permitiría desactivación global y revocación coherente | No se puede representar cuenta desactivada globalmente | Sí, si se aprueba | No | No | Se inventa un campo o se interpreta mal `is_active` de barbero |
| P-08 | ¿Invalidar sesiones al desvincular, desactivar o cambiar tenant? | Abierta. Default: **recalcular por petición ahora; invalidación diferida** | Requiere diseño de revocación de `TenantSession`/cookies/tokens | Sesión puede seguir autenticada pero sin capacidades self-service | No | No | **Sí, si se quiere revocación inmediata** | Se afirma que cerrar sesión ya está resuelto cuando no lo está |
| P-09 | ¿Crear permisos dedicados `barbers.link/unlink`? | Abierta. Default: **DIFERIDO**, reutilizar `barbers.create/update` + auditoría | Separa autoridad de vinculación | Se mantiene acoplada a edición de barbero | No | Sí, si se aprueba | No | Catálogo inflado sin proceso de invitación definido |
| P-10 | ¿Owner/admin vinculado ve navegación self-service? | Abierta. Default: **RECHAZADO**, no alterar su menú | Requiere matizar `mustLimitToOwnBarber()` | Owner/admin conservan navegación actual | No | No | **Sí, Fase C** | Se modifica UX administrativa sin aprobación |
| P-11 | ¿Super Admin puede suplantar barbero? (D-13) | Abierta. Default: **DIFERIDO / bloqueado** | Requiere diseño de impersonación auditada | Sin privilegios implícitos; D-13 sigue pendiente | No | No | No | Se concede bypass global por error |
| P-12 | ¿Aceptación formal de 3.2 antes de reutilizar contratos? | Abierta según documentación vigente. Default: **confirmar antes de implementar** | Autoriza Fase A en adelante | Diseño queda preparado pero no ejecutable | No | No | **Sí, Fase A en adelante** | Se implementa sobre etapa no aceptada formalmente |

## 3. Clasificación operativa

- **Bloqueantes para Fase A-C**: P-02, P-10 y P-12. Sin ellos no se puede cerrar perfil propio, navegación ni punto de partida.
- **Bloqueante para revocación inmediata**: P-08. Si se difiere, se aplica sólo recálculo por petición.
- **Bloqueante para Fase E**: P-06. Creación/vinculación de cuentas no puede diseñarse sin dueño del flujo.
- **Diferibles sin impedir primer lanzamiento**: P-03, P-04, P-05, P-07, P-09 y P-11. Deben quedar explícitamente diferidos, no resueltos por silencio.

## 4. Orden recomendado de aprobación

1. P-12, P-02, P-10: desbloquean implementación base y navegación.
2. P-08: define si la sesión sólo se recalcula o se revoca.
3. P-03, P-04, P-05: definen extensión real del self-service.
4. P-06: habilita Fase E.
5. P-07, P-09, P-11: decisiones de esquema/catálogo/suplantación avanzada.

## 5. Decisiones explícitamente NO tomadas aquí

- No se crearon cuentas ni se vincularon usuarios.
- No se crearon, modificaron ni asignaron permisos, roles, guards ni middleware.
- No se resolvió D-15; es identidad de clientes multi-tenant.
- No se resolvió D-13; suplantación Super Admin sigue bloqueada.
- No se implementaron comisiones, puntos, promociones, pagos, QR ni Etapa 3.3.
- No se ejecutaron migraciones ni se alteró ninguna base de datos.

## 6. Salida esperada del propietario

Para cada `P-xx` abierta: `APROBADO`, `RECHAZADO` o `DIFERIDO`, con regla escrita si es aprobado. P-01 queda como cerrado por la arquitectura vigente. No se asume silencio como aprobación.
