# Imagen para desplegar en Render (o cualquier servicio con Docker).
# 1) Dependencias de PHP
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs --no-interaction

# 2) Assets (Tailwind / tema de Filament necesita vendor/)
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# 3) Aplicación
FROM php:8.3-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libicu-dev libzip-dev libpng-dev libonig-dev unzip postgresql-client \
    && docker-php-ext-install pdo_pgsql pgsql intl bcmath zip gd pcntl mbstring opcache \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chmod +x docker/start.sh
ENV PHP_CLI_SERVER_WORKERS=4
# OPcache también para el servidor integrado (CLI): sin esto, PHP recompila todo en cada visita.
RUN { echo 'opcache.enable=1'; echo 'opcache.enable_cli=1'; echo 'opcache.memory_consumption=96'; \
      echo 'opcache.max_accelerated_files=20000'; echo 'opcache.validate_timestamps=0'; echo 'memory_limit=256M'; } \
      > /usr/local/etc/php/conf.d/zz-performance.ini
EXPOSE 10000
CMD ["docker/start.sh"]
