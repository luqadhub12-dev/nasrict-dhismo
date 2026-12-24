#!/bin/sh

set -e

cd /app

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY lama dhigin Render Environment."
    exit 1
fi

mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
chmod -R 775 bootstrap/cache storage || true

php artisan config:clear
php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
