@php
    $manifest = isset($business) ? route('pwa.manifest.business', $business->slug) : route('pwa.manifest');
    $theme = isset($business) ? $business->brand_color : config('saas.brand_color');
@endphp
<link rel="manifest" href="{{ $manifest }}">
<meta name="theme-color" content="{{ $theme }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="{{ isset($business) ? $business->name : config('saas.name') }}">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
    }
</script>
