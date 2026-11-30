<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sin conexión — {{ config('saas.name') }}</title>
<style>
  body { margin: 0; min-height: 100svh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #f6f7f9; color: #0b0c0e; padding: 24px; }
  main { max-width: 360px; text-align: center; }
  img { width: 56px; height: 56px; }
  h1 { font-size: 22px; margin: 20px 0 8px; }
  p { color: #4b5563; line-height: 1.6; }
  button { margin-top: 16px; height: 48px; padding: 0 24px; border: 0; border-radius: 12px; background: #1d4ed8; color: #fff; font-size: 16px; font-weight: 500; }
</style>
</head>
<body>
<main>
  <img src="/icons/icon-192.png" alt="">
  <h1>Está sin conexión</h1>
  <p>Revise su internet. Sus citas están guardadas y aparecerán en cuanto vuelva la señal.</p>
  <button type="button" onclick="location.reload()">Intentar de nuevo</button>
</main>
</body>
</html>
