# MB Barber — Auditoría de calidad frontend posterior a TailAdmin

**Proyecto:** MB Barber
**Fecha:** 25 de noviembre de 2026
**Alcance:** accesibilidad operativa, foco/teclado, móvil, estados de carga/error, rendimiento de bundles y consistencia visual de las superficies React/Inertia ya migradas a TailAdmin
**Estado:** correcciones aplicadas, validadas automáticamente y con CDP; pendiente de revisión visual humana y aceptación formal

## Objetivo

Verificar y corregir problemas reales de calidad frontend después de la migración visual a TailAdmin, sin rediseñar nuevamente la interfaz, sin repetir las auditorías previas y sin tocar backend, base de datos, permisos, contratos HTTP, reglas de negocio, reservaciones ni DST.

La auditoría se hizo en tres fases:

1. Inspección de solo lectura por áreas: accesibilidad/foco, formularios/estados, responsive/visual y rendimiento.
2. Corrección únicamente de hallazgos con evidencia.
3. Verificación final con formato, typecheck, pruebas, build y Chrome DevTools Protocol (CDP).

## Límites respetados

- No se agregaron dependencias nuevas.
- No se modificaron controladores, modelos, migraciones, seeders, base de datos ni `.env`.
- No se ejecutaron Artisan, migraciones, SQL ni pruebas que modifiquen BD.
- No se cambiaron permisos ni contratos HTTP para ocultar respuestas 403.
- No se hicieron eliminaciones reales: la confirmación abierta en CDP se canceló.
- No se copiaron credenciales locales a este documento ni a evidencia versionada.
- No se hicieron commits, push ni despliegues.
- No se cerró Etapa 3.2 ni se inició Etapa 3.3.
- No se declara cumplimiento completo de WCAG 2.2 AA; solo se verificaron patrones concretos con evidencia.

## Línea base

| Comprobación | Antes | Después |
|---|---|---|
| `npm test` | 48/48 | 56/56 |
| `npm run typecheck` | Correcto | Correcto |
| `npm run format:check` | Correcto | Correcto |
| `npm run build` | Correcto | Correcto |
| CSS inicial | `sweetalert2.min.css` estático incluido en el bundle principal | SweetAlert2 y DatePicker divididos en chunks CSS dinámicos |
| Foco visible | Anillo genérico/base | `outline` de 2 px con `--color-focus-ring` |
| Skip link admin | No funcional sobre el contenido principal | `#contenido` en `<main>` |
| Drawer móvil | Sin cierre por Escape ni retorno de foco | `role="dialog"`, `aria-modal`, foco inicial, Escape y restore |
| Tablas | Sin caption/scope consistente | `<caption class="sr-only">` y `th[scope="col"]` |

## Hallazgos y correcciones

