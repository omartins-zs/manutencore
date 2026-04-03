#!/bin/sh
set -eu

php /var/www/docker/scripts/wait-for-db.php
WAIT_FOR_TABLES=companies,maintenance_plans,maintenance_orders php /var/www/docker/scripts/wait-for-db.php

while true
do
    php artisan schedule:run --verbose --no-interaction || true
    sleep 60
done
