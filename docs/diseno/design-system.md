# MB Barber — Sistema visual TailAdmin

**Proyecto:** MB Barber
**Fecha:** 24 de noviembre de 2026
**Alcance:** rediseño visual integral de las superficies Laravel/Inertia/React existentes
**Referencia principal:** TailAdmin React Free
**Estado:** implementado y validado técnicamente, con auditoría de calidad frontend aplicada; pendiente de revisión visual humana y aceptación formal

## Objetivo

Alinear MB Barber con la composición visual de TailAdmin React Free sin cambiar el stack, el backend, la base de datos, los contratos HTTP ni las reglas de negocio.

La referencia fue clonada y analizada en `C:\Users\desoft\AppData\Local\Temp\opencode\tailadmin-react`, commit local `486ed748b21e032a4432effeca4ef3684fa223d3`, versión `2.5.1`. También se capturó la demo pública oficial para comparación. La plantilla sirve solo como referencia; no se ejecutó dentro del proyecto ni se incorporó como dependencia.

Fuentes oficiales:

- Repositorio: `https://github.com/TailAdmin/free-react-tailwind-admin-dashboard.git`
- Demo: `https://tailadmin.com/react`
- Demo gratis: `https://free-react-demo.tailadmin.com/`
- Documentación: `https://tailadmin.com/docs`

La edición gratuita incluye un dashboard, 35+ componentes, 50+ UI elements, Figma básico y soporte comunitario. No se presentan como incluidos los dashboards, componentes ni recursos de la edición Pro.

## Principios aplicados

- Tomar TailAdmin como dirección visual, no como migración tecnológica.
- Mantener Laravel 13, Inertia 3, React 19, TypeScript 5.9, Vite 8 y Tailwind CSS 4.
- Reutilizar componentes propios en lugar de importar `App.tsx`, rutas, i18n ni librerías de la plantilla.
- Conservar funcionalidad real: filtros, selección remota, fechas, temas, permisos y navegación Inertia.
- No mostrar métricas de ventas, citas ni gráficas inventadas.
- No introducir React Router, CRA, Next.js, jQuery, Vue ni Bootstrap.
- No aplicar decisiones visuales de la referencia anterior; el sistema visual pasa a ser TailAdmin.

## Inventario de la referencia

El checkout local contiene 433 archivos en `src`, 191 páginas, 62 componentes, 159 iconos y 113 archivos públicos. La documentación interna del repo no es un inventario exacto; el análisis se basó en archivos reales.

Estructura confirmada:

- `src/index.css`: tokens visuales, Outfit, breakpoints `2xsm`, `xsm`, `3xl`, colores `brand`/`gray`, sombras `theme-*`, modo oscuro por clase `dark`.
- `src/components/layout/app-layout/`: sidebar, header, dropdowns y datos de navegación.
- `src/components/ui/`: botones, badges, inputs, tablas, cards, alertas, modales y elementos de UI.
- `src/pages/dashboard`: dashboard Electrónica/ecommerce con datos de demostración.
- `src/pages/forms`, `src/pages/tables`, `src/pages/auth`: formularios, tablas y autenticación de ejemplo.
- La app usa Vite, React, Tailwind CSS 4 CSS-first, React Router, Helmet, i18n y Base UI. Ninguna de esas dependencias de enrutamiento/i18n/UI se trasladó a MB Barber.

## Matriz TailAdmin vs MB Barber

