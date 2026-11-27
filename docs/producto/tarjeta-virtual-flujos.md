# Flujos de la tarjeta virtual: cliente, personal y administración

Estado: descripción de flujos implementados y propuestos. No se habilitó ningún flujo nuevo en este bloque.

## 1. Flujo de emisión por personal

| Paso | Actor | Acción | Resultado |
|---|---|---|---|
| 1 | Personal con `customers.view` | Abre detalle/cliente y enlace de tarjeta | `LoyaltyCardController::show()` |
| 2 | Servidor | Autoriza `view` sobre `Customer` | 403 si falta permiso o tenant |
| 3 | Servidor | Consulta tarjeta bajo scope de tenant | Metadatos sin token |
| 4 | Personal con `customers.update` | Pulsa «Emitir tarjeta» | `POST .../loyalty-card` |
| 5 | Servidor | Autoriza `update`, verifica tabla y llama `issue()` | Transacción con bloqueo |
| 6 | Servicio | Si no existe tarjeta, genera token/hash/hint e `issued_at` | Fila única por cliente/tenant |
| 7 | Servicio | Registra `loyalty_card.issued` | Auditoría sin token |
| 8 | Cliente navegador | Recibe token una vez y genera QR local | Texto y QR visibles temporalmente |
| 9 | Personal | Entrega el código al cliente | No hay recuperación posterior |

Si ya existe tarjeta, el servidor devuelve `token = null` y mensaje de error de tarjeta activa (`LoyaltyCardController.php:38-44`).

## 2. Flujo de consulta administrativa

`GET /app/{tenantSlug}/customers/{customer}/loyalty-card` devuelve:

- `customer.public_id`, `customer.full_name`;
- `card.public_id`, `token_hint`, `issued_at`, `rotated_at`, `merged_customer_count`;
- `token = null`;
- aviso de que puntos, vencimientos y canjes siguen pendientes.

No devuelve hash, token completo, correo, teléfono, saldo ni programas.

## 3. Flujo de rotación

| Paso | Actor | Acción | Resultado |
|---|---|---|---|
| 1 | Personal con `customers.update` | Confirma «Rotar código» | Modal de confirmación |
| 2 | Cliente navegador | Envía `PATCH .../loyalty-card/rotate` | Solicitud web con CSRF |
| 3 | Servidor | Autoriza `update` sobre `Customer` | 403 si no aplica |
| 4 | Servicio | Bloquea tarjeta y genera token nuevo | Hash/hint/rotated_at reemplazados |
| 5 | Servicio | Registra `loyalty_card.rotated` | Auditoría sin token |
| 6 | Cliente navegador | Muestra token nuevo y QR | Token anterior inválido |

La rotación no crea una segunda tarjeta ni conserva el token anterior.

## 4. Flujo del portal del cliente

| Paso | Actor | Acción | Resultado |
|---|---|---|---|
| 1 | Usuario global | Inicia sesión en `/mi-cuenta/login` | Guard `customer`, separado de `web` y `platform` |
| 2 | Middleware | `customer.auth` y `customer.account` validan sesión y perfil activo | Sin permisos tenant |
| 3 | Cliente | Entra a `/mi-cuenta/tiendas/{tenantSlug}` | Resuelve tenant activo y perfil del usuario |
| 4 | Servidor | Busca tarjeta por `customer_id` y `tenant_id` | Sólo si existe |
| 5 | UI | Muestra `•••• token_hint` y fecha de emisión | Sin QR ni token |

El cliente no puede emitir, consultar el token completo ni rotar desde el portal. Si pierde el código, debe solicitar rotación al personal autorizado.

## 5. Flujo de validación propuesto — no implementado

| Paso | Actor | Acción | Resultado |
|---|---|---|---|
| 1 | Operador autorizado | Escanea QR en el tenant actual | Se obtiene token opaco |
| 2 | Servidor | Valida formato y calcula hash | Sin ID del QR |
| 3 | Servidor | Busca tarjeta por hash dentro del tenant | No fallback global |
| 4 | Servidor | Verifica cliente activo/canónico | Identidad mínima |
| 5 | Servidor | Registra resultado de validación | Sin token ni PII innecesaria |
| 6 | Operador | Confirma identidad en mostrador | Sin puntos, saldo ni descuento |

Este flujo requiere decisión de permiso, endpoint, request, throttle y auditoría. No existe hoy.

## 6. Flujo de fusión de clientes

| Situación | Comportamiento actual |
|---|---|
| Sólo origen tiene tarjeta | La tarjeta se mueve al destino; el origen se agrega a `merged_customer_ids`. |
| Sólo destino tiene tarjeta | El origen se agrega a `merged_customer_ids`; el token no cambia. |
| Ambos tienen tarjeta | Fusión bloqueada; se requiere decisión de consolidación. |
| Ninguno tiene tarjeta | No se crea tarjeta. |
| Distintos tenants o cuentas globales distintas | Fusión bloqueada por las reglas de D-14. |

No se consolidan saldos ni ledgers: D-08 continúa pendiente.

## 7. Flujo de administración de programas

- Owner posee todos los permisos del catálogo interno; Admin posee todos excepto `tenant.update` y `booking_settings.manage` (`app/Support/PermissionCatalog.php:48-61`).
- `LoyaltyProgramPolicy` usa `tenant.update` para listar, crear, ver, editar, activar/desactivar y eliminar programas (`app/Policies/LoyaltyProgramPolicy.php:13-41`).
- Staff y barbero no administran programas.
- La creación de programas no emite tarjetas ni cuentas; no modifica saldos.

## 8. Límites entre tenants

| Intento | Resultado esperado |
|---|---|
| Abrir tarjeta con `public_id` de otro tenant desde URL tenant | El scope global impide encontrar la fila; `findOrFail` produce 404/403. |
| Cambiar `tenantSlug` con sesión ligada a otro tenant | `ResolveTenant` devuelve 403. |
| Emitir tarjeta para cliente de otro tenant | Bloqueo por scope/policy y FK compuesta. |
| Portal con perfil de otro usuario | `DashboardController` filtra por `user_id` del guard `customer` y tenant activo. |
| Token de otra barbería en futura validación | No debe resolver; búsqueda bajo tenant actual. |
| Super Admin sin contexto tenant | No aplica: no hay bypass ni capacidades implícitas. |

## 9. Fuera de alcance

No se resolvieron ni implementaron:

- puntos, visitas, vencimientos, saldos, reversos y canjes (D-08);
- promociones y cupones (D-09);
- cuenta global definitiva y movimiento de datos entre barberías (D-15);
- retención, anonimización, exportación ni borrado (D-20 bloque B);
- autogestión de tarjeta por el cliente;
- pagos, cobros, descuentos ni Etapa 3.3.
