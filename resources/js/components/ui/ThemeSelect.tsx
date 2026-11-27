import { useId } from 'react';
import { useTheme } from '@/theme/ThemeProvider';
import { THEME_PREFERENCES } from '@/theme/theme';
import type { ThemePreference } from '@/theme/theme';

const labels: Record<ThemePreference, string> = {
    light: 'Claro',
    dark: 'Oscuro',
    system: 'Sistema',
};

export default function ThemeSelect() {
    const { preference, setPreference } = useTheme();
    const id = useId();

    return (
        <div className="relative">
            <label htmlFor={id} className="sr-only">
                Tema de la interfaz
            </label>
            <select
                id={id}
                aria-label="Tema de la interfaz"
                value={preference}
                onChange={(event) => setPreference(event.target.value as ThemePreference)}
                className="h-10 w-auto appearance-none rounded-lg border border-gray-300 bg-white pr-9 pl-9 text-sm font-medium text-gray-700 shadow-theme-xs transition hover:bg-gray-50 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-white/5 dark:text-gray-400 dark:hover:bg-gray-800"
            >
                {THEME_PREFERENCES.map((option) => (
                    <option key={option} value={option}>
                        {labels[option]}
                    </option>
                ))}
            </select>
            <svg
                aria-hidden="true"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-500 dark:text-gray-400"
            >
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42" />
            </svg>
            <svg
                aria-hidden="true"
                viewBox="0 0 20 20"
                fill="none"
                className="pointer-events-none absolute top-1/2 right-3 size-3 -translate-y-1/2 text-gray-500 dark:text-gray-400"
            >
                <path
                    d="m6 8 4 4 4-4"
                    stroke="currentColor"
                    strokeWidth="1.6"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
            </svg>
        </div>
    );
}
