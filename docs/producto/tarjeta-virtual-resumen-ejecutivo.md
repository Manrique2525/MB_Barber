# Resumen ejecutivo — tarjeta virtual de lealtad

Estado: arquitectura documentada el 27/11/2026; matriz definitiva TV-01 a TV-09 pendiente de aprobación. No se implementó funcionalidad ni se modificaron código, esquema, datos, permisos ni configuración.

## 1. Decisión vigente

D-07 «Tarjeta de lealtad única» está aprobada previamente: una tarjeta por cliente y barbería, varias cuentas por programa, QR opaco, token sin IDs internos y ledger inmutable (`docs/fase-0.6.2/02-decisiones-aprobadas.md:334-399`). No se reabre ni se solicita nueva aprobación.

No se dan por resueltas:

- D-08: devengo, vencimiento, redondeo, saldos y canjes;
- D-09: promociones y cupones;
- D-15: cuenta global multi-tenant definitiva;
- D-20 bloque B: retención, anonimización, exportación y borrado.
- P-02 y P-12: navegación self-service funcional del barbero y cambios de alcance own; no se habilitan ni se crean `barbers.view_own` o `barbers.update_own`.

## 2. Estado implementado

| Capacidad | Estado |
|---|---|
| Tarjeta por `(tenant_id, customer_id)` | Implementada con unicidad y FK compuesta. |
| Token opaco | Implementado como `mbc_` + 48 caracteres aleatorios. |
| Hash y pista | Implementados: SHA-256 y últimos 4 caracteres. |
| Emisión por personal | Implementada con `customers.update`; token mostrado una vez. |
| Rotación por personal | Implementada con `customers.update`; token anterior queda inválido. |
| QR en vista administrativa | Implementado en navegador con el token como contenido. |
| Portal del cliente | Muestra sólo `•••• token_hint`; sin QR ni token. |
| Auditoría | `loyalty_card.issued` y `loyalty_card.rotated`, sin secretos. |
| Validación por escaneo | No implementada; `lookup()` existe sin consumidor HTTP. |
| Puntos, saldos y canjes | No implementados; bloqueados por D-08/D-09. |

La BD autorizada tenía `loyalty_cards=0`, `loyalty_accounts=0`, `loyalty_ledger_entries=0` y `loyalty_programs=1`. No se crearon tokens ni registros.

## 3. Arquitectura recomendada

- El QR transporta sólo el token opaco; nunca URL, ID, PII, saldo, puntos ni beneficio.
- La resolución por hash ocurre estrictamente dentro del tenant actual.
- La validación futura es de sólo lectura, auditada y con respuesta uniforme; no autoriza canjes ni descuentos.
- El token no se guarda en texto plano y no se recupera: se rota (TV-01/TV-06, pendientes de ratificación).
- No se crean permisos nuevos en este bloque; emisión/rotación usan `customers.update`, que hoy poseen owner, admin y staff; barbero sólo tiene `customers.view`; `loyalty_cards.validate` es propuesta TV-09.
- La respuesta de escaneo propuesta no incluye `customer_public_id` ni `card_public_id`: resultado, nombre visible si autorizado y estado (TV-05).
- HTTPS/TLS cubre el tránsito; no se exige cifrado adicional del cuerpo POST como requisito independiente (TV-07).
- Cualquier capacidad self-service del cliente o del barbero requiere decisión nueva.

## 4. Riesgos principales

| Riesgo | Estado |
|---|---|
| El QR no es realmente de un solo uso; la UI dice lo contrario | TV-03 pendiente; no corregir lenguaje ni UI sin aprobación. |
| No hay endpoint de validación ni throttle | No existe; requiere TV-04 y TV-07. |
| `customers.view` es amplio para barbero | No debe reutilizarse como permiso de validación; TV-09 pendiente. |
| Pérdida del token | Sin recuperación; rotación administrativa (TV-06 pendiente de ratificación). |
| Auditoría fail-safe | `AuditLogger` captura y reporta fallos; TV-08 diferencia autenticación/autorización, validación, auditoría e indisponibilidad. |
| Extensión comercial por inferencia | Bloqueada por D-08/D-09. |
| Borrado o retención improvisada | Bloqueada por D-20 bloque B. |

## 5. Matriz maestra y hoja de aprobación

