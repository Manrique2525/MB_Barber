# Matriz de permisos Super Admin — propuesta no aprobada

- **Fecha:** 25 de noviembre de 2026.
- **Naturaleza:** propuesta documental. No modifica roles, permisos, policies ni middleware.
- **Estado general:** ningún permiso de esta matriz está implementado ni concedido.
- **Regla:** denegar por defecto. Todo permiso requiere aprobación expresa del propietario antes de diseño de código.

## 1. Convención

| Estado | Significado |
|---|---|
| `EXISTENTE — NO PLATFORM` | Existe en el sistema, pero pertenece al ámbito tenant o a un Gate técnico |
| `PROPUESTO — NO APROBADO` | Se propone para la capa platform; no debe concederse todavía |
| `PENDIENTE` | Depende de una decisión formal; no se habilita |
| `FUERA DE ALCANCE` | No se diseña ni habilita en esta fase |

## 2. Permisos existentes que no son Super Admin

| Permiso / Gate | Ámbito real | Evidencia | No implica |
|---|---|---|---|
| `tenant.view`, `tenant.update` | Tenant | `app/Support/PermissionCatalog.php:11-12` | Administrar plataforma |
| `team.view` | Tenant | `PermissionCatalog.php:13` | Gestión central de usuarios |
| `audit.view` | Tenant | `PermissionCatalog.php:14` | Auditoría de plataforma |
| Roles `owner`, `admin`, `staff`, `barber` | Tenant | `PermissionCatalog.php:48-95`; `TenantProvisioner.php:187-207` | Identidad Super Admin |
| Gate `view-system-status` | Técnico, basado en Owner de tenant | `app/Providers/AppServiceProvider.php:30-39` | Consola `/platform` |

## 3. Matriz de capacidades propuestas

