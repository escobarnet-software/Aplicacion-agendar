@php
    use App\Support\BrandColor;
    $brand = $business?->brand_color ?? config('saas.brand_color');
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? config('saas.name') }}</title>
    <meta name="description" content="{{ $description ?? 'Reserve su cita en línea.' }}">
    <meta name="robots" content="{{ ($noindex ?? false) ? 'noindex' : 'index' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400..600&display=swap" rel="stylesheet">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    @include('pwa.head', ['business' => $business ?? null])
    @vite(['resources/css/app.css'])
    <style>
        :root {
            --brand: {{ $brand }};
            --brand-ink: {{ BrandColor::inkOn($brand) }};
            --brand-strong: {{ BrandColor::readableOnWhite($brand) }};
            --brand-soft: color-mix(in oklab, {{ $brand }} 10%, white);
        }
    </style>
    @livewireStyles
</head>
<body class="min-h-svh bg-paper font-sans text-ink antialiased">
    {{ $slot }}
    @livewireScripts
    <x-input-masks />
</body>
</html>
