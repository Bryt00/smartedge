# ==============================================================================
# Stage 1: Build Frontend Assets (Vite + Vue 3 + TypeScript + Tailwind v4)
# ==============================================================================
FROM node:22-alpine AS frontend

WORKDIR /app

COPY laravel/package.json laravel/package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY laravel/vite.config.ts laravel/tsconfig.json ./
COPY laravel/resources ./resources
COPY laravel/public ./public

RUN npm run build

# ==============================================================================
# Stage 2: Install Production PHP Dependencies (PHP 8.5 Alpine + Composer)
# ==============================================================================
FROM php:8.5-fpm-alpine AS vendor

WORKDIR /app

RUN apk add --no-cache git unzip curl \
    && curl -sSL https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

COPY laravel/composer.json laravel/composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# ==============================================================================
# Stage 3: PHP 8.5-FPM Alpine Runtime (App, Queue Worker & Scheduler)
# ==============================================================================
FROM php:8.5-fpm-alpine

WORKDIR /var/www/html

RUN apk add --no-cache \
        bash \
        curl \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libpq-dev \
        libwebp-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        mbstring \
        pcntl \
        pdo_pgsql \
        pgsql \
        zip \
    && rm -rf /var/cache/apk/* /tmp/*

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-smartedge.ini
COPY docker/php/zz-docker.conf /usr/local/etc/php-fpm.d/zz-smartedge.conf

# Copy application source, Composer vendor, and compiled Vite bundle
COPY laravel/ /var/www/html/
COPY --from=vendor /app/vendor /var/www/html/vendor
COPY --from=frontend /app/public/build /var/www/html/public/build

# Ensure clean writable runtime tree
RUN mkdir -p \
        storage/app/public \
        storage/app/private/templates/admission_letter \
        storage/app/private/downloads \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm", "-F"]
