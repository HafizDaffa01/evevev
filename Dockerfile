# syntax=docker/dockerfile:1

# ---- Composer dependencies (build only) ----
FROM php:8.5-cli-alpine AS vendor

ENV COMPOSER_MEMORY_LIMIT=-1

RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-interaction

# ---- Frontend assets (build only) ----
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN npm ci --no-audit --no-fund

COPY resources ./resources
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---- Runtime ----
FROM php:8.5-cli-alpine AS runtime

# The official image already ships mbstring, pdo_sqlite, and opcache.
RUN echo "opcache.enable_cli=1" > /usr/local/etc/php/conf.d/opcache.ini

WORKDIR /app

COPY --from=vendor /app /app
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && touch database/database.sqlite \
    && cp .env.example .env \
    && chown -R www-data:www-data storage bootstrap/cache database .env

USER www-data

EXPOSE 8000

# shortcut: built-in server for demo/simulation, swap for php-fpm + nginx when this goes to production
CMD ["sh", "-c", "if ! grep -q '^APP_KEY=base64:' .env; then php artisan key:generate --force; fi; php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]
