# S2 parcial — Planes y versiones

## Estado

Implementación funcional de catálogo de planes e historial de versiones sin enforcement comercial.

No conecta a base de datos, no aplica migraciones, no ejecuta PHPUnit, no modifica migraciones históricas, no modifica `phpunit.s1-validation.xml`, no crea commits ni despliega.

## Alcance implementado

- Alta y edición de planes con campos no comerciales: `key`, `name`, `description`.
- Estado interno `draft` hasta publicar una versión; `active` cuando existe versión publicada.
- Creación de versiones inmutables con número consecutivo por plan, `summary` y `notes`.
- Publicación de versión con alcance explícito registrado.
- Historial de versiones con aplicaciones de alcance registradas.
- Auditoría platform de alta, edición, creación de versión y publicación.
- Permisos backend y frontend conditionados por ruta, middleware, FormRequest y servicios.
- Navegación platform con entrada «Planes» condicionada a `platform.plans.view`.

## Alcance excluido

- Implementación de precios, moneda, periodo de facturación, pruebas gratuitas, límites, beneficios y enforcement; `C-07-S2` define el contrato conceptual de unidad/enforcement, no su implementación.
- Suscripciones, renovaciones, gracia, facturación, pagos y portal cliente.
- Asociación automática de planes a organizaciones o tenants.
- Aplicación retroactiva automática; el registro de alcance no produce efectos.
- Impersonación, acceso de soporte y cambios globales de configuración.

## Decisión registrada

- `C-07-S2`: **APROBADA** el 25 de noviembre de 2026 por el propietario del producto como modelo conceptual y contrato de versionado de límites. Cada límite tendrá `limit_unit` y `enforcement` (`hard`/`soft`) dentro de la versión inmutable del plan; las versiones históricas conservan sus valores originales. Las reglas de aplicación quedan separadas. No autoriza cobros, bloqueos, avisos, enforcement operativo ni aplicación de límites; esos comportamientos quedan definidos por `D-10`, `D-11` y `D-12`, sin que esa definición autorice implementación.

## Decisiones aprobadas

- `D-10`: **APROBADA** el 25/11/2026 — Política de límites; duros/blandos y sin cobro automático. Texto íntegro en `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md`.
- `D-11`: **APROBADA** el 25/11/2026 — Cambios de plan; programados por defecto, sin prorrateo ni crédito automático, con excepción inmediata manual y auditada.
- `D-12`: **APROBADA** el 25/11/2026 — Vigencia y renovación; 7 días de gracia, modo solo lectura y sin borrado automático.
- `C-07-S2`: **APROBADA** el 25/11/2026 como modelo conceptual y contrato de versionado de límites.

La aprobación de D-10/D-11/D-12 fue conjunta, por dependencia circular documentada, con registro individual y autoría del propietario del producto. No autoriza implementación, cobros automáticos ni cargos por excedentes.

## Estado de decisiones S2

- `C-08-S2`: **APROBADA** el 26/11/2026 como decisión comercial de monto, moneda, cobros, prorrateo y créditos (`docs/producto/propuesta-resolucion-c08-s2.md`). No debe confundirse con `C-08-S0` de auditoría platform (`docs/producto/cierre-tecnico-contradicciones-s0.md:256-288`).
- Definición de asociación definitiva entre plan y `Tenant`/`Organization`.
- D-20: retención, anonimización y eliminación de datos.
- Aprobación de cada alcance de publicación para futuras aplicaciones reales.
- Autorización expresa de implementación de las reglas comerciales aprobadas.

El registro formal de `C-07-S2`, de D-10/D-11/D-12 y de `C-08-S2`, y la correspondencia entre `C-08-S2` y `C-08-S0`, están documentados en `docs/producto/separacion-c08-identidad-y-propuestas-s2.md`, `docs/producto/propuestas-d10-d11-d12-resolucion-comercial.md` y `docs/producto/propuesta-resolucion-c08-s2.md`. Los identificadores calificados son de trabajo; no renombran las fuentes históricas.

Este documento no autoriza implementación de enforcement; las reglas D-10/D-11/D-12 y `C-08-S2`, aprobada el 26/11/2026, son fuente para futuras especificaciones técnicas que requieren autorización separada.

## Permisos

| Permiso | Propósito | Asignación prevista |
|---|---|---|
| `platform.plans.view` | Consultar catálogo e historial sin aplicar cambios. | Platform admin de solo lectura comercial; no implica permisos tenant. |
| `platform.plans.manage` | Crear/editar planes y crear versiones borrador. | Platform admin responsable del catálogo; requiere registro operativo y auditoría. |
| `platform.plan_versions.publish` | Publicar versión y registrar alcance explícito. | Platform admin autorizado para publicación; separado de edición por riesgo de retroactividad. |

