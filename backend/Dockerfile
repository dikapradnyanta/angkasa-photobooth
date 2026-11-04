# syntax=docker/dockerfile:1
# ============================================================
# AngkasaBooth Backend — Dockerfile
# Multi-stage: development (dengan Xdebug) & production
# ============================================================

FROM php:8.3-fpm-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
        curl \
        git \
        libzip-dev \
        oniguruma-dev \
        openssl-dev \
        zip \
        unzip \
    && docker-php-ext-install \
        mbstring \
        zip \
        pcntl \
        bcmath

# Install MongoDB PHP extension via PECL
RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && apk del $PHPIZE_DEPS

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# ─── Development Stage ───────────────────────────────────────
FROM base AS development

# Install Xdebug for code coverage
RUN apk add --no-cache $PHPIZE_DEPS \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del $PHPIZE_DEPS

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
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --optimize-autoloader \
    && php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache

# Fix permissions
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

CMD ["php-fpm"]
