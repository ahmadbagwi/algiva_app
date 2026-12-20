#!/bin/sh
set -eu
if [ ! -f .env ]; then
    cp .env.example .env
fi
composer install --no-interaction --prefer-dist
if grep -qx 'APP_KEY=' .env; then
    php artisan key:generate
fi
touch "$DB_DATABASE"
php artisan migrate --no-interaction
exec php artisan serve --host=0.0.0.0 --port=8000