| ID | Capacidad | Permiso propuesto | Equivalente existente | Estado | Validación clave | Evento de auditoría | Riesgo |
|---|---|---|---|---|---|---|---|
| P-CAP-01 | Consultar dashboard central | `platform.dashboard.view` | Ninguno; `/sistema` no equivale | `PROPUESTO — NO APROBADO` | Actor platform autenticado; sin TenantContext por defecto | `platform.dashboard.viewed` si se decide registrar consultas | Medio: fuga de métricas globales |
| P-CAP-02 | Consultar organizaciones | `platform.organizations.view` | `tenant.view` es solo tenant actual | `PROPUESTO — NO APROBADO` | Paginación, filtros válidos, sin datos operativos | `platform.organizations.viewed` si se aprueba | Medio: exposición de directorio |
| P-CAP-03 | Administrar organizaciones | `platform.organizations.manage` | `tenant.update` es solo tenant actual | `PROPUESTO — NO APROBADO` | Estado permitido, motivo, confirmación | `organization.updated` | Alto: impacto en acceso de tenant |
| P-CAP-04 | Activar organización | `platform.organizations.manage` | Ninguno | `PROPUESTO — NO APROBADO` | Transición aprobada y motivo | `organization.activated` | Medio |
| P-CAP-05 | Suspender organización | `platform.organizations.manage` | `tenants.is_active=false` existe como dato, no como política | `PROPUESTO — NO APROBADO` | Confirmación explícita; sin borrado | `organization.suspended` | Alto: bloqueo de acceso |
| P-CAP-06 | Reactivar organización | `platform.organizations.manage` | Ninguno | `PROPUESTO — NO APROBADO` | Confirmación y motivo | `organization.reactivated` | Medio |
| P-CAP-07 | Eliminar organización | No propuesto | Ninguno | `FUERA DE ALCANCE` | Requiere política D-20 | No definido | Crítico: pérdida de datos |
| P-CAP-08 | Consultar planes | `platform.plans.view` | Ninguno | `IMPLEMENTADO PARA S2 PARCIAL` | Solo catálogo e historial; sin precios, límites ni beneficios | No definido; consulta sin evento propio | Medio: información comercial |
| P-CAP-09 | Administrar planes | `platform.plans.manage` | Ninguno | `IMPLEMENTADO PARA S2 PARCIAL` | Alta/edición de catálogo y creación de borradores sin campos comerciales | `platform.plan.created`, `platform.plan.updated`, `platform.plan.version_created` | Alto: D-10/D-11/D-12 aprobadas como reglas el 25/11/2026; `C-07-S2` aprobada como contrato; `C-08-S2` aprobada el 26/11/2026 como regla comercial; sin implementación autorizada |
| P-CAP-10 | Publicar versión de plan | `platform.plan_versions.publish` | Ninguno | `IMPLEMENTADO PARA S2 PARCIAL` | Versión inmutable, alcance explícito y sin efecto en suscripciones | `platform.plan.version_published` | Alto: retroactividad involuntaria |
| P-CAP-11 | Consultar suscripciones | `platform.subscriptions.view` | Ninguno | `PENDIENTE` | Reglas D-10/D-11/D-12 aprobadas; faltan autorización de implementación y asociación plan↔organización | `subscription.viewed` si se aprueba | Alto: datos comerciales |
| P-CAP-12 | Administrar suscripciones | `platform.subscriptions.manage` | Ninguno | `PENDIENTE` | Sin cobro automático sin decisión | `subscription.created`, `subscription.status_changed`, `subscription.plan_changed` | Alto: financiero y legal |
| P-CAP-13 | Consultar configuración de plataforma | `platform.settings.view` | Ninguno | `PROPUESTO — NO APROBADO` | Sin secretos | `platform_settings.viewed` si se aprueba | Medio |
| P-CAP-14 | Administrar configuración de plataforma | `platform.settings.manage` | Ninguno | `PROPUESTO — NO APROBADO` | Confirmación, alcance y auditoría | `platform_settings.updated` | Alto: cambio global |
| P-CAP-15 | Consultar auditoría central | `platform.audit.view` | `audit.view` es tenant | `PROPUESTO — NO APROBADO` | Filtros por actor/acción/recurso/fecha | `platform_audit.exported` si aplica | Medio: exposición de contexto |
| P-CAP-16 | Administrar administradores platform | `platform.admins.manage` | Ninguno | `PROPUESTO — NO APROBADO` | MFA, aprobación, alta/baja auditada | `platform_admin.created`, `platform_admin.revoked` | Crítico: escalamiento |
| P-CAP-17 | Consultar administradores platform | `platform.admins.view` | Ninguno | `PROPUESTO — NO APROBADO` | Sin exponer secretos ni detalles de MFA | `platform_admins.viewed` si se aprueba | Medio |
| P-CAP-18 | Acceso de soporte a tenant | `platform.support.access` | Ninguno | `PENDIENTE` | D-13; sesión temporal, consentimiento y solo lectura | `support.access_granted` solo si se aprueba | Crítico |
| P-CAP-19 | Impersonación | No propuesto | Ninguno | `FUERA DE ALCANCE` | Prohibida | No definido | Crítico |