| Elemento TailAdmin | Implementación MB Barber | Estado |
|---|---|---|
| Sidebar fijo con grupos, iconos y activo | `resources/js/layouts/AppLayout.tsx`, `NavIcon.tsx`, `.nav-item`, `.nav-item-active` | Adaptado |
| Sidebar colapsable y drawer móvil | `AppLayout.tsx`, `Ctrl/Cmd+B`, `mb-sidebar-collapsed` | Adaptado |
| Header compacto con breadcrumb y menú de usuario | `AppLayout.tsx`, `.main-navbar`, `ThemeSelect` | Adaptado |
| Cards y stat cards | `Card.tsx`, `StatCard.tsx`, `.tail-card`, `.tail-metric-icon` | Adaptado |
| Dashboard de 12 columnas | `resources/js/pages/App/Dashboard.tsx` | Rediseñado con datos reales |
| Tablas densas | `.table-wrap`, `.table-head`, `.table-row`, `.table-cell`, `Pagination.tsx` | Adaptado |
| Formularios y controles | `FormField.tsx`, `.input`, `.textarea`, `.btn-*`, `input`, `textarea` | Adaptado |
| Select con búsqueda remota | `AdvancedSelect.tsx`, menú `.popover-surface` | Integrado sin cambios de contrato |
| Datepicker | `DatePicker.tsx`, popover `.popover-surface` | Integrado sin cambios de contrato |
| Badges y estados | `StatusBadge.tsx`, `StatusPill.tsx`, `.status-*` | Unificado |
| Empty states | `EmptyState.tsx`, `.empty-state` | Adaptado |
| Dropdowns/modales/popovers | Menú de usuario, drawer, portal y `.modal-surface` | Adaptado sin Base UI |
| Auth card centrado | `AuthLayout.tsx`, `Login.tsx`, `ForgotPassword.tsx`, `ResetPassword.tsx`, `SelectTenant.tsx` | Adaptado |
| Superficies públicas | `PublicLayout.tsx`, `SiteHeader.tsx`, `SiteFooter.tsx`, `Welcome.tsx` | Adaptado |
| Temas claro/oscuro/sistema | `theme.ts`, `ThemeProvider.tsx`, `app.blade.php`, `app.css` | Adaptado a `data-theme` |

### Componentes estudiados e incorporados

- Layout, sidebar, header, menú de usuario, drawer, breadcrumbs, colapso de sidebar.
- Cards, stat cards, tablas, badges, botones, inputs, textareas, alertas/flash, estados vacíos, paginación.
- Formularios, selects, datepickers, autenticación, páginas de error y superficies públicas.
- Tokens de color, tipografía, radios, sombras, breakpoints y modo oscuro.

### Componentes adaptados sin dependencias nuevas

- Los componentes React propios conservan nombres y contratos; solo cambiaron clases y composición visual.
- No se instaló `@base-ui-components/react`, `react-router`, `react-helmet`, `i18next`, ApexCharts ni otras dependencias de TailAdmin.
- No se copiaron assets, iconos ni imágenes de la plantilla.

### Componentes descartados deliberadamente

- Dashboards Pro: Analytics, Ecommerce adicional, Marketing, CRM, SaaS, etc.
- Widgets de ventas, ingresos, pedidos, gráficas y datos falsos del demo.
- React Router, Helmet e i18n de la plantilla; MB Barber usa Inertia, `<Head>` y textos en español del proyecto.
- Cualquier cambio de backend, BD, permisos o contratos HTTP para “hacer coincidir” la demo.

## Sistema de tokens

Fuente de verdad: `resources/css/app.css`.

### Paleta TailAdmin

| Token | Light | Dark |
|---|---:|---:|
| `--color-brand-50` | `#ecf3ff` | `#ecf3ff` |
| `--color-brand-400` | `#7592ff` | `#7592ff` |
| `--color-brand-500` | `#465fff` | `#465fff` |
| `--color-brand-600` | `#3641f5` | `#3641f5` |
| `--color-gray-50` | `#f9fafb` | `#f9fafb` |
| `--color-gray-200` | `#e5e7eb` | `#e5e7eb` |
| `--color-gray-300` | `#d0d5dd` | `#d0d5dd` |
| `--color-gray-500` | `#667085` | `#667085` |
| `--color-gray-700` | `#344054` | `#344054` |
| `--color-gray-800` | `#1d2939` | `#1d2939` |
| `--background` | `#f9fafb` | `#101827` |
| `--surface` | `#ffffff` | `#182030` |
| `--foreground` | `#344054` | `#e5e7eb` |
| `--border` | `#e5e7eb` | `#1f2937` |
| `--primary` | `#465fff` | `#7592ff` |

