import { act, fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import ThemeSelect from '@/components/ui/ThemeSelect';
import { ThemeProvider } from '@/theme/ThemeProvider';
import { THEME_STORAGE_KEY, readThemePreference } from '@/theme/theme';
import { setSystemTheme } from './setup';

function renderThemeControl() {
    return render(
        <ThemeProvider>
            <ThemeSelect />
        </ThemeProvider>,
    );
}

describe('sistema de temas', () => {
    it('aplica y persiste la preferencia elegida', () => {
        setSystemTheme(false);
        renderThemeControl();

        expect(document.documentElement).toHaveAttribute('data-theme', 'dark');

        fireEvent.change(screen.getByLabelText('Tema de la interfaz'), {
            target: { value: 'light' },
        });

        expect(document.documentElement).toHaveAttribute('data-theme', 'light');
        expect(document.documentElement).toHaveAttribute('data-theme-preference', 'light');
        expect(localStorage.getItem(THEME_STORAGE_KEY)).toBe('light');
    });

    it('sigue prefers-color-scheme cuando la preferencia es sistema', () => {
        setSystemTheme(false);
        document.documentElement.dataset.themePreference = 'system';
        renderThemeControl();

        expect(document.documentElement).toHaveAttribute('data-theme', 'dark');

        act(() => setSystemTheme(true));

        expect(document.documentElement).toHaveAttribute('data-theme', 'light');
    });

    it('prioriza el valor inicial del documento sobre localStorage', () => {
        localStorage.setItem(THEME_STORAGE_KEY, 'light');
        document.documentElement.dataset.themePreference = 'dark';

        expect(readThemePreference()).toBe('dark');
    });

    it('conserva la preferencia al remontar la aplicación, como en navegación Inertia', () => {
        setSystemTheme(false);
        const firstMount = renderThemeControl();

        fireEvent.change(screen.getByLabelText('Tema de la interfaz'), {
            target: { value: 'light' },
        });
        firstMount.unmount();

        renderThemeControl();

        expect(screen.getByLabelText('Tema de la interfaz')).toHaveValue('light');
        expect(document.documentElement).toHaveAttribute('data-theme', 'light');
    });
});
