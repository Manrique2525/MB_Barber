# Dashboard y estados (Etapa 2 / B.1)

## Implementación
- **Backend (`DashboardController`):** requiere `tenant.view`; calcula métricas reales disponibles (clientes, servicios, sucursales, miembros activos). Métrica de barberos activos usa tabla `barbers` cuando está disponible (`is_active` por tenant) con fallback a membresías activas de rol `staff` si el módulo no está migrado/disponible.
- **Estados:** tarjetas con `ready|empty|pending_module`, sin datos ficticios; CTAs contextuales según permisos (barberos/servicios/clientes/configuración). Módulos no disponibles (ventas, citas) se muestran como pendientes.
- **Actividad reciente:** últimos eventos de `audit_logs` del tenant solo si el usuario tiene `audit.view`; si la tabla no está disponible se expone `recent_activity_status=unavailable` con mensaje claro.
- **Frontend (`resources/js/pages/App/Dashboard.tsx`):** renderiza estados `ready/empty/pending_module/unavailable`, actividad restringida/no disponible/sin datos, y contexto operativo. Contrato tipado en `resources/js/types/index.ts`.

## Pendientes
- Verificación visual/responsive en navegador no ejecutada; typecheck/build aprobados.
- Métricas adicionales dependerán de módulos futuros (no inventadas).
