# Casos de prueba — tarjeta virtual

Estado: matriz de pruebas documentada para autorización futura. **No se ejecutaron pruebas en este bloque** y no se crearon tokens ni tarjetas.

## 1. Convención

- `Implementado`: existe código y evidencia previa o estáticamente verificable.
- `Propuesto`: debe ejecutarse sólo si el propietario autoriza implementación adicional.
- `Bloqueado`: depende de D-08, D-09, D-15 o D-20 bloque B.
- Toda prueba futura con BD debe usar `DatabaseTransactions`, la BD autorizada `mb_barber_stage2_integration` en `127.0.0.1:3310` y el guard de `tests/TestCase.php:22-72`. No usar `3311`, seeders ni migraciones destructivas.

## 2. Matriz

| ID | Escenario | Resultado esperado | Estado | Evidencia/base |
|---|---|---|---|---|
| CV-01 | Owner emite tarjeta a cliente sin tarjeta | 200 Inertia, `token` con prefijo `mbc_`, una fila | Implementado | `CustomerIdentityModuleTest.php:17-37` |
| CV-02 | Emitir dos veces al mismo cliente | Segunda respuesta `token=null`; una sola tarjeta | Implementado | `LoyaltyCardService.php:20-27`; `unique(tenant_id,customer_id)` |
| CV-03 | BD no contiene token completo | `assertDatabaseMissing('loyalty_cards', ['token_hash' => $token])`; `token_hash` es SHA-256 | Implementado | `CustomerIdentityModuleTest.php:36`, `LoyaltyCardService.php:95-98` |
| CV-04 | `public_id` ajeno intentado desde otro tenant | No resuelve en el tenant actual; 404/403 | Implementado por scope/policy | `BelongsToTenant.php:14-27`, `CustomerPolicy.php:18-31` |
| CV-05 | Cambiar `tenantSlug` con sesión ligada a otro tenant | 403 | Implementado | `ResolveTenant.php:65-77` |
| CV-06 | Staff emite o rota | 200; staff posee `customers.update` | Implementado por catálogo/policy | `PermissionCatalog.php:64-81`, `CustomerPolicy.php:28-31` |
| CV-07 | Barbero intenta rotar | 403; rol barbero no tiene `customers.update` | Implementado por catálogo | `PermissionCatalog.php:85-95` |
| CV-08 | Admin consulta tarjeta | 200 con metadatos, `token=null` | Implementado | `LoyaltyCardController.php:17-27,66-99` |
| CV-09 | Admin rota tarjeta | 200, token nuevo, `rotated_at` actualizado, una sola tarjeta | Implementado | `P1OperationsIntegrationTest.php:389-391` |
| CV-10 | Token anterior tras rotación | No resuelve con `lookup()` | Propuesto | Hash sobrescrito en `LoyaltyCardService.php:58-63` |
| CV-11 | Portal del cliente con tarjeta | Muestra `•••• token_hint`, sin `token` ni QR | Implementado | `Customer/DashboardController.php:87-90`, `Shop.tsx:64-75` |
| CV-12 | Portal con perfil de otro usuario | No muestra tarjeta ajena | Implementado | `Customer/DashboardController.php:56-75` |
| CV-13 | Portal con barbería inactiva o no vinculada | No entra o falla `firstOrFail` | Implementado | `DashboardController.php:53-68` |
| CV-14 | Usuario sin perfil cliente activo | Cierre de sesión customer y redirect | Implementado | `EnsureCustomerAccount.php:24-37` |
| CV-15 | QR generado al emitir/rotar | Contenido es el token; sin URL, ID, PII ni saldo | Implementado | `LoyaltyCard.tsx:21-43` |
| CV-16 | QR en portal del cliente | No se genera; portal no recibe token | Implementado | `Customer/DashboardController.php:87-90` |
| CV-17 | Auditoría de emisión/rotación | Evento `loyalty_card.issued/rotated`, sin token/hash/hint en contexto | Implementado | `LoyaltyCardService.php:38-41,65-68` |
| CV-18 | Contexto de auditoría con clave `token` | Clave eliminada por sanitizador | Implementado | `AuditContextSanitizer.php:45-55` |
| CV-19 | Validar QR con token válido del tenant | Resuelve tarjeta y devuelve identidad mínima | Propuesto | `LoyaltyCardService::lookup()` existe; sin endpoint |
| CV-20 | Validar QR de otro tenant | Respuesta uniforme inválida; sin fallback global | Propuesto | Requiere endpoint con scope |
| CV-21 | Validar token malformado o rotado | Respuesta uniforme; sin exposición de motivo distinto | Propuesto | Requiere request y throttle |
| CV-22 | Validación no crea movimientos | `loyalty_accounts` y `loyalty_ledger_entries` sin cambios | Bloqueado/propuesto | D-08; `lookup()` es de sólo lectura |
| CV-23 | Validación registra auditoría sin secretos | `loyalty_card.validated` con `public_id`, resultado, actor, tenant | Propuesto | No implementado |
| CV-24 | Muchos intentos de validación | Throttle activo y auditoría de bloqueo | Propuesto | No implementado |
| CV-25 | Fusión con una sola tarjeta | Tarjeta queda en destino; origen en `merged_customer_ids` | Implementado | `CustomerMergeService.php:135-163` |
| CV-26 | Fusión con dos tarjetas | Bloqueo; mensaje de decisión pendiente | Implementado | `CustomerMergeService.php:144-148` |
| CV-27 | Canjear puntos o aplicar descuento desde QR | No existe; no se habilita | Bloqueado | D-08/D-09 |
| CV-28 | Borrar/anonimizar tarjeta o logs | No se ejecuta | Bloqueado | D-20 bloque B |
| CV-29 | Programa admin sin `tenant.update` | No puede crear/editar programas | Implementado | `LoyaltyProgramPolicy.php:13-41`, `PermissionCatalog.php:55-61` |
| CV-30 | Super Admin accede a tarjeta tenant | Sin contexto; no hay bypass | Implementado por arquitectura | `bootstrap/app.php:42-68`; D-13 pendiente |
| CV-31 | Instalación sin tabla `loyalty_cards` | Respuesta controlada de no disponible; sin creación automática | Implementado | `LoyaltyCardController.php:22-24,114-123`, `LoyaltyCardService.php:83-88` |
| CV-32 | Token en URL de validación futura | No debe aparecer en query string, logs ni analítica | Propuesto | TV-07; ADR sección 10 |
| CV-33 | Escaneo autorizado con TV-05 | Devuelve resultado, nombre visible autorizado y estado; sin `customer_public_id`, `card_public_id`, PII ni saldo | Propuesto | TV-05; ADR sección 10 |
| CV-34 | Fallo de autenticación/autorización | Fail-closed: 401/403 sin resolver token ni mutar; auditoría `denied` sin secretos | Propuesto | TV-08; `CustomerPolicy.php:18-31` |
| CV-35 | Fallo al registrar auditoría | La validación de lectura continúa; excepción reportada y monitoreada; no se aborta por fail-safe | Propuesto | TV-08; `AuditLogger.php:23-42` |
| CV-36 | Indisponibilidad del servicio | 503 controlado; sin fallback global ni escritura; no inventar validez | Propuesto | TV-08; `LoyaltyCardService.php:83-88` |

