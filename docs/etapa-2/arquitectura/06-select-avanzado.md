# Select avanzado reutilizable (Etapa 2 / frontend)

## Estado
Implementado en código e integrado en formularios seleccionados; pendiente de validación visual manual. No modifica backend, BD ni contratos HTTP.

## Decisión
Se eligió `react-select@5.10.2` porque es compatible con React 19, expone API TypeScript y permite adaptar estilos a Tailwind 4 mediante `styles` sin introducir jQuery ni componentes de Vue. No se agregó Select2 clásico ni una segunda librería de selección.

## Archivo
`resources/js/components/forms/AdvancedSelect.tsx`.

## API
- `options`: opciones locales de solo lectura con `value`, `label`, `description` opcional y `disabled` opcional.
- `loadOptions(inputValue, signal)`: búsqueda remota opcional. No se ejecuta al montar; solo comienza después de escribir.
- `value` / `defaultValue`: controlado o no controlado; variante simple acepta `string | number | null` y variante múltiple acepta arreglos.
- `onChange`: entrega `TValue | null` en modo simple y `TValue[]` en modo múltiple.
- `isMulti`: habilita selección múltiple; genera inputs ocultos `name[]`.
- `name`: genera input oculto con el valor simple o los valores múltiples, conservando compatibilidad con `useForm`/FormData de Inertia.
- `label`, `hint`, `error`, `placeholder`, `isClearable`, `isDisabled`, `isSearchable`, `isLoading`, `noResultsMessage`, `loadingMessage`.

## Ejemplos
Selección simple controlada con Inertia:

```tsx
import { useForm } from '@inertiajs/react';
import AdvancedSelect from '@/components/forms/AdvancedSelect';

const form = useForm({ barber_public_id: null as string | null });

<AdvancedSelect<string>
    label="Barbero"
    name="barber_public_id"
    options={barbers}
    value={form.data.barber_public_id}
    onChange={(value) => form.setData('barber_public_id', value)}
    error={form.errors.barber_public_id}
/>
```

Selección múltiple con valores numéricos:

```tsx
<AdvancedSelect<number>
    isMulti
    label="Servicios"
    name="service_ids"
    options={services}
    value={form.data.service_ids}
    onChange={(values) => form.setData('service_ids', values)}
/>
```

Búsqueda remota controlada por el consumidor:

```tsx
const loadClients = async (search: string, signal: AbortSignal) => {
    const response = await fetch(`/clientes?q=${encodeURIComponent(search)}`, { signal });
    return (await response.json()) as AdvancedSelectOption<string>[];
};

<AdvancedSelect<string>
    label="Cliente"
    name="client_public_id"
    options={[]}
    loadOptions={loadClients}
    value={form.data.client_public_id}
    onChange={(value) => form.setData('client_public_id', value)}
/>
```

## Reglas de extensión
- No agregar peticiones HTTP dentro del componente; `loadOptions` debe ser provisto por la página.
- Mantener el contrato `value: TValue` para no romper los inputs ocultos ni `useForm`.
- Si se agrega un nuevo indicador o mensaje, conservar `aria-hidden` en iconos decorativos y superficies accesibles en controles interactivos.
- No quitar `getOptionLabel`, `inputId`, `instanceId` ni la fusión de `aria-describedby`; son necesarios para etiquetas y validación.
- Estilos nuevos deben usar variables semánticas del tema, no colores literales.

## Comportamiento
- Debounce de búsqueda remota: 300 ms.
- Cada búsqueda usa `AbortController`; `requestRef` descarta respuestas obsoletas o fuera de orden. Si falla una carga remota, se muestra `noResultsMessage` y el estado de carga se limpia.
- Las opciones seleccionadas ausentes del catálogo se conservan como opción derivada para no perder el valor al editar.
- El menú se renderiza en `document.body` con `menuPortalTarget`, `menuPosition="fixed"` y `zIndex` alto para evitar recortes por contenedores con `overflow-hidden`.
- Estilos basados en variables semánticas del tema (`--field-color`, `--overlay-color`, `--ink`, `--muted`, `--line`, `--hover`, `--color-brass-300`).
- No realiza peticiones HTTP propias: el consumidor define `loadOptions`.

## Integraciones actuales
- `resources/js/components/forms/BarberForm.tsx`: usuario vinculado.
- `resources/js/pages/App/Availability/Index.tsx`: sucursal, barbero y servicios múltiples.
- `resources/js/pages/App/Audit/Index.tsx`: módulo, acción, resultado y usuario.
- `resources/js/pages/App/Schedules/Index.tsx`: sucursal y día.
- `resources/js/pages/App/TimeOffs/Index.tsx`: tipo de ausencia y sucursal.

Las listas cerradas y breves donde un `<select>` nativo es suficiente no se migraron de forma indiscriminada.

## Accesibilidad y pruebas
- `inputId` e `instanceId` derivados de `useId`.
- `aria-invalid` y `aria-describedby` conectan error o hint con el control; el Input personalizado conserva el ID interno de react-select y agrega el ID del error o hint.
- Etiqueta visible asociada al input de búsqueda.
- El botón de limpieza es un `ClearIndicator` propio con `aria-label="Limpiar selección"`, foco de teclado y activación con Enter/Espacio.
- `resources/js/tests/AdvancedSelect.test.tsx` cubre filtro local, selección simple y múltiple, limpieza, estado deshabilitado, carga, mensaje sin resultados, errores ARIA, debounce remoto y descarte de respuestas obsoletas.

## Límites conocidos
- No valida reglas de negocio; solo presentation y sincronización de valores.
- No reemplaza autorización ni validación del servidor.
- No implementa paginación infinita; `loadOptions` debe resolver el conjunto deseado.
