ARG PHP_VERSION=8.4-fpm-alpine
FROM composer:2 AS composer
FROM php:${PHP_VERSION}

RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS postgresql-dev \
    && docker-php-ext-install pdo_pgsql \
    && apk del .build-deps

# Local debugging: uncomment this block and COPY, then run make rebuild.
# Comment them out and rebuild before pushing a production image.
RUN apk add --no-cache --virtual .xdebug-build-deps $PHPIZE_DEPS linux-headers \
    && pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && apk del .xdebug-build-deps
 COPY docker/php/xdebug.ini /usr/local/etc/php/conf.d/99-xdebug-settings.ini

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html

COPY composer.json composer.lock symfony.lock ./

# Download dependencies without running application scripts yet.
RUN composer install \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY src/ ./src/
COPY public/ ./public/
COPY config/ ./config/
COPY bin/ ./bin/
COPY data/ ./data/
COPY .env ./

ENV APP_ENV=dev

# Application files are now available.
RUN composer dump-autoload --optimize \
    && composer run-script post-install-cmd \
    && mkdir -p var/cache var/log \
    && chown -R www-data:www-data var
