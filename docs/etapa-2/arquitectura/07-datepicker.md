# Datepicker reutilizable (Etapa 2 / frontend)

## Estado
Implementado en código e integrado en formularios seleccionados; pendiente de validación visual manual. No modifica backend, BD, cálculo de disponibilidad ni contratos HTTP.

## Decisión
Se eligió `react-day-picker@10.0.2` con `date-fns@4.4.0`. Es compatible con React 19, soporta modo simple y rango, y permite personalizar `classNames`. No se agregó jQuery UI, Vue ni un segundo datepicker.

## Archivos
- `resources/js/components/forms/DatePicker.tsx`: componente reutilizable.
- `resources/js/lib/date.ts`: utilidades de fecha de calendario.
- `resources/js/app.tsx`: importa `react-day-picker/style.css`.
- `resources/js/tests/DatePicker.test.tsx`: pruebas de fecha simple y rango.

## Formato y zonas horarias
- El contrato de fecha es `YYYY-MM-DD`; se parsea componente a componente para no convertir accidentalmente a UTC.
- `parseCalendarDate`, `formatCalendarDate` y `formatDisplayDate` manejan el formato local de calendario.
- `todayCalendarDateInTimeZone(timeZone)` usa `Intl.DateTimeFormat` para obtener el día vigente en la zona del tenant/sucursal.
- El componente no transforma fechas a UTC; las solicitudes a endpoints siguen enviando la representación de calendario esperada por el backend.

## API
- `mode="single"`: `value`/`defaultValue` como `string | null`, `onChange(string | null)`, input oculto `name`.
- `mode="range"`: `value`/`defaultValue` como `{ from, to }`, `onChange({ from, to })`, inputs ocultos `nameFrom` y `nameTo`.
- `minDate`, `maxDate`, `disabledDates`: fechas `YYYY-MM-DD`; se convierten a matchers de `react-day-picker` dentro del componente.
- `displayFormat`: formato de texto del botón; por defecto `dd/MM/yyyy`.
- `label`, `hint`, `error`, `placeholder`, `disabled`.

## Ejemplos
Fecha simple controlada:

```tsx
import { useForm } from '@inertiajs/react';
import DatePicker from '@/components/forms/DatePicker';
import { todayCalendarDateInTimeZone } from '@/lib/date';

const form = useForm({ date: todayCalendarDateInTimeZone(timezone) });

<DatePicker
    label="Fecha"
    name="date"
    value={form.data.date}
    onChange={(value) => form.setData('date', value ?? '')}
    minDate={todayCalendarDateInTimeZone(timezone)}
    error={form.errors.date}
/>
```

Rango de fechas con límites y días bloqueados:

```tsx
<DatePicker
    mode="range"
    label="Periodo"
    nameFrom="date_from"
    nameTo="date_to"
    value={period}
    onChange={setPeriod}
    minDate="2026-11-01"
    maxDate="2026-11-30"
    disabledDates={['2026-11-12', '2026-11-13']}
    displayFormat="dd/MM/yyyy"
/>
```

## Reglas de extensión
- No crear Fechas con `new Date('YYYY-MM-DD')`; usar `parseCalendarDate` para preservar el día de calendario.
- No convertir el valor a UTC dentro del componente; el backend define la zona horaria y el contrato.
- No agregar horarios en este componente; para fecha y hora se mantiene `datetime-local` nativo.
- No calcular disponibilidad, buffers ni DST aquí; esos datos deben llegar como props.
- Cualquier clase visual nueva debe usar tokens semánticos, incluidos estados deshabilitados.

## Comportamiento
- Calendario en español con semana iniciando en lunes (`weekStartsOn={1}`), `showOutsideDays` y selector de mes/año (`captionLayout="dropdown"`).
- `date-fns@4.4.0` no exporta `date-fns/locale/es-MX`; la ruta produce `ERR_PACKAGE_PATH_NOT_EXPORTED`. Se importa `es` desde `date-fns/locale` y se crea `esMX = { ...es, code: 'es-MX' }`.
- El popover se renderiza en `document.body`, se posiciona contra el viewport y se cierra con clic fuera o `Escape`.
- Botones `Limpiar` y `Cerrar`; el foco vuelve al disparador al presionar `Escape`.
- En modo rango, el primer clic mantiene abierto el calendario aunque `react-day-picker` devuelva `from === to`; el popover se cierra cuando el segundo día es distinto.
- Clases visuales usando tokens semánticos del tema, sin estilos fijos de claro/oscuro.

## Integraciones actuales
- `resources/js/pages/App/Availability/Index.tsx`: fecha de consulta, inicializada en `todayCalendarDateInTimeZone(timezone)`.
- `resources/js/pages/App/Audit/Index.tsx`: rango `date_from` / `date_to`.
- `resources/js/pages/App/Schedules/Index.tsx`: `effective_from` / `effective_until`.
- `resources/js/pages/App/TimeOffs/Index.tsx`: conserva `datetime-local` nativo porque la operación incluye hora y el datepicker implementado es solo de fecha.

## Pruebas
- `resources/js/tests/DatePicker.test.tsx` cubre visualización local, selección simple, rango, mínimo y máximo, fechas deshabilitadas, localización en español, estado deshabilitado, errores ARIA y preservación de fecha de calendario.
- `npm test`: 23 pruebas aprobadas en total (9 de DatePicker).

## Límites conocidos
- No es un selector de fecha y hora; no sustituye `datetime-local` en ausencias.
- No calcula disponibilidad, buffers ni DST; consume zonas horarias ya resueltas por el backend o props.
- No valida reglas de negocio más allá de `minDate`, `maxDate` y `disabledDates`.