| Hallazgo | Corrección | Archivos principales |
|---|---|---|
| El skip link del layout autenticado no tenía un destino útil | `Saltar al contenido principal` apunta a `#contenido`; `<main>` usa `id="contenido"` y `tabIndex={-1}` | `resources/js/layouts/AppLayout.tsx` |
| El drawer móvil no era anunciado ni gestionaba teclado | `role="dialog"`, `aria-modal="true"`, `aria-label`, foco en `Cerrar navegación`, trap de Tab, Escape y retorno al botón de apertura | `resources/js/layouts/AppLayout.tsx` |
| El foco visible podía quedar transitoriamente blanco en el skip link por la transición de `outline-color` | La transición del skip link se limita a `transform`, `background-color` y `box-shadow`; el anillo usa `--color-focus-ring` | `resources/css/app.css` |
| `FormField` no centralizaba `htmlFor`, `aria-invalid`, `aria-describedby` ni obligatoriedad | Reescritura con `useId`, `cloneElement`, `required`, error `role="alert"` y marcador `(obligatorio)` para lectores de pantalla | `resources/js/components/app/FormField.tsx` |
| `AdvancedSelect` no exponía obligatoriedad de forma consistente | Prop `required`, `aria-required` en el input interno, marcador accesible y `focus-within` con anillo de foco | `resources/js/components/forms/AdvancedSelect.tsx` |
| Los portales podían quedar por debajo de otras capas | Menú de `AdvancedSelect` y popover de `DatePicker` usan `zIndex: 1080`; skip link usa `z-[1100]` | `AdvancedSelect.tsx`, `DatePicker.tsx`, `app.css` |
| SweetAlert2 y su CSS se cargaban en el bundle inicial | `alerts.ts` usa `import()` para JS y CSS; `app.tsx` ya no importa ambos estáticamente | `resources/js/services/alerts.ts`, `resources/js/app.tsx` |
| El CSS de `react-day-picker` se cargaba globalmente | El CSS se importa dentro de `DatePicker.tsx`, por lo que viaja con el chunk del componente | `resources/js/components/forms/DatePicker.tsx` |
| La preferencia de movimiento reducido no podía vencer la regla `!important` de SweetAlert2 por cascada de capas | El bloque `prefers-reduced-motion` se movió a `@layer base` para preceder a `@layer components` | `resources/css/app.css` |
| Algunos formularios no comunicaban campos obligatorios ni estado de envío | `required`, `(obligatorio)`, `Guardando...`/`Agregando...`/`Registrando...` y `aria-busy` donde aplica | `BranchForm`, `CustomerForm`, `ServiceForm`, `Tenant/Settings`, `BookingSettings/Edit`, `Schedules`, `TimeOffs` |
| La disponibilidad podía dejar visible un resultado obsoleto y exponer mensajes técnicos | `setResult(null)` al consultar; errores 403/422/500 mapeados a texto seguro; loading con `role="status"` y `aria-busy` | `resources/js/pages/App/Availability/Index.tsx` |
| `Barbers/Index` cargaba `react-select` solo para un filtro simple | Filtro reemplazado por `<select>` nativo | `resources/js/pages/App/Barbers/Index.tsx` |
| Las tablas no tenían nombre accesible ni encabezados de columna consistentes | `<caption className="sr-only">` y `<th scope="col">` en 9 índices | Branches, Customers, Services, Audit, Barbers, Schedules, TimeOffs, Dashboard, SystemStatus |
| El mensaje 403 no orientaba al usuario | Copy ampliado para sugerir solicitar acceso al administrador | `resources/js/pages/Error.tsx` |
| Fuentes externas sin calentamiento de conexión | `preconnect` a Google Fonts en el head Blade | `resources/views/app.blade.php` |

## Pruebas agregadas

| Archivo | Cobertura verificada |
|---|---|
| `resources/js/tests/FormField.test.tsx` | Etiqueta vinculada, marcador `(obligatorio)`, `aria-invalid`, `aria-describedby`, hint y error con `role="alert"` |
| `resources/js/tests/AvailabilityIndex.test.tsx` | Limpieza de resultado obsoleto y mensajes seguros por status 403/422/500 |
| `resources/js/tests/AppLayout.test.tsx` | Skip link, drawer, foco inicial, Escape y retorno de foco |
| `resources/js/tests/AdvancedSelect.test.tsx` | Prop `required` y `aria-required` en una sola opción |

La suite pasó de 6 archivos/48 pruebas a 9 archivos/56 pruebas. No se inventó cobertura ni porcentajes.

## Validaciones finales

| Comando / comprobación | Resultado |
|---|---|
| `npm run format:check` | `All matched files use Prettier code style!` |
| `npm test` | `Test Files 9 passed (9)`, `Tests 56 passed (56)` |
| `npm run typecheck` | `tsc --noEmit` sin errores |
| `npm run build` | Correcto; 1126 módulos transformados; `✓ built in 1.52s` |
| CSS inicial | `public/build/assets/app-DaZUEDOO.css` 93.63 kB / gzip 14.19 kB |
| CSS dinámico | `DatePicker-Chw94eNX.css` 7.96 kB / gzip 1.63 kB; `sweetalert2-DmHed3W8.css` 29.52 kB / gzip 4.98 kB |
| JS inicial | `app-D-K9CGmf.js` 367.13 kB / gzip 114.69 kB |
| JS dinámico | `sweetalert2.all-qrd04sZ3.js` 77.87 kB / gzip 20.78 kB; `DatePicker-D9D2xsqG.js` 82.87 kB / gzip 24.01 kB; `AdvancedSelect-YM_B7xAh.js` 94.52 kB / gzip 32.49 kB |
| CDP calidad | Todas las comprobaciones descritas abajo pasaron |
| CDP escritura | Ninguna; la confirmación se canceló |

