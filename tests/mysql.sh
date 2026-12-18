#!/bin/sh
set -eu
export APP_ENV=testing DB_CONNECTION=mysql DB_URL= DB_DATABASE=studiosync_test CACHE_STORE=array SESSION_DRIVER=array
test ! -f bootstrap/cache/config.php || { echo 'Bersihkan cache konfigurasi terlebih dahulu.'; exit 1; }
vendor/bin/phpunit
php artisan migrate --seed
php tests/concurrency.php
