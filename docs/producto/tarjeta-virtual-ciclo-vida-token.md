# Ciclo de vida del token de la tarjeta virtual

Estado: documentación arquitectónica; no se emitieron tokens ni se modificó código.

## 1. Principio

El token es una credencial opaca de identificación de tarjeta. No es una credencial de saldo, puntos, canje, descuento ni pago. Su valor completo existe sólo en el momento de emisión o rotación; la BD conserva `token_hash` y `token_hint`.

Referencia: `app/Services/Loyalty/LoyaltyCardService.php:29-36,48-70,74-103`.

## 2. Formato actual

| Elemento | Valor |
|---|---|
| Prefijo | `mbc_` |
| Cuerpo | 48 caracteres aleatorios generados por `Str::random(48)` |
| Longitud total | 52 caracteres |
| Persistencia | `sha256(token)` en `loyalty_cards.token_hash`, `char(64)`, único |
| Pista | últimos 4 caracteres en `token_hint`, `varchar(8)` |
| Recuperación | No existe; sólo rotación |

El formato debe tratarse como opaco. Los consumidores no deben parsearlo para derivar tenant, cliente, programa, saldo ni antigüedad.

## 3. Estados

| Estado | Condición | Datos presentes | Acción permitida |
|---|---|---|---|
| Inexistente | No hay fila para `(tenant_id, customer_id)` | Ninguno | Emitir tarjeta |
| Emitida | `issued_at` presente, `rotated_at = null` | hash, hint, `public_id` | Consultar metadatos; mostrar hint; rotar |
| Rotada | `rotated_at` presente | hash y hint nuevos | Consultar metadatos; volver a rotar |
| Fusionada | `merged_customer_ids` contiene perfiles origen | tarjeta canónica movida al destino | Conservar trazabilidad; sin saldos |
| No recuperable | Token olvidado por el cliente | hash y hint solamente | Rotación administrativa |
| Inválida | Token anterior tras rotación | ya no coincide con `token_hash` | Denegar validación futura |

No existen columnas `expires_at`, `revoked_at`, `status`, `last_used_at` ni historial de tokens. No se deben asumir.

## 4. Transiciones

### 4.1 Emisión

1. Usuario `web` autenticado con membresía activa en el tenant de la ruta.
2. `LoyaltyCardController::store()` autoriza `update` sobre `Customer` (`app/Http/Controllers/App/LoyaltyCardController.php:29-45`).
3. `LoyaltyCardService::issue()` abre transacción y bloquea la fila por `customer_id` dentro del scope de tenant.
4. Si ya existe tarjeta, devuelve `token = null`; no crea duplicado.
5. Si no existe, crea hash, hint y `issued_at`, y registra `loyalty_card.issued`.
6. La respuesta Inertia contiene el token completo una sola vez; el navegador genera el QR localmente.

### 4.2 Consulta

`LoyaltyCardController::show()` autoriza `view` sobre `Customer` y devuelve `public_id`, `token_hint`, `issued_at`, `rotated_at` y cantidad de perfiles fusionados. Nunca devuelve token ni hash (`LoyaltyCardController.php:17-27,66-99`).

El portal del cliente (`guard customer`) devuelve sólo `token_hint` y `issued_at` cuando el perfil pertenece al usuario autenticado y al tenant seleccionado (`Customer/DashboardController.php:53-92`).

### 4.3 Rotación

1. Usuario con `customers.update` envía `PATCH .../loyalty-card/rotate`.
2. El servicio bloquea la tarjeta, genera un token nuevo y sobrescribe hash, hint y `rotated_at`.
3. Registra `loyalty_card.rotated`.
4. Devuelve el token nuevo una sola vez.
5. El token anterior deja de resolver porque su hash ya no está almacenado.

No hay periodo de gracia, lista negra ni conservación del token anterior. No se debe prometer recuperación ni validez simultánea.

### 4.4 Validación futura

`lookup(string $token)` calcula el hash y busca la tarjeta con el scope del tenant actual. Hoy no existe ruta ni política que lo invoque. Si se habilita, debe ser operación de lectura: resolver la tarjeta, confirmar perfil activo del cliente y devolver la identidad mínima necesaria en mostrador. No debe crear movimientos de puntos, visitas, saldo, canje ni descuento.

### 4.5 Fusión de clientes

`CustomerMergeService` conserva una sola tarjeta, la traslada al perfil destino y agrega el perfil origen a `merged_customer_ids`. Si ambos perfiles tienen tarjeta, bloquea la fusión con mensaje de decisión pendiente (`app/Services/Customers/CustomerMergeService.php:135-163`). El token no cambia por la fusión, pero la identidad canónica consultada sí puede cambiar.

## 5. Seguridad del ciclo

| Riesgo | Control actual | Control recomendado |
|---|---|---|
| Fuga de token en BD | Sólo hash y pista | Mantener; no crear columna de token. |
| Fuga en logs | Sanitizador excluye claves con `token`; eventos usan `public_id` | No pasar token en contexto, URL, mensajes ni métricas. |
| Reutilización | Token estático hasta rotación | Corregir etiqueta «de un solo uso»; decidir si se requiere uso único real. |
| Fuerza bruta | Token de alta entropía | Si se crea endpoint, agregar throttle por sesión/IP y auditoría de fallos. |
| Carrera de rotación | `lockForUpdate()` y transacción | Mantener serialización por tarjeta. |
| Doble emisión | `unique(tenant_id, customer_id)` y bloqueo | Mantener; respuesta `token=null` si ya existe. |
| Salto de tenant | `BelongsToTenant` y `TenantContext` | Toda validación futura debe ejecutarse dentro del tenant resuelto por ruta. |
| Pérdida del token | No recuperable | Instruir rotación; no inventar recuperación. |

## 6. Eventos de auditoría

| Evento | Estado | Contexto permitido |
|---|---|---|
| `loyalty_card.issued` | Implementado | `card.public_id`, `customer.public_id`, resultado, tenant y actor. |
| `loyalty_card.rotated` | Implementado | `card.public_id`, `customer.public_id`, resultado, tenant y actor. |
| `loyalty_card.validated` | Propuesto, no implementado | `card.public_id`, `customer.public_id`, resultado, tenant y actor; nunca token/hash/hint. |
| `loyalty_card.lookup.failed` | Propuesto, no implementado | motivo uniforme y resultado; nunca token enviado. |

`AuditLogger` sanea recursivamente y omite claves sensibles (`app/Support/AuditContextSanitizer.php:45-55`). No se debe registrar el QR como imagen, data URL ni texto.

## 7. Decisiones que no se toman aquí

- Vigencia, vencimiento, redondeo, reversos y consumo FIFO: D-08.
- Promociones, cupones y canjes: D-09.
- Cuenta global multi-tenant y portal autorizado: D-15.
- Retención, anonimización, exportación y borrado: D-20 bloque B.
- Uso único real del QR, expiración del token, historial de rotaciones y autogestión por el cliente: requieren decisión nueva.

## 8. Evidencia de no implementación

En este bloque no se crearon tarjetas ni tokens. La consulta de sólo lectura a `mb_barber_stage2_integration` devolvió `loyalty_cards=0`, `loyalty_accounts=0`, `loyalty_ledger_entries=0` y `audit_logs` de tarjeta `=0`. No se ejecutaron pruebas modificadoras ni se cambió esquema o configuración.
