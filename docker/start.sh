#!/bin/sh
set -e
cd /var/www

# Render genera una clave aleatoria; Laravel necesita "base64:" + 32 bytes. Se deriva de forma estable.
case "$APP_KEY" in
  base64:*) ;;
  *) export APP_KEY="$(php -r 'echo "base64:".base64_encode(hash("sha256", getenv("APP_KEY") ?: "demo", true));')" ;;
esac

# URL pública que asigna Render
[ -n "$RENDER_EXTERNAL_URL" ] && export APP_URL="$RENDER_EXTERNAL_URL"

php artisan migrate --force

# Datos de demostración: solo cuando cambian los seeders (antes se cargaban en cada arranque y lo hacían lento).
SEED_HASH="$(cat database/seeders/*.php | md5sum | cut -d' ' -f1)"
if [ "$(php artisan demo:seed-hash)" != "$SEED_HASH" ]; then
  php artisan db:seed --force && php artisan demo:seed-hash "$SEED_HASH"
fi

php artisan storage:link 2>/dev/null || true
php artisan filament:assets >/dev/null
php artisan optimize

# Cola y scheduler en segundo plano (demo de un solo contenedor)
php artisan queue:work --sleep=3 --tries=3 >> storage/logs/queue.log 2>&1 &
php artisan schedule:work >> storage/logs/schedule.log 2>&1 &

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