### Forma y tipografía

- `font-family`: `Outfit, ui-sans-serif, system-ui, sans-serif`.
- Breakpoints: `2xsm: 375px`, `xsm: 425px`, `sm`, `md`, `lg`, `xl`, `3xl: 2000px`.
- Radios: controles `10px`, superficies y paneles `12px`, cards TailAdmin `16px`, pills `999px`.
- Sombras: `--shadow-theme-xs/sm/md/lg/xl` con base `rgb(16 24 40 / …)`.
- Sidebar: `290px` expandido, `90px` colapsado.
- Header: `h-16` (`64px`); main nav inner `max-w-[92rem]`.
- Botones: `h-10`, `rounded-[10px]`, `text-sm font-medium`.
- Inputs: `rounded-[10px]`, `border-gray-300`, `shadow-theme-xs`, `focus:ring-3 focus:ring-brand-500/20`.
- Tablas: thead `text-xs uppercase text-gray-500`, celdas `px-5 py-4 text-sm`.
- Modo oscuro: `@custom-variant dark (&:where([data-theme='dark'], [data-theme='dark'] *))`.
- `meta[name="theme-color"]` y barra de progreso Inertia alineados con TailAdmin.

### Correcciones relevantes

- Se eliminaron la hoja de estilos anterior y sus alias visuales obsoletos; las tarjetas usan únicamente `.tail-card`.
- `.tail-card` usa `rounded-2xl`, `border-gray-200`, `bg-surface`, `shadow-theme-sm` y `dark:bg-white/3`.
- Se conservan alias genéricos de contenedor/título (`site-container`, `page-title`) como helpers internos, ahora definidos con tokens TailAdmin.
- Inertia 3 expone la URL en `usePage().url`, no en `props.url`; la navegación activa y el header público usan esa fuente.
- `date-fns@4.4.0` no exporta `date-fns/locale/es-MX`; `DatePicker` usa `es` desde `react-day-picker/locale/es` con `code: 'es-MX'`.
- Las variables `--*-rgb` se conservan para componentes que construyen colores con transparencia.
- No se añadieron comentarios ni dependencias nuevas durante la conversión.

## Shell autenticado

- Sidebar fijo por tenant con grupos `ESPACIO DE TRABAJO`, `OPERACIÓN` y `CONFIGURACIÓN`.
- Navegación filtrada por `permissions`, `permission` y `anyPermissions`; activa calculada con `usePage().url`.
- Footer del sidebar con tenants, roles, permisos, idioma y moneda disponibles.
- Drawer móvil con overlay; sidebar desktop oculto por debajo de `xl`.
- El drawer móvil es `role="dialog"` con `aria-modal="true"`, foco inicial en `Cerrar navegación`, trap de Tab, Escape y retorno al botón `Abrir navegación`.
- Skip link `Saltar al contenido principal` apunta a `#contenido`, ubicado en `<main>` con `tabIndex={-1}`.
- Colapso con botón y `Ctrl/Cmd+B`; persistencia en `mb-sidebar-collapsed`.
- Header con tenant activo, breadcrumb, `ThemeSelect`, enlace condicional a `/sistema` y menú de usuario.
- Contenido principal con `px-4 pt-4 pb-6 sm:px-6 md:pt-6`.
- Dashboard compuesto por stats reales, actividad real, estado de módulos y estados pendientes explícitos.

## Superficies públicas y de autenticación

