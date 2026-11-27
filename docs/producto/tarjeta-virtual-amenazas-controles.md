# Matriz de amenazas y controles — tarjeta virtual

Estado: análisis documental del estado real. No se implementaron controles nuevos.

## 1. Activos

| Activo | Descripción |
|---|---|
| Token `mbc_...` | Credencial opaca de identificación de tarjeta. |
| `token_hash` | Representación persistente; permite comparar sin guardar el secreto. |
| `token_hint` | Últimos 4 caracteres visibles; ayuda al cliente, no autentica. |
| QR | Transportador visual del token al emitir o rotar. |
| `LoyaltyCard` | Registro tenant-scoped con unicidad por cliente. |
| `LoyaltyAccount`/`LoyaltyLedgerEntry` | Saldos y movimientos por programa; hoy sin operación. |
| Portal `customer` | Superficie de lectura del cliente por tenant. |
| `AuditLog` | Evidencia de emisión y rotación. |
| `TenantContext`/`BelongsToTenant` | Aislamiento runtime y de consultas. |

## 2. Matriz

| ID | Amenaza | Vector | Control actual | Control propuesto | Riesgo residual |
|---|---|---|---|---|---|
| T-V01 | Salto de tenant al resolver QR | Cambiar `tenantSlug` o token ajeno | `BelongsToTenant`, `ResolveTenant`, hash único | Validación futura siempre bajo tenant de la ruta; sin fallback global | Bajo si se mantiene scope |
| T-V02 | Robo de BD para suplantar clientes | Leer `loyalty_cards` | Sólo hash SHA-256 y pista de 4 caracteres | Mantener; evaluar HMAC sólo con decisión separada | Bajo/Medio |
| T-V03 | Token en logs o respuestas | Pasarlo en contexto, URL o mensaje | Sanitizador excluye claves con `token`; eventos usan `public_id` | Nunca registrar QR, data URL ni token; prohibir query string | Bajo si se cumple |
| T-V04 | Exposición en página administrativa | Inertia devuelve token después de recargar | `show()` y portal devuelven `token=null` o hint | Mantener; limpiar estado del navegador tras copiar | Bajo |
| T-V05 | Copia/screenshot del QR | Captura durante emisión o rotación | No existe control técnico posterior | Rotación inmediata; etiqueta de confidencialidad | Medio |
| T-V06 | Falsa semántica de un solo uso | UI dice «código de un solo uso» pero es reutilizable | Texto actual en `LoyaltyCard.tsx:124` | Corregir lenguaje o decidir uso único real | Medio |
| T-V07 | Fuerza bruta en validación futura | Probar tokens contra endpoint | No hay endpoint; token de alta entropía | Throttle por sesión/IP, auditoría de fallos, respuesta uniforme | Medio si se implementa sin control |
| T-V08 | Doble emisión por concurrencia | Dos POST simultáneas | `unique(tenant_id,customer_id)`, `lockForUpdate()` y transacción | Mantener; `token=null` en segunda operación | Bajo |
| T-V09 | Carrera de rotación | Dos rotaciones simultáneas | Bloqueo de fila y transacción | Mantener orden y bloqueo por tarjeta | Bajo |
| T-V10 | IDOR con `public_id` de cliente | Sustituir identificador en ruta | `CustomerPolicy` con tenant actual; scope global | Mantener; nunca confiar en parámetros del navegador | Bajo |
| T-V11 | Cliente emission/rotación propia | Llamar rutas administrativas con guard `customer` | Rutas bajo `auth` + `tenant`; portal sin esas acciones | No crear rutas customer de emisión/rotación sin decisión | Bajo |
| T-V12 | Confusión de autoridad | Usar `customers.view` para validar o canjear | Permisos actuales separados; no hay endpoint | Permiso dedicado pendiente; QR no modifica negocio | Medio |
| T-V13 | QR con PII o saldo | Insertar datos en contenido QR | Contrato actual codifica token; no hay saldo operativo | Validar longitud/formato y prohibir campos extra | Bajo si se mantiene contrato |
| T-V14 | Auditoría insuficiente | Emitir/rotar sin evidencia | `loyalty_card.issued/rotated` con `public_id` y sanitización | Proponer `validated`; revisar fallo cerrado por decisión separada | Medio |
| T-V15 | Fusión con dos tarjetas | Consolidar perfiles duplicados | `CustomerMergeService` bloquea y no consolida saldos | Mantener bloqueo hasta D-08 | Bajo |
| T-V16 | Extensión comercial no autorizada | Interpretar QR como puntos/canje/descuento | No hay flujo operativo; D-08/D-09 pendientes | No implementar; separar identidad de autorización | Alto si se asume aprobado |
| T-V17 | Retención/borrado improvisado | Eliminar tarjetas o logs | No hay ejecución de D-20 bloque B | No borrar ni anonimizar sin decisión legal | Alto si se ejecuta |
| T-V18 | Indisponibilidad de tabla | Instalación sin migración | `Schema::hasTable()` en controlador y servicio | Mensaje controlado; no crear tabla automáticamente | Bajo |

## 3. Controles que deben permanecer intactos

- `unique(tenant_id, customer_id)` y `token_hash` único (`database/migrations/2026_11_26_000011_create_loyalty_structure.php:26-45`).
- `BelongsToTenant` con excepción si no hay tenant (`app/Models/Concerns/BelongsToTenant.php:14-63`).
- `ResolveTenant` con membresía activa y binding de sesión (`app/Http/Middleware/ResolveTenant.php:46-81`).
- `CustomerPolicy` y `LoyaltyProgramPolicy` (`app/Policies/CustomerPolicy.php:18-35`, `LoyaltyProgramPolicy.php:13-41`).
- Guard `customer` aislado (`config/auth.php:40-53`, `routes/web.php:68-85`).
- Transacciones con `lockForUpdate()` en emisión y rotación (`LoyaltyCardService.php:19-44,52-71`).
- `AuditLogger` + `AuditContextSanitizer` (`app/Support/AuditLogger.php:15-43`, `AuditContextSanitizer.php:13-55`).
- Ledger append-only con updating/deleting bloqueados (`app/Models/LoyaltyLedgerEntry.php:27-33`).
- Guard de base de datos en pruebas (`tests/TestCase.php:22-72`).

## 4. Riesgos que no se resuelven con el código actual

1. No existe política de uso único, expiración ni historial de tokens.
2. No existe endpoint de validación, por lo que tampoco hay evidencia de su comportamiento multi-tenant.
3. No existe recuperación: el cliente depende de rotación administrativa.
4. No hay decisión sobre quién puede validar QR en mostrador.
5. D-08/D-09 impiden beneficios operativos; D-15 impide declarar cuenta global; D-20 bloque B impide borrado/retención.
6. `AuditLogger` es fail-safe: captura y reporta fallos sin abortar; cualquier fail-closed requiere decisión explícita.

## 5. Conclusión

La amenaza principal no es la reconstrucción del token desde la BD, sino su exposición visual y su interpretación como autorización comercial. La arquitectura recomendada mantiene el QR como identificador opaco, resuelve dentro del tenant y prohíbe derivaciones de saldo o descuento. Los riesgos restantes son de producto y gobierno de datos, no de esquema.
