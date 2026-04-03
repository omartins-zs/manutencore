FROM php:8.4-fpm

ARG user=www-data
ARG uid=1000

RUN apt-get update \
    && apt-get install -y \
        $PHPIZE_DEPS \
        git \
        curl \
        unzip \
        libpq-dev \
        libzip-dev \
        libpng-dev \
    && docker-php-ext-install pdo pdo_pgsql zip \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY docker/php/local.ini /usr/local/etc/php/conf.d/local.ini
COPY docker/php/fpm-performance.conf /usr/local/etc/php-fpm.d/zz-performance.conf

RUN usermod -u ${uid} ${user}

CMD ["sh", "/var/www/docker/scripts/start-app.sh"]
