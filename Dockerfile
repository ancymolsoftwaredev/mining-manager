# Production image: PHP 8.3 + Apache. Used for the Render demo, works on any
# container host. The README's Ubuntu/Nginx guide is the "real server" route.

# --- 1. PHP dependencies (no dev packages) ------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
        --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

# --- 2. Runtime -----------------------------------------------------------------
FROM php:8.3-apache

# GD (with JPEG/WebP) is needed to re-encode avatars. pdo_sqlite ships with the image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" gd opcache \
    && apt-get purge -y --auto-remove \
    && rm -rf /var/lib/apt/lists/*

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite headers

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/ports.conf /etc/apache2/ports.conf

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
RUN chmod +x docker/start.sh

# Render sends traffic to $PORT (10000 by default).
ENV PORT=10000
EXPOSE 10000

CMD ["docker/start.sh"]
