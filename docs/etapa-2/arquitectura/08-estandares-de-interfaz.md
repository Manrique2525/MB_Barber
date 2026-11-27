# Estándares de interfaz frontend (Etapa 2)

## Estado
Documentación de convenciones aplicadas al trabajo frontend actual. No cambia el estado formal de Etapa 3.2 ni inicia Etapa 3.3.

## Principios
- Mantener el stack real: Laravel/Inertia/React/TypeScript/Vite/Tailwind CSS 4.
- No migrar a Vue, no reintroducir jQuery y no duplicar librerías para el mismo problema.
- Preferir tokens semánticos sobre colores fijos por componente.
- No tocar backend, BD, migraciones, esquema, reglas de reservaciones, DST, contratos HTTP ni `.env`.
- No convertir listas cerradas y breves en selects avanzados sin necesidad.

## Estructura de estilos
- `resources/css/app.css` define la paleta de marca, tokens semánticos, estados claros/oscuros y utilidades visiblemente reutilizables.
- Clases base: `.panel`, `.input`, `.label`, `.btn-primary`, `.btn-quiet`, `.btn-danger`, `.table-wrap`, `.table-head`, `.table-cell`, `.eyebrow`, `.display-title`, `.body-copy`.
- Utilidades: `.page-surface`, `.ambient-rule`, `.grid-lines`.
- Reemplazos aplicados: `border-white/` → `border-line/`, `bg-white/` → `bg-surface-soft/`, `divide-white/` → `divide-line/`, `text-ink-950` → `text-accent-ink`, `accent-[#e7c98a]` → `accent-brass-300`.

## Componentes compartidos
- Tema: `resources/js/theme/ThemeProvider.tsx`, `resources/js/components/ui/ThemeSelect.tsx`.
- Selección: `resources/js/components/forms/AdvancedSelect.tsx`.
- Fecha: `resources/js/components/forms/DatePicker.tsx`, `resources/js/lib/date.ts`.
- Encabezados y layout: `PageHeader`, `AppLayout`, `AuthLayout`, `SiteHeader`.

## Formularios Inertia
- Los componentes nuevos son controlados y exponen `onChange` con el valor tipado.
- Cuando el formulario usa `useForm`, se sincroniza con `form.setData`; los inputs ocultos generados por los componentes permiten conservar compatibilidad con envío nativo/FormData.
- Errores y pistas se muestran con `role="alert"` y `aria-describedby`.
- No se inventan campos nuevos ni se cambian nombres de parámetros del backend.

## Accesibilidad
- Etiquetas asociadas mediante `useId`.
- Navegación por teclado en selects, calendario y selector de tema.
- Cierre de popovers con `Escape` y clic fuera.
- Contraste basado en tokens semánticos para ambos temas.
- Sin emojis ni iconos decorativos sin `aria-hidden`.

## Reglas para ampliar componentes compartidos
- Ampliar primero los tipos discriminados del componente; no agregar props opcionales ambiguas para modos incompatibles.
- Mantener la compatibilidad con `useForm` e inputs ocultos antes de cambiar nombres de parámetros.
- Toda superficie interactiva nueva debe tener nombre accesible, estado de foco visible y comportamiento por teclado.
- Los iconos decorativos llevan `aria-hidden="true"`; los controles interactivos no pueden depender de `aria-hidden`.
- Los estados `disabled`, `error` e `invalid` deben resolverse con tokens semánticos del tema.
- Una ampliación debe incluir prueba focalizada, documentación de API y ejemplo de uso en el mismo cambio.
- No agregar dependencias para necesidades ya cubiertas por React, React Select, React Day Picker o date-fns.

## Pruebas
- Framework: Vitest 5.1.1 con jsdom 31.0.1 y Testing Library.
- Configuración: `vitest.config.ts`, `resources/js/tests/setup.ts`.
- Scripts: `npm test`, `npm run test:watch`, `npm run typecheck`, `npm run build`.
- Cobertura actual: 23 pruebas en `theme.test.tsx` (4), `AdvancedSelect.test.tsx` (10) y `DatePicker.test.tsx` (9); todas aprobadas.
- Las pruebas son focalizadas y no conectan a BD ni ejecutan Artisan/SQL.

## Verificación ejecutada
- No quedan clases forzadas `bg-white`, `border-white`, `divide-white`, `text-ink-950` ni `accent-[#e7c98a]` en `resources/js`.
- `npm test`: aprobado (3 archivos, 23 pruebas).
- `npm run typecheck`: aprobado.
- `npm run build`: aprobado (`vite v8.3.8`, `✓ built`).
- `npm run format:check`: aprobado.
- No se ejecutaron PHPUnit, Artisan ni SQL; no hubo conexión a BD.
- Queda pendiente la revisión visual manual en navegador antes de hablar de aceptación funcional completa.
- No cerrar Etapa 3.2 ni iniciar Etapa 3.3 en el informe final.
