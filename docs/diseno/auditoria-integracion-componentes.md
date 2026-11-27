# MB Barber — Auditoría funcional de integración de componentes

**Proyecto:** MB Barber
**Fecha:** 24 de noviembre de 2026
**Alcance:** integración funcional global de `SweetAlert2`, `DeleteButton`, `AdvancedSelect`, `DatePicker`, temas y validación Inertia/Laravel en las superficies React/TSX existentes
**Estado:** correcciones aplicadas y validadas técnicamente; pendiente de aceptación visual humana y formal de Etapa 3.2

## Objetivo

Verificar que los componentes interactivos ya implementados estén realmente conectados en todas las páginas y formularios de MB Barber, sin rediseñar TailAdmin, reimplementar componentes que ya funcionan ni modificar backend, base de datos, permisos, contratos HTTP, reglas de reservaciones, DST o variables de entorno.

La auditoría se hizo en dos fases:

1. Inspección inicial de solo lectura sobre páginas, layouts, componentes, rutas y documentación.
2. Corrección únicamente de las brechas de integración detectadas, con pruebas frontend y documentación.

## Límites respetados

- No se modificaron controladores, modelos, migraciones, seeders, base de datos ni `.env`.
- No se ejecutaron Artisan, migraciones, SQL ni pruebas que modifiquen BD.
- No se cambiaron permisos ni contratos HTTP para ocultar respuestas 403.
- No se agregaron dependencias nuevas; SweetAlert2 ya estaba instalado en la fase anterior.
- No se usó jQuery, Select2 tradicional ni `window.confirm`.
- No se crearon commits, push ni despliegues.
- No se cerró Etapa 3.2 ni se inició Etapa 3.3.
- No se ejecutaron eliminaciones reales durante la verificación visual; las confirmaciones se cancelaron.
- No se copiaron credenciales locales a este documento ni a evidencia versionada.

## Inventario real

El conteo se realizó sobre archivos TSX de producción. Los totales con distinto alcance se mantienen separados para no inventar cobertura.

| Elemento | Conteo | Observación |
|---|---:|---|
| Páginas | 27 | 4 auth, 1 dashboard, 3 branches, 3 customers, 4 barbers, 3 services, 1 schedules, 1 timeoffs, 1 availability, 1 audit, 1 tenant/settings, 1 booking-settings, 1 system/status, 1 welcome, 1 error |
| Formularios reales | 13 | Incluye formularios de recursos, horarios, ausencias y configuración |
| Acciones de eliminación | 9 | 7 `DeleteButton` + 2 acciones detectadas inicialmente con `router.delete`; las de horarios/ausencias ya usaban `DeleteButton`, y el toggle de barberos usaba confirmación nativa |
| Selectores en páginas | 23 | 9 `AdvancedSelect` y 14 `<select>` nativos |
| Filtros / formularios / configuración con selector | 7 / 12 / 4 | Clasificación de los 23 selectores de páginas |
| JSX `<AdvancedSelect>` en producción | 15 | 14 single y 1 multi en 7 archivos; el conteo superior al de páginas incluye componentes de formulario y configuración |
| JSX `<DatePicker>` en producción | 4 | 3 single y 1 range en 3 páginas |
| Campos de fecha | 6 | 5 `DatePicker` + 1 `datetime-local` |
| Campos fecha/hora | 11 | 5 date, 5 datetime-local, 1 rango |
| Grupos checkbox/radio | 8 | Revisados para conservar estado y accesibilidad |
| Implementaciones CSS propias de select | 0 | No hay Select2 ni reemplazo visual paralelo |
| Form Requests PHP | 0 | No aplica al alcance frontend de esta auditoría |

## Hallazgos y correcciones

