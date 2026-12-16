#!/bin/sh
set -eu

# This image is for production only. Local XAMPP continues to use its own .env and SQLite.
if [ "${APP_ENV:-}" != "production" ]; then
    echo "Startup refused: set APP_ENV=production in Coolify runtime variables." >&2
    exit 1
fi
if [ "${DB_CONNECTION:-}" != "mysql" ]; then
    echo "Startup refused: production requires DB_CONNECTION=mysql." >&2
    exit 1
fi
if [ -z "${APP_KEY:-}" ]; then
    echo "Startup refused: provide the existing APP_KEY from Coolify. No key was generated." >&2
    exit 1
fi

cd /app
mkdir -p storage/app/private/family storage/app/private/businesses storage/app/private/portfolio storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache
    runuser -u www-data -- php artisan config:clear --no-interaction
    runuser -u www-data -- php artisan app:production-prepare --no-interaction
else
    php artisan config:clear --no-interaction
    php artisan app:production-prepare --no-interaction
fi

# set -e ensures none of the failure paths above can start Apache.
exec docker-php-entrypoint "$@"
