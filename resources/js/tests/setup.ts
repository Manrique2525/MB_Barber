import '@testing-library/jest-dom/vitest';
import { cleanup } from '@testing-library/react';
import { afterEach, vi } from 'vitest';

class MatchMediaMock {
    private readonly listeners = new Set<(event: MediaQueryListEvent) => void>();

    constructor(
        private readonly query: string,
        private matchesValue: boolean,
    ) {}

    get matches(): boolean {
        return this.matchesValue;
    }

    get media(): string {
        return this.query;
    }

    set matches(value: boolean) {
        this.matchesValue = value;
        this.emit();
    }

    addEventListener(_type: 'change', listener: (event: MediaQueryListEvent) => void): void {
        this.listeners.add(listener);
    }

    removeEventListener(_type: 'change', listener: (event: MediaQueryListEvent) => void): void {
        this.listeners.delete(listener);
    }

    addListener(listener: (event: MediaQueryListEvent) => void): void {
        this.listeners.add(listener);
    }

    removeListener(listener: (event: MediaQueryListEvent) => void): void {
        this.listeners.delete(listener);
    }

    dispatchEvent(event: Event): boolean {
        return this.emit(event as MediaQueryListEvent);
    }

    setMatches(value: boolean): void {
        this.matchesValue = value;
        this.emit();
    }

    private emit(event?: MediaQueryListEvent): boolean {
        this.listeners.forEach((listener) => listener(event ?? ({} as MediaQueryListEvent)));
        return true;
    }
}

const lightPreference = new MatchMediaMock('(prefers-color-scheme: light)', false);

Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: vi
        .fn()
        .mockImplementation((query: string) =>
            query === '(prefers-color-scheme: light)'
                ? lightPreference
                : new MatchMediaMock(query, false),
        ),
});

export function setSystemTheme(light: boolean): void {
    lightPreference.setMatches(light);
}

afterEach(() => {
    cleanup();
    localStorage.clear();
    document.documentElement.removeAttribute('data-theme');
    document.documentElement.removeAttribute('data-theme-preference');
    setSystemTheme(false);
});
