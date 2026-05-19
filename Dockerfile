FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
        libxml2-dev \
        oniguruma-dev \
    && docker-php-ext-install pdo pdo_mysql simplexml mbstring opcache

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY composer.json composer.lock* ./
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction

COPY . .

RUN chmod +x docker/entrypoint.sh

ENTRYPOINT ["/bin/sh", "docker/entrypoint.sh"]
CMD ["php-fpm"]
