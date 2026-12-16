FROM php:8.5-fpm-alpine

# Files written from the container (logs, cache, vendor) are owned by this user,
# so they stay editable on the host. Override with --build-arg if your id differs.
ARG UID=1000
ARG GID=1000

# Install system dependencies and PHP extensions for the Laravel API.
# OPcache is built into PHP 8.5, so it is not installed separately.
RUN apk add --no-cache \
    git \
    curl \
    zip \
    unzip \
    icu-dev \
    libzip-dev \
    libpq \
    postgresql-dev \
    oniguruma-dev \
    libxml2-dev \
    $PHPIZE_DEPS \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        mbstring \
        pcntl \
        bcmath \
        intl \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html

# Copy composer files first for faster Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy API source code
COPY . .

# Generate optimized autoloader
RUN composer dump-autoload --optimize --no-scripts

# Hand the app (including vendor) to the runtime user
RUN chown -R ${UID}:${GID} /var/www/html /tmp/composer \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

USER ${UID}:${GID}

EXPOSE 9000
CMD ["php-fpm"]