Nota de nomenclatura: `C-07-S2` es la contradicción comercial de unidad/enforcement, **APROBADA como contrato conceptual** el 25/11/2026 y sin implementación autorizada. D-10, D-11 y D-12 también fueron **APROBADAS** el 25/11/2026 como paquete con registro individual; textos en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`. `C-08-S2` es la contradicción comercial de monto, moneda, cobros, prorrateo y créditos, **APROBADA** el 26/11/2026 como regla, sin implementación autorizada. `C-08-S0` es la decisión técnica de auditoría platform y no autoriza reglas comerciales. Correspondencia en `docs/producto/separacion-c08-identidad-y-propuestas-s2.md`.

## 4. Roles platform propuestos

No hay roles platform aprobados ni implementados. La siguiente tabla es una propuesta para discusión, no una concesión.

| Rol platform propuesto | Capacidades candidatas | Estado | Restricción |
|---|---|---|---|
| `super_admin` | P-CAP-01 a P-CAP-17, salvo capacidades pendientes | `PROPUESTO — NO APROBADO` | MFA obligatorio; sin soporte automático |
| `support` | Ninguna capacidad activa | `PENDIENTE` | D-13; sin impersonación; solo si se diseña sesión temporal |
| `billing` | P-CAP-11 y P-CAP-12 como candidatas | `PENDIENTE` | Reglas D-10/D-11/D-12 aprobadas; no implica implementación, cobro automático, administrar organizaciones ni planes |

## 5. Reglas de concesión

1. Ningún rol tenant puede conceder permisos platform.
2. Ninguna membership puede transformarse en `platform_admin`.
3. El alta de platform admin requiere identidad global existente, rol platform aprobado, MFA y auditoría.
4. La revocación es inmediata y no elimina el historial.
5. Un usuario con memberships tenant y perfil platform mantiene ambos planos separados.
6. La sesión platform no autoriza rutas `/app/{tenantSlug}`.
7. La sesión tenant no autoriza rutas `/platform`.
8. Todo permiso debe aprobarse con nombre, descripción, alcance y evento de auditoría antes de implementarse.

## 6. Decisiones que deben aprobarse antes de conceder

- La lista exacta de capacidades platform.
- Los roles platform y su jerarquía.
- MFA y política de sesión.
- Reglas D-10, D-11 y D-12 ya aprobadas como fuente para futuras especificaciones de suscripciones; no autorizan implementación.
- D-13 para cualquier acceso de soporte.
- D-20 para retención, exportación y eliminación.
- Política de auditoría de consultas sensibles.
- Nombres definitivos de permisos y prefijo de rutas.

## 7. Verificación futura

Cuando se autorice implementación, cada permiso debe verificarse con al menos:

- Prueba positiva: rol platform con permiso puede ejecutar la acción.
- Prueba negativa: rol platform sin permiso recibe denegación.
- Prueba cross-contexto: Owner/Admin/Staff/Barber no pueden ejecutar la acción.
- Prueba de sesión: sesión tenant no entra a platform y viceversa.
- Prueba de auditoría: la acción genera evento con actor correcto.
- Prueba de saneamiento: secretos no aparecen en contexto auditado.

## Apéndice — reclasificación de revisión crítica, 25 de noviembre de 2026

Este apéndice preserva la matriz anterior y registra la reclasificación técnica posterior. No concede permisos ni resuelve decisiones del propietario. Detalle completo en `docs/producto/revision-arquitectura-super-admin.md`.

1. La clasificación operativa pasa a distinguir: `EXISTENTE Y VERIFICADO`, `PROPUESTO`, `PENDIENTE` y `NO APLICABLE`.
2. Los 34 permisos actuales de `app/Support/PermissionCatalog.php:8-45` son `EXISTENTE Y VERIFICADO`, pero todos son tenant-level; ninguno es platform.
3. `view-system-status` es existente y verificado, pero pertenece a Owner de tenant (`app/Providers/AppServiceProvider.php:30-39`), no a plataforma.
4. P-CAP-01 a P-CAP-06, P-CAP-08 a P-CAP-10 y P-CAP-13 a P-CAP-17 permanecen `PROPUESTO`.
5. P-CAP-11 y P-CAP-12 permanecen `PENDIENTE` por falta de autorización de implementación, asociación plan↔organización y reglas comerciales de cobro; D-10/D-11/D-12 están aprobadas como reglas. P-CAP-18 permanece `PENDIENTE` por D-13.
6. P-CAP-07 y P-CAP-19 son `NO APLICABLE`: eliminación de organización y soporte/impersonación quedan fuera del alcance actual.
7. El conjunto mínimo propuesto para S0 es P-CAP-01, P-CAP-16 y P-CAP-17. P-CAP-15 se divide conceptualmente en registrar eventos platform, núcleo de S0, y consultar auditoría central, operación avanzada de S4.
8. Ningún permiso platform debe concederse automáticamente por tener membership tenant, ser Owner o autenticarse con el guard `web`.