| Hallazgo | Corrección | Archivos principales |
|---|---|---|
| `Schedules` construía `useForm` pero enviaba con `router.post`, por lo que no se poblaban `form.errors` ni `form.processing` | Envío migrado a `form.transform(...)` + `form.post(...)`, con errores Inertia visibles para `start_time_local`, `end_time_local`, `crosses_midnight` e `is_active` | `resources/js/pages/App/Schedules/Index.tsx` |
| `TimeOffs` tenía el mismo patrón con `router.post` | Envío migrado a `form.transform(...)` + `form.post(...)`, con errores para `start_at_local`, `end_at_local`, `local_timezone` y `reason` | `resources/js/pages/App/TimeOffs/Index.tsx` |
| `BookingSettings` hacía `form.put` con importación dinámica de Inertia y no mostraba errores del servidor | `SettingForm` recibe `endpoint: string` y usa `form.put(endpoint, { preserveScroll: true })`; se muestran errores en campos y booleanos | `resources/js/pages/App/BookingSettings/Edit.tsx` |
| El toggle de barberos usaba `window.confirm` | Reemplazado por `confirmAction`, confirmación SweetAlert2 en español, `UserFacingError` y control `settled` + `onFinish` | `resources/js/pages/App/Barbers/Index.tsx`, `resources/js/services/alerts.ts` |
| `normalizeError` podía exponer mensajes técnicos de `Error` | Solo se muestran mensajes de `UserFacingError` o strings explícitos; el resto usa un fallback en español | `resources/js/services/alerts.ts` |
| Un `onFinish` sin `onSuccess`/`onError` podía dejar promesas pendientes y el botón bloqueado | `DeleteButton` y el toggle de barberos rechazan la promesa con mensaje visible | `resources/js/components/app/DeleteButton.tsx`, `resources/js/pages/App/Barbers/Index.tsx` |
| El toast de error usaba una sola clase de icono, sin distinción de tono | Clases por tono: `swal-tail-icon-warning`, `-success`, `-error` e `-info` | `resources/js/services/alerts.ts`, `resources/css/app.css` |
| La deduplicación de flash podía quedarse activa después de navegar | `clearAnnouncedFlashMessages()` se llama en `router.on('before', ...)` y en `resetAlertState()` | `resources/js/app.tsx`, `resources/js/services/alerts.ts` |
| `AdvancedSelect` no conectaba `option.disabled` | Agregado `isOptionDisabled={(option) => Boolean(option.disabled)}` y prueba de opción deshabilitada | `resources/js/components/forms/AdvancedSelect.tsx`, `resources/js/tests/AdvancedSelect.test.tsx` |
| `DatePicker` mostraba etiquetas ARIA de calendario en inglés y dependía del locale base | Se usa `react-day-picker/locale/es` con `code: 'es-MX'`; `formatDisplayDate` acepta `Locale` opcional y respeta formatos localizados | `resources/js/components/forms/DatePicker.tsx`, `resources/js/lib/date.ts` |

`date-fns@4.4.0` no exporta `date-fns/locale/es-MX`; por eso el locale español se toma de `react-day-picker/locale/es` y se ajusta solo el código a `es-MX`.

## Contratos preservados

- `DeleteButton` mantiene `href`, `label`, `resource`, `gender`, `title`, `description`, `successMessage` y `errorMessage`.
- `confirmDelete` conserva su API y bloquea eliminaciones duplicadas mientras una request está en curso.
- `confirmAction` se agregó para acciones no destructivas; no sustituye ni cambia `confirmDelete`.
- `AdvancedSelect` conserva búsqueda local/remota, `AbortController`, descarte de respuestas obsoletas, portal, ARIA e inputs ocultos.
- `DatePicker` conserva serialización `YYYY-MM-DD`, rangos, restricciones, portal, limpieza y sin conversión UTC.
- Los temas `claro`, `oscuro` y `sistema` siguen gobernados por `ThemeProvider`, `ThemeSelect`, `data-theme`, `mb-barber-theme` y el anti-FOUC existente.

## Pruebas

La base previa era de 37 pruebas en 6 archivos. Después de la auditoría hay 48 pruebas en 6 archivos: 11 pruebas nuevas o ajustadas, sin porcentajes de cobertura inventados.

