#!/bin/sh
# Container entrypoint: prepare a fresh demo database, cache config, start Apache.
set -e
cd /var/www/html

# Laravel wants "base64:<32 bytes>". Render's generated secrets are random
# strings, so turn whatever we got into a valid 32-byte key.
case "$APP_KEY" in
    base64:*) ;;
    "") echo "APP_KEY is not set" >&2; exit 1 ;;
    *) APP_KEY=$(php -r 'echo "base64:".base64_encode(hash("sha256", getenv("APP_KEY"), true));'); export APP_KEY ;;
esac

# Render tells us our public URL.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

# Free plan = no persistent disk, so start from clean demo data every boot.
mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
touch database/database.sqlite
php artisan migrate:fresh --seed --force --no-interaction

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
