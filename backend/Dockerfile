FROM php:8.3-fpm-alpine
RUN apk add --no-cache libzip-dev oniguruma-dev icu-dev $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql mbstring intl zip \
    && pecl install redis && docker-php-ext-enable redis
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --optimize --no-dev && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["sh", "-c", "php artisan migrate --force && php-fpm"]