| Archivo | Cobertura verificada |
|---|---|
| `resources/js/tests/alerts.test.ts` | Cancelación, éxito, error visible, ocultamiento de errores técnicos, `confirmAction`, clase visual por tono y limpieza de mensajes anunciados |
| `resources/js/tests/DeleteButton.test.tsx` | Cancelación, envío Inertia, artículo femenino, `flash.error`, errores de validación, `onFinish` sin callback previo y estado de carga |
| `resources/js/tests/FlashMessages.test.tsx` | Banners normales, dedupe y reposición tras limpiar anuncios |
| `resources/js/tests/AdvancedSelect.test.tsx` | Búsqueda local/remota, selección single/multiple, errores, debounce, respuestas obsoletas y opciones deshabilitadas |
| `resources/js/tests/DatePicker.test.tsx` | Selección single/rango, límites, días deshabilitados, accesibilidad en español, formato localizado, limpieza y `loading` |
| `resources/js/tests/theme.test.tsx` | Persistencia y resolución de tema claro/oscuro/sistema |

## Validaciones finales

| Comando / comprobación | Resultado |
|---|---|
| `npm run format` | Ejecutado; solo se reformatearon archivos TSX modificados |
| `npm run format:check` | `All matched files use Prettier code style!` |
| `npm run typecheck` | `tsc --noEmit` sin errores |
| `npm test` | `Test Files 6 passed (6)`, `Tests 48 passed (48)` |
| `npm run build` | Correcto; 1126 módulos transformados; CSS `app-D-SJZgXr.css` 37.48 kB / gzip 6.34 kB y `app-bBHSXMnw.css` 92.92 kB / gzip 14.05 kB |
| Búsqueda estática | Sin `window.confirm`; único `router.delete` en producción dentro de `DeleteButton`; `router.post` restante solo en logout y selección de tenant |
| CDP interacción | Confirmación abierta y cancelada en clientes; toast, select y calendario verificados sin guardar ni eliminar datos |
| CDP responsive/tema | 1440×900, 768×1024 y 390×844 sin desbordamiento horizontal en claro, oscuro, sistema-claro y sistema-oscuro |

## Evidencia visual

Capturas y reportes generados con Chrome headless/CDP:

- `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-interactions.mjs`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\report.json`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\confirmation-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\toast-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\select-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\calendar-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\confirmation-1440-dark.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\confirmation-390-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\interactions\select-390-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-final-audit.mjs`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\report.json`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-1440-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-1440-dark.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-1440-system-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-1440-system-dark.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-768-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-768-dark.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-390-light.png`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\final\dashboard-390-dark.png`

Resultados relevantes del reporte de interacción:

- Confirmación: título `¿Eliminar este cliente?`, botones `Sí, eliminar` / `Cancelar`, radio `16px`, tipografía `Outfit`.
- Fondo del popup: `rgb(255, 255, 255)` en claro, `rgb(24, 32, 48)` en oscuro.
- Cancelación confirmada: `confirmationCancelled: true`.
- Select: 1 combobox, 1 listbox, 2 opciones, fondo `rgb(255, 255, 255)`.
- Calendario: 1 diálogo, 1 grid, 42 días hábiles visibles, semanas `LU…DO`, limpieza funcional.
- Tema sistema: con `prefers-color-scheme: dark` resuelve `data-theme="dark"` y fondo `rgb(16, 24, 39)`.

Resultados relevantes del reporte responsive/tema:

- `overflowX: 0` en las 12 combinaciones medidas.
- Sidebar `290px` en 1440 y `0px` en 768/390, con drawer móvil disponible.
- Header `65px` y botón primario `rgb(70, 95, 255)` en todas las combinaciones.

Limitación: el modelo no puede inspeccionar imágenes adjuntas. Las capturas y los reportes DOM son evidencia técnica, pero la aprobación visual final requiere revisión humana.

## Estado pendiente

- `/availability` y `/booking-settings` devolvieron 403 en validaciones anteriores con los usuarios probados; no se cambió autorización.
- `schedules` y `timeoffs` tienen superficies adaptadas, pero no se inventaron rutas nuevas.
- Etapa 3.2 continúa pendiente de aceptación formal.
- D-08, D-15 y D-20 permanecen `NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN`.
- Etapa 3.3 no se inició.

## Conclusión

La integración funcional de los componentes interactivos queda **VALIDADA TÉCNICAMENTE**. Se corrigieron las desconexiones de `useForm`, se eliminó la última confirmación nativa, se acotaron los mensajes de error visibles, se completaron los estados de carga/error y se amplió la suite a 48 pruebas. No se modificó backend, BD, permisos ni contratos, y no se crearon commits.