- `Welcome.tsx`: navbar/footer compactos, cards TailAdmin, grid de 12 columnas y sin capas editoriales de la referencia anterior.
- `SystemStatus.tsx`: cards, tablas y badges TailAdmin; no expone credenciales.
- `Error.tsx`: número de estado grande, card centrado y `ButtonLink` con tokens TailAdmin.
- `AuthLayout.tsx`, `Login.tsx`, `ForgotPassword.tsx`, `ResetPassword.tsx` y `SelectTenant.tsx`: card centrado, fondo TailAdmin, mismos controles y `ThemeSelect`.
- `SiteHeader.tsx` y `SiteFooter.tsx`: altura `h-16`, menú móvil, selector de tema y enlaces condicionales.
- `Wordmark.tsx`: usa el logo oficial único en `/images/brand/mb-barber-logo.jpg`, sin texto duplicado; mantiene la proporción `1408x768` con `object-contain` dentro de una placa `#1D2025`.
- El encabezado público usa `lg` para navegación y acciones, con menú móvil/tablet; el favicon `favicon.ico` se deriva del mismo logo en tamaños `16/32/48/64` sin recortes.

## Componentes y módulos

- Componentes base: `Card`, `StatCard`, `PageHeader`, `StatusBadge`, `EmptyState`, `FormField`, `Pagination`, `DeleteButton`, `ButtonLink`, `ThemeSelect`, `Wordmark`.
- Selectores/estado: `AdvancedSelect`, `DatePicker`, `StatusCard`, `StatusPill`, `TechCard`.
- Formularios adaptados: `BranchForm`, `ServiceForm`, `BarberForm`, `CustomerForm`, `Login`, `ForgotPassword`, `ResetPassword`, `SelectTenant`, `BookingSettings/Edit` y formularios Create/Edit.
- Índices/módulos adaptados: `Branches`, `Customers`, `Barbers`, `Services`, `Audit`, `Schedules`, `TimeOffs`, `Availability`, `Tenant/Settings`.
- `Barbers/Show.tsx` usa cards TailAdmin, `dl` denso y `StatusBadge`.
- `AdvancedSelect` conserva búsqueda local/remota, `AbortController`, descarte de respuestas obsoletas, single/multiple, clear, portal, ARIA e inputs ocultos. El debounce es configurable con `debounceMs` y por defecto sigue siendo 300 ms. Las opciones con `disabled: true` ahora se bloquean mediante `isOptionDisabled`.
- `DatePicker` conserva `YYYY-MM-DD`, locale `es-MX`, rangos, restricciones, portal, sin conversión UTC y cierre de rango solo si el segundo día difiere. Incorpora estado `loading`, icono de calendario, botón de limpieza, `aria-busy` y formatos de visualización localizados con `formatDisplayDate`.

## Sistema de interacción

### Filosofía

- Las interacciones usan dependencias maduras ya alineadas con React: `sweetalert2` para diálogos/toasts, `react-select` para selects2-like y `react-day-picker` para fechas.
- No se usa jQuery, Select2 tradicional, Bootstrap Modal ni ventanas nativas `alert`/`confirm`.
- Toda interacción respeta los tres temas (`claro`, `oscuro`, `sistema`) mediante tokens TailAdmin y variables ya existentes.
- El backend, los contratos HTTP, permisos, BD, reglas de reservaciones y DST permanecen intactos.

### Confirmaciones

- `resources/js/services/alerts.ts` centraliza `Swal.fire`, `confirmDelete` y `confirmAction` sin wrappers innecesarios.
- SweetAlert2 y `sweetalert2.min.css` se cargan con `import()` desde `getSwal()`; no forman parte del CSS/JS inicial.
- `confirmDelete()` y `confirmAction()` usan `icon: 'warning'`, `showCancelButton`, `buttonsStyling: false`, `reverseButtons`, `focusCancel: true` y clases `swal-tail-*`.
- La acción solo se ejecuta en `onConfirm` después de que el usuario confirma. `confirmDelete` bloquea eliminaciones duplicadas mientras una request está en curso.
- `DeleteButton` construye el contexto con `resource`, `gender` y `label`, por ejemplo `¿Eliminar esta sucursal?` y `Se eliminará "Sucursal Centro". Esta acción no se puede deshacer.`
- `DeleteButton` deshabilita el botón durante la petición y usa `settled` + `onFinish` para no dejar promesas pendientes si la request termina sin `onSuccess` ni `onError`.
- El toggle de `Barbers/Index.tsx` usa `confirmAction` en lugar de `window.confirm`.
- Índices integrados con `DeleteButton`: `Branches`, `Customers`, `Barbers`, `Services`, `Schedules` y `TimeOffs`.
- El mensaje de éxito del servidor se muestra como toast solo después de `onSuccess`; `flash.error` o errores de validación muestran toast de error.
- `normalizeError` solo muestra mensajes de `UserFacingError` o strings explícitos; los errores técnicos se sustituyen por un mensaje genérico en español.

