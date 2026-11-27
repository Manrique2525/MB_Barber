# Fase 0.6 — Arquitectura general

## 1. Estilo arquitectónico

MB Barber se implementará como un **monolito modular**. La aplicación Laravel será el límite transaccional y de autorización; React/Inertia será la capa de presentación. No se proponen microservicios en esta etapa porque el volumen inicial no justifica consistencia distribuida, operación múltiple ni contratos de red adicionales.

La modularidad será lógica, no una colección de aplicaciones separadas:

- módulos con límites de dominio claros;
- comunicación mediante acciones, eventos y consultas explícitas;
- transacciones dentro del mismo proceso;
- migraciones y despliegue únicos;
- posibilidad de extraer un módulo solo si una necesidad real lo exige.

## 2. Contextos de aplicación

| Contexto | Audiencia | Ruta propuesta | Autorización |
|---|---|---|---|
| Sitio público | Visitantes | `/` | Ninguna o rate limit |
| Reservación pública | Clientes e invitados | `/b/{tenantSlug}/...` | Contexto público de tenant |
| Aplicación de barbería | Personal autenticado | `/app/{tenantSlug}/...` | Membership + rol + sucursal |
| Portal de cliente | Cliente autenticado | `/mi-cuenta/...` | Customer policy |
| Panel de plataforma | Super Admin | `/platform/...` | Guard y permisos de plataforma |
| Salud técnica | Operación | `/up` | Pública mínima |

La ruta exacta debe aprobarse. La recomendación es ruta por slug para el MVP y subdominio/dominio propio como evolución. El `tenant_id` nunca se acepta desde el cuerpo, query string o encabezado arbitrario.

## 3. Flujo de una petición

```text
Petición
  -> middleware global
  -> resolución de guard (web, customer o platform)
  -> resolución de tenant y sucursal
  -> autorización de contexto
  -> ruta / Form Request
  -> acción de dominio
  -> transacción
  -> evento de dominio
  -> respuesta Inertia o JSON
  -> React renderiza página
```

En el panel de plataforma no se resuelve tenant operativo. En el portal público se resuelve tenant y, si aplica, sucursal; no se resuelve membership de personal.

## 4. Mapa de módulos

```text
Plataforma SaaS
├── Tenants y sucursales
├── Planes y versiones
├── Suscripciones y límites
├── Super Admin
└── Auditoría de plataforma

Identidad y acceso
├── Usuarios
├── Memberships
├── Roles y permisos
├── Alcance por sucursal
└── Eventos de autenticación

Operación
├── Catálogo de servicios
├── Barberos
├── Horarios y disponibilidad
├── Agenda y walk-ins
└── Clientes

Transacciones
├── Ventas
├── Pagos, anticipos, parciales y devoluciones
├── Comisiones y liquidaciones
└── Caja

Fidelización
├── Programas y versiones
├── Tarjetas y cuentas
├── Ledger de puntos
├── Recompensas y canjes
└── Promociones y cupones

Comunicación
├── Plantillas
├── Preferencias y consentimientos
└── Entregas

Control transversal
├── Auditoría
├── Idempotencia
├── Archivos privados
└── Reportes y exportaciones
```

## 5. Dependencias entre módulos

```text
Tenants/Branches
  -> Identidad y RBAC
  -> Catálogo y barberos
  -> Clientes
  -> Agenda
  -> Ventas y pagos
  -> Comisiones
  -> Lealtad y promociones

Planes/Suscripciones
  -> límites de tenants y features
  -> no debe depender de agenda para existir

Comunicación
  -> consume eventos de agenda, ventas y lealtad
  -> no debe ser fuente de verdad operativa

Auditoría
  -> observa acciones sensibles de todos los módulos
```

Reglas:

- Tenants y RBAC son fundamentales; ningún módulo operativo debe implementarse antes.
- Agenda depende de servicios, barberos, disponibilidad y clientes.
- Ventas depende de agenda o de una venta directa, pero no debe mezclar la lógica de agenda.
- Comisiones consumen líneas de venta y reglas; no deben calcularse dentro del controlador de pagos.
- Lealtad consume ventas completadas o pagos según la política aprobada; no debe modificar ventas.
- Comunicación consume eventos; no debe ser invocada desde dentro de una transacción larga.
- Reportes consultan proyecciones o vistas; no deben reutilizar formularios ni acciones de escritura.

## 6. Componentes Laravel

### Controladores

Delgados. Reciben una petición validada, delegan en una acción o consulta y devuelven Inertia/JSON. No contienen reglas de precios, disponibilidad, comisiones ni ledgers.

### Form Requests

 Validan forma, tipos, pertenencia al tenant y reglas de entrada. No sustituyen reglas de dominio ni autorización.

### Policies

Autorizan acciones sobre recursos concretos. Combinan permiso, tenant, membership y alcance de sucursal. Se aplican también a recursos anidados.

### Actions

Comandos de dominio con una intención clara: `CreateAppointment`, `RescheduleAppointment`, `RegisterPayment`, `RedeemLoyaltyReward`, `PublishPlanVersion`. Encapsulan transacción, validaciones de estado, idempotencia y eventos.

### Services de dominio

Solo para orquestaciones con varias acciones o cálculos complejos que no pertenecen a una sola entidad: resolución de comisión, cálculo de disponibilidad, aplicación de promociones. No se crearán servicios genéricos tipo `BaseService`.

### Query Objects

Para lecturas complejas de agenda, reportes y conciliación. Deben recibir `TenantContext` y devolver datos ya filtrados. No se usarán repositorios genéricos que oculten Eloquent sin necesidad.

