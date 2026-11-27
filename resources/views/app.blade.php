<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f5f6f8">
        <meta property="og:site_name" content="MB Barber">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <meta
            name="description"
            content="Base técnica de MB Barber, un sistema para la administración integral de barberías."
        >
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('mb-barber-theme');
                    var preference =
                        stored === 'light' || stored === 'dark' || stored === 'system'
                            ? stored
                            : 'system';
                    var resolved =
                        preference === 'system'
                            ? window.matchMedia('(prefers-color-scheme: light)').matches
                                ? 'light'
                                : 'dark'
                            : preference;
                    document.documentElement.dataset.theme = resolved;
                    document.documentElement.dataset.themePreference = preference;
                    document
                        .querySelector('meta[name="theme-color"]')
                        .setAttribute('content', resolved === 'light' ? '#f5f6f8' : '#171d2b');
                } catch (error) {
                    document.documentElement.dataset.theme = 'light';
                    document.documentElement.dataset.themePreference = 'system';
                }
            })();
        </script>

        <title inertia>{{ config('app.name', 'MB Barber') }}</title>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body>
        <noscript>
            <div style="padding: 1.5rem; font-family: sans-serif; color: #3d5170; background: #f5f6f8;">
                Activa JavaScript para usar MB Barber.
            </div>
        </noscript>

        @inertia
    </body>
</html>