API mínima:

```tsx
await confirmDelete({
    title: '¿Eliminar este cliente?',
    description: 'Se eliminará "Ana López". Esta acción no se puede deshacer.',
    onConfirm: async () => {
        router.delete(href, { preserveScroll: true });
        return 'Cliente eliminado.';
    },
});
```

### Notificaciones

- `showSuccess`, `showError`, `showWarning`, `showInfo` y `showToast` devuelven promesas y usan toasts de SweetAlert2 con posición configurable, duración por tono y clase de icono por tono (`swal-tail-icon-success`, `-error`, `-warning`, `-info`).
- `FlashMessages` mantiene el banner persistente para mensajes normales, pero no duplica mensajes ya anunciados por toast.
- `markFlashAnnounced`, `isFlashAnnounced`, `clearAnnouncedFlashMessages` y `resetAlertState` sincronizan el dedupe entre toast y banner; `app.tsx` limpia los anuncios en `router.on('before', ...)`.
- El color de la barra de progreso de Inertia se alinea con `brand-500` (`#465fff`).

### AdvancedSelect

- API principal: `options`, `value`, `onChange`, `label`, `placeholder`, `name`, `isMulti`, `isClearable`, `isSearchable`, `isDisabled`, `isLoading`, `error`, `hint`, `loadOptions`, `debounceMs`, `searchErrorMessage` y `noResultsMessage`.
- Búsqueda local: filtra por `label` sin petición.
- Búsqueda remota: usa debounce configurable, `AbortController`, descarte de respuestas obsoletas, indicador propio y mensaje de error accesible si falla la carga.
- `loading` deshabilita el control, muestra `Cargando...` y expone `aria-busy`.
- `error` y errores remotos aplican borde rojo, `role="alert"` y `aria-invalid`.
- Single y multiple generan inputs ocultos con `name` para integrarse con `useForm` sin cambiar contratos.
- El dropdown se renderiza en portal para evitar recortes por `overflow`, con estilo TailAdmin, soporte claro/oscuro y `zIndex: 1080`.
- `required` agrega `aria-required` al input interno y el marcador accesible `(obligatorio)`; `error` y errores remotos también alimentan `aria-describedby`.
- El control usa `focus-within` con anillo de 2 px en `--color-focus-ring` sin ocultar el foco del teclado.
- Uso real verificado: `BarberForm`, `Audit`, `Availability`, `Schedules`, `TimeOffs`, filtros relacionados y `BookingSettings/Edit` para intervalo y modo de asignación.

### DatePicker

- API principal: `value`, `defaultValue`, `onChange`, `mode: 'single' | 'range'`, `name`, `nameFrom`, `nameTo`, `minDate`, `maxDate`, `disabledDates`, `disabled`, `loading`, `displayFormat`, `label`, `hint`, `error` y `placeholder`.
- El valor serializado siempre es `YYYY-MM-DD`; no se convierte a UTC ni se altera por zona horaria.
- El rango usa `DateRangeValue { from, to }`, con `nameFrom` y `nameTo` para formularios Inertia.
- `loading` deshabilita el trigger, bloquea navegación del calendario, muestra spinner y expone `aria-busy`.
- El botón `Limpiar fecha` y el pie del popover usan la misma función de limpieza, respetando controlado/no controlado.
- El calendario usa portal con `zIndex: 1080`, posicionamiento bajo/arriba según viewport, locale `es-MX`, cierre con `Escape`, clic fuera y navegación por teclado.
- `react-day-picker/style.css` se importa dentro del componente, por lo que viaja en el chunk de DatePicker y no en el CSS inicial.
- Uso real verificado: `Audit`, `Availability`, `Schedules` y filtros de fecha. `TimeOffs` conserva `datetime-local` porque necesita fecha y hora.

