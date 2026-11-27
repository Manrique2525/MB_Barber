# Decisiones arquitectónicas (Etapa 2 / B.1)

## Adoptadas/reafirmadas
- **Barberos como módulo tenant-scoped:** modelo `Barber` con `BelongsToTenant`, `public_id`, unicidad de asociación `tenant_id+user_id` y FK compuesta a `tenant_memberships` (integridad usuario-tenant). Activación/desactivación a nivel de perfil, no de cuenta global.
- **Auditoría desacoplada y segura:** `AuditLogger` centraliza registro con saneamiento recursivo de datos sensibles y comportamiento fail-safe (`report`) para no bloquear flujos ni exponer información; lectura restringida por `audit.view` y aislamiento tenant.
- **Resiliencia ante migraciones pendientes:** controladores/dashboard detectan disponibilidad de tablas y responden con estados no disponibles controlados (sin inventar datos).
- **Permisos:** catálogo incluye `barbers.*` y `audit.view`; sincronización idempotente preparada (comando/migración/provisioner) sin concesión indiscriminada (solo roles autorizados).
- **Recuperación de acceso:** broker nativo con identidad normalizada (`email_normalized`), respuestas anti-enumeración, rotación de `remember_token` e invalidación de sesiones compatible con driver `database` sin asumir tabla en otros drivers.

## Preservadas / no alteradas
- Fase 1.1 no cerrada formalmente (veredicto B pendiente de aceptación). Evidencias 01–16 y reconciliación final de Fase 1.1 sin modificaciones.
- M-05/M-06 y migraciones de normalización de correo preservadas.
- Configuraciones/entornos protegidos (`.env*`, `phpunit.xml`, `config/database.php`, bases) sin cambios.

## No evaluadas (pendientes de evidencia/autorización)
- **D-08:** `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.
- **D-15:** `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.
- **D-20:** `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.

## Decisiones abiertas
- Ejecución de migraciones B.1 y sincronización de permisos en entorno MySQL aislado autorizado.
- Estrategia de revocación completa de sesiones para drivers no `database` tras reset.
- Exposición futura ampliada de auditoría (export/búsqueda avanzada) con controles equivalentes.
- Canal/plantillas/entregabilidad SMTP para recuperación.
