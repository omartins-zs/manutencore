#!/bin/sh
set -eu

php /var/www/docker/scripts/wait-for-db.php
WAIT_FOR_TABLES=jobs,failed_jobs php /var/www/docker/scripts/wait-for-db.php

exec php artisan queue:work --tries=3 --timeout=120
