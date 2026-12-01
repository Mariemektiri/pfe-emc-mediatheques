FROM composer:2 AS composer
FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev unzip \
    && docker-php-ext-install -j"$(nproc)" intl opcache pdo_mysql \
    && rm -rf /var/lib/apt/lists/* \
    && printf 'variables_order=EGPCS\n' > "$PHP_INI_DIR/conf.d/mediatheques.ini"

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . .

RUN --mount=type=cache,target=/tmp/composer-cache sed -i 's/\r$//' docker/entrypoint.sh \
    && chmod 755 docker/entrypoint.sh \
    && COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_CACHE_DIR=/tmp/composer-cache composer install --no-interaction --prefer-dist --no-progress \
    && chown -R www-data:www-data var

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]
