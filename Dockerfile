# syntax=docker/dockerfile:1

# The production image: nginx and PHP-FPM, listening on port 8080.
# The queue, scheduler and Nightwatch containers run the same image with another
# command. See docker-compose.deploy.yml.

# --- Frontend -----------------------------------------------------------------
FROM node:24-alpine AS assets
WORKDIR /app

# Vite puts these values into the public JavaScript files, so they can't be secrets.
# Every VITE_* key in .env.deploy.<env> needs a line here.
ARG VITE_APP_NAME
ARG VITE_POSTHOG_ENABLED
ARG VITE_POSTHOG_KEY
ARG VITE_POSTHOG_HOST

COPY package.json package-lock.json .npmrc ./
RUN npm ci --ignore-scripts

COPY vite.config.js jsconfig.json ./
COPY public ./public
COPY resources ./resources
COPY ui ./ui
RUN npm run build

# --- PHP with the extensions the app needs ------------------------------------
FROM php:8.4-fpm-alpine AS php
WORKDIR /var/www/html

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions gd intl opcache pcntl pdo_sqlite redis zip

# --- PHP packages -------------------------------------------------------------
FROM php AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --no-dev --no-scripts --optimize

# --- The app ------------------------------------------------------------------
FROM php

# sqlite is the command-line tool that backups use to export the database.
RUN apk add --no-cache nginx sqlite supervisor

# local-deploy gives the server's data folders to this user.
RUN addgroup -g 1000 -S app \
    && adduser -u 1337 -S app -G app \
    && mkdir -p /run/nginx \
    && chown -R app:app /run/nginx /var/lib/nginx /var/log/nginx /var/www/html

COPY docker/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/www.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY --chmod=0755 docker/start-container /usr/local/bin/

USER app

COPY --from=vendor --chown=app:app /var/www/html ./
COPY --from=assets --chown=app:app /app/public/build ./public/build
RUN php artisan package:discover && php artisan storage:link

EXPOSE 8080
ENTRYPOINT ["start-container"]
