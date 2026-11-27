# Resumen ejecutivo — identidad del barbero y self-service

Estado: arquitectura propuesta con Fases A y B implementadas; Fase C ejecutó sólo preparación visual/tipada en `AppLayout`; Fase D validó identidad, shared prop, aislamiento y navegación el 26/11/2026 sin cambios funcionales. P-02 y P-12 siguen pendientes de aprobación formal; la navegación funcional, las rutas y los permisos propios permanecen bloqueados. Detalle completo en `identidad-barbero-decisiones-propietario.md`.

**Arquitectura recomendada:** conservar `barbers.user_id`, nullable y único por tenant, con FK compuesta a `tenant_memberships`. Identidad derivada del usuario autenticado y del tenant actual; nunca de parámetros del navegador. Sin `users.barber_id`, pivote global, guard `barber`, bypass de `TenantContext` ni permisos administrativos para capacidades personales.

## Decisiones prioritarias para desbloquear implementación

| Orden | ID | Decisión | Opción recomendada | Bloquea |
|---|---|---|---|---|
| 1 | P-12 | ¿Aceptar formalmente 3.2 antes de reutilizar sus contratos? | **PENDIENTE**; no se marca aprobada | Fase C |
| 2 | P-02 | ¿El barbero consulta su propio perfil? | **PENDIENTE**; recomendación: ability `viewOwn`, no `barbers.view` | Fase C |
| 3 | P-10 | ¿Owner/admin vinculado ve menú self-service? | **RECHAZADO** por defecto; conservar navegación actual | Fase C |
| 4 | P-08 | ¿Revocar sesiones al desvincular/cambiar tenant? | Recálculo por petición ya; **DIFERIR** invalidación real | Sólo revocación inmediata |
| 5 | P-06 | ¿Quién crea la cuenta `User` del barbero? | Owner/admin invita desde el tenant | Fase E |

## Pueden diferirse sin impedir el primer lanzamiento

| ID | Decisión | Default |
|---|---|---|
| P-03 | Editar datos personales propios | Diferido/denegado; no dar `barbers.update` |
| P-04 | Gestionar horarios/ausencias propios | Diferido; lectura sola |
| P-05 | Alcance de “clientes necesarios” | Diferido hasta 3.3; hoy `customers.view` es amplio |
| P-07 | Estado global `users.is_active` | No crear |
| P-09 | Permisos `barbers.link/unlink` | No crear; reutilizar `barbers.create/update` con auditoría |
| P-11 | Suplantación Super Admin / D-13 | Mantener bloqueada |

**Ya cerrado, no volver a preguntar:** P-01 queda resuelto por T-01/T-02: un vínculo por usuario por tenant; un usuario puede ser barbero en varios tenants con membresía activa en cada uno. D-AR-06 y T-01..T-08 también están vigentes.

**Avance real:** Fase A backend: `TenantContext::ownBarber()` exige sesión autenticada, usuario del contexto igual al autenticado, membresía activa, vínculo por usuario/tenant y perfil activo (`P4OwnBarberIdentityIntegrationTest.php`, 6/6). Fase B: `own_barber` se comparte como `null` o `{ available, public_id?, display_name }` desde `share()` (`P5OwnBarberSharedPropIntegrationTest.php`, 7/7); `branch_name` se omite por falta de relación directa con sucursal. Fase C: `AppLayout` muestra sólo una preparación deshabilitada `Mi espacio / Próximamente` en modo propio aparente (`AppLayout.test.tsx`, 9/9, de las cuales 7 son nuevas); no hay `Link`, ruta, permiso ni capacidad nueva. No se crearon cuentas ni permisos; no se declara self-service completo.

**Validación Fase D (26/11/2026):** reejecución dirigida de P4 (6/6, 28 aserciones), P5 (7/7, 79 aserciones) y `AppLayout.test.tsx` (10/10) sobre `mb_barber_stage2_integration:3310`, con respaldo nuevo verificado y `DatabaseTransactions` puro. Los 15 escenarios de la matriz quedan clasificados en `identidad-barbero-casos-prueba.md`; no hubo defectos funcionales ni correcciones de producción. Conteos de usuarios, tenants, vínculos, barberos, permisos y relaciones permiso-rol idénticos antes y después. No se agregaron rutas `me`, permisos `*_own`, vinculaciones ni capacidades. Super Admin y revocación inmediata de sesión quedan como evidencia indirecta/limitación, no como validaciones HTTP ejecutadas.

**Se solicita:** marcar cada decisión abierta como `APROBADO`, `RECHAZADO` o `DIFERIDO`. El silencio no se interpreta como aprobación.
