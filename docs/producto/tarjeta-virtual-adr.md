# ADR — Tarjeta virtual de lealtad: token opaco, QR y validación

- Estado: arquitectura documental recomendada; matriz definitiva TV-01 a TV-09 pendiente de aprobación; no se implementó ni modificó funcionalidad.
- Fecha: 2026-11-27; revisión definitiva de la matriz TV: 2026-11-27.
- Alcance: modelo de tarjeta, ciclo de vida del token, contrato QR, validación de identidad, permisos y aislamiento multi-tenant.
- Decisión gobernante: D-07 «Tarjeta de lealtad única» (`docs/fase-0.6.2/02-decisiones-aprobadas.md:334-399`), no confundir con el D-07 del expediente S0 de auditoría central.

## 1. Contexto

D-07 aprobó una tarjeta virtual por cliente y barbería, con cuentas independientes por programa, QR opaco, token sin identificadores internos y ledger inmutable (`docs/fase-0.6.2/02-decisiones-aprobadas.md:341-369`). No requiere nueva aprobación y no se reabre en este documento.

El código ya contiene una implementación estructural:

- `loyalty_cards` con `unique(tenant_id, customer_id)`, `token_hash` único y `token_hint` (`database/migrations/2026_11_26_000011_create_loyalty_structure.php:26-45`).
- `LoyaltyCard`, `LoyaltyAccount` y `LoyaltyLedgerEntry` con `BelongsToTenant` y `HasPublicId` (`app/Models/LoyaltyCard.php:13-35`, `app/Models/LoyaltyAccount.php:13-31`, `app/Models/LoyaltyLedgerEntry.php:23-47`).
- `LoyaltyCardService::issue()` y `rotate()` generan `mbc_` + 48 caracteres aleatorios, guardan sólo `sha256(token)` y los últimos 4 caracteres como pista (`app/Services/Loyalty/LoyaltyCardService.php:29-36,58-63,90-103`).
- `lookup()` compara el hash del token y depende del scope de tenant (`LoyaltyCardService.php:74-81`), pero hoy no tiene consumidor HTTP.
- El QR se genera en el navegador con el token completo como contenido (`resources/js/pages/App/Customers/LoyaltyCard.tsx:21-43`).
- El portal del cliente expone `token_hint`, fecha de emisión y aviso de reglas pendientes; no expone QR ni token (`app/Http/Controllers/Customer/DashboardController.php:53-92`, `resources/js/pages/Customer/Shop.tsx:53-81`).
- La auditoría actual registra `loyalty_card.issued` y `loyalty_card.rotated` con `public_id`, sin token (`LoyaltyCardService.php:38-41,65-68`).

La verificación en BD de sólo lectura sobre `mb_barber_stage2_integration` confirmó las columnas reales y estos conteos: `loyalty_cards=0`, `loyalty_accounts=0`, `loyalty_programs=1`, `loyalty_ledger_entries=0`, `audit_logs` de tarjeta `=0`. No se crearon tokens ni datos de prueba.

## 2. Decisión recomendada

**Conservar una tarjeta por `(tenant_id, customer_id)` con un token opaco cuya única representación persistente es su hash.** El QR debe transportar exclusivamente ese token, sin URL, IDs internos, slug de tenant, PII, saldo, puntos ni reglas comerciales.

La identidad operativa que produce un QR válido debe resolverse siempre por hash dentro del tenant actual. El QR identifica; **no autoriza** puntos, visitas, canjes, descuentos, pagos ni cambios de saldo.

### Reglas invariantes

