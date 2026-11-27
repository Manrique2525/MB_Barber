# Fase 0.6 — Estrategia de pruebas e implementación

## 1. Principios de implementación

- Primero fundamentos de tenancy, identidad y autorización.
- Cada módulo se implementa con sus pruebas negativas de seguridad.
- La base de datos de pruebas debe ser MySQL 8.4 LTS, no SQLite.
- No se implementan reglas pendientes por conveniencia.
- Cada entrega debe mantener migraciones reversibles o documentadas.
- La documentación y las ADR se actualizan antes o junto con el código.
- El frontend no se considera frontera de seguridad.

## 2. Estrategia de pruebas por capa

| Capa | Herramienta propuesta | Objetivo |
|---|---|---|
| Unidad PHP | PHPUnit | Reglas de dominio, cálculo de dinero, comisiones, lealtad |
| Feature PHP | PHPUnit + Laravel HTTP | Rutas, policies, validación, Inertia, errores |
| Integración MySQL | PHPUnit con MySQL | FKs compuestas, transacciones, concurrencia, índices |
| Contratos Inertia | PHPUnit + tipos TS | Props esperados, permisos y datos expuestos |
| Frontend | TypeScript, build, tests de componentes | Formularios, estados, accesibilidad |
| E2E | Navegador headless | Flujos críticos multi-tenant |
| Seguridad | Pruebas negativas + revisión | Aislamiento, elevación, IDOR |
| Carga | Herramienta externa | Reservaciones concurrentes, pagos, ledger |

## 3. Escenarios críticos obligatorios

### 3.1 Aislamiento multi-tenant

1. Usuario de Tenant A no puede leer cita de Tenant B.
2. Usuario de Tenant A no puede modificar cliente de Tenant B.
3. Servicio de Tenant B no puede asociarse a cita de Tenant A.
4. Reporte de Tenant A no incluye ventas de Tenant B.
5. Exportación de Tenant A no incluye clientes de Tenant B.
6. Job con tenant B no procesa entidad de Tenant A.
7. Caché de A y B no comparte valores.
8. Archivo de A no se descarga con sesión de B.
9. Usuario sin membership no accede a `/app/{tenant}`.
10. Super Admin sin capacidad de soporte no accede a operación.

### 3.2 Autorización

1. Recepcionista no puede administrar roles.
2. Barbero no puede modificar la cita de otro barbero.
3. Barbero no puede ver comisiones de otro.
4. Administrador no puede convertirse en Super Admin.
5. Usuario no puede ampliar su propio alcance de sucursal.
6. Se impide eliminar al último propietario.
7. Cliente no puede consultar citas de otro cliente.
8. UI oculta no sustituye el 403 del backend.

### 3.3 Reservaciones

1. Dos solicitudes concurrentes para el mismo barbero/horario: solo una confirma.
2. Solapamiento con buffer se rechaza.
3. Servicio deshabilitado para barbero se rechaza.
4. Barbero fuera de sucursal se rechaza.
5. Ausencia/bloqueo se respeta.
6. Reprogramación libera el bloqueo anterior y crea el nuevo atómicamente.
7. Cancelación conserva historial.
8. Walk-in sin horario no bloquea una franja futura.
9. Walk-in con barbero asignado no se solapa.
10. Zona horaria y cambio de horario se calculan correctamente.

### 3.4 Pagos

1. Pago con idempotency key repetida no duplica.
2. Pago con misma clave y payload distinto devuelve conflicto.
3. Anticipo y pago parcial actualizan saldo correctamente.
4. Devolución no excede lo pagado.
5. Pago fallido no reduce saldo.
6. Sobrepago sigue la política aprobada.
7. Dos pagos concurrentes no dejan saldo incorrecto.
8. Comisión no se duplica por reintento.
9. Cierre de caja no altera pagos históricos.

### 3.5 Comisiones

1. Prioridad barbero+servicio gana a regla general.
2. Empate ambiguo se rechaza.
3. Regla vigente se congela en la entrada.
4. Cambio posterior no altera comisión histórica.
5. Devolución genera ajuste negativo, no borrado.
6. Liquidación incluye entradas y ajustes correctos.
7. Una entrada no se liquida dos veces.
8. Redondeo es determinista.

### 3.6 Lealtad

1. Canje con saldo insuficiente se rechaza.
2. Dos canjes concurrentes no gastan el mismo saldo.
3. Reintento de canje no duplica.
4. Reverso conserva original y crea compensación.
5. Expiración no deja saldo negativo.
6. Saldo reconstruido desde ledger coincide.
7. Cliente sin cuenta no acumula.
8. Tarjeta de un tenant no funciona en otro.
9. QR con token manipulado no revela PII.

