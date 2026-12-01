<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'Mis citas' }} — {{ config('saas.name') }}</title>
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('saas.name') }}">
    <link rel="manifest" href="{{ route('pwa.manifest.client') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400..600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root { --brand: #1d4ed8; --brand-ink: #ffffff; --brand-strong: #1d4ed8; --brand-soft: #eff6ff; }
        html, body { overscroll-behavior-y: none; }
        .app-safe-top { padding-top: env(safe-area-inset-top); }
        .app-tabbar { padding-bottom: env(safe-area-inset-bottom); }
        .app-content { padding-bottom: calc(76px + env(safe-area-inset-bottom)); }
        button, a { -webkit-touch-callout: none; user-select: none; }
    </style>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
        }
    </script>
    @livewireStyles
</head>
<body class="min-h-svh bg-paper font-sans text-ink antialiased">
    {{ $slot }}
    @livewireScripts
    <x-input-masks />
</body>
</html>
