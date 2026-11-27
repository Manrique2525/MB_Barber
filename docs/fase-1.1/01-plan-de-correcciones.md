# Fase 1.1 — Plan de correcciones

- **Fecha:** 2026-11-19
- **Estado:** Ejecutado; pendiente de revisión independiente. No se declara cierre automático de Fase 1.
- **Objetivo:** Corregir los hallazgos de la auditoría de Fase 1 sin modificar decisiones aprobadas ni resolver decisiones pendientes por inferencia.
- **Restricción:** No se han realizado commits, push ni despliegues.

## 1. Alcance

La Fase 1.1 corrigió uno o más hallazgos de los bloques 1 a 7 de la auditoría:

1. Seguridad y aislamiento multi-tenant.
2. Sesiones y configuración de tenant.
3. Dinero y catálogo.
4. Clientes y D-14.
5. Migraciones y consistencia.
6. Regresión integral.
7. Mejoras adicionales y contradicciones visibles.

No se incorporaron módulos de Fases posteriores: agenda, citas, ventas, pagos, comisiones, lealtad, notificaciones ni portal del cliente.

## 2. Decisiones preservadas

| Decisión | Conservación |
|---|---|
| D-01 | Aislamiento por `tenantSlug`, `tenant_id`, sesión vinculada, aliases canónicos y slugs reservados ampliados. |
| D-14 | `users` global, `customers` por tenant, unicidad solo de `(tenant_id, user_id)`, detección de duplicados sin fusión automática. |
| D-18 | Precio entero en unidades menores con escala y moneda definidas por tenant. |

D-08, D-15 y D-20 continúan pendientes. No se implementó fusión de clientes porque depende de esas decisiones.

## 3. Mapa hallazgo → bloque → corrección

| Hallazgo | Bloque | Corrección principal |
|---|---|---|
| B-1 | 1 | Validación de membresía activa del mismo tenant para `customers.user_id` y FK compuesta por tenant. |
| C-1 | 2 | Catálogo completo de slugs reservados de D-01 y prueba parametrizada del catálogo. |
| C-2 | 2 | `SESSION_SECURE_COOKIE` derivado de `APP_URL` cuando no se fija manualmente; `HttpOnly` y `SameSite` verificados. |
| C-3 | 2 | `/sistema` detrás de `auth` y del gate `view-system-status`, con estado real calculado en servidor. |
| C-4 | 3 | Escala monetaria por tenant en validación, conversión, presentación y formulario. |
| C-5 | 3 | `Money` con límite `PHP_INT_MAX`, escala 0-4 y rechazo de formats inválidos. |
| C-6 | 3 | Catálogo ISO 4217 en `config/currency.php` y validación de código/escala al aprovisionar tenants. |
| C-7 | 3 | Actualizaciones parciales ya no fuerzan `true` en campos booleanos ausentes. |
| C-8 | 4 | `CustomerRecord.user_id` y `CustomerForm` conservan el vínculo en updates parciales. |
| C-9 | 4 | Detección de candidatos por teléfono, email y nombre dentro del tenant, sin bloqueo ni fusión. |
| C-10 | 1 | Scope global fail-closed y bloqueo de cambios de `tenant_id`. |
| C-11 | 1 | Dashboard exige `tenant.view` en servidor. |
| C-12 | 2 | Selección explícita de tenant, limpieza de sesión al volver a seleccionar y regeneración de sesión. |
| C-13 | 1 | FKs compuestas por tenant para roles de membresía y usuarios vinculados a clientes. |
| C-14 | 5 | Normalizador compartido de email y migración de backfill sin borrado de datos. |

## 4. Orden de ejecución

1. Bloque 1: seguridad y aislamiento.
2. Bloque 2: sesiones y configuración.
3. Bloque 3: dinero y catálogo.
4. Bloque 4: clientes y D-14.
5. Bloque 5: migración de email.
6. Bloque 6: pruebas y regresión MySQL 8.4.13.
7. Bloque 7: UX, accesibilidad y contradicciones.
8. Documentación y verificación final.

## 5. Reglas de ejecución aplicadas

- MySQL 8.4.13 como único motor; sin SQLite.
- Migraciones nuevas, reversibles y compatibles con datos existentes.
- Sin eliminación ni recreación de bases ni tablas.
- Sin modificación de servicios, instalaciones, PATH, Herd ni archivos fuera del workspace.
- Sin credenciales en repositorio.
- Toda documentación y texto visible al usuario en español.

## 6. Entregables

- `docs/fase-1.1/01-plan-de-correcciones.md`
- `docs/fase-1.1/02-registro-de-hallazgos-y-correcciones.md`
- `docs/fase-1.1/03-migraciones-e-integridad.md`
- `docs/fase-1.1/04-matriz-de-pruebas.md`
- `docs/fase-1.1/05-informe-final.md`