### Accesibilidad y temas

- Diálogos y toasts conservan contraste, foco, `role` y anuncios de estado; la confirmación pone foco en `Cancelar`.
- Selects y fechas exponen `label`, `aria-invalid`, `aria-describedby`, `aria-busy`, `aria-required` cuando aplica y navegación por teclado.
- `FormField` centraliza `htmlFor`, error con `role="alert"`, hints con id y marcador `(obligatorio)` para lectores de pantalla; los botones de envío muestran `Guardando...`, `Agregando...` o `Registrando...` con `aria-busy`.
- El foco visible usa `outline: 2px solid var(--color-focus-ring)` y `outline-offset: 2px`; el skip link no interpola `outline-color` para evitar un anillo blanco transitorio.
- Las tablas de índices y superficies públicas usan `<caption className="sr-only">` y `th[scope="col"]`.
- Los estados de carga de consultas usan `role="status"`; los errores de disponibilidad se muestran con texto seguro y sin stack traces, SQL ni mensajes técnicos del backend.
- `prefers-reduced-motion: reduce` se aplica desde `@layer base` para desactivar animaciones incluso frente a reglas `!important` de componentes; `swal-tail-fade-in/out` quedan sin animación.
- Las clases `swal-tail-*` usan superficies, bordes, textos y sombras de TailAdmin; los iconos de toast se distinguen por tono sin colores fijos que rompan modo oscuro.
- No se sustituye `ThemeProvider`, `ThemeSelect`, `mb-barber-theme` ni el anti-FOUC de `app.blade.php`.

## Compatibilidad y exclusiones

- Durante la migración visual no se agregaron ni eliminaron dependencias. Para el sistema de interacción se instaló únicamente `sweetalert2@11.26.26` con `--save-exact`; `react-select`, `react-day-picker` y `date-fns` ya estaban presentes.
- No se migró a CRA, Next.js, Vue, jQuery, Bootstrap, React Router ni i18n de la plantilla.
- No se sustituyó Inertia ni Tailwind CSS 4.
- No se modificaron backend de negocio, BD, migraciones, seeders, `.env`, configuraciones protegidas ni reglas DST/reservaciones.
- No se ejecutaron Artisan, migraciones, SQL ni pruebas que modifiquen BD.
- No se cambiaron permisos ni contratos HTTP para ocultar respuestas 403.
- `/availability` y `/booking-settings` devolvieron 403 durante la validación visual con los usuarios probados; el estado se documenta, no se corrige cambiando autorización.
- `schedules` y `timeoffs` tienen superficies adaptadas, pero no se inventaron rutas nuevas.
- `database/seeders/Stage2IntegrationSeeder.php:28-29` conserva `Barber?a Alfa` / `Barber?a Beta`; `ensureTenant()` en `:57-66` reescribe esos nombres. No se modificó por requerir autorización.
- No se modificó `docs/etapa-3/agenda-reservaciones/41-matriz-ejecutiva-decisiones-propietario.md`.
- Etapa 3.2 sigue pendiente de aceptación formal; D-08/D-15/D-20 permanecen `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`; Etapa 3.3 no iniciada.
- No se realizaron commits, push ni despliegues.

## Diferencias deliberadas respecto a TailAdmin

| TailAdmin referencia | MB Barber |
|---|---|
| React Router e i18n | Inertia 3, `<Head>` y textos en español del proyecto |
| Base UI y Helmet | Componentes propios y `<Head>` existente |
| Dashboard ecommerce con ventas y gráficas | Datos operativos reales y módulos pendientes explícitos |
| Imágenes y assets del template | Iconos SVG/`lucide-react` propios; sin assets copiados |
| Edición Pro | Solo patrones Free; nada de Pro |
| Plantilla ejecutada | Repo analizado y demo pública capturada; plantilla no integrada |

## Validaciones

