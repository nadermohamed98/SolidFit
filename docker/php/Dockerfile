# Laravel API + Filament admin + Horizon worker (php-fpm 8.3)
FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY backend/ ./
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

FROM php:8.3-fpm-alpine
RUN apk add --no-cache icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev oniguruma-dev linux-headers $PHPIZE_DEPS \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j$(nproc) pdo_mysql intl gd zip bcmath pcntl opcache exif \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del $PHPIZE_DEPS linux-headers \
 && apk add --no-cache icu-libs libzip libpng libjpeg-turbo freetype

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-solidfit.ini
WORKDIR /var/www/backend
COPY --from=vendor --chown=www-data:www-data /app ./
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

USER www-data
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