## 3. Evidencia previa relevante

- `tests/Feature/Customers/CustomerIdentityModuleTest.php`: emisión opaca, una tarjeta, hash en lugar de token y portal por usuario.
- `tests/Feature/Integration/P1OperationsIntegrationTest.php:369-391`: emisión, no almacenamiento del token y rotación.
- `resources/js/tests/CustomerModule.test.tsx:219-226`: render de QR/token en vista administrativa; la prueba usa un token ficticio `mbc_token`.
- `tests/Feature/LoyaltyProgramMetricsTest.php:121-122`: inserción de hash/pista ficticios para métricas.

No se ejecutaron estas suites durante este bloque porque el alcance es documental y no se autorizaron nuevas escrituras.

## 4. Estado de datos verificado

Consulta de sólo lectura sobre `mb_barber_stage2_integration`:

| Tabla | Filas |
|---|---|
| `loyalty_cards` | 0 |
| `loyalty_accounts` | 0 |
| `loyalty_programs` | 1 |
| `loyalty_ledger_entries` | 0 |
| `audit_logs` con acción `loyalty_card%` | 0 |

No se crearon tokens, tarjetas, cuentas ni movimientos.

## 5. Requisitos para ejecutar CV-19..CV-36

Sólo tras aprobación expresa de TV-01 a TV-09:

1. definir actor y permiso de validación según TV-04 y TV-09;
2. crear request con validación estricta de formato y longitud;
3. prohibir token en query string, logs y auditoría según TV-07;
4. aplicar throttle y respuesta uniforme;
5. devolver sólo resultado, nombre visible autorizado y estado según TV-05;
6. auditar resultado con whitelist y política de fallos de TV-08;
7. demostrar que no se modifiquen saldo, puntos ni ledger;
8. ejecutar con `DatabaseTransactions` sobre la BD autorizada y respaldo previo si el protocolo lo exige.