| Comando / comprobación | Resultado |
|---|---|
| `npm run format` | Ejecutado; archivos CSS/TSX reformateados |
| `npm run format:check` | `All matched files use Prettier code style!` |
| `npm run typecheck` | `tsc --noEmit` sin errores |
| `npm test` | `Test Files 9 passed (9)`, `Tests 56 passed (56)` |
| `npm run build` | Correcto; 1126 módulos; CSS inicial `app-DaZUEDOO.css` 93.63 kB / gzip 14.19 kB, CSS dinámico `DatePicker-Chw94eNX.css` 7.96 kB / gzip 1.63 kB y `sweetalert2-DmHed3W8.css` 29.52 kB / gzip 4.98 kB; JS inicial `app-D-K9CGmf.js` 367.13 kB / gzip 114.69 kB |
| `curl https://tailadmin.com/react` | `200` |
| `curl https://free-react-demo.tailadmin.com/` | `200` |
| `curl http://localhost:8000` | `200` |
| Audit TailAdmin light | `bodyBackground rgb(249,250,251)`, `font Outfit`, `sidebarWidth 290`, `activeNav rgb(70,95,255)` |
| Audit TailAdmin dark | `bodyBackground rgb(16,24,40)`, `sidebarBackground rgb(16,24,40)`, `activeNav rgb(117,146,255)` |
| Audit MB light | `bodyBackground rgb(249,250,251)`, `sidebarWidth 290`, `primaryButtonBackground rgb(70,95,255)`, `cardRadius 16px` |
| Audit MB dark | `bodyBackground rgb(16,24,39)`, `sidebarBackground rgb(24,32,48)`, `primaryButtonBackground rgb(70,95,255)` |
| Audit MB responsive | 1440, 1280, 768 y 390 sin `overflowX`; sidebar desktop `0×0` en móvil con drawer disponible |
| Audit interacción light | confirmación `rgb(255,255,255)`, radio `16px`, tipografía `Outfit`, cancelación sin eliminar |
| Audit interacción dark | confirmación `rgb(24,32,48)`, radio `16px`, tipografía `Outfit` |
| Audit interacción móvil | confirmación visible a 390 px y cancelada sin eliminar |
| Audit select | 1 combobox, 1 listbox, 2 opciones, menú `rgb(255,255,255)` |
| Audit calendario | 1 diálogo, 1 grid, 42 días hábiles visibles, meses `enero`–`abril`, weekdays `LU…DO`, limpieza funcional |
| Audit toast | `swal2-toast swal-tail-toast`, fondo `rgb(255,255,255)`, título visible |
| Auditoría funcional | 27 páginas, 13 formularios, 9 eliminaciones, 23 selectores, 11 campos fecha/hora; sin `window.confirm` |
| CDP final responsive/tema | 1440, 768 y 390 sin `overflowX` en claro, oscuro, sistema-claro y sistema-oscuro; 12 capturas en `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final` |
| CDP calidad frontend | Skip link, foco `rgb(70,95,255)`, drawer con Escape/restore, tablas con caption/scope, portal `zIndex: 1080`, movimiento reducido sin animación y `overflowX: 0` en 1440 claro/390 oscuro |
| Documentación de auditoría | `docs/diseno/auditoria-integracion-componentes.md` y `docs/diseno/auditoria-calidad-frontend.md` |

## Evidencia visual

Capturas y audit generados con Chrome headless/CDP, sin Artisan:

- `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-tailadmin-compare.mjs`
- `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-tailadmin-reference-fix.mjs`
- `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-tailadmin-audit.mjs`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\report.json`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\tail-dashboard-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\tail-dashboard-1440-dark.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\tail-sidebar-1440.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\tail-header-1440.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\tail-form-elements-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\tail-basic-tables-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\tail-signin-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\mb-dashboard-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\mb-dashboard-1440-dark.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\mb-sidebar-1440.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\mb-header-1440.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\mb-branch-form-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\mb-login-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\tailadmin\tailadmin\mb-login-390-dark.png`

