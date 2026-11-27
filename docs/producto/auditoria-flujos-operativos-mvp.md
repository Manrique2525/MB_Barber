# Auditoría de flujos operativos del MVP

- **Fecha:** 25 de noviembre de 2026.
- **Naturaleza:** auditoría funcional y arquitectónica, solo lectura e inspección documental.
- **Objetivo:** determinar qué flujos operativos están realmente implementados, verificables y conectados entre sí, y qué partes son solo documentación, configuración o estructura de datos.
- **No alcance:** implementación, migraciones, cambios de BD, cambios de permisos, ejecución de pruebas que modifiquen bases protegidas, cierre formal de Etapa 3.2, autorización de Etapa 3.3, commits, push o deploy.
- **Único artefacto creado por esta auditoría:** este documento.

## 1. Propósito, alcance y naturaleza

Esta auditoría evalúa el producto como un SaaS coherente, no como una colección de pantallas aisladas. Distingue cuatro niveles:

1. **Código ejecutable con ruta y controlador real.**
2. **Interfaz accesible desde la navegación.**
3. **Evidencia automática o documental verificable.**
4. **Documentación de diseño o intención futura.**

Un flujo solo se considera `IMPLEMENTADO Y VERIFICADO` cuando converge evidencia de código, ruta/controlador, interfaz y prueba o validación registrada. Si falta evidencia integral, se conserva una categoría inferior.

## 2. Convención de identificadores y fuentes de verdad

El repositorio no contiene un catálogo canónico de flujos operativos `F-01..F-09`. Para esta auditoría se usan los nueve contenedores operativos solicitados, sin reasignar los IDs usados internamente por el proyecto:

| ID usado en esta auditoría | Contenedor operativo |
|---|---|
| F-01 | Acceso, sesión, recuperación y selección de tenant |
| F-02 | Dashboard y estado operativo del tenant |
| F-03 | Sucursales |
| F-04 | Clientes |
| F-05 | Servicios |
| F-06 | Barberos, horarios y ausencias |
| F-07 | Configuración de reservaciones y disponibilidad |
| F-08 | Auditoría y configuración del tenant |
| F-09 | Capa SaaS/plataforma: Super Admin, planes, suscripciones, facturación, portal cliente, cuenta global y lealtad |

No deben confundirse con:

- `AC-F-01..AC-F-09` de infraestructura, en `docs/fase-0.2-etapa-4/FASE-0.2-ETAPA-4-CRITERIOS-ACEPTACION.md:18-26`.
- `F-01` de buffers de servicios en Etapa 3.2, documentado en `docs/etapa-3/agenda-reservaciones/32-remediacion-f01-persistencia-buffers.md`.
- `F-11`, `F-12` y `F-13` de Etapa 3.2, documentados en `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:97-104`.
- `FR-01..FR-14` de requisitos de agenda, en `docs/etapa-3/agenda-reservaciones/31-preparacion-aceptacion-formal-etapa-3.2.md:75-90`.

Fuentes de verdad priorizadas:

1. Código ejecutable: `routes/`, `app/`, `resources/js/`, `database/migrations/`.
2. Pruebas y evidencia de ejecución: `tests/`, `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md`.
3. Documentación reconciliada de producto: `docs/etapa-3/README.md`, `docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md`.
4. Documentación histórica o de diseño: solo como contexto, nunca como prueba de implementación.

## 3. Contexto y estado de entrega

