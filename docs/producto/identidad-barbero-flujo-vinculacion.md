# Flujo de alta y vinculación segura — `User` ↔ `Barber`

Estado: propuesta. No se crearon usuarios, perfiles ni vínculos. No se ejecutaron migraciones ni se alteró la base.

## 1. Principios

1. El vínculo `barbers.user_id` es una decisión administrativa local del tenant, nunca una autoafiliación del navegador.
2. La identidad se resuelve desde la sesión autenticada y el `TenantContext`, jamás desde `barber_id`, `user_id` o `email` enviados por el cliente para self-service.
3. Toda vinculación exige membresía activa en el mismo tenant (`BarberRequest.php:42-44`) y perfil de barbero activo.
4. La operación se audita con `AuditLogger` y se rechaza si falta contexto tenant o si el actor no tiene `barbers.create`/`barbers.update`.

## 2. Secuencia propuesta

| Paso | Actor | Acción | Control backend |
|---|---|---|---|
| 1 | Propietario/admin | Crea perfil `Barber` con `user_id = null` o edita uno existente | `BarberPolicy::create/update` + `BarberRequest::authorize` (`BarberController.php:85-95`, `BarberRequest.php:12-23`) |
| 2 | Propietario/admin | Selecciona un usuario candidato de la lista de miembros activos del tenant | La lista debe construirse desde `tenant_memberships` activas del tenant actual, no desde `users` global |
| 3 | Backend | Valida `user_id`: existe en `users`, tiene membresía activa en `tenant_id` actual y no está vinculado a otro barbero del tenant | Reglas ya presentes en `BarberRequest.php:38-51`; FK compuesta `barbers_tenant_id_user_id_membership_foreign` |
| 4 | Backend | Persiste `barbers.user_id` junto con el `update` del perfil | Transacción de la request; `BelongsToTenant` impide mover el perfil de tenant |
| 5 | Backend | Registra auditoría `barber.identity.linked` o `barber.identity.changed` | `AuditLogger.php:15-43`, sin email/teléfono/token |
| 6 | Usuario vinculado | Siguiente request al tenant | `ResolveTenant` recarga membresía/permisos; `TenantContext::ownBarber()` debe resolverse con perfil activo |
| 7 | Frontend | Aparece navegación self-service sólo si el prop derivado `own_barber` existe y el alcance es propio | La UI nunca decide identidad, sólo la refleja |

## 3. Desvinculación

| Paso | Control |
|---|---|
| Propietario/admin envía `user_id = null` | Mismo `BarberRequest` y política `barbers.update`. |
| Backend persiste null y audita `barber.identity.unlinked` | El audit context guarda quién actuó y el `public_id` del barbero. |
| Sesión previa del barbero | No debe conservar privilegios: cada request recalcula `own_barber`; si se aprueba, invalidar `TenantSession` o cerrar sesión afectada. |
| Membresía del usuario | Permanece intacta; desvincular perfil no equivale a expulsar del tenant. |
| Perfil del barbero | Permanece activo/inactivo según su propio flag; sin cuenta ya no aparece self-service. |

## 4. Cambio de identidad

- Un barbero debe pasar por `unlink` + `link` auditados, o por un evento atómico `barber.identity.changed`.
- No se permite reemplazar el `user_id` con un usuario de otro tenant ni con un usuario sin membresía activa.
- Si el usuario anterior tiene sesión abierta, debe perder el alcance self-service en la siguiente request.
- No se permite que el receptor elija un `public_id` ajeno como mecanismo de vinculación.

## 5. Estados e identidad inactiva

| Situación | Resultado self-service | Mecanismo suficiente hoy |
|---|---|---|
| Barbero sin cuenta (`user_id=null`) | Perfil administrable; sin menú; rutas propias 403 | Recalcular `own_barber` por petición |
| Perfil `barbers.is_active=false` | Sin identidad propia; `own_barber=null`; 403 | Recalcular con filtro `is_active=true` (futuro) |
| Usuario sin membresía activa en el tenant | `ResolveTenant` aborta 403; no se cargan permisos ni identidad de barbero | Recalcular contexto por petición |
| Usuario desvinculado de su perfil | Pierde acceso en la siguiente petición; la sesión previa no basta | Recalcular `own_barber` por petición |
| Cuenta de usuario desactivada globalmente | No representable: no hay `users.is_active`, `deleted_at` ni estado equivalente en `users` | Ninguno; requiere P-07 y cambio de esquema/tokens, no se inventa |
| Sesión iniciada antes de una desvinculación | La sesión puede seguir autenticada, pero sin `own_barber` y sin capacidades self-service | Recalcular por petición para denegar |
| Cambio de tenant durante la sesión | El tenant se resuelve desde la ruta; `TenantSession` debe coincidir con membresía activa | Recalcular contexto; si hay binding obsoleto, denegar |
| Revocación inmediata de sesiones/tokens | No existe mecanismo actual para self-service | No implementar; decidir en P-08 |

### 5.1 Qué resuelve el recálculo y qué no

- **Sí se resuelve recalculando por petición**: perfil inactivo, desvinculación, cambio de `user_id`, cambio de tenant, pérdida de membresía activa y manipulación de parámetros. `ResolveTenant` ya recarga membresía/permisos (`ResolveTenant.php:53-80`) y `TenantContext` debe recalcular `own_barber`.
- **No se resuelve sólo recalculando**: eliminación inmediata de una sesión ya abierta, borrado de `TenantSession`, invalidación de cookies/tokens y notificación al navegador. Eso requiere una decisión de revocación real (P-08) y mecanismos que hoy no existen.
- No se asume que el guard `web`, el guard `customer` o el guard `platform` comparten estado: son independientes (`config/auth.php:41-52`).
- No se inventa `users.is_active`, `barbers.status` ni token de barbero.

## 6. Contrato de UI propuesto

- El formulario de barbero existente puede mantener el selector de miembro activo del tenant.
- El formulario self-service **no** debe exponer `user_id`, `tenant_id`, `is_active` ni selector de identidad.
- El espacio del barbero debe mostrar únicamente datos derivados del contexto: nombre visible y vínculos a sus propias consultas.
- Los mensajes de error deben homogeneizarse con los existentes (`BarberRequest.php:83-86`).

## 7. Auditoría esperada

| Evento | Datos mínimos | Datos prohibidos |
|---|---|---|
| `barber.identity.linked` | tenant, actor, `barber.public_id`, usuario destino representado como id interno o referencia segura, resultado | email, teléfono, contraseña, token, payload completo |
| `barber.identity.unlinked` | tenant, actor, `barber.public_id`, resultado | datos personales del usuario previo |
| `barber.identity.changed` | tenant, actor, `barber.public_id`, indicadores `from/to`, resultado | correos o cualquier secreto |

## 8. Fuera de alcance

- Crear cuentas `User` o enviar invitaciones.
- Cambiar roles o permisos.
- Implementar D-13 (suplantación Super Admin).
- Crear `users.is_active`, nueva tabla o migración.
- Ejecutar cualquiera de los pasos anteriores contra la base real.