### DTO y Value Objects

- DTO en límites de acciones cuando el payload es grande o compartido.
- `Money` para importes en unidades menores.
- `TenantId`, `BranchId`, `PublicId` cuando aporten seguridad de tipos.
- `DateRange`, `TimeRange` para disponibilidad y solapamientos.

No se adoptarán DTO para cada array pequeño ni una capa de mapeo ceremonial.

### Enums

Estados de cita, pago, suscripción, movimiento de lealtad y tipos de regla deben ser enums cerrados. Los estados persistidos usan valores estables en inglés; la traducción es responsabilidad de presentación.

### Events y Listeners

Eventos dentro de la transacción para hechos ya confirmados. Listeners que escriban en otro agregado deben ser idempotentes y, si son encolados, llevar `tenant_id`. No se usarán eventos para ocultar dependencias críticas ni para reemplazar transacciones.

### Jobs

Todo job con datos de tenant debe incluir `tenant_id`, rehidratar contexto, verificar que la entidad pertenece al tenant y fallar cerrado si falta contexto. Los jobs deben ser idempotentes y reintentables.

### Transacciones

Las operaciones que afectan agenda, pagos, comisiones, lealtad o suscripciones se ejecutan en transacción con bloqueos explícitos. Las llamadas externas se realizan fuera de la transacción o mediante patrón outbox cuando se apruebe.

## 7. Reglas de diseño

1. No lógica de negocio en controladores ni componentes React.
2. No consultas de tenant fuera de un contexto validado.
3. No actualizaciones destructivas de registros financieros, de comisión o de lealtad.
4. No cálculo de dinero con `float`.
5. No autorización basada en el menú o en el frontend.
6. No modelos con decenas de métodos de múltiples dominios.
7. No abstractciones sin una segunda implementación o una necesidad de prueba clara.
8. No eventos que oculten una dependencia obligatoria.
9. No migraciones sin revisión de FKs compuestas e índices por tenant.
10. No jobs, comandos o exportaciones sin contexto de tenant.

## 8. Arquitectura frontend

### Organización recomendada

```text
resources/js/
├── app.tsx
├── pages/                 # entradas Inertia delgadas
├── layouts/               # layouts de app, cliente y plataforma
├── components/
│   ├── ui/                # primitivas visuales
│   ├── forms/             # campos y patrones de formulario
│   └── feedback/          # carga, vacío, error, confirmación
├── features/
│   ├── agenda/
│   ├── clientes/
│   ├── ventas/
│   ├── comisiones/
│   ├── lealtad/
│   └── plataforma/
├── lib/                   # utilidades, formato, permisos visibles
├── types/                 # contratos compartidos
└── css/
```

Las páginas Inertia deben ser finas: reciben props, componen un layout y delegan en componentes de feature. No se debe crear un archivo gigante por módulo ni duplicar formularios entre páginas.

### Formularios y validación

- Validación autoritativa en Laravel con Form Requests.
- Errores de validación por campo mediante props Inertia.
- Validación de cliente solo para feedback inmediato; nunca como frontera de seguridad.
- Formularios idempotentes para pagos, canjes y acciones sensibles.
- Confirmaciones explícitas para cancelar, devolver, ajustar o anular.

### Tipos y permisos visibles

- Tipos de props generados o mantenidos junto al contrato del backend.
- Permisos visibles para ocultar acciones no autorizadas; el backend siempre revalida.
- No enviar datos sensibles que el rol no necesita, aunque la UI los oculte.
- El frontend no decide el tenant ni la sucursal efectiva.

### Estados

Toda pantalla debe definir: carga, vacío, error, sin permisos y éxito. Las mutaciones deben mostrar estado pendiente y evitar doble envío.

### Diseño

El sistema visual parte de los tokens de Fase 0.5: fondo oscuro cálido, tipografía editorial, acento latón, superficies con contraste moderado. Las nuevas pantallas deben reutilizar tokens y componentes, no inventar colores por módulo. Todo texto visible al usuario debe estar en español.

### Accesibilidad

Navegación por teclado, foco visible, etiquetas asociadas, contraste suficiente, mensajes de error anunciables, objetivos táctiles adecuados y ausencia de dependencia exclusiva del color.

## 9. Comunicación entre módulos

Se prioriza comunicación explícita:

- llamadas síncronas a acciones de dominio cuando la operación debe ser consistente;
- eventos internos para efectos secundarios no bloqueantes;
- jobs para notificaciones, reportes y tareas diferidas;
- consultas de lectura para reportes.

No se permite que un módulo actualice tablas de otro sin pasar por su acción o evento. Por ejemplo, pagos no debe escribir directamente en comisiones; publica un evento o invoca la acción de comisiones con idempotencia.

## 10. Observabilidad y errores

- Logs con `tenant_id`, actor, acción y correlation ID.
- No registrar contraseñas, tokens, datos completos de tarjeta, secretos ni PII innecesaria.
- Errores de validación y autorización no deben revelar la existencia de recursos de otro tenant.
- Los errores 404 y 403 deben ser coherentes con la política de no filtrar información.
- Las operaciones financieras y de lealtad deben registrar actor y resultado.

## 11. Límites de esta arquitectura

- No define aún todos los requisitos comerciales.
- No decide impuestos, propinas, multi-moneda ni facturación fiscal.
- No implementa pasarela de pago.
- No define integración contable externa.
- No define aplicación móvil ni API pública.
- No define microservicios.
- No aprueba cambios de producto por sí misma.
