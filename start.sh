#!/bin/bash
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache
php artisan config:clear
php artisan cache:clear
php artisan migrate --force
php -S 0.0.0.0:${PORT:-8000} -t public router.php # artisan serve drops the DB_* env vars, see router.php