### 3.7 Planes y suscripciones

1. Cambio inmediato aplica a suscripciones existentes según alcance.
2. Cambio “solo nuevas/renovaciones” no altera suscripciones actuales.
3. Versión histórica no se sobrescribe.
4. Límite de sucursales se aplica según política.
5. Suspensión no borra datos.
6. Renovación referencia la versión correcta.
7. Un tenant no puede tener dos suscripciones vigentes.
8. Cambio de plan queda auditado.

### 3.8 Clientes y privacidad

1. Invitado puede reservar sin cuenta.
2. Cuenta es obligatoria para lealtad.
3. Marketing revocado no bloquea notificación transaccional.
4. Marketing sin consentimiento no se envía.
5. Cliente solo ve su perfil.
6. Exportación de PII requiere permiso y auditoría.
7. Eliminación de cuenta no borra finanzas/auditoría; anonimiza según política.

### 3.9 Frontend y accesibilidad

1. Formularios muestran errores del backend.
2. Acciones no autorizadas no se muestran y el backend las rechaza.
3. Estados de carga y vacío existen.
4. Navegación por teclado y foco visible.
5. Contraste y etiquetas accesibles.
6. No hay doble envío en pagos/canjes.
7. Textos visibles en español.
8. Diseño responsive en móvil, tablet y escritorio.

## 4. Pruebas de concurrencia

Las pruebas de concurrencia requieren MySQL real y transacciones separadas. No deben simularse solo con mocks.

Casos:

- dos citas simultáneas para el mismo barbero;
- dos pagos simultáneos sobre la misma venta;
- dos canjes simultáneos sobre la misma cuenta;
- dos liquidaciones del mismo periodo;
- dos cambios de plan simultáneos;
- reintento de job idempotente.

Se debe verificar el resultado final, no solo el código HTTP. Los tests deben usar `barber_day_locks`, bloqueo de venta y bloqueo de cuenta según corresponda.

## 5. Datos de prueba

- Factories con `tenant_id` explícito.
- Helpers para crear Tenant A y Tenant B.
- Usuarios con roles y sucursales distintas.
- Nunca factories que creen datos globales sin contexto.
- Limpieza entre pruebas con transacciones o base de prueba aislada.
- Seeders solo para catálogos globales y datos de demostración controlados.

## 6. MVP recomendado

### MVP técnico inicial

1. Tenancy, contexto y FKs compuestas.
2. Identidad, memberships, RBAC y separación de plataforma.
3. Tenants, sucursales, configuración y auditoría.
4. Catálogo de servicios y categorías.
5. Barberos, sucursales, servicios y disponibilidad.
6. Clientes y consentimientos básicos.
7. Agenda, walk-ins, historial y reprogramación/cancelación.
8. Ventas, pagos, anticipos, parciales y devoluciones.
9. Comisiones básicas con snapshot.
10. Auditoría y pruebas negativas.

### MVP comercial

Además del MVP técnico:

- planes, versiones y límites;
- Super Admin para provisión y suscripciones;
- lealtad y promociones;
- notificaciones transaccionales;
- reportes operativos y exportaciones;
- caja y liquidaciones si la operación lo exige.

### Post-MVP

- pasarela de pago;
- facturación fiscal;
- multi-moneda;
- propinas;
- campañas de marketing;
- API pública;
- aplicación móvil;
- integraciones contables;
- soporte avanzado con impersonación auditada.

## 7. Orden de implementación recomendado

La lista original es razonable, pero se ajusta por dependencias:

| Orden | Módulo | Depende de | Entregable |
|---|---|---|---|
| 1 | Fundamentos de tenancy y seguridad | Laravel base | Contexto, middleware, modelos base, pruebas A/B |
| 2 | Identidad, memberships y RBAC | Tenancy | Login, roles, permisos, políticas |
| 3 | Tenants, sucursales y configuración | Identidad | Provisión, settings, auditoría |
| 4 | Catálogo de servicios | Tenants | Categorías, servicios, precios |
| 5 | Barberos y disponibilidad | Catálogo | Perfiles, sucursales, horarios, bloqueos |
| 6 | Clientes y consentimientos | Tenants/identidad | Perfiles, invitados, PII |
| 7 | Agenda, walk-ins y concurrencia | Barberos/clientes | Citas, items, estados, reprogramación |
| 8 | Ventas y pagos | Agenda | Totales, pagos, devoluciones, idempotencia |
| 9 | Comisiones | Ventas/barberos | Reglas, snapshot, ajustes, liquidaciones |
| 10 | Lealtad y promociones | Clientes/ventas | Programas, ledger, canjes, cupones |
| 11 | Planes, suscripciones y Super Admin | Tenants | Versiones, límites, panel de plataforma |
| 12 | Notificaciones y reportes | Agenda/ventas/lealtad | Plantillas, entregas, exportaciones |