1. Una tarjeta por cliente y tenant; nunca una tarjeta global por persona.
2. Una cuenta por `(card_id, program_id)`; los saldos no se mezclan entre programas ni tenants.
3. El token se muestra una sola vez al emitir o rotar; no se guarda en texto plano ni se puede recuperar desde la BD.
4. `token_hint` es sólo una pista visual de los últimos 4 caracteres; no sustituye al token ni prueba identidad.
5. Rotar sobrescribe hash y pista: el token anterior deja de resolver de inmediato.
6. El contenido QR es opaco y estable hasta la rotación; no es un código de un solo uso salvo decisión futura.
7. La validación propuesta es de sólo lectura y auditada; toda mutación comercial requiere decisiones y autorizaciones separadas.
8. Super Admin no participa: no hay contexto tenant y no se otorgan bypasses implícitos.
9. D-08, D-09, D-15 y D-20 bloque B no se dan por resueltos por este diseño.

## 3. Alternativas evaluadas

| Alternativa | Resultado | Razón |
|---|---|---|
| Tarjeta global por `users.id` | Descartada | Rompe D-07 y el aislamiento por tenant. |
| Varias tarjetas por programa | Descartada | D-07 eligió una tarjeta y varias cuentas por programa. |
| QR con `customer_id`, `tenant_id` o `public_id` | Descartada | Expone identificadores internos y habilita enumeración/IDOR. |
| QR con URL pública de validación | Descartada | Filtra token en historial, logs, proxies y analítica; además no existe endpoint. |
| Guardar token en texto plano | Descartada | Robo de BD implicaría suplantación directa. |
| Validar con `customers.view` genérico sin decisión | No recomendado | Aunque hoy existe, habilita directorio amplio y no define auditable de validación. |
| Emitir/rotar desde portal del cliente | Bloqueado | No existe autogestión aprobada; hoy sólo personal con `customers.update`. |
| Autorizar canjes desde el QR | Bloqueado | D-08/D-09 pendientes; el QR no es credencial de saldo ni descuento. |

## 4. Modelo y relaciones

| Entidad | Cardinalidad | Función |
|---|---|---|
| `Customer` | 1 por `(tenant_id, user_id)` cuando está vinculado | Perfil operativo del cliente dentro de una barbería. |
| `LoyaltyCard` | 1 por `(tenant_id, customer_id)` | Identidad de lealtad; guarda hash y pista. |
| `LoyaltyProgram` | N por tenant | Catálogo administrativo de programas. |
| `LoyaltyAccount` | 1 por `(card_id, program_id)` | Aísla saldos y reglas por programa. |
| `LoyaltyLedgerEntry` | N por cuenta | Ledger append-only; hoy sin movimientos generados. |

`CustomerMergeService::preserveCardTraceability()` mueve la tarjeta al perfil canónico y agrega el origen a `merged_customer_ids`, pero bloquea la fusión si ambos perfiles ya tienen tarjeta (`app/Services/Customers/CustomerMergeService.php:135-163`). No consolida saldos porque D-08 sigue pendiente.

## 5. Estado actual versus arquitectura objetivo

| Capacidad | Hoy | Objetivo documental |
|---|---|---|
| Emisión | Implementada por personal con `customers.update` | Mantener; token mostrado una sola vez. |
| Rotación | Implementada por personal con `customers.update` | Mantener; invalidación inmediata del token anterior. |
| QR | Generado en cliente con token completo | Mantener contenido opaco; prohibir URL/PII/IDs. |
| Portal del cliente | Muestra `•••• hint` y fecha | Mantener sin QR ni token recuperable. |
| Validación por escaneo | `lookup()` existe, sin endpoint ni auditoría | Proponer flujo read-only, auditable y con límite de intentos; no implementar aún. |
| Puntos/saldos/canjes | Tablas variables, sin operación | Bloqueado por D-08/D-09. |
| Cuenta global de cliente | Perfiles por tenant con `users` común | D-15 sigue pendiente; no declarar cuenta global aprobada. |
| Retención/borrado | Sin ejecución | D-20 bloque B pendiente; no borrar ni anonimizar. |

## 6. Auditoría

