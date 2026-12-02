# syntax=docker/dockerfile:1
#
# AlphaResearch: production-style image (PHP 8.3 + Apache).
# Used by docker-compose.yml for the web app, the queue worker and the scheduler.
#
#   docker compose up -d --build      then open http://localhost:8080

# ---------------------------------------------------------------------------
# 1. PHP dependencies (vendor/). The PHP version check runs in the final stage.
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction \
        --prefer-dist --ignore-platform-reqs

# ---------------------------------------------------------------------------
# 2. Front-end build (public/build). Needs vendor/ because tailwind.config.js
#    scans Laravel's pagination views for class names.
# ---------------------------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---------------------------------------------------------------------------
# 3. Runtime image
# ---------------------------------------------------------------------------
FROM php:8.3-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    COMPOSER_ALLOW_SUPERUSER=1

# PHP extensions the app needs (see requirements.txt). The other required ones
# (mbstring, curl, dom, xml, fileinfo, sodium, openssl, pdo_sqlite) ship with the base image.
# mariadb-client provides mysqldump for spatie/laravel-backup.
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions bcmath gd intl zip pdo_mysql opcache exif \
 && apt-get update \
 && apt-get install -y --no-install-recommends mariadb-client unzip \
 && rm -rf /var/lib/apt/lists/*

# Apache: serve public/, allow .htaccess rewrites.
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && a2enmod rewrite headers \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-alpharesearch.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Fails the build here if a PHP extension is missing.
RUN composer check-platform-reqs --no-dev \
 && composer dump-autoload --optimize --no-dev --no-scripts \
 && php artisan package:discover --ansi \
 && mkdir -p storage/app/private storage/app/public storage/app/backup-temp \
             storage/framework/cache/data storage/framework/sessions storage/framework/views \
             storage/logs storage/fonts bootstrap/cache /var/www/.config \
 && chown -R www-data:www-data storage bootstrap/cache /var/www/.config

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
# Strip Windows line endings in case the file was checked out with CRLF.
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint

EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["web"]
