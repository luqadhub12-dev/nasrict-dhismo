#!/bin/sh
set -e
cd /app

# Haddii APP_KEY aan Render lagu dhigin, mid ku-meel-gaar ah samee (Laravel la'aanteed wuu burburaa -> 500)
if [ -z "$APP_KEY" ]; then
  export APP_KEY="$(php artisan key:generate --show)"
  echo "WARNING: APP_KEY lama dhigin. Mid ku-meel-gaar ah ayaa la isticmaalayaa. Ku dar APP_KEY Render > Environment."
fi

mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
chmod -R 775 bootstrap/cache storage || true

php artisan config:clear >/dev/null 2>&1 || true

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
