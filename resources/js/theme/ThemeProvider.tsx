import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import type { PropsWithChildren } from 'react';
import {
    THEME_STORAGE_KEY,
    applyTheme,
    readThemePreference,
    resolveThemePreference,
} from './theme';
import type { ResolvedTheme, ThemePreference } from './theme';

interface ThemeContextValue {
    preference: ThemePreference;
    resolvedTheme: ResolvedTheme;
    setPreference: (preference: ThemePreference) => void;
}

const ThemeContext = createContext<ThemeContextValue | null>(null);

export function ThemeProvider({ children }: PropsWithChildren) {
    const [preference, setPreferenceState] = useState<ThemePreference>(() => readThemePreference());
    const [resolvedTheme, setResolvedTheme] = useState<ResolvedTheme>(() =>
        resolveThemePreference(preference),
    );

    const setPreference = useCallback((nextPreference: ThemePreference) => {
        setPreferenceState(nextPreference);
        setResolvedTheme(applyTheme(nextPreference));

        try {
            localStorage.setItem(THEME_STORAGE_KEY, nextPreference);
        } catch {
            return;
        }
    }, []);

    useEffect(() => {
        setResolvedTheme(applyTheme(preference));
    }, [preference]);

    useEffect(() => {
        if (preference !== 'system' || !window.matchMedia) return;

        const mediaQuery = window.matchMedia('(prefers-color-scheme: light)');
        const handleChange = () => setResolvedTheme(applyTheme('system'));

        mediaQuery.addEventListener('change', handleChange);
        return () => mediaQuery.removeEventListener('change', handleChange);
    }, [preference]);

    const value = useMemo(
        () => ({ preference, resolvedTheme, setPreference }),
        [preference, resolvedTheme, setPreference],
    );

    return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

export function useTheme(): ThemeContextValue {
    const context = useContext(ThemeContext);

    if (context === null) {
        throw new Error('useTheme debe usarse dentro de ThemeProvider.');
    }

    return context;
}