Los eventos actuales son `loyalty_card.issued` y `loyalty_card.rotated`, con `module='loyalty'`, tenant del contexto, actor `web`, `auditable` de tipo `LoyaltyCard` y contexto con `public_id` de tarjeta y `customer_public_id`. El saneamiento excluye claves que contengan `password`, `token`, `secret`, `credential`, `authorization`, `cookie`, `session` o `remember` (`app/Support/AuditContextSanitizer.php:45-55`). Como `token_hash` contiene `token`, queda excluido; `hint` y `hash` sueltos no son excluidos por nombre, por lo que cualquier whitelist futura debe prohibirlos explícitamente.

Se propone, sólo como diseño, `loyalty_card.validated` y un resultado de fallo de validación con:

- permitido: `tenant_id`, `user_id` actor, `action`, `result`, `auditable_type`, `auditable_id`, `card.public_id`, `customer_public_id` cuando sea seguro, y motivo uniforme de fallo;
- prohibido: token, hash, hint, email, teléfono, saldo, puntos, URL con token y cuerpo del QR;
- respuesta de escaneo: resultado de validación, nombre visible del cliente únicamente si está autorizado y estado de tarjeta; sin `customer_public_id`, `card_public_id` ni otros identificadores salvo decisión funcional demostrable (TV-05).

Comportamiento seguro por tipo de fallo:

| Escenario | Comportamiento recomendado |
|---|---|
| Fallo de autenticación/autorización | Fail-closed: denegar antes de resolver el token, sin búsqueda ni mutación; intentar auditoría `denied` sin secretos. |
| Fallo de validación del token | Respuesta uniforme e indistinta; no revelar si el token existe, pertenece a otro tenant o fue rotado; auditar resultado sin token. |
| Fallo al registrar auditoría | Política de disponibilidad separada: `AuditLogger` captura y reporta la excepción sin abortar (`AuditLogger.php:23-42`); mantener fail-safe para lectura, con monitoreo; cualquier fail-closed para operaciones mutantes requiere decisión explícita. |
| Indisponibilidad del servicio | Respuesta controlada, sin fallback global ni escritura; auditar el intento si es posible; no inventar validez. |

Estos escenarios son propuestas TV-08; no cambian el comportamiento actual ni aprueban fail-closed de auditoría.

## 7. Consecuencias

Positivas:

- No requiere migración, cambio de esquema ni nuevos permisos para el estado actual.
- Reutiliza RBAC, `TenantContext`, policies, `BelongsToTenant` y `AuditLogger`.
- Reduce el impacto de fuga de BD: el hash no permite reconstruir el token por sí solo.
- Compatible con D-07 y con la separación de programas/cuentas.

Deuda y riesgos:

- La UI llama «código de un solo uso visual» a un token reutilizable hasta rotación (`LoyaltyCard.tsx:124`); cualquier corrección del texto depende de TV-03.
- No hay expiración, historial de tokens, revocación individual ni contador de intentos.
- No hay endpoint de validación; `lookup()` no está cubierto por una política ni por auditoría de uso.
- No existe recuperación del token: la pérdida se resuelve con rotación administrativa.
- `customers.update` es amplio: owner, admin y staff lo poseen; barbero no. Usarlo para rotar no habilita puntos, pero concede edición de cliente.
- Cualquier futuro canje o descuento debe esperar D-08/D-09.

## 8. Cumplimiento de las preguntas de diseño

1. Identidad: tarjeta por cliente y tenant, no por cuenta global.
2. QR: token opaco; sin IDs, PII, saldo ni URL.
3. Persistencia: hash único y pista corta; nunca token completo.
4. Validación: resolución por hash en el tenant actual, sin mutación comercial.
5. Rotación: reemplazo inmediato; sin recuperación ni periodo de gracia.
6. Permisos: `customers.view` para consulta administrativa; `customers.update` para emitir/rotar (owner, admin y staff); barbero sólo `customers.view`; `customer` guard para portal; `loyalty_cards.validate` es propuesta TV-09, no existe.
7. Auditoría: eventos de emisión/rotación ya existen; validación propuesta sin secretos y con fail-safe actual para escritura de auditoría.
8. Gobernanza: D-07 vigente; D-08/D-09/D-15/D-20 bloque B, P-02 y P-12 no resueltos por este ADR.

