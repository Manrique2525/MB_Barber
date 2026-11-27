# Fase 1.1 — Informe final

- **Fecha:** 2026-11-19
- **Estado:** Correcciones implementadas y verificadas; pendientes de revisión independiente.
- **No se declara:** aprobación automática de Fase 1 ni cierre formal de fase.
- **No se realizaron:** commits, push ni despliegues.

## 1. Resumen ejecutivo

La Fase 1.1 corrigió el hallazgo bloqueante B-1 y los catorce hallazgos obligatorios C-1 a C-14 de la auditoría de Fase 1.

La fuga cross-tenant de PII quedó cerrada en tres capas: validación de aplicación, scopes fail-closed y restricciones compuestas en MySQL 8.4.13. También se corrigieron sesión, slugs reservados, estado técnico, escala monetaria, catálogo ISO 4217, actualizaciones parciales, preservación del vínculo de usuario, detección de duplicados D-14 y normalización de email.

La regresión final quedó en verde: 67/67 pruebas y 371 aserciones sobre MySQL, además de Pint, TypeScript, Prettier y Vite build.

## 2. Decisiones aplicadas

| Decisión | Resultado en Fase 1.1 |
|---|---|
| D-01 | Slugs reservados completos, selección explícita de tenant y sesión validada contra tenant y membership. |
| D-14 | Un perfil por usuario y tenant, email/teléfono no únicos, detección de candidatos sin fusión automática. |
| D-18 | Precio entero en unidades menores con moneda y escala ISO por tenant. |

No se resolvieron ni aprobaron D-08, D-15 ni D-20. La fusión administrativa de clientes sigue fuera de alcance por depender de esas decisiones.

## 3. Cambios por área

| Área | Cambio principal |
|---|---|
| Seguridad tenant | `CustomerRequest` exige membresía activa del tenant; `BelongsToTenant` falla cerrado; dashboard exige `tenant.view` en servidor. |
| Integridad DB | Dos migraciones nuevas: FKs compuestas por tenant y normalización de correos con prechequeos. |
| Sesión | `/select-tenant` sin preselección, regeneración de sesión, limpieza al volver a seleccionar y validación de `membership_id`. |
| Estado técnico | `/sistema` restringido a propietarios, con datos reales del runtime y sin credenciales ni direcciones internas. |
| Dinero | Catálogo ISO 4217, escala por tenant, `Money` seguro contra overflow y formulario dinámico. |
| Clientes | Preservación de `user_id`, avisos de posibles duplicados dentro del tenant y normalización compartida de email. |
| UX | Enlaces técnicos solo para cuentas autorizadas, texto actualizado de fase y estado MySQL, `aria-pressed` en selección de tenant y `role="status"` en avisos. |

## 4. Corrección adicional

Durante la regresión se detectó que las rutas anidadas `/app/{tenantSlug}/.../{id}` pasaban el slug como identificador del recurso en acciones `edit`, `update` y `destroy` de sucursales, clientes y servicios. Fase 1 no tenía pruebas de update válido que lo expusieran.

Se corrigió agregando `string $tenantSlug` antes del identificador en los tres controladores. La corrección quedó cubierta por las pruebas de actualización parcial.

## 5. Verificación final

| Verificación | Resultado |
|---|---|
| Migraciones en `mb_barber` | `2026_11_19_000001_tenant_integrity_constraints` DONE; `2026_11_19_000002_normalize_email_columns` DONE. |
| PHPUnit + MySQL 8.4.13 | `{"tool":"phpunit","result":"passed","tests":67,"passed":67,"assertions":371,"duration_ms":10395}` |
| Pint | `{"tool":"pint","result":"passed"}` |
| TypeScript | `npm run typecheck` sin errores. |
| Prettier | `All matched files use Prettier code style!` |
| Build | Vite 8.3.8, 617 módulos transformados, build OK. |

No se usó SQLite. No se ejecutaron `migrate:fresh`, `db:wipe` ni eliminaciones destructivas.

## 6. Riesgos residuales

- La compatibilidad de la FK compuesta de clientes depende de que todo cliente vinculado tenga una membresía activa en su tenant. La migración lo valida antes de aplicarse; la validación de aplicación impide nuevos casos.
- La detección de duplicados usa señales exactas normalizadas; no incluye similitud difusa ni revisión de fusiones.
- El gate de `/sistema` define propietario activo como condición de visualización. Si se requiere un rol técnico separado, debe decidirse explícitamente.
- El catálogo ISO 4217 es una lista estática de códigos y escalas canónicas; requiere mantenimiento si el estándar cambia.
- No se probó concurrencia real sobre la creación de clientes con el mismo `user_id`; la restricción única compuesta es la defensa de base de datos.

## 7. Pendientes y fuera de alcance

- D-08: algoritmo de consolidación de lealtad.
- D-15: vinculación de cuentas multi-tenant.
- D-20: retención y anonimización.
- Fusión administrativa auditada de clientes.
- Módulos de agenda, citas, ventas, pagos, comisiones, lealtad, promociones, notificaciones y portal del cliente.
- Revisión funcional con datos reales y cierre formal de Fase 1 por el propietario.

## 8. Conclusión

La implementación de Fase 1.1 está completa para revisión independiente. No se hicieron commits ni despliegues, no se crearon tenants demo y no se modificaron decisiones aprobadas ni pendientes.

La Fase 1 original no queda aprobada automáticamente por esta regresión en verde; el informe, las migraciones y la matriz de pruebas deben revisarse antes de cualquier cierre formal.
