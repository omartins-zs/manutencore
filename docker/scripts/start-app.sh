#!/bin/sh
set -eu

php /var/www/docker/scripts/wait-for-db.php
WAIT_FOR_TABLES=companies,users,migrations php /var/www/docker/scripts/wait-for-db.php

if [ "${WARM_APP_CACHE:-true}" = "true" ]; then
    if [ ! -f /var/www/bootstrap/cache/config.php ]; then
        php artisan config:cache >/dev/null 2>&1 || true
    fi

    if ! ls /var/www/bootstrap/cache/routes-*.php >/dev/null 2>&1; then
        php artisan route:cache >/dev/null 2>&1 || true
    fi

    if [ ! -f /var/www/bootstrap/cache/manutencore-icons.php ]; then
        php artisan icons:cache >/dev/null 2>&1 || true
    fi
fi

exec php-fpm