## 9. Documentación relacionada

- `docs/fase-0.6.2/02-decisiones-aprobadas.md:334-399`
- `docs/producto/estado-modulo-clientes.md`
- `tarjeta-virtual-ciclo-vida-token.md`
- `tarjeta-virtual-contrato-qr-validacion.md`
- `tarjeta-virtual-flujos.md`
- `tarjeta-virtual-matriz-permisos.md`
- `tarjeta-virtual-amenazas-controles.md`
- `tarjeta-virtual-casos-prueba.md`
- `tarjeta-virtual-resumen-ejecutivo.md`

## 10. Matriz definitiva TV-01 a TV-09

Esta matriz cierra la revisión técnica. Ninguna decisión está aprobada. La hoja de respuesta del propietario está en `tarjeta-virtual-resumen-ejecutivo.md`.

| ID | Pregunta que debe responder el propietario | Alternativas excluyentes | Recomendación técnica | Consecuencia funcional | Impacto en seguridad | Cambios de código/esquema/permisos | Dependencias | Estado |
|---|---|---|---|---|---|---|---|---|
| TV-01 | ¿Qué persistencia del token se aprueba? | A. `sha256(token)` + `token_hint`, sin recuperación. B. HMAC con secreto gestionado. C. Cifrado reversible. | A | Emisión y rotación únicas; pérdida se resuelve rotando. | A limita el impacto de robo de BD; B mejora resistencia offline; C amplía riesgo y superficie de claves. | A: sin cambios. B: servicio y gestión de clave; sin migración. C: cambio de servicio y probablemente de columna. | D-07; D-20 para retención. | Pendiente de aprobación. |
| TV-02 | ¿Cuándo y por qué canal se entrega el QR al cliente? | A. Entrega presencial al emitir/rotar en vista administrativa. B. Portal persistente. C. Endpoint temporal autenticado. | A | El personal entrega el QR; no hay autoservicio. | Menos copias y menos superficie; B/C aumentan exposición. | A: sin cambios. B/C: UI, ruta/endpoint y autorización adicional. | D-15 para B/C; D-20. | Pendiente de aprobación. |
| TV-03 | ¿El QR es estable o una credencial temporal? | A. Token estable hasta rotación. B. Credencial con TTL. C. Uso único con historial. | A | Token reutilizable; debe corregirse la etiqueta «un solo uso». | A depende de rotación; B/C reducen ventana pero requieren más estado y evidencia. | A: cambio de texto de UI tras aprobación. B/C: formato, esquema o proceso nuevo. | D-20 para B/C; D-08/D-09 no aplican. | Pendiente de aprobación. |
| TV-04 | ¿Se habilita la validación por personal? | A. No habilitar. B. Validación de sólo lectura con permiso dedicado. C. Reutilizar `customers.view`. D. Validación con puntos/descuentos/canjes. | B | El escaneo identifica; no muta saldo ni beneficio. | B limita superficie; C es demasiado amplio; D está bloqueado. | B: ruta, request, policy/ability, auditoría y permiso propuesto. D: decisiones comerciales. | TV-05, TV-07, TV-08, TV-09; P-02/P-12 si se quiere barbero. | Pendiente de aprobación. |
| TV-05 | ¿Qué información mínima devuelve el escaneo? | A. Resultado, nombre visible si está autorizado y estado. B. A + `customer_public_id`/`card_public_id`. C. Sólo válido/no válido. D. A + PII, saldo o puntos. | A | El operador confirma identidad sin identificadores innecesarios. | Reduce enumeración, PII y uso como autorización comercial. | Sin esquema; cambia el contrato de respuesta. | TV-04; D-08/D-09 para D; D-15/D-20 para PII. | Pendiente de aprobación. |
| TV-06 | ¿Cómo se revoca, regenera y recupera el token? | A. Rotación administrativa inmediata, sin gracia ni recuperación. B. Self-service del cliente. C. Lista negra, historial o gracia. D. Sin rotación. | A | El token anterior deja de resolver al rotar. | A evita recuperación secreta; C aumenta estado a proteger. | A: sin cambios. B: endpoint y guard customer. C: esquema y proceso. | D-15 para B; D-20 para C; P-02/P-12 para barbero. | Pendiente de aprobación. |
| TV-07 | ¿Qué controles contra filtración y reutilización se aprueban? | A. TLS + token opaco + nunca URL/query + sin secretos en logs + autorización por tenant + rate limiting + respuestas uniformes + rotación. B. A + cifrado adicional del cuerpo POST como requisito independiente. C. Sólo ofuscación visual. | A | Tránsito cubierto por HTTPS/TLS; almacenamiento por hash; uso controlado por permisos, throttle y rotación. | Controla las tres capas sin duplicar TLS. | A: request, ruta, throttle y reglas de logging; sin esquema. B: redefine transporte sin beneficio claro. C: insuficiente. | TV-03, TV-04, TV-08, TV-09; D-20 para logs. | Pendiente de aprobación. |
| TV-08 | ¿Cuál es la política ante fallos de autorización, validación, auditoría e indisponibilidad? | A. Autorización fail-closed; validación uniforme; auditoría fail-safe con reporte/monitoreo; indisponibilidad controlada. B. Todo fail-closed. C. Fail-open de autorización o validación. D. No auditar escaneos. | A | Distingue denegar, no resolver, no abortar por auditoría y no inventar disponibilidad. | Mantiene denegación segura y evidencia sin secretos; evita confundir fail-closed con disponibilidad. | A: manejo de errores, whitelist de contexto y alertas; sin esquema. | TV-04, TV-05, D-20; D-07 S0 sólo si se decidiera fail-closed de auditoría central. | Pendiente de aprobación. |
| TV-09 | ¿Cómo se autoriza por rol? | A. Roles reales: owner/admin/staff emiten y rotan con `customers.update`; barber sólo `customers.view`; validación con `loyalty_cards.validate` propuesto para owner/admin/staff; super admin sin contexto. B. Reutilizar `customers.view` para validar. C. Crear `loyalty_cards.manage` para emitir/rotar. D. Habilitar barbero own-scope. | A | Respeta RBAC vigente; no inventa roles; admin no administra programas por no tener `tenant.update`. | Evita permisos amplios y bypasses; la validación sigue siendo operación separada. | A: no cambia roles; crea `loyalty_cards.validate` sólo si se aprueba. D: requiere P-02/P-12. | P-02, P-12, D-15, D-20. | Pendiente de aprobación. |

Roles tenant reales: `owner`, `admin`, `staff` y `barber` (`PermissionCatalog.php:49-95`, `TenantProvisioner.php:188-207`). `super_admin` existe sólo en el carril `platform`; el cliente del portal no es un rol tenant. `customers.update` está presente en owner, admin y staff; barbero no lo posee. `loyalty_cards.validate` y cualquier otro `loyalty_cards.*` son propuestas, no permisos existentes.

La sección 2.3 de `tarjeta-virtual-contrato-qr-validacion.md` queda supeditada a TV-05: no devolver `customer_public_id` salvo decisión funcional expresa. La mención a «cuerpo POST cifrado» de ese documento queda supeditada a TV-07: HTTPS/TLS cubre el transporte y no se exige cifrado adicional como requisito independiente.

Este bloque no implementó rutas, controladores, policies, migraciones, permisos, cuentas, tarjetas ni tokens.