La división de CSS elimina `sweetalert2.min.css` del crítico inicial. DatePicker y AdvancedSelect permanecen en chunks por ruta; no se aplicó lazy loading masivo ni memoización indiscriminada.

## Evidencia CDP

Script y reporte:

- `C:\Users\desoft\AppData\Local\Temp\opencode\cdp-quality-audit.mjs`
- `C:\Users\desoft\AppData\Local\Temp\opencode\shots\quality\report.json`

Resultados relevantes:

| Comprobación | Resultado |
|---|---|
| Skip link | `href="#contenido"`, `<main id="contenido">`, texto `Saltar al contenido principal` |
| Foco por teclado | Primer Tab en el skip link; `outlineStyle: solid`, `outlineWidth: 2px`, `outlineColor: rgb(70, 95, 255)` |
| Drawer 390 px | `role="dialog"`, `aria-modal="true"`, foco inicial en `Cerrar navegación` |
| Escape del drawer | Foco devuelto a `Abrir navegación` |
| Formulario | `(obligatorio)` visible, `label[for]` vinculado al control, campo `required` presente |
| Tablas | Caption `Listado de sucursales`, 4 `th[scope="col"]` |
| Portal | Cadena de ancestor del menú con `zIndex` `1080` en la vista de auditoría |
| Movimiento reducido | `popupAnimation: none`, `fadeAnimation: none`, `transitionDuration: 1e-05s` |
| Confirmación | Botón `Cancelar` visible; popup cerrado sin eliminar |
| Responsive/tema | `overflowX: 0` en 1440 claro y 390 oscuro para dashboard, formulario de sucursal y auditoría |

Capturas generadas en `C:\Users\desoft\AppData\Local\Temp\opencode\shots\quality`:

- `quality-skip-focus-1440-light.png`
- `quality-drawer-390-light.png`
- `quality-branch-form-1440-light.png`
- `quality-audit-select-1440-light.png`
- `quality-dashboard-1440-light.png`
- `quality-audit-1440-light.png`
- `quality-dashboard-390-dark.png`
- `quality-branch-form-390-dark.png`
- `quality-audit-390-dark.png`

El CDP se ejecutó contra `http://localhost:8000`, tenant local `alfa`, Chrome headless en el puerto `9226`. `/availability` devolvió 403 con el usuario de prueba; por eso el `zIndex` del portal se verificó en `/audit`, que usa los mismos componentes. La lógica de disponibilidad queda cubierta por pruebas unitarias.

## Limitaciones

- El modelo no puede inspeccionar imágenes adjuntas; las capturas y los reportes DOM son evidencia técnica, no aprobación visual humana.
- No se ejecutó una auditoría automatizada completa de WCAG; no se afirma cumplimiento AA.
- No se validaron lectores de pantalla reales ni navegación completa con teclado en todas las páginas; sí se verificaron los patrones corregidos.
- Las rutas `/availability` y `/booking-settings` siguen sujetas a permisos existentes; no se modificó autorización.
- La aprobación formal de Etapa 3.2 continúa pendiente.

## Conclusión

La calidad frontend posterior a TailAdmin queda **VALIDADA TÉCNICAMENTE**. Se corrigieron brechas concretas de foco, teclado, formularios, estados, portales, movimiento reducido, tablas y carga inicial; la suite quedó en 56/56 y el build divide SweetAlert2 y DatePicker fuera del CSS inicial. No se modificó backend, BD, permisos ni contratos, y no se crearon commits.