- La plataforma base del tenant está implementada: autenticación, selección de espacio, dashboard, sucursales, clientes, servicios, barberos, configuración, auditoría y navegación por permisos.
- La Etapa 3.2 de agenda/reservaciones tiene una corrida final técnica aprobada con observaciones: 24 suites relevantes, 179/179 pruebas y 883 assertions en PASS, según `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:86` y `:228-232`.
- Esa corrida **no otorga aceptación formal**, no cierra Etapa 3.2 y no autoriza Etapa 3.3 (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:220-232`).
- El estado documental oficial sigue siendo: Etapa 3.1 validada; Etapa 3.2 hardening ejecutado pero no cerrada formalmente; Etapa 3.3 no autorizada (`docs/etapa-3/README.md:4-11`).
- Fase 1.1 / Etapa 2 tampoco están cerradas, y `D-08`, `D-15` y `D-20` permanecen `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN` (`docs/etapa-2/README.md:22-23`).
- El frontend posterior a TailAdmin quedó validado con `format:check`, 56/56 pruebas frontend, `typecheck` y build; la auditoría visual CDP quedó registrada en `docs/diseno/auditoria-calidad-frontend.md`.

## 4. Inventario de capacidades implementadas

### Capacidades reales del tenant

- Autenticación local con login, recuperación, restablecimiento, logout y selección de tenant en `routes/web.php:36-59`.
- Contexto tenant obligatorio en `routes/web.php:61-107` mediante middleware `tenant`.
- Dashboard tenant en `routes/web.php:65`.
- CRUD de sucursales, clientes, servicios y barberos en `routes/web.php:73-88`.
- Configuración tenant y configuración de reservaciones en `routes/web.php:70-71` y `:90-92`.
- Horarios y ausencias de barberos en `routes/web.php:94-102`.
- Consulta de disponibilidad en `routes/web.php:104-105`.
- Auditoría de tenant en `routes/web.php:67-68`.
- 34 permisos y cuatro roles tenant en `app/Support/PermissionCatalog.php:8-95`.
- Modelos y migraciones de agenda presentes: `Appointment`, `AppointmentService`, `AppointmentStatusHistory`, `BarberBookingLock`, `BarberSchedule`, `BarberTimeOff` y `BookingSetting`.
- 19 modelos de aplicación, incluidos los de agenda, pero sin controlador de citas en `app/Http/Controllers/`.
- 29 páginas React bajo `resources/js/pages/`, sin páginas de Super Admin, planes, portal cliente, cuenta global, lealtad, facturación ni reservación pública.

### Capacidades documentadas pero no operativas

- Creación, confirmación, check-in, servicio, completado, cancelación, no-show y reprogramación de citas: pertenecen a la transacción de reservaciones, no están expuestas por ruta ni controlador.
- Snapshots de duración/precio/buffers: demostrados en esquema, no en creación operativa de citas (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:151`).
- Locks de reservación: existe el modelo `BarberBookingLock`, pero la transacción pertenece a Etapa 3.3 (`docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:41`).
- Contrato HTTP de desambiguación DST: rechazo seguro demostrado; selección explícita pendiente (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:156`).
- Capa SaaS de plataforma: no existe.

## 5. Matriz F-01..F-09

| ID | Flujo | Estado | Evidencia principal | Brecha principal |
|---|---|---|---|---|
| F-01 | Acceso, sesión y selección de tenant | `IMPLEMENTADO SIN VERIFICACIÓN INTEGRAL` | `routes/web.php:36-59`; páginas `Auth/*`; `tests/Feature/AuthenticationTest.php`; regresión auth 8/8 en doc 39:83 | Sin E2E de todos los estados de sesión; restablecimiento con sesión activa no auditado en esta corrida |
| F-02 | Dashboard y estado operativo | `IMPLEMENTADO SIN VERIFICACIÓN INTEGRAL` | `routes/web.php:65`; `App/Dashboard.tsx`; `tests/Feature/Dashboard/DashboardStateTest.php` | No hay QA visual exhaustivo del dashboard por rol |
| F-03 | Sucursales | `PARCIALMENTE IMPLEMENTADO` | `routes/web.php:73-75`; `BranchController.php`; `BranchManagementTest.php`; regresión 6/6 en doc 39:79 | Edición no devuelve `timezone`; el formulario puede persistir `null` al editar (`BranchController.php:106-116`, `BranchForm.tsx:20`) |
| F-04 | Clientes | `IMPLEMENTADO SIN VERIFICACIÓN INTEGRAL` | `routes/web.php:77-79`; páginas `Customers/*`; `CustomerManagementTest.php` | Sin portal de cliente ni cuenta global; no hay E2E completo |
| F-05 | Servicios | `IMPLEMENTADO SIN VERIFICACIÓN INTEGRAL` | `routes/web.php:81-83`; `ServiceController.php`; `ServiceManagementTest.php`; buffers HTTP 7/7 en doc 39:68, `:101` | Los buffers están verificados, pero la reservación que debe aplicarlos no existe como flujo operativo |
| F-06 | Barberos, horarios y ausencias | `IMPLEMENTADO SIN VERIFICACIÓN INTEGRAL` | `routes/web.php:85-102`; `BarberController.php`; `BarberScheduleController.php`; `BarberTimeOffController.php`; F-11 3/3 en doc 39:70, `:102` | Configuración sí existe; no hay asignación operativa barbero-sucursal nueva ni citas reales |
| F-07 | Configuración y disponibilidad | `PARCIALMENTE IMPLEMENTADO` | `routes/web.php:90-105`; `AvailabilityController.php`; servicio `AppointmentAvailabilityService`; FR-01..FR-13 demostrados en doc 39:143-155 | Sin CRUD de citas, sin reservación pública, FR-14 pendiente, R12 sin optimizar |
| F-08 | Auditoría y configuración tenant | `IMPLEMENTADO SIN VERIFICACIÓN INTEGRAL` | `routes/web.php:67-71`; `TenantSettingsController.php`; `AuditLogController.php`; suites de auditoría en doc 39:76-78 | Falta trazabilidad de respuestas 403/422 (`SR-09`) |
| F-09 | Capa SaaS/plataforma | `NO IMPLEMENTADO` | No hay rutas, modelos, controladores ni páginas de Super Admin, planes, suscripciones, beneficios, historial, facturación, portal cliente, cuenta global ni lealtad | Requiere modelo platform separado y decisiones formales previas |

## 6. Detalle funcional por flujo

### F-01 — Acceso, sesión y selección de tenant

- Existen login, recuperación, restablecimiento, logout y selección de tenant.
- Las rutas están separadas entre invitados, autenticados y espacio tenant.
- Hay middleware de tenant y resolución de membresía activa.
- No se encontró capa de sesión platform para Super Admin.
- No se ejecutó E2E; la evidencia es de rutas, páginas y pruebas registradas.

### F-02 — Dashboard y estado operativo

- El dashboard del tenant existe como ruta autenticada.
- Hay página React y prueba de estado.
- La página `/sistema` existe, pero su Gate verifica roles `owner` de tenant, no una identidad platform (`AppServiceProvider.php:30-39`).
- Por tanto, `/sistema` no puede presentarse como consola Super Admin.

### F-03 — Sucursales

- CRUD real, paginación, permisos y auditoría de mutación.
- El formulario editable expone `timezone` (`BranchForm.tsx:20`).
- `BranchRequest` valida `timezone` (`BranchRequest.php:43`).
- `BranchController::payload()` omite `timezone` (`BranchController.php:106-116`), por lo que la edición puede enviar el campo vacío y sobrescribirlo.
- Corrección pendiente de decisión/implementación; no se modifica en esta auditoría.

### F-04 — Clientes

- CRUD real con permisos y páginas.
- No hay cuenta global multi-tenant: `D-15` sigue sin evaluar (`docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:27`).
- No hay portal de cliente ni historial próprio de reservaciones.

### F-05 — Servicios

- CRUD real con duración, buffers y reglas de disponibilidad ya probadas.
- La persistencia HTTP de buffers quedó resuelta y verificada (`docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:101`).
- La aplicación operativa de esos buffers depende del motor de reservación, aún no implementado como flujo de creación de citas.

### F-06 — Barberos, horarios y ausencias

- CRUD de barberos, toggle, horarios y ausencias están implementados.
- El alcance de ausencias globales/por sucursal quedó resuelto con `D-AR-17` (`docs/etapa-3/README.md:75`).
- No existe relación nueva barbero-sucursal; el alcance se resuelve por `branch_id` en config/ausencias.
- La vista de disponibilidad restringe al barbero propio cuando aplica, pero el frontend no declara el prop que comunica esa restricción.

### F-07 — Configuración y disponibilidad

- Configuración por tenant/sucursal, zona horaria, anticipación, horizonte, buffers y disponibilidad están implementados y ampliamente probados en Etapa 3.2.
- No hay endpoints ni páginas para crear, confirmar, cancelar, reprogramar ni cambiar estado de citas.
- El motor calcula disponibilidad, pero no ejecuta la escritura transaccional de la reservación.
- `FR-14` sigue pendiente con rechazo DST seguro.
- `R12` confirma N+1 sin SLA ni optimización.

### F-08 — Auditoría y configuración tenant

- Configuración del espacio y auditoría de mutaciones exitosas están implementadas.
- Las suites de auditoría pasaron en la corrida final.
- No se registran eventos dedicados para 403 ni 422; la brecha es de observabilidad, no una pérdida demostrada de logs de mutación correcta.

### F-09 — Capa SaaS/plataforma

- No hay rol Super Admin ni entidad platform en el catálogo de roles.
- No hay planes, versiones, suscripciones, beneficios, historial de plan, facturación ni portal de administración de plataforma.
- No hay cuenta de cliente global, lealtad operativa ni retención/PII aplicada a producción.
- La ausencia de esta capa impide afirmar que el repositorio constituye un MVP SaaS completo.

## 7. Matriz de roles y permisos

| Flujo | Owner | Admin | Staff | Barber | Observación |
|---|---|---|---|---|---|
| F-01 | Acceso tenant | Acceso tenant | Acceso tenant | Acceso tenant | `/sistema` no es platform; usa Gate de owner de tenant |
| F-02 | Dashboard tenant | Dashboard tenant | Dashboard tenant | Dashboard tenant | Sin QA visual por rol |
| F-03 | CRUD completo | CRUD completo | Solo ver | Sin acceso directo | `branches.*` en `PermissionCatalog.php:15-18` |
| F-04 | CRUD completo | CRUD completo | Ver/crear/editar | Solo ver | `customers.*` en `:19-22` |
| F-05 | CRUD completo | CRUD completo | Solo ver | Sin permiso directo | El barbero ve servicios dentro de disponibilidad |
| F-06 | CRUD y gestión | CRUD y gestión | Ver horarios/ausencias | Ver propios | `barbers.*`, `barber_schedules.*`, `barber_time_offs.*` en `:27-30`, `:39-42` |
| F-07 | Configura todo | Puede ver, no gestionar `booking_settings` | Ve agenda/config permitida | Ve agenda propia | `tenant.update` y `booking_settings.manage` excluidos de admin en `:55-61` |
| F-08 | Configura y audita | Configura parcial y audita | No audita | No audita | `audit.view` solo owner/admin |
| F-09 | No aplica | No aplica | No aplica | No aplica | No existe rol platform |

Detalle de roles:

- `owner`: los 34 permisos (`PermissionCatalog.php:49-52`).
- `admin`: todos salvo `tenant.update` y `booking_settings.manage` (`:55-61`).
- `staff`: 15 permisos operativos (`:64-82`).
- `barber`: 6 permisos de alcance propio/lectura (`:85-95`).

## 8. Dependencias entre flujos

| Dependencia | Tipo | Consecuencia si falta |
|---|---|---|
| F-01 → todos | Hard | Sin tenant activo no hay espacio operativo ni contexto de permisos |
| F-03 → F-06 / F-07 / F-09 | Hard | Sucursal es el eje de zona horaria, settings, ausencias y futura facturación por ubicación |
| F-05 → F-07 | Hard | Duración y buffers alimentan disponibilidad y snapshots futuros |
| F-06 → F-07 | Hard | Horarios, ausencias y vínculo propio delimitan slots |
| F-07 → F-04 / F-05 / F-06 | Hard | La disponibilidad necesita cliente, servicios y barberos |
| F-07 → reservación de citas | Hard, no resuelta | Hoy existe cálculo, no escritura transaccional ni ciclo de vida |
| F-08 → F-01..F-07 | Transversal | Sin auditoría no hay trazabilidad suficiente de mutaciones |
| F-09 → F-01..F-08 | Platform, no implementada | Sin platform no hay planes, billing, soporte ni ciclo de vida SaaS |
| D-08 / D-15 / D-20 → lealtad/portal/producción | Formal | No pueden resolverse por inferencia; requieren decisión del propietario |

## 9. Clasificación de seguridad P0-P3

La clasificación mide riesgo de producto y arquitectura. No afirma explotabilidad si no hay evidencia de prueba.

| Prioridad | Hallazgo | Evidencia | Conclusión |
|---|---|---|---|
| P0 | Ninguno confirmado | No se encontró ruptura demostrada de aislamiento tenant ni pérdida de datos | Sin emergencia de seguridad confirmada en esta auditoría estática |
| P1 | Falta capa platform/Super Admin | Catálogo de roles en `PermissionCatalog.php`; `/sistema` en `AppServiceProvider.php:30-39` | Bloquea afirmar MVP SaaS completo |
| P1 | Falta CRUD y ciclo de vida de citas | `routes/web.php:90-105` solo config/disponibilidad; sin `AppointmentController` | Bloquea afirmar flujo extremo a extremo de reservación |
| P1 | No hay reservación pública ni portal cliente | No hay rutas ni páginas; `D-15` pendiente | El producto es backoffice tenant, no SaaS de reservación al cliente final |
| P2 | `timezone` no se devuelve al editar sucursal | `BranchController.php:106-116`; `BranchForm.tsx:20` | Posible pérdida de override al guardar edición |
| P2 | Contrato frontend/backend de disponibilidad incompleto | `AvailabilityController.php:36`; `Availability/Index.tsx:58-65` | El backend limita al barbero propio, el frontend no declara ese estado |
| P2 | Auditoría 403/422 pendiente | `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:165`, `:201` | Brecha de trazabilidad de intentos fallidos |
| P2 | DST sin desambiguación HTTP | `docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:90-105` | Rechazo seguro, pero sin contrato para ocurrencias ambiguas |
| P2 | N+1 de disponibilidad sin SLA | `Q(N)=3+3N`; doc 39:129-137, `:170` | Deuda de escalabilidad, no defecto funcional demostrado |
| P2 | Etapa 3.2 sin aceptación formal | `docs/etapa-3/README.md:9-11`; doc 39:220-232 | No cerrar ni usar como aceptación automática |
| P3 | Documentación contradictoria y sin índice general | `docs/etapa-3/README.md:9`; doc 39:199; doc 41:209-220 | Ruido documental, no impacto funcional |
| P3 | QA visual/E2E no exhaustivo | doc 39:172, `:204`; CDP cubre un subconjunto | No permite afirmar experiencia completa verificada |

## 10. Coherencia UX y QA de interfaz

Aspectos positivos verificados:

- Navegación por permisos reales en `resources/js/layouts/AppLayout.tsx`.
- Skip link, foco visible, drawer accesible, tablas con caption/scope y portales con z-index consistente.
- `FormField` y `AdvancedSelect` tratan campos obligatorios de forma homogénea.
- Animaciones reducidas y SweetAlert dinámico quedaron corregidos.
- Reporte CDP final: `C:\Users\desoft\AppData\Local\Temp\opencode\shots\quality\report.json`.
- Auditoría de calidad documentada en `docs/diseno/auditoria-calidad-frontend.md`.
- Validaciones frontend: 56/56 pruebas, `typecheck`, `format:check` y build correctos.

Inconsistencias de producto:

- El usuario barbero puede tener una restricción severa en backend que la UI no refleja explícitamente.
- La edición de sucursal puede perder zona horaria por un desajuste entre payload y formulario.
- No hay un espacio visual para la capa platform porque no existe.
- No hay flujo visible para crear una cita desde el panel, aunque existan permisos `appointments.create`, `appointments.update` y `appointments.cancel`.
- No hay portal público ni cuenta de cliente; el MVP no cierra el viaje completa barbería → reservación → cliente.

La auditoría CDP validó calidad de interfaz en un subconjunto de páginas; no sustituye E2E ni QA funcional por todos los roles.

## 11. Evidencia técnica y documental

| Tema | Evidencia |
|---|---|
| Rutas reales | `routes/web.php:22-107` |
| Permisos y roles | `app/Support/PermissionCatalog.php:8-95` |
| Gate de `/sistema` | `app/Providers/AppServiceProvider.php:30-39` |
| Sucursales | `app/Http/Controllers/App/BranchController.php:38-116`; `app/Http/Requests/App/BranchRequest.php:31-45` |
| Disponibilidad | `app/Http/Controllers/App/AvailabilityController.php:18-94` |
| Props frontend de disponibilidad | `resources/js/pages/App/Availability/Index.tsx:58-65` |
| Modelos de agenda | `app/Models/Appointment.php`, `AppointmentService.php`, `AppointmentStatusHistory.php`, `BarberBookingLock.php` |
| Migraciones de agenda | `database/migrations/2026_11_21_000005..000012` |
| Pruebas relevantes 3.2 | `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:59-86` |
| Hallazgos F-01/F-11/F-12/F-13 | `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:97-104` |
| Criterios FR/SR/TR/OR | `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:139-181` |
| Observaciones abiertas | `docs/etapa-3/agenda-reservaciones/39-validacion-final-etapa-3.2.md:196-208` |
| Decisiones del propietario | `docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:24-86`, `:88-306` |
| Estado Etapa 3.2 | `docs/etapa-3/README.md:4-11` |
| Calidad frontend | `docs/diseno/auditoria-calidad-frontend.md`; `docs/diseno/design-system.md` |
| CDP final | `C:\Users\desoft\AppData\Local\Temp\opencode\shots\quality\report.json` |

Conteos observados sin ejecución en esta auditoría:

- 19 modelos de aplicación.
- 16 controladores PHP.
- 25 migraciones listadas en `database/migrations/`.
- 29 páginas React.
- 37 clases de prueba PHP y 240 declaraciones de prueba, según inventario estático.
- 9 archivos y 56 pruebas frontend, ya ejecutadas en la fase de calidad previa.

## 12. Limitaciones de la auditoría

- No se ejecutaron pruebas que modifiquen BD.
- No se conectó a bases protegidas ni se usaron credenciales.
- No se ejecutó suite completa PHP sobre la configuración protegida.
- No se validó producción, carga real ni rendimiento fuera del artefacto R12 ya documentado.
- No se hizo QA visual exhaustivo de todos los roles y flujos.
- No se resolvieron decisiones del propietario.
- No se cerró Etapa 3.2 ni se autorizó Etapa 3.3.
- No se modificó código funcional.
- El repositorio no define un catálogo funcional canónico `F-01..F-09`; la correspondencia usada aquí es operativa y debe realinearse si el propietario tiene otra numeración oficial.
- Algunos informes previos de exploración quedaron truncados en la sesión; las afirmaciones críticas de este documento se verificaron contra archivos y rutas directas.

## 13. Hallazgos y roadmap

### Hallazgos consolidados

1. El núcleo multi-tenant y RBAC es la parte más sólida del producto.
2. El backoffice tenant está funcionalmente completo en su alcance actual.
3. La agenda Etapa 3.2 es configuración y motor de disponibilidad, no gestión operativa de citas.
4. La capa SaaS/platform no existe: es la mayor brecha de producto.
5. Hay dos inconsistencias técnicas pequeñas pero reales: `timezone` en edición de sucursal y prop `limitsToOwnBarber` no consumido.
6. La documentación técnica es más avanzada que el producto ejecutable; debe leerse por estado, no por intención.
7. La calidad de interfaz mejoró de forma verificable, pero no equivale a E2E funcional.

### Roadmap propuesto, sin autorización para ejecutar

| Horizonte | Trabajo | Condición previa |
|---|---|---|
| Inmediato, solo decisión | Aceptación formal o no de Etapa 3.2; pronunciamiento sobre P-01..P-10; disposición sobre evidencia no primaria | Propietario |
| Antes de Etapa 3.3 | Definir contrato DST para creación de citas, alcance de 403/422 y SLA/decuda de R12 | Decisiones P-01, P-03, P-02 |
| Antes de reservación operativa | CRUD de citas, máquina de estados, snapshots, lock transaccional, cancelación/no-show y reglas de anticipación/horizonte | Aceptación 3.2 y autorización explícita |
| Correcciones técnica menores | Persistencia de `timezone` en edición; consumir o eliminar `limitsToOwnBarber`; QA por rol | Autorización de cambio |
| Capa SaaS | Super Admin, planes, suscripciones, historial, facturación y soporte | Modelo platform y decisiones de negocio |
| Cliente final | Portal cliente, cuenta global multi-tenant y lealtad operativa | D-15 y D-08 |
| Producción | Retención/PII, `legal_hold`, exportación y anonimización | D-20 y validación externa |
| Calidad | E2E por rol, suite completa en entorno aislado y QA visual | Entorno autorizado y respaldo |

## 14. Decisiones pendientes y veredicto

Decisiones formales pendientes registradas:

- `D-08`: lealtad, devengo, vencimiento y redondeo (`docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md:26`).
- `D-15`: cuenta de cliente multi-tenant con perfil global y perfiles por tenant (`:27`).
- `D-20`: retención, PII, anonimización, `legal_hold` y exportación (`:28`).
- `P-01`: contrato HTTP DST (`:90-105`).
- `P-02`: deuda R12 / TR-05 (`:107-122`).
- `P-03`: auditoría de 403/422 (`:124-139`).
- `P-04`: E2E y QA visual (`:141-156`).
- `P-05`: rollback `down()` (`:158-173`).
- `P-06`: suite completa del proyecto (`:175-190`).
- `P-07`: evidencia documental no primaria (`:192-207`).
- `P-08`: contradicciones documentales (`:209-220`).
- `P-09`: ambigüedad entre «3 reintentos» y «3 intentos totales», con semántica operativa reservada para 3.3 (`:226-241`).
- `P-10`: aceptación formal de Etapa 3.2 y autorización separada de Etapa 3.3 (`:243-258`).

Veredicto:

- **No apto para declararse MVP SaaS completo.**
- **Sí apto para declararse backoffice multi-tenant con base arquitectónica sólida y configuración de agenda validada técnicamente con observaciones.**
- No hay P0 confirmado.
- Existen P1 de producto: ausencia de platform/Super Admin, ausencia de ciclo operativo de citas y ausencia de portal cliente.
- Etapa 3.2 permanece técnicamente validada, pero no formalmente aceptada.
- Etapa 3.3 continúa detenida.
- Este documento no implementa, no autoriza y no cierra nada; solo deja trazabilidad para que el propietario decida el siguiente alcance.
