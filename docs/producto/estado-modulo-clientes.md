# Estado del módulo de clientes

## Implementado

- La identidad global sigue siendo `users`; `customers` permanece como perfil operativo por tenant.
- Un perfil de cliente puede vincularse a cualquier usuario global sin exigir membresía de equipo en la barbería.
- Un usuario global puede tener como máximo un perfil por tenant; el invitado conserva `user_id = NULL`.
- Correo y teléfono se normalizan e indexan por tenant, sin unicidad global de cliente.
- La detección de duplicados usa correo, teléfono y nombre dentro del tenant; nunca fusiona automáticamente.
- La fusión es administrativa, transaccional, auditada, con motivo y clave de idempotencia; el origen se conserva como referencia redirigida.
- La fusión bloquea cuentas globales distintas y dos tarjetas hasta resolver las decisiones pendientes.
- Existe una tarjeta virtual por `(tenant_id, customer_id)`, con token opaco, hash almacenado, QR de un solo uso visual y rotación.
- El catálogo de programas de lealtad permite varios programas por tenant y se administra solo con `tenant.update`.
- El portal del cliente usa un guard aislado, sin permisos ni sesiones administrativas; solo permite elegir explícitamente una barbería vinculada.

## Pendiente por decisión

- D-15 continúa pendiente. No se crea una tabla global de clientes, ni una tarjeta global por persona, ni una vista consolidada de datos operativos entre barberías. La continuidad entre barberías se resuelve con la identidad global `users` y perfiles tenant independientes.
- D-08 continúa pendiente. No hay reglas de puntos, devengo, vencimiento, saldos, canjes ni consolidación de saldos durante una fusión.
- D-09 continúa pendiente. No hay promociones ni cupones.
- D-20 tiene aprobación parcial. No hay ejecución de retención, borrado, anonimización ni exportación de datos personales.
- El registro público y la verificación de cuentas de cliente no se habilitan porque D-15 no está resuelta.
- No se crearon identidades demo ni cuentas reales.

## Referencias

- `docs/fase-0.6.2/02-decisiones-aprobadas.md:334-343` — D-07, tarjeta única por cliente y barbería.
- `docs/fase-0.6.2/02-decisiones-aprobadas.md:402-438` — D-14, identidad, unicidad y perfiles por tenant.
- `docs/fase-0.6.2/02-decisiones-aprobadas.md:449-507` — D-14, fusión administrativa, auditada y limitada.
- `docs/fase-0.6.2/03-decisiones-pendientes-y-condiciones.md:950-967` — D-08, D-15 y D-20 pendientes o parciales.
- `docs/fase-0.6/04-identidad-roles-y-permisos.md:219-225` — Portal del cliente sin datos cruzados ni permisos internos.
- `docs/producto/propuesta-resolucion-d20-retencion-eliminacion-datos.md:765-804` — D-20, marco aprobado y ejecución pendiente.