La matriz técnica completa, con consecuencias, impacto, cambios y dependencias, está en `tarjeta-virtual-adr.md`, sección 10. Resumen:

| ID | Decisión | Recomendación técnica |
|---|---|---|
| TV-01 | Persistencia del token | SHA-256 + pista, sin recuperación. |
| TV-02 | Momento y canal de entrega del QR | Entrega presencial al emitir/rotar; portal sin QR. |
| TV-03 | Token estable o credencial temporal | Estable hasta rotación; corregir etiqueta «un solo uso». |
| TV-04 | Validación por personal | Sólo lectura con permiso dedicado propuesto. |
| TV-05 | Información mínima del escaneo | Resultado, nombre visible si autorizado y estado; sin identificadores. |
| TV-06 | Rotación, revocación y recuperación | Rotación administrativa inmediata; sin gracia ni recuperación. |
| TV-07 | Protección contra filtración/reutilización | TLS, token opaco, sin URL/query, sin secretos en logs, tenant, throttle, respuestas uniformes y rotación. |
| TV-08 | Fallos y auditoría | Autorización fail-closed; validación uniforme; auditoría fail-safe con monitoreo; indisponibilidad controlada. |
| TV-09 | Autorización por rol | Roles reales; `loyalty_cards.validate` como propuesta, no existente. |

Hoja de aprobación del propietario: marcar exactamente una alternativa por fila. Las casillas quedan vacías; ninguna decisión está aprobada.

| ID | A | B | C | D | Resultado |
|---|---|---|---|---|---|
| TV-01 | [ ] SHA-256 + pista | [ ] HMAC | [ ] Cifrado reversible | — | [ ] Sí [ ] No |
| TV-02 | [ ] Entrega presencial | [ ] Portal persistente | [ ] Endpoint temporal | — | [ ] Sí [ ] No |
| TV-03 | [ ] Estable hasta rotación | [ ] TTL | [ ] Uso único con historial | — | [ ] Sí [ ] No |
| TV-04 | [ ] No habilitar | [ ] Lectura con permiso dedicado | [ ] Reutilizar `customers.view` | [ ] Con beneficios | [ ] Sí [ ] No |
| TV-05 | [ ] Resultado + nombre autorizado + estado | [ ] A + identificadores | [ ] Sólo válido/no válido | [ ] A + PII/saldo/puntos | [ ] Sí [ ] No |
| TV-06 | [ ] Rotación administrativa | [ ] Self-service cliente | [ ] Lista negra/historial/gracia | [ ] Sin rotación | [ ] Sí [ ] No |
| TV-07 | [ ] Controles ADR | [ ] A + cifrado POST independiente | [ ] Sólo ofuscación visual | — | [ ] Sí [ ] No |
| TV-08 | [ ] Política separada | [ ] Todo fail-closed | [ ] Fail-open | [ ] Sin auditoría | [ ] Sí [ ] No |
| TV-09 | [ ] Roles reales + permiso propuesto | [ ] Reutilizar `customers.view` | [ ] `loyalty_cards.manage` | [ ] Barbero own-scope | [ ] Sí [ ] No |

El silencio no se interpreta como aprobación. V-01 a V-05 quedan incorporados en esta matriz; no se aprueban automáticamente.

## 6. Entregables actualizados

En la revisión definitiva se actualizaron:

- `tarjeta-virtual-adr.md`: matriz maestra TV-01 a TV-09 y correcciones de TV-05/TV-07/TV-08/TV-09.
- `tarjeta-virtual-resumen-ejecutivo.md`: resumen de matriz y hoja de aprobación.
- `tarjeta-virtual-matriz-permisos.md`: corrección sustantiva de roles reales y `customers.update` en staff.
- `tarjeta-virtual-casos-prueba.md`: corrección sustantiva de premises y escenarios de fallo.

No se modificaron `tarjeta-virtual-ciclo-vida-token.md`, `tarjeta-virtual-contrato-qr-validacion.md`, `tarjeta-virtual-flujos.md` ni `tarjeta-virtual-amenazas-controles.md` por razones editoriales menores; donde discrepaban, la matriz TV manda.

No se crearon rutas, controladores, policies, migraciones, permisos, usuarios, tarjetas ni tokens.
