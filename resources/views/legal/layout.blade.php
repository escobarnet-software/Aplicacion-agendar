<!doctype html>
<html lang="es" data-type="software" data-radius="soft" data-buttons="pill">
<head>
@include('marketing.partials.head')
<title>{{ $title }} — {{ config('saas.name') }}</title>
<meta name="description" content="{{ $description }}">
<style>
  .legal { padding: calc(var(--nav) + 64px) 0 96px; }
  .legal h1 { font-size: var(--t-h2); margin: 0 0 16px; }
  .legal h2 { font-size: var(--t-card); margin: 40px 0 8px; }
  .legal p, .legal li { font-size: 16px; line-height: 1.7; max-width: 68ch; }
</style>
</head>
<body>
<header class="nav"><div class="wrap nav__bar">
  <a class="nav__logo" href="{{ route('home') }}"><x-logo-mark :size="28" />{{ config('saas.name') }}</a>
  <div class="nav__actions"><a class="btn btn--primary" href="{{ url('/app/register') }}">Empezar prueba gratis</a></div>
</div></header>
<main class="legal"><div class="wrap">
  <h1>{{ $title }}</h1>
  <p class="muted">Última actualización: {{ $updated }}</p>
  {{ $slot }}
</div></main>
</body>
</html>
