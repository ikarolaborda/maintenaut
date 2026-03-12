# syntax=docker/dockerfile:1

# =============================================================================
# Stage 1: Composer dependencies
# =============================================================================
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN --mount=type=cache,target=/tmp/cache \
    composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# =============================================================================
# Stage 2: Frontend assets
# =============================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources

RUN npm run build

# =============================================================================
# Stage 3: Base PHP image with extensions
# =============================================================================
FROM php:8.4-fpm-alpine AS base

RUN set -eux \
    && apk add --no-cache \
    postgresql-dev \
    icu-dev \
    libzip-dev \
    linux-headers \
    fcgi \
    && apk add --no-cache --virtual .build-deps \
    autoconf \
    g++ \
    make \
    && docker-php-ext-install -j$(nproc) \
    pdo_pgsql \
    pgsql \
    intl \
    zip \
    bcmath \
    opcache \
    pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /tmp/pear \
    && apk del .build-deps

WORKDIR /var/www

# =============================================================================
# Stage 4: Development target
# =============================================================================
FROM base AS development

ARG UID=1000
ARG GID=1000

RUN addgroup -g ${GID} appuser \
    && adduser -u ${UID} -G appuser -D appuser

COPY docker/php/php-dev.ini "$PHP_INI_DIR/conf.d/99-app.ini"

USER appuser

EXPOSE 9000
CMD ["php-fpm"]

# =============================================================================
# Stage 5: Production target
# =============================================================================
FROM base AS production

# Production PHP config
COPY docker/php/php-prod.ini "$PHP_INI_DIR/conf.d/99-app.ini"
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-docker.conf

# Copy application code
COPY --chown=www-data:www-data . /var/www

# Copy Composer dependencies from vendor stage
COPY --from=vendor --chown=www-data:www-data /app/vendor /var/www/vendor

# Copy built frontend assets
COPY --from=assets --chown=www-data:www-data /app/public/build /var/www/public/build

# Copy and set entrypoint
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Ensure storage directories exist with correct permissions
RUN mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

USER www-data

EXPOSE 9000

HEALTHCHECK --interval=10s --timeout=5s --retries=3 \
    CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
