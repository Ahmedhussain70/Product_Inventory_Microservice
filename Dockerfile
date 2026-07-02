# ─────────────────────────────────────────────────────────────────────────────
# Stage 1: Build dependencies
# ─────────────────────────────────────────────────────────────────────────────
FROM php:8.2-fpm-alpine AS builder

WORKDIR /var/www/html

# Install system dependencies required for PHP extensions
RUN apk add --no-cache \
        git \
        curl \
        libpng-dev \
        libjpeg-turbo-dev \
        libwebp-dev \
        libzip-dev \
        zip \
        unzip \
        postgresql-dev \
        oniguruma-dev \
        icu-dev \
        linux-headers \
        $PHPIZE_DEPS

# Install PHP extensions
RUN docker-php-ext-configure intl \
    && docker-php-ext-install \
        pdo \
        pdo_pgsql \
        pgsql \
        zip \
        bcmath \
        intl \
        opcache \
        pcntl \
        sockets

# Install Redis extension via PECL
RUN pecl install redis \
    && docker-php-ext-enable redis

# Install Composer
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Copy dependency files first (layer-cache optimisation)
COPY composer.json composer.lock ./

# Install PHP dependencies (no dev, optimised autoloader)
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader

# ─────────────────────────────────────────────────────────────────────────────
# Stage 2: Production image
# ─────────────────────────────────────────────────────────────────────────────
FROM php:8.2-fpm-alpine AS production

LABEL maintainer="Product Inventory Microservice <api@inventory.local>"
LABEL version="1.0.0"

WORKDIR /var/www/html

# Runtime system dependencies
RUN apk add --no-cache \
        postgresql-dev \
        libzip-dev \
        oniguruma-dev \
        icu-libs \
        curl \
        shadow

# Copy compiled extensions from builder
COPY --from=builder /usr/local/lib/php/extensions /usr/local/lib/php/extensions
COPY --from=builder /usr/local/etc/php/conf.d    /usr/local/etc/php/conf.d

# Copy vendor directory from builder
COPY --from=builder /var/www/html/vendor ./vendor

# Copy application source
COPY . .

# Copy PHP configuration
COPY docker/php/php.ini     /usr/local/etc/php/conf.d/99-custom.ini
COPY docker/php/www.conf    /usr/local/etc/php-fpm.d/www.conf

# Create non-root user for security
RUN addgroup -g 1000 -S www \
    && adduser  -u 1000 -S www -G www

# Create log directory required by php-fpm (slowlog, error_log, etc.)
RUN mkdir -p /var/log/php-fpm

# Set correct permissions
RUN chown -R www:www /var/www/html/storage \
    && chown -R www:www /var/www/html/bootstrap/cache \
    && chown -R www:www /var/log/php-fpm \
    && chmod -R 775      /var/www/html/storage \
    && chmod -R 775      /var/www/html/bootstrap/cache

USER www

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=10s --start-period=30s --retries=3 \
    CMD php-fpm -t && echo "OK" || exit 1

CMD ["php-fpm"]