No se asignan automáticamente a ningún perfil. Deben concederse de forma explícita mediante `platform.admins.manage`.

## Cambio de base de datos propuesto

No aplicado.

- `plans`: `public_id`, `key`, `name`, `description`, `status`, auditoría de creador y timestamps.
- `plan_versions`: `public_id`, `plan_id`, `version`, `summary`, `notes`, `status`, `published_scope`, `published_at`, creador/publicador y timestamps.
- `plan_change_applications`: `public_id`, `plan_version_id`, `scope`, `effective_at`, `notes`, creador y timestamps.
- `platform_permissions`: altas de los tres permisos S2.

Los campos comerciales documentados en arquitectura (`price_minor`, `currency`, `billing_interval`, `trial_days`, `limit_value`, `limit_unit`, `enforcement`, `config_json`) se omiten deliberadamente porque dependen de decisiones pendientes.

## Flujo operativo

1. Crear plan: queda `draft`; no crea suscripción ni relación con organización.
2. Crear versión: numeración consecutiva por plan; queda `draft`; no puede editarse.
3. Publicar versión: exige alcance, motivo y fecha para alcance inmediato; marca la versión como `published`, marca el plan como `active` y registra `plan_change_applications`.
4. Publicar de nuevo la misma versión: falla cerrado con mensión de error visible; no duplica registro de alcance.
5. Consultar detalle: muestra versión publicada, historial, alcances registrados y aviso de decisiones pendientes.

## Rutas

- `GET /sistema/planes`
- `GET /sistema/planes/crear`
- `POST /sistema/planes`
- `GET /sistema/planes/{plan}`
- `GET /sistema/planes/{plan}/editar`
- `PUT /sistema/planes/{plan}`
- `GET /sistema/planes/{plan}/versiones/crear`
- `POST /sistema/planes/{plan}/versiones`
- `GET /sistema/planes/{plan}/versiones/{planVersion}/publicar`
- `POST /sistema/planes/{plan}/versiones/{planVersion}/publicar`

Todas usan el grupo `platform` con `platform.auth`, `platform.active`, `platform.no-tenant` y `platform.context`.

## Auditoría

Acciones registradas con fallo cerrado:

- `platform.plan.created`
- `platform.plan.updated`
- `platform.plan.version_created`
- `platform.plan.version_published`

El evento de publicación incluye `subscription_effect=none` para hacer explícito que no hay aplicación comercial.

## Pruebas preparadas

Archivo: `tests/Feature/Platform/PlatformPlansTest.php`.

Cubre permisos, aislamiento platform, listado sin IDs internos, alta con auditoría, creación de versión, publicación con alcance, confirmación explícita, inmutabilidad de versión publicada, inmutabilidad del identificador del plan, numeración consecutiva, versión vigente determinista y validación de fecha para alcance inmediato.

No está incluido en `phpunit.s1-validation.xml`. Su ejecución queda pendiente de autorización y de un plan de validación separado.

## Endurecimiento aplicado

- `PlanVersion` bloquea toda modificación de contenido después de la creación; sólo permite el cambio controlado a `published` con `published_scope`, `published_at` y `published_by_platform_admin_id`.
- `PlanVersion` bloquea modificación y eliminación de versiones publicadas, y bloquea eliminación directa de cualquier versión.
- `PlanChangeApplication` es inmutable después de crearse; el registro de alcance no puede sobrescribirse ni eliminarse.
- `Plan` conserva `key` inmutable después del alta.
- La edición de plan usa `lockForUpdate()` y auditoría dentro de la misma transacción.
- La creación de versión usa `lockForUpdate()` sobre el plan, `max(version)+1` y restricción única `(plan_id, version)`; un fallo revierte la transacción sin dejar hueco ni duplicado.
- La publicación usa `lockForUpdate()` sobre la versión; un segundo intento falla cerrado.
- La versión vigente se resuelve con `published_at`, `version` y `public_id` como desempate determinista.
- La migración propuesta agrega unicidad de `plan_version_id` en aplicaciones e índice `(plan_id, published_at)`.
- La publicación exige confirmación explícita en backend y frontend; el botón permanece deshabilitado hasta confirmar.

## Verificación estática ejecutada

- PHP lint: PASS en el lote inicial de 23 archivos PHP y en el lote de endurecimiento de 10 archivos PHP.
- Pint `--test` sobre todos los archivos PHP creados o modificados: PASS.
- Pint global: FAIL por archivos preexistentes no tocados en esta tarea.
- `npm run typecheck`: PASS.
- `npm run format:check`: PASS.
- No se ejecutó PHPUnit, no se aplicaron migraciones y no hubo conexión a base de datos.
