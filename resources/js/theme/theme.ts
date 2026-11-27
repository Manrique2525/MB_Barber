export const THEME_STORAGE_KEY = 'mb-barber-theme';

export type ThemePreference = 'light' | 'dark' | 'system';
export type ResolvedTheme = 'light' | 'dark';

export const THEME_PREFERENCES: readonly ThemePreference[] = ['light', 'dark', 'system'];

export function isThemePreference(value: string | null | undefined): value is ThemePreference {
    return value === 'light' || value === 'dark' || value === 'system';
}

export function prefersLight(): boolean {
    if (typeof window === 'undefined' || !window.matchMedia) return false;
    return window.matchMedia('(prefers-color-scheme: light)').matches;
}

export function resolveThemePreference(preference: ThemePreference): ResolvedTheme {
    if (preference !== 'system') return preference;
    return prefersLight() ? 'light' : 'dark';
}

export function readThemePreference(): ThemePreference {
    const fromDocument = document.documentElement.dataset.themePreference;
    if (isThemePreference(fromDocument)) return fromDocument;

    try {
        const stored = localStorage.getItem(THEME_STORAGE_KEY);
        if (isThemePreference(stored)) return stored;
    } catch {
        return 'system';
    }

    return 'system';
}

export function applyTheme(preference: ThemePreference): ResolvedTheme {
    const resolved = resolveThemePreference(preference);
    const root = document.documentElement;

    root.dataset.theme = resolved;
    root.dataset.themePreference = preference;

    const meta = document.querySelector<HTMLMetaElement>('meta[name="theme-color"]');
    if (meta) {
        meta.content = resolved === 'light' ? '#f5f6f8' : '#171d2b';
    }

    return resolved;
}