### Ajustes justificados

- **Planes antes de lealtad:** los límites de plan pueden condicionar programas y usuarios. Se recomienda al menos un gate mínimo de suscripción antes del MVP comercial.
- **Clientes antes de agenda:** una cita necesita cliente, incluso invitado; el perfil mínimo debe existir.
- **Pagos antes de comisiones:** la comisión depende de la venta y de la política de base.
- **Lealtad después de pagos:** la acumulación depende de la venta/pago y de la política aprobada.
- **Reportes al final:** requieren datos estables y permisos definidos.
- **Super Admin mínimo desde el inicio:** la provisión de tenants no debe depender de SQL manual.

## 8. Criterios de aceptación por etapa

### Etapa 1 — Fundamentos

- [ ] Contexto de tenant probado con dos tenants.
- [ ] FKs compuestas aplicadas.
- [ ] Rutas sin contexto rechazadas.
- [ ] Jobs y caché con tenant probados.
- [ ] Documentación de límites.

### Etapa 2 — Identidad

- [ ] Login, logout y sesión segura.
- [ ] Roles y permisos por sucursal.
- [ ] Prevención de autoascenso.
- [ ] Super Admin separado.
- [ ] Auditoría de accesos.

### Etapa 3 — Operación

- [ ] Servicios, barberos y horarios.
- [ ] Disponibilidad y bloqueos.
- [ ] Citas y walk-ins.
- [ ] Concurrencia sin doble reservación.
- [ ] Historial de estados y cambios.

### Etapa 4 — Dinero

- [ ] Ventas y pagos sin duplicados.
- [ ] Anticipos y parciales.
- [ ] Devoluciones y ajustes.
- [ ] Comisiones congeladas.
- [ ] Conciliación y caja (si aplica).

### Etapa 5 — Fidelización y SaaS

- [ ] Ledger inmutable.
- [ ] Canjes atómicos.
- [ ] Programas versionados.
- [ ] Planes y suscripciones versionados.
- [ ] Límites y alcance de cambios.

## 9. Agentes y responsabilidades

El entorno actual de OpenCode cuenta con agentes generales de exploración y trabajo, pero no con agentes especializados del proyecto configurados. No se crearán configuraciones en esta fase. Se propone el siguiente modelo para cuando se apruebe:

| Agente | Responsabilidad | Interviene | Entregable |
|---|---|---|---|
| Arquitecto | Límites, ADR, dependencias | Antes de cada módulo | Diseño y decisiones |
| Seguridad/Tenancy | Amenazas, aislamiento, permisos | Diseño y revisión | Matriz de riesgos y pruebas |
| Backend Laravel | Acciones, policies, jobs, migraciones | Implementación | Código y tests |
| Base de datos | Esquema, FKs, índices, concurrencia | Antes de migrar | Revisión de migración |
| Frontend React | Páginas, componentes, accesibilidad | Implementación UI | Componentes y tipos |
| QA | Casos negativos, regresión, E2E | Por módulo y release | Plan y evidencias |
| Release/Ops | CI, despliegue, secretos, respaldo | Antes de producción | Checklist |

Reglas:

- No se ejecutan todos los agentes en cada tarea.
- El arquitecto y seguridad intervienen antes de módulos críticos.
- Base de datos revisa toda migración con tenant, FK o índice.
- QA no se limita al happy path.
- El agente de release no aprueba cambios de producto.

## 10. Documentación como fuente de verdad

- `docs/fase-0.6` es la base de arquitectura.
- Las decisiones nuevas se registran como ADR con fecha, contexto, opciones, decisión e impacto.
- Si el código contradice la documentación, se detiene la implementación y se actualiza la decisión.
- Los contratos Inertia y los tipos TypeScript deben documentarse junto a cada módulo.
- Los cambios de esquema se revisan contra el diccionario de datos.
- Las decisiones pendientes del documento 10 deben resolverse antes del módulo afectado.

## 11. Riesgos de implementación

| Riesgo | Mitigación |
|---|---|
| Empezar por UI antes de tenancy | Bloquear módulos hasta fundamentos |
| Global scope como única defensa | FKs, policies y pruebas |
| SQLite en pruebas | MySQL real en integración |
| Concurrencia no probada | Tests con transacciones y bloqueos |
| Comisiones recalculadas | Snapshot y entradas inmutables |
| Lealtad con saldo editable | Ledger como fuente de verdad |
| Planes sobrescritos | Versiones inmutables |
| Deuda por reglas pendientes | ADR y bloqueo de implementación |
| Crecimiento del equipo sin contratos | Tipos, documentación y revisión |
