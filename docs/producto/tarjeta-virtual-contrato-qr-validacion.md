# Contrato QR y validación de la tarjeta virtual

Estado: contrato propuesto y evidencia del estado actual. No se creó endpoint ni se implementó validación.

## 1. Contenido del QR

El QR generado hoy codifica directamente el token opaco devuelto por emisión o rotación:

- implementación: `QRCode.toDataURL(token, ...)` en `resources/js/pages/App/Customers/LoyaltyCard.tsx:21-43`;
- valor: `mbc_` + 48 caracteres aleatorios;
- destino: imagen generada en el navegador, sin viajar al servidor durante la renderización.

### Contrato v1 recomendado

| Regla | Valor |
|---|---|
| Forma | Cadena opaca con prefijo `mbc_` |
| Longitud máxima | 52 caracteres |
| Codificación | Texto UTF-8/ASCII sin espacios ni salto de línea |
| Prohibido | URL, `customer_id`, `tenant_id`, `user_id`, `public_id`, correo, teléfono, nombre, saldo, puntos, programas, descuentos, slug, firma legible |
| Fuente | Debe salir sólo de `issue()` o `rotate()` |
| Persistencia | Nunca el QR ni el token en texto plano |

El QR identifica una tarjeta dentro de una barbería; no representa una cuenta de cliente global ni un beneficio comercial.

## 2. Validación propuesta

### 2.1 Actor

La validación futura debe ejecutarse en el carril `web`, con sesión autenticada y tenant resuelto por `app/{tenantSlug}`. `ResolveTenant` ya exige membresía activa y binding de sesión coherente (`app/Http/Middleware/ResolveTenant.php:46-81`).

El permiso para validar no está decidido. La matriz de permisos propone un permiso dedicado y no lo registra en este bloque.

### 2.2 Algoritmo

1. Recibir el token leído del QR, sin reenviarlo en la URL.
2. Validar forma y longitud; rechazar de forma uniforme si no cumple.
3. Calcular `sha256(token)` con `LoyaltyCardService::hash()`.
4. Buscar por `token_hash` con `LoyaltyCardService::lookup()` bajo el scope del tenant actual.
5. Confirmar que el cliente asociado sigue activo y pertenece al tenant actual.
6. Resolver el perfil canónico si el cliente fue fusionado, sin mezclar tenants.
7. Devolver la identidad mínima necesaria en mostrador: `customer.public_id`, nombre visible para confirmación y estado de tarjeta.
8. Registrar `loyalty_card.validated` o un resultado de fallo uniforme, sin token, hash ni hint.
9. No mutar puntos, visitas, saldo, programa, cita, venta ni descuento.

`LoyaltyCardService::lookup()` ya calcula hash y filtra por `token_hash` (`app/Services/Loyalty/LoyaltyCardService.php:74-81`), pero no hay ruta, request, policy ni auditoría de validación.

### 2.3 Salida mínima propuesta

```text
customer_public_id
display_name
card_public_id
status: active
```

No incluir:

- token, hash, hint ni QR;
- correo, teléfono, notas, dirección;
- `users.id`, `tenant_id` ni IDs internos;
- saldo, puntos, visitas, vencimientos, nivel, programa;
- permisos, roles, membresía ni historial.

La salida debe considerarse dato operativo de identificación, no autorización para operaciones comerciales.

## 3. Errores y abuso

| Situación | Respuesta propuesta | Registro |
|---|---|---|
| Token malformado | Error uniforme, sin exponer motivo distinto | Resultado `invalid` sin token |
| Token de otro tenant | Error uniforme | Resultado `invalid` bajo tenant actual |
| Token rotado | Error uniforme | Resultado `invalid`; no registrar token anterior |
| Cliente inactivo o fusionado sin perfil canónico válido | Error uniforme | Resultado `blocked` con `customer.public_id` si es seguro |
| Repetición del mismo token | Permitida como lectura mientras no se decida uso único | Auditar cada validación propuesta |
| Muchos intentos | Throttle pendiente de decisión | Registrar intentos sin token ni IP en payload público |

No se debe devolver mensajes diferenciados que permitan enumerar tokens válidos, clientes o tenants.

## 4. Riesgos específicos del QR

| Riesgo | Control |
|---|---|
| QR con PII o beneficios | Contrato v1: token opaco solamente. |
| Token en URL, log, analítica o historial | Enviar en cuerpo POST cifrado si se implementa; nunca query string. |
| Captura de pantalla o copia del token | Umbral visual de «código confidencial»; rotación inmediata ante exposición. |
| Reutilización indefinida | No llamar «de un solo uso»; decidir expiración/uso único si aplica. |
| Escaneo desde otro tenant | Resolución por hash dentro del tenant actual; fallback ninguno. |
| Validación interpretada como canje | Separación estricta: la validación sólo identifica. |
| Auditoría con secreto | Sanitizador y whitelist de contexto; prohibir data URL del QR. |

## 5. Estado real

| Elemento | Estado |
|---|---|
| Generación de QR con token | Implementada en frontend. |
| Texto del token visible al emitir/rotar | Implementado. |
| Portal del cliente con QR | No implementado; sólo muestra `•••• token_hint`. |
| Endpoint de validación | No implementado. |
| Request con validación de formato | No implementada. |
| Throttle de validación | No implementado. |
| Auditoría de validación | No implementada. |
| Canje/descuento desde QR | No implementado y bloqueado por D-08/D-09. |

## 6. Criterios de aceptación futuros

Si el propietario autoriza implementar la validación, las pruebas deberán demostrar:

1. token válido del tenant resuelve a la tarjeta correcta;
2. token válido de otro tenant no resuelve;
3. token anterior a rotación no resuelve;
4. token malformado no consulta la BD ni revela detalle;
5. la respuesta no contiene token, hash, hint, correo, teléfono ni saldo;
6. la auditoría registra actor, tenant, tarjeta, cliente y resultado sin secretos;
7. la validación no crea ni modifica `loyalty_accounts` ni `loyalty_ledger_entries`;
8. los intentos repetidos quedan limitados según la decisión aprobada.

Ninguno de esos criterios implica que la funcionalidad ya exista.
