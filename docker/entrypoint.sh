#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

if [ "${APP_ENV:-production}" = "production" ] && [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY wajib diisi pada mode production." >&2
    exit 1
fi

if [ "${APP_ENV:-production}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

php-fpm -D

ready=0
i=0
while [ "$i" -lt 20 ]; do
    if php -r '$s = @fsockopen("127.0.0.1", 9000, $errno, $errstr, 1); if ($s) { fclose($s); exit(0); } exit(1);'; then
        ready=1
        break
    fi
    i=$((i + 1))
    sleep 1
done

if [ "$ready" -ne 1 ]; then
    echo "ERROR: PHP-FPM gagal mendengarkan pada 127.0.0.1:9000." >&2
    exit 1
fi

exec nginx -g "daemon off;"
