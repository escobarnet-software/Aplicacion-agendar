@php
    $user = auth()->user();
    $home = match (true) {
        $user?->isSuperAdmin() => url('/admin'),
        $user?->business_id !== null => url('/app'),
        default => url('/'),
    };
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sin acceso — {{ config('saas.name') }}</title>
<style>
  body { margin: 0; min-height: 100svh; display: grid; place-items: center; padding: 24px; background: #f6f7f9; color: #0b0c0e; font-family: Manrope, system-ui, sans-serif; }
  main { width: 100%; max-width: 420px; background: #fff; border-radius: 20px; padding: 32px 28px; box-shadow: 0 0 0 1px rgba(11,12,14,.06); }
  h1 { font-size: 24px; margin: 16px 0 8px; letter-spacing: -0.02em; }
  p { color: #4b5563; line-height: 1.6; margin: 0; }
  .who { margin-top: 16px; padding: 12px 14px; border-radius: 12px; background: #f1f5f9; font-size: 15px; }
  .btn { display: flex; align-items: center; justify-content: center; width: 100%; height: 48px; border-radius: 12px; font: 500 16px/1 inherit; text-decoration: none; border: 0; cursor: pointer; margin-top: 12px; box-sizing: border-box; }
  .primary { background: #1d4ed8; color: #fff; margin-top: 24px; }
  .secondary { background: #fff; color: #0b0c0e; box-shadow: inset 0 0 0 1px #d5d9e0; }
  .btn:active { transform: scale(.98); }
  :focus-visible { outline: 2px solid #1d4ed8; outline-offset: 2px; }
</style>
</head>
<body>
<main>
  <svg width="44" height="44" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#1D4ED8"/><rect x="10" y="14" width="12" height="9" rx="2" fill="none" stroke="#fff" stroke-width="2"/><path d="M12.5 14v-2.5a3.5 3.5 0 0 1 7 0V14" fill="none" stroke="#fff" stroke-width="2"/></svg>
  <h1>Esta área no es para su cuenta</h1>
  @if ($user)
      <p>Para entrar aquí necesita otro usuario. Puede cerrar sesión e ingresar con la cuenta correcta, o volver a su panel.</p>
      <p class="who">Sesión abierta como <strong>{{ $user->email }}</strong> ({{ $user->role?->getLabel() }})</p>
      <form method="POST" action="{{ route($user->isSuperAdmin() ? 'filament.admin.auth.logout' : 'filament.app.auth.logout') }}">
          @csrf
          <button type="submit" class="btn primary">Cerrar sesión y entrar con otra cuenta</button>
      </form>
      <a href="{{ $home }}" class="btn secondary">Volver a mi panel</a>
  @else
      <p>No tiene permiso para ver esta página.</p>
      <a href="{{ url('/') }}" class="btn primary">Ir al inicio</a>
  @endif
</main>
</body>
</html>
