# syntax=docker/dockerfile:1
# ============================================================
# AngkasaBooth Backend — Dockerfile
# Multi-stage: development (dengan Xdebug) & production
# ============================================================

FROM php:8.4-fpm-alpine AS base

# Install system deps + MongoDB extension via PECL
RUN apk add --no-cache \
        curl \
        git \
        libzip-dev \
        oniguruma-dev \
        openssl-dev \
        linux-headers \
        zip \
        unzip \
        $PHPIZE_DEPS \
    && pecl install mongodb \
    && docker-php-ext-install \
        mbstring \
        zip \
        pcntl \
        bcmath \
    && docker-php-ext-enable mongodb \
    && apk del $PHPIZE_DEPS linux-headers

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ─── Development Stage ───────────────────────────────────────
FROM base AS development

# Install Xdebug via PECL (tetap compile, tidak ada APK untuk xdebug)
RUN apk add --no-cache $PHPIZE_DEPS linux-headers \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del $PHPIZE_DEPS linux-headers

COPY docker/php/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini
COPY docker/php/php-dev.ini /usr/local/etc/php/conf.d/php-custom.ini

# Source code dimount via volume, tidak di-copy di dev
CMD ["php-fpm"]

# ─── Production Stage ────────────────────────────────────────
FROM base AS production

COPY docker/php/php-prod.ini /usr/local/etc/php/conf.d/php-custom.ini

# Copy source code
COPY . .

# Install production dependencies only
# storage/ tidak ikut saat deploy (di-exclude rsync), jadi buat dulu sebelum view:cache.
# config cache dibuang: kalau ikut terbawa, image froze konfigurasi lama
# (mis. Midtrans server key) dan container memakai key usang sampai cache di-rebuild.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --optimize-autoloader \
    && rm -f bootstrap/cache/config.php \
    && php artisan view:cache

# Fix permissions
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

CMD ["php-fpm"]
