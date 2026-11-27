# Sistema de temas claro, oscuro y automático (Etapa 2 / frontend)

## Estado
Implementado en código; pendiente de validación visual manual en navegador. No modifica backend, BD, migraciones ni contratos HTTP.

## Objetivo
Unificar la apariencia de landing, autenticación y panel autenticado con tres preferencias explícitas: claro, oscuro y automática (`system`). La preferencia se conserva entre recargas y respeta `prefers-color-scheme` cuando el usuario elige `system`.

## Stack y decisión
- Stack real verificado: Laravel 13, Inertia 3.11, React 19.3.1, TypeScript 5.9.3, Vite 8.3.8 y Tailwind CSS 4.3.5.
- Tailwind 4 se usa en modo CSS-first: no hay `tailwind.config.*` ni PostCSS dedicado.
- No se agregó un proveedor externo de temas ni se migró la interfaz a Vue/jQuery. El estado se implementó con React Context.

## Archivos
- `resources/css/app.css`: tokens semánticos y `@custom-variant dark`.
- `resources/views/app.blade.php`: script inline anti-FOUC y actualización de `meta[name="theme-color"]`.
- `resources/js/theme/theme.ts`: clave de almacenamiento, validación, resolución y aplicación del tema.
- `resources/js/theme/ThemeProvider.tsx`: contexto global y reacción a cambios del sistema.
- `resources/js/components/ui/ThemeSelect.tsx`: selector accesible `Claro` / `Oscuro` / `Sistema`.
- `resources/js/app.tsx`: montaje de `<ThemeProvider>` sobre la app Inertia.
- `resources/js/layouts/AppLayout.tsx`, `resources/js/layouts/AuthLayout.tsx`, `resources/js/components/layout/SiteHeader.tsx`: selector insertado en panel, autenticación y sitio público.
- `resources/js/tests/theme.test.tsx`: pruebas de persistencia, resolución automática y precedencia del valor inicial.

## Comportamiento
- Clave de `localStorage`: `mb-barber-theme`; valores permitidos: `light`, `dark`, `system`.
- El script inline de `resources/views/app.blade.php` se ejecuta antes de `@vite`, lee `localStorage`, aplica `data-theme` y `data-theme-preference` en `<html>` y evita el parpadeo inicial.
- Si no existe preferencia guardada, se usa `system`; si `matchMedia('(prefers-color-scheme: light)')` es `true`, resuelve `light`, en caso contrario `dark`.
- `ThemeProvider` lee el estado inicial desde `document.documentElement.dataset.themePreference` para no contradecir al script inline.
- Al cambiar la preferencia, se actualizan inmediatamente `data-theme`, `data-theme-preference`, `meta[name="theme-color"]` y `localStorage`.
- El listener de `matchMedia` solo se suscribe cuando la preferencia es `system`; así se evitan actualizaciones innecesarias en preferencias explícitas.

## API
- `ThemeProvider`: proveedor global; debe envolver la aplicación Inertia en `resources/js/app.tsx`.
- `useTheme()`: devuelve `preference`, `resolvedTheme` y `setPreference`.
- `ThemeSelect`: selector visual con las tres preferencias; no requiere props.
- `readThemePreference()`: lee primero `data-theme-preference` y luego `localStorage`.
- `resolveThemePreference(preference)`: resuelve `system` usando `prefers-color-scheme`.
- `applyTheme(preference)`: aplica `data-theme`, `data-theme-preference` y `meta[name="theme-color"]`.

## Ejemplos
Selector instalado en un layout:

```tsx
import ThemeSelect from '@/components/ui/ThemeSelect';

export default function HeaderActions() {
    return (
        <div className="flex items-center gap-3">
            <ThemeSelect />
        </div>
    );
}
```

Preferencia leída desde cualquier componente:

```tsx
import { useTheme } from '@/theme/ThemeProvider';

export default function ThemeBadge() {
    const { preference, resolvedTheme, setPreference } = useTheme();

    return (
        <button
            type="button"
            onClick={() => setPreference(preference === 'dark' ? 'light' : 'dark')}
        >
            Tema resuelto: {resolvedTheme}
        </button>
    );
}
```

## Reglas de uso
- No escribir `localStorage` directamente fuera de `ThemeProvider` ni del script anti-FOUC.
- No asumir que `system` equivale a `dark`; siempre resolverlo con `resolveThemePreference`.
- Los componentes nuevos deben usar tokens semánticos y variantes `dark:` en lugar de colores fijos por tema.
- Si se agrega otra preferencia, actualizar juntos `ThemePreference`, `THEME_PREFERENCES`, el script de `app.blade.php` y el selector.

## Tokens semánticos
La interfaz usa tokens como `--color-app-bg`, `--color-surface`, `--color-surface-soft`, `--color-field`, `--color-overlay`, `--color-ink`, `--color-muted`, `--color-line`, `--color-hover` y `--color-accent-ink`. Los colores de latón se conservan como acento de marca, pero se eliminaron clases forzadas `bg-white`, `border-white`, `divide-white`, `text-ink-950` y `accent-[#e7c98a]` en los componentes revisados.

## Accesibilidad
- El selector tiene `aria-label="Tema de la interfaz"` y etiqueta visible `Tema`.
- El valor seleccionado se refleja en un `<select>` nativo, navegable por teclado.
- `focus-visible` y estados hover dependen de tokens del tema activo.

## Verificación
- `npm test`: 3 archivos, 23 pruebas aprobadas, incluidas 4 de tema.
- `npm run typecheck`: aprobado.
- `npm run build`: aprobado (`vite v8.3.8`, `✓ built`).
- `npm run format:check`: aprobado.
- No se ejecutaron PHPUnit, Artisan ni SQL; no se conectó a BD.