Interacción posterior (SweetAlert2, AdvancedSelect y DatePicker):

- `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-interactions.mjs`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\report.json`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\confirmation-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\toast-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\select-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\calendar-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\confirmation-1440-dark.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\confirmation-390-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\select-390-light.png`

La confirmación se abrió y se canceló en clientes; no se ejecutó ninguna eliminación ni escritura en BD. El toast se verificó visualmente inyectando solo en el navegador el bundle local de `sweetalert2`, sin cambios en código fuente ni dependencias adicionales. El calendario se abrió, se seleccionó un día y se limpió sin guardar datos.

La auditoría funcional posterior repitió la verificación y agregó `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-final-audit.mjs`, `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\report.json` y 12 capturas de dashboard en 1440×900, 768×1024 y 390×844 para claro, oscuro, sistema-claro y sistema-oscuro. El informe detallado está en `docs/diseno/auditoria-integracion-componentes.md`.

La auditoría de calidad frontend agregó `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-quality-audit.mjs`, `C:\Users\desoft\AppData\Local\Temp\opencode\shots\quality\report.json` y capturas de foco, drawer, formularios, tablas, portal, movimiento reducido y responsive en 1440 claro y 390 oscuro. El informe detallado está en `docs/diseno/auditoria-calidad-frontend.md`. `/availability` devolvió 403 con el usuario de prueba; el portal se verificó en `/audit`, que usa los mismos componentes.

Limitación: el modelo no puede inspeccionar imágenes adjuntas. Las capturas y el DOM audit son evidencia técnica capturada, pero la aprobación visual final requiere revisión humana.

La salida de PowerShell/CDP muestra mojibake en algunos acentos (`barber?as`, `membres??a`) y bytes literalmente `?` en nombres del seeder; no debe interpretarse como un único defecto de codificación de la aplicación. El diagnóstico confirmado es el `?` literal en `Stage2IntegrationSeeder.php`.

## Informe de 18 puntos

| # | Punto | Resultado |
|---|---|---|
| 1 | Repositorio TailAdmin inspeccionado | Cumplido |
| 2 | Versión, licencia y alcance Free/Pro documentados | Cumplido |
| 3 | Estructura y archivos reales de la referencia inventariados | Cumplido |
| 4 | Demo pública oficial verificada y capturada | Cumplido |
| 5 | Stack existente conservado | Cumplido |
| 6 | Dependencias controladas; solo SweetAlert2 agregado para interacción | Cumplido |
| 7 | Inertia y React sin React Router/CRA/Next | Cumplido |
| 8 | Tokens Tipografía/colores/radios/sombras TailAdmin aplicados | Cumplido |
| 9 | Layout, sidebar, header y navegación adaptados | Cumplido |
| 10 | Dashboard y módulos autenticados rediseñados | Cumplido |
| 11 | Componentes, tablas, formularios, selects2-like, fechas y alertas adaptados | Cumplido |
| 12 | Auth, error y superficies públicas rediseñadas | Cumplido |
| 13 | Temas claro/oscuro/sistema alineados | Cumplido |
| 14 | Datos reales y ausencia de métricas inventadas | Cumplido |
| 15 | Formato, typecheck, tests y build | Cumplido |
| 16 | Evidencia CDP/capturas y limitación visual documentada | Cumplido con condición |
| 17 | Backend, BD, permisos y Stage 3.2 intactos | Cumplido |
| 18 | Documentación, exclusiones y siguiente paso definidos | Cumplido |

## Conclusión

El rediseño, el sistema de interacción y la calidad frontend posterior quedan **LISTOS PARA REVISIÓN HUMANA**. La implementación y las validaciones automáticas están completas: 56/56 pruebas, typecheck, formato, build, CDP de integración y CDP de calidad. No se ha cerrado Etapa 3.2, no se han modificado backend/BD/seeders y no se han creado commits. El siguiente paso es revisar las capturas de TailAdmin, interacción y calidad, confirmar la aceptación visual y decidir formalmente la continuación de Etapa 3.3.
